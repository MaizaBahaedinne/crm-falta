<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { ref } from 'vue';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Devis', href: '/finance/quotes' },
            { title: 'Détail', href: '#' },
        ],
    },
});

interface QuoteItemRow {
    id: number;
    label: string;
    description: string | null;
    quantity: string;
    unit_price: string;
    line_total: string;
}

interface QuoteDetail {
    id: number;
    reference: string;
    version: number;
    status: string;
    status_label: string;
    currency: string;
    tax_rate: string;
    discount_amount: string;
    subtotal: string;
    tax_amount: string;
    total: string;
    valid_until: string | null;
    notes: string | null;
    accepted_at: string | null;
    client: { id: number; name: string } | null;
    event: { id: number; title: string; reference: string } | null;
    items: QuoteItemRow[];
}

const props = defineProps<{
    quote: QuoteDetail;
    allowedTransitions: { value: string; label: string }[];
    can: { update: boolean; approve: boolean; invoice: boolean };
}>();

const statusError = ref('');

function changeStatus(e: Event) {
    const value = (e.target as HTMLSelectElement).value;
    if (!value) return;
    statusError.value = '';
    router.patch(
        `/finance/quotes/${props.quote.id}/status`,
        { status: value },
        { preserveScroll: true, onError: (errors) => (statusError.value = Object.values(errors).join(' ')) },
    );
}

function newVersion() {
    router.post(`/finance/quotes/${props.quote.id}/version`);
}

function toInvoice() {
    if (confirm('Créer la facture depuis ce devis ?')) {
        router.post(`/finance/quotes/${props.quote.id}/invoice`);
    }
}

function fmt(v: string): string {
    return Number(v).toLocaleString('fr-TN', { minimumFractionDigits: 3 });
}
</script>

<template>
    <Head :title="quote.reference" />

    <div class="flex h-full flex-1 flex-col gap-6 p-4">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <p class="font-mono text-xs text-muted-foreground">{{ quote.reference }} · version {{ quote.version }}</p>
                <h1 class="text-2xl font-semibold">Devis — {{ quote.client?.name }}</h1>
                <p class="text-sm text-muted-foreground">
                    <span class="font-medium text-foreground">{{ quote.status_label }}</span>
                    <span v-if="quote.event"> · {{ quote.event.reference }} {{ quote.event.title }}</span>
                    <span v-if="quote.accepted_at" class="text-green-600 dark:text-green-400"> · figé le {{ new Date(quote.accepted_at).toLocaleDateString('fr-FR') }}</span>
                </p>
            </div>
            <div class="flex items-center gap-2">
                <a :href="`/finance/quotes/${quote.id}/pdf`" class="rounded-md border border-input px-4 py-2 text-sm">PDF</a>
                <select
                    v-if="allowedTransitions.length > 0"
                    class="rounded-md border border-input bg-background px-3 py-2 text-sm"
                    @change="changeStatus"
                >
                    <option value="">Changer le statut…</option>
                    <option
                        v-for="t in allowedTransitions"
                        :key="t.value"
                        :value="t.value"
                        :disabled="t.value === 'accepted' && !can.approve"
                    >
                        → {{ t.label }}{{ t.value === 'accepted' && !can.approve ? ' (permission requise)' : '' }}
                    </option>
                </select>
                <button
                    v-if="quote.status !== 'draft'"
                    type="button"
                    class="rounded-md border border-input px-4 py-2 text-sm"
                    @click="newVersion"
                >
                    Nouvelle version
                </button>
                <button
                    v-if="can.invoice"
                    type="button"
                    class="rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground"
                    @click="toInvoice"
                >
                    Facturer
                </button>
            </div>
        </div>
        <p v-if="statusError" class="rounded-md border border-destructive/50 px-3 py-2 text-sm text-destructive">{{ statusError }}</p>

        <div class="overflow-x-auto rounded-xl border border-sidebar-border/70 dark:border-sidebar-border">
            <table class="w-full text-left text-sm">
                <thead>
                    <tr class="border-b border-sidebar-border/70 dark:border-sidebar-border">
                        <th class="px-4 py-3 font-medium">Désignation</th>
                        <th class="px-4 py-3 text-right font-medium">Qté</th>
                        <th class="px-4 py-3 text-right font-medium">P.U. HT</th>
                        <th class="px-4 py-3 text-right font-medium">Total HT</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="item in quote.items" :key="item.id" class="border-b border-sidebar-border/40 last:border-0">
                        <td class="px-4 py-3">
                            {{ item.label }}
                            <div v-if="item.description" class="text-xs text-muted-foreground">{{ item.description }}</div>
                        </td>
                        <td class="px-4 py-3 text-right">{{ Number(item.quantity) }}</td>
                        <td class="px-4 py-3 text-right">{{ fmt(item.unit_price) }}</td>
                        <td class="px-4 py-3 text-right">{{ fmt(item.line_total) }}</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div class="ml-auto w-72 space-y-1 text-sm">
            <div class="flex justify-between"><span class="text-muted-foreground">Sous-total HT</span><span>{{ fmt(quote.subtotal) }} {{ quote.currency }}</span></div>
            <div v-if="Number(quote.discount_amount) > 0" class="flex justify-between"><span class="text-muted-foreground">Remise</span><span>-{{ fmt(quote.discount_amount) }} {{ quote.currency }}</span></div>
            <div class="flex justify-between"><span class="text-muted-foreground">TVA ({{ Number(quote.tax_rate) }} %)</span><span>{{ fmt(quote.tax_amount) }} {{ quote.currency }}</span></div>
            <div class="flex justify-between border-t border-sidebar-border/70 pt-1 text-base font-semibold"><span>Total TTC</span><span>{{ fmt(quote.total) }} {{ quote.currency }}</span></div>
        </div>

        <p v-if="quote.notes" class="whitespace-pre-line rounded-xl border border-sidebar-border/70 p-4 text-sm text-muted-foreground dark:border-sidebar-border">{{ quote.notes }}</p>
        <p v-if="quote.status === 'draft'" class="text-sm text-muted-foreground">
            Ce devis est en brouillon — modifiez-le depuis la liste en le recréant, ou envoyez-le pour le figer dans le circuit.
        </p>
    </div>
</template>
