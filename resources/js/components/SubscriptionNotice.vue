<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

/**
 * Bandeau d'abonnement (phase 8) : fin d'essai proche, retard de
 * paiement, résiliation. Visible des gestionnaires de l'agence.
 */
const page = usePage();
const notice = computed(() => page.props.subscriptionNotice ?? null);
</script>

<template>
    <div
        v-if="notice"
        class="flex flex-wrap items-center gap-x-3 gap-y-1 border-b px-6 py-2 text-sm md:px-4"
        :class="
            notice.type === 'error'
                ? 'border-destructive/30 bg-destructive/10 text-destructive'
                : 'border-amber-500/30 bg-amber-500/10 text-amber-800 dark:text-amber-300'
        "
        role="status"
    >
        <span>{{ notice.message }}</span>
        <Link
            href="/subscription"
            class="font-medium underline underline-offset-4"
        >
            Voir l'abonnement
        </Link>
    </div>
</template>
