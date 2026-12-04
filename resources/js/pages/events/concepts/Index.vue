<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import FormField from '@/components/FormField.vue';
import FormModal from '@/components/FormModal.vue';
import FormSelect from '@/components/FormSelect.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Catalogue', href: '/concepts' }],
    },
});

interface ConceptRow {
    id: number;
    name: string;
    category: string | null;
    category_id: number | null;
    description: string | null;
    duration_minutes: number | null;
    capacity_min: number | null;
    capacity_max: number | null;
    base_cost: string | null;
    suggested_price: string | null;
    required_staff: number | null;
    is_active: boolean;
}

const props = defineProps<{
    concepts: ConceptRow[];
    categories: { id: number; name: string }[];
    can: { manage: boolean };
}>();

const showForm = ref(false);
const editingId = ref<number | null>(null);

const form = useForm({
    name: '',
    category_id: null as number | null,
    description: '',
    duration_minutes: null as number | null,
    capacity_min: null as number | null,
    capacity_max: null as number | null,
    base_cost: null as number | null,
    suggested_price: null as number | null,
    required_staff: null as number | null,
    is_active: true,
});

function startCreate() {
    editingId.value = null;
    form.reset();
    form.clearErrors();
    showForm.value = true;
}

function startEdit(concept: ConceptRow) {
    editingId.value = concept.id;
    showForm.value = true;
    form.name = concept.name;
    form.category_id = concept.category_id;
    form.description = concept.description ?? '';
    form.duration_minutes = concept.duration_minutes;
    form.capacity_min = concept.capacity_min;
    form.capacity_max = concept.capacity_max;
    form.base_cost = concept.base_cost ? Number(concept.base_cost) : null;
    form.suggested_price = concept.suggested_price ? Number(concept.suggested_price) : null;
    form.required_staff = concept.required_staff;
    form.is_active = concept.is_active;
}

function submit() {
    const options = {
        preserveScroll: true,
        onSuccess: () => {
            form.reset();
            showForm.value = false;
            editingId.value = null;
        },
    };

    if (editingId.value) {
        form.put(`/concepts/${editingId.value}`, options);
    } else {
        form.post('/concepts', options);
    }
}

const modalTitle = computed(() => (editingId.value ? 'Modifier le concept' : 'Nouveau concept'));
</script>

<template>
    <Head title="Catalogue des concepts" />

    <div class="flex h-full flex-1 flex-col gap-4 p-4">
        <div class="flex items-center">
            <h1 class="text-xl font-semibold">Catalogue des concepts</h1>
            <Button v-if="can.manage" class="ml-auto" @click="startCreate">
                Nouveau concept
            </Button>
        </div>

        <FormModal
            v-model:open="showForm"
            :title="modalTitle"
            description="Décrivez le concept, ses capacités et sa tarification indicative."
            :submit-label="editingId ? 'Enregistrer' : 'Ajouter le concept'"
            :processing="form.processing"
            @submit="submit"
        >
            <div class="grid gap-4 sm:grid-cols-2">
                <FormField label="Nom" required :error="form.errors.name">
                    <Input v-model="form.name" required />
                </FormField>
                <FormField label="Catégorie" :error="form.errors.category_id">
                    <FormSelect v-model="form.category_id">
                        <option :value="null">—</option>
                        <option v-for="c in categories" :key="c.id" :value="c.id">{{ c.name }}</option>
                    </FormSelect>
                </FormField>
                <FormField label="Durée (minutes)" :error="form.errors.duration_minutes">
                    <Input
                        type="number"
                        min="1"
                        :model-value="form.duration_minutes ?? ''"
                        @update:model-value="form.duration_minutes = $event === '' ? null : Number($event)"
                    />
                </FormField>
                <FormField label="Animateurs requis" :error="form.errors.required_staff">
                    <Input
                        type="number"
                        min="0"
                        :model-value="form.required_staff ?? ''"
                        @update:model-value="form.required_staff = $event === '' ? null : Number($event)"
                    />
                </FormField>
            </div>

            <p class="pt-1 text-xs font-medium uppercase tracking-wide text-muted-foreground">Capacités et tarifs</p>
            <div class="grid gap-4 sm:grid-cols-2">
                <FormField label="Capacité min" :error="form.errors.capacity_min">
                    <Input
                        type="number"
                        min="1"
                        :model-value="form.capacity_min ?? ''"
                        @update:model-value="form.capacity_min = $event === '' ? null : Number($event)"
                    />
                </FormField>
                <FormField label="Capacité max" :error="form.errors.capacity_max">
                    <Input
                        type="number"
                        min="1"
                        :model-value="form.capacity_max ?? ''"
                        @update:model-value="form.capacity_max = $event === '' ? null : Number($event)"
                    />
                </FormField>
                <FormField label="Coût de base (TND)" :error="form.errors.base_cost">
                    <Input
                        type="number"
                        min="0"
                        step="0.001"
                        :model-value="form.base_cost ?? ''"
                        @update:model-value="form.base_cost = $event === '' ? null : Number($event)"
                    />
                </FormField>
                <FormField label="Prix conseillé (TND)" :error="form.errors.suggested_price">
                    <Input
                        type="number"
                        min="0"
                        step="0.001"
                        :model-value="form.suggested_price ?? ''"
                        @update:model-value="form.suggested_price = $event === '' ? null : Number($event)"
                    />
                </FormField>
                <FormField label="Description" full :error="form.errors.description">
                    <textarea
                        v-model="form.description"
                        rows="3"
                        class="border-input dark:bg-input/30 min-h-20 w-full rounded-md border bg-transparent px-3 py-2 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-ring/50 focus-visible:ring-[3px]"
                    />
                </FormField>
            </div>

            <label class="flex items-center gap-2 text-sm">
                <Checkbox
                    :model-value="form.is_active"
                    @update:model-value="form.is_active = $event === true"
                />
                Actif
            </label>
        </FormModal>

        <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
            <div
                v-for="concept in props.concepts"
                :key="concept.id"
                class="rounded-xl border border-sidebar-border/70 p-4 dark:border-sidebar-border"
                :class="{ 'opacity-50': !concept.is_active }"
            >
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <h3 class="font-semibold">{{ concept.name }}</h3>
                        <p class="text-xs text-muted-foreground">
                            {{ concept.category ?? 'Sans catégorie' }}
                        </p>
                        <Badge v-if="!concept.is_active" variant="secondary" class="mt-1">Archivé</Badge>
                    </div>
                    <Button
                        v-if="can.manage"
                        variant="outline"
                        size="sm"
                        @click="startEdit(concept)"
                    >
                        Modifier
                    </Button>
                </div>
                <p v-if="concept.description" class="mt-2 text-sm text-muted-foreground">{{ concept.description }}</p>
                <dl class="mt-3 grid grid-cols-2 gap-1 text-xs text-muted-foreground">
                    <div v-if="concept.capacity_min || concept.capacity_max">
                        Capacité : {{ concept.capacity_min ?? '?' }}–{{ concept.capacity_max ?? '?' }} pers.
                    </div>
                    <div v-if="concept.duration_minutes">Durée : {{ Math.round(concept.duration_minutes / 60) }} h</div>
                    <div v-if="concept.required_staff">Animateurs : {{ concept.required_staff }}</div>
                    <div v-if="concept.suggested_price">Prix conseillé : {{ concept.suggested_price }} TND</div>
                </dl>
            </div>
            <p v-if="props.concepts.length === 0" class="text-muted-foreground">Catalogue vide.</p>
        </div>
    </div>
</template>
