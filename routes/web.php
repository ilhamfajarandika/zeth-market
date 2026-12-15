<?php

use App\Http\Controllers\Auth\CustomerAuthController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\MemberController;
use App\Http\Controllers\NicknameCheckController;
use App\Http\Controllers\OrderHistoryController;
use App\Http\Controllers\StorefrontController;
use App\Http\Controllers\Webhook\DuitkuCallbackController;
use App\Http\Controllers\Webhook\MeloCallbackController;
use Illuminate\Support\Facades\Route;

Route::controller(StorefrontController::class)->group(function () {
    Route::get('/', 'home')->name('home');
    Route::get('/games', 'games')->name('game.index');
    Route::get('/game/{game}', 'game')->name('game.show');
    Route::get('/akun', 'accounts')->name('account.index');
    Route::get('/akun/{gameAccount}', 'account')->name('account.show');
    Route::get('/invoice/{order}', 'invoice')->name('invoice.show');
    Route::get('/invoice/{order}/qris', 'invoiceQris')->name('invoice.qris');
    Route::get('/cek-pesanan', 'orderLookup')->name('cek-pesanan');
    // Throttle: tanpa batas, nomor invoice bisa ditebak lewat respons ada/tidak ada.
    Route::post('/cek-pesanan', 'findOrder')->middleware('throttle:10,1')->name('cek-pesanan.find');
});

// Dipanggil per ketikan (debounce 250 ms) dari pencarian header beranda.
Route::get('/cari', [StorefrontController::class, 'search'])
    ->middleware('throttle:60,1')
    ->name('search');
Route::get('/member', MemberController::class)->name('member.index');

// Throttle: setiap checkout membuat transaksi Duitku.
Route::post('/game/{game}/checkout', [CheckoutController::class, 'store'])
    ->middleware('throttle:10,1')
    ->name('checkout.store');

// Throttle: setiap cek memakai kuota/saldo H2H Melo bila hasil belum di-cache. Batas ada di AppServiceProvider (10/menit dan 30/jam per IP).
Route::post('/game/{game}/nickname', NicknameCheckController::class)
    ->middleware('throttle:nickname')
    ->name('nickname.check');

Route::middleware('guest')->controller(CustomerAuthController::class)->group(function () {
    Route::get('/login', 'showLogin')->name('login');
    Route::post('/login', 'login')->middleware('throttle:5,1')->name('login.store');
    Route::get('/register', 'showRegister')->name('register');
    Route::post('/register', 'register')->middleware('throttle:5,1')->name('register.store');

    Route::get('/auth/google', 'redirectToGoogle')->middleware('throttle:10,1')->name('login.google');
    Route::get('/auth/google/callback', 'handleGoogleCallback')->middleware('throttle:10,1')->name('login.google.callback');
    // Akun baru dari Google wajib mengisi WhatsApp di sini sebelum akun dibuat.
    Route::get('/register/google', 'showGoogleRegister')->name('register.google');
    Route::post('/register/google', 'registerGoogle')->middleware('throttle:5,1')->name('register.google.store');
});

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', MemberController::class)->name('member.index');
    Route::get('/orders', OrderHistoryController::class)->name('orders.index');
    Route::post('/logout', [CustomerAuthController::class, 'logout'])->name('logout');
});

Route::prefix('webhook')->name('webhook.')->middleware('throttle:120,1')->group(function () {
    Route::post('/duitku', DuitkuCallbackController::class)->name('duitku');
    Route::post('/melo', MeloCallbackController::class)->name('melo');
});
