<?php
require __DIR__ . '/inc/boot.php';
require_admin();
$today = date('Y-m-d');
$pending = qall("SELECT b.*, r.name_it AS room_name_it, r.name_en AS room_name_en FROM bookings b JOIN rooms r ON r.id = b.room_id WHERE b.status = 'pending' ORDER BY b.created_at DESC");
$arrivals = qall("SELECT b.*, r.name_it AS room_name_it, r.name_en AS room_name_en FROM bookings b JOIN rooms r ON r.id = b.room_id WHERE b.status = 'confirmed' AND b.checkin BETWEEN ? AND ? ORDER BY b.checkin", [$today, date('Y-m-d', strtotime('+7 days'))]);
$departures = (int) qval("SELECT COUNT(*) FROM bookings WHERE status = 'confirmed' AND checkout = ?", [$today]);
$inHouse = (int) qval("SELECT COUNT(*) FROM bookings WHERE status = 'confirmed' AND checkin <= ? AND checkout > ?", [$today, $today]);
$rooms = (int) qval('SELECT COUNT(*) FROM rooms WHERE active = 1');
// occupazione prossimi 30 giorni
$to = date('Y-m-d', strtotime('+30 days'));
$busy = busy_map($today, $to);
$nights = 0; foreach ($busy as $r) $nights += count($r);
$occ = $rooms ? round($nights / ($rooms * 30) * 100) : 0;
$monthRev = (float) qval("SELECT COALESCE(SUM(total),0) FROM bookings WHERE status = 'confirmed' AND checkin >= ? AND checkin < ?", [date('Y-m-01'), date('Y-m-01', strtotime('first day of next month'))]);
$recent = qall('SELECT b.*, r.name_it AS room_name_it, r.name_en AS room_name_en FROM bookings b JOIN rooms r ON r.id = b.room_id ORDER BY b.created_at DESC LIMIT 8');

$warn = [];
if (!prices_visible()) $warn[] = ['I prezzi non sono ancora pubblicati sul sito: controllali e attiva “Prezzi confermati”.', 'prices.php'];
if (!setting('owner_email')) $warn[] = ['Inserisci l’email del proprietario per ricevere le prenotazioni.', 'settings.php'];
if (!setting('cmb_apikey')) $warn[] = ['Attiva il WhatsApp automatico per ricevere ogni prenotazione su WhatsApp.', 'notifications.php'];
if (!(int) qval('SELECT COUNT(*) FROM push_subs')) $warn[] = ['Installa l’app admin sul telefono e attiva le notifiche con suoneria.', 'notifications.php'];
if (!setting('biz_cin')) $warn[] = ['Inserisci il codice CIN della struttura (obbligatorio da mostrare online).', 'settings.php'];

admin_head('Dashboard', 'index');
?>
<h1>Buongiorno 👋</h1>
<?php foreach ($warn as [$w, $link]): ?><a class="alert warn" href="<?= h($link) ?>">⚠️ <?= h($w) ?> →</a><?php endforeach; ?>

<div class="kpis">
  <a class="kpi <?= $pending ? 'hot' : '' ?>" href="bookings.php?status=pending"><b><?= count($pending) ?></b><span>Da confermare</span></a>
  <div class="kpi"><b><?= $inHouse ?></b><span>Ospiti in casa</span></div>
  <div class="kpi"><b><?= $departures ?></b><span>Partenze oggi</span></div>
  <div class="kpi"><b><?= $occ ?>%</b><span>Occupazione 30 gg</span></div>
  <?php if ($monthRev > 0): ?><div class="kpi"><b><?= h(money($monthRev, false)) ?></b><span>Incasso mese</span></div><?php endif; ?>
</div>

<?php if ($pending): ?>
<section class="card">
  <h2>🔔 Da confermare</h2>
  <?php foreach ($pending as $b) include __DIR__ . '/inc/booking_row.php'; ?>
</section>
<?php endif; ?>

<section class="card">
  <h2>Arrivi prossimi 7 giorni</h2>
  <?php if (!$arrivals): ?><p class="muted">Nessun arrivo confermato.</p><?php endif; ?>
  <?php foreach ($arrivals as $b) include __DIR__ . '/inc/booking_row.php'; ?>
</section>

<section class="card">
  <div class="card-h"><h2>Ultime prenotazioni</h2><a href="booking.php?new=1" class="btn btn-primary btn-sm">+ Nuova</a></div>
  <?php foreach ($recent as $b) include __DIR__ . '/inc/booking_row.php'; ?>
  <p><a href="bookings.php">Tutte le prenotazioni →</a></p>
</section>
<?php admin_foot();
