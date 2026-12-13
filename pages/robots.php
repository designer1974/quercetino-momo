<?php
header('Content-Type: text/plain; charset=utf-8');
echo "User-agent: *\nAllow: /\nDisallow: /admin/\nDisallow: /api/\nDisallow: /prenotazione/\nDisallow: /install.php\n\nSitemap: " . base_url() . "/sitemap.xml\n";
