/* Il Quercetino di Momo — script del sito pubblico */
(function () {
  'use strict';
  var $ = function (s, r) { return (r || document).querySelector(s); };
  var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };

  /* menu mobile */
  var btn = $('.menu-btn'), nav = $('#nav');
  if (btn && nav) btn.addEventListener('click', function () {
    var open = document.body.classList.toggle('nav-open');
    btn.setAttribute('aria-expanded', open ? 'true' : 'false');
  });
  window.addEventListener('scroll', function () { document.body.classList.toggle('scrolled', window.scrollY > 10); }, { passive: true });

  /* prenotazione rapida: la partenza segue l'arrivo */
  $$('.quick-book').forEach(function (f) {
    var a = $('[name=in]', f), b = $('[name=out]', f);
    if (!a || !b) return;
    a.addEventListener('change', function () {
      if (!a.value) return;
      var d = new Date(a.value); d.setDate(d.getDate() + 1);
      var n = d.toISOString().slice(0, 10);
      b.min = n; if (!b.value || b.value <= a.value) b.value = n;
    });
  });

  /* mappa caricata solo al click (privacy + velocità) */
  $$('[data-map]').forEach(function (box) {
    var b = $('button', box);
    if (b) b.addEventListener('click', function () {
      box.innerHTML = '<iframe src="' + box.getAttribute('data-map') + '" loading="lazy" referrerpolicy="no-referrer-when-downgrade" title="Mappa" allowfullscreen></iframe>';
      box.classList.add('on');
    });
  });

  /* lightbox foto con swipe */
  var groups = {};
  $$('[data-lightbox]').forEach(function (a) {
    var g = a.getAttribute('data-lightbox'); (groups[g] = groups[g] || []).push(a);
    a.addEventListener('click', function (e) { e.preventDefault(); openLb(g, groups[g].indexOf(a)); });
  });
  var lb, lbImg, lbCap, cur = { g: null, i: 0 };
  function openLb(g, i) {
    if (!lb) {
      lb = document.createElement('div'); lb.className = 'lb';
      lb.innerHTML = '<button class="lb-x" aria-label="Chiudi">×</button><button class="lb-p" aria-label="Precedente">‹</button><figure><img alt=""><figcaption></figcaption></figure><button class="lb-n" aria-label="Successiva">›</button>';
      document.body.appendChild(lb);
      lbImg = $('img', lb); lbCap = $('figcaption', lb);
      $('.lb-x', lb).onclick = closeLb;
      $('.lb-p', lb).onclick = function () { show(cur.i - 1); };
      $('.lb-n', lb).onclick = function () { show(cur.i + 1); };
      lb.addEventListener('click', function (e) { if (e.target === lb) closeLb(); });
      var x0 = null;
      lb.addEventListener('touchstart', function (e) { x0 = e.touches[0].clientX; }, { passive: true });
      lb.addEventListener('touchend', function (e) { if (x0 === null) return; var dx = e.changedTouches[0].clientX - x0; if (Math.abs(dx) > 40) show(cur.i + (dx < 0 ? 1 : -1)); x0 = null; });
      document.addEventListener('keydown', function (e) { if (!lb.classList.contains('on')) return; if (e.key === 'Escape') closeLb(); if (e.key === 'ArrowLeft') show(cur.i - 1); if (e.key === 'ArrowRight') show(cur.i + 1); });
    }
    cur.g = g; show(i); lb.classList.add('on'); document.body.style.overflow = 'hidden';
  }
  function show(i) {
    var arr = groups[cur.g]; cur.i = (i + arr.length) % arr.length;
    var a = arr[cur.i], im = $('img', a);
    lbImg.src = a.href; lbImg.alt = im ? im.alt : ''; lbCap.textContent = im ? im.alt : '';
  }
  function closeLb() { lb.classList.remove('on'); document.body.style.overflow = ''; }

  /* service worker + installazione app (Android e iPhone) */
  if ('serviceWorker' in navigator && window.QM) {
    window.addEventListener('load', function () { navigator.serviceWorker.register(QM.sw).catch(function () {}); });
  }
  var deferred = null;
  var isIos = /iphone|ipad|ipod/i.test(navigator.userAgent) || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
  var standalone = window.matchMedia('(display-mode: standalone)').matches || navigator.standalone;
  window.addEventListener('beforeinstallprompt', function (e) { e.preventDefault(); deferred = e; document.body.classList.add('can-install'); });
  var sheet = $('#installSheet');
  function openSheet() {
    if (!sheet) return;
    sheet.classList.toggle('ios', isIos); sheet.classList.toggle('android', !isIos);
    sheet.hidden = false;
  }
  $$('[data-install]').forEach(function (b) {
    if (standalone) { b.hidden = true; return; }
    b.addEventListener('click', function () {
      if (deferred) { deferred.prompt(); deferred.userChoice.finally(function () { deferred = null; }); return; }
      openSheet();
    });
  });
  if (sheet) {
    $$('[data-close]', sheet).forEach(function (b) { b.onclick = function () { sheet.hidden = true; }; });
    sheet.addEventListener('click', function (e) { if (e.target === sheet) sheet.hidden = true; });
    var go = $('#installGo');
    if (go) go.onclick = function () { if (deferred) { deferred.prompt(); deferred = null; } sheet.hidden = true; };
  }
})();
