<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ArrowLeft } from '@lucide/vue';
import PageHeader from '@/components/layout/PageHeader.vue';
import CustomerForm from '@/pages/Customers/Form.vue';

import type { CustomerSource } from '@/types';

defineProps<{
    customer: {
        id: number;
        name: string;
        email: string | null;
        phone: string | null;
        discord_id: string | null;
        discord_username: string | null;
        source: CustomerSource;
        notes: string | null;
    };
}>();
</script>

<template>
    <Head :title="`Edit ${customer.name}`" />

    <div>
        <Link :href="`/customers/${customer.id}`" class="mb-4 inline-flex items-center gap-1.5 text-[12px] font-medium text-muted transition-colors hover:text-ink">
            <ArrowLeft class="size-3.5" aria-hidden="true" /> Kembali ke detail pelanggan
        </Link>
        <PageHeader :title="`Edit ${customer.name}`" description="Perbarui kontak dan catatan internal pelanggan." />
    </div>

    <CustomerForm mode="edit" :customer="customer" />
</template>
