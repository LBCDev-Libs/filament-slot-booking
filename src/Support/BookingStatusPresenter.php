<?php

declare(strict_types=1);

namespace LBCDev\FilamentSlotBooking\Support;

use LBCDev\SlotBooking\Enums\BookingStatus;

final class BookingStatusPresenter
{
    public static function label(BookingStatus $status): string
    {
        return __('filament-slot-booking::messages.statuses.'.$status->value);
    }

    public static function color(BookingStatus $status): string
    {
        return match ($status) {
            BookingStatus::Pending => 'warning',
            BookingStatus::Confirmed => 'success',
            BookingStatus::Cancelled => 'danger',
            BookingStatus::NoShow => 'gray',
            BookingStatus::Completed => 'info',
        };
    }

    public static function options(): array
    {
        $options = [];
        foreach (BookingStatus::cases() as $status) {
            $options[$status->value] = self::label($status);
        }

        return $options;
    }
}
