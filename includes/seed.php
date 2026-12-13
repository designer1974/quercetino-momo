<?php
/**
 * Contenuti iniziali: impostazioni, camere, foto, pagine SEO (IT/EN) e landing page per parole chiave.
 * Tutto è modificabile dall'admin.
 */

function seed_faq(array $pairs): string
{
    return json_encode(array_map(fn($p) => ['q' => $p[0], 'a' => $p[1]], $pairs), JSON_UNESCAPED_UNICODE);
}

function seed_settings(): array
{
    return [
        'biz_name' => 'Il Quercetino di Momo',
        'biz_street' => "Via Sant'Alberto, 310",
        'biz_zip' => '48123', 'biz_city' => 'Ravenna', 'biz_province' => 'RA',
        'biz_phone' => '+39 371 792 0927', 'biz_whatsapp' => '+39 371 792 0927',
        'checkin_from' => '14:00', 'checkin_to' => '21:00', 'checkout_until' => '10:30',
        'min_nights' => '1', 'max_nights' => '30',
        'cleaning_fee' => '0', 'pet_fee' => '0', 'direct_discount' => '0', 'tourist_tax' => '0',
        'pets_allowed' => '1', 'auto_confirm' => '0', 'prices_confirmed' => '0',
        'price_range' => '€€',
        'rating_value' => '7,9', 'rating_label' => 'Buono', 'rating_source' => 'Booking.com', 'rating_count' => '31',
        'cancel_policy_it' => 'Cancellazione gratuita: chiedi le condizioni al proprietario.',
        'cancel_policy_en' => 'Free cancellation: ask the owner for the conditions.',
        'distances' => json_encode([
            ['it' => 'Centro storico e Basilica di San Vitale', 'en' => 'Old town & Basilica of San Vitale', 'km' => '5,1', 'icon' => 'mosaic'],
            ['it' => 'Stazione ferroviaria di Ravenna', 'en' => 'Ravenna railway station', 'km' => '6', 'icon' => 'train'],
            ['it' => 'Mirabilandia', 'en' => 'Mirabilandia theme park', 'km' => '18', 'icon' => 'ferris'],
            ['it' => 'Aeroporto di Forlì', 'en' => 'Forlì airport', 'km' => '36', 'icon' => 'plane'],
        ], JSON_UNESCAPED_UNICODE),
        'seo_business_desc' => "Bed & Breakfast a Ravenna immerso nel verde, sulla Via Sant'Alberto: camere matrimoniali con bagno privato, aria condizionata, giardino, colazione e parcheggio privato gratuito. Animali ammessi.",
    ];
}

function seed_rooms(): array
{
    $common = 'ac,heating,bathroom,tv,fridge,microwave,coffee,kettle,wifi,parking,breakfast,garden,pets,nosmoke,terrace';
    return [
        [
            'slug' => 'camera-matrimoniale-giardino',
            'name_it' => 'Camera Matrimoniale sul Giardino', 'name_en' => 'Double Room with Garden Door',
            'short_it' => 'Letto in ottone, travi a vista e porta finestra sul cortile: luminosa, fresca e tranquilla.',
            'short_en' => 'Brass bed, exposed beams and a French door onto the courtyard: bright, cool and quiet.',
            'desc_it' => '<p>La <strong>Camera Matrimoniale sul Giardino</strong> è la scelta ideale per una coppia che cerca un <strong>B&amp;B a Ravenna</strong> tranquillo, con il parcheggio davanti alla porta e il verde tutto intorno.</p><p>Il soffitto alto con <strong>travi in legno a vista</strong>, il pavimento in cotto e il grande <strong>letto matrimoniale in ottone</strong> creano un ambiente caldo e romagnolo. La porta finestra si apre sul portico con tavolini, perfetto per un caffè al mattino.</p><p>In camera trovi <strong>aria condizionata</strong>, TV a schermo piatto, frigorifero, macchina da caffè e bollitore. Il <strong>bagno privato</strong> ha doccia e bidet; asciugamani e biancheria sono inclusi.</p>',
            'desc_en' => '<p>The <strong>Double Room with Garden Door</strong> is perfect for couples looking for a quiet <strong>B&amp;B in Ravenna</strong>, with parking right outside and greenery all around.</p><p>High ceilings with <strong>exposed wooden beams</strong>, terracotta floors and a large <strong>brass double bed</strong> give it a warm Romagna feel. The French door opens onto the porch with tables, ideal for a morning coffee.</p><p>The room has <strong>air conditioning</strong>, flat-screen TV, fridge, coffee machine and kettle. The <strong>private bathroom</strong> has a shower and bidet; towels and linen are included.</p>',
            'beds_it' => '1 letto matrimoniale', 'beds_en' => '1 double bed',
            'max_guests' => 2, 'base_guests' => 2, 'base_price' => 75, 'amenities' => $common, 'sort' => 1,
            'photos' => ['camera-1-letto-ottone-porta-giardino-ravenna', 'camera-1-matrimoniale-travi-legno-ravenna', 'portico-ingresso-camere-b-and-b-ravenna', 'bagno-privato-doccia-bidet-b-and-b-ravenna'],
        ],
        [
            'slug' => 'camera-matrimoniale-soppalco',
            'name_it' => 'Camera Matrimoniale con Soppalco', 'name_en' => 'Double Room with Mezzanine',
            'short_it' => 'Ampia camera con soppalco, finestre ad arco, angolo cottura con microonde e frigo.',
            'short_en' => 'Spacious room with mezzanine, arched windows, kitchenette with microwave and fridge.',
            'desc_it' => '<p>La <strong>Camera Matrimoniale con Soppalco</strong> è la più spaziosa del Quercetino: soffitto a capanna con travi a vista, finestre ad arco, armadio in legno e un pratico <strong>soppalco</strong>.</p><p>È comoda anche per soggiorni più lunghi, per esempio per chi è a <strong>Ravenna per lavoro</strong>: c’è un <strong>angolo con microonde, frigorifero</strong>, macchina da caffè e bollitore, oltre a scrivania, TV e aria condizionata.</p><p>Il <strong>bagno privato</strong> con arco in mattoni, doccia e bidet completa la camera. Fuori ti aspettano il giardino con pini e cipressi e il parcheggio privato gratuito.</p>',
            'desc_en' => '<p>The <strong>Double Room with Mezzanine</strong> is the largest at Il Quercetino: vaulted ceiling with exposed beams, arched windows, wooden wardrobe and a handy <strong>mezzanine</strong>.</p><p>It also suits longer stays, for example if you are in <strong>Ravenna for work</strong>: there is a <strong>corner with microwave, fridge</strong>, coffee machine and kettle, plus a desk, TV and air conditioning.</p><p>The <strong>private bathroom</strong> with brick arch, shower and bidet completes the room. Outside you have the garden with pines and cypresses and free private parking.</p>',
            'beds_it' => '1 letto matrimoniale', 'beds_en' => '1 double bed',
            'max_guests' => 2, 'base_guests' => 2, 'base_price' => 75, 'amenities' => $common, 'sort' => 2,
            'photos' => ['camera-2-matrimoniale-aria-condizionata-ravenna', 'camera-2-tv-microonde-b-and-b-ravenna', 'camera-2-soppalco-travi-legno-ravenna', 'camera-2-matrimoniale-letto-ottone-ravenna', 'angolo-cottura-frigo-microonde-ravenna'],
        ],
    ];
}

/** alt SEO delle foto */
function seed_photo_alts(): array
{
    return [
        'giardino-bed-and-breakfast-ravenna-tramonto' => ['Giardino del B&B Il Quercetino di Momo a Ravenna al tramonto', 'Garden of Il Quercetino di Momo B&B in Ravenna at sunset'],
        'casale-il-quercetino-di-momo-ravenna' => ['Casale del Quercetino di Momo, bed and breakfast a Ravenna', 'Farmhouse of Il Quercetino di Momo bed and breakfast, Ravenna'],
        'camera-1-letto-ottone-porta-giardino-ravenna' => ['Camera matrimoniale con letto in ottone e porta sul giardino, B&B Ravenna', 'Double room with brass bed and garden door, B&B Ravenna'],
        'camera-1-matrimoniale-travi-legno-ravenna' => ['Camera matrimoniale con travi in legno a vista al Quercetino di Momo', 'Double room with exposed wooden beams at Il Quercetino di Momo'],
        'camera-2-matrimoniale-aria-condizionata-ravenna' => ['Camera matrimoniale con aria condizionata e lampadario, Ravenna', 'Double room with air conditioning and chandelier, Ravenna'],
        'camera-2-tv-microonde-b-and-b-ravenna' => ['Camera con TV, microonde e bollitore nel B&B a Ravenna', 'Room with TV, microwave and kettle in the Ravenna B&B'],
        'camera-2-soppalco-travi-legno-ravenna' => ['Camera matrimoniale con soppalco e travi a vista, Ravenna', 'Double room with mezzanine and wooden beams, Ravenna'],
        'camera-2-matrimoniale-letto-ottone-ravenna' => ['Letto matrimoniale in ottone con copriletto colorato', 'Brass double bed with colourful bedspread'],
        'camera-letto-ferro-battuto-mattoni-ravenna' => ['Camera con letto in ferro battuto e nicchia in mattoni', 'Room with wrought-iron bed and brick niche'],
        'bagno-privato-doccia-bidet-b-and-b-ravenna' => ['Bagno privato con doccia e bidet al B&B Il Quercetino di Momo', 'Private bathroom with shower and bidet at Il Quercetino di Momo'],
        'angolo-cottura-frigo-microonde-ravenna' => ['Angolo con frigorifero e microonde in camera', 'In-room corner with fridge and microwave'],
        'portico-ingresso-camere-b-and-b-ravenna' => ['Portico con tavolini davanti alle camere del B&B', 'Porch with tables in front of the B&B rooms'],
        'giardino-pini-cipressi-quercetino-di-momo' => ['Giardino con pini e cipressi del Quercetino di Momo', 'Garden with pines and cypresses at Il Quercetino di Momo'],
        'giardino-privato-b-and-b-ravenna' => ['Prato e alberi nel giardino privato del B&B a Ravenna', 'Lawn and trees in the private garden of the Ravenna B&B'],
        'insegna-il-quercetino-di-momo-bed-and-breakfast' => ['Insegna del bed and breakfast Il Quercetino di Momo in Via Sant\'Alberto', 'Sign of Il Quercetino di Momo bed and breakfast on Via Sant\'Alberto'],
    ];
}
/** ordine della galleria generale */
function seed_gallery_order(): array
{
    return ['giardino-bed-and-breakfast-ravenna-tramonto', 'camera-1-letto-ottone-porta-giardino-ravenna', 'casale-il-quercetino-di-momo-ravenna', 'camera-2-matrimoniale-aria-condizionata-ravenna',
        'portico-ingresso-camere-b-and-b-ravenna', 'bagno-privato-doccia-bidet-b-and-b-ravenna', 'giardino-pini-cipressi-quercetino-di-momo', 'camera-2-soppalco-travi-legno-ravenna',
        'camera-1-matrimoniale-travi-legno-ravenna', 'camera-2-tv-microonde-b-and-b-ravenna', 'camera-letto-ferro-battuto-mattoni-ravenna', 'giardino-privato-b-and-b-ravenna',
        'camera-2-matrimoniale-letto-ottone-ravenna', 'angolo-cottura-frigo-microonde-ravenna', 'insegna-il-quercetino-di-momo-bed-and-breakfast'];
}

function seed_pages(): array
{
    $P = [];
    $faqIt = [
        ['A che ora sono check-in e check-out?', 'Il check-in è dalle 14:00 alle 21:00, il check-out entro le 10:30. Se arrivi più tardi scrivici su WhatsApp e ci organizziamo.'],
        ['C’è il parcheggio?', 'Sì, il <strong>parcheggio privato è gratuito</strong> e si trova all’interno della proprietà, davanti alle camere.'],
        ['La colazione è inclusa?', 'La colazione è disponibile; i dettagli vengono indicati al momento della conferma della prenotazione.'],
        ['Sono ammessi gli animali?', 'Sì, gli <strong>animali sono benvenuti senza supplemento</strong>. Indicalo nella prenotazione.'],
        ['Quanto dista il centro di Ravenna?', 'Il centro storico con la Basilica di San Vitale è a circa 5 km, la stazione a 6 km: pochi minuti in auto.'],
        ['Come si paga?', 'Prenotando dal nostro sito <strong>non paghi nulla online</strong>: il soggiorno si paga direttamente in struttura.'],
        ['Come ricevo la conferma?', 'Appena invii la richiesta il proprietario riceve una notifica e ti conferma personalmente via WhatsApp o email.'],
        ['C’è il Wi-Fi?', 'Sì, il Wi-Fi è gratuito in tutta la struttura.'],
    ];
    $faqEn = [
        ['What are the check-in and check-out times?', 'Check-in is from 2pm to 9pm, check-out by 10:30am. Arriving later? Message us on WhatsApp.'],
        ['Is there parking?', 'Yes, <strong>free private parking</strong> is available on site, right in front of the rooms.'],
        ['Is breakfast included?', 'Breakfast is available; details are given when your booking is confirmed.'],
        ['Are pets allowed?', 'Yes, <strong>pets are welcome at no extra charge</strong>. Just mention it when booking.'],
        ['How far is Ravenna city centre?', 'The old town and the Basilica of San Vitale are about 5 km away, the station 6 km: a few minutes by car.'],
        ['How do I pay?', 'When you book on our website <strong>you pay nothing online</strong>: you pay at the property.'],
        ['How do I get my confirmation?', 'The owner is notified instantly and confirms personally via WhatsApp or email.'],
        ['Is there Wi-Fi?', 'Yes, free Wi-Fi throughout the property.'],
    ];

    $P[] = ['home', 'it', 'core', 'B&B Ravenna con giardino e parcheggio | Il Quercetino di Momo',
        'Bed & Breakfast a Ravenna nel verde: camere matrimoniali con bagno privato, aria condizionata, colazione, Wi-Fi e parcheggio gratis. Prenota diretto senza commissioni.',
        'Il tuo B&B nel verde, a pochi minuti dal centro di Ravenna', '',
        '<h2>Un bed and breakfast a Ravenna, tra la città dei mosaici e il mare</h2><p><strong>Il Quercetino di Momo</strong> è un piccolo <strong>B&amp;B a Ravenna</strong> in Via Sant’Alberto, a circa 5 km dal centro storico e dalla Basilica di San Vitale. Un casale ristrutturato con travi a vista, cotto e un grande <strong>giardino con pini e cipressi</strong>, dove si dorme nel silenzio e si parcheggia gratis davanti alla camera.</p><p>È la base comoda per visitare i <strong>monumenti UNESCO di Ravenna</strong>, raggiungere i <strong>Lidi Ravennati</strong>, passare una giornata a <strong>Mirabilandia</strong> (18 km) o esplorare la <strong>provincia di Ravenna</strong> e il Parco del Delta del Po. Ideale anche per chi è in città per lavoro.</p><h3>Prenota direttamente, senza intermediari</h3><p>Sul nostro sito scegli date e camera in pochi tocchi, anche dallo smartphone. Il proprietario riceve subito la richiesta su WhatsApp e ti conferma personalmente. Nessuna commissione e nessun pagamento online.</p>',
        seed_faq(array_slice($faqIt, 0, 5))];
    $P[] = ['home', 'en', 'core', 'B&B in Ravenna with garden & free parking | Il Quercetino di Momo',
        'Countryside Bed & Breakfast in Ravenna: double rooms with private bathroom, air conditioning, breakfast, Wi-Fi and free parking. Book direct with no fees.',
        'Your countryside B&B, minutes from Ravenna city centre', '',
        '<h2>A bed and breakfast between Ravenna’s mosaics and the sea</h2><p><strong>Il Quercetino di Momo</strong> is a small <strong>B&amp;B in Ravenna</strong> on Via Sant’Alberto, about 5 km from the old town and the Basilica of San Vitale. A restored farmhouse with wooden beams, terracotta floors and a large <strong>garden with pines and cypresses</strong>: quiet nights and free parking right outside your room.</p><p>A convenient base for Ravenna’s <strong>UNESCO mosaics</strong>, the <strong>Adriatic beaches</strong>, <strong>Mirabilandia</strong> (18 km) and the Po Delta Park.</p><h3>Book direct, no middleman</h3><p>Pick your dates and room in a few taps. The owner gets your request on WhatsApp instantly and confirms personally. No fees and no online payment.</p>',
        seed_faq(array_slice($faqEn, 0, 5))];

    $P[] = ['rooms', 'it', 'core', 'Camere B&B a Ravenna con bagno privato | Il Quercetino di Momo',
        'Camere matrimoniali a Ravenna con bagno privato, aria condizionata, TV, frigo e macchina da caffè. Parcheggio gratuito e giardino. Prenota online.',
        'Le camere del Quercetino di Momo', 'Camere matrimoniali con travi a vista, letti in ottone e bagno privato, a pochi minuti da Ravenna.', '', ''];
    $P[] = ['rooms', 'en', 'core', 'B&B rooms in Ravenna with private bathroom | Il Quercetino di Momo',
        'Double rooms in Ravenna with private bathroom, air conditioning, TV, fridge and coffee machine. Free parking and garden. Book online.',
        'Our rooms', 'Double rooms with wooden beams, brass beds and private bathroom, minutes from Ravenna.', '', ''];

    $P[] = ['book', 'it', 'core', 'Prenota il tuo B&B a Ravenna online | Il Quercetino di Momo',
        'Verifica disponibilità e prezzo in tempo reale e prenota il B&B Il Quercetino di Momo a Ravenna: nessuna commissione, conferma su WhatsApp, paghi in struttura.',
        'Prenota il tuo soggiorno', 'Disponibilità in tempo reale, nessuna commissione e conferma diretta del proprietario. Paghi in struttura.', '', ''];
    $P[] = ['book', 'en', 'core', 'Book your B&B in Ravenna online | Il Quercetino di Momo',
        'Check live availability and book Il Quercetino di Momo B&B in Ravenna: no fees, WhatsApp confirmation, pay at the property.',
        'Book your stay', 'Live availability, no fees and direct confirmation from the owner. Pay at the property.', '', ''];

    $P[] = ['location', 'it', 'core', 'Dove siamo: B&B in Via Sant’Alberto, Ravenna | Il Quercetino di Momo',
        'Il Quercetino di Momo è in Via Sant’Alberto 310 a Ravenna: 5 km dal centro e da San Vitale, 6 km dalla stazione, 18 km da Mirabilandia. Indicazioni e mappa.',
        'Dove siamo e cosa vedere vicino', 'In Via Sant’Alberto, a nord di Ravenna: la tranquillità della campagna a pochi minuti dai mosaici, dal mare e dal Delta del Po.',
        '<h2>Come arrivare</h2><p><strong>In auto</strong>: da Ravenna centro si segue Via Sant’Alberto in direzione nord; il B&amp;B è al civico 310, con parcheggio privato gratuito all’interno. <strong>In treno</strong>: la stazione di Ravenna è a circa 6 km, il tragitto in taxi richiede pochi minuti. <strong>In aereo</strong>: l’aeroporto più vicino è Forlì (36 km); Bologna è raggiungibile in auto o in treno.</p><h2>Cosa vedere</h2><ul><li><strong>Ravenna e i mosaici UNESCO</strong>: Basilica di San Vitale, Mausoleo di Galla Placidia, Sant’Apollinare Nuovo, Battistero Neoniano, Tomba di Dante.</li><li><strong>Sant’Apollinare in Classe</strong> e l’Antico Porto di Classe, a sud della città.</li><li><strong>I Lidi Ravennati</strong>: Marina di Ravenna, Punta Marina, Porto Corsini, Marina Romea, Casal Borsetti, Lido Adriano.</li><li><strong>Parco del Delta del Po</strong> e Valli di Comacchio, verso Sant’Alberto: natura, fenicotteri e percorsi in bici.</li><li><strong>Mirabilandia</strong>, il grande parco divertimenti a 18 km.</li><li><strong>Cervia e Milano Marittima</strong>, con le saline e le spiagge.</li></ul>',
        seed_faq([$faqIt[4], $faqIt[1], ['Si può raggiungere il mare?', 'Sì, i Lidi Ravennati (Marina di Ravenna, Punta Marina, Porto Corsini, Marina Romea) sono raggiungibili in auto in poco tempo.']])];
    $P[] = ['location', 'en', 'core', 'Location: B&B on Via Sant’Alberto, Ravenna | Il Quercetino di Momo',
        'Il Quercetino di Momo is at Via Sant’Alberto 310, Ravenna: 5 km from the old town and San Vitale, 6 km from the station, 18 km from Mirabilandia.',
        'Location & things to see', 'On Via Sant’Alberto, north of Ravenna: countryside calm minutes from the mosaics, the sea and the Po Delta.',
        '<h2>Getting here</h2><p><strong>By car</strong>: from Ravenna centre follow Via Sant’Alberto north; the B&amp;B is at number 310, with free private parking inside. <strong>By train</strong>: Ravenna station is about 6 km away. <strong>By plane</strong>: the nearest airport is Forlì (36 km); Bologna is reachable by car or train.</p><h2>Things to see</h2><ul><li><strong>Ravenna’s UNESCO mosaics</strong>: San Vitale, Galla Placidia, Sant’Apollinare Nuovo, Neonian Baptistery, Dante’s Tomb.</li><li><strong>Sant’Apollinare in Classe</strong>.</li><li><strong>Ravenna’s beaches</strong>: Marina di Ravenna, Punta Marina, Porto Corsini, Marina Romea, Lido Adriano.</li><li><strong>Po Delta Park</strong> and the Comacchio lagoons: nature, flamingos and cycling.</li><li><strong>Mirabilandia</strong> theme park, 18 km.</li><li><strong>Cervia and Milano Marittima</strong>.</li></ul>',
        seed_faq([$faqEn[4], $faqEn[1]])];

    $P[] = ['gallery', 'it', 'core', 'Foto del B&B Il Quercetino di Momo a Ravenna: camere e giardino',
        'Guarda le foto del B&B Il Quercetino di Momo a Ravenna: camere matrimoniali con travi a vista, bagni privati, portico e giardino con pini.',
        'Foto della struttura', 'Camere, bagni, portico e giardino: ecco dove dormirai a Ravenna.', '', ''];
    $P[] = ['gallery', 'en', 'core', 'Photos of Il Quercetino di Momo B&B, Ravenna: rooms and garden',
        'See photos of Il Quercetino di Momo B&B in Ravenna: double rooms with wooden beams, private bathrooms, porch and garden.',
        'Photo gallery', 'Rooms, bathrooms, porch and garden: this is where you will stay in Ravenna.', '', ''];

    $P[] = ['contact', 'it', 'core', 'Contatti B&B Ravenna – WhatsApp e telefono | Il Quercetino di Momo',
        'Contatta Il Quercetino di Momo, B&B a Ravenna: WhatsApp e telefono +39 371 792 0927, Via Sant’Alberto 310, 48123 Ravenna.',
        'Contatti', 'Per informazioni e prenotazioni scrivici su WhatsApp o chiamaci: rispondiamo personalmente.', '', ''];
    $P[] = ['contact', 'en', 'core', 'Contact our B&B in Ravenna – WhatsApp & phone | Il Quercetino di Momo',
        'Contact Il Quercetino di Momo B&B in Ravenna: WhatsApp and phone +39 371 792 0927, Via Sant’Alberto 310, 48123 Ravenna.',
        'Contact', 'For information and bookings message us on WhatsApp or call: we answer personally.', '', ''];

    $P[] = ['faq', 'it', 'core', 'Domande frequenti – B&B Il Quercetino di Momo, Ravenna',
        'Check-in, parcheggio, colazione, animali, pagamento e distanze: le risposte alle domande più frequenti sul B&B Il Quercetino di Momo a Ravenna.',
        'Domande frequenti', 'Tutto quello che serve sapere prima di prenotare.', '', seed_faq($faqIt)];
    $P[] = ['faq', 'en', 'core', 'FAQ – Il Quercetino di Momo B&B, Ravenna',
        'Check-in, parking, breakfast, pets, payment and distances: answers to the most common questions about Il Quercetino di Momo B&B in Ravenna.',
        'Frequently asked questions', 'Everything you need to know before booking.', '', seed_faq($faqEn)];

    $priv = '<p>Titolare del trattamento: <strong>Il Quercetino di Momo</strong>, Via Sant’Alberto 310, 48123 Ravenna (RA) – tel. +39 371 792 0927.</p><h2>Quali dati raccogliamo</h2><p>Quando invii una prenotazione raccogliamo nome, cognome, telefono, email, date del soggiorno, numero di ospiti ed eventuali note. Servono solo a gestire la tua prenotazione e a contattarti (anche via WhatsApp, se lo autorizzi).</p><h2>Base giuridica e conservazione</h2><p>Il trattamento è necessario per eseguire la prenotazione (art. 6.1.b GDPR) e per gli obblighi di legge delle strutture ricettive (comunicazione alloggiati, imposta di soggiorno). I dati sono conservati per il tempo richiesto dalla legge e non sono ceduti a terzi per fini commerciali.</p><h2>Cookie</h2><p>Il sito non usa cookie di profilazione o pubblicità. La mappa Google viene caricata solo se clicchi su “Mostra mappa”.</p><h2>I tuoi diritti</h2><p>Puoi chiedere accesso, rettifica o cancellazione dei tuoi dati contattandoci ai recapiti sopra e proporre reclamo al Garante per la protezione dei dati personali.</p>';
    $P[] = ['privacy', 'it', 'core', 'Privacy – Il Quercetino di Momo', 'Informativa privacy del B&B Il Quercetino di Momo a Ravenna.', 'Informativa privacy', '', $priv, ''];
    $P[] = ['privacy', 'en', 'core', 'Privacy – Il Quercetino di Momo', 'Privacy policy of Il Quercetino di Momo B&B, Ravenna.', 'Privacy policy', '',
        '<p>Data controller: <strong>Il Quercetino di Momo</strong>, Via Sant’Alberto 310, 48123 Ravenna (RA), Italy – tel. +39 371 792 0927.</p><p>When you send a booking we collect your name, phone, email, stay dates, number of guests and notes, only to manage your booking and contact you (also on WhatsApp if you allow it). Processing is necessary to perform the booking (Art. 6.1.b GDPR) and for legal obligations of accommodation providers. Data is kept as long as required by law and never sold. The site uses no profiling or advertising cookies; the Google map loads only if you click “Show map”. You may request access, correction or deletion of your data using the contacts above.</p>', ''];

    /* ---------------------------------------------------------- landing SEO */
    $L = function (string $slug, string $lang, string $title, string $meta, string $h1, string $intro, string $body, array $faq) use (&$P) {
        $P[] = [$slug, $lang, 'landing', $title, $meta, $h1, $intro, $body, seed_faq($faq)];
    };
    $book = '<p><a href="/prenota"><strong>Verifica la disponibilità e prenota online →</strong></a></p>';
    $L('bed-and-breakfast-ravenna', 'it', 'Bed and Breakfast a Ravenna nel verde | Il Quercetino di Momo',
        'Cerchi un bed and breakfast a Ravenna? Il Quercetino di Momo: camere con bagno privato, giardino, colazione e parcheggio gratis a 5 km dal centro. Prenota diretto.',
        'Bed and Breakfast a Ravenna', 'Un B&B accogliente, immerso nel verde e a pochi minuti dal centro storico: la base perfetta per scoprire Ravenna.',
        '<h2>Perché scegliere il nostro B&amp;B a Ravenna</h2><p>Chi cerca un <strong>bed and breakfast a Ravenna</strong> di solito vuole tre cose: dormire bene, muoversi comodamente e spendere il giusto. Al <strong>Quercetino di Momo</strong> trovi camere matrimoniali curate con <strong>bagno privato</strong>, <strong>aria condizionata</strong> e Wi-Fi, un giardino per rilassarti e il <strong>parcheggio privato gratuito</strong> davanti alla porta.</p><p>Siamo in <strong>Via Sant’Alberto 310</strong>, a circa 5 km dal centro storico e dalla Basilica di San Vitale: in pochi minuti d’auto sei tra i mosaici, senza il traffico e i parcheggi a pagamento del centro.</p><h2>Le camere</h2><p>Due camere matrimoniali in stile romagnolo, con travi a vista, letti in ottone e pavimento in cotto. In camera: TV, frigorifero, macchina da caffè e bollitore. Una delle camere ha anche il soppalco e un angolo con microonde.</p><h2>Prenota senza commissioni</h2><p>Sul nostro sito vedi la disponibilità in tempo reale, scegli la camera e invii la prenotazione in meno di un minuto. Il proprietario la riceve subito su WhatsApp e ti risponde personalmente. Paghi in struttura.</p>' . $book,
        [['Il B&B è in centro a Ravenna?', 'Siamo a circa 5 km dal centro storico, in una zona verde e tranquilla con parcheggio gratuito: in auto si arriva ai monumenti in pochi minuti.'],
         ['Le camere hanno il bagno privato?', 'Sì, ogni camera ha il proprio bagno privato con doccia e bidet.']]);
    $L('b-and-b-ravenna-centro', 'it', 'B&B vicino al centro di Ravenna con parcheggio | Il Quercetino di Momo',
        'B&B vicino al centro di Ravenna: 5 km da San Vitale e dalla Tomba di Dante, parcheggio privato gratuito, camere con bagno privato e aria condizionata.',
        'B&B vicino al centro di Ravenna', 'Il centro storico a pochi minuti, ma con il silenzio della campagna e il parcheggio gratis.',
        '<h2>Il centro di Ravenna a portata di mano</h2><p>Dormire in pieno <strong>centro di Ravenna</strong> significa spesso ZTL, parcheggi a pagamento e rumore. Il Quercetino di Momo è una soluzione diversa: un <strong>B&amp;B vicino al centro</strong>, a circa <strong>5 km dalla Basilica di San Vitale</strong>, con il parcheggio privato incluso e il giardino dove fare colazione all’aperto.</p><h2>Cosa raggiungi in pochi minuti</h2><ul><li>Basilica di San Vitale e Mausoleo di Galla Placidia</li><li>Piazza del Popolo e la Tomba di Dante</li><li>Basilica di Sant’Apollinare Nuovo e Battistero Neoniano</li><li>Il MAR – Museo d’Arte della città e la Darsena</li><li>La stazione ferroviaria (6 km)</li></ul><h2>Ideale per weekend e city break</h2><p>Per un weekend a Ravenna fra mosaici, musei e buona cucina romagnola, il Quercetino è una base comoda e tranquilla. Lascia l’auto al B&amp;B e raggiungi il centro in taxi o in auto in pochi minuti.</p>' . $book,
        [['Quanto dista il centro storico?', 'Circa 5 km dalla Basilica di San Vitale e 6 km dalla stazione.'], ['Si paga il parcheggio?', 'No, il parcheggio privato è gratuito.']]);
    $L('dormire-a-ravenna', 'it', 'Dove dormire a Ravenna: B&B tranquillo con giardino | Il Quercetino di Momo',
        'Dove dormire a Ravenna? Un B&B tranquillo con giardino, colazione, Wi-Fi e parcheggio gratuito, vicino al centro, al mare e a Mirabilandia. Prezzi diretti.',
        'Dove dormire a Ravenna', 'Consigli pratici per scegliere dove dormire a Ravenna, e perché il Quercetino di Momo è una scelta comoda.',
        '<h2>Centro, mare o campagna?</h2><p>Ravenna offre tre tipi di soggiorno: il <strong>centro storico</strong> (comodo a piedi ma con ZTL e parcheggi costosi), i <strong>Lidi</strong> (perfetti d’estate, meno per visitare la città) e la <strong>campagna appena fuori città</strong>, che unisce tranquillità e spostamenti rapidi. Il Quercetino di Momo appartiene a quest’ultima categoria: a 5 km dal centro, con il mare e il Parco del Delta del Po facilmente raggiungibili.</p><h2>Cosa trovi da noi</h2><ul><li>Camere matrimoniali con bagno privato e aria condizionata</li><li>Colazione e Wi-Fi gratuito</li><li>Parcheggio privato gratuito all’interno</li><li>Giardino con pini, cipressi e portico con tavolini</li><li>Animali ammessi senza supplemento</li></ul><h2>Per chi è adatto</h2><p>Coppie in weekend, viaggiatori in tour per l’Emilia-Romagna, famiglie dirette a Mirabilandia, lavoratori in trasferta e chi viaggia con il proprio cane.</p>' . $book,
        [['Qual è la zona migliore per dormire a Ravenna?', 'Dipende dal viaggio: per visitare la città in auto e senza stress una zona appena fuori dal centro, come Via Sant’Alberto, è molto comoda.']]);
    $L('b-and-b-vicino-mirabilandia', 'it', 'B&B vicino a Mirabilandia con parcheggio gratuito | Il Quercetino di Momo',
        'B&B vicino a Mirabilandia (18 km): camere con bagno privato e aria condizionata, giardino, colazione e parcheggio gratis. Ideale per famiglie e coppie.',
        'B&B vicino a Mirabilandia', 'Una notte tranquilla dopo una giornata di montagne russe: Mirabilandia è a 18 km.',
        '<h2>Dormire vicino a Mirabilandia</h2><p><strong>Mirabilandia</strong>, uno dei parchi divertimento più grandi d’Italia, si trova a sud di Ravenna, a circa <strong>18 km dal Quercetino di Momo</strong>. Da noi trovi un ambiente rilassante dopo le giornate al parco: camere con <strong>aria condizionata</strong>, giardino e parcheggio gratuito per l’auto.</p><h2>Due giorni tra parco e città</h2><p>Molti ospiti abbinano Mirabilandia a una visita di <strong>Ravenna e dei suoi mosaici</strong> o a una giornata al mare ai <strong>Lidi Ravennati</strong>. Dal B&amp;B è tutto vicino, e la sera puoi cenare in una trattoria romagnola senza dover riprendere l’autostrada.</p><h2>Consigli</h2><ul><li>Arriva al parco all’apertura per evitare le code.</li><li>Prenota con anticipo nei weekend estivi e ad agosto.</li><li>Il check-in è fino alle 21:00: per arrivi più tardi scrivici su WhatsApp.</li></ul>' . $book,
        [['Quanto dista Mirabilandia?', 'Circa 18 km dal B&B.'], ['È adatto alle famiglie?', 'Sì, contattaci per verificare la soluzione migliore in base al numero di ospiti.']]);
    $L('b-and-b-lidi-ravennati', 'it', 'B&B vicino ai Lidi Ravennati e al mare | Il Quercetino di Momo',
        'B&B per le vacanze al mare a Ravenna: Marina di Ravenna, Punta Marina, Porto Corsini, Marina Romea e Casal Borsetti in auto. Parcheggio e giardino.',
        'B&B vicino ai Lidi Ravennati', 'Il mare di Ravenna al mattino, il silenzio della campagna la sera.',
        '<h2>Il mare a portata d’auto</h2><p>I <strong>Lidi Ravennati</strong> si estendono lungo la costa a est della città: <strong>Marina di Ravenna</strong>, <strong>Punta Marina</strong>, <strong>Porto Corsini</strong>, <strong>Marina Romea</strong>, <strong>Casal Borsetti</strong>, <strong>Lido Adriano</strong>, Lido di Dante, Lido di Classe e Lido di Savio. Dal Quercetino di Momo si raggiungono comodamente in auto.</p><h2>Perché non dormire direttamente al mare?</h2><p>D’estate le strutture sui lidi sono care e affollate. Al Quercetino paghi un prezzo diretto, parcheggi gratis e la sera ti godi il fresco del giardino lontano dalla movida. In più sei vicino sia al mare sia al centro di Ravenna.</p><h2>Spiagge e pinete</h2><p>Tra Marina Romea e Casal Borsetti la costa è affiancata dalle pinete e dalle zone umide del <strong>Parco del Delta del Po</strong>: ideali per passeggiate, bici e birdwatching.</p>' . $book,
        [['Quale lido è più vicino?', 'Marina Romea, Porto Corsini e Marina di Ravenna sono tra i più comodi da raggiungere dal B&B.']]);
    $L('b-and-b-provincia-di-ravenna', 'it', 'B&B in provincia di Ravenna: Cervia, Faenza, Lugo | Il Quercetino di Momo',
        'B&B in provincia di Ravenna per visitare Cervia, Milano Marittima, Faenza, Lugo, Bagnacavallo, Russi e il Delta del Po. Camere con bagno privato e parcheggio.',
        'B&B in provincia di Ravenna', 'Una base comoda per esplorare tutta la provincia, dalla costa alle colline faentine.',
        '<h2>Esplorare la provincia di Ravenna</h2><p>La <strong>provincia di Ravenna</strong> è piena di mete da scoprire, tutte raggiungibili in auto dal Quercetino di Momo:</p><ul><li><strong>Cervia e Milano Marittima</strong>: saline, spiagge e la pineta.</li><li><strong>Faenza</strong>: la città della ceramica e il Museo Internazionale delle Ceramiche.</li><li><strong>Lugo</strong>, <strong>Bagnacavallo</strong> e <strong>Russi</strong>: borghi della Bassa Romagna, piazze porticate e buona cucina.</li><li><strong>Brisighella</strong> e le colline: rocche medievali e olio extravergine.</li><li><strong>Sant’Alberto</strong> e il <strong>Parco del Delta del Po</strong>, a nord, verso le Valli di Comacchio.</li></ul><h2>Il nostro B&amp;B</h2><p>Dopo le escursioni torni in una camera fresca e silenziosa, con bagno privato, TV e macchina da caffè, e trovi sempre posto per l’auto nel parcheggio privato gratuito.</p>' . $book,
        [['Il B&B è comodo per visitare Cervia?', 'Sì, Cervia e Milano Marittima si raggiungono in auto scendendo lungo la costa.']]);
    $L('b-and-b-con-parcheggio-ravenna', 'it', 'B&B a Ravenna con parcheggio privato gratuito | Il Quercetino di Momo',
        'B&B a Ravenna con parcheggio privato gratuito all’interno della proprietà: niente ZTL né parcheggi a pagamento. Camere con bagno privato e Wi-Fi.',
        'B&B a Ravenna con parcheggio gratuito', 'Arrivi in auto? Parcheggi gratis davanti alla tua camera.',
        '<h2>Niente ZTL, niente strisce blu</h2><p>Il centro di Ravenna ha una <strong>Zona a Traffico Limitato</strong> e parcheggi a pagamento. Al Quercetino di Momo il <strong>parcheggio privato è gratuito</strong> e si trova all’interno della proprietà, a pochi passi dalle camere: puoi scaricare i bagagli con comodità e lasciare l’auto al sicuro.</p><h2>Comodo per chi viaggia in auto</h2><p>Siamo in Via Sant’Alberto, facilmente raggiungibile dalle principali strade di Ravenna. Da qui raggiungi in auto il centro storico (5 km), i Lidi, Mirabilandia (18 km) e tutta la provincia.</p><h2>Anche per moto e furgoni</h2><p>Hai un mezzo grande o viaggi con attrezzatura? Scrivici su WhatsApp prima di arrivare e ti diciamo dove parcheggiare.</p>' . $book,
        [['Il parcheggio è custodito?', 'È un parcheggio privato all’interno della proprietà, riservato agli ospiti.']]);
    $L('b-and-b-animali-ammessi-ravenna', 'it', 'B&B pet friendly a Ravenna: animali ammessi gratis | Il Quercetino di Momo',
        'B&B pet friendly a Ravenna: cani e animali ammessi senza supplemento, giardino e parcheggio gratuito. Vicino al mare e alle pinete.',
        'B&B a Ravenna con animali ammessi', 'Il tuo cane è il benvenuto, senza costi aggiuntivi.',
        '<h2>Vacanza con il cane a Ravenna</h2><p>Al Quercetino di Momo gli <strong>animali sono ammessi senza supplemento</strong>. C’è un giardino dove fare due passi la sera e la campagna tutto intorno per le passeggiate.</p><h2>Dove portare il cane</h2><p>Nei dintorni ci sono pinete e zone naturali del <strong>Parco del Delta del Po</strong>, mentre sulla costa ravennate diverse spiagge accolgono i cani: informati sulle regole del singolo stabilimento prima di andare.</p><h2>Come prenotare</h2><p>Nel modulo di prenotazione attiva l’opzione “Viaggi con un animale?” così sappiamo che arriverete in compagnia.</p>' . $book,
        [['Ci sono costi per l’animale?', 'No, gli animali sono ammessi senza supplemento.']]);
    $L('alloggio-lavoro-trasferta-ravenna', 'it', 'Alloggio per trasferte di lavoro a Ravenna | Il Quercetino di Momo',
        'Camere a Ravenna per trasferte di lavoro: Wi-Fi, scrivania, frigo, microonde e parcheggio gratuito. Comodo per porto e zona industriale. Soggiorni brevi e lunghi.',
        'Alloggio a Ravenna per lavoro e trasferte', 'Camere pratiche per tecnici, operai e professionisti in trasferta.',
        '<h2>Per chi lavora a Ravenna</h2><p>Ravenna è una città di lavoro: il <strong>porto</strong>, l’area industriale e i cantieri attirano ogni giorno tecnici e professionisti. Il Quercetino di Momo offre <strong>camere pratiche per trasferte</strong>: Wi-Fi gratuito, scrivania, frigorifero, macchina da caffè e, in una delle camere, angolo con <strong>microonde</strong>.</p><h2>Vantaggi</h2><ul><li>Parcheggio gratuito anche per auto aziendali</li><li>Check-in flessibile su accordo via WhatsApp</li><li>Camere silenziose per riposare davvero</li><li>Possibilità di soggiorni di più notti</li></ul><h2>Preventivi per aziende</h2><p>Per soggiorni lunghi o più persone scrivici su WhatsApp: ti rispondiamo con disponibilità e condizioni.</p>' . $book,
        [['Fate soggiorni lunghi?', 'Sì, contattaci per soggiorni di più settimane.']]);
    $L('b-and-b-mosaici-unesco-ravenna', 'it', 'B&B per visitare i mosaici UNESCO di Ravenna | Il Quercetino di Momo',
        'Visita gli 8 monumenti UNESCO di Ravenna: San Vitale, Galla Placidia, Sant’Apollinare. B&B a 5 km con parcheggio gratuito, colazione e camere con bagno privato.',
        'B&B per visitare i mosaici di Ravenna', 'Otto monumenti Patrimonio UNESCO, a pochi minuti dalla tua camera.',
        '<h2>Ravenna, capitale dei mosaici</h2><p>Ravenna conserva <strong>otto monumenti paleocristiani e bizantini</strong> iscritti nella Lista del Patrimonio Mondiale UNESCO: la <strong>Basilica di San Vitale</strong>, il <strong>Mausoleo di Galla Placidia</strong>, il <strong>Battistero Neoniano</strong>, la <strong>Basilica di Sant’Apollinare Nuovo</strong>, il <strong>Battistero degli Ariani</strong>, la <strong>Cappella Arcivescovile</strong>, il <strong>Mausoleo di Teodorico</strong> e la <strong>Basilica di Sant’Apollinare in Classe</strong>.</p><h2>Un itinerario in due giorni</h2><p><strong>Giorno 1</strong>: San Vitale e Galla Placidia, Tomba di Dante, Sant’Apollinare Nuovo e Battistero Neoniano. <strong>Giorno 2</strong>: Mausoleo di Teodorico e Sant’Apollinare in Classe, poi pomeriggio al mare o nel Delta del Po.</p><h2>Base comoda e tranquilla</h2><p>Dal Quercetino di Momo la Basilica di San Vitale è a circa 5 km. Dopo una giornata tra i mosaici torni nel verde, con parcheggio gratuito e camere silenziose.</p>' . $book,
        [['Quanti monumenti UNESCO ci sono a Ravenna?', 'Otto, tra cui San Vitale, Galla Placidia e Sant’Apollinare in Classe.']]);
    $L('b-and-b-sant-alberto-delta-del-po', 'it', 'B&B verso Sant’Alberto e il Parco del Delta del Po | Il Quercetino di Momo',
        'B&B in Via Sant’Alberto a Ravenna, sulla strada per il Parco del Delta del Po e le Valli di Comacchio: natura, birdwatching e bici. Parcheggio gratis.',
        'B&B verso Sant’Alberto e il Delta del Po', 'Sulla strada per le valli, i fenicotteri e i percorsi in bicicletta del Delta.',
        '<h2>Natura a nord di Ravenna</h2><p>Il Quercetino di Momo si trova in <strong>Via Sant’Alberto</strong>, la strada che da Ravenna porta verso il borgo di <strong>Sant’Alberto</strong>, porta d’ingresso del <strong>Parco del Delta del Po</strong> e delle <strong>Valli di Comacchio</strong>.</p><h2>Cosa fare</h2><ul><li><strong>Birdwatching</strong> nelle zone umide, con fenicotteri e aironi.</li><li><strong>Bici</strong> lungo argini e pinete, fino alla costa.</li><li>Il <strong>Museo NatuRA</strong> a Sant’Alberto.</li><li>Il traghetto sul Reno verso le Valli e Comacchio.</li><li>Le pinete di San Vitale e di Casal Borsetti.</li></ul><h2>Ideale per chi ama la natura</h2><p>Dopo una giornata all’aria aperta trovi una camera confortevole, il giardino e il parcheggio sicuro anche per bici e attrezzatura.</p>' . $book,
        [['Si può lasciare la bici?', 'Sì, chiedici al momento della prenotazione e troviamo il posto migliore.']]);

    // EN landing
    $L('bed-and-breakfast-ravenna', 'en', 'Bed and Breakfast in Ravenna, Italy | Il Quercetino di Momo',
        'Looking for a bed and breakfast in Ravenna? Il Quercetino di Momo: double rooms with private bathroom, garden, breakfast and free parking 5 km from the old town.',
        'Bed and Breakfast in Ravenna', 'A welcoming countryside B&B, minutes from Ravenna’s UNESCO mosaics.',
        '<h2>Why stay with us</h2><p>Il Quercetino di Momo is a family-run <strong>bed and breakfast in Ravenna</strong> on Via Sant’Alberto, about 5 km from the Basilica of San Vitale. Rooms have a <strong>private bathroom</strong>, <strong>air conditioning</strong>, TV, fridge and coffee machine; outside there is a large garden and <strong>free private parking</strong>.</p><h2>Perfect base for Emilia-Romagna</h2><p>Visit Ravenna’s eight UNESCO monuments, spend a day on the Adriatic beaches, ride the coasters at <strong>Mirabilandia</strong> (18 km) or cycle through the Po Delta Park.</p><h2>Book direct</h2><p>Live availability, no booking fees and confirmation from the owner on WhatsApp. You pay at the property.</p><p><a href="/en/book"><strong>Check availability →</strong></a></p>',
        [['Is the B&B in Ravenna city centre?', 'We are about 5 km from the old town, in a quiet green area with free parking.']]);
    $L('b-and-b-near-mirabilandia', 'en', 'B&B near Mirabilandia with free parking | Il Quercetino di Momo',
        'B&B near Mirabilandia theme park (18 km), Ravenna: air-conditioned double rooms, private bathroom, garden, breakfast and free parking.',
        'B&B near Mirabilandia', 'A quiet night after a day of rollercoasters: Mirabilandia is 18 km away.',
        '<h2>Stay near Mirabilandia</h2><p><strong>Mirabilandia</strong>, one of Italy’s largest theme parks, is about 18 km from Il Quercetino di Momo. Come back to an air-conditioned room, a peaceful garden and free parking.</p><h2>Park, city and sea</h2><p>Combine the park with Ravenna’s mosaics or a day at the beach: everything is close by car.</p><p><a href="/en/book"><strong>Check availability →</strong></a></p>',
        [['How far is Mirabilandia?', 'About 18 km from the B&B.']]);

    return $P;
}
