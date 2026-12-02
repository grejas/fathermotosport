/* FatherMotoSport · panel instalable + notificaciones push. */
(function () {
  const meta = (n) => document.querySelector('meta[name="' + n + '"]')?.content || '';
  const b64aBytes = (s) => {
    const p = '='.repeat((4 - (s.length % 4)) % 4);
    const raw = atob((s + p).replace(/-/g, '+').replace(/_/g, '/'));
    return Uint8Array.from(raw, (c) => c.charCodeAt(0));
  };

  let registro = null;
  const listo = ('serviceWorker' in navigator)
    ? navigator.serviceWorker.register('/admin-sw.js', { scope: '/admin' }).then((r) => (registro = r)).catch(() => null)
    : Promise.resolve(null);

  const error = (m) => Object.assign(new Error(m), { fms: true });

  async function post(url, datos) {
    const r = await fetch(url, {
      method: 'POST',
      credentials: 'same-origin',
      headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': meta('csrf-token') },
      body: JSON.stringify(datos || {}),
    });
    if (!r.ok) throw error(r.status === 419 ? 'La sesión venció: recarga la página.' : 'El servidor respondió ' + r.status + '.');
    return r.json();
  }

  window.fmsPush = {
    esIOS: () => /iPad|iPhone|iPod/.test(navigator.userAgent) || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1),
    instalada: () => window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true,
    soportado: () => 'serviceWorker' in navigator && 'PushManager' in window && 'Notification' in window,

    async suscripcion() {
      const r = await listo;
      return r ? r.pushManager.getSubscription() : null;
    },

    async activar() {
      const permiso = await Notification.requestPermission();
      if (permiso !== 'granted') throw error('No diste permiso para las notificaciones.');
      const r = (await listo) || (await navigator.serviceWorker.ready);
      let sub = await r.pushManager.getSubscription();
      if (!sub) {
        sub = await r.pushManager.subscribe({ userVisibleOnly: true, applicationServerKey: b64aBytes(meta('fms-vapid')) });
      }
      await post('/admin/push/suscribir', sub.toJSON());
      return sub;
    },

    async probar() {
      const sub = await this.suscripcion();
      if (sub) await post('/admin/push/suscribir', sub.toJSON()); // por si se perdió en el servidor
      const r = await post('/admin/push/probar');
      if (!r.ok) throw error('No se entregó: desactiva y vuelve a activar.');
    },

    async desactivar() {
      const sub = await this.suscripcion();
      if (!sub) return;
      try { await post('/admin/push/baja', { endpoint: sub.endpoint }); } catch (_) {}
      await sub.unsubscribe();
    },
  };
})();
