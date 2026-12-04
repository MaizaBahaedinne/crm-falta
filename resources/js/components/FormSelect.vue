<script setup lang="ts">
import { cn } from '@/lib/utils';

/**
 * Select natif stylé comme les Input shadcn.
 * (Vue préserve le type des valeurs liées via :value — nombre, null…)
 */
defineProps<{ class?: string }>();

const model = defineModel<string | number | null>();
</script>

<template>
    <select
        v-model="model"
        :class="
            cn(
                'border-input dark:bg-input/30 h-9 w-full rounded-md border bg-transparent px-3 py-1 text-sm shadow-xs outline-none',
                'focus-visible:border-ring focus-visible:ring-ring/50 focus-visible:ring-[3px]',
                'disabled:cursor-not-allowed disabled:opacity-50',
                $props.class,
            )
        "
    >
        <slot />
    </select>
</template>
