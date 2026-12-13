<?php
$pg = page_row('location');
$faq = faq_list($pg);
$biz = business();
$q = ($biz['lat'] && $biz['lng']) ? $biz['lat'] . ',' . $biz['lng'] : $biz['name'] . ', ' . $biz['street'] . ', ' . $biz['zip'] . ' ' . $biz['city'];
page_head([
    'title' => $pg['title'], 'desc' => $pg['meta_desc'], 'active' => 'location',
    'canonical' => route_url('location'),
    'alternates' => ['it' => route_url('location', 'it'), 'en' => route_url('location', 'en')],
    'schema' => [schema_business(), schema_faq($faq), schema_breadcrumb([[t('nav_home'), route_url('home')], [t('nav_location'), route_url('location')]])],
]);
?>
<section class="page-hero"><div class="wrap">
  <nav class="crumbs"><a href="<?= route_url('home') ?>"><?= h(t('nav_home')) ?></a> › <span><?= h(t('nav_location')) ?></span></nav>
  <h1><?= h($pg['h1'] ?: t('location_title')) ?></h1>
  <?php if ($pg['intro']): ?><p class="lead"><?= h($pg['intro']) ?></p><?php endif; ?>
</div></section>
<section class="section pt0"><div class="wrap loc-grid">
  <div>
    <p class="addr"><?= icon('pin') ?> <b><?= h($biz['name']) ?></b><br><?= h($biz['street'] . ', ' . $biz['zip'] . ' ' . $biz['city'] . ' (' . $biz['province'] . ')') ?></p>
    <h2><?= h(t('distances')) ?></h2>
    <ul class="dist">
      <?php foreach (distances() as $d): ?>
        <li><?= icon($d['icon'] ?? 'car') ?><span><?= h(lang() === 'en' && !empty($d['en']) ? $d['en'] : $d['it']) ?></span><b><?= h($d['km']) ?> km</b></li>
      <?php endforeach; ?>
    </ul>
    <p><a class="btn btn-primary" href="<?= h(maps_link()) ?>" target="_blank" rel="noopener"><?= icon('car') ?> <?= h(t('directions')) ?></a></p>
  </div>
  <div class="map-box" data-map="https://maps.google.com/maps?q=<?= h(rawurlencode($q)) ?>&z=14&output=embed">
    <button type="button" class="btn btn-ghost"><?= icon('pin') ?> <?= h(t('open_map')) ?></button>
    <p class="small muted"><?= h(t('map_notice')) ?></p>
  </div>
</div></section>
<?php if ($pg['body']): ?><section class="section pt0"><div class="wrap prose"><?= $pg['body'] ?></div></section><?php endif; ?>
<?php if ($faq): ?><section class="section pt0"><div class="wrap narrow"><h2><?= h(t('faq_title')) ?></h2><?= faq_html($faq) ?></div></section><?php endif; ?>
<?php page_foot();
