<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import {
    Building2,
    CalendarDays,
    CircleCheck,
    CircleDollarSign,
    Circle,
    UserPlus,
} from '@lucide/vue';
import { Badge } from '@/components/ui/badge';
import { Checkbox } from '@/components/ui/checkbox';
import { dashboard } from '@/routes';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Tableau de bord',
                href: dashboard(),
            },
        ],
    },
});

interface EventRow {
    id: number;
    reference: string;
    title: string;
    client: string | null;
    starts_at: string | null;
    city: string | null;
    status_label: string;
}

interface TaskRow {
    id: number;
    title: string;
    due_date: string | null;
    overdue: boolean;
}

const props = defineProps<{
    stats: {
        clients?: number;
        leads_open?: number;
        events_upcoming?: number;
        invoiced_year?: string;
    };
    upcomingEvents: EventRow[];
    myTasks: TaskRow[];
    pipeline: { name: string; count: number }[] | null;
    /** Liste « Bien démarrer » (phase 8), null quand terminée ou masquée. */
    onboarding: { key: string; label: string; href: string; done: boolean }[] | null;
}>();

function dismissOnboarding() {
    router.post('/onboarding/dismiss', {}, { preserveScroll: true });
}

function money(v: string): string {
    return Number(v).toLocaleString('fr-TN', { maximumFractionDigits: 0 }) + ' TND';
}

const maxPipeline = Math.max(1, ...(props.pipeline ?? []).map((s) => s.count));
</script>

<template>
    <Head title="Tableau de bord" />

    <div class="flex h-full flex-1 flex-col gap-4 p-4">
        <!-- Bien démarrer (agences récentes) -->
        <section
            v-if="onboarding"
            class="rounded-xl border border-sidebar-border/70 p-5 dark:border-sidebar-border"
        >
            <div class="mb-3 flex items-start justify-between gap-4">
                <div>
                    <h2 class="font-semibold">Bien démarrer</h2>
                    <p class="text-sm text-muted-foreground">
                        {{ onboarding.filter((s) => s.done).length }}/{{ onboarding.length }}
                        étapes pour mettre votre agence en route.
                    </p>
                </div>
                <button
                    type="button"
                    class="text-xs text-muted-foreground underline-offset-4 hover:underline"
                    @click="dismissOnboarding"
                >
                    Masquer
                </button>
            </div>
            <ul class="grid gap-2 sm:grid-cols-2 lg:grid-cols-3">
                <li v-for="step in onboarding" :key="step.key">
                    <Link
                        :href="step.href"
                        class="flex items-center gap-2 rounded-md px-2 py-1.5 text-sm hover:bg-muted"
                        :class="{ 'text-muted-foreground line-through': step.done }"
                    >
                        <CircleCheck v-if="step.done" class="size-4 shrink-0 text-emerald-600" />
                        <Circle v-else class="size-4 shrink-0 text-muted-foreground" />
                        {{ step.label }}
                    </Link>
                </li>
            </ul>
        </section>

        <!-- Indicateurs -->
        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <div v-if="stats.clients !== undefined" class="rounded-xl border border-sidebar-border/70 p-5 dark:border-sidebar-border">
                <div class="flex items-center justify-between">
                    <p class="text-sm text-muted-foreground">Clients actifs</p>
                    <Building2 class="size-4 text-muted-foreground" />
                </div>
                <p class="mt-2 text-3xl font-semibold">{{ stats.clients }}</p>
                <Link href="/crm/clients" class="mt-1 text-xs text-muted-foreground underline-offset-4 hover:underline">Voir les clients</Link>
            </div>
            <div v-if="stats.leads_open !== undefined" class="rounded-xl border border-sidebar-border/70 p-5 dark:border-sidebar-border">
                <div class="flex items-center justify-between">
                    <p class="text-sm text-muted-foreground">Prospects en cours</p>
                    <UserPlus class="size-4 text-muted-foreground" />
                </div>
                <p class="mt-2 text-3xl font-semibold">{{ stats.leads_open }}</p>
                <Link href="/crm/leads" class="mt-1 text-xs text-muted-foreground underline-offset-4 hover:underline">Voir les prospects</Link>
            </div>
            <div v-if="stats.events_upcoming !== undefined" class="rounded-xl border border-sidebar-border/70 p-5 dark:border-sidebar-border">
                <div class="flex items-center justify-between">
                    <p class="text-sm text-muted-foreground">Événements à 30 jours</p>
                    <CalendarDays class="size-4 text-muted-foreground" />
                </div>
                <p class="mt-2 text-3xl font-semibold">{{ stats.events_upcoming }}</p>
                <Link href="/events" class="mt-1 text-xs text-muted-foreground underline-offset-4 hover:underline">Voir le planning</Link>
            </div>
            <div v-if="stats.invoiced_year !== undefined" class="rounded-xl border border-sidebar-border/70 p-5 dark:border-sidebar-border">
                <div class="flex items-center justify-between">
                    <p class="text-sm text-muted-foreground">CA facturé HT {{ new Date().getFullYear() }}</p>
                    <CircleDollarSign class="size-4 text-muted-foreground" />
                </div>
                <p class="mt-2 text-3xl font-semibold">{{ money(stats.invoiced_year) }}</p>
                <Link href="/finance/invoices" class="mt-1 text-xs text-muted-foreground underline-offset-4 hover:underline">Voir les factures</Link>
            </div>
        </div>

        <div class="grid flex-1 gap-4 lg:grid-cols-3">
            <!-- Prochains événements -->
            <section class="rounded-xl border border-sidebar-border/70 p-5 lg:col-span-2 dark:border-sidebar-border">
                <h2 class="mb-3 font-semibold">Prochains événements</h2>
                <ul class="divide-y divide-sidebar-border/40">
                    <li v-for="e in upcomingEvents" :key="e.id" class="flex items-center gap-3 py-2.5">
                        <div class="min-w-0 flex-1">
                            <Link :href="`/events/${e.id}`" class="truncate font-medium underline-offset-4 hover:underline">
                                {{ e.title }}
                            </Link>
                            <p class="truncate text-sm text-muted-foreground">
                                {{ e.starts_at }}
                                <span v-if="e.city"> · {{ e.city }}</span>
                                <span v-if="e.client"> · {{ e.client }}</span>
                            </p>
                        </div>
                        <Badge variant="secondary">{{ e.status_label }}</Badge>
                    </li>
                    <li v-if="upcomingEvents.length === 0" class="py-6 text-center text-sm text-muted-foreground">
                        Aucun événement dans les 30 prochains jours.
                    </li>
                </ul>
            </section>

            <div class="flex flex-col gap-4">
                <!-- Mes tâches -->
                <section class="rounded-xl border border-sidebar-border/70 p-5 dark:border-sidebar-border">
                    <h2 class="mb-3 font-semibold">Mes tâches</h2>
                    <ul class="space-y-2">
                        <li v-for="t in myTasks" :key="t.id" class="flex items-start gap-2 text-sm">
                            <Checkbox disabled class="mt-0.5" />
                            <span class="min-w-0 flex-1">
                                {{ t.title }}
                                <span v-if="t.due_date" class="block text-xs" :class="t.overdue ? 'text-destructive' : 'text-muted-foreground'">
                                    Échéance : {{ t.due_date }}
                                </span>
                            </span>
                        </li>
                        <li v-if="myTasks.length === 0" class="text-sm text-muted-foreground">Aucune tâche en attente.</li>
                    </ul>
                </section>

                <!-- Pipeline -->
                <section v-if="pipeline" class="rounded-xl border border-sidebar-border/70 p-5 dark:border-sidebar-border">
                    <h2 class="mb-3 font-semibold">Pipeline commercial</h2>
                    <ul class="space-y-2">
                        <li v-for="s in pipeline" :key="s.name" class="text-sm">
                            <div class="mb-0.5 flex justify-between">
                                <span class="text-muted-foreground">{{ s.name }}</span>
                                <span class="font-medium">{{ s.count }}</span>
                            </div>
                            <div class="h-1.5 overflow-hidden rounded-full bg-muted">
                                <div
                                    class="h-full rounded-full bg-primary"
                                    :style="{ width: (s.count / maxPipeline) * 100 + '%' }"
                                />
                            </div>
                        </li>
                    </ul>
                    <Link href="/crm/pipeline" class="mt-3 inline-block text-xs text-muted-foreground underline-offset-4 hover:underline">
                        Ouvrir le Kanban
                    </Link>
                </section>
            </div>
        </div>
    </div>
</template>
