<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';
import FormField from '@/components/FormField.vue';
import FormModal from '@/components/FormModal.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Plateforme SaaS', href: '/saas' },
            { title: 'Plans', href: '/saas/plans' },
        ],
    },
});

interface PlanRow {
    id: number;
    name: string;
    slug: string;
    description: string | null;
    price: string;
    currency: string;
    trial_days: number;
    sort_order: number;
    is_active: boolean;
    features: string[];
    limits: Record<string, number | null>;
    active_subscriptions_count: number;
}

const props = defineProps<{
    plans: PlanRow[];
    catalog: {
        features: { value: string; label: string }[];
        quotas: { value: string; label: string }[];
    };
}>();

const showForm = ref(false);
const editing = ref<PlanRow | null>(null);

// Champ vide ('') = illimité ; converti en null à l'envoi.
function emptyLimits(): Record<string, number | string> {
    return Object.fromEntries(props.catalog.quotas.map((q) => [q.value, '']));
}

const form = useForm({
    name: '',
    slug: '',
    description: '',
    price: '0',
    trial_days: 0,
    sort_order: 0,
    is_active: true,
    features: [] as string[],
    limits: emptyLimits(),
});

function openCreate() {
    editing.value = null;
    form.reset();
    form.clearErrors();
    form.limits = emptyLimits();
    form.features = [];
    showForm.value = true;
}

function openEdit(plan: PlanRow) {
    editing.value = plan;
    form.clearErrors();
    form.name = plan.name;
    form.slug = plan.slug;
    form.description = plan.description ?? '';
    form.price = plan.price;
    form.trial_days = plan.trial_days;
    form.sort_order = plan.sort_order;
    form.is_active = plan.is_active;
    form.features = [...plan.features];
    form.limits = Object.fromEntries(
        Object.keys(emptyLimits()).map((k) => [k, plan.limits[k] ?? '']),
    );
    showForm.value = true;
}

function toggleFeature(value: string, checked: boolean | 'indeterminate') {
    form.features =
        checked === true
            ? [...new Set([...form.features, value])]
            : form.features.filter((f) => f !== value);
}

function submit() {
    // Champ vide = illimité.
    form.transform((data) => ({
        ...data,
        limits: Object.fromEntries(
            Object.entries(data.limits).map(([k, v]) => [
                k,
                v === '' ? null : Number(v),
            ]),
        ),
    }));

    const options = {
        preserveScroll: true,
        onSuccess: () => (showForm.value = false),
    };

    if (editing.value) {
        form.put(`/saas/plans/${editing.value.id}`, options);
    } else {
        form.post('/saas/plans', options);
    }
}

function money(value: string): string {
    return (
        Number(value).toLocaleString('fr-FR', { minimumFractionDigits: 3 }) +
        ' TND'
    );
}

function featureLabel(value: string): string {
    return (
        props.catalog.features.find((f) => f.value === value)?.label ?? value
    );
}
</script>

<template>
    <Head title="Plans" />

    <div class="flex h-full flex-1 flex-col gap-4 rounded-xl p-4">
        <div class="flex items-center">
            <div>
                <h1 class="text-xl font-semibold">Plans commerciaux</h1>
                <p class="text-sm text-muted-foreground">
                    Les changements de prix ne s'appliquent qu'aux nouvelles
                    souscriptions.
                </p>
            </div>
            <Button class="ml-auto" @click="openCreate">Nouveau plan</Button>
        </div>

        <FormModal
            v-model:open="showForm"
            :title="
                editing ? `Modifier le plan ${editing.name}` : 'Nouveau plan'
            "
            description="Prix mensuel HT, modules inclus et quotas (vide = illimité)."
            :processing="form.processing"
            @submit="submit"
        >
            <div class="grid gap-4 sm:grid-cols-2">
                <FormField label="Nom" required :error="form.errors.name">
                    <Input v-model="form.name" required />
                </FormField>
                <FormField
                    label="Identifiant"
                    required
                    :error="form.errors.slug"
                >
                    <Input v-model="form.slug" required placeholder="pro" />
                </FormField>
                <FormField
                    label="Description"
                    full
                    :error="form.errors.description"
                >
                    <Input v-model="form.description" />
                </FormField>
                <FormField
                    label="Prix mensuel HT (TND)"
                    required
                    :error="form.errors.price"
                >
                    <Input
                        v-model="form.price"
                        type="number"
                        min="0"
                        step="0.001"
                        required
                    />
                </FormField>
                <FormField
                    label="Jours d'essai"
                    required
                    :error="form.errors.trial_days"
                >
                    <Input
                        v-model.number="form.trial_days"
                        type="number"
                        min="0"
                        max="365"
                        required
                    />
                </FormField>
                <FormField
                    v-for="q in catalog.quotas"
                    :key="q.value"
                    :label="q.label"
                    :error="
                        (form.errors as Record<string, string>)[
                            `limits.${q.value}`
                        ]
                    "
                >
                    <Input
                        v-model="form.limits[q.value]"
                        type="number"
                        min="0"
                        placeholder="Illimité"
                    />
                </FormField>
                <FormField
                    label="Ordre d'affichage"
                    :error="form.errors.sort_order"
                >
                    <Input
                        v-model.number="form.sort_order"
                        type="number"
                        min="0"
                    />
                </FormField>
                <FormField label="Modules inclus" full>
                    <div class="grid gap-2 sm:grid-cols-2">
                        <label
                            v-for="f in catalog.features"
                            :key="f.value"
                            class="flex items-center gap-2 text-sm"
                        >
                            <Checkbox
                                :model-value="form.features.includes(f.value)"
                                @update:model-value="
                                    toggleFeature(f.value, $event)
                                "
                            />
                            {{ f.label }}
                        </label>
                    </div>
                </FormField>
                <label class="flex items-center gap-2 text-sm sm:col-span-2">
                    <Checkbox v-model="form.is_active" />
                    Plan commercialisé (proposé aux agences)
                </label>
            </div>
        </FormModal>

        <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
            <div
                v-for="plan in plans"
                :key="plan.id"
                class="flex flex-col rounded-xl border border-sidebar-border/70 p-5 dark:border-sidebar-border"
            >
                <div class="flex items-center gap-2">
                    <h2 class="font-semibold">{{ plan.name }}</h2>
                    <Badge v-if="!plan.is_active" variant="secondary"
                        >Retiré</Badge
                    >
                    <span class="ml-auto text-xs text-muted-foreground">
                        {{ plan.active_subscriptions_count }} agence(s)
                    </span>
                </div>
                <p class="mt-1 text-2xl font-semibold">
                    {{ money(plan.price) }}
                    <span class="text-sm font-normal text-muted-foreground"
                        >HT / mois</span
                    >
                </p>
                <p class="text-xs text-muted-foreground">
                    {{
                        plan.trial_days > 0
                            ? `Essai ${plan.trial_days} jours`
                            : 'Sans essai'
                    }}
                </p>
                <ul class="mt-3 flex-1 space-y-1 text-sm">
                    <li
                        v-for="q in catalog.quotas"
                        :key="q.value"
                        class="flex justify-between gap-2"
                    >
                        <span class="text-muted-foreground">{{ q.label }}</span>
                        <span class="tabular-nums">{{
                            plan.limits[q.value] ?? 'Illimité'
                        }}</span>
                    </li>
                </ul>
                <div class="mt-3 flex flex-wrap gap-1">
                    <Badge
                        v-for="f in plan.features"
                        :key="f"
                        variant="outline"
                        >{{ featureLabel(f) }}</Badge
                    >
                    <span
                        v-if="plan.features.length === 0"
                        class="text-xs text-muted-foreground"
                    >
                        Socle uniquement (CRM, événements)
                    </span>
                </div>
                <Button variant="outline" class="mt-4" @click="openEdit(plan)"
                    >Modifier</Button
                >
            </div>
        </div>
    </div>
</template>
