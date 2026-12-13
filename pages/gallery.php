<?php
$pg = page_row('gallery');
$all = photos(null, true);
page_head([
    'title' => $pg['title'], 'desc' => $pg['meta_desc'], 'active' => 'gallery',
    'canonical' => route_url('gallery'),
    'alternates' => ['it' => route_url('gallery', 'it'), 'en' => route_url('gallery', 'en')],
    'schema' => [
        schema_breadcrumb([[t('nav_home'), route_url('home')], [t('nav_gallery'), route_url('gallery')]]),
        ['@context' => 'https://schema.org', '@type' => 'ImageGallery', 'name' => $pg['h1'] ?: $pg['title'],
         'image' => array_map(fn($p) => ['@type' => 'ImageObject', 'contentUrl' => photo_url($p, 1600), 'caption' => photo_alt($p)], $all)],
    ],
]);
?>
<section class="page-hero"><div class="wrap">
  <nav class="crumbs"><a href="<?= route_url('home') ?>"><?= h(t('nav_home')) ?></a> › <span><?= h(t('nav_gallery')) ?></span></nav>
  <h1><?= h($pg['h1'] ?: t('gallery_title')) ?></h1>
  <?php if ($pg['intro']): ?><p class="lead"><?= h($pg['intro']) ?></p><?php endif; ?>
</div></section>
<section class="section pt0"><div class="wrap">
  <div class="gal-grid">
    <?php foreach ($all as $p): ?>
      <figure><a href="<?= h(photo_url($p, 1600)) ?>" data-lightbox="all"><img src="<?= h(photo_url($p, 480)) ?>" srcset="<?= h(photo_srcset($p)) ?>" sizes="(max-width:760px) 50vw, 33vw" alt="<?= h(photo_alt($p)) ?>" loading="lazy" width="480" height="360"></a><figcaption><?= h(photo_alt($p)) ?></figcaption></figure>
    <?php endforeach; ?>
  </div>
</div></section>
<?php page_foot();
