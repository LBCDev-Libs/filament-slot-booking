# lbcdev/filament-slot-booking

🚧 **Pre-1.0** · PHP ^8.2 · Laravel 12 y 13 · Filament 4 y 5 · MIT

Componentes para reservar turnos y gestionar reservas desde Filament. El ejemplo reproduce el alquiler de una pista deportiva del Ayuntamiento de Almonte, de lunes a viernes de 09:00 a 14:00, en turnos de una hora.

Dentro de la suite de LBCDev, `lbcdev/schedule-core` interpreta los horarios y genera los turnos. `lbcdev/laravel-slot-booking` calcula la ocupación, protege las escrituras concurrentes y guarda las reservas en UTC. Este paquete presenta esos datos mediante componentes nativos de Filament, sin JavaScript propio. Si usas `lbcdev/laravel-opening-hours`, puedes devolver `$this->schedule()` desde `bookingSchedule()`.

## Instalación

Cuando haya una versión publicada, ejecuta en la aplicación que ya tiene Filament instalado

```bash
composer require lbcdev/filament-slot-booking
php artisan migrate
```

Si las dependencias aún no están en Packagist, registra los repositorios VCS de [schedule-core](https://github.com/LBCDev-Libs/schedule-core) y [laravel-slot-booking](https://github.com/LBCDev-Libs/laravel-slot-booking) en el Composer de la aplicación. Composer solo consulta los repositorios del proyecto raíz. Ambos paquetes deben ofrecer una versión compatible con `^0.1`.

Laravel descubre el proveedor, las traducciones y la migración de reservas. Para personalizar los textos de la interfaz y los errores del servicio, ejecuta

```bash
php artisan vendor:publish --tag=filament-slot-booking-translations
php artisan vendor:publish --tag=slot-booking-translations
```

El registro en el panel es opcional. Puedes añadir `->plugin(\LBCDev\FilamentSlotBooking\FilamentSlotBookingPlugin::make())` al configurar el panel. El plugin deja la elección de recursos, permisos y widgets a la aplicación.

## Una pista de una hora por turno

Partimos de una tabla `courts` con `id`, `name` y timestamps. El trait proporciona la relación polimórfica `bookings()`, una plaza por turno y duración y paso de 60 minutos por defecto. Para una pista compartida añade una columna entera `slot_capacity` con la capacidad deseada.

```php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use LBCDev\ScheduleCore\Schedule;
use LBCDev\ScheduleCore\ValueObjects\DaySchedule;
use LBCDev\ScheduleCore\ValueObjects\WeeklySchedule;
use LBCDev\SlotBooking\Concerns\IsBookable;
use LBCDev\SlotBooking\Contracts\Bookable;

class Court extends Model implements Bookable
{
    use IsBookable;

    protected $fillable = ['name'];

    public function bookingSchedule(): Schedule
    {
        $week = new WeeklySchedule(array_fill(1, 5, DaySchedule::custom(['09:00-14:00'])));

        return new Schedule($week, timezone: 'Europe/Madrid');
    }
}
```

En el recurso Filament `CourtResource`, añade el gestor a las relaciones existentes

```php
public static function getRelations(): array
{
    return [
        \LBCDev\FilamentSlotBooking\RelationManagers\BookingsRelationManager::class,
    ];
}
```

Guarda una pista y abre su página de edición. En **Reservas → Reservar hueco**, elige un día laborable futuro. Verás cinco opciones desde 09:00–10:00 hasta 13:00–14:00. Los turnos completos siguen visibles y deshabilitados. Si hay varias plazas, cada opción muestra las restantes y el modal pide la cantidad.

El gestor muestra el tipo e identificador del titular, sin asumir que todos los modelos tienen un atributo `name`. Filtra por estado y por solapamiento con el día local. Las páginas de solo lectura omiten las acciones. Restringe el acceso al gestor a los operadores autorizados en tu aplicación.

Por defecto, las reservas nacen confirmadas. Para exigir confirmación, publica `slot-booking-config` y configura `initial_status` como `pending`. Una pendiente permite confirmar o cancelar. Una confirmada permite cancelar, marcar como no presentado o completar. La cancelación guarda el motivo en `meta.cancellation_reason`. Los tres estados finales liberan plazas.

## Componentes independientes

En las acciones de cabecera de una página de edición de pista puedes asociar al usuario autenticado. La casilla permite omitirlo. Sin `booker()` se crea una reserva anónima. El titular se resuelve en servidor y debe ser un modelo Eloquent guardado.

```php
protected function getHeaderActions(): array
{
    return [
        \LBCDev\FilamentSlotBooking\Actions\BookSlotAction::make()
            ->bookable($this->getRecord())
            ->booker(fn () => auth()->user()),
    ];
}
```

Para un formulario propio con una pista persistida en `$court`, añade este componente al esquema

```php
use LBCDev\FilamentSlotBooking\Forms\Components\SlotPicker;

SlotPicker::make('starts_at')
    ->bookable(fn () => $court)
    ->minDate(now('Europe/Madrid')->toDateString())
    ->maxDate(now('Europe/Madrid')->addDays(30)->toDateString());
```

El selector usa `starts_at_date` como campo auxiliar. Al cambiar de fecha limpia la selección. Al enviar solo devuelve `starts_at`, por ejemplo `2025-01-06T09:00:00+01:00`. Valida de nuevo los huecos habilitados para el día elegido. La disponibilidad puede cambiar entre la validación y la escritura. En un formulario propio llama a `app(\LBCDev\SlotBooking\SlotBooking::class)->book($court, new \DateTimeImmutable($data['starts_at']))` y captura `SlotNotAvailableException`. La acción incluida ya lo hace y muestra el mensaje de `slot-booking::errors` correspondiente.

En una tabla de reservas usa `\LBCDev\FilamentSlotBooking\Tables\Columns\BookingStatusColumn::make('status')`. Para otras vistas, `BookingStatusPresenter::label($status)` y `::color($status)` aceptan el enum `BookingStatus`.

En una página de pista añade el widget con el registro actual

```php
protected function getHeaderWidgets(): array
{
    return [
        \LBCDev\FilamentSlotBooking\Widgets\TodayBookingsWidget::make([
            'bookable' => $this->getRecord(),
        ]),
    ];
}
```

El primer indicador cuenta todas las reservas que se solapan con el día local, incluidas las canceladas. El segundo suma las plazas de las pendientes y confirmadas a lo largo del día.

## Desarrollo y compatibilidad

Ejecuta `composer install`, `vendor/bin/phpunit` y `vendor/bin/pint --test`. Las pruebas usan Testbench, SQLite en memoria y reloj fijo. Las acciones de fila se prueban directamente sin montar un panel.

| PHP | Laravel | Testbench | Filament | Verificación CI |
| --- | --- | --- | --- | --- |
| 8.2, 8.3, 8.4 | 12 | ^10 | ^4.0 y ^5.0 | Pendiente |
| 8.3, 8.4 | 13 | ^11 | ^4.0 y ^5.0 | Pendiente |

La [matriz de CI](.github/workflows/tests.yml) define diez combinaciones. Ninguna consta todavía como verificada. Laravel 13 exige PHP ≥8.3. Composer puede resolver PHPUnit 11.5 en PHP 8.2 y PHPUnit 12 en versiones compatibles. Filament 4 usa Livewire 3 y Filament 5 usa Livewire 4.
