<?php
header('Content-Type: application/manifest+json; charset=utf-8');
$b = base_url();
echo json_encode([
    'id' => $b . '/',
    'name' => 'Il Quercetino di Momo – B&B Ravenna',
    'short_name' => 'Quercetino',
    'description' => 'Prenota il tuo soggiorno al B&B Il Quercetino di Momo a Ravenna.',
    'lang' => 'it',
    'start_url' => $b . '/?app=1',
    'scope' => $b . '/',
    'display' => 'standalone',
    'orientation' => 'portrait',
    'background_color' => '#f6f8fc',
    'theme_color' => '#2b3350',
    'categories' => ['travel', 'lifestyle'],
    'icons' => [
        ['src' => $b . '/assets/icons/icon-192.png', 'sizes' => '192x192', 'type' => 'image/png'],
        ['src' => $b . '/assets/icons/icon-512.png', 'sizes' => '512x512', 'type' => 'image/png'],
        ['src' => $b . '/assets/icons/maskable-512.png', 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'maskable'],
    ],
    'shortcuts' => [
        ['name' => 'Prenota', 'url' => $b . '/prenota', 'icons' => [['src' => $b . '/assets/icons/icon-192.png', 'sizes' => '192x192']]],
        ['name' => 'Camere', 'url' => $b . '/camere'],
    ],
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
