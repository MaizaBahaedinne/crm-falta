<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { ref, watch } from 'vue';
import FormField from '@/components/FormField.vue';
import FormModal from '@/components/FormModal.vue';
import FormSelect from '@/components/FormSelect.vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { usePwa } from '@/composables/usePwa';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Événements', href: '/events' },
            { title: 'Fiche événement', href: '#' },
        ],
    },
});

interface StaffRow {
    id: number;
    role: string | null;
    user: { id: number; name: string };
}

interface ChecklistItem {
    id: number;
    label: string;
    is_done: boolean;
    updated_at: string | null;
}

interface Checklist {
    id: number;
    name: string;
    items: ChecklistItem[];
}

interface ActivityRow {
    id: number;
    description: string;
    causer: string;
    date: string | null;
}

interface VendorRow {
    id: number;
    service: string | null;
    cost: string | null;
    rating: number | null;
    vendor: { id: number; name: string; type: string };
}

interface ResourceRow {
    id: number;
    quantity: number;
    resource: { id: number; name: string; category: string | null };
}

interface EventDetail {
    id: number;
    reference: string;
    title: string;
    client_id: number | null;
    concept_id: number | null;
    event_type: string | null;
    starts_at: string | null;
    ends_at: string | null;
    city: string | null;
    governorate: string | null;
    address: string | null;
    venue: string | null;
    expected_participants: number | null;
    actual_participants: number | null;
    estimated_budget: string | null;
    actual_budget: string | null;
    manager_id: number | null;
    status: string;
    status_label: string;
    notes: string | null;
    client: { id: number; name: string } | null;
    opportunity: { id: number; title: string } | null;
    concept: { id: number; name: string } | null;
    manager: { id: number; name: string } | null;
    staff: StaffRow[];
    checklists: Checklist[];
    vendors: VendorRow[];
    resources: ResourceRow[];
}

const props = defineProps<{
    event: EventDetail;
    allowedTransitions: { value: string; label: string }[];
    activities: ActivityRow[];
    members: { id: number; name: string }[];
    clients: { id: number; name: string }[];
    concepts: { id: number; name: string }[];
    availableVendors: { id: number; name: string; type: string }[];
    availableResources: { id: number; name: string; category: string | null }[];
    profitability: {
        invoiced_ht: string;
        collected: string;
        expenses_committed: string;
        expenses_paid: string;
        vendor_costs: string;
        direct_costs: string;
        estimated_margin: string | null;
        gross_margin: string;
        margin_rate: string | null;
    } | null;
    can: { update: boolean; delete: boolean; confirm: boolean; cancel: boolean };
}>();

function money(v: string): string {
    return Number(v).toLocaleString('fr-TN', { minimumFractionDigits: 3 }) + ' TND';
}

const editing = ref(false);

const form = useForm({
    title: props.event.title,
    client_id: props.event.client_id,
    concept_id: props.event.concept_id,
    event_type: props.event.event_type ?? '',
    starts_at: props.event.starts_at ?? '',
    ends_at: props.event.ends_at ?? '',
    city: props.event.city ?? '',
    governorate: props.event.governorate ?? '',
    address: props.event.address ?? '',
    venue: props.event.venue ?? '',
    expected_participants: props.event.expected_participants,
    actual_participants: props.event.actual_participants,
    estimated_budget: props.event.estimated_budget ? Number(props.event.estimated_budget) : null,
    actual_budget: props.event.actual_budget ? Number(props.event.actual_budget) : null,
    manager_id: props.event.manager_id,
    notes: props.event.notes ?? '',
});

function save() {
    form.put(`/events/${props.event.id}`, {
        preserveScroll: true,
        onSuccess: () => (editing.value = false),
    });
}

const statusError = ref('');

function changeStatus(e: globalThis.Event) {
    const value = (e.target as HTMLSelectElement).value;
    if (!value) return;
    statusError.value = '';
    router.patch(
        `/events/${props.event.id}/status`,
        { status: value },
        {
            preserveScroll: true,
            onError: (errors) => {
                statusError.value = Object.values(errors).join(' ');
            },
        },
    );
}

const staffForm = useForm({ user_id: null as number | null, role: '' });

function addStaff() {
    staffForm.post(`/events/${props.event.id}/staff`, {
        preserveScroll: true,
        onSuccess: () => staffForm.reset(),
    });
}

const checklistForm = useForm({ name: '' });

function addChecklist() {
    checklistForm.post(`/events/${props.event.id}/checklists`, {
        preserveScroll: true,
        onSuccess: () => checklistForm.reset(),
    });
}

const newItems = ref<Record<number, string>>({});

function addItem(checklist: Checklist) {
    const label = newItems.value[checklist.id]?.trim();
    if (!label) return;
    router.post(
        `/events/${props.event.id}/checklists/${checklist.id}/items`,
        { label },
        { preserveScroll: true, onSuccess: () => (newItems.value[checklist.id] = '') },
    );
}

// Hors ligne (CDC §15) : la case est mise en file et synchronisée au retour
// de la connexion ; l'état local est affiché en attendant. Couvre aussi le
// réseau instable que le navigateur ne détecte pas (échec de la requête).
const { isOnline, queueChecklistItem } = usePwa();
const offlineState = ref<Record<number, boolean>>({});

watch(
    () => props.event,
    () => (offlineState.value = {}),
);

function isDone(item: ChecklistItem): boolean {
    return offlineState.value[item.id] ?? item.is_done;
}

function queueToggle(item: ChecklistItem) {
    const next = !isDone(item);
    queueChecklistItem(
        { id: item.id, label: item.label, is_done: item.is_done, version: item.updated_at },
        next,
    );
    offlineState.value = { ...offlineState.value, [item.id]: next };
}

function toggleItem(checklist: Checklist, item: ChecklistItem) {
    if (!isOnline.value || item.id in offlineState.value) {
        queueToggle(item);

        return;
    }

    router.patch(
        `/events/${props.event.id}/checklists/${checklist.id}/items/${item.id}`,
        {},
        {
            preserveScroll: true,
            onNetworkError: () => {
                queueToggle(item);

                return false;
            },
        },
    );
}

function archiveEvent() {
    if (confirm('Archiver cet événement ?')) {
        router.delete(`/events/${props.event.id}`);
    }
}

const vendorForm = useForm({
    vendor_id: null as number | null,
    service: '',
    cost: null as number | null,
});

function addVendor() {
    vendorForm.post(`/events/${props.event.id}/vendors`, {
        preserveScroll: true,
        onSuccess: () => vendorForm.reset(),
    });
}

function rateVendor(prestation: VendorRow, e: globalThis.Event) {
    const rating = Number((e.target as HTMLSelectElement).value);
    if (!rating) return;
    router.put(
        `/events/${props.event.id}/vendors/${prestation.id}`,
        { rating },
        { preserveScroll: true },
    );
}

const resourceForm = useForm({
    resource_id: null as number | null,
    quantity: 1,
});

function reserveResource() {
    resourceForm.post(`/events/${props.event.id}/resources`, {
        preserveScroll: true,
        onSuccess: () => resourceForm.reset(),
    });
}
</script>

<template>
    <Head :title="event.title" />

    <div class="flex h-full flex-1 flex-col gap-6 p-4">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <p class="font-mono text-xs text-muted-foreground">{{ event.reference }}</p>
                <h1 class="text-2xl font-semibold">{{ event.title }}</h1>
                <p class="text-sm text-muted-foreground">
                    <span class="font-medium text-foreground">{{ event.status_label }}</span>
                    <span v-if="event.client"> · {{ event.client.name }}</span>
                    <span v-if="event.concept"> · {{ event.concept.name }}</span>
                </p>
            </div>
            <div class="flex items-center gap-2">
                <FormSelect
                    v-if="can.update && allowedTransitions.length > 0"
                    class="w-48"
                    @change="changeStatus"
                >
                    <option value="">Changer le statut...</option>
                    <option v-for="t in allowedTransitions" :key="t.value" :value="t.value">→ {{ t.label }}</option>
                </FormSelect>
                <Button v-if="can.update" variant="outline" @click="editing = true">
                    Modifier
                </Button>
                <Button
                    v-if="can.delete"
                    variant="outline"
                    class="border-destructive/50 text-destructive hover:bg-destructive/10 hover:text-destructive"
                    @click="archiveEvent"
                >
                    Archiver
                </Button>
            </div>
        </div>
        <p v-if="statusError" class="rounded-md border border-destructive/50 px-3 py-2 text-sm text-destructive">
            {{ statusError }}
        </p>

        <!-- Modale d'édition -->
        <FormModal
            v-model:open="editing"
            title="Modifier l'événement"
            description="Mettez à jour les informations de la fiche événement."
            submit-label="Enregistrer"
            size="xl"
            :processing="form.processing"
            @submit="save"
        >
            <p class="pt-1 text-xs font-medium uppercase tracking-wide text-muted-foreground">Général</p>
            <div class="grid gap-4 sm:grid-cols-2">
                <FormField label="Titre" required full :error="form.errors.title">
                    <Input v-model="form.title" required />
                </FormField>
                <FormField label="Client" :error="form.errors.client_id">
                    <FormSelect v-model="form.client_id">
                        <option :value="null">—</option>
                        <option v-for="c in clients" :key="c.id" :value="c.id">{{ c.name }}</option>
                    </FormSelect>
                </FormField>
                <FormField label="Concept" :error="form.errors.concept_id">
                    <FormSelect v-model="form.concept_id">
                        <option :value="null">—</option>
                        <option v-for="c in concepts" :key="c.id" :value="c.id">{{ c.name }}</option>
                    </FormSelect>
                </FormField>
                <FormField label="Type d'événement" full :error="form.errors.event_type">
                    <Input v-model="form.event_type" placeholder="Séminaire, team building..." />
                </FormField>
            </div>

            <p class="pt-1 text-xs font-medium uppercase tracking-wide text-muted-foreground">Dates</p>
            <div class="grid gap-4 sm:grid-cols-2">
                <FormField label="Début" :error="form.errors.starts_at">
                    <Input v-model="form.starts_at" type="datetime-local" />
                </FormField>
                <FormField label="Fin" :error="form.errors.ends_at">
                    <Input v-model="form.ends_at" type="datetime-local" />
                </FormField>
            </div>

            <p class="pt-1 text-xs font-medium uppercase tracking-wide text-muted-foreground">Lieu</p>
            <div class="grid gap-4 sm:grid-cols-2">
                <FormField label="Ville" :error="form.errors.city">
                    <Input v-model="form.city" />
                </FormField>
                <FormField label="Gouvernorat" :error="form.errors.governorate">
                    <Input v-model="form.governorate" />
                </FormField>
                <FormField label="Lieu" :error="form.errors.venue">
                    <Input v-model="form.venue" placeholder="Hôtel, salle, domaine..." />
                </FormField>
                <FormField label="Adresse" :error="form.errors.address">
                    <Input v-model="form.address" />
                </FormField>
            </div>

            <p class="pt-1 text-xs font-medium uppercase tracking-wide text-muted-foreground">Organisation</p>
            <div class="grid gap-4 sm:grid-cols-2">
                <FormField label="Participants prévus" :error="form.errors.expected_participants">
                    <Input
                        type="number"
                        min="1"
                        :model-value="form.expected_participants ?? ''"
                        @update:model-value="form.expected_participants = $event === '' ? null : Number($event)"
                    />
                </FormField>
                <FormField label="Participants réels" :error="form.errors.actual_participants">
                    <Input
                        type="number"
                        min="0"
                        :model-value="form.actual_participants ?? ''"
                        @update:model-value="form.actual_participants = $event === '' ? null : Number($event)"
                    />
                </FormField>
                <FormField label="Budget estimé (TND)" :error="form.errors.estimated_budget">
                    <Input
                        type="number"
                        min="0"
                        step="0.001"
                        :model-value="form.estimated_budget ?? ''"
                        @update:model-value="form.estimated_budget = $event === '' ? null : Number($event)"
                    />
                </FormField>
                <FormField label="Budget réel (TND)" :error="form.errors.actual_budget">
                    <Input
                        type="number"
                        min="0"
                        step="0.001"
                        :model-value="form.actual_budget ?? ''"
                        @update:model-value="form.actual_budget = $event === '' ? null : Number($event)"
                    />
                </FormField>
                <FormField label="Chef de projet" full :error="form.errors.manager_id">
                    <FormSelect v-model="form.manager_id">
                        <option :value="null">—</option>
                        <option v-for="m in members" :key="m.id" :value="m.id">{{ m.name }}</option>
                    </FormSelect>
                </FormField>
                <FormField label="Notes / programme" full :error="form.errors.notes">
                    <textarea
                        v-model="form.notes"
                        rows="3"
                        class="border-input dark:bg-input/30 min-h-20 w-full rounded-md border bg-transparent px-3 py-2 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-ring/50 focus-visible:ring-[3px]"
                    />
                </FormField>
            </div>
        </FormModal>

        <!-- Fiche -->
        <dl class="grid grid-cols-2 gap-x-6 gap-y-2 rounded-xl border border-sidebar-border/70 p-4 text-sm md:grid-cols-4 dark:border-sidebar-border">
            <div><dt class="text-muted-foreground">Début</dt><dd>{{ event.starts_at?.replace('T', ' ') ?? '—' }}</dd></div>
            <div><dt class="text-muted-foreground">Fin</dt><dd>{{ event.ends_at?.replace('T', ' ') ?? '—' }}</dd></div>
            <div><dt class="text-muted-foreground">Ville</dt><dd>{{ event.city ?? '—' }}</dd></div>
            <div><dt class="text-muted-foreground">Lieu</dt><dd>{{ event.venue ?? '—' }}</dd></div>
            <div><dt class="text-muted-foreground">Participants prévus</dt><dd>{{ event.expected_participants ?? '—' }}</dd></div>
            <div><dt class="text-muted-foreground">Participants réels</dt><dd>{{ event.actual_participants ?? '—' }}</dd></div>
            <div><dt class="text-muted-foreground">Budget estimé</dt><dd>{{ event.estimated_budget ? event.estimated_budget + ' TND' : '—' }}</dd></div>
            <div><dt class="text-muted-foreground">Budget réel</dt><dd>{{ event.actual_budget ? event.actual_budget + ' TND' : '—' }}</dd></div>
            <div><dt class="text-muted-foreground">Chef de projet</dt><dd>{{ event.manager?.name ?? '—' }}</dd></div>
            <div><dt class="text-muted-foreground">Opportunité liée</dt><dd>{{ event.opportunity?.title ?? '—' }}</dd></div>
            <div v-if="event.notes" class="col-span-full">
                <dt class="text-muted-foreground">Notes</dt>
                <dd class="whitespace-pre-line">{{ event.notes }}</dd>
            </div>
        </dl>

        <div class="grid gap-6 lg:grid-cols-2">
            <!-- Équipe -->
            <section class="rounded-xl border border-sidebar-border/70 p-4 dark:border-sidebar-border">
                <h2 class="mb-3 font-semibold">Équipe</h2>
                <ul class="space-y-2">
                    <li v-for="s in event.staff" :key="s.id" class="flex items-center justify-between rounded-md border border-sidebar-border/40 px-3 py-2 text-sm">
                        <span>
                            <span class="font-medium">{{ s.user.name }}</span>
                            <span v-if="s.role" class="text-muted-foreground"> — {{ s.role }}</span>
                        </span>
                        <Button
                            v-if="can.update"
                            variant="ghost"
                            size="sm"
                            class="text-destructive hover:text-destructive"
                            @click="router.delete(`/events/${event.id}/staff/${s.id}`, { preserveScroll: true })"
                        >
                            Retirer
                        </Button>
                    </li>
                    <li v-if="event.staff.length === 0" class="text-sm text-muted-foreground">Aucune affectation.</li>
                </ul>
                <form v-if="can.update" class="mt-3 flex flex-wrap items-center gap-2" @submit.prevent="addStaff">
                    <FormSelect v-model="staffForm.user_id" required class="h-8 w-44">
                        <option :value="null">Collaborateur...</option>
                        <option v-for="m in members" :key="m.id" :value="m.id">{{ m.name }}</option>
                    </FormSelect>
                    <Input v-model="staffForm.role" placeholder="Rôle (animateur...)" class="h-8 w-40" />
                    <Button type="submit" size="sm" :disabled="staffForm.processing">Affecter</Button>
                </form>
            </section>

            <!-- Checklists -->
            <section class="rounded-xl border border-sidebar-border/70 p-4 dark:border-sidebar-border">
                <h2 class="mb-3 font-semibold">Checklists</h2>
                <div v-for="cl in event.checklists" :key="cl.id" class="mb-4">
                    <div class="mb-1 flex items-center justify-between">
                        <h3 class="text-sm font-medium">{{ cl.name }}</h3>
                        <span class="text-xs text-muted-foreground">
                            {{ cl.items.filter((i) => isDone(i)).length }}/{{ cl.items.length }}
                        </span>
                    </div>
                    <ul class="space-y-1">
                        <li v-for="item in cl.items" :key="item.id" class="flex items-center gap-2 text-sm">
                            <Checkbox
                                :model-value="isDone(item)"
                                :disabled="!can.update"
                                @update:model-value="toggleItem(cl, item)"
                            />
                            <span :class="{ 'text-muted-foreground line-through': isDone(item) }">{{ item.label }}</span>
                            <span v-if="item.id in offlineState" class="text-xs text-amber-600">(en attente de synchro)</span>
                        </li>
                    </ul>
                    <form v-if="can.update" class="mt-2 flex items-center gap-2" @submit.prevent="addItem(cl)">
                        <Input
                            v-model="newItems[cl.id]"
                            placeholder="Nouvelle tâche..."
                            class="h-8 flex-1"
                        />
                        <Button type="submit" variant="outline" size="sm">+</Button>
                    </form>
                </div>
                <form v-if="can.update" class="flex items-center gap-2" @submit.prevent="addChecklist">
                    <Input v-model="checklistForm.name" required placeholder="Nouvelle checklist (ex. Logistique)" class="h-8 flex-1" />
                    <Button type="submit" size="sm" :disabled="checklistForm.processing">Créer</Button>
                </form>
            </section>
        </div>

        <div class="grid gap-6 lg:grid-cols-2">
            <!-- Prestataires -->
            <section class="rounded-xl border border-sidebar-border/70 p-4 dark:border-sidebar-border">
                <h2 class="mb-3 font-semibold">Prestataires</h2>
                <ul class="space-y-2">
                    <li
                        v-for="p in event.vendors"
                        :key="p.id"
                        class="flex flex-wrap items-center justify-between gap-2 rounded-md border border-sidebar-border/40 px-3 py-2 text-sm"
                    >
                        <span>
                            <span class="font-medium">{{ p.vendor.name }}</span>
                            <span class="text-muted-foreground"> ({{ p.vendor.type }})</span>
                            <span v-if="p.service" class="text-muted-foreground"> — {{ p.service }}</span>
                            <span v-if="p.cost" class="text-muted-foreground"> · {{ p.cost }} TND</span>
                        </span>
                        <span class="flex items-center gap-2">
                            <span v-if="p.rating" class="text-amber-500">{{ '★'.repeat(p.rating) }}</span>
                            <FormSelect
                                v-else-if="can.update"
                                class="h-7 w-24 text-xs"
                                @change="rateVendor(p, $event)"
                            >
                                <option value="">Noter...</option>
                                <option v-for="n in 5" :key="n" :value="n">{{ n }} ★</option>
                            </FormSelect>
                            <Button
                                v-if="can.update"
                                variant="ghost"
                                size="sm"
                                class="text-destructive hover:text-destructive"
                                @click="router.delete(`/events/${event.id}/vendors/${p.id}`, { preserveScroll: true })"
                            >
                                Retirer
                            </Button>
                        </span>
                    </li>
                    <li v-if="event.vendors.length === 0" class="text-sm text-muted-foreground">Aucun prestataire.</li>
                </ul>
                <form v-if="can.update" class="mt-3 flex flex-wrap items-center gap-2" @submit.prevent="addVendor">
                    <FormSelect v-model="vendorForm.vendor_id" required class="h-8 w-48">
                        <option :value="null">Prestataire...</option>
                        <option v-for="v in availableVendors" :key="v.id" :value="v.id">{{ v.name }} ({{ v.type }})</option>
                    </FormSelect>
                    <Input v-model="vendorForm.service" placeholder="Prestation" class="h-8 w-36" />
                    <Input
                        type="number"
                        min="0"
                        step="0.001"
                        placeholder="Coût (TND)"
                        class="h-8 w-32"
                        :model-value="vendorForm.cost ?? ''"
                        @update:model-value="vendorForm.cost = $event === '' ? null : Number($event)"
                    />
                    <Button type="submit" size="sm" :disabled="vendorForm.processing">Affecter</Button>
                </form>
            </section>

            <!-- Ressources -->
            <section class="rounded-xl border border-sidebar-border/70 p-4 dark:border-sidebar-border">
                <h2 class="mb-3 font-semibold">Ressources réservées</h2>
                <ul class="space-y-2">
                    <li
                        v-for="r in event.resources"
                        :key="r.id"
                        class="flex items-center justify-between rounded-md border border-sidebar-border/40 px-3 py-2 text-sm"
                    >
                        <span>
                            <span class="font-medium">{{ r.resource.name }}</span>
                            <span v-if="r.resource.category" class="text-muted-foreground"> ({{ r.resource.category }})</span>
                            <span v-if="r.quantity > 1" class="text-muted-foreground"> × {{ r.quantity }}</span>
                        </span>
                        <Button
                            v-if="can.update"
                            variant="ghost"
                            size="sm"
                            class="text-destructive hover:text-destructive"
                            @click="router.delete(`/events/${event.id}/resources/${r.id}`, { preserveScroll: true })"
                        >
                            Libérer
                        </Button>
                    </li>
                    <li v-if="event.resources.length === 0" class="text-sm text-muted-foreground">Aucune ressource réservée.</li>
                </ul>
                <form v-if="can.update" class="mt-3 flex flex-wrap items-center gap-2" @submit.prevent="reserveResource">
                    <FormSelect v-model="resourceForm.resource_id" required class="h-8 w-48">
                        <option :value="null">Ressource...</option>
                        <option v-for="r in availableResources" :key="r.id" :value="r.id">
                            {{ r.name }}<template v-if="r.category"> ({{ r.category }})</template>
                        </option>
                    </FormSelect>
                    <Input
                        type="number"
                        min="1"
                        class="h-8 w-20"
                        :model-value="resourceForm.quantity"
                        @update:model-value="resourceForm.quantity = Number($event)"
                    />
                    <Button type="submit" size="sm" :disabled="resourceForm.processing">Réserver</Button>
                </form>
                <p v-if="resourceForm.errors.resource_id" class="mt-2 text-sm text-destructive">
                    {{ resourceForm.errors.resource_id }}
                </p>
            </section>
        </div>

        <!-- Rentabilité (CDC §9.4) -->
        <section
            v-if="profitability"
            class="rounded-xl border border-sidebar-border/70 p-4 dark:border-sidebar-border"
        >
            <h2 class="mb-3 font-semibold">Rentabilité</h2>
            <div class="grid grid-cols-2 gap-x-6 gap-y-2 text-sm md:grid-cols-4">
                <div><p class="text-muted-foreground">CA facturé HT</p><p class="font-medium">{{ money(profitability.invoiced_ht) }}</p></div>
                <div><p class="text-muted-foreground">Encaissé</p><p class="font-medium">{{ money(profitability.collected) }}</p></div>
                <div><p class="text-muted-foreground">Dépenses engagées</p><p class="font-medium">{{ money(profitability.expenses_committed) }}</p></div>
                <div><p class="text-muted-foreground">Dépenses payées</p><p class="font-medium">{{ money(profitability.expenses_paid) }}</p></div>
                <div><p class="text-muted-foreground">Coûts prestataires</p><p class="font-medium">{{ money(profitability.vendor_costs) }}</p></div>
                <div><p class="text-muted-foreground">Coûts directs</p><p class="font-medium">{{ money(profitability.direct_costs) }}</p></div>
                <div>
                    <p class="text-muted-foreground">Marge brute</p>
                    <p class="font-semibold" :class="Number(profitability.gross_margin) >= 0 ? 'text-green-600 dark:text-green-400' : 'text-destructive'">
                        {{ money(profitability.gross_margin) }}
                    </p>
                </div>
                <div>
                    <p class="text-muted-foreground">Taux de marge</p>
                    <p class="font-semibold">{{ profitability.margin_rate !== null ? profitability.margin_rate + ' %' : '—' }}</p>
                </div>
            </div>
        </section>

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
