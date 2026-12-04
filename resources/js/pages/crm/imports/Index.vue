<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { Download, FileUp } from '@lucide/vue';
import FormField from '@/components/FormField.vue';
import FormSelect from '@/components/FormSelect.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { importStatusLabels, importStatusVariant } from '@/lib/imports';

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Imports de données', href: '/crm/imports' }],
    },
});

interface ImportRow {
    id: number;
    entity: string;
    entity_label: string;
    status: string;
    original_name: string;
    total_rows: number;
    created_count: number;
    updated_count: number;
    skipped_count: number;
    failed_count: number;
    user: string | null;
    created_at: string | null;
}

interface PaginationLink {
    url: string | null;
    label: string;
    active: boolean;
}

const props = defineProps<{
    imports: { data: ImportRow[]; links: PaginationLink[] };
    entities: { value: string; label: string }[];
    entity: string | null;
    maxRows: number;
}>();

const form = useForm({
    entity: props.entity ?? props.entities[0]?.value ?? 'clients',
    file: null as File | null,
});

function onFile(event: Event) {
    form.file = (event.target as HTMLInputElement).files?.[0] ?? null;
}

function submit() {
    form.post('/crm/imports', { forceFormData: true });
}
</script>

<template>
    <Head title="Imports de données" />

    <div class="flex h-full flex-1 flex-col gap-4 p-4">
        <Card>
            <CardHeader>
                <CardTitle class="flex items-center gap-2">
                    <FileUp class="size-5" /> Importer un fichier CSV
                </CardTitle>
                <CardDescription>
                    Reprenez vos fichiers existants (Excel, ancien CRM…). Les
                    colonnes sont reconnues automatiquement et le fichier est
                    analysé avant tout enregistrement. Depuis Excel : Fichier ›
                    Enregistrer sous › CSV. Jusqu'à {{ maxRows.toLocaleString('fr-FR') }}
                    lignes et 10 Mo par fichier.
                </CardDescription>
            </CardHeader>
            <CardContent>
                <form class="grid gap-4 md:grid-cols-[14rem_1fr_auto] md:items-end" @submit.prevent="submit">
                    <FormField label="Données à importer" required :error="form.errors.entity">
                        <FormSelect v-model="form.entity" data-test="import-entity">
                            <option v-for="e in entities" :key="e.value" :value="e.value">{{ e.label }}</option>
                        </FormSelect>
                    </FormField>
                    <FormField label="Fichier CSV" required :error="form.errors.file">
                        <Input
                            type="file"
                            accept=".csv,.txt,.tsv,text/csv"
                            data-test="import-file"
                            @change="onFile"
                        />
                    </FormField>
                    <div class="flex gap-2">
                        <Button variant="outline" as-child>
                            <a :href="`/crm/imports/template/${form.entity}`">
                                <Download class="size-4" /> Modèle
                            </a>
                        </Button>
                        <Button type="submit" :disabled="!form.file || form.processing">
                            Continuer
                        </Button>
                    </div>
                </form>
            </CardContent>
        </Card>

        <div class="overflow-x-auto rounded-xl border border-sidebar-border/70 dark:border-sidebar-border">
            <table class="w-full text-left text-sm">
                <thead>
                    <tr class="border-b border-sidebar-border/70 dark:border-sidebar-border">
                        <th class="px-4 py-3 font-medium">Fichier</th>
                        <th class="px-4 py-3 font-medium">Données</th>
                        <th class="px-4 py-3 font-medium">Statut</th>
                        <th class="px-4 py-3 text-right font-medium">Lignes</th>
                        <th class="px-4 py-3 text-right font-medium">Créées</th>
                        <th class="px-4 py-3 text-right font-medium">Mises à jour</th>
                        <th class="px-4 py-3 text-right font-medium">Doublons</th>
                        <th class="px-4 py-3 text-right font-medium">Rejetées</th>
                        <th class="px-4 py-3 font-medium">Par</th>
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="item in imports.data"
                        :key="item.id"
                        class="border-b border-sidebar-border/40 last:border-0 hover:bg-muted/40"
                    >
                        <td class="px-4 py-3">
                            <Link :href="`/crm/imports/${item.id}`" class="font-medium underline-offset-4 hover:underline">
                                {{ item.original_name }}
                            </Link>
                        </td>
                        <td class="px-4 py-3 text-muted-foreground">{{ item.entity_label }}</td>
                        <td class="px-4 py-3">
                            <Badge :variant="importStatusVariant[item.status] ?? 'secondary'">
                                {{ importStatusLabels[item.status] ?? item.status }}
                            </Badge>
                        </td>
                        <td class="px-4 py-3 text-right tabular-nums">{{ item.total_rows }}</td>
                        <td class="px-4 py-3 text-right tabular-nums">{{ item.status === 'completed' ? item.created_count : '—' }}</td>
                        <td class="px-4 py-3 text-right tabular-nums">{{ item.status === 'completed' ? item.updated_count : '—' }}</td>
                        <td class="px-4 py-3 text-right tabular-nums">{{ item.status === 'completed' ? item.skipped_count : '—' }}</td>
                        <td
                            class="px-4 py-3 text-right tabular-nums"
                            :class="{ 'text-destructive': item.failed_count > 0 }"
                        >
                            {{ item.status === 'completed' ? item.failed_count : '—' }}
                        </td>
                        <td class="px-4 py-3 text-muted-foreground">
                            {{ item.user ?? '—' }}
                            <span class="block text-xs">{{ item.created_at }}</span>
                        </td>
                    </tr>
                    <tr v-if="imports.data.length === 0">
                        <td colspan="9" class="px-4 py-8 text-center text-muted-foreground">
                            Aucun import pour l'instant.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <nav v-if="imports.links.length > 3" class="flex flex-wrap gap-1">
            <template v-for="(link, i) in imports.links" :key="i">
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
