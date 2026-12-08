<?php

use App\Http\Controllers\Web\DashboardController;
use App\Http\Controllers\Web\LoanApplicationController;
use App\Http\Controllers\Web\TenantPortalController;
use Illuminate\Support\Facades\Route;

Route::get('/', [TenantPortalController::class, 'index'])->name('portal');

Route::prefix('t/{tenant}')
    ->middleware('tenant')
    ->name('tenant.')
    ->group(function (): void {
        Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
        Route::get('/export', [DashboardController::class, 'export'])->name('export');

        Route::get('/applications/create', [LoanApplicationController::class, 'create'])->name('applications.create');
        Route::post('/applications', [LoanApplicationController::class, 'store'])->name('applications.store');
        Route::get('/applications/{application}', [LoanApplicationController::class, 'show'])
            ->whereNumber('application')
            ->name('applications.show');

        Route::post('/applications/{application}/transition', [LoanApplicationController::class, 'transition'])
            ->whereNumber('application')
            ->name('applications.transition');

        Route::post('/applications/{application}/evaluate', [LoanApplicationController::class, 'evaluate'])
            ->whereNumber('application')
            ->name('applications.evaluate');

        Route::post('/applications/{application}/documents/{document}', [LoanApplicationController::class, 'updateDocument'])
            ->whereNumber(['application', 'document'])
            ->name('applications.documents.update');

        Route::post('/applications/{application}/disburse', [LoanApplicationController::class, 'disburse'])
            ->whereNumber('application')
            ->name('applications.disburse');
    });
