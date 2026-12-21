<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ArrowLeft } from '@lucide/vue';
import PageHeader from '@/components/layout/PageHeader.vue';
import OrderForm from '@/pages/Orders/Form.vue';
import type { CustomerOption, OrderStatus, PaymentStatus, SelectAccountOption } from '@/types';

defineProps<{
    order: {
        id: number;
        order_number: string;
        customer_id: number;
        notes: string | null;
        status: OrderStatus;
        payment_status: PaymentStatus;
        items: { account_id: number | null; account_username: string; account_type: string | null; unit_price: number }[];
    };
    customers: CustomerOption[];
    accounts: SelectAccountOption[];
    canEditItems: boolean;
}>();
</script>

<template>
    <Head :title="`Edit ${order.order_number}`" />

    <div>
        <Link :href="`/orders/${order.id}`" class="mb-4 inline-flex items-center gap-1.5 text-[12px] font-medium text-muted transition-colors hover:text-ink">
            <ArrowLeft class="size-3.5" aria-hidden="true" /> Kembali ke detail pesanan
        </Link>
        <PageHeader :title="`Edit ${order.order_number}`" description="Ubah pelanggan, catatan, dan akun pesanan. Akun hanya dapat diubah selama pesanan pending dan belum dibayar." />
    </div>

    <OrderForm mode="edit" :order="order" :customers="customers" :accounts="accounts" :can-edit-items="canEditItems" />
</template>
