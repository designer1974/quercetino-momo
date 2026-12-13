<?php
/** Crea la prenotazione e avvisa subito il proprietario (push + WhatsApp + email). */
require dirname(__DIR__) . '/includes/bootstrap.php';
require APP_ROOT . '/includes/booking.php';
require APP_ROOT . '/includes/notify.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { json_out(['ok' => false, 'error' => 'method'], 405); exit; }
$in = json_decode((string) file_get_contents('php://input'), true);
if (!is_array($in)) $in = $_POST;
lang((string) ($in['lang'] ?? 'it'));

// anti-spam: campo nascosto + limite per IP
if (!empty($in['website'])) { json_out(['ok' => true, 'code' => 'QM000000']); exit; }
if (rate_limited('book:' . client_ip(), 6, 3600)) { json_out(['ok' => false, 'error' => 'rate', 'message' => t('err_generic')], 429); exit; }

$clean = fn($k, $max) => mb_substr(trim(strip_tags((string) ($in[$k] ?? ''))), 0, $max);
$d = [
    'room_id' => (int) ($in['room_id'] ?? 0),
    'checkin' => (string) ($in['checkin'] ?? ''),
    'checkout' => (string) ($in['checkout'] ?? ''),
    'adults' => max(1, min(10, (int) ($in['adults'] ?? 2))),
    'children' => max(0, min(10, (int) ($in['children'] ?? 0))),
    'pets' => !empty($in['pets']),
    'first_name' => $clean('first_name', 80),
    'last_name' => $clean('last_name', 80),
    'email' => $clean('email', 160),
    'phone' => $clean('phone', 40),
    'whatsapp' => !empty($in['whatsapp']),
    'country' => $clean('country', 60),
    'arrival_time' => $clean('arrival_time', 20),
    'notes' => $clean('notes', 1000),
    'lang' => lang(),
    'source' => 'web',
];
if ($d['first_name'] === '' || $d['last_name'] === '' || strlen(preg_replace('/\D/', '', $d['phone'])) < 6
    || !filter_var($d['email'], FILTER_VALIDATE_EMAIL) || empty($in['privacy'])) {
    json_out(['ok' => false, 'error' => 'required', 'message' => t('err_required')], 422); exit;
}

$r = booking_create($d);
if (!$r['ok']) {
    $msg = $r['error'] === 'unavailable' ? t('err_unavailable') : ($r['error'] === 'min_nights' ? t('min_nights', (int) ($r['quote']['min_nights'] ?? 1)) : t('err_generic'));
    json_out(['ok' => false, 'error' => $r['error'], 'message' => $msg], 409); exit;
}
$b = booking_get($r['id']);
$biz = business();
json_out([
    'ok' => true,
    'code' => $b['code'],
    'url' => booking_public_url($b),
    'ics' => booking_public_url($b) . '&ics=1',
    'wa' => wa_link($biz['whatsapp'], t('wa_owner_text', $b['code'], fmt_date($b['checkin'], null, false), fmt_date($b['checkout'], null, false), guests_label($b))),
]);

// notifiche dopo aver risposto all'ospite (così il telefono non aspetta)
finish_request();
ignore_user_abort(true);
set_time_limit(60);
notify_new_booking((int) $r['id']);
