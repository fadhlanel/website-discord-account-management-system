<script setup lang="ts">
import { computed, ref } from 'vue';
import { Head, router, usePage } from '@inertiajs/vue3';
import { ArrowDownRight, ArrowUpRight, CalendarRange, CircleCheck, ReceiptText, TrendingUp, UserPlus, Wallet } from '@lucide/vue';
import ChartCanvas from '@/components/charts/ChartCanvas.vue';
import PageHeader from '@/components/layout/PageHeader.vue';
import UiBadge from '@/components/ui/UiBadge.vue';
import UiButton from '@/components/ui/UiButton.vue';
import UiEmptyState from '@/components/ui/UiEmptyState.vue';
import UiInput from '@/components/ui/UiInput.vue';
import { baseChartOptions, chartColors, type ChartData } from '@/lib/chart';
import { formatCurrency, formatCurrencyCompact, formatNumber } from '@/lib/format';
import type { OrderStatus, SharedPageProps } from '@/types';

const props = defineProps<{
    filters: { from: string; to: string };
    summary: {
        totalRevenue: number;
        monthlyRevenue: number;
        weeklyRevenue: number;
        revenueGrowth: number | null;
        totalOrders: number;
        completedOrders: number;
        completionRate: number;
        newCustomers: number;
        customerGrowth: number | null;
        previousRevenue: number;
    };
    charts: { labels: string[]; revenue: number[]; orders: number[]; customers: number[] };
    bestSellingAccountTypes: { name: string; quantity: number; revenue: number }[];
    ordersByStatus: Partial<Record<OrderStatus, number>>;
}>();

const page = usePage<SharedPageProps>();
const symbol = computed(() => page.props.business.currency_symbol);

const from = ref(props.filters.from);
const to = ref(props.filters.to);

function isoDate(date: Date): string {
    const year = date.getFullYear();
    const month = String(date.getMonth() + 1).padStart(2, '0');
    const day = String(date.getDate()).padStart(2, '0');

    return `${year}-${month}-${day}`;
}

function applyRange(nextFrom = from.value, nextTo = to.value): void {
    router.get('/analytics', { from: nextFrom, to: nextTo }, { preserveState: true, preserveScroll: true, replace: true });
}

function preset(days: number): void {
    const end = new Date();
    const start = new Date();
    start.setDate(end.getDate() - (days - 1));
    from.value = isoDate(start);
    to.value = isoDate(end);
    applyRange(from.value, to.value);
}

const presets = [
    { label: '7 hari', days: 7 },
    { label: '30 hari', days: 30 },
    { label: '90 hari', days: 90 },
    { label: '1 tahun', days: 365 },
];

const rangeSummary = computed(() => {
    const months = Math.max(1, Math.round(props.charts.labels.length / 30));
    void months;

    return `${formatNumber(props.charts.labels.length)} titik data`;
});

const revenueChartData = computed<ChartData>(() => ({
    labels: props.charts.labels,
    datasets: [
        {
            label: 'Pendapatan',
            data: props.charts.revenue,
            borderColor: chartColors.lime,
            backgroundColor: 'rgba(198, 243, 107, 0.10)',
            fill: true,
            tension: 0.32,
            borderWidth: 2,
            pointRadius: 0,
            pointHoverRadius: 4,
            pointHoverBackgroundColor: '#0B0D10',
            pointHoverBorderColor: chartColors.lime,
        },
    ],
}));

const ordersChartData = computed<ChartData>(() => ({
    labels: props.charts.labels,
    datasets: [
        {
            label: 'Pesanan',
            data: props.charts.orders,
            backgroundColor: 'rgba(155, 138, 255, 0.72)',
            hoverBackgroundColor: chartColors.violet,
            borderRadius: 4,
            borderSkipped: false,
            maxBarThickness: 28,
        },
    ],
}));

const customersChartData = computed<ChartData>(() => ({
    labels: props.charts.labels,
    datasets: [
        {
            label: 'Total pelanggan',
            data: props.charts.customers,
            borderColor: chartColors.info,
            backgroundColor: 'rgba(127, 182, 245, 0.10)',
            fill: true,
            tension: 0.32,
            borderWidth: 2,
            pointRadius: 0,
            pointHoverRadius: 4,
            pointHoverBackgroundColor: '#0B0D10',
            pointHoverBorderColor: chartColors.info,
        },
    ],
}));

const revenueOptions = computed(() => baseChartOptions(symbol.value, true));
const ordersOptions = computed(() => baseChartOptions(symbol.value, false));
const customersOptions = computed(() => baseChartOptions(symbol.value, false));

const statusRows = computed(() => {
    const meta: { key: OrderStatus; label: string; color: string }[] = [
        { key: 'pending', label: 'Pending', color: '#7FB6F5' },
        { key: 'processing', label: 'Processing', color: '#9B8AFF' },
        { key: 'completed', label: 'Completed', color: '#C6F36B' },
        { key: 'cancelled', label: 'Cancelled', color: '#F2777A' },
    ];
    const total = Object.values(props.ordersByStatus).reduce((sum, value) => sum + (value ?? 0), 0);

    return meta.map((item) => {
        const count = props.ordersByStatus[item.key] ?? 0;

        return {
            ...item,
            count,
            percent: total > 0 ? Math.round((count / total) * 100) : 0,
        };
    });
});

const statusTotal = computed(() => statusRows.value.reduce((sum, row) => sum + row.count, 0));
const maxServiceRevenue = computed(() => Math.max(...props.bestSellingAccountTypes.map((service) => service.revenue), 1));

function growthLabel(value: number | null): string {
    if (value === null) {
        return 'Belum ada pembanding';
    }

    return `${value > 0 ? '+' : ''}${value.toLocaleString('id-ID')}% vs periode sebelumnya`;
}
</script>

<template>
    <Head title="Analitik" />

    <PageHeader title="Analitik" description="Analisis pendapatan, volume pesanan, dan pertumbuhan pelanggan pada rentang tanggal tertentu.">
        <template #actions>
            <form class="flex flex-wrap items-center gap-2" @submit.prevent="applyRange()">
                <div class="flex items-center gap-2">
                    <label for="analytics-from" class="sr-only">Dari tanggal</label>
                    <UiInput id="analytics-from" v-model="from" type="date" aria-label="Dari tanggal" />
                    <span class="text-muted" aria-hidden="true">—</span>
                    <label for="analytics-to" class="sr-only">Sampai tanggal</label>
                    <UiInput id="analytics-to" v-model="to" type="date" aria-label="Sampai tanggal" />
                </div>
                <UiButton type="submit" variant="secondary"><CalendarRange class="size-4" aria-hidden="true" /> Terapkan</UiButton>
            </form>
        </template>
    </PageHeader>

    <div class="flex flex-wrap items-center gap-2">
        <span class="font-mono text-[11px] tracking-wide text-muted uppercase">Rentang cepat</span>
        <button
            v-for="item in presets"
            :key="item.days"
            type="button"
            class="h-8 cursor-pointer rounded-[6px] border border-line bg-panel px-3 font-mono text-[11px] text-muted transition-colors hover:border-line-strong hover:text-ink"
            @click="preset(item.days)"
        >
            {{ item.label }}
        </button>
        <UiBadge variant="neutral" class="ml-auto">{{ rangeSummary }}</UiBadge>
    </div>

    <section aria-label="Ringkasan analitik" class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <article class="panel flex flex-col gap-4 p-5">
            <header class="flex items-center justify-between gap-3">
                <h2 class="text-[12px] font-medium text-muted">Pendapatan periode</h2>
                <span class="flex size-8 items-center justify-center rounded-[7px] border border-lime/20 bg-lime/10 text-lime"><Wallet class="size-4" aria-hidden="true" /></span>
            </header>
            <div>
                <p class="font-display text-[24px] leading-8 font-semibold tracking-[-0.02em] text-ink tabular-nums">{{ formatCurrency(summary.totalRevenue, symbol) }}</p>
                <p class="mt-1.5 flex items-center gap-1 text-[12px]" :class="(summary.revenueGrowth ?? 0) >= 0 ? 'text-success' : 'text-danger'">
                    <component :is="(summary.revenueGrowth ?? 0) >= 0 ? ArrowUpRight : ArrowDownRight" class="size-3.5" aria-hidden="true" />
                    {{ growthLabel(summary.revenueGrowth) }}
                </p>
                <p class="mt-1 font-mono text-[10px] text-muted">Periode lalu: {{ formatCurrency(summary.previousRevenue, symbol) }}</p>
            </div>
        </article>

        <article class="panel flex flex-col gap-4 p-5">
            <header class="flex items-center justify-between gap-3">
                <h2 class="text-[12px] font-medium text-muted">Pesanan periode</h2>
                <span class="flex size-8 items-center justify-center rounded-[7px] border border-violet/20 bg-violet/10 text-violet"><ReceiptText class="size-4" aria-hidden="true" /></span>
            </header>
            <div>
                <p class="font-display text-[24px] leading-8 font-semibold tracking-[-0.02em] text-ink tabular-nums">{{ formatNumber(summary.totalOrders) }}</p>
                <p class="mt-1.5 flex items-center gap-1.5 text-[12px] text-muted">
                    <CircleCheck class="size-3.5 text-success" aria-hidden="true" />
                    <span class="font-medium text-ink">{{ formatNumber(summary.completedOrders) }}</span> selesai · {{ summary.completionRate.toLocaleString('id-ID') }}% tingkat penyelesaian
                </p>
            </div>
        </article>

        <article class="panel flex flex-col gap-4 p-5">
            <header class="flex items-center justify-between gap-3">
                <h2 class="text-[12px] font-medium text-muted">Pelanggan baru</h2>
                <span class="flex size-8 items-center justify-center rounded-[7px] border border-info/20 bg-info/10 text-info"><UserPlus class="size-4" aria-hidden="true" /></span>
            </header>
            <div>
                <p class="font-display text-[24px] leading-8 font-semibold tracking-[-0.02em] text-ink tabular-nums">{{ formatNumber(summary.newCustomers) }}</p>
                <p class="mt-1.5 flex items-center gap-1 text-[12px]" :class="(summary.customerGrowth ?? 0) >= 0 ? 'text-success' : 'text-danger'">
                    <component :is="(summary.customerGrowth ?? 0) >= 0 ? ArrowUpRight : ArrowDownRight" class="size-3.5" aria-hidden="true" />
                    {{ growthLabel(summary.customerGrowth) }}
                </p>
            </div>
        </article>

        <article class="panel flex flex-col gap-4 p-5">
            <header class="flex items-center justify-between gap-3">
                <h2 class="text-[12px] font-medium text-muted">Pendapatan berjalan</h2>
                <span class="flex size-8 items-center justify-center rounded-[7px] border border-warning/20 bg-warning/10 text-warning"><TrendingUp class="size-4" aria-hidden="true" /></span>
            </header>
            <div>
                <p class="font-display text-[24px] leading-8 font-semibold tracking-[-0.02em] text-ink tabular-nums">{{ formatCurrency(summary.monthlyRevenue, symbol) }}</p>
                <p class="mt-1.5 text-[12px] text-muted">
                    Bulan ini · <span class="font-mono text-ink">{{ formatCurrency(summary.weeklyRevenue, symbol) }}</span> minggu ini
                </p>
            </div>
        </article>
    </section>

    <section class="grid grid-cols-1 gap-6 xl:grid-cols-12">
        <article class="panel flex flex-col gap-5 p-5 xl:col-span-8 lg:p-6">
            <header class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 class="font-display text-[17px] leading-6 font-semibold text-ink">Pendapatan</h2>
                    <p class="mt-1 text-[12px] text-muted">Total pembayaran terverifikasi per tanggal dibayar.</p>
                </div>
                <UiBadge variant="lime">{{ formatCurrencyCompact(summary.totalRevenue, symbol) }}</UiBadge>
            </header>
            <ChartCanvas type="line" :data="revenueChartData" :options="revenueOptions" :height="280" label="Grafik pendapatan" />
        </article>

        <article class="panel flex flex-col gap-5 p-5 xl:col-span-4 lg:p-6">
            <header>
                <h2 class="font-display text-[17px] leading-6 font-semibold text-ink">Status pesanan</h2>
                <p class="mt-1 text-[12px] text-muted">Komposisi {{ formatNumber(statusTotal) }} pesanan pada periode ini.</p>
            </header>

            <div v-if="statusTotal > 0" class="flex flex-col gap-4">
                <div class="flex h-2.5 overflow-hidden rounded-full bg-inset" role="img" aria-label="Komposisi status pesanan">
                    <div
                        v-for="row in statusRows.filter((item) => item.count > 0)"
                        :key="row.key"
                        class="h-full first:rounded-l-full last:rounded-r-full"
                        :style="{ width: `${(row.count / statusTotal) * 100}%`, backgroundColor: row.color }"
                        :title="`${row.label}: ${row.count}`"
                    ></div>
                </div>
                <ul class="flex flex-col gap-3">
                    <li v-for="row in statusRows" :key="row.key" class="flex items-center justify-between gap-3 text-[12px]">
                        <span class="flex items-center gap-2 text-muted">
                            <span class="size-2 rounded-full" :style="{ backgroundColor: row.color }" aria-hidden="true"></span>
                            {{ row.label }}
                        </span>
                        <span class="font-mono text-ink tabular-nums">{{ formatNumber(row.count) }} <span class="text-muted">· {{ row.percent }}%</span></span>
                    </li>
                </ul>
            </div>
            <UiEmptyState v-else title="Belum ada pesanan" description="Tidak ada pesanan pada rentang tanggal yang dipilih." />
        </article>
    </section>

    <section class="grid grid-cols-1 gap-6 xl:grid-cols-12">
        <article class="panel flex flex-col gap-5 p-5 xl:col-span-5 lg:p-6">
            <header>
                <h2 class="font-display text-[17px] leading-6 font-semibold text-ink">Volume pesanan</h2>
                <p class="mt-1 text-[12px] text-muted">Jumlah pesanan yang dibuat per periode.</p>
            </header>
            <ChartCanvas type="bar" :data="ordersChartData" :options="ordersOptions" :height="240" label="Grafik volume pesanan" />
        </article>

        <article class="panel flex flex-col gap-5 p-5 xl:col-span-7 lg:p-6">
            <header>
                <h2 class="font-display text-[17px] leading-6 font-semibold text-ink">Pertumbuhan pelanggan</h2>
                <p class="mt-1 text-[12px] text-muted">Akumulasi total pelanggan terdaftar sepanjang waktu.</p>
            </header>
            <ChartCanvas type="line" :data="customersChartData" :options="customersOptions" :height="240" label="Grafik pertumbuhan pelanggan" />
        </article>
    </section>

    <section class="panel flex flex-col">
        <header class="border-b border-line px-5 py-4 lg:px-6">
            <h2 class="font-display text-[17px] leading-6 font-semibold text-ink">Tipe akun terlaris</h2>
            <p class="mt-1 text-[12px] text-muted">Berdasarkan nilai pesanan pada periode terpilih, di luar pesanan yang dibatalkan.</p>
        </header>

        <ol v-if="bestSellingAccountTypes.length" class="flex flex-col gap-5 p-5 lg:p-6">
            <li v-for="(service, index) in bestSellingAccountTypes" :key="service.name" class="flex flex-col gap-2">
                <div class="flex items-start justify-between gap-3">
                    <div class="flex min-w-0 items-start gap-3">
                        <span class="mt-0.5 font-mono text-[11px] text-muted">{{ String(index + 1).padStart(2, '0') }}</span>
                        <div class="min-w-0">
                            <p class="truncate text-[13px] font-medium text-ink">{{ service.name }}</p>
                            <p class="mt-0.5 font-mono text-[11px] text-muted">{{ service.quantity }} unit terjual</p>
                        </div>
                    </div>
                    <span class="shrink-0 font-mono text-[12px] text-ink tabular-nums">{{ formatCurrency(service.revenue, symbol) }}</span>
                </div>
                <div class="h-1 overflow-hidden rounded-full bg-inset" aria-hidden="true">
                    <div class="h-full rounded-full bg-lime/80" :style="{ width: `${Math.max(6, Math.round((service.revenue / maxServiceRevenue) * 100))}%` }"></div>
                </div>
            </li>
        </ol>
        <UiEmptyState v-else title="Belum ada penjualan" description="Tipe akun terlaris akan muncul setelah ada pesanan pada rentang tanggal ini." />
    </section>
</template>
