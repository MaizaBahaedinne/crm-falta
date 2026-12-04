<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';
import FormField from '@/components/FormField.vue';
import FormModal from '@/components/FormModal.vue';
import FormSelect from '@/components/FormSelect.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';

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
    form.post('/marketing/campaigns', {
        preserveScroll: true,
        onSuccess: () => {
            form.reset();
            showCreate.value = false;
        },
    });
}

const statusVariant: Record<string, 'default' | 'secondary' | 'destructive' | 'outline'> = {
    draft: 'secondary',
    scheduled: 'outline',
    sending: 'outline',
    sent: 'default',
    failed: 'destructive',
};
</script>

<template>
    <Head title="Campagnes" />

    <div class="flex h-full flex-1 flex-col gap-4 p-4">
        <div class="flex items-center">
            <h1 class="text-xl font-semibold">Campagnes email</h1>
            <Button class="ml-auto" @click="showCreate = true">Nouvelle campagne</Button>
        </div>

        <FormModal
            v-model:open="showCreate"
            size="xl"
            title="Nouvelle campagne"
            description="Un lien de désinscription est ajouté automatiquement à chaque email."
            :submit-label="form.scheduled_at ? 'Programmer' : 'Créer (envoi manuel ensuite)'"
            :processing="form.processing"
            @submit="submit"
        >
            <div class="grid gap-4 sm:grid-cols-2">
                <FormField label="Nom interne" required :error="form.errors.name">
                    <Input v-model="form.name" required />
                </FormField>
                <FormField label="Partir d'un modèle" :error="form.errors.template_id">
                    <FormSelect @change="applyTemplate">
                        <option value="">Aucun modèle</option>
                        <option v-for="t in templates" :key="t.id" :value="t.id">{{ t.name }}</option>
                    </FormSelect>
                </FormField>
                <FormField label="Programmation (laisser vide pour un envoi manuel)" :error="form.errors.scheduled_at">
                    <Input v-model="form.scheduled_at" type="datetime-local" />
                </FormField>
                <FormField label="Sujet de l'email" required full :error="form.errors.subject">
                    <Input v-model="form.subject" required />
                </FormField>
                <FormField label="Corps" required full :error="form.errors.body">
                    <textarea
                        v-model="form.body"
                        required
                        rows="8"
                        :placeholder="'Contenu HTML — {{name}} sera remplacé par le nom de l\'abonné'"
                        class="border-input dark:bg-input/30 min-h-20 w-full rounded-md border bg-transparent px-3 py-2 font-mono text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-ring/50 focus-visible:ring-[3px]"
                    />
                </FormField>
            </div>
        </FormModal>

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
                        <td class="px-4 py-3">
                            <Badge :variant="statusVariant[c.status] ?? 'secondary'">{{ c.status_label }}</Badge>
                        </td>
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
