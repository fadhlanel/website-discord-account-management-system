<script setup lang="ts">
import { ChevronDown } from '@lucide/vue';

defineOptions({ inheritAttrs: false });

interface SelectOption {
    value: string | number;
    label: string;
}

const model = defineModel<string | number | null>();

withDefaults(
    defineProps<{
        options: SelectOption[];
        placeholder?: string;
    }>(),
    { placeholder: undefined },
);
</script>

<template>
    <div class="relative">
        <select v-model="model" class="field-base h-10 cursor-pointer appearance-none pr-9" v-bind="$attrs">
            <option v-if="placeholder" :value="null">{{ placeholder }}</option>
            <option v-for="option in options" :key="option.value" :value="option.value">{{ option.label }}</option>
        </select>
        <ChevronDown class="pointer-events-none absolute top-1/2 right-3 size-4 -translate-y-1/2 text-muted" aria-hidden="true" />
    </div>
</template>
