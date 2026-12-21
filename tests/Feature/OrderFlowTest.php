<?php

namespace Tests\Feature;

use App\Enums\AccountStatus;
use App\Enums\OrderPaymentStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Account;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class OrderFlowTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create();
    }

    /**
     * @return array{0: Customer, 1: Account, 2: Account}
     */
    private function fixtures(): array
    {
        $customer = Customer::factory()->create();
        $first = Account::factory()->create([
            'discord_username' => 'alpha_account',
            'account_type' => 'nitro',
            'price' => 150000,
        ]);
        $second = Account::factory()->create([
            'discord_username' => 'beta_account',
            'account_type' => 'aged',
            'price' => 250000,
        ]);

        return [$customer, $first, $second];
    }

    public function test_admin_can_create_an_order_with_account_snapshots_and_reserved_stock(): void
    {
        [$customer, $first, $second] = $this->fixtures();

        $response = $this->actingAs($this->admin)->post('/orders', [
            'customer_id' => $customer->id,
            'notes' => 'Tolong prioritaskan.',
            'items' => [
                ['account_id' => $first->id],
                ['account_id' => $second->id],
            ],
        ]);

        $order = Order::query()->firstOrFail();
        $response->assertRedirect("/orders/{$order->id}");

        $this->assertMatchesRegularExpression('/^ORD-\d{8}-[A-Z0-9]{5}$/', $order->order_number);
        $this->assertEquals(400000, (float) $order->subtotal);
        $this->assertEquals(400000, (float) $order->total);
        $this->assertSame(OrderStatus::Pending, $order->status);
        $this->assertSame(OrderPaymentStatus::Unpaid, $order->payment_status);
        $this->assertCount(2, $order->items);
        $this->assertDatabaseCount('transactions', 0);

        $this->assertDatabaseHas('order_items', [
            'order_id' => $order->id,
            'account_id' => $first->id,
            'account_username' => 'alpha_account',
            'account_type' => 'nitro',
            'unit_price' => 150000,
            'line_total' => 150000,
        ]);

        $this->assertSame(AccountStatus::Reserved, $first->fresh()->status);
        $this->assertSame(AccountStatus::Reserved, $second->fresh()->status);
    }

    public function test_unavailable_accounts_cannot_be_ordered(): void
    {
        [$customer, $first] = $this->fixtures();
        $sold = Account::factory()->sold()->create();
        $reserved = Account::factory()->reserved()->create();

        $this->actingAs($this->admin)
            ->post('/orders', [
                'customer_id' => $customer->id,
                'items' => [['account_id' => $sold->id]],
            ])
            ->assertSessionHasErrors('items');

        $this->actingAs($this->admin)
            ->post('/orders', [
                'customer_id' => $customer->id,
                'items' => [['account_id' => $reserved->id]],
            ])
            ->assertSessionHasErrors('items');

        $this->assertDatabaseCount('orders', 0);
        $this->assertSame(AccountStatus::Available, $first->fresh()->status);
    }

    public function test_price_changes_after_order_creation_do_not_alter_snapshots(): void
    {
        [$customer, $first] = $this->fixtures();

        $this->actingAs($this->admin)->post('/orders', [
            'customer_id' => $customer->id,
            'items' => [['account_id' => $first->id]],
        ]);

        $order = Order::query()->firstOrFail();
        $first->update(['price' => 999000, 'discord_username' => 'renamed_account']);

        $this->actingAs($this->admin)
            ->get("/orders/{$order->id}")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Orders/Show')
                ->where('order.items.0.account_username', 'alpha_account')
                ->where('order.items.0.unit_price', 150000)
                ->where('order.total', 150000)
            );

        $this->assertSame('alpha_account', $order->items()->firstOrFail()->account_username);
    }

    public function test_deleting_an_account_keeps_order_item_snapshot(): void
    {
        [$customer, $first] = $this->fixtures();

        $this->actingAs($this->admin)->post('/orders', [
            'customer_id' => $customer->id,
            'items' => [['account_id' => $first->id]],
        ]);

        $order = Order::query()->firstOrFail();
        Account::query()->whereKey($first->id)->update(['status' => AccountStatus::Available->value]);
        $this->actingAs($this->admin)->delete("/accounts/{$first->id}")->assertRedirect('/accounts');

        $item = $order->items()->firstOrFail();
        $this->assertNull($item->account_id);
        $this->assertSame('alpha_account', $item->account_username);
    }

    public function test_order_creation_validates_items(): void
    {
        [$customer] = $this->fixtures();

        $this->actingAs($this->admin)
            ->post('/orders', [
                'customer_id' => $customer->id,
                'items' => [],
            ])
            ->assertSessionHasErrors('items');

        $this->actingAs($this->admin)
            ->post('/orders', [
                'customer_id' => $customer->id,
                'items' => [['account_id' => 99999]],
            ])
            ->assertSessionHasErrors('items.0.account_id');

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_order_status_follows_the_state_machine(): void
    {
        $order = Order::factory()->create();

        $this->actingAs($this->admin)
            ->patch("/orders/{$order->id}/status", ['status' => 'processing'])
            ->assertSessionHasNoErrors();

        $this->assertSame(OrderStatus::Processing, $order->fresh()->status);

        $this->actingAs($this->admin)
            ->patch("/orders/{$order->id}/status", ['status' => 'completed'])
            ->assertSessionHasNoErrors();

        $order->refresh();
        $this->assertSame(OrderStatus::Completed, $order->status);
        $this->assertNotNull($order->completed_at);
    }

    public function test_invalid_status_transition_is_rejected(): void
    {
        $order = Order::factory()->create(['status' => OrderStatus::Completed]);

        $this->actingAs($this->admin)
            ->patch("/orders/{$order->id}/status", ['status' => 'pending'])
            ->assertSessionHasErrors('status');

        $this->assertSame(OrderStatus::Completed, $order->fresh()->status);
    }

    public function test_cancelling_an_order_releases_reserved_accounts(): void
    {
        [$customer, $first] = $this->fixtures();

        $this->actingAs($this->admin)->post('/orders', [
            'customer_id' => $customer->id,
            'items' => [['account_id' => $first->id]],
        ]);

        $order = Order::query()->firstOrFail();

        $this->actingAs($this->admin)
            ->patch("/orders/{$order->id}/status", ['status' => 'cancelled'])
            ->assertSessionHasNoErrors();

        $this->assertSame(AccountStatus::Available, $first->fresh()->status);
    }

    public function test_paid_order_cannot_be_cancelled_without_refund(): void
    {
        [$customer, $first] = $this->fixtures();

        $this->actingAs($this->admin)->post('/orders', [
            'customer_id' => $customer->id,
            'items' => [['account_id' => $first->id]],
        ]);

        $order = Order::query()->firstOrFail();

        $this->actingAs($this->admin)
            ->post("/orders/{$order->id}/payments", [
                'amount' => 150000,
                'method' => 'bank_transfer',
            ])
            ->assertSessionHasNoErrors();

        $transaction = $order->transactions()->firstOrFail();
        $this->actingAs($this->admin)->post("/transactions/{$transaction->id}/verify")->assertSessionHasNoErrors();

        $this->actingAs($this->admin)
            ->patch("/orders/{$order->id}/status", ['status' => 'cancelled'])
            ->assertSessionHasErrors('status');

        $this->assertSame(OrderStatus::Processing, $order->fresh()->status);
    }

    public function test_order_items_can_only_be_updated_while_pending_and_unpaid(): void
    {
        [$customer, $first, $second] = $this->fixtures();

        $this->actingAs($this->admin)->post('/orders', [
            'customer_id' => $customer->id,
            'items' => [['account_id' => $first->id]],
        ]);

        $order = Order::query()->firstOrFail();

        $this->actingAs($this->admin)
            ->put("/orders/{$order->id}", [
                'customer_id' => $customer->id,
                'notes' => 'Diubah.',
                'items' => [['account_id' => $second->id]],
            ])
            ->assertRedirect("/orders/{$order->id}");

        $order->refresh();
        $this->assertEquals(250000, (float) $order->total);
        $this->assertSame('beta_account', $order->items()->firstOrFail()->account_username);
        $this->assertSame(AccountStatus::Available, $first->fresh()->status);
        $this->assertSame(AccountStatus::Reserved, $second->fresh()->status);

        $this->actingAs($this->admin)->patch("/orders/{$order->id}/status", ['status' => 'processing']);

        $this->actingAs($this->admin)
            ->put("/orders/{$order->id}", [
                'customer_id' => $customer->id,
                'items' => [['account_id' => $first->id]],
            ])
            ->assertSessionHasErrors('items');

        $this->assertEquals(250000, (float) $order->fresh()->total);
    }

    public function test_recording_manual_payment_creates_a_processing_transaction(): void
    {
        [$customer, $first] = $this->fixtures();

        $this->actingAs($this->admin)->post('/orders', [
            'customer_id' => $customer->id,
            'items' => [['account_id' => $first->id]],
        ]);

        $order = Order::query()->firstOrFail();

        $this->actingAs($this->admin)
            ->post("/orders/{$order->id}/payments", [
                'amount' => 150000,
                'method' => 'bank_transfer',
                'provider_reference' => 'TRX-882910',
                'notes' => 'Transfer BCA',
                'status' => 'paid',
                'payment_status' => 'paid',
            ])
            ->assertSessionHasNoErrors();

        $order->refresh();
        $this->assertSame(OrderPaymentStatus::Processing, $order->payment_status);

        $recorded = $order->transactions()->where('provider_reference', 'TRX-882910')->firstOrFail();
        $this->assertSame(PaymentStatus::Processing, $recorded->status);
        $this->assertNull($recorded->verified_by);
        $this->assertNull($recorded->paid_at);
        $this->assertSame(AccountStatus::Reserved, $first->fresh()->status);

        $this->assertDatabaseHas('activity_logs', ['action' => 'payment.recorded']);
    }

    public function test_verifying_a_payment_settles_the_order_and_marks_accounts_sold(): void
    {
        [$customer, $first] = $this->fixtures();

        $this->actingAs($this->admin)->post('/orders', [
            'customer_id' => $customer->id,
            'items' => [['account_id' => $first->id]],
        ]);

        $order = Order::query()->firstOrFail();

        $this->actingAs($this->admin)
            ->post("/orders/{$order->id}/payments", [
                'amount' => 150000,
                'method' => 'bank_transfer',
            ])
            ->assertSessionHasNoErrors();

        $transaction = $order->transactions()->firstOrFail();

        $this->actingAs($this->admin)
            ->post("/transactions/{$transaction->id}/verify")
            ->assertSessionHasNoErrors();

        $transaction->refresh();
        $order->refresh();

        $this->assertSame(PaymentStatus::Paid, $transaction->status);
        $this->assertSame($this->admin->id, $transaction->verified_by);
        $this->assertNotNull($transaction->verified_at);
        $this->assertNotNull($transaction->paid_at);
        $this->assertSame(OrderPaymentStatus::Paid, $order->payment_status);
        $this->assertSame(OrderStatus::Processing, $order->status);
        $this->assertSame(AccountStatus::Sold, $first->fresh()->status);
    }

    public function test_partial_payment_keeps_order_awaiting_full_settlement(): void
    {
        [$customer, $second] = $this->fixtures();

        $this->actingAs($this->admin)->post('/orders', [
            'customer_id' => $customer->id,
            'items' => [['account_id' => $second->id]],
        ]);

        $order = Order::query()->firstOrFail();

        $this->actingAs($this->admin)
            ->post("/orders/{$order->id}/payments", [
                'amount' => 100000,
                'method' => 'bank_transfer',
            ])
            ->assertSessionHasNoErrors();

        $payment = $order->transactions()->where('status', PaymentStatus::Processing)->firstOrFail();

        $this->actingAs($this->admin)->post("/transactions/{$payment->id}/verify");

        $order->refresh();
        $this->assertSame(OrderPaymentStatus::Processing, $order->payment_status);
        $this->assertSame(OrderStatus::Processing, $order->status);
        $this->assertSame(AccountStatus::Reserved, $second->fresh()->status);
    }

    public function test_payment_cannot_be_recorded_for_paid_or_cancelled_orders(): void
    {
        $order = Order::factory()->create([
            'status' => OrderStatus::Cancelled,
            'payment_status' => OrderPaymentStatus::Unpaid,
        ]);

        $this->actingAs($this->admin)
            ->post("/orders/{$order->id}/payments", [
                'amount' => 150000,
                'method' => 'cash',
            ])
            ->assertSessionHasErrors('amount');

        $paidOrder = Order::factory()->create([
            'status' => OrderStatus::Completed,
            'payment_status' => OrderPaymentStatus::Paid,
        ]);

        $this->actingAs($this->admin)
            ->post("/orders/{$paidOrder->id}/payments", [
                'amount' => 150000,
                'method' => 'cash',
            ])
            ->assertSessionHasErrors('amount');
    }

    public function test_paid_transaction_can_be_refunded_once(): void
    {
        $order = Order::factory()->create([
            'status' => OrderStatus::Processing,
            'payment_status' => OrderPaymentStatus::Paid,
            'total' => 150000,
            'subtotal' => 150000,
        ]);

        $transaction = Transaction::factory()->paid()->for($order)->create([
            'amount' => 150000,
            'verified_by' => $this->admin->id,
        ]);

        $this->actingAs($this->admin)
            ->post("/transactions/{$transaction->id}/refund", ['reason' => 'Pesanan dibatalkan'])
            ->assertSessionHasNoErrors();

        $transaction->refresh();
        $order->refresh();

        $this->assertSame(PaymentStatus::Refunded, $transaction->status);
        $this->assertSame(OrderPaymentStatus::Refunded, $order->payment_status);
        $this->assertStringContainsString('Refund: Pesanan dibatalkan', (string) $transaction->notes);

        $this->actingAs($this->admin)
            ->post("/transactions/{$transaction->id}/refund")
            ->assertSessionHasErrors('transaction');
    }

    public function test_processing_transaction_can_be_verified_once_and_never_refunded_before_paid(): void
    {
        $transaction = Transaction::factory()->create();

        $this->actingAs($this->admin)
            ->post("/transactions/{$transaction->id}/refund")
            ->assertSessionHasErrors('transaction');

        $this->actingAs($this->admin)->post("/transactions/{$transaction->id}/verify")->assertSessionHasNoErrors();
        $this->actingAs($this->admin)->post("/transactions/{$transaction->id}/verify")->assertSessionHasErrors('transaction');

        $this->assertSame(PaymentStatus::Paid, $transaction->fresh()->status);
    }

    public function test_only_pending_unpaid_orders_can_be_deleted(): void
    {
        $pending = Order::factory()->create();
        $account = Account::factory()->reserved()->create();
        $pending->items()->create([
            'account_id' => $account->id,
            'account_username' => $account->discord_username,
            'account_type' => $account->account_type,
            'unit_price' => $account->price,
            'line_total' => $account->price,
        ]);

        $this->actingAs($this->admin)
            ->delete("/orders/{$pending->id}")
            ->assertRedirect('/orders');

        $this->assertDatabaseMissing('orders', ['id' => $pending->id]);
        $this->assertSame(AccountStatus::Available, $account->fresh()->status);

        $processing = Order::factory()->create(['status' => OrderStatus::Processing]);

        $this->actingAs($this->admin)
            ->delete("/orders/{$processing->id}")
            ->assertSessionHasErrors('order');

        $this->assertDatabaseHas('orders', ['id' => $processing->id]);
    }

    public function test_orders_index_supports_filters_and_pagination(): void
    {
        $customer = Customer::factory()->create(['name' => 'Pelanggan Filter']);
        Order::factory()->for($customer)->create(['order_number' => 'ORD-FILTER-001']);
        Order::factory()->count(12)->create();

        $this->actingAs($this->admin)
            ->get('/orders?search=FILTER')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Orders/Index')
                ->has('orders.data', 1)
                ->where('orders.data.0.order_number', 'ORD-FILTER-001')
                ->where('counts.all', 13)
            );
    }

    public function test_non_admin_cannot_access_orders_or_transactions(): void
    {
        $user = User::factory()->create();
        $order = Order::factory()->create();
        $transaction = Transaction::factory()->create();

        $this->actingAs($user)->get('/orders')->assertForbidden();
        $this->actingAs($user)->get("/orders/{$order->id}")->assertForbidden();
        $this->actingAs($user)->get('/transactions')->assertForbidden();
        $this->actingAs($user)->post("/transactions/{$transaction->id}/verify")->assertForbidden();
    }
}
