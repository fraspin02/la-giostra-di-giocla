<?php
// Solo per il server di sviluppo locale (php -S): blocca le cartelle protette, come fa .htaccess su Apache.
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
if (preg_match('#^/(inc|private)(/|$)|^/router\.php#', $path)) { http_response_code(403); exit('Accesso negato'); }
return false;
