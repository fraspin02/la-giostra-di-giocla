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
function calendario(): array {
    $imp = impostazioni();
    return ['fasce' => fasce_pubbliche($imp['fasce']), 'occupati' => (object)occupati()];
}

$azione = $_GET['a'] ?? '';

try {
    if ($azione === 'calendario' && $_SERVER['REQUEST_METHOD'] === 'GET') {
        rispondi(calendario());
    }

    if (!loggato()) rispondi(['errore' => 'Accesso richiesto'], 401);

    if ($azione === 'occupato' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!csrf_ok($_SERVER['HTTP_X_CSRF'] ?? null)) rispondi(['errore' => 'Sessione scaduta, ricarica la pagina'], 403);
        $in = json_decode(file_get_contents('php://input') ?: '', true) ?: [];
        $data = (string)($in['data'] ?? '');
        $fascia = (string)($in['fascia'] ?? '');
        $d = DateTime::createFromFormat('!Y-m-d', $data);
        $ids = array_column(array_merge(...array_values(impostazioni()['fasce'])), 'id');
        if (!$d || $d->format('Y-m-d') !== $data || !in_array($fascia, $ids, true)) rispondi(['errore' => 'Dati non validi'], 422);
        if (!empty($in['occupato'])) {
            db()->prepare('INSERT OR IGNORE INTO occupati (data, fascia) VALUES (?, ?)')->execute([$data, $fascia]);
        } else {
            db()->prepare('DELETE FROM occupati WHERE data = ? AND fascia = ?')->execute([$data, $fascia]);
        }
        rispondi(calendario());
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
