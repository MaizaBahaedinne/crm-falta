<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { CheckCheck, Trash2 } from '@lucide/vue';
import { ref, watch } from 'vue';
import FormSelect from '@/components/FormSelect.vue';
import { Button } from '@/components/ui/button';
import { categoryIcon, levelClasses, timeAgo } from '@/lib/notifications';
import type { NotificationItem } from '@/lib/notifications';

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Notifications', href: '/notifications' }],
    },
});

interface PaginationLink {
    url: string | null;
    label: string;
    active: boolean;
}

const props = defineProps<{
    notifications: { data: NotificationItem[]; links: PaginationLink[] };
    filters: { filter: string; category: string };
    categories: { value: string; label: string }[];
    unread: number;
}>();

const filter = ref(props.filters.filter ?? '');
const category = ref(props.filters.category ?? '');

watch([filter, category], () => {
    router.get(
        '/notifications',
        {
            filter: filter.value || undefined,
            category: category.value || undefined,
        },
        { preserveState: true, replace: true },
    );
});

function markAllRead() {
    router.post('/notifications/read-all', {}, { preserveScroll: true });
}

function markRead(item: NotificationItem) {
    router.post(`/notifications/${item.id}/read`, {}, { preserveScroll: true });
}

function remove(item: NotificationItem) {
    router.delete(`/notifications/${item.id}`, { preserveScroll: true });
}

function fullDate(iso: string | null): string {
    return iso
        ? new Date(iso).toLocaleString('fr-FR', {
              dateStyle: 'medium',
              timeStyle: 'short',
          })
        : '';
}
</script>

<template>
    <Head title="Notifications" />

    <div class="mx-auto flex w-full max-w-4xl flex-1 flex-col gap-4 p-4">
        <div class="flex flex-wrap items-center gap-3">
            <div>
                <h1 class="text-xl font-semibold">Notifications</h1>
                <p class="text-sm text-muted-foreground">
                    {{ unread }} non lue(s) ·
                    <Link
                        href="/settings/notifications"
                        class="underline-offset-4 hover:underline"
                        >Préférences</Link
                    >
                </p>
            </div>
            <FormSelect v-model="filter" class="ml-auto w-40">
                <option value="">Toutes</option>
                <option value="unread">Non lues</option>
            </FormSelect>
            <FormSelect v-model="category" class="w-64">
                <option value="">Toutes les catégories</option>
                <option v-for="c in categories" :key="c.value" :value="c.value">
                    {{ c.label }}
                </option>
            </FormSelect>
            <Button
                variant="outline"
                :disabled="unread === 0"
                @click="markAllRead"
            >
                <CheckCheck class="size-4" /> Tout marquer comme lu
            </Button>
        </div>

        <ul
            class="divide-y divide-sidebar-border/50 rounded-xl border border-sidebar-border/70 dark:border-sidebar-border"
        >
            <li
                v-for="item in notifications.data"
                :key="item.id"
                class="group flex items-start gap-3 px-4 py-3"
                :class="{ 'bg-primary/[0.03]': !item.read }"
            >
                <span
                    class="mt-0.5 flex size-9 shrink-0 items-center justify-center rounded-full"
                    :class="levelClasses(item.level)"
                >
                    <component
                        :is="categoryIcon(item.category)"
                        class="size-4"
                    />
                </span>
                <div class="min-w-0 flex-1">
                    <Link
                        :href="`/notifications/${item.id}/open`"
                        class="block text-sm hover:underline"
                        :class="{ 'font-medium': !item.read }"
                    >
                        {{ item.title }}
                    </Link>
                    <p v-if="item.body" class="text-sm text-muted-foreground">
                        {{ item.body }}
                    </p>
                    <p
                        class="text-xs text-muted-foreground"
                        :title="fullDate(item.created_at)"
                    >
                        {{ timeAgo(item.created_at) }}
                        <template v-if="item.actor">
                            · par {{ item.actor }}</template
                        >
                    </p>
                </div>
                <div class="flex shrink-0 items-center gap-1">
                    <Button
                        v-if="!item.read"
                        size="sm"
                        variant="ghost"
                        @click="markRead(item)"
                    >
                        Marquer comme lue
                    </Button>
                    <Button
                        size="icon"
                        variant="ghost"
                        class="size-8 opacity-60 group-hover:opacity-100"
                        aria-label="Supprimer"
                        @click="remove(item)"
                    >
                        <Trash2 class="size-4" />
                    </Button>
                </div>
            </li>
            <li
                v-if="notifications.data.length === 0"
                class="px-4 py-12 text-center text-sm text-muted-foreground"
            >
                Aucune notification.
            </li>
        </ul>

        <div v-if="notifications.links.length > 3" class="flex flex-wrap gap-1">
            <Link
                v-for="link in notifications.links"
                :key="link.label"
                :href="link.url ?? ''"
                class="rounded-md border px-3 py-1 text-sm"
                :class="{
                    'bg-muted font-medium': link.active,
                    'pointer-events-none opacity-50': !link.url,
                }"
                preserve-scroll
                preserve-state
            >
                <span v-html="link.label" />
            </Link>
        </div>
    </div>
</template>
