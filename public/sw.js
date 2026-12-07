/* Healthberry Track service worker: app-shell caching + offline fallback */
const VERSION = 'hb-v6';
const PAGES = 'hb-pages-v1'; // field app pages, kept so the app opens offline
const SHELL = [
  '/offline.html',
  '/assets/css/theme.css',
  '/assets/css/brand.css',
  '/assets/css/app.css',
  '/assets/icons/icon-192.png',
  '/assets/images/healthberry-logo.svg',
  // scripts and the map, so every field screen works offline even before it was first opened
  '/assets/vendor/sweetalert2/sweetalert2.all.min.js',
  '/assets/js/hb-ajax.js',
  '/assets/js/hb-field.js',
  '/assets/js/hb-photo.js',
  '/assets/js/hb-select.js',
  '/assets/js/hb-map.js',
  '/assets/vendor/leaflet/leaflet.js',
  '/assets/vendor/leaflet/leaflet.css',
  '/assets/vendor/leaflet/images/marker-icon.png',
  '/assets/vendor/leaflet/images/marker-icon-2x.png',
  '/assets/vendor/leaflet/images/marker-shadow.png'
];

self.addEventListener('install', (e) => {
  e.waitUntil(caches.open(VERSION).then((c) => c.addAll(SHELL)).then(() => self.skipWaiting()));
});

self.addEventListener('activate', (e) => {
  e.waitUntil(
    caches.keys().then((keys) => Promise.all(keys.filter((k) => k !== VERSION && k !== PAGES).map((k) => caches.delete(k))))
      .then(() => self.clients.claim())
  );
});

self.addEventListener('fetch', (e) => {
  const req = e.request;
  if (req.method !== 'GET') return;
  const url = new URL(req.url);
  if (url.origin !== location.origin) return;

  // Scripts and styles: network-first so updates are picked up, cache only as offline fallback
  if (/\.(js|css)$/.test(url.pathname)) {
    e.respondWith(fetch(req).then((res) => {
      if (res.ok) { const copy = res.clone(); caches.open(VERSION).then((c) => c.put(req, copy)); }
      return res;
    }).catch(() => caches.match(req).then((hit) => hit || caches.match(req, { ignoreSearch: true }))));
    return;
  }

  // Other static assets: cache-first
  if (url.pathname.startsWith('/assets/')) {
    e.respondWith(
      caches.match(req).then((hit) => hit || fetch(req).then((res) => {
        const copy = res.clone();
        caches.open(VERSION).then((c) => c.put(req, copy));
        return res;
      }))
    );
    return;
  }

  // Field app pages: network-first, but keep the last good copy so the app still opens without internet
  const isField = url.pathname === '/field' || url.pathname.startsWith('/field/');
  if (isField && url.pathname.indexOf('/field/sync/') !== 0 && (req.mode === 'navigate' || req.headers.get('X-HB-Page'))) {
    e.respondWith(fetch(req).then((res) => {
      if (res.ok && !res.redirected) { const copy = res.clone(); caches.open(PAGES).then((c) => c.put(req.url, copy)); }
      return res;
    }).catch(() => caches.open(PAGES).then((c) => c.match(req.url).then((hit) => hit || c.match(req.url, { ignoreSearch: true }))).then((hit) => hit || caches.match('/offline.html'))));
    return;
  }

  // Other pages: network-first, offline fallback
  if (req.mode === 'navigate') {
    e.respondWith(fetch(req).catch(() => caches.match('/offline.html')));
  }
});
