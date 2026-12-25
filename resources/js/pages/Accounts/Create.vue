<script setup lang="ts">
import { ref } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import { ArrowLeft, ArrowRight, AtSign, Flame } from '@lucide/vue';
import PageHeader from '@/components/layout/PageHeader.vue';
import AccountForm from '@/pages/Accounts/Form.vue';
import type { AccountCategory } from '@/types';

const selected = ref<AccountCategory | null>(null);
</script>

<template>
    <Head title="Tambah akun" />

    <div>
        <Link href="/accounts" class="mb-4 inline-flex items-center gap-1.5 text-[12px] font-medium text-muted transition-colors hover:text-ink">
            <ArrowLeft class="size-3.5" aria-hidden="true" /> Kembali ke akun tersedia
        </Link>
        <PageHeader
            title="Tambah akun"
            :description="selected ? 'Lengkapi detail akun baru. Kode akun dibuat otomatis.' : 'Pilih kategori akun yang ingin ditambahkan ke inventaris.'"
        />
    </div>

    <div v-if="!selected" class="grid grid-cols-1 gap-4 md:grid-cols-2">
        <button
            type="button"
            class="panel flex cursor-pointer flex-col gap-4 p-5 text-left transition-colors hover:border-violet/50 hover:bg-panel-2 lg:p-6"
            @click="selected = 'discord'"
        >
            <span class="flex size-11 shrink-0 items-center justify-center rounded-[9px] border border-violet/20 bg-violet/10 text-violet">
                <AtSign class="size-5" aria-hidden="true" />
            </span>
            <span>
                <span class="block font-display text-[15px] font-semibold text-ink">Akun Discord</span>
                <span class="mt-1 block text-[12px] leading-5 text-muted">Username Discord, email Gmail, password, umur akun, dan catatan.</span>
            </span>
            <span class="mt-auto inline-flex items-center gap-1.5 text-[12px] font-medium text-lime">
                Lanjutkan <ArrowRight class="size-3.5" aria-hidden="true" />
            </span>
        </button>

        <button
            type="button"
            class="panel flex cursor-pointer flex-col gap-4 p-5 text-left transition-colors hover:border-lime/50 hover:bg-panel-2 lg:p-6"
            @click="selected = 'free_fire'"
        >
            <span class="flex size-11 shrink-0 items-center justify-center rounded-[9px] border border-lime/20 bg-lime/10 text-lime">
                <Flame class="size-5" aria-hidden="true" />
            </span>
            <span>
                <span class="block font-display text-[15px] font-semibold text-ink">Akun Free Fire</span>
                <span class="mt-1 block text-[12px] leading-5 text-muted">Email login, status bind, email bind, deskripsi, dan screenshot spesifikasi.</span>
            </span>
            <span class="mt-auto inline-flex items-center gap-1.5 text-[12px] font-medium text-lime">
                Lanjutkan <ArrowRight class="size-3.5" aria-hidden="true" />
            </span>
        </button>
    </div>

    <template v-else>
        <div class="mb-4">
            <button type="button" class="inline-flex cursor-pointer items-center gap-1.5 text-[12px] font-medium text-muted transition-colors hover:text-ink" @click="selected = null">
                <ArrowLeft class="size-3.5" aria-hidden="true" /> Ganti kategori akun
            </button>
        </div>
        <AccountForm mode="create" :category="selected" />
    </template>
</template>
