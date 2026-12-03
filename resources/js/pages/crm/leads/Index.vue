<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { ref, watch } from 'vue';

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Prospects', href: '/crm/leads' }],
    },
});

interface LeadRow {
    id: number;
    name: string;
    company: string | null;
    email: string | null;
    phone: string | null;
    event_type: string | null;
    desired_date: string | null;
    city: string | null;
    participants: number | null;
    budget_estimate: string | null;
    status: string;
    client_id: number | null;
    owner: string | null;
    source: string | null;
}

interface PaginationLink {
    url: string | null;
    label: string;
    active: boolean;
}

const props = defineProps<{
    leads: { data: LeadRow[]; links: PaginationLink[] };
    filters: { q?: string; status?: string };
    leadSources: { id: number; name: string }[];
    can: { create: boolean; convert: boolean; delete: boolean };
}>();

const q = ref(props.filters.q ?? '');
const status = ref(props.filters.status ?? '');
const showCreate = ref(false);

let searchTimeout: ReturnType<typeof setTimeout> | undefined;
watch([q, status], () => {
    clearTimeout(searchTimeout);
    searchTimeout = setTimeout(() => {
        router.get(
            '/crm/leads',
            { q: q.value || undefined, status: status.value || undefined },
            { preserveState: true, replace: true },
        );
    }, 300);
});

const form = useForm({
    name: '',
    company: '',
    email: '',
    phone: '',
    lead_source_id: null as number | null,
    event_type: '',
    desired_date: '',
    city: '',
    participants: null as number | null,
    budget_estimate: null as number | null,
    notes: '',
});

function submit() {
    form.post('/crm/leads', {
        preserveScroll: true,
        onSuccess: () => {
            form.reset();
            showCreate.value = false;
        },
    });
}

function convertLead(lead: LeadRow) {
    if (confirm(`Convertir « ${lead.name} » en client + opportunité ?`)) {
        router.post(`/crm/leads/${lead.id}/convert`);
    }
}

function updateStatus(lead: LeadRow, event: Event) {
    const value = (event.target as HTMLSelectElement).value;
    router.put(`/crm/leads/${lead.id}`, { name: lead.name, status: value }, { preserveScroll: true });
}

const statusLabels: Record<string, string> = {
    new: 'Nouveau',
    contacted: 'Contacté',
    qualified: 'Qualifié',
    converted: 'Converti',
    lost: 'Perdu',
};
</script>

<template>
    <Head title="Prospects" />

    <div class="flex h-full flex-1 flex-col gap-4 p-4">
        <div class="flex flex-wrap items-center gap-3">
            <input
                v-model="q"
                type="search"
                placeholder="Rechercher…"
                class="w-72 rounded-md border border-input bg-background px-3 py-2 text-sm"
            />
            <select v-model="status" class="rounded-md border border-input bg-background px-3 py-2 text-sm">
                <option value="">Tous les statuts</option>
                <option v-for="(label, key) in statusLabels" :key="key" :value="key">{{ label }}</option>
            </select>
            <button
                v-if="can.create"
                type="button"
                class="ml-auto rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground"
                @click="showCreate = !showCreate"
            >
                Nouveau prospect
            </button>
        </div>

        <form
            v-if="showCreate"
            class="grid gap-3 rounded-xl border border-sidebar-border/70 p-4 md:grid-cols-3 dark:border-sidebar-border"
            @submit.prevent="submit"
        >
            <input v-model="form.name" required placeholder="Nom *" class="rounded-md border border-input bg-background px-3 py-2 text-sm" />
            <input v-model="form.company" placeholder="Entreprise" class="rounded-md border border-input bg-background px-3 py-2 text-sm" />
            <input v-model="form.email" type="email" placeholder="Email" class="rounded-md border border-input bg-background px-3 py-2 text-sm" />
            <input v-model="form.phone" placeholder="Téléphone" class="rounded-md border border-input bg-background px-3 py-2 text-sm" />
            <select v-model="form.lead_source_id" class="rounded-md border border-input bg-background px-3 py-2 text-sm">
                <option :value="null">Source…</option>
                <option v-for="s in leadSources" :key="s.id" :value="s.id">{{ s.name }}</option>
            </select>
            <input v-model="form.event_type" placeholder="Type d'événement souhaité" class="rounded-md border border-input bg-background px-3 py-2 text-sm" />
            <input v-model="form.desired_date" type="date" class="rounded-md border border-input bg-background px-3 py-2 text-sm" />
            <input v-model="form.city" placeholder="Ville" class="rounded-md border border-input bg-background px-3 py-2 text-sm" />
            <input v-model.number="form.participants" type="number" min="1" placeholder="Participants" class="rounded-md border border-input bg-background px-3 py-2 text-sm" />
            <input v-model.number="form.budget_estimate" type="number" min="0" step="0.001" placeholder="Budget estimé (TND)" class="rounded-md border border-input bg-background px-3 py-2 text-sm" />
            <div class="md:col-span-3">
                <button type="submit" :disabled="form.processing" class="rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground disabled:opacity-50">
                    Créer
                </button>
                <p v-if="form.errors.name" class="mt-1 text-sm text-destructive">{{ form.errors.name }}</p>
            </div>
        </form>

        <div class="overflow-x-auto rounded-xl border border-sidebar-border/70 dark:border-sidebar-border">
            <table class="w-full text-left text-sm">
                <thead>
                    <tr class="border-b border-sidebar-border/70 dark:border-sidebar-border">
                        <th class="px-4 py-3 font-medium">Nom</th>
                        <th class="px-4 py-3 font-medium">Entreprise</th>
                        <th class="px-4 py-3 font-medium">Événement</th>
                        <th class="px-4 py-3 font-medium">Date souhaitée</th>
                        <th class="px-4 py-3 font-medium">Participants</th>
                        <th class="px-4 py-3 font-medium">Budget</th>
                        <th class="px-4 py-3 font-medium">Statut</th>
                        <th class="px-4 py-3 font-medium">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="lead in leads.data"
                        :key="lead.id"
                        class="border-b border-sidebar-border/40 last:border-0"
                    >
                        <td class="px-4 py-3 font-medium">{{ lead.name }}</td>
                        <td class="px-4 py-3 text-muted-foreground">{{ lead.company ?? '—' }}</td>
                        <td class="px-4 py-3 text-muted-foreground">{{ lead.event_type ?? '—' }}</td>
                        <td class="px-4 py-3 text-muted-foreground">{{ lead.desired_date ?? '—' }}</td>
                        <td class="px-4 py-3 text-muted-foreground">{{ lead.participants ?? '—' }}</td>
                        <td class="px-4 py-3 text-muted-foreground">
                            {{ lead.budget_estimate ? lead.budget_estimate + ' TND' : '—' }}
                        </td>
                        <td class="px-4 py-3">
                            <span v-if="lead.status === 'converted'" class="text-green-600 dark:text-green-400">Converti</span>
                            <select
                                v-else
                                :value="lead.status"
                                class="rounded-md border border-input bg-background px-2 py-1 text-sm"
                                @change="updateStatus(lead, $event)"
                            >
                                <option v-for="(label, key) in statusLabels" :key="key" :value="key" :disabled="key === 'converted'">
                                    {{ label }}
                                </option>
                            </select>
                        </td>
                        <td class="px-4 py-3">
                            <button
                                v-if="can.convert && lead.status !== 'converted'"
                                type="button"
                                class="text-sm underline underline-offset-4"
                                @click="convertLead(lead)"
                            >
                                Convertir
                            </button>
                        </td>
                    </tr>
                    <tr v-if="leads.data.length === 0">
                        <td colspan="8" class="px-4 py-8 text-center text-muted-foreground">Aucun prospect.</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</template>
