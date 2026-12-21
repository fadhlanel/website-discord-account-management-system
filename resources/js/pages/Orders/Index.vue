<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { CalendarRange, Eye, Plus, RotateCcw, Search } from '@lucide/vue';
import PageHeader from '@/components/layout/PageHeader.vue';
import StatusBadge from '@/components/ui/StatusBadge.vue';
import UiButton from '@/components/ui/UiButton.vue';
import UiEmptyState from '@/components/ui/UiEmptyState.vue';
import UiInput from '@/components/ui/UiInput.vue';
import UiPagination from '@/components/ui/UiPagination.vue';
import UiSelect from '@/components/ui/UiSelect.vue';
import { formatCurrency, formatDate } from '@/lib/format';
import type { OrderStatus, Paginated, PaymentStatus } from '@/types';

interface OrderRow {
    id: number;
    order_number: string;
    customer: { id: number; name: string; email: string } | null;
    items_count: number;
    total: number;
    status: OrderStatus;
    payment_status: PaymentStatus;
    created_at: string | null;
}

const props = defineProps<{
    orders: Paginated<OrderRow>;
    filters: { search: string; status: string; payment_status: string; from: string; to: string };
    counts: { all: number; pending: number; processing: number; completed: number; cancelled: number };
}>();

const search = ref(props.filters.search ?? '');
const status = ref(props.filters.status ?? '');
const paymentStatus = ref(props.filters.payment_status ?? '');
const from = ref(props.filters.from ?? '');
const to = ref(props.filters.to ?? '');

const statusTabs = computed(() => [
    { value: '', label: 'Semua', count: props.counts.all },
    { value: 'pending', label: 'Pending', count: props.counts.pending },
    { value: 'processing', label: 'Processing', count: props.counts.processing },
    { value: 'completed', label: 'Completed', count: props.counts.completed },
    { value: 'cancelled', label: 'Cancelled', count: props.counts.cancelled },
]);

const paymentOptions = [
    { value: '', label: 'Semua pembayaran' },
    { value: 'unpaid', label: 'Unpaid' },
    { value: 'processing', label: 'Processing' },
    { value: 'paid', label: 'Paid' },
    { value: 'refunded', label: 'Refunded' },
];

const hasActiveFilters = computed(
    () => search.value !== '' || status.value !== '' || paymentStatus.value !== '' || from.value !== '' || to.value !== '',
);

function apply(overrides: Partial<{ status: string }> = {}): void {
    const merged = {
        search: search.value.trim(),
        status: overrides.status ?? status.value,
        payment_status: paymentStatus.value,
        from: from.value,
        to: to.value,
    };
    const query: Record<string, string> = {};

    if (merged.search) query.search = merged.search;
    if (merged.status) query.status = merged.status;
    if (merged.payment_status) query.payment_status = merged.payment_status;
    if (merged.from) query.from = merged.from;
    if (merged.to) query.to = merged.to;

    if (overrides.status !== undefined) {
        status.value = overrides.status;
    }

    router.get('/orders', query, { preserveState: true, preserveScroll: true, replace: true });
}

let searchTimer: number | undefined;
watch(search, (value) => {
    window.clearTimeout(searchTimer);
    searchTimer = window.setTimeout(() => {
        if ((props.filters.search ?? '') !== value.trim()) {
            apply();
        }
    }, 350);
});

function resetFilters(): void {
    search.value = '';
    status.value = '';
    paymentStatus.value = '';
    from.value = '';
    to.value = '';
    router.get('/orders', {}, { preserveState: true, preserveScroll: true, replace: true });
}
</script>

<template>
    <Head title="Pesanan" />

    <PageHeader title="Pesanan" description="Pantau setiap pesanan akun dari pembuatan hingga selesai, termasuk status pembayaran dan akun yang dipesan.">
        <template #actions>
            <UiButton href="/orders/create"><Plus class="size-4" aria-hidden="true" /> Buat pesanan</UiButton>
        </template>
    </PageHeader>

    <section class="panel overflow-hidden">
        <header class="overflow-x-auto border-b border-line px-3 sm:px-5">
            <nav class="flex min-w-max items-center gap-1" role="tablist" aria-label="Filter status pesanan">
                <button
                    v-for="tab in statusTabs"
                    :key="tab.value"
                    type="button"
                    role="tab"
                    :aria-selected="status === tab.value"
                    class="relative flex cursor-pointer items-center gap-2 px-3 py-3.5 text-[13px] font-medium whitespace-nowrap transition-colors"
                    :class="status === tab.value ? 'text-lime' : 'text-muted hover:text-ink'"
                    @click="apply({ status: tab.value })"
                >
                    {{ tab.label }}
                    <span class="rounded-[4px] border border-line bg-inset px-1.5 font-mono text-[10px] text-muted">{{ tab.count }}</span>
                    <span v-if="status === tab.value" class="absolute inset-x-2 -bottom-px h-0.5 rounded-full bg-lime" aria-hidden="true"></span>
                </button>
            </nav>
        </header>

        <div class="flex flex-col gap-3 border-b border-line px-5 py-4 lg:flex-row lg:flex-wrap lg:items-center">
            <div class="relative flex-1 lg:max-w-xs">
                <Search class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted" aria-hidden="true" />
                <UiInput v-model="search" type="search" placeholder="Cari no. pesanan, pelanggan..." class="pl-9" aria-label="Cari pesanan" />
            </div>
            <div class="grid grid-cols-1 gap-2 sm:grid-cols-3 lg:ml-auto lg:flex lg:items-center">
                <div class="lg:w-48">
                    <UiSelect v-model="paymentStatus" :options="paymentOptions" aria-label="Filter status pembayaran" @change="apply()" />
                </div>
                <div class="flex items-center gap-2">
                    <label for="filter-from" class="sr-only">Dari tanggal</label>
                    <UiInput id="filter-from" v-model="from" type="date" aria-label="Dari tanggal" @change="apply()" />
                    <span class="text-muted" aria-hidden="true">—</span>
                    <label for="filter-to" class="sr-only">Sampai tanggal</label>
                    <UiInput id="filter-to" v-model="to" type="date" aria-label="Sampai tanggal" @change="apply()" />
                </div>
            </div>
            <button
                v-if="hasActiveFilters"
                type="button"
                class="inline-flex h-10 cursor-pointer items-center justify-center gap-1.5 rounded-control border border-line px-3 text-[12px] text-muted transition-colors hover:border-line-strong hover:text-ink"
                @click="resetFilters"
            >
                <RotateCcw class="size-3.5" aria-hidden="true" /> Reset
            </button>
        </div>

        <div v-if="orders.data.length" class="overflow-x-auto">
            <table class="w-full min-w-[900px] border-collapse text-left">
                <thead>
                    <tr>
                        <th class="table-head">No. Pesanan</th>
                        <th class="table-head">Pelanggan</th>
                        <th class="table-head">Item</th>
                        <th class="table-head">Total</th>
                        <th class="table-head">Status</th>
                        <th class="table-head">Pembayaran</th>
                        <th class="table-head">Tanggal</th>
                        <th class="table-head text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    <tr v-for="order in orders.data" :key="order.id" class="transition-colors hover:bg-panel-2/50">
                        <td class="table-cell">
                            <Link :href="`/orders/${order.id}`" class="font-mono text-[12px] font-medium text-lime hover:underline hover:underline-offset-4">{{ order.order_number }}</Link>
                        </td>
                        <td class="table-cell">
                            <template v-if="order.customer">
                                <Link :href="`/customers/${order.customer.id}`" class="block max-w-[200px] truncate text-[13px] font-medium text-ink hover:text-lime">{{ order.customer.name }}</Link>
                                <span class="mt-0.5 block max-w-[200px] truncate text-[11px] text-muted">{{ order.customer.email }}</span>
                            </template>
                            <span v-else class="text-muted">—</span>
                        </td>
                        <td class="table-cell text-[12px] text-muted">{{ order.items_count }} item</td>
                        <td class="table-cell font-mono text-[12px] whitespace-nowrap text-ink tabular-nums">{{ formatCurrency(order.total) }}</td>
                        <td class="table-cell"><StatusBadge kind="order" :value="order.status" /></td>
                        <td class="table-cell"><StatusBadge kind="payment" :value="order.payment_status" /></td>
                        <td class="table-cell text-[12px] whitespace-nowrap text-muted">{{ formatDate(order.created_at) }}</td>
                        <td class="table-cell">
                            <div class="flex justify-end">
                                <Link :href="`/orders/${order.id}`" class="inline-flex size-8 items-center justify-center rounded-[6px] text-muted transition-colors hover:bg-panel-2 hover:text-ink" :aria-label="`Lihat pesanan ${order.order_number}`">
                                    <Eye class="size-4" aria-hidden="true" />
                                </Link>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <UiEmptyState v-else title="Tidak ada pesanan ditemukan" description="Belum ada pesanan yang cocok dengan filter saat ini. Coba ubah rentang tanggal atau status.">
            <template v-if="hasActiveFilters" #action>
                <UiButton variant="secondary" size="sm" @click="resetFilters"><RotateCcw class="size-3.5" aria-hidden="true" /> Reset filter</UiButton>
            </template>
            <template v-else #action>
                <UiButton href="/orders/create" size="sm"><Plus class="size-3.5" aria-hidden="true" /> Buat pesanan</UiButton>
            </template>
        </UiEmptyState>

        <footer v-if="orders.data.length" class="border-t border-line px-5 py-4">
            <UiPagination :from="orders.from" :to="orders.to" :total="orders.total" :prev-url="orders.prev_page_url" :next-url="orders.next_page_url" :links="orders.links" />
        </footer>
    </section>
</template>
