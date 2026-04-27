<?php

declare(strict_types=1);

namespace Octadecimal\Przelewy24\Adapters;

use Octadecimal\Przelewy24\Models\Przelewy24Settings;
use Octadecimal\Rental\Contracts\PaymentProvider;
use Octadecimal\Rental\Contracts\PaymentResult;
use Octadecimal\Rental\Models\Rental;
use Octadecimal\Rental\Services\Przelewy24Service;

/**
 * Adapter laczacy interfejs `Octadecimal\Rental\Contracts\PaymentProvider`
 * z implementacja `Octadecimal\Rental\Services\Przelewy24Service`.
 *
 * Wczytuje credentials z modelu `Przelewy24Settings` (singleton w bazie)
 * przy kazdym wywolaniu — pozwala to na zmiany credentials runtime
 * (np. switch sandbox/production przez Filament SettingsPage) bez restartu.
 *
 * Auto-rejestracja przez `Przelewy24ServiceProvider::registerRentalAdapter()`
 * gdy zainstalowane jest octadecimalhq/reservation-system i flag
 * `przelewy24.auto_register_rental_adapter` jest true (domyslnie).
 *
 * UWAGA: Klasa nigdy nie powinna byc autoloaded jesli nie jest dostepny
 * pakiet octadecimalhq/reservation-system (interfejs i Service).
 * ServiceProvider weryfikuje to przed bind.
 *
 * KML-0073 (J4 z STR-0008).
 */
class RentalPaymentProvider implements PaymentProvider
{
    public function __construct(
        private readonly Przelewy24Settings $settings
    ) {}

    public function isConfigured(): bool
    {
        return $this->settings->isConfigured();
    }

    public function registerTransaction(Rental $rental): PaymentResult
    {
        return $this->makeService()->registerTransaction($rental);
    }

    public function verifyTransaction(string $sessionId, int $orderId, int $amount): bool
    {
        return $this->makeService()->verifyTransaction($sessionId, $orderId, $amount);
    }

    public function getWebhookUrl(): string
    {
        return $this->settings->getWebhookUrl();
    }

    public function getStatus(Rental $rental): string
    {
        return $this->makeService()->getStatus($rental);
    }

    /**
     * Utworz Przelewy24Service na podstawie aktualnych Settings z bazy.
     *
     * Wywolywane przy kazdej operacji — pozwala na runtime zmiany
     * credentials bez restartu/cache invalidation.
     */
    private function makeService(): Przelewy24Service
    {
        $settings = $this->settings->refresh();

        // Override pelnym URL: Przelewy24Service sklada urlReturn jako
        // {$appUrl}{$returnPath}, wiec dla pelnego URL zerujemy app_url
        // i przekazujemy override jako return_path. Webhook musi w tym
        // wypadku byc pelnym URL (Settings::getWebhookUrl() juz to zwraca).
        $hasOverride = ! empty($settings->return_url_override);

        return new Przelewy24Service([
            'merchant_id' => (int) ($settings->merchant_id ?? 0),
            'pos_id' => $settings->pos_id ? (int) $settings->pos_id : null,
            'crc' => (string) ($settings->crc ?? ''),
            'api_key' => (string) ($settings->api_key ?? ''),
            'sandbox' => (bool) $settings->sandbox,
            'app_url' => $hasOverride ? '' : (string) config('app.url'),
            'webhook_path' => $hasOverride
                ? $settings->getWebhookUrl() // pelny URL z config app.url + sciezki
                : ($settings->webhook_path ?: (string) config('przelewy24.webhook_path', '/api/payment/webhook')),
            'return_path' => $hasOverride
                ? $settings->return_url_override
                : (string) config('przelewy24.return_path', '/rezerwacja/status'),
            'currency' => (string) config('przelewy24.currency', 'PLN'),
            'description' => (string) config('przelewy24.description', 'Rezerwacja'),
        ]);
    }
}
