# Il Quercetino di Momo – sito e prenotazioni

Sito B&B (PHP 8 + MySQL, senza framework) per **quercetino.devoo.it**.

- Sito pubblico IT/EN ottimizzato SEO: schema.org BedAndBreakfast, HotelRoom, FAQ, breadcrumb; sitemap con hreflang e immagini; landing page per parole chiave (Ravenna centro, provincia, Lidi, Mirabilandia, Delta del Po…), tutte modificabili dall'admin.
- Prenotazione in 4 passi da smartphone: calendario con disponibilità e prezzi, scelta camera, dati ospite, conferma con codice, WhatsApp e file calendario.
- Notifiche al proprietario: push sull'app admin (con sirena), WhatsApp automatico (CallMeBot), email ad alta priorità.
- Admin: dashboard, prenotazioni (conferma/rifiuta, WhatsApp ospite pronto), calendario a righe, chiusure, camere e foto (WebP automatico), prezzi e stagioni, SEO editor con anteprima Google, recensioni, impostazioni, centrale allarme.
- Sincronizzazione iCal con Booking.com / Airbnb (export + import).
- App installabili (PWA) su Android e iPhone: una per gli ospiti, una per l'admin.

## Installazione
1. Crea un database MySQL e copia `config/config.local.php.example` in `config/config.local.php` con i dati.
2. Apri `/install.php` e crea l'utente admin.
3. Admin → Notifiche e app: installa l'app sul telefono, attiva le notifiche e il WhatsApp automatico.
4. Admin → Prezzi: imposta i prezzi e spunta "Prezzi confermati".
