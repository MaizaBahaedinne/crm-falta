<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';
import FormField from '@/components/FormField.vue';
import FormModal from '@/components/FormModal.vue';
import FormSelect from '@/components/FormSelect.vue';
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
    plan: string | null;
    subscription_status: string | null;
    subscription_label: string | null;
}

const props = defineProps<{
    tenants: {
        data: TenantRow[];
    };
    plans: { id: number; name: string; price: string; trial_days: number }[];
}>();

const showCreate = ref(false);

const defaultPlan =
    props.plans.find((p) => p.trial_days > 0) ?? props.plans[0] ?? null;

const form = useForm({
    name: '',
    owner_name: '',
    owner_email: '',
    plan_id: (defaultPlan?.id ?? null) as number | null,
    trial_days: defaultPlan?.trial_days ?? 0,
});

function onPlanChange() {
    form.trial_days =
        props.plans.find((p) => p.id === form.plan_id)?.trial_days ?? 0;
}

function submit() {
    form.post('/saas/tenants', {
        preserveScroll: true,
        onSuccess: () => {
            form.reset();
            showCreate.value = false;
        },
    });
}
</script>

<template>
    <Head title="Agences" />

    <div class="flex h-full flex-1 flex-col gap-4 rounded-xl p-4">
        <div class="flex items-center">
            <h1 class="text-xl font-semibold">Agences</h1>
            <Button class="ml-auto" @click="showCreate = true"
                >Nouvelle agence</Button
            >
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
            <FormField
                label="Nom de l'agence"
                required
                :error="form.errors.name"
            >
                <Input v-model="form.name" required />
            </FormField>
            <FormField
                label="Nom du propriétaire"
                required
                :error="form.errors.owner_name"
            >
                <Input v-model="form.owner_name" required />
            </FormField>
            <FormField
                label="Email du propriétaire"
                required
                :error="form.errors.owner_email"
            >
                <Input v-model="form.owner_email" type="email" required />
            </FormField>
            <FormField label="Plan" :error="form.errors.plan_id">
                <FormSelect v-model="form.plan_id" @change="onPlanChange">
                    <option :value="null">
                        Sans abonnement (accès complet)
                    </option>
                    <option v-for="p in plans" :key="p.id" :value="p.id">
                        {{ p.name }}
                    </option>
                </FormSelect>
            </FormField>
            <FormField
                v-if="form.plan_id"
                label="Jours d'essai"
                :error="form.errors.trial_days"
            >
                <Input
                    v-model.number="form.trial_days"
                    type="number"
                    min="0"
                    max="365"
                />
            </FormField>
        </FormModal>

        <div
            class="overflow-x-auto rounded-xl border border-sidebar-border/70 dark:border-sidebar-border"
        >
            <table class="w-full text-left text-sm">
                <thead>
                    <tr
                        class="border-b border-sidebar-border/70 dark:border-sidebar-border"
                    >
                        <th class="px-4 py-3 font-medium">Agence</th>
                        <th class="px-4 py-3 font-medium">Slug</th>
                        <th class="px-4 py-3 font-medium">Statut</th>
                        <th class="px-4 py-3 font-medium">Abonnement</th>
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
                        <td class="px-4 py-3">
                            <Link
                                :href="`/saas/tenants/${tenant.id}`"
                                class="font-medium underline-offset-4 hover:underline"
                            >
                                {{ tenant.name }}
                            </Link>
                        </td>
                        <td class="px-4 py-3 text-muted-foreground">
                            {{ tenant.slug }}
                        </td>
                        <td class="px-4 py-3">
                            <Badge
                                :variant="
                                    tenant.status === 'active'
                                        ? 'default'
                                        : 'destructive'
                                "
                            >
                                {{
                                    tenant.status === 'active'
                                        ? 'Active'
                                        : 'Suspendue'
                                }}
                            </Badge>
                        </td>
                        <td class="px-4 py-3">
                            <template v-if="tenant.plan">
                                {{ tenant.plan }}
                                <Badge
                                    class="ml-1"
                                    :variant="
                                        tenant.subscription_status ===
                                        'past_due'
                                            ? 'destructive'
                                            : 'secondary'
                                    "
                                >
                                    {{ tenant.subscription_label }}
                                </Badge>
                            </template>
                            <span v-else class="text-muted-foreground"
                                >Sans abonnement</span
                            >
                        </td>
                        <td class="px-4 py-3">{{ tenant.users_count }}</td>
                        <td class="px-4 py-3">
                            {{ tenant.created_at ?? '—' }}
                        </td>
                        <td class="px-4 py-3">
                            <Button variant="outline" size="sm" as-child>
                                <Link :href="`/saas/tenants/${tenant.id}`"
                                    >Gérer</Link
                                >
                            </Button>
                        </td>
                    </tr>
                    <tr v-if="tenants.data.length === 0">
                        <td
                            colspan="7"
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
