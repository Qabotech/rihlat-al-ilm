<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Illuminate\Support\Carbon;

/**
 * Times are stored in UTC (APP_TIMEZONE). Each request also has a display
 * time zone: the one the user's device reports, else the one saved on their
 * account, else the app's. Dates the server shows or reads use it.
 */
class Timezone
{
    public static function isValid(?string $tz): bool
    {
        return is_string($tz) && $tz !== '' && in_array($tz, timezone_identifiers_list(), true);
    }

    /** The current request's display time zone. */
    public static function current(): string
    {
        return config('academy.display_timezone') ?: config('app.timezone', 'UTC');
    }

    /**
     * Read a date-time the user typed. Without an offset (a datetime-local
     * value like "2026-12-26T18:30") it is their local time; the result is
     * UTC for storage.
     */
    public static function toUtc(string $value, ?string $tz = null): string
    {
        return Carbon::parse($value, $tz ?? self::current())->utc()->format('Y-m-d H:i:s');
    }

    /** A stored date in a given time zone (for text the server writes). */
    public static function local(\DateTimeInterface $date, ?string $tz = null): CarbonImmutable
    {
        return CarbonImmutable::instance($date)->setTimezone($tz ?? self::current());
    }
}
