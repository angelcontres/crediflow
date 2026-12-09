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
 * Resolves the active tenant from route parameter, X-Tenant header, query string,
 * or the authenticated Sanctum API user's tenant_id, enforcing strict isolation.
 */
class ResolveTenant
{
    public function __construct(private readonly TenantContext $tenantContext) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $isApi = $request->expectsJson() || $request->is('api/*');

        $routeTenant = $request->route('tenant');
        $slug = $routeTenant instanceof Tenant
            ? $routeTenant->slug
            : (is_string($routeTenant) ? $routeTenant : null);

        $headerOrQuerySlug = $request->header('X-Tenant') ?: $request->query('tenant');
        $slug = $slug ?: (is_string($headerOrQuerySlug) ? $headerOrQuerySlug : null);
        $slug = is_string($slug) ? trim($slug) : '';

        $tenant = null;

        if ($slug !== '') {
            $cached = Cache::remember("tenant:slug:{$slug}", 300, fn () => Tenant::query()
                ->where('slug', $slug)
                ->where('is_active', true)
                ->first()
                ?->getAttributes());

            $tenant = is_array($cached) ? (new Tenant)->newFromBuilder($cached) : null;
        } elseif ($isApi && $user && $user->tenant_id) {
            $tenantId = (int) $user->tenant_id;
            $cached = Cache::remember("tenant:id:{$tenantId}", 300, fn () => Tenant::query()
                ->where('id', $tenantId)
                ->where('is_active', true)
                ->first()
                ?->getAttributes());

            $tenant = is_array($cached) ? (new Tenant)->newFromBuilder($cached) : null;
        }

        if (! $tenant) {
            if ($isApi) {
                return response()->json([
                    'message' => 'Tenant no encontrado o inactivo. Envíe un token válido o el header X-Tenant.',
                ], 404);
            }

            abort(404, 'Tenant no encontrado o inactivo.');
        }

        if ($isApi && $user && $user->tenant_id !== null && (int) $user->tenant_id !== (int) $tenant->id) {
            return response()->json([
                'message' => 'Acceso denegado: el token autenticado no pertenece a este tenant.',
            ], 403);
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
