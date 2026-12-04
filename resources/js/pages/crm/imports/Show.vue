<script setup lang="ts">
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import { AlertTriangle, Download, Loader2, Trash2 } from '@lucide/vue';
import { computed, onBeforeUnmount, onMounted, watch } from 'vue';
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
import { Checkbox } from '@/components/ui/checkbox';
import { importStatusLabels, importStatusVariant } from '@/lib/imports';

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Imports de données', href: '/crm/imports' }],
    },
});

interface Field {
    key: string;
    label: string;
    required: boolean;
    hint: string | null;
    group: string | null;
}

interface RowErrors {
    line: number;
    messages: string[];
}

interface Preview {
    total: number;
    created: number;
    updated: number;
    skipped: number;
    failed: number;
    errors: RowErrors[];
    new_sources: string[];
}

interface ImportOptions {
    duplicates: 'skip' | 'update' | 'create';
    default_owner_id: number | null;
    default_status: string;
    default_type?: string;
    with_automations: boolean;
}

interface ImportData {
    id: number;
    entity: string;
    status: string;
    original_name: string;
    delimiter: string;
    encoding: string;
    headers: string[];
    mapping: (string | null)[];
    options: ImportOptions;
    preview: Preview | null;
    total_rows: number;
    processed_rows: number;
    created_count: number;
    updated_count: number;
    skipped_count: number;
    failed_count: number;
    errors: RowErrors[];
    failure: string | null;
    has_rejected_file: boolean;
    user: string | null;
    created_at: string | null;
    finished_at: string | null;
}

const props = defineProps<{
    record: ImportData;
    entity: { label: string; noun: string; list_url: string };
    fields: Field[];
    sample: string[][];
    members: { id: number; name: string }[];
    statuses: { value: string; label: string }[];
    can: { update: boolean };
    syncLimit: number;
}>();

const page = usePage();
const isDraft = computed(() => props.record.status === 'draft');
const isRunning = computed(() =>
    ['queued', 'processing'].includes(props.record.status),
);

const form = useForm({
    mapping: [...props.record.mapping],
    options: { ...props.record.options },
});

const mainFields = computed(() => props.fields.filter((f) => !f.group));
const groupedFields = computed(() => {
    const groups: Record<string, Field[]> = {};

    for (const f of props.fields.filter((field) => field.group)) {
        (groups[f.group as string] ??= []).push(f);
    }

    return groups;
});

const missingRequired = computed(() =>
    props.fields.filter((f) => f.required && !form.mapping.includes(f.key)),
);

function usedElsewhere(key: string, index: number): boolean {
    return form.mapping.some((value, i) => value === key && i !== index);
}

function samplesFor(index: number): string[] {
    return props.sample
        .map((row) => (row[index] ?? '').trim())
        .filter((v) => v !== '');
}

const duplicateHint = computed(() =>
    props.record.entity === 'clients'
        ? 'Un doublon est un client existant avec le même email ou le même matricule fiscal.'
        : 'Un doublon est un prospect existant avec le même email ou le même téléphone.',
);

function analyse() {
    form.put(`/crm/imports/${props.record.id}`, {
        preserveScroll: true,
        onSuccess: () => form.defaults(),
    });
}

const runForm = useForm({});

function run() {
    runForm.post(`/crm/imports/${props.record.id}/run`, {
        preserveScroll: true,
    });
}

function remove() {
    if (confirm('Supprimer cet import ? Les fiches déjà importées sont conservées.')) {
        router.delete(`/crm/imports/${props.record.id}`);
    }
}

const importErrors = computed(
    () => page.props.errors as Partial<Record<string, string>>,
);

const toImport = computed(
    () => (props.record.preview?.created ?? 0) + (props.record.preview?.updated ?? 0),
);

const progress = computed(() =>
    props.record.total_rows > 0
        ? Math.round((props.record.processed_rows / props.record.total_rows) * 100)
        : 0,
);

const result = computed(() =>
    isDraft.value && props.record.preview
        ? {
              created: props.record.preview.created,
              updated: props.record.preview.updated,
              skipped: props.record.preview.skipped,
              failed: props.record.preview.failed,
          }
        : {
              created: props.record.created_count,
              updated: props.record.updated_count,
              skipped: props.record.skipped_count,
              failed: props.record.failed_count,
          },
);

const errors = computed(() =>
    isDraft.value ? (props.record.preview?.errors ?? []) : props.record.errors,
);

// Suivi d'un import en file d'attente.
let timer: ReturnType<typeof setInterval> | undefined;

function syncPolling() {
    clearInterval(timer);

    if (isRunning.value) {
        timer = setInterval(
            () => router.reload({ only: ['record'] }),
            3000,
        );
    }
}

onMounted(syncPolling);
watch(isRunning, syncPolling);
onBeforeUnmount(() => clearInterval(timer));
</script>

<template>
    <Head :title="`Import — ${record.original_name}`" />

    <div class="flex h-full flex-1 flex-col gap-4 p-4">
        <div class="flex flex-wrap items-start gap-3">
            <div class="min-w-0">
                <h1 class="flex items-center gap-2 text-lg font-semibold">
                    <span class="truncate">{{ record.original_name }}</span>
                    <Badge :variant="importStatusVariant[record.status] ?? 'secondary'">
                        {{ importStatusLabels[record.status] ?? record.status }}
                    </Badge>
                </h1>
                <p class="text-sm text-muted-foreground">
                    {{ entity.label }} · {{ record.total_rows }} ligne(s) ·
                    encodage {{ record.encoding }} · séparateur « {{ record.delimiter }} »
                    <template v-if="record.user"> · par {{ record.user }}, le {{ record.created_at }}</template>
                </p>
            </div>
            <div class="ml-auto flex gap-2">
                <Button v-if="!isRunning" variant="outline" size="sm" @click="remove">
                    <Trash2 class="size-4" /> Supprimer
                </Button>
            </div>
        </div>

        <!-- 1. Correspondance des colonnes -->
        <Card v-if="isDraft">
            <CardHeader>
                <CardTitle>1. Correspondance des colonnes</CardTitle>
                <CardDescription>
                    Choisissez le champ qui reçoit chaque colonne du fichier ;
                    les colonnes ignorées ne sont pas importées.
                </CardDescription>
            </CardHeader>
            <CardContent class="grid gap-3">
                <div class="overflow-x-auto rounded-lg border">
                    <table class="w-full text-left text-sm">
                        <thead>
                            <tr class="border-b bg-muted/40">
                                <th class="px-3 py-2 font-medium">Colonne du fichier</th>
                                <th class="px-3 py-2 font-medium">Exemples</th>
                                <th class="w-72 px-3 py-2 font-medium">Champ</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr
                                v-for="(header, index) in record.headers"
                                :key="index"
                                class="border-b last:border-0"
                            >
                                <td class="px-3 py-2 font-medium">{{ header }}</td>
                                <td class="max-w-xs px-3 py-2 text-muted-foreground">
                                    <span class="line-clamp-2">{{ samplesFor(index).join(' · ') || '—' }}</span>
                                </td>
                                <td class="px-3 py-2">
                                    <FormSelect
                                        v-model="form.mapping[index]"
                                        :data-test="`mapping-${index}`"
                                        :class="form.mapping[index] ? '' : 'text-muted-foreground'"
                                    >
                                        <option :value="null">— Ignorer —</option>
                                        <option
                                            v-for="f in mainFields"
                                            :key="f.key"
                                            :value="f.key"
                                            :disabled="usedElsewhere(f.key, index)"
                                        >
                                            {{ f.label }}{{ f.required ? ' *' : '' }}
                                        </option>
                                        <optgroup v-for="(group, name) in groupedFields" :key="name" :label="String(name)">
                                            <option
                                                v-for="f in group"
                                                :key="f.key"
                                                :value="f.key"
                                                :disabled="usedElsewhere(f.key, index)"
                                            >
                                                {{ f.label }}
                                            </option>
                                        </optgroup>
                                    </FormSelect>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <p v-if="missingRequired.length" class="text-sm text-destructive">
                    Champ obligatoire non associé :
                    {{ missingRequired.map((f) => f.label).join(', ') }}.
                </p>
                <p v-if="form.errors.mapping" class="text-sm text-destructive">{{ form.errors.mapping }}</p>
                <p class="text-xs text-muted-foreground">
                    Formats reconnus : dates JJ/MM/AAAA, montants « 12 500,000 »,
                    responsable par email ou nom d'un membre de l'agence. Les
                    sources inconnues sont créées.
                </p>
            </CardContent>
        </Card>

        <!-- 2. Options -->
        <Card v-if="isDraft">
            <CardHeader>
                <CardTitle>2. Options</CardTitle>
                <CardDescription>{{ duplicateHint }}</CardDescription>
            </CardHeader>
            <CardContent class="grid gap-4 sm:grid-cols-2">
                <FormField label="Doublons" required :error="form.errors['options.duplicates']">
                    <FormSelect v-model="form.options.duplicates" data-test="duplicates">
                        <option value="skip">Ignorer la ligne (recommandé)</option>
                        <option value="update" :disabled="!can.update">
                            Compléter la fiche existante
                        </option>
                        <option value="create">Créer quand même</option>
                    </FormSelect>
                </FormField>
                <FormField label="Responsable si la colonne est vide" :error="form.errors['options.default_owner_id']">
                    <FormSelect v-model="form.options.default_owner_id">
                        <option :value="null">Aucun</option>
                        <option v-for="m in members" :key="m.id" :value="m.id">{{ m.name }}</option>
                    </FormSelect>
                </FormField>
                <FormField label="Statut si la colonne est vide" required :error="form.errors['options.default_status']">
                    <FormSelect v-model="form.options.default_status">
                        <option v-for="s in statuses" :key="s.value" :value="s.value">{{ s.label }}</option>
                    </FormSelect>
                </FormField>
                <FormField
                    v-if="record.entity === 'clients'"
                    label="Type si la colonne est vide"
                    required
                    :error="form.errors['options.default_type']"
                >
                    <FormSelect v-model="form.options.default_type">
                        <option value="company">Entreprise</option>
                        <option value="individual">Particulier</option>
                    </FormSelect>
                </FormField>
                <label class="flex items-start gap-2 text-sm sm:col-span-2">
                    <Checkbox
                        class="mt-0.5"
                        :model-value="form.options.with_automations"
                        @update:model-value="form.options.with_automations = $event === true"
                    />
                    <span>
                        Déclencher les automatisations pour chaque {{ entity.noun }} créé
                        <span class="block text-xs text-muted-foreground">
                            Désactivé par défaut : un import de fichier existant ne
                            doit pas, par exemple, envoyer un email de bienvenue à
                            chaque contact.
                        </span>
                    </span>
                </label>
                <div class="sm:col-span-2">
                    <Button
                        data-test="analyse"
                        :disabled="form.processing || missingRequired.length > 0"
                        @click="analyse"
                    >
                        <Loader2 v-if="form.processing" class="size-4 animate-spin" />
                        {{ record.preview ? 'Relancer l\'analyse' : 'Analyser le fichier' }}
                    </Button>
                    <span class="ml-3 text-xs text-muted-foreground">
                        Rien n'est enregistré à cette étape.
                    </span>
                </div>
            </CardContent>
        </Card>

        <!-- 3. Analyse / résultat -->
        <Card v-if="!isDraft || record.preview" data-test="import-report">
            <CardHeader>
                <CardTitle>
                    {{
                        isDraft
                            ? '3. Analyse'
                            : isRunning
                              ? 'Import en cours'
                              : record.status === 'failed'
                                ? 'Import interrompu'
                                : 'Résultat de l\'import'
                    }}
                </CardTitle>
                <CardDescription v-if="isDraft">
                    Voici ce que l'import fera. Corrigez la correspondance ou
                    les options puis relancez l'analyse si besoin.
                </CardDescription>
                <CardDescription v-else-if="record.finished_at">
                    Terminé le {{ record.finished_at }}.
                </CardDescription>
            </CardHeader>
            <CardContent class="grid gap-4">
                <div v-if="isRunning" class="grid gap-2">
                    <div class="h-2 overflow-hidden rounded-full bg-muted">
                        <div class="h-full bg-primary transition-all" :style="{ width: `${progress}%` }" />
                    </div>
                    <p class="text-sm text-muted-foreground">
                        {{ record.processed_rows }} / {{ record.total_rows }} lignes traitées.
                        Vous pouvez quitter cette page : une notification vous
                        préviendra à la fin.
                    </p>
                </div>

                <div v-if="record.failure" class="flex gap-2 rounded-md border border-destructive/40 bg-destructive/10 p-3 text-sm text-destructive">
                    <AlertTriangle class="size-4 shrink-0" /> {{ record.failure }}
                </div>

                <div v-if="!isRunning" class="grid grid-cols-2 gap-3 md:grid-cols-4">
                    <div class="rounded-lg border p-3">
                        <p class="text-2xl font-semibold tabular-nums" data-test="count-created">{{ result.created }}</p>
                        <p class="text-xs text-muted-foreground">{{ isDraft ? 'à créer' : 'créé(s)' }}</p>
                    </div>
                    <div class="rounded-lg border p-3">
                        <p class="text-2xl font-semibold tabular-nums">{{ result.updated }}</p>
                        <p class="text-xs text-muted-foreground">{{ isDraft ? 'à compléter' : 'complété(s)' }}</p>
                    </div>
                    <div class="rounded-lg border p-3">
                        <p class="text-2xl font-semibold tabular-nums">{{ result.skipped }}</p>
                        <p class="text-xs text-muted-foreground">doublon(s) ignoré(s)</p>
                    </div>
                    <div class="rounded-lg border p-3" :class="{ 'border-destructive/50': result.failed > 0 }">
                        <p class="text-2xl font-semibold tabular-nums" :class="{ 'text-destructive': result.failed > 0 }" data-test="count-failed">
                            {{ result.failed }}
                        </p>
                        <p class="text-xs text-muted-foreground">ligne(s) rejetée(s)</p>
                    </div>
                </div>

                <p v-if="isDraft && record.preview?.new_sources.length" class="text-sm text-muted-foreground">
                    Nouvelles sources qui seront créées :
                    {{ record.preview.new_sources.join(', ') }}.
                </p>

                <div v-if="errors.length" class="overflow-x-auto rounded-lg border">
                    <table class="w-full text-left text-sm">
                        <thead>
                            <tr class="border-b bg-muted/40">
                                <th class="w-20 px-3 py-2 font-medium">Ligne</th>
                                <th class="px-3 py-2 font-medium">Problème</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="e in errors" :key="e.line" class="border-b last:border-0">
                                <td class="px-3 py-2 tabular-nums">{{ e.line }}</td>
                                <td class="px-3 py-2">{{ e.messages.join(' ') }}</td>
                            </tr>
                        </tbody>
                    </table>
                    <p v-if="result.failed > errors.length" class="border-t px-3 py-2 text-xs text-muted-foreground">
                        {{ errors.length }} premières erreurs affichées sur {{ result.failed }}.
                    </p>
                </div>

                <p v-if="importErrors.import" class="text-sm text-destructive">{{ importErrors.import }}</p>

                <div class="flex flex-wrap items-center gap-2">
                    <template v-if="isDraft">
                        <Button
                            data-test="run-import"
                            :disabled="runForm.processing || form.isDirty || toImport === 0"
                            @click="run"
                        >
                            <Loader2 v-if="runForm.processing" class="size-4 animate-spin" />
                            Importer {{ toImport }} {{ entity.noun }}(s)
                        </Button>
                        <span v-if="form.isDirty" class="text-xs text-amber-600 dark:text-amber-400">
                            Paramètres modifiés : relancez l'analyse.
                        </span>
                        <span v-else-if="result.failed > 0" class="text-xs text-muted-foreground">
                            Les lignes rejetées seront ignorées et téléchargeables à la fin.
                        </span>
                        <span v-else-if="record.total_rows > syncLimit" class="text-xs text-muted-foreground">
                            Fichier volumineux : traitement en arrière-plan.
                        </span>
                    </template>
                    <template v-else-if="!isRunning">
                        <Button v-if="record.has_rejected_file" variant="outline" as-child>
                            <a :href="`/crm/imports/${record.id}/rejected`" data-test="download-rejected">
                                <Download class="size-4" /> Lignes rejetées (CSV)
                            </a>
                        </Button>
                        <Button as-child>
                            <Link :href="entity.list_url">Voir les {{ entity.label.toLowerCase() }}</Link>
                        </Button>
                        <Button variant="ghost" as-child>
                            <Link :href="`/crm/imports?entity=${record.entity}`">Nouvel import</Link>
                        </Button>
                    </template>
                </div>
                <p v-if="!isDraft && record.has_rejected_file" class="text-xs text-muted-foreground">
                    Le fichier des lignes rejetées reprend vos colonnes, plus le
                    numéro de ligne et l'erreur : corrigez-le puis importez-le à
                    nouveau.
                </p>
            </CardContent>
        </Card>
    </div>
</template>
