<?php

use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Auth\VerificationController;
use App\Http\Controllers\AnalysisController;
use App\Http\Controllers\Competition\CompetitionController;
use App\Http\Controllers\Competition\EntryController;
use App\Http\Controllers\Competition\JoinController;
use App\Http\Controllers\Competition\MarkerController;
use App\Http\Controllers\CustomDisciplineController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\SeriesController;
use App\Http\Controllers\SessionController;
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

    Route::get('/session/ny', [SessionController::class, 'create'])->name('sessions.create');
    Route::post('/session', [SessionController::class, 'store'])->name('sessions.store');
    Route::get('/session/{session}', [SessionController::class, 'show'])->name('sessions.show');
    Route::delete('/session/{session}', [SessionController::class, 'destroy'])->name('sessions.destroy');
    Route::get('/session/{session}/serie/{ord}', [SeriesController::class, 'edit'])->whereNumber('ord')->name('series.edit');
    Route::post('/session/{session}/serie/{ord}', [SeriesController::class, 'update'])->whereNumber('ord')->name('series.update');
    Route::get('/session/{session}/serie/{ord}/bild', [SeriesController::class, 'image'])->whereNumber('ord')->name('series.image');

    Route::get('/analys', [AnalysisController::class, 'index'])->name('analysis.index');

    // Egna tävlingsformer
    Route::get('/grenar', [CustomDisciplineController::class, 'index'])->name('disciplines.index');
    Route::get('/grenar/ny', [CustomDisciplineController::class, 'create'])->name('disciplines.create');
    Route::post('/grenar', [CustomDisciplineController::class, 'store'])->name('disciplines.store');
    Route::delete('/grenar/{discipline}', [CustomDisciplineController::class, 'destroy'])->name('disciplines.destroy');

    // Tävlingar (docs/beslut.md #6)
    Route::get('/tavlingar', [CompetitionController::class, 'index'])->name('competitions.index');
    Route::get('/tavlingar/ny', [CompetitionController::class, 'create'])->name('competitions.create');
    Route::post('/tavlingar', [CompetitionController::class, 'store'])->name('competitions.store');
    Route::get('/tavlingar/{competition}', [CompetitionController::class, 'show'])->name('competitions.show');
    Route::put('/tavlingar/{competition}', [CompetitionController::class, 'update'])->name('competitions.update');
    Route::delete('/tavlingar/{competition}', [CompetitionController::class, 'destroy'])->name('competitions.destroy');
    Route::post('/tavlingar/{competition}/deltagare', [EntryController::class, 'store'])->name('competitions.entries.store');
    Route::post('/tavlingar/{competition}/fordela-banor', [EntryController::class, 'assignLanes'])->name('competitions.entries.assign');
    Route::put('/tavlingar/{competition}/deltagare/{entry}', [EntryController::class, 'update'])->name('competitions.entries.update');
    Route::delete('/tavlingar/{competition}/deltagare/{entry}', [EntryController::class, 'destroy'])->name('competitions.entries.destroy');
    Route::post('/tavlingar/{competition}/markorer', [MarkerController::class, 'store'])->name('competitions.markers.store');
    Route::put('/tavlingar/{competition}/markorer/{marker}', [MarkerController::class, 'update'])->name('competitions.markers.update');
    Route::delete('/tavlingar/{competition}/markorer/{marker}', [MarkerController::class, 'destroy'])->name('competitions.markers.destroy');
    Route::get('/anslut', [JoinController::class, 'form'])->name('competitions.join.form');
    Route::post('/anslut', [JoinController::class, 'lookup'])->name('competitions.join.lookup');
    Route::get('/anslut/{code}', [JoinController::class, 'show'])->name('competitions.join');
    Route::post('/anslut/{code}', [JoinController::class, 'store'])->name('competitions.join.store');
    Route::post('/logga-ut', [AuthController::class, 'logout'])->name('logout');

    Route::get('/bekrafta-epost/{id}/{hash}', [VerificationController::class, 'verify'])
        ->middleware(['signed', 'throttle:6,1'])->name('verification.verify');
    Route::post('/bekrafta-epost/skicka', [VerificationController::class, 'send'])
        ->middleware('throttle:6,1')->name('verification.send');
    // "verified"-middleware skickar hit om bekräftelse krävs för en sida
    Route::get('/bekrafta-epost', fn () => redirect()->route('dashboard'))->name('verification.notice');
});
