<?php

namespace App\Http\Controllers;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Transaction;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Inertia\Inertia;
use Inertia\Response;

class AnalyticsController extends Controller
{
    public function index(Request $request): Response
    {
        $from = $request->filled('from')
            ? Carbon::parse($request->string('from')->value())->startOfDay()
            : now()->subDays(29)->startOfDay();
        $to = $request->filled('to')
            ? Carbon::parse($request->string('to')->value())->endOfDay()
            : now()->endOfDay();

        if ($from->gt($to)) {
            [$from, $to] = [$to->copy()->startOfDay(), $from->copy()->endOfDay()];
        }

        $days = (int) $from->diffInDays($to) + 1;
        $previousFrom = $from->copy()->subDays($days);
        $previousTo = $from->copy()->subSecond();

        $revenue = (float) Transaction::query()
            ->where('status', PaymentStatus::Paid->value)
            ->whereBetween('paid_at', [$from, $to])
            ->sum('amount');

        $previousRevenue = (float) Transaction::query()
            ->where('status', PaymentStatus::Paid->value)
            ->whereBetween('paid_at', [$previousFrom, $previousTo])
            ->sum('amount');

        $ordersTotal = Order::query()->whereBetween('created_at', [$from, $to])->count();
        $completedOrders = Order::query()
            ->whereBetween('created_at', [$from, $to])
            ->where('status', OrderStatus::Completed->value)
            ->count();

        $newCustomers = Customer::query()->whereBetween('created_at', [$from, $to])->count();
        $previousNewCustomers = Customer::query()->whereBetween('created_at', [$previousFrom, $previousTo])->count();

        $monthlyRevenue = (float) Transaction::query()
            ->where('status', PaymentStatus::Paid->value)
            ->whereBetween('paid_at', [now()->startOfMonth(), now()->endOfMonth()])
            ->sum('amount');

        $weeklyRevenue = (float) Transaction::query()
            ->where('status', PaymentStatus::Paid->value)
            ->whereBetween('paid_at', [now()->startOfWeek(), now()->endOfWeek()])
            ->sum('amount');

        $buckets = $this->buildBuckets($from, $to, $days);

        $paidTransactions = Transaction::query()
            ->where('status', PaymentStatus::Paid->value)
            ->whereBetween('paid_at', [$from, $to])
            ->get(['paid_at', 'amount']);

        $orders = Order::query()
            ->whereBetween('created_at', [$from, $to])
            ->get(['created_at']);

        $customersBefore = Customer::query()->where('created_at', '<', $from)->count();
        $customers = Customer::query()
            ->whereBetween('created_at', [$from, $to])
            ->get(['created_at']);

        foreach ($buckets as $index => $bucket) {
            /** @var CarbonImmutable $bucketStart */
            $bucketStart = $bucket['start'];
            $bucketEnd = $bucket['end'];

            $buckets[$index]['revenue'] = (float) $paidTransactions
                ->filter(fn (Transaction $transaction): bool => $transaction->paid_at !== null
                    && $transaction->paid_at->betweenIncluded($bucketStart, $bucketEnd))
                ->sum('amount');

            $buckets[$index]['orders'] = $orders
                ->filter(fn (Order $order): bool => $order->created_at !== null
                    && $order->created_at->betweenIncluded($bucketStart, $bucketEnd))
                ->count();

            $newInBucket = $customers
                ->filter(fn (Customer $customer): bool => $customer->created_at !== null
                    && $customer->created_at->betweenIncluded($bucketStart, $bucketEnd))
                ->count();

            $customersBefore += $newInBucket;
            $buckets[$index]['customers'] = $customersBefore;
        }

        $bestSelling = OrderItem::query()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->whereBetween('orders.created_at', [$from, $to])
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

        $ordersByStatus = Order::query()
            ->whereBetween('created_at', [$from, $to])
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status')
            ->map(fn ($count): int => (int) $count)
            ->all();

        return Inertia::render('Analytics/Index', [
            'filters' => [
                'from' => $from->toDateString(),
                'to' => $to->toDateString(),
            ],
            'summary' => [
                'totalRevenue' => $revenue,
                'monthlyRevenue' => $monthlyRevenue,
                'weeklyRevenue' => $weeklyRevenue,
                'revenueGrowth' => $this->percentChange($previousRevenue, $revenue),
                'totalOrders' => $ordersTotal,
                'completedOrders' => $completedOrders,
                'completionRate' => $ordersTotal > 0 ? round(($completedOrders / $ordersTotal) * 100, 1) : 0.0,
                'newCustomers' => $newCustomers,
                'customerGrowth' => $this->percentChange($previousNewCustomers, $newCustomers),
                'previousRevenue' => $previousRevenue,
            ],
            'charts' => [
                'labels' => array_column($buckets, 'label'),
                'revenue' => array_column($buckets, 'revenue'),
                'orders' => array_column($buckets, 'orders'),
                'customers' => array_column($buckets, 'customers'),
            ],
            'bestSellingAccountTypes' => $bestSelling,
            'ordersByStatus' => $ordersByStatus,
        ]);
    }

    /**
     * @return array<int, array{label: string, start: CarbonImmutable, end: CarbonImmutable}>
     */
    private function buildBuckets(Carbon $from, Carbon $to, int $days): array
    {
        $buckets = [];
        $cursor = CarbonImmutable::instance($from);

        if ($days <= 31) {
            while ($cursor->lte($to)) {
                $buckets[] = [
                    'label' => $cursor->translatedFormat('d M'),
                    'start' => $cursor->copy()->startOfDay(),
                    'end' => $cursor->copy()->endOfDay(),
                ];
                $cursor = $cursor->addDay();
            }

            return $buckets;
        }

        if ($days <= 180) {
            while ($cursor->lte($to)) {
                $bucketEnd = $cursor->copy()->addDays(6)->endOfDay();
                $buckets[] = [
                    'label' => $cursor->translatedFormat('d M'),
                    'start' => $cursor,
                    'end' => $bucketEnd->gt($to) ? CarbonImmutable::instance($to) : $bucketEnd,
                ];
                $cursor = $cursor->copy()->addDays(7);
            }

            return $buckets;
        }

        $cursor = $cursor->startOfMonth();

        while ($cursor->lte($to)) {
            $buckets[] = [
                'label' => $cursor->translatedFormat('M Y'),
                'start' => $cursor->copy()->startOfMonth()->lt($from) ? CarbonImmutable::instance($from) : $cursor->copy()->startOfMonth(),
                'end' => $cursor->copy()->endOfMonth()->gt($to) ? CarbonImmutable::instance($to) : $cursor->copy()->endOfMonth(),
            ];
            $cursor = $cursor->addMonthNoOverflow()->startOfMonth();
        }

        return $buckets;
    }

    private function percentChange(float $previous, float $current): ?float
    {
        if ($previous === 0.0) {
            return $current > 0.0 ? 100.0 : null;
        }

        return round((($current - $previous) / $previous) * 100, 1);
    }
}
