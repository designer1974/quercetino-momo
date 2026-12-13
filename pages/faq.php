<?php
$pg = page_row('faq');
$faq = faq_list($pg);
page_head([
    'title' => $pg['title'], 'desc' => $pg['meta_desc'], 'active' => 'faq',
    'canonical' => route_url('faq'),
    'alternates' => ['it' => route_url('faq', 'it'), 'en' => route_url('faq', 'en')],
    'schema' => [schema_faq($faq), schema_breadcrumb([[t('nav_home'), route_url('home')], [t('nav_faq'), route_url('faq')]])],
]);
?>
<section class="page-hero"><div class="wrap narrow">
  <nav class="crumbs"><a href="<?= route_url('home') ?>"><?= h(t('nav_home')) ?></a> › <span><?= h(t('nav_faq')) ?></span></nav>
  <h1><?= h($pg['h1'] ?: t('faq_title')) ?></h1>
  <?php if ($pg['intro']): ?><p class="lead"><?= h($pg['intro']) ?></p><?php endif; ?>
</div></section>
<section class="section pt0"><div class="wrap narrow">
  <?= faq_html($faq) ?>
  <?php if ($pg['body']): ?><div class="prose mt"><?= $pg['body'] ?></div><?php endif; ?>
</div></section>
<?php page_foot();
