<?php

declare(strict_types=1);

namespace Octadecimal\Przelewy24\Filament\Pages;

use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Http;
use Octadecimal\Przelewy24\Models\Przelewy24Settings;

/**
 * Filament 5 SettingsPage dla konfiguracji Przelewy24.
 *
 * Umozliwia adminowi edycje credentials P24 bez deploya .env.
 * Credentials sa szyfrowane w bazie (mutatory na modelu).
 *
 * Akcje:
 *  - Zapisz — persist credentials
 *  - Test Przelewy24 API — wywolanie testowej transakcji rejestru P24
 *    z bieżącymi credentials i zapis wyniku w polach `verification_*`.
 *
 * KML-0071 (J2 z STR-0008).
 */
class Przelewy24SettingsPage extends Page implements HasForms
{
    use InteractsWithForms;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-credit-card';

    protected string $view = 'przelewy24::filament.pages.settings';

    protected static string|null $navigationLabel = 'Przelewy24';

    protected static string|null $title = 'Konfiguracja Przelewy24';

    protected static string|\UnitEnum|null $navigationGroup = 'Ustawienia';

    protected static ?int $navigationSort = 110;

    public ?array $data = [];

    public function mount(): void
    {
        $settings = $this->getSettings();

        $this->form->fill([
            'merchant_id' => $settings->merchant_id,
            'pos_id' => $settings->pos_id,
            'crc' => $settings->crc,
            'api_key' => $settings->api_key,
            'sandbox' => $settings->sandbox,
            'return_url_override' => $settings->return_url_override,
            'webhook_path' => $settings->webhook_path,
        ]);
    }

    public function form(Schema $schema): Schema
    {
        $settings = $this->getSettings();

        return $schema
            ->components([
                Section::make('Credentials Przelewy24')
                    ->description('Dane logowania z panelu Przelewy24. Wszystkie wrazliwe pola sa zaszyfrowane w bazie.')
                    ->schema([
                        Toggle::make('sandbox')
                            ->label('Tryb testowy (sandbox)')
                            ->helperText('Wlacz dla testow (sandbox.przelewy24.pl), wylacz dla produkcji.')
                            ->live(),

                        TextInput::make('merchant_id')
                            ->label('Merchant ID')
                            ->required()
                            ->numeric()
                            ->minValue(1)
                            ->helperText('Identyfikator sprzedawcy z panelu Przelewy24.'),

                        TextInput::make('pos_id')
                            ->label('POS ID')
                            ->numeric()
                            ->minValue(1)
                            ->helperText('Opcjonalnie — domyslnie rowny Merchant ID.'),

                        TextInput::make('crc')
                            ->label('Klucz CRC')
                            ->required()
                            ->password()
                            ->revealable()
                            ->helperText('Klucz CRC z panelu Przelewy24.'),

                        TextInput::make('api_key')
                            ->label('Klucz API (Report Key)')
                            ->required()
                            ->password()
                            ->revealable()
                            ->helperText('Klucz API z panelu Przelewy24 (Raporty / Klucze API).'),
                    ])
                    ->columns(2),

                Section::make('URL-e (do wpisania w panelu P24)')
                    ->description('Te adresy nalezy wkleic w panelu Przelewy24 jako URL powrotu i URL statusu.')
                    ->schema([
                        Placeholder::make('webhook_url_display')
                            ->label('URL powiadomien (urlStatus)')
                            ->content(fn () => $settings->getWebhookUrl()),

                        Placeholder::make('return_url_display')
                            ->label('URL powrotu (urlReturn)')
                            ->content(fn () => $settings->getReturnUrl()),

                        TextInput::make('webhook_path')
                            ->label('Sciezka webhook (override)')
                            ->placeholder(config('przelewy24.webhook_path', '/api/payment/webhook'))
                            ->helperText('Pozostaw puste dla wartosci z config/przelewy24.php.'),

                        TextInput::make('return_url_override')
                            ->label('URL powrotu (override calego URL)')
                            ->url()
                            ->placeholder('https://twoja-domena.pl/rezerwacja/status')
                            ->helperText('Pozostaw puste dla domyslnego (config app.url + sciezka).'),
                    ])
                    ->columns(2)
                    ->collapsed(),

                Section::make('Status weryfikacji')
                    ->schema([
                        Placeholder::make('config_status')
                            ->label('Konfiguracja')
                            ->content(function () use ($settings) {
                                if (! $settings->isConfigured()) {
                                    return 'Brak wymaganych danych (merchant_id, crc, api_key)';
                                }
                                return $settings->sandbox
                                    ? 'Skonfigurowane (sandbox)'
                                    : 'Skonfigurowane (PRODUKCJA)';
                            }),

                        Placeholder::make('last_verification')
                            ->label('Ostatni test API')
                            ->content(function () use ($settings) {
                                if (! $settings->credentials_verified_at) {
                                    return '— nie wykonano —';
                                }
                                $when = $settings->credentials_verified_at->diffForHumans();
                                $status = $settings->verification_status === 'success' ? 'OK' : 'BLAD';
                                return "{$status} ({$when}): {$settings->verification_message}";
                            }),
                    ])
                    ->columns(2),
            ])
            ->statePath('data');
    }

    public function save(): void
    {
        $data = $this->form->getState();

        $settings = $this->getSettings();
        $settings->fill([
            'merchant_id' => $data['merchant_id'] ?? null,
            'pos_id' => $data['pos_id'] ?? null,
            'crc' => $data['crc'] ?? null,
            'api_key' => $data['api_key'] ?? null,
            'sandbox' => $data['sandbox'] ?? true,
            'return_url_override' => $data['return_url_override'] ?? null,
            'webhook_path' => $data['webhook_path'] ?? null,
        ])->save();

        Notification::make()
            ->title('Zapisano')
            ->body('Konfiguracja Przelewy24 zostala zaktualizowana.')
            ->success()
            ->send();
    }

    /**
     * Test Przelewy24 API — wywolanie endpointu /api/v1/testAccess.
     *
     * Endpoint zwraca 200 jesli credentials sa prawidlowe.
     * Wynik zapisywany w polach `verification_*` modelu.
     */
    public function testApi(): void
    {
        // Najpierw zapisz aktualne dane z formularza (zeby user nie musial klikac Zapisz dwa razy)
        $this->save();

        $settings = $this->getSettings()->refresh();

        if (! $settings->isConfigured()) {
            Notification::make()
                ->title('Brak konfiguracji')
                ->body('Uzupelnij Merchant ID, CRC i Klucz API przed testem.')
                ->warning()
                ->send();
            return;
        }

        try {
            $response = Http::withBasicAuth(
                (string) ($settings->pos_id ?: $settings->merchant_id),
                (string) $settings->api_key,
            )
                ->timeout((int) config('przelewy24.http_timeout', 15))
                ->acceptJson()
                ->get($settings->getBaseUrl() . '/api/v1/testAccess');

            if ($response->successful()) {
                $settings->forceFill([
                    'credentials_verified_at' => now(),
                    'verification_status' => 'success',
                    'verification_message' => 'Polaczenie OK (' . $response->status() . ').',
                ])->save();

                Notification::make()
                    ->title('Test API: OK')
                    ->body('Credentials Przelewy24 sa prawidlowe.')
                    ->success()
                    ->send();
                return;
            }

            $msg = "HTTP {$response->status()}: " . $this->shortBody($response->body());

            $settings->forceFill([
                'credentials_verified_at' => now(),
                'verification_status' => 'failed',
                'verification_message' => $msg,
            ])->save();

            Notification::make()
                ->title('Test API: BLAD')
                ->body($msg)
                ->danger()
                ->send();
        } catch (\Throwable $e) {
            $msg = $e->getMessage();
            $settings->forceFill([
                'credentials_verified_at' => now(),
                'verification_status' => 'failed',
                'verification_message' => $msg,
            ])->save();

            Notification::make()
                ->title('Test API: WYJATEK')
                ->body($msg)
                ->danger()
                ->send();
        }
    }

    protected function getSettings(): Przelewy24Settings
    {
        return Przelewy24Settings::singleton();
    }

    protected function getFormActions(): array
    {
        return [
            \Filament\Actions\Action::make('save')
                ->label('Zapisz')
                ->submit('save'),

            \Filament\Actions\Action::make('testApi')
                ->label('Test Przelewy24 API')
                ->color('warning')
                ->icon('heroicon-o-bolt')
                ->action('testApi'),
        ];
    }

    private function shortBody(string $body): string
    {
        $body = trim($body);
        return mb_strlen($body) > 200 ? mb_substr($body, 0, 200) . '…' : $body;
    }
}
