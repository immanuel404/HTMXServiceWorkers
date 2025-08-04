const today = new Date();
const day = String(today.getDate()).padStart(2, '0');
const month = String(today.getMonth() + 1).padStart(2, '0');
const year = today.getFullYear();
const CACHE_NAME = `offline-cache-${year}-${month}-${day}`; // use current date as part of cache name so when date changes it deletes and saves new cache

const URLS_TO_CACHE = [
    '/',
    '/products',
    '/offline',
    'https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/css/bootstrap.min.css',
    'https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js',
];

// Install event - cache assets
self.addEventListener('install', event => {
  console.log('[Service Worker] Installing...');
    event.waitUntil(
    caches.open(CACHE_NAME)
      .then(cache => {
        console.log('[Service Worker] Caching pre-defined assets');
        return cache.addAll(URLS_TO_CACHE);
      })
      .then(() => self.skipWaiting()) // Activates the new service worker immediately.
  );
});

// The 'activate' event is fired when the service worker is activated.
self.addEventListener('activate', event => {
  console.log('[Service Worker] Activating...');
  event.waitUntil(
    caches.keys().then(cacheNames => {
      return Promise.all(
        cacheNames.map(cacheName => {
          if (cacheName !== CACHE_NAME) {
            console.log('[Service Worker] Deleting old cache:', cacheName);
            return caches.delete(cacheName);
          }
        })
      );
    })
  );
});

// Helper: check if URL is a dynamic route (e.g. /posts/123)
const isDynamic = (url) => /\/(posts|products)\/\d+/.test(url.pathname);

// Fetch event: dynamic runtime caching
self.addEventListener('fetch', event => {
    const requestUrl = new URL(event.request.url);

    // Handle CDN requests (cache-first)
    if (requestUrl.origin.includes('cdn.jsdelivr.net')) {
        event.respondWith(
            caches.match(event.request).then(cached => {
                return cached || fetch(event.request).then(response => {
                    return caches.open(CACHE_NAME).then(cache => {
                        cache.put(event.request, response.clone());
                        return response;
                    });
                });
            })
        );
        return;
    }

    // Handle dynamic routes (network-first)
    if (isDynamic(requestUrl)) {
        event.respondWith(
            fetch(event.request)
                .then(response => {
                    return caches.open(CACHE_NAME).then(cache => {
                        cache.put(event.request, response.clone());
                        return response;
                    });
                })
                .catch(() => {
                    return caches.match(event.request)
                        .then(response => response || caches.match('/offline'));
                })
        );
        return;
    }

    // Default: try network, fallback to cache, then offline
    event.respondWith(
        fetch(event.request)
            .catch(() => caches.match(event.request)
                .then(response => response || caches.match('/offline'))
            )
    );
});
