<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { History, RotateCcw, Search } from '@lucide/vue';
import PageHeader from '@/components/layout/PageHeader.vue';
import UiBadge from '@/components/ui/UiBadge.vue';
import UiButton from '@/components/ui/UiButton.vue';
import UiEmptyState from '@/components/ui/UiEmptyState.vue';
import UiInput from '@/components/ui/UiInput.vue';
import UiPagination from '@/components/ui/UiPagination.vue';
import UiSelect from '@/components/ui/UiSelect.vue';
import { formatDateTime, formatRelative } from '@/lib/format';
import type { Paginated } from '@/types';

interface ActivityRow {
    id: number;
    user: { id: number; name: string } | null;
    action: string;
    description: string;
    subject_type: string | null;
    subject_id: number | null;
    metadata: Record<string, unknown> | null;
    created_at: string | null;
}

const props = defineProps<{
    logs: Paginated<ActivityRow>;
    admins: { id: number; name: string }[];
    filters: { search: string; user: number | null; from: string; to: string };
}>();

const search = ref(props.filters.search ?? '');
const userId = ref<number | string | null>(props.filters.user ?? null);
const from = ref(props.filters.from ?? '');
const to = ref(props.filters.to ?? '');

const userOptions = computed(() => props.admins.map((admin) => ({ value: admin.id, label: admin.name })));

const hasActiveFilters = computed(
    () => search.value !== '' || (userId.value !== null && userId.value !== '') || from.value !== '' || to.value !== '',
);

function apply(): void {
    const query: Record<string, string> = {};

    if (search.value.trim()) query.search = search.value.trim();
    if (userId.value) query.user = String(userId.value);
    if (from.value) query.from = from.value;
    if (to.value) query.to = to.value;

    router.get('/activity-logs', query, { preserveState: true, preserveScroll: true, replace: true });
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
    userId.value = null;
    from.value = '';
    to.value = '';
    router.get('/activity-logs', {}, { preserveState: true, preserveScroll: true, replace: true });
}

function actionTone(action: string): 'lime' | 'info' | 'warning' | 'violet' | 'danger' | 'neutral' {
    if (action.startsWith('auth.')) return 'neutral';
    if (action.startsWith('payment.') && action !== 'payment.refunded') return 'lime';
    if (action === 'payment.refunded' || action.endsWith('.deleted')) return 'danger';
    if (action.startsWith('order.status')) return 'warning';
    if (action.startsWith('ticket.')) return 'info';
    if (action.startsWith('settings.') || action.startsWith('service.')) return 'violet';

    return 'neutral';
}

function subjectLink(log: ActivityRow): string | null {
    if (!log.subject_id || !log.subject_type) return null;

    const map: Record<string, string> = {
        Account: `/accounts/${log.subject_id}`,
        Customer: `/customers/${log.subject_id}`,
        Order: `/orders/${log.subject_id}`,
        Transaction: `/transactions/${log.subject_id}`,
        SupportTicket: `/tickets/${log.subject_id}`,
    };

    return map[log.subject_type] ?? null;
}
</script>

<template>
    <Head title="Log Aktivitas" />

    <PageHeader title="Log Aktivitas" description="Jejak audit seluruh tindakan administrator — login, perubahan data, pembayaran, dan pengaturan." />

    <section class="panel overflow-hidden">
        <header class="flex flex-wrap items-center justify-between gap-3 border-b border-line px-5 py-3.5">
            <p class="flex items-center gap-2 text-[12px] text-muted">
                <History class="size-4 text-lime" aria-hidden="true" />
                <span><span class="font-mono text-ink">{{ logs.total }}</span> aktivitas tercatat</span>
            </p>
            <UiBadge variant="neutral">Hanya-baca · tidak dapat diubah</UiBadge>
        </header>

        <div class="flex flex-col gap-3 border-b border-line px-5 py-4 lg:flex-row lg:flex-wrap lg:items-center">
            <div class="relative flex-1 lg:max-w-xs">
                <Search class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted" aria-hidden="true" />
                <UiInput v-model="search" type="search" placeholder="Cari aksi atau deskripsi..." class="pl-9" aria-label="Cari log aktivitas" />
            </div>
            <div class="grid grid-cols-1 gap-2 sm:grid-cols-3 lg:ml-auto lg:flex lg:items-center">
                <div class="lg:w-48">
                    <UiSelect v-model="userId" :options="userOptions" placeholder="Semua pengguna" aria-label="Filter pengguna" @change="apply" />
                </div>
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

        <div v-if="logs.data.length" class="overflow-x-auto">
            <table class="w-full min-w-[900px] border-collapse text-left">
                <thead>
                    <tr>
                        <th class="table-head">Waktu</th>
                        <th class="table-head">Pengguna</th>
                        <th class="table-head">Aksi</th>
                        <th class="table-head">Deskripsi</th>
                        <th class="table-head">Subjek</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    <tr v-for="log in logs.data" :key="log.id" class="transition-colors hover:bg-panel-2/50">
                        <td class="table-cell whitespace-nowrap">
                            <p class="font-mono text-[11px] text-ink">{{ formatDateTime(log.created_at) }}</p>
                            <p class="mt-0.5 font-mono text-[10px] text-muted">{{ formatRelative(log.created_at) }}</p>
                        </td>
                        <td class="table-cell text-[12px] whitespace-nowrap text-ink">{{ log.user?.name ?? 'System' }}</td>
                        <td class="table-cell"><UiBadge :variant="actionTone(log.action)">{{ log.action }}</UiBadge></td>
                        <td class="table-cell max-w-[380px] text-[12px] leading-5 text-muted">{{ log.description }}</td>
                        <td class="table-cell whitespace-nowrap">
                            <Link v-if="subjectLink(log)" :href="subjectLink(log) as string" class="font-mono text-[11px] text-lime hover:underline hover:underline-offset-4">
                                {{ log.subject_type }} #{{ log.subject_id }}
                            </Link>
                            <span v-else-if="log.subject_type" class="font-mono text-[11px] text-muted">{{ log.subject_type }} #{{ log.subject_id }}</span>
                            <span v-else class="text-muted">—</span>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <UiEmptyState v-else title="Tidak ada aktivitas ditemukan" description="Coba ubah filter pengguna, kata kunci, atau rentang tanggal.">
            <template v-if="hasActiveFilters" #action>
                <UiButton variant="secondary" size="sm" @click="resetFilters"><RotateCcw class="size-3.5" aria-hidden="true" /> Reset filter</UiButton>
            </template>
        </UiEmptyState>

        <footer v-if="logs.data.length" class="border-t border-line px-5 py-4">
            <UiPagination :from="logs.from" :to="logs.to" :total="logs.total" :prev-url="logs.prev_page_url" :next-url="logs.next_page_url" :links="logs.links" />
        </footer>
    </section>
</template>
