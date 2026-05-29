<?php
/**
 * Public homepage markup (guests). Expects variables from index.php:
 * $stockImg, $featuredBooks, $latestBooks, $carouselBooks, $floatDeck,
 * $catsWithCount, $gridShowcase, $testimonialsPublic, $partnerImages,
 * $totalBooks, $totalUsers, $totalCats, $hasPrice, $u1..$uB, $uP
 */
header('Content-Type: text/html; charset=utf-8');
?><!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?php echo e(defined('SITE_NAME') ? SITE_NAME : 'Scholara'); ?> — Librairie numérique</title>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=DM+Serif+Display&family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap">
<link rel="stylesheet" href="css/stylee.css">
<link rel="stylesheet" href="css/librinova-user.css">
<link rel="stylesheet" href="css/index-landing.css">
</head>
<body class="ln-store ln-landing">
<?php include __DIR__ . '/librinova_header.php'; ?>
<main class="ln-landing-main">
<section class="ln-lp-hero">
  <div class="ln-lp-hero-inner">
    <div class="ln-lp-reveal">
      <h1>Publier &amp; lire : votre bibliothèque numérique, notre métier</h1>
      <p class="sub">Catalogue vivant synchronisé avec votre administration — parcours façon librairie en ligne, lecture fluide et vitrine premium.</p>
      <div class="ln-lp-hero-cta">
        <a class="ln-lp-btn ln-lp-btn--primary" href="connexion.php?redirect=<?php echo rawurlencode('bibliotheque.php'); ?>">Découvrir la librairie</a>
        <a class="ln-lp-btn ln-lp-btn--ghost" href="inscription.php">Commencer maintenant</a>
      </div>
    </div>
    <div class="ln-lp-float-stack ln-lp-reveal"><?php
      $fi = 0;
      foreach ($floatDeck as $fb) {
          $fi++;
          $img = ln_book_cover($fb);
          if ($img === '' && !empty($fb['_stock'])) {
              $img = $fb['_stock'];
          }
          if ($img === '') {
              $img = $stockImg[0];
          }
          ?><div class="ln-lp-float"><div style="height:100%;border-radius:10px;overflow:hidden;"><img src="<?php echo e($img); ?>" alt="<?php echo e(isset($fb['title']) ? $fb['title'] : ''); ?>" loading="lazy"></div></div><?php
      }
    ?></div>
  </div>
</section>

<div class="ln-lp-why-row">
  <div class="ln-lp-why-card ln-lp-reveal"><div class="ic" style="background:#fff8e6;">💬</div><h3>L’accompagnement</h3><p>Conseils, ressources et parcours clairs pour vos lecteurs.</p></div>
  <div class="ln-lp-why-card ln-lp-reveal"><div class="ic" style="background:#e8f4fc;">💡</div><h3>La liberté</h3><p>Lisez partout : web, PDF, progression sauvegardée.</p></div>
  <div class="ln-lp-why-card ln-lp-reveal"><div class="ic" style="background:#fde7ef;">👥</div><h3>Des lecteurs engagés</h3><p>Rayons dynamiques et titres mis en avant automatiquement.</p></div>
</div>

<section class="ln-lp-section ln-lp-reveal">
  <div class="ln-lp-wrap">
    <h2 class="ln-lp-section-title">Nos services</h2>
    <p class="ln-lp-section-intro">Accompagnement éditorial, catalogue et expérience de lecture — tout est pensé pour une librairie numérique premium.</p>
    <div class="ln-lp-offers">
      <article class="ln-lp-offer-card"><span class="tag">SERVICE</span><img src="<?php echo e($u1); ?>" alt="" loading="lazy"><div class="body"><h3>Coaching &amp; mise en forme</h3><p>Préparez vos manuscrits et métadonnées pour le catalogue.</p><a class="ln-lp-btn ln-lp-btn--ghost" href="services.php" style="width:100%;">Nos services</a></div></article>
      <article class="ln-lp-offer-card"><span class="tag">SERVICE</span><img src="<?php echo e($u2); ?>" alt="" loading="lazy"><div class="body"><h3>Librairie en ligne</h3><p>Navigation, filtres et fiches ouvrages soignées.</p><a class="ln-lp-btn ln-lp-btn--ghost" href="connexion.php?redirect=<?php echo rawurlencode('bibliotheque.php'); ?>" style="width:100%;">Voir le catalogue</a></div></article>
      <article class="ln-lp-offer-card"><span class="tag">SERVICE</span><img src="<?php echo e($u3); ?>" alt="" loading="lazy"><div class="body"><h3>Conseils &amp; ressources</h3><p>Articles et guides pour auteurs et lecteurs.</p><a class="ln-lp-btn ln-lp-btn--ghost" href="conseils.php" style="width:100%;">Lire les conseils</a></div></article>
    </div>
  </div>
</section>

<section class="ln-lp-section ln-lp-section--grey ln-lp-reveal">
  <div class="ln-lp-wrap">
    <h2 class="ln-lp-section-title">Nos offres du moment</h2>
    <p class="ln-lp-section-intro">Parcours clairs pour valoriser votre catalogue et votre communauté.</p>
    <div class="ln-lp-offers">
      <article class="ln-lp-offer-card"><span class="tag">NOUVEAU</span><img src="https://images.unsplash.com/photo-1524995997940-f811a1b081cc?auto=format&fit=crop&w=900&q=85" alt="" loading="lazy"><div class="body"><h3>Pack découverte</h3><p>Accédez à la librairie et à vos favoris dès l’inscription.</p><a class="ln-lp-btn ln-lp-btn--ghost" href="inscription.php" style="width:100%;">Je m’inscris</a></div></article>
      <article class="ln-lp-offer-card"><span class="tag">NOUVEAU</span><img src="https://images.unsplash.com/photo-1495447517251-288e8a088ef3?auto=format&fit=crop&w=900&q=85" alt="" loading="lazy"><div class="body"><h3>Lecture premium</h3><p>Interface moderne, typographie soignée, mode sombre en lecture.</p><a class="ln-lp-btn ln-lp-btn--ghost" href="connexion.php?redirect=<?php echo rawurlencode('bibliotheque.php'); ?>" style="width:100%;">Découvrir</a></div></article>
      <article class="ln-lp-offer-card"><span class="tag">NOUVEAU</span><img src="https://images.unsplash.com/photo-1519681393784-d120267933ba?auto=format&fit=crop&w=900&q=85" alt="" loading="lazy"><div class="body"><h3>Campus &amp; rayons</h3><p>Catégories pilotées depuis l’admin — toujours à jour.</p><a class="ln-lp-btn ln-lp-btn--ghost" href="qui_sommes_nous.php" style="width:100%;">Qui sommes-nous ?</a></div></article>
    </div>
  </div>
</section>

<section class="ln-lp-section ln-lp-section--peach ln-lp-reveal">
  <div class="ln-lp-wrap ln-lp-story">
    <div class="ln-lp-story-visual">
      <img class="portrait" src="<?php echo e($uP); ?>" alt="" loading="lazy"><?php
      $mx = 0;
      foreach (array_slice($carouselBooks, 0, 2) as $mb) {
          $mx++;
          $mc = ln_book_cover($mb);
          if ($mc === '' && !empty($mb['_stock'])) {
              $mc = $mb['_stock'];
          }
          if ($mc === '') {
              $mc = $stockImg[0];
          }
          $pos = ($mx === 1) ? 'left:8%;top:12%;' : 'right:4%;bottom:18%;';
          ?><div class="mini-cov" style="<?php echo e($pos); ?>"><img src="<?php echo e($mc); ?>" alt="" loading="lazy"></div><?php
      }
      ?>
    </div>
    <div>
      <p style="font-weight:800;color:var(--lp-navy);font-size:0.85rem;margin:0 0 12px;">TÉMOIGNAGE</p>
      <div class="quote-mark">“</div>
      <p class="quote-text"><?php echo e($testimonialsPublic[0]['q']); ?></p>
      <p style="margin-top:16px;font-weight:800;color:var(--lp-pink);"><?php echo e($testimonialsPublic[0]['n']); ?></p>
      <a class="ln-lp-btn ln-lp-btn--primary" style="margin-top:22px;" href="inscription.php">Rejoindre Scholara</a>
    </div>
  </div>
</section>

<section class="ln-lp-section ln-lp-reveal">
  <div class="ln-lp-wrap">
    <h2 class="ln-lp-section-title">Le catalogue en images</h2>
    <div class="ln-lp-carousel-wrap" id="lpCarousel">
      <button type="button" class="ln-lp-carousel-nav ln-lp-carousel-nav--prev" id="lpCarPrev" aria-label="Précédent">‹</button>
      <button type="button" class="ln-lp-carousel-nav ln-lp-carousel-nav--next" id="lpCarNext" aria-label="Suivant">›</button>
      <div class="ln-lp-carousel-track" id="lpCarTrack"><?php
      foreach ($carouselBooks as $cb) {
          $cv = ln_book_cover($cb);
          if ($cv === '' && !empty($cb['_stock'])) {
              $cv = $cb['_stock'];
          }
          if ($cv === '') {
              $cv = $stockImg[1];
          }
          $href = ((int)$cb['id'] > 0) ? ln_pub_book_href((int)$cb['id']) : 'inscription.php';
          ?><a class="ln-lp-carousel-item" href="<?php echo e($href); ?>"><div class="cov"><img src="<?php echo e($cv); ?>" alt="<?php echo e(isset($cb['title']) ? $cb['title'] : ''); ?>" loading="lazy"></div></a><?php
      }
      ?></div>
      <div class="ln-lp-carousel-dots" id="lpCarDots"></div>
    </div>
  </div>
</section>

<section class="ln-lp-section ln-lp-section--cream ln-lp-reveal">
  <div class="ln-lp-wrap">
    <h2 class="ln-lp-section-title">Votre parcours</h2>
    <div class="ln-lp-timeline"><?php
    $steps = array(
        array('#e94e77', 'Découverte', 'Rayons & recherche', 'connexion.php?redirect=' . rawurlencode('bibliotheque.php')),
        array('#5b8def', 'Compte', 'Favoris & progression', 'inscription.php'),
        array('#f4b942', 'Lecture', 'PDF & suivi', 'connexion.php'),
        array('#70c1b3', 'Pilotage', 'Administration du catalogue', 'connexion.php'),
    );
    foreach ($steps as $st) {
        ?><div class="ln-lp-tl-item"><div class="tl-text"><h3 style="margin:0 0 8px;font-size:1rem;color:var(--lp-navy);"><?php echo e($st[1]); ?></h3><p style="margin:0;color:var(--lp-muted);font-size:0.9rem;"><?php echo e($st[2]); ?></p><a href="<?php echo e($st[3]); ?>" style="font-weight:800;color:var(--lp-pink);text-decoration:none;font-size:0.82rem;">Étape suivante →</a></div><div class="tl-dot-wrap"><div class="ln-lp-tl-dot" style="background:<?php echo e($st[0]); ?>">✓</div></div></div><?php
    }
    ?></div>
    <div style="text-align:center;margin-top:28px;"><a class="ln-lp-btn ln-lp-btn--primary" href="services.php">Découvrez nos offres</a></div>
  </div>
</section>

<section class="ln-lp-section ln-lp-reveal">
  <div class="ln-lp-wrap">
    <h2 class="ln-lp-section-title">À la une &amp; nouveautés</h2>
    <div class="ln-lp-book-grid"><?php
    foreach ($gridShowcase as $b) {
        $cv = ln_book_cover($b);
        if ($cv === '' && !empty($b['_stock'])) {
            $cv = $b['_stock'];
        }
        if ($cv === '') {
            $cv = $stockImg[2];
        }
        $href = ((int)$b['id'] > 0) ? ln_pub_book_href((int)$b['id']) : 'inscription.php';
        $priceLabel = '—';
        if (!empty($hasPrice) && isset($b['price']) && $b['price'] !== '' && (float)$b['price'] > 0) {
            $priceLabel = number_format((float)$b['price'], 2, ',', ' ') . ' €';
        }
        ?><a class="ln-lp-book-card" href="<?php echo e($href); ?>"><div class="cov"><img src="<?php echo e($cv); ?>" alt="<?php echo e($b['title']); ?>" loading="lazy"></div><div class="bd"><h4><?php echo e($b['title']); ?></h4><div class="au"><?php echo e($b['author']); ?></div><div style="display:flex;justify-content:space-between;margin-top:10px;font-size:0.78rem;font-weight:800;"><span style="color:#c9a227;">★ <?php echo number_format((float)$b['rating'], 1); ?></span><span style="color:var(--lp-pink);"><?php echo e($priceLabel); ?></span></div></div></a><?php
    }
    ?></div>
  </div>
</section>

<section class="ln-lp-section ln-lp-section--grey ln-lp-reveal">
  <div class="ln-lp-wrap">
    <h2 class="ln-lp-section-title">Rayons populaires</h2>
    <div class="ln-lp-cats"><?php
    foreach ($catsWithCount as $cw) {
        $catLink = 'connexion.php?redirect=' . rawurlencode('bibliotheque.php?category=' . urlencode($cw['name']));
        ?><a class="ln-lp-cat" href="<?php echo e($catLink); ?>"><span style="font-size:1.4rem;"><?php echo !empty($cw['icon']) ? e($cw['icon']) : '📚'; ?></span><span><?php echo e($cw['name']); ?> <small style="opacity:0.6;">(<?php echo (int)$cw['book_count']; ?>)</small></span></a><?php
    }
    ?></div>
  </div>
</section>

<section class="ln-lp-section ln-lp-reveal" style="background:linear-gradient(180deg,#fff,#f7fbff);">
  <div class="ln-lp-wrap">
    <h2 class="ln-lp-section-title">Chiffres clés</h2>
    <div class="ln-lp-stats">
      <div class="ln-lp-stat"><b><?php echo (int)$totalBooks; ?></b><span>Titres indexés</span></div>
      <div class="ln-lp-stat"><b><?php echo (int)$totalUsers; ?></b><span>Membres</span></div>
      <div class="ln-lp-stat"><b><?php echo (int)$totalCats; ?></b><span>Rayons</span></div>
    </div>
  </div>
</section>

<section class="ln-lp-section ln-lp-reveal">
  <div class="ln-lp-wrap">
    <h2 class="ln-lp-section-title">Ils nous font confiance</h2>
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:18px;"><?php
    foreach ($testimonialsPublic as $tp) {
        ?><blockquote style="margin:0;padding:22px;background:#fff;border-radius:16px;border:1px solid #ece8e4;"><p style="font-family:'DM Serif Display',Georgia,serif;font-size:1.05rem;margin:0;color:var(--lp-navy);"><?php echo e($tp['q']); ?></p><footer style="margin-top:14px;font-weight:800;color:var(--lp-pink);"><?php echo e($tp['n']); ?></footer></blockquote><?php
    }
    ?></div>
  </div>
</section>

<section class="ln-lp-section ln-lp-section--grey ln-lp-reveal">
  <div class="ln-lp-wrap" style="text-align:center;">
    <h2 class="ln-lp-section-title">Partenaires &amp; institutions</h2>
    <div class="ln-lp-partners" style="margin-top:20px;"><?php
    foreach ($partnerImages as $pi) {
        ?><a href="qui_sommes_nous.php"><img src="<?php echo e($pi['src']); ?>" alt="<?php echo e($pi['alt']); ?>" loading="lazy"></a><?php
    }
    ?></div>
    <a class="ln-lp-btn ln-lp-btn--ghost" style="margin-top:24px;" href="qui_sommes_nous.php">Voir la présentation</a>
  </div>
</section>

<div class="ln-lp-wrap ln-lp-reveal" style="margin-bottom:28px;">
  <div style="border-radius:12px;overflow:hidden;box-shadow:0 12px 32px rgba(233,78,119,0.25);">
    <img src="<?php echo e($uB); ?>" alt="" loading="lazy" style="width:100%;height:140px;object-fit:cover;display:block;">
    <div style="background:linear-gradient(90deg,#e94e77,#ff7a9d);color:#fff;padding:14px;text-align:center;font-weight:800;font-size:0.85rem;letter-spacing:0.06em;">OFFRE BIENVENUE — créez votre compte et accédez au catalogue</div>
  </div>
</div>

<section class="ln-lp-section ln-lp-reveal">
  <div class="ln-lp-wrap ln-lp-news">
    <h3>Newsletter</h3>
    <p style="opacity:0.85;">Recevez les nouveautés du catalogue et nos conseils d’auteur.</p>
    <form id="lpNewsForm" action="#" method="get"><input type="email" name="email" required placeholder="Votre e-mail"><button type="submit" class="ln-lp-btn ln-lp-btn--primary" style="box-shadow:none;">M’inscrire</button></form>
    <p id="lpNewsMsg" style="min-height:1.2em;margin-top:10px;font-size:0.85rem;"></p>
  </div>
</section>
</main>
<?php include __DIR__ . '/footer_landing.php'; ?>
<script src="js/main.js"></script>
<script>
(function () {
  var track = document.getElementById('lpCarTrack');
  var prev = document.getElementById('lpCarPrev');
  var next = document.getElementById('lpCarNext');
  var dots = document.getElementById('lpCarDots');
  if (!track || !prev || !next) return;
  var step = 166;
  var i = 0;
  function nVis() {
    var w = track.parentElement ? track.parentElement.clientWidth : 800;
    return Math.max(1, Math.floor((w - 40) / step));
  }
  function maxIdx() {
    return Math.max(0, track.children.length - nVis());
  }
  function paintDots() {
    if (!dots) return;
    dots.innerHTML = '';
    var m = maxIdx();
    for (var x = 0; x <= m; x++) {
      var b = document.createElement('button');
      b.type = 'button';
      b.setAttribute('aria-label', 'Slide ' + (x + 1));
      if (x === i) b.className = 'is-active';
      (function (ix) {
        b.addEventListener('click', function () { i = ix; go(); });
      })(x);
      dots.appendChild(b);
    }
  }
  function go() {
    if (i > maxIdx()) i = maxIdx();
    if (i < 0) i = 0;
    track.style.transform = 'translateX(' + (-i * step) + 'px)';
    paintDots();
  }
  prev.addEventListener('click', function () { i = Math.max(0, i - 1); go(); });
  next.addEventListener('click', function () { i = Math.min(maxIdx(), i + 1); go(); });
  window.addEventListener('resize', function () { go(); });
  go();

  var f = document.getElementById('lpNewsForm');
  var g = document.getElementById('lpNewsMsg');
  if (f) {
    f.addEventListener('submit', function (e) {
      e.preventDefault();
      if (g) g.textContent = 'Merci ! Vous serez informé des nouveautés.';
    });
  }
})();

document.querySelectorAll('.ln-lp-reveal').forEach(function (el) {
  if (!('IntersectionObserver' in window)) {
    el.classList.add('is-visible');
    return;
  }
  new IntersectionObserver(function (entries, obs) {
    entries.forEach(function (en) {
      if (en.isIntersecting) {
        en.target.classList.add('is-visible');
        obs.unobserve(en.target);
      }
    });
  }, { threshold: 0.12 }).observe(el);
});
</script>
</body>
</html>
