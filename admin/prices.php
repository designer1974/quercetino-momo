<?php
/** Prezzi: prezzo base per camera, stagioni (alta/bassa/eventi), supplementi, sconto diretto. */
require __DIR__ . '/inc/boot.php';
require_admin();
$num = fn($v) => (float) str_replace(',', '.', (string) $v);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    post_only();
    $act = $_POST['act'] ?? '';
    if ($act === 'base') {
        foreach ((array) ($_POST['room'] ?? []) as $rid => $v) q('UPDATE rooms SET base_price = ?, extra_guest_price = ? WHERE id = ?', [$num($v['base']), $num($v['extra']), (int) $rid]);
        foreach (['cleaning_fee', 'pet_fee', 'direct_discount', 'tourist_tax'] as $k) set_setting($k, (string) $num($_POST[$k] ?? 0));
        set_setting('min_nights', (string) max(1, (int) $_POST['min_nights']));
        set_setting('max_nights', (string) max(1, (int) $_POST['max_nights']));
        set_setting('cancel_policy_it', trim((string) $_POST['cancel_policy_it']));
        set_setting('cancel_policy_en', trim((string) $_POST['cancel_policy_en']));
        set_setting('prices_confirmed', !empty($_POST['prices_confirmed']) ? '1' : '0');
        set_setting('auto_confirm', !empty($_POST['auto_confirm']) ? '1' : '0');
        flash('Prezzi salvati.');
    }
    if ($act === 'season') {
        $f = (string) $_POST['date_from']; $t = (string) $_POST['date_to'];
        if (valid_ymd($f) && valid_ymd($t) && $t >= $f && $num($_POST['price']) > 0) {
            q('INSERT INTO seasons (name, room_id, date_from, date_to, price, min_nights) VALUES (?,?,?,?,?,?)', [trim((string) $_POST['name']) ?: 'Stagione', ($_POST['room_id'] ?? '') !== '' ? (int) $_POST['room_id'] : null, $f, $t, $num($_POST['price']), max(1, (int) $_POST['min_nights'])]);
            flash('Stagione aggiunta.');
        } else flash('Controlla date e prezzo.', 'err');
    }
    if ($act === 'del_season') { q('DELETE FROM seasons WHERE id = ?', [(int) $_POST['id']]); flash('Stagione eliminata.'); }
    redirect('prices.php');
}
$rooms = qall('SELECT * FROM rooms ORDER BY sort, id');
$seasons = qall('SELECT s.*, r.name_it FROM seasons s LEFT JOIN rooms r ON r.id = s.room_id WHERE s.date_to >= CURDATE() - INTERVAL 30 DAY ORDER BY s.date_from');
admin_head('Prezzi', 'prices');
?>
<h1>Prezzi</h1>
<?php if (!prices_visible()): ?><p class="alert warn">⚠️ I prezzi sono nascosti sul sito: gli ospiti inviano la richiesta e tu confermi il prezzo. Quando i prezzi sono giusti, spunta “Prezzi confermati”.</p><?php endif; ?>
<form method="post" class="card form">
  <?= csrf_field() ?><input type="hidden" name="act" value="base">
  <h2>Prezzo base a notte</h2>
  <div class="table-like">
    <?php foreach ($rooms as $r): ?>
      <div class="row3"><b><?= h($r['name_it']) ?></b>
        <label>€ / notte<input name="room[<?= (int) $r['id'] ?>][base]" inputmode="decimal" value="<?= h(rtrim(rtrim(number_format((float) $r['base_price'], 2, ',', ''), '0'), ',')) ?>"></label>
        <label>€ ospite extra / notte<input name="room[<?= (int) $r['id'] ?>][extra]" inputmode="decimal" value="<?= h(rtrim(rtrim(number_format((float) $r['extra_guest_price'], 2, ',', ''), '0'), ',')) ?>"></label>
      </div>
    <?php endforeach; ?>
  </div>
  <h2>Supplementi e regole</h2>
  <div class="grid-form">
    <label>Pulizia finale (€ a soggiorno)<input name="cleaning_fee" inputmode="decimal" value="<?= h(setting('cleaning_fee', '0')) ?>"></label>
    <label>Supplemento animale (€ a soggiorno)<input name="pet_fee" inputmode="decimal" value="<?= h(setting('pet_fee', '0')) ?>"></label>
    <label>Sconto prenotazione diretta (%)<input name="direct_discount" inputmode="decimal" value="<?= h(setting('direct_discount', '0')) ?>"></label>
    <label>Imposta di soggiorno (€ persona/notte, solo informativa)<input name="tourist_tax" inputmode="decimal" value="<?= h(setting('tourist_tax', '0')) ?>"></label>
    <label>Notti minime<input type="number" name="min_nights" min="1" value="<?= h(setting('min_nights', '1')) ?>"></label>
    <label>Notti massime<input type="number" name="max_nights" min="1" value="<?= h(setting('max_nights', '30')) ?>"></label>
    <label class="full">Politica di cancellazione (IT)<input name="cancel_policy_it" value="<?= h(setting('cancel_policy_it')) ?>"></label>
    <label class="full">Cancellation policy (EN)<input name="cancel_policy_en" value="<?= h(setting('cancel_policy_en')) ?>"></label>
  </div>
  <label class="check big"><input type="checkbox" name="prices_confirmed" value="1"<?= prices_visible() ? ' checked' : '' ?>> <b>Prezzi confermati</b>: mostra i prezzi sul sito e nel calendario</label>
  <label class="check big"><input type="checkbox" name="auto_confirm" value="1"<?= setting('auto_confirm') === '1' ? ' checked' : '' ?>> Conferma automatica (le prenotazioni dal sito sono subito confermate)</label>
  <button class="btn btn-primary">Salva prezzi</button>
</form>

<section class="card">
  <h2>Stagioni e periodi speciali</h2>
  <p class="small muted">Esempi: Alta stagione (luglio–agosto), Ponti e festività, Eventi a Ravenna, Bassa stagione. Il prezzo della stagione sostituisce quello base nelle notti del periodo.</p>
  <?php foreach ($seasons as $s): ?>
    <form method="post" class="brow"><?= csrf_field() ?><input type="hidden" name="act" value="del_season"><input type="hidden" name="id" value="<?= (int) $s['id'] ?>">
      <span class="brow-main"><b><?= h($s['name']) ?> · <?= h(money($s['price'])) ?>/notte</b><small><?= h(fmt_date($s['date_from'], 'it', false)) ?> → <?= h(fmt_date($s['date_to'], 'it', false)) ?> · <?= h($s['name_it'] ?: 'tutte le camere') ?><?= $s['min_nights'] > 1 ? ' · min ' . (int) $s['min_nights'] . ' notti' : '' ?></small></span>
      <button class="btn btn-ghost btn-sm" onclick="return confirm('Eliminare?')">Elimina</button>
    </form>
  <?php endforeach; ?>
  <form method="post" class="form grid-form mt">
    <?= csrf_field() ?><input type="hidden" name="act" value="season">
    <label>Nome<input name="name" placeholder="Alta stagione" required></label>
    <label>Camera<select name="room_id"><option value="">Tutte</option><?php foreach ($rooms as $r): ?><option value="<?= (int) $r['id'] ?>"><?= h($r['name_it']) ?></option><?php endforeach; ?></select></label>
    <label>Dal<input type="date" name="date_from" required></label>
    <label>Al (ultima notte)<input type="date" name="date_to" required></label>
    <label>€ / notte<input name="price" inputmode="decimal" required></label>
    <label>Notti minime<input type="number" name="min_nights" min="1" value="1"></label>
    <div class="full"><button class="btn btn-primary">+ Aggiungi stagione</button></div>
  </form>
</section>
<?php admin_foot();
