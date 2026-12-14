# La giostra di Giocla — sito vetrina

Sito PHP + SQLite (nessuna libreria esterna) per la ludoteca La giostra di Giocla, Via Roberto Wenner 65, Salerno. Pensato per un hosting condiviso con Apache e PHP 8.

- `site/` — il sito da caricare nella cartella pubblica dell'hosting
- `docs/` — brand brief e design brief
- `design-system/` — design system (ui-ux-pro-max)
- `assets/logo/` — logo sorgente (mono e a colori)

Anteprima locale (PHP 8 con `pdo_sqlite`):

```
php -d extension=pdo_sqlite -S localhost:5173 -t site site/router.php
```

## Backend

- `site/index.php` — la home: prezzi, pacchetto, servizi e dati per Google vengono dal database.
- `site/admin.php` — area gestore (noindex, non linkata). Al primo accesso chiede di creare la password. Gestisce calendario, prezzi dei pacchetti, bambino extra, gioco libero, fasce orarie, voci del pacchetto, servizi extra, cambio password e backup.
- `site/api.php` — calendario (lettura pubblica) e modifiche del gestore (sessione + token CSRF).
- `site/inc/` — codice condiviso; `site/private/giocla.sqlite` — database, creato da solo al primo avvio con i valori iniziali. Entrambe le cartelle sono bloccate da `.htaccess` (in locale da `router.php`).
- Login: massimo 5 tentativi sbagliati ogni 15 minuti per indirizzo IP.
- Il cliente sceglie giorno e fascia e invia la richiesta su WhatsApp: il sito non salva i dati dei clienti.

### Anteprima su GitHub Pages

GitHub Pages non esegue PHP: il workflow `pages.yml` lancia `scripts/build-static.sh`, che genera `index.html`, `admin.html` (area gestore senza login, i moduli non salvano) e `data/calendario.json` con i valori iniziali e qualche fascia occupata di esempio, poi toglie i file PHP. Le modifiche al calendario fatte nell'anteprima restano solo nel browser di chi la usa.

### Rilascio su hosting condiviso

1. Carica il contenuto di `site/` nella cartella pubblica (su OVH: `www/`), con FTP o file manager.
2. Verifica che la cartella `private/` sia scrivibile da PHP e che `https://…/private/giocla.sqlite` risponda 403.
3. Apri subito `https://…/admin.php` e crea la password del gestore.
4. Attiva l'HTTPS (Let's Encrypt) dal pannello dell'hosting.

## Instagram (ultimi post/reel)

La GitHub Action `pages.yml` gira a ogni push e ogni giorno alle 05:00 UTC: se esiste il secret `IG_TOKEN`, `scripts/fetch-instagram.mjs` scarica gli ultimi 8 post, salva le copertine in `site/instagram/` e scrive `site/data/instagram.json`. Senza token la sezione mostra solo il pulsante "Seguici su Instagram".

1. L'account @lagiostradigiocla deve essere **Business** o **Creator**.
2. Su developers.facebook.com: crea un'app, aggiungi il prodotto "Instagram" → "API setup with Instagram login", collega l'account e genera il token di accesso (long-lived).
3. Su GitHub: Settings → Secrets and variables → Actions → New secret `IG_TOKEN`.
4. Actions → "Deploy su GitHub Pages" → Run workflow.

## Recensioni (Google e/o Facebook)

La sezione "Cosa dicono le famiglie" (non è nel menu) si vede solo quando `site/data/recensioni.json`
contiene recensioni vere. Ogni giorno la GitHub Action le scarica con `scripts/fetch-reviews.mjs`.
Mostra fino a 6 recensioni con testo e almeno 4 stelle (su Facebook: solo "consigliato").

### Fonte statica (a mano)

Le recensioni si possono anche scrivere a mano in `site/data/recensioni-statiche.json`,
copiandole da Google, Facebook o altrove (solo recensioni vere, con il consenso a pubblicarle):

```json
{
  "voti": [
    { "fonte": "Google", "media": 4.8, "totale": 127, "link": "https://maps.app.goo.gl/..." }
  ],
  "recensioni": [
    { "autore": "Nome come appare su Google", "stelle": 5, "testo": "Testo della recensione", "fonte": "Google", "data": "2026-10" }
  ]
}
```

- `voti` è facoltativo: è il riquadro con la media in alto (la media usa il punto: `4.8`).
- `stelle` da 1 a 5 (si può omettere); `data` nel formato `AAAA-MM` o `AAAA-MM-GG`.
- Le recensioni statiche compaiono prima di quelle automatiche; in tutto se ne vedono al massimo 6.

### Fonti automatiche

Basta configurare una delle due fonti come secret del repository (Settings → Secrets and variables → Actions):

**Google**
1. Su Google Cloud crea un progetto, attiva "Places API (New)" e crea una chiave API
   (serve un account di fatturazione; l'uso del sito rientra nel credito gratuito mensile).
2. Trova il Place ID della scheda con il "Place ID Finder" di Google.
3. Secret: `GOOGLE_PLACES_KEY` e `GOOGLE_PLACE_ID`.
   Google restituisce al massimo 5 recensioni, scelte da Google.

**Facebook**
1. Serve un amministratore della Pagina Facebook e un'app Meta con il permesso `pages_read_user_content`.
2. Genera un token di accesso della Pagina a lunga durata e copia l'ID della Pagina.
3. Secret: `FB_PAGE_TOKEN` e `FB_PAGE_ID`.

Poi rilancia il workflow "Deploy su GitHub Pages" (Actions → Run workflow).
