<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';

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
</script>

<template>
    <Head title="Catalogue des concepts" />

    <div class="flex h-full flex-1 flex-col gap-4 p-4">
        <div class="flex items-center">
            <h1 class="text-xl font-semibold">Catalogue des concepts</h1>
            <button
                v-if="can.manage"
                type="button"
                class="ml-auto rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground"
                @click="showForm = !showForm; editingId = null; form.reset()"
            >
                Nouveau concept
            </button>
        </div>

        <form
            v-if="showForm && can.manage"
            class="grid gap-3 rounded-xl border border-sidebar-border/70 p-4 md:grid-cols-4 dark:border-sidebar-border"
            @submit.prevent="submit"
        >
            <input v-model="form.name" required placeholder="Nom *" class="rounded-md border border-input bg-background px-3 py-2 text-sm" />
            <select v-model="form.category_id" class="rounded-md border border-input bg-background px-3 py-2 text-sm">
                <option :value="null">Catégorie…</option>
                <option v-for="c in categories" :key="c.id" :value="c.id">{{ c.name }}</option>
            </select>
            <input v-model.number="form.duration_minutes" type="number" min="1" placeholder="Durée (minutes)" class="rounded-md border border-input bg-background px-3 py-2 text-sm" />
            <input v-model.number="form.required_staff" type="number" min="0" placeholder="Animateurs requis" class="rounded-md border border-input bg-background px-3 py-2 text-sm" />
            <input v-model.number="form.capacity_min" type="number" min="1" placeholder="Capacité min" class="rounded-md border border-input bg-background px-3 py-2 text-sm" />
            <input v-model.number="form.capacity_max" type="number" min="1" placeholder="Capacité max" class="rounded-md border border-input bg-background px-3 py-2 text-sm" />
            <input v-model.number="form.base_cost" type="number" min="0" step="0.001" placeholder="Coût de base (TND)" class="rounded-md border border-input bg-background px-3 py-2 text-sm" />
            <input v-model.number="form.suggested_price" type="number" min="0" step="0.001" placeholder="Prix conseillé (TND)" class="rounded-md border border-input bg-background px-3 py-2 text-sm" />
            <textarea v-model="form.description" rows="2" placeholder="Description" class="rounded-md border border-input bg-background px-3 py-2 text-sm md:col-span-3" />
            <label class="flex items-center gap-2 text-sm">
                <input v-model="form.is_active" type="checkbox" /> Actif
            </label>
            <div class="md:col-span-4">
                <button type="submit" :disabled="form.processing" class="rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground disabled:opacity-50">
                    {{ editingId ? 'Enregistrer' : 'Ajouter' }}
                </button>
                <p v-if="form.errors.name" class="mt-1 text-sm text-destructive">{{ form.errors.name }}</p>
            </div>
        </form>

        <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
            <div
                v-for="concept in props.concepts"
                :key="concept.id"
                class="rounded-xl border border-sidebar-border/70 p-4 dark:border-sidebar-border"
                :class="{ 'opacity-50': !concept.is_active }"
            >
                <div class="flex items-start justify-between">
                    <div>
                        <h3 class="font-semibold">{{ concept.name }}</h3>
                        <p class="text-xs text-muted-foreground">
                            {{ concept.category ?? 'Sans catégorie' }}
                            <span v-if="!concept.is_active"> · Archivé</span>
                        </p>
                    </div>
                    <button
                        v-if="can.manage"
                        type="button"
                        class="text-sm underline underline-offset-4"
                        @click="startEdit(concept)"
                    >
                        Modifier
                    </button>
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
