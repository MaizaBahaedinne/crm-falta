<script setup lang="ts">
import { Head, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import Heading from '@/components/Heading.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { usePwa } from '@/composables/usePwa';
import { edit } from '@/routes/application';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Application',
                href: edit(),
            },
        ],
    },
});

const page = usePage();
const vapidPublicKey = computed(() => page.props.pwa?.vapidPublicKey ?? null);

const {
    isOnline,
    pendingCount,
    syncing,
    lastSnapshotAt,
    installPrompt,
    isStandalone,
    pushSubscribed,
    pushSupported,
    syncNow,
    refreshNow,
    enablePush,
    disablePush,
    install,
} = usePwa();

const busy = ref(false);

async function togglePush() {
    busy.value = true;

    try {
        if (pushSubscribed.value) {
            await disablePush();
        } else if (vapidPublicKey.value) {
            await enablePush(vapidPublicKey.value);
        }
    } finally {
        busy.value = false;
    }
}

function formatDate(iso: string | null): string {
    return iso ? new Date(iso).toLocaleString('fr-FR') : 'jamais';
}
</script>

<template>
    <Head title="Application" />

    <h1 class="sr-only">Application</h1>

    <div class="space-y-8">
        <section class="space-y-3">
            <Heading
                variant="small"
                title="Installer l'application"
                description="Ajoutez Falta Event OS à votre ordinateur ou à votre écran d'accueil."
            />
            <p v-if="isStandalone" class="text-sm text-muted-foreground">
                L'application est installée sur cet appareil.
            </p>
            <Button v-else-if="installPrompt" @click="install()"
                >Installer</Button
            >
            <p v-else class="text-sm text-muted-foreground">
                Sur iPhone/iPad : bouton Partager puis « Sur l'écran d'accueil
                ». Sur ordinateur : icône d'installation dans la barre d'adresse
                du navigateur.
            </p>
        </section>

        <section class="space-y-3">
            <Heading
                variant="small"
                title="Notifications sur cet appareil"
                description="Recevez les alertes d'automatisation (tâches, relances) même application fermée."
            />
            <template v-if="!pushSupported()">
                <p class="text-sm text-muted-foreground">
                    Ce navigateur ne prend pas en charge les notifications push
                    (sur iPhone, installez d'abord l'application).
                </p>
            </template>
            <template v-else-if="!vapidPublicKey">
                <p class="text-sm text-muted-foreground">
                    Les notifications push ne sont pas encore activées sur ce
                    serveur.
                </p>
            </template>
            <div v-else class="flex items-center gap-3">
                <Badge :variant="pushSubscribed ? 'default' : 'secondary'">
                    {{ pushSubscribed ? 'Activées' : 'Désactivées' }}
                </Badge>
                <Button
                    variant="outline"
                    :disabled="busy"
                    @click="togglePush()"
                >
                    {{ pushSubscribed ? 'Désactiver' : 'Activer' }}
                </Button>
            </div>
        </section>

        <section class="space-y-3">
            <Heading
                variant="small"
                title="Mode hors ligne"
                description="Les événements confirmés, en préparation ou en cours et leurs checklists restent consultables sans connexion. Aucune donnée financière ni coordonnée client n'est conservée ; tout est effacé à la déconnexion."
            />
            <dl class="grid grid-cols-[auto_1fr] gap-x-4 gap-y-1 text-sm">
                <dt class="text-muted-foreground">Connexion</dt>
                <dd>{{ isOnline ? 'En ligne' : 'Hors ligne' }}</dd>
                <dt class="text-muted-foreground">Dernière mise à jour</dt>
                <dd>{{ formatDate(lastSnapshotAt) }}</dd>
                <dt class="text-muted-foreground">Modifications en attente</dt>
                <dd>{{ pendingCount }}</dd>
            </dl>
            <div class="flex gap-2">
                <Button
                    variant="outline"
                    :disabled="!isOnline"
                    @click="refreshNow()"
                >
                    Mettre à jour maintenant
                </Button>
                <Button
                    v-if="pendingCount > 0"
                    :disabled="!isOnline || syncing"
                    @click="syncNow()"
                >
                    Synchroniser
                </Button>
            </div>
        </section>
    </div>
</template>
