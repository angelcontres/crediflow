<?php

namespace App\Http\Controllers\Web;

use App\Enums\LoanStatus;
use App\Http\Controllers\Controller;
use App\Models\LoanApplication;
use App\Models\Tenant;
use App\Services\LoanWorkflowService;
use App\Support\TenantContext;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        private readonly LoanWorkflowService $workflow,
        private readonly TenantContext $tenantContext,
    ) {
    }

    public function index(Request $request, Tenant $tenant): View
    {
        $activeTenant = $this->tenantContext->get() ?? $tenant;
        $selectedStatus = $request->query('status');

        $query = LoanApplication::query()
            ->with(['applicant', 'creditProduct', 'disbursement'])
            ->latest('created_at');

        if ($selectedStatus && LoanStatus::tryFrom($selectedStatus)) {
            $query->status($selectedStatus);
        } else {
            $selectedStatus = null;
        }

        $applications = $query->paginate(12)->withQueryString();
        $metrics = $this->workflow->getTenantMetrics($activeTenant);
        $allTenants = Tenant::query()->where('is_active', true)->orderBy('id')->get();

        return view('dashboard', [
            'tenant' => $activeTenant,
            'allTenants' => $allTenants,
            'metrics' => $metrics,
            'applications' => $applications,
            'statuses' => LoanStatus::cases(),
            'selectedStatus' => $selectedStatus,
        ]);
    }
}
