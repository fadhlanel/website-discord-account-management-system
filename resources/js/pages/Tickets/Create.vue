<script setup lang="ts">
import { computed, watch } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ArrowLeft, LifeBuoy } from '@lucide/vue';
import PageHeader from '@/components/layout/PageHeader.vue';
import UiButton from '@/components/ui/UiButton.vue';
import UiField from '@/components/ui/UiField.vue';
import UiInput from '@/components/ui/UiInput.vue';
import UiSelect from '@/components/ui/UiSelect.vue';
import UiTextarea from '@/components/ui/UiTextarea.vue';
import type { CustomerOption, TicketPriority } from '@/types';

const props = defineProps<{
    customers: CustomerOption[];
    orders: { id: number; order_number: string; customer_id: number }[];
    admins: { id: number; name: string }[];
    selectedCustomer: number | null;
}>();

const form = useForm({
    customer_id: (props.selectedCustomer ?? null) as number | string | null,
    order_id: null as number | string | null,
    assigned_to: null as number | string | null,
    subject: '',
    description: '',
    priority: 'medium' as TicketPriority,
});

const customerOptions = computed(() => props.customers.map((customer) => ({ value: customer.id, label: `${customer.name}${customer.email ? ` — ${customer.email}` : ''}` })));

const customerOrders = computed(() => {
    if (!form.customer_id) return [];

    return props.orders.filter((order) => order.customer_id === Number(form.customer_id));
});

const orderOptions = computed(() => customerOrders.value.map((order) => ({ value: order.id, label: order.order_number })));
const assigneeOptions = computed(() => props.admins.map((admin) => ({ value: admin.id, label: admin.name })));
const priorityOptions = [
    { value: 'high', label: 'High — butuh respons cepat' },
    { value: 'medium', label: 'Medium — normal' },
    { value: 'low', label: 'Low — dapat menunggu' },
];

watch(
    () => form.customer_id,
    () => {
        if (form.order_id && !customerOrders.value.some((order) => order.id === Number(form.order_id))) {
            form.order_id = null;
        }
    },
);

function submit(): void {
    form
        .transform((data) => ({
            customer_id: data.customer_id,
            order_id: data.order_id || null,
            assigned_to: data.assigned_to || null,
            subject: data.subject,
            description: data.description,
            priority: data.priority,
        }))
        .post('/tickets', { preserveScroll: true });
}
</script>

<template>
    <Head title="Buat tiket" />

    <div>
        <Link href="/tickets" class="mb-4 inline-flex items-center gap-1.5 text-[12px] font-medium text-muted transition-colors hover:text-ink">
            <ArrowLeft class="size-3.5" aria-hidden="true" /> Kembali ke tiket
        </Link>
        <PageHeader title="Buat tiket dukungan" description="Catat permintaan atau kendala pelanggan. Pesan pertama pelanggan akan dibuat dari deskripsi tiket." />
    </div>

    <form class="flex flex-col gap-6" novalidate @submit.prevent="submit">
        <div class="grid grid-cols-1 gap-6 xl:grid-cols-12">
            <section class="panel flex flex-col gap-5 p-5 lg:p-6 xl:col-span-8">
                <header>
                    <h2 class="font-display text-[15px] font-semibold text-ink">Detail tiket</h2>
                    <p class="mt-1 text-[12px] text-muted">Subjek singkat memudahkan pencarian; deskripsi menjelaskan kronologi dan ekspektasi pelanggan.</p>
                </header>

                <UiField label="Subjek" for-id="subject" :error="form.errors.subject" required>
                    <UiInput id="subject" v-model="form.subject" placeholder="Contoh: Bot moderasi error saat member baru join" required autofocus />
                </UiField>

                <UiField label="Deskripsi" for-id="description" :error="form.errors.description" hint="Sertakan langkah reproduksi, waktu kejadian, atau nomor pesanan terkait bila ada." required>
                    <UiTextarea id="description" v-model="form.description" :rows="7" placeholder="Jelaskan kendala atau permintaan pelanggan..." required />
                </UiField>

                <div class="grid grid-cols-1 gap-5 md:grid-cols-3">
                    <UiField label="Pelanggan" for-id="customer_id" :error="form.errors.customer_id" required>
                        <UiSelect id="customer_id" v-model="form.customer_id" :options="customerOptions" placeholder="Pilih pelanggan" required />
                    </UiField>

                    <UiField label="Pesanan terkait" for-id="order_id" :error="form.errors.order_id" hint="Opsional. Hanya pesanan milik pelanggan terpilih.">
                        <UiSelect id="order_id" v-model="form.order_id" :options="orderOptions" :placeholder="form.customer_id ? 'Tidak terkait pesanan' : 'Pilih pelanggan dulu'" :disabled="!form.customer_id || orderOptions.length === 0" />
                    </UiField>

                    <UiField label="Prioritas" for-id="priority" :error="form.errors.priority" required>
                        <UiSelect id="priority" v-model="form.priority" :options="priorityOptions" required />
                    </UiField>
                </div>

                <UiField label="Tugaskan ke" for-id="assigned_to" :error="form.errors.assigned_to" hint="Opsional. Dapat diubah kapan saja dari halaman tiket.">
                    <UiSelect id="assigned_to" v-model="form.assigned_to" :options="assigneeOptions" placeholder="Belum ditugaskan" />
                </UiField>

                <p v-if="customers.length === 0" class="rounded-control border border-warning/25 bg-warning/10 px-3.5 py-2.5 text-[12px] text-warning">
                    Belum ada pelanggan terdaftar. <Link href="/customers/create" class="underline underline-offset-4">Tambahkan pelanggan</Link> terlebih dahulu.
                </p>
            </section>

            <aside class="flex flex-col gap-4 xl:col-span-4">
                <section class="panel flex flex-col gap-4 p-5">
                    <span class="flex size-9 items-center justify-center rounded-[8px] border border-info/20 bg-info/10 text-info"><LifeBuoy class="size-4" aria-hidden="true" /></span>
                    <h2 class="font-display text-[15px] font-semibold text-ink">Cara kerja tiket</h2>
                    <ul class="flex flex-col gap-2.5 text-[12px] leading-5 text-muted">
                        <li class="flex gap-2"><span class="font-mono text-lime">01</span> Nomor tiket dibuat otomatis dengan format TKT-YYYYMMDD-XXXXX.</li>
                        <li class="flex gap-2"><span class="font-mono text-lime">02</span> Tiket baru berstatus Open dan tampil di antrean dukungan.</li>
                        <li class="flex gap-2"><span class="font-mono text-lime">03</span> Balasan admin pertama mengubah status menjadi In Progress secara otomatis.</li>
                        <li class="flex gap-2"><span class="font-mono text-lime">04</span> Setujui tiket menjadi Resolved atau Closed setelah masalah selesai.</li>
                    </ul>
                </section>

                <UiButton type="submit" size="lg" :loading="form.processing" :disabled="customers.length === 0">Buat tiket</UiButton>
                <UiButton variant="secondary" href="/tickets">Batal</UiButton>
            </aside>
        </div>
    </form>
</template>
