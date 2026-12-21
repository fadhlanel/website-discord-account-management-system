<script setup lang="ts">
import { computed, ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { ArrowRight, Boxes, LifeBuoy, ReceiptText, Search, Users } from '@lucide/vue';
import PageHeader from '@/components/layout/PageHeader.vue';
import UiButton from '@/components/ui/UiButton.vue';
import UiEmptyState from '@/components/ui/UiEmptyState.vue';
import UiInput from '@/components/ui/UiInput.vue';

interface ResultItem {
    id: number;
    title: string;
    subtitle?: string | null;
    meta?: string | null;
}

const props = defineProps<{
    query: string;
    results: {
        accounts: ResultItem[];
        customers: ResultItem[];
        orders: ResultItem[];
        tickets: ResultItem[];
    };
}>();

const term = ref(props.query ?? '');

const groups = computed(() => [
    { key: 'accounts', label: 'Akun', icon: Boxes, base: '/accounts', items: props.results.accounts, tone: 'text-lime border-lime/20 bg-lime/10' },
    { key: 'customers', label: 'Pelanggan', icon: Users, base: '/customers', items: props.results.customers, tone: 'text-violet border-violet/20 bg-violet/10' },
    { key: 'orders', label: 'Pesanan', icon: ReceiptText, base: '/orders', items: props.results.orders, tone: 'text-warning border-warning/20 bg-warning/10' },
    { key: 'tickets', label: 'Tiket', icon: LifeBuoy, base: '/tickets', items: props.results.tickets, tone: 'text-info border-info/20 bg-info/10' },
]);

const totalResults = computed(() => groups.value.reduce((sum, group) => sum + group.items.length, 0));
const hasQuery = computed(() => props.query.trim() !== '');

function submit(): void {
    const value = term.value.trim();

    if (value === '') return;

    router.get('/search', { q: value }, { preserveState: false });
}
</script>

<template>
    <Head :title="hasQuery ? `Pencarian: ${query}` : 'Pencarian'" />

    <PageHeader title="Pencarian" :description="hasQuery ? `Hasil untuk “${query}” di seluruh akun, pelanggan, pesanan, dan tiket.` : 'Cari akun, pelanggan, pesanan, atau tiket di seluruh data panel.'" />

    <form class="panel flex flex-col gap-2 p-4 sm:flex-row sm:items-center sm:p-5" role="search" @submit.prevent="submit">
        <div class="relative flex-1">
            <Search class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted" aria-hidden="true" />
            <UiInput v-model="term" type="search" placeholder="Ketik username Discord, kode akun, pelanggan, nomor pesanan, atau tiket..." class="pl-9" aria-label="Kata kunci pencarian" autofocus />
        </div>
        <UiButton type="submit" size="lg">Cari</UiButton>
    </form>

    <div v-if="!hasQuery">
        <section class="panel">
            <UiEmptyState title="Mulai pencarian" description="Masukkan minimal satu kata kunci. Pencarian mencakup kode akun, username Discord, email, pelanggan, nomor pesanan, nomor tiket, dan subjek tiket.">
                <template #icon><Search class="size-5" aria-hidden="true" /></template>
            </UiEmptyState>
        </section>
    </div>

    <div v-else-if="totalResults === 0">
        <section class="panel">
            <UiEmptyState :title="`Tidak ada hasil untuk “${query}”`" description="Periksa ejaan atau gunakan kata kunci yang lebih umum, misalnya nama pelanggan atau potongan nomor pesanan.">
                <template #icon><Search class="size-5" aria-hidden="true" /></template>
                <template #action>
                    <UiButton variant="secondary" size="sm" href="/orders">Lihat semua pesanan</UiButton>
                </template>
            </UiEmptyState>
        </section>
    </div>

    <div v-else class="grid grid-cols-1 gap-6 lg:grid-cols-2">
        <section v-for="group in groups" :key="group.key" class="panel flex flex-col overflow-hidden">
            <header class="flex items-center justify-between gap-3 border-b border-line px-5 py-3.5">
                <h2 class="flex items-center gap-2.5 font-display text-[15px] font-semibold text-ink">
                    <span class="flex size-7 items-center justify-center rounded-[6px] border" :class="group.tone">
                        <component :is="group.icon" class="size-3.5" aria-hidden="true" />
                    </span>
                    {{ group.label }}
                </h2>
                <span class="rounded-[4px] border border-line bg-inset px-1.5 font-mono text-[10px] text-muted">{{ group.items.length }} hasil</span>
            </header>

            <ul v-if="group.items.length" class="divide-y divide-line">
                <li v-for="item in group.items" :key="item.id">
                    <Link :href="`${group.base}/${item.id}`" class="flex items-center justify-between gap-3 px-5 py-3 transition-colors hover:bg-panel-2/60">
                        <div class="min-w-0">
                            <p class="truncate text-[13px] font-medium text-ink">{{ item.title }}</p>
                            <p v-if="item.subtitle" class="mt-0.5 truncate font-mono text-[11px] text-muted">{{ item.subtitle }}</p>
                        </div>
                        <div class="flex shrink-0 items-center gap-2">
                            <span v-if="item.meta" class="font-mono text-[11px] text-muted tabular-nums">{{ item.meta }}</span>
                            <ArrowRight class="size-3.5 text-muted" aria-hidden="true" />
                        </div>
                    </Link>
                </li>
            </ul>
            <p v-else class="px-5 py-8 text-center text-[12px] text-muted">Tidak ada hasil pada {{ group.label.toLowerCase() }}.</p>
        </section>
    </div>
</template>
