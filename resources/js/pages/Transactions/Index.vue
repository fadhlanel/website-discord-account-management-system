<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { Clock, Eye, RotateCcw, Search, Wallet } from '@lucide/vue';
import PageHeader from '@/components/layout/PageHeader.vue';
import StatusBadge from '@/components/ui/StatusBadge.vue';
import UiButton from '@/components/ui/UiButton.vue';
import UiEmptyState from '@/components/ui/UiEmptyState.vue';
import UiInput from '@/components/ui/UiInput.vue';
import UiPagination from '@/components/ui/UiPagination.vue';
import UiSelect from '@/components/ui/UiSelect.vue';
import { formatCurrency, formatDate, formatNumber, paymentMethodLabels, paymentMethods } from '@/lib/format';
import type { Paginated, TransactionStatus } from '@/types';

interface TransactionRow {
    id: number;
    reference: string;
    order_number: string | null;
    order_id: number;
    customer: string | null;
    amount: number;
    method: string;
    status: TransactionStatus;
    paid_at: string | null;
    created_at: string | null;
}

const props = defineProps<{
    transactions: Paginated<TransactionRow>;
    filters: { search: string; status: string; method: string; from: string; to: string };
    summary: { paidTotal: number; pendingCount: number; pendingTotal: number };
}>();

const search = ref(props.filters.search ?? '');
const status = ref<string | number | null>(props.filters.status ?? '');
const method = ref<string | number | null>(props.filters.method ?? '');
const from = ref(props.filters.from ?? '');
const to = ref(props.filters.to ?? '');

const statusOptions = [
    { value: '', label: 'Semua status' },
    { value: 'processing', label: 'Processing' },
    { value: 'paid', label: 'Paid' },
    { value: 'refunded', label: 'Refunded' },
];
const methodOptions = [{ value: '', label: 'Semua metode' }, ...paymentMethods];

const hasActiveFilters = computed(
    () => search.value !== '' || Boolean(status.value) || Boolean(method.value) || from.value !== '' || to.value !== '',
);

function apply(): void {
    const query: Record<string, string> = {};

    if (search.value.trim()) query.search = search.value.trim();
    if (status.value) query.status = String(status.value);
    if (method.value) query.method = String(method.value);
    if (from.value) query.from = from.value;
    if (to.value) query.to = to.value;

    router.get('/transactions', query, { preserveState: true, preserveScroll: true, replace: true });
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
    method.value = '';
    from.value = '';
    to.value = '';
    router.get('/transactions', {}, { preserveState: true, preserveScroll: true, replace: true });
}
</script>

<template>
    <Head title="Transaksi" />

    <PageHeader title="Transaksi" description="Buku besar pembayaran manual — verifikasi dana yang masuk dan catat refund dengan jejak audit lengkap." />

    <section class="grid grid-cols-1 gap-4 sm:grid-cols-3">
        <article class="panel flex items-center justify-between gap-3 p-5">
            <div>
                <p class="text-[12px] text-muted">Total terverifikasi</p>
                <p class="mt-1 font-display text-[22px] leading-7 font-semibold text-lime tabular-nums">{{ formatCurrency(summary.paidTotal) }}</p>
            </div>
            <span class="flex size-9 items-center justify-center rounded-[8px] border border-lime/20 bg-lime/10 text-lime"><Wallet class="size-4" aria-hidden="true" /></span>
        </article>
        <article class="panel flex items-center justify-between gap-3 p-5">
            <div>
                <p class="text-[12px] text-muted">Menunggu verifikasi</p>
                <p class="mt-1 font-display text-[22px] leading-7 font-semibold text-warning tabular-nums">{{ formatNumber(summary.pendingCount) }} transaksi</p>
            </div>
            <span class="flex size-9 items-center justify-center rounded-[8px] border border-warning/20 bg-warning/10 text-warning"><Clock class="size-4" aria-hidden="true" /></span>
        </article>
        <article class="panel flex items-center justify-between gap-3 p-5">
            <div>
                <p class="text-[12px] text-muted">Nilai menunggu verifikasi</p>
                <p class="mt-1 font-display text-[22px] leading-7 font-semibold text-ink tabular-nums">{{ formatCurrency(summary.pendingTotal) }}</p>
            </div>
            <span class="flex size-9 items-center justify-center rounded-[8px] border border-violet/20 bg-violet/10 font-mono text-[12px] text-violet">Rp</span>
        </article>
    </section>

    <section class="panel overflow-hidden">
        <div class="flex flex-col gap-3 border-b border-line px-5 py-4 lg:flex-row lg:flex-wrap lg:items-center">
            <div class="relative flex-1 lg:max-w-xs">
                <Search class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted" aria-hidden="true" />
                <UiInput v-model="search" type="search" placeholder="Cari referensi, pesanan, pelanggan..." class="pl-9" aria-label="Cari transaksi" />
            </div>
            <div class="grid grid-cols-1 gap-2 sm:grid-cols-2 lg:ml-auto lg:flex lg:items-center">
                <div class="lg:w-48"><UiSelect v-model="status" :options="statusOptions" aria-label="Filter status transaksi" @change="apply" /></div>
                <div class="lg:w-40"><UiSelect v-model="method" :options="methodOptions" aria-label="Filter metode pembayaran" @change="apply" /></div>
                <div class="flex items-center gap-2">
                    <UiInput v-model="from" type="date" aria-label="Dari tanggal" @change="apply" />
                    <span class="text-muted" aria-hidden="true">—</span>
                    <UiInput v-model="to" type="date" aria-label="Sampai tanggal" @change="apply" />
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

        <div v-if="transactions.data.length" class="overflow-x-auto">
            <table class="w-full min-w-[960px] border-collapse text-left">
                <thead>
                    <tr>
                        <th class="table-head">Referensi</th>
                        <th class="table-head">Pesanan</th>
                        <th class="table-head">Pelanggan</th>
                        <th class="table-head">Metode</th>
                        <th class="table-head text-right">Jumlah</th>
                        <th class="table-head">Status</th>
                        <th class="table-head">Dibayar</th>
                        <th class="table-head">Dibuat</th>
                        <th class="table-head text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    <tr v-for="transaction in transactions.data" :key="transaction.id" class="transition-colors hover:bg-panel-2/50">
                        <td class="table-cell">
                            <Link :href="`/transactions/${transaction.id}`" class="font-mono text-[12px] font-medium text-lime hover:underline hover:underline-offset-4">{{ transaction.reference }}</Link>
                        </td>
                        <td class="table-cell">
                            <Link v-if="transaction.order_number" :href="`/orders/${transaction.order_id}`" class="font-mono text-[12px] text-muted hover:text-ink">{{ transaction.order_number }}</Link>
                            <span v-else class="text-muted">—</span>
                        </td>
                        <td class="table-cell max-w-[180px] truncate text-[13px] text-ink">{{ transaction.customer ?? '—' }}</td>
                        <td class="table-cell text-[12px] text-muted">{{ paymentMethodLabels[transaction.method] ?? transaction.method }}</td>
                        <td class="table-cell text-right font-mono text-[12px] whitespace-nowrap text-ink tabular-nums">{{ formatCurrency(transaction.amount) }}</td>
                        <td class="table-cell"><StatusBadge kind="payment" :value="transaction.status" /></td>
                        <td class="table-cell text-[12px] whitespace-nowrap text-muted">{{ formatDate(transaction.paid_at) }}</td>
                        <td class="table-cell text-[12px] whitespace-nowrap text-muted">{{ formatDate(transaction.created_at) }}</td>
                        <td class="table-cell">
                            <div class="flex justify-end">
                                <Link :href="`/transactions/${transaction.id}`" class="inline-flex size-8 items-center justify-center rounded-[6px] text-muted transition-colors hover:bg-panel-2 hover:text-ink" :aria-label="`Lihat transaksi ${transaction.reference}`">
                                    <Eye class="size-4" aria-hidden="true" />
                                </Link>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <UiEmptyState v-else title="Tidak ada transaksi ditemukan" description="Transaksi tercatat saat pembayaran manual dicatat atau saat bot memproses pesanan.">
            <template v-if="hasActiveFilters" #action>
                <UiButton variant="secondary" size="sm" @click="resetFilters"><RotateCcw class="size-3.5" aria-hidden="true" /> Reset filter</UiButton>
            </template>
        </UiEmptyState>

        <footer v-if="transactions.data.length" class="border-t border-line px-5 py-4">
            <UiPagination :from="transactions.from" :to="transactions.to" :total="transactions.total" :prev-url="transactions.prev_page_url" :next-url="transactions.next_page_url" :links="transactions.links" />
        </footer>
    </section>
</template>
