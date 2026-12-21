<script setup lang="ts">
import { computed } from 'vue';
import { useForm } from '@inertiajs/vue3';
import { Info, Plus, Trash2 } from '@lucide/vue';
import UiBadge from '@/components/ui/UiBadge.vue';
import UiButton from '@/components/ui/UiButton.vue';
import UiField from '@/components/ui/UiField.vue';
import UiSelect from '@/components/ui/UiSelect.vue';
import UiTextarea from '@/components/ui/UiTextarea.vue';
import { formatCurrency } from '@/lib/format';
import type { CustomerOption, OrderStatus, PaymentStatus, SelectAccountOption } from '@/types';

interface OrderItemSnapshot {
    account_id: number | null;
    account_username: string;
    account_type: string | null;
    unit_price: number;
}

const props = defineProps<{
    mode: 'create' | 'edit';
    customers: CustomerOption[];
    accounts: SelectAccountOption[];
    selectedCustomerId?: number | null;
    canEditItems?: boolean;
    order?: {
        id: number;
        order_number: string;
        customer_id: number;
        notes: string | null;
        status: OrderStatus;
        payment_status: PaymentStatus;
        items: OrderItemSnapshot[];
    };
}>();

interface EditableItem {
    account_id: number | null;
}

const itemsEditable = computed(() => props.mode === 'create' || props.canEditItems !== false);
const showItemEditor = computed(() => props.mode === 'create' || props.canEditItems === true);

const initialItems: EditableItem[] = props.order?.items?.length
    ? props.order.items.map((item) => ({ account_id: item.account_id }))
    : [{ account_id: null }];

const form = useForm({
    customer_id: (props.order?.customer_id ?? props.selectedCustomerId ?? null) as number | string | null,
    notes: props.order?.notes ?? '',
    items: initialItems,
});

const customerOptions = computed(() =>
    props.customers.map((customer) => ({
        value: customer.id,
        label: `${customer.name}${customer.email ? ` — ${customer.email}` : ''}`,
    })),
);

const accountMap = computed(() => new Map(props.accounts.map((account) => [account.id, account])));

function accountOptionLabel(account: SelectAccountOption): string {
    const parts = [account.discord_username, account.account_type];

    if (account.account_age) {
        parts.push(account.account_age);
    }

    return `${parts.join(' · ')} — ${formatCurrency(account.price)}`;
}

const allAccountOptions = computed(() =>
    props.accounts.map((account) => ({
        value: account.id,
        label: accountOptionLabel(account),
    })),
);

function optionsFor(index: number): { value: number; label: string }[] {
    const current = form.items[index]?.account_id ?? null;
    const usedElsewhere = new Set(
        form.items
            .filter((_, itemIndex) => itemIndex !== index)
            .map((item) => item.account_id)
            .filter((value): value is number => value !== null),
    );

    return allAccountOptions.value.filter((option) => option.value === current || !usedElsewhere.has(option.value));
}

function lineTotal(item: EditableItem): number {
    if (!item.account_id) return 0;

    return accountMap.value.get(Number(item.account_id))?.price ?? 0;
}

const estimate = computed(() => form.items.reduce((sum, item) => sum + lineTotal(item), 0));

const errors = computed(() => form.errors as Record<string, string | undefined>);

function itemError(index: number): string | undefined {
    return errors.value[`items.${index}.account_id`];
}

function addItem(): void {
    form.items.push({ account_id: null });
}

function removeItem(index: number): void {
    if (form.items.length > 1) {
        form.items.splice(index, 1);
    }
}

function submit(): void {
    if (props.mode === 'edit' && props.order) {
        form
            .transform((data) => ({
                customer_id: data.customer_id,
                notes: data.notes,
                ...(itemsEditable.value ? { items: data.items } : {}),
            }))
            .put(`/orders/${props.order.id}`, { preserveScroll: true });
        return;
    }

    form
        .transform((data) => ({
            customer_id: data.customer_id,
            notes: data.notes,
            items: data.items,
        }))
        .post('/orders', { preserveScroll: true });
}
</script>

<template>
    <form class="flex flex-col gap-6" novalidate @submit.prevent="submit">
        <div class="grid grid-cols-1 gap-6 xl:grid-cols-12">
            <div class="flex flex-col gap-6 xl:col-span-8">
                <section class="panel flex flex-col gap-5 p-5 lg:p-6">
                    <header>
                        <h2 class="font-display text-[15px] font-semibold text-ink">Pelanggan & catatan</h2>
                        <p class="mt-1 text-[12px] text-muted">Pilih pelanggan yang memesan. Catatan hanya terlihat oleh tim admin.</p>
                    </header>

                    <UiField label="Pelanggan" for-id="customer_id" :error="form.errors.customer_id" required>
                        <UiSelect id="customer_id" v-model="form.customer_id" :options="customerOptions" placeholder="Pilih pelanggan" required />
                        <p v-if="customers.length === 0" class="mt-1 text-[12px] text-warning">
                            Belum ada pelanggan. <a href="/customers/create" class="underline underline-offset-4">Tambahkan pelanggan terlebih dahulu</a>.
                        </p>
                    </UiField>

                    <UiField label="Catatan pesanan" for-id="notes" :error="form.errors.notes" hint="Opsional. Contoh: username Discord pembeli, permintaan khusus, atau catatan pengiriman.">
                        <UiTextarea id="notes" v-model="form.notes" :rows="3" placeholder="Tuliskan catatan untuk tim..." />
                    </UiField>
                </section>

                <section class="panel flex flex-col">
                    <header class="flex flex-wrap items-center justify-between gap-3 border-b border-line px-5 py-4 lg:px-6">
                        <div>
                            <h2 class="font-display text-[15px] font-semibold text-ink">Akun yang dipesan</h2>
                            <p class="mt-1 text-[12px] text-muted">Akun yang dipilih akan berstatus Reserved sampai pesanan dibayar atau dibatalkan.</p>
                        </div>
                        <UiBadge v-if="!itemsEditable" variant="warning">Akun terkunci</UiBadge>
                        <UiButton v-else-if="mode === 'create' || showItemEditor" variant="secondary" size="sm" @click="addItem">
                            <Plus class="size-3.5" aria-hidden="true" /> Tambah akun
                        </UiButton>
                    </header>

                    <div v-if="!showItemEditor && order" class="overflow-x-auto">
                        <table class="w-full min-w-[560px] border-collapse text-left">
                            <thead>
                                <tr>
                                    <th class="table-head">Akun</th>
                                    <th class="table-head">Tipe</th>
                                    <th class="table-head text-right">Harga</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-line">
                                <tr v-for="item in order.items" :key="`${item.account_id}-${item.account_username}`">
                                    <td class="table-cell text-[13px] text-ink">{{ item.account_username }}</td>
                                    <td class="table-cell text-[12px] text-muted">{{ item.account_type ?? '—' }}</td>
                                    <td class="table-cell text-right font-mono text-[12px] text-ink tabular-nums">{{ formatCurrency(item.unit_price) }}</td>
                                </tr>
                            </tbody>
                        </table>
                        <p class="flex items-start gap-2 border-t border-line px-5 py-3.5 text-[12px] leading-5 text-muted lg:px-6">
                            <Info class="mt-0.5 size-3.5 shrink-0" aria-hidden="true" />
                            Akun hanya dapat diubah selama pesanan berstatus Pending dan belum dibayar.
                        </p>
                    </div>

                    <div v-else class="flex flex-col gap-4 p-5 lg:p-6">
                        <div v-if="errors.items" class="rounded-control border border-danger/30 bg-danger/10 px-3.5 py-2.5 text-[12px] text-danger" role="alert">
                            {{ errors.items }}
                        </div>

                        <div v-for="(item, index) in form.items" :key="index" class="flex flex-col gap-3 rounded-control border border-line bg-inset p-3.5 sm:flex-row sm:items-end">
                            <div class="min-w-0 flex-1">
                                <UiField :label="`Akun ${index + 1}`" :for-id="`item-account-${index}`" :error="itemError(index)" required>
                                    <UiSelect :id="`item-account-${index}`" v-model="item.account_id" :options="optionsFor(index)" placeholder="Pilih akun tersedia" required />
                                </UiField>
                            </div>
                            <div class="flex items-end gap-2">
                                <div class="w-full sm:w-32">
                                    <span class="mb-1.5 hidden text-[12px] font-medium text-ink sm:block">Harga</span>
                                    <div class="flex h-10 items-center justify-end rounded-control border border-line bg-panel px-3 font-mono text-[12px] whitespace-nowrap text-ink tabular-nums sm:justify-start">
                                        {{ formatCurrency(lineTotal(item)) }}
                                    </div>
                                </div>
                                <button
                                    type="button"
                                    class="inline-flex size-10 shrink-0 cursor-pointer items-center justify-center rounded-control border border-line text-muted transition-colors hover:border-danger/40 hover:bg-danger/10 hover:text-danger disabled:cursor-not-allowed disabled:opacity-40"
                                    :disabled="form.items.length === 1"
                                    :aria-label="`Hapus akun ${index + 1}`"
                                    @click="removeItem(index)"
                                >
                                    <Trash2 class="size-4" aria-hidden="true" />
                                </button>
                            </div>
                        </div>

                        <p v-if="accounts.length === 0" class="text-[12px] text-warning">
                            Belum ada akun tersedia. <a href="/accounts/create" class="underline underline-offset-4">Tambah akun</a> terlebih dahulu.
                        </p>
                    </div>
                </section>
            </div>

            <aside class="xl:col-span-4">
                <section class="panel sticky top-20 flex flex-col gap-5 p-5 lg:p-6">
                    <h2 class="font-display text-[15px] font-semibold text-ink">Ringkasan pesanan</h2>

                    <dl class="flex flex-col gap-3 text-[13px]">
                        <div class="flex items-center justify-between gap-3">
                            <dt class="text-muted">Jumlah akun</dt>
                            <dd class="font-mono text-ink tabular-nums">{{ form.items.length }} akun</dd>
                        </div>
                        <div class="flex items-center justify-between gap-3">
                            <dt class="text-muted">Subtotal</dt>
                            <dd class="font-mono text-ink tabular-nums">{{ formatCurrency(estimate) }}</dd>
                        </div>
                        <div class="flex items-center justify-between gap-3 border-t border-line pt-3">
                            <dt class="font-medium text-ink">Total</dt>
                            <dd class="font-display text-[22px] leading-7 font-semibold text-lime tabular-nums">{{ formatCurrency(estimate) }}</dd>
                        </div>
                    </dl>

                    <p class="rounded-control border border-line bg-inset px-3.5 py-3 text-[12px] leading-5 text-muted">
                        Total akhir dihitung ulang oleh server berdasarkan harga akun saat pesanan disimpan. Nomor pesanan dibuat otomatis.
                    </p>

                    <div class="flex flex-col gap-2">
                        <UiButton type="submit" size="lg" :loading="form.processing" :disabled="customers.length === 0 || accounts.length === 0">
                            {{ mode === 'edit' ? 'Simpan perubahan' : 'Buat pesanan' }}
                        </UiButton>
                        <UiButton variant="secondary" :href="mode === 'edit' && order ? `/orders/${order.id}` : '/orders'">Batal</UiButton>
                    </div>
                </section>
            </aside>
        </div>
    </form>
</template>
