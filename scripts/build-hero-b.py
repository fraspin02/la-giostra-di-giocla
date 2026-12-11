"""Genera site/hero-b.html: la home con la hero classica (logo, cavaliere, fatina).
Rilanciare dopo ogni modifica a site/index.html:  python scripts/build-hero-b.py"""
import io, os, re
root = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
h = io.open(os.path.join(root, 'site', 'index.html'), encoding='utf-8').read()
hero = io.open(os.path.join(root, 'scripts', 'hero-b.fragment.html'), encoding='utf-8').read()
start = h.index('  <section class="hero"'); end = h.index('  <!-- STRUTTURA -->')
h = h[:start] + hero + h[end:]
h = re.sub(r'<link rel="preload" as="image"[^>]*>',
  '<link rel="preload" as="image" href="img/playground-castello-800.avif" imagesrcset="img/playground-castello-800.avif 800w, img/playground-castello-1200.avif 1200w" imagesizes="(min-width: 860px) 480px, 86vw" type="image/avif" fetchpriority="high">', h)
h = h.replace('<link rel="stylesheet" href="css/style.css">', '<link rel="stylesheet" href="css/style.css">\n<link rel="stylesheet" href="css/hero-b.css">')
h = re.sub(r'<meta name="robots" content="[^"]*">', '<meta name="robots" content="noindex, follow">', h)
h = h.replace('<body class="overlay-header header-on-dark">', '<body class="overlay-header">', 1)
h = re.sub(r'<title>.*?</title>', '<title>Hero B | La giostra di Giocla</title>', h)
io.open(os.path.join(root, 'site', 'hero-b.html'), 'w', encoding='utf-8', newline='').write(h)
print('site/hero-b.html generata')
