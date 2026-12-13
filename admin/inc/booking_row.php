<?php /** @var array $b */ ?>
<a class="brow" href="booking.php?id=<?= (int) $b['id'] ?>">
  <span class="brow-date"><b><?= date('d', strtotime($b['checkin'])) ?></b><small><?= ['gen','feb','mar','apr','mag','giu','lug','ago','set','ott','nov','dic'][(int) date('n', strtotime($b['checkin'])) - 1] ?></small></span>
  <span class="brow-main">
    <b><?= h($b['first_name'] . ' ' . $b['last_name']) ?></b> <?= status_badge($b['status']) ?><?= $b['source'] !== 'web' ? ' <span class="badge">' . h($b['source']) . '</span>' : '' ?>
    <small><?= h($b['room_name_it']) ?> · <?= h(fmt_date($b['checkin'], 'it', false)) ?> → <?= h(fmt_date($b['checkout'], 'it', false)) ?> · <?= (int) $b['nights'] ?> notti · <?= (int) $b['adults'] + (int) $b['children'] ?> osp.<?= $b['pets'] ? ' · 🐾' : '' ?></small>
  </span>
  <span class="brow-r"><?= (float) $b['total'] > 0 ? h(money($b['total'])) : '' ?><small><?= h($b['code']) ?></small></span>
</a>
