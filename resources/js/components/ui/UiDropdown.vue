<script setup lang="ts">
import { onBeforeUnmount, onMounted, ref } from 'vue';

withDefaults(defineProps<{ align?: 'left' | 'right'; width?: string; triggerClass?: string }>(), {
    align: 'right',
    width: 'w-56',
    triggerClass: '',
});

const open = ref(false);
const root = ref<HTMLElement | null>(null);

function onDocumentClick(event: MouseEvent): void {
    if (root.value && !root.value.contains(event.target as Node)) {
        open.value = false;
    }
}

function onKeydown(event: KeyboardEvent): void {
    if (event.key === 'Escape') {
        open.value = false;
    }
}

onMounted(() => {
    document.addEventListener('click', onDocumentClick);
    document.addEventListener('keydown', onKeydown);
});

onBeforeUnmount(() => {
    document.removeEventListener('click', onDocumentClick);
    document.removeEventListener('keydown', onKeydown);
});
</script>

<template>
    <div ref="root" class="relative">
        <button type="button" :class="triggerClass" :aria-expanded="open" aria-haspopup="menu" @click="open = !open">
            <slot name="trigger" :open="open" />
        </button>
        <Transition
            enter-active-class="transition duration-150 ease-out"
            enter-from-class="opacity-0 -translate-y-1"
            leave-active-class="transition duration-100 ease-in"
            leave-to-class="opacity-0 -translate-y-1"
        >
            <div
                v-if="open"
                role="menu"
                class="absolute z-50 mt-2 overflow-hidden rounded-panel border border-line bg-panel p-1.5 shadow-xl shadow-black/50"
                :class="[align === 'right' ? 'right-0' : 'left-0', width]"
                @click="open = false"
            >
                <slot name="menu" />
            </div>
        </Transition>
    </div>
</template>
