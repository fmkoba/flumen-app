<?php

use App\Http\Controllers\AccountSettingsController;
use App\Http\Controllers\AdminUserController;
use App\Http\Controllers\ContractController;
use App\Http\Controllers\ContractRegistrationController;
use App\Http\Controllers\EmailVerificationController;
use App\Http\Controllers\RegistrationController;
use App\Http\Controllers\SessionController;
use App\Http\Middleware\EnsureAccountIsActive;
use App\Models\Contract;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');

Route::middleware('guest')->group(function (): void {
    Route::view('/login', 'account-form', ['registering' => false])->name('login');
    Route::post('/login', [SessionController::class, 'store'])->middleware('throttle:login')->name('login.store');
    Route::view('/register', 'account-form', ['registering' => true])->name('register');
    Route::post('/register', [RegistrationController::class, 'store'])->middleware('throttle:registration')->name('register.store');
});

Route::middleware(['auth', 'auth.session', EnsureAccountIsActive::class])->group(function (): void {
    Route::get('/email/verify', [EmailVerificationController::class, 'show'])->name('verification.notice');
    Route::get('/email/verify/{id}/{hash}', [EmailVerificationController::class, 'verify'])
        ->middleware('signed')->name('verification.verify');
    Route::post('/email/verification-notification', [EmailVerificationController::class, 'resend'])
        ->middleware('throttle:3,1,verification-send')->name('verification.send');

    Route::middleware('verified')->group(function (): void {
        Route::view('/dashboard', 'dashboard')->name('dashboard');
        Route::view('/settings', 'account-settings')->name('settings');
        Route::put('/settings/password', [AccountSettingsController::class, 'updatePassword'])
            ->middleware('throttle:6,1,account-password')->name('settings.password.update');

        Route::get('/contracts', [ContractController::class, 'index'])
            ->can('viewAny', Contract::class)->name('contracts.index');
        Route::get('/contracts/create', [ContractRegistrationController::class, 'create'])
            ->can('create', Contract::class)->name('contracts.create');
        Route::post('/contracts', [ContractRegistrationController::class, 'store'])
            ->can('create', Contract::class)->name('contracts.store');
        Route::get('/contracts/{contract}', [ContractController::class, 'show'])
            ->whereNumber('contract')->can('view', 'contract')->name('contracts.show');
        Route::patch('/contracts/{contract}', [ContractController::class, 'update'])
            ->whereNumber('contract')->can('update', 'contract')->name('contracts.update');
        Route::get('/contracts/{contract}/workbook', [ContractController::class, 'download'])
            ->whereNumber('contract')->can('view', 'contract')->name('contracts.workbook');

        Route::middleware('can:manage-users')->prefix('admin/users')->name('admin.users.')->group(function (): void {
            Route::get('/', [AdminUserController::class, 'index'])->name('index');
            Route::patch('/{user}', [AdminUserController::class, 'update'])->name('update');
        });
    });

    Route::post('/logout', [SessionController::class, 'destroy'])->name('logout');
});
