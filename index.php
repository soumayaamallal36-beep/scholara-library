<?php
require_once 'config.php';
session_start();

function ln_book_cover($b) {
    if (!empty($b['cover_url'])) {
        return $b['cover_url'];
    }
    if (!empty($b['cover_image'])) {
        return $b['cover_image'];
    }
    return '';
}

function ln_pub_book_href($bookId) {
    return 'connexion.php?redirect=' . rawurlencode('book_details.php?id=' . (int)$bookId);
}

if (!isLoggedIn()) {
    $lnHeaderPublic = true;
    $lnNavActive = 'home';

    $stockImg = array(
        'https://images.unsplash.com/photo-1512820790803-83ca734da794?auto=format&fit=crop&w=500&q=85',
        'https://images.unsplash.com/photo-1481627834876-b7833c8d5578?auto=format&fit=crop&w=500&q=85',
        'https://images.unsplash.com/photo-1532012197267-da84d127e765?auto=format&fit=crop&w=500&q=85',
    );

    $featuredBooks = array();
    $latestBooks = array();
    try {
        $featuredBooks = $pdo->query('SELECT * FROM books ORDER BY rating DESC, created_at DESC LIMIT 12')->fetchAll();
    } catch (Exception $e) {
    }
    try {
        $latestBooks = $pdo->query('SELECT * FROM books ORDER BY created_at DESC LIMIT 10')->fetchAll();
    } catch (Exception $e) {
    }

    $totalBooks = 0;
    $totalUsers = 0;
    $totalCats = 0;
    try {
        $totalBooks = (int)$pdo->query('SELECT COUNT(*) FROM books')->fetchColumn();
    } catch (Exception $e) {
    }
    try {
        $totalUsers = (int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
    } catch (Exception $e) {
    }
    try {
        $totalCats = (int)$pdo->query('SELECT COUNT(*) FROM categories')->fetchColumn();
    } catch (Exception $e) {
    }

    $catsWithCount = array();
    try {
        $catsWithCount = $pdo->query(
            'SELECT c.*, COUNT(b.id) AS book_count FROM categories c
             LEFT JOIN books b ON (b.genre = c.name OR b.category_id = c.id)
             GROUP BY c.id ORDER BY c.sort_order, c.name'
        )->fetchAll();
    } catch (Exception $e) {
    }

    $hasPrice = false;
    try {
        foreach ($pdo->query('SHOW COLUMNS FROM books')->fetchAll(PDO::FETCH_ASSOC) as $col) {
            if ($col['Field'] === 'price') {
                $hasPrice = true;
            }
        }
    } catch (Exception $e) {
    }

    $carouselBooks = array();
    $seen = array();
    foreach (array_merge($featuredBooks, $latestBooks) as $row) {
        $id = (int)$row['id'];
        if (isset($seen[$id])) {
            continue;
        }
        $seen[$id] = true;
        $carouselBooks[] = $row;
        if (count($carouselBooks) >= 12) {
            break;
        }
    }
    while (count($carouselBooks) < 6) {
        $carouselBooks[] = array(
            'id' => 0,
            'title' => 'Scholara',
            'author' => 'Catalogue',
            'rating' => 5,
            '_stock' => $stockImg[count($carouselBooks) % 3],
        );
    }

    $floatDeck = array_slice($carouselBooks, 0, 5);
    $si = 0;
    foreach ($floatDeck as &$fd) {
        if (ln_book_cover($fd) === '' && empty($fd['_stock'])) {
            $fd['_stock'] = $stockImg[$si++ % 3];
        }
    }
    unset($fd);

    $gridShowcase = array_merge(array_slice($featuredBooks, 0, 6), array_slice($latestBooks, 0, 6));
    $seen2 = array();
    $gridShowcase = array_values(array_filter($gridShowcase, function ($row) use (&$seen2) {
        $id = (int)$row['id'];
        if (isset($seen2[$id])) {
            return false;
        }
        $seen2[$id] = true;
        return true;
    }));
    if (count($gridShowcase) < 4) {
        $gridShowcase = $carouselBooks;
    }

    $testimonialsPublic = array(
        array('q' => '« Une interface digne des grandes librairies numériques. »', 'n' => 'Camille — Bibliothécaire'),
        array('q' => '« Le catalogue se met à jour automatiquement depuis l’admin. »', 'n' => 'Omar — Éditorial'),
        array('q' => '« Lecture fluide sur mobile et bureau. »', 'n' => 'Léa — Doctorante'),
    );

    $partnerImages = array(
        array('src' => 'https://images.unsplash.com/photo-1590602847861-f357a9332bbc?auto=format&fit=crop&w=260&q=80', 'alt' => 'Média'),
        array('src' => 'https://images.unsplash.com/photo-1503676260728-1c00da094a0b?auto=format&fit=crop&w=260&q=80', 'alt' => 'Éducation'),
        array('src' => 'https://images.unsplash.com/photo-1521587760476-6c12a4b0402b?auto=format&fit=crop&w=260&q=80', 'alt' => 'Recherche'),
        array('src' => 'https://images.unsplash.com/photo-1519682337058-a94d519337bc?auto=format&fit=crop&w=260&q=80', 'alt' => 'Livres'),
    );

    $u1 = 'https://images.unsplash.com/photo-1455390581882-5ffd309a568e?auto=format&fit=crop&w=900&q=85';
    $u2 = 'https://images.unsplash.com/photo-1544947950-fa07a98d237f?auto=format&fit=crop&w=900&q=85';
    $u3 = 'https://images.unsplash.com/photo-1522071820081-009f0129c71c?auto=format&fit=crop&w=900&q=85';
    $uP = 'https://images.unsplash.com/photo-1494790108755-2616b612b786?auto=format&fit=crop&w=600&q=85';
    $uB = 'https://images.unsplash.com/photo-1524995997940-f811a1b081cc?auto=format&fit=crop&w=1600&q=80';

    include __DIR__ . '/includes/home_public_landing.php';
    exit;
}

requireLogin();

$userName = isset($_SESSION['user_nom']) ? $_SESSION['user_nom'] : '';
$userId   = (int)$_SESSION['user_id'];

$stmtStats = $pdo->prepare("
    SELECT
        SUM(CASE WHEN status='reading' THEN 1 ELSE 0 END) AS en_cours,
        SUM(CASE WHEN status='done' THEN 1 ELSE 0 END) AS termines,
        SUM(CASE WHEN status='wish' THEN 1 ELSE 0 END) AS favoris,
        COUNT(*) AS total,
        SUM(b.pages * ub.progress / 100) AS pages_lues
    FROM user_books ub
    JOIN books b ON b.id = ub.book_id
    WHERE ub.user_id = ?
");
$stmtStats->execute(array($userId));
$stats = $stmtStats->fetch();

$stmtReading = $pdo->prepare("
    SELECT b.*, ub.progress, ub.status
    FROM user_books ub
    JOIN books b ON b.id = ub.book_id
    WHERE ub.user_id = ? AND ub.status = 'reading'
    ORDER BY ub.updated_at DESC
    LIMIT 6
");
$stmtReading->execute(array($userId));
$readingBooks = $stmtReading->fetchAll();

$stmtReco = $pdo->prepare("
    SELECT b.*
    FROM books b
    WHERE b.id NOT IN (
        SELECT book_id FROM user_books WHERE user_id = ?
    )
    ORDER BY b.rating DESC
    LIMIT 8
");
$stmtReco->execute(array($userId));
$recoBooks = $stmtReco->fetchAll();

$stmtFeatured = $pdo->query("SELECT * FROM books ORDER BY rating DESC, created_at DESC LIMIT 8");
$featuredBooks = $stmtFeatured ? $stmtFeatured->fetchAll() : array();

$stmtLatest = $pdo->query("SELECT * FROM books ORDER BY created_at DESC LIMIT 8");
$latestBooks = $stmtLatest ? $stmtLatest->fetchAll() : array();

$totalCatalog = (int)$pdo->query("SELECT COUNT(*) FROM books")->fetchColumn();
$totalMembers = (int)$pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();

$stmtAnno = $pdo->prepare("
    SELECT a.*, b.title AS book_title
    FROM annotations a
    JOIN books b ON b.id = a.book_id
    WHERE a.user_id = ?
    ORDER BY a.created_at DESC
    LIMIT 3
");
$stmtAnno->execute(array($userId));
$annotations = $stmtAnno->fetchAll();

$testimonials = array(
    array('q' => '« Une interface claire, des recommandations pertinentes et une lecture fluide sur mobile. »', 'n' => 'Aya — Master Lettres'),
    array('q' => '« Enfin une bibliothèque académique qui ressemble à une vraie librairie en ligne. »', 'n' => 'Mehdi — Ingénieur'),
    array('q' => '« Les filtres par rayon et la progression de lecture m’aident à tenir mon rythme. »', 'n' => 'Inès — Doctorante'),
);

$activePage = 'dashboard';
$lnNavActive = 'home';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Accueil — <?php echo e(defined('SITE_NAME') ? SITE_NAME : 'Scholara'); ?></title>
<link rel="stylesheet" href="css/stylee.css">
<link rel="stylesheet" href="css/librinova-user.css">
<style>
.modal-overlay { display:none; position:fixed; inset:0; background:rgba(0,0,0,0.65); z-index:9999; align-items:center; justify-content:center; }
.modal-overlay.is-open { display:flex; }
.modal-content { background:#fff; padding:28px; border-radius:18px; width:92%; max-width:460px; position:relative; box-shadow:0 18px 50px rgba(0,0,0,0.25); max-height:88vh; overflow:auto; }
.close-modal { position:absolute; top:10px; right:14px; font-size:26px; border:none; background:none; cursor:pointer; color:#94a3b8; }
</style>
</head>
<body class="ln-store">
<?php include 'includes/librinova_header.php'; ?>

<div class="ln-page-wrap">
<div class="main">
  <div class="content-area ln-content">

    <section class="ln-hero">
      <div class="ln-hero-grid">
        <div>
          <div class="ln-kicker">Bonjour <?php echo e($userName); ?></div>
          <h1>Votre salon de lecture numérique</h1>
          <p>Retrouvez vos titres en cours, explorez le catalogue mis à jour depuis l’administration et poursuivez votre progression en un clic.</p>
          <div class="ln-hero-cta">
            <?php if (!empty($readingBooks)): ?>
              <a class="ln-btn ln-btn-primary" href="lecture.php?id=<?php echo (int)$readingBooks[0]['id']; ?>">Reprendre la lecture</a>
            <?php endif; ?>
            <a class="ln-btn ln-btn-ghost" href="bibliotheque.php" style="border-color:rgba(255,255,255,0.35);color:#fff;">Parcourir la librairie</a>
            <a class="ln-btn ln-btn-ghost" href="decouvrir.php" style="border-color:rgba(255,255,255,0.35);color:#fff;">Découvrir</a>
          </div>
        </div>
        <div class="ln-hero-panel">
          <strong style="font-size:1rem;">Vos indicateurs</strong>
          <div class="ln-stat-row">
            <div class="ln-stat"><b><?php echo isset($stats['termines']) ? (int)$stats['termines'] : 0; ?></b><span>Lus</span></div>
            <div class="ln-stat"><b><?php echo isset($stats['en_cours']) ? (int)$stats['en_cours'] : 0; ?></b><span>En cours</span></div>
            <div class="ln-stat"><b><?php echo isset($stats['pages_lues']) ? (int)$stats['pages_lues'] : 0; ?></b><span>Pages</span></div>
          </div>
          <p style="margin-top:14px;font-size:0.82rem;color:rgba(255,255,255,0.6);">Catalogue synchronisé : <?php echo (int)$totalCatalog; ?> titres indexés pour la communauté.</p>
        </div>
      </div>
    </section>

    <div class="ln-section-head">
      <h2>À la une du catalogue</h2>
      <a class="ln-link" href="bibliotheque.php">Toute la librairie →</a>
    </div>
    <div class="ln-grid-books">
      <?php foreach ($featuredBooks as $b):
        $cv = ln_book_cover($b);
        $cc = isset($b['cover_color']) ? $b['cover_color'] : '#1e1b4b';
      ?>
        <a class="ln-card-book" href="book_details.php?id=<?php echo (int)$b['id']; ?>">
          <div class="ln-cover">
            <?php if ($cv !== ''): ?><img src="<?php echo e($cv); ?>" alt=""><?php else: ?>
              <div class="ln-cover-fallback" style="background:linear-gradient(160deg,<?php echo e($cc); ?> 0%,#000 100%);">
                <strong><?php echo e($b['title']); ?></strong><em><?php echo e($b['author']); ?></em>
              </div>
            <?php endif; ?>
            <span class="ln-chip">Sélection</span>
          </div>
          <div class="ln-card-body">
            <div class="ln-card-title"><?php echo e($b['title']); ?></div>
            <div class="ln-card-author"><?php echo e($b['author']); ?></div>
            <div class="ln-card-meta"><span class="ln-stars">★ <?php echo number_format((float)$b['rating'], 1); ?></span><span><?php echo e($b['genre']); ?></span></div>
          </div>
        </a>
      <?php endforeach; ?>
    </div>

    <?php if (!empty($readingBooks)): ?>
    <div class="ln-section-head">
      <h2>En cours de lecture</h2>
      <a class="ln-link" href="bibliotheque.php">Ma bibliothèque →</a>
    </div>
    <div class="ln-grid-books">
      <?php foreach ($readingBooks as $b):
        $cv = ln_book_cover($b);
        $cc = isset($b['cover_color']) ? $b['cover_color'] : '#1e1b4b';
      ?>
        <a class="ln-card-book" href="lecture.php?id=<?php echo (int)$b['id']; ?>">
          <div class="ln-cover">
            <?php if ($cv !== ''): ?><img src="<?php echo e($cv); ?>" alt=""><?php else: ?>
              <div class="ln-cover-fallback" style="background:linear-gradient(160deg,<?php echo e($cc); ?> 0%,#000 100%);">
                <strong><?php echo e($b['title']); ?></strong><em><?php echo e($b['author']); ?></em>
              </div>
            <?php endif; ?>
            <span class="ln-chip"><?php echo (int)$b['progress']; ?>%</span>
          </div>
          <div class="ln-card-body">
            <div class="ln-card-title"><?php echo e($b['title']); ?></div>
            <div class="ln-card-author"><?php echo e($b['author']); ?></div>
            <div class="ln-card-meta"><span>Continuer</span><span class="ln-stars">→</span></div>
          </div>
        </a>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <div class="ln-section-head">
      <h2>Nouveautés &amp; derniers ajouts</h2>
      <a class="ln-link" href="decouvrir.php">Explorer →</a>
    </div>

  
    <div class="ln-grid-books">
      <?php foreach ($latestBooks as $b):
        $cv = ln_book_cover($b);
        $cc = isset($b['cover_color']) ? $b['cover_color'] : '#1e1b4b';
      ?>
        <a class="ln-card-book" href="book_details.php?id=<?php echo (int)$b['id']; ?>">
          <div class="ln-cover">
            <?php if ($cv !== ''): ?><img src="<?php echo e($cv); ?>" alt=""><?php else: ?>
              <div class="ln-cover-fallback" style="background:linear-gradient(160deg,<?php echo e($cc); ?> 0%,#000 100%);">
                <strong><?php echo e($b['title']); ?></strong><em><?php echo e($b['author']); ?></em>
              </div>
            <?php endif; ?>
          </div>
          <div class="ln-card-body">
            <div class="ln-card-title"><?php echo e($b['title']); ?></div>
            <div class="ln-card-author"><?php echo e($b['author']); ?></div>
            <div class="ln-card-meta"><span class="ln-stars">★ <?php echo number_format((float)$b['rating'], 1); ?></span><span><?php echo e($b['genre']); ?></span></div>
          </div>
        </a>
      <?php endforeach; ?>
    </div>

    <?php if (!empty($recoBooks)): ?>
    <div class="ln-section-head">
      <h2>Recommandations pour vous</h2>
      <span style="color:var(--ln-muted);font-weight:600;font-size:0.88rem;">Basé sur votre bibliothèque</span>
    </div>
    <div class="ln-grid-books">
      <?php foreach ($recoBooks as $b):
        $cv = ln_book_cover($b);
        $cc = isset($b['cover_color']) ? $b['cover_color'] : '#1e1b4b';
      ?>
        <div class="ln-card-book" style="cursor:pointer;" onclick="openModal(<?php echo (int)$b['id']; ?>)">
          <div class="ln-cover">
            <?php if ($cv !== ''): ?><img src="<?php echo e($cv); ?>" alt=""><?php else: ?>
              <div class="ln-cover-fallback" style="background:linear-gradient(160deg,<?php echo e($cc); ?> 0%,#000 100%);">
                <strong><?php echo e($b['title']); ?></strong><em><?php echo e($b['author']); ?></em>
              </div>
            <?php endif; ?>
            <span class="ln-chip">Reco</span>
          </div>
          <div class="ln-card-body">
            <div class="ln-card-title"><?php echo e($b['title']); ?></div>
            <div class="ln-card-author"><?php echo e($b['author']); ?></div>
            <div class="ln-card-meta"><span class="ln-stars">★ <?php echo number_format((float)$b['rating'], 1); ?></span><span><?php echo e($b['genre']); ?></span></div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <div class="ln-section-head">
      <h2>Chiffres &amp; confiance</h2>
    </div>
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:16px;margin-bottom:28px;">
      <div style="background:#fff;border:1px solid var(--ln-line);border-radius:var(--ln-radius);padding:22px;">
        <div style="font-size:2rem;font-weight:800;color:var(--ln-accent);"><?php echo (int)$totalCatalog; ?></div>
        <div style="color:var(--ln-muted);font-weight:600;margin-top:6px;">Titres indexés</div>
      </div>
      <div style="background:#fff;border:1px solid var(--ln-line);border-radius:var(--ln-radius);padding:22px;">
        <div style="font-size:2rem;font-weight:800;color:var(--ln-accent);"><?php echo (int)$totalMembers; ?></div>
        <div style="color:var(--ln-muted);font-weight:600;margin-top:6px;">Membres</div>
      </div>
      <div style="background:#fff;border:1px solid var(--ln-line);border-radius:var(--ln-radius);padding:22px;">
        <div style="font-size:2rem;font-weight:800;color:var(--ln-accent);"><?php echo isset($stats['favoris']) ? (int)$stats['favoris'] : 0; ?></div>
        <div style="color:var(--ln-muted);font-weight:600;margin-top:6px;">Vos favoris</div>
      </div>
    </div>

    <div class="ln-section-head">
      <h2>Témoignages</h2>
      <a class="ln-link" href="qui_sommes_nous.php">Notre mission →</a>
    </div>
    <div class="ln-testimonials">
      <?php foreach ($testimonials as $t): ?>
        <blockquote class="ln-quote"><?php echo e($t['q']); ?><footer><?php echo e($t['n']); ?></footer></blockquote>
      <?php endforeach; ?>
    </div>

    <?php if (!empty($annotations)): ?>
    <div class="ln-section-head"><h2>Annotations récentes</h2></div>
    <div style="display:grid;gap:12px;">
      <?php foreach ($annotations as $a): ?>
        <div style="background:#fff;border:1px solid var(--ln-line);border-radius:var(--ln-radius);padding:16px;">
          <div style="font-weight:800;font-size:0.9rem;"><?php echo e($a['book_title']); ?></div>
          <div style="margin-top:8px;color:var(--ln-muted);font-size:0.92rem;"><?php echo e($a['text']); ?></div>
        </div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>

  </div>
</div>
</div>

<div id="bookModal" class="modal-overlay">
  <div class="modal-content">
    <button type="button" class="close-modal" onclick="closeBookModal()" aria-label="Fermer">×</button>
    <div id="modalBody"></div>
  </div>
</div>
<div class="toast" id="toast"><span id="t-icon">✅</span><span id="t-msg"></span></div>

<?php include 'includes/librinova_footer.php'; ?>

<script src="js/main.js"></script>
<script>
function openModal(bookId) {
    var modal = document.getElementById('bookModal');
    var body = document.getElementById('modalBody');
    modal.classList.add('is-open');
    body.innerHTML = '<p style="padding:20px;text-align:center;">Chargement...</p>';
    fetch('api/get_book_details.php?id=' + bookId)
        .then(function (res) { return res.json(); })
        .then(function (data) {
            if (data.error) {
                body.innerHTML = '<p style="color:#b91c1c;padding:16px;">' + data.error + '</p>';
                return;
            }
            var reviewsHtml = '';
            if (data.reviews && data.reviews.length > 0) {
                reviewsHtml = '<div style="margin-top:16px;border-top:1px solid #e5e7eb;padding-top:12px;max-height:200px;overflow:auto;">';
                reviewsHtml += '<h3 style="font-size:15px;margin-bottom:10px;">Avis des lecteurs</h3>';
                data.reviews.forEach(function (rev) {
                    reviewsHtml += '<div style="background:#f8fafc;padding:10px;border-radius:10px;margin-bottom:8px;border-left:3px solid #1a56c4;">';
                    reviewsHtml += '<div style="display:flex;justify-content:space-between;font-size:12px;"><strong>' + rev.nom_complet + '</strong><span style="color:#c9a24d;">' + '★'.repeat(parseInt(rev.rating, 10) || 0) + '</span></div>';
                    reviewsHtml += '<p style="font-size:13px;margin:6px 0 0;font-style:italic;">"' + rev.comment + '"</p></div>';
                });
                reviewsHtml += '</div>';
            } else {
                reviewsHtml = '<p style="font-size:12px;color:#94a3b8;margin-top:12px;">Aucun avis validé pour le moment.</p>';
            }
            var formHtml = '<div style="margin-top:18px;padding-top:16px;border-top:1px dashed #e5e7eb;">';
            formHtml += '<h3 style="margin-bottom:12px;font-size:15px;">Laisser un avis</h3>';
            formHtml += '<select id="rev-rating" style="width:100%;padding:10px;border-radius:10px;border:1px solid #e5e7eb;margin-bottom:10px;">';
            formHtml += '<option value="5">5 / 5</option><option value="4">4 / 5</option><option value="3">3 / 5</option><option value="2">2 / 5</option><option value="1">1 / 5</option></select>';
            formHtml += '<textarea id="rev-comment" placeholder="Votre avis..." style="width:100%;min-height:80px;padding:10px;border-radius:10px;border:1px solid #e5e7eb;font:inherit;"></textarea>';
            formHtml += '<button type="button" onclick="submitReview(' + bookId + ')" style="width:100%;margin-top:10px;padding:12px;background:#1a56c4;color:#fff;border:none;border-radius:10px;font-weight:700;cursor:pointer;">Envoyer</button>';
            formHtml += '<p id="reviewStatus" style="margin-top:10px;text-align:center;font-size:13px;"></p></div>';
            body.innerHTML = '<h2 style="font-size:1.25rem;margin-bottom:6px;">' + data.title + '</h2>';
            body.innerHTML += '<p style="color:#64748b;font-size:14px;">Par ' + data.author + '</p>';
            body.innerHTML += '<p style="margin-top:14px;line-height:1.55;font-size:14px;color:#334155;">' + (data.description || 'Pas de description.') + '</p>';
            body.innerHTML += reviewsHtml + formHtml;
        })
        .catch(function () {
            body.innerHTML = '<p style="color:#b91c1c;padding:16px;">Erreur de chargement.</p>';
        });
}
function closeBookModal() {
    document.getElementById('bookModal').classList.remove('is-open');
}
document.getElementById('bookModal').addEventListener('click', function (e) {
    if (e.target === this) closeBookModal();
});
async function submitReview(bookId) {
    var rating = document.getElementById('rev-rating').value;
    var comment = document.getElementById('rev-comment').value;
    var statusText = document.getElementById('reviewStatus');
    if (!comment.trim()) { alert("Merci d'écrire un petit commentaire."); return; }
    statusText.textContent = 'Envoi en cours...';
    try {
        var res = await fetch('api/add_review.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ book_id: bookId, rating: rating, comment: comment })
        });
        var data = await res.json();
        if (data.success) {
            statusText.innerHTML = "<span style='color:#15803d'>Avis envoyé — validation admin.</span>";
            document.getElementById('rev-comment').value = '';
            setTimeout(closeBookModal, 1800);
        } else {
            statusText.innerHTML = "<span style='color:#b91c1c'>" + (data.error || 'Erreur') + '</span>';
        }
    } catch (e) {
        statusText.textContent = 'Erreur réseau.';
    }
}
</script>
</body>
</html>
