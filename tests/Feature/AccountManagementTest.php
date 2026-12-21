<?php

namespace Tests\Feature;

use App\Enums\AccountStatus;
use App\Models\Account;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AccountManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create();
    }

    public function test_admin_can_view_the_accounts_index(): void
    {
        Account::factory()->count(2)->create();

        $this->actingAs($this->admin)
            ->get('/accounts')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Accounts/Index')
                ->has('accounts.data', 2)
                ->has('types')
                ->where('counts.total', 2)
                ->where('counts.available', 2)
            );
    }

    public function test_admin_can_create_an_account_with_generated_code_and_encrypted_passwords(): void
    {
        $this->actingAs($this->admin)
            ->post('/accounts', [
                'discord_username' => 'guild_buyer',
                'email' => 'buyer@example.com',
                'email_password' => 'mail-secret',
                'discord_password' => 'discord-secret',
                'account_type' => 'aged',
                'account_created_at' => now()->subYears(2)->toDateString(),
                'price' => 150000,
                'notes' => 'Akun siap jual.',
            ])
            ->assertRedirect();

        $account = Account::query()->firstOrFail();

        $this->assertStringStartsWith('ACC-', $account->code);
        $this->assertSame(AccountStatus::Available, $account->status);
        $this->assertSame('mail-secret', $account->email_password);
        $this->assertSame('discord-secret', $account->discord_password);
        $this->assertNotSame('mail-secret', $account->getRawOriginal('email_password'));
        $this->assertNotSame('discord-secret', $account->getRawOriginal('discord_password'));
        $this->assertEquals(150000, (float) $account->price);

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $this->admin->id,
            'action' => 'account.created',
            'subject_type' => $account->getMorphClass(),
            'subject_id' => $account->id,
        ]);
    }

    public function test_account_requires_a_unique_discord_username(): void
    {
        Account::factory()->create(['discord_username' => 'guild_buyer']);

        $this->actingAs($this->admin)
            ->post('/accounts', [
                'discord_username' => 'guild_buyer',
                'account_type' => 'aged',
                'price' => 100000,
            ])
            ->assertSessionHasErrors('discord_username');

        $this->assertDatabaseCount('accounts', 1);
    }

    public function test_account_validation_rejects_invalid_input(): void
    {
        $this->actingAs($this->admin)
            ->post('/accounts', [
                'discord_username' => '',
                'email' => 'not-an-email',
                'account_type' => '',
                'account_created_at' => now()->addDay()->toDateString(),
                'price' => -5,
            ])
            ->assertSessionHasErrors(['discord_username', 'email', 'account_type', 'account_created_at', 'price']);
    }

    public function test_editing_keeps_stored_credentials_when_password_inputs_are_empty(): void
    {
        $account = Account::factory()->create([
            'email_password' => 'mail-secret',
            'discord_password' => 'discord-secret',
        ]);

        $this->actingAs($this->admin)
            ->put("/accounts/{$account->id}", [
                'discord_username' => $account->discord_username,
                'email' => $account->email,
                'email_password' => '',
                'discord_password' => '',
                'account_type' => 'nitro',
                'price' => 200000,
            ])
            ->assertRedirect("/accounts/{$account->id}");

        $account->refresh();

        $this->assertSame('mail-secret', $account->email_password);
        $this->assertSame('discord-secret', $account->discord_password);
        $this->assertSame('nitro', $account->account_type);
        $this->assertEquals(200000, (float) $account->price);
    }

    public function test_credentials_endpoint_reveals_passwords_and_logs_the_reveal(): void
    {
        $account = Account::factory()->create([
            'email_password' => 'mail-secret',
            'discord_password' => 'discord-secret',
        ]);

        $this->actingAs($this->admin)
            ->getJson("/accounts/{$account->id}/credentials")
            ->assertOk()
            ->assertJson([
                'email_password' => 'mail-secret',
                'discord_password' => 'discord-secret',
            ]);

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $this->admin->id,
            'action' => 'account.credentials_viewed',
            'subject_type' => $account->getMorphClass(),
            'subject_id' => $account->id,
        ]);
    }

    public function test_account_show_never_exposes_passwords_in_props(): void
    {
        $account = Account::factory()->create([
            'email_password' => 'mail-secret',
            'discord_password' => 'discord-secret',
        ]);

        $this->actingAs($this->admin)
            ->get("/accounts/{$account->id}")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Accounts/Show')
                ->where('account.discord_username', $account->discord_username)
                ->missing('account.email_password')
                ->missing('account.discord_password')
            );
    }

    public function test_admin_can_delete_an_available_account_but_not_a_reserved_one(): void
    {
        $available = Account::factory()->create();
        $reserved = Account::factory()->reserved()->create();

        $this->actingAs($this->admin)
            ->delete("/accounts/{$available->id}")
            ->assertRedirect('/accounts');

        $this->assertDatabaseMissing('accounts', ['id' => $available->id]);

        $this->actingAs($this->admin)
            ->delete("/accounts/{$reserved->id}")
            ->assertSessionHas('error');

        $this->assertDatabaseHas('accounts', ['id' => $reserved->id]);
    }

    public function test_non_admin_cannot_manage_accounts(): void
    {
        $user = User::factory()->create();
        $account = Account::factory()->create();

        $this->actingAs($user)->get('/accounts')->assertForbidden();
        $this->actingAs($user)->post('/accounts', [])->assertForbidden();
        $this->actingAs($user)->get("/accounts/{$account->id}/credentials")->assertForbidden();
        $this->actingAs($user)->delete("/accounts/{$account->id}")->assertForbidden();

        $this->assertDatabaseHas('accounts', ['id' => $account->id]);
    }

    public function test_account_index_supports_search_status_and_type_filters(): void
    {
        Account::factory()->ofType('nitro')->create(['discord_username' => 'alpha_user']);
        Account::factory()->ofType('aged')->create(['discord_username' => 'beta_user']);
        Account::factory()->ofType('nitro')->sold()->create(['discord_username' => 'gamma_user']);

        $this->actingAs($this->admin)
            ->get('/accounts?search=alpha&status=available&type=nitro')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Accounts/Index')
                ->has('accounts.data', 1)
                ->where('accounts.data.0.discord_username', 'alpha_user')
            );
    }
}
