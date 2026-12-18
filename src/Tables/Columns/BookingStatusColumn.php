<?php

declare(strict_types=1);

namespace LBCDev\FilamentSlotBooking\Tables\Columns;

use Filament\Tables\Columns\TextColumn;
use LBCDev\FilamentSlotBooking\Support\BookingStatusPresenter;
use LBCDev\SlotBooking\Enums\BookingStatus;

class BookingStatusColumn extends TextColumn
{
    public static function getDefaultName(): ?string
    {
        return 'status';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->label(__('filament-slot-booking::messages.status'))
            ->badge()
            ->formatStateUsing(fn (BookingStatus $state) => BookingStatusPresenter::label($state))
            ->color(fn (BookingStatus $state) => BookingStatusPresenter::color($state));
    }
}
