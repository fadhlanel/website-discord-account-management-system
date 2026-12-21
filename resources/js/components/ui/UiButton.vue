<script setup lang="ts">
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import { LoaderCircle } from '@lucide/vue';

const props = withDefaults(
    defineProps<{
        variant?: 'primary' | 'secondary' | 'ghost' | 'danger' | 'outline';
        size?: 'sm' | 'md' | 'lg' | 'icon';
        href?: string;
        type?: 'button' | 'submit' | 'reset';
        loading?: boolean;
        disabled?: boolean;
    }>(),
    {
        variant: 'primary',
        size: 'md',
        type: 'button',
        loading: false,
        disabled: false,
    },
);

const variants = {
    primary: 'bg-lime text-canvas hover:bg-lime/90 border border-lime/60 font-semibold',
    secondary: 'bg-panel-2 text-ink border border-line hover:border-line-strong hover:bg-[#232b34]',
    outline: 'bg-transparent text-ink border border-line hover:border-line-strong hover:bg-panel-2',
    ghost: 'bg-transparent text-muted border border-transparent hover:text-ink hover:bg-panel-2',
    danger: 'bg-danger/10 text-danger border border-danger/30 hover:bg-danger/20',
} as const;

const sizes = {
    sm: 'h-8 px-3 text-[12px] gap-1.5 rounded-[6px]',
    md: 'h-9 px-4 text-[13px] gap-2 rounded-control',
    lg: 'h-11 px-5 text-[13px] gap-2 rounded-control',
    icon: 'h-9 w-9 justify-center rounded-control',
} as const;

const classes = computed(() => [
    'inline-flex shrink-0 cursor-pointer items-center justify-center whitespace-nowrap transition-colors duration-150 disabled:cursor-not-allowed disabled:opacity-55',
    variants[props.variant],
    sizes[props.size],
]);
</script>

<template>
    <Link v-if="href" :href="href" :class="classes">
        <LoaderCircle v-if="loading" class="size-4 animate-spin" aria-hidden="true" />
        <slot />
    </Link>
    <button v-else :type="type" :disabled="disabled || loading" :class="classes">
        <LoaderCircle v-if="loading" class="size-4 animate-spin" aria-hidden="true" />
        <slot />
    </button>
</template>
