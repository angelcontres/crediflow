<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Tenant;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class HealthController extends Controller
{
    public function health(): JsonResponse
    {
        $dbStart = microtime(true);
        $dbStatus = 'ok';

        try {
            DB::select('SELECT 1');
        } catch (\Throwable) {
            $dbStatus = 'error';
        }

        $dbLatencyMs = round((microtime(true) - $dbStart) * 1000, 2);

        return response()->json([
            'status' => $dbStatus === 'ok' ? 'healthy' : 'degraded',
            'app' => config('app.name'),
            'database' => [
                'connection' => config('database.default'),
                'status' => $dbStatus,
                'latency_ms' => $dbLatencyMs,
            ],
            'timestamp' => now()->toIso8601String(),
        ], $dbStatus === 'ok' ? 200 : 503);
    }

    public function tenants(): JsonResponse
    {
        $tenants = Tenant::query()
            ->where('is_active', true)
            ->orderBy('id')
            ->get(['id', 'name', 'slug', 'primary_color', 'settings']);

        return response()->json([
            'data' => $tenants,
        ]);
    }
}
