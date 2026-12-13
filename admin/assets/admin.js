/* Admin Quercetino: sirena nuove prenotazioni, notifiche push, installazione app */
(function () {
  'use strict';
  var A = window.QMA || {};
  var $ = function (s) { return document.querySelector(s); };
  var api = function (a, opt) { return fetch(A.base + '/admin/api.php?a=' + a, Object.assign({ credentials: 'same-origin', cache: 'no-store' }, opt || {})).then(function (r) { return r.json(); }); };

  /* ------------------------------------------------------------- SIRENA */
  var ctx = null, sirenTimer = null, ringing = false;
  function audio() {
    if (!ctx) { var C = window.AudioContext || window.webkitAudioContext; if (!C) return null; ctx = new C(); }
    if (ctx.state === 'suspended') ctx.resume();
    return ctx;
  }
  function beepSweep() {
    var c = audio(); if (!c) return;
    var t = c.currentTime;
    var comp = c.createDynamicsCompressor(); comp.connect(c.destination);
    var g = c.createGain(); g.gain.setValueAtTime(0.0001, t); g.gain.exponentialRampToValueAtTime(1, t + 0.03); g.gain.setValueAtTime(1, t + 1.1); g.gain.exponentialRampToValueAtTime(0.0001, t + 1.25);
    g.connect(comp);
    [0, 7].forEach(function (det) {
      var o = c.createOscillator(); o.type = 'square';
      o.frequency.setValueAtTime(650 + det, t); o.frequency.linearRampToValueAtTime(1450 + det, t + 0.6); o.frequency.linearRampToValueAtTime(650 + det, t + 1.2);
      o.connect(g); o.start(t); o.stop(t + 1.3);
    });
  }
  function startSiren(text, url) {
    if (ringing) return;
    ringing = true;
    var b = $('#alarmBanner'); if (b) { b.hidden = false; $('#alarmText').textContent = text || ''; if (url) $('#alarmOpen').href = url; }
    document.body.classList.add('ringing');
    beepSweep();
    sirenTimer = setInterval(function () { beepSweep(); if (navigator.vibrate) navigator.vibrate([500, 150, 500]); }, 1400);
    flashTitle(true);
    var ac = $('#alarmCenter'); if (ac) { ac.classList.add('on'); $('#acTitle').textContent = '🔔 NUOVA PRENOTAZIONE!'; $('#acSub').textContent = text || ''; }
  }
  function stopSiren() {
    ringing = false; clearInterval(sirenTimer); sirenTimer = null;
    document.body.classList.remove('ringing');
    var b = $('#alarmBanner'); if (b) b.hidden = true;
    flashTitle(false);
    var ac = $('#alarmCenter'); if (ac) { ac.classList.remove('on'); $('#acTitle').textContent = 'In ascolto delle prenotazioni'; $('#acSub').textContent = 'Ultimo controllo: ' + new Date().toLocaleTimeString('it-IT'); }
    var fd = new FormData(); fd.append('csrf', A.csrf);
    api('seen', { method: 'POST', body: fd, headers: { 'X-CSRF': A.csrf } }).catch(function () {});
  }
  var titleTimer = null, baseTitle = document.title;
  function flashTitle(on) {
    clearInterval(titleTimer); document.title = baseTitle;
    if (on) titleTimer = setInterval(function () { document.title = document.title === baseTitle ? '🔔 NUOVA PRENOTAZIONE' : baseTitle; }, 900);
  }
  var stopBtn = $('#alarmStop'); if (stopBtn) stopBtn.addEventListener('click', stopSiren);

  /* suoneria attiva/disattiva (il browser vuole un tocco per abilitare l'audio) */
  var sb = $('#soundBtn');
  var soundOn = localStorage.getItem('qm_sound') === '1';
  function paintSound() { if (sb) { sb.innerHTML = soundOn ? '🔔 <span>Suoneria attiva</span>' : '🔕 <span>Attiva suoneria</span>'; sb.classList.toggle('on', soundOn); } }
  paintSound();
  if (sb) sb.addEventListener('click', function () {
    soundOn = !soundOn; localStorage.setItem('qm_sound', soundOn ? '1' : '0'); paintSound();
    if (soundOn) { audio(); beepSweep(); }
  });
  // al primo tocco sulla pagina sblocca l'audio se la suoneria è attiva
  document.addEventListener('pointerdown', function once() { if (soundOn) audio(); document.removeEventListener('pointerdown', once); }, { once: true });
  var st = $('#sirenTest'); if (st) st.addEventListener('click', function () { audio(); beepSweep(); setTimeout(beepSweep, 1400); });

  /* --------------------------------------------------------------- POLL */
  var lastPending = null;
  function poll() {
    api('poll').then(function (j) {
      if (typeof j.pending === 'number') {
        var pill = $('#pendPill'); if (pill) pill.textContent = j.pending;
        lastPending = j.pending;
      }
      if (j.unseen > 0 && !ringing) {
        var it = j.items[0];
        if (soundOn || $('#alarmCenter')) startSiren(it.code + ' · ' + it.text, A.base + '/admin/booking.php?id=' + it.id);
        else { var b = $('#alarmBanner'); if (b) { b.hidden = false; $('#alarmText').textContent = it.code + ' · ' + it.text; $('#alarmOpen').href = A.base + '/admin/booking.php?id=' + it.id; } }
      }
      var last = $('#acLast'); if (last) last.textContent = 'Ultimo controllo: ' + new Date().toLocaleTimeString('it-IT');
    }).catch(function () {});
  }
  poll();
  setInterval(poll, 15000);
  document.addEventListener('visibilitychange', function () { if (!document.hidden) poll(); });

  /* ---------------------------------------------------- SERVICE WORKER */
  var swReg = null;
  if ('serviceWorker' in navigator && A.sw) {
    navigator.serviceWorker.register(A.sw, { scope: A.scope }).then(function (r) { swReg = r; pushState(); }).catch(function () {});
    navigator.serviceWorker.addEventListener('message', function (e) { if (e.data && e.data.type === 'new-booking') poll(); });
  }
  function b64ToUint8(s) {
    var pad = '='.repeat((4 - s.length % 4) % 4), b = atob((s + pad).replace(/-/g, '+').replace(/_/g, '/'));
    var a = new Uint8Array(b.length); for (var i = 0; i < b.length; i++) a[i] = b.charCodeAt(i); return a;
  }
  function pushState(msg) {
    var el = $('#pushState'); if (!el) return;
    if (msg) { el.textContent = msg; return; }
    if (!('PushManager' in window)) { el.textContent = /iphone|ipad/i.test(navigator.userAgent) ? 'Su iPhone le notifiche funzionano solo dall’app installata sulla schermata Home (iOS 16.4 o più recente).' : 'Questo browser non supporta le notifiche push.'; return; }
    if (Notification.permission === 'denied') { el.textContent = 'Notifiche bloccate: abilitale nelle impostazioni del browser per questo sito.'; return; }
    if (swReg) swReg.pushManager.getSubscription().then(function (s) { el.textContent = s ? '✅ Notifiche attive su questo dispositivo.' : 'Notifiche non ancora attive su questo dispositivo.'; });
  }
  var pb = $('#pushOn');
  if (pb) pb.addEventListener('click', function () {
    audio();
    if (!swReg || !('PushManager' in window)) { pushState(); return; }
    Notification.requestPermission().then(function (p) {
      if (p !== 'granted') { pushState(); return; }
      return swReg.pushManager.subscribe({ userVisibleOnly: true, applicationServerKey: b64ToUint8(A.vapid) }).then(function (sub) {
        return fetch(A.base + '/admin/api.php?a=subscribe', { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json', 'X-CSRF': A.csrf }, body: JSON.stringify(sub) })
          .then(function (r) { return r.json(); }).then(function (j) { pushState(j.ok ? '✅ Notifiche attive! Tra pochi secondi arriva una notifica di prova.' : 'Errore di registrazione, riprova.'); });
      });
    }).catch(function (e) { pushState('Errore: ' + e.message); });
  });

  /* installazione app admin */
  var deferred = null, ib = $('#installAdmin');
  window.addEventListener('beforeinstallprompt', function (e) { e.preventDefault(); deferred = e; if (ib) ib.hidden = false; });
  if (ib) ib.addEventListener('click', function () { if (deferred) { deferred.prompt(); deferred = null; ib.hidden = true; } });

  /* ------------------------------------------------- CENTRALE ALLARME */
  var acs = $('#acStart');
  if (acs) acs.addEventListener('click', function () {
    audio(); soundOn = true; localStorage.setItem('qm_sound', '1'); paintSound();
    beepSweep();
    if ('wakeLock' in navigator) {
      var lock = function () { navigator.wakeLock.request('screen').catch(function () {}); };
      lock(); document.addEventListener('visibilitychange', function () { if (!document.hidden) lock(); });
    }
    acs.hidden = true;
    $('#acSub').textContent = 'Centrale attiva: tieni il telefono/tablet in carica con il volume alto.';
    poll();
  });
})();
