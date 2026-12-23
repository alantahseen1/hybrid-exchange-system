<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\ClientAuthenticatedSessionController;
use App\Http\Controllers\Auth\ConfirmablePasswordController;
use App\Http\Controllers\Auth\PasswordController;
use Illuminate\Support\Facades\Route;

// People guess this address, because the clients have /client/login.
Route::redirect('staff/login', '/login');

Route::middleware('guest:web,client')->group(function () {
    Route::get('login', [AuthenticatedSessionController::class, 'create'])
        ->name('login');

    Route::post('login', [AuthenticatedSessionController::class, 'store']);

    Route::get('client/login', [ClientAuthenticatedSessionController::class, 'create'])
        ->name('client.login');

    Route::post('client/login', [ClientAuthenticatedSessionController::class, 'store']);
});

Route::middleware(['auth:web', 'account.active:web'])->group(function () {
    Route::get('confirm-password', [ConfirmablePasswordController::class, 'show'])
        ->name('password.confirm');

    Route::post('confirm-password', [ConfirmablePasswordController::class, 'store']);

    Route::put('password', [PasswordController::class, 'update'])->name('password.update');

    Route::post('logout', [AuthenticatedSessionController::class, 'destroy'])
        ->name('logout');
});

Route::post('client/logout', [ClientAuthenticatedSessionController::class, 'destroy'])
    ->middleware(['auth:client', 'account.active:client'])
    ->name('client.logout');
