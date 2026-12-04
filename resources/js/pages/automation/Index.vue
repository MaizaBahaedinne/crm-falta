<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import FormField from '@/components/FormField.vue';
import FormModal from '@/components/FormModal.vue';
import FormSelect from '@/components/FormSelect.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Automatisations', href: '/automation' }],
    },
});

interface RuleRow {
    id: number;
    name: string;
    trigger: string;
    action: { type: string; params: Record<string, string> };
    delay_minutes: number;
    is_active: boolean;
    runs_count: number;
}

interface RunRow {
    id: number;
    rule: string | null;
    trigger: string;
    status: string;
    output: string | null;
    error: string | null;
    date: string | null;
}

defineProps<{
    rules: RuleRow[];
    runs: RunRow[];
    triggers: string[];
}>();

const triggerLabels: Record<string, string> = {
    'lead.created': 'Nouveau prospect',
    'client.created': 'Nouveau client',
    'quote.sent': 'Devis envoyé',
    'quote.accepted': 'Devis accepté',
    'event.confirmed': 'Événement confirmé',
    'event.completed': 'Événement terminé',
    'payment.received': 'Paiement reçu',
    'invoice.overdue': 'Facture en retard',
    'event.upcoming': 'Événement dans 7 jours',
};

const actionLabels: Record<string, string> = {
    email: 'Envoyer un email',
    task: 'Créer une tâche',
    notify: 'Notifier le responsable',
};

const statusLabels: Record<string, string> = {
    pending: 'En attente',
    success: 'Réussi',
    failed: 'Échec',
    skipped: 'Ignoré',
};

const showCreate = ref(false);
const actionType = ref<'email' | 'task' | 'notify'>('email');

const form = useForm({
    name: '',
    trigger: 'lead.created',
    delay_minutes: 0,
    action: {
        type: 'email',
        params: {
            to: 'client',
            custom_email: '',
            subject: '',
            body: '',
            title: '',
            due_in_days: '',
            message: '',
        } as Record<string, string | number>,
    },
});

const actionErrors = computed(() =>
    Object.entries(form.errors as Record<string, string>).filter(([key]) => key.startsWith('action')),
);

function submit() {
    form.action.type = actionType.value;
    form.post('/automation/rules', {
        preserveScroll: true,
        onSuccess: () => {
            form.reset();
            showCreate.value = false;
        },
    });
}

function toggle(rule: RuleRow) {
    router.put(`/automation/rules/${rule.id}`, { is_active: !rule.is_active }, { preserveScroll: true });
}

function destroy(rule: RuleRow) {
    if (confirm(`Supprimer la règle « ${rule.name} » ?`)) {
        router.delete(`/automation/rules/${rule.id}`, { preserveScroll: true });
    }
}
</script>

<template>
    <Head title="Automatisations" />

    <div class="flex h-full flex-1 flex-col gap-4 p-4">
        <div class="flex items-center">
            <h1 class="text-xl font-semibold">Automatisations</h1>
            <Button class="ml-auto" @click="showCreate = true">Nouvelle règle</Button>
        </div>

        <FormModal
            v-model:open="showCreate"
            size="xl"
            title="Nouvelle règle"
            description="Quand le déclencheur survient, l'action est exécutée automatiquement."
            submit-label="Créer la règle"
            :processing="form.processing"
            @submit="submit"
        >
            <p class="pt-1 text-xs font-medium uppercase tracking-wide text-muted-foreground">Déclencheur</p>
            <div class="grid gap-4 sm:grid-cols-2">
                <FormField label="Nom de la règle" required :error="form.errors.name">
                    <Input v-model="form.name" required />
                </FormField>
                <FormField label="Déclencheur" :error="form.errors.trigger">
                    <FormSelect v-model="form.trigger">
                        <option v-for="t in triggers" :key="t" :value="t">{{ triggerLabels[t] ?? t }}</option>
                    </FormSelect>
                </FormField>
                <FormField label="Délai (minutes)" :error="form.errors.delay_minutes">
                    <Input
                        type="number"
                        min="0"
                        :model-value="form.delay_minutes"
                        @update:model-value="form.delay_minutes = Number($event)"
                    />
                </FormField>
            </div>

            <p class="pt-1 text-xs font-medium uppercase tracking-wide text-muted-foreground">Action</p>
            <div class="grid gap-4 sm:grid-cols-2">
                <FormField label="Type d'action">
                    <FormSelect
                        :model-value="actionType"
                        @update:model-value="actionType = $event as 'email' | 'task' | 'notify'"
                    >
                        <option value="email">Envoyer un email</option>
                        <option value="task">Créer une tâche</option>
                        <option value="notify">Notifier le responsable</option>
                    </FormSelect>
                </FormField>

                <template v-if="actionType === 'email'">
                    <FormField label="Destinataire">
                        <FormSelect
                            :model-value="form.action.params.to"
                            @update:model-value="form.action.params.to = $event as string"
                        >
                            <option value="client">Au client</option>
                            <option value="owner">Au responsable interne</option>
                            <option value="custom">Email fixe</option>
                        </FormSelect>
                    </FormField>
                    <FormField v-if="form.action.params.to === 'custom'" label="Email du destinataire">
                        <Input v-model="form.action.params.custom_email" type="email" placeholder="email@exemple.tn" />
                    </FormField>
                    <FormField label="Sujet" required full>
                        <Input v-model="form.action.params.subject" />
                    </FormField>
                    <FormField label="Message" required full>
                        <textarea
                            v-model="form.action.params.body"
                            rows="3"
                            :placeholder="'Placeholders disponibles : {{name}}, {{reference}}, {{label}}'"
                            class="border-input dark:bg-input/30 min-h-20 w-full rounded-md border bg-transparent px-3 py-2 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-ring/50 focus-visible:ring-[3px]"
                        />
                    </FormField>
                </template>

                <template v-else-if="actionType === 'task'">
                    <FormField label="Titre de la tâche" required>
                        <Input
                            v-model="form.action.params.title"
                            :placeholder="'{{label}} disponible'"
                        />
                    </FormField>
                    <FormField label="Échéance (jours)">
                        <Input v-model="form.action.params.due_in_days" type="number" min="0" />
                    </FormField>
                </template>

                <template v-else>
                    <FormField label="Message de notification" required>
                        <Input
                            v-model="form.action.params.message"
                            :placeholder="'{{label}} disponible'"
                        />
                    </FormField>
                </template>
            </div>

            <p v-for="[key, err] in actionErrors" :key="key" class="text-sm text-destructive">{{ err }}</p>
        </FormModal>

        <!-- Règles -->
        <div class="overflow-x-auto rounded-xl border border-sidebar-border/70 dark:border-sidebar-border">
            <table class="w-full text-left text-sm">
                <thead>
                    <tr class="border-b border-sidebar-border/70 dark:border-sidebar-border">
                        <th class="px-4 py-3 font-medium">Règle</th>
                        <th class="px-4 py-3 font-medium">Déclencheur</th>
                        <th class="px-4 py-3 font-medium">Action</th>
                        <th class="px-4 py-3 font-medium">Exécutions</th>
                        <th class="px-4 py-3 font-medium">État</th>
                        <th class="px-4 py-3 font-medium">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="rule in rules" :key="rule.id" class="border-b border-sidebar-border/40 last:border-0">
                        <td class="px-4 py-3 font-medium">{{ rule.name }}</td>
                        <td class="px-4 py-3 text-muted-foreground">{{ triggerLabels[rule.trigger] ?? rule.trigger }}</td>
                        <td class="px-4 py-3 text-muted-foreground">
                            {{ actionLabels[rule.action.type] ?? rule.action.type }}
                            <span v-if="rule.delay_minutes > 0"> (après {{ rule.delay_minutes }} min)</span>
                        </td>
                        <td class="px-4 py-3">{{ rule.runs_count }}</td>
                        <td class="px-4 py-3">
                            <Badge
                                :variant="rule.is_active ? 'default' : 'secondary'"
                                class="cursor-pointer"
                                @click="toggle(rule)"
                            >
                                {{ rule.is_active ? 'Active' : 'Inactive' }}
                            </Badge>
                        </td>
                        <td class="px-4 py-3">
                            <Button variant="ghost" size="sm" class="text-destructive" @click="destroy(rule)">
                                Supprimer
                            </Button>
                        </td>
                    </tr>
                    <tr v-if="rules.length === 0">
                        <td colspan="6" class="px-4 py-8 text-center text-muted-foreground">Aucune règle d'automatisation.</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Historique -->
        <section class="rounded-xl border border-sidebar-border/70 p-4 dark:border-sidebar-border">
            <h2 class="mb-3 font-semibold">Dernières exécutions</h2>
            <ul class="space-y-1 text-sm">
                <li v-for="run in runs" :key="run.id" class="flex flex-wrap gap-2">
                    <span class="w-28 shrink-0 text-muted-foreground">{{ run.date }}</span>
                    <span
                        class="w-16 shrink-0"
                        :class="{
                            'text-green-600 dark:text-green-400': run.status === 'success',
                            'text-destructive': run.status === 'failed',
                            'text-muted-foreground': run.status === 'skipped' || run.status === 'pending',
                        }"
                    >
                        {{ statusLabels[run.status] ?? run.status }}
                    </span>
                    <span class="font-medium">{{ run.rule }}</span>
                    <span class="text-muted-foreground">{{ run.error ?? run.output }}</span>
                </li>
                <li v-if="runs.length === 0" class="text-muted-foreground">Aucune exécution.</li>
            </ul>
        </section>
    </div>
</template>
