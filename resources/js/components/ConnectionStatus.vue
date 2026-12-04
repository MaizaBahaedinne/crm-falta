<script setup lang="ts">
import { CloudOff, RefreshCw } from '@lucide/vue';
import { usePwa } from '@/composables/usePwa';

const { isOnline, pendingCount, syncing, syncNow } = usePwa();
</script>

<template>
    <div class="ml-auto flex items-center gap-2 text-xs" aria-live="polite">
        <span
            v-if="!isOnline"
            class="inline-flex items-center gap-1 rounded-full bg-destructive/10 px-2 py-1 font-medium text-destructive"
        >
            <CloudOff class="size-3.5" />
            Hors ligne
            <template v-if="pendingCount > 0">
                · {{ pendingCount }} en attente
            </template>
        </span>
        <button
            v-else-if="pendingCount > 0"
            type="button"
            class="inline-flex items-center gap-1 rounded-full bg-amber-500/10 px-2 py-1 font-medium text-amber-700 dark:text-amber-400"
            :disabled="syncing"
            @click="syncNow()"
        >
            <RefreshCw class="size-3.5" :class="{ 'animate-spin': syncing }" />
            {{ pendingCount }} modification(s) à synchroniser
        </button>
    </div>
</template>
