<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_the_login_page(): void
    {
        $this->get('/')->assertRedirect('/login');
        $this->get('/accounts')->assertRedirect('/login');
        $this->get('/orders')->assertRedirect('/login');
    }

    public function test_login_page_renders_the_inertia_component(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('auth/Login'));
    }

    public function test_admin_can_log_in(): void
    {
        $admin = User::factory()->admin()->create([
            'password' => Hash::make('SecretPass123'),
        ]);

        $this->post('/login', [
            'email' => $admin->email,
            'password' => 'SecretPass123',
        ])->assertRedirect('/');

        $this->assertAuthenticatedAs($admin);
    }

    public function test_non_admin_users_cannot_log_in(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('SecretPass123'),
        ]);

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'SecretPass123',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_login_is_rate_limited_after_five_failed_attempts(): void
    {
        $admin = User::factory()->admin()->create([
            'password' => Hash::make('SecretPass123'),
        ]);

        foreach (range(1, 5) as $attempt) {
            $this->post('/login', [
                'email' => $admin->email,
                'password' => 'wrong-password',
            ])->assertSessionHasErrors('email');
        }

        $this->post('/login', [
            'email' => $admin->email,
            'password' => 'SecretPass123',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_admin_can_log_out(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->post('/logout')
            ->assertRedirect('/login');

        $this->assertGuest();
    }

    public function test_non_admin_users_are_forbidden_from_admin_routes(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/')->assertForbidden();
        $this->actingAs($user)->get('/accounts')->assertForbidden();
        $this->actingAs($user)->get('/settings')->assertForbidden();
    }

    public function test_password_can_be_reset_with_a_valid_token(): void
    {
        $admin = User::factory()->admin()->create([
            'password' => Hash::make('OldPassword123'),
        ]);

        $token = Password::createToken($admin);

        $this->post('/reset-password', [
            'token' => $token,
            'email' => $admin->email,
            'password' => 'NewStrongPass123',
            'password_confirmation' => 'NewStrongPass123',
        ])->assertRedirect('/login');

        $this->assertTrue(Hash::check('NewStrongPass123', $admin->fresh()->password));
    }

    public function test_reset_password_rejects_weak_passwords(): void
    {
        $admin = User::factory()->admin()->create();
        $token = Password::createToken($admin);

        $this->post('/reset-password', [
            'token' => $token,
            'email' => $admin->email,
            'password' => 'weak',
            'password_confirmation' => 'weak',
        ])->assertSessionHasErrors('password');
    }

    public function test_forgot_password_page_renders(): void
    {
        $this->get('/forgot-password')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('auth/ForgotPassword'));
    }

    public function test_health_endpoint_reports_ok(): void
    {
        $this->getJson('/health')
            ->assertOk()
            ->assertJson(['status' => 'ok', 'database' => 'ok']);
    }
}
