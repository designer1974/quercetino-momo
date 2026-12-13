<?php
/** Notifiche: app admin con suoneria (push), WhatsApp automatico (CallMeBot), email. Con pulsanti di prova. */
require __DIR__ . '/inc/boot.php';
require_admin();
$test = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    post_only();
    $act = $_POST['act'] ?? '';
    if ($act === 'wa') {
        set_setting('cmb_phone', trim((string) $_POST['cmb_phone']));
        set_setting('cmb_apikey', trim((string) $_POST['cmb_apikey']));
        flash('WhatsApp salvato. Ora premi “Prova WhatsApp”.');
    }
    if ($act === 'test_wa') {
        $r = whatsapp_owner("✅ Prova dal sito Il Quercetino di Momo: il WhatsApp automatico funziona! " . date('H:i'));
        flash($r['ok'] ? 'Messaggio WhatsApp inviato: controlla il telefono.' : 'WhatsApp non inviato: ' . ($r['error'] ?? ($r['resp'] ?? 'errore')), $r['ok'] ? 'ok' : 'err');
    }
    if ($act === 'test_mail') {
        $to = setting('owner_email');
        $ok = $to && send_mail($to, '🔔 Prova notifica prenotazione', '<h2>Funziona!</h2><p>Riceverai così ogni nuova prenotazione dal sito.</p>', ['urgent' => true]);
        flash($ok ? "Email di prova inviata a $to (controlla anche lo spam)." : 'Email non inviata: imposta l’email del proprietario in Impostazioni.', $ok ? 'ok' : 'err');
    }
    if ($act === 'test_push') {
        $r = push_all();
        flash($r['sent'] ? 'Notifica inviata a ' . $r['sent'] . ' dispositivi.' : 'Nessun dispositivo attivo: attiva prima le notifiche qui sotto dal telefono.', $r['sent'] ? 'ok' : 'err');
    }
    if ($act === 'del_sub') { q('DELETE FROM push_subs WHERE id = ?', [(int) $_POST['id']]); flash('Dispositivo rimosso.'); }
    redirect('notifications.php');
}
$subs = qall('SELECT * FROM push_subs ORDER BY created_at DESC');
admin_head('Notifiche e app', 'notifications');
?>
<h1>Notifiche e app</h1>
<p class="muted">Ogni nuova prenotazione arriva in 3 modi insieme: <b>notifica dell'app con suoneria</b>, <b>WhatsApp</b> ed <b>email urgente</b>.</p>

<section class="card">
  <h2>1 · App admin sul telefono (consigliata)</h2>
  <ol class="howto">
    <li><b>Android (Chrome)</b>: apri questa pagina sul telefono → menu ⋮ → <b>Installa app</b> (o “Aggiungi a schermata Home”).</li>
    <li><b>iPhone (Safari, iOS 16.4+)</b>: tocca <b>Condividi</b> → <b>Aggiungi alla schermata Home</b>, poi apri l'app <b>dall'icona</b>.</li>
    <li>Dentro l'app premi il pulsante qui sotto e consenti le notifiche.</li>
  </ol>
  <div class="btn-row">
    <button type="button" class="btn btn-primary btn-lg" id="pushOn">🔔 Attiva notifiche su questo telefono</button>
    <button type="button" class="btn btn-ghost" id="installAdmin" hidden>📲 Installa app</button>
    <button type="button" class="btn btn-ghost" id="sirenTest">🔊 Prova suoneria</button>
  </div>
  <p class="small" id="pushState"></p>
  <p class="small muted"><b>Suoneria più forte:</b> la prima notifica crea il canale “Quercetino” sul telefono. Su Android: Impostazioni → App → Chrome (o Quercetino) → Notifiche → scegli suono forte e “Ignora Non disturbare”. Su iPhone: Impostazioni → Notifiche → Quercetino → Suoni e banner persistenti. Con la pagina <a href="alarm.php">Centrale allarme</a> aperta (es. su un tablet) parte una sirena fino a quando premi “Ho visto”.</p>
  <?php if ($subs): ?>
    <h3>Dispositivi collegati (<?= count($subs) ?>)</h3>
    <?php foreach ($subs as $s): ?>
      <form method="post" class="brow"><?= csrf_field() ?><input type="hidden" name="act" value="del_sub"><input type="hidden" name="id" value="<?= (int) $s['id'] ?>">
        <span class="brow-main"><b><?= h(mb_strimwidth((string) $s['ua'], 0, 70, '…')) ?></b><small>dal <?= h(date('d/m/Y', strtotime($s['created_at']))) ?></small></span><button class="btn btn-ghost btn-xs">Rimuovi</button></form>
    <?php endforeach; ?>
    <form method="post"><?= csrf_field() ?><input type="hidden" name="act" value="test_push"><button class="btn btn-ghost">Invia notifica di prova</button></form>
  <?php endif; ?>
</section>

<section class="card">
  <h2>2 · WhatsApp automatico</h2>
  <p>Il sito ti manda un WhatsApp con tutti i dati per ogni prenotazione. Si usa il servizio gratuito <b>CallMeBot</b>; l'attivazione si fa una volta sola dal telefono del proprietario:</p>
  <ol class="howto">
    <li>Apri <a href="https://www.callmebot.com/blog/free-api-whatsapp-messages/" target="_blank" rel="noopener">la pagina di CallMeBot</a> e salva in rubrica il numero indicato lì.</li>
    <li>Manda a quel numero su WhatsApp il messaggio: <code>I allow callmebot to send me messages</code></li>
    <li>Ricevi una risposta con la tua <b>apikey</b>: scrivila qui sotto con il tuo numero e salva.</li>
    <li>Premi “Prova WhatsApp”. Per una suoneria diversa, in WhatsApp apri la chat di CallMeBot → Notifiche personalizzate → scegli un suono forte.</li>
  </ol>
  <form method="post" class="form grid-form"><?= csrf_field() ?><input type="hidden" name="act" value="wa">
    <label>Numero WhatsApp del proprietario<input name="cmb_phone" value="<?= h(setting('cmb_phone', setting('biz_whatsapp'))) ?>" placeholder="+39 371 792 0927"></label>
    <label>Apikey CallMeBot<input name="cmb_apikey" value="<?= h(setting('cmb_apikey')) ?>" autocomplete="off"></label>
    <div><button class="btn btn-primary">Salva</button></div>
  </form>
  <form method="post"><?= csrf_field() ?><input type="hidden" name="act" value="test_wa"><button class="btn btn-wa">Prova WhatsApp</button></form>
</section>

<section class="card">
  <h2>3 · Email urgente</h2>
  <p>Le prenotazioni arrivano a <b><?= h(setting('owner_email') ?: '— non impostata —') ?></b> con priorità alta. <a href="settings.php">Cambia email</a>.</p>
  <form method="post"><?= csrf_field() ?><input type="hidden" name="act" value="test_mail"><button class="btn btn-ghost">Invia email di prova</button></form>
</section>
<?php admin_foot();
