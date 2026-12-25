<script setup lang="ts">
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import { useForm } from '@inertiajs/vue3';
import { ImagePlus, X } from '@lucide/vue';
import UiButton from '@/components/ui/UiButton.vue';
import UiField from '@/components/ui/UiField.vue';
import UiInput from '@/components/ui/UiInput.vue';
import UiSelect from '@/components/ui/UiSelect.vue';
import UiTextarea from '@/components/ui/UiTextarea.vue';
import UiToggle from '@/components/ui/UiToggle.vue';
import type { AccountCategory, AccountItem } from '@/types';

const props = defineProps<{
    mode: 'create' | 'edit';
    category?: AccountCategory;
    account?: AccountItem;
}>();

const category = computed<AccountCategory>(() => props.category ?? props.account?.category ?? 'discord');
const isFreeFire = computed(() => category.value === 'free_fire');

const form = useForm({
    category: category.value,
    discord_username: props.account?.discord_username ?? '',
    email: props.account?.email ?? '',
    email_password: '',
    discord_password: '',
    bind_status: props.account?.bind_status ?? 'inactive',
    bind_mode: props.account?.bind_mode ?? 'sepaket',
    bind_email: props.account?.bind_email ?? '',
    bind_email_password: '',
    account_type: props.account?.account_type ?? (isFreeFire.value ? 'Free Fire' : 'Basic'),
    account_created_at: props.account?.account_created_at ?? '',
    price: (props.account?.price ?? 0) as number | string,
    notes: props.account?.notes ?? '',
    screenshots: [] as File[],
});

const bindActive = computed({
    get: () => form.bind_status === 'active',
    set: (value: boolean) => {
        form.bind_status = value ? 'active' : 'inactive';
    },
});

const bindModeOptions = [
    { value: 'sepaket', label: 'Sepaket (email bind sama dengan email login)' },
    { value: 'tidak_sepaket', label: 'Tidak sepaket (email bind berbeda)' },
];

const previewUrls = ref<string[]>([]);

function refreshPreviews(): void {
    previewUrls.value.forEach((url) => URL.revokeObjectURL(url));
    previewUrls.value = form.screenshots.map((file) => URL.createObjectURL(file));
}

watch(() => form.screenshots, refreshPreviews, { deep: true });
onBeforeUnmount(() => previewUrls.value.forEach((url) => URL.revokeObjectURL(url)));

function onScreenshotsChange(event: Event): void {
    const input = event.target as HTMLInputElement;
    const selected = Array.from(input.files ?? []);
    form.screenshots = [...form.screenshots, ...selected].slice(0, 12);
    input.value = '';
}

function removeScreenshot(index: number): void {
    form.screenshots = form.screenshots.filter((_, i) => i !== index);
}

const passwordHint = computed(() =>
    props.mode === 'edit' ? 'Biarkan kosong untuk mempertahankan kredensial yang tersimpan.' : 'Tersimpan terenkripsi dan hanya terlihat lewat tombol tampilkan kredensial.',
);

function submit(): void {
    form.category = category.value;
    form.transform((data) => ({
        ...data,
        bind_mode: isFreeFire.value && data.bind_status === 'active' ? data.bind_mode : null,
        bind_email: isFreeFire.value && data.bind_status === 'active' && data.bind_mode === 'tidak_sepaket' ? data.bind_email : null,
        bind_email_password: isFreeFire.value && data.bind_status === 'active' ? data.bind_email_password : null,
    }));

    if (props.mode === 'edit' && props.account) {
        form.put(`/accounts/${props.account.id}`, { preserveScroll: true, forceFormData: true });
        return;
    }

    form.post('/accounts', { preserveScroll: true, forceFormData: true });
}
</script>

<template>
    <form class="flex flex-col gap-6" novalidate @submit.prevent="submit">
        <section class="panel flex flex-col gap-5 p-5 lg:p-6">
            <header>
                <h2 class="font-display text-[15px] font-semibold text-ink">
                    {{ isFreeFire ? 'Detail akun Free Fire' : 'Detail akun Discord' }}
                </h2>
                <p class="mt-1 text-[12px] text-muted">
                    {{ isFreeFire
                        ? 'Informasi akun Free Fire, status bind, dan spesifikasi akun yang dilihat admin.'
                        : 'Informasi yang dilihat admin saat mengelola stok dan yang dikirim bot ke pembeli.' }}
                </p>
            </header>

            <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
                <template v-if="isFreeFire">
                    <UiField label="Email login" for-id="email" :error="form.errors.email" hint="Email yang dipakai untuk login akun Free Fire." required>
                        <UiInput id="email" v-model="form.email" type="email" placeholder="nama@gmail.com" autocomplete="off" required />
                    </UiField>

                    <UiField label="Password email login" for-id="email_password" :error="form.errors.email_password" :hint="passwordHint" :required="mode === 'create'">
                        <UiInput id="email_password" v-model="form.email_password" class="font-mono text-[12px]" autocomplete="new-password" :placeholder="mode === 'edit' ? 'Kosongkan jika tidak berubah' : 'Password email'" />
                    </UiField>

                    <div class="md:col-span-2">
                        <UiToggle v-model="bindActive" label="Akun sudah bind" description="Aktifkan jika akun Free Fire sudah terikat ke email bind." />
                    </div>

                    <template v-if="bindActive">
                        <UiField label="Status bind" for-id="bind_mode" :error="form.errors.bind_mode" required>
                            <UiSelect id="bind_mode" v-model="form.bind_mode" :options="bindModeOptions" />
                        </UiField>

                        <UiField v-if="form.bind_mode === 'sepaket'" label="Email bind" for-id="bind_email_sepaket" hint="Otomatis memakai email login.">
                            <UiInput id="bind_email_sepaket" :model-value="form.email" disabled />
                        </UiField>

                        <UiField v-else label="Email bind" for-id="bind_email" :error="form.errors.bind_email" hint="Email yang tertaut ke akun Free Fire." required>
                            <UiInput id="bind_email" v-model="form.bind_email" type="email" placeholder="bind@gmail.com" autocomplete="off" required />
                        </UiField>

                        <UiField label="Password email bind" for-id="bind_email_password" :error="form.errors.bind_email_password" :hint="passwordHint" :required="mode === 'create'">
                            <UiInput id="bind_email_password" v-model="form.bind_email_password" class="font-mono text-[12px]" autocomplete="new-password" :placeholder="mode === 'edit' ? 'Kosongkan jika tidak berubah' : 'Password email bind'" />
                        </UiField>
                    </template>

                    <UiField label="Tipe akun" for-id="account_type" :error="form.errors.account_type" hint="Contoh: Free Fire, Full Access, Bundle." required>
                        <UiInput id="account_type" v-model="form.account_type" placeholder="Free Fire" autocomplete="off" required />
                    </UiField>

                    <UiField label="Tanggal akun dibuat" for-id="account_created_at" :error="form.errors.account_created_at" hint="Dipakai untuk menghitung umur akun.">
                        <UiInput id="account_created_at" v-model="form.account_created_at" type="date" />
                    </UiField>

                    <UiField label="Harga jual (IDR)" for-id="price" :error="form.errors.price" hint="Masukkan angka tanpa titik atau simbol. Contoh: 50000" required>
                        <UiInput id="price" v-model="form.price" type="number" min="0" step="5000" inputmode="numeric" placeholder="0" required />
                    </UiField>

                        <UiField label="Deskripsi akun" for-id="notes_ff" :error="form.errors.notes" hint="Opsional. Kondisi akun, kelengkapan skin, atau info penting lain.">
                        <UiTextarea id="notes_ff" v-model="form.notes" :rows="4" placeholder="Tuliskan deskripsi akun Free Fire..." />
                    </UiField>
                </template>

                <template v-else>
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
                </template>
            </div>

            <UiField v-if="!isFreeFire" label="Catatan" for-id="notes" :error="form.errors.notes" hint="Opsional. Kondisi akun, kelengkapan profil, atau info penting lain.">
                <UiTextarea id="notes" v-model="form.notes" :rows="4" placeholder="Tuliskan catatan internal akun..." />
            </UiField>

            <p v-if="form.progress" class="text-[12px] text-muted">Mengunggah gambar... {{ form.progress.percentage }}%</p>

            <div v-if="isFreeFire" class="flex flex-col gap-3">
                <div>
                    <p class="text-[12px] font-medium text-ink">Spesifikasi akun (screenshot)</p>
                    <p class="mt-0.5 text-[12px] text-muted">Opsional. Unggah hingga 12 gambar JPG/PNG/WEBP, maksimal 5 MB per gambar.</p>
                </div>
                <div v-if="previewUrls.length" class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4">
                    <div v-for="(url, index) in previewUrls" :key="url" class="group relative overflow-hidden rounded-control border border-line bg-inset">
                        <img :src="url" :alt="`Preview ${index + 1}`" class="aspect-video w-full object-cover" />
                        <button type="button" class="absolute top-1.5 right-1.5 inline-flex size-7 cursor-pointer items-center justify-center rounded-[6px] border border-line bg-canvas/80 text-muted backdrop-blur transition-colors hover:text-danger" aria-label="Hapus gambar" @click="removeScreenshot(index)">
                            <X class="size-3.5" aria-hidden="true" />
                        </button>
                    </div>
                </div>
                <label for="screenshots" class="inline-flex h-10 w-fit cursor-pointer items-center gap-2 rounded-control border border-line bg-panel-2 px-3 text-[12px] font-medium text-ink transition-colors hover:border-line-strong hover:bg-[#232b34]">
                    <ImagePlus class="size-4" aria-hidden="true" /> Pilih gambar
                    <input id="screenshots" type="file" accept="image/jpeg,image/png,image/webp" multiple class="sr-only" @change="onScreenshotsChange" />
                </label>
                <p v-if="form.errors.screenshots" class="text-[12px] leading-4 text-danger" role="alert">{{ form.errors.screenshots }}</p>
                <p v-for="(error, key) in form.errors" :key="key" class="text-[12px] leading-4 text-danger">
                    <template v-if="String(key).startsWith('screenshots.')">{{ error }}</template>
                </p>
            </div>
        </section>

        <div class="flex flex-wrap items-center justify-end gap-2">
            <UiButton variant="secondary" :href="mode === 'edit' ? `/accounts/${account?.id}` : '/accounts'">Batal</UiButton>
            <UiButton type="submit" :loading="form.processing">{{ mode === 'edit' ? 'Simpan perubahan' : 'Tambah akun' }}</UiButton>
        </div>
    </form>
</template>
