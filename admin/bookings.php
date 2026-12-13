<?php
require __DIR__ . '/inc/boot.php';
require_admin();
$status = (string) ($_GET['status'] ?? '');
$when = (string) ($_GET['when'] ?? 'future');
$s = trim((string) ($_GET['s'] ?? ''));
$where = []; $p = [];
if (in_array($status, ['pending', 'confirmed', 'cancelled', 'rejected'], true)) { $where[] = 'b.status = ?'; $p[] = $status; }
if ($when === 'future') { $where[] = 'b.checkout >= CURDATE()'; }
elseif ($when === 'past') { $where[] = 'b.checkout < CURDATE()'; }
if ($s !== '') { $where[] = '(b.code LIKE ? OR b.first_name LIKE ? OR b.last_name LIKE ? OR b.phone LIKE ? OR b.email LIKE ?)'; array_push($p, "%$s%", "%$s%", "%$s%", "%$s%", "%$s%"); }
$sql = 'SELECT b.*, r.name_it AS room_name_it, r.name_en AS room_name_en FROM bookings b JOIN rooms r ON r.id = b.room_id'
    . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . ' ORDER BY ' . ($when === 'past' ? 'b.checkin DESC' : 'b.checkin ASC') . ' LIMIT 300';
$list = qall($sql, $p);

if (isset($_GET['csv'])) {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="prenotazioni-' . date('Y-m-d') . '.csv"');
    $o = fopen('php://output', 'w');
    fwrite($o, "\xEF\xBB\xBF");
    fputcsv($o, ['Codice', 'Stato', 'Camera', 'Arrivo', 'Partenza', 'Notti', 'Adulti', 'Bambini', 'Animale', 'Nome', 'Cognome', 'Telefono', 'Email', 'Paese', 'Totale', 'Fonte', 'Creata'], ';');
    foreach ($list as $b) fputcsv($o, [$b['code'], $b['status'], $b['room_name_it'], $b['checkin'], $b['checkout'], $b['nights'], $b['adults'], $b['children'], $b['pets'] ? 'si' : '', $b['first_name'], $b['last_name'], $b['phone'], $b['email'], $b['country'], number_format((float) $b['total'], 2, ',', ''), $b['source'], $b['created_at']], ';');
    exit;
}
admin_head('Prenotazioni', 'bookings');
$qs = fn(array $x) => '?' . http_build_query(array_merge(['status' => $status, 'when' => $when, 's' => $s], $x));
?>
<div class="card-h"><h1>Prenotazioni</h1><a class="btn btn-primary btn-sm" href="booking.php?new=1">+ Nuova</a></div>
<div class="tabs">
  <?php foreach (['' => 'Tutte', 'pending' => 'Da confermare', 'confirmed' => 'Confermate', 'cancelled' => 'Annullate', 'rejected' => 'Rifiutate'] as $k => $l): ?>
    <a href="<?= h($qs(['status' => $k])) ?>" class="<?= $status === $k ? 'on' : '' ?>"><?= h($l) ?></a>
  <?php endforeach; ?>
</div>
<form class="filters" method="get">
  <input type="hidden" name="status" value="<?= h($status) ?>">
  <input type="search" name="s" value="<?= h($s) ?>" placeholder="Cerca nome, telefono, codice…">
  <select name="when" onchange="this.form.submit()">
    <option value="future"<?= $when === 'future' ? ' selected' : '' ?>>Prossime e in corso</option>
    <option value="past"<?= $when === 'past' ? ' selected' : '' ?>>Passate</option>
    <option value="all"<?= $when === 'all' ? ' selected' : '' ?>>Tutte le date</option>
  </select>
  <button class="btn btn-ghost btn-sm">Cerca</button>
  <a class="btn btn-ghost btn-sm" href="<?= h($qs(['csv' => 1])) ?>">⬇ Excel/CSV</a>
</form>
<section class="card">
  <?php if (!$list): ?><p class="muted">Nessuna prenotazione.</p><?php endif; ?>
  <?php foreach ($list as $b) include __DIR__ . '/inc/booking_row.php'; ?>
</section>
<?php admin_foot();
