<?php

namespace App\Services\Billing;

use App\Services\Consultancy\BookingSlots;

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
}
