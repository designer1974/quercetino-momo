<?php
$pg = page_row('contact');
$biz = business();
page_head([
    'title' => $pg['title'], 'desc' => $pg['meta_desc'], 'active' => 'contact',
    'canonical' => route_url('contact'),
    'alternates' => ['it' => route_url('contact', 'it'), 'en' => route_url('contact', 'en')],
    'schema' => [schema_business(), schema_breadcrumb([[t('nav_home'), route_url('home')], [t('nav_contact'), route_url('contact')]])],
]);
?>
<section class="page-hero"><div class="wrap">
  <nav class="crumbs"><a href="<?= route_url('home') ?>"><?= h(t('nav_home')) ?></a> › <span><?= h(t('nav_contact')) ?></span></nav>
  <h1><?= h($pg['h1'] ?: t('contact_us')) ?></h1>
  <?php if ($pg['intro']): ?><p class="lead"><?= h($pg['intro']) ?></p><?php endif; ?>
</div></section>
<section class="section pt0"><div class="wrap contact-grid">
  <a class="contact-card wa" href="<?= h(wa_link($biz['whatsapp'], t('wa_hello'))) ?>" target="_blank" rel="noopener"><?= icon('whatsapp') ?><b>WhatsApp</b><span><?= h($biz['whatsapp']) ?></span></a>
  <a class="contact-card" href="tel:+<?= phone_digits($biz['phone']) ?>"><?= icon('phone') ?><b><?= h(t('call')) ?></b><span><?= h($biz['phone']) ?></span></a>
  <?php if ($biz['email']): ?><a class="contact-card" href="mailto:<?= h($biz['email']) ?>"><?= icon('mail') ?><b>Email</b><span><?= h($biz['email']) ?></span></a><?php endif; ?>
  <a class="contact-card" href="<?= h(maps_link()) ?>" target="_blank" rel="noopener"><?= icon('pin') ?><b><?= h(t('address')) ?></b><span><?= h($biz['street'] . ', ' . $biz['zip'] . ' ' . $biz['city']) ?></span></a>
</div>
<div class="wrap mt" id="orari"><div class="hours-card"><h2><?= lang() === 'it' ? 'Orari reception' : 'Reception hours' ?></h2>
  <table class="hours"><?php $dn = day_names(); foreach (hours_get() as $d => $rg): ?><tr class="<?= (int) date('N') === $d ? 'today' : '' ?>"><th><?= h($dn[$d]) ?></th><td><?= h(hours_text($rg)) ?></td></tr><?php endforeach; ?></table></div></div>
<?php if ($pg['body']): ?><div class="wrap prose mt"><?= $pg['body'] ?></div><?php endif; ?>
</section>
<?php page_foot();
