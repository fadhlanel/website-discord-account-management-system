<?php

namespace Tests\Feature;

use App\Enums\OrderPaymentStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Account;
use App\Models\ActivityLog;
use App\Models\Customer;
use App\Models\Order;
use App\Models\SupportTicket;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class DashboardAnalyticsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create();
    }

    public function test_dashboard_renders_kpis_and_chart(): void
    {
        $customer = Customer::factory()->create();
        $order = Order::factory()->for($customer)->create([
            'total' => 150000,
            'subtotal' => 150000,
            'status' => OrderStatus::Processing,
            'payment_status' => OrderPaymentStatus::Paid,
        ]);
        Transaction::factory()->for($order)->create([
            'amount' => 150000,
            'status' => PaymentStatus::Paid,
            'paid_at' => now(),
            'verified_at' => now(),
            'verified_by' => $this->admin->id,
        ]);

        $this->actingAs($this->admin)
            ->get('/')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dashboard')
                ->where('kpis.revenue.value', 150000)
                ->where('kpis.totalOrders', 1)
                ->where('kpis.activeOrders', 1)
                ->where('kpis.totalCustomers', 1)
                ->where('kpis.newCustomers', 1)
                ->has('revenueChart.labels')
                ->has('recentOrders', 1)
            );
    }

    public function test_dashboard_range_filter_changes_bucket_count(): void
    {
        $this->actingAs($this->admin)
            ->get('/?range=7d')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dashboard')
                ->where('range', '7d')
                ->where('periodLabel', '7 hari terakhir')
                ->has('revenueChart.labels', 7)
            );
    }

    public function test_analytics_summarises_revenue_orders_and_best_selling_account_types(): void
    {
        $customer = Customer::factory()->create(['created_at' => now()]);
        $first = Account::factory()->ofType('nitro')->create(['price' => 150000]);
        $second = Account::factory()->ofType('nitro')->create(['price' => 150000]);

        $this->actingAs($this->admin)->post('/orders', [
            'customer_id' => $customer->id,
            'items' => [['account_id' => $first->id], ['account_id' => $second->id]],
        ]);

        $order = Order::query()->firstOrFail();

        $this->actingAs($this->admin)
            ->post("/orders/{$order->id}/payments", [
                'amount' => 300000,
                'method' => 'bank_transfer',
            ]);

        $transaction = $order->transactions()->firstOrFail();
        $this->actingAs($this->admin)->post("/transactions/{$transaction->id}/verify");

        $from = now()->subDays(6)->toDateString();
        $to = now()->toDateString();

        $this->actingAs($this->admin)
            ->get("/analytics?from={$from}&to={$to}")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Analytics/Index')
                ->where('summary.totalRevenue', 300000)
                ->where('summary.totalOrders', 1)
                ->where('summary.completedOrders', 0)
                ->where('summary.newCustomers', 1)
                ->where('bestSellingAccountTypes.0.name', 'nitro')
                ->where('bestSellingAccountTypes.0.quantity', 2)
                ->where('bestSellingAccountTypes.0.revenue', 300000)
                ->has('charts.labels', 7)
                ->where('ordersByStatus.processing', 1)
            );
    }

    public function test_analytics_returns_zero_for_empty_range(): void
    {
        $from = now()->subDays(40)->toDateString();
        $to = now()->subDays(30)->toDateString();

        $this->actingAs($this->admin)
            ->get("/analytics?from={$from}&to={$to}")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Analytics/Index')
                ->where('summary.totalRevenue', 0)
                ->where('summary.totalOrders', 0)
                ->where('summary.revenueGrowth', null)
                ->where('bestSellingAccountTypes', [])
            );
    }

    public function test_global_search_returns_matching_records(): void
    {
        $customer = Customer::factory()->create(['name' => 'Bagas Pratama']);
        $account = Account::factory()->create([
            'discord_username' => 'bagas_account',
            'email' => 'bagas@example.com',
        ]);
        $order = Order::factory()->for($customer)->create();
        $ticket = SupportTicket::factory()->for($customer)->create(['subject' => 'Kendala Bagas']);

        $this->actingAs($this->admin)
            ->get('/search?q=Bagas')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Search/Index')
                ->where('query', 'Bagas')
                ->has('results.accounts', 1)
                ->has('results.customers', 1)
                ->has('results.orders', 1)
                ->has('results.tickets', 1)
                ->where('results.accounts.0.id', $account->id)
                ->where('results.orders.0.id', $order->id)
                ->where('results.tickets.0.id', $ticket->id)
            );
    }

    public function test_search_without_query_returns_empty_results(): void
    {
        $this->actingAs($this->admin)
            ->get('/search')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Search/Index')
                ->where('query', '')
                ->where('results.accounts', [])
                ->where('results.customers', [])
                ->where('results.orders', [])
                ->where('results.tickets', [])
            );
    }

    public function test_recent_activity_is_recorded_on_order_creation(): void
    {
        $customer = Customer::factory()->create();
        $account = Account::factory()->create(['price' => 100000]);

        $this->actingAs($this->admin)->post('/orders', [
            'customer_id' => $customer->id,
            'items' => [['account_id' => $account->id]],
        ]);

        $this->assertSame(1, ActivityLog::query()->where('action', 'order.created')->count());
    }
}
