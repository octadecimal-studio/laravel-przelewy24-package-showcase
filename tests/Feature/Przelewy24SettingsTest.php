<?php

declare(strict_types=1);

namespace Octadecimal\Przelewy24\Tests\Feature;

use Illuminate\Support\Facades\Crypt;
use Octadecimal\Przelewy24\Models\Przelewy24Settings;
use Octadecimal\Przelewy24\Tests\TestCase;

class Przelewy24SettingsTest extends TestCase
{
    public function test_singleton_creates_sandbox_settings_record(): void
    {
        $settings = Przelewy24Settings::singleton();

        $this->assertTrue($settings->sandbox);
        $this->assertSame(1, Przelewy24Settings::query()->count());
        $this->assertTrue($settings->is(Przelewy24Settings::singleton()));
    }

    public function test_sensitive_credentials_are_encrypted_at_rest(): void
    {
        $settings = Przelewy24Settings::query()->create([
            'merchant_id' => 123456,
            'pos_id' => 123456,
            'crc' => 'crc-demo-value',
            'api_key' => 'api-key-demo-value',
            'sandbox' => true,
        ]);

        $raw = $settings->getRawOriginal();

        $this->assertNotSame('crc-demo-value', $raw['crc']);
        $this->assertNotSame('api-key-demo-value', $raw['api_key']);
        $this->assertSame('crc-demo-value', Crypt::decryptString($raw['crc']));
        $this->assertSame('api-key-demo-value', Crypt::decryptString($raw['api_key']));
        $this->assertSame('crc-demo-value', $settings->crc);
        $this->assertSame('api-key-demo-value', $settings->api_key);
    }

    public function test_runtime_urls_use_configured_paths_and_overrides(): void
    {
        config()->set('przelewy24.webhook_path', '/payments/p24/webhook');
        config()->set('przelewy24.return_path', '/payments/return');

        $settings = Przelewy24Settings::query()->create([
            'merchant_id' => 100,
            'crc' => 'crc',
            'api_key' => 'key',
            'sandbox' => false,
        ]);

        $this->assertSame('https://example.test/payments/p24/webhook', $settings->getWebhookUrl());
        $this->assertSame('https://example.test/payments/return', $settings->getReturnUrl());
        $this->assertSame('https://secure.przelewy24.pl', $settings->getBaseUrl());

        $settings->forceFill([
            'return_url_override' => 'https://merchant.example/thanks',
            'webhook_path' => '/tenant-a/p24/status',
            'sandbox' => true,
        ])->save();

        $this->assertSame('https://merchant.example/thanks', $settings->getReturnUrl());
        $this->assertSame('https://example.test/tenant-a/p24/status', $settings->getWebhookUrl());
        $this->assertSame('https://sandbox.przelewy24.pl', $settings->getBaseUrl());
    }

    public function test_configuration_requires_merchant_crc_and_api_key(): void
    {
        $settings = Przelewy24Settings::query()->make([
            'merchant_id' => 123456,
            'crc' => 'crc-demo-value',
            'api_key' => 'api-key-demo-value',
        ]);

        $this->assertTrue($settings->isConfigured());

        $settings->api_key = null;

        $this->assertFalse($settings->isConfigured());
    }
}
