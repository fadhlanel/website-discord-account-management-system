<?php

namespace App\Http\Controllers;

use App\Enums\PaymentStatus;
use App\Models\ActivityLog;
use App\Models\Transaction;
use App\Services\PaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class TransactionController extends Controller
{
    public function __construct(private readonly PaymentService $payments) {}

    public function index(Request $request): Response
    {
        $this->authorize('viewAny', Transaction::class);

        $search = $request->string('search')->trim()->value();
        $status = $request->string('status')->value();
        $method = $request->string('method')->value();
        $from = $request->string('from')->value();
        $to = $request->string('to')->value();

        $transactions = Transaction::query()
            ->with(['order:id,order_number,customer_id', 'order.customer:id,name'])
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('reference', 'like', "%{$search}%")
                        ->orWhere('provider_reference', 'like', "%{$search}%")
                        ->orWhereHas('order', function ($query) use ($search): void {
                            $query->where('order_number', 'like', "%{$search}%")
                                ->orWhereHas('customer', fn ($query) => $query->where('name', 'like', "%{$search}%"));
                        });
                });
            })
            ->when($status !== '', fn ($query) => $query->where('status', $status))
            ->when($method !== '', fn ($query) => $query->where('method', $method))
            ->when($from !== '', fn ($query) => $query->whereDate('created_at', '>=', $from))
            ->when($to !== '', fn ($query) => $query->whereDate('created_at', '<=', $to))
            ->latest()
            ->paginate(10)
            ->withQueryString()
            ->through(fn (Transaction $transaction): array => [
                'id' => $transaction->id,
                'reference' => $transaction->reference,
                'order_number' => $transaction->order?->order_number,
                'order_id' => $transaction->order_id,
                'customer' => $transaction->order?->customer?->name,
                'amount' => (float) $transaction->amount,
                'method' => $transaction->method,
                'status' => $transaction->status->value,
                'paid_at' => $transaction->paid_at?->toIso8601String(),
                'created_at' => $transaction->created_at?->toIso8601String(),
            ]);

        $paid = Transaction::query()->where('status', PaymentStatus::Paid->value);

        return Inertia::render('Transactions/Index', [
            'transactions' => $transactions,
            'filters' => [
                'search' => $search,
                'status' => $status,
                'method' => $method,
                'from' => $from,
                'to' => $to,
            ],
            'summary' => [
                'paidTotal' => (float) (clone $paid)->sum('amount'),
                'processingCount' => Transaction::query()
                    ->where('status', PaymentStatus::Processing->value)
                    ->count(),
                'processingTotal' => (float) Transaction::query()
                    ->where('status', PaymentStatus::Processing->value)
                    ->sum('amount'),
            ],
        ]);
    }

    public function show(Transaction $transaction): Response
    {
        $this->authorize('view', $transaction);

        $transaction->load(['order.customer', 'order.items', 'verifier:id,name']);

        $timeline = ActivityLog::query()
            ->with('user:id,name')
            ->where('subject_type', $transaction->getMorphClass())
            ->where('subject_id', $transaction->id)
            ->latest('created_at')
            ->limit(20)
            ->get()
            ->map(fn (ActivityLog $log): array => [
                'id' => $log->id,
                'user' => $log->user?->name ?? 'System',
                'action' => $log->action,
                'description' => $log->description,
                'created_at' => $log->created_at?->toIso8601String(),
            ])
            ->all();

        return Inertia::render('Transactions/Show', [
            'transaction' => [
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
                'order' => [
                    'id' => $transaction->order->id,
                    'order_number' => $transaction->order->order_number,
                    'total' => (float) $transaction->order->total,
                    'payment_status' => $transaction->order->payment_status->value,
                    'customer' => [
                        'id' => $transaction->order->customer->id,
                        'name' => $transaction->order->customer->name,
                        'email' => $transaction->order->customer->email,
                    ],
                ],
            ],
            'timeline' => $timeline,
        ]);
    }

    public function verify(Request $request, Transaction $transaction): RedirectResponse
    {
        $this->authorize('verify', $transaction);

        $this->payments->verify($transaction, $request->user());

        return back()->with('success', 'Pembayaran berhasil diverifikasi.');
    }

    public function refund(Request $request, Transaction $transaction): RedirectResponse
    {
        $this->authorize('refund', $transaction);

        $validated = $request->validate([
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        $this->payments->refund($transaction, $request->user(), $validated['reason'] ?? null);

        return back()->with('success', 'Pembayaran ditandai sebagai refund.');
    }
}
