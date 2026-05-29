<?php
require_once 'config.php';
session_start();
$articles = array(
    array('tag' => 'Lecture', 't' => 'Comment garder un rythme de lecture soutenable', 'ex' => 'Blocage de 25 minutes, objectifs hebdomadaires et alternance de genres pour éviter la fatigue cognitive.'),
    array('tag' => 'Écriture', 't' => 'Structurer un essai académique clair', 'ex' => 'Problématique, plan en trois temps et transitions explicites : les fondations que vos lecteurs attendent.'),
    array('tag' => 'Publication', 't' => 'Métadonnées qui font vendre en numérique', 'ex' => 'Résumé court percutant, mots-clés cohérents et couverture lisible en miniature sur mobile.'),
    array('tag' => 'Outils', 't' => 'Annoter efficacement un PDF long', 'ex' => 'Couleurs par thème, légendes courtes et export des notes pour révision rapide avant examen.'),
);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Conseils &amp; ressources — <?php echo e(defined('SITE_NAME') ? SITE_NAME : 'Scholara'); ?></title>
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
    <a href="services.php">Services</a>
    <a href="conseils.php"><strong>Conseils</strong></a>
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
    <span class="sp-kicker">Magazine Scholara</span>
    <h1>Conseils lecture, écriture &amp; édition numérique</h1>
    <p class="sp-lead">Articles courts et actionnables pour auteurs, bibliothécaires et lecteurs passionnés — mis à jour au fil de vos retours terrain.</p>
  </div>
</section>

<div class="sp-wrap">
  <div class="sp-layout">
    <div>
      <h2 class="sp-h2">À la une</h2>
      <p class="sp-sub">Sélection éditoriale : bonnes pratiques pour tirer le meilleur parti de Scholara et de vos habitudes de lecture.</p>
      <?php foreach ($articles as $a): ?>
      <article class="sp-article sp-reveal">
        <span class="sp-tag"><?php echo e($a['tag']); ?></span>
        <h3><?php echo e($a['t']); ?></h3>
        <p style="color:var(--sp-muted);margin:0;"><?php echo e($a['ex']); ?></p>
      </article>
      <?php endforeach; ?>
    </div>
    <aside class="sp-sidebar sp-reveal">
      <h3 style="margin-top:0;font-size:1rem;">Catégories</h3>
      <p style="color:var(--sp-muted);font-size:0.9rem;">Lecture · Écriture · Publication · Outils · Campus</p>
      <hr style="border:none;border-top:1px solid rgba(124,58,237,0.12);margin:18px 0;">
      <h3 style="font-size:1rem;">Newsletter</h3>
      <p style="color:var(--sp-muted);font-size:0.88rem;">Recevez les prochains articles sur votre boîte mail.</p>
      <input type="email" placeholder="vous@email.com" style="width:100%;padding:10px;border-radius:10px;border:1px solid rgba(26,21,40,0.12);margin-bottom:8px;">
      <button type="button" class="sp-btn" style="width:100%;" onclick="alert('Merci ! (démo front-end)')">S’inscrire</button>
      <hr style="border:none;border-top:1px solid rgba(124,58,237,0.12);margin:18px 0;">
      <p style="font-size:0.88rem;color:var(--sp-muted);">Accès catalogue complet après <a href="inscription.php">connexion</a>.</p>
    </aside>
  </div>
</div>

<script>
(function () {
  var els = document.querySelectorAll('.sp-reveal');
  if (!('IntersectionObserver' in window)) { els.forEach(function (el) { el.classList.add('is-in'); }); return; }
  var obs = new IntersectionObserver(function (entries) {
    entries.forEach(function (en) { if (en.isIntersecting) { en.target.classList.add('is-in'); obs.unobserve(en.target); } });
  }, { threshold: 0.1 });
  els.forEach(function (el) { obs.observe(el); });
})();
</script>
</body>
</html>
