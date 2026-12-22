<?php

namespace App\Support;

use DateTimeInterface;
use Illuminate\Support\Carbon;

/**
 * The database and the price schedule use UTC. People see and type the time of the office (app.local_timezone).
 */
class LocalTime
{
    public static function format(DateTimeInterface $value, string $format = 'Y-m-d H:i'): string
    {
        return Carbon::instance($value)->setTimezone(self::zone())->format($format);
    }

    /** The moment, in UTC, when a typed day begins at the office. */
    public static function startOfDay(string $date): Carbon
    {
        return Carbon::parse($date, self::zone())->startOfDay()->utc();
    }

    /** The moment, in UTC, when the day after a typed day begins at the office. */
    public static function endOfDay(string $date): Carbon
    {
        return Carbon::parse($date, self::zone())->addDay()->startOfDay()->utc();
    }

    private static function zone(): string
    {
        return config('app.local_timezone');
    }
}
