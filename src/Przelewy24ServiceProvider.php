<?php

declare(strict_types=1);

namespace Octadecimal\Przelewy24;

use Illuminate\Support\ServiceProvider;

/**
 * Service provider dla pakietu Przelewy24.
 *
 * Rejestruje:
 *  - config/przelewy24.php (publishable + merge)
 *  - migracje database/migrations/
 *  - auto-rejestracja adaptera RentalPaymentProvider gdy zainstalowane
 *    octadecimalhq/reservation-system (KML-0073 / J4)
 *
 * @see config/przelewy24.php
 */
class Przelewy24ServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(
            __DIR__ . '/../config/przelewy24.php',
            'przelewy24'
        );

        // Auto-rejestracja adaptera dla reservation-system (J4 — KML-0073).
        // Wykonywana w boot() — patrz nizej.
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__ . '/../config/przelewy24.php' => config_path('przelewy24.php'),
            ], 'przelewy24-config');

            $this->publishes([
                __DIR__ . '/../database/migrations' => database_path('migrations'),
            ], 'przelewy24-migrations');

            $this->publishes([
                __DIR__ . '/../resources/views' => resource_path('views/vendor/przelewy24'),
            ], 'przelewy24-views');
        }

        $this->loadMigrationsFrom(__DIR__ . '/../database/migrations');
        $this->loadViewsFrom(__DIR__ . '/../resources/views', 'przelewy24');

        $this->registerRentalAdapter();
    }

    /**
     * Auto-rejestracja adaptera RentalPaymentProvider w container Laravel,
     * gdy zainstalowane jest octadecimalhq/reservation-system (KML-0073 / J4).
     *
     * Adapter laczy interfejs PaymentProvider z reservation-system
     * z implementacja Przelewy24Service z tego pakietu.
     */
    private function registerRentalAdapter(): void
    {
        if (! config('przelewy24.auto_register_rental_adapter', true)) {
            return;
        }

        $contractInterface = 'Octadecimal\\Rental\\Contracts\\PaymentProvider';
        $adapterClass = 'Octadecimal\\Przelewy24\\Adapters\\RentalPaymentProvider';

        // KOLEJNOSC WAZNA: short-circuit interface_exists przed class_exists.
        // Klasa adaptera implementuje interfejs z reservation-system —
        // jej autoload bez interfejsu spowoduje fatal error.
        if (! interface_exists($contractInterface)) {
            return;
        }
        if (! class_exists($adapterClass)) {
            return;
        }

        $this->app->bind($contractInterface, function ($app) use ($adapterClass) {
            $settings = \Octadecimal\Przelewy24\Models\Przelewy24Settings::singleton();
            return new $adapterClass($settings);
        });
    }
}
