<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

/**
 * The chosen language is kept in a cookie, so it works before login and stays after logout.
 */
class SetLocale
{
    public const string COOKIE = 'language';

    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $locale = $request->cookie(self::COOKIE);

        if (is_string($locale) && array_key_exists($locale, config('app.locales'))) {
            App::setLocale($locale);
        }

        return $next($request);
    }
}
