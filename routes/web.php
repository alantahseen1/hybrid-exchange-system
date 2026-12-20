<?php

use App\Http\Controllers\ClientController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\StaffController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/dashboard', function () {
    return view('dashboard', [
        'staff' => request()->user('web'),
    ]);
})->middleware(['auth:web', 'account.active:web'])->name('dashboard');

Route::get('/client/dashboard', function (Request $request) {
    return view('client.dashboard', [
        'client' => $request->user('client'),
    ]);
})->middleware(['auth:client', 'account.active:client'])->name('client.dashboard');

Route::middleware(['auth:web', 'account.active:web'])->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');

    Route::middleware('role:Office Owner')->prefix('staff')->name('staff.')->controller(StaffController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/create', 'create')->name('create');
        Route::post('/', 'store')->name('store');
        Route::get('/{staff}/edit', 'edit')->name('edit');
        Route::put('/{staff}', 'update')->name('update');
    });

    Route::prefix('clients')->name('clients.')->controller(ClientController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/create', 'create')->name('create');
        Route::post('/', 'store')->name('store');
        Route::get('/{client}', 'show')->name('show');
        Route::get('/{client}/edit', 'edit')->name('edit');
        Route::put('/{client}', 'update')->name('update');
        Route::post('/{client}/balances', 'addBalance')->name('balances.store');
    });
});

require __DIR__.'/auth.php';
