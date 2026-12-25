<?php

namespace App\Services\Billing;

use App\Services\Consultancy\BookingSlots;
use Carbon\CarbonInterface;

/**
 * The calendar day in the office. The server clock runs on UTC, which is still
 * "yesterday" in Dhaka until 6 in the morning.
 */
class OfficeDate
{
    public static function today(): string
    {
        return now(BookingSlots::OFFICE_TIMEZONE)->toDateString();
    }

    public static function inDays(int $days): string
    {
        return now(BookingSlots::OFFICE_TIMEZONE)->addDays($days)->toDateString();
    }

    /** A saved moment as staff in the office read it on their clock. */
    public static function time(?CarbonInterface $moment): ?string
    {
        return $moment?->copy()->setTimezone(BookingSlots::OFFICE_TIMEZONE)->format('j M Y H:i');
    }

    /** A time staff typed in themselves (appointment, follow-up). It is saved as typed, so it is shown as saved. */
    public static function typed(?CarbonInterface $moment): ?string
    {
        return $moment?->format('j M Y H:i');
    }
}
