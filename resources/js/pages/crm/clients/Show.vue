<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';

interface Contact {
    id: number;
    name: string;
    role: string | null;
    email: string | null;
    phone: string | null;
    is_primary: boolean;
}

interface OpportunityRow {
    id: number;
    title: string;
    amount: string | null;
    currency: string;
    stage: { id: number; name: string } | null;
}

interface ActivityRow {
    id: number;
    description: string;
    event: string | null;
    causer: string;
    date: string | null;
}

interface ClientDetail {
    id: number;
    type: string;
    name: string;
    trade_name: string | null;
    tax_id: string | null;
    sector: string | null;
    email: string | null;
    phone: string | null;
    address: string | null;
    governorate: string | null;
    city: string | null;
    website: string | null;
    status: string;
    notes: string | null;
    lead_source: { id: number; name: string } | null;
    owner: { id: number; name: string } | null;
    contacts: Contact[];
    opportunities: OpportunityRow[];
}

const props = defineProps<{
    client: ClientDetail;
    activities: ActivityRow[];
    leadSources: { id: number; name: string }[];
    can: { update: boolean; delete: boolean };
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Clients', href: '/crm/clients' },
            { title: 'Fiche client', href: '#' },
        ],
    },
});

const editing = ref(false);

const form = useForm({
    type: props.client.type,
    name: props.client.name,
    trade_name: props.client.trade_name ?? '',
    tax_id: props.client.tax_id ?? '',
    sector: props.client.sector ?? '',
    email: props.client.email ?? '',
    phone: props.client.phone ?? '',
    address: props.client.address ?? '',
    governorate: props.client.governorate ?? '',
    city: props.client.city ?? '',
    website: props.client.website ?? '',
    status: props.client.status,
    notes: props.client.notes ?? '',
    force: true, // la fiche existe déjà : pas de re-détection de doublon sur elle-même
});

function saveClient() {
    form.put(`/crm/clients/${props.client.id}`, {
        preserveScroll: true,
        onSuccess: () => (editing.value = false),
    });
}

const contactForm = useForm({
    name: '',
    role: '',
    email: '',
    phone: '',
    is_primary: false,
});

function addContact() {
    contactForm.post(`/crm/clients/${props.client.id}/contacts`, {
        preserveScroll: true,
        onSuccess: () => contactForm.reset(),
    });
}

function deleteContact(contact: Contact) {
    router.delete(`/crm/clients/${props.client.id}/contacts/${contact.id}`, {
        preserveScroll: true,
    });
}

function archiveClient() {
    if (confirm('Archiver ce client ?')) {
        router.delete(`/crm/clients/${props.client.id}`);
    }
}
</script>

<template>
    <Head :title="client.name" />

    <div class="flex h-full flex-1 flex-col gap-6 p-4">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <h1 class="text-2xl font-semibold">{{ client.name }}</h1>
                <p class="text-sm text-muted-foreground">
                    {{ client.type === 'company' ? 'Entreprise' : 'Particulier' }}
                    <span v-if="client.sector"> · {{ client.sector }}</span>
                    <span v-if="client.lead_source"> · Source : {{ client.lead_source.name }}</span>
                </p>
            </div>
            <div class="flex gap-2">
                <button
                    v-if="can.update"
                    type="button"
                    class="rounded-md border border-input px-4 py-2 text-sm"
                    @click="editing = !editing"
                >
                    {{ editing ? 'Annuler' : 'Modifier' }}
                </button>
                <button
                    v-if="can.delete"
                    type="button"
                    class="rounded-md border border-destructive px-4 py-2 text-sm text-destructive"
                    @click="archiveClient"
                >
                    Archiver
                </button>
            </div>
        </div>

        <!-- Fiche / édition -->
        <form
            v-if="editing"
            class="grid gap-3 rounded-xl border border-sidebar-border/70 p-4 md:grid-cols-3 dark:border-sidebar-border"
            @submit.prevent="saveClient"
        >
            <input v-model="form.name" required placeholder="Nom *" class="rounded-md border border-input bg-background px-3 py-2 text-sm" />
            <input v-model="form.trade_name" placeholder="Nom commercial" class="rounded-md border border-input bg-background px-3 py-2 text-sm" />
            <input v-model="form.tax_id" placeholder="Matricule fiscal" class="rounded-md border border-input bg-background px-3 py-2 text-sm" />
            <input v-model="form.sector" placeholder="Secteur" class="rounded-md border border-input bg-background px-3 py-2 text-sm" />
            <input v-model="form.email" type="email" placeholder="Email" class="rounded-md border border-input bg-background px-3 py-2 text-sm" />
            <input v-model="form.phone" placeholder="Téléphone" class="rounded-md border border-input bg-background px-3 py-2 text-sm" />
            <input v-model="form.address" placeholder="Adresse" class="rounded-md border border-input bg-background px-3 py-2 text-sm" />
            <input v-model="form.governorate" placeholder="Gouvernorat" class="rounded-md border border-input bg-background px-3 py-2 text-sm" />
            <input v-model="form.city" placeholder="Ville" class="rounded-md border border-input bg-background px-3 py-2 text-sm" />
            <input v-model="form.website" placeholder="Site web" class="rounded-md border border-input bg-background px-3 py-2 text-sm" />
            <select v-model="form.status" class="rounded-md border border-input bg-background px-3 py-2 text-sm">
                <option value="active">Actif</option>
                <option value="inactive">Inactif</option>
                <option value="archived">Archivé</option>
            </select>
            <textarea v-model="form.notes" placeholder="Notes" rows="2" class="rounded-md border border-input bg-background px-3 py-2 text-sm md:col-span-3" />
            <div class="md:col-span-3">
                <button type="submit" :disabled="form.processing" class="rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground disabled:opacity-50">
                    Enregistrer
                </button>
            </div>
        </form>

        <dl v-else class="grid grid-cols-2 gap-x-6 gap-y-2 rounded-xl border border-sidebar-border/70 p-4 text-sm md:grid-cols-4 dark:border-sidebar-border">
            <div><dt class="text-muted-foreground">Email</dt><dd>{{ client.email ?? '—' }}</dd></div>
            <div><dt class="text-muted-foreground">Téléphone</dt><dd>{{ client.phone ?? '—' }}</dd></div>
            <div><dt class="text-muted-foreground">Matricule fiscal</dt><dd>{{ client.tax_id ?? '—' }}</dd></div>
            <div><dt class="text-muted-foreground">Site web</dt><dd>{{ client.website ?? '—' }}</dd></div>
            <div><dt class="text-muted-foreground">Adresse</dt><dd>{{ client.address ?? '—' }}</dd></div>
            <div><dt class="text-muted-foreground">Gouvernorat</dt><dd>{{ client.governorate ?? '—' }}</dd></div>
            <div><dt class="text-muted-foreground">Ville</dt><dd>{{ client.city ?? '—' }}</dd></div>
            <div><dt class="text-muted-foreground">Commercial</dt><dd>{{ client.owner?.name ?? '—' }}</dd></div>
            <div v-if="client.notes" class="col-span-full">
                <dt class="text-muted-foreground">Notes</dt>
                <dd class="whitespace-pre-line">{{ client.notes }}</dd>
            </div>
        </dl>

        <div class="grid gap-6 lg:grid-cols-2">
            <!-- Contacts -->
            <section class="rounded-xl border border-sidebar-border/70 p-4 dark:border-sidebar-border">
                <h2 class="mb-3 font-semibold">Contacts</h2>
                <ul class="space-y-2">
                    <li
                        v-for="contact in client.contacts"
                        :key="contact.id"
                        class="flex items-center justify-between rounded-md border border-sidebar-border/40 px-3 py-2 text-sm"
                    >
                        <div>
                            <span class="font-medium">{{ contact.name }}</span>
                            <span v-if="contact.is_primary" class="ml-1 text-xs text-primary">(principal)</span>
                            <span v-if="contact.role" class="text-muted-foreground"> — {{ contact.role }}</span>
                            <div class="text-muted-foreground">
                                {{ contact.email ?? '' }} {{ contact.phone ? '· ' + contact.phone : '' }}
                            </div>
                        </div>
                        <button
                            v-if="can.update"
                            type="button"
                            class="text-sm text-destructive underline-offset-4 hover:underline"
                            @click="deleteContact(contact)"
                        >
                            Supprimer
                        </button>
                    </li>
                    <li v-if="client.contacts.length === 0" class="text-sm text-muted-foreground">
                        Aucun contact.
                    </li>
                </ul>
                <form v-if="can.update" class="mt-3 grid gap-2 md:grid-cols-2" @submit.prevent="addContact">
                    <input v-model="contactForm.name" required placeholder="Nom *" class="rounded-md border border-input bg-background px-3 py-2 text-sm" />
                    <input v-model="contactForm.role" placeholder="Fonction" class="rounded-md border border-input bg-background px-3 py-2 text-sm" />
                    <input v-model="contactForm.email" type="email" placeholder="Email" class="rounded-md border border-input bg-background px-3 py-2 text-sm" />
                    <input v-model="contactForm.phone" placeholder="Téléphone" class="rounded-md border border-input bg-background px-3 py-2 text-sm" />
                    <div class="flex items-center gap-3 md:col-span-2">
                        <label class="flex items-center gap-2 text-sm">
                            <input v-model="contactForm.is_primary" type="checkbox" /> Contact principal
                        </label>
                        <button type="submit" :disabled="contactForm.processing" class="rounded-md bg-primary px-3 py-1.5 text-sm text-primary-foreground disabled:opacity-50">
                            Ajouter
                        </button>
                    </div>
                </form>
            </section>

            <!-- Opportunités -->
            <section class="rounded-xl border border-sidebar-border/70 p-4 dark:border-sidebar-border">
                <h2 class="mb-3 font-semibold">Opportunités</h2>
                <ul class="space-y-2">
                    <li
                        v-for="o in client.opportunities"
                        :key="o.id"
                        class="flex items-center justify-between rounded-md border border-sidebar-border/40 px-3 py-2 text-sm"
                    >
                        <span>{{ o.title }}</span>
                        <span class="text-muted-foreground">
                            {{ o.stage?.name }} <template v-if="o.amount">· {{ o.amount }} {{ o.currency }}</template>
                        </span>
                    </li>
                    <li v-if="client.opportunities.length === 0" class="text-sm text-muted-foreground">
                        Aucune opportunité.
                    </li>
                </ul>
            </section>
        </div>

        <!-- Historique -->
        <section class="rounded-xl border border-sidebar-border/70 p-4 dark:border-sidebar-border">
            <h2 class="mb-3 font-semibold">Historique</h2>
            <ul class="space-y-1 text-sm">
                <li v-for="a in activities" :key="a.id" class="flex gap-3">
                    <span class="w-32 shrink-0 text-muted-foreground">{{ a.date }}</span>
                    <span>{{ a.description }} <span class="text-muted-foreground">— {{ a.causer }}</span></span>
                </li>
                <li v-if="activities.length === 0" class="text-muted-foreground">Aucune activité.</li>
            </ul>
        </section>
    </div>
</template>
