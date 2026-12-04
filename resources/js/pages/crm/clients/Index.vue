<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import FormField from '@/components/FormField.vue';
import FormModal from '@/components/FormModal.vue';
import FormSelect from '@/components/FormSelect.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Clients', href: '/crm/clients' }],
    },
});

interface ClientRow {
    id: number;
    type: string;
    name: string;
    email: string | null;
    phone: string | null;
    city: string | null;
    status: string;
    owner: string | null;
}

interface PaginationLink {
    url: string | null;
    label: string;
    active: boolean;
}

const props = defineProps<{
    clients: { data: ClientRow[]; links: PaginationLink[]; total: number };
    filters: { q?: string; status?: string; type?: string };
    leadSources: { id: number; name: string }[];
    can: { create: boolean; delete: boolean };
}>();

const q = ref(props.filters.q ?? '');
const status = ref(props.filters.status ?? '');
const showCreate = ref(false);

let searchTimeout: ReturnType<typeof setTimeout> | undefined;
watch([q, status], () => {
    clearTimeout(searchTimeout);
    searchTimeout = setTimeout(() => {
        router.get(
            '/crm/clients',
            { q: q.value || undefined, status: status.value || undefined },
            { preserveState: true, replace: true },
        );
    }, 300);
});

const form = useForm({
    type: 'company',
    name: '',
    trade_name: '',
    tax_id: '',
    sector: '',
    email: '',
    phone: '',
    address: '',
    governorate: '',
    city: '',
    website: '',
    lead_source_id: null as number | null,
    status: 'active',
    notes: '',
    force: false,
});

function submit() {
    form.post('/crm/clients', {
        preserveScroll: true,
        onSuccess: () => {
            form.reset();
            showCreate.value = false;
        },
    });
}

const duplicateError = computed(
    () => (form.errors as Partial<Record<string, string>>).duplicate,
);

const statusLabels: Record<string, string> = {
    active: 'Actif',
    inactive: 'Inactif',
    archived: 'Archivé',
};

const statusVariant: Record<string, 'default' | 'secondary' | 'destructive'> = {
    active: 'default',
    inactive: 'secondary',
    archived: 'destructive',
};
</script>

<template>
    <Head title="Clients" />

    <div class="flex h-full flex-1 flex-col gap-4 p-4">
        <div class="flex flex-wrap items-center gap-3">
            <Input
                v-model="q"
                type="search"
                placeholder="Rechercher (nom, email, téléphone, matricule…)"
                class="w-72"
            />
            <FormSelect v-model="status" class="w-44">
                <option value="">Tous les statuts</option>
                <option value="active">Actif</option>
                <option value="inactive">Inactif</option>
                <option value="archived">Archivé</option>
            </FormSelect>
            <div class="ml-auto flex gap-2">
                <Button variant="outline" as-child>
                    <a href="/crm/clients/export">Exporter CSV</a>
                </Button>
                <Button v-if="can.create" variant="outline" as-child>
                    <Link href="/crm/imports?entity=clients">Importer CSV</Link>
                </Button>
                <Button v-if="can.create" @click="showCreate = true">Nouveau client</Button>
            </div>
        </div>

        <FormModal
            v-model:open="showCreate"
            title="Nouveau client"
            description="Fiche entreprise ou particulier — seuls le type et le nom sont obligatoires."
            submit-label="Créer le client"
            :processing="form.processing"
            @submit="submit"
        >
            <div class="grid gap-4 sm:grid-cols-2">
                <FormField label="Type" required :error="form.errors.type">
                    <FormSelect v-model="form.type">
                        <option value="company">Entreprise</option>
                        <option value="individual">Particulier</option>
                    </FormSelect>
                </FormField>
                <FormField label="Raison sociale / Nom" required :error="form.errors.name">
                    <Input v-model="form.name" required />
                </FormField>
                <FormField label="Nom commercial" :error="form.errors.trade_name">
                    <Input v-model="form.trade_name" />
                </FormField>
                <FormField label="Matricule fiscal" :error="form.errors.tax_id">
                    <Input v-model="form.tax_id" />
                </FormField>
                <FormField label="Secteur d'activité" :error="form.errors.sector">
                    <Input v-model="form.sector" />
                </FormField>
                <FormField label="Source d'acquisition" :error="form.errors.lead_source_id">
                    <FormSelect v-model="form.lead_source_id">
                        <option :value="null">—</option>
                        <option v-for="s in leadSources" :key="s.id" :value="s.id">{{ s.name }}</option>
                    </FormSelect>
                </FormField>
            </div>

            <p class="pt-1 text-xs font-medium uppercase tracking-wide text-muted-foreground">Coordonnées</p>
            <div class="grid gap-4 sm:grid-cols-2">
                <FormField label="Email" :error="form.errors.email">
                    <Input v-model="form.email" type="email" />
                </FormField>
                <FormField label="Téléphone" :error="form.errors.phone">
                    <Input v-model="form.phone" />
                </FormField>
                <FormField label="Gouvernorat" :error="form.errors.governorate">
                    <Input v-model="form.governorate" />
                </FormField>
                <FormField label="Ville" :error="form.errors.city">
                    <Input v-model="form.city" />
                </FormField>
                <FormField label="Adresse" full :error="form.errors.address">
                    <Input v-model="form.address" />
                </FormField>
                <FormField label="Site web" full :error="form.errors.website">
                    <Input v-model="form.website" />
                </FormField>
            </div>

            <div
                v-if="duplicateError"
                class="rounded-md border border-amber-500/50 bg-amber-500/10 p-3 text-sm"
            >
                <p class="text-amber-700 dark:text-amber-400">{{ duplicateError }}</p>
                <label class="mt-2 flex items-center gap-2 text-sm">
                    <Checkbox
                        :model-value="form.force"
                        @update:model-value="form.force = $event === true"
                    />
                    Créer quand même
                </label>
            </div>
        </FormModal>

        <div class="overflow-x-auto rounded-xl border border-sidebar-border/70 dark:border-sidebar-border">
            <table class="w-full text-left text-sm">
                <thead>
                    <tr class="border-b border-sidebar-border/70 dark:border-sidebar-border">
                        <th class="px-4 py-3 font-medium">Nom</th>
                        <th class="px-4 py-3 font-medium">Email</th>
                        <th class="px-4 py-3 font-medium">Téléphone</th>
                        <th class="px-4 py-3 font-medium">Ville</th>
                        <th class="px-4 py-3 font-medium">Commercial</th>
                        <th class="px-4 py-3 font-medium">Statut</th>
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="client in clients.data"
                        :key="client.id"
                        class="border-b border-sidebar-border/40 last:border-0 hover:bg-muted/40"
                    >
                        <td class="px-4 py-3">
                            <Link :href="`/crm/clients/${client.id}`" class="font-medium underline-offset-4 hover:underline">
                                {{ client.name }}
                            </Link>
                        </td>
                        <td class="px-4 py-3 text-muted-foreground">{{ client.email ?? '—' }}</td>
                        <td class="px-4 py-3 text-muted-foreground">{{ client.phone ?? '—' }}</td>
                        <td class="px-4 py-3 text-muted-foreground">{{ client.city ?? '—' }}</td>
                        <td class="px-4 py-3 text-muted-foreground">{{ client.owner ?? '—' }}</td>
                        <td class="px-4 py-3">
                            <Badge :variant="statusVariant[client.status] ?? 'secondary'">
                                {{ statusLabels[client.status] ?? client.status }}
                            </Badge>
                        </td>
                    </tr>
                    <tr v-if="clients.data.length === 0">
                        <td colspan="6" class="px-4 py-8 text-center text-muted-foreground">
                            Aucun client trouvé.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <nav v-if="clients.links.length > 3" class="flex flex-wrap gap-1">
            <template v-for="(link, i) in clients.links" :key="i">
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
