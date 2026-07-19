const CACHE_NAME = 'chiasm-shell-v1';
const APP_SHELL = [
  '/CHIASM/index.php',
  '/CHIASM/login.php',
  '/CHIASM/patients/index.php',
  '/CHIASM/patients/create.php',
  '/CHIASM/bhw_visits/index.php',
  '/CHIASM/assets/css/chiasm-mobile.css',
  '/CHIASM/assets/js/offline-forms.js',
  '/CHIASM/logo.jpg'
];

self.addEventListener('install', (event) => {
  event.waitUntil(
    caches.open(CACHE_NAME).then((cache) => cache.addAll(APP_SHELL)).then(() => self.skipWaiting())
  );
});

self.addEventListener('activate', (event) => {
  event.waitUntil(
    caches.keys().then((keys) => Promise.all(keys.filter((key) => key !== CACHE_NAME).map((key) => caches.delete(key))))
      .then(() => self.clients.claim())
  );
});

self.addEventListener('fetch', (event) => {
  if (event.request.method !== 'GET') {
    return;
  }

  event.respondWith(
    caches.match(event.request).then((cached) => {
      if (cached) {
        return cached;
      }

      return fetch(event.request).then((networkResponse) => {
        const copy = networkResponse.clone();
        if (networkResponse.ok) {
          caches.open(CACHE_NAME).then((cache) => cache.put(event.request, copy));
        }
        return networkResponse;
      }).catch(() => caches.match('/CHIASM/index.php'));
    })
  );
});
