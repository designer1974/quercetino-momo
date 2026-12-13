<?php
/** Dettaglio prenotazione: conferma/rifiuta/annulla, modifica, WhatsApp ospite. Anche nuova prenotazione manuale. */
require __DIR__ . '/inc/boot.php';
require_admin();
$rooms = qall('SELECT * FROM rooms ORDER BY sort, id');
$id = (int) ($_GET['id'] ?? 0);
$isNew = !empty($_GET['new']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    post_only();
    $act = (string) ($_POST['act'] ?? '');
    if ($act === 'create' || $act === 'save') {
        $d = [
            'room_id' => (int) $_POST['room_id'], 'checkin' => (string) $_POST['checkin'], 'checkout' => (string) $_POST['checkout'],
            'adults' => max(1, (int) $_POST['adults']), 'children' => max(0, (int) $_POST['children']), 'pets' => !empty($_POST['pets']),
            'first_name' => trim((string) $_POST['first_name']), 'last_name' => trim((string) $_POST['last_name']),
            'email' => trim((string) $_POST['email']), 'phone' => trim((string) $_POST['phone']), 'whatsapp' => 1,
            'country' => trim((string) ($_POST['country'] ?? '')), 'arrival_time' => trim((string) ($_POST['arrival_time'] ?? '')),
            'notes' => trim((string) ($_POST['notes'] ?? '')), 'lang' => ($_POST['lang'] ?? 'it') === 'en' ? 'en' : 'it',
        ];
        if (!valid_ymd($d['checkin']) || !valid_ymd($d['checkout']) || $d['checkout'] <= $d['checkin'] || $d['first_name'] === '') {
            flash('Controlla date e nome.', 'err');
            redirect($_SERVER['REQUEST_URI']);
        }
        if ($act === 'create') {
            $d['source'] = (string) ($_POST['source'] ?? 'admin');
            $d['status'] = 'confirmed';
            $r = booking_create($d, false);
            if (!$r['ok']) { flash($r['error'] === 'unavailable' ? 'Camera già occupata in quelle date.' : 'Impossibile salvare (' . $r['error'] . ').', 'err'); redirect('booking.php?new=1'); }
            if ($_POST['total'] !== '') q('UPDATE bookings SET total = ? WHERE id = ?', [(float) str_replace(',', '.', $_POST['total']), $r['id']]);
            flash('Prenotazione ' . $r['code'] . ' salvata.');
            redirect('booking.php?id=' . $r['id']);
        }
        // modifica
        $room = room_by_id($d['room_id']);
        if (!room_available($d['room_id'], $d['checkin'], $d['checkout'], $id)) { flash('Camera occupata nelle nuove date.', 'err'); redirect('booking.php?id=' . $id . '&edit=1'); }
        $n = count(nights_list($d['checkin'], $d['checkout']));
        q('UPDATE bookings SET room_id=?, checkin=?, checkout=?, nights=?, adults=?, children=?, pets=?, first_name=?, last_name=?, email=?, phone=?, country=?, arrival_time=?, notes=?, lang=?, total=?, updated_at=NOW() WHERE id=?', [
            $d['room_id'], $d['checkin'], $d['checkout'], $n, $d['adults'], $d['children'], $d['pets'] ? 1 : 0, $d['first_name'], $d['last_name'],
            $d['email'] ?: null, $d['phone'], $d['country'], $d['arrival_time'], $d['notes'], $d['lang'], (float) str_replace(',', '.', (string) $_POST['total']), $id]);
        flash('Modifiche salvate.');
        redirect('booking.php?id=' . $id);
    }
    if (in_array($act, ['confirmed', 'rejected', 'cancelled', 'pending'], true)) {
        $b = booking_get($id);
        if ($act === 'confirmed' && $b && !room_available((int) $b['room_id'], $b['checkin'], $b['checkout'], $id)) {
            flash('Attenzione: la camera risulta occupata in quelle date (altra prenotazione o calendario Booking).', 'err');
            redirect('booking.php?id=' . $id);
        }
        q('UPDATE bookings SET status = ?, seen = 1, updated_at = NOW() WHERE id = ?', [$act, $id]);
        if (!empty($_POST['notify'])) notify_guest_status($id);
        flash(['confirmed' => 'Prenotazione confermata ✓', 'rejected' => 'Prenotazione rifiutata.', 'cancelled' => 'Prenotazione annullata.', 'pending' => 'Rimessa in attesa.'][$act]);
        redirect('booking.php?id=' . $id . ($act === 'confirmed' ? '&wa=1' : ''));
    }
    if ($act === 'note') { q('UPDATE bookings SET admin_note = ? WHERE id = ?', [trim((string) $_POST['admin_note']), $id]); flash('Nota salvata.'); redirect('booking.php?id=' . $id); }
    if ($act === 'delete') { q('DELETE FROM bookings WHERE id = ? AND status IN (\'cancelled\',\'rejected\')', [$id]); flash('Prenotazione eliminata.'); redirect('bookings.php'); }
}

$b = $id ? booking_get($id) : null;
if (!$isNew && !$b) { http_response_code(404); admin_head('Non trovata'); echo '<p>Prenotazione non trovata.</p>'; admin_foot(); exit; }
if ($b && !$b['seen']) q('UPDATE bookings SET seen = 1 WHERE id = ?', [$id]);
$edit = $isNew || !empty($_GET['edit']);
$biz = business();

if ($b) {
    $msgConfirm = $b['lang'] === 'en'
        ? "Hello {$b['first_name']}! Your booking {$b['code']} at {$biz['name']} is CONFIRMED ✅\n📅 " . fmt_date($b['checkin'], 'en') . " → " . fmt_date($b['checkout'], 'en') . "\n🕑 Check-in {$biz['checkin']}–{$biz['checkin_to']}\n📍 " . maps_link() . "\nSee you soon!"
        : "Ciao {$b['first_name']}! La tua prenotazione {$b['code']} al {$biz['name']} è CONFERMATA ✅\n📅 " . fmt_date($b['checkin'], 'it') . " → " . fmt_date($b['checkout'], 'it') . "\n🕑 Check-in dalle {$biz['checkin']} alle {$biz['checkin_to']}\n📍 " . maps_link() . "\nA presto!";
    $msgReject = $b['lang'] === 'en'
        ? "Hello {$b['first_name']}, we are sorry: we are not available for " . fmt_date($b['checkin'], 'en') . " – " . fmt_date($b['checkout'], 'en') . ". Can we suggest other dates?"
        : "Ciao {$b['first_name']}, ci dispiace: non abbiamo disponibilità dal " . fmt_date($b['checkin'], 'it') . " al " . fmt_date($b['checkout'], 'it') . ". Possiamo proporti altre date?";
}
admin_head($isNew ? 'Nuova prenotazione' : 'Prenotazione ' . $b['code'], 'bookings');
?>
<p><a href="bookings.php">← Prenotazioni</a></p>
<?php if ($b && !$edit): ?>
  <div class="card-h"><h1><?= h($b['first_name'] . ' ' . $b['last_name']) ?></h1><?= status_badge($b['status']) ?></div>
  <?php if (!empty($_GET['wa']) && $b['phone']): ?>
    <a class="alert ok" href="<?= h(wa_link($b['phone'], $msgConfirm)) ?>" target="_blank" rel="noopener">✅ Confermata. Tocca qui per inviare la conferma all'ospite su WhatsApp →</a>
  <?php endif; ?>

  <?php if ($b['status'] === 'pending'): ?>
  <div class="card action-card">
    <h2>Questa richiesta aspetta la tua risposta</h2>
    <div class="btn-row">
      <form method="post"><?= csrf_field() ?><input type="hidden" name="act" value="confirmed"><input type="hidden" name="notify" value="1"><button class="btn btn-green btn-lg">✓ Conferma</button></form>
      <form method="post" onsubmit="return confirm('Rifiutare la richiesta?')"><?= csrf_field() ?><input type="hidden" name="act" value="rejected"><input type="hidden" name="notify" value="1"><button class="btn btn-ghost btn-lg">✕ Rifiuta</button></form>
    </div>
    <p class="small muted">L'ospite riceve un'email automatica; dopo la conferma puoi mandargli anche il messaggio WhatsApp già pronto.</p>
  </div>
  <?php endif; ?>

  <div class="grid2">
    <section class="card">
      <h2>Soggiorno</h2>
      <dl class="dl">
        <dt>Codice</dt><dd><b><?= h($b['code']) ?></b></dd>
        <dt>Camera</dt><dd><?= h($b['room_name_it']) ?></dd>
        <dt>Arrivo</dt><dd><?= h(fmt_date($b['checkin'], 'it')) ?><?= $b['arrival_time'] ? ' · ore ' . h($b['arrival_time']) : '' ?></dd>
        <dt>Partenza</dt><dd><?= h(fmt_date($b['checkout'], 'it')) ?></dd>
        <dt>Notti</dt><dd><?= (int) $b['nights'] ?></dd>
        <dt>Ospiti</dt><dd><?= (int) $b['adults'] ?> adulti<?= $b['children'] ? ', ' . (int) $b['children'] . ' bambini' : '' ?><?= $b['pets'] ? ', 🐾 animale' : '' ?></dd>
        <dt>Totale</dt><dd><b><?= h(money($b['total'])) ?></b></dd>
        <dt>Fonte</dt><dd><?= h($b['source']) ?> · <?= h(date('d/m/Y H:i', strtotime($b['created_at']))) ?></dd>
      </dl>
      <?php $lines = json_decode((string) $b['price_detail'], true); if ($lines): ?>
        <details><summary>Dettaglio prezzo</summary><?php foreach ($lines as $l): ?><div class="line"><span><?= h($l['label']) ?></span><span><?= h(money($l['amount'])) ?></span></div><?php endforeach; ?></details>
      <?php endif; ?>
      <?php if ($b['notes']): ?><p class="note">📝 <?= nl2br(h($b['notes'])) ?></p><?php endif; ?>
    </section>
    <section class="card">
      <h2>Ospite</h2>
      <dl class="dl">
        <dt>Telefono</dt><dd><a href="tel:<?= h($b['phone']) ?>"><?= h($b['phone']) ?></a></dd>
        <dt>Email</dt><dd><?= $b['email'] ? '<a href="mailto:' . h($b['email']) . '">' . h($b['email']) . '</a>' : '—' ?></dd>
        <dt>Paese</dt><dd><?= h($b['country'] ?: '—') ?></dd>
        <dt>Lingua</dt><dd><?= $b['lang'] === 'en' ? 'English' : 'Italiano' ?></dd>
      </dl>
      <div class="btn-row">
        <a class="btn btn-wa" href="<?= h(wa_link($b['phone'], $b['status'] === 'rejected' ? $msgReject : $msgConfirm)) ?>" target="_blank" rel="noopener">WhatsApp <?= $b['status'] === 'rejected' ? '(rifiuto)' : '(conferma)' ?></a>
        <a class="btn btn-ghost" href="<?= h(wa_link($b['phone'])) ?>" target="_blank" rel="noopener">WhatsApp vuoto</a>
        <a class="btn btn-ghost" href="tel:<?= h($b['phone']) ?>">📞 Chiama</a>
        <?php if (setting('link_google_review') && $b['status'] === 'confirmed'): ?>
          <a class="btn btn-ghost" target="_blank" rel="noopener" href="<?= h(wa_link($b['phone'], $b['lang'] === 'en'
            ? "Hi {$b['first_name']}, thank you for staying at {$biz['name']}! If you enjoyed it, a short Google review would help us a lot: " . setting('link_google_review')
            : "Ciao {$b['first_name']}, grazie per aver soggiornato al {$biz['name']}! Se ti sei trovato bene, una breve recensione su Google ci aiuterebbe tantissimo: " . setting('link_google_review'))) ?>">⭐ Chiedi recensione Google</a>
        <?php endif; ?>
      </div>
    </section>
  </div>

  <section class="card">
    <h2>Nota interna</h2>
    <form method="post" class="form"><?= csrf_field() ?><input type="hidden" name="act" value="note">
      <textarea name="admin_note" rows="2" placeholder="Visibile solo a te"><?= h($b['admin_note']) ?></textarea>
      <button class="btn btn-ghost btn-sm">Salva nota</button>
    </form>
  </section>

  <section class="card">
    <h2>Azioni</h2>
    <div class="btn-row">
      <a class="btn btn-ghost" href="booking.php?id=<?= $id ?>&amp;edit=1">✎ Modifica</a>
      <?php if ($b['status'] === 'confirmed'): ?>
        <form method="post" onsubmit="return confirm('Annullare la prenotazione? Le date tornano libere.')"><?= csrf_field() ?><input type="hidden" name="act" value="cancelled"><label class="check small"><input type="checkbox" name="notify" value="1" checked> avvisa via email</label> <button class="btn btn-ghost">Annulla prenotazione</button></form>
      <?php endif; ?>
      <?php if (in_array($b['status'], ['cancelled', 'rejected'], true)): ?>
        <form method="post"><?= csrf_field() ?><input type="hidden" name="act" value="pending"><button class="btn btn-ghost">Rimetti in attesa</button></form>
        <form method="post" onsubmit="return confirm('Eliminare definitivamente? Non si può annullare.')"><?= csrf_field() ?><input type="hidden" name="act" value="delete"><button class="btn btn-danger">Elimina</button></form>
      <?php endif; ?>
      <a class="btn btn-ghost" href="<?= h(booking_public_url($b)) ?>" target="_blank" rel="noopener">Pagina ospite ↗</a>
    </div>
  </section>

<?php else: $v = $b ?: ['room_id' => $_GET['room'] ?? ($rooms[0]['id'] ?? 0), 'checkin' => $_GET['in'] ?? date('Y-m-d'), 'checkout' => $_GET['out'] ?? date('Y-m-d', strtotime('+1 day')), 'adults' => 2, 'children' => 0, 'pets' => 0, 'first_name' => '', 'last_name' => '', 'email' => '', 'phone' => '', 'country' => 'Italia', 'arrival_time' => '', 'notes' => '', 'lang' => 'it', 'total' => '']; ?>
  <h1><?= $isNew ? 'Nuova prenotazione' : 'Modifica ' . h($b['code']) ?></h1>
  <?php if ($isNew): ?><p class="muted">Per prenotazioni ricevute per telefono, WhatsApp o da Booking.com: le date si bloccano subito sul sito.</p><?php endif; ?>
  <form method="post" class="card form grid-form">
    <?= csrf_field() ?><input type="hidden" name="act" value="<?= $isNew ? 'create' : 'save' ?>">
    <label>Camera<select name="room_id"><?php foreach ($rooms as $r): ?><option value="<?= (int) $r['id'] ?>"<?= (int) $v['room_id'] === (int) $r['id'] ? ' selected' : '' ?>><?= h($r['name_it']) ?></option><?php endforeach; ?></select></label>
    <?php if ($isNew): ?><label>Fonte<select name="source"><option value="admin">Telefono / di persona</option><option value="whatsapp">WhatsApp</option><option value="booking">Booking.com</option><option value="airbnb">Airbnb</option><option value="altro">Altro</option></select></label><?php else: ?><span></span><?php endif; ?>
    <label>Arrivo<input type="date" name="checkin" value="<?= h($v['checkin']) ?>" required></label>
    <label>Partenza<input type="date" name="checkout" value="<?= h($v['checkout']) ?>" required></label>
    <label>Adulti<input type="number" name="adults" min="1" max="10" value="<?= (int) $v['adults'] ?>"></label>
    <label>Bambini<input type="number" name="children" min="0" max="10" value="<?= (int) $v['children'] ?>"></label>
    <label>Nome<input name="first_name" value="<?= h($v['first_name']) ?>" required></label>
    <label>Cognome<input name="last_name" value="<?= h($v['last_name']) ?>"></label>
    <label>Telefono<input name="phone" type="tel" value="<?= h($v['phone']) ?>"></label>
    <label>Email<input name="email" type="email" value="<?= h($v['email']) ?>"></label>
    <label>Paese<input name="country" value="<?= h($v['country']) ?>"></label>
    <label>Orario arrivo<input name="arrival_time" value="<?= h($v['arrival_time']) ?>"></label>
    <label>Totale € (vuoto = calcolato)<input name="total" inputmode="decimal" value="<?= $v['total'] !== '' ? h(number_format((float) $v['total'], 2, ',', '')) : '' ?>"></label>
    <label>Lingua ospite<select name="lang"><option value="it">Italiano</option><option value="en"<?= $v['lang'] === 'en' ? ' selected' : '' ?>>English</option></select></label>
    <label class="check"><input type="checkbox" name="pets" value="1"<?= $v['pets'] ? ' checked' : '' ?>> Animale domestico</label>
    <label class="full">Note<textarea name="notes" rows="3"><?= h($v['notes']) ?></textarea></label>
    <div class="full btn-row"><button class="btn btn-primary btn-lg">Salva</button><a class="btn btn-ghost" href="<?= $b ? 'booking.php?id=' . $id : 'bookings.php' ?>">Annulla</a></div>
  </form>
<?php endif; ?>
<?php admin_foot();
