<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';
import FormField from '@/components/FormField.vue';
import FormModal from '@/components/FormModal.vue';
import FormSelect from '@/components/FormSelect.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';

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
            <FormSelect v-model="status" class="w-44" @change="filterBy">
                <option value="">Toutes</option>
                <option value="committed">Engagées</option>
                <option value="paid">Payées</option>
            </FormSelect>
            <Button v-if="can.manage" class="ml-auto" @click="showCreate = true">Nouvelle dépense</Button>
        </div>

        <FormModal
            v-model:open="showCreate"
            title="Nouvelle dépense"
            description="Dépense engagée ou payée, liée ou non à un événement."
            submit-label="Enregistrer la dépense"
            :processing="form.processing"
            @submit="submit"
        >
            <div class="grid gap-4 sm:grid-cols-2">
                <FormField label="Libellé" required :error="form.errors.label">
                    <Input v-model="form.label" required />
                </FormField>
                <FormField label="Catégorie" :error="form.errors.category">
                    <Input v-model="form.category" />
                </FormField>
                <FormField label="Montant" required :error="form.errors.amount">
                    <Input
                        type="number"
                        step="0.001"
                        min="0.001"
                        required
                        :model-value="form.amount ?? ''"
                        @update:model-value="form.amount = $event === '' ? null : Number($event)"
                    />
                </FormField>
                <FormField label="Devise" :error="form.errors.currency">
                    <FormSelect v-model="form.currency">
                        <option value="TND">TND</option>
                        <option value="EUR">EUR</option>
                        <option value="USD">USD</option>
                    </FormSelect>
                </FormField>
                <FormField
                    v-if="form.currency !== 'TND'"
                    label="Taux vers TND"
                    required
                    :error="form.errors.exchange_rate"
                >
                    <Input
                        type="number"
                        step="0.000001"
                        min="0"
                        :model-value="form.exchange_rate ?? ''"
                        @update:model-value="form.exchange_rate = $event === '' ? null : Number($event)"
                    />
                </FormField>
                <FormField label="Statut" :error="form.errors.status">
                    <FormSelect v-model="form.status">
                        <option value="committed">Engagée</option>
                        <option value="paid">Payée</option>
                    </FormSelect>
                </FormField>
                <FormField label="Événement" :error="form.errors.event_id">
                    <FormSelect v-model="form.event_id">
                        <option :value="null">—</option>
                        <option v-for="e in events" :key="e.id" :value="e.id">{{ e.reference }} — {{ e.title }}</option>
                    </FormSelect>
                </FormField>
                <FormField label="Prestataire" :error="form.errors.vendor_id">
                    <FormSelect v-model="form.vendor_id">
                        <option :value="null">—</option>
                        <option v-for="v in vendors" :key="v.id" :value="v.id">{{ v.name }}</option>
                    </FormSelect>
                </FormField>
                <FormField label="Date de la dépense" :error="form.errors.spent_at">
                    <Input v-model="form.spent_at" type="date" />
                </FormField>
            </div>
        </FormModal>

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
                            <Badge :variant="exp.status === 'paid' ? 'default' : 'secondary'">
                                {{ exp.status === 'paid' ? 'Payée' : 'Engagée' }}
                            </Badge>
                        </td>
                        <td v-if="can.manage" class="px-4 py-3">
                            <Button
                                v-if="exp.status === 'committed'"
                                variant="outline"
                                size="sm"
                                @click="markPaid(exp)"
                            >
                                Marquer payée
                            </Button>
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
