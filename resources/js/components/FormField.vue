<script setup lang="ts">
import { Label } from '@/components/ui/label';

/**
 * Champ de formulaire : libellé visible, contenu, erreur de validation.
 */
defineProps<{
    label: string;
    error?: string;
    required?: boolean;
    /** Occupe toute la largeur de la grille 2 colonnes */
    full?: boolean;
}>();
</script>

<template>
    <div class="grid gap-1.5" :class="{ 'sm:col-span-2': full }">
        <Label class="text-sm">
            {{ label }}
            <span v-if="required" class="text-destructive">*</span>
        </Label>
        <slot />
        <p v-if="error" class="text-xs text-destructive">{{ error }}</p>
    </div>
</template>
