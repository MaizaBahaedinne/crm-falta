/**
 * Données hors ligne et file de synchronisation différée (CDC §15).
 *
 * Stockage : localStorage du navigateur de l'utilisateur connecté.
 * - L'instantané (données consultables) est effacé dès qu'aucun utilisateur
 *   n'est connecté (déconnexion ou session expirée).
 * - La file d'opérations survit à l'expiration de session (un travail hors
 *   ligne de plusieurs heures ne doit pas être perdu) : elle est rattachée à
 *   son propriétaire, rejouée à sa reconnexion, et détruite si un autre
 *   utilisateur se connecte sur l'appareil.
 * Le format est partagé avec public/offline.html (page de repli servie par
 * le service worker) : toute évolution doit y être répercutée (clés
 * STORAGE_* et forme des opérations).
 */
import { ref } from 'vue';

export const STORAGE_SNAPSHOT = 'falta:pwa:snapshot';
export const STORAGE_QUEUE = 'falta:pwa:queue';
export const STORAGE_QUEUE_OWNER = 'falta:pwa:queue-owner';

export interface OfflineItem {
    id: number;
    label: string;
    is_done: boolean;
    version: string | null;
}

export interface OfflineChecklist {
    id: number;
    name: string;
    items: OfflineItem[];
}

export interface OfflineEvent {
    id: number;
    reference: string;
    title: string;
    status: string;
    status_label: string;
    starts_at: string | null;
    ends_at: string | null;
    venue: string | null;
    address: string | null;
    city: string | null;
    can_update: boolean;
    checklists: OfflineChecklist[];
}

export interface OfflineSnapshot {
    generated_at: string;
    user_id: number;
    tenant_id: number;
    events: OfflineEvent[];
}

export interface QueuedOperation {
    id: string;
    type: 'checklist_item.set';
    item_id: number;
    is_done: boolean;
    /** Version serveur de l'élément vue au moment de la modification. */
    base_version: string | null;
    /** État d'origine : permet d'annuler l'opération si on revient en arrière. */
    original_is_done: boolean;
    label: string;
    queued_at: string;
}

export type SyncStatus = 'applied' | 'conflict' | 'not_found' | 'forbidden';

export interface SyncResult {
    id: string;
    status: SyncStatus;
    item: { id: number; is_done: boolean; version: string | null } | null;
}

/** Nombre d'opérations en attente : réactif pour l'indicateur de connexion. */
export const pendingCount = ref(readQueue().length);

function readJson<T>(key: string, fallback: T): T {
    try {
        const raw = localStorage.getItem(key);

        return raw ? (JSON.parse(raw) as T) : fallback;
    } catch {
        return fallback;
    }
}

export function readSnapshot(): OfflineSnapshot | null {
    return readJson<OfflineSnapshot | null>(STORAGE_SNAPSHOT, null);
}

export function writeSnapshot(snapshot: OfflineSnapshot): void {
    localStorage.setItem(STORAGE_SNAPSHOT, JSON.stringify(snapshot));
}

export function readQueue(): QueuedOperation[] {
    if (typeof localStorage === 'undefined') {
        return [];
    }

    return readJson<QueuedOperation[]>(STORAGE_QUEUE, []);
}

export function writeQueue(queue: QueuedOperation[]): void {
    localStorage.setItem(STORAGE_QUEUE, JSON.stringify(queue));
    pendingCount.value = queue.length;
}

/** Efface l'instantané consultable (déconnexion, session expirée). */
export function clearSnapshot(): void {
    localStorage.removeItem(STORAGE_SNAPSHOT);
}

/** Identifiant de l'utilisateur propriétaire de la file, s'il y en a une. */
export function queueOwner(): number | null {
    const raw = localStorage.getItem(STORAGE_QUEUE_OWNER);

    return raw === null ? null : Number(raw);
}

/** Détruit la file (autre utilisateur connecté sur l'appareil). */
export function discardQueue(): void {
    localStorage.removeItem(STORAGE_QUEUE);
    localStorage.removeItem(STORAGE_QUEUE_OWNER);
    pendingCount.value = 0;
}

function uuid(): string {
    return typeof crypto.randomUUID === 'function'
        ? crypto.randomUUID()
        : `${Date.now()}-${Math.random().toString(16).slice(2)}`;
}

/**
 * Met en file le nouvel état d'un élément de checklist. Une seule opération
 * par élément : la version de base d'origine est conservée, et l'opération
 * disparaît si l'utilisateur revient à l'état initial.
 */
export function enqueueChecklistItem(
    item: {
        id: number;
        label: string;
        is_done: boolean;
        version: string | null;
    },
    isDone: boolean,
    ownerId: number,
): void {
    localStorage.setItem(STORAGE_QUEUE_OWNER, String(ownerId));

    const queue = readQueue();
    const existing = queue.find((op) => op.item_id === item.id);

    if (existing) {
        if (existing.original_is_done === isDone) {
            writeQueue(queue.filter((op) => op !== existing));
        } else {
            existing.is_done = isDone;
            existing.queued_at = new Date().toISOString();
            writeQueue(queue);
        }
    } else {
        queue.push({
            id: uuid(),
            type: 'checklist_item.set',
            item_id: item.id,
            is_done: isDone,
            base_version: item.version,
            original_is_done: item.is_done,
            label: item.label,
            queued_at: new Date().toISOString(),
        });
        writeQueue(queue);
    }

    // Reflète la modification dans l'instantané (consultation hors ligne).
    const snapshot = readSnapshot();

    if (snapshot) {
        for (const event of snapshot.events) {
            for (const checklist of event.checklists) {
                const target = checklist.items.find((i) => i.id === item.id);

                if (target) {
                    target.is_done = isDone;
                }
            }
        }

        writeSnapshot(snapshot);
    }
}

function xsrfToken(): string {
    const match = document.cookie.match(/(?:^|; )XSRF-TOKEN=([^;]*)/);

    return match ? decodeURIComponent(match[1]) : '';
}

export async function jsonRequest(
    method: string,
    url: string,
    body?: unknown,
): Promise<Response> {
    return fetch(url, {
        method,
        credentials: 'same-origin',
        headers: {
            Accept: 'application/json',
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-XSRF-TOKEN': xsrfToken(),
        },
        body: body === undefined ? undefined : JSON.stringify(body),
    });
}

/** Rafraîchit l'instantané hors ligne depuis le serveur. */
export async function refreshSnapshot(): Promise<void> {
    const response = await jsonRequest('GET', '/pwa/offline-data');

    if (response.status === 403) {
        localStorage.removeItem(STORAGE_SNAPSHOT);

        return;
    }

    if (!response.ok) {
        return;
    }

    const snapshot = (await response.json()) as OfflineSnapshot;

    // Réapplique les opérations encore en attente sur l'état serveur.
    const pending = new Map(readQueue().map((op) => [op.item_id, op.is_done]));

    for (const event of snapshot.events) {
        for (const checklist of event.checklists) {
            for (const item of checklist.items) {
                const desired = pending.get(item.id);

                if (desired !== undefined) {
                    item.is_done = desired;
                }
            }
        }
    }

    writeSnapshot(snapshot);
}

/**
 * Envoie la file au serveur. Les opérations traitées (appliquées, en
 * conflit ou rejetées) sortent de la file ; en cas d'échec réseau ou de
 * session expirée, la file est conservée pour une prochaine tentative.
 */
export async function flushQueue(): Promise<SyncResult[] | null> {
    const queue = readQueue();

    if (queue.length === 0) {
        return [];
    }

    let response: Response;

    try {
        response = await jsonRequest('POST', '/pwa/sync', {
            operations: queue.map(
                ({ id, type, item_id, is_done, base_version }) => ({
                    id,
                    type,
                    item_id,
                    is_done,
                    base_version,
                }),
            ),
        });
    } catch {
        return null;
    }

    if (!response.ok) {
        return null;
    }

    const { results } = (await response.json()) as { results: SyncResult[] };
    const handled = new Set(results.map((r) => r.id));

    // Conserve les opérations ajoutées pendant l'envoi.
    writeQueue(readQueue().filter((op) => !handled.has(op.id)));

    return results;
}
