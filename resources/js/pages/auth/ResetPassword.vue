<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { ShieldCheck } from '@lucide/vue';
import UiButton from '@/components/ui/UiButton.vue';
import UiField from '@/components/ui/UiField.vue';
import UiInput from '@/components/ui/UiInput.vue';

const props = defineProps<{ token: string; email: string }>();

const form = useForm({
    token: props.token,
    email: props.email,
    password: '',
    password_confirmation: '',
});

function submit(): void {
    form.post('/reset-password', {
        onFinish: () => form.reset('password', 'password_confirmation'),
    });
}
</script>

<template>
    <Head title="Reset kata sandi" />

    <div class="panel px-6 py-7 shadow-2xl shadow-black/40 sm:px-8">
        <div class="mb-6">
            <span class="mb-4 inline-flex size-10 items-center justify-center rounded-[9px] border border-lime/25 bg-lime/10 text-lime">
                <ShieldCheck class="size-[18px]" aria-hidden="true" />
            </span>
            <h1 class="font-display text-[22px] leading-7 font-semibold tracking-[-0.02em] text-ink">Buat kata sandi baru</h1>
            <p class="mt-1.5 text-[13px] leading-5 text-muted">Minimal 10 karakter dengan huruf besar, huruf kecil, dan angka.</p>
        </div>

        <form class="flex flex-col gap-4" @submit.prevent="submit">
            <UiField label="Email" for-id="email" :error="form.errors.email">
                <UiInput id="email" v-model="form.email" type="email" autocomplete="username" required />
            </UiField>

            <UiField label="Kata sandi baru" for-id="password" :error="form.errors.password">
                <UiInput id="password" v-model="form.password" type="password" autocomplete="new-password" autofocus required placeholder="Kata sandi baru" />
            </UiField>

            <UiField label="Ulangi kata sandi baru" for-id="password_confirmation" :error="form.errors.password_confirmation">
                <UiInput id="password_confirmation" v-model="form.password_confirmation" type="password" autocomplete="new-password" required placeholder="Ulangi kata sandi" />
            </UiField>

            <UiButton type="submit" size="lg" class="mt-1 w-full" :loading="form.processing">Simpan kata sandi</UiButton>
        </form>
    </div>
</template>
