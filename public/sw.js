/*
 * Service worker Falta Event OS — phase 7 (CDC §15).
 *
 * Écrit à la main (Cache API) plutôt qu'avec Workbox : la chaîne de build
 * (vite-plus / Vite 8) n'est pas couverte par vite-plugin-pwa, et le besoin
 * est simple. Règles de cache :
 *   - /build/*, /icons/*, polices : cache-first (fichiers versionnés, publics) ;
 *   - navigations : réseau uniquement, repli sur /offline.html hors ligne ;
 *   - tout le reste (pages Inertia, JSON, finance, données perso) : JAMAIS
 *     mis en cache par le service worker.
 * Les données hors ligne autorisées vivent dans le stockage local de
 * l'utilisateur connecté (voir resources/js/lib/pwa), pas dans ce cache.
 */
const VERSION = 'v1';
const SHELL_CACHE = `falta-shell-${VERSION}`;
const ASSET_CACHE = `falta-assets-${VERSION}`;
const ASSET_CACHE_MAX = 200;
const SHELL = ['/offline.html', '/manifest.json', '/icons/icon-192.png', '/icons/icon-512.png', '/favicon.svg'];

self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(SHELL_CACHE).then((cache) => cache.addAll(SHELL)).then(() => self.skipWaiting()),
    );
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches
            .keys()
            .then((keys) =>
                Promise.all(
                    keys
                        .filter((key) => key.startsWith('falta-') && key !== SHELL_CACHE && key !== ASSET_CACHE)
                        .map((key) => caches.delete(key)),
                ),
            )
            .then(() => self.clients.claim()),
    );
});

function isStaticAsset(url) {
    return (
        url.origin === self.location.origin &&
        (url.pathname.startsWith('/build/') || url.pathname.startsWith('/icons/') || /\.(woff2?|ttf)$/.test(url.pathname))
    );
}

async function trimCache(name, max) {
    const cache = await caches.open(name);
    const keys = await cache.keys();
    for (let i = 0; i < keys.length - max; i++) {
        await cache.delete(keys[i]);
    }
}

async function cacheFirst(request) {
    const cached = await caches.match(request);
    if (cached) {
        return cached;
    }
    const response = await fetch(request);
    if (response.ok && response.type === 'basic') {
        const cache = await caches.open(ASSET_CACHE);
        await cache.put(request, response.clone());
        trimCache(ASSET_CACHE, ASSET_CACHE_MAX);
    }
    return response;
}

self.addEventListener('fetch', (event) => {
    const request = event.request;
    if (request.method !== 'GET') {
        return;
    }

    const url = new URL(request.url);

    if (request.mode === 'navigate') {
        event.respondWith(
            fetch(request).catch(async () => (await caches.match('/offline.html')) || Response.error()),
        );
        return;
    }

    if (isStaticAsset(url)) {
        event.respondWith(cacheFirst(request));
    }
    // Sinon : comportement réseau par défaut, aucune mise en cache.
});

/* ---------------------------- Notifications push --------------------------- */

self.addEventListener('push', (event) => {
    let payload = {};
    try {
        payload = event.data ? event.data.json() : {};
    } catch {
        payload = { body: event.data ? event.data.text() : '' };
    }

    const title = payload.title || 'Falta Event OS';
    event.waitUntil(
        self.registration.showNotification(title, {
            body: payload.body || '',
            icon: payload.icon || '/icons/icon-192.png',
            badge: payload.badge || '/icons/icon-192.png',
            data: payload.data || {},
            tag: payload.tag,
        }),
    );
});

self.addEventListener('notificationclick', (event) => {
    event.notification.close();
    const target = new URL((event.notification.data && event.notification.data.url) || '/dashboard', self.location.origin);

    // N'ouvrir que des URL de l'application (pas de redirection externe).
    if (target.origin !== self.location.origin) {
        return;
    }

    event.waitUntil(
        self.clients.matchAll({ type: 'window', includeUncontrolled: true }).then((windows) => {
            for (const client of windows) {
                if ('focus' in client) {
                    client.navigate(target.href);
                    return client.focus();
                }
            }
            return self.clients.openWindow(target.href);
        }),
    );
});
