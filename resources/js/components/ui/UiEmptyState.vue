<script setup lang="ts">
import { Inbox } from '@lucide/vue';

defineProps<{
    title: string;
    description?: string;
}>();
</script>

<template>
    <div class="flex flex-col items-center justify-center gap-3 px-6 py-14 text-center">
        <div class="flex size-11 items-center justify-center rounded-panel border border-line bg-inset text-muted">
            <slot name="icon"><Inbox class="size-5" aria-hidden="true" /></slot>
        </div>
        <div class="max-w-sm">
            <h3 class="font-display text-[15px] font-semibold text-ink">{{ title }}</h3>
            <p v-if="description" class="mt-1 text-[12px] leading-5 text-muted">{{ description }}</p>
        </div>
        <div v-if="$slots.action" class="mt-1">
            <slot name="action" />
        </div>
    </div>
</template>
