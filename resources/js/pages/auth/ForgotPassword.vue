<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ArrowLeft, MailCheck } from '@lucide/vue';
import UiButton from '@/components/ui/UiButton.vue';
import UiField from '@/components/ui/UiField.vue';
import UiInput from '@/components/ui/UiInput.vue';

defineProps<{ status?: string | null }>();

const form = useForm({ email: '' });

function submit(): void {
    form.post('/forgot-password');
}
</script>

<template>
    <Head title="Lupa kata sandi" />

    <div class="panel px-6 py-7 shadow-2xl shadow-black/40 sm:px-8">
        <div class="mb-6">
            <span class="mb-4 inline-flex size-10 items-center justify-center rounded-[9px] border border-violet/25 bg-violet/10 text-violet">
                <MailCheck class="size-[18px]" aria-hidden="true" />
            </span>
            <h1 class="font-display text-[22px] leading-7 font-semibold tracking-[-0.02em] text-ink">Atur ulang kata sandi</h1>
            <p class="mt-1.5 text-[13px] leading-5 text-muted">Masukkan email administrator. Kami akan mengirim tautan untuk membuat kata sandi baru.</p>
        </div>

        <div v-if="status" class="mb-5 rounded-control border border-success/30 bg-success/10 px-3.5 py-2.5 text-[12px] leading-5 text-success" role="status">
            {{ status }}
        </div>

        <form class="flex flex-col gap-4" @submit.prevent="submit">
            <UiField label="Email" for-id="email" :error="form.errors.email">
                <UiInput id="email" v-model="form.email" type="email" autocomplete="email" autofocus required placeholder="nama@guildops.id" />
            </UiField>

            <UiButton type="submit" size="lg" class="w-full" :loading="form.processing">Kirim tautan reset</UiButton>
        </form>

        <Link href="/login" class="mt-6 flex items-center justify-center gap-1.5 border-t border-line pt-4 text-[12px] font-medium text-muted transition-colors hover:text-ink">
            <ArrowLeft class="size-3.5" aria-hidden="true" /> Kembali ke halaman masuk
        </Link>
    </div>
</template>
