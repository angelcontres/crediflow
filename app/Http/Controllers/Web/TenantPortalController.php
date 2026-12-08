<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Tenant;
use Illuminate\View\View;

class TenantPortalController extends Controller
{
    public function index(): View
    {
        $tenants = Tenant::query()
            ->where('is_active', true)
            ->withCount(['loanApplications', 'applicants', 'creditProducts'])
            ->orderBy('id')
            ->get();

        return view('portal', [
            'tenants' => $tenants,
        ]);
    }
}
