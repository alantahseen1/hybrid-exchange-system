<?php

use App\Http\Controllers\ProfileController;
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
});

require __DIR__.'/auth.php';
