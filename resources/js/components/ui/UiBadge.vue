<script setup lang="ts">
import { computed } from 'vue';
import type { BadgeVariant } from '@/lib/format';

const props = withDefaults(defineProps<{ variant?: BadgeVariant }>(), { variant: 'neutral' });

const variants: Record<BadgeVariant, string> = {
    neutral: 'bg-panel-2 text-muted border-line',
    success: 'bg-success/10 text-success border-success/25',
    warning: 'bg-warning/10 text-warning border-warning/25',
    danger: 'bg-danger/10 text-danger border-danger/25',
    info: 'bg-info/10 text-info border-info/25',
    lime: 'bg-lime/10 text-lime border-lime/25',
    violet: 'bg-violet/10 text-violet border-violet/25',
};

const classes = computed(() => [
    'inline-flex items-center gap-1.5 rounded-[5px] border px-2 py-0.5 text-[11px] leading-4 font-medium whitespace-nowrap',
    variants[props.variant],
]);
</script>

<template>
    <span :class="classes"><slot /></span>
</template>
