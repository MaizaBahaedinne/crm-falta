<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { CircleAlert, CircleCheck, TriangleAlert } from '@lucide/vue';

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Plateforme SaaS', href: '/saas' }],
    },
});

defineProps<{
    stats: {
        tenants: number;
        activeTenants: number;
        users: number;
        trialing: number;
        paying: number;
        pastDue: number;
        mrr: string;
        overdueCount: number;
        overdueTotal: string;
        collectedThisMonth: string;
    };
    trialsEnding: {
        tenant_id: number;
        tenant: string | null;
        plan: string | null;
        ends: string | null;
    }[];
    aiUsage: { tenant: string | null; requests: number; tokens: number }[];
    health: {
        label: string;
        status: 'ok' | 'warning' | 'error';
        detail: string;
    }[];
}>();

function money(value: string): string {
    return (
        Number(value).toLocaleString('fr-FR', { maximumFractionDigits: 3 }) +
        ' TND'
    );
}
</script>

<template>
    <Head title="Plateforme SaaS" />

    <div class="flex h-full flex-1 flex-col gap-4 rounded-xl p-4">
        <!-- Indicateurs commerciaux -->
        <div class="grid auto-rows-min gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <div
                class="rounded-xl border border-sidebar-border/70 p-5 dark:border-sidebar-border"
            >
                <p class="text-sm text-muted-foreground">
                    Revenu mensuel récurrent (HT)
                </p>
                <p class="mt-2 text-3xl font-semibold">
                    {{ money(stats.mrr) }}
                </p>
                <p class="mt-1 text-xs text-muted-foreground">
                    {{ stats.paying }} agence(s) payante(s)
                </p>
            </div>
            <div
                class="rounded-xl border border-sidebar-border/70 p-5 dark:border-sidebar-border"
            >
                <p class="text-sm text-muted-foreground">Agences</p>
                <p class="mt-2 text-3xl font-semibold">
                    {{ stats.activeTenants }}
                    <span class="text-base font-normal text-muted-foreground"
                        >/ {{ stats.tenants }}</span
                    >
                </p>
                <p class="mt-1 text-xs text-muted-foreground">
                    actives · {{ stats.trialing }} en essai ·
                    {{ stats.users }} utilisateurs
                </p>
            </div>
            <div
                class="rounded-xl border border-sidebar-border/70 p-5 dark:border-sidebar-border"
            >
                <p class="text-sm text-muted-foreground">Impayés</p>
                <p
                    class="mt-2 text-3xl font-semibold"
                    :class="{ 'text-destructive': stats.overdueCount > 0 }"
                >
                    {{ money(stats.overdueTotal) }}
                </p>
                <Link
                    href="/saas/invoices?status=overdue"
                    class="mt-1 text-xs text-muted-foreground underline-offset-4 hover:underline"
                >
                    {{ stats.overdueCount }} facture(s) en retard ·
                    {{ stats.pastDue }} agence(s)
                </Link>
            </div>
            <div
                class="rounded-xl border border-sidebar-border/70 p-5 dark:border-sidebar-border"
            >
                <p class="text-sm text-muted-foreground">
                    Encaissé ce mois-ci (TTC)
                </p>
                <p class="mt-2 text-3xl font-semibold">
                    {{ money(stats.collectedThisMonth) }}
                </p>
                <Link
                    href="/saas/invoices?status=paid"
                    class="mt-1 text-xs text-muted-foreground underline-offset-4 hover:underline"
                >
                    Voir les paiements
                </Link>
            </div>
        </div>

        <div class="grid gap-4 lg:grid-cols-3">
            <!-- Supervision technique -->
            <section
                class="rounded-xl border border-sidebar-border/70 p-5 lg:col-span-2 dark:border-sidebar-border"
            >
                <h2 class="mb-3 font-semibold">État de la plateforme</h2>
                <ul class="divide-y divide-sidebar-border/50">
                    <li
                        v-for="item in health"
                        :key="item.label"
                        class="flex items-start gap-3 py-2 text-sm"
                    >
                        <CircleCheck
                            v-if="item.status === 'ok'"
                            class="mt-0.5 size-4 shrink-0 text-emerald-600"
                        />
                        <TriangleAlert
                            v-else-if="item.status === 'warning'"
                            class="mt-0.5 size-4 shrink-0 text-amber-500"
                        />
                        <CircleAlert
                            v-else
                            class="mt-0.5 size-4 shrink-0 text-destructive"
                        />
                        <div>
                            <p class="font-medium">{{ item.label }}</p>
                            <p class="text-muted-foreground">
                                {{ item.detail }}
                            </p>
                        </div>
                    </li>
                </ul>
            </section>

            <div class="flex flex-col gap-4">
                <!-- Essais -->
                <section
                    class="rounded-xl border border-sidebar-border/70 p-5 dark:border-sidebar-border"
                >
                    <h2 class="mb-2 font-semibold">
                        Essais se terminant sous 7 jours
                    </h2>
                    <ul class="space-y-1 text-sm">
                        <li
                            v-for="t in trialsEnding"
                            :key="t.tenant_id"
                            class="flex justify-between gap-2"
                        >
                            <Link
                                :href="`/saas/tenants/${t.tenant_id}`"
                                class="underline-offset-4 hover:underline"
                                >{{ t.tenant }}</Link
                            >
                            <span class="text-muted-foreground"
                                >{{ t.plan }} · {{ t.ends }}</span
                            >
                        </li>
                        <li
                            v-if="trialsEnding.length === 0"
                            class="text-muted-foreground"
                        >
                            Aucun.
                        </li>
                    </ul>
                </section>

                <!-- IA -->
                <section
                    class="rounded-xl border border-sidebar-border/70 p-5 dark:border-sidebar-border"
                >
                    <h2 class="mb-2 font-semibold">
                        Consommation IA (30 jours)
                    </h2>
                    <ul class="space-y-1 text-sm">
                        <li
                            v-for="row in aiUsage"
                            :key="row.tenant ?? ''"
                            class="flex justify-between gap-2"
                        >
                            <span>{{ row.tenant }}</span>
                            <span class="text-muted-foreground tabular-nums">
                                {{ row.requests }} req. ·
                                {{ row.tokens.toLocaleString('fr-FR') }} jetons
                            </span>
                        </li>
                        <li
                            v-if="aiUsage.length === 0"
                            class="text-muted-foreground"
                        >
                            Aucune utilisation.
                        </li>
                    </ul>
                </section>
            </div>
        </div>
    </div>
</template>
