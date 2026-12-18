<?php

declare(strict_types=1);

namespace LBCDev\FilamentSlotBooking;

use Filament\Contracts\Plugin;
use Filament\Panel;

class FilamentSlotBookingPlugin implements Plugin
{
    public static function make(): static
    {
        return app(static::class);
    }

    public function getId(): string
    {
        return 'filament-slot-booking';
    }

    public function register(Panel $panel): void {}

    public function boot(Panel $panel): void {}
}
