<?php

use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Auth\VerificationController;
use App\Http\Controllers\DashboardController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check() ? redirect()->route('dashboard') : view('welcome');
})->name('home');

Route::middleware('guest')->group(function () {
    Route::get('/registrera', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/registrera', [AuthController::class, 'register']);
    Route::get('/logga-in', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/logga-in', [AuthController::class, 'login']);

    Route::get('/glomt-losenord', [PasswordResetController::class, 'showForgot'])->name('password.request');
    Route::post('/glomt-losenord', [PasswordResetController::class, 'sendLink'])->middleware('throttle:6,1')->name('password.email');
    Route::get('/nytt-losenord/{token}', [PasswordResetController::class, 'showReset'])->name('password.reset');
    Route::post('/nytt-losenord', [PasswordResetController::class, 'reset'])->name('password.update');
});

Route::middleware('auth')->group(function () {
    Route::get('/hem', DashboardController::class)->name('dashboard');
    Route::post('/logga-ut', [AuthController::class, 'logout'])->name('logout');

    Route::get('/bekrafta-epost/{id}/{hash}', [VerificationController::class, 'verify'])
        ->middleware(['signed', 'throttle:6,1'])->name('verification.verify');
    Route::post('/bekrafta-epost/skicka', [VerificationController::class, 'send'])
        ->middleware('throttle:6,1')->name('verification.send');
    // "verified"-middleware skickar hit om bekräftelse krävs för en sida
    Route::get('/bekrafta-epost', fn () => redirect()->route('dashboard'))->name('verification.notice');
});
