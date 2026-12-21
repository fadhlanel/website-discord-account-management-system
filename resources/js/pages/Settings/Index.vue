<script setup lang="ts">
import { computed, ref } from 'vue';
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import { BellRing, Bot, Building2, Copy, Globe2, KeyRound, Save, Trash2 } from '@lucide/vue';
import PageHeader from '@/components/layout/PageHeader.vue';
import ConfirmDialog from '@/components/ui/ConfirmDialog.vue';
import UiButton from '@/components/ui/UiButton.vue';
import UiField from '@/components/ui/UiField.vue';
import UiInput from '@/components/ui/UiInput.vue';
import UiSelect from '@/components/ui/UiSelect.vue';
import UiTextarea from '@/components/ui/UiTextarea.vue';
import UiToggle from '@/components/ui/UiToggle.vue';
import { useToast } from '@/composables/useToast';
import { formatCurrency, formatDate, formatDateTime } from '@/lib/format';
import type { SharedPageProps } from '@/types';

const props = defineProps<{
    settings: Record<string, string>;
    bot: { configured: boolean; generated_at: string | null; api_base: string };
}>();

const page = usePage<SharedPageProps>();
const toast = useToast();
const botToken = computed(() => page.props.flash.bot_token ?? null);
const generatingToken = ref(false);
const revokingToken = ref(false);
const revokeOpen = ref(false);

function generateToken(): void {
    router.post('/settings/bot-token', {}, {
        preserveScroll: true,
        onStart: () => (generatingToken.value = true),
        onFinish: () => (generatingToken.value = false),
    });
}

function revokeToken(): void {
    router.delete('/settings/bot-token', {
        preserveScroll: true,
        onStart: () => (revokingToken.value = true),
        onFinish: () => {
            revokingToken.value = false;
            revokeOpen.value = false;
        },
    });
}

async function copyToken(): Promise<void> {
    if (!botToken.value) return;

    try {
        await navigator.clipboard.writeText(botToken.value);
        toast.success('Token bot disalin ke clipboard.');
    } catch {
        toast.error('Gagal menyalin ke clipboard.');
    }
}

const form = useForm({
    business_name: props.settings.business_name ?? '',
    business_email: props.settings.business_email ?? '',
    business_phone: props.settings.business_phone ?? '',
    business_address: props.settings.business_address ?? '',
    currency_code: props.settings.currency_code ?? 'IDR',
    currency_symbol: props.settings.currency_symbol ?? 'Rp',
    timezone: props.settings.timezone ?? 'Asia/Jakarta',
    date_format: props.settings.date_format ?? 'd M Y',
    notify_new_order: props.settings.notify_new_order === '1',
    notify_payment_verified: props.settings.notify_payment_verified === '1',
    notify_new_ticket: props.settings.notify_new_ticket === '1',
});

const activeTab = ref<'business' | 'locale' | 'notifications' | 'bot'>('business');

const tabs = [
    { key: 'business' as const, label: 'Profil bisnis', icon: Building2 },
    { key: 'locale' as const, label: 'Mata uang & waktu', icon: Globe2 },
    { key: 'notifications' as const, label: 'Notifikasi', icon: BellRing },
    { key: 'bot' as const, label: 'Bot Discord', icon: Bot },
];

const timezoneOptions = computed(() => {
    const zones = [
        { group: 'Indonesia', zones: ['Asia/Jakarta', 'Asia/Makassar', 'Asia/Jayapura'] },
        { group: 'Asia Tenggara', zones: ['Asia/Singapore', 'Asia/Kuala_Lumpur', 'Asia/Bangkok', 'Asia/Manila'] },
        { group: 'Internasional', zones: ['UTC', 'Asia/Tokyo', 'Asia/Shanghai', 'Asia/Kolkata', 'Asia/Dubai', 'Europe/London', 'Europe/Amsterdam', 'America/New_York', 'America/Los_Angeles', 'Australia/Sydney'] },
    ];
    const labels: Record<string, string> = {
        'Asia/Jakarta': 'WIB — Asia/Jakarta (UTC+7)',
        'Asia/Makassar': 'WITA — Asia/Makassar (UTC+8)',
        'Asia/Jayapura': 'WIT — Asia/Jayapura (UTC+9)',
        UTC: 'UTC',
        'Asia/Singapore': 'Asia/Singapore (UTC+8)',
        'Asia/Kuala_Lumpur': 'Asia/Kuala_Lumpur (UTC+8)',
        'Asia/Bangkok': 'Asia/Bangkok (UTC+7)',
        'Asia/Manila': 'Asia/Manila (UTC+8)',
        'Asia/Tokyo': 'Asia/Tokyo (UTC+9)',
        'Asia/Shanghai': 'Asia/Shanghai (UTC+8)',
        'Asia/Kolkata': 'Asia/Kolkata (UTC+5:30)',
        'Asia/Dubai': 'Asia/Dubai (UTC+4)',
        'Europe/London': 'Europe/London',
        'Europe/Amsterdam': 'Europe/Amsterdam',
        'America/New_York': 'America/New_York',
        'America/Los_Angeles': 'America/Los_Angeles',
        'Australia/Sydney': 'Australia/Sydney',
    };
    const options = zones.flatMap((group) => group.zones.map((zone) => ({ value: zone, label: `${labels[zone] ?? zone} · ${group.group}` })));

    if (form.timezone && !options.some((option) => option.value === form.timezone)) {
        options.unshift({ value: form.timezone, label: form.timezone });
    }

    return options;
});

const dateFormatOptions = [
    { value: 'd M Y', label: '28 Des 2026 (d M Y)' },
    { value: 'Y-m-d', label: '2026-12-28 (Y-m-d)' },
    { value: 'd/m/Y', label: '28/12/2026 (d/m/Y)' },
];

const previewNow = new Date().toISOString();
const preview = computed(() => ({
    currency: formatCurrency(150000, form.currency_symbol || 'Rp'),
    date: formatDate(previewNow),
}));

const formattedDatePreview = computed(() => {
    const date = new Date(previewNow);
    const months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    const day = String(date.getDate()).padStart(2, '0');
    const month = months[date.getMonth()] ?? '';
    const year = String(date.getFullYear());

    if (form.date_format === 'Y-m-d') return `${year}-${String(date.getMonth() + 1).padStart(2, '0')}-${day}`;
    if (form.date_format === 'd/m/Y') return `${day}/${String(date.getMonth() + 1).padStart(2, '0')}/${year}`;

    return `${date.getDate()} ${month} ${year}`;
});

function submit(): void {
    form
        .transform((data) => ({
            ...data,
            notify_new_order: data.notify_new_order,
            notify_payment_verified: data.notify_payment_verified,
            notify_new_ticket: data.notify_new_ticket,
        }))
        .put('/settings', { preserveScroll: true });
}
</script>

<template>
    <Head title="Pengaturan" />

    <PageHeader title="Pengaturan" description="Konfigurasi identitas bisnis, format mata uang dan waktu, serta preferensi notifikasi." />

    <form class="grid grid-cols-1 gap-6 xl:grid-cols-12" novalidate @submit.prevent="submit">
        <aside class="xl:col-span-4">
            <nav class="panel flex flex-col gap-1 p-2" aria-label="Bagian pengaturan">
                <button
                    v-for="tab in tabs"
                    :key="tab.key"
                    type="button"
                    class="flex cursor-pointer items-center gap-2.5 rounded-control border px-3 py-2.5 text-left text-[13px] font-medium transition-colors"
                    :class="activeTab === tab.key ? 'border-lime/25 bg-lime/10 text-lime' : 'border-transparent text-muted hover:bg-panel-2 hover:text-ink'"
                    @click="activeTab = tab.key"
                >
                    <component :is="tab.icon" class="size-4" aria-hidden="true" />
                    {{ tab.label }}
                </button>
            </nav>

            <div class="panel mt-4 flex flex-col gap-3 p-5">
                <h2 class="font-display text-[13px] font-semibold text-ink">Pratinjau format</h2>
                <div class="flex items-center justify-between gap-3 rounded-control border border-line bg-inset px-3.5 py-2.5">
                    <span class="text-[12px] text-muted">Mata uang</span>
                    <span class="font-mono text-[13px] font-medium text-lime">{{ preview.currency }}</span>
                </div>
                <div class="flex items-center justify-between gap-3 rounded-control border border-line bg-inset px-3.5 py-2.5">
                    <span class="text-[12px] text-muted">Tanggal</span>
                    <span class="font-mono text-[13px] text-ink">{{ formattedDatePreview }}</span>
                </div>
                <p class="text-[11px] leading-4 text-muted">Mata uang default IDR ditampilkan sebagai <span class="font-mono text-ink">Rp150.000</span> di seluruh aplikasi.</p>
            </div>
        </aside>

        <div class="flex flex-col gap-6 xl:col-span-8">
            <section v-show="activeTab === 'business'" class="panel flex flex-col gap-5 p-5 lg:p-6">
                <header>
                    <h2 class="font-display text-[15px] font-semibold text-ink">Profil bisnis</h2>
                    <p class="mt-1 text-[12px] text-muted">Informasi ini muncul pada dokumen, invoice, dan komunikasi dengan pelanggan.</p>
                </header>

                <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
                    <UiField label="Nama bisnis" for-id="business_name" :error="form.errors.business_name" required>
                        <UiInput id="business_name" v-model="form.business_name" placeholder="GUILD//OPS" required />
                    </UiField>
                    <UiField label="Email bisnis" for-id="business_email" :error="form.errors.business_email" hint="Dipakai sebagai alamat pengirim atau balasan.">
                        <UiInput id="business_email" v-model="form.business_email" type="email" placeholder="hello@guildops.id" />
                    </UiField>
                    <UiField label="Nomor telepon / WhatsApp" for-id="business_phone" :error="form.errors.business_phone" hint="Opsional.">
                        <UiInput id="business_phone" v-model="form.business_phone" type="tel" placeholder="+62 812 0000 0000" />
                    </UiField>
                    <UiField label="Kode bisnis" for-id="business_code" hint="Kode internal untuk referensi dokumen.">
                        <UiInput id="business_code" :model-value="'GUILD-OPS'" disabled />
                    </UiField>
                </div>

                <UiField label="Alamat bisnis" for-id="business_address" :error="form.errors.business_address" hint="Opsional. Tampil pada invoice dan halaman kontak.">
                    <UiTextarea id="business_address" v-model="form.business_address" :rows="3" placeholder="Nama jalan, kota, provinsi, kode pos" />
                </UiField>
            </section>

            <section v-show="activeTab === 'locale'" class="panel flex flex-col gap-5 p-5 lg:p-6">
                <header>
                    <h2 class="font-display text-[15px] font-semibold text-ink">Mata uang, zona waktu & format tanggal</h2>
                    <p class="mt-1 text-[12px] text-muted">Nilai default adalah Rupiah Indonesia (IDR) dengan zona waktu Asia/Jakarta.</p>
                </header>

                <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
                    <UiField label="Kode mata uang" for-id="currency_code" :error="form.errors.currency_code" hint="Kode ISO 4217, contoh: IDR." required>
                        <UiInput id="currency_code" v-model="form.currency_code" class="font-mono uppercase" maxlength="10" placeholder="IDR" required />
                    </UiField>
                    <UiField label="Simbol mata uang" for-id="currency_symbol" :error="form.errors.currency_symbol" hint="Ditampilkan sebelum angka, contoh: Rp." required>
                        <UiInput id="currency_symbol" v-model="form.currency_symbol" class="font-mono" maxlength="8" placeholder="Rp" required />
                    </UiField>
                    <UiField label="Zona waktu" for-id="timezone" :error="form.errors.timezone" hint="Digunakan untuk menampilkan tanggal dan waktu di panel." required>
                        <UiSelect id="timezone" v-model="form.timezone" :options="timezoneOptions" required />
                    </UiField>
                    <UiField label="Format tanggal" for-id="date_format" :error="form.errors.date_format" required>
                        <UiSelect id="date_format" v-model="form.date_format" :options="dateFormatOptions" required />
                    </UiField>
                </div>

                <p class="rounded-control border border-line bg-inset px-4 py-3 text-[12px] leading-5 text-muted">
                    Nilai mata uang disimpan per transaksi pada saat pembayaran dicatat. Mengubah simbol hanya memengaruhi tampilan transaksi baru dan label di panel admin.
                </p>
            </section>

            <section v-show="activeTab === 'notifications'" class="panel flex flex-col gap-5 p-5 lg:p-6">
                <header>
                    <h2 class="font-display text-[15px] font-semibold text-ink">Preferensi notifikasi</h2>
                    <p class="mt-1 text-[12px] text-muted">Tentukan kejadian yang perlu ditandai untuk tim administrasi.</p>
                </header>

                <div class="flex flex-col gap-3">
                    <div>
                        <UiToggle v-model="form.notify_new_order" label="Pesanan baru" description="Tandai saat pelanggan atau admin membuat pesanan baru." />
                        <p v-if="form.errors.notify_new_order" class="mt-1 text-[12px] text-danger" role="alert">{{ form.errors.notify_new_order }}</p>
                    </div>
                    <div>
                        <UiToggle v-model="form.notify_payment_verified" label="Pembayaran terverifikasi" description="Tandai saat pembayaran manual selesai diverifikasi." />
                        <p v-if="form.errors.notify_payment_verified" class="mt-1 text-[12px] text-danger" role="alert">{{ form.errors.notify_payment_verified }}</p>
                    </div>
                    <div>
                        <UiToggle v-model="form.notify_new_ticket" label="Tiket dukungan baru" description="Tandai saat tiket pelanggan masuk ke antrean." />
                        <p v-if="form.errors.notify_new_ticket" class="mt-1 text-[12px] text-danger" role="alert">{{ form.errors.notify_new_ticket }}</p>
                    </div>
                </div>

                <p class="rounded-control border border-line bg-inset px-4 py-3 text-[12px] leading-5 text-muted">
                    Preferensi ini tersimpan di database dan dapat dihubungkan ke kanal email, Discord webhook, atau WhatsApp pada pengembangan berikutnya.
                </p>
            </section>

            <section v-show="activeTab === 'bot'" class="panel flex flex-col gap-5 p-5 lg:p-6">
                <header>
                    <h2 class="font-display text-[15px] font-semibold text-ink">Integrasi Bot Discord</h2>
                    <p class="mt-1 text-[12px] text-muted">Token ini dipakai bot untuk membaca stok akun dan memproses pesanan lewat API.</p>
                </header>

                <dl class="grid grid-cols-1 gap-px overflow-hidden rounded-control border border-line bg-line sm:grid-cols-2">
                    <div class="bg-inset px-4 py-3">
                        <dt class="font-mono text-[10px] tracking-wide text-muted uppercase">Base URL</dt>
                        <dd class="mt-1 truncate font-mono text-[12px] text-ink">{{ bot.api_base }}</dd>
                    </div>
                    <div class="bg-inset px-4 py-3">
                        <dt class="font-mono text-[10px] tracking-wide text-muted uppercase">Status</dt>
                        <dd class="mt-1 text-[13px]" :class="bot.configured ? 'text-lime' : 'text-muted'">
                            {{ bot.configured ? 'Aktif' : 'Belum dikonfigurasi' }}
                        </dd>
                    </div>
                    <div v-if="bot.configured && bot.generated_at" class="bg-inset px-4 py-3 sm:col-span-2">
                        <dt class="font-mono text-[10px] tracking-wide text-muted uppercase">Dibuat</dt>
                        <dd class="mt-1 font-mono text-[12px] text-ink">{{ formatDateTime(bot.generated_at) }}</dd>
                    </div>
                </dl>

                <div v-if="botToken" class="flex flex-col gap-2 rounded-control border border-lime/25 bg-lime/10 px-4 py-3">
                    <p class="text-[12px] leading-5 text-ink">Token baru — salin sekarang, token tidak akan ditampilkan lagi.</p>
                    <div class="flex items-center gap-2">
                        <code class="min-w-0 flex-1 truncate rounded-[6px] border border-line bg-inset px-3 py-2 font-mono text-[12px] text-lime">{{ botToken }}</code>
                        <UiButton type="button" variant="secondary" size="sm" @click="copyToken"><Copy class="size-3.5" aria-hidden="true" /> Salin</UiButton>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <UiButton type="button" :loading="generatingToken" @click="generateToken">
                        <KeyRound class="size-4" aria-hidden="true" /> {{ bot.configured ? 'Buat ulang token' : 'Buat token bot' }}
                    </UiButton>
                    <UiButton v-if="bot.configured" type="button" variant="danger" @click="revokeOpen = true">
                        <Trash2 class="size-4" aria-hidden="true" /> Cabut token
                    </UiButton>
                </div>

                <p class="rounded-control border border-line bg-inset px-4 py-3 text-[12px] leading-5 text-muted">
                    Kirim token lewat header <span class="font-mono text-ink">Authorization: Bearer &lt;token&gt;</span> pada setiap permintaan ke <span class="font-mono text-ink">/api/bot/*</span>. Membuat ulang token langsung menonaktifkan token lama.
                </p>
            </section>

            <div v-if="activeTab !== 'bot'" class="flex flex-wrap items-center justify-between gap-3">
                <p class="text-[12px] text-muted">Perubahan pada pengaturan dicatat di log aktivitas.</p>
                <UiButton type="submit" size="lg" :loading="form.processing"><Save class="size-4" aria-hidden="true" /> Simpan pengaturan</UiButton>
            </div>
        </div>
    </form>

    <ConfirmDialog
        :open="revokeOpen"
        title="Cabut token bot?"
        message="Bot tidak akan bisa mengakses API sampai token baru dibuat. Tindakan ini langsung berlaku."
        confirm-label="Cabut token"
        confirm-variant="danger"
        :loading="revokingToken"
        @update:open="revokeOpen = $event"
        @confirm="revokeToken"
    />
</template>
