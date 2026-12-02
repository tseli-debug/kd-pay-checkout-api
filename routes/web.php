<?php

use App\Http\Controllers\MerchantPasswordController;
use App\Http\Controllers\MerchantPortalController;
use App\Http\Controllers\MerchantRegistrationController;
use App\Http\Controllers\MerchantSessionController;
use App\Http\Middleware\EnsureMerchantIsActive;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('merchant.home');
})->name('home');

Route::middleware('guest')->group(function () {
    Route::get('/login', [MerchantSessionController::class, 'create'])->name('login');
    Route::post('/login', [MerchantSessionController::class, 'store'])->middleware('throttle:10,1');
    Route::get('/register', [MerchantRegistrationController::class, 'create'])->name('register');
    Route::post('/register', [MerchantRegistrationController::class, 'store'])->middleware('throttle:10,1');
    Route::get('/forgot-password', [MerchantPasswordController::class, 'request'])->name('password.request');
    Route::post('/forgot-password', [MerchantPasswordController::class, 'email'])->middleware('throttle:5,1')->name('password.email');
    Route::get('/reset-password/{token}', [MerchantPasswordController::class, 'edit'])->name('password.reset');
    Route::post('/reset-password', [MerchantPasswordController::class, 'update'])->middleware('throttle:10,1')->name('password.update');
});
Route::middleware(['auth', EnsureMerchantIsActive::class])->group(function () {
    Route::post('/logout', [MerchantSessionController::class, 'destroy'])->name('logout');
    Route::get('/dashboard', [MerchantPortalController::class, 'dashboard'])->name('dashboard');
    Route::get('/transactions', [MerchantPortalController::class, 'transactions'])->name('merchant.transactions');
    Route::get('/payment-links', [MerchantPortalController::class, 'links'])->name('merchant.links');
    Route::post('/payment-links', [MerchantPortalController::class, 'storeLink'])->name('merchant.links.store');
    Route::get('/settings', [MerchantPortalController::class, 'settings'])->name('merchant.settings');
    Route::patch('/settings', [MerchantPortalController::class, 'updateSettings'])->name('merchant.settings.update');
    Route::get('/withdrawals', [MerchantPortalController::class, 'withdrawals'])->name('merchant.withdrawals');
});

Route::get('/{publicId}', function (string $publicId) {
    return view('checkout', ['publicId' => $publicId]);
})->whereUuid('publicId')->name('checkout.show');
