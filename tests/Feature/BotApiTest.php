<?php

namespace Tests\Feature;

use App\Enums\AccountStatus;
use App\Enums\OrderPaymentStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Account;
use App\Models\Order;
use App\Models\Setting;
use App\Models\Transaction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BotApiTest extends TestCase
{
    use RefreshDatabase;

    private string $token = 'gops_test_token_for_bot_api_1234567890abcdefghijkl';

    protected function setUp(): void
    {
        parent::setUp();

        Setting::set('bot_api_token_hash', hash('sha256', $this->token), 'bot');
        Setting::set('bot_api_token_created_at', now()->toIso8601String(), 'bot');
    }

    /**
     * @return array<string, string>
     */
    private function auth(): array
    {
        return ['Authorization' => 'Bearer '.$this->token];
    }

    public function test_bot_endpoints_require_a_valid_bearer_token(): void
    {
        $account = Account::factory()->create();

        $this->getJson('/api/bot/status')->assertUnauthorized();
        $this->getJson('/api/bot/status', ['Authorization' => 'Bearer wrong'])->assertUnauthorized();
        $this->withHeaders($this->auth())->getJson('/api/bot/status')->assertOk();

        Setting::query()->where('key', 'bot_api_token_hash')->delete();
        $this->withHeaders($this->auth())->getJson('/api/bot/status')->assertUnauthorized();
        $this->withHeaders($this->auth())->getJson("/api/bot/accounts/{$account->code}")->assertUnauthorized();
    }

    public function test_status_returns_stock_counts(): void
    {
        Account::factory()->count(2)->create();
        Account::factory()->reserved()->create();
        Account::factory()->sold()->create();

        $this->withHeaders($this->auth())
            ->getJson('/api/bot/status')
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('stock.available', 2)
            ->assertJsonPath('stock.reserved', 1)
            ->assertJsonPath('stock.sold', 1);
    }

    public function test_accounts_endpoint_lists_available_accounts_and_hides_credentials(): void
    {
        $available = Account::factory()->ofType('nitro')->create([
            'discord_username' => 'alpha_stock',
            'price' => 150000,
        ]);
        Account::factory()->sold()->create(['discord_username' => 'sold_stock']);

        $this->withHeaders($this->auth())
            ->getJson('/api/bot/accounts')
            ->assertOk()
            ->assertJsonPath('count', 1)
            ->assertJsonPath('data.0.code', $available->code)
            ->assertJsonPath('data.0.discord_username', 'alpha_stock')
            ->assertJsonPath('data.0.account_type', 'nitro')
            ->assertJsonPath('data.0.price', 150000)
            ->assertJsonMissingPath('data.0.email_password')
            ->assertJsonMissingPath('data.0.discord_password');

        $this->withHeaders($this->auth())
            ->getJson('/api/bot/accounts?status=sold')
            ->assertOk()
            ->assertJsonPath('count', 1)
            ->assertJsonPath('data.0.discord_username', 'sold_stock');

        $this->withHeaders($this->auth())
            ->getJson('/api/bot/accounts?search=alpha&type=nitro&limit=5')
            ->assertOk()
            ->assertJsonPath('count', 1)
            ->assertJsonPath('data.0.code', $available->code);

        $this->withHeaders($this->auth())
            ->getJson('/api/bot/accounts?type=aged')
            ->assertOk()
            ->assertJsonPath('count', 0);
    }

    public function test_account_detail_returns_credentials_and_logs_the_reveal(): void
    {
        $account = Account::factory()->create([
            'discord_username' => 'cred_account',
            'email_password' => 'mail-secret',
            'discord_password' => 'discord-secret',
        ]);

        $this->withHeaders($this->auth())
            ->getJson("/api/bot/accounts/{$account->code}")
            ->assertOk()
            ->assertJsonPath('account.code', $account->code)
            ->assertJsonPath('account.email_password', 'mail-secret')
            ->assertJsonPath('account.discord_password', 'discord-secret');

        $this->assertDatabaseHas('activity_logs', [
            'action' => 'account.credentials_viewed',
            'subject_type' => $account->getMorphClass(),
            'subject_id' => $account->id,
        ]);

        $this->withHeaders($this->auth())
            ->getJson('/api/bot/accounts/ACC-DOES-NOT-EXIST')
            ->assertNotFound();
    }

    public function test_customers_endpoint_resolves_discord_and_whatsapp_customers(): void
    {
        $this->withHeaders($this->auth())
            ->postJson('/api/bot/customers', [
                'discord_id' => '123456789012345678',
                'discord_username' => 'buyer_one',
            ])
            ->assertCreated()
            ->assertJsonPath('customer.source', 'discord')
            ->assertJsonPath('customer.discord_id', '123456789012345678')
            ->assertJsonPath('customer.name', 'buyer_one');

        $this->assertDatabaseCount('customers', 1);

        $this->withHeaders($this->auth())
            ->postJson('/api/bot/customers', [
                'discord_id' => '123456789012345678',
                'discord_username' => 'buyer_one',
            ])
            ->assertCreated();

        $this->assertDatabaseCount('customers', 1);

        $this->withHeaders($this->auth())
            ->postJson('/api/bot/customers', ['phone' => '081234567890'])
            ->assertCreated()
            ->assertJsonPath('customer.source', 'whatsapp')
            ->assertJsonPath('customer.phone', '081234567890');

        $this->withHeaders($this->auth())
            ->postJson('/api/bot/customers', ['name' => 'Tanpa Identitas'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('customer');
    }

    public function test_bot_can_create_an_order_that_reserves_accounts_and_returns_order_number(): void
    {
        $account = Account::factory()->create([
            'discord_username' => 'order_stock',
            'email_password' => 'mail-secret',
            'discord_password' => 'discord-secret',
            'price' => 150000,
        ]);

        $response = $this->withHeaders($this->auth())
            ->postJson('/api/bot/orders', [
                'customer' => [
                    'discord_id' => '555555555555555555',
                    'discord_username' => 'order_buyer',
                ],
                'accounts' => [$account->code],
                'notes' => 'Dari bot',
            ])
            ->assertCreated()
            ->assertJsonPath('order.status', 'pending')
            ->assertJsonPath('order.payment_status', 'unpaid')
            ->assertJsonPath('order.total', 150000)
            ->assertJsonPath('order.customer.source', 'discord')
            ->assertJsonPath('order.accounts.0.discord_username', 'order_stock')
            ->assertJsonMissingPath('order.accounts.0.email_password');

        $orderNumber = $response->json('order.order_number');
        $this->assertMatchesRegularExpression('/^ORD-\d{8}-[A-Z0-9]{5}$/', $orderNumber);
        $this->assertSame(AccountStatus::Reserved, $account->fresh()->status);
        $this->assertDatabaseCount('transactions', 0);

        $this->withHeaders($this->auth())
            ->getJson("/api/bot/orders/{$orderNumber}")
            ->assertOk()
            ->assertJsonPath('order.order_number', $orderNumber)
            ->assertJsonPath('order.accounts.0.code', $account->code)
            ->assertJsonMissingPath('order.accounts.0.discord_password');
    }

    public function test_bot_order_with_mark_paid_settles_payment_and_returns_credentials(): void
    {
        $account = Account::factory()->create([
            'discord_username' => 'paid_stock',
            'email_password' => 'mail-secret',
            'discord_password' => 'discord-secret',
            'price' => 150000,
        ]);

        $response = $this->withHeaders($this->auth())
            ->postJson('/api/bot/orders', [
                'customer' => ['discord_id' => '666666666666666666', 'discord_username' => 'paid_buyer'],
                'accounts' => [$account->id],
                'mark_paid' => true,
                'payment_method' => 'qris',
                'provider_reference' => 'QRIS-1',
            ])
            ->assertCreated()
            ->assertJsonPath('order.status', 'processing')
            ->assertJsonPath('order.payment_status', 'paid')
            ->assertJsonPath('order.accounts.0.email_password', 'mail-secret')
            ->assertJsonPath('order.accounts.0.discord_password', 'discord-secret')
            ->assertJsonPath('order.transactions.0.status', 'paid')
            ->assertJsonPath('order.transactions.0.method', 'qris');

        $this->assertSame(AccountStatus::Sold, $account->fresh()->status);
        $this->assertSame(OrderPaymentStatus::Paid, Order::query()->where('order_number', $response->json('order.order_number'))->firstOrFail()->payment_status);
    }

    public function test_bot_order_validation_rejects_unavailable_or_duplicate_accounts(): void
    {
        $sold = Account::factory()->sold()->create();
        $available = Account::factory()->create();

        $this->withHeaders($this->auth())
            ->postJson('/api/bot/orders', [
                'customer' => ['discord_id' => '777777777777777777'],
                'accounts' => [$sold->code],
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('items');

        $this->withHeaders($this->auth())
            ->postJson('/api/bot/orders', [
                'customer' => ['discord_id' => '777777777777777777'],
                'accounts' => [$available->code, $available->code],
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('accounts');

        $this->withHeaders($this->auth())
            ->postJson('/api/bot/orders', [
                'customer' => ['discord_id' => '777777777777777777'],
                'accounts' => ['ACC-UNKNOWN'],
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('accounts');

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_bot_can_verify_and_refund_transactions(): void
    {
        $order = Order::factory()->create([
            'status' => OrderStatus::Pending,
            'payment_status' => OrderPaymentStatus::Processing,
            'total' => 150000,
            'subtotal' => 150000,
        ]);
        $transaction = Transaction::factory()->for($order)->create([
            'amount' => 150000,
            'status' => PaymentStatus::Processing,
        ]);

        $this->withHeaders($this->auth())
            ->patchJson("/api/bot/transactions/{$transaction->reference}", ['status' => 'paid'])
            ->assertOk()
            ->assertJsonPath('transaction.status', 'paid')
            ->assertJsonPath('order.payment_status', 'paid')
            ->assertJsonPath('order.status', 'processing');

        $this->withHeaders($this->auth())
            ->patchJson("/api/bot/transactions/{$transaction->reference}", ['status' => 'paid'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('transaction');

        $this->withHeaders($this->auth())
            ->patchJson("/api/bot/transactions/{$transaction->reference}", [
                'status' => 'refunded',
                'reason' => 'Pesanan dibatalkan',
            ])
            ->assertOk()
            ->assertJsonPath('transaction.status', 'refunded')
            ->assertJsonPath('order.payment_status', 'refunded');
    }

    public function test_bot_transaction_update_validates_status_values(): void
    {
        $transaction = Transaction::factory()->create();

        $this->withHeaders($this->auth())
            ->patchJson("/api/bot/transactions/{$transaction->reference}", ['status' => 'processing'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('status');

        $this->assertSame(PaymentStatus::Processing, $transaction->fresh()->status);
    }
}
