<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Tenant;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;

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

        $redisEnabled = config('cache.default') === 'redis' || config('queue.default') === 'redis';
        $redisStatus = 'skipped';
        $redisLatencyMs = null;

        if ($redisEnabled) {
            $redisStart = microtime(true);
            try {
                Redis::connection()->ping();
                $redisStatus = 'ok';
            } catch (\Throwable) {
                $redisStatus = 'error';
            }
            $redisLatencyMs = round((microtime(true) - $redisStart) * 1000, 2);
        }

        $isHealthy = $dbStatus === 'ok' && ($redisStatus === 'ok' || $redisStatus === 'skipped');

        return response()->json([
            'status' => $isHealthy ? 'healthy' : 'degraded',
            'app' => config('app.name'),
            'database' => [
                'connection' => config('database.default'),
                'status' => $dbStatus,
                'latency_ms' => $dbLatencyMs,
            ],
            'redis' => [
                'status' => $redisStatus,
                'latency_ms' => $redisLatencyMs,
            ],
            'timestamp' => now()->toIso8601String(),
        ], $isHealthy ? 200 : 503);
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
