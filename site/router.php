<?php
// Solo per il server di sviluppo locale (php -S): blocca le cartelle protette, come fa .htaccess su Apache.
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
if (preg_match('#^/(inc|private)(/|$)|^/router\.php#', $path)) { http_response_code(403); exit('Accesso negato'); }
// Come le regole di .htaccess
if ($path === '/sitemap.xml') { require __DIR__ . '/sitemap.php'; return true; }
if ($path === '/hero-b.html') { require __DIR__ . '/hero-b.php'; return true; }
return false;
