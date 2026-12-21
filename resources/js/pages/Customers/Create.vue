<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ArrowLeft } from '@lucide/vue';
import PageHeader from '@/components/layout/PageHeader.vue';
import CustomerForm from '@/pages/Customers/Form.vue';
</script>

<template>
    <Head title="Tambah pelanggan" />

    <div>
        <Link href="/customers" class="mb-4 inline-flex items-center gap-1.5 text-[12px] font-medium text-muted transition-colors hover:text-ink">
            <ArrowLeft class="size-3.5" aria-hidden="true" /> Kembali ke pelanggan
        </Link>
        <PageHeader title="Tambah pelanggan" description="Daftarkan pelanggan baru agar pesanan dan tiket dapat tercatat atas namanya." />
    </div>

    <CustomerForm mode="create" />
</template>
