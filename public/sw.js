// -> public/sw.js
const today = new Date();
const day = String(today.getDate()).padStart(2, '0');
const month = String(today.getMonth() + 1).padStart(2, '0');
const year = today.getFullYear();
const CACHE_NAME = `offline-cache-${year}-${month}-${day}`;

const VITE_MANIFEST = {
  "resources/css/app.css": {
    "file": "assets/app-CLhcFQy1.css",// replace
    "src": "resources/css/app.css",
    "isEntry": true
  },
  "resources/js/app.js": {
    "file": "assets/app-C0BX6fUY.js",// replace
    "name": "app",
    "src": "resources/js/app.js",
    "isEntry": true
  }
};

// parses vite manifest to get CSS and JS assets
function getAssetsFromManifest(manifest) {
  const assets = [];
  for (const key in manifest) {
    if (manifest[key].isEntry) {
      assets.push(`/build/${manifest[key].file}`);
      if (manifest[key].css) {
        manifest[key].css.forEach(cssFile => assets.push(`/build/${cssFile}`));
      }
    }
  }
  return assets;
}

// dynamical assets to be cached
const DYNAMIC_ASSETS_TO_CACHE = getAssetsFromManifest(VITE_MANIFEST);

// define static routes to be cached
const STATIC_ASSETS_TO_CACHE = [
  '/',
  '/favicon.ico',
  '/offline.html',
];

// combine the static and dynamic asset lists
const ASSETS_TO_CACHE = [...STATIC_ASSETS_TO_CACHE, ...DYNAMIC_ASSETS_TO_CACHE];

// Cache assets on install
self.addEventListener('install', event => {
  console.log('Service Worker: Installing and caching assets.');
  event.waitUntil(
    caches.open(CACHE_NAME).then(cache => {
      // add all defined assets to the cache
      return cache.addAll(ASSETS_TO_CACHE).catch(err => {
        console.error('Service Worker: Cache.addAll() failed:', err);
      });
    })
  );
  self.skipWaiting();
});

// Activate event - clean up old caches if needed
self.addEventListener('activate', event => {
  console.log('Service Worker: Activating and cleaning old caches.');
  event.waitUntil(
    caches.keys().then(keys =>
      Promise.all(
        keys.filter(key => key !== CACHE_NAME)
          .map(key => caches.delete(key))
      )
    )
  );
  self.clients.claim();
});

// check if URL is a dynamic route (e.g. /posts/123)
const isDynamic = (url) => /\/(posts|products)\/\d+/.test(url.pathname);

self.addEventListener('fetch', event => {
  const url = new URL(event.request.url);
  const req = event.request;

  // ignore non-GET requests and dev server requests
  if (event.request.method !== 'GET' || (url.protocol !== 'http:' && url.protocol !== 'https:') || url.hostname === 'localhost') {
    return;
  }

  // always route via the main page
  if (event.request.mode === 'navigate') {
    event.respondWith(
      caches.match('/').then(cachedResponse => {
          if (cachedResponse) {
            return cachedResponse;
          }
          return fetch(req)
            .catch(() => caches.match('/offline.html'));
        })
        .catch(() => caches.match('/offline.html'))
    );
    return;
  }

  // Network-first strategy for API calls and pages with dynamic data
  const shouldBeNetworkFirst = url.pathname.startsWith('/api/') || isDynamic(url);
  if (shouldBeNetworkFirst) {
    event.respondWith(
      fetch(req)
        .then(networkResponse => {
          // check if the response is valid before caching
          if (networkResponse && networkResponse.ok && networkResponse.type === 'basic') {
            const responseToCache = networkResponse.clone();
            caches.open(CACHE_NAME).then(cache => {
              cache.put(req, responseToCache);
            });
          }
          return networkResponse;
        })
        .catch(() => caches.match(req))
    );
    return;
  }

  // cache-first for other static assets
  event.respondWith(
    caches.match(req).then(cachedResponse => {
      // return cache
      if (cachedResponse) {
        return cachedResponse;
      }
      // else go to network and cache response
      return fetch(req).then(networkResponse => {
        if (networkResponse && networkResponse.ok && networkResponse.type === 'basic') {
          const responseToCache = networkResponse.clone();
          caches.open(CACHE_NAME).then(cache => {
            cache.put(req, responseToCache);
          });
        }
        return networkResponse;
      });
    })
    .catch(() => {
      return caches.match('/offline.html');
    })
  );
});
