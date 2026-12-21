<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateSettingsRequest;
use App\Models\Setting;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class SettingsController extends Controller
{
    /**
     * @var array<string, string>
     */
    public const DEFAULTS = [
        'business_name' => 'GUILD//OPS',
        'business_email' => 'hello@guildops.id',
        'business_phone' => '',
        'business_address' => '',
        'currency_code' => 'IDR',
        'currency_symbol' => 'Rp',
        'timezone' => 'Asia/Jakarta',
        'date_format' => 'd M Y',
        'notify_new_order' => '1',
        'notify_payment_verified' => '1',
        'notify_new_ticket' => '0',
    ];

    public function __construct(private readonly ActivityLogger $activity) {}

    public function edit(): Response
    {
        return Inertia::render('Settings/Index', [
            'settings' => $this->currentSettings(),
            'bot' => [
                'configured' => Setting::get('bot_api_token_hash') !== null,
                'generated_at' => Setting::get('bot_api_token_created_at'),
                'api_base' => url('/api/bot'),
            ],
        ]);
    }

    public function generateBotToken(Request $request): RedirectResponse
    {
        $plainToken = 'gops_'.Str::random(48);

        Setting::set('bot_api_token_hash', hash('sha256', $plainToken), 'bot');
        Setting::set('bot_api_token_created_at', now()->toIso8601String(), 'bot');

        $this->activity->log($request->user(), 'settings.bot_token_generated', 'Generated Discord bot API token');

        return back()
            ->with('bot_token', $plainToken)
            ->with('success', 'Token bot berhasil dibuat. Salin sekarang — token tidak akan ditampilkan lagi.');
    }

    public function revokeBotToken(Request $request): RedirectResponse
    {
        Setting::query()->whereIn('key', ['bot_api_token_hash', 'bot_api_token_created_at'])->delete();

        $this->activity->log($request->user(), 'settings.bot_token_revoked', 'Revoked Discord bot API token');

        return back()->with('success', 'Token bot berhasil dicabut.');
    }

    public function update(UpdateSettingsRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        foreach (array_keys(self::DEFAULTS) as $key) {
            $group = match (true) {
                str_starts_with($key, 'notify_') => 'notifications',
                in_array($key, ['currency_code', 'currency_symbol', 'timezone', 'date_format'], true) => 'general',
                default => 'business',
            };

            $value = $validated[$key] ?? null;

            if (is_bool($value)) {
                $value = $value ? '1' : '0';
            }

            Setting::set($key, $value, $group);
        }

        $this->activity->log($request->user(), 'settings.updated', 'Updated application settings');

        return back()->with('success', 'Pengaturan berhasil disimpan.');
    }

    /**
     * @return array<string, string>
     */
    private function currentSettings(): array
    {
        $stored = Setting::query()->pluck('value', 'key')->all();

        return array_merge(self::DEFAULTS, array_intersect_key($stored, self::DEFAULTS));
    }
}
