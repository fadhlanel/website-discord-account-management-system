<script setup lang="ts">
import { computed, ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { ArrowLeft, AtSign, Calendar, Copy, Download, Eye, EyeOff, FileArchive, Flame, KeyRound, Mail, Pencil, ReceiptText, Trash2, TrendingUp } from '@lucide/vue';
import PageHeader from '@/components/layout/PageHeader.vue';
import ConfirmDialog from '@/components/ui/ConfirmDialog.vue';
import StatusBadge from '@/components/ui/StatusBadge.vue';
import UiBadge from '@/components/ui/UiBadge.vue';
import UiButton from '@/components/ui/UiButton.vue';
import UiEmptyState from '@/components/ui/UiEmptyState.vue';
import { useToast } from '@/composables/useToast';
import { formatCurrency, formatDate, formatDateTime, formatNumber } from '@/lib/format';
import type { AccountItem, AccountScreenshotItem } from '@/types';

const props = defineProps<{
    account: AccountItem;
    screenshots: AccountScreenshotItem[];
    screenshotsZipUrl: string | null;
    recentOrderItems: {
        id: number;
        order_id: number;
        order_number: string | null;
        unit_price: number;
        line_total: number;
        created_at: string | null;
    }[];
    stats: { ordersCount: number; revenue: number };
}>();

const toast = useToast();
const deleteOpen = ref(false);
const deleting = ref(false);
const credentials = ref<{ email_password: string | null; discord_password: string | null; bind_email_password: string | null } | null>(null);
const loadingCredentials = ref(false);

const isFreeFire = computed(() => props.account.category === 'free_fire');
const title = computed(() => props.account.discord_username || props.account.email || props.account.code);
const bindStatusLabel = computed(() => (props.account.bind_status === 'active' ? 'Sudah bind' : 'Belum bind'));
const bindModeLabel = computed(() => (props.account.bind_mode === 'sepaket' ? 'Sepaket' : props.account.bind_mode === 'tidak_sepaket' ? 'Tidak sepaket' : '—'));
const revealed = computed(() => credentials.value !== null);
const displayPassword = (value: string | null | undefined): string => (revealed.value ? (value || '—') : '••••••••••');

async function toggleCredentials(): Promise<void> {
    if (credentials.value) {
        credentials.value = null;
        return;
    }

    loadingCredentials.value = true;

    try {
        const response = await fetch(`/accounts/${props.account.id}/credentials`, {
            headers: { Accept: 'application/json' },
            credentials: 'same-origin',
        });

        if (!response.ok) {
            throw new Error('request failed');
        }

        credentials.value = (await response.json()) as { email_password: string | null; discord_password: string | null; bind_email_password: string | null };
    } catch {
        toast.error('Gagal memuat kredensial akun.');
    } finally {
        loadingCredentials.value = false;
    }
}

async function copyValue(value: string | null | undefined, label: string): Promise<void> {
    if (!value) return;

    try {
        await navigator.clipboard.writeText(value);
        toast.success(`${label} disalin ke clipboard.`);
    } catch {
        toast.error('Gagal menyalin ke clipboard.');
    }
}

function destroy(): void {
    router.delete(`/accounts/${props.account.id}`, {
        onStart: () => (deleting.value = true),
        onFinish: () => {
            deleting.value = false;
            deleteOpen.value = false;
        },
    });
}
</script>

<template>
    <Head :title="title" />

    <div>
        <Link href="/accounts" class="mb-4 inline-flex items-center gap-1.5 text-[12px] font-medium text-muted transition-colors hover:text-ink">
            <ArrowLeft class="size-3.5" aria-hidden="true" /> Kembali ke akun tersedia
        </Link>

        <PageHeader :title="title" :description="`${account.code} · ${account.account_type}`">
            <template #actions>
                <UiButton variant="secondary" :href="`/accounts/${account.id}/edit`"><Pencil class="size-4" aria-hidden="true" /> Edit akun</UiButton>
                <UiButton variant="danger" @click="deleteOpen = true"><Trash2 class="size-4" aria-hidden="true" /> Hapus</UiButton>
            </template>
        </PageHeader>
    </div>

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-12">
        <section class="panel overflow-hidden xl:col-span-8">
            <header class="flex flex-wrap items-center justify-between gap-3 border-b border-line px-5 py-4">
                <div class="flex items-center gap-3">
                    <span
                        class="flex size-11 shrink-0 items-center justify-center rounded-[9px] border"
                        :class="isFreeFire ? 'border-lime/20 bg-lime/10 text-lime' : 'border-violet/20 bg-violet/10 text-violet'"
                    >
                        <Flame v-if="isFreeFire" class="size-5" aria-hidden="true" />
                        <AtSign v-else class="size-5" aria-hidden="true" />
                    </span>
                    <div>
                        <h2 class="font-display text-[15px] font-semibold text-ink">Detail akun</h2>
                        <p class="mt-0.5 text-[12px] text-muted">{{ isFreeFire ? 'Data inventaris dan kredensial akun Free Fire.' : 'Data inventaris dan kredensial akun Discord.' }}</p>
                    </div>
                </div>
                <StatusBadge kind="account" :value="account.status" />
            </header>

            <div class="flex flex-col gap-5 p-5 lg:p-6">
                <dl class="grid grid-cols-2 gap-px overflow-hidden rounded-control border border-line bg-line sm:grid-cols-4">
                    <div class="bg-panel px-4 py-3">
                        <dt class="font-mono text-[10px] tracking-wide text-muted uppercase">Umur akun</dt>
                        <dd class="mt-1 text-[13px] font-medium text-ink">{{ account.account_age ?? '—' }}</dd>
                    </div>
                    <div class="bg-panel px-4 py-3">
                        <dt class="font-mono text-[10px] tracking-wide text-muted uppercase">Tipe</dt>
                        <dd class="mt-1 text-[13px] text-ink">{{ account.account_type }}</dd>
                    </div>
                    <div class="bg-panel px-4 py-3">
                        <dt class="font-mono text-[10px] tracking-wide text-muted uppercase">Harga</dt>
                        <dd class="mt-1 font-mono text-[14px] font-medium text-lime tabular-nums">{{ formatCurrency(account.price) }}</dd>
                    </div>
                    <div class="bg-panel px-4 py-3">
                        <dt class="font-mono text-[10px] tracking-wide text-muted uppercase">Akun dibuat</dt>
                        <dd class="mt-1 text-[13px] text-ink">{{ formatDate(account.account_created_at) }}</dd>
                    </div>
                </dl>

                <div class="rounded-control border border-line">
                    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-line px-4 py-3">
                        <div class="flex items-center gap-2.5">
                            <KeyRound class="size-4 text-lime" aria-hidden="true" />
                            <div>
                                <p class="text-[13px] font-medium text-ink">Kredensial akun</p>
                                <p class="text-[11px] text-muted">Setiap kali kredensial ditampilkan, aksi dicatat di log aktivitas.</p>
                            </div>
                        </div>
                        <UiButton variant="secondary" size="sm" :loading="loadingCredentials" @click="toggleCredentials">
                            <EyeOff v-if="revealed" class="size-3.5" aria-hidden="true" />
                            <Eye v-else class="size-3.5" aria-hidden="true" />
                            {{ revealed ? 'Sembunyikan' : 'Tampilkan kredensial' }}
                        </UiButton>
                    </div>

                    <dl class="divide-y divide-line">
                        <div class="flex items-start justify-between gap-3 px-4 py-3">
                            <dt class="flex items-center gap-2 text-[12px] text-muted"><Mail class="size-3.5" aria-hidden="true" /> {{ isFreeFire ? 'Email login' : 'Email (Gmail)' }}</dt>
                            <dd class="flex items-center gap-2 text-right">
                                <span class="font-mono text-[12px] break-all text-ink">{{ account.email || '—' }}</span>
                                <button v-if="account.email" type="button" class="inline-flex size-7 cursor-pointer items-center justify-center rounded-[6px] text-muted transition-colors hover:bg-panel-2 hover:text-ink" aria-label="Salin email" @click="copyValue(account.email, 'Email')">
                                    <Copy class="size-3.5" aria-hidden="true" />
                                </button>
                            </dd>
                        </div>
                        <div class="flex items-start justify-between gap-3 px-4 py-3">
                            <dt class="text-[12px] text-muted">{{ isFreeFire ? 'Password email login' : 'Password Gmail' }}</dt>
                            <dd class="flex items-center gap-2 text-right">
                                <span class="font-mono text-[12px] break-all text-ink">{{ displayPassword(credentials?.email_password) }}</span>
                                <button v-if="revealed && credentials?.email_password" type="button" class="inline-flex size-7 cursor-pointer items-center justify-center rounded-[6px] text-muted transition-colors hover:bg-panel-2 hover:text-ink" aria-label="Salin password Gmail" @click="copyValue(credentials?.email_password, 'Password Gmail')">
                                    <Copy class="size-3.5" aria-hidden="true" />
                                </button>
                            </dd>
                        </div>
                        <template v-if="!isFreeFire">
                            <div class="flex items-start justify-between gap-3 px-4 py-3">
                                <dt class="text-[12px] text-muted">Password Discord</dt>
                                <dd class="flex items-center gap-2 text-right">
                                    <span class="font-mono text-[12px] break-all text-ink">{{ displayPassword(credentials?.discord_password) }}</span>
                                    <button v-if="revealed && credentials?.discord_password" type="button" class="inline-flex size-7 cursor-pointer items-center justify-center rounded-[6px] text-muted transition-colors hover:bg-panel-2 hover:text-ink" aria-label="Salin password Discord" @click="copyValue(credentials?.discord_password, 'Password Discord')">
                                        <Copy class="size-3.5" aria-hidden="true" />
                                    </button>
                                </dd>
                            </div>
                        </template>
                        <template v-else>
                            <div class="flex items-start justify-between gap-3 px-4 py-3">
                                <dt class="text-[12px] text-muted">Status bind</dt>
                                <dd class="text-right text-[12px] text-ink">{{ bindStatusLabel }}</dd>
                            </div>
                            <template v-if="account.bind_status === 'active'">
                                <div class="flex items-start justify-between gap-3 px-4 py-3">
                                    <dt class="text-[12px] text-muted">Mode bind</dt>
                                    <dd class="text-right text-[12px] text-ink">{{ bindModeLabel }}</dd>
                                </div>
                                <div class="flex items-start justify-between gap-3 px-4 py-3">
                                    <dt class="text-[12px] text-muted">Email bind</dt>
                                    <dd class="flex items-center gap-2 text-right">
                                        <span class="font-mono text-[12px] break-all text-ink">{{ account.bind_email || '—' }}</span>
                                        <button v-if="account.bind_email" type="button" class="inline-flex size-7 cursor-pointer items-center justify-center rounded-[6px] text-muted transition-colors hover:bg-panel-2 hover:text-ink" aria-label="Salin email bind" @click="copyValue(account.bind_email, 'Email bind')">
                                            <Copy class="size-3.5" aria-hidden="true" />
                                        </button>
                                    </dd>
                                </div>
                                <div class="flex items-start justify-between gap-3 px-4 py-3">
                                    <dt class="text-[12px] text-muted">Password email bind</dt>
                                    <dd class="flex items-center gap-2 text-right">
                                        <span class="font-mono text-[12px] break-all text-ink">{{ displayPassword(credentials?.bind_email_password) }}</span>
                                        <button v-if="revealed && credentials?.bind_email_password" type="button" class="inline-flex size-7 cursor-pointer items-center justify-center rounded-[6px] text-muted transition-colors hover:bg-panel-2 hover:text-ink" aria-label="Salin password email bind" @click="copyValue(credentials?.bind_email_password, 'Password email bind')">
                                            <Copy class="size-3.5" aria-hidden="true" />
                                        </button>
                                    </dd>
                                </div>
                            </template>
                        </template>
                    </dl>
                </div>

                <div v-if="isFreeFire && screenshots.length" class="flex flex-col gap-3">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <h2 class="font-display text-[15px] font-semibold text-ink">Spesifikasi akun</h2>
                            <p class="mt-0.5 text-[12px] text-muted">{{ screenshots.length }} screenshot</p>
                        </div>
                        <UiButton v-if="screenshotsZipUrl" variant="secondary" size="sm" :href="screenshotsZipUrl"><FileArchive class="size-3.5" aria-hidden="true" /> Download semua (.zip)</UiButton>
                    </div>
                    <div class="grid grid-cols-2 gap-3 sm:grid-cols-3">
                        <div v-for="screenshot in screenshots" :key="screenshot.id" class="group overflow-hidden rounded-control border border-line bg-inset">
                            <a :href="screenshot.url" target="_blank" rel="noopener" class="block">
                                <img :src="screenshot.url" :alt="screenshot.name" class="aspect-video w-full object-cover transition-opacity group-hover:opacity-90" loading="lazy" />
                            </a>
                            <div class="flex items-center justify-between gap-2 border-t border-line px-3 py-2">
                                <span class="truncate text-[11px] text-muted">{{ screenshot.name }}</span>
                                <a :href="screenshot.download_url" class="inline-flex size-7 shrink-0 items-center justify-center rounded-[6px] text-muted transition-colors hover:bg-panel-2 hover:text-ink" :aria-label="`Download ${screenshot.name}`">
                                    <Download class="size-3.5" aria-hidden="true" />
                                </a>
                            </div>
                        </div>
                    </div>
                </div>

                <div>
                    <h2 class="font-display text-[15px] font-semibold text-ink">Catatan</h2>
                    <p v-if="account.notes" class="mt-1.5 max-w-[75ch] text-[13px] leading-6 whitespace-pre-line text-muted">{{ account.notes }}</p>
                    <p v-else class="mt-1.5 text-[12px] text-muted">Tidak ada catatan.</p>
                </div>

                <div class="flex flex-wrap items-center gap-2 border-t border-line pt-4 text-[11px] text-muted">
                    <span class="inline-flex items-center gap-1.5"><Calendar class="size-3.5" aria-hidden="true" /> Ditambahkan {{ formatDateTime(account.created_at) }}</span>
                    <span class="text-line-strong">·</span>
                    <span>Diperbarui {{ formatDateTime(account.updated_at) }}</span>
                </div>
            </div>
        </section>

        <aside class="flex flex-col gap-6 xl:col-span-4">
            <section class="panel flex flex-col gap-4 p-5 lg:p-6">
                <h2 class="font-display text-[15px] font-semibold text-ink">Riwayat penjualan</h2>
                <div class="grid grid-cols-1 gap-3">
                    <div class="flex items-center justify-between rounded-control border border-line bg-inset px-4 py-3">
                        <div class="flex items-center gap-2.5 text-[12px] text-muted">
                            <ReceiptText class="size-4 text-violet" aria-hidden="true" /> Jumlah pesanan
                        </div>
                        <span class="font-mono text-[14px] font-medium text-ink tabular-nums">{{ formatNumber(stats.ordersCount) }}</span>
                    </div>
                    <div class="flex items-center justify-between rounded-control border border-line bg-inset px-4 py-3">
                        <div class="flex items-center gap-2.5 text-[12px] text-muted">
                            <TrendingUp class="size-4 text-lime" aria-hidden="true" /> Nilai pesanan
                        </div>
                        <span class="font-mono text-[14px] font-medium text-lime tabular-nums">{{ formatCurrency(stats.revenue) }}</span>
                    </div>
                </div>
            </section>

            <section class="panel flex flex-col">
                <header class="border-b border-line px-5 py-4">
                    <h2 class="font-display text-[15px] font-semibold text-ink">Pesanan terbaru</h2>
                    <p class="mt-1 text-[12px] text-muted">Lima pesanan terakhir yang memuat akun ini.</p>
                </header>
                <ul v-if="recentOrderItems.length" class="divide-y divide-line">
                    <li v-for="item in recentOrderItems" :key="item.id" class="flex items-center justify-between gap-3 px-5 py-3">
                        <div class="min-w-0">
                            <Link v-if="item.order_number && item.order_id" :href="`/orders/${item.order_id}`" class="font-mono text-[12px] font-medium text-lime hover:underline hover:underline-offset-4">
                                {{ item.order_number }}
                            </Link>
                            <p class="mt-0.5 text-[11px] text-muted">{{ formatDateTime(item.created_at) }}</p>
                        </div>
                        <span class="shrink-0 font-mono text-[12px] text-ink tabular-nums">{{ formatCurrency(item.line_total) }}</span>
                    </li>
                </ul>
                <UiEmptyState v-else title="Belum ada pesanan" description="Akun ini belum pernah masuk ke pesanan pelanggan." />
            </section>
        </aside>
    </div>

    <ConfirmDialog
        :open="deleteOpen"
        title="Hapus akun?"
        :message="`Akun “${title}” akan dihapus dari inventaris. Riwayat pesanan lama tetap aman karena menyimpan snapshot username dan harga.`"
        confirm-label="Hapus akun"
        confirm-variant="danger"
        :loading="deleting"
        @update:open="deleteOpen = $event"
        @confirm="destroy"
    />
</template>
