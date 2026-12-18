<?php

declare(strict_types=1);

namespace LBCDev\FilamentSlotBooking\Tests;

use DateTimeImmutable;
use Filament\Forms\Components\Radio;
use Filament\Notifications\Notification;
use Filament\Schemas\Schema;
use LBCDev\FilamentSlotBooking\Forms\Components\SlotPicker;
use LBCDev\SlotBooking\SlotBooking;
use Livewire\Livewire;

class SlotPickerTest extends TestCase
{
    private const START = '2025-01-06T09:00:00+01:00';

    public function test_hourly_options_show_remaining_places_and_disable_full_slots(): void
    {
        $court = Court::create(['slot_capacity' => 2]);
        $service = app(SlotBooking::class);
        $service->book($court, new DateTimeImmutable(self::START), quantity: 2);
        $host = Livewire::test(BookingHost::class, ['court' => $court])->instance();
        $schema = Schema::make($host)->statePath('data')->components([
            SlotPicker::make('starts_at')->bookable(fn () => $court),
        ]);
        $schema->fill(['starts_at_date' => '2025-01-06']);

        $radio = $schema->getComponentByStatePath('starts_at');
        $this->assertInstanceOf(Radio::class, $radio);
        $options = $radio->getOptions();
        $this->assertCount(5, $options);
        $this->assertSame('09:00 – 10:00 (plazas: 0)', $options[self::START]);
        $this->assertSame('13:00 – 14:00 (plazas: 2)', end($options));
        $this->assertArrayNotHasKey(self::START, $radio->getEnabledOptions());
        $this->assertCount(4, $radio->getEnabledOptions());
    }

    public function test_modal_revalidates_a_slot_taken_after_selection(): void
    {
        $court = Court::create();
        $component = Livewire::test(BookingHost::class, ['court' => $court])
            ->mountAction('bookSlot')
            ->fillForm(['starts_at_date' => '2025-01-06', 'starts_at' => self::START]);

        app(SlotBooking::class)->book($court, new DateTimeImmutable(self::START));

        $component->callMountedAction()
            ->assertHasFormErrors(['starts_at' => 'in']);
        $this->assertSame(1, $court->bookings()->count());
    }

    public function test_action_books_and_notifies(): void
    {
        $court = Court::create(['slot_capacity' => 3]);
        Livewire::test(BookingHost::class, ['court' => $court])
            ->callAction('bookSlot', [
                'starts_at_date' => '2025-01-06',
                'starts_at' => self::START,
                'quantity' => 2,
                'notes' => 'Dobles',
            ])
            ->assertHasNoErrors();

        $booking = $court->bookings()->sole();
        $this->assertSame('2025-01-06 08:00:00', $booking->getRawOriginal('starts_at'));
        $this->assertSame(2, $booking->quantity);
        $this->assertSame('Dobles', $booking->notes);
        Notification::assertNotified(__('filament-slot-booking::messages.created'));
    }

    public function test_action_reports_insufficient_remaining_capacity(): void
    {
        $court = Court::create(['slot_capacity' => 2]);
        app(SlotBooking::class)->book($court, new DateTimeImmutable(self::START));

        Livewire::test(BookingHost::class, ['court' => $court])
            ->callAction('bookSlot', [
                'starts_at_date' => '2025-01-06',
                'starts_at' => self::START,
                'quantity' => 2,
            ]);

        Notification::assertNotified(__('slot-booking::errors.quantity_exceeded'));
        $this->assertSame(1, $court->bookings()->count());
    }
}
