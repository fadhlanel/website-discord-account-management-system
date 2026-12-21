<script setup lang="ts">
import { computed, ref } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import {
    Ban,
    CircleDollarSign,
    Clock,
    CreditCard,
    Mail,
    Pencil,
    Phone,
    Plus,
    RefreshCcw,
    ShieldCheck,
    Trash2,
    Undo2,
    UserRound,
} from '@lucide/vue';
import PageHeader from '@/components/layout/PageHeader.vue';
import ConfirmDialog from '@/components/ui/ConfirmDialog.vue';
import StatusBadge from '@/components/ui/StatusBadge.vue';
import UiBadge from '@/components/ui/UiBadge.vue';
import UiButton from '@/components/ui/UiButton.vue';
import UiEmptyState from '@/components/ui/UiEmptyState.vue';
import UiField from '@/components/ui/UiField.vue';
import UiInput from '@/components/ui/UiInput.vue';
import UiModal from '@/components/ui/UiModal.vue';
import UiSelect from '@/components/ui/UiSelect.vue';
import UiTextarea from '@/components/ui/UiTextarea.vue';
import { useToast } from '@/composables/useToast';
import { formatCurrency, formatDate, formatDateTime, formatRelative, paymentMethodLabels, paymentMethods } from '@/lib/format';
import type { OrderStatus, PaymentStatus, TransactionStatus } from '@/types';

interface OrderTransaction {
    id: number;
    reference: string;
    amount: number;
    method: string;
    status: TransactionStatus;
    provider_reference: string | null;
    notes: string | null;
    verified_by: string | null;
    verified_at: string | null;
    paid_at: string | null;
    created_at: string | null;
}

const props = defineProps<{
    order: {
        id: number;
        order_number: string;
        status: OrderStatus;
        payment_status: PaymentStatus;
        subtotal: number;
        total: number;
        notes: string | null;
        created_at: string | null;
        completed_at: string | null;
        customer: {
            id: number;
            name: string;
            email: string;
            phone: string | null;
            discord_username: string | null;
        };
        items: {
            id: number;
            account_id: number | null;
            account_username: string;
            account_type: string | null;
            unit_price: number;
            line_total: number;
        }[];
        transactions: OrderTransaction[];
    };
    paidTotal: number;
    remainingBalance: number;
    availableStatuses: { value: OrderStatus; label: string }[];
    canEditItems: boolean;
    timeline: { id: number; user: string; action: string; description: string; metadata: Record<string, unknown> | null; created_at: string | null }[];
}>();

const toast = useToast();

const statusForm = useForm({ status: '' });
const paymentForm = useForm({
    amount: props.remainingBalance > 0 ? props.remainingBalance : props.order.total,
    method: 'bank_transfer',
    provider_reference: '',
    notes: '',
});
const refundForm = useForm({ reason: '' });

const paymentModalOpen = ref(false);
const refundTarget = ref<OrderTransaction | null>(null);
const deleteOpen = ref(false);
const verifyingId = ref<number | null>(null);
const processingAction = ref(false);

const statusOptions = computed(() => props.availableStatuses.map((item) => ({ value: item.value, label: item.label })));
const methodOptions = paymentMethods.map((method) => ({ value: method.value, label: method.label }));

const paymentDisabled = computed(
    () => props.order.status === 'cancelled' || props.order.payment_status === 'paid' || props.remainingBalance <= 0,
);

const paymentProgress = computed(() => {
    if (props.order.total <= 0) return 0;

    return Math.min(100, Math.round((props.paidTotal / props.order.total) * 100));
});

const timelineDots: Record<string, string> = {
    'order.created': 'bg-violet',
    'order.updated': 'bg-info',
    'order.status_updated': 'bg-warning',
    'payment.recorded': 'bg-warning',
    'payment.verified': 'bg-lime',
    'payment.refunded': 'bg-danger',
};

function dotClass(action: string): string {
    return timelineDots[action] ?? 'bg-line-strong';
}

function actionLabel(action: string): string {
    const labels: Record<string, string> = {
        'order.created': 'Pesanan dibuat',
        'order.updated': 'Pesanan diperbarui',
        'order.status_updated': 'Status pesanan berubah',
        'payment.recorded': 'Pembayaran dicatat',
        'payment.verified': 'Pembayaran diverifikasi',
        'payment.refunded': 'Pembayaran direfund',
    };

    return labels[action] ?? action;
}

function firstError(errors: Record<string, string | string[] | undefined>): string {
    const value = Object.values(errors)[0];

    return Array.isArray(value) ? (value[0] ?? 'Terjadi kesalahan.') : (value ?? 'Terjadi kesalahan.');
}

function submitStatus(): void {
    if (!statusForm.status) return;

    statusForm.patch(`/orders/${props.order.id}/status`, {
        preserveScroll: true,
        onSuccess: () => {
            statusForm.reset('status');
            statusForm.clearErrors();
            toast.success('Status pesanan diperbarui.');
        },
        onError: (errors) => toast.error(firstError(errors)),
    });
}

function openPaymentModal(): void {
    paymentForm.amount = props.remainingBalance > 0 ? props.remainingBalance : props.order.total;
    paymentForm.method = 'bank_transfer';
    paymentForm.provider_reference = '';
    paymentForm.notes = '';
    paymentForm.clearErrors();
    paymentModalOpen.value = true;
}

function submitPayment(): void {
    paymentForm.post(`/orders/${props.order.id}/payments`, {
        preserveScroll: true,
        onSuccess: () => {
            paymentModalOpen.value = false;
            paymentForm.reset();
            toast.success('Pembayaran manual dicatat dan menunggu verifikasi.');
        },
    });
}

function verifyTransaction(transaction: OrderTransaction): void {
    verifyingId.value = transaction.id;

    router.post(
        `/transactions/${transaction.id}/verify`,
        {},
        {
            preserveScroll: true,
            onSuccess: () => toast.success(`Pembayaran ${transaction.reference} berhasil diverifikasi.`),
            onError: (errors) => toast.error(firstError(errors)),
            onFinish: () => (verifyingId.value = null),
        },
    );
}

function openRefund(transaction: OrderTransaction): void {
    refundForm.reason = '';
    refundForm.clearErrors();
    refundTarget.value = transaction;
}

function submitRefund(): void {
    if (!refundTarget.value) return;

    refundForm.post(`/transactions/${refundTarget.value.id}/refund`, {
        preserveScroll: true,
        onSuccess: () => {
            refundTarget.value = null;
            refundForm.reset();
            toast.success('Pembayaran ditandai sebagai refund.');
        },
    });
}

function deleteOrder(): void {
    router.delete(`/orders/${props.order.id}`, {
        onStart: () => (processingAction.value = true),
        onSuccess: () => toast.success('Pesanan dihapus.'),
        onError: (errors) => toast.error(firstError(errors)),
        onFinish: () => {
            processingAction.value = false;
            deleteOpen.value = false;
        },
    });
}
</script>

<template>
    <Head :title="order.order_number" />

    <div>
        <Link href="/orders" class="mb-4 inline-flex items-center gap-1.5 text-[12px] font-medium text-muted transition-colors hover:text-ink">
            <span aria-hidden="true">←</span> Kembali ke pesanan
        </Link>
        <PageHeader :title="order.order_number" :description="`Dibuat ${formatDateTime(order.created_at)} untuk ${order.customer.name}`">
            <template #actions>
                <UiButton variant="secondary" :href="`/orders/${order.id}/edit`"><Pencil class="size-4" aria-hidden="true" /> Edit</UiButton>
                <UiButton v-if="canEditItems" variant="danger" @click="deleteOpen = true"><Trash2 class="size-4" aria-hidden="true" /> Hapus</UiButton>
                <UiButton :disabled="paymentDisabled" @click="openPaymentModal"><Plus class="size-4" aria-hidden="true" /> Catat pembayaran</UiButton>
            </template>
        </PageHeader>
    </div>

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-12">
        <div class="flex flex-col gap-6 xl:col-span-8">
            <section class="panel overflow-hidden">
                <header class="flex flex-wrap items-center justify-between gap-3 border-b border-line px-5 py-4">
                    <div>
                        <h2 class="font-display text-[15px] font-semibold text-ink">Akun dalam pesanan</h2>
                        <p class="mt-1 text-[12px] text-muted">Snapshot username, tipe, dan harga akun saat pesanan dibuat.</p>
                    </div>
                    <UiBadge :variant="canEditItems ? 'lime' : 'neutral'">{{ canEditItems ? 'Item dapat diubah' : 'Item terkunci' }}</UiBadge>
                </header>

                <div class="overflow-x-auto">
                    <table class="w-full min-w-[560px] border-collapse text-left">
                        <thead>
                            <tr>
                                <th class="table-head">Akun</th>
                                <th class="table-head">Tipe</th>
                                <th class="table-head text-right">Harga</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            <tr v-for="item in order.items" :key="item.id">
                                <td class="table-cell">
                                    <Link v-if="item.account_id" :href="`/accounts/${item.account_id}`" class="text-[13px] font-medium text-ink hover:text-lime">{{ item.account_username }}</Link>
                                    <span v-else class="text-[13px] text-ink">{{ item.account_username }}</span>
                                </td>
                                <td class="table-cell text-[12px] text-muted">{{ item.account_type ?? '—' }}</td>
                                <td class="table-cell text-right font-mono text-[12px] text-ink tabular-nums">{{ formatCurrency(item.line_total) }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="flex flex-col gap-3 border-t border-line bg-inset px-5 py-4 sm:flex-row sm:items-start sm:justify-between">
                    <div class="max-w-md">
                        <p class="font-mono text-[10px] tracking-wide text-muted uppercase">Catatan pesanan</p>
                        <p v-if="order.notes" class="mt-1.5 text-[12px] leading-5 whitespace-pre-line text-muted">{{ order.notes }}</p>
                        <p v-else class="mt-1.5 text-[12px] text-muted">Tidak ada catatan.</p>
                    </div>
                    <dl class="flex w-full shrink-0 flex-col gap-2 text-[13px] sm:w-64">
                        <div class="flex items-center justify-between gap-4">
                            <dt class="text-muted">Subtotal</dt>
                            <dd class="font-mono text-ink tabular-nums">{{ formatCurrency(order.subtotal) }}</dd>
                        </div>
                        <div class="flex items-center justify-between gap-4 border-t border-line pt-2">
                            <dt class="font-medium text-ink">Total</dt>
                            <dd class="font-display text-[20px] leading-6 font-semibold text-lime tabular-nums">{{ formatCurrency(order.total) }}</dd>
                        </div>
                    </dl>
                </div>
            </section>

            <section class="panel overflow-hidden">
                <header class="flex flex-wrap items-center justify-between gap-3 border-b border-line px-5 py-4">
                    <div>
                        <h2 class="font-display text-[15px] font-semibold text-ink">Pembayaran</h2>
                        <p class="mt-1 text-[12px] text-muted">Verifikasi hanya dapat dilakukan setelah dana diterima. Status tidak pernah diambil dari sisi klien.</p>
                    </div>
                    <div class="text-right">
                        <p class="font-mono text-[11px] text-muted">Dibayar <span class="text-lime">{{ formatCurrency(paidTotal) }}</span> / {{ formatCurrency(order.total) }}</p>
                        <div class="mt-1.5 h-1 w-40 overflow-hidden rounded-full bg-inset" aria-hidden="true">
                            <div class="h-full rounded-full bg-lime transition-[width] duration-300" :style="{ width: `${paymentProgress}%` }"></div>
                        </div>
                    </div>
                </header>

                <div v-if="order.transactions.length" class="overflow-x-auto">
                    <table class="w-full min-w-[760px] border-collapse text-left">
                        <thead>
                            <tr>
                                <th class="table-head">Referensi</th>
                                <th class="table-head">Metode</th>
                                <th class="table-head text-right">Jumlah</th>
                                <th class="table-head">Status</th>
                                <th class="table-head">Diverifikasi</th>
                                <th class="table-head text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            <tr v-for="transaction in order.transactions" :key="transaction.id" class="transition-colors hover:bg-panel-2/50">
                                <td class="table-cell">
                                    <Link :href="`/transactions/${transaction.id}`" class="font-mono text-[12px] font-medium text-lime hover:underline hover:underline-offset-4">{{ transaction.reference }}</Link>
                                    <p v-if="transaction.provider_reference" class="mt-0.5 font-mono text-[10px] text-muted">Ref: {{ transaction.provider_reference }}</p>
                                </td>
                                <td class="table-cell text-[12px] text-muted">{{ paymentMethodLabels[transaction.method] ?? transaction.method }}</td>
                                <td class="table-cell text-right font-mono text-[12px] whitespace-nowrap text-ink tabular-nums">{{ formatCurrency(transaction.amount) }}</td>
                                <td class="table-cell"><StatusBadge kind="payment" :value="transaction.status" /></td>
                                <td class="table-cell text-[11px] whitespace-nowrap text-muted">
                                    <template v-if="transaction.verified_by">{{ transaction.verified_by }}<br />{{ formatDateTime(transaction.verified_at) }}</template>
                                    <template v-else>—</template>
                                </td>
                                <td class="table-cell">
                                    <div class="flex items-center justify-end gap-1.5">
                                        <UiButton
                                            v-if="transaction.status === 'processing'"
                                            size="sm"
                                            :loading="verifyingId === transaction.id"
                                            @click="verifyTransaction(transaction)"
                                        >
                                            <ShieldCheck class="size-3.5" aria-hidden="true" /> Verifikasi
                                        </UiButton>
                                        <UiButton v-if="transaction.status === 'paid'" variant="secondary" size="sm" @click="openRefund(transaction)">
                                            <Undo2 class="size-3.5" aria-hidden="true" /> Refund
                                        </UiButton>
                                        <span v-if="transaction.status === 'refunded'" class="text-[11px] text-muted">Selesai</span>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <UiEmptyState v-else title="Belum ada transaksi" description="Catat pembayaran manual saat pelanggan mengirim dana.">
                    <template #action>
                        <UiButton size="sm" :disabled="paymentDisabled" @click="openPaymentModal"><Plus class="size-3.5" aria-hidden="true" /> Catat pembayaran</UiButton>
                    </template>
                </UiEmptyState>
            </section>

            <section class="panel flex flex-col">
                <header class="border-b border-line px-5 py-4">
                    <h2 class="font-display text-[15px] font-semibold text-ink">Riwayat pesanan</h2>
                    <p class="mt-1 text-[12px] text-muted">Jejak audit perubahan status dan pembayaran pada pesanan ini.</p>
                </header>
                <ol v-if="timeline.length" class="relative ml-6 flex flex-col gap-5 border-l border-line py-5 pr-5 pl-5">
                    <li v-for="item in timeline" :key="item.id" class="relative">
                        <span class="absolute top-1.5 -left-[25px] size-2.5 rounded-full border-2 border-panel" :class="dotClass(item.action)" aria-hidden="true"></span>
                        <p class="text-[13px] leading-5 text-ink">
                            <span class="font-medium">{{ actionLabel(item.action) }}</span>
                            <span class="text-muted"> · {{ item.user }}</span>
                        </p>
                        <p class="mt-0.5 text-[12px] leading-5 text-muted">{{ item.description }}</p>
                        <p class="mt-1 font-mono text-[10px] text-muted/80" :title="formatDateTime(item.created_at)">{{ formatRelative(item.created_at) }}</p>
                    </li>
                </ol>
                <UiEmptyState v-else title="Belum ada riwayat" description="Aktivitas pada pesanan ini akan tercatat otomatis." />
            </section>
        </div>

        <aside class="flex flex-col gap-6 xl:col-span-4">
            <section class="panel flex flex-col gap-4 p-5">
                <div class="flex items-center justify-between gap-3">
                    <h2 class="font-display text-[15px] font-semibold text-ink">Status pesanan</h2>
                    <UiBadge variant="lime">#{{ order.id }}</UiBadge>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <StatusBadge kind="order" :value="order.status" />
                    <StatusBadge kind="payment" :value="order.payment_status" />
                </div>

                <div v-if="availableStatuses.length" class="flex flex-col gap-2.5 border-t border-line pt-4">
                    <UiField label="Ubah status ke" for-id="status" :error="statusForm.errors.status" hint="Transisi mengikuti alur: Pending → Processing → Completed, atau dibatalkan sebelum dibayar.">
                        <UiSelect id="status" v-model="statusForm.status" :options="statusOptions" placeholder="Pilih status baru" />
                    </UiField>
                    <UiButton type="button" variant="secondary" :loading="statusForm.processing" :disabled="!statusForm.status" @click="submitStatus">
                        <RefreshCcw class="size-3.5" aria-hidden="true" /> Perbarui status
                    </UiButton>
                </div>
                <p v-else class="rounded-control border border-line bg-inset px-3.5 py-3 text-[12px] leading-5 text-muted">
                    {{ order.status === 'cancelled' || order.status === 'completed' ? 'Pesanan ini sudah berada di status akhir. Tidak ada transisi lanjutan yang tersedia.' : 'Tidak ada transisi status yang tersedia saat ini.' }}
                </p>

                <div v-if="order.payment_status === 'refunded'" class="flex items-start gap-2.5 rounded-control border border-violet/25 bg-violet/10 px-3.5 py-3 text-[12px] leading-5 text-violet">
                    <Undo2 class="mt-0.5 size-3.5 shrink-0" aria-hidden="true" />
                    Pembayaran telah direfund. Pesanan hanya dapat dibatalkan setelah tidak ada lagi pembayaran aktif.
                </div>
                <div v-if="order.completed_at" class="flex items-center gap-2 text-[12px] text-muted">
                    <Clock class="size-3.5" aria-hidden="true" /> Selesai pada {{ formatDateTime(order.completed_at) }}
                </div>
            </section>

            <section class="panel flex flex-col gap-4 p-5">
                <div class="flex items-center justify-between gap-3">
                    <h2 class="font-display text-[15px] font-semibold text-ink">Pelanggan</h2>
                    <Link :href="`/customers/${order.customer.id}`" class="text-[12px] font-medium text-lime hover:underline hover:underline-offset-4">Lihat profil</Link>
                </div>
                <div class="flex items-center gap-3">
                    <span class="flex size-10 shrink-0 items-center justify-center rounded-[8px] border border-violet/20 bg-violet/10 text-violet">
                        <UserRound class="size-5" aria-hidden="true" />
                    </span>
                    <div class="min-w-0">
                        <Link :href="`/customers/${order.customer.id}`" class="block truncate text-[13px] font-medium text-ink hover:text-lime">{{ order.customer.name }}</Link>
                        <p v-if="order.customer.discord_username" class="font-mono text-[11px] text-muted">@{{ order.customer.discord_username }}</p>
                    </div>
                </div>
                <dl class="flex flex-col gap-2.5 border-t border-line pt-4 text-[12px]">
                    <div class="flex items-center gap-2.5">
                        <Mail class="size-3.5 shrink-0 text-muted" aria-hidden="true" />
                        <dt class="sr-only">Email</dt>
                        <dd class="truncate text-ink">{{ order.customer.email }}</dd>
                    </div>
                    <div class="flex items-center gap-2.5">
                        <Phone class="size-3.5 shrink-0 text-muted" aria-hidden="true" />
                        <dt class="sr-only">Telepon</dt>
                        <dd class="font-mono text-ink">{{ order.customer.phone || '—' }}</dd>
                    </div>
                </dl>
            </section>

            <section class="panel flex flex-col gap-3 p-5">
                <h2 class="font-display text-[15px] font-semibold text-ink">Ringkasan pembayaran</h2>
                <dl class="flex flex-col gap-2.5 text-[12px]">
                    <div class="flex items-center justify-between gap-3">
                        <dt class="flex items-center gap-2 text-muted"><CircleDollarSign class="size-3.5" aria-hidden="true" /> Total tagihan</dt>
                        <dd class="font-mono text-ink tabular-nums">{{ formatCurrency(order.total) }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-3">
                        <dt class="flex items-center gap-2 text-muted"><CreditCard class="size-3.5" aria-hidden="true" /> Terverifikasi</dt>
                        <dd class="font-mono text-lime tabular-nums">{{ formatCurrency(paidTotal) }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-3 border-t border-line pt-2.5">
                        <dt class="flex items-center gap-2 font-medium text-ink"><Ban class="size-3.5" aria-hidden="true" /> Sisa tagihan</dt>
                        <dd class="font-mono font-medium tabular-nums" :class="remainingBalance > 0 ? 'text-warning' : 'text-success'">{{ formatCurrency(remainingBalance) }}</dd>
                    </div>
                </dl>
            </section>
        </aside>
    </div>

    <UiModal
        :open="paymentModalOpen"
        title="Catat pembayaran manual"
        description="Pembayaran akan berstatus Processing sampai Anda memverifikasinya dari tabel pembayaran."
        size="md"
        @update:open="paymentModalOpen = $event"
    >
        <form id="payment-form" class="flex flex-col gap-4" novalidate @submit.prevent="submitPayment">
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <UiField label="Jumlah diterima (IDR)" for-id="payment-amount" :error="paymentForm.errors.amount" required>
                    <UiInput id="payment-amount" v-model="paymentForm.amount" type="number" min="1" step="500" inputmode="numeric" required />
                </UiField>
                <UiField label="Metode pembayaran" for-id="payment-method" :error="paymentForm.errors.method" required>
                    <UiSelect id="payment-method" v-model="paymentForm.method" :options="methodOptions" required />
                </UiField>
            </div>
            <UiField label="Referensi dari penyedia" for-id="payment-provider-reference" :error="paymentForm.errors.provider_reference" hint="Opsional. Nomor transaksi bank, QRIS, atau e-wallet.">
                <UiInput id="payment-provider-reference" v-model="paymentForm.provider_reference" placeholder="Contoh: TRX-882910" />
            </UiField>
            <UiField label="Catatan" for-id="payment-notes" :error="paymentForm.errors.notes" hint="Opsional. Nama pengirim, bank asal, atau detail lain.">
                <UiTextarea id="payment-notes" v-model="paymentForm.notes" :rows="3" placeholder="Contoh: Transfer BCA a.n. Bagas" />
            </UiField>
            <p class="rounded-control border border-line bg-inset px-3.5 py-2.5 text-[12px] leading-5 text-muted">
                Sisa tagihan saat ini <span class="font-mono text-ink">{{ formatCurrency(remainingBalance) }}</span>. Jangan mencatat pembayaran sebelum dana benar-benar diterima.
            </p>
        </form>
        <template #footer>
            <UiButton variant="secondary" :disabled="paymentForm.processing" @click="paymentModalOpen = false">Batal</UiButton>
            <UiButton type="submit" form="payment-form" :loading="paymentForm.processing"><Plus class="size-4" aria-hidden="true" /> Catat pembayaran</UiButton>
        </template>
    </UiModal>

    <UiModal
        :open="refundTarget !== null"
        title="Refund pembayaran"
        :description="`Transaksi ${refundTarget?.reference ?? ''} sebesar ${formatCurrency(refundTarget?.amount ?? 0)} akan ditandai sebagai Refunded.`"
        size="sm"
        @update:open="(value) => { if (!value) refundTarget = null; }"
    >
        <form id="refund-form" class="flex flex-col gap-4" novalidate @submit.prevent="submitRefund">
            <UiField label="Alasan refund" for-id="refund-reason" :error="refundForm.errors.reason" hint="Opsional. Akan dicatat pada catatan transaksi dan log aktivitas.">
                <UiTextarea id="refund-reason" v-model="refundForm.reason" :rows="3" placeholder="Contoh: Pesanan dibatalkan oleh pelanggan" />
            </UiField>
            <p class="text-[12px] leading-5 text-warning">Pastikan dana sudah dikembalikan ke pelanggan sebelum menandai refund. Tindakan ini memengaruhi status pembayaran pesanan.</p>
        </form>
        <template #footer>
            <UiButton variant="secondary" :disabled="refundForm.processing" @click="refundTarget = null">Batal</UiButton>
            <UiButton type="submit" form="refund-form" variant="danger" :loading="refundForm.processing"><Undo2 class="size-4" aria-hidden="true" /> Tandai refund</UiButton>
        </template>
    </UiModal>

    <ConfirmDialog
        :open="deleteOpen"
        title="Hapus pesanan?"
        :message="`Pesanan ${order.order_number} beserta item dan transaksinya akan dihapus permanen. Hanya pesanan Pending dan belum dibayar yang dapat dihapus.`"
        confirm-label="Hapus pesanan"
        confirm-variant="danger"
        :loading="processingAction"
        @update:open="deleteOpen = $event"
        @confirm="deleteOrder"
    />
</template>
