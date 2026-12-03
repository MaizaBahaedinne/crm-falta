<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';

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
</script>

<template>
    <Head title="Clients" />

    <div class="flex h-full flex-1 flex-col gap-4 p-4">
        <div class="flex flex-wrap items-center gap-3">
            <input
                v-model="q"
                type="search"
                placeholder="Rechercher (nom, email, téléphone, matricule…)"
                class="w-72 rounded-md border border-input bg-background px-3 py-2 text-sm"
            />
            <select
                v-model="status"
                class="rounded-md border border-input bg-background px-3 py-2 text-sm"
            >
                <option value="">Tous les statuts</option>
                <option value="active">Actif</option>
                <option value="inactive">Inactif</option>
                <option value="archived">Archivé</option>
            </select>
            <div class="ml-auto flex gap-2">
                <a
                    href="/crm/clients/export"
                    class="rounded-md border border-input px-4 py-2 text-sm"
                >
                    Exporter CSV
                </a>
                <button
                    v-if="can.create"
                    type="button"
                    class="rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground"
                    @click="showCreate = !showCreate"
                >
                    Nouveau client
                </button>
            </div>
        </div>

        <form
            v-if="showCreate"
            class="grid gap-3 rounded-xl border border-sidebar-border/70 p-4 md:grid-cols-3 dark:border-sidebar-border"
            @submit.prevent="submit"
        >
            <select v-model="form.type" class="rounded-md border border-input bg-background px-3 py-2 text-sm">
                <option value="company">Entreprise</option>
                <option value="individual">Particulier</option>
            </select>
            <input v-model="form.name" required placeholder="Raison sociale / Nom *" class="rounded-md border border-input bg-background px-3 py-2 text-sm" />
            <input v-model="form.trade_name" placeholder="Nom commercial" class="rounded-md border border-input bg-background px-3 py-2 text-sm" />
            <input v-model="form.tax_id" placeholder="Matricule fiscal" class="rounded-md border border-input bg-background px-3 py-2 text-sm" />
            <input v-model="form.sector" placeholder="Secteur d'activité" class="rounded-md border border-input bg-background px-3 py-2 text-sm" />
            <input v-model="form.email" type="email" placeholder="Email" class="rounded-md border border-input bg-background px-3 py-2 text-sm" />
            <input v-model="form.phone" placeholder="Téléphone" class="rounded-md border border-input bg-background px-3 py-2 text-sm" />
            <input v-model="form.governorate" placeholder="Gouvernorat" class="rounded-md border border-input bg-background px-3 py-2 text-sm" />
            <input v-model="form.city" placeholder="Ville" class="rounded-md border border-input bg-background px-3 py-2 text-sm" />
            <select v-model="form.lead_source_id" class="rounded-md border border-input bg-background px-3 py-2 text-sm">
                <option :value="null">Source d'acquisition…</option>
                <option v-for="s in leadSources" :key="s.id" :value="s.id">{{ s.name }}</option>
            </select>
            <div class="flex items-center gap-2 md:col-span-2">
                <button
                    type="submit"
                    :disabled="form.processing"
                    class="rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground disabled:opacity-50"
                >
                    Créer
                </button>
                <label v-if="duplicateError" class="flex items-center gap-2 text-sm">
                    <input v-model="form.force" type="checkbox" /> Forcer la création
                </label>
            </div>
            <p v-if="duplicateError" class="text-sm text-destructive md:col-span-3">
                {{ duplicateError }}
            </p>
            <p v-if="form.errors.name" class="text-sm text-destructive md:col-span-3">
                {{ form.errors.name }}
            </p>
        </form>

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
                        <td class="px-4 py-3">{{ statusLabels[client.status] ?? client.status }}</td>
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
