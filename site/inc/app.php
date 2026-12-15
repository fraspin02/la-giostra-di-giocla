<?php
/* La giostra di Giocla — database SQLite, impostazioni e sessione del gestore.
   Il database si crea da solo al primo avvio, con i valori attuali del sito. */
declare(strict_types=1);

const DB_FILE = __DIR__ . '/../private/giocla.sqlite';

/* Anteprima statica (GitHub Pages): le pagine vengono generate in fase di build, senza login. */
function statica(): bool { return getenv('GIOCLA_STATIC') === '1'; }

function db(): PDO {
    static $pdo = null;
    if ($pdo) return $pdo;
    $dir = dirname(DB_FILE);
    if (!is_dir($dir)) mkdir($dir, 0750, true);
    $nuovo = !is_file(DB_FILE);
    $pdo = new PDO('sqlite:' . DB_FILE, null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $pdo->exec('PRAGMA journal_mode = WAL; PRAGMA busy_timeout = 5000; PRAGMA foreign_keys = ON');
    $pdo->exec('CREATE TABLE IF NOT EXISTS impostazioni (chiave TEXT PRIMARY KEY, valore TEXT NOT NULL)');
    $pdo->exec('CREATE TABLE IF NOT EXISTS occupati (data TEXT NOT NULL, fascia TEXT NOT NULL, PRIMARY KEY (data, fascia))');
    $pdo->exec('CREATE TABLE IF NOT EXISTS gestore (id INTEGER PRIMARY KEY CHECK (id = 1), hash TEXT NOT NULL, aggiornato TEXT NOT NULL)');
    $pdo->exec('CREATE TABLE IF NOT EXISTS tentativi (ip TEXT NOT NULL, ts INTEGER NOT NULL)');
    // Nome e telefono del cliente per la fascia prenotata (aggiunti dopo: colonne create se mancano)
    $col = array_column($pdo->query('PRAGMA table_info(occupati)')->fetchAll(), 'name');
    if (!in_array('nome', $col, true)) $pdo->exec("ALTER TABLE occupati ADD COLUMN nome TEXT NOT NULL DEFAULT ''");
    if (!in_array('telefono', $col, true)) $pdo->exec("ALTER TABLE occupati ADD COLUMN telefono TEXT NOT NULL DEFAULT ''");
    if ($nuovo || !$pdo->query('SELECT COUNT(*) FROM impostazioni')->fetchColumn()) {
        $ins = $pdo->prepare('INSERT OR IGNORE INTO impostazioni (chiave, valore) VALUES (?, ?)');
        foreach (default_impostazioni() as $k => $v) $ins->execute([$k, json_encode($v, JSON_UNESCAPED_UNICODE)]);
    }
    return $pdo;
}

function default_impostazioni(): array {
    $mat = ['id' => 'mat', 'nome' => 'Mattina', 'orario' => '10:00 – 13:00'];
    $pom = ['id' => 'pom', 'nome' => 'Pomeriggio', 'orario' => '16:00 – 19:00'];
    $sera = ['id' => 'sera', 'nome' => 'Sera', 'orario' => '19:30 – 22:30'];
    return [
        'pacchetti' => [
            ['bambini' => 15, 'feriale' => 330, 'weekend' => 340],
            ['bambini' => 20, 'feriale' => 360, 'weekend' => 380],
            ['bambini' => 25, 'feriale' => 400, 'weekend' => 420],
            ['bambini' => 30, 'feriale' => 440, 'weekend' => 460],
            ['bambini' => 35, 'feriale' => 480, 'weekend' => 500],
            ['bambini' => 40, 'feriale' => 520, 'weekend' => 540],
        ],
        'extra_bambino' => 7,
        'gioco_libero' => 5,
        'compreso' => ['Buffet bimbi', 'Torta', 'Allestimento tavolo torta', 'Inviti', 'Animazione', 'Foto della festa, inviate su WhatsApp'],
        'non_compreso' => ['Bibite e plastiche', 'Adulti: buffet con noi o buffet esterno, con coperto', 'Servizi opzionali'],
        'servizi' => [
            ['nome' => 'Zucchero filato', 'icona' => 'zucchero'],
            ['nome' => 'Pop corn', 'icona' => 'popcorn'],
            ['nome' => 'Balloon art', 'icona' => 'balloon'],
            ['nome' => 'Truccatrice bimbi', 'icona' => 'trucco'],
            ['nome' => 'Trasformista', 'icona' => 'trasformista'],
            ['nome' => 'Caccia al tesoro', 'icona' => 'tesoro'],
            ['nome' => 'Mascotte', 'icona' => 'mascotte'],
            ['nome' => 'Spettacoli di magia e bolle', 'icona' => 'magia'],
        ],
        // Fasce per giorno della settimana: 1 = lunedì ... 7 = domenica
        'fasce' => [1 => [$pom, $sera], 2 => [$pom, $sera], 3 => [$pom, $sera], 4 => [$pom, $sera], 5 => [$pom, $sera], 6 => [$mat, $pom, $sera], 7 => [$mat, $pom, $sera]],
    ];
}

function icone_servizi(): array {
    static $icone = null;
    return $icone ??= require __DIR__ . '/icone.php';
}
/* Simboli SVG delle icone dei servizi: tutte (dashboard) o solo quelle indicate (home) */
function simboli_icone(?array $chiavi = null): string {
    $icone = icone_servizi();
    $out = '';
    foreach ($chiavi === null ? array_keys($icone) : array_unique($chiavi) as $k) {
        if (isset($icone[$k])) $out .= '<symbol id="s-' . $k . '" viewBox="0 0 64 64">' . $icone[$k][1] . '</symbol>';
    }
    return '<svg width="0" height="0" style="position:absolute" aria-hidden="true" focusable="false"><defs>' . $out . '</defs></svg>';
}

function impostazioni(): array {
    $out = default_impostazioni();
    foreach (db()->query('SELECT chiave, valore FROM impostazioni') as $r) {
        $v = json_decode($r['valore'], true);
        if ($v !== null) $out[$r['chiave']] = $v;
    }
    usort($out['pacchetti'], fn($a, $b) => $a['bambini'] <=> $b['bambini']);
    $out['fasce'] = fasce_per_giorno($out['fasce']);
    return $out;
}

function salva_impostazione(string $chiave, $valore): void {
    $q = db()->prepare('INSERT INTO impostazioni (chiave, valore) VALUES (?, ?) ON CONFLICT(chiave) DO UPDATE SET valore = excluded.valore');
    $q->execute([$chiave, json_encode($valore, JSON_UNESCAPED_UNICODE)]);
    // Data dell'ultima modifica dei contenuti, per la sitemap
    if ($chiave !== 'aggiornato') $q->execute(['aggiornato', json_encode(date('c'))]);
}

/* Ultima modifica della home: contenuti salvati dalla dashboard o file del sito, la più recente */
function ultima_modifica_home(): int {
    $t = max(filemtime(__DIR__ . '/../index.php'), filemtime(__DIR__ . '/testi.php'), filemtime(__DIR__ . '/app.php'));
    $v = db()->query("SELECT valore FROM impostazioni WHERE chiave = 'aggiornato'")->fetchColumn();
    if ($v && ($d = strtotime((string)json_decode($v)))) $t = max($t, $d);
    return $t;
}

const GIORNI = [1 => 'Lunedì', 2 => 'Martedì', 3 => 'Mercoledì', 4 => 'Giovedì', 5 => 'Venerdì', 6 => 'Sabato', 7 => 'Domenica'];

/* Fasce sempre nella forma 1..7 => [fasce]; converte il vecchio formato feriali/weekend */
function fasce_per_giorno(array $fasce): array {
    if (isset($fasce['feriali']) || isset($fasce['weekend'])) {
        $fasce = [1 => $fasce['feriali'] ?? [], 2 => $fasce['feriali'] ?? [], 3 => $fasce['feriali'] ?? [], 4 => $fasce['feriali'] ?? [],
                  5 => $fasce['feriali'] ?? [], 6 => $fasce['weekend'] ?? [], 7 => $fasce['weekend'] ?? []];
    }
    $out = [];
    foreach (GIORNI as $g => $_) $out[$g] = array_values((array)($fasce[$g] ?? $fasce[(string)$g] ?? []));
    return $out;
}

/* Fasce con l'etichetta pronta per calendario e messaggio WhatsApp */
function fasce_pubbliche(array $fasce): array {
    $out = [];
    foreach (fasce_per_giorno($fasce) as $g => $l) {
        $out[$g] = array_map(fn($f) => ['id' => $f['id'], 'label' => trim($f['nome'] . ' ' . $f['orario'])], $l);
    }
    return $out;
}

function occupati(): array {
    $out = [];
    $q = db()->prepare('SELECT data, fascia FROM occupati WHERE data >= ? ORDER BY data');
    $q->execute([date('Y-m-d')]);
    foreach ($q as $r) $out[$r['data']][] = $r['fascia'];
    return $out;
}

/* Solo per il gestore: nome e telefono del cliente per ogni fascia occupata */
function dettagli_occupati(): array {
    $out = [];
    $q = db()->prepare("SELECT data, fascia, nome, telefono FROM occupati WHERE data >= ? AND (nome <> '' OR telefono <> '') ORDER BY data");
    $q->execute([date('Y-m-d')]);
    foreach ($q as $r) $out[$r['data']][$r['fascia']] = ['nome' => $r['nome'], 'telefono' => $r['telefono']];
    return $out;
}

/* ---- Testi della home (modificabili sulla pagina) ---- */
function testi_default(): array {
    static $d = null;
    return $d ??= require __DIR__ . '/testi.php';
}
function testi_salvati(): array {
    $v = db()->query("SELECT valore FROM impostazioni WHERE chiave = 'testi'")->fetchColumn();
    return $v ? (json_decode($v, true) ?: []) : [];
}
/* Testo da mostrare: quello salvato dal gestore, altrimenti quello di partenza */
function testo_sito(string $k): string {
    static $salvati = null;
    $salvati ??= testi_salvati();
    $v = trim((string)($salvati[$k] ?? ''));
    return $v !== '' ? $v : (testi_default()[$k] ?? '');
}
function t(string $k): string { return e(testo_sito($k)); }

/* ---- Formattazione ---- */
function e($s): string { return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function eur($n, bool $decimali = false): string {
    $n = (float)$n;
    $dec = $decimali || floor($n) != $n ? 2 : 0;
    return number_format($n, $dec, ',', '.') . ' €';
}
function asset(string $path): string {
    $f = __DIR__ . '/../' . $path;
    return $path . (is_file($f) ? '?v=' . filemtime($f) : '');
}

/* ---- Sessione del gestore ---- */
function avvia_sessione(): void {
    if (session_status() === PHP_SESSION_ACTIVE) return;
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    session_name('giocla_admin');
    session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'secure' => $https, 'httponly' => true, 'samesite' => 'Strict']);
    session_start();
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
}
function loggato(): bool { avvia_sessione(); return !empty($_SESSION['gestore']); }
function csrf(): string { avvia_sessione(); return $_SESSION['csrf']; }
function csrf_ok(?string $t): bool { avvia_sessione(); return is_string($t) && hash_equals($_SESSION['csrf'], $t); }

function password_impostata(): bool {
    return (bool)db()->query('SELECT COUNT(*) FROM gestore')->fetchColumn();
}
function imposta_password(string $pw): void {
    db()->prepare('INSERT INTO gestore (id, hash, aggiornato) VALUES (1, ?, ?) ON CONFLICT(id) DO UPDATE SET hash = excluded.hash, aggiornato = excluded.aggiornato')
        ->execute([password_hash($pw, PASSWORD_DEFAULT), date('c')]);
}
function verifica_password(string $pw): bool {
    $h = db()->query('SELECT hash FROM gestore WHERE id = 1')->fetchColumn();
    return $h && password_verify($pw, $h);
}

/* Massimo 5 tentativi sbagliati ogni 15 minuti per indirizzo */
function troppi_tentativi(): bool {
    $q = db()->prepare('SELECT COUNT(*) FROM tentativi WHERE ip = ? AND ts > ?');
    $q->execute([$_SERVER['REMOTE_ADDR'] ?? '', time() - 900]);
    return $q->fetchColumn() >= 5;
}
function registra_tentativo(): void {
    db()->prepare('DELETE FROM tentativi WHERE ts < ?')->execute([time() - 86400]);
    db()->prepare('INSERT INTO tentativi (ip, ts) VALUES (?, ?)')->execute([$_SERVER['REMOTE_ADDR'] ?? '', time()]);
}
function login(string $pw): bool {
    if (troppi_tentativi()) return false;
    if (!verifica_password($pw)) { registra_tentativo(); return false; }
    avvia_sessione();
    session_regenerate_id(true);
    $_SESSION['gestore'] = true;
    return true;
}
function logout(): void {
    avvia_sessione();
    $_SESSION = [];
    session_destroy();
}
