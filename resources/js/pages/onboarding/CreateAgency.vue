<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { logout } from '@/routes';

defineOptions({
    layout: {
        title: 'Créez votre agence',
        description:
            'Dernière étape : nommez votre agence. Vous démarrez avec un essai gratuit, sans engagement.',
    },
});

const form = useForm({ name: '' });

function submit() {
    form.post('/onboarding');
}
</script>

<template>
    <Head title="Créer votre agence" />

    <form class="flex flex-col gap-6" @submit.prevent="submit">
        <div class="grid gap-2">
            <Label for="name">Nom de l'agence</Label>
            <Input
                id="name"
                v-model="form.name"
                v-focus
                required
                autocomplete="organization"
                placeholder="Ex. Événements Carthage"
            />
            <InputError :message="form.errors.name" />
        </div>

        <Button type="submit" class="w-full" :disabled="form.processing">
            <Spinner v-if="form.processing" />
            Créer mon agence
        </Button>

        <p class="text-center text-sm text-muted-foreground">
            Vous rejoignez une agence existante ? Demandez à son responsable de
            vous inviter.
            <Link
                :href="logout()"
                method="post"
                as="button"
                class="underline underline-offset-4"
            >
                Se déconnecter
            </Link>
        </p>
    </form>
</template>
