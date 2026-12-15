<?php
/* API del calendario: lettura pubblica, modifiche solo per il gestore loggato. */
declare(strict_types=1);
require __DIR__ . '/inc/app.php';

header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

function rispondi($dati, int $codice = 200): never {
    http_response_code($codice);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($dati, JSON_UNESCAPED_UNICODE);
    exit;
}
function calendario(bool $dettagli = false): array {
    $imp = impostazioni();
    $out = ['fasce' => fasce_pubbliche($imp['fasce']), 'occupati' => (object)occupati()];
    // Nome e telefono dei clienti: mai nella risposta pubblica, solo al gestore loggato
    if ($dettagli && loggato()) $out['dettagli'] = (object)dettagli_occupati();
    return $out;
}

$azione = $_GET['a'] ?? '';

try {
    if ($azione === 'calendario' && $_SERVER['REQUEST_METHOD'] === 'GET') {
        rispondi(calendario(isset($_GET['dettagli'])));
    }

    if (!loggato()) rispondi(['errore' => 'Accesso richiesto'], 401);

    if ($azione === 'occupato' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!csrf_ok($_SERVER['HTTP_X_CSRF'] ?? null)) rispondi(['errore' => 'Sessione scaduta, ricarica la pagina'], 403);
        $in = json_decode(file_get_contents('php://input') ?: '', true) ?: [];
        $data = (string)($in['data'] ?? '');
        $fascia = (string)($in['fascia'] ?? '');
        $d = DateTime::createFromFormat('!Y-m-d', $data);
        $ids = $d ? array_column(impostazioni()['fasce'][(int)$d->format('N')], 'id') : [];
        if (!$d || $d->format('Y-m-d') !== $data || !in_array($fascia, $ids, true)) rispondi(['errore' => 'Dati non validi'], 422);
        if (!empty($in['occupato'])) {
            $pulisci = fn($v, $max) => mb_substr(trim(preg_replace('/\s+/u', ' ', is_string($v) ? $v : '')), 0, $max);
            $nome = $pulisci($in['nome'] ?? '', 80);
            $tel = $pulisci($in['telefono'] ?? '', 30);
            if ($tel !== '' && !preg_match('/^[0-9 +().\/-]{3,30}$/', $tel)) rispondi(['errore' => 'Numero di telefono non valido'], 422);
            db()->prepare('INSERT INTO occupati (data, fascia, nome, telefono) VALUES (?, ?, ?, ?)
                           ON CONFLICT(data, fascia) DO UPDATE SET nome = excluded.nome, telefono = excluded.telefono')
                ->execute([$data, $fascia, $nome, $tel]);
        } else {
            db()->prepare('DELETE FROM occupati WHERE data = ? AND fascia = ?')->execute([$data, $fascia]);
        }
        rispondi(calendario(true));
    }

    if ($azione === 'testi' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!csrf_ok($_SERVER['HTTP_X_CSRF'] ?? null)) rispondi(['errore' => 'Sessione scaduta, ricarica la pagina'], 403);
        $in = json_decode(file_get_contents('php://input') ?: '', true);
        if (!is_array($in)) rispondi(['errore' => 'Dati non validi'], 422);
        $def = testi_default();
        $salvati = testi_salvati();
        $out = [];
        foreach ($in as $k => $v) {
            if (!is_string($k) || !isset($def[$k]) || !is_string($v)) continue;
            $v = trim(preg_replace('/\s+/u', ' ', $v));
            $v = function_exists('mb_substr') ? mb_substr($v, 0, 600) : substr($v, 0, 600);
            if ($v === '' || $v === $def[$k]) unset($salvati[$k]); else $salvati[$k] = $v;
            $out[$k] = $v !== '' ? $v : $def[$k];
        }
        salva_impostazione('testi', (object)$salvati);
        rispondi(['testi' => $out]);
    }

    if ($azione === 'backup' && $_SERVER['REQUEST_METHOD'] === 'GET') {
        $tmp = tempnam(sys_get_temp_dir(), 'giocla');
        unlink($tmp);
        db()->exec('VACUUM INTO ' . db()->quote($tmp));
        header('Content-Type: application/vnd.sqlite3');
        header('Content-Disposition: attachment; filename="giocla-backup-' . date('Y-m-d') . '.sqlite"');
        header('Content-Length: ' . filesize($tmp));
        readfile($tmp);
        unlink($tmp);
        exit;
    }

    rispondi(['errore' => 'Azione non valida'], 400);
} catch (Throwable $ex) {
    error_log('[giocla api] ' . $ex->getMessage());
    rispondi(['errore' => 'Errore del server'], 500);
}
