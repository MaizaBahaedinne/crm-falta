<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';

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
    expected_participants: null as number | null,
    estimated_budget: null as number | null,
    manager_id: null as number | null,
});

function submit() {
    form.post('/events', { preserveScroll: true });
}
</script>

<template>
    <Head title="Événements" />

    <div class="flex h-full flex-1 flex-col gap-4 p-4">
        <div class="flex flex-wrap items-center gap-3">
            <select v-model="status" class="rounded-md border border-input bg-background px-3 py-2 text-sm">
                <option value="">Tous les statuts</option>
                <option v-for="s in statuses" :key="s.value" :value="s.value">{{ s.label }}</option>
            </select>
            <input v-model="city" placeholder="Ville…" class="w-40 rounded-md border border-input bg-background px-3 py-2 text-sm" />
            <select v-model="managerId" class="rounded-md border border-input bg-background px-3 py-2 text-sm">
                <option value="">Tous les chefs de projet</option>
                <option v-for="m in members" :key="m.id" :value="String(m.id)">{{ m.name }}</option>
            </select>
            <div class="ml-auto flex gap-2">
                <button
                    type="button"
                    class="rounded-md border border-input px-4 py-2 text-sm"
                    @click="view = view === 'list' ? 'calendar' : 'list'; reload()"
                >
                    {{ view === 'list' ? 'Vue calendrier' : 'Vue liste' }}
                </button>
                <button
                    v-if="can.create"
                    type="button"
                    class="rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground"
                    @click="showCreate = !showCreate"
                >
                    Nouvel événement
                </button>
            </div>
        </div>

        <form
            v-if="showCreate"
            class="grid gap-3 rounded-xl border border-sidebar-border/70 p-4 md:grid-cols-3 dark:border-sidebar-border"
            @submit.prevent="submit"
        >
            <input v-model="form.title" required placeholder="Titre *" class="rounded-md border border-input bg-background px-3 py-2 text-sm md:col-span-2" />
            <select v-model="form.client_id" class="rounded-md border border-input bg-background px-3 py-2 text-sm">
                <option :value="null">Client…</option>
                <option v-for="c in clients" :key="c.id" :value="c.id">{{ c.name }}</option>
            </select>
            <select v-model="form.concept_id" class="rounded-md border border-input bg-background px-3 py-2 text-sm">
                <option :value="null">Concept…</option>
                <option v-for="c in concepts" :key="c.id" :value="c.id">{{ c.name }}</option>
            </select>
            <input v-model="form.starts_at" type="datetime-local" class="rounded-md border border-input bg-background px-3 py-2 text-sm" />
            <input v-model="form.ends_at" type="datetime-local" class="rounded-md border border-input bg-background px-3 py-2 text-sm" />
            <input v-model="form.city" placeholder="Ville" class="rounded-md border border-input bg-background px-3 py-2 text-sm" />
            <input v-model.number="form.expected_participants" type="number" min="1" placeholder="Participants prévus" class="rounded-md border border-input bg-background px-3 py-2 text-sm" />
            <select v-model="form.manager_id" class="rounded-md border border-input bg-background px-3 py-2 text-sm">
                <option :value="null">Chef de projet…</option>
                <option v-for="m in members" :key="m.id" :value="m.id">{{ m.name }}</option>
            </select>
            <div class="md:col-span-3">
                <button type="submit" :disabled="form.processing" class="rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground disabled:opacity-50">
                    Créer
                </button>
                <p v-if="form.errors.title" class="mt-1 text-sm text-destructive">{{ form.errors.title }}</p>
                <p v-if="form.errors.ends_at" class="mt-1 text-sm text-destructive">{{ form.errors.ends_at }}</p>
            </div>
        </form>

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
                        <td class="px-4 py-3">{{ e.status_label }}</td>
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
                <button type="button" class="rounded-md border border-input px-3 py-1 text-sm" @click="changeMonth(-1)">←</button>
                <span class="font-semibold">{{ month }}</span>
                <button type="button" class="rounded-md border border-input px-3 py-1 text-sm" @click="changeMonth(1)">→</button>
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
