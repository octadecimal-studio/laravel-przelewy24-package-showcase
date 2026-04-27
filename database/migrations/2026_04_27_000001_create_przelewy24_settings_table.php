<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tabela ustawien Przelewy24 — credentials per tenant/aplikacja.
 *
 * Wszystkie wrazliwe pola (crc, api_key) sa przechowywane jako encrypted
 * (Crypt::encryptString) — Laravel automatycznie deszyfruje przez 'encrypted' cast
 * w modelu Octadecimal\Przelewy24\Models\Przelewy24Settings.
 *
 * Singleton (jeden rekord na aplikacje) — wystarczy first-or-create.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('przelewy24_settings', function (Blueprint $table) {
            $table->uuid('id')->primary();

            // Credentials P24 — wszystkie wrazliwe pola encrypted w modelu
            $table->unsignedBigInteger('merchant_id')->nullable();
            $table->unsignedBigInteger('pos_id')->nullable();
            $table->text('crc')->nullable(); // encrypted
            $table->text('api_key')->nullable(); // encrypted

            // Tryb i sciezki
            $table->boolean('sandbox')->default(true);
            $table->string('return_url_override')->nullable();
            $table->string('webhook_path')->nullable();

            // Audyt
            $table->timestamp('credentials_verified_at')->nullable();
            $table->string('verification_status')->nullable(); // 'success' | 'failed' | null
            $table->text('verification_message')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('przelewy24_settings');
    }
};
