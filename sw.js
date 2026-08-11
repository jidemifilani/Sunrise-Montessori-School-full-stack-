// Minimal, conservative service worker: speeds up static assets and provides an
// offline fallback page. Deliberately never caches HTML pages themselves (they're
// dynamic and often session/role-specific), and skips /admin/, /portal/ and auth
// routes entirely so authenticated content is never touched by the cache.
const CACHE_NAME = 'sms-static-v1';
const STATIC_ASSETS = ['/assets/css/style.css', '/assets/css/fonts.css', '/assets/js/main.js', '/offline.html'];
const EXCLUDED_PREFIXES = ['/admin/', '/portal/', '/login.php', '/logout.php', '/payment/', '/2fa-', '/change-password.php'];

self.addEventListener('install', event => {
  event.waitUntil(caches.open(CACHE_NAME).then(cache => cache.addAll(STATIC_ASSETS)));
  self.skipWaiting();
});

self.addEventListener('activate', event => {
  event.waitUntil(
    caches.keys().then(keys => Promise.all(keys.filter(k => k !== CACHE_NAME).map(k => caches.delete(k))))
  );
  self.clients.claim();
});

self.addEventListener('fetch', event => {
  const req = event.request;
  if (req.method !== 'GET') return;

  const url = new URL(req.url);
  if (url.origin !== self.location.origin) return;
  if (EXCLUDED_PREFIXES.some(p => url.pathname.startsWith(p))) return;

  if (req.mode === 'navigate') {
    event.respondWith(
      fetch(req).catch(() => caches.match('/offline.html'))
    );
    return;
  }

  if (url.pathname.startsWith('/assets/')) {
    event.respondWith(
      caches.match(req).then(cached => cached || fetch(req).then(res => {
        const clone = res.clone();
        caches.open(CACHE_NAME).then(cache => cache.put(req, clone));
        return res;
      }))
    );
  }
});
