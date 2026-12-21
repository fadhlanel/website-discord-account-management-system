<script setup lang="ts">
import { Boxes, LifeBuoy, ReceiptText } from '@lucide/vue';

const features = [
    { icon: Boxes, title: 'Stok akun Discord', text: 'Kelola stok akun beserta kredensial, umur akun, dan status ketersediaan.' },
    { icon: ReceiptText, title: 'Pesanan & pembayaran', text: 'Catat pesanan, verifikasi pembayaran manual, dan jaga riwayat tetap utuh.' },
    { icon: LifeBuoy, title: 'Tiket dukungan', text: 'Respons keluhan pelanggan dengan riwayat percakapan yang rapi.' },
];
</script>

<template>
    <div class="relative flex min-h-screen flex-col overflow-hidden bg-canvas lg:flex-row">
        <div
            class="pointer-events-none absolute inset-0 opacity-[0.35]"
            aria-hidden="true"
            style="background-image: linear-gradient(to right, #1a2027 1px, transparent 1px), linear-gradient(to bottom, #1a2027 1px, transparent 1px); background-size: 56px 56px; mask-image: radial-gradient(ellipse 80% 60% at 20% 30%, black, transparent 75%);"
        ></div>

        <section class="relative z-10 flex flex-col justify-between gap-10 px-6 py-8 lg:w-[46%] lg:max-w-[620px] lg:px-14 lg:py-12">
            <div class="flex items-center gap-2.5">
                <svg width="28" height="28" viewBox="0 0 26 26" fill="none" aria-hidden="true">
                    <rect x="1" y="1" width="24" height="24" rx="6" fill="#171C22" stroke="#3C4552" stroke-width="1.5" />
                    <path d="M8 8.5L11.5 13L8 17.5" stroke="#C6F36B" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                    <path d="M14 8.5L17.5 13L14 17.5" stroke="#9B8AFF" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                </svg>
                <span class="font-display text-[18px] font-bold tracking-[-0.02em] text-ink">GUILD<span class="text-lime">//</span>OPS</span>
            </div>

            <div class="hidden flex-col gap-6 lg:flex">
                <h1 class="max-w-[15ch] font-display text-[38px] leading-[1.08] font-semibold tracking-[-0.03em] text-ink text-balance">
                    Kendalikan operasional bisnis Discord Anda.
                </h1>
                <p class="max-w-[48ch] text-[14px] leading-6 text-muted">
                    Satu panel untuk stok akun, pesanan, pelanggan, transaksi, dan tiket dukungan. Dibangun untuk tim yang bekerja cepat tanpa kehilangan jejak.
                </p>

                <ul class="mt-2 flex flex-col gap-4">
                    <li v-for="feature in features" :key="feature.title" class="flex items-start gap-3">
                        <span class="mt-0.5 flex size-8 shrink-0 items-center justify-center rounded-[7px] border border-line bg-panel text-lime">
                            <component :is="feature.icon" class="size-4" :stroke-width="1.8" aria-hidden="true" />
                        </span>
                        <div>
                            <p class="text-[13px] font-medium text-ink">{{ feature.title }}</p>
                            <p class="mt-0.5 max-w-[46ch] text-[12px] leading-5 text-muted">{{ feature.text }}</p>
                        </div>
                    </li>
                </ul>
            </div>

            <p class="hidden font-mono text-[11px] text-muted/80 lg:block">GUILD//OPS Control Panel — akses khusus administrator</p>
        </section>

        <section class="relative z-10 flex flex-1 items-center justify-center px-4 py-10 sm:px-6 lg:px-10">
            <div class="w-full max-w-[420px]">
                <slot />
            </div>
        </section>
    </div>
</template>
