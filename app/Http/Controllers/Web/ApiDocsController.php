<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

class ApiDocsController extends Controller
{
    public function index(): View
    {
        return view('api.docs');
    }

    public function openapi(): JsonResponse
    {
        return response()->json([
            'openapi' => '3.0.3',
            'info' => [
                'title' => 'CrediFlow REST API v1',
                'version' => '1.0.0',
                'description' => 'API stateless multi-tenant con Laravel Sanctum (Bearer), aislamiento TenantScope y control RBAC (401/403).',
            ],
            'servers' => [
                ['url' => url('/api/v1')],
            ],
            'components' => [
                'securitySchemes' => [
                    'bearerAuth' => [
                        'type' => 'http',
                        'scheme' => 'bearer',
                    ],
                ],
            ],
            'paths' => [
                '/health' => ['get' => ['summary' => 'Healthcheck y latencia de BD']],
                '/tenants' => ['get' => ['summary' => 'Lista entidades activas']],
                '/auth/login' => ['post' => ['summary' => 'Autenticación y emisión de token Bearer Sanctum']],
                '/auth/register' => ['post' => ['summary' => 'Registro de operador con token Bearer']],
                '/auth/me' => ['get' => ['summary' => 'Usuario autenticado y tenant resuelto', 'security' => [['bearerAuth' => []]]]],
                '/auth/logout' => ['post' => ['summary' => 'Revoca token Bearer actual', 'security' => [['bearerAuth' => []]]]],
                '/users' => [
                    'get' => ['summary' => 'Listar equipo (Admin)', 'security' => [['bearerAuth' => []]]],
                    'post' => ['summary' => 'Crear usuario (Admin)', 'security' => [['bearerAuth' => []]]],
                ],
                '/products' => [
                    'get' => ['summary' => 'Listar productos de crédito', 'security' => [['bearerAuth' => []]]],
                    'post' => ['summary' => 'Crear producto (Admin)', 'security' => [['bearerAuth' => []]]],
                ],
                '/applicants' => [
                    'get' => ['summary' => 'Listar clientes del tenant', 'security' => [['bearerAuth' => []]]],
                    'post' => ['summary' => 'Registrar cliente', 'security' => [['bearerAuth' => []]]],
                ],
                '/metrics' => ['get' => ['summary' => 'KPIs del tenant cacheados 30s', 'security' => [['bearerAuth' => []]]]],
                '/applications' => [
                    'get' => ['summary' => 'Listar solicitudes de microcrédito', 'security' => [['bearerAuth' => []]]],
                    'post' => ['summary' => 'Crear solicitud + KYC + scoring', 'security' => [['bearerAuth' => []]]],
                ],
                '/applications/{id}/transition' => ['post' => ['summary' => 'Transición de estado (Aprobar/Rechazar: Supervisor/Admin)', 'security' => [['bearerAuth' => []]]]],
                '/applications/{id}/disburse' => ['post' => ['summary' => 'Desembolso único y atómico (Supervisor/Admin)', 'security' => [['bearerAuth' => []]]]],
                '/applications/{id}/payments' => [
                    'get' => ['summary' => 'Listar pagos de cuotas de un crédito', 'security' => [['bearerAuth' => []]]],
                    'post' => ['summary' => 'Registrar pago de siguiente cuota', 'security' => [['bearerAuth' => []]]],
                ],
            ],
        ]);
    }
}
