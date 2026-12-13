<?php
require __DIR__ . '/inc/boot.php';
require_admin();
admin_head('Altro');
$links = ['rooms.php' => ['bed', 'Camere e foto'], 'prices.php' => ['euro', 'Prezzi e stagioni'], 'pages.php' => ['search', 'SEO e pagine'], 'reviews.php' => ['star', 'Recensioni'],
    'notifications.php' => ['bell', 'Notifiche e app'], 'alarm.php' => ['siren', 'Centrale allarme'], 'settings.php' => ['gear', 'Impostazioni'], 'logout.php' => ['out', 'Esci']];
?>
<h1>Menu</h1>
<div class="more-grid">
  <?php foreach ($links as $u => [$ic, $l]): ?><a href="<?= $u ?>" class="more-i"><?= admin_icon($ic) ?><span><?= h($l) ?></span></a><?php endforeach; ?>
  <a href="<?= base_url() ?>/" target="_blank" class="more-i"><?= admin_icon('chart') ?><span>Apri il sito</span></a>
</div>
<?php admin_foot();
