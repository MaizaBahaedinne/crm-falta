<script setup lang="ts">
import { Head } from '@inertiajs/vue3';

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
    };
}>();
</script>

<template>
    <Head title="Plateforme SaaS" />

    <div class="flex h-full flex-1 flex-col gap-4 rounded-xl p-4">
        <div class="grid auto-rows-min gap-4 md:grid-cols-3">
            <div
                class="rounded-xl border border-sidebar-border/70 p-6 dark:border-sidebar-border"
            >
                <p class="text-sm text-muted-foreground">Agences</p>
                <p class="mt-2 text-3xl font-semibold">{{ stats.tenants }}</p>
            </div>
            <div
                class="rounded-xl border border-sidebar-border/70 p-6 dark:border-sidebar-border"
            >
                <p class="text-sm text-muted-foreground">Agences actives</p>
                <p class="mt-2 text-3xl font-semibold">
                    {{ stats.activeTenants }}
                </p>
            </div>
            <div
                class="rounded-xl border border-sidebar-border/70 p-6 dark:border-sidebar-border"
            >
                <p class="text-sm text-muted-foreground">Utilisateurs</p>
                <p class="mt-2 text-3xl font-semibold">{{ stats.users }}</p>
            </div>
        </div>
    </div>
</template>
