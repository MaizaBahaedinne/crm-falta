<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Dépenses', href: '/finance/expenses' }],
    },
});

interface ExpenseRow {
    id: number;
    label: string;
    category: string | null;
    amount: string;
    currency: string;
    status: string;
    spent_at: string | null;
    event: string | null;
    vendor: string | null;
}

interface PaginationLink {
    url: string | null;
    label: string;
    active: boolean;
}

const props = defineProps<{
    expenses: { data: ExpenseRow[]; links: PaginationLink[] };
    filters: { status?: string; event_id?: string };
    events: { id: number; title: string; reference: string }[];
    vendors: { id: number; name: string }[];
    can: { manage: boolean };
}>();

const status = ref(props.filters.status ?? '');
const showCreate = ref(false);

function filterBy() {
    router.get('/finance/expenses', { status: status.value || undefined }, { preserveState: true, replace: true });
}

const form = useForm({
    label: '',
    category: '',
    amount: null as number | null,
    currency: 'TND',
    exchange_rate: null as number | null,
    status: 'committed',
    event_id: null as number | null,
    vendor_id: null as number | null,
    spent_at: '',
    notes: '',
});

function submit() {
    form.post('/finance/expenses', {
        preserveScroll: true,
        onSuccess: () => {
            form.reset();
            showCreate.value = false;
        },
    });
}

function markPaid(expense: ExpenseRow) {
    router.put(
        `/finance/expenses/${expense.id}`,
        { label: expense.label, amount: expense.amount, currency: expense.currency, status: 'paid' },
        { preserveScroll: true },
    );
}
</script>

<template>
    <Head title="Dépenses" />

    <div class="flex h-full flex-1 flex-col gap-4 p-4">
        <div class="flex items-center gap-3">
            <select v-model="status" class="rounded-md border border-input bg-background px-3 py-2 text-sm" @change="filterBy">
                <option value="">Toutes</option>
                <option value="committed">Engagées</option>
                <option value="paid">Payées</option>
            </select>
            <button
                v-if="can.manage"
                type="button"
                class="ml-auto rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground"
                @click="showCreate = !showCreate"
            >
                Nouvelle dépense
            </button>
        </div>

        <form
            v-if="showCreate"
            class="grid gap-3 rounded-xl border border-sidebar-border/70 p-4 md:grid-cols-4 dark:border-sidebar-border"
            @submit.prevent="submit"
        >
            <input v-model="form.label" required placeholder="Libellé *" class="rounded-md border border-input bg-background px-3 py-2 text-sm" />
            <input v-model="form.category" placeholder="Catégorie" class="rounded-md border border-input bg-background px-3 py-2 text-sm" />
            <input v-model.number="form.amount" type="number" step="0.001" min="0.001" required placeholder="Montant *" class="rounded-md border border-input bg-background px-3 py-2 text-sm" />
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
            <select v-model="form.status" class="rounded-md border border-input bg-background px-3 py-2 text-sm">
                <option value="committed">Engagée</option>
                <option value="paid">Payée</option>
            </select>
            <select v-model="form.event_id" class="rounded-md border border-input bg-background px-3 py-2 text-sm">
                <option :value="null">Événement…</option>
                <option v-for="e in events" :key="e.id" :value="e.id">{{ e.reference }} — {{ e.title }}</option>
            </select>
            <select v-model="form.vendor_id" class="rounded-md border border-input bg-background px-3 py-2 text-sm">
                <option :value="null">Prestataire…</option>
                <option v-for="v in vendors" :key="v.id" :value="v.id">{{ v.name }}</option>
            </select>
            <input v-model="form.spent_at" type="date" class="rounded-md border border-input bg-background px-3 py-2 text-sm" />
            <div class="md:col-span-4">
                <button type="submit" :disabled="form.processing" class="rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground disabled:opacity-50">
                    Enregistrer
                </button>
                <p v-for="(err, key) in form.errors" :key="key" class="mt-1 text-sm text-destructive">{{ err }}</p>
            </div>
        </form>

        <div class="overflow-x-auto rounded-xl border border-sidebar-border/70 dark:border-sidebar-border">
            <table class="w-full text-left text-sm">
                <thead>
                    <tr class="border-b border-sidebar-border/70 dark:border-sidebar-border">
                        <th class="px-4 py-3 font-medium">Libellé</th>
                        <th class="px-4 py-3 font-medium">Catégorie</th>
                        <th class="px-4 py-3 font-medium">Événement</th>
                        <th class="px-4 py-3 font-medium">Prestataire</th>
                        <th class="px-4 py-3 text-right font-medium">Montant</th>
                        <th class="px-4 py-3 font-medium">Statut</th>
                        <th v-if="can.manage" class="px-4 py-3 font-medium">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="exp in expenses.data" :key="exp.id" class="border-b border-sidebar-border/40 last:border-0">
                        <td class="px-4 py-3 font-medium">{{ exp.label }}</td>
                        <td class="px-4 py-3 text-muted-foreground">{{ exp.category ?? '—' }}</td>
                        <td class="px-4 py-3 text-muted-foreground">{{ exp.event ?? '—' }}</td>
                        <td class="px-4 py-3 text-muted-foreground">{{ exp.vendor ?? '—' }}</td>
                        <td class="px-4 py-3 text-right">{{ Number(exp.amount).toLocaleString('fr-TN', { minimumFractionDigits: 3 }) }} {{ exp.currency }}</td>
                        <td class="px-4 py-3">
                            <span :class="exp.status === 'paid' ? 'text-green-600 dark:text-green-400' : 'text-amber-600 dark:text-amber-400'">
                                {{ exp.status === 'paid' ? 'Payée' : 'Engagée' }}
                            </span>
                        </td>
                        <td v-if="can.manage" class="px-4 py-3">
                            <button
                                v-if="exp.status === 'committed'"
                                type="button"
                                class="text-sm underline underline-offset-4"
                                @click="markPaid(exp)"
                            >
                                Marquer payée
                            </button>
                        </td>
                    </tr>
                    <tr v-if="expenses.data.length === 0">
                        <td colspan="7" class="px-4 py-8 text-center text-muted-foreground">Aucune dépense.</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <nav v-if="expenses.links.length > 3" class="flex flex-wrap gap-1">
            <template v-for="(link, i) in expenses.links" :key="i">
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
