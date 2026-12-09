<?php

use App\Http\Controllers\Web\ApiDocsController;
use App\Http\Controllers\Web\ApplicantController;
use App\Http\Controllers\Web\AuthController;
use App\Http\Controllers\Web\ClientPortalController;
use App\Http\Controllers\Web\CreditProductController;
use App\Http\Controllers\Web\DashboardController;
use App\Http\Controllers\Web\LoanApplicationController;
use App\Http\Controllers\Web\NotificationController;
use App\Http\Controllers\Web\PublicLoanController;
use App\Http\Controllers\Web\ReceiptController;
use App\Http\Controllers\Web\TenantPortalController;
use App\Http\Controllers\Web\TenantSettingsController;
use App\Http\Controllers\Web\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/', [TenantPortalController::class, 'index'])->name('portal');
Route::get('/solicitar', [PublicLoanController::class, 'create'])->name('public.apply');
Route::post('/solicitar', [PublicLoanController::class, 'store'])->name('public.apply.store');
Route::get('/seguimiento', [PublicLoanController::class, 'track'])->name('public.track');
Route::get('/api/docs', [ApiDocsController::class, 'index'])->name('api.docs');
Route::get('/api/openapi.json', [ApiDocsController::class, 'openapi'])->name('api.openapi');

Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');
Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
Route::post('/register', [AuthController::class, 'register'])->name('register.store');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

Route::middleware('auth')->group(function (): void {
    Route::get('/comprobante/{referenceCode}', [ReceiptController::class, 'show'])->name('receipt.show');
    Route::post('/notificaciones/leer', [NotificationController::class, 'markAllRead'])->name('notifications.read');

    Route::prefix('mi-cuenta')->name('client.')->group(function (): void {
        Route::get('/', [ClientPortalController::class, 'index'])->name('dashboard');
        Route::put('/perfil', [ClientPortalController::class, 'updateProfile'])->name('profile.update');
        Route::post('/solicitar', [ClientPortalController::class, 'storeApplication'])->name('apply.store');
        Route::post('/creditos/{referenceCode}/pagar', [ClientPortalController::class, 'payInstallment'])->name('payments.store');
    });
});

Route::prefix('t/{tenant}')
    ->middleware('tenant')
    ->name('tenant.')
    ->group(function (): void {
        Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
        Route::get('/export', [DashboardController::class, 'export'])->name('export');

        // Users (Team) CRUD — Admin only
        Route::middleware(['auth', 'role:admin'])->group(function (): void {
            Route::get('/users', [UserController::class, 'index'])->name('users.index');
            Route::post('/users', [UserController::class, 'store'])->name('users.store');
            Route::put('/users/{user}', [UserController::class, 'update'])->whereNumber('user')->name('users.update');
            Route::delete('/users/{user}', [UserController::class, 'destroy'])->whereNumber('user')->name('users.destroy');

            // Credit Products mutations — Admin only
            Route::post('/products', [CreditProductController::class, 'store'])->name('products.store');
            Route::put('/products/{product}', [CreditProductController::class, 'update'])->whereNumber('product')->name('products.update');
            Route::delete('/products/{product}', [CreditProductController::class, 'destroy'])->whereNumber('product')->name('products.destroy');

            // Tenant White-Label Settings — Admin only
            Route::get('/settings', [TenantSettingsController::class, 'edit'])->name('settings.edit');
            Route::put('/settings', [TenantSettingsController::class, 'update'])->name('settings.update');
        });

        // Credit Products read
        Route::get('/products', [CreditProductController::class, 'index'])->name('products.index');

        // Applicants (Clients) CRUD
        Route::get('/applicants', [ApplicantController::class, 'index'])->name('applicants.index');
        Route::post('/applicants', [ApplicantController::class, 'store'])->name('applicants.store');
        Route::put('/applicants/{applicant}', [ApplicantController::class, 'update'])->whereNumber('applicant')->name('applicants.update');
        Route::delete('/applicants/{applicant}', [ApplicantController::class, 'destroy'])
            ->whereNumber('applicant')
            ->middleware(['auth', 'role:supervisor,admin'])
            ->name('applicants.destroy');

        // Loan Applications CRUD + Workflow
        Route::get('/applications/create', [LoanApplicationController::class, 'create'])->name('applications.create');
        Route::post('/applications', [LoanApplicationController::class, 'store'])->name('applications.store');
        Route::get('/applications/{application}', [LoanApplicationController::class, 'show'])
            ->whereNumber('application')
            ->name('applications.show');
        Route::put('/applications/{application}', [LoanApplicationController::class, 'update'])
            ->whereNumber('application')
            ->name('applications.update');
        Route::delete('/applications/{application}', [LoanApplicationController::class, 'destroy'])
            ->whereNumber('application')
            ->middleware(['auth', 'role:supervisor,admin'])
            ->name('applications.destroy');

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
            ->middleware(['auth', 'role:supervisor,admin'])
            ->name('applications.disburse');

        Route::post('/applications/{application}/payments', [LoanApplicationController::class, 'recordPayment'])
            ->whereNumber('application')
            ->middleware(['auth', 'role:supervisor,admin'])
            ->name('applications.payments.store');
    });
