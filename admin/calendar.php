<?php
/** Calendario a righe (camere × giorni) + chiusure manuali + sincronizzazione Booking.com/Airbnb. */
require __DIR__ . '/inc/boot.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    post_only();
    $act = $_POST['act'] ?? '';
    if ($act === 'block') {
        $from = (string) $_POST['from']; $to = (string) $_POST['to'];
        $roomIds = $_POST['room_ids'] ?? [];
        if (valid_ymd($from) && valid_ymd($to) && $to > $from && $roomIds) {
            foreach ((array) $roomIds as $rid) q("INSERT INTO blocks (room_id, date_from, date_to, reason, source) VALUES (?,?,?,?, 'manual')", [(int) $rid, $from, $to, trim((string) $_POST['reason']) ?: 'Chiuso']);
            flash('Date chiuse.');
        } else flash('Date non valide (la data "fino al" è il giorno di riapertura).', 'err');
    }
    if ($act === 'unblock') { q("DELETE FROM blocks WHERE id = ? AND source = 'manual'", [(int) $_POST['id']]); flash('Chiusura rimossa.'); }
    if ($act === 'sync') {
        $msgs = [];
        foreach (qall("SELECT * FROM rooms WHERE ical_import_url IS NOT NULL AND ical_import_url <> ''") as $r) {
            $res = room_ical_import($r);
            $msgs[] = $r['name_it'] . ': ' . ($res['ok'] ? $res['count'] . ' periodi importati' : $res['error']);
        }
        flash($msgs ? implode(' · ', $msgs) : 'Nessun calendario esterno configurato (Camere → link iCal).', $msgs ? 'ok' : 'warn');
    }
    redirect('calendar.php?m=' . urlencode((string) ($_GET['m'] ?? date('Y-m'))));
}

$m = preg_match('/^\d{4}-\d{2}$/', (string) ($_GET['m'] ?? '')) ? $_GET['m'] : date('Y-m');
$first = $m . '-01';
$days = (int) date('t', strtotime($first));
$last = date('Y-m-d', strtotime($first . " +$days days"));
$rooms = rooms_active();
$bk = qall("SELECT b.id, b.room_id, b.checkin, b.checkout, b.status, b.first_name, b.last_name, b.source FROM bookings b WHERE b.status IN ('pending','confirmed') AND b.checkin < ? AND b.checkout > ?", [$last, $first]);
$bl = qall('SELECT * FROM blocks WHERE date_from < ? AND date_to > ?', [$last, $first]);
$cells = [];
foreach ($bk as $b) foreach (nights_list(max($b['checkin'], $first), min($b['checkout'], $last)) as $d) $cells[$b['room_id']][$d] = ['t' => $b['status'], 'id' => $b['id'], 'label' => $b['first_name'] . ' ' . mb_substr($b['last_name'], 0, 1) . '.', 'start' => $d === $b['checkin']];
foreach ($bl as $x) foreach (nights_list(max($x['date_from'], $first), min($x['date_to'], $last)) as $d) $cells[$x['room_id']][$d] = ['t' => $x['source'] === 'ical' ? 'ical' : 'block', 'label' => $x['reason'], 'start' => $d === $x['date_from']];
$prev = date('Y-m', strtotime($first . ' -1 month'));
$next = date('Y-m', strtotime($first . ' +1 month'));
$mesi = ['Gennaio','Febbraio','Marzo','Aprile','Maggio','Giugno','Luglio','Agosto','Settembre','Ottobre','Novembre','Dicembre'];
$wd = ['D','L','M','M','G','V','S'];
admin_head('Calendario', 'calendar');
?>
<div class="card-h"><h1>Calendario</h1>
  <form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="act" value="sync"><button class="btn btn-ghost btn-sm">↻ Sincronizza Booking/Airbnb</button></form>
</div>
<div class="cal-head">
  <a class="btn btn-ghost btn-sm" href="?m=<?= $prev ?>">‹</a>
  <h2><?= $mesi[(int) substr($m, 5, 2) - 1] . ' ' . substr($m, 0, 4) ?></h2>
  <a class="btn btn-ghost btn-sm" href="?m=<?= $next ?>">›</a>
  <a class="btn btn-ghost btn-sm" href="?m=<?= date('Y-m') ?>">Oggi</a>
</div>
<div class="tl-wrap">
<table class="tl">
  <thead><tr><th class="tl-room">Camera</th>
  <?php for ($i = 1; $i <= $days; $i++): $d = sprintf('%s-%02d', $m, $i); $w = (int) date('w', strtotime($d)); ?>
    <th class="<?= $d === date('Y-m-d') ? 'today' : '' ?><?= in_array($w, [0, 6]) ? ' we' : '' ?>"><small><?= $wd[$w] ?></small><?= $i ?></th>
  <?php endfor; ?></tr></thead>
  <tbody>
  <?php foreach ($rooms as $r): ?>
    <tr><th class="tl-room"><?= h($r['name_it']) ?></th>
    <?php for ($i = 1; $i <= $days; $i++): $d = sprintf('%s-%02d', $m, $i); $c = $cells[$r['id']][$d] ?? null; ?>
      <?php if ($c && isset($c['id'])): ?>
        <td class="c-<?= h($c['t']) ?>"><a href="booking.php?id=<?= (int) $c['id'] ?>" title="<?= h($c['label']) ?>"><?= $c['start'] || $i === 1 ? h($c['label']) : '' ?></a></td>
      <?php elseif ($c): ?>
        <td class="c-<?= h($c['t']) ?>" title="<?= h($c['label']) ?>"><span><?= $c['start'] || $i === 1 ? ($c['t'] === 'ical' ? 'Booking' : '✕') : '' ?></span></td>
      <?php else: ?>
        <td class="c-free"><a href="booking.php?new=1&amp;room=<?= (int) $r['id'] ?>&amp;in=<?= $d ?>&amp;out=<?= date('Y-m-d', strtotime($d . ' +1 day')) ?>" title="Nuova prenotazione dal <?= $d ?>">+</a></td>
      <?php endif; ?>
    <?php endfor; ?></tr>
  <?php endforeach; ?>
  </tbody>
</table>
</div>
<p class="legend small"><span class="lg c-confirmed"></span> Confermata <span class="lg c-pending"></span> Da confermare <span class="lg c-ical"></span> Booking/Airbnb (iCal) <span class="lg c-block"></span> Chiuso</p>

<div class="grid2">
<section class="card">
  <h2>Chiudi delle date</h2>
  <form method="post" class="form">
    <?= csrf_field() ?><input type="hidden" name="act" value="block">
    <div class="row2"><label>Dal (prima notte)<input type="date" name="from" required></label><label>Fino al (riapertura)<input type="date" name="to" required></label></div>
    <fieldset class="checks"><?php foreach ($rooms as $r): ?><label class="check"><input type="checkbox" name="room_ids[]" value="<?= (int) $r['id'] ?>" checked> <?= h($r['name_it']) ?></label><?php endforeach; ?></fieldset>
    <label>Motivo<input name="reason" placeholder="Ferie, lavori, uso personale…"></label>
    <button class="btn btn-primary">Chiudi date</button>
  </form>
</section>
<section class="card">
  <h2>Chiusure attive</h2>
  <?php $act = qall("SELECT bl.*, r.name_it FROM blocks bl JOIN rooms r ON r.id = bl.room_id WHERE bl.source = 'manual' AND bl.date_to >= CURDATE() ORDER BY bl.date_from"); ?>
  <?php if (!$act): ?><p class="muted">Nessuna.</p><?php endif; ?>
  <?php foreach ($act as $x): ?>
    <form method="post" class="brow"><?= csrf_field() ?><input type="hidden" name="act" value="unblock"><input type="hidden" name="id" value="<?= (int) $x['id'] ?>">
      <span class="brow-main"><b><?= h($x['name_it']) ?></b><small><?= h(fmt_date($x['date_from'], 'it', false)) ?> → <?= h(fmt_date($x['date_to'], 'it', false)) ?> · <?= h($x['reason']) ?></small></span>
      <button class="btn btn-ghost btn-sm">Riapri</button>
    </form>
  <?php endforeach; ?>
</section>
</div>
<?php admin_foot();
