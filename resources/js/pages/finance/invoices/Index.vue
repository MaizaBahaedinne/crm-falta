<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { ref } from 'vue';

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Factures', href: '/finance/invoices' }],
    },
});

interface InvoiceRow {
    id: number;
    reference: string;
    type: string;
    client: string | null;
    total: string;
    paid_amount: string;
    balance: string;
    currency: string;
    status: string;
    status_label: string;
    issue_date: string | null;
    due_date: string | null;
}

interface PaginationLink {
    url: string | null;
    label: string;
    active: boolean;
}

const props = defineProps<{
    invoices: { data: InvoiceRow[]; links: PaginationLink[] };
    filters: { status?: string };
    statuses: { value: string; label: string }[];
}>();

const status = ref(props.filters.status ?? '');

function filterBy() {
    router.get('/finance/invoices', { status: status.value || undefined }, { preserveState: true, replace: true });
}

function fmt(v: string): string {
    return Number(v).toLocaleString('fr-TN', { minimumFractionDigits: 3 });
}
</script>

<template>
    <Head title="Factures" />

    <div class="flex h-full flex-1 flex-col gap-4 p-4">
        <div class="flex items-center gap-3">
            <select v-model="status" class="rounded-md border border-input bg-background px-3 py-2 text-sm" @change="filterBy">
                <option value="">Tous les statuts</option>
                <option v-for="s in statuses" :key="s.value" :value="s.value">{{ s.label }}</option>
            </select>
            <p class="ml-auto text-sm text-muted-foreground">Les factures se créent depuis un devis accepté.</p>
        </div>

        <div class="overflow-x-auto rounded-xl border border-sidebar-border/70 dark:border-sidebar-border">
            <table class="w-full text-left text-sm">
                <thead>
                    <tr class="border-b border-sidebar-border/70 dark:border-sidebar-border">
                        <th class="px-4 py-3 font-medium">Référence</th>
                        <th class="px-4 py-3 font-medium">Client</th>
                        <th class="px-4 py-3 text-right font-medium">Total TTC</th>
                        <th class="px-4 py-3 text-right font-medium">Payé</th>
                        <th class="px-4 py-3 text-right font-medium">Solde</th>
                        <th class="px-4 py-3 font-medium">Échéance</th>
                        <th class="px-4 py-3 font-medium">Statut</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="inv in invoices.data" :key="inv.id" class="border-b border-sidebar-border/40 last:border-0 hover:bg-muted/40">
                        <td class="px-4 py-3">
                            <Link :href="`/finance/invoices/${inv.id}`" class="font-mono text-xs font-medium underline-offset-4 hover:underline">
                                {{ inv.reference }}</Link>
                            <span v-if="inv.type === 'credit_note'" class="ml-1 text-xs text-destructive">avoir</span>
                        </td>
                        <td class="px-4 py-3">{{ inv.client ?? '—' }}</td>
                        <td class="px-4 py-3 text-right">{{ fmt(inv.total) }} {{ inv.currency }}</td>
                        <td class="px-4 py-3 text-right text-muted-foreground">{{ fmt(inv.paid_amount) }}</td>
                        <td class="px-4 py-3 text-right" :class="{ 'font-semibold': Number(inv.balance) > 0 }">{{ fmt(inv.balance) }}</td>
                        <td class="px-4 py-3 text-muted-foreground">{{ inv.due_date ?? '—' }}</td>
                        <td class="px-4 py-3">{{ inv.status_label }}</td>
                    </tr>
                    <tr v-if="invoices.data.length === 0">
                        <td colspan="7" class="px-4 py-8 text-center text-muted-foreground">Aucune facture.</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <nav v-if="invoices.links.length > 3" class="flex flex-wrap gap-1">
            <template v-for="(link, i) in invoices.links" :key="i">
                <Link
                    v-if="link.url"
                    :href="link.url"
                    preserve-scroll
                    class="rounded-md border border-input px-3 py-1.5 text-sm"
                    :class="{ 'bg-primary text-primary-foreground': link.active }"
                    v-html="link.label"
                />
            </template>
        </nav>
    </div>
</template>
