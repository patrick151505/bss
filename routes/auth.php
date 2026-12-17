<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\ConfirmablePasswordController;
use App\Http\Controllers\Auth\EmailVerificationNotificationController;
use App\Http\Controllers\Auth\EmailVerificationPromptController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\Auth\VerifyEmailController;
use Illuminate\Support\Facades\Route;

Route::get('/register', [RegisteredUserController::class, 'create'])
    ->middleware('guest')
    ->name('register');

Route::post('/register', [RegisteredUserController::class, 'store'])
    ->middleware('guest');

Route::get('/login', [AuthenticatedSessionController::class, 'create'])
    ->middleware('guest')
    ->name('login');

Route::post('/login', [AuthenticatedSessionController::class, 'store'])
    ->middleware('guest');

// ── PIN login on a trusted device (config/security.php) ──────────────────────
Route::post('/login/pin', [\App\Http\Controllers\Auth\PinLoginController::class, 'login'])
    ->middleware(['guest', 'throttle:30,1'])->name('login.pin');
Route::post('/login/device/forget', [\App\Http\Controllers\Auth\PinLoginController::class, 'forget'])
    ->middleware(['guest', 'throttle:10,1'])->name('login.device.forget');
Route::middleware('auth')->group(function () {
    Route::get('/login/pin-setup', [\App\Http\Controllers\Auth\PinLoginController::class, 'setup'])->name('login.pin-setup');
    Route::post('/login/pin-setup', [\App\Http\Controllers\Auth\PinLoginController::class, 'storeSetup'])
        ->middleware('throttle:20,1')->name('login.pin-setup.store');
    Route::post('/login/pin-setup/skip', [\App\Http\Controllers\Auth\PinLoginController::class, 'skipSetup'])->name('login.pin-setup.skip');
});

// ── Auto-lock when idle (Settings → General). Only these and logout work while locked. ──
Route::middleware('auth')->prefix('lock')->name('lock.')->group(function () {
    Route::get('/', [\App\Http\Controllers\Auth\IdleLockController::class, 'show'])->name('show');
    Route::post('/unlock', [\App\Http\Controllers\Auth\IdleLockController::class, 'unlock'])->middleware('throttle:30,1')->name('unlock');
    Route::post('/ping', [\App\Http\Controllers\Auth\IdleLockController::class, 'ping'])->middleware('throttle:20,1')->name('ping');
    Route::post('/engage', [\App\Http\Controllers\Auth\IdleLockController::class, 'engage'])->middleware('throttle:20,1')->name('engage');
    Route::get('/status', [\App\Http\Controllers\Auth\IdleLockController::class, 'status'])->middleware('throttle:60,1')->name('status');
});

Route::get('/forgot-password', [PasswordResetLinkController::class, 'create'])
    ->middleware('guest')
    ->name('password.request');

Route::post('/forgot-password', [PasswordResetLinkController::class, 'store'])
    ->middleware(['guest', 'throttle:5,1'])
    ->name('password.email');

Route::get('/reset-password/{token}', [NewPasswordController::class, 'create'])
    ->middleware('guest')
    ->name('password.reset');

Route::post('/reset-password', [NewPasswordController::class, 'store'])
    ->middleware('guest')
    ->name('password.update');

Route::get('/verify-email', [EmailVerificationPromptController::class, '__invoke'])
    ->middleware('auth')
    ->name('verification.notice');

Route::get('/verify-email/{id}/{hash}', [VerifyEmailController::class, '__invoke'])
    ->middleware(['auth', 'signed', 'throttle:6,1'])
    ->name('verification.verify');

Route::post('/email/verification-notification', [EmailVerificationNotificationController::class, 'store'])
    ->middleware(['auth', 'throttle:6,1'])
    ->name('verification.send');

Route::get('/confirm-password', [ConfirmablePasswordController::class, 'show'])
    ->middleware('auth')
    ->name('password.confirm');

Route::post('/confirm-password', [ConfirmablePasswordController::class, 'store'])
    ->middleware('auth');

Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');