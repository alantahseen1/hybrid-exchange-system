<?php

use App\Enums\TradeRequestStatus;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\ClientController;
use App\Http\Controllers\ClientTradeRequestChatController;
use App\Http\Controllers\ClientTradeRequestController;
use App\Http\Controllers\ClientTransactionController;
use App\Http\Controllers\LanguageController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\OfficePriceController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\StaffController;
use App\Http\Controllers\StaffTradeRequestChatController;
use App\Http\Controllers\StaffTradeRequestController;
use App\Http\Controllers\StaffTransactionController;
use App\Http\Controllers\WalkInTradeController;
use App\Models\TradeRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::post('/language/{locale}', [LanguageController::class, 'update'])->name('language.update');

Route::get('/dashboard', function () {
    return view('dashboard', [
        'staff' => request()->user('web'),
        'openRequests' => TradeRequest::query()->toBase()
            ->selectRaw('status, count(*) as total')
            ->whereIn('status', [TradeRequestStatus::New, TradeRequestStatus::PriceSent, TradeRequestStatus::Accepted])
            ->groupBy('status')
            ->pluck('total', 'status'),
    ]);
})->middleware(['auth:web', 'account.active:web'])->name('dashboard');

Route::get('/client/dashboard', function (Request $request) {
    return view('client.dashboard', [
        'client' => $request->user('client'),
        'balances' => $request->user('client')->balances()->with('asset')->orderBy('asset_id')->get(),
    ]);
})->middleware(['auth:client', 'account.active:client'])->name('client.dashboard');

Route::get('/client/notifications', [NotificationController::class, 'client'])
    ->middleware(['auth:client', 'account.active:client'])
    ->name('client.notifications');

Route::middleware(['auth:web', 'account.active:web'])->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');

    Route::get('/notifications', [NotificationController::class, 'staff'])->name('notifications');

    Route::get('/audit-logs', [AuditLogController::class, 'index'])
        ->middleware('role:Office Owner')
        ->name('audit-logs.index');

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

    Route::middleware('role:Employee,Office Owner')
        ->prefix('office-prices')
        ->name('office-prices.')
        ->controller(OfficePriceController::class)
        ->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('/', 'store')->name('store');
        });

    Route::middleware('role:Employee,Office Owner')
        ->prefix('trade-requests')
        ->name('trade-requests.')
        ->controller(StaffTradeRequestController::class)
        ->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/{tradeRequest}', 'show')->name('show');
            Route::post('/{tradeRequest}/price', 'sendPrice')->name('price.store');
            Route::post('/{tradeRequest}/complete', 'complete')->name('complete');
            Route::post('/{tradeRequest}/cancel', 'cancel')->name('cancel');
            Route::post('/{tradeRequest}/messages', [StaffTradeRequestChatController::class, 'store'])
                ->middleware('throttle:chat')
                ->name('messages.store');
            Route::get('/{tradeRequest}/messages', [StaffTradeRequestChatController::class, 'poll'])
                ->name('messages.poll');
        });

    Route::middleware('role:Employee,Office Owner')
        ->prefix('transactions')
        ->name('transactions.')
        ->group(function () {
            Route::prefix('walk-in')
                ->name('walk-in.')
                ->controller(WalkInTradeController::class)
                ->group(function () {
                    Route::get('/create', 'create')->name('create');
                    Route::post('/preview', 'preview')->name('preview');
                    Route::get('/confirm/{token}', 'confirm')->whereUuid('token')->name('confirm');
                    Route::post('/confirm/{token}', 'store')->whereUuid('token')->name('store');
                });

            Route::get('/', [StaffTransactionController::class, 'index'])->name('index');
            Route::get('/{transaction}', [StaffTransactionController::class, 'show'])->name('show');
        });
});

Route::middleware(['auth:client', 'account.active:client'])
    ->prefix('client/trade-requests')
    ->name('client.trade-requests.')
    ->controller(ClientTradeRequestController::class)
    ->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/create', 'create')->name('create');
        Route::post('/', 'store')->middleware('throttle:trade-requests')->name('store');
        Route::get('/{tradeRequest}', 'show')->name('show');
        Route::post('/{tradeRequest}/accept', 'accept')->name('accept');
        Route::post('/{tradeRequest}/reject', 'reject')->name('reject');
        Route::post('/{tradeRequest}/cancel', 'cancel')->name('cancel');
        Route::post('/{tradeRequest}/messages', [ClientTradeRequestChatController::class, 'store'])
            ->middleware('throttle:chat')
            ->name('messages.store');
        Route::get('/{tradeRequest}/messages', [ClientTradeRequestChatController::class, 'poll'])
            ->name('messages.poll');
    });

Route::middleware(['auth:client', 'account.active:client'])
    ->prefix('client/transactions')
    ->name('client.transactions.')
    ->controller(ClientTransactionController::class)
    ->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/{transaction}', 'show')->name('show');
    });

require __DIR__.'/auth.php';
