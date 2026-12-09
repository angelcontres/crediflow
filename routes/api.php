<?php

use App\Http\Controllers\Api\ApplicantController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CreditProductController;
use App\Http\Controllers\Api\HealthController;
use App\Http\Controllers\Api\LoanApplicationController;
use App\Http\Controllers\Api\UserController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function (): void {
    // Public operational & authentication endpoints
    Route::get('/health', [HealthController::class, 'health']);
    Route::get('/tenants', [HealthController::class, 'tenants']);
    Route::post('/auth/login', [AuthController::class, 'login']);
    Route::post('/auth/register', [AuthController::class, 'register']);

    // Protected stateless Bearer token (Sanctum) + Tenant Isolation + RBAC chain
    Route::middleware(['auth:sanctum', 'tenant'])->group(function (): void {
        Route::get('/auth/me', [AuthController::class, 'me']);
        Route::post('/auth/logout', [AuthController::class, 'logout']);

        // Users (Team) CRUD — Admin only
        Route::middleware('role:admin')->group(function (): void {
            Route::get('/users', [UserController::class, 'index']);
            Route::post('/users', [UserController::class, 'store']);
            Route::get('/users/{user}', [UserController::class, 'show'])->whereNumber('user');
            Route::match(['put', 'patch'], '/users/{user}', [UserController::class, 'update'])->whereNumber('user');
            Route::delete('/users/{user}', [UserController::class, 'destroy'])->whereNumber('user');

            // Credit Products mutations — Admin only
            Route::post('/products', [CreditProductController::class, 'store']);
            Route::match(['put', 'patch'], '/products/{product}', [CreditProductController::class, 'update'])->whereNumber('product');
            Route::delete('/products/{product}', [CreditProductController::class, 'destroy'])->whereNumber('product');
        });

        // Credit Products read — All authenticated roles
        Route::get('/products', [CreditProductController::class, 'index']);
        Route::get('/products/{product}', [CreditProductController::class, 'show'])->whereNumber('product');

        // Applicants (Clients) CRUD
        Route::get('/applicants', [ApplicantController::class, 'index']);
        Route::post('/applicants', [ApplicantController::class, 'store']);
        Route::get('/applicants/{applicant}', [ApplicantController::class, 'show'])->whereNumber('applicant');
        Route::match(['put', 'patch'], '/applicants/{applicant}', [ApplicantController::class, 'update'])->whereNumber('applicant');
        Route::delete('/applicants/{applicant}', [ApplicantController::class, 'destroy'])
            ->whereNumber('applicant')
            ->middleware('role:supervisor,admin');

        // Metrics
        Route::get('/metrics', [LoanApplicationController::class, 'metrics']);

        // Loan Applications CRUD + Workflow Transitions
        Route::get('/applications', [LoanApplicationController::class, 'index']);
        Route::post('/applications', [LoanApplicationController::class, 'store']);
        Route::get('/applications/{application}', [LoanApplicationController::class, 'show'])->whereNumber('application');
        Route::match(['put', 'patch'], '/applications/{application}', [LoanApplicationController::class, 'update'])->whereNumber('application');
        Route::delete('/applications/{application}', [LoanApplicationController::class, 'destroy'])
            ->whereNumber('application')
            ->middleware('role:supervisor,admin');
        Route::match(['post', 'put'], '/applications/{application}/transition', [LoanApplicationController::class, 'transition'])->whereNumber('application');
        Route::post('/applications/{application}/evaluate', [LoanApplicationController::class, 'evaluate'])->whereNumber('application');
        Route::post('/applications/{application}/disburse', [LoanApplicationController::class, 'disburse'])
            ->whereNumber('application')
            ->middleware('role:supervisor,admin');
        Route::get('/applications/{application}/payments', [LoanApplicationController::class, 'payments'])->whereNumber('application');
        Route::post('/applications/{application}/payments', [LoanApplicationController::class, 'recordPayment'])->whereNumber('application');
    });
});
