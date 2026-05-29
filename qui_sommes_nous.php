<?php
require_once 'config.php';
session_start();
$tb = 0;
$tu = 0;
try { $tb = (int)$pdo->query('SELECT COUNT(*) FROM books')->fetchColumn(); } catch (Exception $e) {}
try { $tu = (int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn(); } catch (Exception $e) {}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Qui sommes-nous ? — <?php echo e(defined('SITE_NAME') ? SITE_NAME : 'Scholara'); ?></title>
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
    <a href="conseils.php">Conseils</a>
    <a href="qui_sommes_nous.php"><strong>Qui sommes-nous</strong></a>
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
    <span class="sp-kicker">Notre histoire</span>
    <h1>Une librairie numérique née du campus &amp; pensée pour durer</h1>
    <p class="sp-lead">Scholara réunit designers, développeurs et bibliothécaires autour d’une même obsession : rendre la lecture académique aussi fluide et élégante que les meilleures apps grand public.</p>
  </div>
</section>

<div class="sp-wrap">
  <section class="sp-section">
    <h2 class="sp-h2">Mission</h2>
    <p class="sp-sub">Donner à chaque établissement les moyens de diffuser ses contenus numériques sans sacrifier l’esthétique ni la simplicité d’administration. Votre catalogue reste la source de vérité : Scholara ne fait qu’en magnifier la présentation.</p>
    <div class="sp-grid-2">
      <div class="sp-card sp-reveal">
        <div class="sp-icon">🎯</div>
        <h3>Vision</h3>
        <p>Devenir la référence francophone des plateformes de lecture académique « premium by default ».</p>
      </div>
      <div class="sp-card sp-reveal">
        <div class="sp-icon" style="background:#ecfdf5;">💎</div>
        <h3>Valeurs</h3>
        <p>Clarté, accessibilité, respect des auteurs et transparence sur l’usage des données.</p>
      </div>
    </div>
  </section>

  
  <section class="sp-section">
    <h2 class="sp-h2">Équipe (aperçu)</h2>
    <p class="sp-sub">Une organisation agile entre produit, contenu et support.</p>
    <div class="sp-team">
      <?php foreach (array('Direction éditoriale', 'Ingénierie front', 'Design UX', 'Support lecteurs') as $role): ?>
      <div class="sp-team-card sp-reveal">
        <div class="sp-team-avatar"></div>
        <strong><?php echo e($role); ?></strong>
        <p style="color:var(--sp-muted);font-size:0.88rem;margin:8px 0 0;">Rôle clé dans la feuille de route Scholara.</p>
      </div>
      <?php endforeach; ?>
    </div>
  </section>

  <section class="sp-section">
    <h2 class="sp-h2">Catalogue </h2>
    <div class="sp-statbar sp-reveal">
      <div><b><?php echo $tb > 0 ? number_format($tb, 0, ',', ' ') : '—'; ?></b><span>titres indexés</span></div>
      <div><b><?php echo $tu > 0 ? number_format($tu, 0, ',', ' ') : '—'; ?></b><span>comptes membres</span></div>
      <div><b>24/7</b><span>disponibilité cible</span></div>
    </div>
  </section>


  <section class="sp-section sp-section--blush">
    <h2 class="sp-h2">Ils nous font confiance</h2>
    <p class="sp-sub">Étudiants, lecteurs et passionnés utilisent Scholara pour organiser et découvrir leurs lectures numériques.</p>
    <div class="sp-grid-2">
      <div class="sp-card sp-reveal"><p style="font-style:italic;margin:0 0 12px;">« Une plateforme simple et agréable pour organiser mes lectures universitaires. »</p><strong>—  Étudiante Master</strong></div>
      <div class="sp-card sp-reveal"><p style="font-style:italic;margin:0 0 12px;">« Le système de lecture en ligne est fluide et moderne. »</p><strong>— Doctorant</strong></div>
    </div>
  </section>

  <p style="text-align:center;padding-bottom:48px;">
    <a href="accueil.php" style="margin-left:16px;font-weight:600;">← Accueil</a>
  </p>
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
