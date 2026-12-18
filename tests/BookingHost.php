<?php

declare(strict_types=1);

namespace LBCDev\FilamentSlotBooking\Tests;

use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use LBCDev\FilamentSlotBooking\Actions\BookSlotAction;
use Livewire\Component;

class BookingHost extends Component implements HasActions, HasSchemas
{
    use InteractsWithActions;
    use InteractsWithSchemas;

    public Court $court;

    public array $data = [];

    public function bookSlotAction(): BookSlotAction
    {
        return BookSlotAction::make()->bookable(fn () => $this->court);
    }

    public function render(): string
    {
        return '<div>{{ $this->bookSlotAction }}<x-filament-actions::modals /></div>';
    }
}
