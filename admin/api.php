<?php
/** API admin (JSON): controllo nuove prenotazioni, "ho visto", iscrizione push, ultima prenotazione per la notifica. */
require __DIR__ . '/inc/boot.php';
$a = (string) ($_GET['a'] ?? '');

// usata dal service worker quando arriva una push
if ($a === 'latest') {
    if (!admin_id()) { json_out(['title' => '🔔 Nuova prenotazione!', 'body' => 'Apri l’app per vedere i dettagli.', 'url' => base_url() . '/admin/bookings.php?status=pending']); exit; }
    $b = q1("SELECT b.*, r.name_it FROM bookings b JOIN rooms r ON r.id = b.room_id ORDER BY b.created_at DESC LIMIT 1");
    if (!$b) { json_out(['title' => 'Quercetino', 'body' => 'Notifica di prova ✅', 'url' => base_url() . '/admin/']); exit; }
    $isNew = strtotime($b['created_at']) > time() - 600;
    json_out([
        'title' => $isNew ? '🔔 Nuova prenotazione ' . $b['code'] : 'Quercetino – notifica di prova ✅',
        'body' => $b['first_name'] . ' ' . $b['last_name'] . ' · ' . fmt_date($b['checkin'], 'it', false) . ' → ' . fmt_date($b['checkout'], 'it', false) . ' · ' . $b['name_it'],
        'url' => base_url() . '/admin/booking.php?id=' . $b['id'],
    ]);
    exit;
}

require_admin(true);
if ($a === 'poll') {
    $rows = qall("SELECT b.id, b.code, b.first_name, b.last_name, b.checkin, b.checkout, r.name_it FROM bookings b JOIN rooms r ON r.id = b.room_id WHERE b.seen = 0 ORDER BY b.id DESC LIMIT 5");
    json_out(['unseen' => count($rows), 'pending' => pending_count(), 'items' => array_map(fn($b) => [
        'id' => (int) $b['id'], 'code' => $b['code'],
        'text' => $b['first_name'] . ' ' . $b['last_name'] . ' · ' . fmt_date($b['checkin'], 'it', false) . ' → ' . fmt_date($b['checkout'], 'it', false) . ' · ' . $b['name_it'],
    ], $rows)]);
    exit;
}
if (!csrf_ok()) { json_out(['ok' => false, 'error' => 'csrf'], 400); exit; }
if ($a === 'seen') { q('UPDATE bookings SET seen = 1 WHERE seen = 0'); json_out(['ok' => true]); exit; }
if ($a === 'subscribe') {
    $in = json_decode((string) file_get_contents('php://input'), true);
    $ep = (string) ($in['endpoint'] ?? '');
    if (!preg_match('#^https://#', $ep)) { json_out(['ok' => false], 400); exit; }
    q('INSERT INTO push_subs (endpoint_hash, endpoint, ua) VALUES (?,?,?) ON DUPLICATE KEY UPDATE ua = VALUES(ua)', [hash('sha256', $ep), $ep, mb_substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 250)]);
    json_out(['ok' => true, 'test' => push_send($ep)]);
    exit;
}
json_out(['ok' => false, 'error' => 'unknown'], 404);
