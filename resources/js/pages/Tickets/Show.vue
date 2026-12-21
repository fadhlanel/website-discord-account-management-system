<script setup lang="ts">
import { computed, ref } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { ArrowLeft, CheckCheck, Clock, LifeBuoy, Send, Trash2, UserRound } from '@lucide/vue';
import PageHeader from '@/components/layout/PageHeader.vue';
import ConfirmDialog from '@/components/ui/ConfirmDialog.vue';
import StatusBadge from '@/components/ui/StatusBadge.vue';
import UiButton from '@/components/ui/UiButton.vue';
import UiEmptyState from '@/components/ui/UiEmptyState.vue';
import UiField from '@/components/ui/UiField.vue';
import UiSelect from '@/components/ui/UiSelect.vue';
import UiTextarea from '@/components/ui/UiTextarea.vue';
import { formatDateTime, formatRelative, initials } from '@/lib/format';
import type { TicketPriority, TicketStatus } from '@/types';

interface TicketMessage {
    id: number;
    author: string;
    is_customer: boolean;
    body: string;
    created_at: string | null;
}

const props = defineProps<{
    ticket: {
        id: number;
        ticket_number: string;
        subject: string;
        description: string;
        status: TicketStatus;
        priority: TicketPriority;
        assigned_to: number | null;
        created_at: string | null;
        updated_at: string | null;
        customer: { id: number; name: string; email: string };
        order: { id: number; order_number: string } | null;
        assignee: { id: number; name: string } | null;
        messages: TicketMessage[];
    };
    admins: { id: number; name: string }[];
    timeline: { id: number; user: string; action: string; description: string; created_at: string | null }[];
}>();

const manageForm = useForm({
    status: props.ticket.status as TicketStatus,
    priority: props.ticket.priority as TicketPriority,
    assigned_to: (props.ticket.assigned_to ?? null) as number | string | null,
});

const replyForm = useForm({
    body: '',
    is_customer: false,
});

const deleteOpen = ref(false);
const deleting = ref(false);

const statusOptions = [
    { value: 'open', label: 'Open — belum ditangani' },
    { value: 'in_progress', label: 'In Progress — sedang ditangani' },
    { value: 'resolved', label: 'Resolved — masalah selesai' },
    { value: 'closed', label: 'Closed — tiket ditutup' },
];
const priorityOptions = [
    { value: 'low', label: 'Low' },
    { value: 'medium', label: 'Medium' },
    { value: 'high', label: 'High' },
];
const assigneeOptions = computed(() => props.admins.map((admin) => ({ value: admin.id, label: admin.name })));

const hasManageChanges = computed(
    () =>
        manageForm.status !== props.ticket.status ||
        manageForm.priority !== props.ticket.priority ||
        Number(manageForm.assigned_to ?? 0) !== Number(props.ticket.assigned_to ?? 0),
);

const timelineDots: Record<string, string> = {
    'ticket.created': 'bg-info',
    'ticket.updated': 'bg-warning',
    'ticket.replied': 'bg-lime',
    'ticket.deleted': 'bg-danger',
};

function dotClass(action: string): string {
    return timelineDots[action] ?? 'bg-line-strong';
}

function submitManage(): void {
    manageForm
        .transform((data) => ({
            status: data.status,
            priority: data.priority,
            assigned_to: data.assigned_to || null,
        }))
        .patch(`/tickets/${props.ticket.id}`, {
            preserveScroll: true,
            onSuccess: () => manageForm.clearErrors(),
        });
}

function submitReply(): void {
    replyForm
        .transform((data) => ({
            body: data.body,
            is_customer: data.is_customer,
        }))
        .post(`/tickets/${props.ticket.id}/messages`, {
            preserveScroll: true,
            onSuccess: () => {
                replyForm.reset('body', 'is_customer');
                manageForm.status = props.ticket.status;
                manageForm.priority = props.ticket.priority;
                manageForm.assigned_to = props.ticket.assigned_to ?? null;
            },
        });
}

function focusReply(): void {
    document.getElementById('reply-body')?.focus();
    document.getElementById('reply-body')?.scrollIntoView({ behavior: 'smooth', block: 'center' });
}

function destroy(): void {
    router.delete(`/tickets/${props.ticket.id}`, {
        onStart: () => (deleting.value = true),
        onFinish: () => {
            deleting.value = false;
            deleteOpen.value = false;
        },
    });
}
</script>

<template>
    <Head :title="ticket.ticket_number" />

    <div>
        <Link href="/tickets" class="mb-4 inline-flex items-center gap-1.5 text-[12px] font-medium text-muted transition-colors hover:text-ink">
            <ArrowLeft class="size-3.5" aria-hidden="true" /> Kembali ke tiket
        </Link>
        <PageHeader :title="ticket.subject" :description="`${ticket.ticket_number} · Dibuat ${formatDateTime(ticket.created_at)} oleh ${ticket.customer.name}`">
            <template #actions>
                <UiButton v-if="ticket.status !== 'resolved' && ticket.status !== 'closed'" variant="secondary" @click="focusReply"><Send class="size-4" aria-hidden="true" /> Balas tiket</UiButton>
                <UiButton variant="danger" @click="deleteOpen = true"><Trash2 class="size-4" aria-hidden="true" /> Hapus</UiButton>
            </template>
        </PageHeader>
    </div>

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-12">
        <section class="panel flex flex-col overflow-hidden xl:col-span-8">
            <header class="flex flex-wrap items-center justify-between gap-3 border-b border-line px-5 py-4">
                <div class="flex items-center gap-2">
                    <StatusBadge kind="ticket" :value="ticket.status" />
                    <StatusBadge kind="priority" :value="ticket.priority" />
                </div>
                <p class="font-mono text-[11px] text-muted">{{ ticket.messages.length }} pesan · terakhir diperbarui {{ formatRelative(ticket.updated_at) }}</p>
            </header>

            <div class="flex max-h-[560px] flex-1 flex-col gap-5 overflow-y-auto bg-inset/60 px-5 py-5">
                <div v-for="message in ticket.messages" :key="message.id" class="flex items-start gap-3" :class="message.is_customer ? '' : 'flex-row-reverse'">
                    <span
                        class="flex size-8 shrink-0 items-center justify-center rounded-[7px] border font-mono text-[10px] font-medium"
                        :class="message.is_customer ? 'border-violet/25 bg-violet/10 text-violet' : 'border-lime/25 bg-lime/10 text-lime'"
                        aria-hidden="true"
                    >
                        {{ initials(message.author.replace(' (Pelanggan)', '')) || 'A' }}
                    </span>
                    <div class="flex max-w-[82%] flex-col gap-1.5" :class="message.is_customer ? 'items-start' : 'items-end'">
                        <div class="flex flex-wrap items-baseline gap-x-2 gap-y-0.5" :class="message.is_customer ? '' : 'flex-row-reverse'">
                            <span class="text-[12px] font-medium text-ink">{{ message.author }}</span>
                            <span class="font-mono text-[10px] text-muted" :title="formatDateTime(message.created_at)">{{ formatRelative(message.created_at) }}</span>
                        </div>
                        <div
                            class="rounded-panel border px-4 py-3 text-[13px] leading-6 whitespace-pre-line text-ink"
                            :class="message.is_customer ? 'rounded-tl-[4px] border-line bg-panel' : 'rounded-tr-[4px] border-lime/20 bg-lime/[0.06]'"
                        >
                            {{ message.body }}
                        </div>
                    </div>
                </div>
            </div>

            <footer class="border-t border-line bg-panel px-5 py-4">
                <form class="flex flex-col gap-3" novalidate @submit.prevent="submitReply">
                    <UiField label="Balasan" for-id="reply-body" :error="replyForm.errors.body" required>
                        <UiTextarea id="reply-body" v-model="replyForm.body" :rows="4" placeholder="Tulis balasan untuk pelanggan..." required />
                    </UiField>
                    <p v-if="replyForm.errors.is_customer" class="text-[12px] text-danger" role="alert">{{ replyForm.errors.is_customer }}</p>
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <label class="inline-flex cursor-pointer items-center gap-2 text-[12px] text-muted select-none">
                            <input v-model="replyForm.is_customer" type="checkbox" class="size-4 rounded-[4px] border-line bg-inset accent-lime" />
                            Catat sebagai pesan pelanggan (bukan balasan admin)
                        </label>
                        <UiButton type="submit" :loading="replyForm.processing" :disabled="replyForm.body.trim() === ''">
                            <Send class="size-4" aria-hidden="true" /> Kirim balasan
                        </UiButton>
                    </div>
                </form>
            </footer>
        </section>

        <aside class="flex flex-col gap-6 xl:col-span-4">
            <section class="panel flex flex-col gap-5 p-5">
                <div>
                    <h2 class="font-display text-[15px] font-semibold text-ink">Kelola tiket</h2>
                    <p class="mt-1 text-[12px] text-muted">Perbarui status, prioritas, dan penanggung jawab.</p>
                </div>

                <form class="flex flex-col gap-4" novalidate @submit.prevent="submitManage">
                    <UiField label="Status" for-id="manage-status" :error="manageForm.errors.status">
                        <UiSelect id="manage-status" v-model="manageForm.status" :options="statusOptions" />
                    </UiField>
                    <UiField label="Prioritas" for-id="manage-priority" :error="manageForm.errors.priority">
                        <UiSelect id="manage-priority" v-model="manageForm.priority" :options="priorityOptions" />
                    </UiField>
                    <UiField label="Ditugaskan ke" for-id="manage-assignee" :error="manageForm.errors.assigned_to">
                        <UiSelect id="manage-assignee" v-model="manageForm.assigned_to" :options="assigneeOptions" placeholder="Belum ditugaskan" />
                    </UiField>
                    <UiButton type="submit" :loading="manageForm.processing" :disabled="!hasManageChanges">
                        <CheckCheck class="size-4" aria-hidden="true" /> Simpan perubahan
                    </UiButton>
                </form>

                <p v-if="ticket.status === 'resolved' || ticket.status === 'closed'" class="flex items-start gap-2 rounded-control border border-line bg-inset px-3.5 py-2.5 text-[12px] leading-5 text-muted">
                    <Clock class="mt-0.5 size-3.5 shrink-0" aria-hidden="true" />
                    Tiket sudah {{ ticket.status === 'resolved' ? 'diselesaikan' : 'ditutup' }}. Balasan baru tetap dapat dikirim bila pelanggan kembali menghubungi.
                </p>
            </section>

            <section class="panel flex flex-col gap-4 p-5">
                <h2 class="font-display text-[15px] font-semibold text-ink">Pelanggan & pesanan</h2>
                <div class="flex items-center gap-3">
                    <span class="flex size-9 items-center justify-center rounded-[7px] border border-violet/20 bg-violet/10 text-violet"><UserRound class="size-4" aria-hidden="true" /></span>
                    <div class="min-w-0">
                        <Link :href="`/customers/${ticket.customer.id}`" class="block truncate text-[13px] font-medium text-ink hover:text-lime">{{ ticket.customer.name }}</Link>
                        <p class="truncate text-[12px] text-muted">{{ ticket.customer.email }}</p>
                    </div>
                </div>
                <div v-if="ticket.order" class="border-t border-line pt-4">
                    <p class="font-mono text-[10px] tracking-wide text-muted uppercase">Pesanan terkait</p>
                    <Link :href="`/orders/${ticket.order.id}`" class="mt-1.5 inline-flex items-center gap-1.5 font-mono text-[12px] font-medium text-lime hover:underline hover:underline-offset-4">
                        <LifeBuoy class="size-3.5" aria-hidden="true" /> {{ ticket.order.order_number }}
                    </Link>
                </div>
                <div v-else class="border-t border-line pt-4 text-[12px] text-muted">Tidak terkait dengan pesanan tertentu.</div>
            </section>

            <section class="panel flex flex-col">
                <header class="border-b border-line px-5 py-4">
                    <h2 class="font-display text-[15px] font-semibold text-ink">Riwayat tiket</h2>
                </header>
                <ol v-if="timeline.length" class="relative ml-6 flex flex-col gap-4 border-l border-line py-5 pr-5 pl-5">
                    <li v-for="item in timeline" :key="item.id" class="relative">
                        <span class="absolute top-1.5 -left-[25px] size-2.5 rounded-full border-2 border-panel" :class="dotClass(item.action)" aria-hidden="true"></span>
                        <p class="text-[12px] leading-5 text-ink">{{ item.description }}</p>
                        <p class="mt-0.5 font-mono text-[10px] text-muted">{{ item.user }} · <span :title="formatDateTime(item.created_at)">{{ formatRelative(item.created_at) }}</span></p>
                    </li>
                </ol>
                <UiEmptyState v-else title="Belum ada riwayat" description="Aktivitas tiket akan tercatat di sini." />
            </section>
        </aside>
    </div>

    <ConfirmDialog
        :open="deleteOpen"
        title="Hapus tiket?"
        :message="`Tiket ${ticket.ticket_number} beserta seluruh percakapan dan riwayatnya akan dihapus permanen.`"
        confirm-label="Hapus tiket"
        confirm-variant="danger"
        :loading="deleting"
        @update:open="deleteOpen = $event"
        @confirm="destroy"
    />
</template>
