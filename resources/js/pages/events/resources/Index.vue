<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Ressources', href: '/resources' }],
    },
});

interface ResourceRow {
    id: number;
    name: string;
    category: string | null;
    description: string | null;
    is_active: boolean;
    reservations_count: number;
}

const props = defineProps<{
    resources: ResourceRow[];
    can: { manage: boolean };
}>();

const showForm = ref(false);
const editingId = ref<number | null>(null);

const form = useForm({
    name: '',
    category: '',
    description: '',
    is_active: true,
});

function startEdit(resource: ResourceRow) {
    editingId.value = resource.id;
    showForm.value = true;
    form.name = resource.name;
    form.category = resource.category ?? '';
    form.description = resource.description ?? '';
    form.is_active = resource.is_active;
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
        form.put(`/resources/${editingId.value}`, options);
    } else {
        form.post('/resources', options);
    }
}
</script>

<template>
    <Head title="Ressources" />

    <div class="flex h-full flex-1 flex-col gap-4 p-4">
        <div class="flex items-center">
            <h1 class="text-xl font-semibold">Ressources</h1>
            <button
                v-if="can.manage"
                type="button"
                class="ml-auto rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground"
                @click="showForm = !showForm; editingId = null; form.reset()"
            >
                Nouvelle ressource
            </button>
        </div>

        <form
            v-if="showForm && can.manage"
            class="grid gap-3 rounded-xl border border-sidebar-border/70 p-4 md:grid-cols-3 dark:border-sidebar-border"
            @submit.prevent="submit"
        >
            <input v-model="form.name" required placeholder="Nom * (ex. Bus 50 places)" class="rounded-md border border-input bg-background px-3 py-2 text-sm" />
            <input v-model="form.category" placeholder="Catégorie (véhicule, sono…)" class="rounded-md border border-input bg-background px-3 py-2 text-sm" />
            <label class="flex items-center gap-2 text-sm">
                <input v-model="form.is_active" type="checkbox" /> Active
            </label>
            <textarea v-model="form.description" rows="2" placeholder="Description" class="rounded-md border border-input bg-background px-3 py-2 text-sm md:col-span-3" />
            <div class="md:col-span-3">
                <button type="submit" :disabled="form.processing" class="rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground disabled:opacity-50">
                    {{ editingId ? 'Enregistrer' : 'Ajouter' }}
                </button>
                <p v-if="form.errors.name" class="mt-1 text-sm text-destructive">{{ form.errors.name }}</p>
            </div>
        </form>

        <div class="overflow-x-auto rounded-xl border border-sidebar-border/70 dark:border-sidebar-border">
            <table class="w-full text-left text-sm">
                <thead>
                    <tr class="border-b border-sidebar-border/70 dark:border-sidebar-border">
                        <th class="px-4 py-3 font-medium">Nom</th>
                        <th class="px-4 py-3 font-medium">Catégorie</th>
                        <th class="px-4 py-3 font-medium">Réservations</th>
                        <th v-if="can.manage" class="px-4 py-3 font-medium">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="resource in props.resources"
                        :key="resource.id"
                        class="border-b border-sidebar-border/40 last:border-0"
                        :class="{ 'opacity-50': !resource.is_active }"
                    >
                        <td class="px-4 py-3 font-medium">{{ resource.name }}</td>
                        <td class="px-4 py-3 text-muted-foreground">{{ resource.category ?? '—' }}</td>
                        <td class="px-4 py-3 text-muted-foreground">{{ resource.reservations_count }}</td>
                        <td v-if="can.manage" class="px-4 py-3">
                            <button type="button" class="text-sm underline underline-offset-4" @click="startEdit(resource)">
                                Modifier
                            </button>
                        </td>
                    </tr>
                    <tr v-if="props.resources.length === 0">
                        <td colspan="4" class="px-4 py-8 text-center text-muted-foreground">Aucune ressource.</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</template>
