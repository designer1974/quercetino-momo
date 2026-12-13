<?php
/**
 * Bootstrap comune: config, database, impostazioni, lingua, helper.
 */
declare(strict_types=1);

define('APP_ROOT', dirname(__DIR__));
$GLOBALS['CFG'] = require APP_ROOT . '/config/config.php';
date_default_timezone_set('Europe/Rome');
mb_internal_encoding('UTF-8');

if (!empty($GLOBALS['CFG']['debug'])) {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '0');
}
// errori in cache/php-error.log (cartella protetta da .htaccess)
if (!is_dir(APP_ROOT . '/cache')) @mkdir(APP_ROOT . '/cache', 0755, true);
ini_set('log_errors', '1');
ini_set('error_log', APP_ROOT . '/cache/php-error.log');
error_reporting(E_ALL);

function cfg(string $k, $default = null) { return $GLOBALS['CFG'][$k] ?? $default; }

/* ------------------------------------------------------------------ DB */
function db(): PDO
{
    static $pdo = null;
    if ($pdo) return $pdo;
    $dsn = 'mysql:host=' . cfg('db_host') . ';dbname=' . cfg('db_name') . ';charset=utf8mb4';
    $pdo = new PDO($dsn, (string) cfg('db_user'), (string) cfg('db_pass'), [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    $pdo->exec("SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci, time_zone = '+01:00'");
    return $pdo;
}
function q(string $sql, array $p = []): PDOStatement { $s = db()->prepare($sql); $s->execute($p); return $s; }
function q1(string $sql, array $p = []) { return q($sql, $p)->fetch(); }
function qall(string $sql, array $p = []): array { return q($sql, $p)->fetchAll(); }
function qval(string $sql, array $p = []) { return q($sql, $p)->fetchColumn(); }

function app_installed(): bool
{
    try { return (bool) qval("SELECT v FROM settings WHERE k='installed'"); }
    catch (Throwable $e) { return false; }
}

/* ------------------------------------------------------------ SETTINGS */
function maybe_migrate(): void
{
    if ((int) setting('db_version', '1') >= 3) return;
    require_once APP_ROOT . '/includes/migrate.php';
    run_migrations();
}

function settings_all(): array
{
    static $all = null;
    if ($all === null) {
        $all = [];
        try { foreach (qall('SELECT k, v FROM settings') as $r) $all[$r['k']] = $r['v']; } catch (Throwable $e) {}
    }
    return $all;
}
function setting(string $k, $default = '') { $a = settings_all(); return (isset($a[$k]) && $a[$k] !== '') ? $a[$k] : $default; }
function set_setting(string $k, $v): void
{
    q('INSERT INTO settings (k, v) VALUES (?, ?) ON DUPLICATE KEY UPDATE v = VALUES(v)', [$k, (string) $v]);
}

/* ------------------------------------------------------------- HELPERS */
function h($s): string { return htmlspecialchars((string) $s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }

function base_url(): string
{
    $b = (string) cfg('base_url');
    if ($b !== '') return rtrim($b, '/');
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https')
        || (($_SERVER['SERVER_PORT'] ?? '') == 443);
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $dir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
    // gli script in /admin, /api ecc. non devono cambiare la base
    $dir = preg_replace('#/(admin|api)(/.*)?$#', '', $dir);
    return ($https ? 'https' : 'http') . '://' . $host . $dir;
}
function asset(string $path): string
{
    $f = APP_ROOT . '/' . ltrim($path, '/');
    $v = is_file($f) ? substr((string) filemtime($f), -6) : '1';
    return base_url() . '/' . ltrim($path, '/') . '?v=' . $v;
}

function client_ip(): string { return substr((string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0'), 0, 45); }

function rand_token(int $bytes = 16): string { return bin2hex(random_bytes($bytes)); }

function json_out($data, int $code = 200): void
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}

/** Chiude la risposta al browser e continua il lavoro (notifiche) in background. */
function finish_request(): void
{
    if (function_exists('litespeed_finish_request')) { litespeed_finish_request(); return; }
    if (function_exists('fastcgi_finish_request')) { fastcgi_finish_request(); return; }
    @ob_end_flush(); @flush();
}

function rate_limited(string $key, int $max, int $seconds): bool
{
    try {
        $now = time();
        q('DELETE FROM rate_limits WHERE ts < ?', [$now - 86400]);
        $n = (int) qval('SELECT COUNT(*) FROM rate_limits WHERE k = ? AND ts > ?', [$key, $now - $seconds]);
        if ($n >= $max) return true;
        q('INSERT INTO rate_limits (k, ts) VALUES (?, ?)', [$key, $now]);
    } catch (Throwable $e) {}
    return false;
}

function money($n, bool $dec = true): string
{
    $n = (float) $n;
    $d = ($dec && floor($n) != $n) ? 2 : 0;
    return ($n < 0 ? '− ' : '') . '€ ' . number_format(abs($n), $d, ',', '.');
}

/* --------------------------------------------------------------- LINGUA */
const LANGS = ['it', 'en'];
const ROUTES = [
    'home'     => ['it' => '',                  'en' => 'en'],
    'rooms'    => ['it' => 'camere',            'en' => 'en/rooms'],
    'book'     => ['it' => 'prenota',           'en' => 'en/book'],
    'location' => ['it' => 'dove-siamo',        'en' => 'en/location'],
    'gallery'  => ['it' => 'foto',              'en' => 'en/photos'],
    'contact'  => ['it' => 'contatti',          'en' => 'en/contact'],
    'faq'      => ['it' => 'domande-frequenti', 'en' => 'en/faq'],
    'privacy'  => ['it' => 'privacy',           'en' => 'en/privacy'],
];

function lang(?string $set = null): string
{
    static $l = 'it';
    if ($set !== null && in_array($set, LANGS, true)) $l = $set;
    return $l;
}
function route_url(string $key, ?string $lang = null, string $extra = ''): string
{
    $lang = $lang ?: lang();
    $p = ROUTES[$key][$lang] ?? '';
    $path = trim($p . ($extra !== '' ? '/' . $extra : ''), '/');
    return base_url() . '/' . $path;
}
function t(string $key, ...$args): string
{
    static $dict = null;
    if ($dict === null) $dict = require APP_ROOT . '/includes/i18n.php';
    $s = $dict[lang()][$key] ?? $dict['it'][$key] ?? $key;
    return $args ? vsprintf($s, $args) : $s;
}
function loc(array $row, string $field): string
{
    $v = $row[$field . '_' . lang()] ?? '';
    return ($v !== '' && $v !== null) ? (string) $v : (string) ($row[$field . '_it'] ?? '');
}

/* ---------------------------------------------------------------- DATE */
function fmt_date(string $ymd, ?string $lang = null, bool $withDay = true): string
{
    $lang = $lang ?: lang();
    $ts = strtotime($ymd);
    if (!$ts) return $ymd;
    $mIt = ['gen','feb','mar','apr','mag','giu','lug','ago','set','ott','nov','dic'];
    $dIt = ['dom','lun','mar','mer','gio','ven','sab'];
    if ($lang === 'it') {
        return ($withDay ? $dIt[(int) date('w', $ts)] . ' ' : '') . date('j', $ts) . ' ' . $mIt[(int) date('n', $ts) - 1] . ' ' . date('Y', $ts);
    }
    return date($withDay ? 'D j M Y' : 'j M Y', $ts);
}

/* --------------------------------------------------------------- FOTO */
function photo_url(array $p, int $w = 960): string
{
    if (!empty($p['is_upload'])) return base_url() . '/uploads/' . $p['file'] . '-' . $w . '.webp';
    return base_url() . '/assets/img/' . $p['file'] . '-' . $w . '.webp';
}
function photo_srcset(array $p): string
{
    return photo_url($p, 480) . ' 480w, ' . photo_url($p, 960) . ' 960w, ' . photo_url($p, 1600) . ' 1600w';
}
function photo_alt(array $p): string { return loc($p, 'alt'); }

function photos(?int $roomId = null, bool $galleryOnly = false): array
{
    if ($roomId) return qall('SELECT * FROM photos WHERE room_id = ? ORDER BY sort, id', [$roomId]);
    return qall('SELECT * FROM photos ' . ($galleryOnly ? 'WHERE in_gallery = 1 ' : '') . 'ORDER BY sort, id');
}

/* ---------------------------------------------------------------- CSRF */
function session_start_safe(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        $secure = str_starts_with(base_url(), 'https');
        session_name('qmsess');
        session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'secure' => $secure, 'httponly' => true, 'samesite' => 'Lax']);
        session_start();
    }
}
function csrf_token(): string
{
    session_start_safe();
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = rand_token(16);
    return $_SESSION['csrf'];
}
function csrf_field(): string { return '<input type="hidden" name="csrf" value="' . h(csrf_token()) . '">'; }
function csrf_ok(): bool
{
    session_start_safe();
    $t = $_POST['csrf'] ?? ($_SERVER['HTTP_X_CSRF'] ?? '');
    return is_string($t) && !empty($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $t);
}

/* ------------------------------------------------------------- CONTATTI */
function phone_digits(string $p): string
{
    $d = preg_replace('/\D+/', '', $p);
    if ($d === '') return '';
    if (str_starts_with($d, '00')) $d = substr($d, 2);
    if (strlen($d) <= 10 && !str_starts_with($d, '39')) $d = '39' . $d;
    return $d;
}
function wa_link(string $phone, string $text = ''): string
{
    return 'https://wa.me/' . phone_digits($phone) . ($text !== '' ? '?text=' . rawurlencode($text) : '');
}
function business(): array
{
    return [
        'name'     => setting('biz_name', 'Il Quercetino di Momo'),
        'street'   => setting('biz_street', 'Via Sant\'Alberto, 310'),
        'zip'      => setting('biz_zip', '48123'),
        'city'     => setting('biz_city', 'Ravenna'),
        'province' => setting('biz_province', 'RA'),
        'phone'    => setting('biz_phone', '+39 371 792 0927'),
        'whatsapp' => setting('biz_whatsapp', '+39 371 792 0927'),
        'email'    => setting('biz_email', ''),
        'lat'      => setting('biz_lat', ''),
        'lng'      => setting('biz_lng', ''),
        'checkin'  => setting('checkin_from', '14:00'),
        'checkin_to' => setting('checkin_to', '21:00'),
        'checkout' => setting('checkout_until', '10:30'),
        'cin'      => setting('biz_cin', ''),
    ];
}
function maps_link(): string
{
    $b = business();
    if ($b['lat'] && $b['lng']) return 'https://www.google.com/maps/dir/?api=1&destination=' . $b['lat'] . ',' . $b['lng'];
    return 'https://www.google.com/maps/dir/?api=1&destination=' . rawurlencode($b['name'] . ', ' . $b['street'] . ', ' . $b['zip'] . ' ' . $b['city']);
}
/* ------------------------------------------------------- ORARI RECEPTION */
/** Orari per giorno ISO (1=lun … 7=dom): [[apre, chiude], [apre, chiude]] oppure [] = chiuso. */
function hours_get(): array
{
    $h = json_decode((string) setting('hours', ''), true);
    if (!is_array($h) || count($h) !== 7) {
        $h = [];
        for ($d = 1; $d <= 7; $d++) $h[$d] = [['08:00', '21:00']];
    }
    $out = [];
    foreach ($h as $k => $v) $out[(int) $k] = array_values(array_filter((array) $v, fn($r) => !empty($r[0]) && !empty($r[1])));
    ksort($out);
    return $out;
}
function day_names(?string $lang = null, bool $short = false): array
{
    $lang = $lang ?: lang();
    if ($lang === 'en') return $short ? [1 => 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'] : [1 => 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
    return $short ? [1 => 'Lun', 'Mar', 'Mer', 'Gio', 'Ven', 'Sab', 'Dom'] : [1 => 'Lunedì', 'Martedì', 'Mercoledì', 'Giovedì', 'Venerdì', 'Sabato', 'Domenica'];
}
function hours_text(array $ranges): string
{
    if (!$ranges) return lang() === 'en' ? 'Closed' : 'Chiuso';
    return implode(lang() === 'en' ? ' and ' : ' e ', array_map(fn($r) => $r[0] . ' – ' . $r[1], $ranges));
}
/** Stato in questo momento: ['open' => bool, 'label' => 'fino alle 21:00' / 'apre domani alle 08:00'] */
function open_status(): array
{
    $h = hours_get();
    $now = new DateTime('now');
    $dow = (int) $now->format('N');
    $hm = $now->format('H:i');
    foreach ($h[$dow] as [$o, $c]) {
        if ($hm >= $o && $hm < $c) return ['open' => true, 'label' => (lang() === 'en' ? 'until ' : 'fino alle ') . $c];
    }
    foreach ($h[$dow] as [$o, $c]) if ($hm < $o) return ['open' => false, 'label' => (lang() === 'en' ? 'opens today at ' : 'apre oggi alle ') . $o];
    for ($i = 1; $i <= 7; $i++) {
        $d = (($dow - 1 + $i) % 7) + 1;
        if ($h[$d]) {
            $when = $i === 1 ? (lang() === 'en' ? 'tomorrow' : 'domani') : day_names()[$d];
            return ['open' => false, 'label' => (lang() === 'en' ? 'opens ' : 'apre ') . mb_strtolower($when) . (lang() === 'en' ? ' at ' : ' alle ') . $h[$d][0][0]];
        }
    }
    return ['open' => false, 'label' => ''];
}

function prices_visible(): bool { return setting('prices_confirmed', '0') === '1'; }
