<?php
$pg = page_row('rooms');
$rooms = rooms_active();
$items = [];
foreach ($rooms as $i => $r) $items[] = ['@type' => 'ListItem', 'position' => $i + 1, 'url' => route_url('rooms', null, $r['slug']), 'name' => loc($r, 'name')];
page_head([
    'title' => $pg['title'], 'desc' => $pg['meta_desc'], 'active' => 'rooms',
    'canonical' => route_url('rooms'),
    'alternates' => ['it' => route_url('rooms', 'it'), 'en' => route_url('rooms', 'en')],
    'schema' => [
        schema_breadcrumb([[t('nav_home'), route_url('home')], [t('nav_rooms'), route_url('rooms')]]),
        ['@context' => 'https://schema.org', '@type' => 'ItemList', 'itemListElement' => $items],
    ],
]);
?>
<section class="page-hero"><div class="wrap">
  <nav class="crumbs"><a href="<?= route_url('home') ?>"><?= h(t('nav_home')) ?></a> › <span><?= h(t('nav_rooms')) ?></span></nav>
  <h1><?= h($pg['h1'] ?: t('rooms_title')) ?></h1>
  <?php if ($pg['intro']): ?><p class="lead"><?= h($pg['intro']) ?></p><?php endif; ?>
</div></section>
<section class="section"><div class="wrap">
  <div class="rooms-grid"><?php foreach ($rooms as $r) echo room_card($r); ?></div>
  <?php if ($pg['body']): ?><div class="prose mt"><?= $pg['body'] ?></div><?php endif; ?>
</div></section>
<?php page_foot();
