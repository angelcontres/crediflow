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

    /**
     * Generates a month-by-month French amortization schedule.
     *
     * @return array<int, array{installment: int, payment: float, principal: float, interest: float, balance: float}>
     */
    public function amortizationSchedule(float $principal, float $annualRatePercent, int $termMonths): array
    {
        if ($principal <= 0.0 || $termMonths <= 0) {
            return [];
        }

        $monthlyRate = ($annualRatePercent / 100) / 12;
        $fixedPayment = $this->calculateMonthlyPayment($principal, $annualRatePercent, $termMonths);
        $balance = round($principal, 2);
        $schedule = [];

        for ($i = 1; $i <= $termMonths; $i++) {
            $interest = round($balance * $monthlyRate, 2);
            $principalPaid = $i === $termMonths
                ? round($balance, 2)
                : round(min($balance, $fixedPayment - $interest), 2);
            $payment = round($principalPaid + $interest, 2);
            $balance = max(0.0, round($balance - $principalPaid, 2));

            $schedule[] = [
                'installment' => $i,
                'payment' => $payment,
                'principal' => $principalPaid,
                'interest' => $interest,
                'balance' => $balance,
            ];
        }

        return $schedule;
    }
}
