<?php

namespace App\Services\Module1;

use Carbon\CarbonInterface;

/**
 * Shows Module 1 dates and times in Malaysian time (UTC+8).
 *
 * Timestamps are stored in UTC and stay that way: only the text on the page is converted.
 * Relative times ("2 hours ago") compare instants, so they need no conversion.
 */
final class LocalTime
{
    public const ZONE = 'Asia/Kuala_Lumpur';

    /** Formats a copy, so the model keeps its UTC value and is never converted twice. */
    public static function format(?CarbonInterface $moment, string $format): ?string
    {
        return $moment?->copy()->setTimezone(self::ZONE)->isoFormat($format);
    }
}
