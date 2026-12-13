<?php
$pg = page_row('home');
$faq = faq_list($pg);
$rooms = rooms_active();
$slides = [];
foreach (['giardino-bed-and-breakfast-ravenna-tramonto', 'camera-1-letto-ottone-porta-giardino-ravenna', 'casale-il-quercetino-di-momo-ravenna', 'camera-2-matrimoniale-aria-condizionata-ravenna', 'portico-ingresso-camere-b-and-b-ravenna'] as $f) {
    if ($ph = q1('SELECT * FROM photos WHERE file = ?', [$f])) $slides[] = $ph;
}
if (!$slides) $slides = array_slice(photos(null, true), 0, 4);
$hero = $slides[0] ?? null;
$os = open_status();
$gal = array_slice(photos(null, true), 0, 8);
$reviews = qall('SELECT * FROM reviews WHERE active = 1 ORDER BY review_date DESC, id DESC LIMIT 6');
$biz = business();

page_head([
    'title' => $pg['title'], 'desc' => $pg['meta_desc'], 'active' => 'home', 'body' => 'is-home',
    'canonical' => route_url('home'),
    'alternates' => ['it' => route_url('home', 'it'), 'en' => route_url('home', 'en')],
    'preload_img' => $hero ? [photo_url($hero, 960), photo_srcset($hero)] : null,
    'schema' => [schema_business(), schema_faq($faq),
        ['@context' => 'https://schema.org', '@type' => 'WebSite', 'name' => $biz['name'], 'url' => base_url() . '/', 'inLanguage' => lang() === 'en' ? 'en' : 'it']],
]);
?>
<section class="hero">
  <div class="hero-media" data-slider>
    <?php foreach ($slides as $i => $sl): ?>
      <img class="hero-img<?= $i === 0 ? ' on' : '' ?>" src="<?= h(photo_url($sl, $i === 0 ? 960 : 480)) ?>" <?= $i === 0 ? 'srcset="' . h(photo_srcset($sl)) . '" fetchpriority="high"' : 'data-src="' . h(photo_url($sl, 1600)) . '" loading="lazy"' ?> sizes="100vw" alt="<?= h(photo_alt($sl)) ?>" width="1600" height="1200">
    <?php endforeach; ?>
    <div class="hero-wash" aria-hidden="true"></div>
    <?php if (count($slides) > 1): ?><div class="hero-dots" role="tablist"><?php foreach ($slides as $i => $sl): ?><button type="button" class="<?= $i === 0 ? 'on' : '' ?>" aria-label="Foto <?= $i + 1 ?>"></button><?php endforeach; ?></div><?php endif; ?>
  </div>
  <div class="wrap hero-inner">
    <p class="kicker"><span class="st-dot on"></span><?= h(t('hero_kicker')) ?></p>
    <h1><?= h($pg['h1'] ?: t('hero_title')) ?></h1>
    <p class="hero-sub"><?= h($pg['intro'] ?: t('hero_sub')) ?></p>
    <div class="hero-cta">
      <a class="btn btn-primary btn-lg" href="<?= route_url('book') ?>"><?= icon('calendar') ?> <?= h(t('book_now')) ?></a>
      <a class="btn btn-glass btn-lg" href="<?= h(wa_link($biz['whatsapp'], t('wa_hello'))) ?>" target="_blank" rel="noopener"><?= icon('whatsapp') ?> WhatsApp</a>
    </div>
    <?php if (setting('rating_value')): ?>
      <a class="rating-pill" href="<?= h(setting('link_booking', route_url('home'))) ?>" target="_blank" rel="noopener nofollow"><b><?= h(setting('rating_value')) ?></b> <?= h(t('rating_on', setting('rating_label', 'Buono'), setting('rating_source', 'Booking.com'), setting('rating_count', ''))) ?></a>
    <?php endif; ?>
    <?= quick_book_form('qb-hero') ?>
  </div>
</section>

<section class="infostrip">
  <div class="wrap info-grid">
    <a class="info-card" href="tel:+<?= phone_digits($biz['phone']) ?>"><span class="ic-b"><?= icon('phone') ?></span><span><b><?= h($biz['phone']) ?></b><small><?= lang() === 'it' ? 'Chiama o scrivi su WhatsApp' : 'Call or message on WhatsApp' ?></small></span></a>
    <a class="info-card" href="<?= h(maps_link()) ?>" target="_blank" rel="noopener"><span class="ic-b"><?= icon('pin') ?></span><span><b><?= h($biz['street']) ?></b><small><?= h($biz['zip'] . ' ' . $biz['city']) ?> · <?= h(t('directions')) ?></small></span></a>
    <a class="info-card" href="#orari"><span class="ic-b <?= $os['open'] ? 'ok' : 'ko' ?>"><?= icon('clock') ?></span><span><b><?= $os['open'] ? (lang() === 'it' ? 'Aperto ora' : 'Open now') : (lang() === 'it' ? 'Chiuso ora' : 'Closed now') ?></b><small><?= h(ucfirst($os['label'])) ?></small></span></a>
  </div>
</section>

<section class="band amen-band">
  <div class="wrap">
    <ul class="amen-row">
      <?php foreach (['parking', 'wifi', 'breakfast', 'garden', 'pets', 'ac'] as $k): ?>
        <li><?= icon(amenity_defs()[$k][0]) ?><span><?= h(amenity_label($k)) ?></span></li>
      <?php endforeach; ?>
    </ul>
  </div>
</section>

<section class="section">
  <div class="wrap">
    <div class="sec-head">
      <h2><?= h(t('rooms_title')) ?></h2>
      <p><?= h(t('rooms_sub')) ?></p>
    </div>
    <div class="rooms-grid"><?php foreach ($rooms as $r) echo room_card($r); ?></div>
  </div>
</section>

<section class="section direct">
  <div class="wrap">
    <h2 class="center"><?= h(t('direct_title')) ?></h2>
    <div class="direct-grid">
      <?php foreach ([['euro', 1], ['whatsapp', 2], ['shield', 3], ['chat', 4]] as [$ic, $n]): ?>
        <div class="direct-item"><span class="di-ic"><?= icon($ic) ?></span><h3><?= h(t("direct_{$n}_t")) ?></h3><p><?= h(t("direct_{$n}_d")) ?></p></div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<?php if ($pg['body']): ?>
<section class="section prose-sec">
  <div class="wrap prose"><?= $pg['body'] ?></div>
</section>
<?php endif; ?>

<section class="section gal-sec">
  <div class="wrap">
    <div class="sec-head"><h2><?= h(t('gallery_title')) ?></h2></div>
    <div class="mosaic">
      <?php foreach ($gal as $i => $p): ?>
        <a href="<?= h(photo_url($p, 1600)) ?>" class="m-item m<?= $i ?>" data-lightbox="home"><img src="<?= h(photo_url($p, 480)) ?>" srcset="<?= h(photo_srcset($p)) ?>" sizes="(max-width:760px) 50vw, 25vw" alt="<?= h(photo_alt($p)) ?>" loading="lazy" width="480" height="360"></a>
      <?php endforeach; ?>
    </div>
    <p class="center"><a class="btn btn-ghost" href="<?= route_url('gallery') ?>"><?= h(t('nav_gallery')) ?> →</a></p>
  </div>
</section>

<section class="section loc-sec">
  <div class="wrap loc-grid">
    <div>
      <h2><?= h(t('location_title')) ?></h2>
      <p class="addr"><?= icon('pin') ?> <?= h($biz['street'] . ', ' . $biz['zip'] . ' ' . $biz['city']) ?></p>
      <ul class="dist">
        <?php foreach (distances() as $d): ?>
          <li><?= icon($d['icon'] ?? 'car') ?><span><?= h(lang() === 'en' && !empty($d['en']) ? $d['en'] : $d['it']) ?></span><b><?= h($d['km']) ?> km</b></li>
        <?php endforeach; ?>
      </ul>
      <p><a class="btn btn-primary" href="<?= h(maps_link()) ?>" target="_blank" rel="noopener"><?= icon('car') ?> <?= h(t('directions')) ?></a>
         <a class="btn btn-ghost" href="<?= route_url('location') ?>"><?= h(t('nav_location')) ?> →</a></p>
    </div>
    <?php if ($p2 = q1("SELECT * FROM photos WHERE file = 'casale-il-quercetino-di-momo-ravenna'")): ?>
      <img class="loc-img" src="<?= h(photo_url($p2, 960)) ?>" srcset="<?= h(photo_srcset($p2)) ?>" sizes="(max-width:760px) 100vw, 50vw" alt="<?= h(photo_alt($p2)) ?>" loading="lazy" width="960" height="720">
    <?php endif; ?>
  </div>
</section>

<?php if ($reviews): ?>
<section class="section">
  <div class="wrap">
    <h2 class="center"><?= h(t('reviews_title')) ?></h2>
    <div class="reviews">
      <?php foreach ($reviews as $rv): ?>
        <figure class="review">
          <div class="stars" aria-label="<?= (int) $rv['rating'] ?>/5"><?= str_repeat(icon('star', 'ic star'), (int) $rv['rating']) ?></div>
          <blockquote><?= nl2br(h($rv['text'])) ?></blockquote>
          <figcaption><b><?= h($rv['name']) ?></b><?= $rv['country'] ? ' · ' . h($rv['country']) : '' ?><?= $rv['source'] ? ' · ' . h($rv['source']) : '' ?></figcaption>
        </figure>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<section class="section hours-sec" id="orari">
  <div class="wrap hours-grid">
    <div class="hours-card">
      <h2><?= lang() === 'it' ? 'Orari reception' : 'Reception hours' ?></h2>
      <p class="muted"><?= lang() === 'it' ? 'Le prenotazioni online sono sempre aperte, 24 ore su 24.' : 'Online booking is always open, 24/7.' ?></p>
      <table class="hours">
        <?php $dn = day_names(); foreach (hours_get() as $d => $rg): ?>
          <tr class="<?= (int) date('N') === $d ? 'today' : '' ?>"><th><?= h($dn[$d]) ?></th><td><?= h(hours_text($rg)) ?></td></tr>
        <?php endforeach; ?>
      </table>
      <p class="small"><?= icon('clock') ?> <?= h(t('checkin_times', $biz['checkin'], $biz['checkin_to'], $biz['checkout'])) ?></p>
    </div>
    <div class="map-box" data-map="https://maps.google.com/maps?q=<?= h(rawurlencode($biz['name'] . ', ' . $biz['street'] . ', ' . $biz['zip'] . ' ' . $biz['city'])) ?>&z=14&output=embed">
      <?= icon('pin', 'ic big') ?>
      <b><?= h($biz['name']) ?></b><span><?= h($biz['street'] . ', ' . $biz['zip'] . ' ' . $biz['city']) ?></span>
      <button type="button" class="btn btn-ghost"><?= h(t('open_map')) ?></button>
      <a class="btn btn-primary" href="<?= h(maps_link()) ?>" target="_blank" rel="noopener"><?= icon('car') ?> <?= h(t('directions')) ?></a>
    </div>
  </div>
</section>

<?php if ($faq): ?>
<section class="section">
  <div class="wrap narrow">
    <h2 class="center"><?= h(t('faq_title')) ?></h2>
    <?= faq_html($faq) ?>
  </div>
</section>
<?php endif; ?>

<section class="cta">
  <div class="wrap cta-inner">
    <h2><?= h(t('cta_title')) ?></h2>
    <p><?= h(t('cta_sub')) ?></p>
    <a class="btn btn-light" href="<?= route_url('book') ?>"><?= icon('calendar') ?> <?= h(t('book_now')) ?></a>
  </div>
</section>
<?php page_foot();
