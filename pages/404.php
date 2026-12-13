<?php
page_head(['title' => t('not_found') . ' | Il Quercetino di Momo', 'desc' => t('not_found_sub'), 'noindex' => true]);
?>
<section class="page-hero"><div class="wrap narrow center">
  <h1><?= h(t('not_found')) ?></h1>
  <p class="lead"><?= h(t('not_found_sub')) ?></p>
  <p><a class="btn btn-primary" href="<?= route_url('book') ?>"><?= h(t('book_now')) ?></a> <a class="btn btn-ghost" href="<?= route_url('home') ?>"><?= h(t('nav_home')) ?></a></p>
</div></section>
<?php page_foot();
