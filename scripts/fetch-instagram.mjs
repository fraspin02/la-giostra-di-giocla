// Scarica gli ultimi post/reel Instagram e salva copertine WebP + data/instagram.json nel sito.
// Richiede IG_TOKEN: token "Instagram API with Instagram Login" (account Business o Creator).
// Uso: IG_TOKEN=... node scripts/fetch-instagram.mjs
import { mkdir, writeFile, rm } from 'node:fs/promises';
import { fileURLToPath } from 'node:url';
import sharp from 'sharp';

const TOKEN = process.env.IG_TOKEN;
const LIMIT = 8;
const SITE = new URL('../site/', import.meta.url);
const OUT_DIR = new URL('instagram/', SITE);
const API = 'https://graph.instagram.com';

if (!TOKEN) { console.log('IG_TOKEN assente: salto Instagram.'); process.exit(0); }

async function api(path) {
  const r = await fetch(`${API}${path}${path.includes('?') ? '&' : '?'}access_token=${TOKEN}`);
  if (!r.ok) throw new Error(`${path.split('?')[0]} -> HTTP ${r.status}: ${await r.text()}`);
  return r.json();
}

// Prolunga la validità del token long-lived (60 giorni) a ogni esecuzione.
try { await api('/refresh_access_token?grant_type=ig_refresh_token'); } catch (e) { console.warn('Refresh token non riuscito:', e.message); }

const me = await api('/me?fields=username');
const { data = [] } = await api(`/me/media?fields=id,caption,media_type,media_url,thumbnail_url,permalink,timestamp&limit=${LIMIT}`);

await rm(OUT_DIR, { recursive: true, force: true });
await mkdir(OUT_DIR, { recursive: true });

const posts = [];
for (const m of data) {
  const src = m.media_type === 'VIDEO' ? m.thumbnail_url : m.media_url;
  if (!src) continue;
  try {
    const buf = Buffer.from(await (await fetch(src)).arrayBuffer());
    await sharp(buf).resize(480, 480, { fit: 'cover', position: 'attention' }).webp({ quality: 70 }).toFile(fileURLToPath(new URL(`${m.id}.webp`, OUT_DIR)));
    posts.push({ id: m.id, type: m.media_type, permalink: m.permalink, caption: (m.caption || '').slice(0, 300), timestamp: m.timestamp, img: `instagram/${m.id}.webp` });
  } catch (e) { console.warn(`Immagine ${m.id} saltata:`, e.message); }
}

await writeFile(new URL('data/instagram.json', SITE), JSON.stringify({ username: me.username, updated: new Date().toISOString(), posts }, null, 2));
console.log(`Instagram: ${posts.length} post salvati per @${me.username}.`);
