<?php

namespace App\Support;

use Closure;
use Illuminate\Support\Facades\App;

/**
 * Chat price messages and audit details can never be changed, so they are always saved in English,
 * whatever language the person uses.
 */
class StoredText
{
    /**
     * @param  Closure(): string  $text
     */
    public static function make(Closure $text): string
    {
        $locale = App::getLocale();
        App::setLocale('en');

        try {
            return $text();
        } finally {
            App::setLocale($locale);
        }
    }
}
