<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Settings\AccountController;
use App\Http\Controllers\Settings\CompanyController;
use App\Http\Controllers\Settings\UserController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () {
    // Reachable before two-factor is turned on, so privileged users can set it up.
    Route::get('settings/security', [AccountController::class, 'security'])->name('settings.security');
    Route::get('settings/profile', [AccountController::class, 'profile'])->name('settings.profile');
    Route::put('settings/locale', [AccountController::class, 'updateLocale'])->name('settings.locale');

    Route::middleware('mfa')->group(function () {
        Route::get('/', DashboardController::class)->name('dashboard');

        Route::get('settings/company', [CompanyController::class, 'edit'])->name('settings.company');
        Route::put('settings/company', [CompanyController::class, 'update'])->name('settings.company.update');

        Route::get('settings/users', [UserController::class, 'index'])->name('settings.users');
        Route::post('settings/users', [UserController::class, 'store'])->name('settings.users.store');
        Route::put('settings/users/{user}', [UserController::class, 'update'])->name('settings.users.update');
    });
});
