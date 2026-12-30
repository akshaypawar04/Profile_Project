const CACHE = 'classic-events-static-v2';
const OFFLINE = './offline.html';
const STATIC_ASSETS = [
  OFFLINE, './css/identity.css', './images/monogram.svg',
  './fonts/inter-latin-wght-normal.woff2',
  './fonts/cormorant-garamond-latin-wght-normal.woff2'
];

self.addEventListener('install', event => {
  event.waitUntil(caches.open(CACHE).then(cache => cache.addAll(STATIC_ASSETS)));
  self.skipWaiting();
});

self.addEventListener('activate', event => {
  event.waitUntil(Promise.all([caches.delete('classic-events-static-v1'), self.clients.claim()]));
});

// Never cache HTML from a signed-in session, form submissions or payment responses.
self.addEventListener('fetch', event => {
  const request = event.request;
  const url = new URL(request.url);
  if (request.method !== 'GET' || !url.href.startsWith(self.registration.scope)) return;
  if (request.mode === 'navigate') {
    event.respondWith(fetch(request).catch(() => caches.open(CACHE).then(cache => cache.match(OFFLINE))));
  } else if (STATIC_ASSETS.some(file => new URL(file, self.registration.scope).href === url.href)) {
    event.respondWith(fetch(request).catch(() => caches.open(CACHE).then(cache => cache.match(request))));
  }
});
