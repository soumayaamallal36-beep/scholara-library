<?php
/**
 * Top navigation (Librinova-style) — full width, no sidebar duplication.
 * Expects: session started, config loaded, optional $lnNavActive (string).
 * Set $lnHeaderPublic = true for guests (login / register).
 */
if (!isset($lnNavActive)) {
    $lnNavActive = '';
}
$lnHeaderPublic = !empty($lnHeaderPublic);

if (!isset($_SESSION['scholara_cart']) || !is_array($_SESSION['scholara_cart'])) {
    $_SESSION['scholara_cart'] = array();
}
$lnCartCount = count(array_unique(array_map('intval', $_SESSION['scholara_cart'])));

$lnReadingHref = 'decouvrir.php';
$lnUserInitials = 'U';
$lnDisplayName = '';
if (function_exists('isLoggedIn') && isLoggedIn()) {
    $nm = isset($_SESSION['user_nom']) ? $_SESSION['user_nom'] : '';
    $lnDisplayName = $nm;
    $clean = preg_replace('/\s+/', '', $nm);
    $lnUserInitials = strtoupper(substr($clean, 0, 2));
    if ($lnUserInitials === '') {
        $lnUserInitials = 'U';
    }
    if (isset($pdo) && isset($_SESSION['user_id'])) {
        try {
            $st = $pdo->prepare(
                "SELECT b.id FROM user_books ub
                 INNER JOIN books b ON b.id = ub.book_id
                 WHERE ub.user_id = ? AND ub.status = 'reading'
                 ORDER BY ub.updated_at DESC LIMIT 1"
            );
            $st->execute(array((int) $_SESSION['user_id']));
            $rid = $st->fetchColumn();
            if ($rid) {
                $lnReadingHref = 'lecture.php?id=' . (int) $rid;
            }
        } catch (Exception $e) {
        }
    }
}
?>
<header class="ln-header<?php echo $lnHeaderPublic ? ' ln-header--public' : ''; ?>" id="lnSiteHeader">
  <div class="ln-header-inner">
    <button type="button" class="ln-mobile-toggle" id="lnNavToggle" aria-label="Menu">☰</button>
    <a class="ln-brand<?php echo $lnHeaderPublic ? ' ln-brand--serif' : ''; ?>" href="<?php echo $lnHeaderPublic ? 'accueil.php' : 'index.php'; ?>">
      <?php if ($lnHeaderPublic): ?>
      <span class="ln-brand-quote" aria-hidden="true">“</span>
      <?php else: ?>
      <span class="ln-brand-mark">📚</span>
      <?php endif; ?>
      <span><?php echo e(defined('APP_NAME') ? APP_NAME : 'Scholara'); ?></span>
    </a>
    <nav class="ln-nav" id="lnTopNav" aria-label="Navigation principale">
      <a class="<?php echo $lnNavActive === 'home' ? 'is-active' : ''; ?>" href="<?php echo $lnHeaderPublic ? 'accueil.php' : 'index.php'; ?>"><span class="ln-nav-home">⌂</span> Accueil</a>
      <a class="<?php echo $lnNavActive === 'lib' ? 'is-active' : ''; ?>" href="<?php echo $lnHeaderPublic ? 'accueil.php#showcase-librairie' : 'bibliotheque.php'; ?>">Librairie</a>
      <a class="<?php echo $lnNavActive === 'services' ? 'is-active' : ''; ?>" href="services.php">Services</a>
      <a class="<?php echo $lnNavActive === 'conseils' ? 'is-active' : ''; ?>" href="conseils.php">Conseils</a>
      <a class="<?php echo $lnNavActive === 'about' ? 'is-active' : ''; ?>" href="qui_sommes_nous.php">Qui sommes-nous ?</a>
      <a class="<?php echo $lnNavActive === 'contact' ? 'is-active' : ''; ?>" href="contact.php">Contact</a>
    </nav>
    <div class="ln-actions">
      <?php if ($lnHeaderPublic): ?>
        <a class="ln-btn ln-btn-ghost ln-btn--sm" href="login.php">Connexion</a>
        <a class="ln-btn ln-btn-primary ln-btn--sm ln-btn--pink" href="register.php">Inscription</a>
      <?php else: ?>
        <a class="ln-icon-btn" href="panier.php" title="Mon panier">🛒<?php if ($lnCartCount > 0): ?><span class="ln-badge"><?php echo (int) $lnCartCount; ?></span><?php endif; ?></a>
        <div class="ln-account-wrap" data-ln-dropdown>
          <button type="button" class="ln-account-btn" id="lnAccountBtn" aria-expanded="false" aria-haspopup="true" aria-label="Mon compte, menu utilisateur">
            <span class="ln-account-avatar" aria-hidden="true"><?php echo e($lnUserInitials); ?></span>
            <span class="ln-account-name"><?php echo e($lnDisplayName !== '' ? $lnDisplayName : 'Mon compte'); ?></span>
            <span class="ln-caret" aria-hidden="true">▾</span>
          </button>
          <div class="ln-dropdown-panel ln-dropdown-panel--right" role="menu" aria-labelledby="lnAccountBtn">
            <a role="menuitem" href="profil.php">Mon profil</a>
            <a role="menuitem" href="<?php echo e($lnReadingHref); ?>">Lecture en cours</a>
            <a role="menuitem" href="decouvrir.php">Découvrir</a>
            <a role="menuitem" href="importer.php">Importer</a>
            <div class="ln-dropdown-sep" role="presentation"></div>
            <a role="menuitem" class="ln-dropdown-danger" href="deconnexion.php">Déconnexion</a>
          </div>
        </div>
      <?php endif; ?>
    </div>
  </div>
</header>
<script>
(function () {
  var t = document.getElementById('lnNavToggle');
  var n = document.getElementById('lnTopNav');
  if (t && n) {
    t.addEventListener('click', function () { n.classList.toggle('is-open'); });
  }
  var head = document.getElementById('lnSiteHeader');
  if (head) {
    function onScroll() {
      if (window.scrollY > 32) head.classList.add('ln-header--scrolled');
      else head.classList.remove('ln-header--scrolled');
    }
    onScroll();
    window.addEventListener('scroll', onScroll, { passive: true });
  }
  function closeAllDd() {
    document.querySelectorAll('[data-ln-dropdown].is-open').forEach(function (w) {
      w.classList.remove('is-open');
      var b = w.querySelector('button[aria-expanded]');
      if (b) b.setAttribute('aria-expanded', 'false');
    });
  }
  document.querySelectorAll('[data-ln-dropdown]').forEach(function (wrap) {
    wrap.addEventListener('click', function (e) {
      e.stopPropagation();
    });
    var btn = wrap.querySelector('button');
    var panel = wrap.querySelector('.ln-dropdown-panel');
    if (!btn || !panel) return;
    btn.addEventListener('click', function (e) {
      e.stopPropagation();
      var open = wrap.classList.toggle('is-open');
      btn.setAttribute('aria-expanded', open ? 'true' : 'false');
      document.querySelectorAll('[data-ln-dropdown]').forEach(function (other) {
        if (other !== wrap) {
          other.classList.remove('is-open');
          var ob = other.querySelector('button[aria-expanded]');
          if (ob) ob.setAttribute('aria-expanded', 'false');
        }
      });
    });
  });
  document.addEventListener('click', function () { closeAllDd(); });
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') closeAllDd();
  });
})();
</script>
