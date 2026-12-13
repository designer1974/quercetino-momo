<?php
/** Preventivo per tutte le camere date le date e gli ospiti. */
require dirname(__DIR__) . '/includes/bootstrap.php';
require APP_ROOT . '/includes/booking.php';

lang((string) ($_GET['lang'] ?? 'it'));
$in = (string) ($_GET['in'] ?? '');
$out = (string) ($_GET['out'] ?? '');
$ad = max(1, min(10, (int) ($_GET['ad'] ?? 2)));
$ch = max(0, min(10, (int) ($_GET['ch'] ?? 0)));
$pets = !empty($_GET['pets']);
if (!valid_ymd($in) || !valid_ymd($out) || $out <= $in) { json_out(['error' => 'dates'], 400); exit; }

$show = prices_visible();
$res = [];
foreach (rooms_active() as $r) {
    $q = quote_room($r, $in, $out, $ad, $ch, $pets);
    $res[] = [
        'id' => (int) $r['id'], 'ok' => $q['ok'], 'error' => $q['error'], 'min_nights' => $q['min_nights'] ?? null,
        'total' => $show ? $q['total'] : null,
        'lines' => $show ? array_map(fn($l) => ['label' => $l['label'], 'amount' => $l['amount'], 'fmt' => money($l['amount'])], $q['lines']) : [],
        'total_fmt' => $show ? money($q['total']) : null,
        'per_night' => ($show && $q['nights']) ? money(round(array_sum(array_column($q['nights'], 'price')) / count($q['nights']))) : null,
    ];
}
json_out(['nights' => count(nights_list($in, $out)), 'rooms' => $res]);
