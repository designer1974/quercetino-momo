<?php
/**
 * Motore prenotazioni: disponibilità, prezzi stagionali, preventivo, creazione.
 */

function rooms_active(): array
{
    return qall('SELECT * FROM rooms WHERE active = 1 ORDER BY sort, id');
}
function room_by_id(int $id): ?array { $r = q1('SELECT * FROM rooms WHERE id = ?', [$id]); return $r ?: null; }

function valid_ymd(string $d): bool
{
    $dt = DateTime::createFromFormat('Y-m-d', $d);
    return $dt && $dt->format('Y-m-d') === $d;
}

/** Elenco delle notti (date Y-m-d) tra arrivo (incluso) e partenza (esclusa). */
function nights_list(string $in, string $out): array
{
    $res = [];
    $d = new DateTime($in);
    $end = new DateTime($out);
    while ($d < $end) { $res[] = $d->format('Y-m-d'); $d->modify('+1 day'); }
    return $res;
}

/** Stagioni che toccano l'intervallo, già ordinate: prima quelle della camera, poi generali. */
function seasons_between(string $from, string $to): array
{
    return qall('SELECT * FROM seasons WHERE date_from <= ? AND date_to >= ? ORDER BY (room_id IS NULL), id DESC', [$to, $from]);
}
function season_for(array $seasons, int $roomId, string $date): ?array
{
    foreach ($seasons as $s) {
        if ($s['date_from'] <= $date && $s['date_to'] >= $date && ($s['room_id'] === null || (int) $s['room_id'] === $roomId)) return $s;
    }
    return null;
}

/** Notti occupate per camera nell'intervallo [from, to): ['roomId' => ['Y-m-d' => true]] */
function busy_map(string $from, string $to, ?int $excludeBooking = null): array
{
    $map = [];
    $rows = qall("SELECT room_id, checkin AS a, checkout AS b FROM bookings
                  WHERE status IN ('pending','confirmed') AND checkin < ? AND checkout > ?" . ($excludeBooking ? ' AND id <> ' . (int) $excludeBooking : ''), [$to, $from]);
    $rows = array_merge($rows, qall('SELECT room_id, date_from AS a, date_to AS b FROM blocks WHERE date_from < ? AND date_to > ?', [$to, $from]));
    foreach ($rows as $r) {
        foreach (nights_list(max($r['a'], $from), min($r['b'], $to)) as $n) $map[(int) $r['room_id']][$n] = true;
    }
    return $map;
}

function room_available(int $roomId, string $in, string $out, ?int $excludeBooking = null): bool
{
    $sql = "SELECT COUNT(*) FROM bookings WHERE room_id = ? AND status IN ('pending','confirmed') AND checkin < ? AND checkout > ?";
    $p = [$roomId, $out, $in];
    if ($excludeBooking) { $sql .= ' AND id <> ?'; $p[] = $excludeBooking; }
    if ((int) qval($sql, $p) > 0) return false;
    return (int) qval('SELECT COUNT(*) FROM blocks WHERE room_id = ? AND date_from < ? AND date_to > ?', [$roomId, $out, $in]) === 0;
}

/**
 * Preventivo per una camera.
 * Ritorna ['ok'=>bool, 'error'=>?, 'nights'=>[...], 'total'=>float, 'lines'=>[...]]
 */
function quote_room(array $room, string $in, string $out, int $adults, int $children, bool $pets, ?int $excludeBooking = null, bool $checkPast = true): array
{
    $res = ['ok' => false, 'room_id' => (int) $room['id'], 'error' => null, 'available' => false, 'total' => 0.0, 'lines' => [], 'nights' => []];
    if (!valid_ymd($in) || !valid_ymd($out) || $out <= $in) { $res['error'] = 'dates'; return $res; }
    if ($checkPast && $in < date('Y-m-d')) { $res['error'] = 'past'; return $res; }
    $nights = nights_list($in, $out);
    $n = count($nights);
    if ($n > (int) setting('max_nights', '30')) { $res['error'] = 'too_long'; return $res; }
    $guests = $adults + $children;
    if ($adults < 1 || $guests > (int) $room['max_guests']) { $res['error'] = 'guests'; return $res; }

    $seasons = seasons_between($in, $out);
    $minN = (int) setting('min_nights', '1');
    $sub = 0.0;
    foreach ($nights as $d) {
        $s = season_for($seasons, (int) $room['id'], $d);
        $price = $s ? (float) $s['price'] : (float) $room['base_price'];
        if ($s) $minN = max($minN, (int) $s['min_nights']);
        $res['nights'][] = ['date' => $d, 'price' => $price];
        $sub += $price;
    }
    $res['min_nights'] = $minN;
    if ($n < $minN) { $res['error'] = 'min_nights'; return $res; }

    $res['lines'][] = ['label' => $n . ' × ' . ($n === 1 ? t('night') : t('nights')), 'amount' => $sub];
    $extra = max(0, $guests - (int) $room['base_guests']) * (float) $room['extra_guest_price'] * $n;
    if ($extra > 0) $res['lines'][] = ['label' => t('extra_guests'), 'amount' => $extra];
    $clean = (float) setting('cleaning_fee', '0');
    if ($clean > 0) $res['lines'][] = ['label' => t('cleaning_fee'), 'amount' => $clean];
    $petFee = $pets ? (float) setting('pet_fee', '0') : 0;
    if ($petFee > 0) $res['lines'][] = ['label' => t('pet_fee'), 'amount' => $petFee];
    $total = $sub + $extra + $clean + $petFee;
    $disc = (float) setting('direct_discount', '0');
    if ($disc > 0) {
        $d = round($sub * $disc / 100, 2);
        $res['lines'][] = ['label' => t('direct_discount') . ' ' . rtrim(rtrim(number_format($disc, 1, ',', ''), '0'), ',') . '%', 'amount' => -$d];
        $total -= $d;
    }
    $res['total'] = round($total, 2);
    $res['available'] = room_available((int) $room['id'], $in, $out, $excludeBooking);
    if (!$res['available']) { $res['error'] = 'unavailable'; return $res; }
    $res['ok'] = true;
    return $res;
}

function booking_code(): string
{
    $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    do {
        $c = 'QM';
        for ($i = 0; $i < 6; $i++) $c .= $chars[random_int(0, strlen($chars) - 1)];
    } while (qval('SELECT id FROM bookings WHERE code = ?', [$c]));
    return $c;
}

/**
 * Crea la prenotazione in modo sicuro (blocca la camera durante il controllo).
 * $d: room_id, checkin, checkout, adults, children, pets, first_name, last_name, email, phone, whatsapp, country, arrival_time, notes, lang, source, status
 */
function booking_create(array $d, bool $checkPast = true): array
{
    $room = room_by_id((int) $d['room_id']);
    if (!$room) return ['ok' => false, 'error' => 'room'];
    $pdo = db();
    $pdo->beginTransaction();
    try {
        q('SELECT id FROM rooms WHERE id = ? FOR UPDATE', [$room['id']]);
        $quote = quote_room($room, $d['checkin'], $d['checkout'], (int) $d['adults'], (int) $d['children'], !empty($d['pets']), null, $checkPast);
        if (!$quote['ok']) { $pdo->rollBack(); return ['ok' => false, 'error' => $quote['error'], 'quote' => $quote]; }
        $code = booking_code();
        $status = $d['status'] ?? (setting('auto_confirm', '0') === '1' ? 'confirmed' : 'pending');
        q('INSERT INTO bookings (code, token, room_id, checkin, checkout, nights, adults, children, pets, first_name, last_name, email, phone, whatsapp, country, arrival_time, notes, lang, total, price_detail, status, source, seen, ip)
           VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)', [
            $code, rand_token(12), $room['id'], $d['checkin'], $d['checkout'], count($quote['nights']),
            (int) $d['adults'], (int) $d['children'], !empty($d['pets']) ? 1 : 0,
            $d['first_name'], $d['last_name'], $d['email'] ?: null, $d['phone'], !empty($d['whatsapp']) ? 1 : 0,
            $d['country'] ?? null, $d['arrival_time'] ?? null, $d['notes'] ?? null, $d['lang'] ?? 'it',
            $quote['total'], json_encode($quote['lines'], JSON_UNESCAPED_UNICODE), $status, $d['source'] ?? 'web',
            ($d['source'] ?? 'web') === 'admin' ? 1 : 0, client_ip(),
        ]);
        $id = (int) $pdo->lastInsertId();
        $pdo->commit();
        return ['ok' => true, 'id' => $id, 'code' => $code];
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        error_log('booking_create: ' . $e->getMessage());
        return ['ok' => false, 'error' => 'server'];
    }
}

function booking_get(int $id): ?array
{
    $b = q1('SELECT b.*, r.name_it AS room_name_it, r.name_en AS room_name_en FROM bookings b JOIN rooms r ON r.id = b.room_id WHERE b.id = ?', [$id]);
    return $b ?: null;
}
function booking_room_name(array $b): string { return lang() === 'en' && $b['room_name_en'] ? $b['room_name_en'] : $b['room_name_it']; }
function guests_label(array $b): string
{
    $s = $b['adults'] . ' ' . t('adults');
    if ($b['children']) $s .= ', ' . $b['children'] . ' ' . t('children');
    if ($b['pets']) $s .= ', ' . t('pets');
    return mb_strtolower($s);
}
function booking_public_url(array $b): string
{
    return base_url() . '/prenotazione/' . $b['code'] . '?t=' . $b['token'];
}

/** File .ics del soggiorno, per il calendario dell'ospite. */
function booking_ics(array $b): string
{
    $biz = business();
    $lines = [
        'BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//Il Quercetino di Momo//IT', 'CALSCALE:GREGORIAN', 'METHOD:PUBLISH',
        'BEGIN:VEVENT',
        'UID:' . $b['code'] . '@quercetino',
        'DTSTAMP:' . gmdate('Ymd\THis\Z'),
        'DTSTART;VALUE=DATE:' . str_replace('-', '', $b['checkin']),
        'DTEND;VALUE=DATE:' . str_replace('-', '', $b['checkout']),
        'SUMMARY:' . ical_escape($biz['name'] . ' – ' . $b['code']),
        'LOCATION:' . ical_escape($biz['street'] . ', ' . $biz['zip'] . ' ' . $biz['city']),
        'DESCRIPTION:' . ical_escape('Check-in ' . $biz['checkin'] . ' · Tel ' . $biz['phone']),
        'END:VEVENT', 'END:VCALENDAR',
    ];
    return implode("\r\n", $lines) . "\r\n";
}
function ical_escape(string $s): string { return str_replace(["\\", ';', ',', "\n"], ["\\\\", '\;', '\,', '\n'], $s); }

/* ------------------------------------------------------------------ iCal Booking.com / Airbnb */

/** Esporta le notti occupate di una camera (per Booking.com, Airbnb, Google Calendar). */
function room_ical_export(array $room): string
{
    $out = ['BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//Il Quercetino di Momo//Disponibilita//IT', 'CALSCALE:GREGORIAN', 'METHOD:PUBLISH', 'X-WR-CALNAME:' . ical_escape($room['name_it'])];
    $from = date('Y-m-d', strtotime('-30 days'));
    $rows = qall("SELECT code, checkin AS a, checkout AS b FROM bookings WHERE room_id = ? AND status IN ('pending','confirmed') AND checkout >= ?", [$room['id'], $from]);
    foreach (qall("SELECT id, date_from AS a, date_to AS b FROM blocks WHERE room_id = ? AND source = 'manual' AND date_to >= ?", [$room['id'], $from]) as $bl) {
        $rows[] = ['code' => 'BLK' . $bl['id'], 'a' => $bl['a'], 'b' => $bl['b']];
    }
    foreach ($rows as $r) {
        $out[] = 'BEGIN:VEVENT';
        $out[] = 'UID:' . $r['code'] . '-' . $room['id'] . '@quercetino';
        $out[] = 'DTSTAMP:' . gmdate('Ymd\THis\Z');
        $out[] = 'DTSTART;VALUE=DATE:' . str_replace('-', '', $r['a']);
        $out[] = 'DTEND;VALUE=DATE:' . str_replace('-', '', $r['b']);
        $out[] = 'SUMMARY:Not available';
        $out[] = 'END:VEVENT';
    }
    $out[] = 'END:VCALENDAR';
    return implode("\r\n", $out) . "\r\n";
}

/** Importa il calendario iCal esterno (Booking.com ecc.) come blocchi della camera. */
function room_ical_import(array $room): array
{
    $url = trim((string) $room['ical_import_url']);
    if ($url === '' || !preg_match('#^https://#i', $url)) return ['ok' => false, 'error' => 'URL mancante'];
    $ch = curl_init($url);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 15, CURLOPT_FOLLOWLOCATION => true, CURLOPT_MAXREDIRS => 3, CURLOPT_USERAGENT => 'QuercetinoSync/1.0']);
    $ics = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    if (!$ics || $code >= 400 || stripos($ics, 'BEGIN:VCALENDAR') === false) return ['ok' => false, 'error' => 'Download fallito (' . $code . ')'];
    $ics = preg_replace("/\r?\n[ \t]/", '', $ics); // unfold
    preg_match_all('/BEGIN:VEVENT(.*?)END:VEVENT/s', $ics, $m);
    $events = [];
    foreach ($m[1] as $ev) {
        if (!preg_match('/DTSTART[^:]*:(\d{8})/', $ev, $a) || !preg_match('/DTEND[^:]*:(\d{8})/', $ev, $b)) continue;
        $uid = preg_match('/UID:(.+)/', $ev, $u) ? trim($u[1]) : md5($a[1] . $b[1]);
        $sum = preg_match('/SUMMARY:(.+)/', $ev, $s) ? trim($s[1]) : 'Booking esterna';
        $from = substr($a[1], 0, 4) . '-' . substr($a[1], 4, 2) . '-' . substr($a[1], 6, 2);
        $to = substr($b[1], 0, 4) . '-' . substr($b[1], 4, 2) . '-' . substr($b[1], 6, 2);
        if ($to <= $from) continue;
        $events[] = [$from, $to, mb_substr($sum, 0, 190), mb_substr($uid, 0, 250)];
    }
    $pdo = db();
    $pdo->beginTransaction();
    q("DELETE FROM blocks WHERE room_id = ? AND source = 'ical'", [$room['id']]);
    foreach ($events as $e) {
        q("INSERT INTO blocks (room_id, date_from, date_to, reason, source, uid) VALUES (?,?,?,?, 'ical', ?)", [$room['id'], $e[0], $e[1], 'iCal: ' . $e[2], $e[3]]);
    }
    q('UPDATE rooms SET ical_synced_at = NOW() WHERE id = ?', [$room['id']]);
    $pdo->commit();
    return ['ok' => true, 'count' => count($events)];
}

/** Sincronizza tutte le camere se l'ultima sync è più vecchia di $minutes. */
function ical_sync_due(int $minutes = 30): void
{
    foreach (qall("SELECT * FROM rooms WHERE active = 1 AND ical_import_url IS NOT NULL AND ical_import_url <> '' AND (ical_synced_at IS NULL OR ical_synced_at < NOW() - INTERVAL ? MINUTE)", [$minutes]) as $r) {
        try { room_ical_import($r); } catch (Throwable $e) { error_log('ical: ' . $e->getMessage()); }
    }
}
