<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';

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
            <button
                type="button"
                class="ml-auto rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground"
                @click="showCreate = !showCreate"
            >
                Nouvelle règle
            </button>
        </div>

        <form
            v-if="showCreate"
            class="flex flex-col gap-3 rounded-xl border border-sidebar-border/70 p-4 dark:border-sidebar-border"
            @submit.prevent="submit"
        >
            <div class="grid gap-3 md:grid-cols-4">
                <input v-model="form.name" required placeholder="Nom de la règle *" class="rounded-md border border-input bg-background px-3 py-2 text-sm" />
                <select v-model="form.trigger" class="rounded-md border border-input bg-background px-3 py-2 text-sm">
                    <option v-for="t in triggers" :key="t" :value="t">{{ triggerLabels[t] ?? t }}</option>
                </select>
                <select v-model="actionType" class="rounded-md border border-input bg-background px-3 py-2 text-sm">
                    <option value="email">Envoyer un email</option>
                    <option value="task">Créer une tâche</option>
                    <option value="notify">Notifier le responsable</option>
                </select>
                <input v-model.number="form.delay_minutes" type="number" min="0" placeholder="Délai (minutes)" class="rounded-md border border-input bg-background px-3 py-2 text-sm" />
            </div>

            <template v-if="actionType === 'email'">
                <div class="grid gap-3 md:grid-cols-3">
                    <select v-model="form.action.params.to" class="rounded-md border border-input bg-background px-3 py-2 text-sm">
                        <option value="client">Au client</option>
                        <option value="owner">Au responsable interne</option>
                        <option value="custom">Email fixe…</option>
                    </select>
                    <input
                        v-if="form.action.params.to === 'custom'"
                        v-model="form.action.params.custom_email"
                        type="email"
                        placeholder="email@exemple.tn"
                        class="rounded-md border border-input bg-background px-3 py-2 text-sm"
                    />
                    <input v-model="form.action.params.subject" placeholder="Sujet *" class="rounded-md border border-input bg-background px-3 py-2 text-sm md:col-span-2" />
                </div>
                <textarea
                    v-model="form.action.params.body"
                    rows="3"
                    :placeholder="'Message * — placeholders : {{name}}, {{reference}}, {{label}}'"
                    class="rounded-md border border-input bg-background px-3 py-2 text-sm"
                />
            </template>

            <template v-else-if="actionType === 'task'">
                <div class="grid gap-3 md:grid-cols-2">
                    <input v-model="form.action.params.title" :placeholder="'Titre de la tâche * ({{label}} disponible)'" class="rounded-md border border-input bg-background px-3 py-2 text-sm" />
                    <input v-model="form.action.params.due_in_days" type="number" min="0" placeholder="Échéance (jours)" class="rounded-md border border-input bg-background px-3 py-2 text-sm" />
                </div>
            </template>

            <template v-else>
                <input v-model="form.action.params.message" :placeholder="'Message de notification * ({{label}} disponible)'" class="rounded-md border border-input bg-background px-3 py-2 text-sm" />
            </template>

            <div>
                <button type="submit" :disabled="form.processing" class="rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground disabled:opacity-50">
                    Créer la règle
                </button>
                <p v-for="(err, key) in form.errors" :key="key" class="mt-1 text-sm text-destructive">{{ err }}</p>
            </div>
        </form>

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
                            <button
                                type="button"
                                class="rounded-full px-2 py-0.5 text-xs"
                                :class="rule.is_active ? 'bg-green-500/15 text-green-600 dark:text-green-400' : 'bg-muted text-muted-foreground'"
                                @click="toggle(rule)"
                            >
                                {{ rule.is_active ? 'Active' : 'Inactive' }}
                            </button>
                        </td>
                        <td class="px-4 py-3">
                            <button type="button" class="text-sm text-destructive underline underline-offset-4" @click="destroy(rule)">
                                Supprimer
                            </button>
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
