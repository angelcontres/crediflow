<?php

namespace App\Http\Middleware;

use App\Enums\UserRole;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Enforces Role-Based Access Control (RBAC) across API (401/403 JSON) and Web routes.
 */
class EnsureUserHasRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();
        $isApi = $request->expectsJson() || $request->is('api/*');

        if (! $user) {
            if ($isApi) {
                return response()->json([
                    'message' => 'No autenticado. Envía un token Bearer válido.',
                ], 401);
            }

            return redirect()->guest(route('login'));
        }

        $userRole = $user->role instanceof UserRole
            ? $user->role->value
            : (string) $user->role;

        if (! in_array($userRole, $roles, true)) {
            $allowed = implode(', ', $roles);

            if ($isApi) {
                return response()->json([
                    'message' => "Acceso denegado (RBAC): se requiere rol [{$allowed}]. Tu rol actual es [{$userRole}].",
                ], 403);
            }

            abort(403, "No tienes permisos suficientes para esta acción (requiere rol: {$allowed}).");
        }

        return $next($request);
    }
}
