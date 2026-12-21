<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { AtSign, Eye, Pencil, Phone, Plus, RotateCcw, Search, Trash2, Users } from '@lucide/vue';
import PageHeader from '@/components/layout/PageHeader.vue';
import ConfirmDialog from '@/components/ui/ConfirmDialog.vue';
import StatusBadge from '@/components/ui/StatusBadge.vue';
import UiBadge from '@/components/ui/UiBadge.vue';
import UiButton from '@/components/ui/UiButton.vue';
import UiEmptyState from '@/components/ui/UiEmptyState.vue';
import UiInput from '@/components/ui/UiInput.vue';
import UiPagination from '@/components/ui/UiPagination.vue';
import UiSelect from '@/components/ui/UiSelect.vue';
import { formatCurrency, formatDate, formatNumber, initials } from '@/lib/format';
import type { CustomerSource, Paginated } from '@/types';

interface CustomerRow {
    id: number;
    name: string;
    email: string | null;
    phone: string | null;
    discord_id: string | null;
    discord_username: string | null;
    source: CustomerSource;
    orders_count: number;
    order_value: number;
    created_at: string | null;
}

const props = defineProps<{
    customers: Paginated<CustomerRow>;
    filters: { search: string; sort: string; source: string | null };
    totalCustomers: number;
}>();

const search = ref(props.filters.search ?? '');
const sort = ref(props.filters.sort || 'latest');
const sourceFilter = ref(props.filters.source ?? '');
const deleting = ref<CustomerRow | null>(null);
const deleteProcessing = ref(false);

const sortOptions = [
    { value: 'latest', label: 'Terbaru' },
    { value: 'name', label: 'Nama A–Z' },
    { value: 'orders', label: 'Pesanan terbanyak' },
];

const sourceOptions = [
    { value: '', label: 'Semua sumber' },
    { value: 'discord', label: 'Discord' },
    { value: 'whatsapp', label: 'WhatsApp' },
    { value: 'manual', label: 'Manual' },
];

const hasActiveFilters = computed(() => search.value !== '' || sort.value !== 'latest' || sourceFilter.value !== '');

function apply(overrides: { search?: string; sort?: string; source?: string } = {}): void {
    const merged = { search: search.value.trim(), sort: sort.value, source: sourceFilter.value, ...overrides };
    const query: Record<string, string> = {};

    if (merged.search) query.search = merged.search;
    if (merged.sort && merged.sort !== 'latest') query.sort = merged.sort;
    if (merged.source) query.source = merged.source;

    router.get('/customers', query, { preserveState: true, preserveScroll: true, replace: true });
}

let searchTimer: number | undefined;
watch([search, sourceFilter], ([value, source]) => {
    window.clearTimeout(searchTimer);
    searchTimer = window.setTimeout(() => {
        if ((props.filters.search ?? '') !== value.trim() || (props.filters.source ?? '') !== source) {
            apply();
        }
    }, 350);
});

function resetFilters(): void {
    search.value = '';
    sort.value = 'latest';
    router.get('/customers', {}, { preserveState: true, preserveScroll: true, replace: true });
}

function confirmDelete(): void {
    if (!deleting.value) return;

    router.delete(`/customers/${deleting.value.id}`, {
        preserveScroll: true,
        onStart: () => (deleteProcessing.value = true),
        onFinish: () => {
            deleteProcessing.value = false;
            deleting.value = null;
        },
    });
}
</script>

<template>
    <Head title="Pelanggan" />

    <PageHeader title="Pelanggan" description="Direktori pelanggan komunitas Discord Anda beserta nilai pesanan dan riwayat dukungan.">
        <template #actions>
            <UiButton href="/customers/create"><Plus class="size-4" aria-hidden="true" /> Tambah pelanggan</UiButton>
        </template>
    </PageHeader>

    <section class="panel overflow-hidden">
        <header class="flex flex-wrap items-center justify-between gap-3 border-b border-line px-5 py-3.5">
            <p class="flex items-center gap-2 text-[12px] text-muted">
                <Users class="size-4 text-lime" aria-hidden="true" />
                <span><span class="font-mono text-ink">{{ formatNumber(totalCustomers) }}</span> pelanggan terdaftar</span>
            </p>
            <UiBadge variant="neutral">Nilai pesanan akumulatif</UiBadge>
        </header>

        <div class="flex flex-col gap-3 border-b border-line px-5 py-4 sm:flex-row sm:items-center">
            <div class="relative flex-1 sm:max-w-sm">
                <Search class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted" aria-hidden="true" />
                <UiInput v-model="search" type="search" placeholder="Cari nama, email, telepon, Discord..." class="pl-9" aria-label="Cari pelanggan" />
            </div>
            <div class="sm:ml-3 sm:w-52">
                <UiSelect v-model="sourceFilter" :options="sourceOptions" aria-label="Filter sumber pelanggan" @change="apply()" />
            </div>
            <div class="sm:ml-auto sm:w-52">
                <UiSelect v-model="sort" :options="sortOptions" aria-label="Urutkan pelanggan" @change="apply()" />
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

        <div v-if="customers.data.length" class="overflow-x-auto">
            <table class="w-full min-w-[860px] border-collapse text-left">
                <thead>
                    <tr>
                        <th class="table-head">Pelanggan</th>
                        <th class="table-head">Kontak</th>
                        <th class="table-head">Pesanan</th>
                        <th class="table-head">Nilai pesanan</th>
                        <th class="table-head">Bergabung</th>
                        <th class="table-head text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    <tr v-for="customer in customers.data" :key="customer.id" class="transition-colors hover:bg-panel-2/50">
                        <td class="table-cell">
                            <div class="flex items-center gap-3">
                                <span class="flex size-9 shrink-0 items-center justify-center rounded-[7px] border border-violet/20 bg-violet/10 font-mono text-[11px] font-medium text-violet">
                                    {{ initials(customer.name) }}
                                </span>
                                <div class="min-w-0">
                                    <Link :href="`/customers/${customer.id}`" class="block truncate text-[13px] font-medium text-ink hover:text-lime">{{ customer.name }}</Link>
                                    <span class="mt-0.5 flex items-center gap-1 font-mono text-[11px] text-muted">
                                        <AtSign class="size-3" aria-hidden="true" />{{ customer.discord_username || '—' }}
                                    </span>
                                </div>
                            </div>
                        </td>
                        <td class="table-cell">
                            <p class="text-[12px] text-ink">{{ customer.email || '—' }}</p>
                            <p class="mt-0.5 flex items-center gap-1 font-mono text-[11px] text-muted">
                                <Phone class="size-3" aria-hidden="true" />{{ customer.phone || '—' }}
                            </p>
                        </td>
                        <td class="table-cell">
                            <UiBadge :variant="customer.orders_count > 0 ? 'lime' : 'neutral'">{{ customer.orders_count }} pesanan</UiBadge>
                            <div class="mt-1"><StatusBadge kind="source" :value="customer.source" /></div>
                        </td>
                        <td class="table-cell font-mono text-[12px] whitespace-nowrap text-ink tabular-nums">{{ formatCurrency(customer.order_value) }}</td>
                        <td class="table-cell text-[12px] whitespace-nowrap text-muted">{{ formatDate(customer.created_at) }}</td>
                        <td class="table-cell">
                            <div class="flex items-center justify-end gap-1">
                                <Link :href="`/customers/${customer.id}`" class="inline-flex size-8 items-center justify-center rounded-[6px] text-muted transition-colors hover:bg-panel-2 hover:text-ink" :aria-label="`Lihat ${customer.name}`">
                                    <Eye class="size-4" aria-hidden="true" />
                                </Link>
                                <Link :href="`/customers/${customer.id}/edit`" class="inline-flex size-8 items-center justify-center rounded-[6px] text-muted transition-colors hover:bg-panel-2 hover:text-ink" :aria-label="`Edit ${customer.name}`">
                                    <Pencil class="size-4" aria-hidden="true" />
                                </Link>
                                <button type="button" class="inline-flex size-8 cursor-pointer items-center justify-center rounded-[6px] text-muted transition-colors hover:bg-danger/10 hover:text-danger" :aria-label="`Hapus ${customer.name}`" @click="deleting = customer">
                                    <Trash2 class="size-4" aria-hidden="true" />
                                </button>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <UiEmptyState v-else title="Tidak ada pelanggan ditemukan" description="Coba kata kunci lain atau daftarkan pelanggan baru untuk mulai mencatat pesanan.">
            <template v-if="hasActiveFilters" #action>
                <UiButton variant="secondary" size="sm" @click="resetFilters"><RotateCcw class="size-3.5" aria-hidden="true" /> Reset filter</UiButton>
            </template>
            <template v-else #action>
                <UiButton href="/customers/create" size="sm"><Plus class="size-3.5" aria-hidden="true" /> Tambah pelanggan</UiButton>
            </template>
        </UiEmptyState>

        <footer v-if="customers.data.length" class="border-t border-line px-5 py-4">
            <UiPagination :from="customers.from" :to="customers.to" :total="customers.total" :prev-url="customers.prev_page_url" :next-url="customers.next_page_url" :links="customers.links" />
        </footer>
    </section>

    <ConfirmDialog
        :open="deleting !== null"
        title="Hapus pelanggan?"
        :message="`Data pelanggan “${deleting?.name ?? ''}” akan dihapus permanen. Pelanggan yang memiliki riwayat pesanan atau tiket tidak dapat dihapus.`"
        confirm-label="Hapus pelanggan"
        confirm-variant="danger"
        :loading="deleteProcessing"
        @update:open="(value) => { if (!value) deleting = null; }"
        @confirm="confirmDelete"
    />
</template>
