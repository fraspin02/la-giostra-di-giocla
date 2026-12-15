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
                if (trim((string)$b) === '') continue;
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
            $fasce = [];
            foreach (GIORNI as $g => $giorno) {
                $fasce[$g] = [];
                $usati = [];
                foreach ((array)($_POST['fascia'][$g] ?? []) as $r) {
                    $nome = testo((string)($r['nome'] ?? ''), 40);
                    $orario = testo((string)($r['orario'] ?? ''), 40);
                    if ($nome === '' && $orario === '') continue;
                    if ($nome === '' || $orario === '') { flash($giorno . ': inserisci nome e orario di ogni fascia.', false); torna('fasce'); }
                    $id = (string)($r['id'] ?? '');
                    if (!preg_match('/^[a-z0-9]{1,12}$/', $id) || isset($usati[$id])) $id = 'f' . bin2hex(random_bytes(4));
                    $usati[$id] = true;
                    $fasce[$g][] = ['id' => $id, 'nome' => $nome, 'orario' => $orario];
                }
                usort($fasce[$g], fn($a, $b) => strnatcmp($a['orario'], $b['orario']));
                if (count($fasce[$g]) > 8) { flash($giorno . ': al massimo 8 fasce.', false); torna('fasce'); }
            }
            salva_impostazione('fasce', $fasce);
            flash('Fasce orarie salvate.');
            torna('fasce');

        case 'pacchetto':
            $voci = fn($k) => array_values(array_filter(array_map(fn($r) => testo((string)$r), (array)($_POST[$k] ?? [])), fn($r) => $r !== ''));
            $c = $voci('compreso');
            $nc = $voci('non_compreso');
            if (!$c) { flash('Inserisci almeno una voce in "Il pacchetto comprende".', false); torna('pacchetto'); }
            salva_impostazione('compreso', $c);
            salva_impostazione('non_compreso', $nc);
            flash('Pacchetto salvato.');
            torna('pacchetto');

        case 'servizi':
            $out = [];
            foreach ((array)($_POST['nome'] ?? []) as $i => $nome) {
                $nome = testo((string)$nome, 60);
                if ($nome === '') continue;
                $ic = (string)($_POST['icona'][$i] ?? '');
                $out[] = ['nome' => $nome, 'icona' => isset(icone_servizi()[$ic]) ? $ic : 'magia'];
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

function bottone_togli(string $cosa): string {
    return '<button type="button" class="rep-del" data-rep-del aria-label="Togli ' . e($cosa) . '"><svg aria-hidden="true"><use href="#a-trash"/></svg></button>';
}
function riga_pacchetto($i, ?array $p, callable $fmt): void { ?>
                <li class="rep-row rep-row--prezzi">
                  <input type="number" name="bambini[<?= $i ?>]" min="1" max="500" inputmode="numeric" required value="<?= $p ? (int)$p['bambini'] : '' ?>" aria-label="Numero bambini">
                  <input type="text" name="feriale[<?= $i ?>]" inputmode="decimal" required value="<?= $p ? e($fmt($p['feriale'])) : '' ?>" aria-label="Prezzo lunedì-venerdì">
                  <input type="text" name="weekend[<?= $i ?>]" inputmode="decimal" required value="<?= $p ? e($fmt($p['weekend'])) : '' ?>" aria-label="Prezzo sabato-domenica">
                  <?= bottone_togli($p ? 'il pacchetto da ' . (int)$p['bambini'] . ' bambini' : 'il pacchetto') ?>
                </li>
<?php }
function riga_fascia(int $g, $i, ?array $f): void { $n = "fascia[$g][$i]"; ?>
                <li class="rep-row rep-row--fascia">
                  <input type="hidden" name="<?= $n ?>[id]" value="<?= e($f['id'] ?? '') ?>">
                  <input type="text" name="<?= $n ?>[nome]" required maxlength="40" value="<?= e($f['nome'] ?? '') ?>" aria-label="Nome della fascia" placeholder="Pomeriggio">
                  <input type="text" name="<?= $n ?>[orario]" required maxlength="40" value="<?= e($f['orario'] ?? '') ?>" aria-label="Orario" placeholder="16:00 – 19:00">
                  <?= bottone_togli($f ? $f['nome'] . ' ' . GIORNI[$g] : 'la fascia') ?>
                </li>
<?php }
function riga_voce(string $nome, $i, string $v): void { ?>
                <li class="rep-row rep-row--voce">
                  <input type="text" name="<?= $nome ?>[<?= $i ?>]" required maxlength="120" value="<?= e($v) ?>" aria-label="Voce">
                  <?= bottone_togli($v !== '' ? $v : 'la voce') ?>
                </li>
<?php }
function riga_servizio($i, ?array $s): void { $ic = $s['icona'] ?? 'magia'; $nomi = icone_servizi(); ?>
                <li class="rep-row rep-row--servizio">
                  <button type="button" class="rep-iconbtn" data-icon-pick aria-label="Cambia icona: <?= e($nomi[$ic][0] ?? '') ?>"><svg aria-hidden="true"><use href="#s-<?= e($ic) ?>"/></svg></button>
                  <input type="hidden" name="icona[<?= $i ?>]" value="<?= e($ic) ?>" data-icon-value>
                  <input type="text" name="nome[<?= $i ?>]" required maxlength="60" value="<?= e($s['nome'] ?? '') ?>" aria-label="Nome del servizio">
                  <?= bottone_togli($s ? $s['nome'] : 'il servizio') ?>
                </li>
<?php }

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
<?= $stato === 'dashboard' ? simboli_icone() : '' ?>
<svg width="0" height="0" style="position:absolute" aria-hidden="true" focusable="false">
  <defs>
    <symbol id="a-euro" viewBox="0 0 24 24"><path fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" d="M17.5 6.2A7 7 0 1 0 17.5 17.8M4 10h9.5M4 14h9.5"/></symbol>
    <symbol id="a-clock" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9" fill="none" stroke="currentColor" stroke-width="2.2"/><path fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" d="M12 7v5l3.5 2"/></symbol>
    <symbol id="a-gift" viewBox="0 0 24 24"><path fill="none" stroke="currentColor" stroke-width="2.1" stroke-linejoin="round" d="M4 11h16v9H4zM3 7h18v4H3zM12 7v13"/><path fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" d="M12 7C10 3 6.5 3.5 7 6c.3 1 2 1 5 1Zm0 0c2-4 5.5-3.5 5-1-.3 1-2 1-5 1Z"/></symbol>
    <symbol id="a-lock" viewBox="0 0 24 24"><rect x="4.5" y="10.5" width="15" height="10" rx="2.5" fill="none" stroke="currentColor" stroke-width="2.2"/><path fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" d="M8 10.5V8a4 4 0 0 1 8 0v2.5"/></symbol>
    <symbol id="a-download" viewBox="0 0 24 24"><path fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" d="M12 4v11m-4.5-4.5L12 15l4.5-4.5M5 19.5h14"/></symbol>
    <symbol id="a-out" viewBox="0 0 24 24"><path fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" d="M14 4h4a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2h-4M10 16l-4-4 4-4M6 12h10"/></symbol>
    <symbol id="a-plus" viewBox="0 0 24 24"><path fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" d="M12 5v14M5 12h14"/></symbol>
    <symbol id="a-trash" viewBox="0 0 24 24"><path fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" d="M4 7h16M10 11v6M14 11v6M6 7l1 12a2 2 0 0 0 2 2h6a2 2 0 0 0 2-2l1-12M9 7V4.5A1.5 1.5 0 0 1 10.5 3h3A1.5 1.5 0 0 1 15 4.5V7"/></symbol>
    <symbol id="a-pen" viewBox="0 0 24 24"><path fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" d="M4 20h4L19 9a2.8 2.8 0 0 0-4-4L4 16v4ZM13.5 6.5l4 4"/></symbol>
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
          <a href="<?= statica() ? 'modifica.html' : './?modifica' ?>"><svg aria-hidden="true"><use href="#a-pen"/></svg>Testi del sito</a>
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
        <h3 class="adm-up-title">Prossime feste</h3>
        <div class="b-card adm-card adm-upcoming" data-upcoming></div>
      </section>
      <section class="adm-panel" id="prezzi" data-title="Prezzi" aria-labelledby="t-prezzi">
        <h2 id="t-prezzi" class="adm-panel-title"><svg aria-hidden="true"><use href="#a-euro"/></svg>Prezzi</h2>
        <form method="post">
          <input type="hidden" name="csrf" value="<?= e(csrf()) ?>"><input type="hidden" name="azione" value="prezzi">
          <div class="b-card adm-card">
            <h3 class="adm-sub">Pacchetti festa</h3>
            <div class="rep" data-rep>
              <div class="rep-head rep-row--prezzi" aria-hidden="true"><span>Bambini</span><span>Lun–Ven (€)</span><span>Sab–Dom (€)</span><span></span></div>
              <ul class="rep-list" data-rep-list>
<?php foreach ($imp['pacchetti'] as $i => $p) riga_pacchetto($i, $p, $fmt); ?>
              </ul>
              <template data-rep-tpl><?php riga_pacchetto('__i__', null, $fmt); ?></template>
              <button type="button" class="rep-add" data-rep-add><svg aria-hidden="true"><use href="#a-plus"/></svg>Aggiungi pacchetto</button>
            </div>
          </div>
          <div class="b-card adm-card">
            <h3 class="adm-sub">Altri prezzi</h3>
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
          </div>
          <button class="btn btn--fuchsia adm-save" type="submit">Salva prezzi</button>
        </form>
      </section>
      <section class="adm-panel" id="fasce" data-title="Fasce orarie" aria-labelledby="t-fasce">
        <h2 id="t-fasce" class="adm-panel-title"><svg aria-hidden="true"><use href="#a-clock"/></svg>Fasce orarie</h2>
        <div class="b-card adm-card">
      <form method="post">
        <input type="hidden" name="csrf" value="<?= e(csrf()) ?>"><input type="hidden" name="azione" value="fasce">
<?php foreach (GIORNI as $g => $giorno): ?>
        <fieldset class="admin-fs adm-day">
          <legend><?= $giorno ?></legend>
          <div class="rep" data-rep>
            <ul class="rep-list" data-rep-list>
<?php foreach ($imp['fasce'][$g] as $i => $f) riga_fascia($g, $i, $f); ?>
            </ul>
            <template data-rep-tpl><?php riga_fascia($g, '__i__', null); ?></template>
            <button type="button" class="rep-add" data-rep-add><svg aria-hidden="true"><use href="#a-plus"/></svg>Aggiungi fascia</button>
          </div>
        </fieldset>
<?php endforeach; ?>
        <button class="btn btn--fuchsia adm-save" type="submit">Salva fasce</button>
      </form>
        </div>
      </section>
      <section class="adm-panel" id="pacchetto" data-title="Pacchetto festa" aria-labelledby="t-pacchetto">
        <h2 id="t-pacchetto" class="adm-panel-title"><svg aria-hidden="true"><use href="#a-gift"/></svg>Pacchetto festa</h2>
        <form method="post">
          <input type="hidden" name="csrf" value="<?= e(csrf()) ?>"><input type="hidden" name="azione" value="pacchetto">
          <div class="b-card adm-card">
            <h3 class="adm-sub">Il pacchetto comprende</h3>
            <div class="rep" data-rep>
              <ul class="rep-list" data-rep-list>
<?php foreach ($imp['compreso'] as $i => $v) riga_voce('compreso', $i, $v); ?>
              </ul>
              <template data-rep-tpl><?php riga_voce('compreso', '__i__', ''); ?></template>
              <button type="button" class="rep-add" data-rep-add><svg aria-hidden="true"><use href="#a-plus"/></svg>Aggiungi voce</button>
            </div>
          </div>
          <div class="b-card adm-card">
            <h3 class="adm-sub">Non compreso</h3>
            <div class="rep" data-rep>
              <ul class="rep-list" data-rep-list>
<?php foreach ($imp['non_compreso'] as $i => $v) riga_voce('non_compreso', $i, $v); ?>
              </ul>
              <template data-rep-tpl><?php riga_voce('non_compreso', '__i__', ''); ?></template>
              <button type="button" class="rep-add" data-rep-add><svg aria-hidden="true"><use href="#a-plus"/></svg>Aggiungi voce</button>
            </div>
          </div>
          <button class="btn btn--fuchsia adm-save" type="submit">Salva pacchetto</button>
        </form>
      </section>
      <section class="adm-panel" id="servizi" data-title="Servizi extra" aria-labelledby="t-servizi">
        <h2 id="t-servizi" class="adm-panel-title"><svg aria-hidden="true"><use href="#m-star"/></svg>Servizi extra</h2>
        <form method="post">
          <input type="hidden" name="csrf" value="<?= e(csrf()) ?>"><input type="hidden" name="azione" value="servizi">
          <div class="b-card adm-card">
            <div class="rep" data-rep>
              <ul class="rep-list" data-rep-list>
<?php foreach ($imp['servizi'] as $i => $sv) riga_servizio($i, $sv); ?>
              </ul>
              <template data-rep-tpl><?php riga_servizio('__i__', null); ?></template>
              <button type="button" class="rep-add" data-rep-add><svg aria-hidden="true"><use href="#a-plus"/></svg>Aggiungi servizio</button>
            </div>
          </div>
          <dialog class="adm-dialog icon-picker" data-icon-dialog aria-labelledby="ip-t">
            <h3 class="adm-dialog-title" id="ip-t">Scegli l'icona</h3>
            <ul class="icon-grid">
<?php foreach (icone_servizi() as $k => [$nome]): ?>
              <li><button type="button" data-icon="<?= $k ?>"><svg aria-hidden="true"><use href="#s-<?= $k ?>"/></svg><span><?= e($nome) ?></span></button></li>
<?php endforeach; ?>
            </ul>
            <div class="adm-dialog-actions"><button type="button" class="btn btn--ghost" data-icon-cancel>Annulla</button></div>
          </dialog>
          <button class="btn btn--fuchsia adm-save" type="submit">Salva servizi</button>
        </form>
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
<script>document.addEventListener('submit',function(e){if(e.target.method==='post')e.preventDefault()});</script>
<?php endif; ?>
<?php endif; ?>
</body>
</html>
