<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ArrowLeft } from '@lucide/vue';
import PageHeader from '@/components/layout/PageHeader.vue';
import AccountForm from '@/pages/Accounts/Form.vue';
</script>

<template>
    <Head title="Tambah akun" />

    <div>
        <Link href="/accounts" class="mb-4 inline-flex items-center gap-1.5 text-[12px] font-medium text-muted transition-colors hover:text-ink">
            <ArrowLeft class="size-3.5" aria-hidden="true" /> Kembali ke akun tersedia
        </Link>
        <PageHeader title="Tambah akun" description="Masukkan detail akun Discord baru ke inventaris. Kode akun dibuat otomatis." />
    </div>

    <AccountForm mode="create" />
</template>
