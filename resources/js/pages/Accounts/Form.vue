<script setup lang="ts">
import { computed } from 'vue';
import { useForm } from '@inertiajs/vue3';
import UiButton from '@/components/ui/UiButton.vue';
import UiField from '@/components/ui/UiField.vue';
import UiInput from '@/components/ui/UiInput.vue';
import UiTextarea from '@/components/ui/UiTextarea.vue';
import type { AccountItem } from '@/types';

const props = defineProps<{
    mode: 'create' | 'edit';
    account?: AccountItem;
}>();

const form = useForm({
    discord_username: props.account?.discord_username ?? '',
    email: props.account?.email ?? '',
    email_password: '',
    discord_password: '',
    account_type: props.account?.account_type ?? 'Basic',
    account_created_at: props.account?.account_created_at ?? '',
    price: (props.account?.price ?? 0) as number | string,
    notes: props.account?.notes ?? '',
});

const passwordHint = computed(() =>
    props.mode === 'edit' ? 'Biarkan kosong untuk mempertahankan kredensial yang tersimpan.' : 'Tersimpan terenkripsi dan hanya terlihat lewat tombol tampilkan kredensial.',
);

function submit(): void {
    if (props.mode === 'edit' && props.account) {
        form.put(`/accounts/${props.account.id}`, { preserveScroll: true });
        return;
    }

    form.post('/accounts', { preserveScroll: true });
}
</script>

<template>
    <form class="flex flex-col gap-6" novalidate @submit.prevent="submit">
        <section class="panel flex flex-col gap-5 p-5 lg:p-6">
            <header>
                <h2 class="font-display text-[15px] font-semibold text-ink">Detail akun Discord</h2>
                <p class="mt-1 text-[12px] text-muted">Informasi yang dilihat admin saat mengelola stok dan yang dikirim bot ke pembeli.</p>
            </header>

            <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
                <UiField label="Username Discord" for-id="discord_username" :error="form.errors.discord_username" required>
                    <UiInput id="discord_username" v-model="form.discord_username" placeholder="Contoh: guilduser_01" autocomplete="off" required />
                </UiField>

                <UiField label="Tipe akun" for-id="account_type" :error="form.errors.account_type" hint="Contoh: Basic, Aged, Verified, Nitro, Full Access." required>
                    <UiInput id="account_type" v-model="form.account_type" placeholder="Basic" autocomplete="off" required />
                </UiField>

                <UiField label="Email (Gmail)" for-id="email" :error="form.errors.email" hint="Gmail yang tertaut ke akun Discord.">
                    <UiInput id="email" v-model="form.email" type="email" placeholder="nama@gmail.com" autocomplete="off" />
                </UiField>

                <UiField label="Tanggal akun dibuat" for-id="account_created_at" :error="form.errors.account_created_at" hint="Dipakai untuk menghitung umur akun.">
                    <UiInput id="account_created_at" v-model="form.account_created_at" type="date" />
                </UiField>

                <UiField label="Password Gmail" for-id="email_password" :error="form.errors.email_password" :hint="passwordHint">
                    <UiInput id="email_password" v-model="form.email_password" class="font-mono text-[12px]" autocomplete="new-password" :placeholder="mode === 'edit' ? 'Kosongkan jika tidak berubah' : 'Password email'" />
                </UiField>

                <UiField label="Password Discord" for-id="discord_password" :error="form.errors.discord_password" :hint="passwordHint">
                    <UiInput id="discord_password" v-model="form.discord_password" class="font-mono text-[12px]" autocomplete="new-password" :placeholder="mode === 'edit' ? 'Kosongkan jika tidak berubah' : 'Password Discord'" />
                </UiField>

                <UiField label="Harga jual (IDR)" for-id="price" :error="form.errors.price" hint="Masukkan angka tanpa titik atau simbol. Contoh: 50000" required>
                    <UiInput id="price" v-model="form.price" type="number" min="0" step="5000" inputmode="numeric" placeholder="0" required />
                </UiField>
            </div>

            <UiField label="Catatan" for-id="notes" :error="form.errors.notes" hint="Opsional. Kondisi akun, kelengkapan profil, atau info penting lain.">
                <UiTextarea id="notes" v-model="form.notes" :rows="4" placeholder="Tuliskan catatan internal akun..." />
            </UiField>
        </section>

        <div class="flex flex-wrap items-center justify-end gap-2">
            <UiButton variant="secondary" :href="mode === 'edit' ? `/accounts/${account?.id}` : '/accounts'">Batal</UiButton>
            <UiButton type="submit" :loading="form.processing">{{ mode === 'edit' ? 'Simpan perubahan' : 'Tambah akun' }}</UiButton>
        </div>
    </form>
</template>
