const today = new Date();
const day = String(today.getDate()).padStart(2, '0');
const month = String(today.getMonth() + 1).padStart(2, '0');
const year = today.getFullYear();
const CACHE_NAME = `offline-cache-${year}-${month}-${day}`;

const URLS_TO_CACHE = [
    '/',
    '/products',
    '/products/create',
    '/offline',
    'https://unpkg.com/htmx.org@1.9.5',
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
            .then(() => self.skipWaiting())
    );
});

// Activate event - delete old caches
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
        }).then(() => self.clients.claim())
    );
});

// --- IndexedDB helper functions ---
function openDB() {
    return new Promise((resolve, reject) => {
        const request = indexedDB.open('offline-forms', 1);
        request.onupgradeneeded = event => {
            const db = event.target.result;
            if (!db.objectStoreNames.contains('forms')) {
                db.createObjectStore('forms', { keyPath: 'id', autoIncrement: true });
            }
        };
        request.onsuccess = () => resolve(request.result);
        request.onerror = () => reject(request.error);
    });
}

function saveForm(data) {
    return openDB().then(db => {
        return new Promise((resolve, reject) => {
            const tx = db.transaction('forms', 'readwrite');
            tx.objectStore('forms').add(data);
            tx.oncomplete = resolve;
            tx.onerror = () => reject(tx.error);
        });
    });
}

function getAllForms() {
    return openDB().then(db => {
        return new Promise((resolve, reject) => {
            const tx = db.transaction('forms', 'readonly');
            const store = tx.objectStore('forms');
            const request = store.getAll();
            request.onsuccess = () => resolve(request.result);
            request.onerror = () => reject(request.error);
        });
    });
}

function deleteForm(id) {
    return openDB().then(db => {
        return new Promise((resolve, reject) => {
            const tx = db.transaction('forms', 'readwrite');
            tx.objectStore('forms').delete(id);
            tx.oncomplete = resolve;
            tx.onerror = () => reject(tx.error);
        });
    });
}

// Helper: check if URL is a dynamic route (e.g. /posts/123)
const isDynamic = (url) => /\/(posts|products)\/\d+/.test(url.pathname);

// Fetch event
self.addEventListener('fetch', event => {
    const req = event.request;

    // Handle HTMX POST requests when offline
    if (req.method === 'POST' && req.headers.get('hx-request') && !navigator.onLine) {
        event.respondWith((async () => {
            const formData = await req.clone().formData();
            const dataObj = {};
            formData.forEach((value, key) => dataObj[key] = value);

            await saveForm({ url: req.url, data: dataObj });

            // Send a message to the client to update the pending forms list AND reload the page.
            self.clients.matchAll().then(clients => {
                // This updates the pending forms list
                clients.forEach(client => client.postMessage({ action: 'formAdded', form: { url: req.url, data: dataObj } }));
                // This clears the form fields
                clients.forEach(client => client.postMessage({ action: 'formSavedOffline' }));
            });

            // Send a message to the client to indicate a successful offline save.
            self.clients.matchAll().then(clients => {
                clients.forEach(client => client.postMessage({ action: 'formSavedOffline' }));
            });

            return new Response(
                JSON.stringify({ message: 'Saved offline' }),
                { headers: { 'Content-Type': 'application/json' } }
            );
        })());
        return;
    }

    // Handle GET requests
    if (req.method !== 'GET') return;

    const requestUrl = new URL(req.url);

    // Cache-first for CDN
    if (requestUrl.origin.includes('cdn.jsdelivr.net') || requestUrl.origin.includes('unpkg.com')) {
        event.respondWith(
            caches.match(req).then(cached => {
                return cached || fetch(req).then(response => {
                    return caches.open(CACHE_NAME).then(cache => {
                        cache.put(req, response.clone());
                        return response;
                    });
                });
            })
        );
        return;
    }

    // Network-first for dynamic
    if (isDynamic(requestUrl)) {
        event.respondWith(
            fetch(req)
                .then(response => {
                    return caches.open(CACHE_NAME).then(cache => {
                        cache.put(req, response.clone());
                        return response;
                    });
                })
                .catch(() => caches.match(req).then(res => res || caches.match('/offline')))
        );
        return;
    }

    // Default: network, then cache, then offline
    event.respondWith(
        fetch(req)
            .catch(() => caches.match(req).then(res => res || caches.match('/offline')))
    );
});

// New function to send stored forms and update client
async function sendStoredForms() {
    const forms = await getAllForms();
    for (const form of forms) {
        try {
            const response = await fetch(form.url, {
                method: 'POST',
                headers: { 'HX-Request': 'true' },
                body: new URLSearchParams(form.data)
            });

            if (response.ok) {
                // If successful, delete from IndexedDB and notify the client
                await deleteForm(form.id);
                self.clients.matchAll().then(clients => {
                    clients.forEach(client => client.postMessage({ action: 'formSentSuccess', id: form.id }));
                });
            } else {
                // If failed, notify the client without deleting
                self.clients.matchAll().then(clients => {
                    clients.forEach(client => client.postMessage({ action: 'formSentFailed', id: form.id }));
                });
            }
        } catch (error) {
            // Handle network errors and notify the client
            self.clients.matchAll().then(clients => {
                clients.forEach(client => client.postMessage({ action: 'formSentFailed', id: form.id }));
            });
        }
    }
    // Notify the client that all forms have been processed
    self.clients.matchAll().then(clients => {
        clients.forEach(client => client.postMessage({ action: 'allFormsProcessed' }));
    });
}

// Listen for messages from the page
self.addEventListener('message', event => {
    if (event.data && event.data.action === 'sendPendingForms') {
        event.waitUntil(sendStoredForms());
    } else if (event.data && event.data.action === 'getPendingForms') {
        getAllForms().then(forms => {
            self.clients.matchAll().then(clients => {
                clients.forEach(client => client.postMessage({ action: 'pendingFormsList', forms: forms }));
            });
        });
    } else if (event.data && event.data.action === 'deleteForm') {
        event.waitUntil(
            deleteForm(event.data.id).then(() => {
                self.clients.matchAll().then(clients => {
                    clients.forEach(client => client.postMessage({ action: 'formDeleted', id: event.data.id }));
                });
            })
        );
    }
});
