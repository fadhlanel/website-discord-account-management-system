<script setup lang="ts">
import { computed } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import { ArrowLeft } from '@lucide/vue';
import PageHeader from '@/components/layout/PageHeader.vue';
import AccountForm from '@/pages/Accounts/Form.vue';
import type { AccountItem } from '@/types';

const props = defineProps<{ account: AccountItem }>();
const title = computed(() => props.account.discord_username || props.account.email || props.account.code);
</script>

<template>
    <Head :title="`Edit ${title}`" />

    <div>
        <Link :href="`/accounts/${account.id}`" class="mb-4 inline-flex items-center gap-1.5 text-[12px] font-medium text-muted transition-colors hover:text-ink">
            <ArrowLeft class="size-3.5" aria-hidden="true" /> Kembali ke detail akun
        </Link>
        <PageHeader :title="`Edit ${title}`" description="Perbarui informasi akun. Perubahan harga tidak memengaruhi snapshot pesanan lama." />
    </div>

    <AccountForm mode="edit" :account="account" />
</template>
