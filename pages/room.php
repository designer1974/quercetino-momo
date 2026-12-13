<?php
$r = q1('SELECT * FROM rooms WHERE slug = ? AND active = 1', [$param]);
if (!$r) { http_response_code(404); require __DIR__ . '/404.php'; return; }
$ph = photos((int) $r['id']);
$name = loc($r, 'name');
$amen = array_filter(explode(',', (string) $r['amenities']));
$from = room_min_price($r);
$others = qall('SELECT * FROM rooms WHERE active = 1 AND id <> ? ORDER BY sort', [$r['id']]);
$biz = business();

$schemaRoom = [
    '@context' => 'https://schema.org', '@type' => 'HotelRoom', 'name' => $name,
    'description' => strip_tags(loc($r, 'desc')) ?: loc($r, 'short'),
    'image' => array_map(fn($p) => photo_url($p, 1600), $ph),
    'occupancy' => ['@type' => 'QuantitativeValue', 'maxValue' => (int) $r['max_guests']],
    'bed' => loc($r, 'beds'),
    'amenityFeature' => array_map(fn($k) => ['@type' => 'LocationFeatureSpecification', 'name' => amenity_label($k), 'value' => true], array_values($amen)),
    'containedInPlace' => ['@id' => base_url() . '/#business'],
];
if ($from > 0 && prices_visible()) {
    $schemaRoom['offers'] = ['@type' => 'Offer', 'priceCurrency' => 'EUR', 'price' => number_format($from, 2, '.', ''), 'url' => route_url('book') . '?room=' . $r['id'],
        'priceSpecification' => ['@type' => 'UnitPriceSpecification', 'price' => number_format($from, 2, '.', ''), 'priceCurrency' => 'EUR', 'unitText' => 'NIGHT']];
}
$title = $name . ' | B&B Ravenna – Il Quercetino';
$desc = mb_substr(trim(loc($r, 'short') . ' ' . (lang() === 'it' ? 'Prenota direttamente, senza commissioni. Parcheggio gratuito, Wi-Fi, colazione.' : 'Book direct with no fees. Free parking, Wi-Fi, breakfast.')), 0, 158);
page_head([
    'title' => $title, 'desc' => $desc, 'active' => 'rooms',
    'canonical' => route_url('rooms', null, $r['slug']),
    'alternates' => ['it' => route_url('rooms', 'it', $r['slug']), 'en' => route_url('rooms', 'en', $r['slug'])],
    'image' => $ph ? photo_url($ph[0], 1600) : null,
    'schema' => [schema_breadcrumb([[t('nav_home'), route_url('home')], [t('nav_rooms'), route_url('rooms')], [$name, route_url('rooms', null, $r['slug'])]]), $schemaRoom],
]);
?>
<section class="page-hero slim"><div class="wrap">
  <nav class="crumbs"><a href="<?= route_url('home') ?>"><?= h(t('nav_home')) ?></a> › <a href="<?= route_url('rooms') ?>"><?= h(t('nav_rooms')) ?></a> › <span><?= h($name) ?></span></nav>
  <h1><?= h($name) ?></h1>
  <p class="lead"><?= h(loc($r, 'short')) ?></p>
</div></section>

<section class="section pt0"><div class="wrap">
  <div class="room-gallery">
    <?php foreach ($ph as $i => $p): ?>
      <a href="<?= h(photo_url($p, 1600)) ?>" class="rg-item<?= $i === 0 ? ' rg-main' : '' ?>" data-lightbox="room"><img src="<?= h(photo_url($p, $i === 0 ? 960 : 480)) ?>" srcset="<?= h(photo_srcset($p)) ?>" sizes="<?= $i === 0 ? '(max-width:760px) 100vw, 60vw' : '(max-width:760px) 50vw, 20vw' ?>" alt="<?= h(photo_alt($p)) ?>" <?= $i ? 'loading="lazy"' : 'fetchpriority="high"' ?> width="960" height="720"></a>
    <?php endforeach; ?>
  </div>

  <div class="room-layout">
    <div class="prose">
      <?= loc($r, 'desc') ?>
      <h2><?= h(t('amenities_title')) ?></h2>
      <ul class="amen-list">
        <?php foreach ($amen as $k): if (!isset(amenity_defs()[$k])) continue; ?>
          <li><?= icon(amenity_defs()[$k][0]) ?> <?= h(amenity_label($k)) ?></li>
        <?php endforeach; ?>
      </ul>
    </div>
    <aside class="book-box">
      <?php if ($from > 0 && prices_visible()): ?><p class="price big"><small><?= h(t('from')) ?></small> <?= h(money($from)) ?> <small>/ <?= h(t('night')) ?></small></p><?php endif; ?>
      <ul class="facts">
        <li><?= icon('users') ?> <?= h(t('max_guests', (int) $r['max_guests'])) ?></li>
        <?php if (loc($r, 'beds')): ?><li><?= icon('bed') ?> <?= h(loc($r, 'beds')) ?></li><?php endif; ?>
        <?php if ($r['size_m2']): ?><li><?= icon('terrace') ?> <?= (int) $r['size_m2'] ?> m²</li><?php endif; ?>
        <li><?= icon('clock') ?> <?= h(t('checkin_times', $biz['checkin'], $biz['checkin_to'], $biz['checkout'])) ?></li>
      </ul>
      <a class="btn btn-primary btn-block" href="<?= route_url('book') ?>?room=<?= (int) $r['id'] ?>"><?= icon('calendar') ?> <?= h(t('check_avail')) ?></a>
      <a class="btn btn-wa btn-block" href="<?= h(wa_link($biz['whatsapp'], t('wa_hello') . ' (' . $name . ')')) ?>" target="_blank" rel="noopener"><?= icon('whatsapp') ?> WhatsApp</a>
      <p class="small muted"><?= h(t('pay_at_property')) ?></p>
    </aside>
  </div>

  <?php if ($others): ?>
    <h2 class="mt"><?= h(t('all_rooms')) ?></h2>
    <div class="rooms-grid"><?php foreach ($others as $o) echo room_card($o); ?></div>
  <?php endif; ?>
</div></section>
<?php page_foot();
