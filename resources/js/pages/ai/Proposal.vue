<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';
import FormField from '@/components/FormField.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Assistant IA', href: '/ai/proposal' }],
    },
});

interface HistoryItem {
    id: number;
    response: string | null;
    date: string | null;
}

const props = defineProps<{
    history: HistoryItem[];
    configured: boolean;
    dailyLimit: number | null;
}>();

const form = useForm({
    event_type: '',
    participants: null as number | null,
    city: '',
    budget: '',
    date: '',
    notes: '',
});

const selected = ref<HistoryItem | null>(props.history[0] ?? null);

function generate() {
    form.post('/ai/proposal', {
        preserveScroll: true,
        onSuccess: () => {
            selected.value = null; // la page rechargée mettra le nouveau en tête
        },
    });
}

async function copyResponse(text: string) {
    await navigator.clipboard.writeText(text);
}
</script>

<template>
    <Head title="Assistant IA" />

    <div class="flex h-full flex-1 flex-col gap-4 p-4">
        <div>
            <h1 class="text-xl font-semibold">Assistant de proposition événementielle</h1>
            <p class="text-sm text-muted-foreground">
                Génère concepts, ressources, planning et budget indicatifs à partir de votre catalogue.
                L'IA propose, elle ne valide rien<template v-if="dailyLimit !== null"> ({{ dailyLimit }} requêtes/jour max)</template>.
            </p>
        </div>

        <p v-if="!configured" class="rounded-md border border-amber-500/50 bg-amber-500/10 px-3 py-2 text-sm text-amber-700 dark:text-amber-400">
            L'IA n'est pas configurée : ajoutez <code>ANTHROPIC_API_KEY</code> dans le .env du serveur.
        </p>

        <form
            class="grid gap-4 rounded-xl border border-sidebar-border/70 p-4 md:grid-cols-3 dark:border-sidebar-border"
            @submit.prevent="generate"
        >
            <FormField label="Type d'événement" required :error="form.errors.event_type">
                <Input v-model="form.event_type" required placeholder="ex. Team Building" />
            </FormField>
            <FormField label="Participants" required :error="form.errors.participants">
                <Input
                    type="number"
                    min="1"
                    required
                    :model-value="form.participants ?? ''"
                    @update:model-value="form.participants = $event === '' ? null : Number($event)"
                />
            </FormField>
            <FormField label="Ville" required :error="form.errors.city">
                <Input v-model="form.city" required placeholder="ex. Sousse" />
            </FormField>
            <FormField label="Budget indicatif (TND)" :error="form.errors.budget">
                <Input v-model="form.budget" />
            </FormField>
            <FormField label="Date" :error="form.errors.date">
                <Input v-model="form.date" type="date" />
            </FormField>
            <FormField label="Précisions" :error="form.errors.notes">
                <Input v-model="form.notes" placeholder="Thème, contraintes..." />
            </FormField>
            <div class="md:col-span-3">
                <Button type="submit" :disabled="form.processing || !configured">
                    {{ form.processing ? 'Génération en cours…' : 'Générer la proposition' }}
                </Button>
            </div>
        </form>

        <div class="grid gap-4 lg:grid-cols-3">
            <section class="rounded-xl border border-sidebar-border/70 p-4 dark:border-sidebar-border">
                <h2 class="mb-3 font-semibold">Historique</h2>
                <ul class="space-y-1 text-sm">
                    <li v-for="item in history" :key="item.id">
                        <button
                            type="button"
                            class="w-full rounded-md px-2 py-1.5 text-left hover:bg-muted/60"
                            :class="{ 'bg-muted': selected?.id === item.id }"
                            @click="selected = item"
                        >
                            Proposition du {{ item.date }}
                        </button>
                    </li>
                    <li v-if="history.length === 0" class="text-muted-foreground">Aucune proposition.</li>
                </ul>
            </section>

            <section class="rounded-xl border border-sidebar-border/70 p-4 lg:col-span-2 dark:border-sidebar-border">
                <div class="mb-3 flex items-center justify-between">
                    <h2 class="font-semibold">Proposition</h2>
                    <Button
                        v-if="selected?.response"
                        variant="outline"
                        size="sm"
                        @click="copyResponse(selected.response)"
                    >
                        Copier
                    </Button>
                </div>
                <pre v-if="selected?.response" class="max-h-[60vh] overflow-auto whitespace-pre-wrap font-sans text-sm leading-relaxed">{{ selected.response }}</pre>
                <p v-else class="text-sm text-muted-foreground">Sélectionnez une proposition ou générez-en une nouvelle.</p>
            </section>
        </div>
    </div>
</template>
