<script setup lang="ts">
import { computed } from 'vue';
import UiBadge from '@/components/ui/UiBadge.vue';
import {
    accountStatusMeta,
    customerSourceMeta,
    orderStatusMeta,
    paymentStatusMeta,
    ticketPriorityMeta,
    ticketStatusMeta,
    type BadgeVariant,
} from '@/lib/format';

const props = defineProps<{
    kind: 'order' | 'payment' | 'ticket' | 'priority' | 'account' | 'source';
    value: string;
}>();

const maps: Record<string, Record<string, { label: string; variant: BadgeVariant }>> = {
    order: orderStatusMeta,
    payment: paymentStatusMeta,
    ticket: ticketStatusMeta,
    priority: ticketPriorityMeta,
    account: accountStatusMeta,
    source: customerSourceMeta,
};

const meta = computed(() => maps[props.kind]?.[props.value] ?? { label: props.value, variant: 'neutral' as BadgeVariant });
</script>

<template>
    <UiBadge :variant="meta.variant">{{ meta.label }}</UiBadge>
</template>
