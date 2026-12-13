<?php
/** Disponibilità giorno per giorno: per ogni notte, le camere libere (+ prezzo minimo). */
require dirname(__DIR__) . '/includes/bootstrap.php';
require APP_ROOT . '/includes/booking.php';

$from = (string) ($_GET['from'] ?? date('Y-m-01'));
$to = (string) ($_GET['to'] ?? '');
if (!valid_ymd($from)) $from = date('Y-m-01');
if (!valid_ymd($to) || $to <= $from) $to = date('Y-m-d', strtotime($from . ' +3 months'));
if ((strtotime($to) - strtotime($from)) > 400 * 86400) $to = date('Y-m-d', strtotime($from . ' +400 days'));

$rooms = rooms_active();
$busy = busy_map($from, $to);
$seasons = seasons_between($from, $to);
$showPrice = prices_visible();
$today = date('Y-m-d');
$days = [];
foreach (nights_list($from, $to) as $d) {
    if ($d < $today) continue;
    $free = []; $min = null;
    foreach ($rooms as $r) {
        if (empty($busy[(int) $r['id']][$d])) {
            $free[] = (int) $r['id'];
            if ($showPrice) {
                $s = season_for($seasons, (int) $r['id'], $d);
                $p = $s ? (float) $s['price'] : (float) $r['base_price'];
                if ($p > 0 && ($min === null || $p < $min)) $min = $p;
            }
        }
    }
    $days[$d] = $showPrice && $min !== null ? ['f' => $free, 'p' => round($min)] : ['f' => $free];
}
header('Cache-Control: no-store');
json_out(['from' => $from, 'to' => $to, 'days' => $days]);

// sincronizza i calendari esterni (Booking.com/Airbnb) dopo aver risposto
finish_request();
try { ical_sync_due(30); } catch (Throwable $e) {}
