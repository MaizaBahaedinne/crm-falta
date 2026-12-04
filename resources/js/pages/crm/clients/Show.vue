<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';
import FormField from '@/components/FormField.vue';
import FormModal from '@/components/FormModal.vue';
import FormSelect from '@/components/FormSelect.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';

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

const showEdit = ref(false);
const showAddContact = ref(false);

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
        onSuccess: () => (showEdit.value = false),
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
        onSuccess: () => {
            contactForm.reset();
            showAddContact.value = false;
        },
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
                <Button v-if="can.update" variant="outline" @click="showEdit = true">
                    Modifier
                </Button>
                <Button
                    v-if="can.delete"
                    variant="outline"
                    class="text-destructive"
                    @click="archiveClient"
                >
                    Archiver
                </Button>
            </div>
        </div>

        <FormModal
            v-model:open="showEdit"
            title="Modifier le client"
            description="Mettez à jour la fiche : seuls le type et le nom sont obligatoires."
            submit-label="Enregistrer"
            :processing="form.processing"
            @submit="saveClient"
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
                <FormField label="Statut" :error="form.errors.status">
                    <FormSelect v-model="form.status">
                        <option value="active">Actif</option>
                        <option value="inactive">Inactif</option>
                        <option value="archived">Archivé</option>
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

            <p class="pt-1 text-xs font-medium uppercase tracking-wide text-muted-foreground">Suivi</p>
            <div class="grid gap-4">
                <FormField label="Notes" full :error="form.errors.notes">
                    <textarea
                        v-model="form.notes"
                        class="border-input dark:bg-input/30 min-h-20 w-full rounded-md border bg-transparent px-3 py-2 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-ring/50 focus-visible:ring-[3px]"
                    />
                </FormField>
            </div>
        </FormModal>

        <dl class="grid grid-cols-2 gap-x-6 gap-y-2 rounded-xl border border-sidebar-border/70 p-4 text-sm md:grid-cols-4 dark:border-sidebar-border">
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
                <div class="mb-3 flex items-center justify-between">
                    <h2 class="font-semibold">Contacts</h2>
                    <Button v-if="can.update" variant="outline" size="sm" @click="showAddContact = true">
                        Ajouter un contact
                    </Button>
                </div>
                <ul class="space-y-2">
                    <li
                        v-for="contact in client.contacts"
                        :key="contact.id"
                        class="flex items-center justify-between gap-2 rounded-md border border-sidebar-border/40 px-3 py-2 text-sm"
                    >
                        <div>
                            <span class="font-medium">{{ contact.name }}</span>
                            <Badge v-if="contact.is_primary" variant="secondary" class="ml-1.5">Principal</Badge>
                            <span v-if="contact.role" class="text-muted-foreground"> — {{ contact.role }}</span>
                            <div class="text-muted-foreground">
                                {{ contact.email ?? '' }} {{ contact.phone ? '· ' + contact.phone : '' }}
                            </div>
                        </div>
                        <Button
                            v-if="can.update"
                            variant="ghost"
                            size="sm"
                            class="text-destructive"
                            @click="deleteContact(contact)"
                        >
                            Supprimer
                        </Button>
                    </li>
                    <li v-if="client.contacts.length === 0" class="text-sm text-muted-foreground">
                        Aucun contact.
                    </li>
                </ul>

                <FormModal
                    v-model:open="showAddContact"
                    title="Ajouter un contact"
                    description="Personne à joindre chez ce client."
                    submit-label="Ajouter"
                    size="sm"
                    :processing="contactForm.processing"
                    @submit="addContact"
                >
                    <div class="grid gap-4">
                        <FormField label="Nom" required :error="contactForm.errors.name">
                            <Input v-model="contactForm.name" required />
                        </FormField>
                        <FormField label="Fonction" :error="contactForm.errors.role">
                            <Input v-model="contactForm.role" />
                        </FormField>
                        <FormField label="Email" :error="contactForm.errors.email">
                            <Input v-model="contactForm.email" type="email" />
                        </FormField>
                        <FormField label="Téléphone" :error="contactForm.errors.phone">
                            <Input v-model="contactForm.phone" />
                        </FormField>
                        <label class="flex items-center gap-2 text-sm">
                            <Checkbox
                                :model-value="contactForm.is_primary"
                                @update:model-value="contactForm.is_primary = $event === true"
                            />
                            Contact principal
                        </label>
                    </div>
                </FormModal>
            </section>

            <!-- Opportunités -->
            <section class="rounded-xl border border-sidebar-border/70 p-4 dark:border-sidebar-border">
                <h2 class="mb-3 font-semibold">Opportunités</h2>
                <ul class="space-y-2">
                    <li
                        v-for="o in client.opportunities"
                        :key="o.id"
                        class="flex items-center justify-between gap-2 rounded-md border border-sidebar-border/40 px-3 py-2 text-sm"
                    >
                        <span>{{ o.title }}</span>
                        <span class="flex items-center gap-2 text-muted-foreground">
                            <Badge v-if="o.stage" variant="outline">{{ o.stage.name }}</Badge>
                            <template v-if="o.amount">{{ o.amount }} {{ o.currency }}</template>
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
