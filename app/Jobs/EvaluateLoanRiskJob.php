<?php

namespace App\Jobs;

use App\Enums\LoanStatus;
use App\Enums\RiskTier;
use App\Models\LoanApplication;
use App\Models\Tenant;
use App\Services\LoanCalculator;
use App\Services\LoanWorkflowService;
use App\Support\TenantContext;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class EvaluateLoanRiskJob implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public int $loanApplicationId,
        public int $tenantId,
    ) {
    }

    public function handle(
        TenantContext $tenantContext,
        LoanWorkflowService $workflow,
        LoanCalculator $calculator,
    ): void {
        $tenant = Tenant::query()->find($this->tenantId);
        if (! $tenant) {
            return;
        }

        $tenantContext->set($tenant);

        try {
            $application = LoanApplication::query()
                ->with(['applicant', 'creditProduct'])
                ->find($this->loanApplicationId);

            if (! $application || $application->status !== LoanStatus::SUBMITTED) {
                return;
            }

            $application = $workflow->transition(
                $application,
                LoanStatus::SCORING,
                null,
                'Inicio de evaluación automática de riesgo crediticio.',
            );

            $applicant = $application->applicant;
            $dti = $calculator->calculateDtiRatio(
                (float) $applicant->monthly_expenses,
                (float) $application->estimated_monthly_payment,
                (float) $applicant->monthly_income,
            );

            $dtiFactor = match (true) {
                $dti <= 0.35 => 180,
                $dti <= 0.50 => 90,
                $dti <= 0.65 => 0,
                default => -140,
            };

            $historyMonths = (int) $applicant->credit_history_months;
            $historyFactor = match (true) {
                $historyMonths >= 36 => 150,
                $historyMonths >= 12 => 80,
                $historyMonths >= 6 => 30,
                default => -40,
            };

            $employmentFactor = match (strtolower((string) $applicant->employment_type)) {
                'formal', 'dependiente' => 100,
                'independiente', 'self_employed' => 60,
                'informal' => -30,
                default => 20,
            };

            $netIncome = $applicant->netMonthlyIncome();
            $monthlyPayment = (float) $application->estimated_monthly_payment;
            $coverageFactor = match (true) {
                $monthlyPayment > 0 && $netIncome >= $monthlyPayment * 2.5 => 120,
                $monthlyPayment > 0 && $netIncome >= $monthlyPayment * 1.5 => 60,
                $monthlyPayment > 0 && $netIncome >= $monthlyPayment => 10,
                default => -100,
            };

            $base = 450;
            $rawScore = $base + $dtiFactor + $historyFactor + $employmentFactor + $coverageFactor;
            $score = max(0, min(1000, $rawScore));

            $tier = match (true) {
                $score >= 720 => RiskTier::LOW,
                $score >= 520 => RiskTier::MEDIUM,
                default => RiskTier::HIGH,
            };

            $breakdown = [
                'base' => $base,
                'dti_ratio' => $dti,
                'dti_factor' => $dtiFactor,
                'credit_history_months' => $historyMonths,
                'history_factor' => $historyFactor,
                'employment_type' => $applicant->employment_type,
                'employment_factor' => $employmentFactor,
                'income_coverage_factor' => $coverageFactor,
                'final_score' => $score,
            ];

            $application->update([
                'risk_score' => $score,
                'risk_tier' => $tier,
                'scoring_breakdown' => $breakdown,
            ]);

            $minScore = (int) $tenant->setting('min_credit_score', 550);
            $autoMax = (float) $tenant->setting('auto_approve_max_amount', 800);

            if ($score < $minScore) {
                $workflow->transition(
                    $application,
                    LoanStatus::REJECTED,
                    null,
                    "Score ({$score}) por debajo del mínimo configurado ({$minScore}).",
                    ['score' => $score, 'min_credit_score' => $minScore],
                );
            } elseif ((float) $application->requested_amount > $autoMax) {
                $workflow->transition(
                    $application,
                    LoanStatus::PENDING_APPROVAL,
                    null,
                    "Score aprobado ({$score}); monto supera límite de revisión estándar ({$autoMax}) y pasa a comité.",
                    ['score' => $score, 'auto_approve_max_amount' => $autoMax],
                );
            } else {
                $workflow->transition(
                    $application,
                    LoanStatus::UNDER_REVIEW,
                    null,
                    "Score aprobado ({$score} - {$tier->label()}); pasa a revisión documental.",
                    ['score' => $score, 'risk_tier' => $tier->value],
                );
            }
        } finally {
            $tenantContext->clear();
        }
    }
}
