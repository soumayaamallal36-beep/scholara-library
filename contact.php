<?php
require_once 'config.php';
session_start();
$sent = false;
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = isset($_POST['name']) ? trim($_POST['name']) : '';
    $email = isset($_POST['email']) ? trim($_POST['email']) : '';
    $subject = isset($_POST['subject']) ? trim($_POST['subject']) : '';
    $message = isset($_POST['message']) ? trim($_POST['message']) : '';
    
    if ($name === '' || $email === '' || $message === '') {
        $error = 'Merci de remplir au moins votre nom, votre e-mail et votre message.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Adresse e-mail invalide.';
    } else {
        // ⚙️ Hna fin zdna l-hifd f la base de données direct
        try {
            $stmt = $pdo->prepare("INSERT INTO contacts (name, email, subject, message, created_at) VALUES (?, ?, ?, ?, NOW())");
            $stmt->execute([$name, $email, $subject, $message]);
            $sent = true;
        } catch (Exception $e) {
            $error = 'Erreur technique lors de l\'envoi. Réessayez plus tard.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Contact — <?php echo e(defined('SITE_NAME') ? SITE_NAME : 'Scholara'); ?></title>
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
    <a href="qui_sommes_nous.php">Qui sommes-nous</a>
    <a href="contact.php"><strong>Contact</strong></a>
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
    <span class="sp-kicker">Équipe &amp; support</span>
    <h1>Parlons de votre projet éditorial</h1>
    <p class="sp-lead">Une question sur la plateforme, une demande de démonstration ou un partenariat : notre équipe répond dans les meilleurs délais.</p>
  </div>
</section>

<div class="sp-wrap">
  <div class="sp-grid-2">
    <div>
      <h2 class="sp-h2">Coordonnées</h2>
      <p class="sp-sub">Scholara est une librairie numérique pensée pour les universités, éditeurs et communautés de lecteurs exigeants.</p>
      <div class="sp-card" style="margin-bottom:16px;">
        <div class="sp-icon" style="background:#ecfdf5;">✉️</div>
        <h3>E-mail</h3>
        <p><a href="mailto:contact@scholara.ma">soumaya@scholara.ma</a><br><a href="mailto:support@scholara.ma">siham@scholara.ma</a></p>
      </div>
      <div class="sp-card" style="margin-bottom:16px;">
        <div class="sp-icon" style="background:#fff7ed;">📞</div>
        <h3>Téléphone</h3>
        <p>+212 5 69 88 72 37<br><small style="color:var(--sp-muted);">Lun–Ven, 9h–18h (GMT+1)</small></p>
      </div>
      <div class="sp-card">
        <div class="sp-icon" style="background:#ede9fe;">📍</div>
        <h3>Adresse</h3>
        <p>Scholara — Campus Innovation<br>Ouarzazate <br>Maroc</p>
      </div>
      <p style="margin-top:20px;font-weight:600;">Réseaux</p>
      <p style="color:var(--sp-muted);font-size:0.95rem;">
        <a href="#">LinkedIn</a> · <a href="#">Instagram</a> · <a href="#">YouTube</a>
      </p>
    </div>
    <div>
      <h2 class="sp-h2">Formulaire</h2>
      <?php if ($error): ?>
        <p style="color:#b91c1c;font-weight:600;"><?php echo e($error); ?></p>
      <?php endif; ?>
      <?php if ($sent && !$error): ?>
        <div class="sp-card" style="border-color:rgba(13,148,136,0.35);">
          <p style="margin:0;font-weight:700;color:var(--sp-accent2);">Merci ! Votre message a bien été enregistré. Nous vous répondrons très bientôt.</p>
        </div>
      <?php else: ?>
      <form class="sp-form sp-card" method="post" action="contact.php">
        <label for="name">Nom complet</label>
        <input type="text" id="name" name="name" required value="<?php echo e(isset($_POST['name']) ? $_POST['name'] : ''); ?>">
        <label for="email">E-mail</label>
        <input type="email" id="email" name="email" required value="<?php echo e(isset($_POST['email']) ? $_POST['email'] : ''); ?>">
        <label for="subject">Sujet</label>
        <input type="text" id="subject" name="subject" value="<?php echo e(isset($_POST['subject']) ? $_POST['subject'] : ''); ?>">
        <label for="message">Message</label>
        <textarea id="message" name="message" rows="5" required><?php echo e(isset($_POST['message']) ? $_POST['message'] : ''); ?></textarea>
        <button type="submit" class="sp-btn">Envoyer</button>
      </form>
      <?php endif; ?>
    </div>
  </div>

  <section class="sp-section">
    <h2 class="sp-h2">Carte</h2>
    <div class="sp-map"><iframe src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d1952.9002230186475!2d-6.94129965647945!3d30.943846618494838!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0xdbb1a8f2d53f7d9%3A0x4fe7a21857d8b6b7!2sFacult%C3%A9%20Polydisciplinaire%20de%20Ouarzazate!5e0!3m2!1sfr!2sma!4v1778698297243!5m2!1sfr!2sma" width="600" height="450" style="border:0;" allowfullscreen="" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe></div>
  </section>

  <section class="sp-section sp-section--tint">
    <h2 class="sp-h2">FAQ rapide</h2>
    <div class="sp-faq">
      <details class="sp-reveal"><summary>Délai de réponse ?</summary><p style="margin:10px 0 0;color:var(--sp-muted);">Sous 48h ouvrées pour la plupart des demandes.</p></details>
      <details class="sp-reveal"><summary>Support technique ?</summary><p style="margin:10px 0 0;color:var(--sp-muted);">Écrivez à support@scholara.ma avec captures d’écran et navigateur utilisé.</p></details>
      <details class="sp-reveal"><summary>Partenariats éditoriaux ?</summary><p style="margin:10px 0 0;color:var(--sp-muted);">Indiquez votre catalogue et vos volumes dans le formulaire.</p></details>
    </div>
  </section>
</div>

<script>
(function () {
  var els = document.querySelectorAll('.sp-reveal');
  if (!('IntersectionObserver' in window)) {
    els.forEach(function (el) { el.classList.add('is-in'); });
    return;
  }
  var obs = new IntersectionObserver(function (entries) {
    entries.forEach(function (en) {
      if (en.isIntersecting) {
        en.target.classList.add('is-in');
        obs.unobserve(en.target);
      }
    });
  }, { threshold: 0.1 });
  els.forEach(function (el) { obs.observe(el); });
})();
</script>
</body>
</html>
