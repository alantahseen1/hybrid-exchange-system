<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureAccountIsActive
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next, string ...$guards): Response
    {
        $guards = $guards ?: ['web', 'client'];

        foreach ($guards as $guard) {
            $account = Auth::guard($guard)->user();

            if ($account === null || $account->status->value === 'active') {
                continue;
            }

            Auth::guard($guard)->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            $loginRoute = $guard === 'client' ? 'client.login' : 'login';
            $message = $guard === 'client'
                ? __('Your account is inactive. Please contact the office.')
                : __('Your account is inactive. Please contact the office owner.');

            return redirect()->route($loginRoute)->withErrors([
                'email' => $message,
            ]);
        }

        return $next($request);
    }
}
