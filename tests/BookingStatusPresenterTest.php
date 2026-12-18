<?php

declare(strict_types=1);

namespace LBCDev\FilamentSlotBooking\Tests;

use LBCDev\FilamentSlotBooking\Support\BookingStatusPresenter;
use LBCDev\SlotBooking\Enums\BookingStatus;

class BookingStatusPresenterTest extends TestCase
{
    public function test_all_statuses_have_labels_and_colors(): void
    {
        $this->assertSame(
            ['Pendiente', 'Confirmada', 'Cancelada', 'No presentado', 'Completada'],
            array_values(BookingStatusPresenter::options()),
        );
        $this->assertSame(
            ['warning', 'success', 'danger', 'gray', 'info'],
            array_map(BookingStatusPresenter::color(...), BookingStatus::cases()),
        );
        app()->setLocale('en');
        $this->assertSame(
            ['Pending', 'Confirmed', 'Cancelled', 'No-show', 'Completed'],
            array_values(BookingStatusPresenter::options()),
        );
    }
}
