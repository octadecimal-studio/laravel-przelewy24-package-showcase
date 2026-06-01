# Laravel Przelewy24 Package Showcase

Sanitized public mirror of a Laravel/Filament package integrating Przelewy24
settings and payment-provider binding for a reservation system.

## What This Demonstrates

- Laravel service provider and package structure
- Filament 5 settings page
- Encrypted credential model patterns
- Payment-provider adapter integration
- Configuration, migrations and package views
- Testbench/PHPUnit coverage for package bootstrapping and runtime settings

## Code Map

- `src/Przelewy24ServiceProvider.php` registers config, migrations, views and the optional reservation-system adapter.
- `src/Models/Przelewy24Settings.php` stores merchant credentials with Laravel encryption mutators and exposes runtime URL helpers.
- `src/Adapters/RentalPaymentProvider.php` bridges the package to a reservation-system `PaymentProvider` contract.
- `src/Filament/Pages/Przelewy24SettingsPage.php` exposes merchant settings through Filament.
- `tests/Feature/*` verifies encrypted storage, singleton settings, URL generation and provider publishing.

## Sanitization Notes

No real merchant credentials are included. The repository is intended as a
portfolio-safe implementation sample.
