<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Order;
use App\Models\SupportTicket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class CustomerManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create();
    }

    public function test_admin_can_view_customers_index(): void
    {
        Customer::factory()->count(3)->create();

        $this->actingAs($this->admin)
            ->get('/customers')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Customers/Index')
                ->has('customers.data', 3)
                ->where('totalCustomers', 3)
            );
    }

    public function test_admin_can_create_a_customer(): void
    {
        $this->actingAs($this->admin)
            ->post('/customers', [
                'name' => 'Bagas Pratama',
                'email' => 'bagas@example.com',
                'phone' => '081234567890',
                'discord_username' => 'bagasprtm',
                'source' => 'manual',
                'notes' => 'Pelanggan langganan bot.',
            ])
            ->assertRedirect();

        $customer = Customer::query()->firstOrFail();

        $this->assertSame('Bagas Pratama', $customer->name);
        $this->assertSame('bagas@example.com', $customer->email);
        $this->assertSame('manual', $customer->source->value);
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $this->admin->id,
            'action' => 'customer.created',
        ]);
    }

    public function test_admin_can_create_a_discord_customer_without_email(): void
    {
        $this->actingAs($this->admin)
            ->post('/customers', [
                'name' => 'Discord Buyer',
                'email' => null,
                'discord_id' => '123456789012345678',
                'discord_username' => 'discordbuyer',
                'source' => 'discord',
            ])
            ->assertRedirect();

        $customer = Customer::query()->firstOrFail();

        $this->assertNull($customer->email);
        $this->assertSame('123456789012345678', $customer->discord_id);
        $this->assertSame('discord', $customer->source->value);
    }

    public function test_customer_source_must_be_valid(): void
    {
        $this->actingAs($this->admin)
            ->post('/customers', [
                'name' => 'Invalid Source',
                'source' => 'telegram',
            ])
            ->assertSessionHasErrors('source');
    }

    public function test_customer_email_must_be_unique_and_valid(): void
    {
        Customer::factory()->create(['email' => 'taken@example.com']);

        $this->actingAs($this->admin)
            ->post('/customers', [
                'name' => 'Duplikat',
                'email' => 'taken@example.com',
            ])
            ->assertSessionHasErrors('email');

        $this->actingAs($this->admin)
            ->post('/customers', [
                'name' => 'Invalid',
                'email' => 'bukan-email',
            ])
            ->assertSessionHasErrors('email');
    }

    public function test_admin_can_update_a_customer(): void
    {
        $customer = Customer::factory()->create(['email' => 'old@example.com']);

        $this->actingAs($this->admin)
            ->put("/customers/{$customer->id}", [
                'name' => 'Nama Baru',
                'email' => 'new@example.com',
                'phone' => '0899999999',
                'discord_username' => 'newhandle',
                'source' => 'whatsapp',
                'notes' => null,
            ])
            ->assertRedirect("/customers/{$customer->id}");

        $customer->refresh();

        $this->assertSame('Nama Baru', $customer->name);
        $this->assertSame('new@example.com', $customer->email);
        $this->assertSame('newhandle', $customer->discord_username);
        $this->assertSame('whatsapp', $customer->source->value);
    }

    public function test_duplicate_discord_id_is_rejected(): void
    {
        Customer::factory()->create(['discord_id' => '111222333444555666']);

        $this->actingAs($this->admin)
            ->post('/customers', [
                'name' => 'Duplikat Discord',
                'discord_id' => '111222333444555666',
            ])
            ->assertSessionHasErrors('discord_id');
    }

    public function test_customers_index_supports_source_filter_and_search(): void
    {
        Customer::factory()->fromDiscord()->create(['name' => 'Discord One', 'discord_username' => 'd_one']);
        Customer::factory()->fromWhatsapp()->create(['name' => 'WhatsApp Two', 'phone' => '081299998888']);

        $this->actingAs($this->admin)
            ->get('/customers?source=discord&search=Discord')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Customers/Index')
                ->has('customers.data', 1)
                ->where('customers.data.0.name', 'Discord One')
                ->where('filters.source', 'discord')
            );
    }

    public function test_customer_detail_page_exposes_history(): void
    {
        $customer = Customer::factory()->create();
        $order = Order::factory()->for($customer)->create();
        SupportTicket::factory()->for($customer)->create();

        $this->actingAs($this->admin)
            ->get("/customers/{$customer->id}")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Customers/Show')
                ->where('customer.id', $customer->id)
                ->where('stats.ordersCount', 1)
                ->where('stats.ticketsCount', 1)
                ->has('orders', 1)
                ->has('tickets', 1)
                ->where('orders.0.id', $order->id)
            );
    }

    public function test_customer_with_orders_or_tickets_cannot_be_deleted(): void
    {
        $customerWithOrder = Customer::factory()->create();
        Order::factory()->for($customerWithOrder)->create();

        $this->actingAs($this->admin)
            ->delete("/customers/{$customerWithOrder->id}")
            ->assertSessionHas('error');

        $this->assertDatabaseHas('customers', ['id' => $customerWithOrder->id]);

        $customerWithTicket = Customer::factory()->create();
        SupportTicket::factory()->for($customerWithTicket)->create();

        $this->actingAs($this->admin)
            ->delete("/customers/{$customerWithTicket->id}")
            ->assertSessionHas('error');

        $this->assertDatabaseHas('customers', ['id' => $customerWithTicket->id]);
    }

    public function test_customer_without_history_can_be_deleted(): void
    {
        $customer = Customer::factory()->create();

        $this->actingAs($this->admin)
            ->delete("/customers/{$customer->id}")
            ->assertRedirect('/customers');

        $this->assertDatabaseMissing('customers', ['id' => $customer->id]);
        $this->assertDatabaseHas('activity_logs', ['action' => 'customer.deleted']);
    }

    public function test_non_admin_cannot_manage_customers(): void
    {
        $user = User::factory()->create();
        $customer = Customer::factory()->create();

        $this->actingAs($user)->get('/customers')->assertForbidden();
        $this->actingAs($user)->delete("/customers/{$customer->id}")->assertForbidden();
    }
}
