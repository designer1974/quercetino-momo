<?php
require __DIR__ . '/inc/boot.php';
if (admin_id()) redirect(base_url() . '/admin/');
$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_ok()) $err = 'Sessione scaduta, riprova.';
    elseif (rate_limited('login:' . client_ip(), 8, 900)) $err = 'Troppi tentativi. Riprova tra 15 minuti.';
    else {
        $a = q1('SELECT * FROM admins WHERE username = ?', [trim((string) ($_POST['user'] ?? ''))]);
        if ($a && password_verify((string) ($_POST['pass'] ?? ''), $a['pass_hash'])) {
            session_regenerate_id(true);
            $_SESSION['admin_id'] = (int) $a['id'];
            if (!empty($_POST['remember'])) admin_remember((int) $a['id']);
            redirect(base_url() . '/admin/');
        }
        $err = 'Utente o password errati.';
    }
}
?><!doctype html>
<html lang="it"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex">
<title>Accesso · Quercetino Admin</title>
<link rel="manifest" href="<?= base_url() ?>/admin/manifest.php"><meta name="theme-color" content="#2b3350">
<link rel="apple-touch-icon" href="<?= base_url() ?>/assets/icons/admin-apple.png">
<meta name="apple-mobile-web-app-capable" content="yes"><meta name="apple-mobile-web-app-title" content="Quercetino Admin">
<link rel="stylesheet" href="<?= asset('admin/assets/admin.css') ?>"></head>
<body class="login-page"><main class="login-card">
  <?= logo_svg('alogo big') ?>
  <h1>Il Quercetino di Momo</h1>
  <p class="muted">Pannello di gestione</p>
  <?php if ($err): ?><p class="alert err"><?= h($err) ?></p><?php endif; ?>
  <form method="post" class="form">
    <?= csrf_field() ?>
    <label>Utente<input name="user" required autocomplete="username" autocapitalize="none"></label>
    <label>Password<input name="pass" type="password" required autocomplete="current-password"></label>
    <label class="check"><input type="checkbox" name="remember" value="1" checked> Resta collegato su questo dispositivo</label>
    <button class="btn btn-primary btn-block">Entra</button>
  </form>
</main></body></html>
