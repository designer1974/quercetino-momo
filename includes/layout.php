<?php
/**
 * Layout pubblico: <head> SEO completo, header, footer, barra prenotazione mobile, icone.
 */

function logo_svg(string $cls = 'logo-mark'): string
{
    return '<svg class="' . $cls . '" viewBox="0 0 64 48" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round">'
        . '<path d="M3 45h58"/><path d="M13 45V27"/><path d="M13 33l-4-4M13 31l4-4"/>'
        . '<path d="M13 28c-6 0-9-4-9-9 0-6 4-11 9-11s9 5 9 11c0 5-3 9-9 9z"/>'
        . '<path d="M22 27L41 9l19 18"/><path d="M26 23v22h30V23"/><path d="M49 15V9h5v11"/>'
        . '<rect x="31" y="32" width="7" height="13"/><rect x="43" y="29" width="8" height="7"/><path d="M47 29v7M43 32.5h8"/></svg>';
}

function flag_svg(string $l): string
{
    if ($l === 'it') return '<svg class="flag" viewBox="0 0 3 2" aria-hidden="true"><rect width="1" height="2" fill="#009246"/><rect x="1" width="1" height="2" fill="#fff"/><rect x="2" width="1" height="2" fill="#ce2b37"/></svg>';
    return '<svg class="flag" viewBox="0 0 60 40" aria-hidden="true"><clipPath id="fgb"><rect width="60" height="40"/></clipPath><g clip-path="url(#fgb)"><rect width="60" height="40" fill="#012169"/><path d="M0 0l60 40M60 0L0 40" stroke="#fff" stroke-width="8"/><path d="M0 0l60 40M60 0L0 40" stroke="#c8102e" stroke-width="3"/><path d="M30 0v40M0 20h60" stroke="#fff" stroke-width="12"/><path d="M30 0v40M0 20h60" stroke="#c8102e" stroke-width="7"/></g></svg>';
}

function icon(string $name, string $cls = 'ic'): string
{
    $p = [
        'parking'   => '<rect x="3" y="3" width="18" height="18" rx="3"/><path d="M9 17V7h4a3 3 0 010 6H9"/>',
        'wifi'      => '<path d="M2 9a15 15 0 0120 0M5 12.5a10 10 0 0114 0M8.5 16a5 5 0 017 0"/><circle cx="12" cy="19.5" r="1"/>',
        'breakfast' => '<path d="M3 9h13v5a5 5 0 01-5 5H8a5 5 0 01-5-5V9z"/><path d="M16 10h2a3 3 0 010 6h-2M7 3v3M11 3v3"/>',
        'garden'    => '<path d="M12 22v-7"/><path d="M12 15c-4 0-7-3-7-7 0-3 3-6 7-6s7 3 7 6c0 4-3 7-7 7z"/><path d="M5 22h14"/>',
        'pets'      => '<circle cx="5.5" cy="10" r="2"/><circle cx="9.5" cy="5.5" r="2"/><circle cx="14.5" cy="5.5" r="2"/><circle cx="18.5" cy="10" r="2"/><path d="M8 17c0-3 2-5 4-5s4 2 4 5-2 3-4 3-4 0-4-3z"/>',
        'ac'        => '<rect x="2" y="4" width="20" height="8" rx="2"/><path d="M6 16l-1 3M12 16v4M18 16l1 3M6 9h12"/>',
        'tv'        => '<rect x="2" y="5" width="20" height="13" rx="2"/><path d="M8 21h8"/>',
        'fridge'    => '<rect x="5" y="2" width="14" height="20" rx="2"/><path d="M5 10h14M9 5v2M9 13v3"/>',
        'microwave' => '<rect x="2" y="5" width="20" height="14" rx="2"/><rect x="5" y="8" width="10" height="8" rx="1"/><path d="M18 9v1M18 13v1"/>',
        'coffee'    => '<path d="M6 8h10l-1 11a2 2 0 01-2 2H9a2 2 0 01-2-2L6 8z"/><path d="M8 3c0 1 1 1 1 2M12 3c0 1 1 1 1 2M16 11h1a2 2 0 010 4h-1.4"/>',
        'kettle'    => '<path d="M6 20h12l-1-9a5 5 0 00-10 0l-1 9z"/><path d="M9 6a3 3 0 016 0M17 12l3-2"/>',
        'bathroom'  => '<path d="M4 12h16v3a5 5 0 01-5 5H9a5 5 0 01-5-5v-3z"/><path d="M6 12V5a2 2 0 014 0M7 20l-1 2M17 20l1 2"/>',
        'nosmoke'   => '<path d="M3 3l18 18M3 14h9M16 14h5v3h-2M3 14v3h12"/><path d="M18 5c0 2 2 2 2 4"/>',
        'family'    => '<circle cx="8" cy="5" r="2.5"/><circle cx="16.5" cy="7.5" r="2"/><path d="M4 21v-6a4 4 0 018 0v6M13.5 21v-4a3 3 0 016 0v4"/>',
        'heating'   => '<path d="M5 20V8a2 2 0 014 0v12M10 20V8a2 2 0 014 0v12M15 20V8a2 2 0 014 0v12M3 20h18"/>',
        'terrace'   => '<path d="M2 8l10-5 10 5M4 8v13M20 8v13M8 21v-5h8v5M2 21h20"/>',
        'bed'       => '<path d="M3 18V8M21 18v-5a3 3 0 00-3-3H10v6M3 15h18"/><circle cx="6.5" cy="12" r="1.8"/>',
        'users'     => '<circle cx="9" cy="8" r="3.5"/><path d="M2 21a7 7 0 0114 0M17 4.5a3.5 3.5 0 010 7M22 21a7 7 0 00-4-6.3"/>',
        'pin'       => '<path d="M12 22s7-6.2 7-12a7 7 0 00-14 0c0 5.8 7 12 7 12z"/><circle cx="12" cy="10" r="2.5"/>',
        'phone'     => '<path d="M5 3h4l2 5-2.5 1.5a11 11 0 006 6L16 13l5 2v4a2 2 0 01-2 2A17 17 0 013 5a2 2 0 012-2z"/>',
        'mail'      => '<rect x="2" y="4" width="20" height="16" rx="2"/><path d="M2 6l10 7 10-7"/>',
        'calendar'  => '<rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/>',
        'check'     => '<path d="M4 12l5 5L20 6"/>',
        'clock'     => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'star'      => '<path d="M12 2l3 6.5 7 .8-5.2 4.8 1.4 7L12 17.6 5.8 21l1.4-7L2 9.3l7-.8L12 2z"/>',
        'chev'      => '<path d="M9 6l6 6-6 6"/>',
        'chevl'     => '<path d="M15 6l-6 6 6 6"/>',
        'menu'      => '<path d="M3 6h18M3 12h18M3 18h18"/>',
        'x'         => '<path d="M6 6l12 12M18 6L6 18"/>',
        'euro'      => '<path d="M18 6a7 7 0 100 12M4 10h10M4 14h10"/>',
        'shield'    => '<path d="M12 2l8 4v6c0 5-3.5 8.5-8 10-4.5-1.5-8-5-8-10V6l8-4z"/><path d="M8.5 12l2.5 2.5 4.5-5"/>',
        'chat'      => '<path d="M21 12a8 8 0 01-11.6 7.1L3 21l1.9-6A8 8 0 1121 12z"/>',
        'download'  => '<path d="M12 3v12M7 10l5 5 5-5M4 21h16"/>',
        'car'       => '<path d="M5 17h14M5 17v2M19 17v2M3 13l2-6h14l2 6v4H3v-4z"/><circle cx="7.5" cy="14" r="1"/><circle cx="16.5" cy="14" r="1"/>',
        'sea'       => '<path d="M2 16c2 0 2-2 4-2s2 2 4 2 2-2 4-2 2 2 4 2 2-2 4-2M2 20c2 0 2-2 4-2s2 2 4 2 2-2 4-2 2 2 4 2 2-2 4-2"/><circle cx="17" cy="7" r="3"/>',
        'mosaic'    => '<rect x="3" y="3" width="8" height="8"/><rect x="13" y="3" width="8" height="8"/><rect x="3" y="13" width="8" height="8"/><rect x="13" y="13" width="8" height="8"/>',
        'ferris'    => '<circle cx="12" cy="10" r="7"/><circle cx="12" cy="10" r="1.5"/><path d="M12 3v14M5 10h14M7 5l10 10M17 5L7 15M8 22l4-5 4 5"/>',
        'train'     => '<rect x="5" y="3" width="14" height="13" rx="3"/><path d="M5 10h14M8 20l-2 2M16 20l2 2M9 13h.01M15 13h.01"/>',
        'plane'     => '<path d="M2 16l20-8-3 9-7-2-3 5-1-6-6 2z"/>',
        'whatsapp'  => '<path d="M20.5 3.5A11.8 11.8 0 002.7 18.1L1.5 22.5l4.5-1.2A11.8 11.8 0 0020.5 3.5zM12 20.6a9.6 9.6 0 01-4.9-1.3l-.4-.2-2.7.7.7-2.6-.2-.4A9.7 9.7 0 1112 20.6zm5.3-7.2c-.3-.1-1.7-.8-2-.9s-.5-.1-.7.1-.8.9-.9 1.1-.3.2-.6.1a7.9 7.9 0 01-3.9-3.4c-.3-.5.3-.5.8-1.6.1-.2 0-.4 0-.5l-.9-2.2c-.2-.6-.5-.5-.7-.5h-.6a1.1 1.1 0 00-.8.4 3.4 3.4 0 00-1.1 2.5 5.9 5.9 0 001.2 3.1 13.5 13.5 0 005.2 4.6c1.9.8 2.7.9 3.6.7a3.1 3.1 0 002.1-1.5 2.6 2.6 0 00.2-1.5c-.1-.1-.3-.2-.6-.4z" fill="currentColor" stroke="none"/>',
    ];
    return '<svg class="' . $cls . '" viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">' . ($p[$name] ?? '') . '</svg>';
}

/** Servizi: chiave => [icona, it, en] */
function amenity_defs(): array
{
    return [
        'parking'   => ['parking', 'Parcheggio privato gratuito', 'Free private parking'],
        'wifi'      => ['wifi', 'Wi-Fi gratuito', 'Free Wi-Fi'],
        'breakfast' => ['breakfast', 'Colazione', 'Breakfast'],
        'garden'    => ['garden', 'Giardino', 'Garden'],
        'pets'      => ['pets', 'Animali ammessi gratis', 'Pets welcome, no charge'],
        'ac'        => ['ac', 'Aria condizionata', 'Air conditioning'],
        'heating'   => ['heating', 'Riscaldamento', 'Heating'],
        'bathroom'  => ['bathroom', 'Bagno privato con bidet', 'Private bathroom with bidet'],
        'tv'        => ['tv', 'TV a schermo piatto', 'Flat-screen TV'],
        'fridge'    => ['fridge', 'Frigorifero e minibar', 'Fridge and minibar'],
        'microwave' => ['microwave', 'Microonde', 'Microwave'],
        'coffee'    => ['coffee', 'Macchina da caffè', 'Coffee machine'],
        'kettle'    => ['kettle', 'Bollitore per tè', 'Electric kettle'],
        'terrace'   => ['terrace', 'Portico con tavolini', 'Porch with tables'],
        'nosmoke'   => ['nosmoke', 'Camere non fumatori', 'Non-smoking rooms'],
        'family'    => ['family', 'Adatto a famiglie', 'Family friendly'],
    ];
}
function amenity_label(string $k): string { $d = amenity_defs()[$k] ?? null; return $d ? ($d[lang() === 'en' ? 2 : 1]) : $k; }

function page_row(string $slug, ?string $lang = null): array
{
    $r = q1('SELECT * FROM pages WHERE slug = ? AND lang = ?', [$slug, $lang ?: lang()]);
    if (!$r && ($lang ?: lang()) !== 'it') $r = q1("SELECT * FROM pages WHERE slug = ? AND lang = 'it'", [$slug]);
    return $r ?: ['title' => setting('biz_name', 'Il Quercetino di Momo'), 'meta_desc' => '', 'h1' => '', 'intro' => '', 'body' => '', 'faq' => ''];
}

/** JSON-LD dell'attività (BedAndBreakfast / LodgingBusiness). */
function schema_business(): array
{
    $b = business();
    $img = [];
    foreach (array_slice(photos(null, true), 0, 6) as $p) $img[] = photo_url($p, 1600);
    $amen = [];
    foreach (['parking', 'wifi', 'breakfast', 'garden', 'ac', 'pets', 'tv', 'bathroom'] as $k) {
        $amen[] = ['@type' => 'LocationFeatureSpecification', 'name' => amenity_defs()[$k][1], 'value' => true];
    }
    $s = [
        '@context' => 'https://schema.org',
        '@type' => ['BedAndBreakfast', 'LodgingBusiness'],
        '@id' => base_url() . '/#business',
        'name' => $b['name'],
        'description' => setting('seo_business_desc', 'Bed & Breakfast a Ravenna immerso nel verde, con giardino, colazione, parcheggio privato gratuito e camere matrimoniali con bagno privato. Animali ammessi.'),
        'url' => base_url() . '/',
        'telephone' => $b['phone'],
        'image' => $img,
        'logo' => base_url() . '/assets/icons/icon-512.png',
        'address' => ['@type' => 'PostalAddress', 'streetAddress' => $b['street'], 'postalCode' => $b['zip'], 'addressLocality' => $b['city'], 'addressRegion' => $b['province'], 'addressCountry' => 'IT'],
        'checkinTime' => $b['checkin'], 'checkoutTime' => $b['checkout'],
        'petsAllowed' => true,
        'numberOfRooms' => (int) qval('SELECT COUNT(*) FROM rooms WHERE active = 1'),
        'amenityFeature' => $amen,
        'areaServed' => ['Ravenna', 'Provincia di Ravenna', 'Lidi Ravennati', 'Mirabilandia'],
        'availableLanguage' => ['Italian', 'English'],
        'priceRange' => setting('price_range', '€€'),
        'potentialAction' => ['@type' => 'ReserveAction', 'target' => route_url('book', 'it')],
    ];
    $dayMap = [1 => 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
    foreach (hours_get() as $d => $rg) foreach ($rg as [$o, $c]) $s['openingHoursSpecification'][] = ['@type' => 'OpeningHoursSpecification', 'dayOfWeek' => 'https://schema.org/' . $dayMap[$d], 'opens' => $o, 'closes' => $c];
    if ($b['email']) $s['email'] = $b['email'];
    if ($b['lat'] && $b['lng']) {
        $s['geo'] = ['@type' => 'GeoCoordinates', 'latitude' => (float) $b['lat'], 'longitude' => (float) $b['lng']];
        $s['hasMap'] = 'https://www.google.com/maps?q=' . $b['lat'] . ',' . $b['lng'];
    }
    $same = array_values(array_filter([setting('link_booking'), setting('link_google'), setting('link_facebook'), setting('link_instagram')]));
    if ($same) $s['sameAs'] = $same;
    return $s;
}

function schema_breadcrumb(array $items): array
{
    $list = [];
    foreach ($items as $i => [$name, $url]) $list[] = ['@type' => 'ListItem', 'position' => $i + 1, 'name' => $name, 'item' => $url];
    return ['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => $list];
}

function schema_faq(array $faq): ?array
{
    if (!$faq) return null;
    $q = [];
    foreach ($faq as $f) $q[] = ['@type' => 'Question', 'name' => $f['q'], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => strip_tags($f['a'])]];
    return ['@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => $q];
}

function faq_list(array $page): array
{
    $f = json_decode((string) ($page['faq'] ?? ''), true);
    return is_array($f) ? array_values(array_filter($f, fn($x) => !empty($x['q']) && !empty($x['a']))) : [];
}

/**
 * $m: title, desc, canonical, alternates [it=>url, en=>url], image, schema[], noindex, body, active (route key)
 */
function page_head(array $m): void
{
    $biz = business();
    $title = $m['title'] ?? $biz['name'];
    $desc = $m['desc'] ?? '';
    $canonical = $m['canonical'] ?? (base_url() . strtok($_SERVER['REQUEST_URI'] ?? '/', '?'));
    $image = $m['image'] ?? (base_url() . '/assets/img/giardino-bed-and-breakfast-ravenna-tramonto-1600.webp');
    $alts = $m['alternates'] ?? [];
    $active = $m['active'] ?? '';
    $L = lang();
    header('Content-Type: text/html; charset=utf-8');
    ?><!doctype html>
<html lang="<?= $L ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title><?= h($title) ?></title>
<meta name="description" content="<?= h($desc) ?>">
<?php if (!empty($m['noindex'])): ?><meta name="robots" content="noindex, follow">
<?php else: ?><meta name="robots" content="index, follow, max-image-preview:large">
<?php endif; ?>
<link rel="canonical" href="<?= h($canonical) ?>">
<?php foreach ($alts as $al => $au): ?><link rel="alternate" hreflang="<?= h($al) ?>" href="<?= h($au) ?>">
<?php endforeach; if (isset($alts['it'])): ?><link rel="alternate" hreflang="x-default" href="<?= h($alts['it']) ?>">
<?php endif; ?>
<meta name="geo.region" content="IT-RA">
<meta name="geo.placename" content="Ravenna">
<?php if ($biz['lat'] && $biz['lng']): ?><meta name="geo.position" content="<?= h($biz['lat'] . ';' . $biz['lng']) ?>"><meta name="ICBM" content="<?= h($biz['lat'] . ', ' . $biz['lng']) ?>">
<?php endif; ?>
<meta property="og:type" content="website">
<meta property="og:site_name" content="<?= h($biz['name']) ?>">
<meta property="og:locale" content="<?= $L === 'en' ? 'en_GB' : 'it_IT' ?>">
<meta property="og:title" content="<?= h($title) ?>">
<meta property="og:description" content="<?= h($desc) ?>">
<meta property="og:url" content="<?= h($canonical) ?>">
<meta property="og:image" content="<?= h($image) ?>">
<meta name="twitter:card" content="summary_large_image">
<meta name="theme-color" content="#2b3350">
<link rel="manifest" href="<?= base_url() ?>/manifest.webmanifest">
<link rel="icon" href="<?= base_url() ?>/assets/icons/favicon.svg" type="image/svg+xml">
<link rel="icon" href="<?= base_url() ?>/assets/icons/icon-192.png" sizes="192x192">
<link rel="apple-touch-icon" href="<?= base_url() ?>/assets/icons/apple-touch-icon.png">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-title" content="Quercetino">
<meta name="apple-mobile-web-app-status-bar-style" content="default">
<link rel="preload" href="<?= base_url() ?>/assets/fonts/archivo.woff2" as="font" type="font/woff2" crossorigin>
<link rel="preload" href="<?= base_url() ?>/assets/fonts/jakarta.woff2" as="font" type="font/woff2" crossorigin>
<?php if (!empty($m['preload_img'])): ?><link rel="preload" as="image" href="<?= h($m['preload_img'][0]) ?>" imagesrcset="<?= h($m['preload_img'][1]) ?>" imagesizes="100vw" fetchpriority="high">
<?php endif; ?>
<link rel="stylesheet" href="<?= asset('assets/css/site.css') ?>">
<?php foreach (array_filter($m['schema'] ?? []) as $sc): ?>
<script type="application/ld+json"><?= json_encode($sc, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?></script>
<?php endforeach; ?>
<?= setting('head_code', '') /* codice extra: Search Console, Analytics… (dall'admin) */ ?>
</head>
<body class="<?= h($m['body'] ?? '') ?>">
<a class="skip" href="#main"><?= $L === 'it' ? 'Vai al contenuto' : 'Skip to content' ?></a>
<?php $os = open_status(); ?>
<a class="statusbar" href="<?= route_url('contact') ?>#orari"><span class="st-dot <?= $os['open'] ? 'on' : 'off' ?>"></span><b><?= $os['open'] ? ($L === 'it' ? 'Reception aperta' : 'Reception open') : ($L === 'it' ? 'Reception chiusa' : 'Reception closed') ?></b> <span><?= h($os['label']) ?></span><span class="st-sep">·</span><span class="st-wa"><?= $L === 'it' ? 'Prenotazioni online 24/7' : 'Online booking 24/7' ?></span></a>
<header class="site-header" id="top">
  <div class="wrap hdr">
    <a class="brand" href="<?= route_url('home') ?>" aria-label="<?= h($biz['name']) ?> – Home">
      <span class="brand-ic"><?= logo_svg() ?></span>
      <span class="brand-txt"><span class="brand-name">Il Quercetino</span><span class="brand-sub">di Momo · B&amp;B Ravenna</span></span>
    </a>
    <nav class="nav" id="nav" aria-label="Menu">
      <?php foreach (['rooms', 'location', 'gallery', 'faq', 'contact'] as $k): ?>
        <a href="<?= route_url($k) ?>"<?= $active === $k ? ' aria-current="page"' : '' ?>><?= h(t('nav_' . $k)) ?></a>
      <?php endforeach; ?>
      <button type="button" class="nav-install" data-install><?= icon('download') ?> <?= h(t('install_app')) ?></button>
      <a class="btn btn-primary nav-cta" href="<?= route_url('book') ?>"><?= h(t('book_now')) ?></a>
    </nav>
    <span class="lang-sw" role="group" aria-label="Lingua / Language">
      <?php foreach (['it' => 'IT', 'en' => 'EN'] as $lc => $lt): ?>
        <a href="<?= h($alts[$lc] ?? route_url('home', $lc)) ?>" hreflang="<?= $lc ?>" lang="<?= $lc ?>" class="<?= $L === $lc ? 'on' : '' ?>"<?= $L === $lc ? ' aria-current="true"' : '' ?> title="<?= $lc === 'it' ? 'Italiano' : 'English' ?>"><?= flag_svg($lc) ?><span><?= $lt ?></span></a>
      <?php endforeach; ?>
    </span>
    <button class="menu-btn" type="button" aria-controls="nav" aria-expanded="false" aria-label="<?= h(t('menu')) ?>"><?= icon('menu') ?></button>
  </div>
</header>
<main id="main">
<?php
}

function page_foot(array $m = []): void
{
    $biz = business();
    $L = lang();
    $landings = qall("SELECT slug, h1, title FROM pages WHERE kind = 'landing' AND lang = ? AND active = 1 ORDER BY sort, id", [$L]);
    $waText = t('wa_hello');
    ?>
</main>
<footer class="site-footer">
  <div class="wrap foot-grid">
    <div>
      <a class="brand brand-foot" href="<?= route_url('home') ?>"><?= logo_svg() ?><span class="brand-txt"><span class="brand-name">Il Quercetino di Momo</span><span class="brand-sub">Bed &amp; Breakfast</span></span></a>
      <p><?= h(t('footer_about')) ?></p>
      <address>
        <?= icon('pin') ?> <?= h($biz['street']) ?>, <?= h($biz['zip'] . ' ' . $biz['city'] . ' (' . $biz['province'] . ')') ?><br>
        <?= icon('phone') ?> <a href="tel:+<?= phone_digits($biz['phone']) ?>"><?= h($biz['phone']) ?></a><br>
        <?php if ($biz['email']): ?><?= icon('mail') ?> <a href="mailto:<?= h($biz['email']) ?>"><?= h($biz['email']) ?></a><br><?php endif; ?>
        <?= icon('clock') ?> <?= h(t('checkin_times', $biz['checkin'], $biz['checkin_to'], $biz['checkout'])) ?>
      </address>
    </div>
    <div>
      <h2 class="foot-h"><?= $L === 'it' ? 'Orari reception' : 'Reception hours' ?></h2>
      <ul class="foot-hours">
        <?php $dn = day_names(null, true); foreach (hours_get() as $d => $rg): ?>
          <li class="<?= (int) date('N') === $d ? 'today' : '' ?>"><span><?= h($dn[$d]) ?></span><span><?= h(hours_text($rg)) ?></span></li>
        <?php endforeach; ?>
      </ul>
    </div>
    <div>
      <h2 class="foot-h"><?= h(t('menu')) ?></h2>
      <ul class="foot-links">
        <?php foreach (['home', 'rooms', 'book', 'location', 'gallery', 'faq', 'contact', 'privacy'] as $k): ?>
          <li><a href="<?= route_url($k) ?>"><?= h(t('nav_' . $k)) ?></a></li>
        <?php endforeach; ?>
      </ul>
    </div>
    <?php if ($landings): ?>
    <div>
      <h2 class="foot-h"><?= h(t('explore')) ?></h2>
      <ul class="foot-links">
        <?php foreach ($landings as $lp): ?>
          <li><a href="<?= base_url() . '/' . ($L === 'en' ? 'en/' : '') . h($lp['slug']) ?>"><?= h($lp['h1'] ?: $lp['title']) ?></a></li>
        <?php endforeach; ?>
      </ul>
    </div>
    <?php endif; ?>
  </div>
  <div class="wrap foot-bottom">
    <span>© <?= date('Y') ?> <?= h($biz['name']) ?><?= $biz['cin'] ? ' · CIN ' . h($biz['cin']) : '' ?><?= setting('biz_cir') ? ' · CIR ' . h(setting('biz_cir')) : '' ?></span>
    <button type="button" class="link-btn" data-install><?= icon('download') ?> <?= h(t('install_app')) ?></button>
  </div>
</footer>

<nav class="mbar" aria-label="<?= $L === 'it' ? 'Navigazione rapida' : 'Quick navigation' ?>">
  <a href="<?= route_url('home') ?>" class="mbar-i"><?= icon('terrace') ?><span>Home</span></a>
  <a href="<?= route_url('rooms') ?>" class="mbar-i"><?= icon('bed') ?><span><?= h(t('nav_rooms')) ?></span></a>
  <a href="<?= route_url('book') ?>" class="mbar-book" aria-label="<?= h(t('book_now')) ?>"><span class="mb-ring"><?= icon('calendar') ?></span><span><?= h(t('nav_book')) ?></span></a>
  <a href="tel:+<?= phone_digits($biz['phone']) ?>" class="mbar-i"><?= icon('phone') ?><span><?= h(t('call')) ?></span></a>
  <a href="<?= h(wa_link($biz['whatsapp'], $waText)) ?>" class="mbar-i mbar-wa" target="_blank" rel="noopener"><?= icon('whatsapp') ?><span>WhatsApp</span></a>
</nav>
<div class="install-toast" id="installToast" hidden role="dialog" aria-label="<?= h(t('install_app')) ?>">
  <img src="<?= base_url() ?>/assets/icons/icon-192.png" width="44" height="44" alt="">
  <div><b><?= h(t('install_app')) ?></b><span><?= $L === 'it' ? 'Prenoti in un tocco dalla Home' : 'Book in one tap from your Home screen' ?></span></div>
  <button type="button" class="btn btn-primary btn-sm" data-install><?= h(t('install_btn')) ?></button>
  <button type="button" class="toast-x" aria-label="<?= h(t('close')) ?>">×</button>
</div>

<div class="install-sheet" id="installSheet" hidden>
  <div class="sheet-card" role="dialog" aria-modal="true" aria-labelledby="instT">
    <button type="button" class="sheet-x" data-close aria-label="<?= h(t('close')) ?>"><?= icon('x') ?></button>
    <img src="<?= base_url() ?>/assets/icons/icon-192.png" width="64" height="64" alt="">
    <h2 id="instT"><?= h(t('install_title')) ?></h2>
    <p class="ios-only"><?= t('install_ios') ?></p>
    <p class="and-only"><?= t('install_android') ?></p>
    <p class="other-only"><?= $L === 'it' ? 'Apri il menu del browser (⋮ o ☰) e scegli <b>Aggiungi a schermata Home</b> o <b>Installa app</b>. Su Samsung Internet: menu ☰ → <b>Aggiungi pagina a</b> → <b>Schermata Home</b>.' : 'Open your browser menu (⋮ or ☰) and choose <b>Add to Home screen</b> or <b>Install app</b>. On Samsung Internet: menu ☰ → <b>Add page to</b> → <b>Home screen</b>.' ?></p>
    <button type="button" class="btn btn-primary and-only" id="installGo"><?= h(t('install_btn')) ?></button>
  </div>
</div>
<script>window.QM = <?= json_encode([
    'base' => base_url(), 'lang' => $L,
    'sw' => base_url() . '/sw.js',
], JSON_UNESCAPED_SLASHES) ?>;</script>
<script src="<?= asset('assets/js/site.js') ?>" defer></script>
<?php if (!empty($m['scripts'])) foreach ($m['scripts'] as $s): ?><script src="<?= asset($s) ?>" defer></script>
<?php endforeach; ?>
</body>
</html>
<?php
}

/** Card camera riutilizzabile. */
function room_card(array $r): string
{
    $ph = photos((int) $r['id']);
    $p = $ph[0] ?? null;
    $from = room_min_price($r);
    ob_start(); ?>
    <article class="room-card">
      <a class="room-img" href="<?= route_url('rooms', null, $r['slug']) ?>">
        <?php if ($p): ?><img src="<?= h(photo_url($p, 960)) ?>" srcset="<?= h(photo_srcset($p)) ?>" sizes="(max-width: 760px) 100vw, 50vw" alt="<?= h(photo_alt($p)) ?>" loading="lazy" width="960" height="720"><?php endif; ?>
      </a>
      <div class="room-body">
        <h3><a href="<?= route_url('rooms', null, $r['slug']) ?>"><?= h(loc($r, 'name')) ?></a></h3>
        <p><?= h(loc($r, 'short')) ?></p>
        <ul class="chips">
          <li><?= icon('users') ?> <?= h(t('max_guests', (int) $r['max_guests'])) ?></li>
          <?php if (loc($r, 'beds')): ?><li><?= icon('bed') ?> <?= h(loc($r, 'beds')) ?></li><?php endif; ?>
          <li><?= icon('bathroom') ?> <?= h(amenity_label('bathroom')) ?></li>
        </ul>
        <div class="room-foot">
          <?php if ($from > 0 && prices_visible()): ?><span class="price"><small><?= h(t('from')) ?></small> <?= h(money($from)) ?> <small>/ <?= h(t('night')) ?></small></span><?php else: ?><span></span><?php endif; ?>
          <a class="btn btn-primary btn-sm" href="<?= route_url('book') ?>?room=<?= (int) $r['id'] ?>"><?= h(t('book_now')) ?></a>
        </div>
      </div>
    </article>
    <?php return (string) ob_get_clean();
}

function room_min_price(array $r): float
{
    $min = (float) $r['base_price'];
    $s = qval('SELECT MIN(price) FROM seasons WHERE (room_id IS NULL OR room_id = ?) AND date_to >= CURDATE()', [$r['id']]);
    if ($s !== null && $s !== false && (float) $s > 0) $min = min($min > 0 ? $min : PHP_FLOAT_MAX, (float) $s);
    return $min;
}

/** Widget prenotazione rapida (porta alla pagina prenota con le date). */
function quick_book_form(string $cls = ''): string
{
    $today = date('Y-m-d');
    ob_start(); ?>
    <form class="quick-book <?= h($cls) ?>" action="<?= route_url('book') ?>" method="get">
      <label><span><?= h(t('checkin')) ?></span><input type="date" name="in" min="<?= $today ?>" required></label>
      <label><span><?= h(t('checkout')) ?></span><input type="date" name="out" min="<?= $today ?>" required></label>
      <label><span><?= h(t('guests')) ?></span>
        <select name="ad"><?php for ($i = 1; $i <= 4; $i++): ?><option value="<?= $i ?>"<?= $i === 2 ? ' selected' : '' ?>><?= $i ?> <?= h(mb_strtolower(t('adults'))) ?></option><?php endfor; ?></select>
      </label>
      <button class="btn btn-primary" type="submit"><?= icon('calendar') ?> <?= h(t('check_avail')) ?></button>
    </form>
    <?php return (string) ob_get_clean();
}

function faq_html(array $faq): string
{
    if (!$faq) return '';
    $s = '<div class="faq">';
    foreach ($faq as $f) $s .= '<details><summary>' . h($f['q']) . '</summary><div>' . $f['a'] . '</div></details>';
    return $s . '</div>';
}

function distances(): array
{
    $raw = setting('distances', '');
    $d = json_decode($raw, true);
    return is_array($d) ? $d : [];
}
