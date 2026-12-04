<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import FormField from '@/components/FormField.vue';
import FormModal from '@/components/FormModal.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';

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

function startCreate() {
    editingId.value = null;
    form.reset();
    form.clearErrors();
    showForm.value = true;
}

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

const modalTitle = computed(() => (editingId.value ? 'Modifier la ressource' : 'Nouvelle ressource'));
</script>

<template>
    <Head title="Ressources" />

    <div class="flex h-full flex-1 flex-col gap-4 p-4">
        <div class="flex items-center">
            <h1 class="text-xl font-semibold">Ressources</h1>
            <Button v-if="can.manage" class="ml-auto" @click="startCreate">
                Nouvelle ressource
            </Button>
        </div>

        <FormModal
            v-model:open="showForm"
            :title="modalTitle"
            description="Véhicule, matériel ou équipement réservable sur les événements."
            :submit-label="editingId ? 'Enregistrer' : 'Ajouter la ressource'"
            size="sm"
            :processing="form.processing"
            @submit="submit"
        >
            <div class="grid gap-4">
                <FormField label="Nom" required :error="form.errors.name">
                    <Input v-model="form.name" required placeholder="Ex. Bus 50 places" />
                </FormField>
                <FormField label="Catégorie" :error="form.errors.category">
                    <Input v-model="form.category" placeholder="Véhicule, sono..." />
                </FormField>
                <FormField label="Description" :error="form.errors.description">
                    <textarea
                        v-model="form.description"
                        rows="3"
                        class="border-input dark:bg-input/30 min-h-20 w-full rounded-md border bg-transparent px-3 py-2 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-ring/50 focus-visible:ring-[3px]"
                    />
                </FormField>
                <label class="flex items-center gap-2 text-sm">
                    <Checkbox
                        :model-value="form.is_active"
                        @update:model-value="form.is_active = $event === true"
                    />
                    Active
                </label>
            </div>
        </FormModal>

        <div class="overflow-x-auto rounded-xl border border-sidebar-border/70 dark:border-sidebar-border">
            <table class="w-full text-left text-sm">
                <thead>
                    <tr class="border-b border-sidebar-border/70 dark:border-sidebar-border">
                        <th class="px-4 py-3 font-medium">Nom</th>
                        <th class="px-4 py-3 font-medium">Catégorie</th>
                        <th class="px-4 py-3 font-medium">Statut</th>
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
                        <td class="px-4 py-3">
                            <Badge :variant="resource.is_active ? 'default' : 'secondary'">
                                {{ resource.is_active ? 'Active' : 'Inactive' }}
                            </Badge>
                        </td>
                        <td class="px-4 py-3 text-muted-foreground">{{ resource.reservations_count }}</td>
                        <td v-if="can.manage" class="px-4 py-3">
                            <Button variant="outline" size="sm" @click="startEdit(resource)">
                                Modifier
                            </Button>
                        </td>
                    </tr>
                    <tr v-if="props.resources.length === 0">
                        <td colspan="5" class="px-4 py-8 text-center text-muted-foreground">Aucune ressource.</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</template>
