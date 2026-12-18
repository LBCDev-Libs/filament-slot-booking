<?php

declare(strict_types=1);

namespace LBCDev\FilamentSlotBooking\Widgets;

use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Database\Eloquent\Model;
use LBCDev\SlotBooking\Contracts\Bookable;
use LBCDev\SlotBooking\Models\Booking;
use Livewire\Attributes\Locked;

class TodayBookingsWidget extends StatsOverviewWidget
{
    /** @var Model&Bookable */
    #[Locked]
    public Model $bookable;

    protected function getStats(): array
    {
        $day = $this->bookable->bookingSchedule()->localDate(now());
        $bookings = Booking::on($this->bookable->getConnectionName())
            ->whereMorphedTo('bookable', $this->bookable)
            ->between($day, $day->modify('+1 day'));

        return [
            Stat::make(__('filament-slot-booking::messages.today'), (clone $bookings)->count()),
            Stat::make(__('filament-slot-booking::messages.occupied'), $bookings->active()->sum('quantity')),
        ];
    }
}
