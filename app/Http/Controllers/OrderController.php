<?php

namespace App\Http\Controllers;

use App\Enums\AccountStatus;
use App\Enums\OrderPaymentStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Http\Requests\RecordPaymentRequest;
use App\Http\Requests\StoreOrderRequest;
use App\Http\Requests\UpdateOrderRequest;
use App\Http\Requests\UpdateOrderStatusRequest;
use App\Models\Account;
use App\Models\ActivityLog;
use App\Models\Customer;
use App\Models\Order;
use App\Services\ActivityLogger;
use App\Services\OrderService;
use App\Services\PaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class OrderController extends Controller
{
    public function __construct(
        private readonly OrderService $orders,
        private readonly PaymentService $payments,
        private readonly ActivityLogger $activity,
    ) {}

    public function index(Request $request): Response
    {
        $this->authorize('viewAny', Order::class);

        $search = $request->string('search')->trim()->value();
        $status = $request->string('status')->value();
        $paymentStatus = $request->string('payment_status')->value();
        $from = $request->string('from')->value();
        $to = $request->string('to')->value();

        $orders = Order::query()
            ->with('customer:id,name,email')
            ->withCount('items')
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('order_number', 'like', "%{$search}%")
                        ->orWhereHas('customer', function ($query) use ($search): void {
                            $query->where('name', 'like', "%{$search}%")
                                ->orWhere('email', 'like', "%{$search}%")
                                ->orWhere('discord_username', 'like', "%{$search}%");
                        });
                });
            })
            ->when($status !== '', fn ($query) => $query->where('status', $status))
            ->when($paymentStatus !== '', fn ($query) => $query->where('payment_status', $paymentStatus))
            ->when($from !== '', fn ($query) => $query->whereDate('created_at', '>=', $from))
            ->when($to !== '', fn ($query) => $query->whereDate('created_at', '<=', $to))
            ->latest()
            ->paginate(10)
            ->withQueryString()
            ->through(fn (Order $order): array => [
                'id' => $order->id,
                'order_number' => $order->order_number,
                'customer' => $order->customer ? [
                    'id' => $order->customer->id,
                    'name' => $order->customer->name,
                    'email' => $order->customer->email,
                ] : null,
                'items_count' => (int) $order->items_count,
                'total' => (float) $order->total,
                'status' => $order->status->value,
                'payment_status' => $order->payment_status->value,
                'created_at' => $order->created_at?->toIso8601String(),
            ]);

        return Inertia::render('Orders/Index', [
            'orders' => $orders,
            'filters' => [
                'search' => $search,
                'status' => $status,
                'payment_status' => $paymentStatus,
                'from' => $from,
                'to' => $to,
            ],
            'counts' => [
                'all' => Order::query()->count(),
                'pending' => Order::query()->where('status', OrderStatus::Pending->value)->count(),
                'processing' => Order::query()->where('status', OrderStatus::Processing->value)->count(),
                'completed' => Order::query()->where('status', OrderStatus::Completed->value)->count(),
                'cancelled' => Order::query()->where('status', OrderStatus::Cancelled->value)->count(),
            ],
        ]);
    }

    public function create(Request $request): Response
    {
        $this->authorize('create', Order::class);

        return Inertia::render('Orders/Create', [
            'selectedCustomerId' => $request->integer('customer_id') ?: null,
            'customers' => Customer::query()->orderBy('name')->get(['id', 'name', 'email']),
            'accounts' => Account::query()
                ->where('status', AccountStatus::Available->value)
                ->orderBy('account_type')
                ->orderBy('price')
                ->get()
                ->map(fn (Account $account): array => $this->accountOption($account))
                ->all(),
        ]);
    }

    public function store(StoreOrderRequest $request): RedirectResponse
    {
        $order = $this->orders->create($request->validated(), $request->user());

        return redirect()->route('orders.show', $order)->with('success', "Pesanan {$order->order_number} berhasil dibuat.");
    }

    public function show(Order $order): Response
    {
        $this->authorize('view', $order);

        $order->load(['customer', 'items', 'transactions.verifier:id,name']);

        $paidTotal = $order->transactions
            ->where('status', PaymentStatus::Paid)
            ->sum(fn ($transaction) => (float) $transaction->amount);

        $timeline = ActivityLog::query()
            ->with('user:id,name')
            ->where('subject_type', $order->getMorphClass())
            ->where('subject_id', $order->id)
            ->latest('created_at')
            ->limit(20)
            ->get()
            ->map(fn (ActivityLog $log): array => [
                'id' => $log->id,
                'user' => $log->user?->name ?? 'System',
                'action' => $log->action,
                'description' => $log->description,
                'metadata' => $log->metadata,
                'created_at' => $log->created_at?->toIso8601String(),
            ])
            ->all();

        return Inertia::render('Orders/Show', [
            'order' => [
                'id' => $order->id,
                'order_number' => $order->order_number,
                'status' => $order->status->value,
                'payment_status' => $order->payment_status->value,
                'subtotal' => (float) $order->subtotal,
                'total' => (float) $order->total,
                'notes' => $order->notes,
                'created_at' => $order->created_at?->toIso8601String(),
                'completed_at' => $order->completed_at?->toIso8601String(),
                'customer' => [
                    'id' => $order->customer->id,
                    'name' => $order->customer->name,
                    'email' => $order->customer->email,
                    'phone' => $order->customer->phone,
                    'discord_username' => $order->customer->discord_username,
                ],
                'items' => $order->items->map(fn ($item): array => [
                    'id' => $item->id,
                    'account_id' => $item->account_id,
                    'account_username' => $item->account_username,
                    'account_type' => $item->account_type,
                    'unit_price' => (float) $item->unit_price,
                    'line_total' => (float) $item->line_total,
                ])->all(),
                'transactions' => $order->transactions->map(fn ($transaction): array => [
                    'id' => $transaction->id,
                    'reference' => $transaction->reference,
                    'amount' => (float) $transaction->amount,
                    'method' => $transaction->method,
                    'status' => $transaction->status->value,
                    'provider_reference' => $transaction->provider_reference,
                    'notes' => $transaction->notes,
                    'verified_by' => $transaction->verifier?->name,
                    'verified_at' => $transaction->verified_at?->toIso8601String(),
                    'paid_at' => $transaction->paid_at?->toIso8601String(),
                    'created_at' => $transaction->created_at?->toIso8601String(),
                ])->all(),
            ],
            'paidTotal' => $paidTotal,
            'remainingBalance' => max(0, (float) $order->total - $paidTotal),
            'availableStatuses' => array_map(
                fn (OrderStatus $status): array => ['value' => $status->value, 'label' => $status->label()],
                $order->status->allowedTransitions(),
            ),
            'canEditItems' => $order->status === OrderStatus::Pending && $order->payment_status === OrderPaymentStatus::Unpaid,
            'timeline' => $timeline,
        ]);
    }

    public function edit(Order $order): Response
    {
        $this->authorize('update', $order);

        $order->load(['customer:id,name', 'items']);

        $canEditItems = $order->status === OrderStatus::Pending
            && $order->payment_status === OrderPaymentStatus::Unpaid;

        $selectedAccountIds = $order->items->pluck('account_id')->filter()->all();

        return Inertia::render('Orders/Edit', [
            'order' => [
                'id' => $order->id,
                'order_number' => $order->order_number,
                'customer_id' => $order->customer_id,
                'notes' => $order->notes,
                'status' => $order->status->value,
                'payment_status' => $order->payment_status->value,
                'items' => $order->items->map(fn ($item): array => [
                    'account_id' => $item->account_id,
                    'account_username' => $item->account_username,
                    'account_type' => $item->account_type,
                    'unit_price' => (float) $item->unit_price,
                ])->all(),
            ],
            'customers' => Customer::query()->orderBy('name')->get(['id', 'name', 'email']),
            'accounts' => Account::query()
                ->where(function ($query) use ($selectedAccountIds): void {
                    $query->where('status', AccountStatus::Available->value)
                        ->orWhereIn('id', $selectedAccountIds);
                })
                ->orderBy('account_type')
                ->orderBy('price')
                ->get()
                ->map(fn (Account $account): array => [
                    ...$this->accountOption($account),
                    'selected' => in_array($account->id, $selectedAccountIds, true),
                ])
                ->all(),
            'canEditItems' => $canEditItems,
        ]);
    }

    public function update(UpdateOrderRequest $request, Order $order): RedirectResponse
    {
        $data = $request->validated();

        $this->orders->update($order, $data, $request->user());

        return redirect()->route('orders.show', $order)->with('success', 'Pesanan berhasil diperbarui.');
    }

    public function updateStatus(UpdateOrderStatusRequest $request, Order $order): RedirectResponse
    {
        $this->orders->changeStatus($order, OrderStatus::from($request->validated('status')), $request->user());

        return back()->with('success', 'Status pesanan diperbarui.');
    }

    public function destroy(Request $request, Order $order): RedirectResponse
    {
        $this->authorize('delete', $order);

        $this->orders->delete($order, $request->user());

        return redirect()->route('orders.index')->with('success', 'Pesanan berhasil dihapus.');
    }

    public function recordPayment(RecordPaymentRequest $request, Order $order): RedirectResponse
    {
        $this->payments->recordManualPayment($order, $request->validated(), $request->user());

        return back()->with('success', 'Pembayaran manual dicatat dan menunggu verifikasi.');
    }

    /**
     * @return array<string, mixed>
     */
    private function accountOption(Account $account): array
    {
        return [
            'id' => $account->id,
            'code' => $account->code,
            'category' => $account->category ?? 'discord',
            'discord_username' => $account->displayName(),
            'account_type' => $account->account_type,
            'account_age' => $account->ageLabel(),
            'price' => (float) $account->price,
            'status' => $account->status->value,
        ];
    }
}
