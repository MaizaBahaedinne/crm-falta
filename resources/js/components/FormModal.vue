<script setup lang="ts">
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogScrollContent,
    DialogTitle,
} from '@/components/ui/dialog';

/**
 * Modale de formulaire standard : titre + description, contenu en grille,
 * pied avec Annuler / Enregistrer. Toutes les créations/éditions de
 * l'application passent par ce composant pour une UX homogène.
 */
const props = withDefaults(
    defineProps<{
        open: boolean;
        title: string;
        description?: string;
        submitLabel?: string;
        processing?: boolean;
        /** Largeur : sm (formulaire court), lg (2 colonnes), xl (lignes de devis…) */
        size?: 'sm' | 'lg' | 'xl';
    }>(),
    { submitLabel: 'Enregistrer', processing: false, size: 'lg' },
);

const emit = defineEmits<{
    (e: 'update:open', value: boolean): void;
    (e: 'submit'): void;
}>();

const widths: Record<string, string> = {
    sm: 'sm:max-w-md',
    lg: 'sm:max-w-2xl',
    xl: 'sm:max-w-4xl',
};
</script>

<template>
    <Dialog :open="open" @update:open="emit('update:open', $event)">
        <component
            :is="size === 'xl' ? DialogScrollContent : DialogContent"
            :class="widths[props.size]"
        >
            <form class="contents" @submit.prevent="emit('submit')">
                <DialogHeader>
                    <DialogTitle>{{ title }}</DialogTitle>
                    <DialogDescription v-if="description">{{ description }}</DialogDescription>
                </DialogHeader>

                <div class="grid gap-4 py-2">
                    <slot />
                </div>

                <DialogFooter class="gap-2">
                    <slot name="footer-start" />
                    <Button type="button" variant="outline" @click="emit('update:open', false)">
                        Annuler
                    </Button>
                    <Button type="submit" :disabled="processing">
                        {{ processing ? 'Enregistrement…' : submitLabel }}
                    </Button>
                </DialogFooter>
            </form>
        </component>
    </Dialog>
</template>
