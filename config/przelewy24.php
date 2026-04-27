<?php

declare(strict_types=1);

/**
 * Konfiguracja domyslna modulu Przelewy24.
 *
 * Wartosci tutaj sluza jako fallback. W praktyce credentials sa
 * przechowywane w bazie (tabela przelewy24_settings) i edytowalne
 * przez Filament SettingsPage. To pozwala na multi-tenant setup,
 * gdzie kazdy tenant ma wlasne klucze P24.
 */

return [
    /*
    |--------------------------------------------------------------------------
    | Tryb sandbox
    |--------------------------------------------------------------------------
    |
    | Kiedy true, wszystkie transakcje sa wysylane do sandbox.przelewy24.pl.
    | W produkcji ustaw na false aby uzywac secure.przelewy24.pl.
    |
    */
    'sandbox' => env('P24_SANDBOX', true),

    /*
    |--------------------------------------------------------------------------
    | Endpoints API Przelewy24
    |--------------------------------------------------------------------------
    */
    'endpoints' => [
        'sandbox' => 'https://sandbox.przelewy24.pl',
        'production' => 'https://secure.przelewy24.pl',
    ],

    /*
    |--------------------------------------------------------------------------
    | Domyslna waluta i opis transakcji
    |--------------------------------------------------------------------------
    */
    'currency' => env('P24_CURRENCY', 'PLN'),
    'description' => env('P24_DESCRIPTION', 'Rezerwacja'),

    /*
    |--------------------------------------------------------------------------
    | Domyslne sciezki (mozna nadpisac przez settings)
    |--------------------------------------------------------------------------
    |
    | Webhook path — gdzie P24 wysyla notyfikacje status (urlStatus).
    | Return path — dokad uzytkownik wraca po platnosci (urlReturn).
    |
    */
    'webhook_path' => env('P24_WEBHOOK_PATH', '/api/payment/webhook'),
    'return_path' => env('P24_RETURN_PATH', '/rezerwacja/status'),

    /*
    |--------------------------------------------------------------------------
    | Auto-register RentalPaymentProvider adapter
    |--------------------------------------------------------------------------
    |
    | Gdy true i pakiet octadecimalhq/reservation-system jest zainstalowany,
    | ServiceProvider automatycznie rejestruje adapter PaymentProvider
    | w container Laravel (KML-0073 / J4).
    |
    */
    'auto_register_rental_adapter' => env('P24_AUTO_REGISTER_RENTAL_ADAPTER', true),

    /*
    |--------------------------------------------------------------------------
    | Timeout HTTP do API P24
    |--------------------------------------------------------------------------
    */
    'http_timeout' => env('P24_HTTP_TIMEOUT', 15),
];
