<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';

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
</script>

<template>
    <Head title="Prestataires" />

    <div class="flex h-full flex-1 flex-col gap-4 p-4">
        <div class="flex items-center">
            <h1 class="text-xl font-semibold">Prestataires</h1>
            <button
                v-if="can.manage"
                type="button"
                class="ml-auto rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground"
                @click="showForm = !showForm; editingId = null; form.reset()"
            >
                Nouveau prestataire
            </button>
        </div>

        <form
            v-if="showForm && can.manage"
            class="grid gap-3 rounded-xl border border-sidebar-border/70 p-4 md:grid-cols-3 dark:border-sidebar-border"
            @submit.prevent="submit"
        >
            <input v-model="form.name" required placeholder="Nom *" class="rounded-md border border-input bg-background px-3 py-2 text-sm" />
            <select v-model="form.type" class="rounded-md border border-input bg-background px-3 py-2 text-sm">
                <option v-for="t in props.types" :key="t" :value="t">{{ typeLabels[t] ?? t }}</option>
            </select>
            <input v-model="form.contact_name" placeholder="Contact" class="rounded-md border border-input bg-background px-3 py-2 text-sm" />
            <input v-model="form.email" type="email" placeholder="Email" class="rounded-md border border-input bg-background px-3 py-2 text-sm" />
            <input v-model="form.phone" placeholder="Téléphone" class="rounded-md border border-input bg-background px-3 py-2 text-sm" />
            <input v-model="form.city" placeholder="Ville" class="rounded-md border border-input bg-background px-3 py-2 text-sm" />
            <label class="flex items-center gap-2 text-sm">
                <input v-model="form.is_active" type="checkbox" /> Actif
            </label>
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
                        <th class="px-4 py-3 font-medium">Type</th>
                        <th class="px-4 py-3 font-medium">Contact</th>
                        <th class="px-4 py-3 font-medium">Ville</th>
                        <th class="px-4 py-3 font-medium">Note</th>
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
                        <td v-if="can.manage" class="px-4 py-3">
                            <button type="button" class="text-sm underline underline-offset-4" @click="startEdit(vendor)">
                                Modifier
                            </button>
                        </td>
                    </tr>
                    <tr v-if="props.vendors.length === 0">
                        <td colspan="6" class="px-4 py-8 text-center text-muted-foreground">Aucun prestataire.</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</template>
