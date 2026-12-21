<script setup lang="ts">
import UiButton from '@/components/ui/UiButton.vue';
import UiModal from '@/components/ui/UiModal.vue';

withDefaults(
    defineProps<{
        open: boolean;
        title: string;
        message: string;
        confirmLabel?: string;
        cancelLabel?: string;
        confirmVariant?: 'primary' | 'danger';
        loading?: boolean;
    }>(),
    {
        confirmLabel: 'Konfirmasi',
        cancelLabel: 'Batal',
        confirmVariant: 'primary',
        loading: false,
    },
);

const emit = defineEmits<{ confirm: []; 'update:open': [value: boolean] }>();
</script>

<template>
    <UiModal :open="open" :title="title" size="sm" @update:open="emit('update:open', $event)">
        <p class="text-[13px] leading-6 text-muted">{{ message }}</p>
        <template #footer>
            <UiButton variant="secondary" :disabled="loading" @click="emit('update:open', false)">{{ cancelLabel }}</UiButton>
            <UiButton :variant="confirmVariant" :loading="loading" @click="emit('confirm')">{{ confirmLabel }}</UiButton>
        </template>
    </UiModal>
</template>
