<?php
/**
 * Installazione (una sola volta): crea le tabelle, i contenuti iniziali e l'utente admin.
 * Dopo l'installazione questa pagina si blocca da sola.
 */
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/seed.php';

$err = ''; $ok = false;
try { db(); $dbOk = true; } catch (Throwable $e) { $dbOk = false; $err = 'Database non raggiungibile: controlla config/config.local.php'; }
if ($dbOk && app_installed()) { header('Location: ' . base_url() . '/admin/'); exit; }

if ($dbOk && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $user = trim((string) ($_POST['user'] ?? ''));
    $pass = (string) ($_POST['pass'] ?? '');
    $email = trim((string) ($_POST['email'] ?? ''));
    if (strlen($user) < 3 || strlen($pass) < 8) $err = 'Utente di almeno 3 caratteri e password di almeno 8.';
    elseif ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) $err = 'Email non valida.';
    else {
        try {
            install_run($user, $pass, $email);
            $ok = true;
        } catch (Throwable $e) { $err = 'Errore: ' . $e->getMessage(); }
    }
}

function install_run(string $user, string $pass, string $email): void
{
    $sql = file_get_contents(APP_ROOT . '/sql/schema.sql');
    foreach (array_filter(array_map('trim', explode(';', $sql))) as $stmt) {
        if ($stmt !== '' && !str_starts_with($stmt, '--')) db()->exec($stmt);
    }
    foreach (seed_settings() as $k => $v) set_setting($k, $v);
    if ($email) { set_setting('owner_email', $email); set_setting('biz_email', $email); }
    q('INSERT INTO admins (username, pass_hash) VALUES (?, ?)', [$user, password_hash($pass, PASSWORD_DEFAULT)]);

    $alts = seed_photo_alts();
    $used = [];
    foreach (seed_rooms() as $r) {
        $photosList = $r['photos']; unset($r['photos']);
        $r['ical_token'] = rand_token(16);
        $cols = array_keys($r);
        q('INSERT INTO rooms (' . implode(',', $cols) . ') VALUES (' . implode(',', array_fill(0, count($cols), '?')) . ')', array_values($r));
        $rid = (int) db()->lastInsertId();
        foreach ($photosList as $i => $f) {
            q('INSERT INTO photos (room_id, file, alt_it, alt_en, in_gallery, sort) VALUES (?,?,?,?,1,?)', [$rid, $f, $alts[$f][0] ?? '', $alts[$f][1] ?? '', $i]);
            $used[$f] = true;
        }
    }
    foreach (seed_gallery_order() as $i => $f) {
        if (isset($used[$f])) { q('UPDATE photos SET sort = ? WHERE file = ?', [$i, $f]); continue; }
        q('INSERT INTO photos (room_id, file, alt_it, alt_en, in_gallery, sort) VALUES (NULL,?,?,?,1,?)', [$f, $alts[$f][0] ?? '', $alts[$f][1] ?? '', $i]);
    }
    foreach (seed_pages() as $i => $p) {
        q('INSERT INTO pages (slug, lang, kind, title, meta_desc, h1, intro, body, faq, sort, updated_at) VALUES (?,?,?,?,?,?,?,?,?,?,NOW())
           ON DUPLICATE KEY UPDATE title = VALUES(title)', [$p[0], $p[1], $p[2], $p[3], $p[4], $p[5], $p[6], $p[7], $p[8], $i]);
    }
    require_once APP_ROOT . '/includes/notify.php';
    vapid_keys();
    set_setting('installed', date('c'));
    set_setting('db_version', '1');
    require_once APP_ROOT . '/includes/migrate.php';
    run_migrations();
}
?><!doctype html>
<html lang="it"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex">
<title>Installazione – Il Quercetino di Momo</title>
<link rel="stylesheet" href="<?= asset('admin/assets/admin.css') ?>"></head>
<body class="login-page"><main class="login-card">
<h1>Il Quercetino di Momo</h1>
<?php if ($ok): ?>
  <p class="alert ok">Installazione completata! 🎉</p>
  <p><a class="btn btn-primary btn-block" href="<?= base_url() ?>/admin/">Entra nel pannello admin</a></p>
<?php else: ?>
  <p>Crea l'account amministratore del sito.</p>
  <?php if ($err): ?><p class="alert err"><?= h($err) ?></p><?php endif; ?>
  <?php if ($dbOk): ?>
  <form method="post" class="form">
    <label>Nome utente<input name="user" required minlength="3" autocomplete="username"></label>
    <label>Password (min. 8 caratteri)<input name="pass" type="password" required minlength="8" autocomplete="new-password"></label>
    <label>Email del proprietario (per le notifiche)<input name="email" type="email" autocomplete="email"></label>
    <button class="btn btn-primary btn-block">Installa</button>
  </form>
  <?php endif; ?>
<?php endif; ?>
</main></body></html>
