<?php

use App\Http\Controllers\Api\ApplicantController;
use App\Http\Controllers\Api\CreditProductController;
use App\Http\Controllers\Api\HealthController;
use App\Http\Controllers\Api\LoanApplicationController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function (): void {
    Route::get('/health', [HealthController::class, 'health']);
    Route::get('/tenants', [HealthController::class, 'tenants']);

    Route::middleware('tenant')->group(function (): void {
        Route::get('/products', [CreditProductController::class, 'index']);

        Route::get('/applicants', [ApplicantController::class, 'index']);
        Route::post('/applicants', [ApplicantController::class, 'store']);

        Route::get('/metrics', [LoanApplicationController::class, 'metrics']);

        Route::get('/applications', [LoanApplicationController::class, 'index']);
        Route::post('/applications', [LoanApplicationController::class, 'store']);
        Route::get('/applications/{application}', [LoanApplicationController::class, 'show'])->whereNumber('application');
        Route::post('/applications/{application}/transition', [LoanApplicationController::class, 'transition'])->whereNumber('application');
        Route::post('/applications/{application}/evaluate', [LoanApplicationController::class, 'evaluate'])->whereNumber('application');
        Route::post('/applications/{application}/disburse', [LoanApplicationController::class, 'disburse'])->whereNumber('application');
    });
});
