<script setup lang="ts">
import { computed, ref } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { Check, KeyRound, Laptop, LogOut, Save, ShieldCheck, UserRound } from '@lucide/vue';
import PageHeader from '@/components/layout/PageHeader.vue';
import ConfirmDialog from '@/components/ui/ConfirmDialog.vue';
import UiBadge from '@/components/ui/UiBadge.vue';
import UiButton from '@/components/ui/UiButton.vue';
import UiField from '@/components/ui/UiField.vue';
import UiInput from '@/components/ui/UiInput.vue';
import { useToast } from '@/composables/useToast';
import { formatDateTime, formatRelative, initials } from '@/lib/format';

const props = defineProps<{
    user: { id: number; name: string; email: string; created_at: string | null };
    sessions: { id: string; ip_address: string | null; user_agent: string | null; last_activity: string | null; is_current: boolean }[];
    status?: string | null;
}>();

const toast = useToast();

const profileForm = useForm({
    name: props.user.name,
    email: props.user.email,
});

const passwordForm = useForm({
    current_password: '',
    password: '',
    password_confirmation: '',
});

const revokeOpen = ref(false);
const revoking = ref(false);

const otherSessionsCount = computed(() => props.sessions.filter((session) => !session.is_current).length);

function browserLabel(userAgent: string | null): string {
    if (!userAgent) return 'Perangkat tidak dikenal';

    if (userAgent.includes('Edg/')) return 'Microsoft Edge';
    if (userAgent.includes('OPR/') || userAgent.includes('Opera')) return 'Opera';
    if (userAgent.includes('Chrome/')) return 'Google Chrome';
    if (userAgent.includes('Firefox/')) return 'Mozilla Firefox';
    if (userAgent.includes('Safari/')) return 'Safari';

    return 'Browser';
}

function platformLabel(userAgent: string | null): string {
    if (!userAgent) return '—';
    if (userAgent.includes('Android')) return 'Android';
    if (userAgent.includes('iPhone') || userAgent.includes('iPad')) return 'iOS';
    if (userAgent.includes('Windows')) return 'Windows';
    if (userAgent.includes('Mac OS')) return 'macOS';
    if (userAgent.includes('Linux')) return 'Linux';

    return 'Platform lain';
}

function submitProfile(): void {
    profileForm.patch('/profile', {
        preserveScroll: true,
        onSuccess: () => toast.success('Profil diperbarui.'),
    });
}

function submitPassword(): void {
    passwordForm.put('/profile/password', {
        preserveScroll: true,
        onSuccess: () => {
            passwordForm.reset();
            toast.success('Kata sandi diperbarui. Sesi lain telah dikeluarkan.');
        },
    });
}

function revokeOthers(): void {
    router.delete('/profile/sessions', {
        preserveScroll: true,
        onStart: () => (revoking.value = true),
        onSuccess: () => toast.success('Semua sesi lain telah dikeluarkan.'),
        onFinish: () => {
            revoking.value = false;
            revokeOpen.value = false;
        },
    });
}
</script>

<template>
    <Head title="Profil" />

    <PageHeader title="Profil saya" description="Kelola identitas administrator, kata sandi, dan sesi perangkat yang aktif." />

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-12">
        <aside class="flex flex-col gap-4 xl:col-span-4">
            <section class="panel flex flex-col items-center gap-3 px-5 py-7 text-center">
                <span class="flex size-16 items-center justify-center rounded-[14px] border border-lime/25 bg-lime/10 font-display text-[22px] font-semibold text-lime">
                    {{ initials(user.name) }}
                </span>
                <div>
                    <h2 class="font-display text-[17px] font-semibold text-ink">{{ user.name }}</h2>
                    <p class="mt-0.5 font-mono text-[12px] text-muted">{{ user.email }}</p>
                </div>
                <UiBadge variant="lime"><ShieldCheck class="size-3" aria-hidden="true" /> Administrator</UiBadge>
                <p class="font-mono text-[10px] text-muted">Bergabung {{ formatDateTime(user.created_at) }}</p>
            </section>

            <section class="panel flex flex-col gap-2 p-4">
                <h2 class="mb-1 px-1 font-display text-[13px] font-semibold text-ink">Keamanan akun</h2>
                <p class="flex items-start gap-2 rounded-control bg-inset px-3 py-2.5 text-[12px] leading-5 text-muted">
                    <KeyRound class="mt-0.5 size-3.5 shrink-0 text-lime" aria-hidden="true" />
                    Gunakan minimal 10 karakter dengan kombinasi huruf besar, huruf kecil, dan angka. Jangan bagikan akses admin kepada siapa pun.
                </p>
                <p class="flex items-start gap-2 rounded-control bg-inset px-3 py-2.5 text-[12px] leading-5 text-muted">
                    <Laptop class="mt-0.5 size-3.5 shrink-0 text-violet" aria-hidden="true" />
                    Mengganti kata sandi otomatis mengeluarkan semua sesi di perangkat lain.
                </p>
            </section>
        </aside>

        <div class="flex flex-col gap-6 xl:col-span-8">
            <section class="panel flex flex-col gap-5 p-5 lg:p-6">
                <header class="flex items-start justify-between gap-3">
                    <div>
                        <h2 class="font-display text-[15px] font-semibold text-ink">Informasi profil</h2>
                        <p class="mt-1 text-[12px] text-muted">Nama dan email yang digunakan untuk masuk ke panel admin.</p>
                    </div>
                    <span v-if="profileForm.recentlySuccessful" class="inline-flex items-center gap-1.5 font-mono text-[11px] text-success">
                        <Check class="size-3.5" aria-hidden="true" /> Tersimpan
                    </span>
                </header>

                <form class="flex flex-col gap-5" novalidate @submit.prevent="submitProfile">
                    <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
                        <UiField label="Nama lengkap" for-id="profile-name" :error="profileForm.errors.name" required>
                            <UiInput id="profile-name" v-model="profileForm.name" autocomplete="name" required />
                        </UiField>
                        <UiField label="Email" for-id="profile-email" :error="profileForm.errors.email" hint="Email ini dipakai untuk login dan menerima tautan reset kata sandi." required>
                            <UiInput id="profile-email" v-model="profileForm.email" type="email" autocomplete="email" required />
                        </UiField>
                    </div>
                    <div class="flex justify-end">
                        <UiButton type="submit" :loading="profileForm.processing" :disabled="!profileForm.isDirty">
                            <Save class="size-4" aria-hidden="true" /> Simpan profil
                        </UiButton>
                    </div>
                </form>
            </section>

            <section class="panel flex flex-col gap-5 p-5 lg:p-6">
                <header>
                    <h2 class="font-display text-[15px] font-semibold text-ink">Ganti kata sandi</h2>
                    <p class="mt-1 text-[12px] text-muted">Masukkan kata sandi saat ini, lalu kata sandi baru minimal 10 karakter dengan huruf besar, huruf kecil, dan angka.</p>
                </header>

                <form class="flex flex-col gap-5" novalidate @submit.prevent="submitPassword">
                    <UiField label="Kata sandi saat ini" for-id="current_password" :error="passwordForm.errors.current_password" required>
                        <UiInput id="current_password" v-model="passwordForm.current_password" type="password" autocomplete="current-password" required />
                    </UiField>
                    <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
                        <UiField label="Kata sandi baru" for-id="new_password" :error="passwordForm.errors.password" required>
                            <UiInput id="new_password" v-model="passwordForm.password" type="password" autocomplete="new-password" placeholder="Minimal 10 karakter" required />
                        </UiField>
                        <UiField label="Ulangi kata sandi baru" for-id="new_password_confirmation" :error="passwordForm.errors.password_confirmation" required>
                            <UiInput id="new_password_confirmation" v-model="passwordForm.password_confirmation" type="password" autocomplete="new-password" required />
                        </UiField>
                    </div>
                    <div class="flex justify-end">
                        <UiButton type="submit" :loading="passwordForm.processing" :disabled="passwordForm.password === '' || passwordForm.current_password === ''">
                            <KeyRound class="size-4" aria-hidden="true" /> Perbarui kata sandi
                        </UiButton>
                    </div>
                </form>
            </section>

            <section class="panel flex flex-col">
                <header class="flex flex-wrap items-center justify-between gap-3 border-b border-line px-5 py-4 lg:px-6">
                    <div>
                        <h2 class="font-display text-[15px] font-semibold text-ink">Sesi perangkat aktif</h2>
                        <p class="mt-1 text-[12px] text-muted">Daftar sesi login yang masih berlaku untuk akun ini.</p>
                    </div>
                    <UiButton v-if="otherSessionsCount > 0" variant="danger" size="sm" @click="revokeOpen = true">
                        <LogOut class="size-3.5" aria-hidden="true" /> Keluarkan {{ otherSessionsCount }} sesi lain
                    </UiButton>
                </header>

                <ul class="divide-y divide-line">
                    <li v-for="session in sessions" :key="session.id" class="flex flex-wrap items-start justify-between gap-3 px-5 py-3.5 lg:px-6">
                        <div class="flex min-w-0 items-start gap-3">
                            <span class="mt-0.5 flex size-8 shrink-0 items-center justify-center rounded-[7px] border border-line bg-inset text-muted">
                                <component :is="session.is_current ? Laptop : UserRound" class="size-4" aria-hidden="true" />
                            </span>
                            <div class="min-w-0">
                                <p class="flex flex-wrap items-center gap-2 text-[13px] font-medium text-ink">
                                    {{ browserLabel(session.user_agent) }} · {{ platformLabel(session.user_agent) }}
                                    <UiBadge v-if="session.is_current" variant="lime">Perangkat ini</UiBadge>
                                </p>
                                <p class="mt-0.5 truncate font-mono text-[11px] text-muted">{{ session.ip_address || 'IP tidak diketahui' }}</p>
                                <p class="mt-0.5 max-w-[70ch] truncate font-mono text-[10px] text-muted/80" :title="session.user_agent ?? undefined">{{ session.user_agent || 'User agent tidak tersedia' }}</p>
                            </div>
                        </div>
                        <div class="text-right font-mono text-[10px] whitespace-nowrap text-muted" :title="formatDateTime(session.last_activity)">
                            {{ formatRelative(session.last_activity) }}
                        </div>
                    </li>
                    <li v-if="sessions.length === 0" class="px-5 py-10 text-center text-[12px] text-muted lg:px-6">
                        Tidak ada data sesi. Driver sesi Anda mungkin tidak menyimpan sesi di database.
                    </li>
                </ul>
            </section>
        </div>
    </div>

    <ConfirmDialog
        :open="revokeOpen"
        title="Keluarkan semua sesi lain?"
        :message="`${otherSessionsCount} sesi di perangkat lain akan langsung diakhiri. Anda tetap masuk di perangkat ini.`"
        confirm-label="Keluarkan sesi lain"
        confirm-variant="danger"
        :loading="revoking"
        @update:open="revokeOpen = $event"
        @confirm="revokeOthers"
    />
</template>
