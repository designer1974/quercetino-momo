<?php
/** sitemap.xml dinamica con hreflang e immagini. */
header('Content-Type: application/xml; charset=utf-8');
$urls = [];
$mod = date('Y-m-d');
foreach (['home' => '1.0', 'book' => '0.9', 'rooms' => '0.9', 'location' => '0.8', 'gallery' => '0.7', 'faq' => '0.7', 'contact' => '0.7', 'privacy' => '0.2'] as $k => $prio) {
    $alts = ['it' => route_url($k, 'it'), 'en' => route_url($k, 'en')];
    foreach ($alts as $l => $u) $urls[] = ['loc' => $u, 'prio' => $prio, 'alts' => $alts, 'img' => $k === 'gallery' ? photos(null, true) : []];
}
foreach (rooms_active() as $r) {
    $alts = ['it' => route_url('rooms', 'it', $r['slug']), 'en' => route_url('rooms', 'en', $r['slug'])];
    foreach ($alts as $u) $urls[] = ['loc' => $u, 'prio' => '0.8', 'alts' => $alts, 'img' => photos((int) $r['id'])];
}
$lp = qall("SELECT slug, pair_key, lang FROM pages WHERE kind = 'landing' AND active = 1");
$bySlug = [];
foreach ($lp as $p) $bySlug[$p['pair_key'] ?: $p['slug']][$p['lang']] = base_url() . '/' . ($p['lang'] === 'en' ? 'en/' : '') . $p['slug'];
foreach ($bySlug as $alts) foreach ($alts as $u) $urls[] = ['loc' => $u, 'prio' => '0.8', 'alts' => count($alts) > 1 ? $alts : [], 'img' => []];

echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">' . "\n";
foreach ($urls as $u) {
    echo '<url><loc>' . h($u['loc']) . '</loc><lastmod>' . $mod . '</lastmod><priority>' . $u['prio'] . '</priority>';
    foreach ($u['alts'] as $l => $a) echo '<xhtml:link rel="alternate" hreflang="' . $l . '" href="' . h($a) . '"/>';
    foreach ($u['img'] as $p) echo '<image:image><image:loc>' . h(photo_url($p, 1600)) . '</image:loc></image:image>';
    echo "</url>\n";
}
echo '</urlset>';
