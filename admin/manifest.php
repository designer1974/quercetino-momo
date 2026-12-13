<?php
require dirname(__DIR__) . '/includes/bootstrap.php';
header('Content-Type: application/manifest+json; charset=utf-8');
$b = base_url();
echo json_encode([
    'id' => $b . '/admin/',
    'name' => 'Quercetino Admin – Prenotazioni',
    'short_name' => 'Quercetino Admin',
    'lang' => 'it',
    'start_url' => $b . '/admin/',
    'scope' => $b . '/admin/',
    'display' => 'standalone',
    'orientation' => 'portrait',
    'background_color' => '#2b3350',
    'theme_color' => '#2b3350',
    'icons' => [
        ['src' => $b . '/assets/icons/admin-192.png', 'sizes' => '192x192', 'type' => 'image/png'],
        ['src' => $b . '/assets/icons/admin-512.png', 'sizes' => '512x512', 'type' => 'image/png'],
        ['src' => $b . '/assets/icons/admin-512.png', 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'maskable'],
    ],
    'shortcuts' => [
        ['name' => 'Da confermare', 'url' => $b . '/admin/bookings.php?status=pending'],
        ['name' => 'Calendario', 'url' => $b . '/admin/calendar.php'],
        ['name' => 'Nuova prenotazione', 'url' => $b . '/admin/booking.php?new=1'],
    ],
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
