<?php
/**
 * SCHOLARA — accueil.php
 * Premium public homepage. Fully dynamic, connected to all platform pages.
 * Uses same config.php / PDO / session architecture as the rest of the project.
 */
require_once 'config.php';
session_start();

/* ─── Helper: book cover URL ──────────────────────────────────────── */
function sc_cover($book) {
    if (!empty($book['cover_url']))   return $book['cover_url'];
    if (!empty($book['cover_image'])) return $book['cover_image'];
    return '';
}

/* ─── Fallback stock images (Unsplash) ────────────────────────────── */
$stockImgs = array(
    'https://unsplash.com',
    'https://unsplash.com',
    'https://unsplash.com',
    'https://unsplash.com',
    'https://unsplash.com',
    'https://unsplash.com',
    'https://unsplash.com',
    'https://unsplash.com',
    'https://unsplash.com',
    'https://unsplash.com',
    'https://unsplash.com',
    'https://unsplash.com',
    'https://unsplash.com',
    'https://unsplash.com',
    'https://unsplash.com',
    'https://unsplash.com',
);

/**
 * Single-row decorative marquee: two identical halves for seamless -50% loop.
 * $urlsOneHalf must contain only non-empty image URLs (real covers or stock).
 */
function sc_cinematic_marquee_html(array $urlsOneHalf, $durationSec) {
    if (empty($urlsOneHalf)) {
        return '';
    }
    $full = array_merge($urlsOneHalf, $urlsOneHalf);
    $dur = max(55, min(200, (int) $durationSec));
    $html = '<div class="sc-marq-layer sc-marq-layer--single" role="presentation">';
    $html .= '<div class="sc-marq-track" style="--marq-dur:' . $dur . 's">';
    foreach ($full as $imgUrl) {
        if ($imgUrl === '') {
            continue;
        }
        $html .= '<div class="sc-marq-book"><img src="' . htmlspecialchars($imgUrl, ENT_QUOTES, 'UTF-8') . '" alt="" loading="lazy" decoding="async" draggable="false"></div>';
    }
    $html .= '</div></div>';
    return $html;
}

/* ─── Fetch data from DB ───────────────────────────────────────────── */
$featuredBooks = array();
$latestBooks   = array();
$categories    = array();
$totalBooks    = 0;
$totalUsers    = 0;
$totalCats     = 0;

try { 
    $res = $pdo->query('SELECT * FROM books ORDER BY rating DESC, created_at DESC LIMIT 16');
    $featuredBooks = $res ? $res->fetchAll() : array(); 
} catch(Exception $e){}

try { 
    $res = $pdo->query('SELECT * FROM books ORDER BY created_at DESC LIMIT 12');
    $latestBooks = $res ? $res->fetchAll() : array(); 
} catch(Exception $e){}

try { 
    $res = $pdo->query('SELECT COUNT(*) FROM books');
    $totalBooks = $res ? (int)$res->fetchColumn() : 0; 
} catch(Exception $e){}

try { 
    $res = $pdo->query('SELECT COUNT(*) FROM users');
    $totalUsers = $res ? (int)$res->fetchColumn() : 0; 
} catch(Exception $e){}

try { 
    $res = $pdo->query('SELECT COUNT(*) FROM categories');
    $totalCats = $res ? (int)$res->fetchColumn() : 0; 
} catch(Exception $e){}

/* ─── Carousel: merge featured + latest, deduplicated ─────────────── */
$carouselBooks = array();
$seenIds = array();
foreach (array_merge($featuredBooks, $latestBooks) as $row) {
    $id = (int)$row['id'];
    if (isset($seenIds[$id])) continue;
    $seenIds[$id] = true;
    $carouselBooks[] = $row;
    if (count($carouselBooks) >= 20) break;
}
/* Pad carousel data for hero floats only (real image URLs via _stock) */
$si = 0;
while (count($carouselBooks) < 8) {
    $stockImg = $stockImgs[$si % count($stockImgs)];
    $si++;
    $carouselBooks[] = array('id' => 0, 'title' => 'Scholara', 'author' => 'Catalogue', 'rating' => 5, '_stock' => $stockImg);
}

/* ─── One-row cinematic marquee: ~5.5× viewport width of large covers ───── */
$decoBooks = array();
try {
    $res = $pdo->query('SELECT id, title, author, cover_url, cover_image FROM books ORDER BY created_at DESC LIMIT 120');
    $decoBooks = $res ? $res->fetchAll() : array();
} catch (Exception $e) {
}
$uniqUrls = array();
foreach (array_merge($decoBooks, $featuredBooks, $latestBooks) as $dbRow) {
    $u = sc_cover($dbRow);
    if ($u !== '') {
        $uniqUrls[$u] = true;
    }
}
foreach ($stockImgs as $su) {
    $uniqUrls[$su] = true;
}
$urlPool = array_keys($uniqUrls);
$urlPool = array_values(array_filter($urlPool, function ($u) {
    return $u !== null && trim((string) $u) !== '';
}));
if (empty($urlPool)) {
    $urlPool = $stockImgs;
}
shuffle($urlPool);
$nPool = count($urlPool);
/* ~5.5× viewport: each slot ≈ 25.5vw (large cover + gap) → 5.5/0.255 ≈ 22; use ×2.4 density */
$marqueeTarget = 54;
$marqueeHalf = array();
for ($i = 0; $i < $marqueeTarget; $i++) {
    $marqueeHalf[] = $urlPool[$i % $nPool];
}
$marqueeDuration = (int) round(72 + ($marqueeTarget * 1.1));

/* ─── Floating hero books (first 5) ───────────────────────────────── */
$floatBooks = array_slice($carouselBooks, 0, 5);

/* ─── Testimonials ────────────────────────────────────────────────── */
$testimonials = array(
    array('avatar'=>'C','name'=>'Camille R.','role'=>'Bibliothécaire','text'=>'Une expérience de lecture digne des meilleures plateformes mondiales. L\'interface est sublime et intuitive.','stars'=>5),
    array('avatar'=>'O','name'=>'Omar B.','role'=>'Éditeur','text'=>'Le catalogue se synchronise instantanément depuis l\'admin. Zéro friction, 100% efficace pour notre équipe éditoriale.','stars'=>5),
    array('avatar'=>'L','name'=>'Léa M.','role'=>'Doctorante en Lettres','text'=>'Les annotations, la progression sauvegardée, le mode lecture… Scholara a révolutionné ma façon d\'étudier.','stars'=>5),
    array('avatar'=>'A','name'=>'Amine K.','role'=>'Lycéen','text'=>'Je ne pensais pas qu\'une librairie numérique pouvait être aussi belle. Je lis bien plus depuis que j\'utilise Scholara.','stars'=>5),
);

/* ─── Services ────────────────────────────────────────────────────── */
$services = array(
    array('icon'=>'📖','title'=>'Lecture Immersive','desc'=>'Typographie soignée, mode sombre, progression sauvegardée. Lisez comme jamais.','link'=>'lecture.php'),
    array('icon'=>'🔍','title'=>'Catalogue Vivant','desc'=>'Des milliers de titres mis à jour en temps réel depuis le panneau d\'administration.','link'=>'bibliotheque.php'),
    array('icon'=>'💡','title'=>'Conseils & Ressources','desc'=>'Guides, articles et recommandations pour auteurs et lecteurs passionnés.','link'=>'conseils.php'),
    array('icon'=>'🛒','title'=>'Panier & Commandes','desc'=>'Ajoutez vos coups de cœur, finalisez en quelques clics. Simple et sécurisé.','link'=>'panier.php'),
    array('icon'=>'👤','title'=>'Mon Espace Personnel','desc'=>'Bibliothèque perso, favoris, annotations et suivi de progression.','link'=>'profil.php'),
    array('icon'=>'🏢','title'=>'Qui Sommes-nous','desc'=>'Découvrez la mission et l\'équipe derrière la plateforme Scholara.','link'=>'qui_sommes_nous.php'),
);

/* ─── Cart count ──────────────────────────────────────────────────── */
if (!isset($_SESSION['scholara_cart']) || !is_array($_SESSION['scholara_cart'])) {
    $_SESSION['scholara_cart'] = array();
}
$cartCount = count(array_unique(array_map('intval', $_SESSION['scholara_cart'])));
$isLogged  = function_exists('isLoggedIn') ? isLoggedIn() : isset($_SESSION['user_id']);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Scholara — Librairie Numérique Premium</title>
<meta name="description" content="Scholara, votre librairie numérique premium. Découvrez, lisez et achetez des milliers de livres en ligne.">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,400;0,600;0,700;1,400;1,600&family=Outfit:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
<style>
/* ═══════════════════════════════════════════════════════════════════
   SCHOLARA — ACCUEIL.PHP  |  Premium Homepage CSS
   Palette: warm cream / soft peach / deep ink / gold accent
═══════════════════════════════════════════════════════════════════ */

:root {
  --cream:      #faf7f2;
  --cream-2:    #f4ede2;
  --peach:      #f5e6d3;
  --peach-2:    #eecfb0;
  --ink:        #1a1208;
  --ink-2:      #3d2e1c;
  --ink-3:      #6b5740;
  --gold:       #c9872a;
  --gold-light: #e9b96e;
  --gold-pale:  #fdf3e3;
  --rose:       #e8d5c4;
  --sage:       #7a9e8e;
  --white:      #ffffff;
  --shadow-sm:  0 2px 12px rgba(26,18,8,.07);
  --shadow-md:  0 8px 32px rgba(26,18,8,.12);
  --shadow-lg:  0 24px 64px rgba(26,18,8,.18);
  --radius-sm:  10px;
  --radius:     16px;
  --radius-lg:  24px;
  --radius-xl:  40px;
  --font-serif: 'Cormorant Garamond', Georgia, serif;
  --font-sans:  'Outfit', system-ui, sans-serif;
  --nav-h:      72px;
  --transition: all .35s cubic-bezier(.4,0,.2,1);
}

*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
html { scroll-behavior: smooth; font-size: 16px; }

body {
  font-family: var(--font-sans);
  background: var(--cream);
  color: var(--ink);
  overflow-x: hidden;
  line-height: 1.6;
}

a { text-decoration: none; color: inherit; }
img { display: block; max-width: 100%; height: auto; }
ul { list-style: none; }

/* ─── NAVBAR ─────────────────────────────────────────────────────── */
.sc-nav {
  position: fixed;
  top: 0; left: 0; right: 0;
  z-index: 1000;
  height: var(--nav-h);
  display: flex;
  align-items: center;
  padding: 0 clamp(20px,4vw,60px);
  transition: var(--transition);
  background: transparent;
}
.sc-nav.scrolled {
  background: rgba(250,247,242,.96);
  backdrop-filter: blur(20px);
  -webkit-backdrop-filter: blur(20px);
  box-shadow: 0 1px 0 rgba(201,135,42,.15), var(--shadow-sm);
}
.sc-nav-inner {
  max-width: 1400px;
  width: 100%;
  margin: 0 auto;
  display: flex;
  align-items: center;
  gap: 40px;
}
.sc-logo {
  display: flex;
  align-items: center;
  gap: 10px;
  font-family: var(--font-serif);
  font-size: 1.6rem;
  font-weight: 700;
  color: var(--ink);
  white-space: nowrap;
  flex-shrink: 0;
}
.sc-logo-mark {
  width: 38px; height: 38px;
  background: var(--ink);
  border-radius: 10px;
  display: flex; align-items: center; justify-content: center;
  font-size: 1.1rem;
  flex-shrink: 0;
}
.sc-logo-text em {
  font-style: normal;
  color: var(--gold);
}
.sc-nav-links {
  display: flex;
  align-items: center;
  gap: 4px;
  flex: 1;
}
.sc-nav-links a {
  font-size: 0.88rem;
  font-weight: 500;
  color: var(--ink-2);
  padding: 8px 14px;
  border-radius: 30px;
  transition: var(--transition);
  white-space: nowrap;
}
.sc-nav-links a:hover, .sc-nav-links a.active {
  background: var(--peach);
  color: var(--gold);
}
.sc-nav-actions {
  display: flex;
  align-items: center;
  gap: 10px;
  flex-shrink: 0;
}
.sc-btn {
  display: inline-flex;
  align-items: center;
  gap: 7px;
  font-family: var(--font-sans);
  font-weight: 600;
  font-size: 0.88rem;
  border-radius: 30px;
  border: none;
  cursor: pointer;
  transition: var(--transition);
  white-space: nowrap;
  text-decoration: none;
}
.sc-btn--ghost {
  padding: 9px 20px;
  background: transparent;
  border: 1.5px solid rgba(26,18,8,.18);
  color: var(--ink);
}
.sc-btn--ghost:hover { border-color: var(--gold); color: var(--gold); }
.sc-btn--gold {
  padding: 9px 22px;
  background: var(--gold);
  color: var(--white);
  box-shadow: 0 4px 16px rgba(201,135,42,.35);
}
.sc-btn--gold:hover { background: #b87522; transform: translateY(-1px); box-shadow: 0 6px 24px rgba(201,135,42,.4); }
.sc-btn--ink {
  padding: 12px 28px;
  background: var(--ink);
  color: var(--white);
  font-size: 0.95rem;
  border-radius: 12px;
  box-shadow: var(--shadow-md);
}
.sc-btn--ink:hover { background: var(--ink-2); transform: translateY(-2px); box-shadow: var(--shadow-lg); }
.sc-btn--outline-cream {
  padding: 12px 28px;
  background: transparent;
  border: 2px solid rgba(255,255,255,.4);
  color: var(--white);
  font-size: 0.95rem;
  border-radius: 12px;
}
.sc-btn--outline-cream:hover { background: rgba(255,255,255,.12); border-color: rgba(255,255,255,.7); }
.sc-cart-btn {
  position: relative;
  width: 40px; height: 40px;
  display: flex; align-items: center; justify-content: center;
  background: var(--peach);
  border-radius: 12px;
  font-size: 1.1rem;
  cursor: pointer;
  transition: var(--transition);
  text-decoration: none;
}
.sc-cart-btn:hover { background: var(--peach-2); }
.sc-cart-badge {
  position: absolute;
  top: -4px; right: -4px;
  min-width: 18px; height: 18px;
  background: var(--gold);
  color: var(--white);
  font-size: 0.65rem;
  font-weight: 700;
  border-radius: 20px;
  display: flex; align-items: center; justify-content: center;
  padding: 0 4px;
}
.sc-hamburger {
  display: none;
  flex-direction: column;
  gap: 5px;
  cursor: pointer;
  background: none;
  border: none;
  padding: 8px;
}
.sc-hamburger span {
  display: block;
  width: 24px; height: 2px;
  background: var(--ink);
  border-radius: 2px;
  transition: var(--transition);
}

/* ─── HERO ───────────────────────────────────────────────────────── */
.sc-hero {
  min-height: 100vh;
  background: linear-gradient(135deg, var(--ink) 0%, #2d1e0e 50%, #3d2a12 100%);
  position: relative;
  overflow: hidden;
  display: flex;
  align-items: center;
  padding: var(--nav-h) clamp(20px,5vw,80px) 60px;
}
.sc-hero::before {
  content: '';
  position: absolute;
  inset: 0;
  background:
    radial-gradient(ellipse 60% 60% at 70% 40%, rgba(201,135,42,.18) 0%, transparent 60%),
    radial-gradient(ellipse 40% 50% at 20% 80%, rgba(201,135,42,.08) 0%, transparent 50%);
  pointer-events: none;
}
/* Decorative grid lines */
.sc-hero::after {
  content: '';
  position: absolute;
  inset: 0;
  background-image:
    linear-gradient(rgba(255,255,255,.025) 1px, transparent 1px),
    linear-gradient(90deg, rgba(255,255,255,.025) 1px, transparent 1px);
  background-size: 60px 60px;
  pointer-events: none;
}
.sc-hero-inner {
  max-width: 1400px;
  margin: 0 auto;
  width: 100%;
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: clamp(40px,6vw,100px);
  align-items: center;
  position: relative;
  z-index: 1;
}
.sc-hero-text { color: var(--white); }
.sc-hero-eyebrow {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  font-size: 0.78rem;
  font-weight: 600;
  letter-spacing: .12em;
  text-transform: uppercase;
  color: var(--gold-light);
  margin-bottom: 28px;
  padding: 7px 16px;
  border: 1px solid rgba(233,185,110,.25);
  border-radius: 30px;
  background: rgba(201,135,42,.1);
}
.sc-hero-eyebrow::before { content: '✦'; font-size: 0.7rem; }
.sc-hero-h1 {
  font-family: var(--font-serif);
  font-size: clamp(2.8rem, 5.5vw, 5rem);
  font-weight: 700;
  line-height: 1.05;
  color: var(--white);
  margin-bottom: 28px;
}
.sc-hero-h1 em {
  font-style: italic;
  color: var(--gold-light);
  display: block;
}
.sc-hero-sub {
  font-size: 1.1rem;
  line-height: 1.7;
  color: rgba(255,255,255,.72);
  margin-bottom: 44px;
  max-width: 480px;
}
.sc-hero-cta {
  display: flex;
  gap: 16px;
  flex-wrap: wrap;
}
.sc-hero-stats {
  display: flex;
  gap: 40px;
  margin-top: 60px;
  padding-top: 40px;
  border-top: 1px solid rgba(255,255,255,.1);
}
.sc-hero-stat-num {
  font-family: var(--font-serif);
  font-size: 2.4rem;
  font-weight: 700;
  color: var(--gold-light);
  line-height: 1;
}
.sc-hero-stat-lbl {
  font-size: 0.8rem;
  color: rgba(255,255,255,.5);
  font-weight: 500;
  margin-top: 4px;
  letter-spacing: .05em;
  text-transform: uppercase;
}

/* ─── FLOATING BOOK STACK ─────────────────────────────────────────── */
.sc-float-stack {
  position: relative;
  height: 520px;
  display: flex;
  align-items: center;
  justify-content: center;
}
.sc-float-book {
  position: absolute;
  border-radius: 14px;
  overflow: hidden;
  box-shadow: 0 20px 60px rgba(0,0,0,.5), inset 0 0 0 1px rgba(255,255,255,.08);
  transition: transform .4s cubic-bezier(.4,0,.2,1);
}
.sc-float-book img {
  width: 100%; height: 100%;
  object-fit: cover;
}
.sc-float-book:nth-child(1) {
  width: 160px; height: 220px;
  top: 20px; left: 20px;
  transform: rotate(-8deg);
  animation: sc-float1 6s ease-in-out infinite;
  z-index: 2;
}
.sc-float-book:nth-child(2) {
  width: 180px; height: 250px;
  top: 60px; left: 100px;
  transform: rotate(-3deg);
  animation: sc-float2 7s ease-in-out infinite;
  z-index: 3;
}
.sc-float-book:nth-child(3) {
  width: 200px; height: 280px;
  top: 100px; left: 190px;
  transform: rotate(2deg);
  animation: sc-float3 8s ease-in-out infinite;
  z-index: 4;
}
.sc-float-book:nth-child(4) {
  width: 170px; height: 240px;
  top: 80px; left: 300px;
  transform: rotate(7deg);
  animation: sc-float4 6.5s ease-in-out infinite;
  z-index: 3;
}
.sc-float-book:nth-child(5) {
  width: 150px; height: 200px;
  top: 30px; left: 380px;
  transform: rotate(12deg);
  animation: sc-float5 7.5s ease-in-out infinite;
  z-index: 2;
}

@keyframes sc-float1 { 0%,100%{transform:rotate(-8deg) translateY(0)} 50%{transform:rotate(-8deg) translateY(-16px)} }
@keyframes sc-float2 { 0%,100%{transform:rotate(-3deg) translateY(0)} 50%{transform:rotate(-3deg) translateY(-12px)} }
@keyframes sc-float3 { 0%,100%{transform:rotate(2deg) translateY(0)} 50%{transform:rotate(2deg) translateY(-20px)} }
@keyframes sc-float4 { 0%,100%{transform:rotate(7deg) translateY(0)} 50%{transform:rotate(7deg) translateY(-14px)} }
@keyframes sc-float5 { 0%,100%{transform:rotate(12deg) translateY(0)} 50%{transform:rotate(12deg) translateY(-10px)} }

/* ─── BOOK COVER FALLBACK ─────────────────────────────────────────── */
.sc-cover-fallback {
  width: 100%; height: 100%;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  padding: 16px;
  text-align: center;
  background: linear-gradient(160deg, #2d1e0e 0%, #1a1208 100%);
}
.sc-cover-fallback strong {
  color: var(--gold-light);
  font-family: var(--font-serif);
  font-size: 0.95rem;
  font-weight: 600;
  line-height: 1.3;
  display: block;
  margin-bottom: 6px;
}
.sc-cover-fallback em {
  color: rgba(255,255,255,.5);
  font-style: normal;
  font-size: 0.75rem;
  display: block;
}

/* ─── CAROUSEL SECTION ───────────────────────────────────────────── */
.sc-carousel-section {
  background: var(--cream-2);
  padding: 24px 0;
  overflow: hidden;
  position: relative;
}
.sc-carousel-section::before,
.sc-carousel-section::after {
  content: '';
  position: absolute;
  top: 0; bottom: 0;
  width: 120px;
  z-index: 2;
  pointer-events: none;
}
.sc-carousel-section::before { left: 0; background: linear-gradient(90deg, var(--cream-2), transparent); }
.sc-carousel-section::after  { right: 0; background: linear-gradient(-90deg, var(--cream-2), transparent); }
.sc-carousel-label {
  text-align: center;
  font-size: 0.75rem;
  font-weight: 600;
  letter-spacing: .15em;
  text-transform: uppercase;
  color: var(--ink-3);
  margin-bottom: 20px;
}
.sc-carousel-track-wrap { overflow: hidden; }
.sc-carousel-track {
  display: flex;
  gap: 20px;
  animation: sc-scroll 35s linear infinite;
  width: max-content;
}
.sc-carousel-track:hover { animation-play-state: paused; }
@keyframes sc-scroll {
  0%   { transform: translateX(0); }
  100% { transform: translateX(-50%); }
}
.sc-carousel-card {
  flex-shrink: 0;
  width: 140px;
  text-decoration: none;
  display: block;
  transition: var(--transition);
}
.sc-carousel-card:hover { transform: translateY(-6px) scale(1.03); }
.sc-carousel-cover {
  width: 140px; height: 196px;
  border-radius: 10px;
  overflow: hidden;
  box-shadow: var(--shadow-md);
  background: var(--peach);
}
.sc-carousel-cover img {
  width: 100%; height: 100%;
  object-fit: cover;
  display: block;
}
.sc-carousel-info {
  margin-top: 10px;
  padding: 0 2px;
}
.sc-carousel-title {
  font-size: 0.78rem;
  font-weight: 600;
  color: var(--ink);
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}
.sc-carousel-author {
  font-size: 0.72rem;
  color: var(--ink-3);
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

/* ─── SECTION WRAPPERS ───────────────────────────────────────────── */
.sc-section { padding: clamp(60px,8vw,120px) clamp(20px,5vw,80px); }
.sc-section--cream  { background: var(--cream); }
.sc-section--cream2 { background: var(--cream-2); }
.sc-section--peach  { background: var(--peach); }
.sc-section--ink    { background: var(--ink); color: var(--white); }

.sc-wrap {
  max-width: 1400px;
  margin: 0 auto;
  width: 100%;
}

.sc-section-head {
  text-align: center;
  margin-bottom: clamp(40px,5vw,64px);
}
.sc-eyebrow {
  display: inline-block;
  font-size: 0.75rem;
  font-weight: 700;
  letter-spacing: .14em;
  text-transform: uppercase;
  color: var(--gold);
  margin-bottom: 14px;
}
.sc-section-h2 {
  font-family: var(--font-serif);
  font-size: clamp(2rem, 4vw, 3.4rem);
  font-weight: 700;
  color: var(--ink);
  line-height: 1.1;
  margin-bottom: 16px;
}
.sc-section-h2--white { color: var(--white); }
.sc-section-sub {
  font-size: 1.05rem;
  color: var(--ink-3);
  max-width: 600px;
  margin: 0 auto;
  line-height: 1.7;
}
.sc-section-sub--white { color: rgba(255,255,255,.65); }

/* ─── FEATURES ROW ───────────────────────────────────────────────── */
.sc-features {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(280px,1fr));
  gap: 24px;
  margin-top: 56px;
}
.sc-feature-card {
  background: var(--white);
  border: 1.5px solid var(--rose);
  border-radius: var(--radius);
  padding: 32px 28px;
  transition: var(--transition);
  position: relative;
  overflow: hidden;
}
.sc-feature-card::before {
  content: '';
  position: absolute;
  bottom: 0; right: 0;
  width: 80px; height: 80px;
  background: radial-gradient(circle at 100% 100%, var(--gold-pale), transparent 70%);
  pointer-events: none;
}
.sc-feature-card:hover {
  border-color: var(--gold-light);
  box-shadow: var(--shadow-md);
  transform: translateY(-4px);
}
.sc-feature-icon {
  width: 52px; height: 52px;
  background: var(--gold-pale);
  border-radius: 14px;
  display: flex; align-items: center; justify-content: center;
  font-size: 1.5rem;
  margin-bottom: 20px;
}
.sc-feature-h3 {
  font-family: var(--font-serif);
  font-size: 1.3rem;
  font-weight: 700;
  color: var(--ink);
  margin-bottom: 10px;
}
.sc-feature-p { font-size: 0.9rem; color: var(--ink-3); line-height: 1.6; }
.sc-feature-link {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  margin-top: 18px;
  font-size: 0.85rem;
  font-weight: 600;
  color: var(--gold);
  transition: var(--transition);
}
.sc-feature-link:hover { gap: 10px; }

/* ─── BOOKS GRID ─────────────────────────────────────────────────── */
.sc-section-row {
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin-bottom: 32px;
  flex-wrap: wrap;
  gap: 12px;
}
.sc-section-row-h2 {
  font-family: var(--font-serif);
  font-size: clamp(1.5rem, 3vw, 2.2rem);
  font-weight: 700;
  color: var(--ink);
}
.sc-see-all {
  font-size: 0.85rem;
  font-weight: 600;
  color: var(--gold);
  border: 1.5px solid var(--gold);
  border-radius: 30px;
  padding: 7px 18px;
  transition: var(--transition);
}
.sc-see-all:hover { background: var(--gold); color: var(--white); }
.sc-books-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(170px, 1fr));
  gap: 24px;
}
.sc-book-card {
  display: block;
  text-decoration: none;
  cursor: pointer;
  transition: var(--transition);
  position: relative;
}
.sc-book-card:hover { transform: translateY(-6px); }
.sc-book-cover {
  width: 100%;
  aspect-ratio: 2/3;
  border-radius: var(--radius-sm);
  overflow: hidden;
  box-shadow: var(--shadow-sm);
  background: var(--peach);
  position: relative;
  transition: var(--transition);
}
.sc-book-card:hover .sc-book-cover { box-shadow: var(--shadow-md); }
.sc-book-cover img {
  width: 100%; height: 100%;
  object-fit: cover;
  display: block;
}
.sc-book-cover-fallback {
  width: 100%; height: 100%;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  padding: 16px;
  text-align: center;
}
.sc-book-cover-fallback strong {
  font-family: var(--font-serif);
  font-size: 0.9rem;
  font-weight: 600;
  line-height: 1.3;
  color: var(--white);
  display: block;
  margin-bottom: 8px;
}
.sc-book-cover-fallback em {
  font-style: normal;
  font-size: 0.72rem;
  color: rgba(255,255,255,.6);
  display: block;
}
.sc-book-overlay {
  position: absolute;
  inset: 0;
  background: linear-gradient(to top, rgba(26,18,8,.85) 0%, transparent 50%);
  display: flex;
  align-items: flex-end;
  padding: 14px;
  opacity: 0;
  transition: var(--transition);
}
.sc-book-card:hover .sc-book-overlay { opacity: 1; }
.sc-book-overlay-btn {
  width: 100%;
  padding: 9px;
  background: var(--gold);
  color: var(--white);
  border-radius: 8px;
  font-size: 0.8rem;
  font-weight: 700;
  text-align: center;
}
.sc-book-info { margin-top: 12px; }
.sc-book-title {
  font-size: 0.9rem;
  font-weight: 600;
  color: var(--ink);
  line-height: 1.3;
  margin-bottom: 4px;
  display: -webkit-box;
  -webkit-line-clamp: 2;
  -webkit-box-orient: vertical;
  overflow: hidden;
}
.sc-book-author { font-size: 0.78rem; color: var(--ink-3); margin-bottom: 6px; }
.sc-book-meta {
  display: flex;
  align-items: center;
  gap: 8px;
}
.sc-book-stars { font-size: 0.75rem; color: var(--gold); }
.sc-book-genre {
  font-size: 0.7rem;
  color: var(--ink-3);
  background: var(--peach);
  border-radius: 20px;
  padding: 2px 8px;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
  max-width: 90px;
}

/* ─── CATEGORIES ─────────────────────────────────────────────────── */
.sc-cats-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
  gap: 20px;
}
.sc-cat-card {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  padding: 32px 20px;
  border-radius: var(--radius);
  background: var(--white);
  border: 1.5px solid var(--rose);
  text-decoration: none;
  transition: var(--transition);
  text-align: center;
  gap: 12px;
  position: relative;
  overflow: hidden;
}
.sc-cat-card::before {
  content: '';
  position: absolute;
  inset: 0;
  background: linear-gradient(135deg, var(--gold-pale), transparent);
  opacity: 0;
  transition: var(--transition);
}
.sc-cat-card:hover { border-color: var(--gold); transform: translateY(-4px); box-shadow: var(--shadow-md); }
.sc-cat-card:hover::before { opacity: 1; }
.sc-cat-icon {
  font-size: 2rem;
  width: 60px; height: 60px;
  background: var(--peach);
  border-radius: 16px;
  display: flex; align-items: center; justify-content: center;
  position: relative;
  z-index: 1;
  transition: var(--transition);
}
.sc-cat-card:hover .sc-cat-icon { background: var(--gold-pale); }
.sc-cat-name {
  font-weight: 700;
  font-size: 0.9rem;
  color: var(--ink);
  position: relative;
  z-index: 1;
}
.sc-cat-count {
  font-size: 0.75rem;
  color: var(--ink-3);
  position: relative;
  z-index: 1;
}

/* ─── TESTIMONIALS ───────────────────────────────────────────────── */
.sc-testimonials-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(280px,1fr));
  gap: 24px;
}
.sc-testimonial-card {
  background: rgba(255,255,255,.07);
  border: 1px solid rgba(255,255,255,.12);
  border-radius: var(--radius);
  padding: 32px;
  position: relative;
  transition: var(--transition);
}
.sc-testimonial-card:hover {
  background: rgba(255,255,255,.11);
  border-color: rgba(201,135,42,.35);
  transform: translateY(-4px);
}
.sc-testimonial-quote {
  font-family: var(--font-serif);
  font-size: 3rem;
  color: var(--gold);
  line-height: 1;
  margin-bottom: 12px;
  opacity: .6;
}
.sc-testimonial-text {
  font-size: 0.95rem;
  line-height: 1.7;
  color: rgba(255,255,255,.8);
  font-style: italic;
  margin-bottom: 24px;
}
.sc-testimonial-footer {
  display: flex;
  align-items: center;
  gap: 14px;
}
.sc-testimonial-avatar {
  width: 44px; height: 44px;
  border-radius: 50%;
  background: var(--gold);
  display: flex; align-items: center; justify-content: center;
  font-family: var(--font-serif);
  font-size: 1.2rem;
  font-weight: 700;
  color: var(--white);
  flex-shrink: 0;
}
.sc-testimonial-name { font-weight: 700; font-size: 0.9rem; color: var(--white); }
.sc-testimonial-role { font-size: 0.78rem; color: rgba(255,255,255,.45); }
.sc-testimonial-stars { color: var(--gold-light); font-size: 0.85rem; margin-top: 3px; }

/* ─── STATS ──────────────────────────────────────────────────────── */
.sc-stats {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(180px,1fr));
  gap: 32px;
  text-align: center;
  padding: 60px clamp(20px,5vw,80px);
  max-width: 1000px;
  margin: 0 auto;
}
.sc-stat-num {
  font-family: var(--font-serif);
  font-size: 3.2rem;
  font-weight: 700;
  color: var(--gold);
  line-height: 1;
  margin-bottom: 8px;
}
.sc-stat-lbl { font-size: 0.85rem; font-weight: 600; color: rgba(255,255,255,.5); text-transform: uppercase; letter-spacing: .08em; }

/* ─── BANNER CTA ─────────────────────────────────────────────────── */
.sc-cta-banner {
  background: linear-gradient(130deg, var(--ink) 0%, #2d1e0e 60%, #3d2a12 100%);
  border-radius: var(--radius-lg);
  padding: clamp(48px,6vw,80px) clamp(32px,5vw,80px);
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 40px;
  flex-wrap: wrap;
  position: relative;
  overflow: hidden;
}
.sc-cta-banner::before {
  content: '';
  position: absolute;
  right: -60px; top: -60px;
  width: 300px; height: 300px;
  background: radial-gradient(circle, rgba(201,135,42,.2), transparent 70%);
}
.sc-cta-h2 {
  font-family: var(--font-serif);
  font-size: clamp(1.8rem, 3.5vw, 2.8rem);
  font-weight: 700;
  color: var(--white);
  line-height: 1.15;
  margin-bottom: 12px;
}
.sc-cta-sub { font-size: 1rem; color: rgba(255,255,255,.65); }
.sc-cta-actions { display: flex; gap: 14px; flex-wrap: wrap; flex-shrink: 0; }

/* ─── NEWSLETTER ─────────────────────────────────────────────────── */
.sc-newsletter {
  background: var(--gold-pale);
  border: 1.5px solid var(--peach-2);
  border-radius: var(--radius-lg);
  padding: clamp(40px,5vw,64px);
  text-align: center;
}
.sc-newsletter-h2 {
  font-family: var(--font-serif);
  font-size: clamp(1.6rem, 3vw, 2.4rem);
  font-weight: 700;
  color: var(--ink);
  margin-bottom: 10px;
}
.sc-newsletter-sub { font-size: 1rem; color: var(--ink-3); margin-bottom: 28px; }
.sc-newsletter-form {
  display: flex;
  max-width: 500px;
  margin: 0 auto;
  gap: 0;
  border-radius: 14px;
  overflow: hidden;
  box-shadow: var(--shadow-md);
}
.sc-newsletter-input {
  flex: 1;
  padding: 14px 20px;
  font-family: var(--font-sans);
  font-size: 0.95rem;
  border: none;
  outline: none;
  background: var(--white);
  color: var(--ink);
}
.sc-newsletter-btn {
  padding: 14px 26px;
  background: var(--gold);
  color: var(--white);
  border: none;
  font-family: var(--font-sans);
  font-size: 0.9rem;
  font-weight: 700;
  cursor: pointer;
  transition: var(--transition);
}
.sc-newsletter-btn:hover { background: #b87522; }
.sc-newsletter-note { font-size: 0.75rem; color: var(--ink-3); margin-top: 12px; }

/* ─── FOOTER ─────────────────────────────────────────────────────── */
.sc-footer {
  background: var(--ink);
  color: var(--white);
  padding: clamp(60px,6vw,100px) clamp(20px,5vw,80px) 40px;
}
.sc-footer-inner {
  max-width: 1400px;
  margin: 0 auto;
  display: grid;
  grid-template-columns: 1.8fr 1fr 1fr 1fr;
  gap: 48px;
  padding-bottom: 60px;
  border-bottom: 1px solid rgba(255,255,255,.08);
}
.sc-footer-brand { }
.sc-footer-logo {
  display: flex;
  align-items: center;
  gap: 10px;
  font-family: var(--font-serif);
  font-size: 1.5rem;
  font-weight: 700;
  margin-bottom: 16px;
}
.sc-footer-logo-mark {
  width: 36px; height: 36px;
  background: var(--gold);
  border-radius: 9px;
  display: flex; align-items: center; justify-content: center;
  font-size: 1rem;
}
.sc-footer-tagline {
  font-size: 0.9rem;
  color: rgba(255,255,255,.5);
  line-height: 1.7;
  margin-bottom: 28px;
  max-width: 320px;
}
.sc-footer-socials {
  display: flex;
  gap: 10px;
}
.sc-footer-social {
  width: 38px; height: 38px;
  background: rgba(255,255,255,.08);
  border-radius: 10px;
  display: flex; align-items: center; justify-content: center;
  font-size: 0.9rem;
  transition: var(--transition);
  cursor: pointer;
}
.sc-footer-social:hover { background: var(--gold); }
.sc-footer-col h4 {
  font-weight: 700;
  font-size: 0.85rem;
  text-transform: uppercase;
  letter-spacing: .1em;
  color: rgba(255,255,255,.35);
  margin-bottom: 20px;
}
.sc-footer-col ul { display: flex; flex-direction: column; gap: 12px; }
.sc-footer-col a {
  font-size: 0.88rem;
  color: rgba(255,255,255,.62);
  transition: var(--transition);
}
.sc-footer-col a:hover { color: var(--gold-light); }
.sc-footer-bottom {
  max-width: 1400px;
  margin: 0 auto;
  padding-top: 32px;
  display: flex;
  align-items: center;
  justify-content: space-between;
  flex-wrap: wrap;
  gap: 16px;
}
.sc-footer-copy { font-size: 0.8rem; color: rgba(255,255,255,.3); }
.sc-footer-legal { display: flex; gap: 20px; }
.sc-footer-legal a { font-size: 0.8rem; color: rgba(255,255,255,.3); transition: var(--transition); }
.sc-footer-legal a:hover { color: var(--gold-light); }

/* ─── TOAST ──────────────────────────────────────────────────────── */
.sc-toast {
  position: fixed;
  bottom: 28px; right: 28px;
  background: var(--ink);
  color: var(--white);
  padding: 14px 20px;
  border-radius: 12px;
  font-size: 0.9rem;
  font-weight: 600;
  box-shadow: var(--shadow-lg);
  z-index: 9999;
  display: flex;
  align-items: center;
  gap: 10px;
  transform: translateY(80px);
  opacity: 0;
  transition: all .4s cubic-bezier(.4,0,.2,1);
}
.sc-toast.show { transform: translateY(0); opacity: 1; }

/* ─── SCROLL-REVEAL ──────────────────────────────────────────────── */
.sc-reveal {
  opacity: 0;
  transform: translateY(28px);
  transition: opacity .7s ease, transform .7s ease;
}
.sc-reveal.visible { opacity: 1; transform: translateY(0); }

/* ─── MOBILE NAV ─────────────────────────────────────────────────── */
.sc-mobile-drawer {
  display: none;
  position: fixed;
  inset: 0;
  z-index: 1100;
  background: var(--ink);
  flex-direction: column;
  padding: 28px 28px 40px;
  overflow-y: auto;
}
.sc-mobile-drawer.open { display: flex; }
.sc-mobile-close {
  align-self: flex-end;
  background: rgba(255,255,255,.1);
  border: none;
  color: var(--white);
  width: 40px; height: 40px;
  border-radius: 10px;
  font-size: 1.3rem;
  cursor: pointer;
  display: flex; align-items: center; justify-content: center;
  margin-bottom: 32px;
}
.sc-mobile-nav-links {
  display: flex;
  flex-direction: column;
  gap: 6px;
  flex: 1;
}
.sc-mobile-nav-links a {
  font-size: 1.05rem;
  font-weight: 600;
  color: rgba(255,255,255,.8);
  padding: 14px 16px;
  border-radius: 12px;
  transition: var(--transition);
  display: flex;
  align-items: center;
  gap: 12px;
}
.sc-mobile-nav-links a:hover { background: rgba(255,255,255,.07); color: var(--gold-light); }
.sc-mobile-actions { display: flex; flex-direction: column; gap: 12px; margin-top: 28px; }

/* ─── RESPONSIVE ─────────────────────────────────────────────────── */
@media (max-width: 1100px) {
  .sc-footer-inner { grid-template-columns: 1fr 1fr; }
}
@media (max-width: 900px) {
  .sc-hero-inner { grid-template-columns: 1fr; }
  .sc-float-stack { display: none; }
  .sc-nav-links, .sc-nav-actions { display: none; }
  .sc-hamburger { display: flex; margin-left: auto; }
}
@media (max-width: 600px) {
  .sc-footer-inner { grid-template-columns: 1fr; }
  .sc-hero-stats { flex-direction: column; gap: 20px; }
  .sc-newsletter-form { flex-direction: column; border-radius: var(--radius-sm); overflow: visible; }
  .sc-newsletter-input { border-radius: 10px; }
  .sc-newsletter-btn { border-radius: 10px; }
  .sc-cta-banner { text-align: center; justify-content: center; }
}

/* ─── GENRE ICON MAP ─────────────────────────────────────────────── */
/* used inline via JS/PHP fallback */
</style>
<link rel="stylesheet" href="css/accueil-cinematic.css">
</head>
<body>

<!-- ══════════════════════════════════════════════════════════════════
     NAVBAR
═══════════════════════════════════════════════════════════════════ -->
<nav class="sc-nav" id="scNav">
  <div class="sc-nav-inner">
    <!-- Logo -->
    <a class="sc-logo" href="accueil.php">
      <div class="sc-logo-mark">📚</div>
      <div class="sc-logo-text">Sch<em>o</em>lara</div>
    </a>

    <!-- Desktop Links -->
    <div class="sc-nav-links">
      <a href="accueil.php" class="active">Accueil</a>
      <a href="#showcase-librairie" class="sc-nav-scroll" data-scroll="showcase-librairie">Librairie</a>
      <a href="services.php">Services</a>
      <a href="conseils.php">Conseils</a>
      <a href="qui_sommes_nous.php">Qui sommes-nous ?</a>
      <a href="contact.php">Contact</a>
    </div>

    <!-- Desktop Actions -->
    <div class="sc-nav-actions">
      <?php if ($isLogged): ?>
      <a href="panier.php" class="sc-cart-btn" title="Panier">
        🛒
        <?php if ($cartCount > 0): ?>
          <span class="sc-cart-badge"><?= (int)$cartCount ?></span>
        <?php endif; ?>
      </a>
      <a href="profil.php" class="sc-btn sc-btn--ghost">Mon profil</a>
      <a href="lecture.php" class="sc-btn sc-btn--gold">▶ Lire</a>
      <?php else: ?>
      <a href="login.php" class="sc-btn sc-btn--ghost">Connexion</a>
      <a href="register.php" class="sc-btn sc-btn--gold">Inscription</a>
      <?php endif; ?>
    </div>

    <!-- Hamburger -->
    <button class="sc-hamburger" id="scHamburger" aria-label="Menu">
      <span></span><span></span><span></span>
    </button>
  </div>
</nav>

<!-- Mobile Drawer -->
<div class="sc-mobile-drawer" id="scMobileDrawer">
  <button class="sc-mobile-close" id="scMobileClose">✕</button>
  <div class="sc-mobile-nav-links">
    <a href="accueil.php">🏠 Accueil</a>
    <a href="#showcase-librairie" class="sc-nav-scroll" data-scroll="showcase-librairie">📚 Librairie</a>
    <a href="services.php">⚡ Services</a>
    <a href="conseils.php">💡 Conseils</a>
    <a href="qui_sommes_nous.php">🏢 Qui sommes-nous ?</a>
    <a href="contact.php">✉️ Contact</a>
    <?php if ($isLogged): ?>
    <a href="lecture.php">📖 Lecture</a>
    <a href="profil.php">👤 Mon profil</a>
    <a href="panier.php">🛒 Panier<?php if ($cartCount > 0): ?> (<?= (int)$cartCount ?>)<?php endif; ?></a>
    <?php endif; ?>
  </div>
  <div class="sc-mobile-actions">
    <?php if ($isLogged): ?>
      <a href="profil.php" class="sc-btn sc-btn--gold" style="justify-content:center;padding:14px;">Mon espace</a>
    <?php else: ?>
      <a href="login.php" class="sc-btn sc-btn--outline-cream" style="justify-content:center;padding:14px;">Connexion</a>
      <a href="register.php" class="sc-btn sc-btn--gold" style="justify-content:center;padding:14px;">Inscription</a>
    <?php endif; ?>
  </div>
</div>


<!-- ══════════════════════════════════════════════════════════════════
     HERO
═══════════════════════════════════════════════════════════════════ -->
<section class="sc-hero">
  <div class="sc-hero-inner">
    <!-- Text -->
    <div class="sc-hero-text sc-reveal">
      <div class="sc-hero-eyebrow">Librairie Numérique Premium</div>
      <h1 class="sc-hero-h1">
        Votre univers de
        <em>lecture sans limites</em>
      </h1>
      <p class="sc-hero-sub">
        Découvrez des milliers de titres soigneusement sélectionnés. Lisez partout, annotez, progressez. Une expérience éditoriale pensée pour les passionnés.
      </p>
      <div class="sc-hero-cta">
        <?php if ($isLogged): ?>
        <a href="bibliotheque.php" class="sc-btn sc-btn--gold" style="padding:14px 32px;font-size:1rem;border-radius:14px;">
          ✦ Explorer le catalogue
        </a>
        <?php else: ?>
        <a href="#showcase-librairie" class="sc-btn sc-btn--gold sc-nav-scroll" data-scroll="showcase-librairie" style="padding:14px 32px;font-size:1rem;border-radius:14px;">
          ✦ Voir les coups de cœur
        </a>
        <?php endif; ?>
        <a href="<?= $isLogged ? 'profil.php' : 'register.php' ?>" class="sc-btn sc-btn--outline-cream" style="padding:14px 32px;font-size:1rem;border-radius:14px;">
          <?= $isLogged ? 'Mon espace' : 'Créer un compte' ?>
        </a>
      </div>
      <div class="sc-hero-stats">
        <div>
          <div class="sc-hero-stat-num" data-target="<?= $totalBooks ?: 1200 ?>"><?= $totalBooks ?: '1 200' ?>+</div>
          <div class="sc-hero-stat-lbl">Titres indexés</div>
        </div>
        <div>
          <div class="sc-hero-stat-num" data-target="<?= $totalUsers ?: 8500 ?>"><?= $totalUsers ?: '8 500' ?>+</div>
          <div class="sc-hero-stat-lbl">Lecteurs actifs</div>
        </div>
        <div>
          <div class="sc-hero-stat-num" data-target="<?= $totalCats ?: 24 ?>"><?= $totalCats ?: '24' ?>+</div>
          <div class="sc-hero-stat-lbl">Catégories</div>
        </div>
      </div>
    </div>

    <!-- Floating book stack -->
    <div class="sc-float-stack sc-decor-only">
      <?php
      $si = 0;
      foreach ($floatBooks as $fb):
        $img = sc_cover($fb);
        if ($img === '' && !empty($fb['_stock'])) $img = $fb['_stock'];
        if ($img === '') $img = $stockImgs[$si % count($stockImgs)];
        $si++;
      ?>
      <div class="sc-float-book">
    <?php if ($img !== ''): ?>
      <img src="<?= htmlspecialchars($img) ?>" alt="<?= htmlspecialchars(isset($fb['title']) ? $fb['title'] : '') ?>" loading="eager">
    <?php else: ?>
      <div class="sc-cover-fallback">
        <strong><?= htmlspecialchars(isset($fb['title']) ? $fb['title'] : 'Scholara') ?></strong>
        <em><?= htmlspecialchars(isset($fb['author']) ? $fb['author'] : '') ?></em>
      </div>
    <?php endif; ?>
</div>
<?php endforeach; ?>
  </div>
</section>


<!-- ══════════════════════════════════════════════════════════════════
     CINEMATIC DECORATIVE BOOKS (non-clickable, infinite motion)
═══════════════════════════════════════════════════════════════════ -->
<div class="sc-cinematic-zone" aria-hidden="true">
  <div class="sc-cinematic-label">— Vitrine littéraire en mouvement —</div>
  <?= sc_cinematic_marquee_html($marqueeHalf, $marqueeDuration) ?>
</div>


<!-- ══════════════════════════════════════════════════════════════════
     FEATURED BOOKS
═══════════════════════════════════════════════════════════════════ -->
<section id="showcase-librairie" class="sc-section sc-section--cream">
  <div class="sc-wrap">
    <div class="sc-section-row sc-reveal">
      <h2 class="sc-section-row-h2">✦ Coups de cœur</h2>
      <a href="<?= $isLogged ? 'bibliotheque.php' : 'login.php' ?>" class="sc-see-all"><?= $isLogged ? 'Voir tout le catalogue →' : 'Accès librairie (connexion) →' ?></a>
    </div>
    <?php if (empty($featuredBooks)): ?>
      <p style="text-align:center;color:var(--ink-3);padding:40px;">
        Aucun livre pour le moment. <a href="admin.php" style="color:var(--gold);">Ajoutez-en depuis l'admin →</a>
      </p>
    <?php else: ?>
    <div class="sc-books-grid sc-reveal">
      <?php
      $bsi = 0;
      foreach (array_slice($featuredBooks, 0, 10) as $b):
        $bid = (int)$b['id'];
        $img = sc_cover($b);
        if ($img === '') $img = $stockImgs[$bsi % count($stockImgs)];
        $cc  = isset($b['cover_color']) ? $b['cover_color'] : '#2d1e0e';
        $bsi++;
      ?>
      <?php if ($isLogged): ?>
      <a class="sc-book-card" href="book_details.php?id=<?= $bid ?>">
      <?php else: ?>
      <div class="sc-book-card sc-book-preview" role="button" tabindex="0" data-book-preview="1">
      <?php endif; ?>
        <div class="sc-book-cover">
          <?php if ($img !== ''): ?>
            <img src="<?= htmlspecialchars($img) ?>" alt="<?= htmlspecialchars($b['title']) ?>" loading="lazy">
          <?php else: ?>
            <div class="sc-book-cover-fallback" style="background:linear-gradient(160deg,<?= htmlspecialchars($cc) ?> 0%,#000 100%);">
              <strong><?= htmlspecialchars($b['title']) ?></strong>
              <em><?= htmlspecialchars($b['author']) ?></em>
            </div>
          <?php endif; ?>
          <div class="sc-book-overlay">
            <div class="sc-book-overlay-btn"><?= $isLogged ? 'Voir le livre' : 'Aperçu — connexion requise' ?></div>
          </div>
        </div>
       <div class="sc-book-info">
    <div class="sc-book-title"><?= htmlspecialchars($b['title']) ?></div>
    <div class="sc-book-author"><?= htmlspecialchars($b['author']) ?></div>
    <div class="sc-book-meta">
      <span class="sc-book-stars">★ <?= number_format((float)(isset($b['rating']) ? $b['rating'] : 4.5), 1) ?></span>
      <?php if (!empty($b['genre'])): ?>
        <span class="sc-book-genre"><?= htmlspecialchars($b['genre']) ?></span>
      <?php endif; ?>
    </div>
        </div>
      <?php if ($isLogged): ?></a><?php else: ?></div><?php endif; ?>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </div>
</section>


<!-- ══════════════════════════════════════════════════════════════════
     LATEST BOOKS
═══════════════════════════════════════════════════════════════════ -->
<section class="sc-section sc-section--cream">
  <div class="sc-wrap">
    <div class="sc-section-row sc-reveal">
      <h2 class="sc-section-row-h2">🆕 Dernières acquisitions</h2>
      <a href="<?= $isLogged ? 'bibliotheque.php' : 'login.php' ?>" class="sc-see-all"><?= $isLogged ? 'Explorer →' : 'Connexion pour explorer →' ?></a>
    </div>
    <?php if (empty($latestBooks)): ?>
      <p style="text-align:center;color:var(--ink-3);padding:40px;">Aucun livre récent.</p>
    <?php else: ?>
    <div class="sc-books-grid sc-reveal">
      <?php
      $lsi = 0;
      foreach (array_slice($latestBooks, 0, 8) as $b):
        $bid = (int)$b['id'];
        $img = sc_cover($b);
        if ($img === '') $img = $stockImgs[$lsi % count($stockImgs)];
        $cc  = isset($b['cover_color']) ? $b['cover_color'] : '#3d2a12';
        $lsi++;
      ?>
      <?php if ($isLogged): ?>
      <a class="sc-book-card" href="book_details.php?id=<?= $bid ?>">
      <?php else: ?>
      <div class="sc-book-card sc-book-preview" role="button" tabindex="0" data-book-preview="1">
      <?php endif; ?>
        <div class="sc-book-cover">
          <?php if ($img !== ''): ?>
            <img src="<?= htmlspecialchars($img) ?>" alt="<?= htmlspecialchars($b['title']) ?>" loading="lazy">
          <?php else: ?>
            <div class="sc-book-cover-fallback" style="background:linear-gradient(160deg,<?= htmlspecialchars($cc) ?> 0%,#000 100%);">
              <strong><?= htmlspecialchars($b['title']) ?></strong>
              <em><?= htmlspecialchars($b['author']) ?></em>
            </div>
          <?php endif; ?>
          <div class="sc-book-overlay">
            <div class="sc-book-overlay-btn"><?= $isLogged ? 'Découvrir' : 'Aperçu — connexion requise' ?></div>
          </div>
        </div>
        <div class="sc-book-info">
    <div class="sc-book-title"><?= htmlspecialchars($b['title']) ?></div>
    <div class="sc-book-author"><?= htmlspecialchars($b['author']) ?></div>
    <div class="sc-book-meta">
        <span class="sc-book-stars">★ <?= number_format((float)(isset($b['rating']) ? $b['rating'] : 4.5), 1) ?></span>
        <?php if (!empty($b['genre'])): ?>
            <span class="sc-book-genre"><?= htmlspecialchars($b['genre']) ?></span>
        <?php endif; ?>
    </div>
</div>
      <?php if ($isLogged): ?></a><?php else: ?></div><?php endif; ?>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </div>
</section>


<!-- ══════════════════════════════════════════════════════════════════
     SERVICES
═══════════════════════════════════════════════════════════════════ -->
<section class="sc-section sc-section--peach">
  <div class="sc-wrap">
    <div class="sc-section-head sc-reveal">
      <div class="sc-eyebrow">Notre plateforme</div>
      <h2 class="sc-section-h2">Tout pour votre lecture</h2>
      <p class="sc-section-sub">De la découverte d'un titre à sa lecture immersive, Scholara vous accompagne à chaque étape.</p>
    </div>
    <div class="sc-features sc-reveal">
      <?php
      $srvPrivate = ['lecture.php', 'bibliotheque.php', 'panier.php', 'profil.php'];
      foreach ($services as $srv):
        $isPriv = in_array($srv['link'], $srvPrivate, true);
        $srvHref = (!$isLogged && $isPriv) ? 'login.php' : $srv['link'];
      ?>
      <a class="sc-feature-card" href="<?= htmlspecialchars($srvHref) ?>" style="text-decoration:none;">
        <div class="sc-feature-icon"><?= $srv['icon'] ?></div>
        <h3 class="sc-feature-h3"><?= htmlspecialchars($srv['title']) ?></h3>
        <p class="sc-feature-p"><?= htmlspecialchars($srv['desc']) ?></p>
        <span class="sc-feature-link">En savoir plus →</span>
      </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>


<!-- ══════════════════════════════════════════════════════════════════
     STATS (dark band)
═══════════════════════════════════════════════════════════════════ -->
<section class="sc-section--ink">
  <div class="sc-stats sc-reveal">
    <div>
      <div class="sc-stat-num"><?= $totalBooks > 0 ? number_format($totalBooks) : '1 200' ?>+</div>
      <div class="sc-stat-lbl">Livres disponibles</div>
    </div>
    <div>
      <div class="sc-stat-num"><?= $totalUsers > 0 ? number_format($totalUsers) : '8 500' ?>+</div>
      <div class="sc-stat-lbl">Lecteurs inscrits</div>
    </div>
    <div>
      <div class="sc-stat-num"><?= $totalCats > 0 ? (int)$totalCats : '24' ?>+</div>
      <div class="sc-stat-lbl">Catégories</div>
    </div>
    <div>
      <div class="sc-stat-num">100%</div>
      <div class="sc-stat-lbl">Gratuit à l'inscription</div>
    </div>
  </div>
</section>


<!-- ══════════════════════════════════════════════════════════════════
     TESTIMONIALS
═══════════════════════════════════════════════════════════════════ -->
<section class="sc-section sc-section--ink">
  <div class="sc-wrap">
    <div class="sc-section-head sc-reveal">
      <div class="sc-eyebrow" style="color:var(--gold-light);">Témoignages</div>
      <h2 class="sc-section-h2 sc-section-h2--white">Ce que disent nos lecteurs</h2>
      <p class="sc-section-sub sc-section-sub--white">Des milliers de passionnés font confiance à Scholara chaque jour.</p>
    </div>
    <div class="sc-testimonials-grid sc-reveal">
      <?php foreach ($testimonials as $t): ?>
      <div class="sc-testimonial-card">
        <div class="sc-testimonial-quote">"</div>
        <p class="sc-testimonial-text"><?= htmlspecialchars($t['text']) ?></p>
        <div class="sc-testimonial-footer">
          <div class="sc-testimonial-avatar"><?= htmlspecialchars($t['avatar']) ?></div>
          <div>
    <div class="sc-testimonial-name"><?= htmlspecialchars($t['name']) ?></div>
    <div class="sc-testimonial-role"><?= htmlspecialchars($t['role']) ?></div>
    <div class="sc-testimonial-stars"><?= str_repeat('★', (int)(isset($t['stars']) ? $t['stars'] : 5)) ?></div>
</div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>


<!-- ══════════════════════════════════════════════════════════════════
     CTA BANNER
═══════════════════════════════════════════════════════════════════ -->
<section class="sc-section sc-section--cream">
  <div class="sc-wrap sc-reveal">
    <div class="sc-cta-banner">
      <div>
        <h2 class="sc-cta-h2">Commencez à lire<br>dès aujourd'hui</h2>
        <p class="sc-cta-sub">Inscription gratuite — accès immédiat à tout le catalogue.</p>
      </div>
      <div class="sc-cta-actions">
        <a href="<?= $isLogged ? 'bibliotheque.php' : 'register.php' ?>" class="sc-btn sc-btn--gold" style="padding:14px 32px;font-size:1rem;border-radius:14px;">
          <?= $isLogged ? '✦ Explorer la librairie' : '✦ Créer mon compte' ?>
        </a>
        <a href="qui_sommes_nous.php" class="sc-btn sc-btn--outline-cream" style="padding:14px 26px;font-size:1rem;border-radius:14px;">Notre histoire</a>
      </div>
    </div>
  </div>
</section>


<!-- ══════════════════════════════════════════════════════════════════
     NEWSLETTER
═══════════════════════════════════════════════════════════════════ -->
<section class="sc-section sc-section--cream2">
  <div class="sc-wrap sc-reveal">
    <div class="sc-newsletter">
      <h2 class="sc-newsletter-h2">Restez informé des nouveautés</h2>
      <p class="sc-newsletter-sub">Recevez les derniers titres et nos recommandations directement dans votre boîte mail.</p>
      <div class="sc-newsletter-form">
        <input class="sc-newsletter-input" type="email" id="nlEmail" placeholder="votre@email.com" autocomplete="email">
        <button class="sc-newsletter-btn" onclick="scNewsletterSubmit()">S'abonner →</button>
      </div>
      <p class="sc-newsletter-note">Pas de spam. Désabonnement en 1 clic.</p>
    </div>
  </div>
</section>


<!-- ══════════════════════════════════════════════════════════════════
     FOOTER
═══════════════════════════════════════════════════════════════════ -->
<footer class="sc-footer">
  <div class="sc-footer-inner">
    <!-- Brand -->
    <div class="sc-footer-brand">
      <div class="sc-footer-logo">
        <div class="sc-footer-logo-mark">📚</div>
        <span style="font-family:var(--font-serif);">Scholara</span>
      </div>
      <p class="sc-footer-tagline">Votre librairie numérique premium. Des milliers de titres, une expérience de lecture immersive, un catalogue vivant.</p>
      <div class="sc-footer-socials">
        <div class="sc-footer-social">𝕏</div>
        <div class="sc-footer-social">in</div>
        <div class="sc-footer-social">📘</div>
        <div class="sc-footer-social">📸</div>
      </div>
    </div>

    <!-- Plateforme -->
    <div class="sc-footer-col">
      <h4>Plateforme</h4>
      <ul>
        <li><a href="accueil.php">Accueil</a></li>
        <li><a href="accueil.php#showcase-librairie">Librairie (aperçu)</a></li>
        <?php if ($isLogged): ?>
        <li><a href="bibliotheque.php">Catalogue complet</a></li>
        <li><a href="lecture.php">Lecture</a></li>
        <li><a href="panier.php">Panier</a></li>
        <li><a href="profil.php">Mon profil</a></li>
        <?php else: ?>
        <li><a href="login.php">Connexion catalogue</a></li>
        <?php endif; ?>
      </ul>
    </div>

    <!-- À propos -->
    <div class="sc-footer-col">
      <h4>À propos</h4>
      <ul>
        <li><a href="qui_sommes_nous.php">Qui sommes-nous</a></li>
        <li><a href="services.php">Nos services</a></li>
        <li><a href="conseils.php">Conseils</a></li>
        <li><a href="contact.php">Contact</a></li>
      </ul>
    </div>

    <!-- Compte -->
    <div class="sc-footer-col">
      <h4>Compte</h4>
      <ul>
        <?php if ($isLogged): ?>
          <li><a href="profil.php">Mon espace</a></li>
          <li><a href="deconnexion.php">Déconnexion</a></li>
        <?php else: ?>
          <li><a href="login.php">Connexion</a></li>
          <li><a href="register.php">Inscription</a></li>
        <?php endif; ?>
        <li><a href="mot_de_passe_oublie.php">Mot de passe oublié</a></li>
      </ul>
    </div>
  </div>
  <div class="sc-footer-bottom">
    <div class="sc-footer-copy">&copy; <?= date('Y') ?> Scholara — Tous droits réservés</div>
    <div class="sc-footer-legal">
      <a href="qui_sommes_nous.php">Mentions légales</a>
      <a href="qui_sommes_nous.php">Confidentialité</a>
      <a href="services.php">CGU</a>
    </div>
  </div>
</footer>

<!-- Modal connexion invité -->
<?php if (!$isLogged): ?>
<div class="sc-modal" id="scAuthModal" aria-hidden="true">
  <div class="sc-modal-box">
    <button type="button" class="sc-modal-close" id="scAuthModalClose" aria-label="Fermer">×</button>
    <div class="sc-modal-icon">📚</div>
    <h2 class="sc-modal-title">Espace lecteur Scholara</h2>
    <p class="sc-modal-text">Veuillez vous connecter ou créer un compte pour accéder au catalogue complet, aux fiches livres et à la lecture en ligne.</p>
    <div class="sc-modal-actions">
      <a href="login.php" class="sc-modal-btn-primary">Se connecter</a>
      <a href="register.php" class="sc-modal-btn-ghost">Créer un compte</a>
    </div>
  </div>
</div>
<?php endif; ?>

<!-- Toast -->
<div class="sc-toast" id="scToast">
  <span id="scToastIcon">✓</span>
  <span id="scToastMsg">Message</span>
</div>


<!-- ══════════════════════════════════════════════════════════════════
     JAVASCRIPT
═══════════════════════════════════════════════════════════════════ -->
<script>
(function() {
  'use strict';

  /* ── Navbar scroll ──────────────────────────────────────────────── */
  var nav = document.getElementById('scNav');
  function onScroll() {
    if (window.scrollY > 40) nav.classList.add('scrolled');
    else nav.classList.remove('scrolled');
  }
  onScroll();
  window.addEventListener('scroll', onScroll, { passive: true });

  /* ── Mobile drawer ──────────────────────────────────────────────── */
  var hamburger = document.getElementById('scHamburger');
  var drawer    = document.getElementById('scMobileDrawer');
  var mClose    = document.getElementById('scMobileClose');

  if (hamburger && drawer) {
    hamburger.addEventListener('click', function() {
      drawer.classList.add('open');
      document.body.style.overflow = 'hidden';
    });
  }
  if (mClose && drawer) {
    mClose.addEventListener('click', function() {
      drawer.classList.remove('open');
      document.body.style.overflow = '';
    });
  }

  /* ── Scroll reveal ──────────────────────────────────────────────── */
  var reveals = document.querySelectorAll('.sc-reveal');
  if ('IntersectionObserver' in window) {
    var revealObserver = new IntersectionObserver(function(entries) {
      entries.forEach(function(entry) {
        if (entry.isIntersecting) {
          entry.target.classList.add('visible');
          revealObserver.unobserve(entry.target);
        }
      });
    }, { threshold: 0.08 });
    reveals.forEach(function(el) { revealObserver.observe(el); });
  } else {
    reveals.forEach(function(el) { el.classList.add('visible'); });
  }

  /* ── Stagger children inside .sc-books-grid.sc-reveal ──────────── */
  document.querySelectorAll('.sc-books-grid').forEach(function(grid) {
    Array.from(grid.children).forEach(function(card, i) {
      card.style.transitionDelay = (i * 50) + 'ms';
    });
  });

  /* ── Toast helper ───────────────────────────────────────────────── */
  window.scToast = function(msg, icon) {
    var t   = document.getElementById('scToast');
    var ti  = document.getElementById('scToastIcon');
    var tm  = document.getElementById('scToastMsg');
    ti.textContent = icon || '✓';
    tm.textContent = msg;
    t.classList.add('show');
    setTimeout(function() { t.classList.remove('show'); }, 3200);
  };

  /* ── Newsletter submit ──────────────────────────────────────────── */
  window.scNewsletterSubmit = function() {
    var email = document.getElementById('nlEmail').value.trim();
    if (!email || !email.includes('@')) {
      scToast('Veuillez saisir une adresse e-mail valide.', '⚠️');
      return;
    }
    scToast('Merci ! Vous êtes bien abonné(e) aux nouveautés Scholara.', '✉️');
    document.getElementById('nlEmail').value = '';
  };

  /* ── Counter animation for hero stats ──────────────────────────── */
  function animateCounter(el, target, duration) {
    var start     = 0;
    var startTime = null;
    function step(timestamp) {
      if (!startTime) startTime = timestamp;
      var progress = Math.min((timestamp - startTime) / duration, 1);
      var value    = Math.floor(progress * target);
      el.textContent = value.toLocaleString('fr-FR') + '+';
      if (progress < 1) requestAnimationFrame(step);
    }
    requestAnimationFrame(step);
  }

  var statNums = document.querySelectorAll('.sc-hero-stat-num[data-target]');
  var statsObserver = new IntersectionObserver(function(entries) {
    entries.forEach(function(entry) {
      if (entry.isIntersecting) {
        var target = parseInt(entry.target.getAttribute('data-target'), 10);
        if (target > 0) animateCounter(entry.target, target, 1800);
        statsObserver.unobserve(entry.target);
      }
    });
  }, { threshold: 0.5 });
  statNums.forEach(function(el) { statsObserver.observe(el); });

  /* ── Smooth scroll: Librairie → vitrine ─────────────────────────── */
  document.querySelectorAll('.sc-nav-scroll').forEach(function(a) {
    a.addEventListener('click', function(e) {
      var id = a.getAttribute('data-scroll');
      if (!id) return;
      e.preventDefault();
      var target = document.getElementById(id);
      if (target) {
        target.scrollIntoView({ behavior: 'smooth', block: 'start' });
      }
      var md = document.getElementById('scMobileDrawer');
      if (md) {
        md.classList.remove('open');
        document.body.style.overflow = '';
      }
    });
  });

  /* ── Guest: modal sur aperçu livres ─────────────────────────────── */
  var authModal = document.getElementById('scAuthModal');
  function openAuthModal() {
    if (!authModal) return;
    authModal.classList.add('is-open');
    authModal.setAttribute('aria-hidden', 'false');
  }
  function closeAuthModal() {
    if (!authModal) return;
    authModal.classList.remove('is-open');
    authModal.setAttribute('aria-hidden', 'true');
  }
  document.querySelectorAll('[data-book-preview]').forEach(function(el) {
    el.addEventListener('click', function() { openAuthModal(); });
    el.addEventListener('keydown', function(ev) {
      if (ev.key === 'Enter' || ev.key === ' ') {
        ev.preventDefault();
        openAuthModal();
      }
    });
  });
  var mCloseBtn = document.getElementById('scAuthModalClose');
  if (mCloseBtn) mCloseBtn.addEventListener('click', closeAuthModal);
  if (authModal) {
    authModal.addEventListener('click', function(ev) {
      if (ev.target === authModal) closeAuthModal();
    });
  }

})();
</script>
</body>
</html>
