<script setup lang="ts">
import { useSlots } from 'vue';

defineProps<{
    label?: string;
    forId?: string;
    error?: string;
    hint?: string;
    required?: boolean;
}>();

const slots = useSlots();
</script>

<template>
    <div class="flex flex-col gap-1.5">
        <label v-if="slots.label || label" :for="forId" class="text-[12px] font-medium text-ink">
            <slot name="label">{{ label }}</slot>
            <span v-if="required" class="text-danger" aria-hidden="true"> *</span>
        </label>
        <slot />
        <p v-if="error" class="text-[12px] leading-4 text-danger" role="alert">{{ error }}</p>
        <p v-else-if="hint" class="text-[12px] leading-4 text-muted">{{ hint }}</p>
    </div>
</template>
