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
        breadcrumbs: [{ title: 'Prestataires', href: '/vendors' }],
    },
});

interface VendorRow {
    id: number;
    name: string;
    type: string;
    contact_name: string | null;
    email: string | null;
    phone: string | null;
    city: string | null;
    is_active: boolean;
    avg_rating: number | string | null;
    rated_count: number;
}

const props = defineProps<{
    vendors: VendorRow[];
    types: string[];
    filters: { q?: string; type?: string };
    can: { manage: boolean };
}>();

const showForm = ref(false);
const editingId = ref<number | null>(null);

const form = useForm({
    name: '',
    type: 'traiteur',
    contact_name: '',
    email: '',
    phone: '',
    city: '',
    notes: '',
    is_active: true,
});

function startCreate() {
    editingId.value = null;
    form.reset();
    form.clearErrors();
    showForm.value = true;
}

function startEdit(vendor: VendorRow) {
    editingId.value = vendor.id;
    showForm.value = true;
    form.name = vendor.name;
    form.type = vendor.type;
    form.contact_name = vendor.contact_name ?? '';
    form.email = vendor.email ?? '';
    form.phone = vendor.phone ?? '';
    form.city = vendor.city ?? '';
    form.is_active = vendor.is_active;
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
        form.put(`/vendors/${editingId.value}`, options);
    } else {
        form.post('/vendors', options);
    }
}

const typeLabels: Record<string, string> = {
    traiteur: 'Traiteur',
    hotel: 'Hôtel',
    transporteur: 'Transporteur',
    photographe: 'Photographe',
    animateur: 'Animateur',
    fournisseur: 'Fournisseur',
    lieu: 'Lieu de réception',
};

const modalTitle = computed(() => (editingId.value ? 'Modifier le prestataire' : 'Nouveau prestataire'));
</script>

<template>
    <Head title="Prestataires" />

    <div class="flex h-full flex-1 flex-col gap-4 p-4">
        <div class="flex items-center">
            <h1 class="text-xl font-semibold">Prestataires</h1>
            <Button v-if="can.manage" class="ml-auto" @click="startCreate">
                Nouveau prestataire
            </Button>
        </div>

        <FormModal
            v-model:open="showForm"
            :title="modalTitle"
            description="Coordonnées du prestataire — seuls le nom et le type sont obligatoires."
            :submit-label="editingId ? 'Enregistrer' : 'Ajouter le prestataire'"
            :processing="form.processing"
            @submit="submit"
        >
            <div class="grid gap-4 sm:grid-cols-2">
                <FormField label="Nom" required :error="form.errors.name">
                    <Input v-model="form.name" required />
                </FormField>
                <FormField label="Type" required :error="form.errors.type">
                    <FormSelect v-model="form.type">
                        <option v-for="t in props.types" :key="t" :value="t">{{ typeLabels[t] ?? t }}</option>
                    </FormSelect>
                </FormField>
            </div>

            <p class="pt-1 text-xs font-medium uppercase tracking-wide text-muted-foreground">Coordonnées</p>
            <div class="grid gap-4 sm:grid-cols-2">
                <FormField label="Contact" :error="form.errors.contact_name">
                    <Input v-model="form.contact_name" />
                </FormField>
                <FormField label="Email" :error="form.errors.email">
                    <Input v-model="form.email" type="email" />
                </FormField>
                <FormField label="Téléphone" :error="form.errors.phone">
                    <Input v-model="form.phone" />
                </FormField>
                <FormField label="Ville" :error="form.errors.city">
                    <Input v-model="form.city" />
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

        <div class="overflow-x-auto rounded-xl border border-sidebar-border/70 dark:border-sidebar-border">
            <table class="w-full text-left text-sm">
                <thead>
                    <tr class="border-b border-sidebar-border/70 dark:border-sidebar-border">
                        <th class="px-4 py-3 font-medium">Nom</th>
                        <th class="px-4 py-3 font-medium">Type</th>
                        <th class="px-4 py-3 font-medium">Contact</th>
                        <th class="px-4 py-3 font-medium">Ville</th>
                        <th class="px-4 py-3 font-medium">Note</th>
                        <th class="px-4 py-3 font-medium">Statut</th>
                        <th v-if="can.manage" class="px-4 py-3 font-medium">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="vendor in props.vendors"
                        :key="vendor.id"
                        class="border-b border-sidebar-border/40 last:border-0"
                        :class="{ 'opacity-50': !vendor.is_active }"
                    >
                        <td class="px-4 py-3 font-medium">{{ vendor.name }}</td>
                        <td class="px-4 py-3 text-muted-foreground">{{ typeLabels[vendor.type] ?? vendor.type }}</td>
                        <td class="px-4 py-3 text-muted-foreground">
                            {{ vendor.contact_name ?? '—' }}
                            <span v-if="vendor.phone"> · {{ vendor.phone }}</span>
                        </td>
                        <td class="px-4 py-3 text-muted-foreground">{{ vendor.city ?? '—' }}</td>
                        <td class="px-4 py-3">
                            <span v-if="vendor.avg_rating" class="text-amber-500">
                                ★ {{ Number(vendor.avg_rating).toFixed(1) }}
                                <span class="text-xs text-muted-foreground">({{ vendor.rated_count }})</span>
                            </span>
                            <span v-else class="text-muted-foreground">—</span>
                        </td>
                        <td class="px-4 py-3">
                            <Badge :variant="vendor.is_active ? 'default' : 'secondary'">
                                {{ vendor.is_active ? 'Actif' : 'Inactif' }}
                            </Badge>
                        </td>
                        <td v-if="can.manage" class="px-4 py-3">
                            <Button variant="outline" size="sm" @click="startEdit(vendor)">
                                Modifier
                            </Button>
                        </td>
                    </tr>
                    <tr v-if="props.vendors.length === 0">
                        <td colspan="7" class="px-4 py-8 text-center text-muted-foreground">Aucun prestataire.</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</template>
