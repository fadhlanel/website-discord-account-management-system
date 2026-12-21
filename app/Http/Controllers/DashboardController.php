<?php

namespace App\Http\Controllers;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\ActivityLog;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\SupportTicket;
use App\Models\Transaction;
use Carbon\CarbonImmutable;
use Illuminate\Support\Carbon;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function index(): Response
    {
        $range = request()->string('range', '30d')->value();
        $days = match ($range) {
            '7d' => 7,
            '90d' => 90,
            '365d' => 365,
            default => 30,
        };

        $start = now()->subDays($days - 1)->startOfDay();
        $previousStart = $start->copy()->subDays($days);
        $previousEnd = $start->copy()->subSecond();

        $revenue = (float) Transaction::query()
            ->where('status', PaymentStatus::Paid->value)
            ->whereBetween('paid_at', [$start, now()])
            ->sum('amount');

        $previousRevenue = (float) Transaction::query()
            ->where('status', PaymentStatus::Paid->value)
            ->whereBetween('paid_at', [$previousStart, $previousEnd])
            ->sum('amount');

        $ordersInRange = Order::query()->whereBetween('created_at', [$start, now()])->count();
        $previousOrders = Order::query()->whereBetween('created_at', [$previousStart, $previousEnd])->count();

        $newCustomers = Customer::query()->whereBetween('created_at', [$start, now()])->count();
        $previousNewCustomers = Customer::query()->whereBetween('created_at', [$previousStart, $previousEnd])->count();

        $paidTransactions = Transaction::query()
            ->where('status', PaymentStatus::Paid->value)
            ->whereBetween('paid_at', [$start, now()])
            ->get(['paid_at', 'amount']);

        $chart = $this->buildRevenueChart($paidTransactions->all(), $days, $start);

        $popularAccountTypes = OrderItem::query()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->where('orders.created_at', '>=', $start)
            ->where('orders.status', '!=', OrderStatus::Cancelled->value)
            ->groupBy('order_items.account_type')
            ->selectRaw('order_items.account_type as name, COUNT(*) as quantity, SUM(order_items.line_total) as revenue')
            ->orderByDesc('revenue')
            ->limit(5)
            ->get()
            ->map(fn (object $row): array => [
                'name' => $row->name ?? 'Lainnya',
                'quantity' => (int) $row->quantity,
                'revenue' => (float) $row->revenue,
            ])
            ->all();

        $recentOrders = Order::query()
            ->with('customer:id,name')
            ->latest()
            ->limit(5)
            ->get()
            ->map(fn (Order $order): array => [
                'id' => $order->id,
                'order_number' => $order->order_number,
                'customer' => $order->customer?->name,
                'total' => (float) $order->total,
                'status' => $order->status->value,
                'payment_status' => $order->payment_status->value,
                'created_at' => $order->created_at?->toIso8601String(),
            ])
            ->all();

        $recentActivity = ActivityLog::query()
            ->with('user:id,name')
            ->latest('created_at')
            ->limit(6)
            ->get()
            ->map(fn (ActivityLog $log): array => [
                'id' => $log->id,
                'user' => $log->user?->name ?? 'System',
                'action' => $log->action,
                'description' => $log->description,
                'created_at' => $log->created_at?->toIso8601String(),
            ])
            ->all();

        return Inertia::render('Dashboard', [
            'range' => $range,
            'periodLabel' => match ($range) {
                '7d' => '7 hari terakhir',
                '90d' => '90 hari terakhir',
                '365d' => '12 bulan terakhir',
                default => '30 hari terakhir',
            },
            'kpis' => [
                'revenue' => [
                    'value' => $revenue,
                    'trend' => $this->percentChange($previousRevenue, $revenue),
                ],
                'totalOrders' => Order::query()->count(),
                'ordersInRange' => $ordersInRange,
                'ordersTrend' => $this->percentChange($previousOrders, $ordersInRange),
                'activeOrders' => Order::query()
                    ->whereIn('status', [OrderStatus::Pending->value, OrderStatus::Processing->value])
                    ->count(),
                'totalCustomers' => Customer::query()->count(),
                'newCustomers' => $newCustomers,
                'customersTrend' => $this->percentChange($previousNewCustomers, $newCustomers),
                'pendingPayments' => Transaction::query()
                    ->where('status', PaymentStatus::Processing->value)
                    ->count(),
                'openTickets' => SupportTicket::query()
                    ->whereIn('status', ['open', 'in_progress'])
                    ->count(),
            ],
            'revenueChart' => $chart,
            'popularAccountTypes' => $popularAccountTypes,
            'recentOrders' => $recentOrders,
            'recentActivity' => $recentActivity,
        ]);
    }

    /**
     * @param  array<int, object{paid_at: mixed, amount: mixed}>  $transactions
     * @return array{labels: array<int, string>, values: array<int, float>}
     */
    private function buildRevenueChart(array $transactions, int $days, CarbonImmutable|Carbon $start): array
    {
        $monthly = $days > 90;
        $format = $monthly ? 'Y-m' : 'Y-m-d';
        $labelFormat = $monthly ? 'M Y' : 'd M';

        $buckets = [];
        $cursor = $monthly ? $start->copy()->startOfMonth() : $start->copy();
        $end = now();

        while ($cursor->lte($end)) {
            $buckets[$cursor->format($format)] = [
                'label' => $cursor->translatedFormat($labelFormat),
                'value' => 0.0,
            ];

            $cursor = $monthly
                ? $cursor->addMonthNoOverflow()->startOfMonth()
                : $cursor->addDay();
        }

        foreach ($transactions as $transaction) {
            if (! $transaction->paid_at) {
                continue;
            }

            $key = CarbonImmutable::parse($transaction->paid_at)->format($format);

            if (isset($buckets[$key])) {
                $buckets[$key]['value'] += (float) $transaction->amount;
            }
        }

        return [
            'labels' => array_column($buckets, 'label'),
            'values' => array_column($buckets, 'value'),
        ];
    }

    private function percentChange(float $previous, float $current): ?float
    {
        if ($previous === 0.0) {
            return $current > 0.0 ? 100.0 : null;
        }

        return round((($current - $previous) / $previous) * 100, 1);
    }
}
