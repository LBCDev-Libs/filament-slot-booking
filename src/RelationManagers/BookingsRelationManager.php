<?php

declare(strict_types=1);

namespace LBCDev\FilamentSlotBooking\RelationManagers;

use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use LBCDev\FilamentSlotBooking\Actions\BookSlotAction;
use LBCDev\FilamentSlotBooking\Support\BookingStatusPresenter;
use LBCDev\FilamentSlotBooking\Tables\Columns\BookingStatusColumn;
use LBCDev\SlotBooking\Enums\BookingStatus;
use LBCDev\SlotBooking\Exceptions\InvalidBookingTransitionException;
use LBCDev\SlotBooking\Models\Booking;
use LBCDev\SlotBooking\SlotBooking;

class BookingsRelationManager extends RelationManager
{
    protected static string $relationship = 'bookings';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('filament-slot-booking::messages.bookings');
    }

    public function table(Table $table): Table
    {
        $owner = $this->getOwnerRecord();
        $schedule = $owner->bookingSchedule();
        $timezone = $schedule->timezone->getName();

        return $table
            ->defaultSort('starts_at', 'desc')
            ->columns([
                TextColumn::make('starts_at')->label(__('filament-slot-booking::messages.start'))
                    ->dateTime('d/m/Y H:i', $timezone)->sortable(),
                TextColumn::make('ends_at')->label(__('filament-slot-booking::messages.end'))
                    ->dateTime('d/m/Y H:i', $timezone),
                TextColumn::make('booker_id')->label(__('filament-slot-booking::messages.booker'))
                    ->formatStateUsing(fn (Booking $record) => class_basename($record->booker_type).' #'.$record->booker_id)
                    ->placeholder('—'),
                TextColumn::make('quantity')->label(__('filament-slot-booking::messages.quantity')),
                BookingStatusColumn::make('status'),
                TextColumn::make('reference')->label(__('filament-slot-booking::messages.reference'))->searchable(),
            ])
            ->filters([
                SelectFilter::make('status')->label(__('filament-slot-booking::messages.status'))
                    ->options(BookingStatusPresenter::options()),
                Filter::make('date')->label(__('filament-slot-booking::messages.date'))
                    ->schema([DatePicker::make('day')->label(__('filament-slot-booking::messages.date'))])
                    ->query(function (Builder $query, array $data) use ($schedule) {
                        if (filled($data['day'] ?? null)) {
                            $day = $schedule->localDate($data['day']);
                            $query->between($day, $day->modify('+1 day'));
                        }
                    }),
            ])
            ->headerActions($this->isReadOnly() ? [] : [BookSlotAction::make()->bookable($owner)])
            ->recordActions($this->isReadOnly() ? [] : static::bookingActions());
    }

    protected static function bookingActions(): array
    {
        return [
            static::statusTransitionAction('confirm', BookingStatus::Confirmed),
            static::statusTransitionAction('cancel', BookingStatus::Cancelled)
                ->schema([Textarea::make('reason')->label(__('filament-slot-booking::messages.reason'))]),
            static::statusTransitionAction('markNoShow', BookingStatus::NoShow),
            static::statusTransitionAction('complete', BookingStatus::Completed),
        ];
    }

    protected static function statusTransitionAction(string $name, BookingStatus $target): Action
    {
        return Action::make($name)
            ->label(__('filament-slot-booking::messages.actions.'.$name))
            ->color(BookingStatusPresenter::color($target))
            ->visible(fn (Booking $record) => $record->status->canTransitionTo($target))
            ->action(function (Booking $record, array $data) use ($target) {
                $service = app(SlotBooking::class);

                try {
                    match ($target) {
                        BookingStatus::Confirmed => $service->confirm($record),
                        BookingStatus::Cancelled => $service->cancel($record, $data['reason'] ?? null),
                        BookingStatus::NoShow => $service->markNoShow($record),
                        BookingStatus::Completed => $service->complete($record),
                    };
                } catch (InvalidBookingTransitionException $exception) {
                    Notification::make()->danger()->title($exception->getMessage())->send();
                }
            });
    }
}
