<script setup lang="ts">
import { computed } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { ArrowDownRight, ArrowUpRight, ArrowRight, Plus, ReceiptText, TrendingUp, UserPlus, Users, Wallet, LifeBuoy } from '@lucide/vue';
import ChartCanvas from '@/components/charts/ChartCanvas.vue';
import PageHeader from '@/components/layout/PageHeader.vue';
import StatusBadge from '@/components/ui/StatusBadge.vue';
import UiEmptyState from '@/components/ui/UiEmptyState.vue';
import { baseChartOptions, chartColors, type ChartData } from '@/lib/chart';
import { formatCurrency, formatCurrencyCompact, formatDate, formatDateTime, formatNumber, formatRelative } from '@/lib/format';
import type { OrderStatus, PaymentStatus, SharedPageProps } from '@/types';

interface DashboardProps {
    range: string;
    periodLabel: string;
    kpis: {
        revenue: { value: number; trend: number | null };
        totalOrders: number;
        ordersInRange: number;
        ordersTrend: number | null;
        activeOrders: number;
        totalCustomers: number;
        newCustomers: number;
        customersTrend: number | null;
        pendingPayments: number;
        openTickets: number;
    };
    revenueChart: { labels: string[]; values: number[] };
    popularAccountTypes: { name: string; quantity: number; revenue: number }[];
    recentOrders: { id: number; order_number: string; customer: string | null; total: number; status: OrderStatus; payment_status: PaymentStatus; created_at: string | null }[];
    recentActivity: { id: number; user: string; action: string; description: string; created_at: string | null }[];
}

const props = defineProps<DashboardProps>();
const page = usePage<SharedPageProps>();
const symbol = computed(() => page.props.business.currency_symbol);

const ranges = [
    { value: '7d', label: '7D' },
    { value: '30d', label: '30D' },
    { value: '90d', label: '90D' },
    { value: '365d', label: '12B' },
];

function setRange(range: string): void {
    router.get('/', { range }, { preserveScroll: true, preserveState: true, replace: true });
}

const revenueChartData = computed<ChartData>(() => ({
    labels: props.revenueChart.labels,
    datasets: [
        {
            label: 'Pendapatan',
            data: props.revenueChart.values,
            borderColor: chartColors.lime,
            backgroundColor: 'rgba(198, 243, 107, 0.09)',
            fill: true,
            tension: 0.35,
            borderWidth: 2,
            pointRadius: 0,
            pointHoverRadius: 4,
            pointHoverBackgroundColor: '#0B0D10',
            pointHoverBorderColor: chartColors.lime,
        },
    ],
}));

const revenueOptions = computed(() => baseChartOptions(symbol.value));

const maxServiceRevenue = computed(() => Math.max(...props.popularAccountTypes.map((service) => service.revenue), 1));

const activityDot: Record<string, string> = {
    'auth.login': 'bg-success',
    'auth.logout': 'bg-muted',
    'payment.verified': 'bg-lime',
    'payment.recorded': 'bg-warning',
    'order.created': 'bg-violet',
    'ticket.created': 'bg-info',
};

function dotClass(action: string): string {
    return activityDot[action] ?? 'bg-line-strong';
}

function trendLabel(value: number | null): string {
    if (value === null) {
        return 'Belum ada pembanding';
    }

    return `${value > 0 ? '+' : ''}${value.toLocaleString('id-ID')}% vs periode lalu`;
}
</script>

<template>
    <Head title="Dashboard" />

    <PageHeader title="Dashboard" description="Ringkasan operasional penjualan akun Discord Anda — pendapatan, pesanan, pelanggan, dan aktivitas tim.">
        <template #actions>
            <div class="flex h-9 items-center rounded-control border border-line bg-panel p-0.5" role="group" aria-label="Filter rentang waktu">
                <button
                    v-for="option in ranges"
                    :key="option.value"
                    type="button"
                    class="h-8 cursor-pointer rounded-[6px] px-3 font-mono text-[11px] font-medium transition-colors"
                    :class="range === option.value ? 'bg-lime text-canvas' : 'text-muted hover:text-ink'"
                    :aria-pressed="range === option.value"
                    @click="setRange(option.value)"
                >
                    {{ option.label }}
                </button>
            </div>
            <Link
                href="/orders/create"
                class="inline-flex h-9 items-center gap-2 rounded-control border border-lime/60 bg-lime px-4 text-[13px] font-semibold text-canvas transition-colors hover:bg-lime/90"
            >
                <Plus class="size-4" aria-hidden="true" /> Buat pesanan
            </Link>
        </template>
    </PageHeader>

    <section aria-label="Metrik utama" class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <article class="panel flex flex-col gap-4 p-5">
            <header class="flex items-center justify-between gap-3">
                <h2 class="text-[12px] font-medium text-muted">Pendapatan · {{ periodLabel }}</h2>
                <span class="flex size-8 items-center justify-center rounded-[7px] border border-lime/20 bg-lime/10 text-lime">
                    <Wallet class="size-4" aria-hidden="true" />
                </span>
            </header>
            <div>
                <p class="font-display text-[26px] leading-8 font-semibold tracking-[-0.02em] text-ink tabular-nums">{{ formatCurrency(kpis.revenue.value, symbol) }}</p>
                <p class="mt-1.5 flex items-center gap-1 text-[12px]" :class="(kpis.revenue.trend ?? 0) >= 0 ? 'text-success' : 'text-danger'">
                    <component :is="(kpis.revenue.trend ?? 0) >= 0 ? ArrowUpRight : ArrowDownRight" class="size-3.5" aria-hidden="true" />
                    {{ trendLabel(kpis.revenue.trend) }}
                </p>
            </div>
        </article>

        <article class="panel flex flex-col gap-4 p-5">
            <header class="flex items-center justify-between gap-3">
                <h2 class="text-[12px] font-medium text-muted">Total pesanan</h2>
                <span class="flex size-8 items-center justify-center rounded-[7px] border border-violet/20 bg-violet/10 text-violet">
                    <ReceiptText class="size-4" aria-hidden="true" />
                </span>
            </header>
            <div>
                <p class="font-display text-[26px] leading-8 font-semibold tracking-[-0.02em] text-ink tabular-nums">{{ formatNumber(kpis.totalOrders) }}</p>
                <p class="mt-1.5 text-[12px] text-muted">
                    <span class="font-medium text-ink">{{ formatNumber(kpis.ordersInRange) }}</span> pesanan · {{ periodLabel }}
                </p>
            </div>
        </article>

        <article class="panel flex flex-col gap-4 p-5">
            <header class="flex items-center justify-between gap-3">
                <h2 class="text-[12px] font-medium text-muted">Pesanan aktif</h2>
                <span class="flex size-8 items-center justify-center rounded-[7px] border border-warning/20 bg-warning/10 text-warning">
                    <TrendingUp class="size-4" aria-hidden="true" />
                </span>
            </header>
            <div>
                <p class="font-display text-[26px] leading-8 font-semibold tracking-[-0.02em] text-ink tabular-nums">{{ formatNumber(kpis.activeOrders) }}</p>
                <p class="mt-1.5 text-[12px] text-muted">
                    <span class="font-medium text-warning">{{ formatNumber(kpis.pendingPayments) }}</span> pembayaran menunggu verifikasi
                </p>
            </div>
        </article>

        <article class="panel flex flex-col gap-4 p-5">
            <header class="flex items-center justify-between gap-3">
                <h2 class="text-[12px] font-medium text-muted">Total pelanggan</h2>
                <span class="flex size-8 items-center justify-center rounded-[7px] border border-info/20 bg-info/10 text-info">
                    <Users class="size-4" aria-hidden="true" />
                </span>
            </header>
            <div>
                <p class="font-display text-[26px] leading-8 font-semibold tracking-[-0.02em] text-ink tabular-nums">{{ formatNumber(kpis.totalCustomers) }}</p>
                <p class="mt-1.5 flex items-center gap-1 text-[12px]" :class="(kpis.customersTrend ?? 0) >= 0 ? 'text-success' : 'text-danger'">
                    <UserPlus class="size-3.5" aria-hidden="true" />
                    +{{ formatNumber(kpis.newCustomers) }} pelanggan baru
                </p>
            </div>
        </article>
    </section>

    <section class="grid grid-cols-1 gap-6 xl:grid-cols-12">
        <article class="panel flex flex-col gap-5 p-5 xl:col-span-8 lg:p-6">
            <header class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 class="font-display text-[17px] leading-6 font-semibold text-ink">Tren pendapatan</h2>
                    <p class="mt-1 text-[12px] text-muted">Total pembayaran terverifikasi per periode · {{ periodLabel }}</p>
                </div>
                <span class="rounded-[5px] border border-lime/20 bg-lime/10 px-2 py-1 font-mono text-[11px] text-lime">
                    {{ formatCurrencyCompact(kpis.revenue.value, symbol) }} masuk
                </span>
            </header>
            <ChartCanvas type="line" :data="revenueChartData" :options="revenueOptions" :height="268" label="Grafik tren pendapatan" />
        </article>

        <article class="panel flex flex-col gap-5 p-5 xl:col-span-4 lg:p-6">
            <header class="flex items-center justify-between gap-3">
                <div>
                    <h2 class="font-display text-[17px] leading-6 font-semibold text-ink">Tipe akun terpopuler</h2>
                    <p class="mt-1 text-[12px] text-muted">Berdasarkan nilai pesanan · {{ periodLabel }}</p>
                </div>
            </header>

            <ol v-if="popularAccountTypes.length" class="flex flex-col gap-4">
                <li v-for="(service, index) in popularAccountTypes" :key="service.name" class="flex flex-col gap-2">
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex min-w-0 items-start gap-2.5">
                            <span class="mt-0.5 font-mono text-[11px] text-muted">{{ String(index + 1).padStart(2, '0') }}</span>
                            <div class="min-w-0">
                                <p class="truncate text-[13px] font-medium text-ink" :title="service.name">{{ service.name }}</p>
                                <p class="mt-0.5 font-mono text-[11px] text-muted">{{ service.quantity }} unit terjual</p>
                            </div>
                        </div>
                        <span class="shrink-0 font-mono text-[12px] text-ink tabular-nums">{{ formatCurrencyCompact(service.revenue, symbol) }}</span>
                    </div>
                    <div class="h-1 overflow-hidden rounded-full bg-inset" aria-hidden="true">
                        <div class="h-full rounded-full bg-lime/80" :style="{ width: `${Math.max(6, Math.round((service.revenue / maxServiceRevenue) * 100))}%` }"></div>
                    </div>
                </li>
            </ol>
            <UiEmptyState v-else title="Belum ada penjualan" description="Tipe akun terpopuler akan muncul setelah ada pesanan pada periode ini." />
        </article>
    </section>

    <section class="grid grid-cols-1 gap-6 xl:grid-cols-12">
        <article class="panel flex flex-col xl:col-span-8">
            <header class="flex flex-wrap items-center justify-between gap-3 border-b border-line px-5 py-4 lg:px-6">
                <div>
                    <h2 class="font-display text-[17px] leading-6 font-semibold text-ink">Pesanan terbaru</h2>
                    <p class="mt-1 text-[12px] text-muted">Lima pesanan terakhir yang masuk ke sistem.</p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <Link href="/customers/create" class="inline-flex h-8 items-center gap-1.5 rounded-[6px] border border-line bg-panel-2 px-3 text-[12px] text-muted transition-colors hover:border-line-strong hover:text-ink">
                        <UserPlus class="size-3.5" aria-hidden="true" /> Pelanggan
                    </Link>
                    <Link href="/tickets/create" class="inline-flex h-8 items-center gap-1.5 rounded-[6px] border border-line bg-panel-2 px-3 text-[12px] text-muted transition-colors hover:border-line-strong hover:text-ink">
                        <LifeBuoy class="size-3.5" aria-hidden="true" /> Tiket
                    </Link>
                    <Link href="/orders" class="inline-flex h-8 items-center gap-1.5 rounded-[6px] px-2 text-[12px] font-medium text-lime hover:underline hover:underline-offset-4">
                        Lihat semua <ArrowRight class="size-3.5" aria-hidden="true" />
                    </Link>
                </div>
            </header>

            <div v-if="recentOrders.length" class="overflow-x-auto">
                <table class="w-full min-w-[640px] border-collapse text-left">
                    <thead>
                        <tr>
                            <th class="table-head">No. Pesanan</th>
                            <th class="table-head">Pelanggan</th>
                            <th class="table-head">Total</th>
                            <th class="table-head">Status</th>
                            <th class="table-head">Pembayaran</th>
                            <th class="table-head">Tanggal</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        <tr v-for="order in recentOrders" :key="order.id" class="transition-colors hover:bg-panel-2/60">
                            <td class="table-cell">
                                <Link :href="`/orders/${order.id}`" class="font-mono text-[12px] text-lime hover:underline hover:underline-offset-4">{{ order.order_number }}</Link>
                            </td>
                            <td class="table-cell text-ink">{{ order.customer ?? '—' }}</td>
                            <td class="table-cell font-mono text-[12px] text-ink tabular-nums">{{ formatCurrency(order.total, symbol) }}</td>
                            <td class="table-cell"><StatusBadge kind="order" :value="order.status" /></td>
                            <td class="table-cell"><StatusBadge kind="payment" :value="order.payment_status" /></td>
                            <td class="table-cell text-[12px] whitespace-nowrap text-muted">{{ formatDate(order.created_at) }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <UiEmptyState v-else title="Belum ada pesanan" description="Mulai dengan membuat pesanan pertama untuk pelanggan Anda.">
                <template #action>
                    <Link href="/orders/create" class="inline-flex h-9 items-center gap-2 rounded-control bg-lime px-4 text-[13px] font-semibold text-canvas hover:bg-lime/90">
                        <Plus class="size-4" aria-hidden="true" /> Buat pesanan
                    </Link>
                </template>
            </UiEmptyState>
        </article>

        <article class="panel flex flex-col gap-5 p-5 xl:col-span-4 lg:p-6">
            <header class="flex items-center justify-between gap-3">
                <div>
                    <h2 class="font-display text-[17px] leading-6 font-semibold text-ink">Aktivitas terbaru</h2>
                    <p class="mt-1 text-[12px] text-muted">Jejak audit tindakan administrator.</p>
                </div>
                <span class="rounded-[5px] border border-line bg-inset px-2 py-1 font-mono text-[10px] text-muted">Audit aktif</span>
            </header>

            <ol v-if="recentActivity.length" class="relative ml-1 flex flex-col gap-5 border-l border-line pl-5">
                <li v-for="activity in recentActivity" :key="activity.id" class="relative">
                    <span class="absolute top-1.5 -left-[25px] size-2.5 rounded-full border-2 border-panel" :class="dotClass(activity.action)" aria-hidden="true"></span>
                    <p class="text-[13px] leading-5 text-ink">
                        <span class="font-medium">{{ activity.user }}</span> — {{ activity.description }}
                    </p>
                    <p class="mt-1 font-mono text-[11px] text-muted" :title="formatDateTime(activity.created_at)">{{ formatRelative(activity.created_at) }}</p>
                </li>
            </ol>
            <UiEmptyState v-else title="Belum ada aktivitas" description="Aktivitas administrator akan tampil di sini." />

            <Link href="/activity-logs" class="mt-auto inline-flex items-center gap-1.5 text-[12px] font-medium text-lime hover:underline hover:underline-offset-4">
                Buka log aktivitas <ArrowRight class="size-3.5" aria-hidden="true" />
            </Link>
        </article>
    </section>
</template>
