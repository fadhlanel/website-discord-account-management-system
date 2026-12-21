<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import UiButton from '@/components/ui/UiButton.vue';
import UiField from '@/components/ui/UiField.vue';
import UiInput from '@/components/ui/UiInput.vue';
import UiSelect from '@/components/ui/UiSelect.vue';
import UiTextarea from '@/components/ui/UiTextarea.vue';
import type { CustomerSource } from '@/types';

const props = defineProps<{
    mode: 'create' | 'edit';
    customer?: {
        id: number;
        name: string;
        email: string | null;
        phone: string | null;
        discord_id: string | null;
        discord_username: string | null;
        source: CustomerSource;
        notes: string | null;
    };
}>();

const form = useForm({
    name: props.customer?.name ?? '',
    email: props.customer?.email ?? '',
    phone: props.customer?.phone ?? '',
    discord_id: props.customer?.discord_id ?? '',
    discord_username: props.customer?.discord_username ?? '',
    source: props.customer?.source ?? 'manual',
    notes: props.customer?.notes ?? '',
});

function submit(): void {
    if (props.mode === 'edit' && props.customer) {
        form.put(`/customers/${props.customer.id}`, { preserveScroll: true });
        return;
    }

    form.post('/customers', { preserveScroll: true });
}
</script>

<template>
    <form class="flex flex-col gap-6" novalidate @submit.prevent="submit">
        <section class="panel flex flex-col gap-5 p-5 lg:p-6">
            <header>
                <h2 class="font-display text-[15px] font-semibold text-ink">Data pelanggan</h2>
                <p class="mt-1 text-[12px] text-muted">Informasi kontak untuk keperluan pesanan, transaksi, dan tiket dukungan.</p>
            </header>

            <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
                <UiField label="Nama lengkap" for-id="name" :error="form.errors.name" required>
                    <UiInput id="name" v-model="form.name" autocomplete="name" placeholder="Contoh: Bagas Prakoso" required autofocus />
                </UiField>

                <UiField label="Email" for-id="email" :error="form.errors.email" hint="Opsional untuk pelanggan Discord.">
                    <UiInput id="email" v-model="form.email" type="email" autocomplete="email" placeholder="nama@email.com" />
                </UiField>

                <UiField label="Nomor telepon" for-id="phone" :error="form.errors.phone" hint="Opsional. Format bebas, maksimal 32 karakter.">
                    <UiInput id="phone" v-model="form.phone" type="tel" autocomplete="tel" placeholder="08xxxxxxxxxx" />
                </UiField>

                <UiField label="Username Discord" for-id="discord_username" :error="form.errors.discord_username" hint="Opsional. Tanpa tanda @.">
                    <UiInput id="discord_username" v-model="form.discord_username" placeholder="username" autocomplete="off" />
                </UiField>

                <UiField label="Discord ID" for-id="discord_id" :error="form.errors.discord_id" hint="Opsional. ID numerik untuk pemetaan otomatis bot.">
                    <UiInput id="discord_id" v-model="form.discord_id" placeholder="1234567890" autocomplete="off" />
                </UiField>

                <UiField label="Sumber" for-id="source" :error="form.errors.source" required>
                    <UiSelect id="source" v-model="form.source" :options="[
                        { value: 'manual', label: 'Manual' },
                        { value: 'discord', label: 'Discord' },
                        { value: 'whatsapp', label: 'WhatsApp' },
                    ]" required />
                </UiField>
            </div>

            <UiField label="Catatan internal" for-id="notes" :error="form.errors.notes" hint="Hanya terlihat oleh administrator. Jangan simpan kata sandi atau data sensitif.">
                <UiTextarea id="notes" v-model="form.notes" :rows="4" placeholder="Preferensi komunikasi, kebutuhan khusus, atau konteks lain..." />
            </UiField>
        </section>

        <div class="flex flex-wrap items-center justify-end gap-2">
            <UiButton variant="secondary" :href="mode === 'edit' ? `/customers/${customer?.id}` : '/customers'">Batal</UiButton>
            <UiButton type="submit" :loading="form.processing">{{ mode === 'edit' ? 'Simpan perubahan' : 'Tambah pelanggan' }}</UiButton>
        </div>
    </form>
</template>
