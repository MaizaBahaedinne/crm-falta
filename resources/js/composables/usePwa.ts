/**
 * État PWA partagé (CDC §15) : connexion, synchronisation différée,
 * installation et notifications push. Singleton de module.
 */
import { router } from '@inertiajs/vue3';
import type { Page } from '@inertiajs/core';
import { ref } from 'vue';
import { toast } from 'vue-sonner';
import {
    clearOfflineData,
    flushQueue,
    jsonRequest,
    pendingCount,
    readQueue,
    readSnapshot,
    refreshSnapshot,
} from '@/lib/pwa/offlineStore';

interface BeforeInstallPromptEvent extends Event {
    prompt: () => Promise<void>;
    userChoice: Promise<{ outcome: 'accepted' | 'dismissed' }>;
}

const SNAPSHOT_MAX_AGE_MS = 5 * 60 * 1000;

const isOnline = ref(
    typeof navigator === 'undefined' ? true : navigator.onLine,
);
const syncing = ref(false);
const lastSnapshotAt = ref<string | null>(null);
const installPrompt = ref<BeforeInstallPromptEvent | null>(null);
const isStandalone = ref(false);
const pushSubscribed = ref(false);

let currentUserId: number | null = null;
let currentTenantId: number | null = null;
let lastRefresh = 0;

const pushSupported = (): boolean =>
    typeof window !== 'undefined' &&
    'serviceWorker' in navigator &&
    'PushManager' in window &&
    'Notification' in window;

async function refreshIfStale(force = false): Promise<void> {
    if (!isOnline.value || currentUserId === null || currentTenantId === null) {
        return;
    }

    const snapshot = readSnapshot();
    const mismatch =
        snapshot !== null &&
        (snapshot.user_id !== currentUserId ||
            snapshot.tenant_id !== currentTenantId);

    if (!force && !mismatch && Date.now() - lastRefresh < SNAPSHOT_MAX_AGE_MS) {
        return;
    }

    lastRefresh = Date.now();

    try {
        await refreshSnapshot();
        lastSnapshotAt.value = readSnapshot()?.generated_at ?? null;
    } catch {
        // Réseau instable : on garde l'instantané précédent.
    }
}

/** Synchronise la file d'attente puis rafraîchit les données. */
async function syncNow(): Promise<void> {
    if (syncing.value || !isOnline.value || currentUserId === null) {
        return;
    }

    syncing.value = true;

    try {
        const labels = new Map(readQueue().map((op) => [op.id, op.label]));
        const results = await flushQueue();

        if (results === null) {
            return;
        }

        const applied = results.filter((r) => r.status === 'applied').length;
        const rejected = results.filter((r) => r.status !== 'applied');

        if (applied > 0) {
            toast.success(
                `${applied} modification(s) hors ligne synchronisée(s).`,
            );
        }

        for (const r of rejected) {
            const label = labels.get(r.id) ?? 'élément';
            const reason =
                r.status === 'conflict'
                    ? 'modifié entre-temps par un autre utilisateur, la version serveur est conservée'
                    : r.status === 'forbidden'
                      ? 'droits insuffisants'
                      : 'élément supprimé';

            toast.warning(`« ${label} » non synchronisé : ${reason}.`);
        }

        if (results.length > 0) {
            router.reload();
        }

        await refreshIfStale(true);
    } finally {
        syncing.value = false;
    }
}

function onPage(page: Page): void {
    const auth = page.props.auth as
        | {
              user: { id: number } | null;
              currentTenantId: number | null;
              hasTenant: boolean;
          }
        | undefined;
    const userId = auth?.user?.id ?? null;

    // Déconnexion ou changement d'utilisateur : rien ne doit subsister.
    if (
        userId === null ||
        (currentUserId !== null && userId !== currentUserId)
    ) {
        clearOfflineData();
        lastSnapshotAt.value = null;
    }

    currentUserId = userId;
    currentTenantId = auth?.hasTenant ? (auth.currentTenantId ?? null) : null;

    if (userId === null) {
        return;
    }

    if (pendingCount.value > 0) {
        void syncNow();
    } else {
        void refreshIfStale();
    }
}

async function currentPushSubscription(): Promise<PushSubscription | null> {
    if (!pushSupported()) {
        return null;
    }

    const registration = await navigator.serviceWorker.getRegistration();

    return (await registration?.pushManager.getSubscription()) ?? null;
}

function urlBase64ToUint8Array(base64: string): Uint8Array<ArrayBuffer> {
    const padding = '='.repeat((4 - (base64.length % 4)) % 4);
    const raw = atob((base64 + padding).replace(/-/g, '+').replace(/_/g, '/'));
    const output = new Uint8Array(new ArrayBuffer(raw.length));

    for (let i = 0; i < raw.length; i++) {
        output[i] = raw.charCodeAt(i);
    }

    return output;
}

async function enablePush(vapidPublicKey: string): Promise<boolean> {
    if (!pushSupported()) {
        return false;
    }

    const permission = await Notification.requestPermission();

    if (permission !== 'granted') {
        toast.error('Notifications refusées par le navigateur.');

        return false;
    }

    const registration = await navigator.serviceWorker.ready;
    const subscription =
        (await registration.pushManager.getSubscription()) ??
        (await registration.pushManager.subscribe({
            userVisibleOnly: true,
            applicationServerKey: urlBase64ToUint8Array(vapidPublicKey),
        }));

    const json = subscription.toJSON();
    const response = await jsonRequest('POST', '/pwa/push-subscriptions', {
        endpoint: json.endpoint,
        keys: json.keys,
        content_encoding: (
            PushManager.supportedContentEncodings ?? ['aes128gcm']
        )[0],
    });

    pushSubscribed.value = response.ok;

    return response.ok;
}

async function disablePush(): Promise<void> {
    const subscription = await currentPushSubscription();

    if (subscription) {
        await jsonRequest('DELETE', '/pwa/push-subscriptions', {
            endpoint: subscription.endpoint,
        });
        await subscription.unsubscribe();
    }

    pushSubscribed.value = false;
}

async function install(): Promise<void> {
    const prompt = installPrompt.value;

    if (!prompt) {
        return;
    }

    await prompt.prompt();
    await prompt.userChoice;
    installPrompt.value = null;
}

/** À appeler une fois au démarrage de l'application. */
export function initPwa(): void {
    if (typeof window === 'undefined') {
        return;
    }

    isStandalone.value = window.matchMedia(
        '(display-mode: standalone)',
    ).matches;

    if ('serviceWorker' in navigator && import.meta.env.PROD) {
        void navigator.serviceWorker
            .register('/sw.js', { scope: '/' })
            .then(async () => {
                pushSubscribed.value =
                    (await currentPushSubscription()) !== null;
            });
    }

    window.addEventListener('beforeinstallprompt', (event) => {
        event.preventDefault();
        installPrompt.value = event as BeforeInstallPromptEvent;
    });

    window.addEventListener('appinstalled', () => {
        installPrompt.value = null;
        isStandalone.value = true;
    });

    window.addEventListener('online', () => {
        isOnline.value = true;
        void syncNow();
    });

    window.addEventListener('offline', () => {
        isOnline.value = false;
    });

    lastSnapshotAt.value = readSnapshot()?.generated_at ?? null;

    router.on('navigate', (event) => onPage(event.detail.page));
}

export function usePwa() {
    return {
        isOnline,
        syncing,
        pendingCount,
        lastSnapshotAt,
        installPrompt,
        isStandalone,
        pushSubscribed,
        pushSupported,
        syncNow,
        refreshNow: () => refreshIfStale(true),
        enablePush,
        disablePush,
        install,
    };
}
