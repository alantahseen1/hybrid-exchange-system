<?php

use App\Http\Middleware\EnsureAccountIsActive;
use App\Http\Middleware\EnsureStaffRole;
use App\Http\Middleware\SetLocale;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [SetLocale::class, EnsureAccountIsActive::class]);

        $middleware->alias([
            'account.active' => EnsureAccountIsActive::class,
            'role' => EnsureStaffRole::class,
        ]);

        $middleware->redirectGuestsTo(function (Request $request): string {
            if (Auth::guard('web')->check()) {
                return route('dashboard');
            }

            if (Auth::guard('client')->check()) {
                return route('client.dashboard');
            }

            return $request->is('client/*')
                ? route('client.login')
                : route('login');
        });

        $middleware->redirectUsersTo(function (Request $request): string {
            if (Auth::guard('client')->check() && (
                $request->is('client/*') || ! Auth::guard('web')->check()
            )) {
                return route('client.dashboard');
            }

            return route('dashboard');
        });
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
