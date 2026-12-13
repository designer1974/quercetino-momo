<?php
/**
 * Il Quercetino di Momo — front controller (URL puliti, IT + EN).
 */
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/booking.php';
require __DIR__ . '/includes/layout.php';

if (!app_installed()) {
    header('Location: ' . base_url() . '/install.php');
    exit;
}
maybe_migrate();

$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$basePath = rtrim((string) parse_url(base_url(), PHP_URL_PATH), '/');
if ($basePath && str_starts_with($path, $basePath)) $path = substr($path, strlen($basePath));
$path = trim(rawurldecode($path), '/');

// risorse speciali
switch ($path) {
    case 'sitemap.xml': require __DIR__ . '/pages/sitemap.php'; exit;
    case 'robots.txt':  require __DIR__ . '/pages/robots.php'; exit;
    case 'manifest.webmanifest': require __DIR__ . '/pages/manifest.php'; exit;
}
if (preg_match('#^ical/([a-f0-9]{16,40})\.ics$#', $path, $m)) {
    $room = q1('SELECT * FROM rooms WHERE ical_token = ?', [$m[1]]);
    if (!$room) { http_response_code(404); exit; }
    header('Content-Type: text/calendar; charset=utf-8');
    header('Cache-Control: no-cache');
    echo room_ical_export($room);
    exit;
}

// lingua
if ($path === 'en' || str_starts_with($path, 'en/')) lang('en'); else lang('it');

// pagine principali
$routeKey = null; $param = null;
foreach (ROUTES as $key => $paths) {
    $p = $paths[lang()];
    if ($path === $p) { $routeKey = $key; break; }
    if ($key === 'rooms' && str_starts_with($path, $p . '/')) {
        $param = substr($path, strlen($p) + 1);
        if (preg_match('#^[a-z0-9-]+$#', $param)) { $routeKey = 'room'; break; }
    }
}

// pagina stato prenotazione (link ricevuto via email)
if (!$routeKey && preg_match('#^(?:en/)?prenotazione/(QM[A-Z0-9]{6})$#', $path, $m)) {
    $routeKey = 'status'; $param = $m[1];
}
// landing page SEO (es. /bed-and-breakfast-ravenna)
if (!$routeKey && preg_match('#^(?:(en)/)?([a-z0-9-]+)$#', $path, $m)) {
    $pl = $m[1] ?: 'it';
    $lp = q1("SELECT * FROM pages WHERE slug = ? AND lang = ? AND kind = 'landing' AND active = 1", [$m[2], $pl]);
    if ($lp) { $routeKey = 'landing'; $param = $lp; }
}

$files = [
    'home' => 'home', 'rooms' => 'rooms', 'room' => 'room', 'book' => 'book', 'location' => 'location',
    'gallery' => 'gallery', 'contact' => 'contact', 'faq' => 'faq', 'privacy' => 'privacy',
    'status' => 'status', 'landing' => 'landing',
];
if ($routeKey && isset($files[$routeKey])) {
    require __DIR__ . '/pages/' . $files[$routeKey] . '.php';
} else {
    http_response_code(404);
    require __DIR__ . '/pages/404.php';
}
