<?php
/**
 * Aggiornamenti del database (eseguiti in automatico una sola volta).
 * v2: collegamento IT/EN delle pagine (pair_key), nuove pagine SEO in italiano e inglese, testi home più ricchi.
 */

function run_migrations(): void
{
    $v = (int) setting('db_version', '1');
    if ($v >= 3) return;
    if ($v < 2) migrate_v2();
    migrate_v3();
}

function migrate_v2(): void
{
    try {
        $cols = array_column(qall('SHOW COLUMNS FROM pages'), 'Field');
        if (!in_array('pair_key', $cols, true)) db()->exec('ALTER TABLE pages ADD COLUMN pair_key VARCHAR(120) NULL AFTER slug, ADD KEY (pair_key)');
        q('UPDATE pages SET pair_key = slug WHERE pair_key IS NULL');
        foreach (seo_v2_pages() as $p) seo_upsert($p);
        q("UPDATE pages SET pair_key = 'b-and-b-vicino-mirabilandia' WHERE slug = 'b-and-b-near-mirabilandia'");
        if (!setting('link_google_review')) set_setting('link_google_review', '');
        set_setting('db_version', '2');
    } catch (Throwable $e) {
        error_log('migrate v2: ' . $e->getMessage());
    }
}

/** v3: titoli ≤ 65 caratteri, “Ravenna” nei titoli, descrizioni ≤ 165, testi landing più completi. */
function migrate_v3(): void
{
    try {
        $installed = strtotime((string) setting('installed', 'now')) ?: time();
        $fix = [
            ['home', 'it', 'B&B Ravenna con parcheggio gratuito e giardino | Quercetino di Momo', 'B&B a Ravenna nel verde: camere con bagno privato, aria condizionata, colazione, Wi-Fi e parcheggio gratis a 5 km dal centro. Prenota diretto, zero commissioni.'],
            ['home', 'en', 'B&B in Ravenna, Italy – free parking & garden | Quercetino', 'Bed and breakfast in Ravenna, Italy: rooms with private bathroom, air conditioning, breakfast, Wi-Fi and free parking 5 km from the old town. Book direct.'],
            ['affittacamere-ravenna', 'it', 'Affittacamere Ravenna: camere con bagno privato | Quercetino', 'Affittacamere e camere a Ravenna per notti e weekend: bagno privato, aria condizionata, Wi-Fi, colazione e parcheggio gratuito. Prenota online, zero commissioni.'],
            ['privacy', 'it', 'Privacy – B&B Il Quercetino di Momo, Ravenna', 'Informativa privacy del B&B Il Quercetino di Momo a Ravenna: quali dati raccogliamo per le prenotazioni, come li conserviamo e quali sono i tuoi diritti.'],
            ['privacy', 'en', 'Privacy policy – Il Quercetino di Momo B&B, Ravenna', 'Privacy policy of Il Quercetino di Momo B&B in Ravenna: what data we collect for bookings, how we store it and what your rights are under the GDPR.'],
            ['b-and-b-vicino-mirabilandia', 'it', 'B&B vicino a Mirabilandia, Ravenna – parcheggio gratis', null],
            ['b-and-b-near-mirabilandia', 'en', 'B&B near Mirabilandia, Ravenna – free parking', null],
            ['b-and-b-sant-alberto-delta-del-po', 'it', 'B&B Ravenna verso Sant’Alberto e Delta del Po', null],
            ['b-and-b-po-delta-park-ravenna', 'en', 'B&B in Ravenna near the Po Delta Park', null],
            ['b-and-b-near-ravenna-beaches', 'en', 'B&B near Ravenna beaches: Marina di Ravenna, Punta Marina', null],
            ['where-to-stay-in-ravenna', 'en', 'Where to stay in Ravenna, Italy: quiet B&B with garden', null],
            ['dormire-a-ravenna', 'it', 'Dove dormire a Ravenna: B&B tranquillo con giardino', null],
        ];
        foreach ($fix as [$slug, $lang, $title, $meta]) {
            $r = q1('SELECT id, updated_at FROM pages WHERE slug = ? AND lang = ?', [$slug, $lang]);
            if (!$r || ($r['updated_at'] && strtotime($r['updated_at']) > $installed + 600)) continue;
            q('UPDATE pages SET title = ?' . ($meta ? ', meta_desc = ?' : '') . ' WHERE id = ?', $meta ? [$title, $meta, $r['id']] : [$title, $r['id']]);
        }
        foreach (qall('SELECT * FROM pages') as $p) {
            if ($p['updated_at'] && strtotime($p['updated_at']) > $installed + 600) continue;
            $t = $p['title'];
            if (mb_strlen($t) > 65) $t = str_replace(' | Il Quercetino di Momo', ' | Quercetino di Momo', $t);
            if (mb_strlen($t) > 65) $t = str_replace([' | Quercetino di Momo', ' | B&B Il Quercetino di Momo'], ['', ''], $t);
            $body = (string) $p['body'];
            if ($p['kind'] === 'landing' && strpos($body, 'data-x="loc"') === false) $body .= seo_extra_block($p['lang'], (string) ($p['h1'] ?: $p['title']), strpos($body, 'Perch') === false && strpos($body, 'Why book') === false);
            if ($t !== $p['title'] || $body !== $p['body']) q('UPDATE pages SET title = ?, body = ? WHERE id = ?', [$t, $body, $p['id']]);
        }
        set_setting('db_version', '3');
    } catch (Throwable $e) {
        error_log('migrate v3: ' . $e->getMessage());
    }
}

/** Blocco finale per le landing: posizione, distanze, servizi (testo utile e ricco di parole chiave locali). */
function seo_extra_block(string $lang, string $topic, bool $withWhy): string
{
    if ($lang === 'en') {
        return '<h2 data-x="loc">Location and distances</h2><p>Il Quercetino di Momo is at <strong>Via Sant’Alberto 310, 48123 Ravenna</strong>, in the green countryside just north of the city. It is a convenient choice for anyone searching for <strong>' . h(mb_strtolower($topic)) . '</strong>: quiet at night, easy to reach by car and with free parking on site.</p><ul><li>Historic centre and Basilica of San Vitale: 5.1 km</li><li>Ravenna railway station: 6 km</li><li>Mirabilandia theme park: 18 km</li><li>Forlì airport: 36 km; Bologna airport reachable by car or train</li></ul><p>Nearby areas: Ravenna centre, San Romualdo, Sant’Alberto, Mezzano, Classe, Marina di Ravenna, Punta Marina, Porto Corsini, Marina Romea, Lido Adriano, Cervia, Milano Marittima, Russi, Bagnacavallo, Lugo and Faenza.</p>'
            . ($withWhy ? '<h2>Rooms and services</h2><p>Double rooms with <strong>private bathroom</strong> (shower and bidet), air conditioning, heating, flat-screen TV, fridge, coffee machine and kettle; free Wi-Fi, breakfast, garden, porch with tables, <strong>free private parking</strong> and pets welcome at no charge. Book directly on this website: no fees, confirmation from the owner on WhatsApp and payment at the property.</p>' : '');
    }
    return '<h2 data-x="loc">Posizione e distanze</h2><p>Il Quercetino di Momo si trova in <strong>Via Sant’Alberto 310, 48123 Ravenna</strong>, nella campagna verde appena a nord della città. È una scelta comoda per chi cerca <strong>' . h(mb_strtolower($topic)) . '</strong>: silenzio la notte, facile da raggiungere in auto e con parcheggio gratuito all’interno.</p><ul><li>Centro storico e Basilica di San Vitale: 5,1 km</li><li>Stazione ferroviaria di Ravenna: 6 km</li><li>Mirabilandia: 18 km</li><li>Aeroporto di Forlì: 36 km; aeroporto di Bologna raggiungibile in auto o in treno</li></ul><p>Zone vicine: Ravenna centro, San Romualdo, Sant’Alberto, Mezzano, Classe, Marina di Ravenna, Punta Marina, Porto Corsini, Marina Romea, Lido Adriano, Cervia, Milano Marittima, Russi, Bagnacavallo, Lugo e Faenza.</p>'
        . ($withWhy ? '<h2>Camere e servizi</h2><p>Camere matrimoniali con <strong>bagno privato</strong> (doccia e bidet), aria condizionata, riscaldamento, TV a schermo piatto, frigorifero, macchina da caffè e bollitore; Wi-Fi gratuito, colazione, giardino, portico con tavolini, <strong>parcheggio privato gratuito</strong> e animali ammessi senza supplemento. Prenota direttamente su questo sito: nessuna commissione, conferma del proprietario su WhatsApp e pagamento in struttura.</p>' : '');
}

/** Inserisce o aggiorna una pagina (non tocca le pagine già modificate dall'admin dopo l'installazione). */
function seo_upsert(array $p): void
{
    $row = q1('SELECT id, updated_at FROM pages WHERE slug = ? AND lang = ?', [$p['slug'], $p['lang']]);
    $installed = strtotime((string) setting('installed', 'now')) ?: time();
    $faq = json_encode(array_map(fn($x) => ['q' => $x[0], 'a' => $x[1]], $p['faq'] ?? []), JSON_UNESCAPED_UNICODE);
    if ($row) {
        if ($row['updated_at'] && strtotime($row['updated_at']) > $installed + 600) return; // modificata a mano: non sovrascrivere
        q('UPDATE pages SET pair_key=?, kind=?, title=?, meta_desc=?, h1=?, intro=?, body=?, faq=?, updated_at=? WHERE id=?',
          [$p['pair'], $p['kind'], $p['title'], $p['meta'], $p['h1'], $p['intro'], $p['body'], $faq, date('Y-m-d H:i:s', $installed), $row['id']]);
    } else {
        q('INSERT INTO pages (slug, pair_key, lang, kind, title, meta_desc, h1, intro, body, faq, sort, updated_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)',
          [$p['slug'], $p['pair'], $p['lang'], $p['kind'], $p['title'], $p['meta'], $p['h1'], $p['intro'], $p['body'], $faq, $p['sort'] ?? 50, date('Y-m-d H:i:s', $installed)]);
    }
}

function seo_v2_pages(): array
{
    $P = [];
    $add = function (string $pair, string $slug, string $lang, string $title, string $meta, string $h1, string $intro, string $body, array $faq = [], string $kind = 'landing', int $sort = 50) use (&$P) {
        $P[] = compact('pair', 'slug', 'lang', 'title', 'meta', 'h1', 'intro', 'body', 'faq', 'kind', 'sort');
    };
    $bookIt = '<p><a href="/prenota"><strong>Verifica disponibilità e prezzo in tempo reale →</strong></a></p>';
    $bookEn = '<p><a href="/en/book"><strong>Check live availability and price →</strong></a></p>';
    $whyIt = '<h2>Perché prenotare al Quercetino di Momo</h2><ul><li><strong>Prezzo diretto</strong>, senza commissioni dei portali di prenotazione</li><li><strong>Parcheggio privato gratuito</strong> davanti alle camere</li><li>Camere matrimoniali con <strong>bagno privato</strong>, aria condizionata, TV e Wi-Fi gratuito</li><li><strong>Colazione</strong>, giardino con pini e portico con tavolini</li><li><strong>Animali ammessi</strong> senza supplemento</li><li>Conferma personale del proprietario su <strong>WhatsApp</strong> e pagamento in struttura</li></ul>';
    $whyEn = '<h2>Why book Il Quercetino di Momo</h2><ul><li><strong>Direct price</strong>, no booking-site fees</li><li><strong>Free private parking</strong> right outside your room</li><li>Double rooms with <strong>private bathroom</strong>, air conditioning, TV and free Wi-Fi</li><li><strong>Breakfast</strong>, garden with pine trees and a porch with tables</li><li><strong>Pets welcome</strong> at no extra charge</li><li>Personal confirmation from the owner on <strong>WhatsApp</strong>; pay at the property</li></ul>';

    /* ------------------------------------------------ HOME (testi più ricchi) */
    $add('home', 'home', 'it', 'B&B Ravenna con parcheggio gratuito e giardino | Il Quercetino di Momo',
        'Bed and Breakfast a Ravenna: camere matrimoniali con bagno privato, aria condizionata, colazione, Wi-Fi e parcheggio gratis a 5 km dal centro. Prenota diretto senza commissioni.',
        'Il tuo B&B nel verde, a pochi minuti dal centro di Ravenna', '',
        '<h2>Bed and Breakfast a Ravenna, tra mosaici, mare e Delta del Po</h2><p><strong>Il Quercetino di Momo</strong> è un <strong>B&amp;B a Ravenna</strong> in Via Sant’Alberto 310, a circa <strong>5 km dal centro storico</strong> e dalla Basilica di San Vitale e a 6 km dalla stazione. Un casale romagnolo ristrutturato, con travi a vista, pavimenti in cotto e un grande <strong>giardino con pini e cipressi</strong>: qui si dorme nel silenzio e si parcheggia gratis davanti alla camera.</p><p>Le nostre <strong>camere matrimoniali con bagno privato</strong> hanno aria condizionata, TV a schermo piatto, frigorifero, macchina da caffè e bollitore; una ha anche il soppalco e l’angolo con microonde. Il Wi-Fi è gratuito, la colazione è disponibile e gli animali sono i benvenuti.</p><h3>La base giusta per scoprire Ravenna e la Romagna</h3><p>Dal B&amp;B raggiungi in pochi minuti gli <strong>otto monumenti UNESCO di Ravenna</strong>, la Tomba di Dante e il MAR; in auto arrivi ai <strong>Lidi Ravennati</strong> (Marina di Ravenna, Punta Marina, Porto Corsini, Marina Romea, Lido Adriano), a <strong>Mirabilandia</strong> (18 km), a <strong>Cervia e Milano Marittima</strong> e al <strong>Parco del Delta del Po</strong> verso Sant’Alberto e Comacchio. Siamo una scelta comoda anche per chi lavora al porto o nella zona industriale di Ravenna.</p><h3>Prenota direttamente: è più semplice e conviene</h3><p>Sul nostro sito vedi la disponibilità in tempo reale, scegli la camera e invii la prenotazione in meno di un minuto, anche dallo smartphone. Il proprietario riceve subito la richiesta e ti conferma personalmente su WhatsApp. <strong>Nessuna commissione, nessuna carta richiesta online</strong>: paghi in struttura.</p><p><strong>Zone vicine:</strong> Ravenna centro, San Romualdo, Sant’Alberto, Mezzano, Savarna, Classe, Porto Fuori, Punta Marina, Marina di Ravenna, Lido Adriano, Russi, Bagnacavallo, Lugo, Faenza, Cervia.</p>',
        [], 'core', 0);
    $add('home', 'home', 'en', 'B&B in Ravenna, Italy – free parking & garden | Il Quercetino di Momo',
        'Bed and breakfast in Ravenna, Italy: double rooms with private bathroom, air conditioning, breakfast, Wi-Fi and free parking 5 km from the old town. Book direct, no fees.',
        'Your countryside B&B, minutes from Ravenna city centre', '',
        '<h2>A bed and breakfast in Ravenna, between mosaics, beaches and the Po Delta</h2><p><strong>Il Quercetino di Momo</strong> is a family-run <strong>B&amp;B in Ravenna, Italy</strong>, at Via Sant’Alberto 310, about <strong>5 km from the historic centre</strong> and the Basilica of San Vitale and 6 km from the railway station. A restored Romagna farmhouse with wooden beams, terracotta floors and a large <strong>garden with pines and cypresses</strong>: quiet nights and free parking right outside your door.</p><p>Our <strong>double rooms with private bathroom</strong> have air conditioning, flat-screen TV, fridge, coffee machine and kettle; one also has a mezzanine and a microwave corner. Wi-Fi is free, breakfast is available and pets are welcome.</p><h3>The perfect base for Ravenna and Romagna</h3><p>Reach Ravenna’s <strong>eight UNESCO World Heritage monuments</strong>, Dante’s Tomb and the city museums in minutes. By car you can easily get to the <strong>Adriatic beaches</strong> (Marina di Ravenna, Punta Marina, Porto Corsini, Marina Romea, Lido Adriano), <strong>Mirabilandia</strong> theme park (18 km), <strong>Cervia and Milano Marittima</strong> and the <strong>Po Delta Park</strong>. Also ideal for business travellers working at the port of Ravenna.</p><h3>Book direct: easier and better value</h3><p>See live availability, choose your room and send your booking in under a minute from your phone. The owner is notified instantly and confirms personally on WhatsApp. <strong>No fees and no card needed online</strong>: you pay at the property.</p>',
        [], 'core', 0);

    /* ------------------------------------------------ EN delle landing italiane */
    $add('b-and-b-ravenna-centro', 'b-and-b-ravenna-city-centre', 'en', 'B&B near Ravenna city centre with free parking | Il Quercetino di Momo',
        'B&B near Ravenna city centre: 5 km from San Vitale and Dante’s Tomb, free private parking, double rooms with private bathroom and air conditioning. Book direct.',
        'B&B near Ravenna city centre', 'The historic centre minutes away, with countryside peace and free parking.',
        '<h2>Ravenna’s old town within easy reach</h2><p>Staying right in the <strong>centre of Ravenna</strong> often means limited traffic zones (ZTL), paid parking and noise. Il Quercetino di Momo is a smarter option: a <strong>B&amp;B near the city centre</strong>, about <strong>5 km from the Basilica of San Vitale</strong>, with free private parking and a garden for breakfast outdoors.</p><h2>What you reach in minutes</h2><ul><li>Basilica of San Vitale and the Mausoleum of Galla Placidia</li><li>Piazza del Popolo and Dante’s Tomb</li><li>Sant’Apollinare Nuovo and the Neonian Baptistery</li><li>MAR art museum and the Darsena waterfront</li><li>Ravenna railway station (6 km)</li></ul><h2>Perfect for a weekend city break</h2><p>For a weekend of mosaics, museums and Romagna food, our B&amp;B is a quiet, convenient base. Leave the car at the B&amp;B and reach the centre in a few minutes.</p>' . $whyEn . $bookEn,
        [['How far is the historic centre?', 'About 5 km from the Basilica of San Vitale and 6 km from the station.'], ['Is parking free?', 'Yes, private parking on site is free for guests.']]);
    $add('dormire-a-ravenna', 'where-to-stay-in-ravenna', 'en', 'Where to stay in Ravenna, Italy: quiet B&B with garden | Il Quercetino di Momo',
        'Where to stay in Ravenna? A quiet B&B with garden, breakfast, Wi-Fi and free parking, close to the old town, the beaches and Mirabilandia. Direct prices.',
        'Where to stay in Ravenna', 'Practical tips on choosing where to stay in Ravenna, and why Il Quercetino di Momo is a convenient choice.',
        '<h2>Old town, seaside or countryside?</h2><p>Ravenna offers three kinds of stay: the <strong>historic centre</strong> (walkable but with ZTL and pricey parking), the <strong>beach resorts</strong> (great in summer, less handy for sightseeing) and the <strong>countryside just outside town</strong>, combining calm and quick connections. Il Quercetino di Momo belongs to the last group: 5 km from the centre, with the sea and the Po Delta Park easy to reach.</p><h2>What you get</h2><ul><li>Double rooms with private bathroom and air conditioning</li><li>Breakfast and free Wi-Fi</li><li>Free private parking on site</li><li>Garden with pines and cypresses, porch with tables</li><li>Pets welcome at no extra cost</li></ul><h2>Who it suits</h2><p>Couples on a weekend break, travellers touring Emilia-Romagna, families heading to Mirabilandia, business travellers and anyone travelling with a dog.</p>' . $bookEn,
        [['What is the best area to stay in Ravenna?', 'If you travel by car, an area just outside the centre such as Via Sant’Alberto is very convenient: quiet, free parking and the centre minutes away.']]);
    $add('b-and-b-lidi-ravennati', 'b-and-b-near-ravenna-beaches', 'en', 'B&B near Ravenna beaches (Marina di Ravenna, Punta Marina) | Il Quercetino di Momo',
        'B&B for a beach holiday in Ravenna: Marina di Ravenna, Punta Marina, Porto Corsini, Marina Romea and Lido Adriano by car. Free parking and garden.',
        'B&B near the Ravenna beaches', 'The Adriatic in the morning, countryside quiet in the evening.',
        '<h2>The sea within easy driving distance</h2><p>The <strong>Ravenna beaches</strong> stretch along the coast east of the city: <strong>Marina di Ravenna</strong>, <strong>Punta Marina</strong>, <strong>Porto Corsini</strong>, <strong>Marina Romea</strong>, <strong>Casal Borsetti</strong>, <strong>Lido Adriano</strong>, Lido di Dante, Lido di Classe and Lido di Savio. From Il Quercetino di Momo they are easy to reach by car.</p><h2>Why not sleep right on the beach?</h2><p>In summer beach hotels are expensive and crowded. Here you pay a direct price, park for free and enjoy the cool garden in the evening, away from the nightlife — and you are close to both the sea and Ravenna’s monuments.</p><h2>Beaches and pine forests</h2><p>Between Marina Romea and Casal Borsetti the coast is lined with pine woods and the wetlands of the <strong>Po Delta Park</strong>: ideal for walks, cycling and birdwatching.</p>' . $whyEn . $bookEn,
        [['Which beach is closest?', 'Marina Romea, Porto Corsini and Marina di Ravenna are among the most convenient from the B&B.']]);
    $add('b-and-b-provincia-di-ravenna', 'b-and-b-province-of-ravenna', 'en', 'B&B in the province of Ravenna: Cervia, Faenza, Lugo | Il Quercetino di Momo',
        'B&B in the province of Ravenna for visiting Cervia, Milano Marittima, Faenza, Lugo, Bagnacavallo, Brisighella and the Po Delta. Private bathroom and parking.',
        'B&B in the province of Ravenna', 'A handy base to explore the whole province, from the coast to the Faenza hills.',
        '<h2>Exploring the province of Ravenna</h2><ul><li><strong>Cervia and Milano Marittima</strong>: salt pans, beaches and pine forest.</li><li><strong>Faenza</strong>: the city of ceramics and its International Ceramics Museum.</li><li><strong>Lugo</strong>, <strong>Bagnacavallo</strong> and <strong>Russi</strong>: lowland towns with arcaded squares and great food.</li><li><strong>Brisighella</strong> and the hills: medieval fortresses and olive oil.</li><li><strong>Sant’Alberto</strong> and the <strong>Po Delta Park</strong>, north towards the Comacchio lagoons.</li></ul><h2>Our B&amp;B</h2><p>After your day trips come back to a cool, quiet room with private bathroom, TV and coffee machine, and always find a space in our free private car park.</p>' . $whyEn . $bookEn,
        [['Is the B&B convenient for Cervia?', 'Yes, Cervia and Milano Marittima are reached by car heading south along the coast.']]);
    $add('b-and-b-con-parcheggio-ravenna', 'b-and-b-ravenna-free-parking', 'en', 'B&B in Ravenna with free private parking | Il Quercetino di Momo',
        'B&B in Ravenna with free private parking on site: no ZTL, no paid parking. Double rooms with private bathroom, Wi-Fi and breakfast.',
        'B&B in Ravenna with free parking', 'Arriving by car? Park for free right outside your room.',
        '<h2>No ZTL, no parking meters</h2><p>Ravenna’s centre has a <strong>limited traffic zone</strong> and paid parking. At Il Quercetino di Momo <strong>private parking is free</strong> and inside the property, a few steps from the rooms: unload your luggage easily and leave the car safely.</p><h2>Ideal for road trips</h2><p>We are on Via Sant’Alberto, easy to reach from Ravenna’s main roads. From here you drive to the old town (5 km), the beaches, Mirabilandia (18 km) and the whole province.</p><h2>Motorbikes and vans</h2><p>Travelling with a large vehicle or equipment? Message us on WhatsApp before arriving and we’ll tell you where to park.</p>' . $bookEn,
        [['Is parking reserved for guests?', 'Yes, it is a private car park inside the property.']]);
    $add('b-and-b-animali-ammessi-ravenna', 'pet-friendly-b-and-b-ravenna', 'en', 'Pet-friendly B&B in Ravenna: pets stay free | Il Quercetino di Momo',
        'Pet-friendly B&B in Ravenna: dogs and pets welcome at no extra charge, garden and free parking. Close to the beaches and pine forests.',
        'Pet-friendly B&B in Ravenna', 'Your dog is welcome, at no extra cost.',
        '<h2>A holiday with your dog in Ravenna</h2><p>At Il Quercetino di Momo <strong>pets are welcome with no supplement</strong>. There is a garden for an evening stroll and open countryside all around for walks.</p><h2>Where to take your dog</h2><p>Nearby you’ll find pine woods and natural areas of the <strong>Po Delta Park</strong>, and several beaches on the Ravenna coast accept dogs — check each beach’s rules before you go.</p><h2>How to book</h2><p>In the booking form switch on “Travelling with a pet?” so we know you’re coming together.</p>' . $bookEn,
        [['Is there a pet fee?', 'No, pets stay free of charge.']]);
    $add('alloggio-lavoro-trasferta-ravenna', 'accommodation-ravenna-business-travel', 'en', 'Accommodation in Ravenna for business trips | Il Quercetino di Momo',
        'Rooms in Ravenna for business travel: Wi-Fi, desk, fridge, microwave and free parking. Convenient for the port and industrial area. Short and long stays.',
        'Accommodation in Ravenna for business travel', 'Practical rooms for technicians, contractors and professionals on the move.',
        '<h2>For people working in Ravenna</h2><p>Ravenna is a working city: the <strong>port</strong>, the industrial district and construction sites bring technicians and professionals every day. Il Quercetino di Momo offers <strong>practical rooms for work trips</strong>: free Wi-Fi, desk, fridge, coffee machine and, in one room, a <strong>microwave</strong> corner.</p><h2>Advantages</h2><ul><li>Free parking, company vehicles included</li><li>Flexible check-in arranged on WhatsApp</li><li>Quiet rooms to get real rest</li><li>Multi-night and long stays available</li></ul><h2>Quotes for companies</h2><p>For long stays or several people, message us on WhatsApp for availability and terms.</p>' . $bookEn,
        [['Do you accept long stays?', 'Yes, contact us for stays of several weeks.']]);
    $add('b-and-b-mosaici-unesco-ravenna', 'b-and-b-ravenna-mosaics-unesco', 'en', 'B&B for visiting Ravenna’s UNESCO mosaics | Il Quercetino di Momo',
        'Visit Ravenna’s 8 UNESCO monuments: San Vitale, Galla Placidia, Sant’Apollinare. B&B 5 km away with free parking, breakfast and private bathrooms.',
        'B&B for visiting Ravenna’s mosaics', 'Eight UNESCO World Heritage monuments, minutes from your room.',
        '<h2>Ravenna, capital of mosaics</h2><p>Ravenna preserves <strong>eight early Christian and Byzantine monuments</strong> on the UNESCO World Heritage List: the <strong>Basilica of San Vitale</strong>, the <strong>Mausoleum of Galla Placidia</strong>, the <strong>Neonian Baptistery</strong>, <strong>Sant’Apollinare Nuovo</strong>, the <strong>Arian Baptistery</strong>, the <strong>Archiepiscopal Chapel</strong>, the <strong>Mausoleum of Theodoric</strong> and <strong>Sant’Apollinare in Classe</strong>.</p><h2>A two-day itinerary</h2><p><strong>Day 1</strong>: San Vitale and Galla Placidia, Dante’s Tomb, Sant’Apollinare Nuovo and the Neonian Baptistery. <strong>Day 2</strong>: Mausoleum of Theodoric and Sant’Apollinare in Classe, then an afternoon at the beach or in the Po Delta.</p><h2>A calm, convenient base</h2><p>From Il Quercetino di Momo the Basilica of San Vitale is about 5 km away. After a day among the mosaics, come back to the countryside, free parking and quiet rooms.</p>' . $bookEn,
        [['How many UNESCO sites are in Ravenna?', 'Eight, including San Vitale, Galla Placidia and Sant’Apollinare in Classe.']]);
    $add('b-and-b-sant-alberto-delta-del-po', 'b-and-b-po-delta-park-ravenna', 'en', 'B&B near the Po Delta Park and Sant’Alberto | Il Quercetino di Momo',
        'B&B on Via Sant’Alberto, Ravenna, on the road to the Po Delta Park and the Comacchio lagoons: nature, birdwatching, flamingos and cycling. Free parking.',
        'B&B near the Po Delta Park', 'On the road to the lagoons, the flamingos and the Delta cycle routes.',
        '<h2>Nature north of Ravenna</h2><p>Il Quercetino di Momo is on <strong>Via Sant’Alberto</strong>, the road leading from Ravenna to the village of <strong>Sant’Alberto</strong>, a gateway to the <strong>Po Delta Park</strong> and the <strong>Comacchio lagoons</strong>.</p><h2>Things to do</h2><ul><li><strong>Birdwatching</strong> in the wetlands, with flamingos and herons.</li><li><strong>Cycling</strong> along embankments and pine forests to the coast.</li><li>The <strong>NatuRA museum</strong> in Sant’Alberto.</li><li>The San Vitale and Casal Borsetti pine woods.</li></ul><h2>Ideal for nature lovers</h2><p>After a day outdoors you’ll find a comfortable room, the garden and safe parking for bikes and gear.</p>' . $bookEn,
        [['Can I store my bike?', 'Yes, tell us when booking and we’ll find the best place.']]);
    $add('b-and-b-vicino-mirabilandia', 'b-and-b-near-mirabilandia', 'en', 'B&B near Mirabilandia theme park with free parking | Il Quercetino di Momo',
        'B&B near Mirabilandia (18 km), Ravenna: air-conditioned double rooms with private bathroom, garden, breakfast and free parking. Great for couples and families.',
        'B&B near Mirabilandia', 'A quiet night after a day of rollercoasters: Mirabilandia is 18 km away.',
        '<h2>Stay near Mirabilandia</h2><p><strong>Mirabilandia</strong>, one of Italy’s largest theme parks, lies south of Ravenna, about <strong>18 km from Il Quercetino di Momo</strong>. Come back to an <strong>air-conditioned room</strong>, a peaceful garden and free parking.</p><h2>Two days of park, city and sea</h2><p>Many guests combine Mirabilandia with <strong>Ravenna’s mosaics</strong> or a day on the <strong>Adriatic beaches</strong>. Everything is close by car, and in the evening you can dine in a Romagna trattoria without getting back on the motorway.</p><h2>Tips</h2><ul><li>Arrive at opening time to avoid queues.</li><li>Book early for summer weekends and August.</li><li>Check-in is until 9pm: arriving later? Message us on WhatsApp.</li></ul>' . $whyEn . $bookEn,
        [['How far is Mirabilandia?', 'About 18 km from the B&B.'], ['Is it suitable for families?', 'Yes — contact us to find the best option for your group size.']]);

    /* ------------------------------------------------ NUOVE landing IT + EN */
    $add('affittacamere-ravenna', 'affittacamere-ravenna', 'it', 'Affittacamere a Ravenna: camere con bagno privato | Il Quercetino di Momo',
        'Affittacamere e camere in affitto a Ravenna per notti e weekend: bagno privato, aria condizionata, Wi-Fi, colazione e parcheggio gratuito. Prenota online senza commissioni.',
        'Affittacamere e camere a Ravenna', 'Camere private, curate e tranquille, a 5 km dal centro di Ravenna.',
        '<h2>Camere a Ravenna per una notte o per una settimana</h2><p>Cerchi un <strong>affittacamere a Ravenna</strong> o semplicemente una <strong>camera matrimoniale con bagno privato</strong> a un prezzo onesto? Il Quercetino di Momo offre camere indipendenti con ingresso dal portico, aria condizionata, TV, frigorifero e macchina da caffè, in un casale immerso nel verde.</p><h2>Comodità incluse</h2><p>Wi-Fi gratuito, colazione disponibile, biancheria e asciugamani inclusi, <strong>parcheggio privato gratuito</strong> e giardino. Gli animali sono ammessi senza supplemento.</p><h2>Per turisti e lavoratori</h2><p>Siamo ideali per chi visita Ravenna e i suoi mosaici, per chi va al mare ai Lidi Ravennati e per chi lavora in città o al porto e cerca un posto tranquillo dove riposare.</p>' . $whyIt . $bookIt,
        [['Le camere hanno ingresso indipendente?', 'Sì, le camere si affacciano sul portico con ingresso diretto.'], ['Si può soggiornare più notti?', 'Certo, anche settimane: contattaci per soggiorni lunghi.']]);
    $add('affittacamere-ravenna', 'rooms-for-rent-ravenna', 'en', 'Rooms for rent in Ravenna with private bathroom | Il Quercetino di Momo',
        'Rooms for rent in Ravenna for nights and weekends: private bathroom, air conditioning, Wi-Fi, breakfast and free parking. Book online with no fees.',
        'Rooms for rent in Ravenna', 'Private, well-kept, quiet rooms 5 km from Ravenna city centre.',
        '<h2>Rooms in Ravenna for one night or a week</h2><p>Looking for <strong>rooms for rent in Ravenna</strong> or simply a <strong>double room with private bathroom</strong> at a fair price? Il Quercetino di Momo offers rooms with their own entrance from the porch, air conditioning, TV, fridge and coffee machine, in a farmhouse surrounded by greenery.</p><h2>Included comforts</h2><p>Free Wi-Fi, breakfast available, linen and towels included, <strong>free private parking</strong> and garden. Pets are welcome at no extra charge.</p><h2>For tourists and workers</h2><p>Ideal for visitors to Ravenna’s mosaics, for beach days on the Ravenna coast and for anyone working in town or at the port who wants a quiet place to rest.</p>' . $whyEn . $bookEn,
        [['Do rooms have a private entrance?', 'Yes, rooms open directly onto the porch.']]);

    $add('b-and-b-marina-di-ravenna', 'b-and-b-marina-di-ravenna', 'it', 'B&B vicino a Marina di Ravenna e Porto Corsini | Il Quercetino di Momo',
        'B&B comodo per Marina di Ravenna, Porto Corsini, Marina Romea e Punta Marina: camere con bagno privato e aria condizionata, parcheggio gratis. Prezzo diretto.',
        'B&B vicino a Marina di Ravenna', 'Spiaggia di giorno, silenzio e parcheggio gratuito la sera.',
        '<h2>Marina di Ravenna e dintorni</h2><p><strong>Marina di Ravenna</strong> è il lido più vivace della costa ravennate, con stabilimenti balneari, ristoranti di pesce e locali sul mare. Poco più a nord ci sono <strong>Porto Corsini</strong> e <strong>Marina Romea</strong>, più tranquille e circondate dalla pineta; a sud <strong>Punta Marina</strong> e <strong>Lido Adriano</strong>.</p><h2>Perché dormire al Quercetino</h2><p>Dormire direttamente al mare d’estate costa caro e trovare parcheggio è difficile. Dal Quercetino di Momo i lidi si raggiungono comodamente in auto, e la sera torni in una camera fresca con <strong>aria condizionata</strong>, con il giardino e il <strong>parcheggio privato gratuito</strong>. In più sei vicino anche al centro di Ravenna per visitare i mosaici.</p><h2>Ideale per</h2><ul><li>Coppie in vacanza al mare</li><li>Chi partecipa a eventi e serate sulla spiaggia</li><li>Chi unisce mare, cultura e Delta del Po</li></ul>' . $whyIt . $bookIt,
        [['Marina di Ravenna è raggiungibile in auto?', 'Sì, i lidi ravennati si raggiungono in auto in poco tempo dal B&B.']]);
    $add('b-and-b-marina-di-ravenna', 'b-and-b-near-marina-di-ravenna', 'en', 'B&B near Marina di Ravenna and Porto Corsini | Il Quercetino di Momo',
        'B&B convenient for Marina di Ravenna, Porto Corsini, Marina Romea and Punta Marina: air-conditioned rooms with private bathroom and free parking. Direct price.',
        'B&B near Marina di Ravenna', 'Beach by day, quiet and free parking at night.',
        '<h2>Marina di Ravenna and around</h2><p><strong>Marina di Ravenna</strong> is the liveliest resort on the Ravenna coast, with beach clubs, seafood restaurants and seaside bars. Just north are <strong>Porto Corsini</strong> and <strong>Marina Romea</strong>, quieter and surrounded by pine forest; to the south <strong>Punta Marina</strong> and <strong>Lido Adriano</strong>.</p><h2>Why stay at Il Quercetino</h2><p>Sleeping right by the sea in summer is expensive and parking is hard to find. From our B&amp;B the beaches are an easy drive, and at night you come back to a cool <strong>air-conditioned</strong> room, a garden and <strong>free private parking</strong> — close to Ravenna’s mosaics too.</p>' . $whyEn . $bookEn,
        [['Can I drive to Marina di Ravenna?', 'Yes, the Ravenna beaches are a short drive from the B&B.']]);

    $add('b-and-b-ravenna-cervia', 'b-and-b-tra-ravenna-e-cervia', 'it', 'B&B tra Ravenna, Cervia e Milano Marittima | Il Quercetino di Momo',
        'B&B per visitare Ravenna, Cervia e Milano Marittima: saline, spiagge e pineta. Camere con bagno privato, colazione, parcheggio gratuito. Prenota diretto.',
        'B&B tra Ravenna e Cervia', 'Mosaici, saline e spiagge della Riviera Romagnola in un’unica vacanza.',
        '<h2>Ravenna e Cervia in un solo viaggio</h2><p><strong>Cervia</strong> e <strong>Milano Marittima</strong> sono tra le località più amate della Riviera Romagnola: spiagge ampie, la grande pineta, le <strong>saline di Cervia</strong> con i fenicotteri e il Museo del Sale. Dal Quercetino di Momo le raggiungi in auto scendendo lungo la costa, e torni la sera in un posto tranquillo, con parcheggio gratuito.</p><h2>Un itinerario di tre giorni</h2><ul><li><strong>Giorno 1</strong>: Ravenna, i mosaici UNESCO e la Tomba di Dante.</li><li><strong>Giorno 2</strong>: Cervia, saline e spiaggia; aperitivo a Milano Marittima.</li><li><strong>Giorno 3</strong>: Mirabilandia oppure il Parco del Delta del Po.</li></ul><h2>Prezzi diretti, senza intermediari</h2><p>Prenotando sul nostro sito non paghi commissioni e il proprietario ti conferma personalmente su WhatsApp.</p>' . $whyIt . $bookIt,
        [['Si può visitare Cervia partendo dal B&B?', 'Sì, Cervia e Milano Marittima si raggiungono in auto lungo la costa.']]);
    $add('b-and-b-ravenna-cervia', 'b-and-b-ravenna-cervia', 'en', 'B&B between Ravenna, Cervia and Milano Marittima | Il Quercetino di Momo',
        'B&B for visiting Ravenna, Cervia and Milano Marittima: salt pans, beaches and pine forest. Rooms with private bathroom, breakfast, free parking.',
        'B&B between Ravenna and Cervia', 'Mosaics, salt pans and the beaches of the Romagna Riviera in one trip.',
        '<h2>Ravenna and Cervia in one trip</h2><p><strong>Cervia</strong> and <strong>Milano Marittima</strong> are among the best-loved resorts of the Romagna Riviera: wide beaches, the great pine forest, the <strong>Cervia salt pans</strong> with flamingos and the Salt Museum. From Il Quercetino di Momo you drive there along the coast and come back at night to a quiet place with free parking.</p><h2>A three-day itinerary</h2><ul><li><strong>Day 1</strong>: Ravenna, the UNESCO mosaics and Dante’s Tomb.</li><li><strong>Day 2</strong>: Cervia, salt pans and beach; aperitivo in Milano Marittima.</li><li><strong>Day 3</strong>: Mirabilandia or the Po Delta Park.</li></ul>' . $whyEn . $bookEn,
        [['Can I visit Cervia from the B&B?', 'Yes, Cervia and Milano Marittima are a drive along the coast.']]);

    $add('ravenna-festival', 'dormire-ravenna-festival', 'it', 'Dove dormire durante il Ravenna Festival | B&B Il Quercetino di Momo',
        'Alloggio per il Ravenna Festival e gli eventi in città: B&B a 5 km dal centro con parcheggio gratuito, camere con bagno privato e aria condizionata. Prenota presto.',
        'Dormire a Ravenna durante il Ravenna Festival', 'Concerti, opera e spettacoli: una camera tranquilla a pochi minuti dai teatri.',
        '<h2>Il Ravenna Festival</h2><p>Ogni estate il <strong>Ravenna Festival</strong> porta in città concerti, opera, danza e teatro in luoghi straordinari come le basiliche, il Teatro Alighieri e il Pala De André. Nelle settimane del festival, come in occasione di altri grandi eventi e manifestazioni, le camere in centro si esauriscono presto e i prezzi salgono.</p><h2>Una soluzione comoda</h2><p>Il Quercetino di Momo è a circa 5 km dal centro: dopo lo spettacolo torni in pochi minuti, parcheggi gratis davanti alla camera e dormi nel silenzio della campagna. Camere con <strong>aria condizionata</strong>, bagno privato e colazione.</p><h2>Consiglio</h2><p>Per le date del festival e dei ponti estivi prenota con anticipo: sul nostro sito vedi subito la disponibilità.</p>' . $whyIt . $bookIt,
        [['Quando si svolge il Ravenna Festival?', 'Di solito tra giugno e luglio; controlla il programma ufficiale per le date esatte.']]);
    $add('ravenna-festival', 'ravenna-festival-accommodation', 'en', 'Where to stay for Ravenna Festival | B&B Il Quercetino di Momo',
        'Accommodation for Ravenna Festival and city events: B&B 5 km from the centre with free parking, air-conditioned rooms with private bathroom. Book early.',
        'Where to stay for Ravenna Festival', 'Concerts, opera and shows: a quiet room minutes from the venues.',
        '<h2>Ravenna Festival</h2><p>Every summer <strong>Ravenna Festival</strong> brings concerts, opera, dance and theatre to extraordinary venues such as the basilicas, Teatro Alighieri and Pala De André. During the festival weeks and other big events, rooms in the centre sell out fast and prices rise.</p><h2>A convenient alternative</h2><p>Il Quercetino di Momo is about 5 km from the centre: after the show you’re back in minutes, park for free outside your room and sleep in countryside quiet. Rooms have <strong>air conditioning</strong>, private bathroom and breakfast.</p><h2>Tip</h2><p>Book early for festival dates and summer holidays: our website shows live availability.</p>' . $whyEn . $bookEn,
        [['When is Ravenna Festival?', 'Usually between June and July; check the official programme for exact dates.']]);

    $add('weekend-romantico-ravenna', 'weekend-romantico-ravenna', 'it', 'Weekend romantico a Ravenna in B&B | Il Quercetino di Momo',
        'Weekend romantico a Ravenna: camera matrimoniale con letto in ottone e travi a vista, giardino, colazione e parcheggio gratuito. Idee per una fuga in coppia.',
        'Weekend romantico a Ravenna', 'Mosaici d’oro, tramonti sul mare e una camera piena di fascino.',
        '<h2>Una fuga di coppia a Ravenna</h2><p>Ravenna è perfetta per un <strong>weekend romantico</strong>: i mosaici dorati di San Vitale e Galla Placidia, le passeggiate in centro, la cucina romagnola e il mare a due passi. Al Quercetino di Momo vi aspetta una <strong>camera matrimoniale con letto in ottone</strong>, soffitto con travi a vista e portico sul giardino.</p><h2>Idee per il weekend</h2><ul><li>Visita serale al centro storico e cena in trattoria</li><li>Tramonto sul mare a Marina di Ravenna o Marina Romea</li><li>Gita in bici nella pineta o nel Delta del Po</li><li>Giornata alle saline di Cervia</li></ul><h2>Una sorpresa?</h2><p>Scrivici nelle note della prenotazione o su WhatsApp: faremo il possibile per rendere speciale il vostro soggiorno.</p>' . $whyIt . $bookIt,
        [['Il B&B è adatto alle coppie?', 'Sì, le camere sono matrimoniali con bagno privato, in un ambiente tranquillo.']]);
    $add('weekend-romantico-ravenna', 'romantic-weekend-ravenna', 'en', 'Romantic weekend in Ravenna at a charming B&B | Il Quercetino di Momo',
        'Romantic weekend in Ravenna: double room with brass bed and wooden beams, garden, breakfast and free parking. Ideas for a couples’ getaway.',
        'Romantic weekend in Ravenna', 'Golden mosaics, sunsets by the sea and a room full of charm.',
        '<h2>A couples’ getaway to Ravenna</h2><p>Ravenna is perfect for a <strong>romantic weekend</strong>: the golden mosaics of San Vitale and Galla Placidia, strolls through the old town, Romagna cuisine and the sea nearby. At Il Quercetino di Momo a <strong>double room with a brass bed</strong>, beamed ceiling and porch onto the garden awaits you.</p><h2>Weekend ideas</h2><ul><li>Evening in the old town and dinner in a trattoria</li><li>Sunset by the sea at Marina di Ravenna or Marina Romea</li><li>Bike ride in the pine forest or the Po Delta</li><li>A day at the Cervia salt pans</li></ul>' . $whyEn . $bookEn,
        [['Is the B&B good for couples?', 'Yes, rooms are doubles with private bathroom in a peaceful setting.']]);

    $add('b-and-b-con-colazione-ravenna', 'b-and-b-con-colazione-ravenna', 'it', 'B&B con colazione a Ravenna | Il Quercetino di Momo',
        'B&B con colazione a Ravenna: camere matrimoniali con bagno privato, macchina da caffè e bollitore in camera, giardino e parcheggio gratuito.',
        'B&B con colazione a Ravenna', 'Inizia la giornata con calma, con il caffè in camera e il giardino davanti.',
        '<h2>Colazione e comodità</h2><p>Al Quercetino di Momo la <strong>colazione</strong> è disponibile e in ogni camera trovi <strong>macchina da caffè e bollitore</strong> per un tè o un caffè quando vuoi. D’estate puoi fare colazione sul <strong>portico con tavolini</strong> davanti al giardino.</p><h2>Le camere</h2><p>Camere matrimoniali con bagno privato, aria condizionata, TV, frigorifero e Wi-Fi gratuito, in un casale ristrutturato con travi a vista. Il parcheggio privato è gratuito.</p><h2>Dove siamo</h2><p>In Via Sant’Alberto 310 a Ravenna, a 5 km dal centro storico e 6 km dalla stazione: comodi per i mosaici, i lidi, Mirabilandia e il Delta del Po.</p>' . $whyIt . $bookIt,
        [['La colazione è inclusa nel prezzo?', 'I dettagli sulla colazione vengono indicati alla conferma della prenotazione.']]);
    $add('b-and-b-con-colazione-ravenna', 'b-and-b-ravenna-breakfast', 'en', 'B&B with breakfast in Ravenna | Il Quercetino di Momo',
        'B&B with breakfast in Ravenna: double rooms with private bathroom, in-room coffee machine and kettle, garden and free parking.',
        'B&B with breakfast in Ravenna', 'Start the day slowly, with coffee in your room and the garden outside.',
        '<h2>Breakfast and comfort</h2><p>At Il Quercetino di Momo <strong>breakfast</strong> is available and every room has a <strong>coffee machine and kettle</strong>. In summer you can have breakfast on the <strong>porch</strong> facing the garden.</p><h2>The rooms</h2><p>Double rooms with private bathroom, air conditioning, TV, fridge and free Wi-Fi in a restored farmhouse with exposed beams. Private parking is free.</p><h2>Location</h2><p>Via Sant’Alberto 310, Ravenna: 5 km from the old town and 6 km from the station, handy for the mosaics, the beaches, Mirabilandia and the Po Delta.</p>' . $whyEn . $bookEn,
        [['Is breakfast included?', 'Breakfast details are given when your booking is confirmed.']]);

    return $P;
}
