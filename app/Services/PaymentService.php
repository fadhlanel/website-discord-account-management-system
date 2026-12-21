<?php

namespace App\Services;

use App\Enums\AccountStatus;
use App\Enums\OrderPaymentStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Account;
use App\Models\Order;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Manual payment ledger for orders.
 *
 * Payment status is only ever changed through verified server-side actions in this
 * service. A future payment gateway should call recordPaid() from its verified
 * webhook handler instead of trusting client-provided status values.
 */
class PaymentService
{
    public function __construct(
        private readonly ActivityLogger $activity,
        private readonly ReferenceGenerator $references,
    ) {}

    /**
     * Record a manual payment submitted for verification.
     *
     * @param  array{amount: string|float, method: string, provider_reference?: string|null, notes?: string|null}  $data
     */
    public function recordManualPayment(Order $order, array $data, ?User $actor = null): Transaction
    {
        return DB::transaction(function () use ($order, $data, $actor): Transaction {
            if ($order->status === OrderStatus::Cancelled) {
                throw ValidationException::withMessages([
                    'amount' => 'Payments cannot be recorded for cancelled orders.',
                ]);
            }

            if ($order->payment_status === OrderPaymentStatus::Paid) {
                throw ValidationException::withMessages([
                    'amount' => 'This order has already been paid in full.',
                ]);
            }

            $transaction = Transaction::query()->create([
                'order_id' => $order->id,
                'reference' => $this->references->transactionReference(),
                'amount' => number_format((float) $data['amount'], 2, '.', ''),
                'method' => $data['method'],
                'status' => PaymentStatus::Processing,
                'provider_reference' => $data['provider_reference'] ?? null,
                'notes' => $data['notes'] ?? null,
            ]);

            $order->payment_status = OrderPaymentStatus::Processing;
            $order->save();

            $this->activity->log(
                $actor,
                'payment.recorded',
                "Recorded payment {$transaction->reference} for order {$order->order_number}",
                $transaction,
                ['amount' => $transaction->amount, 'method' => $transaction->method],
            );

            return $transaction;
        });
    }

    /**
     * Record an already-settled payment (trusted bot/gateway flow).
     *
     * @param  array{amount?: string|float|null, method: string, provider_reference?: string|null, notes?: string|null}  $data
     */
    public function recordPaid(Order $order, array $data, ?User $actor = null): Transaction
    {
        return DB::transaction(function () use ($order, $data, $actor): Transaction {
            if ($order->status === OrderStatus::Cancelled) {
                throw ValidationException::withMessages([
                    'amount' => 'Payments cannot be recorded for cancelled orders.',
                ]);
            }

            if ($order->payment_status === OrderPaymentStatus::Paid) {
                throw ValidationException::withMessages([
                    'amount' => 'This order has already been paid in full.',
                ]);
            }

            $transaction = Transaction::query()->create([
                'order_id' => $order->id,
                'reference' => $this->references->transactionReference(),
                'amount' => number_format((float) ($data['amount'] ?? $order->total), 2, '.', ''),
                'method' => $data['method'],
                'status' => PaymentStatus::Paid,
                'provider_reference' => $data['provider_reference'] ?? null,
                'notes' => $data['notes'] ?? null,
                'verified_by' => $actor?->id,
                'verified_at' => now(),
                'paid_at' => now(),
            ]);

            $this->settle($order);

            $this->activity->log(
                $actor,
                'payment.verified',
                "Recorded paid transaction {$transaction->reference} for order {$order->order_number}",
                $transaction,
                ['amount' => $transaction->amount, 'method' => $transaction->method],
            );

            return $transaction;
        });
    }

    /**
     * Verify a pending transaction and settle the related order.
     */
    public function verify(Transaction $transaction, ?User $actor = null): Transaction
    {
        return DB::transaction(function () use ($transaction, $actor): Transaction {
            $transaction->loadMissing('order');

            if ($transaction->status !== PaymentStatus::Processing) {
                throw ValidationException::withMessages([
                    'transaction' => 'Only processing transactions can be verified.',
                ]);
            }

            $transaction->status = PaymentStatus::Paid;
            $transaction->verified_by = $actor?->id;
            $transaction->verified_at = now();
            $transaction->paid_at = now();
            $transaction->save();

            $order = $transaction->order;

            $this->settle($order);

            $this->activity->log(
                $actor,
                'payment.verified',
                "Verified payment {$transaction->reference} for order {$order->order_number}",
                $transaction,
                ['amount' => $transaction->amount],
            );

            return $transaction;
        });
    }

    /**
     * Mark a paid transaction as refunded and reconcile the order payment status.
     */
    public function refund(Transaction $transaction, ?User $actor = null, ?string $reason = null): Transaction
    {
        return DB::transaction(function () use ($transaction, $actor, $reason): Transaction {
            $transaction->loadMissing('order');

            if ($transaction->status !== PaymentStatus::Paid) {
                throw ValidationException::withMessages([
                    'transaction' => 'Only verified payments can be refunded.',
                ]);
            }

            $transaction->status = PaymentStatus::Refunded;
            $transaction->notes = trim(($transaction->notes ?? '')."\nRefund: ".($reason ?: 'No reason provided'));
            $transaction->save();

            $order = $transaction->order;
            $hasPaidBalance = $order->transactions()->where('status', PaymentStatus::Paid->value)->exists();
            $order->payment_status = $hasPaidBalance ? OrderPaymentStatus::Paid : OrderPaymentStatus::Refunded;
            $order->save();

            $this->activity->log(
                $actor,
                'payment.refunded',
                "Refunded payment {$transaction->reference} for order {$order->order_number}",
                $transaction,
                ['reason' => $reason],
            );

            return $transaction;
        });
    }

    /**
     * Recalculate the order payment status and mark inventory as sold on full payment.
     */
    private function settle(Order $order): void
    {
        $paidTotal = (float) $order->transactions()->where('status', PaymentStatus::Paid->value)->sum('amount');

        if ($paidTotal >= (float) $order->total) {
            $order->payment_status = OrderPaymentStatus::Paid;
            $this->markAccountsSold($order);
        } else {
            $order->payment_status = OrderPaymentStatus::Processing;
        }

        if ($order->status === OrderStatus::Pending) {
            $order->status = OrderStatus::Processing;
        }

        $order->save();
    }

    /**
     * Convert the accounts reserved by this order into sold inventory.
     */
    private function markAccountsSold(Order $order): void
    {
        $accountIds = $order->items()
            ->whereNotNull('account_id')
            ->pluck('account_id');

        if ($accountIds->isEmpty()) {
            return;
        }

        Account::query()
            ->whereIn('id', $accountIds)
            ->where('status', AccountStatus::Reserved->value)
            ->update(['status' => AccountStatus::Sold->value]);
    }
}
