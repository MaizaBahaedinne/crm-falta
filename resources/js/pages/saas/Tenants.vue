<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';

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

const form = useForm({
    name: '',
    owner_name: '',
    owner_email: '',
});

function submit() {
    form.post('/saas/tenants', {
        preserveScroll: true,
        onSuccess: () => form.reset(),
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

    <div class="flex h-full flex-1 flex-col gap-6 rounded-xl p-4">
        <form
            class="grid gap-3 rounded-xl border border-sidebar-border/70 p-4 md:grid-cols-4 dark:border-sidebar-border"
            @submit.prevent="submit"
        >
            <input
                v-model="form.name"
                type="text"
                placeholder="Nom de l'agence"
                class="rounded-md border border-input bg-background px-3 py-2 text-sm"
                required
            />
            <input
                v-model="form.owner_name"
                type="text"
                placeholder="Nom du propriétaire"
                class="rounded-md border border-input bg-background px-3 py-2 text-sm"
                required
            />
            <input
                v-model="form.owner_email"
                type="email"
                placeholder="Email du propriétaire"
                class="rounded-md border border-input bg-background px-3 py-2 text-sm"
                required
            />
            <button
                type="submit"
                :disabled="form.processing"
                class="rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground disabled:opacity-50"
            >
                Créer l'agence
            </button>
            <p v-if="form.errors.name" class="text-sm text-destructive md:col-span-4">
                {{ form.errors.name }}
            </p>
        </form>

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
                            <span
                                :class="
                                    tenant.status === 'active'
                                        ? 'text-green-600 dark:text-green-400'
                                        : 'text-destructive'
                                "
                            >
                                {{ tenant.status === 'active' ? 'Active' : 'Suspendue' }}
                            </span>
                        </td>
                        <td class="px-4 py-3">{{ tenant.users_count }}</td>
                        <td class="px-4 py-3">{{ tenant.created_at ?? '—' }}</td>
                        <td class="px-4 py-3">
                            <button
                                type="button"
                                class="text-sm underline underline-offset-4"
                                @click="toggleStatus(tenant)"
                            >
                                {{
                                    tenant.status === 'active'
                                        ? 'Suspendre'
                                        : 'Réactiver'
                                }}
                            </button>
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
