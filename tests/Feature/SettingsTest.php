<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class SettingsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create();
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'business_name' => 'GUILD//OPS',
            'business_email' => 'hello@guildops.id',
            'business_phone' => '+62 812 0000 0000',
            'business_address' => 'Jakarta, Indonesia',
            'currency_code' => 'IDR',
            'currency_symbol' => 'Rp',
            'timezone' => 'Asia/Jakarta',
            'date_format' => 'd M Y',
            'notify_new_order' => true,
            'notify_payment_verified' => true,
            'notify_new_ticket' => false,
        ], $overrides);
    }

    public function test_settings_page_exposes_defaults(): void
    {
        $this->actingAs($this->admin)
            ->get('/settings')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Settings/Index')
                ->where('settings.currency_code', 'IDR')
                ->where('settings.currency_symbol', 'Rp')
                ->where('settings.timezone', 'Asia/Jakarta')
                ->where('settings.business_name', 'GUILD//OPS')
                ->where('bot.configured', false)
                ->where('bot.generated_at', null)
                ->where('bot.api_base', url('/api/bot'))
            );
    }

    public function test_admin_can_generate_a_bot_token_that_is_flashed_once_and_stored_hashed(): void
    {
        $response = $this->actingAs($this->admin)
            ->from('/settings')
            ->post('/settings/bot-token')
            ->assertRedirect('/settings');

        $token = $response->getSession()->get('bot_token');

        $this->assertIsString($token);
        $this->assertStringStartsWith('gops_', $token);
        $this->assertSame(53, strlen($token));
        $this->assertSame(hash('sha256', $token), Setting::get('bot_api_token_hash'));
        $this->assertNotNull(Setting::get('bot_api_token_created_at'));
        $this->assertDatabaseMissing('settings', ['value' => $token]);

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $this->admin->id,
            'action' => 'settings.bot_token_generated',
        ]);

        $this->actingAs($this->admin)
            ->get('/settings')
            ->assertInertia(fn (Assert $page) => $page
                ->component('Settings/Index')
                ->where('bot.configured', true)
            );
    }

    public function test_admin_can_revoke_the_bot_token(): void
    {
        Setting::set('bot_api_token_hash', hash('sha256', 'gops_test'), 'bot');
        Setting::set('bot_api_token_created_at', now()->toIso8601String(), 'bot');

        $this->actingAs($this->admin)
            ->from('/settings')
            ->delete('/settings/bot-token')
            ->assertRedirect('/settings');

        $this->assertNull(Setting::get('bot_api_token_hash'));
        $this->assertNull(Setting::get('bot_api_token_created_at'));
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $this->admin->id,
            'action' => 'settings.bot_token_revoked',
        ]);
    }

    public function test_admin_can_update_settings(): void
    {
        $this->actingAs($this->admin)
            ->put('/settings', $this->payload([
                'business_name' => 'GUILD Ops Studio',
                'currency_symbol' => 'Rp',
                'timezone' => 'Asia/Makassar',
                'notify_new_ticket' => true,
                'notify_new_order' => false,
            ]))
            ->assertSessionHasNoErrors();

        $this->assertSame('GUILD Ops Studio', Setting::get('business_name'));
        $this->assertSame('Asia/Makassar', Setting::get('timezone'));
        $this->assertSame('1', Setting::get('notify_new_ticket'));
        $this->assertSame('0', Setting::get('notify_new_order'));
        $this->assertSame('IDR', Setting::get('currency_code'));

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $this->admin->id,
            'action' => 'settings.updated',
        ]);
    }

    public function test_settings_validation_rejects_invalid_values(): void
    {
        $this->actingAs($this->admin)
            ->put('/settings', $this->payload([
                'business_email' => 'bukan-email',
                'timezone' => 'Mars/Olympus',
                'date_format' => 'invalid',
                'currency_code' => '',
            ]))
            ->assertSessionHasErrors(['business_email', 'timezone', 'date_format', 'currency_code']);
    }

    public function test_activity_logs_page_lists_and_filters_entries(): void
    {
        $otherAdmin = User::factory()->admin()->create();

        ActivityLog::query()->create([
            'user_id' => $this->admin->id,
            'action' => 'account.created',
            'description' => 'Created account alpha',
            'created_at' => now(),
        ]);
        ActivityLog::query()->create([
            'user_id' => $otherAdmin->id,
            'action' => 'payment.verified',
            'description' => 'Verified payment TXN-1',
            'created_at' => now(),
        ]);

        $this->actingAs($this->admin)
            ->get('/activity-logs')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('ActivityLogs/Index')
                ->has('logs.data', 2)
                ->has('admins', 2)
            );

        $this->actingAs($this->admin)
            ->get('/activity-logs?search=alpha&user='.$this->admin->id)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('ActivityLogs/Index')
                ->has('logs.data', 1)
                ->where('logs.data.0.description', 'Created account alpha')
            );
    }

    public function test_non_admin_cannot_access_settings_or_activity_logs(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/settings')->assertForbidden();
        $this->actingAs($user)->put('/settings', $this->payload())->assertForbidden();
        $this->actingAs($user)->get('/activity-logs')->assertForbidden();
        $this->actingAs($user)->post('/settings/bot-token')->assertForbidden();
        $this->actingAs($user)->delete('/settings/bot-token')->assertForbidden();
    }
}
