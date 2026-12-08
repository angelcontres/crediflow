<?php

namespace App\Http\Middleware;

use App\Models\Tenant;
use App\Support\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * Resolves the active tenant from route parameter, X-Tenant header, or query string.
 */
class ResolveTenant
{
    public function __construct(private readonly TenantContext $tenantContext)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        $routeTenant = $request->route('tenant');
        $slug = $routeTenant instanceof Tenant
            ? $routeTenant->slug
            : (is_string($routeTenant) ? $routeTenant : null);

        $slug = $slug ?: ($request->header('X-Tenant') ?: $request->query('tenant'));
        $slug = is_string($slug) ? trim($slug) : '';

        $cached = $slug !== ''
            ? Cache::remember("tenant:slug:{$slug}", 300, fn () => Tenant::query()
                ->where('slug', $slug)
                ->where('is_active', true)
                ->first()
                ?->getAttributes())
            : null;

        $tenant = is_array($cached) ? (new Tenant())->newFromBuilder($cached) : null;

        if (! $tenant) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'message' => 'Tenant no encontrado o inactivo. Envíe el header X-Tenant válido.',
                ], 404);
            }

            abort(404, 'Tenant no encontrado o inactivo.');
        }

        $this->tenantContext->set($tenant);
        View::share('currentTenant', $tenant);

        return $next($request);
    }

    public function terminate(Request $request, Response $response): void
    {
        $this->tenantContext->clear();
        View::share('currentTenant', null);
    }
}
