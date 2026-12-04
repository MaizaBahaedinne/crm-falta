<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';
import FormField from '@/components/FormField.vue';
import FormModal from '@/components/FormModal.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Plateforme SaaS', href: '/saas' },
            { title: 'Agences', href: '/saas/tenants' },
        ],
    },
});

interface TenantRow {
    id: number;
    name: string;
    slug: string;
    status: string;
    users_count: number;
    created_at: string | null;
}

defineProps<{
    tenants: {
        data: TenantRow[];
    };
}>();

const showCreate = ref(false);

const form = useForm({
    name: '',
    owner_name: '',
    owner_email: '',
});

function submit() {
    form.post('/saas/tenants', {
        preserveScroll: true,
        onSuccess: () => {
            form.reset();
            showCreate.value = false;
        },
    });
}

function toggleStatus(tenant: TenantRow) {
    router.patch(
        `/saas/tenants/${tenant.id}/status`,
        { status: tenant.status === 'active' ? 'suspended' : 'active' },
        { preserveScroll: true },
    );
}
</script>

<template>
    <Head title="Agences" />

    <div class="flex h-full flex-1 flex-col gap-4 rounded-xl p-4">
        <div class="flex items-center">
            <h1 class="text-xl font-semibold">Agences</h1>
            <Button class="ml-auto" @click="showCreate = true">Nouvelle agence</Button>
        </div>

        <FormModal
            v-model:open="showCreate"
            size="sm"
            title="Nouvelle agence"
            description="Crée l'agence et son compte propriétaire."
            submit-label="Créer l'agence"
            :processing="form.processing"
            @submit="submit"
        >
            <FormField label="Nom de l'agence" required :error="form.errors.name">
                <Input v-model="form.name" required />
            </FormField>
            <FormField label="Nom du propriétaire" required :error="form.errors.owner_name">
                <Input v-model="form.owner_name" required />
            </FormField>
            <FormField label="Email du propriétaire" required :error="form.errors.owner_email">
                <Input v-model="form.owner_email" type="email" required />
            </FormField>
        </FormModal>

        <div
            class="overflow-x-auto rounded-xl border border-sidebar-border/70 dark:border-sidebar-border"
        >
            <table class="w-full text-left text-sm">
                <thead>
                    <tr class="border-b border-sidebar-border/70 dark:border-sidebar-border">
                        <th class="px-4 py-3 font-medium">Agence</th>
                        <th class="px-4 py-3 font-medium">Slug</th>
                        <th class="px-4 py-3 font-medium">Statut</th>
                        <th class="px-4 py-3 font-medium">Utilisateurs</th>
                        <th class="px-4 py-3 font-medium">Créée le</th>
                        <th class="px-4 py-3 font-medium">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="tenant in tenants.data"
                        :key="tenant.id"
                        class="border-b border-sidebar-border/40 last:border-0"
                    >
                        <td class="px-4 py-3">{{ tenant.name }}</td>
                        <td class="px-4 py-3 text-muted-foreground">
                            {{ tenant.slug }}
                        </td>
                        <td class="px-4 py-3">
                            <Badge :variant="tenant.status === 'active' ? 'default' : 'destructive'">
                                {{ tenant.status === 'active' ? 'Active' : 'Suspendue' }}
                            </Badge>
                        </td>
                        <td class="px-4 py-3">{{ tenant.users_count }}</td>
                        <td class="px-4 py-3">{{ tenant.created_at ?? '—' }}</td>
                        <td class="px-4 py-3">
                            <Button variant="outline" size="sm" @click="toggleStatus(tenant)">
                                {{ tenant.status === 'active' ? 'Suspendre' : 'Réactiver' }}
                            </Button>
                        </td>
                    </tr>
                    <tr v-if="tenants.data.length === 0">
                        <td
                            colspan="6"
                            class="px-4 py-8 text-center text-muted-foreground"
                        >
                            Aucune agence pour le moment.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</template>
