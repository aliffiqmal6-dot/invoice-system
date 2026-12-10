<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\PublicDocumentController;
use App\Http\Controllers\Sales\BookingFormController;
use App\Http\Controllers\Sales\CustomerController;
use App\Http\Controllers\Sales\InvoiceController;
use App\Http\Controllers\Sales\ProductController;
use App\Http\Controllers\Sales\QuotationController;
use App\Http\Controllers\Settings\AccountController;
use App\Http\Controllers\Settings\CompanyController;
use App\Http\Controllers\Settings\UserController;
use Illuminate\Support\Facades\Route;

// Client links: no sign-in, rate limited, unguessable expiring token.
Route::middleware('throttle:30,1')->prefix('d/{token}')->group(function () {
    Route::get('/', [PublicDocumentController::class, 'show'])->name('public.document');
    Route::get('pdf', [PublicDocumentController::class, 'pdf'])->name('public.document.pdf');
    Route::post('accept', [PublicDocumentController::class, 'accept'])->middleware('throttle:5,1')->name('public.document.accept');
});

Route::middleware('auth')->group(function () {
    // Reachable before two-factor is turned on, so privileged users can set it up.
    Route::get('settings/security', [AccountController::class, 'security'])->name('settings.security');
    Route::get('settings/profile', [AccountController::class, 'profile'])->name('settings.profile');
    Route::put('settings/locale', [AccountController::class, 'updateLocale'])->name('settings.locale');

    Route::middleware('mfa')->group(function () {
        Route::get('/', DashboardController::class)->name('dashboard');
        Route::inertia('more', 'more')->name('more');
        Route::post('booking-form/parse', [BookingFormController::class, 'parse'])->middleware('throttle:30,1')->name('booking-form.parse');

        Route::resource('customers', CustomerController::class)->except('destroy');
        Route::resource('products', ProductController::class)->except(['show', 'destroy']);

        foreach (['quotations' => QuotationController::class, 'invoices' => InvoiceController::class] as $name => $controller) {
            $param = rtrim($name, 's');
            Route::resource($name, $controller);
            Route::prefix("{$name}/{{$param}}")->name("{$name}.")->controller($controller)->group(function () {
                Route::post('issue', 'issue')->name('issue');
                Route::get('revise', 'revise')->name('revise');
                Route::put('revise', 'reviseUpdate')->name('revise.update');
                Route::post('duplicate', 'duplicate')->name('duplicate');
                Route::get('pdf', 'pdf')->name('pdf');
                Route::post('share', 'share')->name('share');
                Route::post('delivered', 'delivered')->name('delivered');
                Route::delete('links/{link}', 'revoke')->name('links.revoke');
            });
        }

        Route::post('quotations/{quotation}/accept', [QuotationController::class, 'accept'])->name('quotations.accept');
        Route::post('quotations/{quotation}/reject', [QuotationController::class, 'reject'])->name('quotations.reject');
        Route::post('quotations/{quotation}/convert', [QuotationController::class, 'convert'])->name('quotations.convert');
        Route::post('invoices/{invoice}/void', [InvoiceController::class, 'void'])->name('invoices.void');

        Route::get('settings/company', [CompanyController::class, 'edit'])->name('settings.company');
        Route::put('settings/company', [CompanyController::class, 'update'])->name('settings.company.update');
        Route::post('settings/company/logo', [CompanyController::class, 'uploadLogo'])->name('settings.company.logo');
        Route::delete('settings/company/logo', [CompanyController::class, 'removeLogo'])->name('settings.company.logo.remove');
        Route::get('settings/company/logo', [CompanyController::class, 'showLogo'])->name('settings.company.logo.show');

        Route::get('settings/users', [UserController::class, 'index'])->name('settings.users');
        Route::post('settings/users', [UserController::class, 'store'])->name('settings.users.store');
        Route::put('settings/users/{user}', [UserController::class, 'update'])->name('settings.users.update');
    });
});
