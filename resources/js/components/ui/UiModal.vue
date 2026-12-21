<script setup lang="ts">
import { onBeforeUnmount, onMounted, watch } from 'vue';
import { X } from '@lucide/vue';

const props = withDefaults(
    defineProps<{
        open: boolean;
        title?: string;
        description?: string;
        size?: 'sm' | 'md' | 'lg';
    }>(),
    { size: 'md' },
);

const emit = defineEmits<{ 'update:open': [value: boolean] }>();

const sizes = {
    sm: 'max-w-md',
    md: 'max-w-xl',
    lg: 'max-w-3xl',
} as const;

function close(): void {
    emit('update:open', false);
}

function onKeydown(event: KeyboardEvent): void {
    if (event.key === 'Escape' && props.open) {
        close();
    }
}

watch(
    () => props.open,
    (isOpen) => {
        document.body.style.overflow = isOpen ? 'hidden' : '';
    },
);

onMounted(() => window.addEventListener('keydown', onKeydown));

onBeforeUnmount(() => {
    window.removeEventListener('keydown', onKeydown);
    document.body.style.overflow = '';
});
</script>

<template>
    <Teleport to="body">
        <Transition name="modal">
            <div v-if="open" class="fixed inset-0 z-[60] flex items-end justify-center p-0 sm:items-center sm:p-6" role="dialog" aria-modal="true" :aria-label="title">
                <div class="absolute inset-0 bg-black/70 backdrop-blur-[2px]" @click="close"></div>
                <div
                    class="relative flex max-h-[92vh] w-full flex-col overflow-hidden rounded-t-panel border border-line bg-panel shadow-2xl shadow-black/60 sm:rounded-panel"
                    :class="sizes[size]"
                >
                    <header class="flex items-start justify-between gap-4 border-b border-line px-6 py-4">
                        <div class="min-w-0">
                            <h2 v-if="title" class="font-display text-[17px] font-semibold text-ink">{{ title }}</h2>
                            <p v-if="description" class="mt-1 text-[12px] leading-5 text-muted">{{ description }}</p>
                        </div>
                        <button
                            type="button"
                            class="-mr-1.5 rounded-md p-1.5 text-muted transition-colors hover:bg-panel-2 hover:text-ink"
                            aria-label="Tutup dialog"
                            @click="close"
                        >
                            <X class="size-4" aria-hidden="true" />
                        </button>
                    </header>
                    <div class="flex-1 overflow-y-auto px-6 py-5">
                        <slot />
                    </div>
                    <footer v-if="$slots.footer" class="flex flex-wrap items-center justify-end gap-2 border-t border-line bg-inset px-6 py-3.5">
                        <slot name="footer" />
                    </footer>
                </div>
            </div>
        </Transition>
    </Teleport>
</template>

<style scoped>
.modal-enter-active,
.modal-leave-active {
    transition: opacity 160ms ease;
}

.modal-enter-active > div:last-child,
.modal-leave-active > div:last-child {
    transition: transform 180ms cubic-bezier(0.2, 0, 0, 1);
}

.modal-enter-from,
.modal-leave-to {
    opacity: 0;
}

.modal-enter-from > div:last-child,
.modal-leave-to > div:last-child {
    transform: translateY(10px) scale(0.985);
}
</style>
