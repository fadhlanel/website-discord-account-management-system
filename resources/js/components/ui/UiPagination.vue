<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ChevronLeft, ChevronRight } from '@lucide/vue';
import { computed } from 'vue';

interface PaginationLink {
    url: string | null;
    label: string;
    active: boolean;
}

const props = defineProps<{
    from: number | null;
    to: number | null;
    total: number;
    prevUrl: string | null;
    nextUrl: string | null;
    links: PaginationLink[];
}>();

const pages = computed(() => props.links.slice(1, -1));
</script>

<template>
    <div class="flex flex-col gap-3 pt-1 sm:flex-row sm:items-center sm:justify-between">
        <p class="text-[12px] text-muted tabular-nums">
            <template v-if="total > 0">Menampilkan {{ from }}–{{ to }} dari {{ total }} data</template>
            <template v-else>Tidak ada data</template>
        </p>
        <nav v-if="total > 0" class="flex flex-wrap items-center gap-1.5" aria-label="Navigasi halaman">
            <Link
                v-if="prevUrl"
                :href="prevUrl"
                preserve-scroll
                class="inline-flex h-8 items-center gap-1 rounded-[6px] border border-line bg-panel px-3 text-[12px] font-medium text-ink transition-colors hover:border-line-strong"
            >
                <ChevronLeft class="size-3.5" aria-hidden="true" /> Sebelumnya
            </Link>
            <span
                v-else
                class="inline-flex h-8 cursor-not-allowed items-center gap-1 rounded-[6px] border border-line bg-panel px-3 text-[12px] font-medium text-muted opacity-60"
            >
                <ChevronLeft class="size-3.5" aria-hidden="true" /> Sebelumnya
            </span>

            <template v-for="(link, index) in pages" :key="index">
                <Link
                    v-if="link.url && !link.active"
                    :href="link.url"
                    preserve-scroll
                    class="inline-flex h-8 min-w-8 items-center justify-center rounded-[6px] border border-line bg-panel px-2 font-mono text-[12px] text-muted transition-colors hover:border-line-strong hover:text-ink"
                >
                    {{ link.label }}
                </Link>
                <span
                    v-else-if="link.active"
                    aria-current="page"
                    class="inline-flex h-8 min-w-8 items-center justify-center rounded-[6px] border border-lime/40 bg-lime/10 px-2 font-mono text-[12px] font-medium text-lime"
                >
                    {{ link.label }}
                </span>
                <span v-else class="inline-flex h-8 min-w-8 items-center justify-center px-1 font-mono text-[12px] text-muted">…</span>
            </template>

            <Link
                v-if="nextUrl"
                :href="nextUrl"
                preserve-scroll
                class="inline-flex h-8 items-center gap-1 rounded-[6px] border border-line bg-panel px-3 text-[12px] font-medium text-ink transition-colors hover:border-line-strong"
            >
                Berikutnya <ChevronRight class="size-3.5" aria-hidden="true" />
            </Link>
            <span
                v-else
                class="inline-flex h-8 cursor-not-allowed items-center gap-1 rounded-[6px] border border-line bg-panel px-3 text-[12px] font-medium text-muted opacity-60"
            >
                Berikutnya <ChevronRight class="size-3.5" aria-hidden="true" />
            </span>
        </nav>
    </div>
</template>
