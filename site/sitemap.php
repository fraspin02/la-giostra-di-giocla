<?php
/* Sitemap per i motori di ricerca, servita come /sitemap.xml (.htaccess).
   La data della home segue l'ultimo salvataggio dalla dashboard. */
declare(strict_types=1);
require __DIR__ . '/inc/app.php';

$base = 'https://www.lagiostradigiocla.it/';
$pagine = [
    ['', ultima_modifica_home(), 'monthly', '1.0'],
    ['privacy.html', filemtime(__DIR__ . '/privacy.html'), 'yearly', '0.2'],
];
header('Content-Type: application/xml; charset=utf-8');
echo '<?xml version="1.0" encoding="UTF-8"?>', "\n";
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">', "\n";
foreach ($pagine as [$url, $t, $freq, $prio]) {
    echo '  <url><loc>', $base, $url, '</loc><lastmod>', date('Y-m-d', $t), '</lastmod><changefreq>', $freq, '</changefreq><priority>', $prio, '</priority></url>', "\n";
}
echo '</urlset>', "\n";
