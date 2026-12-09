<?php

namespace App\Services;

use App\Enums\DocumentStatus;
use App\Enums\LoanStatus;
use App\Jobs\EvaluateLoanRiskJob;
use App\Models\Applicant;
use App\Models\ApplicationDocument;
use App\Models\CreditProduct;
use App\Models\Disbursement;
use App\Models\LoanApplication;
use App\Models\LoanPayment;
use App\Models\Tenant;
use App\Models\User;
use App\Models\WorkflowLog;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoanWorkflowService
{
    public function __construct(private readonly LoanCalculator $calculator) {}

    /**
     * Creates a loan application with required documents, initial log, and queued risk evaluation.
     */
    public function createApplication(Tenant $tenant, array $data, ?User $actor = null, bool $dispatchScoring = true): LoanApplication
    {
        $product = CreditProduct::query()
            ->where('tenant_id', $tenant->id)
            ->where('id', $data['credit_product_id'])
            ->where('is_active', true)
            ->first();

        if (! $product) {
            throw ValidationException::withMessages([
                'credit_product_id' => 'El producto de crédito no existe o no está activo para este tenant.',
            ]);
        }

        $applicant = Applicant::query()
            ->where('tenant_id', $tenant->id)
            ->where('id', $data['applicant_id'])
            ->first();

        if (! $applicant) {
            throw ValidationException::withMessages([
                'applicant_id' => 'El solicitante no pertenece al tenant activo.',
            ]);
        }

        $amount = (float) $data['requested_amount'];
        $termMonths = (int) $data['term_months'];

        if ($amount < (float) $product->min_amount || $amount > (float) $product->max_amount) {
            throw ValidationException::withMessages([
                'requested_amount' => "El monto debe estar entre {$product->min_amount} y {$product->max_amount} para {$product->name}.",
            ]);
        }

        if ($termMonths < $product->min_term_months || $termMonths > $product->max_term_months) {
            throw ValidationException::withMessages([
                'term_months' => "El plazo debe estar entre {$product->min_term_months} y {$product->max_term_months} meses.",
            ]);
        }

        $monthlyPayment = $this->calculator->calculateMonthlyPayment(
            $amount,
            (float) $product->annual_interest_rate,
            $termMonths,
        );

        $application = DB::transaction(function () use ($tenant, $data, $product, $applicant, $amount, $termMonths, $monthlyPayment, $actor): LoanApplication {
            $now = now();
            $referenceCode = sprintf('CF-%s-%s', $now->format('Ymd'), strtoupper(Str::random(4)));

            $application = LoanApplication::create([
                'tenant_id' => $tenant->id,
                'reference_code' => $referenceCode,
                'applicant_id' => $applicant->id,
                'credit_product_id' => $product->id,
                'assigned_to' => $data['assigned_to'] ?? null,
                'requested_amount' => $amount,
                'term_months' => $termMonths,
                'interest_rate' => $product->annual_interest_rate,
                'estimated_monthly_payment' => $monthlyPayment,
                'purpose' => $data['purpose'],
                'status' => LoanStatus::SUBMITTED,
                'status_changed_at' => $now,
            ]);

            foreach (['id_card', 'income_proof', 'bank_statement'] as $docType) {
                ApplicationDocument::create([
                    'tenant_id' => $tenant->id,
                    'loan_application_id' => $application->id,
                    'document_type' => $docType,
                    'file_reference' => "uploads/{$tenant->slug}/{$referenceCode}/{$docType}.pdf",
                    'status' => DocumentStatus::PENDING,
                ]);
            }

            WorkflowLog::create([
                'tenant_id' => $tenant->id,
                'loggable_type' => LoanApplication::class,
                'loggable_id' => $application->id,
                'from_status' => null,
                'to_status' => LoanStatus::SUBMITTED->value,
                'actor_id' => $actor?->id,
                'actor_name' => $actor?->name ?? 'Sistema / API',
                'comment' => 'Solicitud registrada y encolada para evaluación de scoring.',
                'metadata' => [
                    'product_code' => $product->code,
                    'requested_amount' => $amount,
                    'term_months' => $termMonths,
                ],
                'duration_seconds' => null,
                'created_at' => $now,
            ]);

            return $application;
        });

        $this->forgetMetricsCache($tenant->id);

        try {
            app(NotificationService::class)->notifyTenantStaff(
                $tenant,
                "Nueva solicitud {$application->reference_code}",
                "Solicitud por \${$amount} a {$termMonths} meses recibida.",
                "/t/{$tenant->slug}/applications/{$application->id}",
                'info',
            );
        } catch (\Throwable) {
        }

        if ($dispatchScoring) {
            EvaluateLoanRiskJob::dispatch($application->id, $tenant->id);
        }

        return $application->fresh(['applicant', 'creditProduct', 'documents', 'workflowLogs']);
    }

    /**
     * Atomically transitions a loan application across allowed workflow states.
     */
    public function transition(
        LoanApplication $application,
        LoanStatus $toStatus,
        ?User $actor = null,
        ?string $comment = null,
        array $metadata = [],
    ): LoanApplication {
        $updated = DB::transaction(function () use ($application, $toStatus, $actor, $comment, $metadata): LoanApplication {
            $locked = LoanApplication::query()->lockForUpdate()->findOrFail($application->id);
            $currentStatus = $locked->status;

            if (! $currentStatus->canTransitionTo($toStatus)) {
                throw ValidationException::withMessages([
                    'status' => "Transición inválida de {$currentStatus->label()} ({$currentStatus->value}) a {$toStatus->label()} ({$toStatus->value}).",
                ]);
            }

            if ($toStatus === LoanStatus::APPROVED) {
                $hasRejectedDocs = $locked->documents()
                    ->where('status', DocumentStatus::REJECTED->value)
                    ->exists();

                if ($hasRejectedDocs) {
                    throw ValidationException::withMessages([
                        'status' => 'No se puede aprobar la solicitud mientras existan documentos rechazados.',
                    ]);
                }
            }

            $now = now();
            $durationSeconds = $locked->status_changed_at
                ? (int) max(0, $locked->status_changed_at->diffInSeconds($now))
                : null;

            $locked->update([
                'status' => $toStatus,
                'status_changed_at' => $now,
            ]);

            WorkflowLog::create([
                'tenant_id' => $locked->tenant_id,
                'loggable_type' => LoanApplication::class,
                'loggable_id' => $locked->id,
                'from_status' => $currentStatus->value,
                'to_status' => $toStatus->value,
                'actor_id' => $actor?->id,
                'actor_name' => $actor?->name ?? 'Sistema / Motor',
                'comment' => $comment,
                'metadata' => $metadata ?: null,
                'duration_seconds' => $durationSeconds,
                'created_at' => $now,
            ]);

            return $locked;
        });

        $this->forgetMetricsCache($updated->tenant_id);

        if (in_array($toStatus, [LoanStatus::APPROVED, LoanStatus::REJECTED, LoanStatus::DISBURSED], true)) {
            try {
                $notifType = $toStatus === LoanStatus::REJECTED ? 'error' : 'success';
                app(NotificationService::class)->notifyClientForApplication(
                    $updated,
                    "Solicitud {$updated->reference_code}: {$toStatus->label()}",
                    $comment ?: "Tu solicitud ha cambiado al estado {$toStatus->label()}.",
                    $notifType,
                );
            } catch (\Throwable) {
            }
        }

        return $updated->fresh(['applicant', 'creditProduct', 'documents', 'disbursement', 'workflowLogs']);
    }

    /**
     * Updates document verification status.
     */
    public function verifyDocument(
        ApplicationDocument $document,
        DocumentStatus $status,
        ?User $actor = null,
        ?string $notes = null,
    ): ApplicationDocument {
        $document->loadMissing('loanApplication');

        if ($document->loanApplication && $document->loanApplication->status->isTerminal()) {
            throw ValidationException::withMessages([
                'status' => 'No se pueden modificar documentos de una solicitud en estado terminal.',
            ]);
        }

        $document->update([
            'status' => $status,
            'verified_by' => $status === DocumentStatus::PENDING ? null : $actor?->id,
            'verified_at' => $status === DocumentStatus::PENDING ? null : now(),
            'notes' => $notes,
        ]);

        return $document->fresh(['verifier']);
    }

    /**
     * Atomically creates a disbursement and moves an approved loan to DISBURSED.
     */
    public function disburse(LoanApplication $application, array $data, ?User $actor = null): Disbursement
    {
        $disbursement = DB::transaction(function () use ($application, $data, $actor): Disbursement {
            $locked = LoanApplication::query()->lockForUpdate()->findOrFail($application->id);

            if ($locked->status !== LoanStatus::APPROVED) {
                throw ValidationException::withMessages([
                    'status' => 'Solo se pueden desembolsar solicitudes en estado Aprobada.',
                ]);
            }

            if ($locked->disbursement()->exists()) {
                throw ValidationException::withMessages([
                    'disbursement' => 'Esta solicitud ya cuenta con un desembolso registrado.',
                ]);
            }

            $now = now();
            $transactionReference = 'TXN-'.$now->format('YmdHis').'-'.strtoupper(Str::random(6));

            $disbursement = Disbursement::create([
                'tenant_id' => $locked->tenant_id,
                'loan_application_id' => $locked->id,
                'amount' => $locked->requested_amount,
                'channel' => $data['channel'],
                'destination_account' => $data['destination_account'],
                'transaction_reference' => $transactionReference,
                'processed_by' => $actor?->id,
                'disbursed_at' => $now,
            ]);

            $this->transition(
                $locked,
                LoanStatus::DISBURSED,
                $actor,
                "Desembolso ejecutado por canal {$data['channel']} ({$transactionReference}).",
                [
                    'transaction_reference' => $transactionReference,
                    'channel' => $data['channel'],
                    'amount' => (float) $locked->requested_amount,
                ],
            );

            return $disbursement;
        });

        $this->forgetMetricsCache($disbursement->tenant_id);

        return $disbursement->fresh(['loanApplication', 'processor']);
    }

    /**
     * Atomically records the next unpaid installment payment for a disbursed loan.
     */
    public function recordInstallmentPayment(
        LoanApplication $application,
        string $paymentMethod = 'transferencia',
        ?User $actor = null,
    ): LoanPayment {
        $payment = DB::transaction(function () use ($application, $paymentMethod, $actor): LoanPayment {
            $locked = LoanApplication::withoutGlobalScopes()->lockForUpdate()->findOrFail($application->id);

            if ($locked->status !== LoanStatus::DISBURSED) {
                throw ValidationException::withMessages([
                    'payment' => 'Solo se pueden registrar pagos de cuotas para créditos desembolsados.',
                ]);
            }

            $paidCount = LoanPayment::withoutGlobalScopes()
                ->where('loan_application_id', $locked->id)
                ->count();

            $nextInstallment = $paidCount + 1;
            if ($nextInstallment > (int) $locked->term_months) {
                throw ValidationException::withMessages([
                    'payment' => 'Este microcrédito ya tiene todas sus cuotas completamente pagadas.',
                ]);
            }

            $schedule = $this->calculator->amortizationSchedule(
                (float) $locked->requested_amount,
                (float) $locked->interest_rate,
                (int) $locked->term_months,
            );
            $row = $schedule[$nextInstallment - 1] ?? null;

            $now = now();
            $refCode = 'PAY-'.$now->format('YmdHis').'-'.strtoupper(Str::random(5));

            return LoanPayment::create([
                'tenant_id' => $locked->tenant_id,
                'loan_application_id' => $locked->id,
                'installment_number' => $nextInstallment,
                'amount' => $row['payment'] ?? $locked->estimated_monthly_payment,
                'principal_amount' => $row['principal'] ?? $locked->estimated_monthly_payment,
                'interest_amount' => $row['interest'] ?? 0,
                'payment_method' => $paymentMethod,
                'reference_code' => $refCode,
                'paid_by' => $actor?->id,
                'paid_at' => $now,
            ]);
        });

        try {
            $application->loadMissing('tenant');
            app(NotificationService::class)->notifyClientForApplication(
                $application,
                "Pago de cuota #{$payment->installment_number} confirmado",
                "Recibimos tu pago de \${$payment->amount} ({$payment->reference_code}) para {$application->reference_code}.",
                'success',
            );
            if ($application->tenant) {
                app(NotificationService::class)->notifyTenantStaff(
                    $application->tenant,
                    "Cuota #{$payment->installment_number} pagada ({$application->reference_code})",
                    "Se registró un abono de \${$payment->amount} vía {$payment->payment_method}.",
                    "/t/{$application->tenant->slug}/applications/{$application->id}",
                    'success',
                );
            }
        } catch (\Throwable) {
        }

        return $payment;
    }

    /**
     * Returns tenant-scoped workflow KPIs cached for 30 seconds.
     */
    public function getTenantMetrics(Tenant $tenant): array
    {
        return Cache::remember("tenant:{$tenant->id}:metrics", 30, function () use ($tenant): array {
            $statusCountsRaw = LoanApplication::query()
                ->where('tenant_id', $tenant->id)
                ->select('status', DB::raw('COUNT(*) as aggregate'))
                ->groupBy('status')
                ->pluck('aggregate', 'status');

            $byStatus = [];
            foreach (LoanStatus::cases() as $case) {
                $byStatus[$case->value] = (int) ($statusCountsRaw[$case->value] ?? 0);
            }

            $totalDisbursed = (float) Disbursement::query()
                ->where('tenant_id', $tenant->id)
                ->sum('amount');

            $avgScore = LoanApplication::query()
                ->where('tenant_id', $tenant->id)
                ->whereNotNull('risk_score')
                ->avg('risk_score');

            $pendingJobs = 0;
            try {
                $pendingJobs = DB::table('jobs')->count();
            } catch (\Throwable) {
                $pendingJobs = 0;
            }

            return [
                'total' => array_sum($byStatus),
                'by_status' => $byStatus,
                'total_disbursed_amount' => round($totalDisbursed, 2),
                'avg_risk_score' => $avgScore !== null ? (int) round((float) $avgScore) : null,
                'pending_jobs' => $pendingJobs,
            ];
        });
    }

    public function forgetMetricsCache(int $tenantId): void
    {
        Cache::forget("tenant:{$tenantId}:metrics");
    }
}
