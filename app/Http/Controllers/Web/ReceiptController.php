<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\LoanApplication;
use App\Services\LoanCalculator;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReceiptController extends Controller
{
    public function show(Request $request, string $referenceCode, LoanCalculator $calculator): View
    {
        $user = $request->user();

        $application = LoanApplication::withoutGlobalScopes()
            ->with(['tenant', 'applicant', 'creditProduct', 'disbursement', 'payments'])
            ->where('reference_code', strtoupper(trim($referenceCode)))
            ->firstOrFail();

        // Enforce ownership or same-tenant staff access
        $isSameTenantStaff = $user->tenant_id !== null && (int) $user->tenant_id === (int) $application->tenant_id;
        $isOwnerClient = $application->applicant && (
            strtolower((string) $application->applicant->email) === strtolower((string) $user->email)
            || ($user->document_number && $application->applicant->document_number === $user->document_number)
        );

        if (! $isSameTenantStaff && ! $isOwnerClient) {
            abort(403, 'No tienes permiso para ver este comprobante.');
        }

        $schedule = $calculator->amortizationSchedule(
            (float) $application->requested_amount,
            (float) $application->interest_rate,
            (int) $application->term_months,
        );

        $paidTotal = (float) $application->payments->sum('amount');
        $totalExpected = array_sum(array_column($schedule, 'payment'));

        return view('receipts.loan', [
            'application' => $application,
            'schedule' => $schedule,
            'paidTotal' => round($paidTotal, 2),
            'remainingTotal' => max(0, round($totalExpected - $paidTotal, 2)),
        ]);
    }
}
