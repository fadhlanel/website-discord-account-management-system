<script setup lang="ts">
import { CircleAlert, CircleCheck, Info, X } from '@lucide/vue';
import { useToast, useToastState } from '@/composables/useToast';

const toasts = useToastState();
const { dismiss } = useToast();

const tones = {
    success: 'border-success/30 bg-panel text-ink',
    error: 'border-danger/35 bg-panel text-ink',
    info: 'border-violet/35 bg-panel text-ink',
} as const;

const iconTones = {
    success: 'text-success',
    error: 'text-danger',
    info: 'text-violet',
} as const;
</script>

<template>
    <div class="pointer-events-none fixed inset-x-0 bottom-4 z-[70] flex flex-col items-center gap-2 px-4 sm:bottom-6 sm:items-end sm:px-6" aria-live="polite">
        <TransitionGroup name="toast">
            <div
                v-for="toast in toasts"
                :key="toast.id"
                class="pointer-events-auto flex w-full max-w-sm items-start gap-3 rounded-panel border px-4 py-3 shadow-lg shadow-black/40"
                :class="tones[toast.type]"
                role="status"
            >
                <CircleCheck v-if="toast.type === 'success'" class="mt-0.5 size-4 shrink-0" :class="iconTones.success" aria-hidden="true" />
                <CircleAlert v-else-if="toast.type === 'error'" class="mt-0.5 size-4 shrink-0" :class="iconTones.error" aria-hidden="true" />
                <Info v-else class="mt-0.5 size-4 shrink-0" :class="iconTones.info" aria-hidden="true" />
                <p class="flex-1 text-[13px] leading-5">{{ toast.message }}</p>
                <button
                    type="button"
                    class="-m-1 rounded p-1 text-muted transition-colors hover:text-ink"
                    aria-label="Tutup notifikasi"
                    @click="dismiss(toast.id)"
                >
                    <X class="size-4" aria-hidden="true" />
                </button>
            </div>
        </TransitionGroup>
    </div>
</template>

<style scoped>
.toast-enter-active,
.toast-leave-active {
    transition:
        opacity 180ms ease,
        transform 180ms cubic-bezier(0.2, 0, 0, 1);
}

.toast-enter-from,
.toast-leave-to {
    opacity: 0;
    transform: translateY(8px);
}
</style>
