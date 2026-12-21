<script setup lang="ts">
import { computed, ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { ArrowLeft, AtSign, LifeBuoy, Mail, Pencil, Phone, Plus, ReceiptText, StickyNote, Trash2, Wallet } from '@lucide/vue';
import PageHeader from '@/components/layout/PageHeader.vue';
import ConfirmDialog from '@/components/ui/ConfirmDialog.vue';
import StatusBadge from '@/components/ui/StatusBadge.vue';
import UiBadge from '@/components/ui/UiBadge.vue';
import UiButton from '@/components/ui/UiButton.vue';
import UiEmptyState from '@/components/ui/UiEmptyState.vue';
import { formatCurrency, formatDate, formatDateTime, formatNumber, paymentMethodLabels } from '@/lib/format';
import type { CustomerSource, OrderStatus, PaymentStatus, TicketPriority, TicketStatus } from '@/types';

interface CustomerOrder {
    id: number;
    order_number: string;
    total: number;
    status: OrderStatus;
    payment_status: PaymentStatus;
    items_count: number;
    created_at: string | null;
}

interface CustomerTransaction {
    id: number;
    reference: string;
    order_number: string | null;
    amount: number;
    method: string;
    status: PaymentStatus;
    created_at: string | null;
}

interface CustomerTicket {
    id: number;
    ticket_number: string;
    subject: string;
    status: TicketStatus;
    priority: TicketPriority;
    created_at: string | null;
}

const props = defineProps<{
    customer: {
        id: number;
        name: string;
        email: string | null;
        phone: string | null;
        discord_id: string | null;
        discord_username: string | null;
        source: CustomerSource;
        notes: string | null;
        created_at: string | null;
    };
    stats: { ordersCount: number; paidTotal: number; ticketsCount: number };
    orders: CustomerOrder[];
    transactions: CustomerTransaction[];
    tickets: CustomerTicket[];
}>();

type Tab = 'orders' | 'transactions' | 'tickets';

const activeTab = ref<Tab>('orders');
const deleteOpen = ref(false);
const deleting = ref(false);

const tabs = computed(() => [
    { key: 'orders' as Tab, label: 'Pesanan', count: props.orders.length, icon: ReceiptText },
    { key: 'transactions' as Tab, label: 'Transaksi', count: props.transactions.length, icon: Wallet },
    { key: 'tickets' as Tab, label: 'Tiket', count: props.tickets.length, icon: LifeBuoy },
]);

function destroy(): void {
    router.delete(`/customers/${props.customer.id}`, {
        onStart: () => (deleting.value = true),
        onFinish: () => {
            deleting.value = false;
            deleteOpen.value = false;
        },
    });
}
</script>

<template>
    <Head :title="customer.name" />

    <div>
        <Link href="/customers" class="mb-4 inline-flex items-center gap-1.5 text-[12px] font-medium text-muted transition-colors hover:text-ink">
            <ArrowLeft class="size-3.5" aria-hidden="true" /> Kembali ke pelanggan
        </Link>
        <PageHeader :title="customer.name" :description="`Pelanggan sejak ${formatDate(customer.created_at)} · ${customer.email}`">
            <template #actions>
                <UiButton variant="secondary" :href="`/orders/create?customer_id=${customer.id}`"><Plus class="size-4" aria-hidden="true" /> Buat pesanan</UiButton>
                <UiButton variant="secondary" :href="`/customers/${customer.id}/edit`"><Pencil class="size-4" aria-hidden="true" /> Edit</UiButton>
                <UiButton variant="danger" @click="deleteOpen = true"><Trash2 class="size-4" aria-hidden="true" /> Hapus</UiButton>
            </template>
        </PageHeader>
    </div>

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-12">
        <aside class="flex flex-col gap-6 xl:col-span-4">
            <section class="panel flex flex-col gap-5 p-5 lg:p-6">
                <h2 class="font-display text-[15px] font-semibold text-ink">Informasi kontak</h2>
                <dl class="flex flex-col gap-4">
                    <div class="flex items-start gap-3">
                        <span class="flex size-8 shrink-0 items-center justify-center rounded-[7px] border border-line bg-inset text-muted"><Mail class="size-4" aria-hidden="true" /></span>
                        <div class="min-w-0">
                            <dt class="font-mono text-[10px] tracking-wide text-muted uppercase">Email</dt>
                            <dd class="mt-0.5 truncate text-[13px] text-ink">{{ customer.email || 'Belum diisi' }}</dd>
                        </div>
                    </div>
                    <div class="flex items-start gap-3">
                        <span class="flex size-8 shrink-0 items-center justify-center rounded-[7px] border border-line bg-inset text-muted"><Phone class="size-4" aria-hidden="true" /></span>
                        <div class="min-w-0">
                            <dt class="font-mono text-[10px] tracking-wide text-muted uppercase">Telepon</dt>
                            <dd class="mt-0.5 font-mono text-[13px] text-ink">{{ customer.phone || 'Belum diisi' }}</dd>
                        </div>
                    </div>
                    <div class="flex items-start gap-3">
                        <span class="flex size-8 shrink-0 items-center justify-center rounded-[7px] border border-line bg-inset text-muted"><AtSign class="size-4" aria-hidden="true" /></span>
                        <div class="min-w-0">
                            <dt class="font-mono text-[10px] tracking-wide text-muted uppercase">Discord</dt>
                            <dd class="mt-0.5 font-mono text-[13px] text-ink">{{ customer.discord_username || 'Belum diisi' }}</dd>
                        </div>
                    </div>
                    <div class="flex items-start gap-3">
                        <span class="flex size-8 shrink-0 items-center justify-center rounded-[7px] border border-line bg-inset text-muted"><StickyNote class="size-4" aria-hidden="true" /></span>
                        <div class="min-w-0">
                            <dt class="font-mono text-[10px] tracking-wide text-muted uppercase">Sumber</dt>
                            <dd class="mt-0.5"><StatusBadge kind="source" :value="customer.source" /></dd>
                        </div>
                    </div>
                    <div v-if="customer.discord_id" class="flex items-start gap-3">
                        <span class="flex size-8 shrink-0 items-center justify-center rounded-[7px] border border-line bg-inset text-muted"><AtSign class="size-4" aria-hidden="true" /></span>
                        <div class="min-w-0">
                            <dt class="font-mono text-[10px] tracking-wide text-muted uppercase">Discord ID</dt>
                            <dd class="mt-0.5 font-mono text-[13px] text-ink">{{ customer.discord_id }}</dd>
                        </div>
                    </div>
                </dl>
            </section>

            <section class="panel flex flex-col gap-3 p-5 lg:p-6">
                <h2 class="flex items-center gap-2 font-display text-[15px] font-semibold text-ink">
                    <StickyNote class="size-4 text-muted" aria-hidden="true" /> Catatan internal
                </h2>
                <p v-if="customer.notes" class="rounded-control border border-line bg-inset px-4 py-3 text-[13px] leading-6 whitespace-pre-line text-muted">{{ customer.notes }}</p>
                <p v-else class="text-[12px] text-muted">Belum ada catatan untuk pelanggan ini.</p>
            </section>
        </aside>

        <section class="flex flex-col gap-6 xl:col-span-8">
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                <article class="panel flex flex-col gap-3 p-5">
                    <span class="flex size-8 items-center justify-center rounded-[7px] border border-violet/20 bg-violet/10 text-violet"><ReceiptText class="size-4" aria-hidden="true" /></span>
                    <div>
                        <p class="text-[12px] text-muted">Total pesanan</p>
                        <p class="mt-1 font-display text-[24px] leading-7 font-semibold text-ink tabular-nums">{{ formatNumber(stats.ordersCount) }}</p>
                    </div>
                </article>
                <article class="panel flex flex-col gap-3 p-5">
                    <span class="flex size-8 items-center justify-center rounded-[7px] border border-lime/20 bg-lime/10 text-lime"><Wallet class="size-4" aria-hidden="true" /></span>
                    <div>
                        <p class="text-[12px] text-muted">Total pembayaran terverifikasi</p>
                        <p class="mt-1 font-display text-[22px] leading-7 font-semibold text-lime tabular-nums">{{ formatCurrency(stats.paidTotal) }}</p>
                    </div>
                </article>
                <article class="panel flex flex-col gap-3 p-5">
                    <span class="flex size-8 items-center justify-center rounded-[7px] border border-info/20 bg-info/10 text-info"><LifeBuoy class="size-4" aria-hidden="true" /></span>
                    <div>
                        <p class="text-[12px] text-muted">Tiket dukungan</p>
                        <p class="mt-1 font-display text-[24px] leading-7 font-semibold text-ink tabular-nums">{{ formatNumber(stats.ticketsCount) }}</p>
                    </div>
                </article>
            </div>

            <section class="panel overflow-hidden">
                <header class="flex flex-wrap items-center justify-between gap-3 border-b border-line px-4 pt-3 sm:px-5">
                    <nav class="flex items-center gap-1" role="tablist" aria-label="Riwayat pelanggan">
                        <button
                            v-for="tab in tabs"
                            :key="tab.key"
                            type="button"
                            role="tab"
                            :aria-selected="activeTab === tab.key"
                            class="relative flex cursor-pointer items-center gap-2 px-3 py-3 text-[13px] font-medium transition-colors"
                            :class="activeTab === tab.key ? 'text-lime' : 'text-muted hover:text-ink'"
                            @click="activeTab = tab.key"
                        >
                            <component :is="tab.icon" class="size-4" aria-hidden="true" />
                            {{ tab.label }}
                            <span class="rounded-[4px] border border-line bg-inset px-1.5 font-mono text-[10px] text-muted">{{ tab.count }}</span>
                            <span v-if="activeTab === tab.key" class="absolute inset-x-2 -bottom-px h-0.5 rounded-full bg-lime" aria-hidden="true"></span>
                        </button>
                    </nav>
                </header>

                <div v-if="activeTab === 'orders'">
                    <div v-if="orders.length" class="overflow-x-auto">
                        <table class="w-full min-w-[620px] border-collapse text-left">
                            <thead>
                                <tr>
                                    <th class="table-head">No. Pesanan</th>
                                    <th class="table-head">Item</th>
                                    <th class="table-head">Total</th>
                                    <th class="table-head">Status</th>
                                    <th class="table-head">Pembayaran</th>
                                    <th class="table-head">Tanggal</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-line">
                                <tr v-for="order in orders" :key="order.id" class="transition-colors hover:bg-panel-2/50">
                                    <td class="table-cell"><Link :href="`/orders/${order.id}`" class="font-mono text-[12px] text-lime hover:underline hover:underline-offset-4">{{ order.order_number }}</Link></td>
                                    <td class="table-cell text-[12px] text-muted">{{ order.items_count }} item</td>
                                    <td class="table-cell font-mono text-[12px] whitespace-nowrap text-ink tabular-nums">{{ formatCurrency(order.total) }}</td>
                                    <td class="table-cell"><StatusBadge kind="order" :value="order.status" /></td>
                                    <td class="table-cell"><StatusBadge kind="payment" :value="order.payment_status" /></td>
                                    <td class="table-cell text-[12px] whitespace-nowrap text-muted">{{ formatDate(order.created_at) }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <UiEmptyState v-else title="Belum ada pesanan" description="Pesanan pelanggan ini akan muncul di sini setelah dibuat.">
                        <template #action>
                            <UiButton size="sm" :href="`/orders/create?customer_id=${customer.id}`"><Plus class="size-3.5" aria-hidden="true" /> Buat pesanan</UiButton>
                        </template>
                    </UiEmptyState>
                </div>

                <div v-else-if="activeTab === 'transactions'">
                    <div v-if="transactions.length" class="overflow-x-auto">
                        <table class="w-full min-w-[620px] border-collapse text-left">
                            <thead>
                                <tr>
                                    <th class="table-head">Referensi</th>
                                    <th class="table-head">Pesanan</th>
                                    <th class="table-head">Metode</th>
                                    <th class="table-head">Jumlah</th>
                                    <th class="table-head">Status</th>
                                    <th class="table-head">Tanggal</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-line">
                                <tr v-for="transaction in transactions" :key="transaction.id" class="transition-colors hover:bg-panel-2/50">
                                    <td class="table-cell"><Link :href="`/transactions/${transaction.id}`" class="font-mono text-[12px] text-lime hover:underline hover:underline-offset-4">{{ transaction.reference }}</Link></td>
                                    <td class="table-cell font-mono text-[12px] text-muted">{{ transaction.order_number ?? '—' }}</td>
                                    <td class="table-cell text-[12px] text-muted">{{ paymentMethodLabels[transaction.method] ?? transaction.method }}</td>
                                    <td class="table-cell font-mono text-[12px] whitespace-nowrap text-ink tabular-nums">{{ formatCurrency(transaction.amount) }}</td>
                                    <td class="table-cell"><StatusBadge kind="payment" :value="transaction.status" /></td>
                                    <td class="table-cell text-[12px] whitespace-nowrap text-muted">{{ formatDate(transaction.created_at) }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <UiEmptyState v-else title="Belum ada transaksi" description="Transaksi pembayaran pelanggan akan tercatat di sini." />
                </div>

                <div v-else>
                    <ul v-if="tickets.length" class="divide-y divide-line">
                        <li v-for="ticket in tickets" :key="ticket.id" class="flex flex-wrap items-center justify-between gap-3 px-5 py-3.5 transition-colors hover:bg-panel-2/50">
                            <div class="min-w-0">
                                <Link :href="`/tickets/${ticket.id}`" class="block truncate text-[13px] font-medium text-ink hover:text-lime">{{ ticket.subject }}</Link>
                                <p class="mt-0.5 font-mono text-[11px] text-muted">{{ ticket.ticket_number }} · {{ formatDateTime(ticket.created_at) }}</p>
                            </div>
                            <div class="flex items-center gap-2">
                                <StatusBadge kind="priority" :value="ticket.priority" />
                                <StatusBadge kind="ticket" :value="ticket.status" />
                            </div>
                        </li>
                    </ul>
                    <UiEmptyState v-else title="Belum ada tiket" description="Tiket dukungan pelanggan ini akan tampil di sini.">
                        <template #action>
                            <UiButton size="sm" :href="`/tickets/create?customer_id=${customer.id}`"><Plus class="size-3.5" aria-hidden="true" /> Buat tiket</UiButton>
                        </template>
                    </UiEmptyState>
                </div>
            </section>
        </section>
    </div>

    <ConfirmDialog
        :open="deleteOpen"
        title="Hapus pelanggan?"
        :message="`Data pelanggan “${customer.name}” akan dihapus permanen. Tindakan ini ditolak jika pelanggan masih memiliki pesanan atau tiket.`"
        confirm-label="Hapus pelanggan"
        confirm-variant="danger"
        :loading="deleting"
        @update:open="deleteOpen = $event"
        @confirm="destroy"
    />
</template>
