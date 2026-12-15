<?php
declare(strict_types=1);
require __DIR__ . '/inc/app.php';
$imp = impostazioni();
// Modalità modifica testi: solo per il gestore loggato (nell'anteprima statica: generata a parte)
// Variante della hero con la foto a tutto schermo (pagina hero-b): hero-b.php o, nella build statica, GIOCLA_HERO=foto
$hero_foto = ($hero_foto ?? false) || getenv('GIOCLA_HERO') === 'foto';
$modifica = statica() ? getenv('GIOCLA_EDIT') === '1' : isset($_GET['modifica']);
if ($modifica && !statica() && !loggato()) { header('Location: admin.php', true, 303); exit; }
if ($modifica) header('Cache-Control: no-store');
$pk = $imp['pacchetti'];
$da = $pk ? min(array_column($pk, 'feriale')) : 0;
$fino = $pk ? max(array_merge(array_column($pk, 'feriale'), array_column($pk, 'weekend'))) : 0;
$bmin = $pk ? $pk[0]['bambini'] : 0;
$bmax = $pk ? end($pk)['bambini'] : 0;
$gioco = $imp['gioco_libero'];
$jnum = fn($n) => (string)(floor((float)$n) == (float)$n ? (int)$n : number_format((float)$n, 2, '.', ''));
$offerte = [];
foreach (['feriale' => 'lunedì-venerdì', 'weekend' => 'sabato-domenica'] as $k => $giorni) {
    $offerte[] = ['@type' => 'OfferCatalog', 'name' => "Pacchetti festa di compleanno ($giorni)", 'itemListElement' => array_map(
        fn($p) => ['@type' => 'Offer', 'name' => "Festa di compleanno {$p['bambini']} bambini, $giorni", 'price' => $jnum($p[$k]), 'priceCurrency' => 'EUR'], $pk)];
}
$offerte[] = ['@type' => 'Offer', 'name' => 'Bambino extra oltre il pacchetto', 'price' => number_format((float)$imp['extra_bambino'], 2, '.', ''), 'priceCurrency' => 'EUR'];
$offerte[] = ['@type' => 'Offer', 'name' => 'Gioco libero 1 ora', 'description' => '1 ora di gioco libero in struttura, a bambino', 'price' => number_format((float)$gioco, 2, '.', ''), 'priceCurrency' => 'EUR'];
$jsonld = fn($v) => json_encode($v, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG);
$pacchetti_js = array_map(fn($p) => ['bambini' => (int)$p['bambini'], 'feriale' => (float)$p['feriale'], 'weekend' => (float)$p['weekend']], $pk);
?>
<!doctype html>
<html lang="it">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title>Ludoteca e feste di compleanno per bambini a Salerno | La giostra di Giocla</title>
<meta name="description" content="Feste di compleanno per bambini a Salerno in un castello al coperto: pacchetti da <?= e(eur($da)) ?> con buffet, torta e animazione. Gioco libero <?= e(eur($gioco)) ?> l'ora.">
<link rel="canonical" href="https://www.lagiostradigiocla.it/">
<meta name="theme-color" content="#DDF8FF">
<meta name="robots" content="index, follow, max-image-preview:large">
<meta name="geo.region" content="IT-SA">
<meta name="geo.placename" content="Salerno">
<meta name="geo.position" content="40.6440871;14.8457054">

<meta property="og:type" content="website">
<meta property="og:locale" content="it_IT">
<meta property="og:site_name" content="La giostra di Giocla">
<meta property="og:title" content="Feste di compleanno da favola a Salerno | La giostra di Giocla">
<meta property="og:description" content="Ludoteca al coperto a tema castello: pacchetti festa da <?= e(eur($da)) ?> con buffet, torta e animazione. Gioco libero <?= e(eur($gioco)) ?> l'ora.">
<meta property="og:url" content="https://www.lagiostradigiocla.it/">
<meta property="og:image" content="https://www.lagiostradigiocla.it/og-image.jpg">
<meta property="og:image:width" content="1200">
<meta property="og:image:height" content="630">
<meta property="og:image:alt" content="Logo de La giostra di Giocla: castello fucsia con cavaliere e fatina, ludoteca e feste a Salerno">
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="Feste di compleanno da favola a Salerno | La giostra di Giocla">
<meta name="twitter:description" content="Pacchetti festa da <?= e(eur($da)) ?> con buffet, torta e animazione. Gioco libero <?= e(eur($gioco)) ?> l'ora.">
<meta name="twitter:image" content="https://www.lagiostradigiocla.it/og-image.jpg">

<link rel="icon" href="favicon.ico" sizes="32x32">
<link rel="icon" href="favicon-32.png" type="image/png">
<link rel="apple-touch-icon" href="apple-touch-icon.png">
<link rel="manifest" href="site.webmanifest">

<link rel="preload" href="fonts/fredoka.woff2" as="font" type="font/woff2" crossorigin>
<link rel="preload" href="fonts/nunito.woff2" as="font" type="font/woff2" crossorigin>
<?php if ($hero_foto): ?>
<meta name="robots" content="noindex, follow">
<link rel="preload" as="image" href="img/playground-castello-1200.avif" imagesrcset="img/playground-castello-800.avif 800w, img/playground-castello-1200.avif 1200w" imagesizes="100vw" type="image/avif" fetchpriority="high">
<?php else: ?>
<link rel="preload" as="image" href="img/playground-castello-800.avif" imagesrcset="img/playground-castello-800.avif 800w, img/playground-castello-1200.avif 1200w" imagesizes="(min-width: 860px) 480px, 86vw" type="image/avif" fetchpriority="high">
<?php endif; ?>
<link rel="stylesheet" href="<?= asset('css/style.css') ?>">
<?php if (!$hero_foto): ?><link rel="stylesheet" href="<?= asset('css/hero-b.css') ?>"><?php endif; ?>
<?php if ($modifica): ?>
<meta name="robots" content="noindex, nofollow">
<meta name="csrf" content="<?= statica() ? '' : e(csrf()) ?>">
<link rel="stylesheet" href="<?= asset('css/editor.css') ?>">
<?php endif; ?>

<script type="application/ld+json">
{
  "@context": "https://schema.org",
  "@graph": [
    {
      "@type": "EntertainmentBusiness",
      "@id": "https://www.lagiostradigiocla.it/#ludoteca",
      "name": "La giostra di Giocla",
      "alternateName": "Ludoteca La giostra di Giocla",
      "description": "Ludoteca al coperto a tema castello medievale a Salerno: oltre 600 mq di gioco per bambini da 0 a 14 anni, feste di compleanno, feste a tema e gioco libero.",
      "url": "https://www.lagiostradigiocla.it/",
      "logo": "https://www.lagiostradigiocla.it/img/logo-giocla.png",
      "image": [
        "https://www.lagiostradigiocla.it/og-image.jpg",
        "https://www.lagiostradigiocla.it/img/playground-castello-1200.jpg",
        "https://www.lagiostradigiocla.it/img/sala-feste-castello-1200.jpg"
      ],
      "telephone": "+39 338 777 0610",
      "contactPoint": [
        {"@type": "ContactPoint", "telephone": "+39 338 777 0610", "contactType": "customer service", "areaServed": "IT", "availableLanguage": "Italian"}
      ],
      "address": {
        "@type": "PostalAddress",
        "streetAddress": "Via Roberto Wenner, 65",
        "addressLocality": "Salerno",
        "addressRegion": "SA",
        "postalCode": "84131",
        "addressCountry": "IT"
      },
      "geo": {"@type": "GeoCoordinates", "latitude": 40.6440871, "longitude": 14.8457054},
      "hasMap": "https://www.google.com/maps/search/?api=1&query=Via%20Roberto%20Wenner%2065%2C%2084131%20Salerno",
      "areaServed": {"@type": "City", "name": "Salerno"},
      "priceRange": "€<?= $jnum($gioco) ?> - €<?= $jnum($fino) ?>",
      "currenciesAccepted": "EUR",
      "sameAs": ["https://www.facebook.com/LaGiostraDiGiocla/", "https://www.instagram.com/lagiostradigiocla/"],
      "amenityFeature": [
        {"@type": "LocationFeatureSpecification", "name": "Area gioco al coperto oltre 600 mq", "value": true},
        {"@type": "LocationFeatureSpecification", "name": "Ascensore per bambini con disabilità", "value": true}
      ],
      "hasOfferCatalog": {
        "@type": "OfferCatalog",
        "name": "Feste di compleanno e gioco libero",
        "itemListElement": [
          <?= implode(",
          ", array_map($jsonld, $offerte)) ?>
        ]
      }
    },
    {
      "@type": "WebSite",
      "@id": "https://www.lagiostradigiocla.it/#website",
      "url": "https://www.lagiostradigiocla.it/",
      "name": "La giostra di Giocla",
      "inLanguage": "it-IT",
      "publisher": {"@id": "https://www.lagiostradigiocla.it/#ludoteca"}
    }
  ]
}
</script>
</head>
<body class="overlay-header<?= $hero_foto ? ' header-on-dark' : '' ?>">
<a class="skip-link" href="#contenuto">Vai al contenuto</a>

<?php include __DIR__ . '/inc/sprite.php'; ?>
<?= simboli_icone(array_column($imp['servizi'], 'icona')) ?>

<header class="site-header">
  <div class="container header-inner">
    <button class="nav-toggle" type="button" aria-haspopup="dialog" aria-expanded="false" aria-controls="menu">
      <svg aria-hidden="true"><use href="#i-menu"/></svg><span class="visually-hidden">Apri il menu</span>
    </button>
    <a class="brand" href="#top">
      <picture>
          <source type="image/avif" srcset="img/logo-giocla-320.avif 320w" sizes="96px">
          <img src="img/logo-giocla-320.webp" width="1451" height="1493" alt="La giostra di Giocla, torna all'inizio" decoding="async">
        </picture>
        <picture class="brand-sticker">
          <source type="image/avif" srcset="img/logo-giocla-sticker-320.avif 320w" sizes="104px">
          <img src="img/logo-giocla-sticker-320.webp" width="320" height="328" alt="" loading="lazy" decoding="async">
        </picture>
    </a>
    <a class="header-call" href="tel:+393387770610"><svg aria-hidden="true"><use href="#i-phone"/></svg><span class="visually-hidden">Chiama 338 777 0610</span></a>
    <nav class="desk-nav" aria-label="Menu principale">
      <ul>
        <li><a href="#struttura">Il castello</a></li>
        <li><a href="#feste">Feste e prezzi</a></li>
        <li><a href="#prenota">Prenota</a></li>
        <li><a href="#gioco-libero">Gioco libero</a></li>
        <li><a href="#extra">Servizi extra</a></li>
        <li><a href="#contatti">Dove siamo</a></li>
      </ul>
    </nav>
    <a class="btn btn--fuchsia header-cta" href="tel:+393387770610"><svg aria-hidden="true"><use href="#i-phone"/></svg>338 777 0610</a>
  </div>
</header>

<dialog class="menu-panel" id="menu" aria-label="Menu">
  <div class="menu-inner">
    <div class="menu-top">
      <img class="menu-logo" src="img/logo-giocla-320.webp" width="1451" height="1493" alt="" loading="lazy" decoding="async">
      <button class="menu-close" type="button" data-close-menu><svg aria-hidden="true"><use href="#i-close"/></svg><span class="visually-hidden">Chiudi il menu</span></button>
    </div>
    <nav aria-label="Menu principale (mobile)">
      <ul class="menu-links">
        <li><a href="#struttura"><span class="m-ico m-ico--fuchsia"><svg aria-hidden="true"><use href="#m-castle"/></svg></span>Il castello<svg class="chev" aria-hidden="true"><use href="#i-chev"/></svg></a></li>
        <li><a href="#feste"><span class="m-ico m-ico--yellow"><svg aria-hidden="true"><use href="#m-cake"/></svg></span>Feste e prezzi<svg class="chev" aria-hidden="true"><use href="#i-chev"/></svg></a></li>
        <li><a href="#prenota"><span class="m-ico m-ico--fuchsia"><svg aria-hidden="true"><use href="#m-cal"/></svg></span>Prenota la festa<svg class="chev" aria-hidden="true"><use href="#i-chev"/></svg></a></li>
        <li><a href="#gioco-libero"><span class="m-ico m-ico--blue"><svg aria-hidden="true"><use href="#m-ball"/></svg></span>Gioco libero<svg class="chev" aria-hidden="true"><use href="#i-chev"/></svg></a></li>
        <li><a href="#extra"><span class="m-ico m-ico--magenta"><svg aria-hidden="true"><use href="#m-star"/></svg></span>Servizi extra<svg class="chev" aria-hidden="true"><use href="#i-chev"/></svg></a></li>
        <li><a href="#contatti"><span class="m-ico m-ico--green"><svg aria-hidden="true"><use href="#i-pin"/></svg></span>Dove siamo<svg class="chev" aria-hidden="true"><use href="#i-chev"/></svg></a></li>
      </ul>
    </nav>
    <div class="menu-cta">
      <a class="btn" href="tel:+393387770610"><svg aria-hidden="true"><use href="#i-phone"/></svg>Chiama</a>
      <a class="btn btn--wa" href="https://wa.me/393387770610?text=Ciao!%20Vorrei%20informazioni%20per%20un%20evento" target="_blank" rel="noopener"><svg aria-hidden="true"><use href="#i-wa"/></svg>WhatsApp</a>
    </div>
    <p class="menu-meta"><a href="https://www.instagram.com/lagiostradigiocla/" target="_blank" rel="noopener"><svg aria-hidden="true"><use href="#i-ig"/></svg>Instagram</a><a href="https://www.facebook.com/LaGiostraDiGiocla/" target="_blank" rel="noopener"><svg aria-hidden="true"><use href="#i-fb"/></svg>Facebook</a><span>Via Roberto Wenner, 65 · Salerno</span></p>

  </div>
  <svg class="menu-hills" viewBox="0 0 400 90" preserveAspectRatio="none" aria-hidden="true" focusable="false"><path d="M0 40c70-30 140-30 210 4s130 26 190-8v54H0Z" fill="#3C9A3C"/><path d="M0 64c90-24 190-20 270 0s100 6 130-6v32H0Z" fill="#0F5E0F"/></svg>
</dialog>

<main id="contenuto">
  <!-- HERO -->
<?php if ($hero_foto): ?>
  <section class="hero" id="top" aria-labelledby="titolo">
    <picture class="hero-bg">
      <source type="image/avif" srcset="img/playground-castello-800.avif 800w, img/playground-castello-1200.avif 1200w" sizes="100vw">
      <source type="image/webp" srcset="img/playground-castello-800.webp 800w, img/playground-castello-1200.webp 1200w" sizes="100vw">
      <img src="img/playground-castello-1200.jpg" width="1200" height="900" alt="Il playground a tema castello della ludoteca, con mura dipinte, scudi e percorsi avventura" fetchpriority="high" decoding="async">
    </picture>
    <p class="hero-sticker"><span>Feste da<b><?= e(eur($da)) ?></b></span></p>
    <div class="container hero-in">
      <p class="hero-eyebrow" data-t="hero.sopratitolo"><?= t('hero.sopratitolo') ?></p>
      <h1 id="titolo"><span data-t="hero.titolo1"><?= t('hero.titolo1') ?></span> <span class="h1-line"><em data-t="hero.titolo2"><?= t('hero.titolo2') ?></em> <span data-t="hero.titolo3"><?= t('hero.titolo3') ?></span> <span data-t="hero.titolo4"><?= t('hero.titolo4') ?></span></span></h1>
      <p class="hero-lead" data-t="herofoto.testo"><?= t('herofoto.testo') ?></p>
      <ul class="hero-facts"><li data-t="herofoto.eta"><?= t('herofoto.eta') ?></li><li><?= $bmin ?>–<?= $bmax ?> bambini</li><li data-t="herofoto.periodo"><?= t('herofoto.periodo') ?></li></ul>
      <div class="hero-cta">
        <a class="btn" href="#prenota"><svg aria-hidden="true"><use href="#m-cal"/></svg>Prenota</a>
        <a class="btn btn--outline-light" href="tel:+393387770610"><svg aria-hidden="true"><use href="#i-phone"/></svg>Chiama</a>
      </div>
    </div>
    <svg class="hero-hills" viewBox="0 0 1440 90" preserveAspectRatio="none" aria-hidden="true" focusable="false"><path d="M0 40C180 8 340 12 520 34s340 22 520-6 300-22 400-10v72H0Z" fill="#3C9A3C"/><path d="M0 62c200-28 420-22 640 0s460 16 800-18v46H0Z" fill="#0F5E0F"/><path d="M0 80c260-16 520-10 760 2s480 6 680-6v14H0Z" fill="#FFF8EC"/></svg>
  </section>

<?php else: ?>
  <section class="hero-classic" id="top" aria-labelledby="titolo">
    <svg class="bunting" viewBox="0 0 1200 70" preserveAspectRatio="none" aria-hidden="true" focusable="false">
      <path d="M0 8 Q300 40 600 10 Q900 34 1200 6" fill="none" stroke="#4A2A44" stroke-width="2" opacity=".5"/>
      <g>
        <path class="flag" d="M40 13h34l-17 32z" fill="#D41F62"/>
        <path class="flag" d="M130 22h34l-17 32z" fill="#F9CF1A"/>
        <path class="flag" d="M220 28h34l-17 32z" fill="#0B7FB5"/>
        <path class="flag" d="M310 29h34l-17 32z" fill="#0F5E0F"/>
        <path class="flag" d="M400 25h34l-17 32z" fill="#D41F62"/>
        <path class="flag" d="M490 17h34l-17 32z" fill="#F9CF1A"/>
        <path class="flag" d="M680 12h34l-17 32z" fill="#0B7FB5"/>
        <path class="flag" d="M770 16h34l-17 32z" fill="#D41F62"/>
        <path class="flag" d="M860 19h34l-17 32z" fill="#F9CF1A"/>
        <path class="flag" d="M950 18h34l-17 32z" fill="#0F5E0F"/>
        <path class="flag" d="M1040 14h34l-17 32z" fill="#0B7FB5"/>
        <path class="flag" d="M1130 10h34l-17 32z" fill="#D41F62"/>
      </g>
    </svg>
    <svg class="cloud cloud--1" viewBox="0 0 200 90" aria-hidden="true" focusable="false"><path d="M40 85a32 32 0 0 1 4-63 40 40 0 0 1 74-4 30 30 0 0 1 48 20 24 24 0 0 1-2 47Z"/></svg>
    <svg class="cloud cloud--3" viewBox="0 0 200 90" aria-hidden="true" focusable="false"><path d="M40 85a32 32 0 0 1 4-63 40 40 0 0 1 74-4 30 30 0 0 1 48 20 24 24 0 0 1-2 47Z"/></svg>

    <div class="container hero-grid">
      <div class="hero-copy">
        <p class="eyebrow"><svg aria-hidden="true"><use href="#i-pin"/></svg><span data-t="hero.sopratitolo"><?= t('hero.sopratitolo') ?></span></p>
        <h1 id="titolo"><span data-t="hero.titolo1"><?= t('hero.titolo1') ?></span> <span class="h1-line"><span class="accent" data-t="hero.titolo2"><?= t('hero.titolo2') ?></span> <span data-t="hero.titolo3"><?= t('hero.titolo3') ?></span> <span class="accent-blue" data-t="hero.titolo4"><?= t('hero.titolo4') ?></span></span></h1>
        <p class="lead"><span data-t="hero.testo"><?= t('hero.testo') ?></span> <strong data-t="hero.evidenza"><?= t('hero.evidenza') ?></strong> <span data-t="hero.testo2"><?= t('hero.testo2') ?></span></p>
        <div class="hero-offer">
          <p class="price-chip"><span data-t="hero.prezzo"><?= t('hero.prezzo') ?></span><strong><?= e(eur($da)) ?></strong></p>
          <div class="btn-row">
            <a class="btn" href="#prenota"><svg aria-hidden="true"><use href="#m-cal"/></svg>Prenota</a>
            <a class="btn btn--wa" href="https://wa.me/393387770610?text=Ciao!%20Vorrei%20informazioni%20per%20un%20evento" target="_blank" rel="noopener"><svg aria-hidden="true"><use href="#i-wa"/></svg>WhatsApp</a>
          </div>
        </div>
      </div>

      <div class="hero-art">
        <figure class="hero-photo">
          <svg class="hero-spark" viewBox="0 0 40 40" aria-hidden="true" focusable="false"><path d="M20 0c2 11 9 18 20 20-11 2-18 9-20 20-2-11-9-18-20-20C11 18 18 11 20 0Z"/></svg>
          <picture>
            <source type="image/avif" srcset="img/playground-castello-800.avif 800w, img/playground-castello-1200.avif 1200w" sizes="(min-width: 860px) 480px, 86vw">
            <source type="image/webp" srcset="img/playground-castello-800.webp 800w, img/playground-castello-1200.webp 1200w" sizes="(min-width: 860px) 480px, 86vw">
            <img src="img/playground-castello-800.jpg" width="1200" height="900" alt="Il playground a tema castello della ludoteca, con mura dipinte, scudi e percorsi avventura" fetchpriority="high" decoding="async">
          </picture>
          <figcaption data-t="hero.foto"><?= t('hero.foto') ?></figcaption>
        </figure>
        <svg class="hero-char hero-char--knight float" viewBox="0 0 120 170" aria-hidden="true" focusable="false">
          <path d="M100 18 92 120" stroke="#8E95A3" stroke-width="6" stroke-linecap="round"/>
          <path d="M100 18l-4 -12 8 0z" fill="#C9CED8"/>
          <rect x="38" y="128" width="16" height="34" rx="7" fill="#7C8494"/>
          <rect x="62" y="128" width="16" height="34" rx="7" fill="#7C8494"/>
          <ellipse cx="46" cy="164" rx="12" ry="6" fill="#4A2A44"/>
          <ellipse cx="70" cy="164" rx="12" ry="6" fill="#4A2A44"/>
          <path d="M30 92c0-16 12-26 28-26s28 10 28 26v40H30Z" fill="#C9CED8"/>
          <path d="M44 68h28l-6 64H50Z" fill="#D41F62"/>
          <circle cx="90" cy="104" r="9" fill="#C9CED8"/>
          <circle cx="58" cy="44" r="30" fill="#C9CED8" stroke="#7C8494" stroke-width="3"/>
          <path d="M58 6c10-8 26-4 28 6-10-2-18 0-24 8Z" fill="#BE1E32"/>
          <ellipse cx="58" cy="48" rx="19" ry="17" fill="#FFD9B8"/>
          <path d="M39 40h38" stroke="#7C8494" stroke-width="5" stroke-linecap="round"/>
          <circle cx="51" cy="50" r="3" fill="#2E1A2B"/><circle cx="65" cy="50" r="3" fill="#2E1A2B"/>
          <circle cx="46" cy="57" r="3.4" fill="#F7A8C8"/><circle cx="70" cy="57" r="3.4" fill="#F7A8C8"/>
          <path d="M52 58c3 3 9 3 12 0" stroke="#2E1A2B" stroke-width="2.4" fill="none" stroke-linecap="round"/>
          <path d="M8 86h44v26c0 18-12 28-22 32-10-4-22-14-22-32Z" fill="#fff" stroke="#4A2A44" stroke-width="3" stroke-linejoin="round"/>
          <path d="M8 86h11v11H8zM30 86h11v11H30zM19 97h11v11H19zM41 97h11v11H41zM8 108h11v11H8zM30 108h11v11H30zM19 119h11v11H19z" fill="#BE1E32"/>
          <path d="M8 86h44v26c0 18-12 28-22 32-10-4-22-14-22-32Z" fill="none" stroke="#4A2A44" stroke-width="3" stroke-linejoin="round"/>
        </svg>

        <!-- Fatina -->
        <svg class="hero-char hero-char--fairy float float--late" viewBox="0 0 120 170" aria-hidden="true" focusable="false">
          <path d="M14 70 30 100" stroke="#4A2A44" stroke-width="4" stroke-linecap="round"/>
          <path d="m12 56 4.2 8.6 9.4 1.4-6.8 6.6 1.6 9.4L12 77.6l-8.4 4.4 1.6-9.4L-1.6 66l9.4-1.4Z" fill="#F9CF1A" stroke="#4A2A44" stroke-width="2" stroke-linejoin="round"/>
          <path d="M60 78c-20 0-34 50-38 80h76c-4-30-18-80-38-80Z" fill="#F28AB4"/>
          <path d="M60 78c-8 0-14 50-16 80h32c-2-30-8-80-16-80Z" fill="#D6338A" opacity=".55"/>
          <ellipse cx="48" cy="164" rx="10" ry="5" fill="#4A2A44"/><ellipse cx="72" cy="164" rx="10" ry="5" fill="#4A2A44"/>
          <circle cx="32" cy="100" r="7" fill="#FFD9B8"/>
          <path d="M28 44c-8 16-6 40 4 50h56c10-10 12-34 4-50Z" fill="#F6C343"/>
          <circle cx="60" cy="56" r="26" fill="#FFD9B8"/>
          <path d="M34 50c6-14 20-20 34-16 10 3 16 10 18 18-14-2-30-6-40-14-4 6-8 10-12 12Z" fill="#F6C343"/>
          <circle cx="51" cy="60" r="3" fill="#2E1A2B"/><circle cx="69" cy="60" r="3" fill="#2E1A2B"/>
          <circle cx="45" cy="67" r="3.6" fill="#F7A8C8"/><circle cx="75" cy="67" r="3.6" fill="#F7A8C8"/>
          <path d="M53 69c3 3 11 3 14 0" stroke="#2E1A2B" stroke-width="2.4" fill="none" stroke-linecap="round"/>
          <path d="M36 38 66 0 84 36c-14 4-34 6-48 2Z" fill="#0EA8E3" stroke="#08679A" stroke-width="2.4" stroke-linejoin="round"/>
          <path d="M66 0c14 6 28 22 40 46" stroke="#96FAF8" stroke-width="5" fill="none" stroke-linecap="round" opacity=".9"/>
          <circle cx="52" cy="26" r="2.4" fill="#fff"/><circle cx="66" cy="18" r="2" fill="#fff"/><circle cx="70" cy="30" r="2.4" fill="#fff"/>
        </svg>
      </div>
    </div>

    <svg class="hills" viewBox="0 0 1440 170" preserveAspectRatio="none" aria-hidden="true" focusable="false">
      <path d="M0 90C180 30 340 40 520 80s340 40 520-10 300-40 400-20v130H0Z" fill="#3C9A3C"/>
      <path d="M0 120c200-50 420-40 640 0s460 30 800-30v80H0Z" fill="#0F5E0F"/>
      <path d="M0 150c260-30 520-20 760 4s480 10 680-10v26H0Z" fill="#FFF8EC"/>
    </svg>
  </section>

<?php endif; ?>
  <!-- STRUTTURA -->
  <section class="section section--cream" id="struttura" aria-labelledby="t-struttura">
    <div class="container about-grid">
      <div>
        <div class="section-head">
          <span class="kicker" data-t="ludoteca.sopratitolo"><?= t('ludoteca.sopratitolo') ?></span>
          <h2 id="t-struttura" data-t="ludoteca.titolo"><?= t('ludoteca.titolo') ?></h2>
          <p data-t="ludoteca.testo"><?= t('ludoteca.testo') ?></p>
        </div>
        <ul class="facts">
          <li class="fact"><strong data-t="ludoteca.dato1"><?= t('ludoteca.dato1') ?></strong><span data-t="ludoteca.dato1_testo"><?= t('ludoteca.dato1_testo') ?></span></li>
          <li class="fact"><strong data-t="ludoteca.dato2"><?= t('ludoteca.dato2') ?></strong><span data-t="ludoteca.dato2_testo"><?= t('ludoteca.dato2_testo') ?></span></li>
          <li class="fact"><strong data-t="ludoteca.dato3"><?= t('ludoteca.dato3') ?></strong><span data-t="ludoteca.dato3_testo"><?= t('ludoteca.dato3_testo') ?></span></li>
          <li class="fact"><strong data-t="ludoteca.dato4"><?= t('ludoteca.dato4') ?></strong><span data-t="ludoteca.dato4_testo"><?= t('ludoteca.dato4_testo') ?></span></li>
          <li class="fact fact--wide"><svg aria-hidden="true"><use href="#i-lift"/></svg><span data-t="ludoteca.ascensore"><?= t('ludoteca.ascensore') ?></span></li>
        </ul>
      </div>
      <div class="gallery">
        <figure>
          <picture>
            <source type="image/avif" srcset="img/playground-castello-480.avif 480w, img/playground-castello-800.avif 800w, img/playground-castello-1200.avif 1200w" sizes="(min-width: 860px) 560px, 92vw">
            <source type="image/webp" srcset="img/playground-castello-480.webp 480w, img/playground-castello-800.webp 800w, img/playground-castello-1200.webp 1200w" sizes="(min-width: 860px) 560px, 92vw">
            <img src="img/playground-castello-800.jpg" width="800" height="600" loading="lazy" decoding="async" alt="Il playground della ludoteca: casette colorate, piscina di palline, reti e mura del castello dipinte con scudi rossi">
          </picture>
          <figcaption data-t="ludoteca.foto1"><?= t('ludoteca.foto1') ?></figcaption>
        </figure>
        <figure>
          <picture>
            <source type="image/avif" srcset="img/sala-feste-castello-480.avif 480w, img/sala-feste-castello-800.avif 800w" sizes="(min-width: 860px) 280px, 46vw">
            <source type="image/webp" srcset="img/sala-feste-castello-480.webp 480w, img/sala-feste-castello-800.webp 800w" sizes="(min-width: 860px) 280px, 46vw">
            <img src="img/sala-feste-castello-480.jpg" width="480" height="360" loading="lazy" decoding="async" alt="Angolo festa con palloncini, farfalle e sedioline colorate accanto alle mura in pietra del castello">
          </picture>
          <figcaption data-t="ludoteca.foto2"><?= t('ludoteca.foto2') ?></figcaption>
        </figure>
        <figure>
          <picture>
            <source type="image/avif" srcset="img/torre-castello-480.avif 480w, img/torre-castello-800.avif 800w" sizes="(min-width: 860px) 280px, 46vw">
            <source type="image/webp" srcset="img/torre-castello-480.webp 480w, img/torre-castello-800.webp 800w" sizes="(min-width: 860px) 280px, 46vw">
            <img src="img/torre-castello-480.jpg" width="480" height="360" loading="lazy" decoding="async" alt="La torre e le mura merlate del castello all'interno della ludoteca, con spade incrociate e scudo">
          </picture>
          <figcaption data-t="ludoteca.foto3"><?= t('ludoteca.foto3') ?></figcaption>
        </figure>
      </div>
    </div>
  </section>

  <!-- FESTE -->
  <section class="section section--white" id="feste" aria-labelledby="t-feste">
    <svg class="divider-cloud" viewBox="0 0 1440 60" preserveAspectRatio="none" aria-hidden="true" focusable="false"><path d="M0 0h1440v14c-40 22-90 24-130 6-40 26-110 26-150 0-40 22-100 22-140 0-50 30-120 28-160 0-40 24-100 24-140 2-40 24-110 26-150 0-40 22-100 22-140 0-50 28-120 26-160 0-40 20-90 20-130 2-30 14-60 16-90 4Z" fill="#FFF8EC"/></svg>
    <div class="container">
      <div class="section-head center">
        <span class="kicker" data-t="feste.sopratitolo"><?= t('feste.sopratitolo') ?></span>
        <h2 id="t-feste" data-t="feste.titolo"><?= t('feste.titolo') ?></h2>
      </div>
      <div class="packages-grid">
        <div class="price-card">
          <table class="price-table">
            <caption data-t="feste.tabella"><?= t('feste.tabella') ?></caption>
            <thead>
              <tr>
                <th scope="col">Bambini</th>
                <th scope="col">Lun–Ven<small>feriali</small></th>
                <th scope="col">Sab–Dom<small>weekend</small></th>
              </tr>
            </thead>
            <tbody>
<?php foreach ($pk as $p): ?>
              <tr><th scope="row"><svg aria-hidden="true"><use href="#i-kid"/></svg><?= (int)$p['bambini'] ?></th><td><?= e(eur($p['feriale'])) ?></td><td><?= e(eur($p['weekend'])) ?></td></tr>
<?php endforeach; ?>
            </tbody>
          </table>
          <p class="price-extra"><span data-t="feste.extra"><?= t('feste.extra') ?></span><strong><?= e(eur($imp['extra_bambino'], true)) ?> cad.</strong></p>
        </div>

        <div class="includes">
          <div class="list-card">
            <h3><svg aria-hidden="true"><use href="#i-crown"/></svg><span data-t="feste.comprende"><?= t('feste.comprende') ?></span></h3>
            <ul class="check-list">
<?php foreach ($imp['compreso'] as $v): ?>
              <li><svg aria-hidden="true"><use href="#i-check"/></svg><?= e($v) ?></li>
<?php endforeach; ?>
            </ul>
          </div>
          <div class="list-card list-card--out">
            <h3 data-t="feste.non_compreso"><?= t('feste.non_compreso') ?></h3>
            <ul class="check-list">
<?php foreach ($imp['non_compreso'] as $v): ?>
              <li><svg aria-hidden="true"><use href="#i-minus"/></svg><?= e($v) ?></li>
<?php endforeach; ?>
            </ul>
          </div>
          <a class="btn btn--fuchsia" href="#prenota"><svg aria-hidden="true"><use href="#m-cal"/></svg>Scegli data e orario</a>
        </div>
      </div>
    </div>
  </section>

  <!-- PRENOTA -->
  <section class="section section--cream" id="prenota" aria-labelledby="t-prenota">
    <div class="container">
      <div class="section-head center">
        <span class="kicker" data-t="prenota.sopratitolo"><?= t('prenota.sopratitolo') ?></span>
        <h2 id="t-prenota" data-t="prenota.titolo"><?= t('prenota.titolo') ?></h2>
      </div>
      <form class="booking" data-booking data-mode="client"<?= statica() ? ' data-static' : '' ?> data-pacchetti="<?= e(json_encode($pacchetti_js)) ?>" data-extra="<?= e($imp['extra_bambino']) ?>" novalidate>
        <div class="b-errors" data-errors tabindex="-1" role="alert" hidden></div>
        <div class="booking-grid">
          <fieldset class="b-card">
            <legend><span class="b-step" aria-hidden="true">1</span>Giorno e orario</legend>
            <input type="hidden" name="data" id="f-data">
            <div class="cal" data-cal></div>
            <p class="field-error" data-err="data" hidden></p>
            <div class="slots" data-slots aria-live="polite" id="f-fascia" tabindex="-1"></div>
            <p class="field-error" data-err="fascia" hidden></p>
          </fieldset>

          <fieldset class="b-card">
            <legend><span class="b-step" aria-hidden="true">2</span>I dati della festa</legend>
            <div class="field">
              <label for="f-genitore">Il tuo nome <span class="req" aria-hidden="true">*</span></label>
              <input type="text" id="f-genitore" name="genitore" autocomplete="name" required aria-describedby="e-genitore">
              <p class="field-error" id="e-genitore" data-err="genitore" hidden></p>
            </div>
            <div class="field-row">
              <div class="field">
                <label for="f-festeggiato">Festeggiato <span class="req" aria-hidden="true">*</span></label>
                <input type="text" id="f-festeggiato" name="festeggiato" autocomplete="off" required aria-describedby="e-festeggiato">
                <p class="field-error" id="e-festeggiato" data-err="festeggiato" hidden></p>
              </div>
              <div class="field">
                <label for="f-anni">Anni che compie</label>
                <input type="number" id="f-anni" name="anni" min="1" max="14" inputmode="numeric">
              </div>
            </div>
            <div class="field">
              <label for="f-bambini">Numero bambini <span class="req" aria-hidden="true">*</span></label>
              <input type="number" id="f-bambini" name="bambini" min="1" max="100" inputmode="numeric" required aria-describedby="e-bambini">
              <p class="field-error" id="e-bambini" data-err="bambini" hidden></p>
            </div>
            <div class="field">
              <label for="f-note">Messaggio (opzionale)</label>
              <textarea id="f-note" name="note" rows="3"></textarea>
            </div>
            <p class="b-total"><span>Totale pacchetto</span><output data-total for="f-bambini">—</output></p>
            <button class="btn btn--wa b-submit" type="submit"><svg aria-hidden="true"><use href="#i-wa"/></svg>Invia la richiesta su WhatsApp</button>
          </fieldset>
        </div>
      </form>
    </div>
  </section>

  <!-- GIOCO LIBERO -->
  <section class="section section--sky" id="gioco-libero" aria-labelledby="t-gioco">
    <div class="container">
      <div class="freeplay on-dark">
        <div>
          <span class="kicker" data-t="gioco.sopratitolo"><?= t('gioco.sopratitolo') ?></span>
          <h2 id="t-gioco" data-t="gioco.titolo"><?= t('gioco.titolo') ?></h2>
          <p class="freeplay-price"><span class="big"><?= e(eur($gioco)) ?></span><span class="per" data-t="gioco.unita"><?= t('gioco.unita') ?></span></p>
          <p class="badge"><svg aria-hidden="true"><use href="#i-sock"/></svg><span data-t="gioco.avviso"><?= t('gioco.avviso') ?></span></p>
          <div><a class="btn" href="tel:+393387770610"><svg aria-hidden="true"><use href="#i-phone"/></svg>Chiama</a></div>
        </div>
        <!-- Draghetto -->
        <svg class="dragon" viewBox="0 0 260 220" aria-hidden="true" focusable="false">
          <path d="M60 170c-40 6-56-14-46-34 6 18 26 22 46 14" fill="#BE1E32"/>
          <path d="m14 136-10-14 18 4z" fill="#F9CF1A"/>
          <path class="wing" d="M110 96C96 50 120 20 150 18c-6 16-2 26 8 32-14 4-18 14-12 26-14-2-24 6-36 20Z" fill="#8E1426"/>
          <ellipse cx="120" cy="150" rx="66" ry="52" fill="#D63A4C"/>
          <ellipse cx="124" cy="160" rx="40" ry="34" fill="#FAE6BE"/>
          <path d="M100 150h48M102 166h44M108 181h32" stroke="#E7C98E" stroke-width="3" stroke-linecap="round"/>
          <rect x="78" y="186" width="26" height="24" rx="10" fill="#BE1E32"/><rect x="138" y="186" width="26" height="24" rx="10" fill="#BE1E32"/>
          <circle cx="182" cy="96" r="46" fill="#D63A4C"/>
          <ellipse cx="214" cy="112" rx="28" ry="22" fill="#E25566"/>
          <circle cx="222" cy="106" r="3" fill="#8E1426"/><circle cx="234" cy="110" r="3" fill="#8E1426"/>
          <path d="m160 56-6-26 18 18zM196 52l8-24 6 26z" fill="#F9CF1A" stroke="#4A2A44" stroke-width="2" stroke-linejoin="round"/>
          <circle cx="182" cy="86" r="13" fill="#fff"/><circle cx="186" cy="88" r="7" fill="#2E1A2B"/><circle cx="189" cy="85" r="2.4" fill="#fff"/>
          <path d="M200 124c8 6 20 6 28 0" stroke="#2E1A2B" stroke-width="3" fill="none" stroke-linecap="round"/>
          <circle cx="160" cy="112" r="7" fill="#F7A8C8" opacity=".8"/>
          <path d="M150 60c6 4 12 4 18 0M120 100l10-12 6 14M96 110l10-12 6 14" fill="#F9CF1A" stroke="none"/>
          <g fill="#fff" opacity=".95"><circle cx="246" cy="70" r="9"/><circle cx="236" cy="58" r="7"/><circle cx="252" cy="52" r="6"/></g>
        </svg>
      </div>
    </div>
  </section>

  <!-- SERVIZI EXTRA -->
  <section class="section section--cream" id="extra" aria-labelledby="t-extra">
    <div class="container">
      <div class="section-head center">
        <span class="kicker" data-t="extra.sopratitolo"><?= t('extra.sopratitolo') ?></span>
        <h2 id="t-extra" data-t="extra.titolo"><?= t('extra.titolo') ?></h2>
      </div>
      <ul class="extras">
<?php foreach ($imp['servizi'] as $sv): ?>
        <li class="extra"><svg aria-hidden="true"><use href="#s-<?= e($sv['icona']) ?>"/></svg><h3><?= e($sv['nome']) ?></h3></li>
<?php endforeach; ?>
      </ul>
      <p class="extras-more" data-t="extra.chiusura"><?= t('extra.chiusura') ?></p>
    </div>
  </section>

  <!-- RECENSIONI (si mostra solo con recensioni vere in data/recensioni.json) -->
  <section class="section section--white reviews" id="recensioni" aria-labelledby="t-rec" data-reviews hidden>
    <svg class="divider-cloud" viewBox="0 0 1440 60" preserveAspectRatio="none" aria-hidden="true" focusable="false"><path d="M0 0h1440v14c-40 22-90 24-130 6-40 26-110 26-150 0-40 22-100 22-140 0-50 30-120 28-160 0-40 24-100 24-140 2-40 24-110 26-150 0-40 22-100 22-140 0-50 28-120 26-160 0-40 20-90 20-130 2-30 14-60 16-90 4Z" fill="#FFF8EC"/></svg>
    <div class="container">
      <div class="reviews-head">
        <div class="section-head">
          <span class="kicker" data-t="recensioni.sopratitolo"><?= t('recensioni.sopratitolo') ?></span>
          <h2 id="t-rec" data-t="recensioni.titolo"><?= t('recensioni.titolo') ?></h2>
        </div>
        <div class="reviews-score" data-reviews-score></div>
      </div>
      <ul class="reviews-list" data-reviews-list></ul>
    </div>
  </section>

  <!-- INSTAGRAM -->
  <section class="section section--white" id="instagram" aria-labelledby="t-ig">
    <svg class="divider-cloud" viewBox="0 0 1440 60" preserveAspectRatio="none" aria-hidden="true" focusable="false"><path d="M0 0h1440v14c-40 22-90 24-130 6-40 26-110 26-150 0-40 22-100 22-140 0-50 30-120 28-160 0-40 24-100 24-140 2-40 24-110 26-150 0-40 22-100 22-140 0-50 28-120 26-160 0-40 20-90 20-130 2-30 14-60 16-90 4Z" fill="#FFF8EC"/></svg>
    <div class="container">
      <div class="ig-head">
        <div class="section-head">
          <span class="kicker">@lagiostradigiocla</span>
          <h2 id="t-ig" data-t="instagram.titolo"><?= t('instagram.titolo') ?></h2>
        </div>
        <a class="btn btn--ig" href="https://www.instagram.com/lagiostradigiocla/" target="_blank" rel="noopener"><svg aria-hidden="true"><use href="#i-ig"/></svg>Seguici su Instagram</a>
      </div>
      <ul class="ig-grid" data-ig hidden></ul>
    </div>
  </section>

  <!-- CONTATTI -->
  <section class="section section--white" id="contatti" style="padding-top:0" aria-labelledby="t-contatti">
    <div class="container contact-grid">
      <div>
        <div class="section-head">
          <span class="kicker" data-t="contatti.sopratitolo"><?= t('contatti.sopratitolo') ?></span>
          <h2 id="t-contatti" data-t="contatti.titolo"><?= t('contatti.titolo') ?></h2>
        </div>
        <ul class="contact-list">
          <li><a class="contact-item" href="https://www.google.com/maps/dir/?api=1&amp;destination=Via%20Roberto%20Wenner%2065%2C%2084131%20Salerno" target="_blank" rel="noopener">
            <span class="ico"><svg aria-hidden="true" style="color:#D41F62"><use href="#i-pin"/></svg></span>
            <span><strong>Via Roberto Wenner, 65</strong><span data-t="contatti.indicazioni"><?= t('contatti.indicazioni') ?></span></span>
          </a></li>
          <li><a class="contact-item" href="tel:+393387770610">
            <span class="ico"><svg aria-hidden="true" style="color:#08679A"><use href="#i-phone"/></svg></span>
            <span><strong>338 777 0610</strong><span>Telefono</span></span>
          </a></li>
          <li><a class="contact-item" href="https://wa.me/393387770610" target="_blank" rel="noopener">
            <span class="ico"><svg aria-hidden="true" style="color:#0F5E0F"><use href="#i-wa"/></svg></span>
            <span><strong>WhatsApp</strong><span>338 777 0610</span></span>
          </a></li>
          <li><a class="contact-item" href="https://www.facebook.com/LaGiostraDiGiocla/" target="_blank" rel="noopener">
            <span class="ico"><svg aria-hidden="true" style="color:#08679A"><use href="#i-fb"/></svg></span>
            <span><strong>Facebook</strong><span>La giostra di Giocla</span></span>
          </a></li>
          <li><a class="contact-item" href="https://www.instagram.com/lagiostradigiocla/" target="_blank" rel="noopener">
            <span class="ico"><svg aria-hidden="true" style="color:#D41F62"><use href="#i-ig"/></svg></span>
            <span><strong>Instagram</strong><span>@lagiostradigiocla</span></span>
          </a></li>
        </ul>
      </div>
      <div class="map-box" id="mappa">
        <div class="map-placeholder">
          <svg class="map-bg" viewBox="0 0 400 300" preserveAspectRatio="xMidYMid slice" aria-hidden="true" focusable="false">
            <rect width="400" height="300" fill="#DDF8FF"/>
            <path d="M0 220c80-30 160-20 240 6s120 10 160-6v80H0Z" fill="#3C9A3C" opacity=".35"/>
            <path d="M-10 90 410 150M120-10l40 320M300-10 250 310M-10 240l420-60" stroke="#fff" stroke-width="14"/>
            <path d="M-10 90 410 150M120-10l40 320M300-10 250 310M-10 240l420-60" stroke="#B9E9F5" stroke-width="2" stroke-dasharray="8 10"/>
            <circle cx="210" cy="132" r="26" fill="#D41F62" opacity=".18"/>
          </svg>
          <svg width="56" height="56" style="position:relative;color:#D41F62" aria-hidden="true" focusable="false"><use href="#i-pin"/></svg>
          <p class="addr">Via Roberto Wenner, 65 · Salerno</p>
          <button class="btn btn--ghost" type="button" data-load-map>Mostra la mappa</button>
        </div>
      </div>
    </div>
  </section>
</main>

<footer class="site-footer on-dark">
  <svg class="footer-hills" viewBox="0 0 1440 120" preserveAspectRatio="none" aria-hidden="true" focusable="false">
    <path d="M0 60c160-40 320-40 480 0s320 30 520-14 300-30 440 4v70H0Z" fill="#0F5E0F"/>
    <path d="M0 90c200-30 420-30 640 0s460 20 800-20v70H0Z" fill="#4A2A44"/>
  </svg>
  <div class="container footer-grid">
    <div>
      <img class="footer-logo" src="img/logo-giocla-bianco-240.webp" width="240" height="247" loading="lazy" decoding="async" alt="La giostra di Giocla">
    </div>
    <div>
      <h2>Indirizzo</h2>
      <address>La giostra di Giocla<br>Via Roberto Wenner, 65<br>84131 Salerno (SA)</address>
    </div>
    <div>
      <h2>Contatti</h2>
      <ul>
        <li><a href="tel:+393387770610"><svg aria-hidden="true"><use href="#i-phone"/></svg>338 777 0610</a></li>
        <li><a href="https://wa.me/393387770610" target="_blank" rel="noopener"><svg aria-hidden="true"><use href="#i-wa"/></svg>WhatsApp</a></li>
      </ul>
    </div>
    <div>
      <h2>Seguici</h2>
      <ul>
        <li><a href="https://www.instagram.com/lagiostradigiocla/" target="_blank" rel="noopener"><svg aria-hidden="true"><use href="#i-ig"/></svg>Instagram</a></li>
        <li><a href="https://www.facebook.com/LaGiostraDiGiocla/" target="_blank" rel="noopener"><svg aria-hidden="true"><use href="#i-fb"/></svg>Facebook</a></li>
      </ul>
    </div>
  </div>
  <div class="container legal">
    <p>© <span data-year>2026</span> La giostra di Giocla Srl · P.IVA 05012050653</p>
    <p><a href="privacy.html">Privacy e cookie policy</a></p>
  </div>
</footer>


<script src="<?= asset('js/main.js') ?>" defer></script>
<script src="<?= asset('js/booking.js') ?>" defer></script>
<?php if ($modifica): ?>
<script src="<?= asset('js/editor.js') ?>" defer<?= statica() ? ' data-static' : '' ?>></script>
<?php endif; ?>
</body>
</html>
