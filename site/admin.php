<?php
/* Area gestore: calendario, prezzi, fasce orarie, pacchetto, servizi, password, backup. */
declare(strict_types=1);
require __DIR__ . '/inc/app.php';

if (statica()) $_SERVER['REQUEST_METHOD'] = 'GET';
header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('X-Robots-Tag: noindex, nofollow');
header('Cache-Control: no-store');
avvia_sessione();

function flash(string $msg, bool $ok = true): void { $_SESSION['flash'] = [$msg, $ok]; }
function torna(string $ancora = ''): never { header('Location: admin.php' . ($ancora ? '#' . $ancora : ''), true, 303); exit; }
function numero($v): ?float {
    $v = str_replace([' ', '€'], '', (string)$v);
    if (str_contains($v, ',')) $v = str_replace(['.', ','], ['', '.'], $v);
    return is_numeric($v) && (float)$v >= 0 ? round((float)$v, 2) : null;
}
function righe(string $testo): array {
    return array_values(array_filter(array_map('trim', preg_split('/\R/', $testo)), fn($r) => $r !== ''));
}
function testo(string $v, int $max = 120): string {
    $v = trim(preg_replace('/\s+/u', ' ', $v));
    return function_exists('mb_substr') ? mb_substr($v, 0, $max) : substr($v, 0, $max);
}

/* ---- Azioni ---- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $a = $_POST['azione'] ?? '';
    if (!csrf_ok($_POST['csrf'] ?? null)) { flash('Sessione scaduta: riprova.', false); torna(); }

    if ($a === 'setup' && !password_impostata()) {
        $pw = (string)($_POST['password'] ?? '');
        if (strlen($pw) < 8) { flash('La password deve avere almeno 8 caratteri.', false); torna(); }
        if ($pw !== ($_POST['conferma'] ?? '')) { flash('Le due password non coincidono.', false); torna(); }
        imposta_password($pw);
        login($pw);
        flash('Password creata.');
        torna();
    }
    if ($a === 'login') {
        if (troppi_tentativi()) { flash('Troppi tentativi. Riprova tra 15 minuti.', false); torna(); }
        if (!login((string)($_POST['password'] ?? ''))) { flash('Password errata.', false); torna(); }
        torna();
    }
    if (!loggato()) torna();

    switch ($a) {
        case 'logout':
            logout();
            header('Location: admin.php', true, 303);
            exit;

        case 'prezzi':
            $righe = [];
            foreach ((array)($_POST['bambini'] ?? []) as $i => $b) {
                if (trim((string)$b) === '' || !empty($_POST['togli'][$i])) continue;
                $n = filter_var($b, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 500]]);
                $f = numero($_POST['feriale'][$i] ?? '');
                $w = numero($_POST['weekend'][$i] ?? '');
                if ($n === false || $f === null || $w === null) { flash('Controlla la riga con ' . e($b) . ' bambini: servono numeri validi.', false); torna('prezzi'); }
                if (isset($righe[$n])) { flash('Ci sono due pacchetti da ' . $n . ' bambini.', false); torna('prezzi'); }
                $righe[$n] = ['bambini' => $n, 'feriale' => $f, 'weekend' => $w];
            }
            if (!$righe) { flash('Serve almeno un pacchetto.', false); torna('prezzi'); }
            ksort($righe);
            $extra = numero($_POST['extra_bambino'] ?? '');
            $gioco = numero($_POST['gioco_libero'] ?? '');
            if ($extra === null || $gioco === null) { flash('Controlla i prezzi di bambino extra e gioco libero.', false); torna('prezzi'); }
            salva_impostazione('pacchetti', array_values($righe));
            salva_impostazione('extra_bambino', $extra);
            salva_impostazione('gioco_libero', $gioco);
            flash('Prezzi salvati.');
            torna('prezzi');

        case 'fasce':
            $fasce = impostazioni()['fasce'];
            foreach ($fasce as $gruppo => &$lista) {
                foreach ($lista as &$f) {
                    $v = testo((string)($_POST['orario'][$gruppo][$f['id']] ?? $f['orario']), 40);
                    if ($v === '') { flash('Inserisci l\'orario di ogni fascia.', false); torna('fasce'); }
                    $f['orario'] = $v;
                }
            }
            unset($lista, $f);
            salva_impostazione('fasce', $fasce);
            flash('Fasce orarie salvate.');
            torna('fasce');

        case 'pacchetto':
            $c = array_map(fn($r) => testo($r), righe((string)($_POST['compreso'] ?? '')));
            $nc = array_map(fn($r) => testo($r), righe((string)($_POST['non_compreso'] ?? '')));
            if (!$c) { flash('Inserisci almeno una voce in "Il pacchetto comprende".', false); torna('pacchetto'); }
            salva_impostazione('compreso', $c);
            salva_impostazione('non_compreso', $nc);
            flash('Pacchetto salvato.');
            torna('pacchetto');

        case 'servizi':
            $out = [];
            foreach ((array)($_POST['nome'] ?? []) as $i => $nome) {
                $nome = testo((string)$nome, 60);
                if ($nome === '' || !empty($_POST['togli'][$i])) continue;
                $ic = (string)($_POST['icona'][$i] ?? '');
                $out[] = ['nome' => $nome, 'icona' => isset(ICONE_SERVIZI[$ic]) ? $ic : 'magia'];
            }
            salva_impostazione('servizi', $out);
            flash('Servizi salvati.');
            torna('servizi');

        case 'password':
            $nuova = (string)($_POST['nuova'] ?? '');
            if (!verifica_password((string)($_POST['attuale'] ?? ''))) { flash('La password attuale non è corretta.', false); torna('password'); }
            if (strlen($nuova) < 8) { flash('La nuova password deve avere almeno 8 caratteri.', false); torna('password'); }
            if ($nuova !== ($_POST['conferma'] ?? '')) { flash('Le due password non coincidono.', false); torna('password'); }
            imposta_password($nuova);
            session_regenerate_id(true);
            flash('Password cambiata.');
            torna('password');
    }
    torna();
}

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);
$stato = statica() ? 'dashboard' : (!password_impostata() ? 'setup' : (loggato() ? 'dashboard' : 'login'));
$imp = $stato === 'dashboard' ? impostazioni() : null;
$fmt = fn($n) => number_format((float)$n, floor((float)$n) == (float)$n ? 0 : 2, ',', '');
?>
<!doctype html>
<html lang="it">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Area gestore | La giostra di Giocla</title>
<meta name="robots" content="noindex, nofollow">
<meta name="csrf" content="<?= e(csrf()) ?>">
<link rel="icon" href="favicon.ico" sizes="32x32">
<link rel="preload" href="fonts/fredoka.woff2" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="<?= asset('css/style.css') ?>">
<link rel="stylesheet" href="<?= asset('css/admin.css') ?>">
</head>
<body class="admin <?= $stato === 'dashboard' ? 'adm-body' : 'adm-login-body' ?>">
<?php include __DIR__ . '/inc/sprite.php'; ?>
<svg width="0" height="0" style="position:absolute" aria-hidden="true" focusable="false">
  <defs>
    <symbol id="a-euro" viewBox="0 0 24 24"><path fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" d="M17.5 6.2A7 7 0 1 0 17.5 17.8M4 10h9.5M4 14h9.5"/></symbol>
    <symbol id="a-clock" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9" fill="none" stroke="currentColor" stroke-width="2.2"/><path fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" d="M12 7v5l3.5 2"/></symbol>
    <symbol id="a-gift" viewBox="0 0 24 24"><path fill="none" stroke="currentColor" stroke-width="2.1" stroke-linejoin="round" d="M4 11h16v9H4zM3 7h18v4H3zM12 7v13"/><path fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" d="M12 7C10 3 6.5 3.5 7 6c.3 1 2 1 5 1Zm0 0c2-4 5.5-3.5 5-1-.3 1-2 1-5 1Z"/></symbol>
    <symbol id="a-lock" viewBox="0 0 24 24"><rect x="4.5" y="10.5" width="15" height="10" rx="2.5" fill="none" stroke="currentColor" stroke-width="2.2"/><path fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" d="M8 10.5V8a4 4 0 0 1 8 0v2.5"/></symbol>
    <symbol id="a-download" viewBox="0 0 24 24"><path fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" d="M12 4v11m-4.5-4.5L12 15l4.5-4.5M5 19.5h14"/></symbol>
    <symbol id="a-out" viewBox="0 0 24 24"><path fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" d="M14 4h4a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2h-4M10 16l-4-4 4-4M6 12h10"/></symbol>
    <symbol id="a-ext" viewBox="0 0 24 24"><path fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" d="M14 4h6v6M20 4l-9 9M18 14v4a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4"/></symbol>
  </defs>
</svg>

<?php if ($stato !== 'dashboard'): ?>
<main class="adm-login-wrap">
    <div class="b-card admin-login">
      <img class="adm-login-logo" src="img/logo-giocla-320.webp" width="1451" height="1493" alt="La giostra di Giocla">
<?php if ($flash): ?>
      <p class="admin-flash<?= $flash[1] ? '' : ' is-error' ?>" role="<?= $flash[1] ? 'status' : 'alert' ?>"><?= e($flash[0]) ?></p>
<?php endif; ?>
      <h1><?= $stato === 'setup' ? 'Crea la password del gestore' : 'Area gestore' ?></h1>
      <form method="post">
        <input type="hidden" name="csrf" value="<?= e(csrf()) ?>">
        <input type="hidden" name="azione" value="<?= $stato ?>">
        <div class="field">
          <label for="pw">Password</label>
          <input type="password" id="pw" name="password" required <?= $stato === 'setup' ? 'minlength="8" autocomplete="new-password"' : 'autocomplete="current-password"' ?> autofocus>
        </div>
<?php if ($stato === 'setup'): ?>
        <div class="field">
          <label for="pw2">Ripeti la password</label>
          <input type="password" id="pw2" name="conferma" required minlength="8" autocomplete="new-password">
        </div>
<?php endif; ?>
        <button class="btn btn--fuchsia" type="submit"><?= $stato === 'setup' ? 'Crea password' : 'Entra' ?></button>
      </form>
    </div>
</main>
<?php else: ?>
<div class="adm">
  <header class="adm-top">
    <button class="adm-burger" type="button" aria-expanded="false" aria-controls="adm-menu" data-adm-toggle>
      <svg aria-hidden="true"><use href="#i-menu"/></svg><span class="visually-hidden">Apri il menu</span>
    </button>
    <p class="adm-top-title" data-adm-title>Area gestore</p>
    <img class="adm-top-logo" src="img/logo-giocla-320.webp" width="1451" height="1493" alt="">
  </header>

  <aside class="adm-side" id="adm-menu" aria-label="Menu area gestore">
    <div class="adm-side-head">
      <img src="img/logo-giocla-320.webp" width="1451" height="1493" alt="La giostra di Giocla">
      <button class="adm-close" type="button" data-adm-close><svg aria-hidden="true"><use href="#i-close"/></svg><span class="visually-hidden">Chiudi il menu</span></button>
    </div>
    <nav class="adm-nav" aria-label="Sezioni">
          <a href="#calendario" data-adm-link><svg aria-hidden="true"><use href="#m-cal"/></svg>Calendario</a>
          <a href="#prezzi" data-adm-link><svg aria-hidden="true"><use href="#a-euro"/></svg>Prezzi</a>
          <a href="#fasce" data-adm-link><svg aria-hidden="true"><use href="#a-clock"/></svg>Fasce orarie</a>
          <a href="#pacchetto" data-adm-link><svg aria-hidden="true"><use href="#a-gift"/></svg>Pacchetto</a>
          <a href="#servizi" data-adm-link><svg aria-hidden="true"><use href="#m-star"/></svg>Servizi extra</a>
          <a href="#password" data-adm-link><svg aria-hidden="true"><use href="#a-lock"/></svg>Password</a>
<?php if (!statica()): ?>
          <a href="#backup" data-adm-link><svg aria-hidden="true"><use href="#a-download"/></svg>Backup</a>
<?php endif; ?>
    </nav>
    <div class="adm-side-foot">
      <a href="./" target="_blank" rel="noopener"><svg aria-hidden="true"><use href="#a-ext"/></svg>Vai al sito</a>
<?php if (!statica()): ?>
      <form method="post">
        <input type="hidden" name="csrf" value="<?= e(csrf()) ?>"><input type="hidden" name="azione" value="logout">
        <button type="submit"><svg aria-hidden="true"><use href="#a-out"/></svg>Esci</button>
      </form>
<?php endif; ?>
    </div>
  </aside>
  <div class="adm-overlay" data-adm-overlay hidden></div>

  <main class="adm-main">
    <h1 class="visually-hidden">Area gestore</h1>
<?php if ($flash): ?>
    <p class="admin-flash<?= $flash[1] ? '' : ' is-error' ?>" role="<?= $flash[1] ? 'status' : 'alert' ?>"><?= e($flash[0]) ?></p>
<?php endif; ?>
<?php if (statica()): ?>
    <p class="admin-note">Anteprima: le modifiche non vengono salvate.</p>
<?php endif; ?>
      <section class="adm-panel" id="calendario" data-title="Calendario feste" aria-labelledby="t-calendario">
        <h2 id="t-calendario" class="adm-panel-title"><svg aria-hidden="true"><use href="#m-cal"/></svg>Calendario feste</h2>
        <div class="b-card adm-card">
      <div data-booking data-mode="admin"<?= statica() ? ' data-static' : '' ?>>
        <div class="cal" data-cal></div>
        <ul class="cal-legend" aria-label="Legenda">
          <li><i class="lg-free"></i>Libero</li>
          <li><i class="lg-part"></i>Alcune fasce occupate</li>
          <li><i class="lg-full"></i>Occupato</li>
          <li><i class="lg-sel"></i>Selezionato</li>
        </ul>
        <div class="slots" data-slots aria-live="polite"></div>
      </div>
        </div>
      </section>
      <section class="adm-panel" id="prezzi" data-title="Prezzi" aria-labelledby="t-prezzi">
        <h2 id="t-prezzi" class="adm-panel-title"><svg aria-hidden="true"><use href="#a-euro"/></svg>Prezzi</h2>
        <div class="b-card adm-card">
      <form method="post">
        <input type="hidden" name="csrf" value="<?= e(csrf()) ?>"><input type="hidden" name="azione" value="prezzi">
        <table class="admin-table">
          <caption>Pacchetti festa</caption>
          <thead><tr><th scope="col">Bambini</th><th scope="col">Lun–Ven (€)</th><th scope="col">Sab–Dom (€)</th><th scope="col">Togli</th></tr></thead>
          <tbody>
<?php foreach (array_merge($imp['pacchetti'], [null, null]) as $i => $p): ?>
            <tr>
              <td><input type="number" name="bambini[<?= $i ?>]" min="1" max="500" inputmode="numeric" value="<?= $p ? (int)$p['bambini'] : '' ?>" aria-label="Numero bambini, riga <?= $i + 1 ?>"></td>
              <td><input type="text" name="feriale[<?= $i ?>]" inputmode="decimal" value="<?= $p ? e($fmt($p['feriale'])) : '' ?>" aria-label="Prezzo lunedì-venerdì, riga <?= $i + 1 ?>"></td>
              <td><input type="text" name="weekend[<?= $i ?>]" inputmode="decimal" value="<?= $p ? e($fmt($p['weekend'])) : '' ?>" aria-label="Prezzo sabato-domenica, riga <?= $i + 1 ?>"></td>
              <td><?php if ($p): ?><input type="checkbox" name="togli[<?= $i ?>]" value="1" aria-label="Togli il pacchetto da <?= (int)$p['bambini'] ?> bambini"><?php endif; ?></td>
            </tr>
<?php endforeach; ?>
          </tbody>
        </table>
        <div class="field-row">
          <div class="field">
            <label for="p-extra">Bambino extra (€)</label>
            <input type="text" id="p-extra" name="extra_bambino" inputmode="decimal" required value="<?= e($fmt($imp['extra_bambino'])) ?>">
          </div>
          <div class="field">
            <label for="p-gioco">Gioco libero, 1 ora (€)</label>
            <input type="text" id="p-gioco" name="gioco_libero" inputmode="decimal" required value="<?= e($fmt($imp['gioco_libero'])) ?>">
          </div>
        </div>
        <button class="btn btn--fuchsia" type="submit">Salva prezzi</button>
      </form>
        </div>
      </section>
      <section class="adm-panel" id="fasce" data-title="Fasce orarie" aria-labelledby="t-fasce">
        <h2 id="t-fasce" class="adm-panel-title"><svg aria-hidden="true"><use href="#a-clock"/></svg>Fasce orarie</h2>
        <div class="b-card adm-card">
      <form method="post">
        <input type="hidden" name="csrf" value="<?= e(csrf()) ?>"><input type="hidden" name="azione" value="fasce">
<?php foreach (['feriali' => 'Lunedì–Venerdì', 'weekend' => 'Sabato–Domenica'] as $g => $titolo): ?>
        <fieldset class="admin-fs">
          <legend><?= $titolo ?></legend>
<?php foreach ($imp['fasce'][$g] as $f): ?>
          <div class="field admin-inline">
            <label for="o-<?= $g ?>-<?= e($f['id']) ?>"><?= e($f['nome']) ?></label>
            <input type="text" id="o-<?= $g ?>-<?= e($f['id']) ?>" name="orario[<?= $g ?>][<?= e($f['id']) ?>]" value="<?= e($f['orario']) ?>" required maxlength="40">
          </div>
<?php endforeach; ?>
        </fieldset>
<?php endforeach; ?>
        <button class="btn btn--fuchsia" type="submit">Salva fasce</button>
      </form>
        </div>
      </section>
      <section class="adm-panel" id="pacchetto" data-title="Pacchetto festa" aria-labelledby="t-pacchetto">
        <h2 id="t-pacchetto" class="adm-panel-title"><svg aria-hidden="true"><use href="#a-gift"/></svg>Pacchetto festa</h2>
        <div class="b-card adm-card">
      <form method="post">
        <input type="hidden" name="csrf" value="<?= e(csrf()) ?>"><input type="hidden" name="azione" value="pacchetto">
        <div class="field">
          <label for="t-comp">Il pacchetto comprende (una voce per riga)</label>
          <textarea id="t-comp" name="compreso" rows="7"><?= e(implode("\n", $imp['compreso'])) ?></textarea>
        </div>
        <div class="field">
          <label for="t-noncomp">Non compreso (una voce per riga)</label>
          <textarea id="t-noncomp" name="non_compreso" rows="4"><?= e(implode("\n", $imp['non_compreso'])) ?></textarea>
        </div>
        <button class="btn btn--fuchsia" type="submit">Salva pacchetto</button>
      </form>
        </div>
      </section>
      <section class="adm-panel" id="servizi" data-title="Servizi extra" aria-labelledby="t-servizi">
        <h2 id="t-servizi" class="adm-panel-title"><svg aria-hidden="true"><use href="#m-star"/></svg>Servizi extra</h2>
        <div class="b-card adm-card">
      <form method="post">
        <input type="hidden" name="csrf" value="<?= e(csrf()) ?>"><input type="hidden" name="azione" value="servizi">
        <ul class="admin-servizi">
<?php foreach (array_merge($imp['servizi'], [null, null]) as $i => $s): ?>
          <li>
            <svg aria-hidden="true"><use href="#s-<?= e($s['icona'] ?? 'magia') ?>"/></svg>
            <input type="text" name="nome[<?= $i ?>]" value="<?= e($s['nome'] ?? '') ?>" maxlength="60" aria-label="Nome servizio <?= $i + 1 ?>">
            <select name="icona[<?= $i ?>]" aria-label="Icona servizio <?= $i + 1 ?>">
<?php foreach (ICONE_SERVIZI as $k => $nome): ?>
              <option value="<?= $k ?>"<?= ($s['icona'] ?? 'magia') === $k ? ' selected' : '' ?>><?= e($nome) ?></option>
<?php endforeach; ?>
            </select>
<?php if ($s): ?>
            <label class="admin-togli"><input type="checkbox" name="togli[<?= $i ?>]" value="1" aria-label="Togli <?= e($s['nome']) ?>"><span aria-hidden="true">Togli</span></label>
<?php endif; ?>
          </li>
<?php endforeach; ?>
        </ul>
        <button class="btn btn--fuchsia" type="submit">Salva servizi</button>
      </form>
        </div>
      </section>
      <section class="adm-panel" id="password" data-title="Cambia password" aria-labelledby="t-password">
        <h2 id="t-password" class="adm-panel-title"><svg aria-hidden="true"><use href="#a-lock"/></svg>Cambia password</h2>
        <div class="b-card adm-card">
      <form method="post">
        <input type="hidden" name="csrf" value="<?= e(csrf()) ?>"><input type="hidden" name="azione" value="password">
        <div class="field">
          <label for="pw-a">Password attuale</label>
          <input type="password" id="pw-a" name="attuale" required autocomplete="current-password">
        </div>
        <div class="field-row">
          <div class="field">
            <label for="pw-n">Nuova password</label>
            <input type="password" id="pw-n" name="nuova" required minlength="8" autocomplete="new-password">
          </div>
          <div class="field">
            <label for="pw-c">Ripeti la nuova password</label>
            <input type="password" id="pw-c" name="conferma" required minlength="8" autocomplete="new-password">
          </div>
        </div>
        <button class="btn btn--fuchsia" type="submit">Cambia password</button>
      </form>
        </div>
      </section>
<?php if (!statica()): ?>
      <section class="adm-panel" id="backup" data-title="Backup" aria-labelledby="t-backup">
        <h2 id="t-backup" class="adm-panel-title"><svg aria-hidden="true"><use href="#a-download"/></svg>Backup</h2>
        <div class="b-card adm-card">
      <a class="btn btn--ghost" href="api.php?a=backup">Scarica il backup dei dati</a>
        </div>
      </section>
<?php endif; ?>
  </main>
</div>
<script src="<?= asset('js/booking.js') ?>" defer></script>
<script src="<?= asset('js/admin.js') ?>" defer></script>
<?php if (statica()): ?>
<script>document.addEventListener('submit',function(e){e.preventDefault()});</script>
<?php endif; ?>
<?php endif; ?>
</body>
</html>
