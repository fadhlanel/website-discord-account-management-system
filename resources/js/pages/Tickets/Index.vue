<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { Eye, MessageSquare, Plus, RotateCcw, Search } from '@lucide/vue';
import PageHeader from '@/components/layout/PageHeader.vue';
import StatusBadge from '@/components/ui/StatusBadge.vue';
import UiButton from '@/components/ui/UiButton.vue';
import UiEmptyState from '@/components/ui/UiEmptyState.vue';
import UiInput from '@/components/ui/UiInput.vue';
import UiPagination from '@/components/ui/UiPagination.vue';
import UiSelect from '@/components/ui/UiSelect.vue';
import { formatDate } from '@/lib/format';
import type { Paginated, TicketPriority, TicketStatus } from '@/types';

interface TicketRow {
    id: number;
    ticket_number: string;
    subject: string;
    customer: { id: number; name: string } | null;
    assignee: { id: number; name: string } | null;
    status: TicketStatus;
    priority: TicketPriority;
    messages_count: number;
    created_at: string | null;
}

const props = defineProps<{
    tickets: Paginated<TicketRow>;
    filters: { search: string; status: string; priority: string };
    counts: { open: number; in_progress: number; resolved: number; closed: number };
}>();

const search = ref(props.filters.search ?? '');
const status = ref<string | number | null>(props.filters.status ?? '');
const priority = ref<string | number | null>(props.filters.priority ?? '');

const statusTabs = computed(() => [
    { value: '', label: 'Semua', count: props.counts.open + props.counts.in_progress + props.counts.resolved + props.counts.closed },
    { value: 'open', label: 'Open', count: props.counts.open },
    { value: 'in_progress', label: 'In Progress', count: props.counts.in_progress },
    { value: 'resolved', label: 'Resolved', count: props.counts.resolved },
    { value: 'closed', label: 'Closed', count: props.counts.closed },
]);

const priorityOptions = [
    { value: '', label: 'Semua prioritas' },
    { value: 'high', label: 'High' },
    { value: 'medium', label: 'Medium' },
    { value: 'low', label: 'Low' },
];

const hasActiveFilters = computed(() => search.value !== '' || Boolean(status.value) || Boolean(priority.value));

function apply(overrides: { status?: string } = {}): void {
    const merged = {
        search: search.value.trim(),
        status: overrides.status ?? (status.value ? String(status.value) : ''),
        priority: priority.value ? String(priority.value) : '',
    };
    const query: Record<string, string> = {};

    if (merged.search) query.search = merged.search;
    if (merged.status) query.status = merged.status;
    if (merged.priority) query.priority = merged.priority;

    if (overrides.status !== undefined) {
        status.value = overrides.status;
    }

    router.get('/tickets', query, { preserveState: true, preserveScroll: true, replace: true });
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
    priority.value = '';
    router.get('/tickets', {}, { preserveState: true, preserveScroll: true, replace: true });
}
</script>

<template>
    <Head title="Tiket" />

    <PageHeader title="Tiket dukungan" description="Kelola pertanyaan, kendala, dan permintaan pelanggan dalam satu antrean yang terukur.">
        <template #actions>
            <UiButton href="/tickets/create"><Plus class="size-4" aria-hidden="true" /> Buat tiket</UiButton>
        </template>
    </PageHeader>

    <section class="panel overflow-hidden">
        <header class="overflow-x-auto border-b border-line px-3 sm:px-5">
            <nav class="flex min-w-max items-center gap-1" role="tablist" aria-label="Filter status tiket">
                <button
                    v-for="tab in statusTabs"
                    :key="tab.value"
                    type="button"
                    role="tab"
                    :aria-selected="(status ?? '') === tab.value"
                    class="relative flex cursor-pointer items-center gap-2 px-3 py-3.5 text-[13px] font-medium whitespace-nowrap transition-colors"
                    :class="(status ?? '') === tab.value ? 'text-lime' : 'text-muted hover:text-ink'"
                    @click="apply({ status: tab.value })"
                >
                    {{ tab.label }}
                    <span class="rounded-[4px] border border-line bg-inset px-1.5 font-mono text-[10px] text-muted">{{ tab.count }}</span>
                    <span v-if="(status ?? '') === tab.value" class="absolute inset-x-2 -bottom-px h-0.5 rounded-full bg-lime" aria-hidden="true"></span>
                </button>
            </nav>
        </header>

        <div class="flex flex-col gap-3 border-b border-line px-5 py-4 sm:flex-row sm:items-center">
            <div class="relative flex-1 sm:max-w-sm">
                <Search class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted" aria-hidden="true" />
                <UiInput v-model="search" type="search" placeholder="Cari nomor tiket, subjek, pelanggan..." class="pl-9" aria-label="Cari tiket" />
            </div>
            <div class="sm:ml-auto sm:w-48">
                <UiSelect v-model="priority" :options="priorityOptions" aria-label="Filter prioritas" @change="apply()" />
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

        <div v-if="tickets.data.length" class="overflow-x-auto">
            <table class="w-full min-w-[920px] border-collapse text-left">
                <thead>
                    <tr>
                        <th class="table-head">Tiket</th>
                        <th class="table-head">Pelanggan</th>
                        <th class="table-head">Assignee</th>
                        <th class="table-head">Prioritas</th>
                        <th class="table-head">Status</th>
                        <th class="table-head">Pesan</th>
                        <th class="table-head">Dibuat</th>
                        <th class="table-head text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    <tr v-for="ticket in tickets.data" :key="ticket.id" class="transition-colors hover:bg-panel-2/50">
                        <td class="table-cell">
                            <Link :href="`/tickets/${ticket.id}`" class="block max-w-[300px] truncate text-[13px] font-medium text-ink hover:text-lime">{{ ticket.subject }}</Link>
                            <span class="mt-0.5 block font-mono text-[11px] text-muted">{{ ticket.ticket_number }}</span>
                        </td>
                        <td class="table-cell">
                            <Link v-if="ticket.customer" :href="`/customers/${ticket.customer.id}`" class="text-[13px] text-ink hover:text-lime">{{ ticket.customer.name }}</Link>
                            <span v-else class="text-muted">—</span>
                        </td>
                        <td class="table-cell text-[12px] text-muted">{{ ticket.assignee?.name ?? 'Belum ditugaskan' }}</td>
                        <td class="table-cell"><StatusBadge kind="priority" :value="ticket.priority" /></td>
                        <td class="table-cell"><StatusBadge kind="ticket" :value="ticket.status" /></td>
                        <td class="table-cell">
                            <span class="inline-flex items-center gap-1.5 font-mono text-[11px] text-muted"><MessageSquare class="size-3.5" aria-hidden="true" />{{ ticket.messages_count }}</span>
                        </td>
                        <td class="table-cell text-[12px] whitespace-nowrap text-muted">{{ formatDate(ticket.created_at) }}</td>
                        <td class="table-cell">
                            <div class="flex justify-end">
                                <Link :href="`/tickets/${ticket.id}`" class="inline-flex size-8 items-center justify-center rounded-[6px] text-muted transition-colors hover:bg-panel-2 hover:text-ink" :aria-label="`Buka tiket ${ticket.ticket_number}`">
                                    <Eye class="size-4" aria-hidden="true" />
                                </Link>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <UiEmptyState v-else title="Tidak ada tiket ditemukan" description="Belum ada tiket dukungan yang cocok dengan filter saat ini.">
            <template v-if="hasActiveFilters" #action>
                <UiButton variant="secondary" size="sm" @click="resetFilters"><RotateCcw class="size-3.5" aria-hidden="true" /> Reset filter</UiButton>
            </template>
            <template v-else #action>
                <UiButton href="/tickets/create" size="sm"><Plus class="size-3.5" aria-hidden="true" /> Buat tiket</UiButton>
            </template>
        </UiEmptyState>

        <footer v-if="tickets.data.length" class="border-t border-line px-5 py-4">
            <UiPagination :from="tickets.from" :to="tickets.to" :total="tickets.total" :prev-url="tickets.prev_page_url" :next-url="tickets.next_page_url" :links="tickets.links" />
        </footer>
    </section>
</template>
