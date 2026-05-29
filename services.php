<?php
require_once 'config.php';
session_start();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Nos services — <?php echo e(defined('SITE_NAME') ? SITE_NAME : 'Scholara'); ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@600;700&family=Outfit:wght@400;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="css/scholara-public-pages.css">
</head>
<body class="sp-body">
<header class="sp-topbar">
  <a class="sp-brand" href="accueil.php">Scholara</a>
  <nav class="sp-nav" aria-label="Navigation">
    <a href="accueil.php">Accueil</a>
    <a href="accueil.php#showcase-librairie">Librairie</a>
    <a href="services.php"><strong>Services</strong></a>
    <a href="conseils.php">Conseils</a>
    <a href="qui_sommes_nous.php">Qui sommes-nous</a>
    <a href="contact.php">Contact</a>
    <?php if (isLoggedIn()): ?>
      <a href="bibliotheque.php">Catalogue</a>
    <?php else: ?>
      <a href="login.php">Connexion</a>
      <a href="register.php">Inscription</a>
    <?php endif; ?>
  </nav>
</header>

<section class="sp-hero">
  <div class="sp-hero-inner">
    <span class="sp-kicker">Offre complète</span>
    <h1>Services d’édition numérique &amp; de lecture premium</h1>
    <p class="sp-lead">De l’ingestion catalogue à l’expérience lecteur : Scholara couvre tout le cycle de vie de vos contenus, avec une administration centrale et un front immersif.</p>
  </div>
</section>

<div class="sp-wrap">
  <section class="sp-section">
    <h2 class="sp-h2">Publication &amp; diffusion</h2>
    <p class="sp-sub">Préparez vos fichiers PDF/EPUB, enrichissez les métadonnées et publiez : les ouvrages apparaissent instantanément sur la vitrine publique et dans la librairie privée.</p>
    <div class="sp-grid-3">
      <div class="sp-card sp-reveal">
        <div class="sp-icon">📘</div>
        <h3>Structuration éditoriale</h3>
        <p>Rayons, genres, couvertures, extraits et prix : tout est piloté depuis votre panneau d’administration.</p>
      </div>
      <div class="sp-card sp-reveal">
        <div class="sp-icon" style="background:#ecfdf5;">☁️</div>
        <h3>Hébergement &amp; sécurité</h3>
        <p>Fichiers stockés proprement, liens signés pour le téléchargement et contrôle d’accès par session.</p>
      </div>
      <div class="sp-card sp-reveal">
        <div class="sp-icon" style="background:#fff7ed;">🛒</div>
        <h3>Parcours d’achat</h3>
        <p>Panier, checkout et suivi des commandes intégrés à votre logique métier existante.</p>
      </div>
    </div>
  </section>

  <section class="sp-section sp-section--tint">
    <h2 class="sp-h2">Expérience lecteur</h2>
    <p class="sp-sub">Lecteur PDF intégré, progression sauvegardée, annotations et mode confort : une expérience digne des grandes plateformes mondiales.</p>
    <div class="sp-grid-2">
      <div class="sp-card sp-reveal">
        <div class="sp-icon" style="background:#fef3c7;">✨</div>
        <h3>Lecture immersive</h3>
        <p>Typographie soignée, zoom, navigation par chapitres et reprise automatique de la dernière page lue.</p>
      </div>
      <div class="sp-card sp-reveal">
        <div class="sp-icon" style="background:#fce7f3;">💬</div>
        <h3>Communauté &amp; avis</h3>
        <p>Modération des commentaires depuis l’admin, notes et retours visibles sur les fiches ouvrages.</p>
      </div>
    </div>
  </section>

  <section class="sp-section">
    <h2 class="sp-h2">Chiffres clés (démo)</h2>
    <div class="sp-statbar sp-reveal">
      <div><b>10k+</b><span>pages servies / jour</span></div>
      <div><b>99,9%</b><span>disponibilité cible</span></div>
      <div><b>&lt;200ms</b><span>temps de réponse API</span></div>
    </div>
  </section>

  <section class="sp-section sp-section--blush">
    <h2 class="sp-h2">FAQ</h2>
    <div class="sp-faq">
      <details class="sp-reveal"><summary>Puis-je migrer un catalogue existant ?</summary><p style="margin:10px 0 0;color:var(--sp-muted);">Oui : import CSV ou saisie assistée, puis validation éditoriale avant mise en ligne.</p></details>
      <details class="sp-reveal"><summary>Formats supportés ?</summary><p style="margin:10px 0 0;color:var(--sp-muted);">PDF prioritaire ; EPUB et liens externes selon configuration.</p></details>
      <details class="sp-reveal"><summary>Accompagnement ?</summary><p style="margin:10px 0 0;color:var(--sp-muted);">Contactez-nous via la page Contact pour un atelier sur-mesure.</p></details>
    </div>
    <p style="margin-top:28px;text-align:center;">
      <a href="accueil.php" style="margin-left:16px;font-weight:600;">← Retour accueil</a>
   
     
    </p>
  </section>
</div>

<script>
(function () {
  var els = document.querySelectorAll('.sp-reveal');
  if (!('IntersectionObserver' in window)) { els.forEach(function (el) { el.classList.add('is-in'); }); return; }
  var obs = new IntersectionObserver(function (entries) {
    entries.forEach(function (en) { if (en.isIntersecting) { en.target.classList.add('is-in'); obs.unobserve(en.target); } });
  }, { threshold: 0.12 });
  els.forEach(function (el) { obs.observe(el); });
})();
</script>
</body>
</html>
