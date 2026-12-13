<?php
/** SEO: titoli, descrizioni, testi e FAQ di ogni pagina + landing page per parole chiave. */
require __DIR__ . '/inc/boot.php';
require_admin();

function faq_to_text(?string $json): string
{
    $f = json_decode((string) $json, true);
    if (!is_array($f)) return '';
    return implode("\n\n", array_map(fn($x) => trim($x['q']) . "\n" . trim($x['a']), $f));
}
function text_to_faq(string $t): string
{
    $out = [];
    foreach (preg_split("/\R\s*\R/", trim($t)) as $block) {
        $lines = preg_split('/\R/', trim($block), 2);
        if (count($lines) === 2 && trim($lines[0]) !== '') $out[] = ['q' => trim($lines[0]), 'a' => trim($lines[1])];
    }
    return json_encode($out, JSON_UNESCAPED_UNICODE);
}
function page_public_url(array $p): string
{
    if ($p['kind'] === 'landing') return base_url() . '/' . ($p['lang'] === 'en' ? 'en/' : '') . $p['slug'];
    return isset(ROUTES[$p['slug']]) ? route_url($p['slug'], $p['lang']) : base_url();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    post_only();
    $act = $_POST['act'] ?? '';
    if ($act === 'save') {
        $id = (int) $_POST['id'];
        q('UPDATE pages SET title=?, meta_desc=?, h1=?, intro=?, body=?, faq=?, active=?, updated_at=NOW() WHERE id=?', [
            trim((string) $_POST['title']), trim((string) $_POST['meta_desc']), trim((string) $_POST['h1']), trim((string) $_POST['intro']),
            (string) $_POST['body'], text_to_faq((string) $_POST['faq']), !empty($_POST['active']) ? 1 : 0, $id]);
        flash('Pagina salvata.');
        redirect('pages.php?id=' . $id);
    }
    if ($act === 'new') {
        $slug = trim(preg_replace('/[^a-z0-9]+/', '-', strtolower((string) $_POST['slug'])), '-');
        $lang = ($_POST['lang'] ?? 'it') === 'en' ? 'en' : 'it';
        $reserved = array_merge(array_column(ROUTES, 'it'), ['en', 'admin', 'api', 'prenotazione', 'ical', 'assets', 'uploads', 'sitemap', 'robots']);
        if ($slug === '' || in_array($slug, $reserved, true)) { flash('Indirizzo non valido o già usato.', 'err'); redirect('pages.php'); }
        try {
            q("INSERT INTO pages (slug, lang, kind, title, meta_desc, h1, intro, body, faq, sort, updated_at) VALUES (?,?,'landing',?,?,?,?,?,'[]',99,NOW())",
              [$slug, $lang, trim((string) $_POST['title']) . ' | Il Quercetino di Momo', '', trim((string) $_POST['title']), '', '<h2>…</h2><p>…</p>']);
            flash('Pagina creata: scrivi i testi.');
            redirect('pages.php?id=' . db()->lastInsertId());
        } catch (Throwable $e) { flash('Esiste già una pagina con questo indirizzo.', 'err'); redirect('pages.php'); }
    }
    if ($act === 'delete') { q("DELETE FROM pages WHERE id = ? AND kind = 'landing'", [(int) $_POST['id']]); flash('Pagina eliminata.'); redirect('pages.php'); }
    if ($act === 'head') { set_setting('head_code', (string) $_POST['head_code']); flash('Codice salvato.'); redirect('pages.php'); }
}

$id = (int) ($_GET['id'] ?? 0);
admin_head('SEO e pagine', 'pages');
if ($id && ($p = q1('SELECT * FROM pages WHERE id = ?', [$id]))):
    $url = page_public_url($p);
?>
<p><a href="pages.php">← Tutte le pagine</a></p>
<h1><?= h($p['h1'] ?: $p['title']) ?> <span class="badge"><?= strtoupper(h($p['lang'])) ?></span></h1>
<p><a href="<?= h($url) ?>" target="_blank" rel="noopener"><?= h($url) ?> ↗</a></p>
<form method="post" class="card form" id="seoForm">
  <?= csrf_field() ?><input type="hidden" name="act" value="save"><input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
  <div class="serp" aria-label="Anteprima Google">
    <small><?= h(preg_replace('#^https?://#', '', $url)) ?></small>
    <b id="serpT"><?= h($p['title']) ?></b>
    <span id="serpD"><?= h($p['meta_desc']) ?></span>
  </div>
  <label>Titolo per Google <small class="cnt" data-for="title" data-max="60"></small><input name="title" id="fTitle" value="<?= h($p['title']) ?>" maxlength="200" required></label>
  <label>Descrizione per Google <small class="cnt" data-for="meta_desc" data-max="158"></small><textarea name="meta_desc" id="fDesc" rows="2" maxlength="320"><?= h($p['meta_desc']) ?></textarea></label>
  <label>Titolo in pagina (H1)<input name="h1" value="<?= h($p['h1']) ?>"></label>
  <label>Introduzione<textarea name="intro" rows="2"><?= h($p['intro']) ?></textarea></label>
  <label>Testo (HTML: &lt;h2&gt;, &lt;p&gt;, &lt;ul&gt;&lt;li&gt;, &lt;strong&gt;, &lt;a href&gt;)<textarea name="body" rows="14" class="mono"><?= h($p['body']) ?></textarea></label>
  <label>Domande frequenti <small class="muted">(domanda sulla prima riga, risposta sotto; lascia una riga vuota tra una domanda e l'altra)</small><textarea name="faq" rows="8"><?= h(faq_to_text($p['faq'])) ?></textarea></label>
  <label class="check"><input type="checkbox" name="active" value="1"<?= $p['active'] ? ' checked' : '' ?>> Pubblicata</label>
  <div class="btn-row"><button class="btn btn-primary">Salva</button></div>
</form>
<?php if ($p['kind'] === 'landing'): ?>
<form method="post" onsubmit="return confirm('Eliminare questa pagina?')"><?= csrf_field() ?><input type="hidden" name="act" value="delete"><input type="hidden" name="id" value="<?= (int) $p['id'] ?>"><button class="btn btn-danger btn-sm">Elimina pagina</button></form>
<?php endif; ?>
<script>
(function(){var t=document.getElementById('fTitle'),d=document.getElementById('fDesc');
function up(){document.getElementById('serpT').textContent=t.value;document.getElementById('serpD').textContent=d.value;
document.querySelectorAll('.cnt').forEach(function(c){var el=c.dataset.for==='title'?t:d,n=el.value.length,m=+c.dataset.max;c.textContent=n+'/'+m;c.className='cnt '+(n>m?'bad':(n<m*0.6?'low':'good'));});}
t.oninput=d.oninput=up;up();})();
</script>
<?php else:
    $all = qall('SELECT * FROM pages ORDER BY kind, sort, lang');
?>
<h1>SEO e pagine</h1>
<p class="muted">Qui modifichi come il sito appare su Google: titolo, descrizione e testi di ogni pagina. Le pagine “parole chiave” servono a farsi trovare per ricerche come “B&amp;B Ravenna centro”, “dormire vicino a Mirabilandia”…</p>
<section class="card">
  <h2>Collegamenti utili</h2>
  <ul class="links">
    <li>Sitemap per Google: <a href="<?= base_url() ?>/sitemap.xml" target="_blank"><?= base_url() ?>/sitemap.xml</a></li>
    <li><a href="https://search.google.com/search-console" target="_blank" rel="noopener">Google Search Console</a> → aggiungi il sito e invia la sitemap</li>
    <li><a href="https://business.google.com" target="_blank" rel="noopener">Google Business Profile</a> → metti il link del sito e della prenotazione</li>
    <li><a href="https://pagespeed.web.dev/analysis?url=<?= urlencode(base_url()) ?>" target="_blank" rel="noopener">Test velocità PageSpeed</a></li>
  </ul>
</section>
<?php foreach (['core' => 'Pagine principali', 'landing' => 'Pagine parole chiave (landing)'] as $kind => $label): ?>
<section class="card">
  <h2><?= h($label) ?></h2>
  <?php foreach ($all as $p): if ($p['kind'] !== $kind) continue; $len = mb_strlen($p['title']); $dl = mb_strlen((string) $p['meta_desc']); ?>
    <a class="brow" href="pages.php?id=<?= (int) $p['id'] ?>">
      <span class="badge"><?= strtoupper(h($p['lang'])) ?></span>
      <span class="brow-main"><b><?= h($p['h1'] ?: $p['title']) ?></b><small><?= h(preg_replace('#^https?://[^/]+#', '', page_public_url($p)) ?: '/') ?> · titolo <?= $len ?>/60 · descr. <?= $dl ?>/158<?= $p['active'] ? '' : ' · <b>non pubblicata</b>' ?></small></span>
      <span class="dot <?= ($len <= 65 && $dl >= 90 && $dl <= 165) ? 'good' : 'warn' ?>"></span>
    </a>
  <?php endforeach; ?>
</section>
<?php endforeach; ?>
<section class="card">
  <h2>+ Nuova pagina parole chiave</h2>
  <form method="post" class="form grid-form">
    <?= csrf_field() ?><input type="hidden" name="act" value="new">
    <label>Titolo (es. “B&amp;B vicino a Cervia”)<input name="title" required></label>
    <label>Indirizzo (es. b-and-b-vicino-cervia)<input name="slug" required pattern="[a-z0-9-]+"></label>
    <label>Lingua<select name="lang"><option value="it">Italiano</option><option value="en">English</option></select></label>
    <div><button class="btn btn-primary">Crea</button></div>
  </form>
</section>
<section class="card">
  <h2>Codice nel &lt;head&gt; (Google Search Console, Analytics…)</h2>
  <form method="post" class="form"><?= csrf_field() ?><input type="hidden" name="act" value="head">
    <textarea name="head_code" rows="4" class="mono" placeholder='<meta name="google-site-verification" content="...">'><?= h(setting('head_code')) ?></textarea>
    <p class="small muted">Se aggiungi strumenti che usano cookie di tracciamento (es. Analytics) serve anche un banner cookie.</p>
    <button class="btn btn-ghost btn-sm">Salva</button>
  </form>
</section>
<?php endif; admin_foot();
