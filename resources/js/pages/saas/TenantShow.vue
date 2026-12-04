<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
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

interface SubscriptionData {
    id: number;
    plan: { id: number; name: string } | null;
    status: string;
    status_label: string;
    price: string;
    currency: string;
    starts_at: string;
    ends_at: string | null;
    trial_ends_at: string | null;
    current_period_end: string | null;
}

interface InvoiceRow {
    id: number;
    number: string;
    period: string;
    total: string;
    currency: string;
    status: string;
    status_label: string;
    is_overdue: boolean;
    due_at: string;
}

const props = defineProps<{
    tenant: {
        id: number;
        name: string;
        slug: string;
        status: string;
        users_count: number;
        created_at: string | null;
        owners: { name: string; email: string }[];
    };
    subscription: SubscriptionData | null;
    quotas: {
        key: string;
        label: string;
        limit: number | null;
        used: number;
    }[];
    features: string[];
    history: SubscriptionData[];
    invoices: InvoiceRow[];
    activity: {
        id: number;
        description: string;
        causer: string;
        date: string | null;
    }[];
    plans: { id: number; name: string; price: string; trial_days: number }[];
}>();

const showPlan = ref(false);
const planForm = useForm({ plan_id: null as number | null, trial_days: 0 });

function openPlan() {
    planForm.reset();
    planForm.clearErrors();
    planForm.plan_id =
        props.subscription?.plan?.id ?? props.plans[0]?.id ?? null;
    showPlan.value = true;
}

function submitPlan() {
    planForm.post(`/saas/tenants/${props.tenant.id}/plan`, {
        preserveScroll: true,
        onSuccess: () => (showPlan.value = false),
    });
}

const showTrial = ref(false);
const trialForm = useForm({ days: 7 });

function submitTrial() {
    trialForm.post(`/saas/tenants/${props.tenant.id}/trial`, {
        preserveScroll: true,
        onSuccess: () => (showTrial.value = false),
    });
}

function cancelSubscription() {
    if (
        window.confirm(
            "Résilier l'abonnement à la fin de la période en cours ?",
        )
    ) {
        router.post(
            `/saas/tenants/${props.tenant.id}/cancel`,
            {},
            { preserveScroll: true },
        );
    }
}

function toggleStatus() {
    const suspend = props.tenant.status === 'active';
    const message = suspend
        ? `Suspendre ${props.tenant.name} ? Ses utilisateurs n'auront plus accès à l'application.`
        : `Réactiver ${props.tenant.name} ?`;

    if (window.confirm(message)) {
        router.patch(
            `/saas/tenants/${props.tenant.id}/status`,
            { status: suspend ? 'suspended' : 'active' },
            { preserveScroll: true },
        );
    }
}

function money(value: string, currency = 'TND'): string {
    return (
        Number(value).toLocaleString('fr-FR', { minimumFractionDigits: 3 }) +
        ' ' +
        currency
    );
}

function date(iso: string | null): string {
    return iso ? new Date(iso).toLocaleDateString('fr-FR') : '—';
}

const featureLabels: Record<string, string> = {
    finance: 'Finance',
    marketing: 'Marketing',
    automation: 'Automatisations',
    ai: 'Assistant IA',
};
</script>

<template>
    <Head :title="tenant.name" />

    <div class="flex h-full flex-1 flex-col gap-4 p-4">
        <div class="flex flex-wrap items-center gap-3">
            <div>
                <h1 class="text-xl font-semibold">{{ tenant.name }}</h1>
                <p class="text-sm text-muted-foreground">
                    {{ tenant.slug }} · créée le {{ tenant.created_at }} ·
                    {{ tenant.users_count }} utilisateur(s)
                    <template v-for="o in tenant.owners" :key="o.email">
                        · {{ o.name }} ({{ o.email }})</template
                    >
                </p>
            </div>
            <Badge
                :variant="
                    tenant.status === 'active' ? 'default' : 'destructive'
                "
            >
                {{ tenant.status === 'active' ? 'Active' : 'Suspendue' }}
            </Badge>
            <Button class="ml-auto" variant="outline" @click="toggleStatus">
                {{ tenant.status === 'active' ? 'Suspendre' : 'Réactiver' }}
            </Button>
        </div>

        <FormModal
            v-model:open="showPlan"
            size="sm"
            title="Changer le plan"
            description="Effet immédiat, sans prorata. Un plan payant sans essai émet la facture du premier mois."
            submit-label="Appliquer"
            :processing="planForm.processing"
            @submit="submitPlan"
        >
            <FormField label="Plan" required :error="planForm.errors.plan_id">
                <FormSelect v-model="planForm.plan_id">
                    <option v-for="p in plans" :key="p.id" :value="p.id">
                        {{ p.name }} — {{ money(p.price) }} HT/mois
                    </option>
                </FormSelect>
            </FormField>
            <FormField
                label="Jours d'essai (0 = sans essai)"
                :error="planForm.errors.trial_days"
            >
                <Input
                    v-model.number="planForm.trial_days"
                    type="number"
                    min="0"
                    max="365"
                />
            </FormField>
        </FormModal>

        <FormModal
            v-model:open="showTrial"
            size="sm"
            title="Prolonger l'essai"
            submit-label="Prolonger"
            :processing="trialForm.processing"
            @submit="submitTrial"
        >
            <FormField
                label="Jours supplémentaires"
                required
                :error="trialForm.errors.days"
            >
                <Input
                    v-model.number="trialForm.days"
                    type="number"
                    min="1"
                    max="90"
                    required
                />
            </FormField>
        </FormModal>

        <div class="grid gap-4 lg:grid-cols-3">
            <!-- Abonnement -->
            <section
                class="rounded-xl border border-sidebar-border/70 p-5 lg:col-span-2 dark:border-sidebar-border"
            >
                <div class="flex flex-wrap items-center gap-2">
                    <h2 class="font-semibold">Abonnement</h2>
                    <Badge
                        v-if="subscription"
                        :variant="
                            subscription.status === 'past_due'
                                ? 'destructive'
                                : 'secondary'
                        "
                    >
                        {{ subscription.status_label }}
                    </Badge>
                    <div class="ml-auto flex flex-wrap gap-2">
                        <Button size="sm" @click="openPlan"
                            >Changer le plan</Button
                        >
                        <Button
                            v-if="subscription?.status === 'trialing'"
                            size="sm"
                            variant="outline"
                            @click="showTrial = true"
                        >
                            Prolonger l'essai
                        </Button>
                        <Button
                            v-if="
                                subscription &&
                                ['active', 'past_due', 'trialing'].includes(
                                    subscription.status,
                                )
                            "
                            size="sm"
                            variant="outline"
                            @click="cancelSubscription"
                        >
                            Résilier
                        </Button>
                    </div>
                </div>

                <p
                    v-if="subscription"
                    class="mt-2 text-sm text-muted-foreground"
                >
                    Plan
                    <strong class="text-foreground">{{
                        subscription.plan?.name
                    }}</strong>
                    ·
                    {{ money(subscription.price, subscription.currency) }}
                    HT/mois
                    <template v-if="subscription.trial_ends_at">
                        · essai jusqu'au
                        {{ date(subscription.trial_ends_at) }}</template
                    >
                    <template v-else-if="subscription.current_period_end">
                        · période jusqu'au
                        {{ date(subscription.current_period_end) }}</template
                    >
                </p>
                <p v-else class="mt-2 text-sm text-muted-foreground">
                    Aucun abonnement : accès complet sans quota (agence
                    historique).
                </p>

                <div class="mt-4 grid gap-3 sm:grid-cols-2">
                    <div
                        v-for="q in quotas"
                        :key="q.key"
                        class="flex justify-between gap-2 text-sm"
                    >
                        <span class="text-muted-foreground">{{ q.label }}</span>
                        <span
                            class="tabular-nums"
                            :class="{
                                'font-semibold text-destructive':
                                    q.limit !== null && q.used >= q.limit,
                            }"
                        >
                            {{ q.used }} / {{ q.limit ?? '∞' }}
                        </span>
                    </div>
                </div>
                <div class="mt-3 flex flex-wrap gap-1">
                    <Badge v-for="f in features" :key="f" variant="outline">{{
                        featureLabels[f] ?? f
                    }}</Badge>
                </div>

                <h3 class="mt-6 mb-2 text-sm font-medium">Historique</h3>
                <ul class="space-y-1 text-sm">
                    <li
                        v-for="h in history"
                        :key="h.id"
                        class="flex flex-wrap justify-between gap-2"
                    >
                        <span>{{ h.plan?.name }} · {{ h.status_label }}</span>
                        <span class="text-muted-foreground">
                            {{ date(h.starts_at) }} →
                            {{ h.ends_at ? date(h.ends_at) : 'en cours' }}
                        </span>
                    </li>
                    <li
                        v-if="history.length === 0"
                        class="text-muted-foreground"
                    >
                        Aucun abonnement.
                    </li>
                </ul>
            </section>

            <!-- Journal plateforme -->
            <section
                class="rounded-xl border border-sidebar-border/70 p-5 dark:border-sidebar-border"
            >
                <h2 class="mb-2 font-semibold">Journal</h2>
                <ul class="space-y-2 text-sm">
                    <li v-for="a in activity" :key="a.id">
                        {{ a.description }}
                        <div class="text-xs text-muted-foreground">
                            {{ a.date }} · {{ a.causer }}
                        </div>
                    </li>
                    <li
                        v-if="activity.length === 0"
                        class="text-muted-foreground"
                    >
                        Aucune action enregistrée.
                    </li>
                </ul>
            </section>
        </div>

        <!-- Factures -->
        <section
            class="rounded-xl border border-sidebar-border/70 dark:border-sidebar-border"
        >
            <div
                class="flex items-center border-b border-sidebar-border/70 px-4 py-3 dark:border-sidebar-border"
            >
                <h2 class="font-semibold">Factures</h2>
                <Link
                    href="/saas/invoices"
                    class="ml-auto text-xs underline-offset-4 hover:underline"
                >
                    Toutes les factures SaaS
                </Link>
            </div>
            <table class="w-full text-left text-sm">
                <tbody>
                    <tr
                        v-for="inv in invoices"
                        :key="inv.id"
                        class="border-b border-sidebar-border/40 last:border-0"
                    >
                        <td class="px-4 py-2 font-medium">{{ inv.number }}</td>
                        <td class="px-4 py-2">{{ inv.period }}</td>
                        <td class="px-4 py-2 text-right tabular-nums">
                            {{ money(inv.total, inv.currency) }}
                        </td>
                        <td class="px-4 py-2">échéance {{ inv.due_at }}</td>
                        <td class="px-4 py-2">
                            <Badge
                                :variant="
                                    inv.status === 'paid'
                                        ? 'default'
                                        : inv.is_overdue
                                          ? 'destructive'
                                          : 'secondary'
                                "
                            >
                                {{ inv.status_label }}
                            </Badge>
                        </td>
                    </tr>
                    <tr v-if="invoices.length === 0">
                        <td class="px-4 py-6 text-center text-muted-foreground">
                            Aucune facture.
                        </td>
                    </tr>
                </tbody>
            </table>
        </section>
    </div>
</template>
