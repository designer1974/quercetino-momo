<?php
require __DIR__ . '/inc/boot.php';
require_admin();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    post_only();
    if (($_POST['act'] ?? '') === 'add' && trim((string) $_POST['text']) !== '') {
        q('INSERT INTO reviews (name, country, rating, text, review_date, source, active) VALUES (?,?,?,?,?,?,1)', [
            trim((string) $_POST['name']) ?: 'Ospite', trim((string) $_POST['country']), max(1, min(5, (int) $_POST['rating'])), trim((string) $_POST['text']),
            valid_ymd((string) $_POST['review_date']) ? $_POST['review_date'] : null, trim((string) $_POST['source'])]);
        flash('Recensione aggiunta.');
    }
    if (($_POST['act'] ?? '') === 'toggle') { q('UPDATE reviews SET active = 1 - active WHERE id = ?', [(int) $_POST['id']]); }
    if (($_POST['act'] ?? '') === 'del') { q('DELETE FROM reviews WHERE id = ?', [(int) $_POST['id']]); flash('Eliminata.'); }
    if (($_POST['act'] ?? '') === 'rating') {
        foreach (['rating_value', 'rating_label', 'rating_source', 'rating_count', 'link_booking'] as $k) set_setting($k, trim((string) ($_POST[$k] ?? '')));
        flash('Valutazione aggiornata.');
    }
    redirect('reviews.php');
}
$list = qall('SELECT * FROM reviews ORDER BY review_date DESC, id DESC');
admin_head('Recensioni', 'reviews');
?>
<h1>Recensioni</h1>
<p class="muted">Inserisci solo recensioni vere di ospiti reali (copiate da Booking, Google o ricevute direttamente), con il permesso dell'ospite.</p>
<section class="card">
  <h2>Valutazione mostrata in home</h2>
  <form method="post" class="form grid-form"><?= csrf_field() ?><input type="hidden" name="act" value="rating">
    <label>Voto (es. 7,9 – vuoto per nascondere)<input name="rating_value" value="<?= h(setting('rating_value')) ?>"></label>
    <label>Giudizio<input name="rating_label" value="<?= h(setting('rating_label')) ?>"></label>
    <label>Sito<input name="rating_source" value="<?= h(setting('rating_source')) ?>"></label>
    <label>N. recensioni<input name="rating_count" value="<?= h(setting('rating_count')) ?>"></label>
    <label class="full">Link pagina Booking.com<input name="link_booking" value="<?= h(setting('link_booking')) ?>" placeholder="https://www.booking.com/hotel/it/il-quercetino-di-momo.it.html"></label>
    <div><button class="btn btn-ghost btn-sm">Salva</button></div>
  </form>
</section>
<section class="card">
  <h2>Aggiungi recensione</h2>
  <form method="post" class="form grid-form"><?= csrf_field() ?><input type="hidden" name="act" value="add">
    <label>Nome<input name="name" required></label>
    <label>Paese<input name="country"></label>
    <label>Stelle<select name="rating"><?php for ($i = 5; $i >= 1; $i--): ?><option><?= $i ?></option><?php endfor; ?></select></label>
    <label>Data<input type="date" name="review_date"></label>
    <label>Fonte<input name="source" placeholder="Booking.com, Google…"></label>
    <span></span>
    <label class="full">Testo<textarea name="text" rows="3" required></textarea></label>
    <div><button class="btn btn-primary">Aggiungi</button></div>
  </form>
</section>
<section class="card">
  <?php if (!$list): ?><p class="muted">Ancora nessuna recensione.</p><?php endif; ?>
  <?php foreach ($list as $r): ?>
    <div class="brow">
      <span class="brow-main"><b><?= str_repeat('★', (int) $r['rating']) ?> <?= h($r['name']) ?></b> <?= $r['active'] ? '' : '<span class="badge">nascosta</span>' ?><small><?= h(mb_strimwidth($r['text'], 0, 140, '…')) ?></small></span>
      <form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="act" value="toggle"><input type="hidden" name="id" value="<?= (int) $r['id'] ?>"><button class="btn btn-ghost btn-xs"><?= $r['active'] ? 'Nascondi' : 'Mostra' ?></button></form>
      <form method="post" class="inline" onsubmit="return confirm('Eliminare?')"><?= csrf_field() ?><input type="hidden" name="act" value="del"><input type="hidden" name="id" value="<?= (int) $r['id'] ?>"><button class="btn btn-danger btn-xs">✕</button></form>
    </div>
  <?php endforeach; ?>
</section>
<?php admin_foot();
