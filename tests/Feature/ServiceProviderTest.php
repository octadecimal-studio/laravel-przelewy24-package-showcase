<?php

declare(strict_types=1);

namespace Octadecimal\Przelewy24\Tests\Feature;

use Octadecimal\Przelewy24\Tests\TestCase;

class ServiceProviderTest extends TestCase
{
    public function test_package_config_is_merged(): void
    {
        $this->assertTrue(config('przelewy24.sandbox'));
        $this->assertSame('PLN', config('przelewy24.currency'));
        $this->assertSame('/api/payment/webhook', config('przelewy24.webhook_path'));
        $this->assertSame('https://sandbox.przelewy24.pl', config('przelewy24.endpoints.sandbox'));
    }

    public function test_publish_groups_are_registered_for_console_apps(): void
    {
        $publishGroups = $this->app->getProvider(\Octadecimal\Przelewy24\Przelewy24ServiceProvider::class)::pathsToPublish(
            \Octadecimal\Przelewy24\Przelewy24ServiceProvider::class
        );

        $this->assertNotEmpty($publishGroups);
        $this->assertContains(config_path('przelewy24.php'), array_values($publishGroups));
    }
}
