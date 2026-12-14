#!/usr/bin/env bash
# Anteprima statica per GitHub Pages: genera index.html, admin.html, modifica.html e data/calendario.json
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
mkdir -p "$DIR/data"
"$PHP" -r '
require $argv[1] . "/inc/app.php";
// Qualche fascia occupata di esempio nei prossimi sabati, per far vedere il calendario
$occ = [];
$d = new DateTime("next saturday");
foreach ([["mat", "pom"], ["pom"], ["mat", "pom", "sera"], ["sera"]] as $f) { $occ[$d->format("Y-m-d")] = $f; $d->modify("+7 days"); }
echo json_encode(["fasce" => fasce_pubbliche(impostazioni()["fasce"]), "occupati" => $occ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
' "$DIR" > "$DIR/data/calendario.json"

grep -q 'data-static' "$DIR/index.html"
grep -q 'data-static' "$DIR/admin.html"
grep -q 'editor.js' "$DIR/modifica.html"
! grep -q 'editor.js' "$DIR/index.html"
rm -rf "$DIR"/*.php "$DIR/inc" "$TMP_DB_DIR"
echo "Anteprima statica pronta in $DIR"
