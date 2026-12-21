<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create([
            'password' => Hash::make('OldPassword123'),
        ]);
    }

    public function test_profile_page_renders_user_and_sessions(): void
    {
        DB::table('sessions')->insert([
            'id' => 'session-other',
            'user_id' => $this->admin->id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'Mozilla/5.0 Chrome/120',
            'payload' => '',
            'last_activity' => now()->timestamp,
        ]);

        $this->actingAs($this->admin)
            ->get('/profile')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Profile/Edit')
                ->where('user.id', $this->admin->id)
                ->where('user.email', $this->admin->email)
                ->has('sessions', 1)
                ->where('sessions.0.id', 'session-other')
            );
    }

    public function test_admin_can_update_profile(): void
    {
        $this->actingAs($this->admin)
            ->patch('/profile', [
                'name' => 'Admin Baru',
                'email' => 'admin-baru@guildops.test',
            ])
            ->assertSessionHasNoErrors();

        $this->admin->refresh();
        $this->assertSame('Admin Baru', $this->admin->name);
        $this->assertSame('admin-baru@guildops.test', $this->admin->email);
        $this->assertDatabaseHas('activity_logs', ['action' => 'profile.updated']);
    }

    public function test_profile_update_rejects_duplicate_email(): void
    {
        User::factory()->create(['email' => 'dipakai@example.com']);

        $this->actingAs($this->admin)
            ->patch('/profile', [
                'name' => 'Admin',
                'email' => 'dipakai@example.com',
            ])
            ->assertSessionHasErrors('email');
    }

    public function test_password_update_requires_correct_current_password(): void
    {
        $this->actingAs($this->admin)
            ->put('/profile/password', [
                'current_password' => 'SalahPassword123',
                'password' => 'NewStrongPass123',
                'password_confirmation' => 'NewStrongPass123',
            ])
            ->assertSessionHasErrors('current_password');

        $this->assertTrue(Hash::check('OldPassword123', $this->admin->fresh()->password));
    }

    public function test_password_update_changes_password_and_revokes_other_sessions(): void
    {
        DB::table('sessions')->insert([
            'id' => 'session-other',
            'user_id' => $this->admin->id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'Mozilla/5.0 Chrome/120',
            'payload' => '',
            'last_activity' => now()->timestamp,
        ]);

        $this->actingAs($this->admin)
            ->put('/profile/password', [
                'current_password' => 'OldPassword123',
                'password' => 'NewStrongPass123',
                'password_confirmation' => 'NewStrongPass123',
            ])
            ->assertSessionHasNoErrors();

        $this->assertTrue(Hash::check('NewStrongPass123', $this->admin->fresh()->password));
        $this->assertDatabaseMissing('sessions', ['id' => 'session-other']);
        $this->assertDatabaseHas('activity_logs', ['action' => 'profile.password_updated']);
    }

    public function test_password_update_rejects_weak_password(): void
    {
        $this->actingAs($this->admin)
            ->put('/profile/password', [
                'current_password' => 'OldPassword123',
                'password' => 'password',
                'password_confirmation' => 'password',
            ])
            ->assertSessionHasErrors('password');
    }

    public function test_admin_can_revoke_other_sessions(): void
    {
        DB::table('sessions')->insert([
            'id' => 'session-other',
            'user_id' => $this->admin->id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'Mozilla/5.0 Chrome/120',
            'payload' => '',
            'last_activity' => now()->timestamp,
        ]);

        $this->actingAs($this->admin)
            ->delete('/profile/sessions')
            ->assertSessionHasNoErrors();

        $this->assertDatabaseMissing('sessions', ['id' => 'session-other']);
        $this->assertDatabaseHas('activity_logs', ['action' => 'profile.sessions_revoked']);
    }

    public function test_non_admin_cannot_access_profile(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/profile')->assertForbidden();
    }
}
