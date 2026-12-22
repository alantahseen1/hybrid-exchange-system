<?php

namespace App\Providers;

use App\Models\Client;
use App\Models\ClientBalance;
use App\Models\TradeRequest;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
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
        // Staff and clients have separate ids, so the type is part of the key.
        $sender = static fn (Request $request): string => $request->user()->getMorphClass().':'.$request->user()->getAuthIdentifier();
        RateLimiter::for('trade-requests', static fn (Request $request): Limit => Limit::perMinute(10)->by($sender($request)));
        RateLimiter::for('chat', static fn (Request $request): Limit => Limit::perMinute(30)->by($sender($request)));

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
