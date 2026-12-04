<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import FormField from '@/components/FormField.vue';
import FormModal from '@/components/FormModal.vue';
import FormSelect from '@/components/FormSelect.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Événements', href: '/events' }],
    },
});

interface EventRow {
    id: number;
    reference: string;
    title: string;
    client: string | null;
    manager: string | null;
    concept: string | null;
    starts_at: string | null;
    city: string | null;
    status: string;
    status_label: string;
    expected_participants: number | null;
}

interface CalendarEvent {
    id: number;
    title: string;
    day: string | null;
    status: string;
}

interface Option {
    value: string;
    label: string;
}

interface PaginationLink {
    url: string | null;
    label: string;
    active: boolean;
}

const props = defineProps<{
    events: { data: EventRow[]; links: PaginationLink[] };
    calendarEvents: CalendarEvent[];
    month: string;
    filters: { status?: string; city?: string; manager_id?: string; view?: string };
    statuses: Option[];
    members: { id: number; name: string }[];
    clients: { id: number; name: string }[];
    concepts: { id: number; name: string }[];
    can: { create: boolean };
}>();

const view = ref(props.filters.view ?? 'list');
const status = ref(props.filters.status ?? '');
const city = ref(props.filters.city ?? '');
const managerId = ref(props.filters.manager_id ?? '');
const showCreate = ref(false);

function reload(extra: Record<string, string | undefined> = {}) {
    router.get(
        '/events',
        {
            status: status.value || undefined,
            city: city.value || undefined,
            manager_id: managerId.value || undefined,
            view: view.value,
            month: props.month,
            ...extra,
        },
        { preserveState: true, replace: true },
    );
}

let t: ReturnType<typeof setTimeout> | undefined;
watch([status, city, managerId], () => {
    clearTimeout(t);
    t = setTimeout(() => reload(), 300);
});

function changeMonth(delta: number) {
    const [y, m] = props.month.split('-').map(Number);
    const d = new Date(y, m - 1 + delta, 1);
    reload({ month: `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}` });
}

// Grille calendrier du mois courant (lundi en premier)
const calendarDays = computed(() => {
    const [y, m] = props.month.split('-').map(Number);
    const first = new Date(y, m - 1, 1);
    const daysInMonth = new Date(y, m, 0).getDate();
    const offset = (first.getDay() + 6) % 7; // lundi = 0
    const cells: { date: string | null; events: CalendarEvent[] }[] = [];

    for (let i = 0; i < offset; i++) cells.push({ date: null, events: [] });
    for (let d = 1; d <= daysInMonth; d++) {
        const date = `${props.month}-${String(d).padStart(2, '0')}`;
        cells.push({
            date,
            events: props.calendarEvents.filter((e) => e.day === date),
        });
    }
    return cells;
});

const form = useForm({
    title: '',
    client_id: null as number | null,
    concept_id: null as number | null,
    event_type: '',
    starts_at: '',
    ends_at: '',
    city: '',
    governorate: '',
    venue: '',
    expected_participants: null as number | null,
    estimated_budget: null as number | null,
    manager_id: null as number | null,
});

function submit() {
    form.post('/events', {
        preserveScroll: true,
        onSuccess: () => {
            form.reset();
            showCreate.value = false;
        },
    });
}
</script>

<template>
    <Head title="Événements" />

    <div class="flex h-full flex-1 flex-col gap-4 p-4">
        <div class="flex flex-wrap items-center gap-3">
            <FormSelect v-model="status" class="w-48">
                <option value="">Tous les statuts</option>
                <option v-for="s in statuses" :key="s.value" :value="s.value">{{ s.label }}</option>
            </FormSelect>
            <Input v-model="city" placeholder="Ville..." class="w-40" />
            <FormSelect v-model="managerId" class="w-56">
                <option value="">Tous les chefs de projet</option>
                <option v-for="m in members" :key="m.id" :value="String(m.id)">{{ m.name }}</option>
            </FormSelect>
            <div class="ml-auto flex gap-2">
                <Button
                    variant="outline"
                    @click="view = view === 'list' ? 'calendar' : 'list'; reload()"
                >
                    {{ view === 'list' ? 'Vue calendrier' : 'Vue liste' }}
                </Button>
                <Button v-if="can.create" @click="showCreate = true">Nouvel événement</Button>
            </div>
        </div>

        <FormModal
            v-model:open="showCreate"
            title="Nouvel événement"
            description="Seul le titre est obligatoire — les autres informations pourront être complétées plus tard."
            submit-label="Créer l'événement"
            :processing="form.processing"
            @submit="submit"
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
                <FormField label="Lieu" full :error="form.errors.venue">
                    <Input v-model="form.venue" placeholder="Hôtel, salle, domaine..." />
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
                <FormField label="Budget estimé (TND)" :error="form.errors.estimated_budget">
                    <Input
                        type="number"
                        min="0"
                        step="0.001"
                        :model-value="form.estimated_budget ?? ''"
                        @update:model-value="form.estimated_budget = $event === '' ? null : Number($event)"
                    />
                </FormField>
                <FormField label="Chef de projet" full :error="form.errors.manager_id">
                    <FormSelect v-model="form.manager_id">
                        <option :value="null">—</option>
                        <option v-for="m in members" :key="m.id" :value="m.id">{{ m.name }}</option>
                    </FormSelect>
                </FormField>
            </div>
        </FormModal>

        <!-- Vue liste -->
        <div v-if="view === 'list'" class="overflow-x-auto rounded-xl border border-sidebar-border/70 dark:border-sidebar-border">
            <table class="w-full text-left text-sm">
                <thead>
                    <tr class="border-b border-sidebar-border/70 dark:border-sidebar-border">
                        <th class="px-4 py-3 font-medium">Référence</th>
                        <th class="px-4 py-3 font-medium">Titre</th>
                        <th class="px-4 py-3 font-medium">Client</th>
                        <th class="px-4 py-3 font-medium">Date</th>
                        <th class="px-4 py-3 font-medium">Ville</th>
                        <th class="px-4 py-3 font-medium">Participants</th>
                        <th class="px-4 py-3 font-medium">Chef de projet</th>
                        <th class="px-4 py-3 font-medium">Statut</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="e in events.data" :key="e.id" class="border-b border-sidebar-border/40 last:border-0 hover:bg-muted/40">
                        <td class="px-4 py-3 font-mono text-xs">{{ e.reference }}</td>
                        <td class="px-4 py-3">
                            <Link :href="`/events/${e.id}`" class="font-medium underline-offset-4 hover:underline">{{ e.title }}</Link>
                        </td>
                        <td class="px-4 py-3 text-muted-foreground">{{ e.client ?? '—' }}</td>
                        <td class="px-4 py-3 text-muted-foreground">{{ e.starts_at ?? '—' }}</td>
                        <td class="px-4 py-3 text-muted-foreground">{{ e.city ?? '—' }}</td>
                        <td class="px-4 py-3 text-muted-foreground">{{ e.expected_participants ?? '—' }}</td>
                        <td class="px-4 py-3 text-muted-foreground">{{ e.manager ?? '—' }}</td>
                        <td class="px-4 py-3">
                            <Badge :variant="e.status === 'annule' ? 'destructive' : 'secondary'">
                                {{ e.status_label }}
                            </Badge>
                        </td>
                    </tr>
                    <tr v-if="events.data.length === 0">
                        <td colspan="8" class="px-4 py-8 text-center text-muted-foreground">Aucun événement.</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Vue calendrier -->
        <div v-else class="rounded-xl border border-sidebar-border/70 p-4 dark:border-sidebar-border">
            <div class="mb-3 flex items-center justify-between">
                <Button variant="outline" size="sm" @click="changeMonth(-1)">←</Button>
                <span class="font-semibold">{{ month }}</span>
                <Button variant="outline" size="sm" @click="changeMonth(1)">→</Button>
            </div>
            <div class="grid grid-cols-7 gap-1 text-center text-xs text-muted-foreground">
                <span v-for="d in ['Lun', 'Mar', 'Mer', 'Jeu', 'Ven', 'Sam', 'Dim']" :key="d" class="py-1">{{ d }}</span>
            </div>
            <div class="grid grid-cols-7 gap-1">
                <div
                    v-for="(cell, i) in calendarDays"
                    :key="i"
                    class="min-h-20 rounded-md border border-sidebar-border/40 p-1 text-xs"
                    :class="{ 'opacity-30': !cell.date }"
                >
                    <div v-if="cell.date" class="text-right text-muted-foreground">{{ Number(cell.date.slice(-2)) }}</div>
                    <Link
                        v-for="e in cell.events"
                        :key="e.id"
                        :href="`/events/${e.id}`"
                        class="mt-0.5 block truncate rounded bg-primary/10 px-1 py-0.5 text-primary hover:bg-primary/20"
                        :class="{ 'line-through opacity-60': e.status === 'annule' }"
                    >
                        {{ e.title }}
                    </Link>
                </div>
            </div>
        </div>

        <nav v-if="view === 'list' && events.links.length > 3" class="flex flex-wrap gap-1">
            <template v-for="(link, i) in events.links" :key="i">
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
