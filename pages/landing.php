<?php
/** Landing page SEO gestite dall'admin (pagine "parole chiave"). */
$pg = $param;
$faq = faq_list($pg);
$url = base_url() . '/' . ($pg['lang'] === 'en' ? 'en/' : '') . $pg['slug'];
$alts = [];
foreach (qall("SELECT slug, lang FROM pages WHERE (pair_key = ? OR slug = ?) AND kind = 'landing' AND active = 1", [$pg['pair_key'] ?? $pg['slug'], $pg['slug']]) as $a) {
    if (!isset($alts[$a['lang']])) $alts[$a['lang']] = base_url() . '/' . ($a['lang'] === 'en' ? 'en/' : '') . $a['slug'];
}
$alts[$pg['lang']] = $url;
$rooms = rooms_active();
$photo = q1("SELECT * FROM photos WHERE in_gallery = 1 AND file NOT LIKE 'bagno%' AND file NOT LIKE 'angolo%' AND file NOT LIKE 'insegna%' ORDER BY RAND() LIMIT 1");
page_head([
    'title' => $pg['title'], 'desc' => $pg['meta_desc'], 'canonical' => $url, 'alternates' => count($alts) > 1 ? $alts : [],
    'schema' => [schema_business(), schema_faq($faq), schema_breadcrumb([[t('nav_home'), route_url('home')], [$pg['h1'] ?: $pg['title'], $url]])],
]);
?>
<section class="page-hero"><div class="wrap">
  <nav class="crumbs"><a href="<?= route_url('home') ?>"><?= h(t('nav_home')) ?></a> › <span><?= h($pg['h1'] ?: $pg['title']) ?></span></nav>
  <h1><?= h($pg['h1'] ?: $pg['title']) ?></h1>
  <?php if ($pg['intro']): ?><p class="lead"><?= h($pg['intro']) ?></p><?php endif; ?>
  <?= quick_book_form('qb-inline') ?>
</div></section>
<section class="section"><div class="wrap landing-grid">
  <article class="prose"><?= $pg['body'] ?></article>
  <aside>
    <?php if ($photo): ?><img class="rounded" src="<?= h(photo_url($photo, 960)) ?>" srcset="<?= h(photo_srcset($photo)) ?>" sizes="(max-width:760px) 100vw, 35vw" alt="<?= h(photo_alt($photo)) ?>" loading="lazy" width="960" height="720"><?php endif; ?>
    <ul class="amen-list compact">
      <?php foreach (['parking', 'wifi', 'breakfast', 'garden', 'pets', 'ac', 'bathroom'] as $k): ?><li><?= icon(amenity_defs()[$k][0]) ?> <?= h(amenity_label($k)) ?></li><?php endforeach; ?>
    </ul>
  </aside>
</div></section>
<section class="section pt0"><div class="wrap">
  <h2><?= h(t('rooms_title')) ?></h2>
  <div class="rooms-grid"><?php foreach ($rooms as $r) echo room_card($r); ?></div>
  <?php if ($faq): ?><h2 class="mt"><?= h(t('faq_title')) ?></h2><?= faq_html($faq) ?><?php endif; ?>
</div></section>
<section class="cta"><div class="wrap cta-inner">
  <h2><?= h(t('cta_title')) ?></h2><p><?= h(t('cta_sub')) ?></p>
  <a class="btn btn-light" href="<?= route_url('book') ?>"><?= icon('calendar') ?> <?= h(t('book_now')) ?></a>
</div></section>
<?php page_foot();
