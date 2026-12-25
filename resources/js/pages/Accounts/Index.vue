<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { AtSign, Eye, Flame, Plus, RotateCcw, Search, Trash2, Pencil } from '@lucide/vue';
import PageHeader from '@/components/layout/PageHeader.vue';
import ConfirmDialog from '@/components/ui/ConfirmDialog.vue';
import StatusBadge from '@/components/ui/StatusBadge.vue';
import UiBadge from '@/components/ui/UiBadge.vue';
import UiButton from '@/components/ui/UiButton.vue';
import UiEmptyState from '@/components/ui/UiEmptyState.vue';
import UiInput from '@/components/ui/UiInput.vue';
import UiPagination from '@/components/ui/UiPagination.vue';
import UiSelect from '@/components/ui/UiSelect.vue';
import { formatCurrency, formatDate } from '@/lib/format';
import type { AccountItem, Paginated } from '@/types';

const props = defineProps<{
    accounts: Paginated<AccountItem>;
    types: string[];
    filters: { search: string; status: string; type: string; sort: string };
    counts: { total: number; available: number; reserved: number; sold: number };
}>();

const search = ref(props.filters.search ?? '');
const status = ref(props.filters.status || 'all');
const type = ref(props.filters.type || 'all');
const sort = ref(props.filters.sort || 'latest');
const deleting = ref<AccountItem | null>(null);
const deleteProcessing = ref(false);

const typeOptions = computed(() => [
    { value: 'all', label: 'Semua tipe' },
    ...props.types.map((item) => ({ value: item, label: item })),
]);

const statusOptions = [
    { value: 'all', label: 'Semua status' },
    { value: 'available', label: 'Available' },
    { value: 'reserved', label: 'Reserved' },
    { value: 'sold', label: 'Sold' },
];

const sortOptions = [
    { value: 'latest', label: 'Terbaru' },
    { value: 'oldest', label: 'Umur akun tertua' },
    { value: 'price_asc', label: 'Harga terendah' },
    { value: 'price_desc', label: 'Harga tertinggi' },
];

function accountName(account: AccountItem): string {
    return account.discord_username || account.email || account.code;
}

const hasActiveFilters = computed(
    () => search.value !== '' || status.value !== 'all' || type.value !== 'all' || sort.value !== 'latest',
);

function apply(overrides: Record<string, string | number | null | undefined> = {}): void {
    const merged = {
        search: search.value.trim(),
        status: status.value === 'all' ? '' : status.value,
        type: type.value === 'all' ? '' : type.value,
        sort: sort.value === 'latest' ? '' : sort.value,
        ...overrides,
    };

    const query: Record<string, string> = {};

    if (merged.search) query.search = String(merged.search);
    if (merged.status) query.status = String(merged.status);
    if (merged.type) query.type = String(merged.type);
    if (merged.sort) query.sort = String(merged.sort);

    router.get('/accounts', query, { preserveState: true, preserveScroll: true, replace: true });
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
    status.value = 'all';
    type.value = 'all';
    sort.value = 'latest';
    router.get('/accounts', {}, { preserveState: true, preserveScroll: true, replace: true });
}

function confirmDelete(): void {
    if (!deleting.value) return;

    router.delete(`/accounts/${deleting.value.id}`, {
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
    <Head title="Akun Tersedia" />

    <PageHeader title="Akun Tersedia" description="Inventaris akun Discord dan Free Fire siap jual — username, umur akun, email, dan kredensial tersimpan aman.">
        <template #actions>
            <UiButton href="/accounts/create"><Plus class="size-4" aria-hidden="true" /> Tambah akun</UiButton>
        </template>
    </PageHeader>

    <section class="panel overflow-hidden">
        <header class="flex flex-wrap items-center gap-2 border-b border-line px-5 py-3.5">
            <UiBadge variant="lime">Semua · {{ counts.total }}</UiBadge>
            <UiBadge variant="success">Available · {{ counts.available }}</UiBadge>
            <UiBadge variant="warning">Reserved · {{ counts.reserved }}</UiBadge>
            <UiBadge variant="violet">Sold · {{ counts.sold }}</UiBadge>
        </header>

        <div class="flex flex-col gap-3 border-b border-line px-5 py-4 lg:flex-row lg:items-center">
            <div class="relative flex-1 lg:max-w-sm">
                <Search class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted" aria-hidden="true" />
                <UiInput v-model="search" type="search" placeholder="Cari username, kode, email..." class="pl-9" aria-label="Cari akun" />
            </div>
            <div class="grid grid-cols-2 gap-2 sm:grid-cols-3 lg:ml-auto">
                <UiSelect v-model="status" :options="statusOptions" aria-label="Filter status" @change="apply()" />
                <UiSelect v-model="type" :options="typeOptions" aria-label="Filter tipe akun" @change="apply()" />
                <UiSelect v-model="sort" :options="sortOptions" aria-label="Urutkan" @change="apply()" />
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

        <div v-if="accounts.data.length" class="overflow-x-auto">
            <table class="w-full min-w-[900px] border-collapse text-left">
                <thead>
                    <tr>
                        <th class="table-head">Akun</th>
                        <th class="table-head">Umur akun</th>
                        <th class="table-head">Email</th>
                        <th class="table-head">Tipe</th>
                        <th class="table-head">Harga</th>
                        <th class="table-head">Status</th>
                        <th class="table-head text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    <tr v-for="account in accounts.data" :key="account.id" class="group transition-colors hover:bg-panel-2/50">
                        <td class="table-cell">
                            <div class="flex items-center gap-3">
                                <span
                                    class="flex size-9 shrink-0 items-center justify-center rounded-[7px] border"
                                    :class="account.category === 'free_fire' ? 'border-lime/20 bg-lime/10 text-lime' : 'border-violet/20 bg-violet/10 text-violet'"
                                >
                                    <Flame v-if="account.category === 'free_fire'" class="size-4" aria-hidden="true" />
                                    <AtSign v-else class="size-4" aria-hidden="true" />
                                </span>
                                <div class="min-w-0">
                                    <Link :href="`/accounts/${account.id}`" class="block truncate text-[13px] font-medium text-ink hover:text-lime">{{ accountName(account) }}</Link>
                                    <span class="mt-0.5 block truncate font-mono text-[10px] text-muted">{{ account.code }}</span>
                                </div>
                            </div>
                        </td>
                        <td class="table-cell">
                            <span class="block text-[12px] text-ink">{{ account.account_age ?? '—' }}</span>
                            <span v-if="account.account_created_at" class="block font-mono text-[10px] text-muted">Dibuat {{ formatDate(account.account_created_at) }}</span>
                        </td>
                        <td class="table-cell truncate text-[12px] text-muted">{{ account.email ?? '—' }}</td>
                        <td class="table-cell"><UiBadge variant="neutral">{{ account.account_type }}</UiBadge></td>
                        <td class="table-cell font-mono text-[12px] whitespace-nowrap text-ink tabular-nums">{{ formatCurrency(account.price) }}</td>
                        <td class="table-cell"><StatusBadge kind="account" :value="account.status" /></td>
                        <td class="table-cell">
                            <div class="flex items-center justify-end gap-1">
                                <Link :href="`/accounts/${account.id}`" class="inline-flex size-8 items-center justify-center rounded-[6px] text-muted transition-colors hover:bg-panel-2 hover:text-ink" :aria-label="`Lihat ${accountName(account)}`">
                                    <Eye class="size-4" aria-hidden="true" />
                                </Link>
                                <Link :href="`/accounts/${account.id}/edit`" class="inline-flex size-8 items-center justify-center rounded-[6px] text-muted transition-colors hover:bg-panel-2 hover:text-ink" :aria-label="`Edit ${accountName(account)}`">
                                    <Pencil class="size-4" aria-hidden="true" />
                                </Link>
                                <button type="button" class="inline-flex size-8 cursor-pointer items-center justify-center rounded-[6px] text-muted transition-colors hover:bg-danger/10 hover:text-danger" :aria-label="`Hapus ${accountName(account)}`" @click="deleting = account">
                                    <Trash2 class="size-4" aria-hidden="true" />
                                </button>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <UiEmptyState v-else title="Tidak ada akun ditemukan" description="Ubah filter pencarian atau tambahkan akun baru ke inventaris.">
            <template v-if="hasActiveFilters" #action>
                <UiButton variant="secondary" size="sm" @click="resetFilters"><RotateCcw class="size-3.5" aria-hidden="true" /> Reset filter</UiButton>
            </template>
            <template v-else #action>
                <UiButton href="/accounts/create" size="sm"><Plus class="size-3.5" aria-hidden="true" /> Tambah akun</UiButton>
            </template>
        </UiEmptyState>

        <footer v-if="accounts.data.length" class="border-t border-line px-5 py-4">
            <UiPagination :from="accounts.from" :to="accounts.to" :total="accounts.total" :prev-url="accounts.prev_page_url" :next-url="accounts.next_page_url" :links="accounts.links" />
        </footer>
    </section>

    <ConfirmDialog
        :open="deleting !== null"
        title="Hapus akun?"
        :message="`Akun “${deleting ? accountName(deleting) : ''}” akan dihapus dari inventaris. Riwayat pesanan lama tetap menyimpan snapshot username dan harga.`"
        confirm-label="Hapus akun"
        confirm-variant="danger"
        :loading="deleteProcessing"
        @update:open="(value) => { if (!value) deleting = null; }"
        @confirm="confirmDelete"
    />
</template>
