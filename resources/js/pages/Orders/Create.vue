<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ArrowLeft } from '@lucide/vue';
import PageHeader from '@/components/layout/PageHeader.vue';
import OrderForm from '@/pages/Orders/Form.vue';
import type { CustomerOption, SelectAccountOption } from '@/types';

defineProps<{
    customers: CustomerOption[];
    accounts: SelectAccountOption[];
    selectedCustomerId?: number | null;
}>();
</script>

<template>
    <Head title="Buat pesanan" />

    <div>
        <Link href="/orders" class="mb-4 inline-flex items-center gap-1.5 text-[12px] font-medium text-muted transition-colors hover:text-ink">
            <ArrowLeft class="size-3.5" aria-hidden="true" /> Kembali ke pesanan
        </Link>
        <PageHeader title="Buat pesanan" description="Pilih akun tersedia untuk dipesan. Akun akan direservasi dan harga dikunci sebagai snapshot saat disimpan." />
    </div>

    <OrderForm mode="create" :customers="customers" :accounts="accounts" :selected-customer-id="selectedCustomerId" />
</template>
