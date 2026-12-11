# La giostra di Giocla — sito vetrina

Sito statico (HTML/CSS/JS, nessuna dipendenza) per la ludoteca La giostra di Giocla, Via Roberto Wenner 65, Salerno.

- `site/` — il sito pubblicato (GitHub Pages via `.github/workflows/pages.yml`)
- `docs/` — brand brief e design brief
- `design-system/` — design system (ui-ux-pro-max)
- `assets/logo/` — logo sorgente (mono e a colori)

Anteprima locale: `python -m http.server 5173 --directory site`

## Calendario prenotazioni (esempio)

- Sezione `#prenota` in home: il cliente sceglie giorno e fascia, compila i dati e invia la richiesta su WhatsApp (messaggio precompilato). Il sito non salva dati.
- Fasce e slot occupati: `site/data/slots.json` (dati di esempio).
- Pannello gestore demo: `site/admin.html` (non linkato, noindex). Le modifiche restano nel `localStorage` del browser; "Esporta slots.json" scarica il file da sostituire in `site/data/`.
- Per un backend vero (es. Supabase) basta sostituire `Store.load` / `Store.save` in `site/js/booking.js`.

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
