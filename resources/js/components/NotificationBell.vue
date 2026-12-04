<script setup lang="ts">
import { Link, router, usePage } from '@inertiajs/vue3';
import { Bell, CheckCheck } from '@lucide/vue';
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import {
    categoryIcon,
    levelClasses,
    notificationsRequest,
    timeAgo,
} from '@/lib/notifications';
import type { NotificationItem } from '@/lib/notifications';

// Cloche de l'en-tête : compteur partagé par Inertia à chaque navigation,
// puis rafraîchi toutes les 60 s tant que l'onglet est visible.
const POLL_MS = 60_000;

const page = usePage();
const unread = ref(page.props.auth.unreadNotifications ?? 0);
const items = ref<NotificationItem[]>([]);
const loading = ref(false);
const open = ref(false);
let timer: ReturnType<typeof setInterval> | undefined;

watch(
    () => page.props.auth.unreadNotifications,
    (value) => (unread.value = value ?? 0),
);

const badge = computed(() =>
    unread.value > 99 ? '99+' : String(unread.value),
);

async function load() {
    loading.value = true;

    try {
        const data = await notificationsRequest<{
            unread: number;
            items: NotificationItem[];
        }>('GET', '/notifications/feed');

        if (data) {
            unread.value = data.unread;
            items.value = data.items;
        }
    } catch {
        // Hors ligne : on garde l'état courant.
    } finally {
        loading.value = false;
    }
}

function poll() {
    if (document.visibilityState === 'visible' && navigator.onLine) {
        void load();
    }
}

watch(open, (value) => value && load());

function openItem(item: NotificationItem) {
    router.visit(`/notifications/${item.id}/open`);
}

async function markAllRead() {
    await notificationsRequest('POST', '/notifications/read-all');
    items.value = items.value.map((i) => ({ ...i, read: true }));
    unread.value = 0;
}

onMounted(() => {
    timer = setInterval(poll, POLL_MS);
    document.addEventListener('visibilitychange', poll);
});

onBeforeUnmount(() => {
    clearInterval(timer);
    document.removeEventListener('visibilitychange', poll);
});
</script>

<template>
    <DropdownMenu v-model:open="open">
        <DropdownMenuTrigger
            class="relative inline-flex size-9 items-center justify-center rounded-full outline-none hover:bg-accent focus-visible:ring-2 focus-visible:ring-ring data-[state=open]:bg-accent"
            :aria-label="
                unread > 0
                    ? `Notifications : ${unread} non lue(s)`
                    : 'Notifications'
            "
            data-test="notification-bell"
        >
            <Bell class="size-5" />
            <span
                v-if="unread > 0"
                class="absolute -top-0.5 -right-0.5 flex h-4 min-w-4 items-center justify-center rounded-full bg-destructive px-1 text-[10px] leading-none font-semibold text-white"
            >
                {{ badge }}
            </span>
        </DropdownMenuTrigger>

        <DropdownMenuContent class="w-96 p-0" align="end" :side-offset="6">
            <div class="flex items-center px-3 py-2">
                <p class="text-sm font-semibold">Notifications</p>
                <button
                    v-if="unread > 0"
                    type="button"
                    class="ml-auto inline-flex items-center gap-1 text-xs text-muted-foreground hover:text-foreground"
                    @click.stop="markAllRead"
                >
                    <CheckCheck class="size-3.5" /> Tout marquer comme lu
                </button>
            </div>
            <DropdownMenuSeparator class="m-0" />

            <div class="max-h-96 overflow-y-auto">
                <DropdownMenuItem
                    v-for="item in items"
                    :key="item.id"
                    class="flex cursor-pointer items-start gap-3 rounded-none px-3 py-2.5"
                    :class="{ 'bg-primary/[0.03]': !item.read }"
                    @select="openItem(item)"
                >
                    <span
                        class="mt-0.5 flex size-8 shrink-0 items-center justify-center rounded-full"
                        :class="levelClasses(item.level)"
                    >
                        <component
                            :is="categoryIcon(item.category)"
                            class="size-4"
                        />
                    </span>
                    <span class="min-w-0 flex-1">
                        <span
                            class="block text-sm leading-snug"
                            :class="{ 'font-medium': !item.read }"
                            >{{ item.title }}</span
                        >
                        <span
                            v-if="item.body"
                            class="block truncate text-xs text-muted-foreground"
                            >{{ item.body }}</span
                        >
                        <span class="block text-xs text-muted-foreground">
                            {{ timeAgo(item.created_at) }}
                            <template v-if="item.actor">
                                · {{ item.actor }}</template
                            >
                        </span>
                    </span>
                    <span
                        v-if="!item.read"
                        class="mt-2 size-2 shrink-0 rounded-full bg-primary"
                        aria-label="Non lue"
                    />
                </DropdownMenuItem>

                <p
                    v-if="!loading && items.length === 0"
                    class="px-3 py-8 text-center text-sm text-muted-foreground"
                >
                    Aucune notification pour le moment.
                </p>
                <p
                    v-if="loading && items.length === 0"
                    class="px-3 py-8 text-center text-sm text-muted-foreground"
                >
                    Chargement...
                </p>
            </div>

            <DropdownMenuSeparator class="m-0" />
            <Link
                href="/notifications"
                class="block px-3 py-2 text-center text-sm font-medium hover:bg-accent"
                @click="open = false"
            >
                Voir toutes les notifications
            </Link>
        </DropdownMenuContent>
    </DropdownMenu>
</template>
