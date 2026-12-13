/* Service worker dell'app admin: riceve le push e mostra la notifica con vibrazione forte e insistente. */
self.addEventListener('install', () => self.skipWaiting());
self.addEventListener('activate', (e) => e.waitUntil(self.clients.claim()));

self.addEventListener('push', (event) => {
  event.waitUntil((async () => {
    let data = { title: '🔔 Nuova prenotazione!', body: 'Apri l’app per i dettagli.', url: './bookings.php?status=pending' };
    try {
      const r = await fetch('./api.php?a=latest', { credentials: 'include', cache: 'no-store' });
      if (r.ok) data = await r.json();
    } catch (e) {}
    // avvisa le pagine admin aperte: parte la sirena
    const wins = await self.clients.matchAll({ type: 'window', includeUncontrolled: true });
    wins.forEach((c) => c.postMessage({ type: 'new-booking', data }));
    await self.registration.showNotification(data.title, {
      body: data.body,
      icon: '../assets/icons/admin-192.png',
      badge: '../assets/icons/badge-96.png',
      tag: 'booking-' + Date.now(),
      renotify: true,
      requireInteraction: true,
      silent: false,
      vibrate: [600, 200, 600, 200, 600, 200, 1200, 300, 600, 200, 600],
      data: { url: data.url },
      actions: [{ action: 'open', title: 'Apri e conferma' }],
    });
  })());
});

self.addEventListener('notificationclick', (event) => {
  event.notification.close();
  const url = (event.notification.data && event.notification.data.url) || './';
  event.waitUntil((async () => {
    const wins = await self.clients.matchAll({ type: 'window', includeUncontrolled: true });
    for (const c of wins) { if ('focus' in c) { await c.navigate(url).catch(() => {}); return c.focus(); } }
    return self.clients.openWindow(url);
  })());
});
