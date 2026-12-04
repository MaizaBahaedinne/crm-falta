<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { Check, Download, Minus } from '@lucide/vue';
import { computed } from 'vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Abonnement', href: '/subscription' }],
    },
});

interface PlanData {
    id: number;
    name: string;
    slug: string;
    description: string | null;
    price: string;
    currency: string;
    trial_days: number;
    features: string[];
    limits: Record<string, number | null>;
}

interface SubscriptionData {
    plan: PlanData | null;
    status: string;
    status_label: string;
    price: string;
    currency: string;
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
    paid_at: string | null;
}

const props = defineProps<{
    subscription: SubscriptionData | null;
    quotas: {
        key: string;
        label: string;
        limit: number | null;
        used: number;
    }[];
    features: string[];
    plans: PlanData[];
    invoices: InvoiceRow[];
    catalog: {
        features: { value: string; label: string }[];
        quotas: { value: string; label: string }[];
    };
    paymentInfo: { seller: string; bank: string | null; email: string | null };
}>();

const currentPlanId = computed(() => props.subscription?.plan?.id ?? null);

function money(value: string, currency = 'TND'): string {
    return (
        Number(value).toLocaleString('fr-FR', {
            minimumFractionDigits: 3,
            maximumFractionDigits: 3,
        }) +
        ' ' +
        currency
    );
}

function date(iso: string | null): string {
    return iso ? new Date(iso).toLocaleDateString('fr-FR') : '—';
}

function percent(used: number, limit: number | null): number {
    if (limit === null || limit === 0) {
        return limit === 0 ? 100 : 0;
    }

    return Math.min(100, Math.round((used / limit) * 100));
}

function choose(plan: PlanData) {
    const paid = Number(plan.price) > 0;
    const message = paid
        ? `Passer au plan ${plan.name} (${money(plan.price, plan.currency)} HT/mois) ? Le changement est immédiat et la facture du premier mois est émise aujourd'hui.`
        : `Passer au plan ${plan.name} ? Les modules et quotas non inclus ne seront plus disponibles.`;

    if (window.confirm(message)) {
        router.post(
            '/subscription/plan',
            { plan_id: plan.id },
            { preserveScroll: true },
        );
    }
}

function statusVariant(
    status: string,
): 'default' | 'secondary' | 'destructive' | 'outline' {
    if (status === 'past_due') {
        return 'destructive';
    }

    return status === 'active' ? 'default' : 'secondary';
}
</script>

<template>
    <Head title="Abonnement" />

    <div class="flex h-full flex-1 flex-col gap-6 p-4">
        <h1 class="text-xl font-semibold">Abonnement</h1>

        <!-- Plan actuel -->
        <section
            class="rounded-xl border border-sidebar-border/70 p-5 dark:border-sidebar-border"
        >
            <template v-if="subscription && subscription.plan">
                <div class="flex flex-wrap items-center gap-3">
                    <h2 class="text-lg font-semibold">
                        Plan {{ subscription.plan.name }}
                    </h2>
                    <Badge :variant="statusVariant(subscription.status)">
                        {{ subscription.status_label }}
                    </Badge>
                </div>
                <p class="mt-1 text-sm text-muted-foreground">
                    {{ money(subscription.price, subscription.currency) }} HT /
                    mois
                    <template v-if="subscription.status === 'trialing'">
                        · essai gratuit jusqu'au
                        {{ date(subscription.trial_ends_at) }}
                    </template>
                    <template v-else-if="subscription.current_period_end">
                        · période en cours jusqu'au
                        {{ date(subscription.current_period_end) }}
                    </template>
                </p>
            </template>
            <p v-else class="text-sm text-muted-foreground">
                Accès complet sans abonnement (agence historique de la
                plateforme).
            </p>

            <!-- Consommation -->
            <div class="mt-5 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <div v-for="q in quotas" :key="q.key">
                    <div class="mb-1 flex justify-between gap-2 text-sm">
                        <span class="text-muted-foreground">{{ q.label }}</span>
                        <span class="font-medium tabular-nums">
                            {{ q.used }} /
                            {{ q.limit === null ? '∞' : q.limit }}
                        </span>
                    </div>
                    <div class="h-1.5 overflow-hidden rounded-full bg-muted">
                        <div
                            class="h-full rounded-full"
                            :class="
                                percent(q.used, q.limit) >= 90
                                    ? 'bg-destructive'
                                    : 'bg-primary'
                            "
                            :style="{ width: percent(q.used, q.limit) + '%' }"
                        />
                    </div>
                </div>
            </div>

            <!-- Modules -->
            <ul class="mt-5 flex flex-wrap gap-2">
                <li v-for="f in catalog.features" :key="f.value">
                    <Badge
                        :variant="
                            features.includes(f.value) ? 'outline' : 'secondary'
                        "
                        class="gap-1"
                    >
                        <Check
                            v-if="features.includes(f.value)"
                            class="size-3"
                        />
                        <Minus v-else class="size-3" />
                        {{ f.label }}
                    </Badge>
                </li>
            </ul>
        </section>

        <!-- Plans -->
        <section>
            <h2 class="mb-3 font-semibold">Changer de plan</h2>
            <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                <div
                    v-for="plan in plans"
                    :key="plan.id"
                    class="flex flex-col rounded-xl border p-5"
                    :class="
                        plan.id === currentPlanId
                            ? 'border-primary'
                            : 'border-sidebar-border/70 dark:border-sidebar-border'
                    "
                >
                    <div class="flex items-center justify-between gap-2">
                        <h3 class="font-semibold">{{ plan.name }}</h3>
                        <Badge
                            v-if="plan.id === currentPlanId"
                            variant="outline"
                            >Plan actuel</Badge
                        >
                    </div>
                    <p class="mt-1 text-2xl font-semibold">
                        {{
                            Number(plan.price) > 0
                                ? money(plan.price, plan.currency)
                                : 'Gratuit'
                        }}
                        <span
                            v-if="Number(plan.price) > 0"
                            class="text-sm font-normal text-muted-foreground"
                            >HT / mois</span
                        >
                    </p>
                    <p
                        v-if="plan.description"
                        class="mt-1 text-sm text-muted-foreground"
                    >
                        {{ plan.description }}
                    </p>

                    <ul class="mt-4 flex-1 space-y-1 text-sm">
                        <li
                            v-for="q in catalog.quotas"
                            :key="q.value"
                            class="flex justify-between gap-2"
                        >
                            <span class="text-muted-foreground">{{
                                q.label
                            }}</span>
                            <span class="tabular-nums">{{
                                plan.limits[q.value] ?? 'Illimité'
                            }}</span>
                        </li>
                        <li
                            v-for="f in catalog.features"
                            :key="f.value"
                            class="flex items-center gap-2"
                        >
                            <Check
                                v-if="plan.features.includes(f.value)"
                                class="size-4 text-emerald-600"
                            />
                            <Minus
                                v-else
                                class="size-4 text-muted-foreground"
                            />
                            <span
                                :class="{
                                    'text-muted-foreground':
                                        !plan.features.includes(f.value),
                                }"
                                >{{ f.label }}</span
                            >
                        </li>
                    </ul>

                    <Button
                        class="mt-4"
                        :variant="
                            plan.id === currentPlanId ? 'outline' : 'default'
                        "
                        :disabled="
                            plan.id === currentPlanId &&
                            subscription?.status !== 'trialing'
                        "
                        @click="choose(plan)"
                    >
                        {{
                            plan.id === currentPlanId
                                ? subscription?.status === 'trialing'
                                    ? 'Confirmer ce plan'
                                    : 'Plan actuel'
                                : 'Choisir ce plan'
                        }}
                    </Button>
                </div>
            </div>
        </section>

        <!-- Factures -->
        <section
            class="rounded-xl border border-sidebar-border/70 dark:border-sidebar-border"
        >
            <div
                class="border-b border-sidebar-border/70 px-4 py-3 dark:border-sidebar-border"
            >
                <h2 class="font-semibold">Factures d'abonnement</h2>
                <p
                    v-if="paymentInfo.bank"
                    class="text-xs text-muted-foreground"
                >
                    Règlement par virement : {{ paymentInfo.bank }}
                </p>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead>
                        <tr
                            class="border-b border-sidebar-border/70 dark:border-sidebar-border"
                        >
                            <th class="px-4 py-2 font-medium">Numéro</th>
                            <th class="px-4 py-2 font-medium">Période</th>
                            <th class="px-4 py-2 text-right font-medium">
                                Total TTC
                            </th>
                            <th class="px-4 py-2 font-medium">Échéance</th>
                            <th class="px-4 py-2 font-medium">Statut</th>
                            <th class="px-4 py-2" />
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="inv in invoices"
                            :key="inv.id"
                            class="border-b border-sidebar-border/40 last:border-0"
                        >
                            <td class="px-4 py-2 font-medium">
                                {{ inv.number }}
                            </td>
                            <td class="px-4 py-2">{{ inv.period }}</td>
                            <td class="px-4 py-2 text-right tabular-nums">
                                {{ money(inv.total, inv.currency) }}
                            </td>
                            <td class="px-4 py-2">{{ inv.due_at }}</td>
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
                            <td class="px-4 py-2 text-right">
                                <a
                                    :href="`/subscription/invoices/${inv.id}/pdf`"
                                    class="inline-flex items-center gap-1 text-xs underline-offset-4 hover:underline"
                                >
                                    <Download class="size-3.5" /> PDF
                                </a>
                            </td>
                        </tr>
                        <tr v-if="invoices.length === 0">
                            <td
                                colspan="6"
                                class="px-4 py-6 text-center text-muted-foreground"
                            >
                                Aucune facture pour le moment.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</template>
