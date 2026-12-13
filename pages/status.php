<?php
/** Pagina della singola prenotazione per l'ospite (link segreto via email). */
$b = q1('SELECT b.*, r.name_it AS room_name_it, r.name_en AS room_name_en FROM bookings b JOIN rooms r ON r.id = b.room_id WHERE b.code = ?', [$param]);
$tok = (string) ($_GET['t'] ?? '');
if (!$b || !hash_equals($b['token'], $tok)) { http_response_code(404); require __DIR__ . '/404.php'; return; }
lang($b['lang']);
if (isset($_GET['ics'])) {
    header('Content-Type: text/calendar; charset=utf-8');
    header('Content-Disposition: attachment; filename="quercetino-' . $b['code'] . '.ics"');
    echo booking_ics($b);
    return;
}
$biz = business();
page_head(['title' => t('booking_code') . ' ' . $b['code'], 'desc' => '', 'noindex' => true]);
?>
<section class="page-hero"><div class="wrap narrow">
  <span class="badge st-<?= h($b['status']) ?>"><?= h(t('st_' . $b['status'])) ?></span>
  <h1><?= h(t('booking_code')) ?> <?= h($b['code']) ?></h1>
</div></section>
<section class="section pt0"><div class="wrap narrow">
  <div class="summary-card">
    <dl>
      <dt><?= h(t('step_room')) ?></dt><dd><?= h(booking_room_name($b)) ?></dd>
      <dt><?= h(t('checkin')) ?></dt><dd><?= h(fmt_date($b['checkin'])) ?> · <?= h($biz['checkin']) ?>–<?= h($biz['checkin_to']) ?></dd>
      <dt><?= h(t('checkout')) ?></dt><dd><?= h(fmt_date($b['checkout'])) ?> · <?= h($biz['checkout']) ?></dd>
      <dt><?= h(t('guests')) ?></dt><dd><?= h(guests_label($b)) ?></dd>
      <?php if ((float) $b['total'] > 0 && prices_visible()): ?><dt><?= h(t('total')) ?></dt><dd><b><?= h(money($b['total'])) ?></b></dd><?php endif; ?>
    </dl>
    <p class="small muted"><?= h(t('pay_at_property')) ?></p>
    <div class="btn-row">
      <a class="btn btn-wa" href="<?= h(wa_link($biz['whatsapp'], t('wa_owner_text', $b['code'], fmt_date($b['checkin'], null, false), fmt_date($b['checkout'], null, false), guests_label($b)))) ?>" target="_blank" rel="noopener"><?= icon('whatsapp') ?> <?= h(t('send_wa_owner')) ?></a>
      <a class="btn btn-ghost" href="?t=<?= h($tok) ?>&amp;ics=1"><?= icon('calendar') ?> <?= h(t('add_calendar')) ?></a>
      <a class="btn btn-ghost" href="<?= h(maps_link()) ?>" target="_blank" rel="noopener"><?= icon('car') ?> <?= h(t('directions')) ?></a>
    </div>
  </div>
</div></section>
<?php page_foot();
