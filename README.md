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
