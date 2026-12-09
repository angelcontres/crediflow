<?php

namespace App\Http\Controllers\Web;

use App\Enums\LoanStatus;
use App\Enums\RiskTier;
use App\Http\Controllers\Controller;
use App\Models\CreditProduct;
use App\Models\LoanApplication;
use App\Models\Tenant;
use App\Services\LoanWorkflowService;
use App\Support\TenantContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DashboardController extends Controller
{
    public function __construct(
        private readonly LoanWorkflowService $workflow,
        private readonly TenantContext $tenantContext,
    ) {}

    public function index(Request $request, Tenant $tenant): View
    {
        $activeTenant = $this->tenantContext->get() ?? $tenant;
        [$query, $selectedStatus, $searchQuery] = $this->buildFilteredQuery($request);

        $applications = $query->paginate(12)->withQueryString();
        $metrics = $this->workflow->getTenantMetrics($activeTenant);
        $allTenants = Tenant::query()->where('is_active', true)->orderBy('id')->get();

        $riskCountsRaw = LoanApplication::query()
            ->where('tenant_id', $activeTenant->id)
            ->whereNotNull('risk_tier')
            ->select('risk_tier', DB::raw('COUNT(*) as aggregate'))
            ->groupBy('risk_tier')
            ->pluck('aggregate', 'risk_tier');

        $productVolumeRaw = CreditProduct::query()
            ->where('tenant_id', $activeTenant->id)
            ->withSum('loanApplications', 'requested_amount')
            ->orderBy('name')
            ->get();

        $analytics = [
            'funnel' => [
                'labels' => ['Recibidas', 'Revisión', 'Comité', 'Aprobadas', 'Desembolsadas', 'Rechazadas'],
                'values' => [
                    (int) ($metrics['by_status']['submitted'] ?? 0) + (int) ($metrics['by_status']['scoring'] ?? 0),
                    (int) ($metrics['by_status']['under_review'] ?? 0) + (int) ($metrics['by_status']['needs_info'] ?? 0),
                    (int) ($metrics['by_status']['pending_approval'] ?? 0),
                    (int) ($metrics['by_status']['approved'] ?? 0),
                    (int) ($metrics['by_status']['disbursed'] ?? 0),
                    (int) ($metrics['by_status']['rejected'] ?? 0),
                ],
            ],
            'risk' => [
                'labels' => ['Riesgo Bajo', 'Riesgo Medio', 'Riesgo Alto'],
                'values' => [
                    (int) ($riskCountsRaw[RiskTier::LOW->value] ?? 0),
                    (int) ($riskCountsRaw[RiskTier::MEDIUM->value] ?? 0),
                    (int) ($riskCountsRaw[RiskTier::HIGH->value] ?? 0),
                ],
            ],
            'products' => [
                'labels' => $productVolumeRaw->pluck('name')->values()->all(),
                'values' => $productVolumeRaw->map(fn ($p) => round((float) ($p->loan_applications_sum_requested_amount ?? 0), 2))->values()->all(),
            ],
        ];

        return view('dashboard', [
            'tenant' => $activeTenant,
            'allTenants' => $allTenants,
            'metrics' => $metrics,
            'analytics' => $analytics,
            'applications' => $applications,
            'statuses' => LoanStatus::cases(),
            'selectedStatus' => $selectedStatus,
            'searchQuery' => $searchQuery,
        ]);
    }

    public function export(Request $request, Tenant $tenant): StreamedResponse
    {
        $activeTenant = $this->tenantContext->get() ?? $tenant;
        [$query] = $this->buildFilteredQuery($request);
        $query->where('tenant_id', $activeTenant->id);
        $filename = sprintf('crediflow-%s-%s.csv', $activeTenant->slug, now()->format('Ymd-His'));

        return response()->streamDownload(function () use ($query): void {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, [
                'Codigo',
                'Solicitante',
                'Documento',
                'Producto',
                'Monto',
                'Plazo_Meses',
                'Cuota_Mensual',
                'Score',
                'Riesgo',
                'Estado',
                'Fecha_Creacion',
            ]);

            $query->chunk(200, function ($rows) use ($handle): void {
                foreach ($rows as $app) {
                    fputcsv($handle, [
                        $app->reference_code,
                        $app->applicant->full_name,
                        $app->applicant->document_number,
                        $app->creditProduct->name,
                        number_format((float) $app->requested_amount, 2, '.', ''),
                        $app->term_months,
                        number_format((float) $app->estimated_monthly_payment, 2, '.', ''),
                        $app->risk_score ?? '',
                        $app->risk_tier?->label() ?? '',
                        $app->status->label(),
                        $app->created_at?->toIso8601String() ?? '',
                    ]);
                }
            });

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * @return array{0: Builder<LoanApplication>, 1: ?string, 2: string}
     */
    private function buildFilteredQuery(Request $request): array
    {
        $selectedStatus = $request->query('status');
        $searchQuery = trim((string) $request->query('q', ''));

        $query = LoanApplication::query()
            ->with(['applicant', 'creditProduct', 'disbursement'])
            ->latest('created_at');

        if ($selectedStatus && LoanStatus::tryFrom($selectedStatus)) {
            $query->status($selectedStatus);
        } else {
            $selectedStatus = null;
        }

        if ($searchQuery !== '') {
            $query->where(function ($q) use ($searchQuery): void {
                $q->where('reference_code', 'like', "%{$searchQuery}%")
                    ->orWhereHas('applicant', function ($aq) use ($searchQuery): void {
                        $aq->where('full_name', 'like', "%{$searchQuery}%")
                            ->orWhere('document_number', 'like', "%{$searchQuery}%");
                    });
            });
        }

        return [$query, $selectedStatus, $searchQuery];
    }
}
