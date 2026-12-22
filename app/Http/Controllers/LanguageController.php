<?php

namespace App\Http\Controllers;

use App\Http\Middleware\SetLocale;
use Illuminate\Http\RedirectResponse;

class LanguageController extends Controller
{
    public function update(string $locale): RedirectResponse
    {
        abort_unless(array_key_exists($locale, config('app.locales')), 404);

        return back()->withCookie(cookie()->forever(SetLocale::COOKIE, $locale));
    }
}
