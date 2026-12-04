<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { ref } from 'vue';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Campagnes', href: '/marketing/campaigns' },
            { title: 'Détail', href: '#' },
        ],
    },
});

interface CampaignDetail {
    id: number;
    name: string;
    subject: string;
    body: string;
    status: string;
    status_label: string;
    scheduled_at: string | null;
    sent_at: string | null;
    total_count: number;
    sent_count: number;
    failed_count: number;
    skipped_count: number;
}

const props = defineProps<{
    campaign: CampaignDetail;
    can: { send: boolean };
}>();

const error = ref('');

function sendNow() {
    if (!confirm('Lancer l\'envoi à tous les abonnés actifs ?')) return;
    error.value = '';
    router.post(
        `/marketing/campaigns/${props.campaign.id}/send`,
        {},
        { preserveScroll: true, onError: (errors) => (error.value = Object.values(errors).join(' ')) },
    );
}

function cancel() {
    router.patch(`/marketing/campaigns/${props.campaign.id}/cancel`, {}, { preserveScroll: true });
}
</script>

<template>
    <Head :title="campaign.name" />

    <div class="flex h-full flex-1 flex-col gap-6 p-4">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <h1 class="text-2xl font-semibold">{{ campaign.name }}</h1>
                <p class="text-sm text-muted-foreground">
                    <span class="font-medium text-foreground">{{ campaign.status_label }}</span>
                    <span v-if="campaign.scheduled_at"> · programmée le {{ campaign.scheduled_at }}</span>
                    <span v-if="campaign.sent_at"> · envoyée le {{ campaign.sent_at }}</span>
                </p>
            </div>
            <div class="flex gap-2">
                <button
                    v-if="can.send"
                    type="button"
                    class="rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground"
                    @click="sendNow"
                >
                    Envoyer maintenant
                </button>
                <button v-if="can.send" type="button" class="rounded-md border border-destructive px-4 py-2 text-sm text-destructive" @click="cancel">
                    Annuler
                </button>
            </div>
        </div>
        <p v-if="error" class="rounded-md border border-destructive/50 px-3 py-2 text-sm text-destructive">{{ error }}</p>

        <div class="grid grid-cols-2 gap-4 md:grid-cols-4">
            <div class="rounded-xl border border-sidebar-border/70 p-4 dark:border-sidebar-border">
                <p class="text-sm text-muted-foreground">Destinataires</p>
                <p class="text-2xl font-semibold">{{ campaign.total_count }}</p>
            </div>
            <div class="rounded-xl border border-sidebar-border/70 p-4 dark:border-sidebar-border">
                <p class="text-sm text-muted-foreground">Envoyés</p>
                <p class="text-2xl font-semibold text-green-600 dark:text-green-400">{{ campaign.sent_count }}</p>
            </div>
            <div class="rounded-xl border border-sidebar-border/70 p-4 dark:border-sidebar-border">
                <p class="text-sm text-muted-foreground">Échecs</p>
                <p class="text-2xl font-semibold" :class="{ 'text-destructive': campaign.failed_count > 0 }">{{ campaign.failed_count }}</p>
            </div>
            <div class="rounded-xl border border-sidebar-border/70 p-4 dark:border-sidebar-border">
                <p class="text-sm text-muted-foreground">Désinscrits ignorés</p>
                <p class="text-2xl font-semibold">{{ campaign.skipped_count }}</p>
            </div>
        </div>

        <section class="rounded-xl border border-sidebar-border/70 p-4 dark:border-sidebar-border">
            <h2 class="mb-1 font-semibold">{{ campaign.subject }}</h2>
            <!-- Aperçu du contenu rédigé par l'agence elle-même -->
            <div class="prose prose-sm mt-3 max-w-none dark:prose-invert" v-html="campaign.body" />
        </section>
    </div>
</template>
