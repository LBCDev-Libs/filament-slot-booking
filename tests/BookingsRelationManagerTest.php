<?php

declare(strict_types=1);

namespace LBCDev\FilamentSlotBooking\Tests;

use DateTimeImmutable;
use LBCDev\FilamentSlotBooking\RelationManagers\BookingsRelationManager;
use LBCDev\SlotBooking\Enums\BookingStatus;
use LBCDev\SlotBooking\Models\Booking;
use LBCDev\SlotBooking\SlotBooking;
use PHPUnit\Framework\Attributes\DataProvider;

class BookingsRelationManagerTest extends TestCase
{
    public static function transitions(): array
    {
        return [
            ['cancel', BookingStatus::Cancelled],
            ['markNoShow', BookingStatus::NoShow],
            ['complete', BookingStatus::Completed],
        ];
    }

    #[DataProvider('transitions')]
    public function test_visibility_and_transitions(string $name, BookingStatus $target): void
    {
        config(['slot-booking.initial_status' => 'pending']);
        $booking = app(SlotBooking::class)->book(Court::create(), new DateTimeImmutable('2025-01-06T09:00:00+01:00'));
        $pending = $this->visibleActions($booking);
        $this->assertSame(['confirm', 'cancel'], array_keys($pending));
        $pending['confirm']->call(['data' => []]);
        $this->assertSame(BookingStatus::Confirmed, $booking->refresh()->status);

        $confirmed = $this->visibleActions($booking);
        $this->assertSame(['cancel', 'markNoShow', 'complete'], array_keys($confirmed));
        $confirmed[$name]->call(['data' => ['reason' => 'Lluvia']]);
        $this->assertSame($target, $booking->refresh()->status);
        $this->assertSame([], $this->visibleActions($booking));

        if ($target === BookingStatus::Cancelled) {
            $this->assertSame('Lluvia', $booking->meta['cancellation_reason']);
        }
    }

    private function visibleActions(Booking $booking): array
    {
        $manager = new class extends BookingsRelationManager
        {
            public static function actionsForTest(): array
            {
                return self::bookingActions();
            }
        };

        $visible = [];
        foreach ($manager::actionsForTest() as $action) {
            if ($action->record($booking)->isVisible()) {
                $visible[$action->getName()] = $action;
            }
        }

        return $visible;
    }
}
