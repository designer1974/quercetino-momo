<?php
/**
 * Sincronizzazione calendari Booking.com/Airbnb (facoltativa: avviene comunque da sola quando il sito viene visitato).
 * Cron Hostinger ogni 15 minuti:  php /home/UTENTE/domains/devoo.it/public_html/quercetino/cron.php
 * oppure via web: https://quercetino.devoo.it/cron.php?key=SECRET
 */
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/booking.php';
if (PHP_SAPI !== 'cli' && !hash_equals(hash('sha256', (string) cfg('secret')), hash('sha256', (string) ($_GET['key'] ?? '')))) { http_response_code(403); exit('forbidden'); }
ical_sync_due(10);
echo "ok\n";
