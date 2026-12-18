<?php

declare(strict_types=1);

namespace LBCDev\FilamentSlotBooking;

use Illuminate\Support\ServiceProvider;

class FilamentSlotBookingServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $path = dirname(__DIR__).'/lang';
        $this->loadTranslationsFrom($path, 'filament-slot-booking');

        if ($this->app->runningInConsole()) {
            $this->publishes([
                $path => lang_path('vendor/filament-slot-booking'),
            ], 'filament-slot-booking-translations');
        }
    }
}
