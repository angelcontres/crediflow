<?php

namespace Database\Seeders;

use App\Enums\DocumentStatus;
use App\Enums\LoanStatus;
use App\Enums\RiskTier;
use App\Enums\UserRole;
use App\Models\Applicant;
use App\Models\ApplicationDocument;
use App\Models\CreditProduct;
use App\Models\Disbursement;
use App\Models\LoanApplication;
use App\Models\Tenant;
use App\Models\User;
use App\Models\WorkflowLog;
use App\Services\LoanCalculator;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $calculator = app(LoanCalculator::class);

        $tenantsConfig = [
            [
                'name' => 'Fintech Rayo',
                'slug' => 'fintech-rayo',
                'primary_color' => '#2563eb',
                'settings' => [
                    'min_credit_score' => 520,
                    'auto_approve_max_amount' => 600,
                    'currency' => 'USD',
                ],
                'code_prefix' => 'RAYO',
            ],
            [
                'name' => 'Cooperativa Andes',
                'slug' => 'cooperativa-andes',
                'primary_color' => '#0f766e',
                'settings' => [
                    'min_credit_score' => 600,
                    'auto_approve_max_amount' => 1000,
                    'currency' => 'USD',
                ],
                'code_prefix' => 'ANDES',
            ],
            [
                'name' => 'MicroFinanzas Sol',
                'slug' => 'microfinanzas-sol',
                'primary_color' => '#d97706',
                'settings' => [
                    'min_credit_score' => 550,
                    'auto_approve_max_amount' => 800,
                    'currency' => 'USD',
                ],
                'code_prefix' => 'SOL',
            ],
        ];

        $applicantProfiles = [
            ['Camila Mendoza', '1723401120', 1450, 520, 'dependiente', 38, 'Capital para inventario de tienda de abarrotes'],
            ['Mateo Villacís', '0918823411', 2100, 750, 'independiente', 48, 'Compra de equipo de refrigeración comercial'],
            ['Valentina Rojas', '1804559123', 980, 410, 'independiente', 18, 'Ampliación de taller de confección textil'],
            ['Sebastián Paredes', '1103948122', 640, 490, 'informal', 4, 'Compra de motocicleta para entregas urbanas'],
            ['Lucía Zambrano', '1309981234', 1850, 620, 'formal', 30, 'Renovación de maquinaria de panadería'],
            ['Diego Cevallos', '0107723419', 1250, 580, 'dependiente', 22, 'Consolidación de insumos para cafetería'],
        ];

        $scenarios = [
            ['status' => LoanStatus::DISBURSED, 'amount' => 950, 'term' => 12, 'score' => 810, 'tier' => RiskTier::LOW, 'docs' => DocumentStatus::VERIFIED],
            ['status' => LoanStatus::APPROVED, 'amount' => 1400, 'term' => 18, 'score' => 765, 'tier' => RiskTier::LOW, 'docs' => DocumentStatus::VERIFIED],
            ['status' => LoanStatus::PENDING_APPROVAL, 'amount' => 1800, 'term' => 24, 'score' => 690, 'tier' => RiskTier::MEDIUM, 'docs' => DocumentStatus::VERIFIED],
            ['status' => LoanStatus::REJECTED, 'amount' => 450, 'term' => 6, 'score' => 410, 'tier' => RiskTier::HIGH, 'docs' => DocumentStatus::REJECTED],
            ['status' => LoanStatus::UNDER_REVIEW, 'amount' => 700, 'term' => 12, 'score' => 730, 'tier' => RiskTier::LOW, 'docs' => DocumentStatus::PENDING],
            ['status' => LoanStatus::NEEDS_INFO, 'amount' => 550, 'term' => 9, 'score' => 615, 'tier' => RiskTier::MEDIUM, 'docs' => DocumentStatus::REJECTED],
            ['status' => LoanStatus::SUBMITTED, 'amount' => 400, 'term' => 6, 'score' => null, 'tier' => null, 'docs' => DocumentStatus::PENDING],
        ];

        foreach ($tenantsConfig as $tIndex => $cfg) {
            $tenant = Tenant::create([
                'name' => $cfg['name'],
                'slug' => $cfg['slug'],
                'primary_color' => $cfg['primary_color'],
                'settings' => $cfg['settings'],
                'is_active' => true,
            ]);

            Cache::forget("tenant:slug:{$tenant->slug}");
            Cache::forget("tenant:{$tenant->id}:metrics");

            $password = Hash::make('password');

            $admin = User::create([
                'tenant_id' => $tenant->id,
                'name' => "Admin {$cfg['name']}",
                'email' => "admin@{$cfg['slug']}.test",
                'role' => UserRole::ADMIN,
                'password' => $password,
            ]);

            $supervisor = User::create([
                'tenant_id' => $tenant->id,
                'name' => "Supervisor {$cfg['name']}",
                'email' => "supervisor@{$cfg['slug']}.test",
                'role' => UserRole::SUPERVISOR,
                'password' => $password,
            ]);

            $analyst = User::create([
                'tenant_id' => $tenant->id,
                'name' => "Analista {$cfg['name']}",
                'email' => "analista@{$cfg['slug']}.test",
                'role' => UserRole::ANALYST,
                'password' => $password,
            ]);

            $products = [
                CreditProduct::create([
                    'tenant_id' => $tenant->id,
                    'name' => 'Microcrédito Express',
                    'code' => "{$cfg['code_prefix']}-EXP",
                    'min_amount' => 100,
                    'max_amount' => 1000,
                    'annual_interest_rate' => 18.50 + $tIndex,
                    'min_term_months' => 3,
                    'max_term_months' => 12,
                    'is_active' => true,
                ]),
                CreditProduct::create([
                    'tenant_id' => $tenant->id,
                    'name' => 'Capital de Trabajo',
                    'code' => "{$cfg['code_prefix']}-CAP",
                    'min_amount' => 500,
                    'max_amount' => 5000,
                    'annual_interest_rate' => 15.25 + $tIndex,
                    'min_term_months' => 6,
                    'max_term_months' => 24,
                    'is_active' => true,
                ]),
                CreditProduct::create([
                    'tenant_id' => $tenant->id,
                    'name' => 'Crédito Emprendedor',
                    'code' => "{$cfg['code_prefix']}-EMP",
                    'min_amount' => 300,
                    'max_amount' => 3000,
                    'annual_interest_rate' => 16.80 + $tIndex,
                    'min_term_months' => 6,
                    'max_term_months' => 18,
                    'is_active' => true,
                ]),
            ];

            $applicants = [];
            foreach ($applicantProfiles as $aIndex => $profile) {
                [$fullName, $docBase, $income, $expenses, $employment, $history, $purpose] = $profile;
                $applicants[] = [
                    'model' => Applicant::create([
                        'tenant_id' => $tenant->id,
                        'document_number' => $docBase.(string) ($tIndex + 1),
                        'full_name' => $fullName,
                        'email' => strtolower(str_replace(' ', '.', $fullName))."@{$cfg['slug']}.example",
                        'phone' => '+593 9'.(80000000 + ($tIndex * 10000) + $aIndex),
                        'monthly_income' => $income,
                        'monthly_expenses' => $expenses,
                        'employment_type' => $employment,
                        'credit_history_months' => $history,
                    ]),
                    'purpose' => $purpose,
                ];
            }

            foreach ($scenarios as $sIndex => $sc) {
                $applicantEntry = $applicants[$sIndex % count($applicants)];
                $applicant = $applicantEntry['model'];
                $product = $products[$sIndex % count($products)];

                $amount = max((float) $product->min_amount, min((float) $product->max_amount, (float) $sc['amount']));
                $term = max($product->min_term_months, min($product->max_term_months, (int) $sc['term']));
                $monthlyPayment = $calculator->calculateMonthlyPayment($amount, (float) $product->annual_interest_rate, $term);
                $baseTime = now()->subDays(10 - $sIndex)->subHours($tIndex * 2);

                $application = LoanApplication::create([
                    'tenant_id' => $tenant->id,
                    'reference_code' => sprintf('CF-%s-%02d', $cfg['code_prefix'], $sIndex + 1),
                    'applicant_id' => $applicant->id,
                    'credit_product_id' => $product->id,
                    'assigned_to' => $sIndex % 2 === 0 ? $analyst->id : $supervisor->id,
                    'requested_amount' => $amount,
                    'term_months' => $term,
                    'interest_rate' => $product->annual_interest_rate,
                    'estimated_monthly_payment' => $monthlyPayment,
                    'purpose' => $applicantEntry['purpose'],
                    'status' => $sc['status'],
                    'risk_score' => $sc['score'],
                    'risk_tier' => $sc['tier'],
                    'scoring_breakdown' => $sc['score'] !== null ? [
                        'base' => 450,
                        'dti_ratio' => $calculator->calculateDtiRatio((float) $applicant->monthly_expenses, $monthlyPayment, (float) $applicant->monthly_income),
                        'dti_factor' => $sc['score'] >= 700 ? 180 : ($sc['score'] >= 550 ? 90 : -140),
                        'credit_history_months' => $applicant->credit_history_months,
                        'history_factor' => $applicant->credit_history_months >= 24 ? 150 : -40,
                        'employment_type' => $applicant->employment_type,
                        'employment_factor' => $applicant->employment_type === 'formal' ? 100 : 60,
                        'income_coverage_factor' => $sc['score'] >= 700 ? 120 : 10,
                        'final_score' => $sc['score'],
                    ] : null,
                    'status_changed_at' => $baseTime->copy()->addMinutes(45),
                ]);

                foreach (['id_card', 'income_proof', 'bank_statement'] as $docIndex => $docType) {
                    $docStatus = match (true) {
                        $sc['docs'] === DocumentStatus::VERIFIED => DocumentStatus::VERIFIED,
                        $sc['docs'] === DocumentStatus::REJECTED && $docIndex === 1 => DocumentStatus::REJECTED,
                        $sc['docs'] === DocumentStatus::REJECTED => DocumentStatus::VERIFIED,
                        default => DocumentStatus::PENDING,
                    };

                    ApplicationDocument::create([
                        'tenant_id' => $tenant->id,
                        'loan_application_id' => $application->id,
                        'document_type' => $docType,
                        'file_reference' => "uploads/{$tenant->slug}/{$application->reference_code}/{$docType}.pdf",
                        'status' => $docStatus,
                        'verified_by' => $docStatus === DocumentStatus::PENDING ? null : $analyst->id,
                        'verified_at' => $docStatus === DocumentStatus::PENDING ? null : $baseTime->copy()->addMinutes(20),
                        'notes' => $docStatus === DocumentStatus::REJECTED ? 'Documento ilegible o desactualizado; requiere nueva carga.' : null,
                    ]);
                }

                $this->seedLogsForStatus($tenant, $application, $sc['status'], $analyst, $supervisor, $admin, $baseTime);

                if ($sc['status'] === LoanStatus::DISBURSED) {
                    Disbursement::create([
                        'tenant_id' => $tenant->id,
                        'loan_application_id' => $application->id,
                        'amount' => $amount,
                        'channel' => 'transferencia_inmediata',
                        'destination_account' => 'CTA-2200'.str_pad((string) $application->id, 6, '0', STR_PAD_LEFT),
                        'transaction_reference' => 'TXN-'.$cfg['code_prefix'].'-'.str_pad((string) $application->id, 5, '0', STR_PAD_LEFT),
                        'processed_by' => $admin->id,
                        'disbursed_at' => $baseTime->copy()->addMinutes(95),
                    ]);
                }
            }
        }

        // Standalone client user (no tenant) linked to demo applicant Camila Mendoza
        User::withoutGlobalScopes()->updateOrCreate(
            ['email' => 'cliente@crediflow.test'],
            [
                'tenant_id' => null,
                'name' => 'Camila Mendoza',
                'document_number' => '17234011201',
                'role' => UserRole::CLIENT,
                'password' => Hash::make('password'),
            ],
        );
    }

    private function seedLogsForStatus(
        Tenant $tenant,
        LoanApplication $application,
        LoanStatus $targetStatus,
        User $analyst,
        User $supervisor,
        User $admin,
        Carbon $baseTime,
    ): void {
        $steps = match ($targetStatus) {
            LoanStatus::SUBMITTED => [
                [null, LoanStatus::SUBMITTED, null, 'Sistema / Portal', 'Solicitud recibida y encolada para scoring.', null, 0],
            ],
            LoanStatus::UNDER_REVIEW => [
                [null, LoanStatus::SUBMITTED, null, 'Sistema / Portal', 'Solicitud recibida.', null, 0],
                [LoanStatus::SUBMITTED, LoanStatus::SCORING, null, 'Motor de Riesgo', 'Evaluación automática de scoring iniciada.', 4, 2],
                [LoanStatus::SCORING, LoanStatus::UNDER_REVIEW, null, 'Motor de Riesgo', 'Score aprobado; pasa a revisión documental.', 3, 5],
            ],
            LoanStatus::NEEDS_INFO => [
                [null, LoanStatus::SUBMITTED, null, 'Sistema / Portal', 'Solicitud recibida.', null, 0],
                [LoanStatus::SUBMITTED, LoanStatus::SCORING, null, 'Motor de Riesgo', 'Evaluación de riesgo ejecutada.', 5, 2],
                [LoanStatus::SCORING, LoanStatus::UNDER_REVIEW, null, 'Motor de Riesgo', 'Enviada a revisión documental.', 2, 4],
                [LoanStatus::UNDER_REVIEW, LoanStatus::NEEDS_INFO, $analyst, $analyst->name, 'Comprobante de ingresos incompleto, se solicita subsanación.', 1420, 28],
            ],
            LoanStatus::PENDING_APPROVAL => [
                [null, LoanStatus::SUBMITTED, null, 'Sistema / Portal', 'Solicitud recibida.', null, 0],
                [LoanStatus::SUBMITTED, LoanStatus::SCORING, null, 'Motor de Riesgo', 'Scoring calculado.', 3, 2],
                [LoanStatus::SCORING, LoanStatus::PENDING_APPROVAL, null, 'Motor de Riesgo', 'Monto supera umbral automático; escalado a comité.', 2, 4],
            ],
            LoanStatus::APPROVED => [
                [null, LoanStatus::SUBMITTED, null, 'Sistema / Portal', 'Solicitud recibida.', null, 0],
                [LoanStatus::SUBMITTED, LoanStatus::SCORING, null, 'Motor de Riesgo', 'Scoring calculado.', 4, 2],
                [LoanStatus::SCORING, LoanStatus::UNDER_REVIEW, null, 'Motor de Riesgo', 'Pasa a revisión documental.', 2, 4],
                [LoanStatus::UNDER_REVIEW, LoanStatus::APPROVED, $supervisor, $supervisor->name, 'Documentación verificada y capacidad de pago aprobada.', 1850, 35],
            ],
            LoanStatus::DISBURSED => [
                [null, LoanStatus::SUBMITTED, null, 'Sistema / Portal', 'Solicitud recibida.', null, 0],
                [LoanStatus::SUBMITTED, LoanStatus::SCORING, null, 'Motor de Riesgo', 'Scoring calculado.', 3, 2],
                [LoanStatus::SCORING, LoanStatus::UNDER_REVIEW, null, 'Motor de Riesgo', 'Pasa a revisión documental.', 2, 4],
                [LoanStatus::UNDER_REVIEW, LoanStatus::APPROVED, $supervisor, $supervisor->name, 'Aprobación final otorgada.', 1620, 31],
                [LoanStatus::APPROVED, LoanStatus::DISBURSED, $admin, $admin->name, 'Fondos transferidos vía canal inmediato.', 3840, 95],
            ],
            LoanStatus::REJECTED => [
                [null, LoanStatus::SUBMITTED, null, 'Sistema / Portal', 'Solicitud recibida.', null, 0],
                [LoanStatus::SUBMITTED, LoanStatus::SCORING, null, 'Motor de Riesgo', 'Scoring calculado.', 4, 2],
                [LoanStatus::SCORING, LoanStatus::REJECTED, null, 'Motor de Riesgo', 'Score por debajo del mínimo configurado por la entidad.', 2, 4],
            ],
            default => [],
        };

        foreach ($steps as [$from, $to, $actor, $actorName, $comment, $duration, $offsetMinutes]) {
            WorkflowLog::create([
                'tenant_id' => $tenant->id,
                'loggable_type' => LoanApplication::class,
                'loggable_id' => $application->id,
                'from_status' => $from?->value,
                'to_status' => $to->value,
                'actor_id' => $actor?->id,
                'actor_name' => $actorName,
                'comment' => $comment,
                'duration_seconds' => $duration,
                'created_at' => $baseTime->copy()->addMinutes($offsetMinutes),
            ]);
        }
    }
}
