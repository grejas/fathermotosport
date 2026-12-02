/* FatherMotoSport · service worker del panel (notificaciones). Sin caché offline. */
self.addEventListener('install', () => self.skipWaiting());
self.addEventListener('activate', (e) => e.waitUntil(self.clients.claim()));

self.addEventListener('push', (event) => {
  let d = {};
  try { d = event.data ? event.data.json() : {}; } catch (_) { d = { body: event.data && event.data.text() }; }

  event.waitUntil(
    self.registration.showNotification(d.title || 'FatherMotoSport', {
      body: d.body || '',
      icon: '/admin-icons/icon-192.png',
      badge: '/admin-icons/badge-96.png',
      tag: d.tag || undefined,
      renotify: !!d.tag,
      data: { url: d.url || '/admin' },
    })
  );
});

self.addEventListener('notificationclick', (event) => {
  event.notification.close();
  const url = new URL((event.notification.data && event.notification.data.url) || '/admin', self.location.origin).href;

  event.waitUntil((async () => {
    const ventanas = await self.clients.matchAll({ type: 'window', includeUncontrolled: true });
    for (const v of ventanas) {
      if (v.url.startsWith(self.location.origin + '/admin') && 'focus' in v) {
        await v.focus();
        if ('navigate' in v) return v.navigate(url);
        return;
      }
    }
    return self.clients.openWindow(url);
  })());
});
