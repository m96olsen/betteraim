<?php

use App\Http\Controllers\Auth\AuthController;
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
});

Route::middleware('auth')->group(function () {
    Route::get('/hem', DashboardController::class)->name('dashboard');
    Route::post('/logga-ut', [AuthController::class, 'logout'])->name('logout');
});
