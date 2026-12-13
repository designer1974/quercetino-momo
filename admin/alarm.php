<?php
/** Centrale allarme: schermo sempre acceso, sirena forte a ogni nuova prenotazione. Ideale su tablet/telefono in carica. */
require __DIR__ . '/inc/boot.php';
require_admin();
admin_head('Centrale allarme', 'alarm');
?>
<section class="alarm-center" id="alarmCenter">
  <div class="ac-ring" id="acRing">🔔</div>
  <h1 id="acTitle">In ascolto delle prenotazioni</h1>
  <p id="acSub" class="muted">Lascia questa pagina aperta: a ogni nuova prenotazione suona una sirena finché non premi “Ho visto”.</p>
  <button type="button" class="btn btn-primary btn-lg" id="acStart">▶ Avvia centrale (attiva audio e schermo acceso)</button>
  <p class="small muted" id="acLast"></p>
</section>
<?php admin_foot();
