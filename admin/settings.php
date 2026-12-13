<?php
require __DIR__ . '/inc/boot.php';
$aid = require_admin();
$fields = [
    'Struttura' => [
        'biz_name' => 'Nome', 'biz_street' => 'Via e numero', 'biz_zip' => 'CAP', 'biz_city' => 'Città', 'biz_province' => 'Provincia',
        'biz_phone' => 'Telefono', 'biz_whatsapp' => 'WhatsApp (per i clienti)', 'biz_email' => 'Email pubblica',
        'biz_cin' => 'Codice CIN', 'biz_cir' => 'Codice CIR regionale',
        'biz_lat' => 'Latitudine (es. 44.4567)', 'biz_lng' => 'Longitudine (es. 12.1987)',
    ],
    'Orari' => ['checkin_from' => 'Check-in dalle', 'checkin_to' => 'Check-in fino alle', 'checkout_until' => 'Check-out entro le'],
    'Prenotazioni' => ['owner_email' => 'Email che riceve le prenotazioni', 'mail_from' => 'Mittente email (es. noreply@devoo.it)'],
    'Social e link' => ['link_google_review' => 'Link “lascia una recensione” Google (Business Profile → Chiedi recensioni)', 'link_google' => 'Scheda Google (link)', 'link_facebook' => 'Facebook', 'link_instagram' => 'Instagram'],
];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    post_only();
    if (($_POST['act'] ?? '') === 'save') {
        foreach ($fields as $group) foreach ($group as $k => $l) set_setting($k, trim((string) ($_POST[$k] ?? '')));
        set_setting('pets_allowed', !empty($_POST['pets_allowed']) ? '1' : '0');
        $dist = [];
        foreach ((array) ($_POST['dist'] ?? []) as $d) if (trim($d['it'] ?? '') !== '' && trim($d['km'] ?? '') !== '') $dist[] = ['it' => trim($d['it']), 'en' => trim($d['en']), 'km' => trim($d['km']), 'icon' => $d['icon'] ?: 'car'];
        set_setting('distances', json_encode($dist, JSON_UNESCAPED_UNICODE));
        $hours = [];
        for ($d = 1; $d <= 7; $d++) {
            $r = $_POST['h'][$d] ?? [];
            $hours[$d] = [];
            if (!empty($r['closed'])) continue;
            foreach ([['o1', 'c1'], ['o2', 'c2']] as [$o, $c]) {
                $ov = trim((string) ($r[$o] ?? '')); $cv = trim((string) ($r[$c] ?? ''));
                if (preg_match('/^\d{2}:\d{2}$/', $ov) && preg_match('/^\d{2}:\d{2}$/', $cv) && $cv > $ov) $hours[$d][] = [$ov, $cv];
            }
        }
        set_setting('hours', json_encode($hours));
        flash('Impostazioni salvate.');
    }
    if (($_POST['act'] ?? '') === 'password') {
        $a = q1('SELECT * FROM admins WHERE id = ?', [$aid]);
        if (!password_verify((string) $_POST['old'], $a['pass_hash'])) flash('Password attuale errata.', 'err');
        elseif (strlen((string) $_POST['new']) < 8) flash('La nuova password deve avere almeno 8 caratteri.', 'err');
        else { q('UPDATE admins SET pass_hash = ? WHERE id = ?', [password_hash((string) $_POST['new'], PASSWORD_DEFAULT), $aid]); flash('Password cambiata.'); }
    }
    redirect('settings.php');
}
$dist = distances();
$dist[] = ['it' => '', 'en' => '', 'km' => '', 'icon' => 'car'];
$dist[] = ['it' => '', 'en' => '', 'km' => '', 'icon' => 'car'];
admin_head('Impostazioni', 'settings');
?>
<h1>Impostazioni</h1>
<form method="post" class="form">
  <?= csrf_field() ?><input type="hidden" name="act" value="save">
  <?php foreach ($fields as $g => $group): ?>
  <section class="card"><h2><?= h($g) ?></h2><div class="grid-form">
    <?php foreach ($group as $k => $l): ?><label><?= h($l) ?><input name="<?= h($k) ?>" value="<?= h(setting($k)) ?>"></label><?php endforeach; ?>
    <?php if ($g === 'Struttura'): ?><p class="full small muted">Le coordinate le trovi su Google Maps: tieni premuto sul punto esatto e copia i due numeri. Servono a Google per la posizione precisa.</p>
    <label class="check full"><input type="checkbox" name="pets_allowed" value="1"<?= setting('pets_allowed', '1') === '1' ? ' checked' : '' ?>> Animali ammessi</label><?php endif; ?>
  </div></section>
  <?php endforeach; ?>
  <section class="card" id="orari"><h2>Orari reception (barra “Aperto/Chiuso”, home, Google)</h2>
    <p class="small muted">Le prenotazioni online restano sempre aperte. Lascia vuota la seconda fascia se non serve.</p>
    <?php $dn = day_names('it'); foreach (hours_get() as $d => $rg): ?>
      <div class="hrow">
        <b><?= h($dn[$d]) ?></b>
        <input type="time" name="h[<?= $d ?>][o1]" value="<?= h($rg[0][0] ?? '') ?>"> – <input type="time" name="h[<?= $d ?>][c1]" value="<?= h($rg[0][1] ?? '') ?>">
        <span class="muted">e</span>
        <input type="time" name="h[<?= $d ?>][o2]" value="<?= h($rg[1][0] ?? '') ?>"> – <input type="time" name="h[<?= $d ?>][c2]" value="<?= h($rg[1][1] ?? '') ?>">
        <label class="check"><input type="checkbox" name="h[<?= $d ?>][closed]" value="1"<?= !$rg ? ' checked' : '' ?>> Chiuso</label>
      </div>
    <?php endforeach; ?>
  </section>
  <section class="card"><h2>Distanze (home e “Dove siamo”)</h2>
    <?php foreach ($dist as $i => $d): ?>
      <div class="row4">
        <input name="dist[<?= $i ?>][it]" value="<?= h($d['it']) ?>" placeholder="Luogo (IT)">
        <input name="dist[<?= $i ?>][en]" value="<?= h($d['en'] ?? '') ?>" placeholder="Place (EN)">
        <input name="dist[<?= $i ?>][km]" value="<?= h($d['km']) ?>" placeholder="km" inputmode="decimal">
        <select name="dist[<?= $i ?>][icon]"><?php foreach (['car' => 'Auto', 'mosaic' => 'Monumento', 'train' => 'Treno', 'plane' => 'Aereo', 'ferris' => 'Parco', 'sea' => 'Mare', 'garden' => 'Natura'] as $k => $l): ?><option value="<?= $k ?>"<?= ($d['icon'] ?? '') === $k ? ' selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select>
      </div>
    <?php endforeach; ?>
  </section>
  <div class="sticky-save"><button class="btn btn-primary btn-lg">Salva impostazioni</button></div>
</form>
<section class="card">
  <h2>Cambia password</h2>
  <form method="post" class="form grid-form"><?= csrf_field() ?><input type="hidden" name="act" value="password">
    <label>Password attuale<input type="password" name="old" required autocomplete="current-password"></label>
    <label>Nuova password<input type="password" name="new" required minlength="8" autocomplete="new-password"></label>
    <div><button class="btn btn-ghost">Cambia</button></div>
  </form>
</section>
<?php admin_foot();
