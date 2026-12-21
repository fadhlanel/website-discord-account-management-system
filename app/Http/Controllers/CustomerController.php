<?php

namespace App\Http\Controllers;

use App\Enums\PaymentStatus;
use App\Http\Requests\StoreCustomerRequest;
use App\Http\Requests\UpdateCustomerRequest;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Transaction;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CustomerController extends Controller
{
    public function __construct(private readonly ActivityLogger $activity) {}

    public function index(Request $request): Response
    {
        $this->authorize('viewAny', Customer::class);

        $search = $request->string('search')->trim()->value();
        $source = $request->string('source')->value();
        $sort = $request->string('sort', 'latest')->value();

        $customers = Customer::query()
            ->withCount('orders')
            ->withSum('orders as order_value', 'total')
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%")
                        ->orWhere('discord_username', 'like', "%{$search}%");
                });
            })
            ->when(in_array($source, ['discord', 'whatsapp', 'manual'], true), fn ($query) => $query->where('source', $source))
            ->when($sort === 'name', fn ($query) => $query->orderBy('name'))
            ->when($sort === 'orders', fn ($query) => $query->orderByDesc('orders_count'))
            ->when(! in_array($sort, ['name', 'orders'], true), fn ($query) => $query->latest())
            ->paginate(10)
            ->withQueryString()
            ->through(fn (Customer $customer): array => [
                'id' => $customer->id,
                'name' => $customer->name,
                'email' => $customer->email,
                'phone' => $customer->phone,
                'discord_id' => $customer->discord_id,
                'discord_username' => $customer->discord_username,
                'source' => $customer->source->value,
                'orders_count' => (int) $customer->orders_count,
                'order_value' => (float) ($customer->order_value ?? 0),
                'created_at' => $customer->created_at?->toIso8601String(),
            ]);

        return Inertia::render('Customers/Index', [
            'customers' => $customers,
            'filters' => [
                'search' => $search,
                'source' => $source,
                'sort' => $sort,
            ],
            'totalCustomers' => Customer::query()->count(),
        ]);
    }

    public function create(): Response
    {
        $this->authorize('create', Customer::class);

        return Inertia::render('Customers/Create');
    }

    public function store(StoreCustomerRequest $request): RedirectResponse
    {
        $customer = Customer::query()->create($request->validated());

        $this->activity->log($request->user(), 'customer.created', "Added customer {$customer->name}", $customer);

        return redirect()->route('customers.show', $customer)->with('success', 'Pelanggan berhasil ditambahkan.');
    }

    public function show(Customer $customer): Response
    {
        $this->authorize('view', $customer);

        $orders = $customer->orders()
            ->withCount('items')
            ->latest()
            ->limit(10)
            ->get()
            ->map(fn (Order $order): array => [
                'id' => $order->id,
                'order_number' => $order->order_number,
                'total' => (float) $order->total,
                'status' => $order->status->value,
                'payment_status' => $order->payment_status->value,
                'items_count' => (int) $order->items_count,
                'created_at' => $order->created_at?->toIso8601String(),
            ])
            ->all();

        $transactions = Transaction::query()
            ->whereIn('order_id', $customer->orders()->select('id'))
            ->with('order:id,order_number')
            ->latest()
            ->limit(10)
            ->get()
            ->map(fn (Transaction $transaction): array => [
                'id' => $transaction->id,
                'reference' => $transaction->reference,
                'order_number' => $transaction->order?->order_number,
                'amount' => (float) $transaction->amount,
                'method' => $transaction->method,
                'status' => $transaction->status->value,
                'created_at' => $transaction->created_at?->toIso8601String(),
            ])
            ->all();

        $tickets = $customer->tickets()
            ->latest()
            ->limit(10)
            ->get()
            ->map(fn ($ticket): array => [
                'id' => $ticket->id,
                'ticket_number' => $ticket->ticket_number,
                'subject' => $ticket->subject,
                'status' => $ticket->status->value,
                'priority' => $ticket->priority->value,
                'created_at' => $ticket->created_at?->toIso8601String(),
            ])
            ->all();

        $paidTotal = (float) Transaction::query()
            ->whereIn('order_id', $customer->orders()->select('id'))
            ->where('status', PaymentStatus::Paid->value)
            ->sum('amount');

        return Inertia::render('Customers/Show', [
            'customer' => [
                'id' => $customer->id,
                'name' => $customer->name,
                'email' => $customer->email,
                'phone' => $customer->phone,
                'discord_id' => $customer->discord_id,
                'discord_username' => $customer->discord_username,
                'source' => $customer->source->value,
                'notes' => $customer->notes,
                'created_at' => $customer->created_at?->toIso8601String(),
            ],
            'stats' => [
                'ordersCount' => $customer->orders()->count(),
                'paidTotal' => $paidTotal,
                'ticketsCount' => $customer->tickets()->count(),
            ],
            'orders' => $orders,
            'transactions' => $transactions,
            'tickets' => $tickets,
        ]);
    }

    public function edit(Customer $customer): Response
    {
        $this->authorize('update', $customer);

        return Inertia::render('Customers/Edit', [
            'customer' => [
                'id' => $customer->id,
                'name' => $customer->name,
                'email' => $customer->email,
                'phone' => $customer->phone,
                'discord_id' => $customer->discord_id,
                'discord_username' => $customer->discord_username,
                'source' => $customer->source->value,
                'notes' => $customer->notes,
            ],
        ]);
    }

    public function update(UpdateCustomerRequest $request, Customer $customer): RedirectResponse
    {
        $customer->update($request->validated());

        $this->activity->log($request->user(), 'customer.updated', "Updated customer {$customer->name}", $customer);

        return redirect()->route('customers.show', $customer)->with('success', 'Pelanggan berhasil diperbarui.');
    }

    public function destroy(Request $request, Customer $customer): RedirectResponse
    {
        $this->authorize('delete', $customer);

        if ($customer->orders()->exists() || $customer->tickets()->exists()) {
            return back()->with('error', 'Pelanggan dengan riwayat pesanan atau tiket tidak dapat dihapus.');
        }

        $name = $customer->name;
        $customer->delete();

        $this->activity->log($request->user(), 'customer.deleted', "Deleted customer {$name}");

        return redirect()->route('customers.index')->with('success', 'Pelanggan berhasil dihapus.');
    }
}
