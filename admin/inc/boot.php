<?php
/** Admin: bootstrap, accesso, layout. */
require dirname(__DIR__, 2) . '/includes/bootstrap.php';
require APP_ROOT . '/includes/booking.php';
require APP_ROOT . '/includes/notify.php';
require APP_ROOT . '/includes/layout.php';

header('X-Robots-Tag: noindex, nofollow');
if (!app_installed()) { header('Location: ' . base_url() . '/install.php'); exit; }
maybe_migrate();
session_start_safe();
lang('it');

function admin_id(): int
{
    if (!empty($_SESSION['admin_id'])) return (int) $_SESSION['admin_id'];
    // "ricordami" (l'app sul telefono resta collegata)
    $c = $_COOKIE['qmrem'] ?? '';
    if ($c && preg_match('/^(\d+):([a-f0-9]{64})$/', $c, $m)) {
        $a = q1('SELECT id, remember_hash FROM admins WHERE id = ?', [(int) $m[1]]);
        if ($a && $a['remember_hash'] && hash_equals($a['remember_hash'], hash('sha256', $m[2]))) {
            session_regenerate_id(true);
            $_SESSION['admin_id'] = (int) $a['id'];
            return (int) $a['id'];
        }
    }
    return 0;
}
function require_admin(bool $json = false): int
{
    $id = admin_id();
    if ($id) return $id;
    if ($json) { json_out(['ok' => false, 'error' => 'auth'], 401); exit; }
    header('Location: ' . base_url() . '/admin/login.php');
    exit;
}
function admin_remember(int $id): void
{
    $tok = rand_token(32);
    q('UPDATE admins SET remember_hash = ? WHERE id = ?', [hash('sha256', $tok), $id]);
    setcookie('qmrem', $id . ':' . $tok, ['expires' => time() + 90 * 86400, 'path' => '/', 'secure' => str_starts_with(base_url(), 'https'), 'httponly' => true, 'samesite' => 'Lax']);
}
function flash(?string $msg = null, string $type = 'ok')
{
    if ($msg !== null) { $_SESSION['flash'] = [$type, $msg]; return null; }
    $f = $_SESSION['flash'] ?? null; unset($_SESSION['flash']); return $f;
}
function redirect(string $url): void { header('Location: ' . $url); exit; }
function post_only(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_ok()) { http_response_code(400); exit('Richiesta non valida, ricarica la pagina.'); }
}
function status_badge(string $s): string
{
    $l = ['pending' => 'Da confermare', 'confirmed' => 'Confermata', 'cancelled' => 'Annullata', 'rejected' => 'Rifiutata'][$s] ?? $s;
    return '<span class="badge st-' . h($s) . '">' . h($l) . '</span>';
}
function pending_count(): int { return (int) qval("SELECT COUNT(*) FROM bookings WHERE status = 'pending'"); }

function admin_head(string $title, string $active = ''): void
{
    $nav = [
        'index' => ['Dashboard', 'chart'], 'bookings' => ['Prenotazioni', 'calendar'], 'calendar' => ['Calendario', 'grid'],
        'rooms' => ['Camere e foto', 'bed'], 'prices' => ['Prezzi', 'euro'], 'pages' => ['SEO e pagine', 'search'],
        'reviews' => ['Recensioni', 'star'], 'notifications' => ['Notifiche e app', 'bell'], 'settings' => ['Impostazioni', 'gear'],
    ];
    $pend = pending_count();
    $fl = flash();
    ?><!doctype html>
<html lang="it"><head><meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<meta name="robots" content="noindex,nofollow">
<title><?= h($title) ?> · Admin Quercetino</title>
<link rel="manifest" href="<?= base_url() ?>/admin/manifest.php">
<meta name="theme-color" content="#2b3350">
<link rel="icon" href="<?= base_url() ?>/assets/icons/admin-192.png">
<link rel="apple-touch-icon" href="<?= base_url() ?>/assets/icons/admin-apple.png">
<meta name="apple-mobile-web-app-capable" content="yes"><meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-title" content="Quercetino Admin">
<link rel="stylesheet" href="<?= asset('admin/assets/admin.css') ?>">
</head><body class="adm">
<header class="atop">
  <a class="abrand" href="<?= base_url() ?>/admin/"><?= logo_svg('alogo') ?><span>Quercetino <small>admin</small></span></a>
  <div class="atop-r">
    <button type="button" class="sound-btn" id="soundBtn" title="Suoneria nuove prenotazioni">🔕 <span>Attiva suoneria</span></button>
    <a class="abtn-ghost" href="<?= base_url() ?>/" target="_blank" rel="noopener">Sito ↗</a>
  </div>
</header>
<div class="alayout">
<nav class="aside">
  <?php foreach ($nav as $k => [$label, $ic]): ?>
    <a href="<?= base_url() ?>/admin/<?= $k === 'index' ? '' : $k . '.php' ?>" class="<?= $active === $k ? 'on' : '' ?>"><?= admin_icon($ic) ?><span><?= h($label) ?></span><?php if ($k === 'bookings' && $pend): ?><b class="pill" id="pendPill"><?= $pend ?></b><?php endif; ?></a>
  <?php endforeach; ?>
  <a href="<?= base_url() ?>/admin/alarm.php" class="<?= $active === 'alarm' ? 'on' : '' ?>"><?= admin_icon('siren') ?><span>Centrale allarme</span></a>
  <a href="<?= base_url() ?>/admin/logout.php"><?= admin_icon('out') ?><span>Esci</span></a>
</nav>
<main class="amain">
<div class="alarm-banner" id="alarmBanner" hidden>
  <div><b>🔔 NUOVA PRENOTAZIONE!</b> <span id="alarmText"></span></div>
  <div class="ab-actions"><a class="btn btn-light" id="alarmOpen" href="<?= base_url() ?>/admin/bookings.php?status=pending">Apri</a><button type="button" class="btn btn-light" id="alarmStop">Ho visto ✓</button></div>
</div>
<?php if ($fl): ?><p class="alert <?= h($fl[0]) ?>"><?= h($fl[1]) ?></p><?php endif; ?>
<?php
}

function admin_foot(): void
{
    ?>
</main></div>
<nav class="abar">
  <a href="<?= base_url() ?>/admin/"><?= admin_icon('chart') ?><span>Home</span></a>
  <a href="<?= base_url() ?>/admin/bookings.php"><?= admin_icon('calendar') ?><span>Prenotazioni</span><?php $p = pending_count(); if ($p): ?><b class="pill"><?= $p ?></b><?php endif; ?></a>
  <a href="<?= base_url() ?>/admin/calendar.php"><?= admin_icon('grid') ?><span>Calendario</span></a>
  <a href="<?= base_url() ?>/admin/booking.php?new=1"><?= admin_icon('plus') ?><span>Nuova</span></a>
  <a href="<?= base_url() ?>/admin/more.php"><?= admin_icon('menu') ?><span>Altro</span></a>
</nav>
<script>window.QMA = <?= json_encode(['base' => base_url(), 'csrf' => csrf_token(), 'vapid' => setting('vapid_public', ''), 'sw' => base_url() . '/admin/sw.js', 'scope' => base_url() . '/admin/'], JSON_UNESCAPED_SLASHES) ?>;</script>
<script src="<?= asset('admin/assets/admin.js') ?>"></script>
</body></html>
<?php
}

function admin_icon(string $n): string
{
    $p = [
        'chart' => '<path d="M3 3v18h18"/><path d="M7 15l4-4 3 3 6-6"/>',
        'calendar' => '<rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/>',
        'grid' => '<rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/>',
        'bed' => '<path d="M3 18V8M21 18v-5a3 3 0 00-3-3H10v6M3 15h18"/><circle cx="6.5" cy="12" r="1.8"/>',
        'euro' => '<path d="M18 6a7 7 0 100 12M4 10h10M4 14h10"/>',
        'search' => '<circle cx="11" cy="11" r="7"/><path d="M21 21l-4.3-4.3"/>',
        'star' => '<path d="M12 2l3 6.5 7 .8-5.2 4.8 1.4 7L12 17.6 5.8 21l1.4-7L2 9.3l7-.8L12 2z"/>',
        'bell' => '<path d="M6 8a6 6 0 0112 0c0 7 3 9 3 9H3s3-2 3-9M10 21a2 2 0 004 0"/>',
        'gear' => '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 00.3 1.8l.1.1a2 2 0 11-2.8 2.8l-.1-.1a1.7 1.7 0 00-1.8-.3 1.7 1.7 0 00-1 1.5V21a2 2 0 01-4 0v-.1a1.7 1.7 0 00-1.1-1.5 1.7 1.7 0 00-1.8.3l-.1.1a2 2 0 11-2.8-2.8l.1-.1a1.7 1.7 0 00.3-1.8 1.7 1.7 0 00-1.5-1H3a2 2 0 010-4h.1a1.7 1.7 0 001.5-1.1 1.7 1.7 0 00-.3-1.8l-.1-.1a2 2 0 112.8-2.8l.1.1a1.7 1.7 0 001.8.3H9a1.7 1.7 0 001-1.5V3a2 2 0 014 0v.1a1.7 1.7 0 001 1.5 1.7 1.7 0 001.8-.3l.1-.1a2 2 0 112.8 2.8l-.1.1a1.7 1.7 0 00-.3 1.8V9a1.7 1.7 0 001.5 1H21a2 2 0 010 4h-.1a1.7 1.7 0 00-1.5 1z"/>',
        'siren' => '<path d="M7 18v-6a5 5 0 0110 0v6M5 21h14v-3H5zM12 2v2M4.2 5.2l1.4 1.4M19.8 5.2l-1.4 1.4"/>',
        'out' => '<path d="M9 21H5a2 2 0 01-2-2V5a2 2 0 012-2h4M16 17l5-5-5-5M21 12H9"/>',
        'plus' => '<circle cx="12" cy="12" r="9"/><path d="M12 8v8M8 12h8"/>',
        'menu' => '<path d="M3 6h18M3 12h18M3 18h18"/>',
    ];
    return '<svg class="aic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . ($p[$n] ?? '') . '</svg>';
}
