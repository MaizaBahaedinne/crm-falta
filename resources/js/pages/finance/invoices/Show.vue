<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Factures', href: '/finance/invoices' },
            { title: 'Détail', href: '#' },
        ],
    },
});

interface ItemRow {
    id: number;
    label: string;
    description: string | null;
    quantity: string;
    unit_price: string;
    line_total: string;
}

interface PaymentRow {
    id: number;
    amount: string;
    method: string | null;
    reference: string | null;
    paid_at: string;
}

interface InvoiceDetail {
    id: number;
    reference: string;
    type: string;
    status: string;
    status_label: string;
    currency: string;
    tax_rate: string;
    discount_amount: string;
    subtotal: string;
    tax_amount: string;
    total: string;
    paid_amount: string;
    balance: string;
    issue_date: string | null;
    due_date: string | null;
    notes: string | null;
    client: { id: number; name: string } | null;
    event: { id: number; title: string; reference: string } | null;
    quote: { id: number; reference: string } | null;
    items: ItemRow[];
    payments: PaymentRow[];
}

const props = defineProps<{
    invoice: InvoiceDetail;
    can: { issue: boolean; pay: boolean; creditNote: boolean };
}>();

const issueForm = useForm({ due_date: props.invoice.due_date ?? '' });

function issue() {
    issueForm.patch(`/finance/invoices/${props.invoice.id}/issue`, { preserveScroll: true });
}

const paymentForm = useForm({
    amount: null as number | null,
    method: 'virement',
    reference: '',
    paid_at: new Date().toISOString().slice(0, 10),
    notes: '',
});

function recordPayment() {
    paymentForm.post(`/finance/invoices/${props.invoice.id}/payments`, {
        preserveScroll: true,
        onSuccess: () => paymentForm.reset('amount', 'reference', 'notes'),
    });
}

function createCreditNote() {
    if (confirm('Créer un avoir pour cette facture ?')) {
        router.post(`/finance/invoices/${props.invoice.id}/credit-note`);
    }
}

function fmt(v: string): string {
    return Number(v).toLocaleString('fr-TN', { minimumFractionDigits: 3 });
}
</script>

<template>
    <Head :title="invoice.reference" />

    <div class="flex h-full flex-1 flex-col gap-6 p-4">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <p class="font-mono text-xs text-muted-foreground">
                    {{ invoice.reference }}
                    <span v-if="invoice.quote"> · devis {{ invoice.quote.reference }}</span>
                </p>
                <h1 class="text-2xl font-semibold">
                    {{ invoice.type === 'credit_note' ? 'Avoir' : 'Facture' }} — {{ invoice.client?.name }}
                </h1>
                <p class="text-sm text-muted-foreground">
                    <span class="font-medium text-foreground">{{ invoice.status_label }}</span>
                    <span v-if="invoice.issue_date"> · émise le {{ invoice.issue_date }}</span>
                    <span v-if="invoice.event"> · {{ invoice.event.reference }} {{ invoice.event.title }}</span>
                </p>
            </div>
            <div class="flex items-center gap-2">
                <a :href="`/finance/invoices/${invoice.id}/pdf`" class="rounded-md border border-input px-4 py-2 text-sm">PDF</a>
                <button
                    v-if="can.creditNote"
                    type="button"
                    class="rounded-md border border-input px-4 py-2 text-sm"
                    @click="createCreditNote"
                >
                    Créer un avoir
                </button>
            </div>
        </div>

        <form v-if="can.issue" class="flex flex-wrap items-center gap-2 rounded-xl border border-sidebar-border/70 p-4 dark:border-sidebar-border" @submit.prevent="issue">
            <span class="text-sm">Émettre la facture — échéance :</span>
            <input v-model="issueForm.due_date" type="date" class="rounded-md border border-input bg-background px-3 py-2 text-sm" />
            <button type="submit" :disabled="issueForm.processing" class="rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground disabled:opacity-50">
                Émettre
            </button>
        </form>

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
                    <tr v-for="item in invoice.items" :key="item.id" class="border-b border-sidebar-border/40 last:border-0">
                        <td class="px-4 py-3">{{ item.label }}</td>
                        <td class="px-4 py-3 text-right">{{ Number(item.quantity) }}</td>
                        <td class="px-4 py-3 text-right">{{ fmt(item.unit_price) }}</td>
                        <td class="px-4 py-3 text-right">{{ fmt(item.line_total) }}</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div class="grid gap-6 lg:grid-cols-2">
            <!-- Paiements -->
            <section class="rounded-xl border border-sidebar-border/70 p-4 dark:border-sidebar-border">
                <h2 class="mb-3 font-semibold">Paiements</h2>
                <ul class="space-y-1 text-sm">
                    <li v-for="p in invoice.payments" :key="p.id" class="flex justify-between">
                        <span>{{ p.paid_at }} · {{ p.method ?? '—' }} <span v-if="p.reference" class="text-muted-foreground">({{ p.reference }})</span></span>
                        <span class="font-medium">{{ fmt(p.amount) }} {{ invoice.currency }}</span>
                    </li>
                    <li v-if="invoice.payments.length === 0" class="text-muted-foreground">Aucun paiement.</li>
                </ul>
                <form v-if="can.pay" class="mt-3 grid gap-2 md:grid-cols-2" @submit.prevent="recordPayment">
                    <input v-model.number="paymentForm.amount" type="number" step="0.001" min="0.001" required :placeholder="`Montant (solde : ${fmt(invoice.balance)})`" class="rounded-md border border-input bg-background px-3 py-2 text-sm" />
                    <select v-model="paymentForm.method" class="rounded-md border border-input bg-background px-3 py-2 text-sm">
                        <option value="virement">Virement</option>
                        <option value="cheque">Chèque</option>
                        <option value="especes">Espèces</option>
                        <option value="carte">Carte</option>
                    </select>
                    <input v-model="paymentForm.paid_at" type="date" required class="rounded-md border border-input bg-background px-3 py-2 text-sm" />
                    <input v-model="paymentForm.reference" placeholder="Référence (n° chèque…)" class="rounded-md border border-input bg-background px-3 py-2 text-sm" />
                    <div class="md:col-span-2">
                        <button type="submit" :disabled="paymentForm.processing" class="rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground disabled:opacity-50">
                            Enregistrer le paiement
                        </button>
                        <p v-if="paymentForm.errors.amount" class="mt-1 text-sm text-destructive">{{ paymentForm.errors.amount }}</p>
                    </div>
                </form>
            </section>

            <!-- Totaux -->
            <section class="rounded-xl border border-sidebar-border/70 p-4 text-sm dark:border-sidebar-border">
                <h2 class="mb-3 font-semibold">Totaux</h2>
                <div class="space-y-1">
                    <div class="flex justify-between"><span class="text-muted-foreground">Sous-total HT</span><span>{{ fmt(invoice.subtotal) }} {{ invoice.currency }}</span></div>
                    <div v-if="Number(invoice.discount_amount) !== 0" class="flex justify-between"><span class="text-muted-foreground">Remise</span><span>-{{ fmt(invoice.discount_amount) }}</span></div>
                    <div class="flex justify-between"><span class="text-muted-foreground">TVA ({{ Number(invoice.tax_rate) }} %)</span><span>{{ fmt(invoice.tax_amount) }}</span></div>
                    <div class="flex justify-between border-t border-sidebar-border/70 pt-1 font-semibold"><span>Total TTC</span><span>{{ fmt(invoice.total) }} {{ invoice.currency }}</span></div>
                    <div class="flex justify-between"><span class="text-muted-foreground">Payé</span><span>{{ fmt(invoice.paid_amount) }}</span></div>
                    <div class="flex justify-between text-base font-semibold" :class="Number(invoice.balance) > 0 ? 'text-destructive' : 'text-green-600 dark:text-green-400'">
                        <span>Solde</span><span>{{ fmt(invoice.balance) }} {{ invoice.currency }}</span>
                    </div>
                </div>
            </section>
        </div>
    </div>
</template>
