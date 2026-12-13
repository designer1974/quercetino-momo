/* Il Quercetino di Momo — prenotazione avanzata in 4 passi */
(function () {
  'use strict';
  var C = window.QMB; if (!C) return;
  var T = C.t;
  var $ = function (s, r) { return (r || document).querySelector(s); };
  var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };

  var st = { in: null, out: null, ad: C.prefill.ad || 2, ch: 0, pets: false, room: C.prefill.room || 0, quote: null, view: null, days: {}, loaded: {} };

  function ymd(d) { return d.getFullYear() + '-' + ('0' + (d.getMonth() + 1)).slice(-2) + '-' + ('0' + d.getDate()).slice(-2); }
  function parse(s) { var p = s.split('-'); return new Date(+p[0], +p[1] - 1, +p[2]); }
  function addDays(s, n) { var d = parse(s); d.setDate(d.getDate() + n); return ymd(d); }
  function nightsBetween(a, b) { return Math.round((parse(b) - parse(a)) / 86400000); }
  var today = ymd(new Date());
  function fmt(s) {
    var d = parse(s);
    return d.toLocaleDateString(C.lang === 'it' ? 'it-IT' : 'en-GB', { weekday: 'short', day: 'numeric', month: 'short' });
  }

  /* ------------------------------------------------------------ calendario */
  var cal = $('#cal');
  var start = new Date(); start.setDate(1);
  if (C.prefill.in && C.prefill.in >= today) { start = parse(C.prefill.in); start.setDate(1); }
  st.view = start;

  function monthKey(d) { return d.getFullYear() + '-' + (d.getMonth() + 1); }

  function load(fromDate, months) {
    var need = [];
    for (var i = 0; i < months; i++) { var d = new Date(fromDate.getFullYear(), fromDate.getMonth() + i, 1); if (!st.loaded[monthKey(d)]) need.push(d); }
    if (!need.length) return Promise.resolve();
    var a = need[0], b = new Date(need[need.length - 1].getFullYear(), need[need.length - 1].getMonth() + 1, 1);
    return fetch(C.api + '/availability.php?from=' + ymd(a) + '&to=' + ymd(b), { cache: 'no-store' })
      .then(function (r) { return r.json(); })
      .then(function (j) { Object.assign(st.days, j.days || {}); need.forEach(function (d) { st.loaded[monthKey(d)] = 1; }); })
      .catch(function () {});
  }

  function freeOn(d) { var x = st.days[d]; return x ? x.f : []; }
  /** camere libere per tutte le notti [a, b) */
  function freeRange(a, b) {
    var set = null, d = a;
    while (d < b) {
      var f = freeOn(d);
      set = set === null ? f.slice() : set.filter(function (id) { return f.indexOf(id) > -1; });
      if (!set.length) return [];
      d = addDays(d, 1);
    }
    return set || [];
  }

  /** prima notte libera (qualsiasi camera / una camera) a partire da d */
  function nextFreeAny(d) { for (var i = 0; i < 400; i++) { var x = addDays(d, i); if (!st.days[x]) { if (i > 0 && !st.loaded[monthKey(parse(x))]) return null; continue; } if (st.days[x].f.length) return x; } return null; }
  function nextFreeRoom(id, d) { for (var i = 0; i < 400; i++) { var x = addDays(d, i); var inf = st.days[x]; if (!inf) { if (!st.loaded[monthKey(parse(x))]) return null; continue; } if (inf.f.indexOf(id) > -1) return x; } return null; }
  function busyUntilRoom(id, d) { var last = null; for (var i = 0; i < 400; i++) { var x = addDays(d, i); var inf = st.days[x]; if (!inf || inf.f.indexOf(id) > -1) return last; last = x; } return last; }

  function render() {
    var html = '<div class="cal-nav"><button type="button" class="cal-prev" aria-label="prev">‹</button><button type="button" class="cal-next" aria-label="next">›</button></div><div class="cal-months">';
    for (var m = 0; m < 2; m++) {
      var first = new Date(st.view.getFullYear(), st.view.getMonth() + m, 1);
      var dim = new Date(first.getFullYear(), first.getMonth() + 1, 0).getDate();
      var off = (first.getDay() + 6) % 7;
      html += '<div class="cal-month"><h3>' + T.months[first.getMonth()] + ' ' + first.getFullYear() + '</h3><div class="cal-grid">';
      T.wd.forEach(function (w) { html += '<span class="wd">' + w + '</span>'; });
      for (var i = 0; i < off; i++) html += '<span></span>';
      for (var dd = 1; dd <= dim; dd++) {
        var d = ymd(new Date(first.getFullYear(), first.getMonth(), dd));
        var cls = 'day', dis = false, info = st.days[d];
        var loaded = st.loaded[monthKey(first)];
        var dow = new Date(first.getFullYear(), first.getMonth(), dd).getDay();
        if (dow === 0) cls += ' sun';
        if (d === today) cls += ' today';
        var asCheckout = st.in && !st.out && d > st.in && freeRange(st.in, d).length;
        if (d < today) { cls += ' past'; dis = true; }
        else if (loaded && (!info || !info.f.length)) {
          cls += ' busy';
          if (asCheckout) cls += ' co';
        } else if (loaded && info && info.f.length < C.rooms.length) cls += ' part';
        if (st.in && d === st.in) cls += ' sel start';
        if (st.out && d === st.out) cls += ' sel end';
        if (st.in && st.out && d > st.in && d < st.out) cls += ' range';
        var price = (C.pricesVisible && info && info.p && d >= today) ? '<small>' + info.p + '€</small>' : '';
        var dots = '';
        if (loaded && d >= today && C.rooms.length > 1) {
          var fr = info ? info.f : [];
          dots = '<i class="dots">' + C.rooms.map(function (r) { return '<i class="' + (fr.indexOf(r.id) > -1 ? 'f' : 'b') + '"></i>'; }).join('') + '</i>';
        }
        var lab = fmt(d) + (d === today ? ' · ' + T.today : '') + (loaded && d >= today ? ' · ' + (info ? info.f.length : 0) + '/' + C.rooms.length + ' ' + T.rooms_free : '');
        html += '<button type="button" class="' + cls + '" data-d="' + d + '"' + (dis ? ' disabled' : '') + ' aria-label="' + lab + '" title="' + lab + '"><b>' + dd + '</b>' + price + dots + (d === today ? '<em>' + T.today + '</em>' : '') + '</button>';
      }
      html += '</div></div>';
    }
    html += '</div>';
    cal.innerHTML = html;
    var prev = $('.cal-prev', cal);
    var minView = new Date(); minView.setDate(1);
    prev.disabled = st.view <= minView;
    prev.onclick = function () { st.view = new Date(st.view.getFullYear(), st.view.getMonth() - 1, 1); refresh(); };
    $('.cal-next', cal).onclick = function () { st.view = new Date(st.view.getFullYear(), st.view.getMonth() + 1, 1); refresh(); };
  }

  function refresh() { cal.classList.add('loading'); return load(st.view, 3).then(function () { cal.classList.remove('loading'); render(); }); }

  cal.addEventListener('click', function (e) {
    var b = e.target.closest('.day'); if (!b || b.disabled) return;
    var d = b.getAttribute('data-d');
    var hint = $('#calHint');
    hint.classList.remove('warn');
    if (b.classList.contains('busy') && !b.classList.contains('co')) {
      var nf = nextFreeAny(d);
      hint.textContent = T.all_busy.replace('%s', fmt(d)) + (nf ? ' ' + T.first_free.replace('%s', fmt(nf)) : '');
      hint.classList.add('warn');
      return;
    }
    if (!st.in || st.out || d <= st.in) {
      if (!freeOn(d).length) return;
      st.in = d; st.out = null;
      hint.textContent = T.tap_checkout;
    } else {
      if (freeRange(st.in, d).length) { st.out = d; hint.textContent = nightsBetween(st.in, st.out) + ' ' + (nightsBetween(st.in, st.out) === 1 ? T.night : T.nights) + ' · ' + fmt(st.in) + ' → ' + fmt(st.out); }
      else if (freeOn(d).length) { st.in = d; st.out = null; hint.textContent = T.tap_checkout; }
    }
    st.quote = null;
    render(); summary();
  });

  /* --------------------------------------------------------------- ospiti */
  function guests() {
    $('#adOut').textContent = st.ad; $('#chOut').textContent = st.ch;
    summary();
  }
  $$('[data-inc],[data-dec]').forEach(function (b) {
    b.addEventListener('click', function () {
      var k = b.getAttribute('data-inc') || b.getAttribute('data-dec');
      var inc = b.hasAttribute('data-inc');
      var max = C.maxGuests;
      if (k === 'ad') st.ad = Math.max(1, Math.min(max - st.ch, st.ad + (inc ? 1 : -1)));
      else st.ch = Math.max(0, Math.min(max - st.ad, st.ch + (inc ? 1 : -1)));
      st.quote = null; guests();
    });
  });
  var pets = $('#pets'); if (pets) pets.addEventListener('change', function () { st.pets = pets.checked; st.quote = null; summary(); });

  /* -------------------------------------------------------------- riepilogo */
  function summary() {
    $('#sIn').textContent = st.in ? fmt(st.in) : '—';
    $('#sOut').textContent = st.out ? fmt(st.out) : '—';
    var g = st.ad + ' ' + T.adults.toLowerCase() + (st.ch ? ', ' + st.ch + ' ' + T.children.toLowerCase() : '') + (st.pets ? ', ' + T.pets.toLowerCase() : '');
    $('#sGuests').textContent = g;
    var room = C.rooms.filter(function (r) { return r.id === st.room; })[0];
    $('#sRoom').textContent = room && st.quote ? room.name : '—';
    var lines = $('#sLines'), tot = $('#sTotal');
    lines.innerHTML = ''; tot.hidden = true;
    var q = st.quote && st.quote.rooms.filter(function (r) { return r.id === st.room; })[0];
    if (q && q.ok) {
      if (C.pricesVisible && q.total_fmt) {
        lines.innerHTML = q.lines.map(function (l) { return '<div><span>' + esc(l.label) + '</span><span>' + esc(l.fmt) + '</span></div>'; }).join('');
        tot.innerHTML = '<span>' + T.total + '</span><b>' + esc(q.total_fmt) + '</b>'; tot.hidden = false;
      } else { lines.innerHTML = '<div class="muted">' + esc(T.price_on_request) + '</div>'; }
    }
    $('#toStep2').disabled = !(st.in && st.out);
  }
  function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }

  /* ----------------------------------------------------------------- passi */
  function go(n) {
    $$('.step').forEach(function (s) { s.hidden = +s.getAttribute('data-step') !== n; });
    $$('[data-step-ind]').forEach(function (s) { var i = +s.getAttribute('data-step-ind'); s.classList.toggle('is-on', i === n); s.classList.toggle('is-done', i < n); });
    var top = $('.steps').getBoundingClientRect().top + window.scrollY - 80;
    window.scrollTo({ top: top, behavior: 'smooth' });
  }
  $$('[data-back]').forEach(function (b) { b.addEventListener('click', function () { go(+b.getAttribute('data-back')); }); });

  $('#toStep2').addEventListener('click', function () {
    var list = $('#roomList');
    list.innerHTML = '<div class="loader"></div>';
    go(2);
    var ld = load(parse(st.in), 6);
    var url = C.api + '/quote.php?lang=' + C.lang + '&in=' + st.in + '&out=' + st.out + '&ad=' + st.ad + '&ch=' + st.ch + (st.pets ? '&pets=1' : '');
    fetch(url, { cache: 'no-store' }).then(function (r) { return r.json(); }).then(function (j) {
      ld.then(function () { st.quote = j; renderRooms(); });
    }).catch(function () { list.innerHTML = '<p class="form-err">' + esc(T.err_generic) + '</p>'; });
  });

  function renderRooms() {
    var list = $('#roomList'), j = st.quote;
    var okIds = j.rooms.filter(function (r) { return r.ok; }).map(function (r) { return r.id; });
    if (okIds.indexOf(st.room) < 0) st.room = okIds.length === 1 ? okIds[0] : (okIds.indexOf(st.room) > -1 ? st.room : 0);
    var rows = C.rooms.map(function (room) {
      var q = j.rooms.filter(function (r) { return r.id === room.id; })[0] || {};
      var reason = '';
      if (!q.ok) {
        if (q.error === 'guests') reason = T.too_many;
        else if (q.error === 'min_nights') reason = T.min_nights.replace('%d', q.min_nights);
        else {
          var nf = nextFreeRoom(room.id, st.in);
          reason = T.busy + (nf ? ' · ' + T.free_from.replace('%s', fmt(nf)) : '');
        }
      }
      var price = '';
      if (q.ok && C.pricesVisible && q.total_fmt) price = '<p class="rp-price"><b>' + esc(q.total_fmt) + '</b> <small>' + j.nights + ' ' + (j.nights === 1 ? T.night : T.nights) + ' · ' + esc(q.per_night) + '/' + T.night + '</small></p>';
      else if (q.ok) price = '<p class="rp-price small muted">' + esc(T.price_on_request) + '</p>';
      return { ok: q.ok, html: '<label class="rp' + (q.ok ? '' : ' off') + (st.room === room.id ? ' on' : '') + '">' +
        '<input type="radio" name="room" value="' + room.id + '"' + (q.ok ? '' : ' disabled') + (st.room === room.id ? ' checked' : '') + '>' +
        (room.img ? '<img src="' + esc(room.img) + '" alt="' + esc(room.alt) + '" loading="lazy" width="160" height="120">' : '') +
        '<div class="rp-body"><h3>' + esc(room.name) + '</h3><p class="small">' + esc(room.short) + '</p>' +
        '<p class="small muted">' + esc(T.max_guests.replace('%d', room.max)) + (room.beds ? ' · ' + esc(room.beds) : '') + '</p>' +
        (q.ok ? price : '<p class="rp-off">' + esc(reason) + '</p>') + '</div>' +
        '<span class="rp-btn">' + (st.room === room.id ? T.chosen : T.choose) + '</span></label>' };
    });
    rows.sort(function (a, b) { return (b.ok ? 1 : 0) - (a.ok ? 1 : 0); });
    var head = '<p class="avail-count"><b>' + okIds.length + '/' + C.rooms.length + '</b> ' + T.rooms_free + '</p>';
    list.innerHTML = head + (okIds.length ? rows.map(function (r) { return r.html; }).join('') :
      '<p class="form-err">' + esc(T.no_rooms) + '</p><p><a class="btn btn-wa" target="_blank" rel="noopener" href="' + esc(C.whatsapp) + '">WhatsApp</a></p>' + rows.map(function (r) { return r.html; }).join(''));
    $$('input[name=room]', list).forEach(function (inp) {
      inp.addEventListener('change', function () { st.room = +inp.value; renderRooms(); });
    });
    $('#toStep3').disabled = !st.room;
    summary();
  }
  $('#toStep3').addEventListener('click', function () { if (st.room) go(3); });

  /* ----------------------------------------------------------------- invio */
  var form = $('#bookForm');
  form.addEventListener('submit', function (e) {
    e.preventDefault();
    var err = $('#formErr'); err.hidden = true;
    var fd = new FormData(form);
    var bad = $$('[required]', form).filter(function (i) { return i.type === 'checkbox' ? !i.checked : !i.value.trim() || (i.type === 'email' && !/^\S+@\S+\.\S+$/.test(i.value)); });
    $$('.invalid', form).forEach(function (i) { i.classList.remove('invalid'); });
    if (bad.length) { bad.forEach(function (i) { i.classList.add('invalid'); }); err.textContent = T.err_required; err.hidden = false; bad[0].focus(); return; }
    var btn = $('#sendBtn'); btn.disabled = true; btn.textContent = T.sending;
    var body = {
      lang: C.lang, room_id: st.room, checkin: st.in, checkout: st.out, adults: st.ad, children: st.ch, pets: st.pets ? 1 : 0,
      first_name: fd.get('first_name'), last_name: fd.get('last_name'), email: fd.get('email'), phone: fd.get('phone'),
      whatsapp: fd.get('whatsapp') ? 1 : 0, country: fd.get('country'), arrival_time: fd.get('arrival_time'), notes: fd.get('notes'),
      privacy: fd.get('privacy') ? 1 : 0, website: fd.get('website')
    };
    fetch(C.api + '/book.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(body) })
      .then(function (r) { return r.json(); })
      .then(function (j) {
        btn.disabled = false; btn.textContent = T.send;
        if (!j.ok) { err.textContent = j.message || T.err_generic; err.hidden = false; return; }
        $('#doneCode').textContent = j.code;
        $('#doneWa').href = j.wa; $('#doneIcs').href = j.ics; $('#doneView').href = j.url;
        try { localStorage.setItem('qm_last_booking', JSON.stringify({ code: j.code, url: j.url })); } catch (x) {}
        go(4);
      })
      .catch(function () { btn.disabled = false; btn.textContent = T.send; err.textContent = T.err_generic; err.hidden = false; });
  });

  /* ------------------------------------------------------------- avvio */
  guests();
  refresh().then(function () {
    var p = C.prefill;
    if (p.in && p.out && p.in >= today && p.out > p.in && freeRange(p.in, p.out).length) {
      st.in = p.in; st.out = p.out; render(); summary();
      $('#calHint').textContent = nightsBetween(st.in, st.out) + ' ' + T.nights + ' · ' + fmt(st.in) + ' → ' + fmt(st.out);
    } else if (p.in && p.in >= today && freeOn(p.in).length) { st.in = p.in; render(); $('#calHint').textContent = T.tap_checkout; }
  });
})();
