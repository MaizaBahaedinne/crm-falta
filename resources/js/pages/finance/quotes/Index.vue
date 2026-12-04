<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Devis', href: '/finance/quotes' }],
    },
});

interface QuoteRow {
    id: number;
    reference: string;
    version: number;
    client: string | null;
    total: string;
    currency: string;
    status: string;
    status_label: string;
    valid_until: string | null;
}

interface PaginationLink {
    url: string | null;
    label: string;
    active: boolean;
}

const props = defineProps<{
    quotes: { data: QuoteRow[]; links: PaginationLink[] };
    filters: { status?: string };
    statuses: { value: string; label: string }[];
    clients: { id: number; name: string }[];
    events: { id: number; title: string; reference: string }[];
    can: { create: boolean };
}>();

const status = ref(props.filters.status ?? '');
const showCreate = ref(false);

function filterBy() {
    router.get('/finance/quotes', { status: status.value || undefined }, { preserveState: true, replace: true });
}

interface ItemLine {
    label: string;
    description: string;
    quantity: number;
    unit_price: number;
}

const form = useForm({
    client_id: null as number | null,
    event_id: null as number | null,
    currency: 'TND',
    exchange_rate: null as number | null,
    tax_rate: 19,
    discount_amount: 0,
    valid_until: '',
    notes: '',
    items: [{ label: '', description: '', quantity: 1, unit_price: 0 }] as ItemLine[],
});

function addLine() {
    form.items.push({ label: '', description: '', quantity: 1, unit_price: 0 });
}

function removeLine(index: number) {
    if (form.items.length > 1) form.items.splice(index, 1);
}

const preview = computed(() => {
    const subtotal = form.items.reduce((s, i) => s + (i.quantity || 0) * (i.unit_price || 0), 0);
    const base = Math.max(subtotal - (form.discount_amount || 0), 0);
    const tax = (base * (form.tax_rate || 0)) / 100;
    return { subtotal, tax, total: base + tax };
});

function submit() {
    form.post('/finance/quotes', { preserveScroll: true });
}
</script>

<template>
    <Head title="Devis" />

    <div class="flex h-full flex-1 flex-col gap-4 p-4">
        <div class="flex items-center gap-3">
            <select v-model="status" class="rounded-md border border-input bg-background px-3 py-2 text-sm" @change="filterBy">
                <option value="">Tous les statuts</option>
                <option v-for="s in statuses" :key="s.value" :value="s.value">{{ s.label }}</option>
            </select>
            <button
                v-if="can.create"
                type="button"
                class="ml-auto rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground"
                @click="showCreate = !showCreate"
            >
                Nouveau devis
            </button>
        </div>

        <form
            v-if="showCreate"
            class="flex flex-col gap-3 rounded-xl border border-sidebar-border/70 p-4 dark:border-sidebar-border"
            @submit.prevent="submit"
        >
            <div class="grid gap-3 md:grid-cols-4">
                <select v-model="form.client_id" required class="rounded-md border border-input bg-background px-3 py-2 text-sm">
                    <option :value="null">Client *…</option>
                    <option v-for="c in clients" :key="c.id" :value="c.id">{{ c.name }}</option>
                </select>
                <select v-model="form.event_id" class="rounded-md border border-input bg-background px-3 py-2 text-sm">
                    <option :value="null">Événement lié…</option>
                    <option v-for="e in events" :key="e.id" :value="e.id">{{ e.reference }} — {{ e.title }}</option>
                </select>
                <select v-model="form.currency" class="rounded-md border border-input bg-background px-3 py-2 text-sm">
                    <option value="TND">TND</option>
                    <option value="EUR">EUR</option>
                    <option value="USD">USD</option>
                </select>
                <input
                    v-if="form.currency !== 'TND'"
                    v-model.number="form.exchange_rate"
                    type="number"
                    step="0.000001"
                    min="0"
                    placeholder="Taux vers TND *"
                    class="rounded-md border border-input bg-background px-3 py-2 text-sm"
                />
                <input v-model.number="form.tax_rate" type="number" step="0.01" min="0" max="100" placeholder="TVA %" class="rounded-md border border-input bg-background px-3 py-2 text-sm" />
                <input v-model.number="form.discount_amount" type="number" step="0.001" min="0" placeholder="Remise" class="rounded-md border border-input bg-background px-3 py-2 text-sm" />
                <input v-model="form.valid_until" type="date" class="rounded-md border border-input bg-background px-3 py-2 text-sm" />
            </div>

            <div class="flex flex-col gap-2">
                <div v-for="(item, i) in form.items" :key="i" class="flex flex-wrap gap-2">
                    <input v-model="item.label" required placeholder="Désignation *" class="min-w-48 flex-1 rounded-md border border-input bg-background px-3 py-2 text-sm" />
                    <input v-model.number="item.quantity" type="number" step="0.001" min="0.001" placeholder="Qté" class="w-24 rounded-md border border-input bg-background px-3 py-2 text-sm" />
                    <input v-model.number="item.unit_price" type="number" step="0.001" min="0" placeholder="P.U. HT" class="w-32 rounded-md border border-input bg-background px-3 py-2 text-sm" />
                    <span class="w-28 self-center text-right text-sm text-muted-foreground">
                        {{ ((item.quantity || 0) * (item.unit_price || 0)).toFixed(3) }}
                    </span>
                    <button type="button" class="text-destructive" title="Supprimer la ligne" @click="removeLine(i)">✕</button>
                </div>
                <button type="button" class="self-start rounded-md border border-input px-3 py-1.5 text-sm" @click="addLine">
                    + Ajouter une ligne
                </button>
            </div>

            <div class="flex items-center justify-between">
                <p class="text-sm text-muted-foreground">
                    Sous-total : {{ preview.subtotal.toFixed(3) }} · TVA : {{ preview.tax.toFixed(3) }} ·
                    <strong class="text-foreground">Total TTC : {{ preview.total.toFixed(3) }} {{ form.currency }}</strong>
                </p>
                <button type="submit" :disabled="form.processing" class="rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground disabled:opacity-50">
                    Créer le devis
                </button>
            </div>
            <p v-for="(err, key) in form.errors" :key="key" class="text-sm text-destructive">{{ err }}</p>
        </form>

        <div class="overflow-x-auto rounded-xl border border-sidebar-border/70 dark:border-sidebar-border">
            <table class="w-full text-left text-sm">
                <thead>
                    <tr class="border-b border-sidebar-border/70 dark:border-sidebar-border">
                        <th class="px-4 py-3 font-medium">Référence</th>
                        <th class="px-4 py-3 font-medium">Client</th>
                        <th class="px-4 py-3 font-medium">Total TTC</th>
                        <th class="px-4 py-3 font-medium">Validité</th>
                        <th class="px-4 py-3 font-medium">Statut</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="q in quotes.data" :key="q.id" class="border-b border-sidebar-border/40 last:border-0 hover:bg-muted/40">
                        <td class="px-4 py-3">
                            <Link :href="`/finance/quotes/${q.id}`" class="font-mono text-xs font-medium underline-offset-4 hover:underline">
                                {{ q.reference }}</Link>
                            <span v-if="q.version > 1" class="ml-1 text-xs text-muted-foreground">v{{ q.version }}</span>
                        </td>
                        <td class="px-4 py-3">{{ q.client ?? '—' }}</td>
                        <td class="px-4 py-3">{{ Number(q.total).toLocaleString('fr-TN', { minimumFractionDigits: 3 }) }} {{ q.currency }}</td>
                        <td class="px-4 py-3 text-muted-foreground">{{ q.valid_until ?? '—' }}</td>
                        <td class="px-4 py-3">{{ q.status_label }}</td>
                    </tr>
                    <tr v-if="quotes.data.length === 0">
                        <td colspan="5" class="px-4 py-8 text-center text-muted-foreground">Aucun devis.</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <nav v-if="quotes.links.length > 3" class="flex flex-wrap gap-1">
            <template v-for="(link, i) in quotes.links" :key="i">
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
