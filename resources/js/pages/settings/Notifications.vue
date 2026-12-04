<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import Heading from '@/components/Heading.vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Notifications', href: '/settings/notifications' },
        ],
    },
});

const props = defineProps<{
    categories: { value: string; label: string }[];
    preferences: Record<string, { in_app: boolean; push: boolean }>;
    pushAvailable: boolean;
}>();

const form = useForm({
    preferences: JSON.parse(JSON.stringify(props.preferences)) as Record<
        string,
        { in_app: boolean; push: boolean }
    >,
});

function submit() {
    form.put('/settings/notifications', { preserveScroll: true });
}
</script>

<template>
    <Head title="Préférences de notification" />

    <h1 class="sr-only">Préférences de notification</h1>

    <div class="space-y-6">
        <Heading
            variant="small"
            title="Notifications"
            description="Choisissez ce qui vous est signalé dans l'application (cloche) et sur votre téléphone (push)."
        />

        <form class="space-y-4" @submit.prevent="submit">
            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b text-left">
                        <th class="py-2 font-medium">Catégorie</th>
                        <th class="w-28 py-2 text-center font-medium">
                            Application
                        </th>
                        <th class="w-28 py-2 text-center font-medium">Push</th>
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="c in categories"
                        :key="c.value"
                        class="border-b last:border-0"
                    >
                        <td class="py-3">{{ c.label }}</td>
                        <td class="py-3 text-center">
                            <Checkbox
                                v-model="form.preferences[c.value]!.in_app"
                                :aria-label="`${c.label} : dans l'application`"
                            />
                        </td>
                        <td class="py-3 text-center">
                            <Checkbox
                                v-model="form.preferences[c.value]!.push"
                                :disabled="!pushAvailable"
                                :aria-label="`${c.label} : push`"
                            />
                        </td>
                    </tr>
                </tbody>
            </table>

            <p class="text-xs text-muted-foreground">
                <template v-if="pushAvailable">
                    Le push nécessite d'activer les notifications sur l'appareil
                    dans
                    <Link
                        href="/settings/application"
                        class="underline underline-offset-4"
                        >Application mobile</Link
                    >.
                </template>
                <template v-else>
                    Les notifications push ne sont pas encore activées sur la
                    plateforme.
                </template>
            </p>

            <Button type="submit" :disabled="form.processing">
                Enregistrer
            </Button>
        </form>
    </div>
</template>
