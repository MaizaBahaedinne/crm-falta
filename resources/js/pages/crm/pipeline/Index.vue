<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Pipeline', href: '/crm/pipeline' }],
    },
});

interface OpportunityCard {
    id: number;
    title: string;
    amount: string | null;
    currency: string;
    client: string | null;
    owner: string | null;
    expected_close_date: string | null;
}

interface Stage {
    id: number;
    name: string;
    is_won: boolean;
    is_lost: boolean;
    opportunities: OpportunityCard[];
}

const props = defineProps<{
    pipeline: { id: number; name: string };
    stages: Stage[];
    clients: { id: number; name: string }[];
    can: { create: boolean; move: boolean; delete: boolean };
}>();

const showCreate = ref(false);

const form = useForm({
    title: '',
    client_id: null as number | null,
    stage_id: props.stages[0]?.id ?? null,
    amount: null as number | null,
    expected_close_date: '',
});

function submit() {
    form.post('/crm/opportunities', {
        preserveScroll: true,
        onSuccess: () => {
            form.reset();
            showCreate.value = false;
        },
    });
}

function moveTo(card: OpportunityCard, event: Event) {
    const stageId = Number((event.target as HTMLSelectElement).value);
    router.patch(
        `/crm/opportunities/${card.id}/move`,
        { stage_id: stageId },
        { preserveScroll: true },
    );
}

function removeCard(card: OpportunityCard) {
    if (confirm(`Supprimer « ${card.title} » ?`)) {
        router.delete(`/crm/opportunities/${card.id}`, { preserveScroll: true });
    }
}

function stageTotal(stage: Stage): string {
    const total = stage.opportunities.reduce(
        (sum, o) => sum + (o.amount ? parseFloat(o.amount) : 0),
        0,
    );
    return total > 0 ? total.toLocaleString('fr-TN') + ' TND' : '';
}
</script>

<template>
    <Head title="Pipeline commercial" />

    <div class="flex h-full flex-1 flex-col gap-4 p-4">
        <div class="flex items-center gap-3">
            <h1 class="text-xl font-semibold">{{ pipeline.name }}</h1>
            <button
                v-if="can.create"
                type="button"
                class="ml-auto rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground"
                @click="showCreate = !showCreate"
            >
                Nouvelle opportunité
            </button>
        </div>

        <form
            v-if="showCreate"
            class="grid gap-3 rounded-xl border border-sidebar-border/70 p-4 md:grid-cols-5 dark:border-sidebar-border"
            @submit.prevent="submit"
        >
            <input v-model="form.title" required placeholder="Titre *" class="rounded-md border border-input bg-background px-3 py-2 text-sm md:col-span-2" />
            <select v-model="form.client_id" class="rounded-md border border-input bg-background px-3 py-2 text-sm">
                <option :value="null">Client…</option>
                <option v-for="c in clients" :key="c.id" :value="c.id">{{ c.name }}</option>
            </select>
            <input v-model.number="form.amount" type="number" min="0" step="0.001" placeholder="Montant (TND)" class="rounded-md border border-input bg-background px-3 py-2 text-sm" />
            <button type="submit" :disabled="form.processing" class="rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground disabled:opacity-50">
                Créer
            </button>
            <p v-if="form.errors.title" class="text-sm text-destructive md:col-span-5">{{ form.errors.title }}</p>
        </form>

        <div class="flex flex-1 gap-3 overflow-x-auto pb-2">
            <div
                v-for="stage in stages"
                :key="stage.id"
                class="flex w-64 shrink-0 flex-col rounded-xl border border-sidebar-border/70 dark:border-sidebar-border"
                :class="{
                    'border-green-500/50': stage.is_won,
                    'border-destructive/50': stage.is_lost,
                }"
            >
                <div class="border-b border-sidebar-border/40 px-3 py-2">
                    <div class="flex items-center justify-between">
                        <span class="text-sm font-semibold">{{ stage.name }}</span>
                        <span class="text-xs text-muted-foreground">{{ stage.opportunities.length }}</span>
                    </div>
                    <div class="text-xs text-muted-foreground">{{ stageTotal(stage) }}</div>
                </div>
                <div class="flex flex-1 flex-col gap-2 p-2">
                    <div
                        v-for="card in stage.opportunities"
                        :key="card.id"
                        class="rounded-md border border-sidebar-border/40 bg-background p-3 text-sm shadow-sm"
                    >
                        <div class="flex items-start justify-between gap-1">
                            <span class="font-medium">{{ card.title }}</span>
                            <button
                                v-if="can.delete"
                                type="button"
                                class="text-xs text-muted-foreground hover:text-destructive"
                                title="Supprimer"
                                @click="removeCard(card)"
                            >
                                ✕
                            </button>
                        </div>
                        <div v-if="card.client" class="text-muted-foreground">{{ card.client }}</div>
                        <div v-if="card.amount" class="mt-1 font-medium">
                            {{ parseFloat(card.amount).toLocaleString('fr-TN') }} {{ card.currency }}
                        </div>
                        <div v-if="card.expected_close_date" class="text-xs text-muted-foreground">
                            Échéance : {{ card.expected_close_date }}
                        </div>
                        <select
                            v-if="can.move"
                            class="mt-2 w-full rounded-md border border-input bg-background px-2 py-1 text-xs"
                            :value="stage.id"
                            @change="moveTo(card, $event)"
                        >
                            <option v-for="s in stages" :key="s.id" :value="s.id">{{ s.name }}</option>
                        </select>
                    </div>
                    <p v-if="stage.opportunities.length === 0" class="py-4 text-center text-xs text-muted-foreground">
                        Vide
                    </p>
                </div>
            </div>
        </div>
    </div>
</template>
