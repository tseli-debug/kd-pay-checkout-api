<?php

use App\Http\Controllers\AdminDashboardController;
use App\Http\Controllers\AdminInvitationController;
use App\Http\Controllers\AdminMerchantAccountController;
use App\Http\Controllers\AdminRegistrationController;
use App\Http\Controllers\DeveloperCredentialController;
use App\Http\Controllers\MerchantAccountController;
use App\Http\Controllers\MerchantPasswordController;
use App\Http\Controllers\MerchantPortalController;
use App\Http\Controllers\MerchantRegistrationController;
use App\Http\Controllers\MerchantSessionController;
use App\Http\Middleware\EnsureMerchantIsActive;
use App\Http\Middleware\EnsureUserRole;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('merchant.home');
})->name('home');

Route::get('/developers', function () {
    if (auth()->check()) {
        return redirect()->route(auth()->user()->isAdmin() ? 'admin.dashboard' : 'developer.dashboard');
    }

    return redirect()->route('developer.register');
})->name('developers');

Route::middleware('guest')->group(function () {
    Route::get('/login', [MerchantSessionController::class, 'create'])->name('login');
    Route::post('/login', [MerchantSessionController::class, 'store'])->middleware('throttle:10,1');
    Route::get('/register', [MerchantRegistrationController::class, 'create'])->name('register');
    Route::post('/register', [MerchantRegistrationController::class, 'store'])->middleware('throttle:10,1');
    Route::get('/developers/register', [MerchantRegistrationController::class, 'create'])->name('developer.register');
    Route::post('/developers/register', [MerchantRegistrationController::class, 'store'])->middleware('throttle:10,1')->name('developer.register.store');
    Route::get('/developers/login', [MerchantSessionController::class, 'create'])->name('developer.login');
    Route::post('/developers/login', [MerchantSessionController::class, 'store'])->middleware('throttle:10,1')->name('developer.login.store');
    Route::get('/forgot-password', [MerchantPasswordController::class, 'request'])->name('password.request');
    Route::post('/forgot-password', [MerchantPasswordController::class, 'email'])->middleware('throttle:5,1')->name('password.email');
    Route::get('/reset-password/{token}', [MerchantPasswordController::class, 'edit'])->name('password.reset');
    Route::post('/reset-password', [MerchantPasswordController::class, 'update'])->middleware('throttle:10,1')->name('password.update');
    Route::get('/admin/login', [MerchantSessionController::class, 'create'])->name('admin.login');
    Route::post('/admin/login', [MerchantSessionController::class, 'store'])->middleware('throttle:10,1')->name('admin.login.store');
    Route::get('/admin/register', [AdminRegistrationController::class, 'create'])->name('admin.register');
    Route::post('/admin/register', [AdminRegistrationController::class, 'store'])->middleware('throttle:5,1')->name('admin.register.store');
    Route::get('/admin/register/{token}', [AdminRegistrationController::class, 'createFromInvitation'])->name('admin.register.invite');
    Route::post('/admin/register/{token}', [AdminRegistrationController::class, 'storeFromInvitation'])->middleware('throttle:5,1')->name('admin.register.invite.store');
});
Route::middleware(['auth', EnsureMerchantIsActive::class])->group(function () {
    Route::post('/logout', [MerchantSessionController::class, 'destroy'])->name('logout');
    Route::get('/dashboard', [MerchantPortalController::class, 'dashboard'])->name('dashboard');
    Route::get('/admin', [AdminDashboardController::class, 'index'])->middleware(EnsureUserRole::class.':admin')->name('admin.dashboard');
    Route::get('/admin/activity', [AdminDashboardController::class, 'activity'])->middleware(EnsureUserRole::class.':admin')->name('admin.activity');
    Route::get('/admin/payment-links', [AdminDashboardController::class, 'links'])->middleware(EnsureUserRole::class.':admin')->name('admin.links');
    Route::get('/admin/merchant-accounts', [AdminMerchantAccountController::class, 'index'])->middleware(EnsureUserRole::class.':admin')->name('admin.merchant-accounts');
    Route::post('/admin/merchant-accounts/{account}/verify', [AdminMerchantAccountController::class, 'verify'])->middleware(EnsureUserRole::class.':admin')->name('admin.merchant-accounts.verify');
    Route::post('/admin/invitations', [AdminInvitationController::class, 'store'])->middleware([EnsureUserRole::class.':admin', 'throttle:5,1'])->name('admin.invitations.store');

    Route::middleware(EnsureUserRole::class.':developer')->group(function () {
        Route::get('/transactions', [MerchantPortalController::class, 'transactions'])->name('merchant.transactions');
        Route::get('/payment-links', [MerchantPortalController::class, 'links'])->name('merchant.links');
        Route::post('/payment-links', [MerchantPortalController::class, 'storeLink'])->name('merchant.links.store');
        Route::get('/settings', [MerchantPortalController::class, 'settings'])->name('merchant.settings');
        Route::patch('/settings', [MerchantPortalController::class, 'updateSettings'])->name('merchant.settings.update');
        Route::get('/withdrawals', [MerchantPortalController::class, 'withdrawals'])->name('merchant.withdrawals');

        Route::prefix('developers')->group(function () {
            Route::get('/dashboard', [MerchantPortalController::class, 'dashboard'])->name('developer.dashboard');
            Route::get('/transactions', [MerchantPortalController::class, 'transactions'])->name('developer.transactions');
            Route::get('/payment-links', [MerchantPortalController::class, 'links'])->name('developer.links');
            Route::post('/payment-links', [MerchantPortalController::class, 'storeLink'])->name('developer.links.store');
            Route::get('/merchant-accounts', [MerchantAccountController::class, 'index'])->name('developer.merchant-accounts');
            Route::post('/merchant-accounts', [MerchantAccountController::class, 'store'])->middleware('throttle:10,1')->name('developer.merchant-accounts.store');
            Route::get('/settings', [MerchantPortalController::class, 'settings'])->name('developer.settings');
            Route::patch('/settings', [MerchantPortalController::class, 'updateSettings'])->name('developer.settings.update');
            Route::get('/withdrawals', [MerchantPortalController::class, 'withdrawals'])->name('developer.withdrawals');
            Route::get('/credentials', [DeveloperCredentialController::class, 'index'])->name('developer.credentials');
            Route::post('/credentials', [DeveloperCredentialController::class, 'store'])->middleware('throttle:5,1')->name('developer.credentials.store');
            Route::delete('/credentials/{client}', [DeveloperCredentialController::class, 'destroy'])->middleware('throttle:5,1')->name('developer.credentials.destroy');
        });
    });
});

Route::get('/{publicId}', function (string $publicId) {
    return view('checkout', ['publicId' => $publicId]);
})->whereUuid('publicId')->name('checkout.show');
