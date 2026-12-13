<?php
/** Camere: testi IT/EN, ospiti, servizi, link iCal Booking.com; foto: carica, ordina, testi alternativi SEO. */
require __DIR__ . '/inc/boot.php';
require_admin();

function save_upload(array $f): ?string
{
    if ($f['error'] !== UPLOAD_ERR_OK || $f['size'] > 15 * 1024 * 1024) return null;
    $info = @getimagesize($f['tmp_name']);
    if (!$info || !in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) return null;
    $src = match ($info[2]) { IMAGETYPE_JPEG => imagecreatefromjpeg($f['tmp_name']), IMAGETYPE_PNG => imagecreatefrompng($f['tmp_name']), IMAGETYPE_WEBP => imagecreatefromwebp($f['tmp_name']) };
    if (!$src) return null;
    if ($info[2] === IMAGETYPE_JPEG && function_exists('exif_read_data')) {
        $o = @exif_read_data($f['tmp_name'])['Orientation'] ?? 1;
        if ($o == 3) $src = imagerotate($src, 180, 0); elseif ($o == 6) $src = imagerotate($src, -90, 0); elseif ($o == 8) $src = imagerotate($src, 90, 0);
    }
    $base = preg_replace('/[^a-z0-9]+/', '-', strtolower(pathinfo($f['name'], PATHINFO_FILENAME)));
    $base = trim(substr($base, 0, 50), '-') ?: 'foto';
    $name = $base . '-b-and-b-ravenna-' . substr(rand_token(3), 0, 6);
    $dir = APP_ROOT . '/uploads';
    if (!is_dir($dir)) mkdir($dir, 0755, true);
    $w0 = imagesx($src); $h0 = imagesy($src);
    foreach ([480, 960, 1600] as $w) {
        $nw = min($w, $w0); $nh = (int) round($h0 * $nw / $w0);
        $dst = imagecreatetruecolor($nw, $nh);
        imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w0, $h0);
        imagewebp($dst, "$dir/$name-$w.webp", 80);
        imagedestroy($dst);
    }
    imagedestroy($src);
    return $name;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    post_only();
    $act = $_POST['act'] ?? '';
    if ($act === 'room') {
        $id = (int) $_POST['id'];
        $am = implode(',', array_intersect(array_keys(amenity_defs()), (array) ($_POST['amenities'] ?? [])));
        $slug = trim(preg_replace('/[^a-z0-9]+/', '-', strtolower((string) $_POST['slug'])), '-') ?: 'camera-' . $id;
        $ical = trim((string) $_POST['ical_import_url']);
        if ($ical !== '' && !preg_match('#^https://#i', $ical)) { flash('Il link iCal deve iniziare con https://', 'err'); redirect('rooms.php#r' . $id); }
        q('UPDATE rooms SET slug=?, name_it=?, name_en=?, short_it=?, short_en=?, desc_it=?, desc_en=?, beds_it=?, beds_en=?, max_guests=?, base_guests=?, size_m2=?, amenities=?, ical_import_url=?, sort=?, active=? WHERE id=?', [
            $slug, trim($_POST['name_it']), trim($_POST['name_en']), trim($_POST['short_it']), trim($_POST['short_en']), $_POST['desc_it'], $_POST['desc_en'],
            trim($_POST['beds_it']), trim($_POST['beds_en']), max(1, (int) $_POST['max_guests']), max(1, (int) $_POST['base_guests']),
            ($_POST['size_m2'] ?? '') !== '' ? (int) $_POST['size_m2'] : null, $am, $ical ?: null, (int) $_POST['sort'], !empty($_POST['active']) ? 1 : 0, $id]);
        flash('Camera salvata.');
        redirect('rooms.php#r' . $id);
    }
    if ($act === 'add_room') {
        q("INSERT INTO rooms (slug, name_it, name_en, ical_token, base_price, sort, amenities) VALUES (?,?,?,?,?,?,?)", ['nuova-camera-' . substr(rand_token(2), 0, 4), 'Nuova camera', 'New room', rand_token(16), 75, 99, 'ac,bathroom,tv,wifi,parking']);
        flash('Camera aggiunta: completa i dati.');
        redirect('rooms.php#r' . db()->lastInsertId());
    }
    if ($act === 'upload') {
        $room = ($_POST['room_id'] ?? '') !== '' ? (int) $_POST['room_id'] : null;
        $n = 0;
        $files = $_FILES['photos'] ?? null;
        if ($files && is_array($files['name'])) {
            foreach ($files['name'] as $i => $nm) {
                $name = save_upload(['name' => $nm, 'tmp_name' => $files['tmp_name'][$i], 'error' => $files['error'][$i], 'size' => $files['size'][$i]]);
                if ($name) { q('INSERT INTO photos (room_id, file, is_upload, alt_it, alt_en, in_gallery, sort) VALUES (?,?,1,?,?,1,?)', [$room, $name, trim((string) $_POST['alt_it']) ?: 'B&B Il Quercetino di Momo a Ravenna', trim((string) $_POST['alt_en']) ?: 'Il Quercetino di Momo B&B in Ravenna', 200 + $n]); $n++; }
            }
        }
        flash($n ? "$n foto caricate." : 'Nessuna foto valida (JPG, PNG o WEBP, max 15 MB).', $n ? 'ok' : 'err');
        redirect('rooms.php#foto');
    }
    if ($act === 'photos') {
        foreach ((array) ($_POST['ph'] ?? []) as $pid => $p) {
            q('UPDATE photos SET room_id = ?, alt_it = ?, alt_en = ?, sort = ?, in_gallery = ? WHERE id = ?', [($p['room_id'] ?? '') !== '' ? (int) $p['room_id'] : null, trim($p['alt_it']), trim($p['alt_en']), (int) $p['sort'], !empty($p['in_gallery']) ? 1 : 0, (int) $pid]);
        }
        flash('Foto aggiornate.');
        redirect('rooms.php#foto');
    }
    if ($act === 'del_photo') {
        $p = q1('SELECT * FROM photos WHERE id = ?', [(int) $_POST['id']]);
        if ($p) {
            if ($p['is_upload']) foreach ([480, 960, 1600] as $w) @unlink(APP_ROOT . '/uploads/' . basename($p['file']) . "-$w.webp");
            q('DELETE FROM photos WHERE id = ?', [$p['id']]);
        }
        flash('Foto eliminata.');
        redirect('rooms.php#foto');
    }
}

$rooms = qall('SELECT * FROM rooms ORDER BY sort, id');
$photos = qall('SELECT * FROM photos ORDER BY sort, id');
admin_head('Camere e foto', 'rooms');
?>
<div class="card-h"><h1>Camere</h1><form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="act" value="add_room"><button class="btn btn-ghost btn-sm">+ Aggiungi camera</button></form></div>
<p class="muted">I prezzi si impostano in <a href="prices.php">Prezzi</a>.</p>

<?php foreach ($rooms as $r): $am = explode(',', (string) $r['amenities']); ?>
<details class="card" id="r<?= (int) $r['id'] ?>"<?= count($rooms) === 1 ? ' open' : '' ?>>
  <summary><b><?= h($r['name_it']) ?></b> <?= $r['active'] ? '' : '<span class="badge">nascosta</span>' ?> <small class="muted">· max <?= (int) $r['max_guests'] ?> ospiti</small></summary>
  <form method="post" class="form grid-form">
    <?= csrf_field() ?><input type="hidden" name="act" value="room"><input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
    <label>Nome (IT)<input name="name_it" value="<?= h($r['name_it']) ?>" required></label>
    <label>Name (EN)<input name="name_en" value="<?= h($r['name_en']) ?>" required></label>
    <label class="full">Indirizzo pagina (slug)<input name="slug" value="<?= h($r['slug']) ?>"><small class="muted"><?= h(route_url('rooms', 'it', $r['slug'])) ?></small></label>
    <label>Frase breve (IT)<input name="short_it" value="<?= h($r['short_it']) ?>" maxlength="255"></label>
    <label>Short text (EN)<input name="short_en" value="<?= h($r['short_en']) ?>" maxlength="255"></label>
    <label>Descrizione (IT, HTML semplice)<textarea name="desc_it" rows="6"><?= h($r['desc_it']) ?></textarea></label>
    <label>Description (EN)<textarea name="desc_en" rows="6"><?= h($r['desc_en']) ?></textarea></label>
    <label>Letti (IT)<input name="beds_it" value="<?= h($r['beds_it']) ?>"></label>
    <label>Beds (EN)<input name="beds_en" value="<?= h($r['beds_en']) ?>"></label>
    <label>Ospiti massimi<input type="number" name="max_guests" min="1" max="10" value="<?= (int) $r['max_guests'] ?>"></label>
    <label>Ospiti inclusi nel prezzo<input type="number" name="base_guests" min="1" max="10" value="<?= (int) $r['base_guests'] ?>"></label>
    <label>Metri quadri<input type="number" name="size_m2" value="<?= h($r['size_m2']) ?>"></label>
    <label>Ordine<input type="number" name="sort" value="<?= (int) $r['sort'] ?>"></label>
    <fieldset class="full checks"><legend>Servizi in camera</legend>
      <?php foreach (amenity_defs() as $k => $d): ?><label class="check"><input type="checkbox" name="amenities[]" value="<?= h($k) ?>"<?= in_array($k, $am, true) ? ' checked' : '' ?>> <?= h($d[1]) ?></label><?php endforeach; ?>
    </fieldset>
    <div class="full ical-box">
      <h3>Sincronizza con Booking.com / Airbnb</h3>
      <p class="small">1) <b>Esporta</b>: copia questo link e incollalo su Booking.com (Calendario → Sincronizza calendari → Importa calendario). Così le prenotazioni del sito bloccano le date su Booking.</p>
      <input readonly value="<?= h(base_url() . '/ical/' . $r['ical_token'] . '.ics') ?>" onclick="this.select()">
      <p class="small">2) <b>Importa</b>: incolla qui il link iCal che ti dà Booking.com (Esporta calendario). Le date occupate su Booking si chiudono da sole sul sito.</p>
      <input name="ical_import_url" value="<?= h($r['ical_import_url']) ?>" placeholder="https://admin.booking.com/hotel/hoteladmin/ical.html?t=…">
      <?php if ($r['ical_synced_at']): ?><p class="small muted">Ultima sincronizzazione: <?= h(date('d/m/Y H:i', strtotime($r['ical_synced_at']))) ?></p><?php endif; ?>
    </div>
    <label class="check"><input type="checkbox" name="active" value="1"<?= $r['active'] ? ' checked' : '' ?>> Visibile e prenotabile</label>
    <div class="full"><button class="btn btn-primary">Salva camera</button></div>
  </form>
</details>
<?php endforeach; ?>

<h2 id="foto">Foto</h2>
<section class="card">
  <form method="post" enctype="multipart/form-data" class="form grid-form">
    <?= csrf_field() ?><input type="hidden" name="act" value="upload">
    <label class="full">Carica foto (anche più di una)<input type="file" name="photos[]" accept="image/jpeg,image/png,image/webp" multiple required></label>
    <label>Camera<select name="room_id"><option value="">Solo galleria (giardino, esterni…)</option><?php foreach ($rooms as $r): ?><option value="<?= (int) $r['id'] ?>"><?= h($r['name_it']) ?></option><?php endforeach; ?></select></label>
    <span></span>
    <label>Descrizione foto (IT) – aiuta Google<input name="alt_it" placeholder="Es. Camera matrimoniale con bagno privato a Ravenna"></label>
    <label>Description (EN)<input name="alt_en"></label>
    <div class="full"><button class="btn btn-primary">Carica</button> <span class="small muted">Le foto vengono ridimensionate e convertite in WebP automaticamente.</span></div>
  </form>
</section>

<form method="post" class="photo-grid">
  <?= csrf_field() ?><input type="hidden" name="act" value="photos">
  <?php foreach ($photos as $p): ?>
    <div class="ph">
      <img src="<?= h(photo_url($p, 480)) ?>" alt="" loading="lazy">
      <select name="ph[<?= (int) $p['id'] ?>][room_id]"><option value="">Galleria</option><?php foreach ($rooms as $r): ?><option value="<?= (int) $r['id'] ?>"<?= (int) $p['room_id'] === (int) $r['id'] ? ' selected' : '' ?>><?= h($r['name_it']) ?></option><?php endforeach; ?></select>
      <input name="ph[<?= (int) $p['id'] ?>][alt_it]" value="<?= h($p['alt_it']) ?>" placeholder="Descrizione IT">
      <input name="ph[<?= (int) $p['id'] ?>][alt_en]" value="<?= h($p['alt_en']) ?>" placeholder="Description EN">
      <div class="ph-row"><label>Ordine <input type="number" name="ph[<?= (int) $p['id'] ?>][sort]" value="<?= (int) $p['sort'] ?>"></label><label class="check"><input type="checkbox" name="ph[<?= (int) $p['id'] ?>][in_gallery]" value="1"<?= $p['in_gallery'] ? ' checked' : '' ?>> galleria</label></div>
      <button class="btn btn-danger btn-xs" form="del<?= (int) $p['id'] ?>" onclick="return confirm('Eliminare questa foto?')">Elimina</button>
    </div>
  <?php endforeach; ?>
  <div class="sticky-save"><button class="btn btn-primary">Salva foto</button></div>
</form>
<?php foreach ($photos as $p): ?><form method="post" id="del<?= (int) $p['id'] ?>" hidden><?= csrf_field() ?><input type="hidden" name="act" value="del_photo"><input type="hidden" name="id" value="<?= (int) $p['id'] ?>"></form><?php endforeach; ?>
<?php admin_foot();
