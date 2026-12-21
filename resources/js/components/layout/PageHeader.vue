<script setup lang="ts">
withDefaults(
    defineProps<{
        title: string;
        description?: string;
    }>(),
    { description: undefined },
);
</script>

<template>
    <section class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div class="min-w-0">
            <h1 class="font-display text-[24px] leading-[30px] font-semibold tracking-[-0.02em] text-ink text-balance">{{ title }}</h1>
            <p v-if="description" class="mt-1.5 max-w-[70ch] text-[13px] leading-5 text-muted text-pretty">{{ description }}</p>
        </div>
        <div v-if="$slots.actions" class="flex flex-wrap items-center gap-2">
            <slot name="actions" />
        </div>
    </section>
</template>
