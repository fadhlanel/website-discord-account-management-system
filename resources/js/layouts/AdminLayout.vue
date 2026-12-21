<script setup lang="ts">
import { computed, onMounted, ref, watch } from 'vue';
import { usePage } from '@inertiajs/vue3';
import AppSidebar from '@/components/layout/AppSidebar.vue';
import AppTopbar from '@/components/layout/AppTopbar.vue';
import ToastStack from '@/components/ui/ToastStack.vue';
import { useToast } from '@/composables/useToast';
import type { SharedPageProps } from '@/types';

const page = usePage<SharedPageProps>();
const user = computed(() => page.props.auth.user);

const collapsed = ref(false);
const mobileOpen = ref(false);

onMounted(() => {
    collapsed.value = window.localStorage.getItem('guildops.sidebar.collapsed') === '1';
});

function toggleCollapse(): void {
    collapsed.value = !collapsed.value;
    window.localStorage.setItem('guildops.sidebar.collapsed', collapsed.value ? '1' : '0');
}

watch(
    () => page.url,
    () => {
        mobileOpen.value = false;
    },
);

const toast = useToast();

watch(
    () => [page.props.flash?.success, page.props.flash?.error] as const,
    ([success, error]) => {
        if (success) {
            toast.success(success);
        }

        if (error) {
            toast.error(error);
        }
    },
    { immediate: true },
);
</script>

<template>
    <div class="min-h-screen bg-canvas">
        <div v-if="mobileOpen" class="fixed inset-0 z-30 bg-black/60 lg:hidden" aria-hidden="true" @click="mobileOpen = false"></div>

        <AppSidebar
            :collapsed="collapsed"
            :mobile-open="mobileOpen"
            :user-name="user?.name ?? 'Administrator'"
            :user-email="user?.email ?? ''"
            @toggle-collapse="toggleCollapse"
            @close-mobile="mobileOpen = false"
        />

        <div class="flex min-h-screen flex-col transition-[padding] duration-200" :class="collapsed ? 'lg:pl-[72px]' : 'lg:pl-[248px]'">
            <AppTopbar @open-mobile="mobileOpen = true" />

            <main class="mx-auto flex w-full max-w-[1440px] flex-1 flex-col gap-6 px-4 py-6 lg:px-7 lg:py-7">
                <slot />
            </main>
        </div>

        <ToastStack />
    </div>
</template>
