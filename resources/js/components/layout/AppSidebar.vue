<script setup lang="ts">
import { computed, type Component } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import {
    Boxes,
    ChartColumn,
    ChevronLeft,
    ChevronRight,
    History,
    LayoutDashboard,
    LifeBuoy,
    ReceiptText,
    Settings,
    Users,
    WalletCards,
    X,
} from '@lucide/vue';
import { initials } from '@/lib/format';

const props = defineProps<{
    collapsed: boolean;
    mobileOpen: boolean;
    userName: string;
    userEmail: string;
}>();

const emit = defineEmits<{ toggleCollapse: []; closeMobile: [] }>();

const page = usePage();

interface NavItem {
    label: string;
    href: string;
    icon: Component;
}

const operationsNav: NavItem[] = [
    { label: 'Dashboard', href: '/', icon: LayoutDashboard },
    { label: 'Akun Tersedia', href: '/accounts', icon: Boxes },
    { label: 'Pesanan', href: '/orders', icon: ReceiptText },
    { label: 'Pelanggan', href: '/customers', icon: Users },
    { label: 'Transaksi', href: '/transactions', icon: WalletCards },
    { label: 'Tiket', href: '/tickets', icon: LifeBuoy },
    { label: 'Analitik', href: '/analytics', icon: ChartColumn },
];

const systemNav: NavItem[] = [
    { label: 'Log Aktivitas', href: '/activity-logs', icon: History },
    { label: 'Pengaturan', href: '/settings', icon: Settings },
];

const currentPath = computed(() => page.url.split('?')[0]);

function isActive(href: string): boolean {
    if (href === '/') {
        return currentPath.value === '/' || currentPath.value === '';
    }

    return currentPath.value === href || currentPath.value.startsWith(`${href}/`);
}

const showLabels = computed(() => !props.collapsed);
</script>

<template>
    <aside
        class="fixed inset-y-0 left-0 z-40 flex w-[248px] flex-col border-r border-line bg-sidebar transition-[transform,width] duration-200 ease-[cubic-bezier(0.2,0,0,1)]"
        :class="[
            collapsed ? 'lg:w-[72px]' : 'lg:w-[248px]',
            mobileOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0',
        ]"
        aria-label="Navigasi samping"
    >
        <div class="flex h-14 shrink-0 items-center justify-between border-b border-line px-4" :class="collapsed ? 'lg:justify-center lg:px-2' : ''">
            <Link href="/" class="flex items-center gap-2.5 rounded-md" aria-label="GUILD//OPS — Dashboard">
                <svg width="26" height="26" viewBox="0 0 26 26" fill="none" aria-hidden="true" class="shrink-0">
                    <rect x="1" y="1" width="24" height="24" rx="6" fill="#171C22" stroke="#3C4552" stroke-width="1.5" />
                    <path d="M8 8.5L11.5 13L8 17.5" stroke="#C6F36B" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                    <path d="M14 8.5L17.5 13L14 17.5" stroke="#9B8AFF" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                </svg>
                <span class="font-display text-[17px] font-bold tracking-[-0.02em] text-ink" :class="collapsed ? 'lg:hidden' : ''">
                    GUILD<span class="text-lime">//</span>OPS
                </span>
            </Link>
            <button
                type="button"
                class="inline-flex size-10 items-center justify-center rounded-md text-muted transition-colors hover:bg-panel-2 hover:text-ink lg:hidden"
                aria-label="Tutup menu"
                @click="emit('closeMobile')"
            >
                <X class="size-5" aria-hidden="true" />
            </button>
        </div>

        <nav class="flex flex-1 flex-col gap-1 overflow-y-auto px-3 py-4" aria-label="Navigasi utama">
            <p class="mb-1 px-2 font-mono text-[10px] font-medium tracking-[0.14em] text-muted/80 uppercase" :class="showLabels ? '' : 'lg:hidden'">Operasional</p>

            <Link
                v-for="item in operationsNav"
                :key="item.href"
                :href="item.href"
                :title="item.label"
                :aria-current="isActive(item.href) ? 'page' : undefined"
                class="flex min-h-10 items-center gap-3 rounded-control border px-2.5 py-2 text-[13px] font-medium transition-colors duration-150"
                :class="[
                    isActive(item.href)
                        ? 'border-lime/25 bg-lime/10 text-lime'
                        : 'border-transparent text-muted hover:bg-panel-2 hover:text-ink',
                    collapsed ? 'lg:justify-center lg:px-0' : '',
                ]"
            >
                <component :is="item.icon" class="size-[18px] shrink-0" :stroke-width="1.8" aria-hidden="true" />
                <span :class="collapsed ? 'lg:hidden' : ''">{{ item.label }}</span>
            </Link>

            <p class="mt-5 mb-1 px-2 font-mono text-[10px] font-medium tracking-[0.14em] text-muted/80 uppercase" :class="showLabels ? '' : 'lg:hidden'">Sistem</p>

            <Link
                v-for="item in systemNav"
                :key="item.href"
                :href="item.href"
                :title="item.label"
                :aria-current="isActive(item.href) ? 'page' : undefined"
                class="flex min-h-10 items-center gap-3 rounded-control border px-2.5 py-2 text-[13px] font-medium transition-colors duration-150"
                :class="[
                    isActive(item.href)
                        ? 'border-lime/25 bg-lime/10 text-lime'
                        : 'border-transparent text-muted hover:bg-panel-2 hover:text-ink',
                    collapsed ? 'lg:justify-center lg:px-0' : '',
                ]"
            >
                <component :is="item.icon" class="size-[18px] shrink-0" :stroke-width="1.8" aria-hidden="true" />
                <span :class="collapsed ? 'lg:hidden' : ''">{{ item.label }}</span>
            </Link>
        </nav>

        <div class="flex flex-col gap-2 border-t border-line p-3">
            <Link
                href="/profile"
                class="flex items-center gap-2.5 rounded-control border border-line bg-panel px-2.5 py-2 transition-colors hover:border-line-strong"
                :class="collapsed ? 'lg:justify-center lg:px-0' : ''"
                :title="`${userName} — Profil`"
            >
                <span class="relative flex size-8 shrink-0 items-center justify-center rounded-[6px] border border-lime/20 bg-lime/10 font-mono text-[11px] font-medium text-lime">
                    {{ initials(userName) }}
                    <span class="absolute -right-0.5 -bottom-0.5 size-2.5 rounded-full border-2 border-panel bg-success" aria-hidden="true"></span>
                </span>
                <span class="min-w-0" :class="collapsed ? 'lg:hidden' : ''">
                    <span class="block truncate text-[12px] font-semibold text-ink">{{ userName }}</span>
                    <span class="block truncate font-mono text-[10px] text-muted">Administrator</span>
                </span>
            </Link>

            <button
                type="button"
                class="hidden h-9 cursor-pointer items-center justify-between rounded-control px-2.5 text-[12px] text-muted transition-colors hover:bg-panel-2 hover:text-ink lg:flex"
                :class="collapsed ? 'justify-center px-0' : ''"
                :aria-label="collapsed ? 'Perluas sidebar' : 'Ciutkan sidebar'"
                @click="emit('toggleCollapse')"
            >
                <span :class="collapsed ? 'lg:hidden' : ''">Ciutkan sidebar</span>
                <ChevronRight v-if="collapsed" class="size-4" aria-hidden="true" />
                <ChevronLeft v-else class="size-4" aria-hidden="true" />
            </button>
        </div>
    </aside>
</template>
