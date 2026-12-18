<?php

declare(strict_types=1);

namespace LBCDev\FilamentSlotBooking\Tests;

use DateTimeImmutable;
use LBCDev\FilamentSlotBooking\Widgets\TodayBookingsWidget;
use LBCDev\SlotBooking\SlotBooking;

class TodayBookingsWidgetTest extends TestCase
{
    public function test_totals_are_local_to_the_court_and_only_active_places_count(): void
    {
        $service = app(SlotBooking::class);
        $court = Court::create(['slot_capacity' => 3]);
        $start = new DateTimeImmutable('2025-01-06T09:00:00+01:00');
        $service->book($court, $start, quantity: 2);
        $service->cancel($service->book($court, $start));
        $service->book($court, $start->modify('+1 day'));
        $service->book(Court::create(), $start);

        $widget = new class extends TodayBookingsWidget
        {
            public function values(): array
            {
                return array_map(fn ($stat) => $stat->getValue(), $this->getStats());
            }
        };
        $widget->bookable = $court;

        $this->assertSame([2, 2], $widget->values());
    }
}
