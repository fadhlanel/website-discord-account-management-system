<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ArrowLeft } from '@lucide/vue';
import PageHeader from '@/components/layout/PageHeader.vue';
import AccountForm from '@/pages/Accounts/Form.vue';
import type { AccountItem } from '@/types';

defineProps<{ account: AccountItem }>();
</script>

<template>
    <Head :title="`Edit ${account.discord_username}`" />

    <div>
        <Link :href="`/accounts/${account.id}`" class="mb-4 inline-flex items-center gap-1.5 text-[12px] font-medium text-muted transition-colors hover:text-ink">
            <ArrowLeft class="size-3.5" aria-hidden="true" /> Kembali ke detail akun
        </Link>
        <PageHeader :title="`Edit ${account.discord_username}`" description="Perbarui informasi akun. Perubahan harga tidak memengaruhi snapshot pesanan lama." />
    </div>

    <AccountForm mode="edit" :account="account" />
</template>
