<?php
$pg = page_row('privacy');
page_head([
    'title' => $pg['title'], 'desc' => $pg['meta_desc'], 'active' => 'privacy',
    'canonical' => route_url('privacy'),
    'alternates' => ['it' => route_url('privacy', 'it'), 'en' => route_url('privacy', 'en')],
]);
?>
<section class="page-hero"><div class="wrap narrow"><h1><?= h($pg['h1'] ?: 'Privacy') ?></h1></div></section>
<section class="section pt0"><div class="wrap narrow prose"><?= $pg['body'] ?></div></section>
<?php page_foot();
