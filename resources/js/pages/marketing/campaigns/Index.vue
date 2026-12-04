<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Campagnes', href: '/marketing/campaigns' }],
    },
});

interface CampaignRow {
    id: number;
    name: string;
    subject: string;
    status: string;
    status_label: string;
    scheduled_at: string | null;
    sent_at: string | null;
    total_count: number;
    sent_count: number;
    failed_count: number;
}

interface TemplateOption {
    id: number;
    name: string;
    subject: string;
    body: string;
}

interface PaginationLink {
    url: string | null;
    label: string;
    active: boolean;
}

const props = defineProps<{
    campaigns: { data: CampaignRow[]; links: PaginationLink[] };
    templates: TemplateOption[];
}>();

const showCreate = ref(false);

const form = useForm({
    name: '',
    subject: '',
    body: '',
    template_id: null as number | null,
    scheduled_at: '',
});

function applyTemplate(e: Event) {
    const id = Number((e.target as HTMLSelectElement).value);
    const template = props.templates.find((t) => t.id === id);
    form.template_id = id || null;
    if (template) {
        form.subject = template.subject;
        form.body = template.body;
    }
}

function submit() {
    form.post('/marketing/campaigns', { preserveScroll: true });
}
</script>

<template>
    <Head title="Campagnes" />

    <div class="flex h-full flex-1 flex-col gap-4 p-4">
        <div class="flex items-center">
            <h1 class="text-xl font-semibold">Campagnes email</h1>
            <button
                type="button"
                class="ml-auto rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground"
                @click="showCreate = !showCreate"
            >
                Nouvelle campagne
            </button>
        </div>

        <form
            v-if="showCreate"
            class="flex flex-col gap-3 rounded-xl border border-sidebar-border/70 p-4 dark:border-sidebar-border"
            @submit.prevent="submit"
        >
            <div class="grid gap-3 md:grid-cols-3">
                <input v-model="form.name" required placeholder="Nom interne *" class="rounded-md border border-input bg-background px-3 py-2 text-sm" />
                <select class="rounded-md border border-input bg-background px-3 py-2 text-sm" @change="applyTemplate">
                    <option value="">Partir d'un modèle…</option>
                    <option v-for="t in templates" :key="t.id" :value="t.id">{{ t.name }}</option>
                </select>
                <input
                    v-model="form.scheduled_at"
                    type="datetime-local"
                    class="rounded-md border border-input bg-background px-3 py-2 text-sm"
                    title="Laisser vide pour un envoi manuel"
                />
            </div>
            <input v-model="form.subject" required placeholder="Sujet de l'email *" class="rounded-md border border-input bg-background px-3 py-2 text-sm" />
            <textarea
                v-model="form.body"
                required
                rows="8"
                :placeholder="'Contenu HTML — {{name}} sera remplacé par le nom de l\'abonné'"
                class="rounded-md border border-input bg-background px-3 py-2 font-mono text-sm"
            />
            <div class="flex items-center gap-3">
                <button type="submit" :disabled="form.processing" class="rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground disabled:opacity-50">
                    {{ form.scheduled_at ? 'Programmer' : 'Créer (envoi manuel ensuite)' }}
                </button>
                <p class="text-xs text-muted-foreground">Un lien de désinscription est ajouté automatiquement à chaque email.</p>
            </div>
            <p v-for="(err, key) in form.errors" :key="key" class="text-sm text-destructive">{{ err }}</p>
        </form>

        <div class="overflow-x-auto rounded-xl border border-sidebar-border/70 dark:border-sidebar-border">
            <table class="w-full text-left text-sm">
                <thead>
                    <tr class="border-b border-sidebar-border/70 dark:border-sidebar-border">
                        <th class="px-4 py-3 font-medium">Nom</th>
                        <th class="px-4 py-3 font-medium">Sujet</th>
                        <th class="px-4 py-3 font-medium">Statut</th>
                        <th class="px-4 py-3 font-medium">Programmée</th>
                        <th class="px-4 py-3 text-right font-medium">Envoyés</th>
                        <th class="px-4 py-3 text-right font-medium">Échecs</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="c in campaigns.data" :key="c.id" class="border-b border-sidebar-border/40 last:border-0 hover:bg-muted/40">
                        <td class="px-4 py-3">
                            <Link :href="`/marketing/campaigns/${c.id}`" class="font-medium underline-offset-4 hover:underline">{{ c.name }}</Link>
                        </td>
                        <td class="px-4 py-3 text-muted-foreground">{{ c.subject }}</td>
                        <td class="px-4 py-3">{{ c.status_label }}</td>
                        <td class="px-4 py-3 text-muted-foreground">{{ c.scheduled_at ?? '—' }}</td>
                        <td class="px-4 py-3 text-right">{{ c.sent_count }}/{{ c.total_count || '—' }}</td>
                        <td class="px-4 py-3 text-right" :class="{ 'text-destructive': c.failed_count > 0 }">{{ c.failed_count }}</td>
                    </tr>
                    <tr v-if="campaigns.data.length === 0">
                        <td colspan="6" class="px-4 py-8 text-center text-muted-foreground">Aucune campagne.</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</template>
