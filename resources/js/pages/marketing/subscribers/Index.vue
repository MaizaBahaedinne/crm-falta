<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { ref, watch } from 'vue';
import FormField from '@/components/FormField.vue';
import FormModal from '@/components/FormModal.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Audience', href: '/marketing/subscribers' }],
    },
});

interface SubscriberRow {
    id: number;
    email: string;
    name: string | null;
    subscribed: boolean;
    source: string;
}

interface PaginationLink {
    url: string | null;
    label: string;
    active: boolean;
}

const props = defineProps<{
    subscribers: { data: SubscriberRow[]; links: PaginationLink[] };
    filters: { q?: string };
    stats: { total: number; active: number };
}>();

const q = ref(props.filters.q ?? '');
let t: ReturnType<typeof setTimeout> | undefined;
watch(q, () => {
    clearTimeout(t);
    t = setTimeout(
        () => router.get('/marketing/subscribers', { q: q.value || undefined }, { preserveState: true, replace: true }),
        300,
    );
});

const showCreate = ref(false);

const form = useForm({ email: '', name: '' });

function submit() {
    form.post('/marketing/subscribers', {
        preserveScroll: true,
        onSuccess: () => {
            form.reset();
            showCreate.value = false;
        },
    });
}

function syncCrm() {
    router.post('/marketing/subscribers/sync', {}, { preserveScroll: true });
}

function unsubscribe(s: SubscriberRow) {
    if (confirm(`Désinscrire ${s.email} ?`)) {
        router.patch(`/marketing/subscribers/${s.id}/unsubscribe`, {}, { preserveScroll: true });
    }
}
</script>

<template>
    <Head title="Audience" />

    <div class="flex h-full flex-1 flex-col gap-4 p-4">
        <div class="flex flex-wrap items-center gap-3">
            <Input v-model="q" type="search" placeholder="Rechercher..." class="w-64" />
            <span class="text-sm text-muted-foreground">{{ stats.active }} actifs / {{ stats.total }}</span>
            <div class="ml-auto flex gap-2">
                <Button variant="outline" @click="syncCrm">Synchroniser depuis le CRM</Button>
                <Button @click="showCreate = true">Ajouter un abonné</Button>
            </div>
        </div>

        <FormModal
            v-model:open="showCreate"
            size="sm"
            title="Ajouter un abonné"
            description="Ajout manuel d'un contact à votre audience email."
            submit-label="Ajouter"
            :processing="form.processing"
            @submit="submit"
        >
            <FormField label="Email" required :error="form.errors.email">
                <Input v-model="form.email" type="email" required />
            </FormField>
            <FormField label="Nom" :error="form.errors.name">
                <Input v-model="form.name" />
            </FormField>
        </FormModal>

        <div class="overflow-x-auto rounded-xl border border-sidebar-border/70 dark:border-sidebar-border">
            <table class="w-full text-left text-sm">
                <thead>
                    <tr class="border-b border-sidebar-border/70 dark:border-sidebar-border">
                        <th class="px-4 py-3 font-medium">Email</th>
                        <th class="px-4 py-3 font-medium">Nom</th>
                        <th class="px-4 py-3 font-medium">Source</th>
                        <th class="px-4 py-3 font-medium">Statut</th>
                        <th class="px-4 py-3 font-medium">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="s in subscribers.data" :key="s.id" class="border-b border-sidebar-border/40 last:border-0">
                        <td class="px-4 py-3">{{ s.email }}</td>
                        <td class="px-4 py-3 text-muted-foreground">{{ s.name ?? '—' }}</td>
                        <td class="px-4 py-3 text-muted-foreground">{{ s.source }}</td>
                        <td class="px-4 py-3">
                            <Badge :variant="s.subscribed ? 'default' : 'destructive'">
                                {{ s.subscribed ? 'Abonné' : 'Désinscrit' }}
                            </Badge>
                        </td>
                        <td class="px-4 py-3">
                            <Button v-if="s.subscribed" variant="outline" size="sm" @click="unsubscribe(s)">
                                Désinscrire
                            </Button>
                        </td>
                    </tr>
                    <tr v-if="subscribers.data.length === 0">
                        <td colspan="5" class="px-4 py-8 text-center text-muted-foreground">
                            Audience vide — synchronisez depuis le CRM.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <nav v-if="subscribers.links.length > 3" class="flex flex-wrap gap-1">
            <template v-for="(link, i) in subscribers.links" :key="i">
                <Link
                    v-if="link.url"
                    :href="link.url"
                    preserve-scroll
                    class="rounded-md border border-input px-3 py-1.5 text-sm"
                    :class="{ 'bg-primary text-primary-foreground': link.active }"
                    v-html="link.label"
                />
            </template>
        </nav>
    </div>
</template>
