<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class AddSecurityHeaders
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $response->headers->add([
            // No other website may show these pages inside a frame, or receive their addresses and forms.
            'X-Frame-Options' => 'DENY',
            'Content-Security-Policy' => "frame-ancestors 'none'; form-action 'self'; base-uri 'self'; object-src 'none'",
            'X-Content-Type-Options' => 'nosniff',
            'Referrer-Policy' => 'same-origin',
        ]);

        // On a shared computer, the back button must not show private pages after logout.
        if (Auth::guard('web')->hasUser() || Auth::guard('client')->hasUser()) {
            $response->headers->set('Cache-Control', 'no-store, private');
        }

        return $response;
    }
}
