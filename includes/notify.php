<?php
/**
 * Notifiche al proprietario: email ad alta priorità, WhatsApp (CallMeBot), Web Push sull'app admin.
 * E email di conferma all'ospite.
 */

function b64u(string $d): string { return rtrim(strtr(base64_encode($d), '+/', '-_'), '='); }

/* --------------------------------------------------------------- EMAIL */
function send_mail(string $to, string $subject, string $html, array $opt = []): bool
{
    if (!filter_var($to, FILTER_VALIDATE_EMAIL)) return false;
    $host = parse_url(base_url(), PHP_URL_HOST) ?: 'devoo.it';
    $from = setting('mail_from', 'noreply@' . preg_replace('/^www\./', '', (string) $host));
    $fromName = setting('biz_name', 'Il Quercetino di Momo');
    $headers = [
        'MIME-Version: 1.0',
        'Content-Type: text/html; charset=UTF-8',
        'From: ' . mb_encode_mimeheader($fromName, 'UTF-8') . ' <' . $from . '>',
        'X-Mailer: Quercetino',
    ];
    if (!empty($opt['reply_to']) && filter_var($opt['reply_to'], FILTER_VALIDATE_EMAIL)) $headers[] = 'Reply-To: ' . $opt['reply_to'];
    if (!empty($opt['urgent'])) {
        $headers[] = 'X-Priority: 1 (Highest)';
        $headers[] = 'X-MSMail-Priority: High';
        $headers[] = 'Importance: High';
        $headers[] = 'Priority: urgent';
    }
    $body = mail_wrap($html);
    try {
        return @mail($to, mb_encode_mimeheader($subject, 'UTF-8'), $body, implode("\r\n", $headers), '-f' . $from);
    } catch (Throwable $e) { error_log('mail: ' . $e->getMessage()); return false; }
}

function mail_wrap(string $inner): string
{
    $name = h(setting('biz_name', 'Il Quercetino di Momo'));
    return '<!doctype html><html><body style="margin:0;background:#eef2f8;font-family:Arial,Helvetica,sans-serif;color:#1f2a44">'
        . '<div style="max-width:560px;margin:0 auto;padding:24px 14px">'
        . '<div style="background:#2b3350;color:#fff;border-radius:14px 14px 0 0;padding:18px 22px;font-size:18px;font-weight:bold;letter-spacing:.5px">' . $name . '</div>'
        . '<div style="background:#fff;border-radius:0 0 14px 14px;padding:22px;line-height:1.55;font-size:15px">' . $inner . '</div>'
        . '<p style="text-align:center;color:#6b7590;font-size:12px;margin-top:14px">' . h(business()['street'] . ' · ' . business()['zip'] . ' ' . business()['city']) . ' · ' . h(business()['phone']) . '</p>'
        . '</div></body></html>';
}

function booking_table_html(array $b): string
{
    $rows = [
        t('booking_code') => '<b>' . h($b['code']) . '</b>',
        t('step_room') => h(booking_room_name($b)),
        t('checkin') => h(fmt_date($b['checkin'])),
        t('checkout') => h(fmt_date($b['checkout'])),
        t('guests') => h(guests_label($b)),
    ];
    if ((float) $b['total'] > 0 && prices_visible()) $rows[t('total')] = '<b>' . h(money($b['total'])) . '</b>';
    $s = '<table style="width:100%;border-collapse:collapse;margin:12px 0">';
    foreach ($rows as $k => $v) $s .= '<tr><td style="padding:7px 0;border-bottom:1px solid #e6eaf2;color:#6b7590">' . h($k) . '</td><td style="padding:7px 0;border-bottom:1px solid #e6eaf2;text-align:right">' . $v . '</td></tr>';
    return $s . '</table>';
}

/* ------------------------------------------------------------ WHATSAPP */
/**
 * Invia un WhatsApp al proprietario con CallMeBot (gratuito).
 * Il proprietario attiva il servizio una volta sola e riceve la sua "apikey".
 */
function whatsapp_owner(string $text): array
{
    $phone = phone_digits(setting('cmb_phone', ''));
    $key = setting('cmb_apikey', '');
    if (!$phone || !$key) return ['ok' => false, 'error' => 'WhatsApp automatico non configurato'];
    $url = 'https://api.callmebot.com/whatsapp.php?phone=' . $phone . '&text=' . rawurlencode($text) . '&apikey=' . rawurlencode($key);
    $ch = curl_init($url);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 12, CURLOPT_USERAGENT => 'Quercetino/1.0']);
    $resp = (string) curl_exec($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    $ok = $code === 200 && stripos($resp, 'error') === false;
    return ['ok' => $ok, 'code' => $code, 'resp' => mb_substr(strip_tags($resp), 0, 200)];
}

/* ------------------------------------------------------------ WEB PUSH */
function vapid_keys(): array
{
    $pub = setting('vapid_public', '');
    $pem = setting('vapid_private', '');
    if ($pub && $pem) return [$pub, $pem];
    $k = openssl_pkey_new(['curve_name' => 'prime256v1', 'private_key_type' => OPENSSL_KEYTYPE_EC]);
    if (!$k) return ['', ''];
    openssl_pkey_export($k, $pem);
    $d = openssl_pkey_get_details($k);
    $raw = "\x04" . str_pad($d['ec']['x'], 32, "\0", STR_PAD_LEFT) . str_pad($d['ec']['y'], 32, "\0", STR_PAD_LEFT);
    $pub = b64u($raw);
    set_setting('vapid_public', $pub);
    set_setting('vapid_private', $pem);
    return [$pub, $pem];
}

function der_to_raw_sig(string $der): string
{
    $pos = 2;
    if (ord($der[1]) & 0x80) $pos += ord($der[1]) & 0x7f;
    $pos++; $len = ord($der[$pos++]); $r = substr($der, $pos, $len); $pos += $len;
    $pos++; $len = ord($der[$pos++]); $s = substr($der, $pos, $len);
    $r = str_pad(ltrim($r, "\0"), 32, "\0", STR_PAD_LEFT);
    $s = str_pad(ltrim($s, "\0"), 32, "\0", STR_PAD_LEFT);
    return $r . $s;
}

function vapid_jwt(string $audience, string $pem): string
{
    $sub = 'mailto:' . (setting('owner_email', '') ?: 'admin@devoo.it');
    $h = b64u(json_encode(['typ' => 'JWT', 'alg' => 'ES256']));
    $p = b64u(json_encode(['aud' => $audience, 'exp' => time() + 12 * 3600, 'sub' => $sub]));
    openssl_sign("$h.$p", $der, $pem, OPENSSL_ALGO_SHA256);
    return "$h.$p." . b64u(der_to_raw_sig($der));
}

/** Push "senza contenuto": il service worker dell'app admin scarica i dettagli e mostra la notifica. */
function push_send(string $endpoint): int
{
    [$pub, $pem] = vapid_keys();
    if (!$pub) return 0;
    $u = parse_url($endpoint);
    if (empty($u['scheme']) || $u['scheme'] !== 'https' || empty($u['host'])) return 0;
    $jwt = vapid_jwt($u['scheme'] . '://' . $u['host'], $pem);
    $ch = curl_init($endpoint);
    curl_setopt_array($ch, [
        CURLOPT_POST => true, CURLOPT_POSTFIELDS => '', CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 10,
        CURLOPT_HTTPHEADER => ['TTL: 86400', 'Urgency: high', 'Content-Length: 0', 'Authorization: vapid t=' . $jwt . ', k=' . $pub],
    ]);
    curl_exec($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    return $code;
}

function push_all(): array
{
    $sent = 0; $removed = 0;
    foreach (qall('SELECT id, endpoint FROM push_subs') as $s) {
        $code = push_send($s['endpoint']);
        if ($code >= 200 && $code < 300) $sent++;
        elseif (in_array($code, [404, 410], true)) { q('DELETE FROM push_subs WHERE id = ?', [$s['id']]); $removed++; }
    }
    return ['sent' => $sent, 'removed' => $removed];
}

/* -------------------------------------------------- NUOVA PRENOTAZIONE */
function notify_new_booking(int $id): void
{
    $b = booking_get($id);
    if (!$b) return;
    $prev = lang();
    lang('it'); // il proprietario riceve tutto in italiano
    $admin = base_url() . '/admin/booking.php?id=' . $b['id'];
    $guestName = trim($b['first_name'] . ' ' . $b['last_name']);
    $priceTxt = ((float) $b['total'] > 0 && prices_visible()) ? "\n💶 Totale: " . money($b['total']) : '';

    // 1) Web push (app admin installata sul telefono)
    try { push_all(); } catch (Throwable $e) { error_log('push: ' . $e->getMessage()); }

    // 2) WhatsApp al proprietario
    $wa = "🔔 NUOVA PRENOTAZIONE {$b['code']}\n🛏 " . $b['room_name_it'] . "\n📅 " . fmt_date($b['checkin'], 'it') . " → " . fmt_date($b['checkout'], 'it') . " ({$b['nights']} notti)"
        . "\n👤 {$guestName} · " . guests_label($b) . "\n📞 {$b['phone']}" . $priceTxt . ($b['notes'] ? "\n📝 " . mb_substr($b['notes'], 0, 300) : '')
        . "\n\nConferma qui: " . $admin;
    try { $r = whatsapp_owner($wa); if (!$r['ok']) error_log('whatsapp: ' . json_encode($r)); } catch (Throwable $e) { error_log('wa: ' . $e->getMessage()); }

    // 3) Email al proprietario (priorità alta)
    $owner = setting('owner_email', '');
    if ($owner) {
        $html = '<h2 style="margin:0 0 6px;color:#c0392b">🔔 Nuova prenotazione da confermare</h2>'
            . '<p style="margin:0">Da <b>' . h($guestName) . '</b> · ' . h($b['phone']) . ($b['email'] ? ' · ' . h($b['email']) : '') . '</p>'
            . booking_table_html($b)
            . ($b['arrival_time'] ? '<p>Arrivo previsto: <b>' . h($b['arrival_time']) . '</b></p>' : '')
            . ($b['notes'] ? '<p style="background:#f4f6fb;padding:10px;border-radius:8px">' . nl2br(h($b['notes'])) . '</p>' : '')
            . '<p style="margin-top:18px"><a href="' . h($admin) . '" style="background:#2b3350;color:#fff;padding:12px 18px;border-radius:10px;text-decoration:none;font-weight:bold">Apri e conferma</a> '
            . '&nbsp; <a href="' . h(wa_link($b['phone'])) . '" style="background:#25d366;color:#fff;padding:12px 18px;border-radius:10px;text-decoration:none;font-weight:bold">WhatsApp ospite</a></p>';
        send_mail($owner, '🔔 Nuova prenotazione ' . $b['code'] . ' – ' . fmt_date($b['checkin'], 'it'), $html, ['urgent' => true, 'reply_to' => $b['email']]);
    }

    // 4) Email all'ospite (nella sua lingua)
    lang($b['lang']);
    if ($b['email']) {
        $html = '<h2 style="margin:0 0 8px">' . h(t('done_title')) . '</h2><p>' . h(t('done_sub')) . '</p>' . booking_table_html($b)
            . '<p>' . h(t('checkin_times', business()['checkin'], business()['checkin_to'], business()['checkout'])) . '</p>'
            . '<p>' . h(t('pay_at_property')) . '</p>'
            . '<p><a href="' . h(booking_public_url($b)) . '" style="color:#2b3350;font-weight:bold">' . h(t('view_booking')) . ' →</a></p>';
        send_mail($b['email'], t('booking_code') . ' ' . $b['code'] . ' – ' . setting('biz_name', 'Il Quercetino di Momo'), $html, ['reply_to' => setting('biz_email', $owner)]);
    }
    lang($prev);
}

/** Email all'ospite quando il proprietario conferma / rifiuta / annulla. */
function notify_guest_status(int $id): void
{
    $b = booking_get($id);
    if (!$b || !$b['email']) return;
    $prev = lang();
    lang($b['lang']);
    $st = t('st_' . $b['status']);
    $intro = $b['status'] === 'confirmed'
        ? (lang() === 'it' ? 'Ottime notizie: la tua prenotazione è <b>confermata</b>. Ti aspettiamo!' : 'Great news: your booking is <b>confirmed</b>. See you soon!')
        : (lang() === 'it' ? 'Aggiornamento sulla tua prenotazione: <b>' . h($st) . '</b>.' : 'Update on your booking: <b>' . h($st) . '</b>.');
    $html = '<h2 style="margin:0 0 8px">' . h($st) . '</h2><p>' . $intro . '</p>' . booking_table_html($b);
    if ($b['status'] === 'confirmed') {
        $html .= '<p>' . h(t('checkin_times', business()['checkin'], business()['checkin_to'], business()['checkout'])) . '</p>'
            . '<p><a href="' . h(maps_link()) . '" style="color:#2b3350;font-weight:bold">' . h(t('directions')) . ' →</a></p>';
    }
    $html .= '<p><a href="' . h(booking_public_url($b)) . '" style="color:#2b3350">' . h(t('view_booking')) . '</a></p>';
    send_mail($b['email'], $st . ' – ' . $b['code'], $html, ['reply_to' => setting('biz_email', setting('owner_email', ''))]);
    lang($prev);
}
