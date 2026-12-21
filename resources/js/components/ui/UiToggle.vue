<script setup lang="ts">
const model = defineModel<boolean>({ default: false });

defineProps<{
    label: string;
    description?: string;
    id?: string;
}>();
</script>

<template>
    <div class="flex items-start justify-between gap-4 rounded-control border border-line bg-inset px-4 py-3">
        <div class="min-w-0">
            <p class="text-[13px] font-medium text-ink">{{ label }}</p>
            <p v-if="description" class="mt-0.5 text-[12px] leading-4 text-muted">{{ description }}</p>
        </div>
        <button
            :id="id"
            type="button"
            role="switch"
            :aria-checked="model"
            :aria-label="label"
            class="relative mt-0.5 inline-flex h-6 w-10 shrink-0 cursor-pointer items-center rounded-full border transition-colors duration-150"
            :class="model ? 'border-lime/60 bg-lime' : 'border-line-strong bg-panel-2'"
            @click="model = !model"
        >
            <span
                class="inline-block size-4 rounded-full transition-transform duration-150"
                :class="model ? 'translate-x-[19px] bg-canvas' : 'translate-x-[3px] bg-muted'"
            ></span>
        </button>
    </div>
</template>
