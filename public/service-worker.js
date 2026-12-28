const CACHE_NAME = 'tricore-pos-shell-v2';
const SHELL_FILES = [
  './assets/css/app.css',
  './assets/js/app.js',
  './offline.html',
  './assets/img/logo.svg'
];

self.addEventListener('install', event => {
  event.waitUntil(caches.open(CACHE_NAME).then(cache => cache.addAll(SHELL_FILES)));
  self.skipWaiting();
});

self.addEventListener('activate', event => {
  event.waitUntil(
    caches.keys().then(keys => Promise.all(
      keys.filter(key => key !== CACHE_NAME).map(key => caches.delete(key))
    ))
  );
  self.clients.claim();
});

self.addEventListener('fetch', event => {
  if (event.request.method !== 'GET') return;
  const destination = event.request.destination;
  if (destination === 'document') {
    event.respondWith(fetch(event.request).catch(() => caches.match('./offline.html')));
  }
});
