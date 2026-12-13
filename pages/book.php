<?php
$pg = page_row('book');
$rooms = rooms_active();
$biz = business();
$jsRooms = [];
foreach ($rooms as $r) {
    $p = photos((int) $r['id'])[0] ?? null;
    $jsRooms[] = [
        'id' => (int) $r['id'], 'name' => loc($r, 'name'), 'short' => loc($r, 'short'), 'beds' => loc($r, 'beds'),
        'max' => (int) $r['max_guests'], 'img' => $p ? photo_url($p, 480) : '', 'alt' => $p ? photo_alt($p) : '',
        'url' => route_url('rooms', null, $r['slug']),
    ];
}
$tax = (float) setting('tourist_tax', '0');
$cfg = [
    'api' => base_url() . '/api',
    'lang' => lang(),
    'rooms' => $jsRooms,
    'pricesVisible' => prices_visible(),
    'maxGuests' => max(array_column($jsRooms, 'max') ?: [2]),
    'minNights' => (int) setting('min_nights', '1'),
    'prefill' => [
        'in' => valid_ymd((string) ($_GET['in'] ?? '')) ? $_GET['in'] : '',
        'out' => valid_ymd((string) ($_GET['out'] ?? '')) ? $_GET['out'] : '',
        'ad' => max(1, min(6, (int) ($_GET['ad'] ?? 2))),
        'room' => (int) ($_GET['room'] ?? 0),
    ],
    'petsAllowed' => setting('pets_allowed', '1') === '1',
    'whatsapp' => wa_link($biz['whatsapp']),
    't' => [
        'tap_checkin' => t('tap_checkin'), 'tap_checkout' => t('tap_checkout'), 'night' => t('night'), 'nights' => t('nights'),
        'no_rooms' => t('no_rooms'), 'choose' => t('choose'), 'chosen' => t('chosen'), 'min_nights' => t('min_nights'),
        'too_many' => t('too_many_guests'), 'total' => t('total'), 'price_on_request' => t('price_on_request'),
        'err_generic' => t('err_generic'), 'err_required' => t('err_required'), 'err_unavailable' => t('err_unavailable'),
        'sending' => t('sending'), 'send' => t('send_request'), 'from' => t('from'), 'max_guests' => t('max_guests'),
        'today' => lang() === 'it' ? 'oggi' : 'today', 'busy' => lang() === 'it' ? 'Occupata' : 'Booked',
        'free_from' => lang() === 'it' ? 'di nuovo libera dal %s' : 'free again from %s',
        'all_busy' => lang() === 'it' ? 'Tutte le camere sono occupate la notte di %s.' : 'All rooms are booked on the night of %s.',
        'first_free' => lang() === 'it' ? 'Prima data libera: %s.' : 'First free date: %s.',
        'rooms_free' => lang() === 'it' ? 'camere libere' : 'rooms free',
        'adults' => t('adults'), 'children' => t('children'), 'pets' => t('pets'),
        'months' => lang() === 'it'
            ? ['Gennaio','Febbraio','Marzo','Aprile','Maggio','Giugno','Luglio','Agosto','Settembre','Ottobre','Novembre','Dicembre']
            : ['January','February','March','April','May','June','July','August','September','October','November','December'],
        'wd' => lang() === 'it' ? ['L','M','M','G','V','S','D'] : ['M','T','W','T','F','S','S'],
    ],
];
page_head([
    'title' => $pg['title'], 'desc' => $pg['meta_desc'], 'active' => 'book', 'body' => 'is-book',
    'canonical' => route_url('book'),
    'alternates' => ['it' => route_url('book', 'it'), 'en' => route_url('book', 'en')],
    'schema' => [schema_breadcrumb([[t('nav_home'), route_url('home')], [t('nav_book'), route_url('book')]])],
]);
?>
<section class="page-hero slim"><div class="wrap">
  <h1><?= h($pg['h1'] ?: t('book_now')) ?></h1>
  <p class="lead"><?= h($pg['intro'] ?: t('pay_at_property')) ?></p>
</div></section>

<section class="section pt0"><div class="wrap book-wrap">
  <ol class="steps" aria-label="Steps">
    <li class="is-on" data-step-ind="1"><span>1</span><?= h(t('step_dates')) ?></li>
    <li data-step-ind="2"><span>2</span><?= h(t('step_room')) ?></li>
    <li data-step-ind="3"><span>3</span><?= h(t('step_details')) ?></li>
    <li data-step-ind="4"><span>✓</span><?= h(t('step_done')) ?></li>
  </ol>

  <div class="book-main">
    <!-- STEP 1: date e ospiti -->
    <div class="step" data-step="1">
      <h2><?= h(t('choose_dates')) ?></h2>
      <p class="hint" id="calHint"><?= h(t('tap_checkin')) ?></p>
      <div class="cal" id="cal" aria-live="polite"></div>
      <div class="legend"><span class="lg free"></span><?= h(t('legend_free')) ?> <span class="lg part"></span><?= lang() === 'it' ? 'Parzialmente libero' : 'Partly free' ?> <span class="lg busy"></span><?= h(t('legend_busy')) ?> <span class="lg sel"></span><?= h(t('legend_sel')) ?> <span class="lg tod"></span><?= lang() === 'it' ? 'Oggi' : 'Today' ?>
        <?php if (count($jsRooms) > 1): ?><span class="lg-dots"><i class="f"></i><i class="b"></i></span><?= lang() === 'it' ? 'un pallino per camera: verde libera, rosso occupata' : 'one dot per room: green free, red booked' ?><?php endif; ?></div>

      <div class="guests-box">
        <div class="stepper"><span><?= h(t('adults')) ?></span><button type="button" data-dec="ad" aria-label="−">−</button><output id="adOut">2</output><button type="button" data-inc="ad" aria-label="+">+</button></div>
        <div class="stepper"><span><?= h(t('children_age')) ?></span><button type="button" data-dec="ch" aria-label="−">−</button><output id="chOut">0</output><button type="button" data-inc="ch" aria-label="+">+</button></div>
        <?php if (setting('pets_allowed', '1') === '1'): ?>
        <label class="switch"><input type="checkbox" id="pets"><span class="sw"></span><?= icon('pets') ?> <?= h(t('pets_q')) ?></label>
        <?php endif; ?>
      </div>
      <div class="step-actions"><button type="button" class="btn btn-primary btn-lg" id="toStep2" disabled><?= h(t('continue')) ?> →</button></div>
    </div>

    <!-- STEP 2: camera -->
    <div class="step" data-step="2" hidden>
      <h2><?= h(t('available_rooms')) ?></h2>
      <div id="roomList" class="room-pick"></div>
      <div class="step-actions"><button type="button" class="btn btn-ghost" data-back="1">← <?= h(t('back')) ?></button><button type="button" class="btn btn-primary btn-lg" id="toStep3" disabled><?= h(t('continue')) ?> →</button></div>
    </div>

    <!-- STEP 3: dati ospite -->
    <form class="step book-form" data-step="3" id="bookForm" hidden novalidate>
      <h2><?= h(t('step_details')) ?></h2>
      <div class="fgrid">
        <label><?= h(t('first_name')) ?> *<input name="first_name" required autocomplete="given-name" maxlength="80"></label>
        <label><?= h(t('last_name')) ?> *<input name="last_name" required autocomplete="family-name" maxlength="80"></label>
        <label><?= h(t('phone')) ?> *<input name="phone" type="tel" required autocomplete="tel" inputmode="tel" maxlength="40" placeholder="+39 …"></label>
        <label><?= h(t('email')) ?> *<input name="email" type="email" required autocomplete="email" maxlength="160"></label>
        <label><?= h(t('arrival_time')) ?>
          <select name="arrival_time"><option value="">—</option><?php for ($hh = 12; $hh <= 23; $hh++): ?><option><?= sprintf('%02d:00', $hh) ?></option><?php endfor; ?></select>
        </label>
        <label><?= h(t('country')) ?><input name="country" autocomplete="country-name" maxlength="60" value="<?= lang() === 'it' ? 'Italia' : '' ?>"></label>
        <label class="full"><?= h(t('notes')) ?><textarea name="notes" rows="3" maxlength="1000"></textarea></label>
        <label class="check full"><input type="checkbox" name="whatsapp" checked> <?= icon('whatsapp') ?> <?= h(t('wa_ok')) ?></label>
        <label class="check full"><input type="checkbox" name="privacy" required> <span><?= sprintf(t('privacy_ok'), h(route_url('privacy'))) ?></span></label>
        <input type="text" name="website" class="hp" tabindex="-1" autocomplete="off" aria-hidden="true">
      </div>
      <p class="form-err" id="formErr" role="alert" hidden></p>
      <div class="step-actions"><button type="button" class="btn btn-ghost" data-back="2">← <?= h(t('back')) ?></button><button type="submit" class="btn btn-primary btn-lg" id="sendBtn"><?= h(t('send_request')) ?></button></div>
    </form>

    <!-- STEP 4: fatto -->
    <div class="step done" data-step="4" hidden>
      <div class="done-ic"><?= icon('check') ?></div>
      <h2><?= h(t('done_title')) ?></h2>
      <p><?= h(t('done_sub')) ?></p>
      <p class="code-box"><?= h(t('booking_code')) ?>: <b id="doneCode"></b></p>
      <div class="btn-row">
        <a class="btn btn-wa" id="doneWa" target="_blank" rel="noopener" href="#"><?= icon('whatsapp') ?> <?= h(t('send_wa_owner')) ?></a>
        <a class="btn btn-ghost" id="doneIcs" href="#"><?= icon('calendar') ?> <?= h(t('add_calendar')) ?></a>
        <a class="btn btn-ghost" id="doneView" href="#"><?= h(t('view_booking')) ?></a>
      </div>
    </div>
  </div>

  <aside class="book-side">
    <div class="sum" id="summary">
      <h3><?= h(t('details')) ?></h3>
      <dl>
        <dt><?= h(t('checkin')) ?></dt><dd id="sIn">—</dd>
        <dt><?= h(t('checkout')) ?></dt><dd id="sOut">—</dd>
        <dt><?= h(t('guests')) ?></dt><dd id="sGuests">2</dd>
        <dt><?= h(t('step_room')) ?></dt><dd id="sRoom">—</dd>
      </dl>
      <div id="sLines" class="lines"></div>
      <p class="sum-total" id="sTotal" hidden></p>
    </div>
    <ul class="trust">
      <li><?= icon('euro') ?> <?= h(t('direct_1_t')) ?></li>
      <li><?= icon('shield') ?> <?= h(t('pay_at_property')) ?></li>
      <li><?= icon('whatsapp') ?> <?= h(t('direct_2_t')) ?></li>
      <?php if ($tax > 0): ?><li><?= icon('euro') ?> <?= h(t('tourist_tax', money($tax))) ?></li><?php endif; ?>
      <?php if (setting('cancel_policy_' . lang(), setting('cancel_policy_it'))): ?><li><?= icon('calendar') ?> <?= h(setting('cancel_policy_' . lang(), setting('cancel_policy_it'))) ?></li><?php endif; ?>
    </ul>
    <a class="btn btn-wa btn-block" href="<?= h(wa_link($biz['whatsapp'], t('wa_hello'))) ?>" target="_blank" rel="noopener"><?= icon('whatsapp') ?> WhatsApp</a>
  </aside>
</div></section>
<script>window.QMB = <?= json_encode($cfg, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) ?>;</script>
<?php page_foot(['scripts' => ['assets/js/book.js']]);
