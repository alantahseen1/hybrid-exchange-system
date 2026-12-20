<?php

namespace App\Providers;

use App\Models\Client;
use App\Models\ClientBalance;
use App\Models\TradeRequest;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Relation::enforceMorphMap([
            'staff' => User::class,
            'client' => Client::class,
            'trade_request' => TradeRequest::class,
            'transaction' => Transaction::class,
            'client_balance' => ClientBalance::class,
            'client' => Client::class,
        ]);
    }
}
