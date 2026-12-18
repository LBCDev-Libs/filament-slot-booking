<?php

declare(strict_types=1);

namespace LBCDev\FilamentSlotBooking\Actions;

use Closure;
use DateTimeImmutable;
use Filament\Actions\Action;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Illuminate\Database\Eloquent\Model;
use LBCDev\FilamentSlotBooking\Forms\Components\SlotPicker;
use LBCDev\SlotBooking\Contracts\Bookable;
use LBCDev\SlotBooking\Exceptions\SlotNotAvailableException;
use LBCDev\SlotBooking\SlotBooking;

class BookSlotAction extends Action
{
    protected Bookable|Closure $resource;

    protected Model|Closure|null $customer = null;

    public static function getDefaultName(): ?string
    {
        return 'bookSlot';
    }

    public function bookable(Bookable|Closure $recurso): static
    {
        $this->resource = $recurso;

        return $this;
    }

    public function booker(Model|Closure|null $booker): static
    {
        $this->customer = $booker;

        return $this;
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->label(__('filament-slot-booking::messages.book'))
            ->schema(function (BookSlotAction $action) {
                $resource = $action->evaluate($action->resource);

                return [
                    SlotPicker::make('starts_at')->bookable($resource),
                    TextInput::make('quantity')
                        ->label(__('filament-slot-booking::messages.quantity'))
                        ->visible($resource->slotCapacity() > 1)
                        ->integer()->minValue(1)->maxValue(min(32767, $resource->slotCapacity()))
                        ->default(1)->required(),
                    Checkbox::make('attach_booker')
                        ->label(__('filament-slot-booking::messages.attach'))
                        ->visible($action->customer !== null)
                        ->default(true),
                    Textarea::make('notes')->label(__('filament-slot-booking::messages.notes')),
                ];
            })
            ->action(function (BookSlotAction $action, array $data) {
                try {
                    $booking = app(SlotBooking::class)->book(
                        $action->evaluate($action->resource),
                        new DateTimeImmutable($data['starts_at']),
                        ($data['attach_booker'] ?? false) ? $action->evaluate($action->customer) : null,
                        (int) ($data['quantity'] ?? 1),
                        ['notes' => $data['notes'] ?? null],
                    );
                } catch (SlotNotAvailableException $exception) {
                    Notification::make()->danger()->title(__('slot-booking::errors.'.$exception->getErrorCode()))->send();
                    $action->halt();
                }

                Notification::make()->success()
                    ->title(__('filament-slot-booking::messages.created'))
                    ->body($booking->reference)->send();
            });
    }
}
