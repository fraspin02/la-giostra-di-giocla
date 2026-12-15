#!/usr/bin/env bash
# Anteprima statica per GitHub Pages: genera index.html, hero-b.html, admin.html, modifica.html e data/calendario.json
# dalla versione PHP (con i valori iniziali del database), poi toglie i file PHP.
# Uso: scripts/build-static.sh [cartella]   (default: site — la modifica sul posto)
set -euo pipefail
DIR="${1:-site}"
PHP="${PHP:-php}"
export GIOCLA_STATIC=1
TMP_DB_DIR="$DIR/private"

"$PHP" "$DIR/index.php" > "$DIR/index.html"
"$PHP" "$DIR/admin.php" > "$DIR/admin.html"
GIOCLA_EDIT=1 "$PHP" "$DIR/index.php" > "$DIR/modifica.html"
GIOCLA_HERO=foto "$PHP" "$DIR/index.php" > "$DIR/hero-b.html"
mkdir -p "$DIR/data"
"$PHP" -r '
require $argv[1] . "/inc/app.php";
// Qualche fascia occupata di esempio nei prossimi sabati, per far vedere il calendario
$d = new DateTime("next saturday");
// con nomi e numeri inventati, mostrati solo nell area gestore della anteprima
$nomi = [["Festa di Sofia", "333 123 4567"], ["Compleanno di Luca", "340 765 4321"], ["Famiglia Esposito", ""], ["Festa di Giulia", "329 111 2233"], ["Battesimo di Marco", "347 998 8776"], ["Festa di classe", "331 445 5667"], ["Compleanno di Emma", ""]];
$occ = []; $det = []; $n = 0;
foreach ([["mat", "pom"], ["pom"], ["mat", "pom", "sera"], ["sera"]] as $f) {
    $k = $d->format("Y-m-d"); $occ[$k] = $f;
    foreach ($f as $id) { [$nome, $tel] = $nomi[$n++ % count($nomi)]; $det[$k][$id] = ["nome" => $nome, "telefono" => $tel]; }
    $d->modify("+7 days");
}
echo json_encode(["fasce" => fasce_pubbliche(impostazioni()["fasce"]), "occupati" => $occ, "dettagli" => $det], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
' "$DIR" > "$DIR/data/calendario.json"

grep -q 'data-static' "$DIR/index.html"
grep -q 'data-static' "$DIR/admin.html"
grep -q 'editor.js' "$DIR/modifica.html"
grep -q 'header-on-dark' "$DIR/hero-b.html"
! grep -q 'header-on-dark' "$DIR/index.html"
! grep -q 'editor.js' "$DIR/index.html"
rm -rf "$DIR"/*.php "$DIR/inc" "$TMP_DB_DIR"
echo "Anteprima statica pronta in $DIR"
