<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import { Bell, LogOut, Menu, Search, Settings, UserRound } from '@lucide/vue';
import UiDropdown from '@/components/ui/UiDropdown.vue';
import { initials } from '@/lib/format';
import type { SharedPageProps } from '@/types';

const emit = defineEmits<{ openMobile: [] }>();

const page = usePage<SharedPageProps>();
const user = computed(() => page.props.auth.user);
const searchQuery = ref('');
const searchInput = ref<HTMLInputElement | null>(null);

const rootLabels: Record<string, string> = {
    accounts: 'Akun Tersedia',
    orders: 'Pesanan',
    customers: 'Pelanggan',
    transactions: 'Transaksi',
    tickets: 'Tiket',
    analytics: 'Analitik',
    'activity-logs': 'Log Aktivitas',
    settings: 'Pengaturan',
    profile: 'Profil',
    search: 'Pencarian',
};

const crumbs = computed<string[]>(() => {
    const path = page.url.split('?')[0];
    const segments = path.split('/').filter(Boolean);

    if (segments.length === 0) {
        return ['Dashboard'];
    }

    const root = rootLabels[segments[0]] ?? segments[0];
    const result = [root];

    if (segments[1] === 'create') {
        result.push('Tambah');
    } else if (segments[1] === 'edit') {
        result.push('Edit');
    } else if (segments[1] && segments[0] !== 'search') {
        result.push(`#${segments[1]}`);
    }

    return result;
});

function submitSearch(): void {
    const query = searchQuery.value.trim();

    if (query === '') {
        return;
    }

    router.get('/search', { q: query }, { preserveState: false });
}

function focusSearch(event: KeyboardEvent): void {
    if ((event.metaKey || event.ctrlKey) && event.key.toLowerCase() === 'k') {
        event.preventDefault();
        searchInput.value?.focus();
    }
}

function logout(): void {
    router.post('/logout');
}

watch(
    () => page.url,
    () => {
        const url = new URL(page.url, window.location.origin);
        searchQuery.value = url.pathname === '/search' ? (url.searchParams.get('q') ?? '') : '';
    },
    { immediate: true },
);

onMounted(() => window.addEventListener('keydown', focusSearch));
onBeforeUnmount(() => window.removeEventListener('keydown', focusSearch));
</script>

<template>
    <header class="sticky top-0 z-30 flex h-14 items-center justify-between gap-3 border-b border-line bg-canvas/95 px-4 backdrop-blur-sm lg:px-6">
        <div class="flex min-w-0 items-center gap-3">
            <button
                type="button"
                class="inline-flex size-10 items-center justify-center rounded-control border border-line bg-panel text-ink transition-colors hover:border-line-strong lg:hidden"
                aria-label="Buka menu navigasi"
                @click="emit('openMobile')"
            >
                <Menu class="size-5" aria-hidden="true" />
            </button>

            <nav aria-label="Breadcrumb" class="flex min-w-0 items-center gap-2 text-[12px]">
                <span class="hidden font-mono text-[11px] tracking-wide text-muted sm:inline">GUILD//OPS</span>
                <span class="hidden text-muted/60 sm:inline" aria-hidden="true">/</span>
                <template v-for="(crumb, index) in crumbs" :key="crumb">
                    <span v-if="index > 0" class="text-muted/50" aria-hidden="true">/</span>
                    <span
                        class="truncate"
                        :class="index === crumbs.length - 1 ? 'font-medium text-ink' : 'text-muted'"
                        :aria-current="index === crumbs.length - 1 ? 'page' : undefined"
                    >
                        {{ crumb }}
                    </span>
                </template>
            </nav>
        </div>

        <div class="flex items-center gap-2">
            <form class="hidden h-9 w-64 items-center gap-2 rounded-control border border-line bg-panel px-3 transition-colors focus-within:border-lime md:flex lg:w-80" role="search" @submit.prevent="submitSearch">
                <Search class="size-4 shrink-0 text-muted" aria-hidden="true" />
                <input
                    ref="searchInput"
                    v-model="searchQuery"
                    type="search"
                    aria-label="Pencarian global"
                    placeholder="Cari akun, pesanan, pelanggan..."
                    class="h-full w-full border-0 bg-transparent p-0 text-[12px] text-ink placeholder:text-muted/75 focus:ring-0 focus:outline-none"
                />
                <kbd class="hidden shrink-0 rounded-[4px] border border-line bg-inset px-1.5 py-0.5 font-mono text-[10px] text-muted lg:inline">Ctrl K</kbd>
            </form>

            <Link
                href="/activity-logs"
                class="inline-flex size-9 items-center justify-center rounded-control border border-line bg-panel text-muted transition-colors hover:border-line-strong hover:text-ink"
                aria-label="Lihat log aktivitas terbaru"
            >
                <Bell class="size-[17px]" aria-hidden="true" />
            </Link>

            <UiDropdown v-if="user" width="w-60" trigger-class="inline-flex h-9 cursor-pointer items-center gap-2 rounded-control border border-line bg-panel px-2 transition-colors hover:border-line-strong">
                <template #trigger>
                    <span class="flex size-6 items-center justify-center rounded-[5px] bg-lime/10 font-mono text-[10px] font-medium text-lime">
                        {{ initials(user.name) }}
                    </span>
                    <span class="hidden max-w-[120px] truncate text-[12px] font-medium text-ink sm:inline">{{ user.name }}</span>
                </template>
                <template #menu>
                    <div class="border-b border-line px-2.5 py-2">
                        <p class="truncate text-[12px] font-semibold text-ink">{{ user.name }}</p>
                        <p class="truncate font-mono text-[11px] text-muted">{{ user.email }}</p>
                    </div>
                    <Link href="/profile" class="mt-1 flex items-center gap-2.5 rounded-[6px] px-2.5 py-2 text-[12px] text-muted transition-colors hover:bg-panel-2 hover:text-ink" role="menuitem">
                        <UserRound class="size-4" aria-hidden="true" /> Profil Saya
                    </Link>
                    <Link href="/settings" class="flex items-center gap-2.5 rounded-[6px] px-2.5 py-2 text-[12px] text-muted transition-colors hover:bg-panel-2 hover:text-ink" role="menuitem">
                        <Settings class="size-4" aria-hidden="true" /> Pengaturan
                    </Link>
                    <button
                        type="button"
                        class="mt-1 flex w-full cursor-pointer items-center gap-2.5 rounded-[6px] border-t border-line px-2.5 py-2 pt-2.5 text-left text-[12px] text-muted transition-colors hover:bg-danger/10 hover:text-danger"
                        role="menuitem"
                        @click="logout"
                    >
                        <LogOut class="size-4" aria-hidden="true" /> Keluar
                    </button>
                </template>
            </UiDropdown>
        </div>
    </header>
</template>
