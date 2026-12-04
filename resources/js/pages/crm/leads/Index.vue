<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { ref, watch } from 'vue';
import FormField from '@/components/FormField.vue';
import FormModal from '@/components/FormModal.vue';
import FormSelect from '@/components/FormSelect.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';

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

function updateStatus(lead: LeadRow, value: string | number | null | undefined) {
    if (value == null) return;
    router.put(`/crm/leads/${lead.id}`, { name: lead.name, status: String(value) }, { preserveScroll: true });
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
            <Input v-model="q" type="search" placeholder="Rechercher..." class="w-72" />
            <FormSelect v-model="status" class="w-44">
                <option value="">Tous les statuts</option>
                <option v-for="(label, key) in statusLabels" :key="key" :value="key">{{ label }}</option>
            </FormSelect>
            <div v-if="can.create" class="ml-auto flex gap-2">
                <Button variant="outline" as-child>
                    <Link href="/crm/imports?entity=leads">Importer CSV</Link>
                </Button>
                <Button @click="showCreate = true">Nouveau prospect</Button>
            </div>
        </div>

        <FormModal
            v-model:open="showCreate"
            title="Nouveau prospect"
            description="Demande entrante à qualifier — seul le nom est obligatoire."
            submit-label="Créer le prospect"
            :processing="form.processing"
            @submit="submit"
        >
            <div class="grid gap-4 sm:grid-cols-2">
                <FormField label="Nom" required :error="form.errors.name">
                    <Input v-model="form.name" required />
                </FormField>
                <FormField label="Entreprise" :error="form.errors.company">
                    <Input v-model="form.company" />
                </FormField>
                <FormField label="Email" :error="form.errors.email">
                    <Input v-model="form.email" type="email" />
                </FormField>
                <FormField label="Téléphone" :error="form.errors.phone">
                    <Input v-model="form.phone" />
                </FormField>
                <FormField label="Source d'acquisition" full :error="form.errors.lead_source_id">
                    <FormSelect v-model="form.lead_source_id">
                        <option :value="null">—</option>
                        <option v-for="s in leadSources" :key="s.id" :value="s.id">{{ s.name }}</option>
                    </FormSelect>
                </FormField>
            </div>

            <p class="pt-1 text-xs font-medium uppercase tracking-wide text-muted-foreground">Événement souhaité</p>
            <div class="grid gap-4 sm:grid-cols-2">
                <FormField label="Type d'événement" :error="form.errors.event_type">
                    <Input v-model="form.event_type" />
                </FormField>
                <FormField label="Date souhaitée" :error="form.errors.desired_date">
                    <Input v-model="form.desired_date" type="date" />
                </FormField>
                <FormField label="Ville" :error="form.errors.city">
                    <Input v-model="form.city" />
                </FormField>
                <FormField label="Participants" :error="form.errors.participants">
                    <Input
                        type="number"
                        min="1"
                        :model-value="form.participants ?? ''"
                        @update:model-value="form.participants = $event === '' ? null : Number($event)"
                    />
                </FormField>
                <FormField label="Budget estimé (TND)" :error="form.errors.budget_estimate">
                    <Input
                        type="number"
                        min="0"
                        step="0.001"
                        :model-value="form.budget_estimate ?? ''"
                        @update:model-value="form.budget_estimate = $event === '' ? null : Number($event)"
                    />
                </FormField>
                <FormField label="Notes" full :error="form.errors.notes">
                    <textarea
                        v-model="form.notes"
                        class="border-input dark:bg-input/30 min-h-20 w-full rounded-md border bg-transparent px-3 py-2 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-ring/50 focus-visible:ring-[3px]"
                    />
                </FormField>
            </div>
        </FormModal>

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
                        class="border-b border-sidebar-border/40 last:border-0 hover:bg-muted/40"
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
                            <Badge v-if="lead.status === 'converted'" variant="default">Converti</Badge>
                            <FormSelect
                                v-else
                                :model-value="lead.status"
                                class="h-8 w-36"
                                @update:model-value="updateStatus(lead, $event)"
                            >
                                <option v-for="(label, key) in statusLabels" :key="key" :value="key" :disabled="key === 'converted'">
                                    {{ label }}
                                </option>
                            </FormSelect>
                        </td>
                        <td class="px-4 py-3">
                            <Button
                                v-if="can.convert && lead.status !== 'converted'"
                                variant="outline"
                                size="sm"
                                @click="convertLead(lead)"
                            >
                                Convertir
                            </Button>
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
