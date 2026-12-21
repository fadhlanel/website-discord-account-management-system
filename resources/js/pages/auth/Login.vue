<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ArrowRight, LockKeyhole } from '@lucide/vue';
import UiButton from '@/components/ui/UiButton.vue';
import UiCheckbox from '@/components/ui/UiCheckbox.vue';
import UiField from '@/components/ui/UiField.vue';
import UiInput from '@/components/ui/UiInput.vue';

defineProps<{ status?: string | null }>();

const form = useForm({
    email: '',
    password: '',
    remember: false,
});

function submit(): void {
    form.post('/login', {
        onFinish: () => form.reset('password'),
    });
}
</script>

<template>
    <Head title="Masuk" />

    <div class="panel px-6 py-7 shadow-2xl shadow-black/40 sm:px-8">
        <div class="mb-6">
            <span class="mb-4 inline-flex size-10 items-center justify-center rounded-[9px] border border-lime/25 bg-lime/10 text-lime">
                <LockKeyhole class="size-[18px]" aria-hidden="true" />
            </span>
            <h1 class="font-display text-[22px] leading-7 font-semibold tracking-[-0.02em] text-ink">Masuk ke panel admin</h1>
            <p class="mt-1.5 text-[13px] leading-5 text-muted">Gunakan akun administrator untuk mengelola operasional GUILD//OPS.</p>
        </div>

        <div v-if="status" class="mb-5 rounded-control border border-success/30 bg-success/10 px-3.5 py-2.5 text-[12px] leading-5 text-success" role="status">
            {{ status }}
        </div>

        <form class="flex flex-col gap-4" @submit.prevent="submit">
            <UiField label="Email" for-id="email" :error="form.errors.email">
                <UiInput id="email" v-model="form.email" type="email" autocomplete="username" autofocus required placeholder="nama@guildops.id" />
            </UiField>

            <UiField label="Kata sandi" for-id="password" :error="form.errors.password">
                <UiInput id="password" v-model="form.password" type="password" autocomplete="current-password" required placeholder="Masukkan kata sandi" />
            </UiField>

            <div class="flex items-center justify-between gap-3">
                <UiCheckbox v-model="form.remember">Ingat saya</UiCheckbox>
                <Link href="/forgot-password" class="text-[12px] font-medium text-lime underline-offset-4 hover:underline">Lupa kata sandi?</Link>
            </div>

            <UiButton type="submit" size="lg" class="mt-2 w-full" :loading="form.processing">
                Masuk <ArrowRight v-if="!form.processing" class="size-4" aria-hidden="true" />
            </UiButton>
        </form>

        <p class="mt-6 border-t border-line pt-4 text-center font-mono text-[11px] leading-5 text-muted">
            Akses terbatas · aktivitas login dicatat
        </p>
    </div>
</template>
