<?php

namespace App\Services;

use App\Enums\AccountStatus;
use App\Enums\OrderPaymentStatus;
use App\Enums\OrderStatus;
use App\Models\Account;
use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderService
{
    public function __construct(
        private readonly ActivityLogger $activity,
        private readonly ReferenceGenerator $references,
    ) {}

    /**
     * Create an order, reserving the selected account inventory.
     *
     * @param  array{customer_id: int, notes?: string|null, items: array<int, array{account_id: int}>}  $data
     */
    public function create(array $data, ?User $actor = null): Order
    {
        return DB::transaction(function () use ($data, $actor): Order {
            $accounts = $this->loadAccounts($data['items']);

            $order = Order::query()->create([
                'order_number' => $this->references->orderNumber(),
                'customer_id' => $data['customer_id'],
                'status' => OrderStatus::Pending,
                'payment_status' => OrderPaymentStatus::Unpaid,
                'subtotal' => '0',
                'total' => '0',
                'notes' => $data['notes'] ?? null,
            ]);

            $subtotal = $this->attachAccounts($order, $accounts);

            $order->subtotal = number_format($subtotal, 2, '.', '');
            $order->total = number_format($subtotal, 2, '.', '');
            $order->save();

            $this->activity->log($actor, 'order.created', "Created order {$order->order_number}", $order, [
                'total' => $order->total,
                'accounts' => count($accounts),
            ]);

            return $order->load(['customer', 'items', 'transactions']);
        });
    }

    /**
     * Update order metadata and (while still editable) reserved accounts.
     *
     * @param  array{customer_id: int, notes?: string|null, items?: array<int, array{account_id: int}>}  $data
     */
    public function update(Order $order, array $data, ?User $actor = null): Order
    {
        return DB::transaction(function () use ($order, $data, $actor): Order {
            $order->load(['items']);

            $order->customer_id = $data['customer_id'];
            $order->notes = $data['notes'] ?? null;

            if (isset($data['items'])) {
                $isEditable = $order->status === OrderStatus::Pending
                    && $order->payment_status === OrderPaymentStatus::Unpaid;

                if (! $isEditable) {
                    throw ValidationException::withMessages([
                        'items' => 'Items can only be changed while the order is pending and unpaid.',
                    ]);
                }

                $this->releaseReservedAccounts($order);

                $accounts = $this->loadAccounts($data['items']);

                $order->items()->delete();
                $subtotal = $this->attachAccounts($order, $accounts);

                $order->subtotal = number_format($subtotal, 2, '.', '');
                $order->total = number_format($subtotal, 2, '.', '');
            }

            $order->save();

            $this->activity->log($actor, 'order.updated', "Updated order {$order->order_number}", $order);

            return $order->load(['customer', 'items', 'transactions']);
        });
    }

    /**
     * Transition an order to a new status following the allowed state machine.
     */
    public function changeStatus(Order $order, OrderStatus $status, ?User $actor = null): Order
    {
        return DB::transaction(function () use ($order, $status, $actor): Order {
            $previous = $order->status;

            if ($previous === $status) {
                return $order;
            }

            if (! in_array($status, $previous->allowedTransitions(), true)) {
                throw ValidationException::withMessages([
                    'status' => "Cannot change status from {$previous->label()} to {$status->label()}.",
                ]);
            }

            if ($status === OrderStatus::Cancelled && $order->payment_status === OrderPaymentStatus::Paid) {
                throw ValidationException::withMessages([
                    'status' => 'Refund the payment before cancelling a paid order.',
                ]);
            }

            if ($status === OrderStatus::Cancelled) {
                $this->releaseReservedAccounts($order);
            }

            $order->status = $status;
            $order->completed_at = $status === OrderStatus::Completed ? now() : null;
            $order->save();

            $this->activity->log(
                $actor,
                'order.status_updated',
                "Order {$order->order_number} status changed from {$previous->label()} to {$status->label()}",
                $order,
                ['from' => $previous->value, 'to' => $status->value],
            );

            return $order;
        });
    }

    /**
     * Delete an order only while it is still pending and unpaid.
     */
    public function delete(Order $order, ?User $actor = null): void
    {
        DB::transaction(function () use ($order, $actor): void {
            if ($order->status !== OrderStatus::Pending || $order->payment_status !== OrderPaymentStatus::Unpaid) {
                throw ValidationException::withMessages([
                    'order' => 'Only pending, unpaid orders can be deleted.',
                ]);
            }

            $number = $order->order_number;

            $this->releaseReservedAccounts($order);

            $order->transactions()->delete();
            $order->delete();

            $this->activity->log($actor, 'order.deleted', "Deleted order {$number}");
        });
    }

    /**
     * Load and validate the requested accounts while locking their rows.
     *
     * @param  array<int, array{account_id: int}>  $items
     * @return Collection<int, Account>
     */
    private function loadAccounts(array $items)
    {
        $ids = collect($items)->pluck('account_id')->unique()->values();

        $accounts = Account::query()
            ->whereIn('id', $ids)
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        foreach ($ids as $id) {
            /** @var Account|null $account */
            $account = $accounts->get((int) $id);

            if (! $account || $account->status !== AccountStatus::Available) {
                throw ValidationException::withMessages([
                    'items' => 'One or more selected accounts are no longer available.',
                ]);
            }
        }

        return $accounts;
    }

    /**
     * Reserve accounts and create the order item snapshots.
     *
     * @param  Collection<int, Account>  $accounts
     */
    private function attachAccounts(Order $order, $accounts): float
    {
        $subtotal = 0.0;

        foreach ($accounts as $account) {
            $price = (float) $account->price;

            $order->items()->create([
                'account_id' => $account->id,
                'account_username' => $account->discord_username,
                'account_type' => $account->account_type,
                'unit_price' => number_format($price, 2, '.', ''),
                'line_total' => number_format($price, 2, '.', ''),
            ]);

            $account->update(['status' => AccountStatus::Reserved]);

            $subtotal += $price;
        }

        return round($subtotal, 2);
    }

    /**
     * Release accounts still reserved by this order back to available stock.
     */
    private function releaseReservedAccounts(Order $order): void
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
            ->update(['status' => AccountStatus::Available->value]);
    }
}
