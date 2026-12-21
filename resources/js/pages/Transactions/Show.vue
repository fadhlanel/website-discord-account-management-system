<script setup lang="ts">
import { computed, ref } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { ShieldCheck, Undo2 } from '@lucide/vue';
import PageHeader from '@/components/layout/PageHeader.vue';
import StatusBadge from '@/components/ui/StatusBadge.vue';
import UiBadge from '@/components/ui/UiBadge.vue';
import UiButton from '@/components/ui/UiButton.vue';
import UiEmptyState from '@/components/ui/UiEmptyState.vue';
import UiField from '@/components/ui/UiField.vue';
import UiModal from '@/components/ui/UiModal.vue';
import UiTextarea from '@/components/ui/UiTextarea.vue';
import { useToast } from '@/composables/useToast';
import { formatCurrency, formatDateTime, formatRelative, paymentMethodLabels } from '@/lib/format';
import type { PaymentStatus, TransactionStatus } from '@/types';

const props = defineProps<{
    transaction: {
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
        order: {
            id: number;
            order_number: string;
            total: number;
            payment_status: PaymentStatus;
            customer: { id: number; name: string; email: string };
        };
    };
    timeline: { id: number; user: string; action: string; description: string; created_at: string | null }[];
}>();

const toast = useToast();
const refundForm = useForm({ reason: '' });
const refundOpen = ref(false);
const verifying = ref(false);

const canVerify = computed(() => props.transaction.status === 'processing');
const canRefund = computed(() => props.transaction.status === 'paid');

const timelineDots: Record<string, string> = {
    'payment.recorded': 'bg-warning',
    'payment.verified': 'bg-lime',
    'payment.refunded': 'bg-danger',
};

function dotClass(action: string): string {
    return timelineDots[action] ?? 'bg-line-strong';
}

function firstError(errors: Record<string, string | undefined>): string {
    return Object.values(errors)[0] ?? 'Terjadi kesalahan.';
}

function verify(): void {
    verifying.value = true;

    router.post(
        `/transactions/${props.transaction.id}/verify`,
        {},
        {
            preserveScroll: true,
            onSuccess: () => toast.success('Pembayaran berhasil diverifikasi.'),
            onError: (errors) => toast.error(firstError(errors as Record<string, string>)),
            onFinish: () => (verifying.value = false),
        },
    );
}

function submitRefund(): void {
    refundForm.post(`/transactions/${props.transaction.id}/refund`, {
        preserveScroll: true,
        onSuccess: () => {
            refundOpen.value = false;
            refundForm.reset();
            toast.success('Pembayaran ditandai sebagai refund.');
        },
    });
}
</script>

<template>
    <Head :title="transaction.reference" />

    <div>
        <Link href="/transactions" class="mb-4 inline-flex items-center gap-1.5 text-[12px] font-medium text-muted transition-colors hover:text-ink">
            <span aria-hidden="true">←</span> Kembali ke transaksi
        </Link>
        <PageHeader :title="transaction.reference" :description="`Dibuat ${formatDateTime(transaction.created_at)} · ${paymentMethodLabels[transaction.method] ?? transaction.method}`">
            <template #actions>
                <UiButton v-if="canVerify" :loading="verifying" @click="verify"><ShieldCheck class="size-4" aria-hidden="true" /> Verifikasi pembayaran</UiButton>
                <UiButton v-if="canRefund" variant="danger" @click="refundOpen = true"><Undo2 class="size-4" aria-hidden="true" /> Refund</UiButton>
            </template>
        </PageHeader>
    </div>

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-12">
        <div class="flex flex-col gap-6 xl:col-span-8">
            <section class="panel flex flex-col gap-5 p-5 lg:p-6">
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <p class="text-[12px] text-muted">Jumlah transaksi</p>
                        <p class="mt-1 font-display text-[32px] leading-10 font-semibold tracking-[-0.02em] text-ink tabular-nums">{{ formatCurrency(transaction.amount) }}</p>
                    </div>
                    <StatusBadge kind="payment" :value="transaction.status" />
                </div>

                <dl class="grid grid-cols-1 gap-px overflow-hidden rounded-control border border-line bg-line sm:grid-cols-2">
                    <div class="bg-inset px-4 py-3">
                        <dt class="font-mono text-[10px] tracking-wide text-muted uppercase">Metode</dt>
                        <dd class="mt-1 text-[13px] text-ink">{{ paymentMethodLabels[transaction.method] ?? transaction.method }}</dd>
                    </div>
                    <div class="bg-inset px-4 py-3">
                        <dt class="font-mono text-[10px] tracking-wide text-muted uppercase">Referensi penyedia</dt>
                        <dd class="mt-1 font-mono text-[12px] text-ink">{{ transaction.provider_reference || '—' }}</dd>
                    </div>
                    <div class="bg-inset px-4 py-3">
                        <dt class="font-mono text-[10px] tracking-wide text-muted uppercase">Diverifikasi oleh</dt>
                        <dd class="mt-1 text-[13px] text-ink">{{ transaction.verified_by || 'Belum diverifikasi' }}</dd>
                    </div>
                    <div class="bg-inset px-4 py-3">
                        <dt class="font-mono text-[10px] tracking-wide text-muted uppercase">Waktu verifikasi</dt>
                        <dd class="mt-1 text-[13px] text-ink">{{ formatDateTime(transaction.verified_at) }}</dd>
                    </div>
                    <div class="bg-inset px-4 py-3">
                        <dt class="font-mono text-[10px] tracking-wide text-muted uppercase">Dibayar pada</dt>
                        <dd class="mt-1 text-[13px] text-ink">{{ formatDateTime(transaction.paid_at) }}</dd>
                    </div>
                    <div class="bg-inset px-4 py-3">
                        <dt class="font-mono text-[10px] tracking-wide text-muted uppercase">Dibuat pada</dt>
                        <dd class="mt-1 text-[13px] text-ink">{{ formatDateTime(transaction.created_at) }}</dd>
                    </div>
                </dl>

                <div>
                    <h2 class="font-display text-[15px] font-semibold text-ink">Catatan</h2>
                    <p v-if="transaction.notes" class="mt-2 rounded-control border border-line bg-inset px-4 py-3 text-[13px] leading-6 whitespace-pre-line text-muted">{{ transaction.notes }}</p>
                    <p v-else class="mt-1.5 text-[12px] text-muted">Tidak ada catatan pada transaksi ini.</p>
                </div>

                <div v-if="transaction.status === 'processing'" class="flex items-start gap-2.5 rounded-control border border-line bg-inset px-4 py-3 text-[12px] leading-5 text-muted">
                    <ShieldCheck class="mt-0.5 size-4 shrink-0 text-lime" aria-hidden="true" />
                    Transaksi sedang diproses dan menunggu verifikasi. Verifikasi hanya setelah dana benar-benar diterima di rekening atau dompet bisnis Anda.
                </div>
            </section>

            <section class="panel flex flex-col">
                <header class="border-b border-line px-5 py-4">
                    <h2 class="font-display text-[15px] font-semibold text-ink">Riwayat transaksi</h2>
                    <p class="mt-1 text-[12px] text-muted">Jejak audit tindakan pada transaksi ini.</p>
                </header>
                <ol v-if="timeline.length" class="relative ml-6 flex flex-col gap-5 border-l border-line py-5 pr-5 pl-5">
                    <li v-for="item in timeline" :key="item.id" class="relative">
                        <span class="absolute top-1.5 -left-[25px] size-2.5 rounded-full border-2 border-panel" :class="dotClass(item.action)" aria-hidden="true"></span>
                        <p class="text-[13px] leading-5 text-ink">{{ item.description }}</p>
                        <p class="mt-1 font-mono text-[10px] text-muted">{{ item.user }} · <span :title="formatDateTime(item.created_at)">{{ formatRelative(item.created_at) }}</span></p>
                    </li>
                </ol>
                <UiEmptyState v-else title="Belum ada riwayat" description="Aktivitas transaksi akan muncul di sini setelah diverifikasi atau direfund." />
            </section>
        </div>

        <aside class="flex flex-col gap-6 xl:col-span-4">
            <section class="panel flex flex-col gap-4 p-5">
                <h2 class="font-display text-[15px] font-semibold text-ink">Pesanan terkait</h2>
                <Link :href="`/orders/${transaction.order.id}`" class="flex items-center justify-between gap-3 rounded-control border border-line bg-inset px-4 py-3 transition-colors hover:border-line-strong">
                    <span class="font-mono text-[13px] font-medium text-lime">{{ transaction.order.order_number }}</span>
                    <span class="text-[12px] text-muted">Lihat pesanan →</span>
                </Link>
                <dl class="flex flex-col gap-2.5 text-[12px]">
                    <div class="flex items-center justify-between gap-3">
                        <dt class="text-muted">Total pesanan</dt>
                        <dd class="font-mono text-ink tabular-nums">{{ formatCurrency(transaction.order.total) }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-3">
                        <dt class="text-muted">Status pembayaran pesanan</dt>
                        <dd><StatusBadge kind="payment" :value="transaction.order.payment_status" /></dd>
                    </div>
                </dl>
            </section>

            <section class="panel flex flex-col gap-4 p-5">
                <h2 class="font-display text-[15px] font-semibold text-ink">Pelanggan</h2>
                <div>
                    <Link :href="`/customers/${transaction.order.customer.id}`" class="text-[13px] font-medium text-ink hover:text-lime">{{ transaction.order.customer.name }}</Link>
                    <p class="mt-0.5 truncate text-[12px] text-muted">{{ transaction.order.customer.email }}</p>
                </div>
                <UiBadge variant="neutral">Pembayaran manual · tidak ada status dari klien</UiBadge>
            </section>
        </aside>
    </div>

    <UiModal
        :open="refundOpen"
        title="Refund pembayaran"
        :description="`Transaksi ${transaction.reference} sebesar ${formatCurrency(transaction.amount)} akan ditandai Refunded dan tidak dapat dikembalikan ke status Paid.`"
        size="sm"
        @update:open="refundOpen = $event"
    >
        <form id="tx-refund-form" class="flex flex-col gap-4" novalidate @submit.prevent="submitRefund">
            <UiField label="Alasan refund" for-id="tx-refund-reason" :error="refundForm.errors.reason" hint="Opsional. Dicatat pada catatan transaksi dan log aktivitas.">
                <UiTextarea id="tx-refund-reason" v-model="refundForm.reason" :rows="3" placeholder="Contoh: Pesanan dibatalkan, dana dikembalikan penuh" />
            </UiField>
            <p class="text-[12px] leading-5 text-warning">Pastikan dana sudah dikembalikan ke pelanggan sebelum melanjutkan.</p>
        </form>
        <template #footer>
            <UiButton variant="secondary" :disabled="refundForm.processing" @click="refundOpen = false">Batal</UiButton>
            <UiButton type="submit" form="tx-refund-form" variant="danger" :loading="refundForm.processing"><Undo2 class="size-4" aria-hidden="true" /> Tandai refund</UiButton>
        </template>
    </UiModal>
</template>
