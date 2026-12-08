<?php

namespace App\Services;

class LoanCalculator
{
    /**
     * Calculates fixed monthly payment using the French amortization formula.
     */
    public function calculateMonthlyPayment(float $principal, float $annualRatePercent, int $termMonths): float
    {
        if ($termMonths <= 0) {
            return round($principal, 2);
        }

        $monthlyRate = ($annualRatePercent / 100) / 12;

        if ($monthlyRate <= 0.0) {
            return round($principal / $termMonths, 2);
        }

        $factor = (1 + $monthlyRate) ** $termMonths;
        $payment = $principal * ($monthlyRate * $factor) / ($factor - 1);

        return round($payment, 2);
    }

    /**
     * Calculates Debt-to-Income (DTI) ratio including the proposed loan payment.
     */
    public function calculateDtiRatio(float $monthlyExpenses, float $monthlyPayment, float $monthlyIncome): float
    {
        if ($monthlyIncome <= 0.0) {
            return 1.0;
        }

        return round(($monthlyExpenses + $monthlyPayment) / $monthlyIncome, 4);
    }
}
