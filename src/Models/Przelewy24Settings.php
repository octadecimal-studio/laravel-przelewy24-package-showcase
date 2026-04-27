<?php

declare(strict_types=1);

namespace Octadecimal\Przelewy24\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;

/**
 * Model singleton ustawien Przelewy24 — credentials per tenant/aplikacja.
 *
 * Wrazliwe pola (crc, api_key) sa szyfrowane mutatorami przez
 * Laravel `Crypt::encryptString` (deszyfrowanie graceful — gdy klucz APP_KEY
 * sie zmieni lub stare dane sa unencrypted, zwracana jest wartosc surowa).
 *
 * Audyt verification:
 *  - credentials_verified_at — czas ostatniego "Test P24 API"
 *  - verification_status — 'success' | 'failed' | null
 *  - verification_message — komunikat zwrotny (np. komunikat bledu)
 *
 * @property string $id
 * @property int|null $merchant_id
 * @property int|null $pos_id
 * @property string|null $crc (decrypted)
 * @property string|null $api_key (decrypted)
 * @property bool $sandbox
 * @property string|null $return_url_override
 * @property string|null $webhook_path
 * @property \Illuminate\Support\Carbon|null $credentials_verified_at
 * @property string|null $verification_status
 * @property string|null $verification_message
 */
class Przelewy24Settings extends Model
{
    use HasUuids;

    protected $table = 'przelewy24_settings';

    protected $guarded = [];

    protected $casts = [
        'merchant_id' => 'integer',
        'pos_id' => 'integer',
        'sandbox' => 'boolean',
        'credentials_verified_at' => 'datetime',
    ];

    // -------------------------------------------------------------------------
    // Encryption mutators
    // -------------------------------------------------------------------------

    public function getCrcAttribute(?string $value): ?string
    {
        return $this->decryptValue($value);
    }

    public function setCrcAttribute(?string $value): void
    {
        $this->attributes['crc'] = $this->encryptValue($value);
    }

    public function getApiKeyAttribute(?string $value): ?string
    {
        return $this->decryptValue($value);
    }

    public function setApiKeyAttribute(?string $value): void
    {
        $this->attributes['api_key'] = $this->encryptValue($value);
    }

    // -------------------------------------------------------------------------
    // Helpers
    // -------------------------------------------------------------------------

    /**
     * Singleton accessor — pobiera (lub tworzy) jedyny rekord.
     *
     * Jesli aplikacja kiedykolwiek bedzie multi-tenant na poziomie tego
     * modulu, scope mozna dodac w warstwie nadrzednej (adapter / context).
     */
    public static function singleton(): self
    {
        return static::firstOrCreate([], [
            'sandbox' => true,
        ]);
    }

    public function isConfigured(): bool
    {
        return $this->merchant_id > 0
            && ! empty($this->crc)
            && ! empty($this->api_key);
    }

    /**
     * Pelny URL webhook (urlStatus dla P24).
     */
    public function getWebhookUrl(): string
    {
        $path = $this->webhook_path ?: config('przelewy24.webhook_path', '/api/payment/webhook');
        return rtrim(config('app.url'), '/') . $path;
    }

    /**
     * Pelny URL powrotu (urlReturn dla P24). Override z DB ma priorytet.
     */
    public function getReturnUrl(): string
    {
        if (! empty($this->return_url_override)) {
            return $this->return_url_override;
        }
        $path = config('przelewy24.return_path', '/rezerwacja/status');
        return rtrim(config('app.url'), '/') . $path;
    }

    /**
     * Endpoint API w zaleznosci od trybu sandbox.
     */
    public function getBaseUrl(): string
    {
        $endpoints = config('przelewy24.endpoints', []);
        return $this->sandbox
            ? ($endpoints['sandbox'] ?? 'https://sandbox.przelewy24.pl')
            : ($endpoints['production'] ?? 'https://secure.przelewy24.pl');
    }

    // -------------------------------------------------------------------------
    // Private encryption helpers
    // -------------------------------------------------------------------------

    private function encryptValue(?string $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }
        return Crypt::encryptString($value);
    }

    private function decryptValue(?string $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }
        try {
            return Crypt::decryptString($value);
        } catch (\Exception $e) {
            return $value;
        }
    }
}
