<?php

namespace App\Http\Controllers;

use App\Enums\AccountStatus;
use App\Enums\OrderPaymentStatus;
use App\Models\Account;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Setting;
use App\Models\Transaction;
use App\Services\ActivityLogger;
use App\Services\CustomerResolver;
use App\Services\OrderService;
use App\Services\PaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class BotApiController extends Controller
{
    public function __construct(
        private readonly OrderService $orders,
        private readonly PaymentService $payments,
        private readonly CustomerResolver $customers,
        private readonly ActivityLogger $activity,
    ) {}

    public function status(): JsonResponse
    {
        return response()->json([
            'ok' => true,
            'business' => Setting::get('business_name', 'GUILD//OPS'),
            'stock' => [
                'available' => Account::query()->where('status', AccountStatus::Available->value)->count(),
                'reserved' => Account::query()->where('status', AccountStatus::Reserved->value)->count(),
                'sold' => Account::query()->where('status', AccountStatus::Sold->value)->count(),
            ],
            'time' => now()->toIso8601String(),
        ]);
    }

    public function accounts(Request $request): JsonResponse
    {
        $status = $request->string('status', 'available')->value();
        $search = $request->string('search')->trim()->value();
        $type = $request->string('type')->value();
        $limit = min(max($request->integer('limit', 50), 1), 100);

        $accounts = Account::query()
            ->when(in_array($status, ['available', 'reserved', 'sold'], true), fn ($query) => $query->where('status', $status))
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('code', 'like', "%{$search}%")
                        ->orWhere('discord_username', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->when($type !== '', fn ($query) => $query->where('account_type', $type))
            ->orderBy('price')
            ->limit($limit)
            ->get()
            ->map(fn (Account $account): array => $this->presentAccount($account))
            ->all();

        return response()->json([
            'data' => $accounts,
            'count' => count($accounts),
        ]);
    }

    public function account(Account $account): JsonResponse
    {
        $this->activity->log(
            null,
            'account.credentials_viewed',
            "Bot viewed credentials for account {$account->displayName()}",
            $account,
            ['via' => 'bot'],
        );

        return response()->json([
            'account' => [
                ...$this->presentAccount($account),
                'email_password' => $account->email_password,
                'discord_password' => $account->discord_password,
                'bind_email_password' => $account->bind_email_password,
            ],
        ]);
    }

    public function customers(Request $request): JsonResponse
    {
        $data = $request->validate([
            'discord_id' => ['nullable', 'string', 'max:32'],
            'discord_username' => ['nullable', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'max:32'],
            'name' => ['nullable', 'string', 'max:140'],
            'email' => ['nullable', 'string', 'email', 'max:255'],
        ]);

        if (empty($data['discord_id']) && empty($data['discord_username']) && empty($data['phone'])) {
            throw ValidationException::withMessages([
                'customer' => 'Provide discord_id, discord_username, or phone.',
            ]);
        }

        $customer = $this->customers->resolve($data);

        return response()->json([
            'customer' => $this->presentCustomer($customer),
        ], 201);
    }

    public function createOrder(Request $request): JsonResponse
    {
        $data = $request->validate([
            'customer' => ['required', 'array'],
            'customer.discord_id' => ['nullable', 'string', 'max:32'],
            'customer.discord_username' => ['nullable', 'string', 'max:100'],
            'customer.phone' => ['nullable', 'string', 'max:32'],
            'customer.name' => ['nullable', 'string', 'max:140'],
            'customer.email' => ['nullable', 'string', 'email', 'max:255'],
            'accounts' => ['required', 'array', 'min:1', 'max:50'],
            'mark_paid' => ['nullable', 'boolean'],
            'payment_method' => ['nullable', 'string', 'in:bank_transfer,cash,qris,e_wallet'],
            'provider_reference' => ['nullable', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $customerData = $data['customer'];

        if (empty($customerData['discord_id']) && empty($customerData['discord_username']) && empty($customerData['phone'])) {
            throw ValidationException::withMessages([
                'customer' => 'Provide discord_id, discord_username, or phone.',
            ]);
        }

        $customer = $this->customers->resolve($customerData);

        $accountIds = [];

        foreach ($data['accounts'] as $value) {
            $account = is_numeric($value)
                ? Account::query()->find((int) $value)
                : Account::query()->where('code', (string) $value)->first();

            if (! $account) {
                throw ValidationException::withMessages([
                    'accounts' => "Account {$value} was not found.",
                ]);
            }

            $accountIds[] = $account->id;
        }

        if (count($accountIds) !== count(array_unique($accountIds))) {
            throw ValidationException::withMessages([
                'accounts' => 'Duplicate accounts are not allowed.',
            ]);
        }

        $order = $this->orders->create([
            'customer_id' => $customer->id,
            'notes' => $data['notes'] ?? null,
            'items' => array_map(fn (int $id): array => ['account_id' => $id], $accountIds),
        ], null);

        if ($request->boolean('mark_paid')) {
            $this->payments->recordPaid($order, [
                'method' => $data['payment_method'] ?? 'bank_transfer',
                'amount' => $order->total,
                'provider_reference' => $data['provider_reference'] ?? null,
            ], null);
        }

        $order = $order->fresh(['customer', 'items.account', 'transactions']);

        return response()->json([
            'order' => $this->presentOrder($order),
        ], 201);
    }

    public function order(Order $order): JsonResponse
    {
        $order->load(['customer', 'items.account', 'transactions']);

        return response()->json([
            'order' => $this->presentOrder($order),
        ]);
    }

    public function updateTransaction(Request $request, Transaction $transaction): JsonResponse
    {
        $data = $request->validate([
            'status' => ['required', 'string', 'in:paid,refunded'],
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        if ($data['status'] === 'paid') {
            $transaction = $this->payments->verify($transaction, null);
        } else {
            $transaction = $this->payments->refund($transaction, null, $data['reason'] ?? null);
        }

        $transaction->load(['order', 'verifier:id,name']);

        return response()->json([
            'transaction' => $this->presentTransaction($transaction),
            'order' => [
                'order_number' => $transaction->order->order_number,
                'status' => $transaction->order->status->value,
                'payment_status' => $transaction->order->payment_status->value,
            ],
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function presentAccount(Account $account): array
    {
        return [
            'code' => $account->code,
            'category' => $account->category ?? 'discord',
            'discord_username' => $account->displayName(),
            'email' => $account->email,
            'bind_status' => $account->bind_status,
            'bind_mode' => $account->bind_mode,
            'bind_email' => $account->bind_email,
            'account_type' => $account->account_type,
            'account_created_at' => $account->account_created_at?->toDateString(),
            'account_age' => $account->ageLabel(),
            'price' => (float) $account->price,
            'status' => $account->status->value,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function presentCustomer(Customer $customer): array
    {
        return [
            'id' => $customer->id,
            'name' => $customer->name,
            'email' => $customer->email,
            'phone' => $customer->phone,
            'discord_id' => $customer->discord_id,
            'discord_username' => $customer->discord_username,
            'source' => $customer->source->value,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function presentOrder(Order $order): array
    {
        $paid = $order->payment_status === OrderPaymentStatus::Paid;

        return [
            'order_number' => $order->order_number,
            'status' => $order->status->value,
            'payment_status' => $order->payment_status->value,
            'total' => (float) $order->total,
            'notes' => $order->notes,
            'customer' => $this->presentCustomer($order->customer),
            'accounts' => $order->items->map(function ($item) use ($paid): array {
                $row = [
                    'code' => $item->account?->code,
                    'discord_username' => $item->account_username,
                    'account_type' => $item->account_type,
                    'unit_price' => (float) $item->unit_price,
                ];

                if ($paid && $item->account) {
                    $row['category'] = $item->account->category ?? 'discord';
                    $row['email'] = $item->account->email;
                    $row['email_password'] = $item->account->email_password;
                    $row['discord_password'] = $item->account->discord_password;
                    $row['bind_status'] = $item->account->bind_status;
                    $row['bind_mode'] = $item->account->bind_mode;
                    $row['bind_email'] = $item->account->bind_email;
                    $row['bind_email_password'] = $item->account->bind_email_password;
                }

                return $row;
            })->all(),
            'transactions' => $order->transactions
                ->map(fn (Transaction $transaction): array => $this->presentTransaction($transaction))
                ->all(),
            'created_at' => $order->created_at?->toIso8601String(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function presentTransaction(Transaction $transaction): array
    {
        return [
            'reference' => $transaction->reference,
            'amount' => (float) $transaction->amount,
            'method' => $transaction->method,
            'status' => $transaction->status->value,
            'provider_reference' => $transaction->provider_reference,
            'paid_at' => $transaction->paid_at?->toIso8601String(),
        ];
    }
}
