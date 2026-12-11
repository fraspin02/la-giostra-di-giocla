// Scarica le recensioni vere da Google (Places API) e/o Facebook (Graph API)
// e le salva in site/data/recensioni.json. Gira nella GitHub Action.
//
// Variabili (secrets GitHub), basta una delle due coppie:
//   GOOGLE_PLACES_KEY + GOOGLE_PLACE_ID
//   FB_PAGE_TOKEN     + FB_PAGE_ID
// Se nessuna fonte risponde, il file esistente resta com'è.
import { writeFile } from 'node:fs/promises';
import { fileURLToPath } from 'node:url';

const OUT = fileURLToPath(new URL('../site/data/recensioni.json', import.meta.url));
const MAX = 6;
const { GOOGLE_PLACES_KEY, GOOGLE_PLACE_ID, FB_PAGE_TOKEN, FB_PAGE_ID } = process.env;

const clean = (s) => String(s || '').replace(/\s+/g, ' ').trim();

async function google() {
  const r = await fetch(`https://places.googleapis.com/v1/places/${encodeURIComponent(GOOGLE_PLACE_ID)}?languageCode=it`, {
    headers: {
      'X-Goog-Api-Key': GOOGLE_PLACES_KEY,
      'X-Goog-FieldMask': 'rating,userRatingCount,googleMapsUri,reviews',
    },
  });
  if (!r.ok) throw new Error(`Google ${r.status}: ${await r.text()}`);
  const j = await r.json();
  return {
    summary: { rating: j.rating ?? null, count: j.userRatingCount ?? null, url: j.googleMapsUri ?? null },
    reviews: (j.reviews || []).map((v) => ({
      source: 'google',
      author: clean(v.authorAttribution?.displayName) || 'Cliente Google',
      rating: v.rating ?? null,
      text: clean(v.originalText?.text || v.text?.text),
      date: v.publishTime || null,
    })),
  };
}

async function facebook() {
  const base = 'https://graph.facebook.com/v21.0';
  const q = (o) => new URLSearchParams({ ...o, access_token: FB_PAGE_TOKEN });
  const [page, list] = await Promise.all([
    fetch(`${base}/${FB_PAGE_ID}?${q({ fields: 'link,overall_star_rating,rating_count' })}`),
    fetch(`${base}/${FB_PAGE_ID}/ratings?${q({ fields: 'created_time,recommendation_type,review_text,rating,reviewer{name}', limit: '25' })}`),
  ]);
  if (!list.ok) throw new Error(`Facebook ${list.status}: ${await list.text()}`);
  const p = page.ok ? await page.json() : {};
  const j = await list.json();
  return {
    summary: { rating: p.overall_star_rating ?? null, count: p.rating_count ?? null, url: p.link ?? null },
    reviews: (j.data || [])
      .filter((v) => v.recommendation_type !== 'negative')
      .map((v) => ({
        source: 'facebook',
        author: clean(v.reviewer?.name) || 'Cliente Facebook',
        rating: v.rating ?? null,
        text: clean(v.review_text),
        date: v.created_time || null,
      })),
  };
}

const sources = {};
let reviews = [];
for (const [name, ok, fn] of [
  ['google', GOOGLE_PLACES_KEY && GOOGLE_PLACE_ID, google],
  ['facebook', FB_PAGE_TOKEN && FB_PAGE_ID, facebook],
]) {
  if (!ok) continue;
  try {
    const r = await fn();
    sources[name] = r.summary;
    reviews = reviews.concat(r.reviews);
    console.log(`${name}: ${r.reviews.length} recensioni`);
  } catch (e) {
    console.error(e.message);
  }
}

if (!Object.keys(sources).length) {
  console.log('Nessuna fonte disponibile: recensioni.json invariato.');
  process.exit(0);
}

// Solo recensioni con testo, prima le più alte e le più recenti.
reviews = reviews
  .filter((v) => v.text && (v.rating == null || v.rating >= 4))
  .sort((a, b) => (b.rating ?? 5) - (a.rating ?? 5) || String(b.date).localeCompare(String(a.date)))
  .slice(0, MAX);

await writeFile(OUT, JSON.stringify({ updated: new Date().toISOString(), sources, reviews }, null, 2) + '\n');
console.log(`Salvate ${reviews.length} recensioni.`);
