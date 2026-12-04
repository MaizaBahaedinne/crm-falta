<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';
import FormField from '@/components/FormField.vue';
import FormModal from '@/components/FormModal.vue';
import FormSelect from '@/components/FormSelect.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';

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

function moveTo(card: OpportunityCard, value: string | number | null | undefined) {
    if (value == null) return;
    router.patch(
        `/crm/opportunities/${card.id}/move`,
        { stage_id: Number(value) },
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
            <Button v-if="can.create" class="ml-auto" @click="showCreate = true">
                Nouvelle opportunité
            </Button>
        </div>

        <FormModal
            v-model:open="showCreate"
            title="Nouvelle opportunité"
            description="L'opportunité démarre dans la première colonne du pipeline."
            submit-label="Créer l'opportunité"
            size="sm"
            :processing="form.processing"
            @submit="submit"
        >
            <div class="grid gap-4">
                <FormField label="Titre" required :error="form.errors.title">
                    <Input v-model="form.title" required />
                </FormField>
                <FormField label="Client" :error="form.errors.client_id">
                    <FormSelect v-model="form.client_id">
                        <option :value="null">—</option>
                        <option v-for="c in clients" :key="c.id" :value="c.id">{{ c.name }}</option>
                    </FormSelect>
                </FormField>
                <FormField label="Montant (TND)" :error="form.errors.amount">
                    <Input
                        type="number"
                        min="0"
                        step="0.001"
                        :model-value="form.amount ?? ''"
                        @update:model-value="form.amount = $event === '' ? null : Number($event)"
                    />
                </FormField>
                <FormField label="Échéance" :error="form.errors.expected_close_date">
                    <Input v-model="form.expected_close_date" type="date" />
                </FormField>
            </div>
        </FormModal>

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
                            <Button
                                v-if="can.delete"
                                variant="ghost"
                                size="sm"
                                class="h-6 px-1.5 text-xs text-muted-foreground hover:text-destructive"
                                title="Supprimer"
                                @click="removeCard(card)"
                            >
                                ✕
                            </Button>
                        </div>
                        <div v-if="card.client" class="text-muted-foreground">{{ card.client }}</div>
                        <div v-if="card.amount" class="mt-1 font-medium">
                            {{ parseFloat(card.amount).toLocaleString('fr-TN') }} {{ card.currency }}
                        </div>
                        <div v-if="card.expected_close_date" class="text-xs text-muted-foreground">
                            Échéance : {{ card.expected_close_date }}
                        </div>
                        <FormSelect
                            v-if="can.move"
                            :model-value="stage.id"
                            class="mt-2 h-8 text-xs"
                            @update:model-value="moveTo(card, $event)"
                        >
                            <option v-for="s in stages" :key="s.id" :value="s.id">{{ s.name }}</option>
                        </FormSelect>
                    </div>
                    <p v-if="stage.opportunities.length === 0" class="py-4 text-center text-xs text-muted-foreground">
                        Vide
                    </p>
                </div>
            </div>
        </div>
    </div>
</template>
