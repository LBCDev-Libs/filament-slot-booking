<?php

declare(strict_types=1);

namespace LBCDev\FilamentSlotBooking\Forms\Components;

use Carbon\CarbonInterface;
use Closure;
use DateTimeImmutable;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Radio;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use LBCDev\SlotBooking\Contracts\Bookable;
use LBCDev\SlotBooking\SlotBooking;

class SlotPicker extends Group
{
    protected Bookable|Closure $resource;

    protected CarbonInterface|string|Closure|null $minimum = null;

    protected CarbonInterface|string|Closure|null $maximum = null;

    /** @var array<string, true> */
    protected array $full = [];

    public static function make(string|array|Closure $schema = 'starts_at'): static
    {
        if (! is_string($schema)) {
            return parent::make($schema);
        }

        return parent::make(fn (SlotPicker $component) => $component->fields($schema));
    }

    public function bookable(Bookable|Closure $recurso): static
    {
        $this->resource = $recurso;

        return $this;
    }

    public function minDate(CarbonInterface|string|Closure|null $date): static
    {
        $this->minimum = $date;

        return $this;
    }

    public function maxDate(CarbonInterface|string|Closure|null $date): static
    {
        $this->maximum = $date;

        return $this;
    }

    protected function fields(string $name): array
    {
        $date = $name.'_date';
        $radio = Radio::make($name)
            ->label(__('filament-slot-booking::messages.slot'))
            ->required()
            ->live()
            ->options(fn (Get $get) => $this->optionsFor($get($date)))
            ->disableOptionWhen(fn (string $value) => isset($this->full[$value]))
            ->in(fn (Radio $component) => array_keys($component->getEnabledOptions()))
            ->validationMessages([
                'in' => fn ($state, Get $get) => $this->unavailableMessage($state, $get($date)),
            ]);

        $picker = DatePicker::make($date)
            ->label(__('filament-slot-booking::messages.date'))
            ->format('Y-m-d')
            ->required()
            ->live()
            ->dehydrated(false)
            ->afterStateUpdated(fn (Set $set) => $set($name, null));

        if ($this->minimum !== null) {
            $picker->minDate($this->minimum);
        }

        if ($this->maximum !== null) {
            $picker->maxDate($this->maximum);
        }

        return [$picker, $radio];
    }

    protected function unavailableMessage(mixed $value, ?string $date): string
    {
        $start = is_string($value) && ! str_contains($value, "\0")
            ? DateTimeImmutable::createFromFormat(DATE_ATOM, $value)
            : false;
        if (! $start || $start->format(DATE_ATOM) !== $value || $start->format('Y-m-d') !== $date) {
            return __('slot-booking::errors.slot_not_found');
        }

        if (isset($this->full[$value])) {
            return __('slot-booking::errors.slot_full');
        }

        $resource = $this->evaluate($this->resource);
        $days = $resource->bookingMaxAdvanceDays();
        $today = $resource->bookingSchedule()->localDate(now());
        if ($days !== null && $date > $today->modify("+{$days} days")->format('Y-m-d')) {
            return __('slot-booking::errors.too_far');
        }

        if ($start < now()->addMinutes($resource->bookingMinNoticeMinutes())) {
            return __('slot-booking::errors.too_soon');
        }

        return __('slot-booking::errors.slot_not_found');
    }

    protected function optionsFor(?string $date): array
    {
        $this->full = [];
        $day = $date && preg_match('/^\d{4}-\d{2}-\d{2}$/D', $date)
            ? DateTimeImmutable::createFromFormat('!Y-m-d', $date)
            : false;
        if (! $day || $day->format('Y-m-d') !== $date) {
            return [];
        }

        $options = [];
        $resource = $this->evaluate($this->resource);
        foreach (app(SlotBooking::class)->availableSlots($resource, $date) as $available) {
            $slot = $available->slot;
            $value = $slot->start->format(DATE_ATOM);
            $label = $slot->start->format('H:i').' – '.$slot->end->format('H:i');
            if ($available->capacity > 1) {
                $label .= ' '.__('filament-slot-booking::messages.remaining', ['count' => $available->remaining]);
            }
            $options[$value] = $label;
            if (! $available->isAvailable()) {
                $this->full[$value] = true;
            }
        }

        return $options;
    }
}
