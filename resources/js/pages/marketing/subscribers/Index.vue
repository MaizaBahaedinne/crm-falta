<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { ref, watch } from 'vue';

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Audience', href: '/marketing/subscribers' }],
    },
});

interface SubscriberRow {
    id: number;
    email: string;
    name: string | null;
    subscribed: boolean;
    source: string;
}

interface PaginationLink {
    url: string | null;
    label: string;
    active: boolean;
}

const props = defineProps<{
    subscribers: { data: SubscriberRow[]; links: PaginationLink[] };
    filters: { q?: string };
    stats: { total: number; active: number };
}>();

const q = ref(props.filters.q ?? '');
let t: ReturnType<typeof setTimeout> | undefined;
watch(q, () => {
    clearTimeout(t);
    t = setTimeout(
        () => router.get('/marketing/subscribers', { q: q.value || undefined }, { preserveState: true, replace: true }),
        300,
    );
});

const form = useForm({ email: '', name: '' });

function submit() {
    form.post('/marketing/subscribers', {
        preserveScroll: true,
        onSuccess: () => form.reset(),
    });
}

function syncCrm() {
    router.post('/marketing/subscribers/sync', {}, { preserveScroll: true });
}

function unsubscribe(s: SubscriberRow) {
    if (confirm(`Désinscrire ${s.email} ?`)) {
        router.patch(`/marketing/subscribers/${s.id}/unsubscribe`, {}, { preserveScroll: true });
    }
}
</script>

<template>
    <Head title="Audience" />

    <div class="flex h-full flex-1 flex-col gap-4 p-4">
        <div class="flex flex-wrap items-center gap-3">
            <input v-model="q" type="search" placeholder="Rechercher…" class="w-64 rounded-md border border-input bg-background px-3 py-2 text-sm" />
            <span class="text-sm text-muted-foreground">{{ stats.active }} actifs / {{ stats.total }}</span>
            <button type="button" class="ml-auto rounded-md border border-input px-4 py-2 text-sm" @click="syncCrm">
                Synchroniser depuis le CRM
            </button>
        </div>

        <form class="flex flex-wrap gap-2 rounded-xl border border-sidebar-border/70 p-4 dark:border-sidebar-border" @submit.prevent="submit">
            <input v-model="form.email" type="email" required placeholder="Email *" class="w-64 rounded-md border border-input bg-background px-3 py-2 text-sm" />
            <input v-model="form.name" placeholder="Nom" class="w-48 rounded-md border border-input bg-background px-3 py-2 text-sm" />
            <button type="submit" :disabled="form.processing" class="rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground disabled:opacity-50">
                Ajouter
            </button>
            <p v-if="form.errors.email" class="w-full text-sm text-destructive">{{ form.errors.email }}</p>
        </form>

        <div class="overflow-x-auto rounded-xl border border-sidebar-border/70 dark:border-sidebar-border">
            <table class="w-full text-left text-sm">
                <thead>
                    <tr class="border-b border-sidebar-border/70 dark:border-sidebar-border">
                        <th class="px-4 py-3 font-medium">Email</th>
                        <th class="px-4 py-3 font-medium">Nom</th>
                        <th class="px-4 py-3 font-medium">Source</th>
                        <th class="px-4 py-3 font-medium">Statut</th>
                        <th class="px-4 py-3 font-medium">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="s in subscribers.data" :key="s.id" class="border-b border-sidebar-border/40 last:border-0">
                        <td class="px-4 py-3">{{ s.email }}</td>
                        <td class="px-4 py-3 text-muted-foreground">{{ s.name ?? '—' }}</td>
                        <td class="px-4 py-3 text-muted-foreground">{{ s.source }}</td>
                        <td class="px-4 py-3">
                            <span :class="s.subscribed ? 'text-green-600 dark:text-green-400' : 'text-destructive'">
                                {{ s.subscribed ? 'Abonné' : 'Désinscrit' }}
                            </span>
                        </td>
                        <td class="px-4 py-3">
                            <button v-if="s.subscribed" type="button" class="text-sm underline underline-offset-4" @click="unsubscribe(s)">
                                Désinscrire
                            </button>
                        </td>
                    </tr>
                    <tr v-if="subscribers.data.length === 0">
                        <td colspan="5" class="px-4 py-8 text-center text-muted-foreground">
                            Audience vide — synchronisez depuis le CRM.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <nav v-if="subscribers.links.length > 3" class="flex flex-wrap gap-1">
            <template v-for="(link, i) in subscribers.links" :key="i">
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
