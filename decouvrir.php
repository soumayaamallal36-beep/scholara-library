<?php
require_once 'config.php';
session_start();
requireLogin();

$genre  = isset($_GET['genre']) ? $_GET['genre'] : '';
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$userId = (int)$_SESSION['user_id'];

$where  = '1=1';
$params = array();
if ($genre !== '') {
    $where .= ' AND b.genre = ?';
    $params[] = $genre;
}
if ($search !== '') {
    $where .= ' AND (b.title LIKE ? OR b.author LIKE ? OR b.genre LIKE ?)';
    $like = '%' . $search . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}

$sql = "
    SELECT b.*, ub.status AS user_status
    FROM books b
    LEFT JOIN user_books ub ON ub.book_id = b.id AND ub.user_id = ?
    WHERE $where
    ORDER BY b.rating DESC, b.created_at DESC
    LIMIT 60
";
array_unshift($params, $userId);
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$books = $stmt->fetchAll();

$genres = $pdo->query("SELECT DISTINCT genre FROM books WHERE genre IS NOT NULL AND genre != '' ORDER BY genre")->fetchAll(PDO::FETCH_COLUMN);

$catStats = (int)$pdo->query("SELECT COUNT(*) FROM books")->fetchColumn();

$categoryRows = $pdo->query("SELECT id, name, icon, sort_order FROM categories ORDER BY sort_order, name")->fetchAll();
$countByGenre = array();
$gc = $pdo->query("SELECT genre, COUNT(*) AS c FROM books WHERE genre IS NOT NULL AND genre != '' GROUP BY genre");
foreach ($gc->fetchAll() as $r) {
    $countByGenre[$r['genre']] = (int)$r['c'];
}

$activePage = 'discover';
$lnNavActive = 'home';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Découvrir — <?php echo e(defined('APP_NAME') ? APP_NAME : 'Scholara'); ?></title>
<link rel="stylesheet" href="css/stylee.css">
<link rel="stylesheet" href="css/librinova-user.css">
</head>
<body class="ln-store">
<?php include 'includes/librinova_header.php'; ?>

<div class="ln-page-wrap">
<div class="main">
  <div class="content-area ln-content">

    <section class="ln-hero">
      <div class="ln-hero-grid">
        <div>
          <div class="ln-kicker">Catalogue vivant</div>
          <h1>Une librairie numérique pensée pour la lecture longue</h1>
          <p>Parcourez <?php echo (int)$catStats; ?> titres synchronisés avec votre espace : favoris, emprunts virtuels et recommandations basées sur votre bibliothèque.</p>
          <div class="ln-hero-cta">
            <a class="ln-btn ln-btn-primary" href="bibliotheque.php">Ouvrir la librairie</a>
            <a class="ln-btn ln-btn-ghost" href="index.php" style="border-color:rgba(255,255,255,0.35);color:#fff;">Tableau de bord</a>
          </div>
        </div>
        <div class="ln-hero-panel">
          <strong style="font-size:1rem;">Recherche rapide</strong>
          <p style="margin:10px 0 14px;font-size:0.88rem;color:rgba(255,255,255,0.65);">Titre, auteur ou catégorie — résultats dans la grille ci‑dessous.</p>
          <div class="ln-search-lg" style="position:relative;">
            <span>🔍</span>
            <input type="text" id="discSearch" placeholder="Ex. Deep Learning, Zola…" value="<?php echo e($search); ?>" style="padding-left:44px;background:rgba(0,0,0,0.25);border-color:rgba(255,255,255,0.2);color:#fff;">
          </div>
          <div class="ln-stat-row">
            <div class="ln-stat"><b><?php echo (int)$catStats; ?></b><span>Titres</span></div>
            <div class="ln-stat"><b><?php echo count($genres); ?></b><span>Genres</span></div>
            <div class="ln-stat"><b>24/7</b><span>Lecture</span></div>
          </div>
        </div>
      </div>
    </section>

    <div class="ln-section-head">
      <h2>Rayons &amp; catégories</h2>
      <a class="ln-link" href="bibliotheque.php">Voir la librairie complète →</a>
    </div>
    <div class="ln-cats" style="margin-bottom:8px;">
      <?php foreach ($categoryRows as $cat): ?>
        <?php
          $nm = $cat['name'];
          $cnt = isset($countByGenre[$nm]) ? (int)$countByGenre[$nm] : 0;
        ?>
        <div class="ln-cat" role="link" tabindex="0" onclick="location.href='bibliotheque.php?category=<?php echo urlencode($nm); ?>'" onkeydown="if(event.key==='Enter')location.href='bibliotheque.php?category=<?php echo urlencode($nm); ?>'">
          <div class="ic"><?php echo $cat['icon'] ? e($cat['icon']) : '📚'; ?></div>
          <strong><?php echo e($nm); ?></strong>
          <span><?php echo $cnt; ?> titre(s)</span>
        </div>
      <?php endforeach; ?>
    </div>

    <?php if ($genres): ?>
    <div class="ln-filters" style="margin-top:22px;">
      <button type="button" class="ln-pill <?php echo $genre === '' ? 'is-on' : ''; ?>" onclick="location.href='decouvrir.php<?php echo $search !== '' ? '?search=' . urlencode($search) : ''; ?>'">Tous</button>
      <?php foreach ($genres as $g): ?>
        <button type="button" class="ln-pill <?php echo $genre === $g ? 'is-on' : ''; ?>" onclick="location.href='decouvrir.php?genre=<?php echo urlencode($g); ?><?php echo $search !== '' ? '&search=' . urlencode($search) : ''; ?>'"><?php echo e($g); ?></button>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <div class="ln-section-head">
      <h2><?php echo $search !== '' ? 'Résultats' : 'Sélection &amp; tendances'; ?></h2>
      <span style="color:var(--ln-muted);font-weight:600;font-size:0.88rem;"><?php echo count($books); ?> ouvrage(s)</span>
    </div>

    <?php if (empty($books)): ?>
      <div style="text-align:center;padding:56px 20px;color:var(--ln-muted);background:#fff;border:1px solid var(--ln-line);border-radius:var(--ln-radius-lg);">
        <div style="font-size:2.4rem;margin-bottom:10px;">🔍</div>
        <p style="font-weight:700;color:var(--ln-ink);">Aucun livre pour cette recherche</p>
        <p style="margin-top:8px;">Élargissez les filtres ou ajoutez des titres depuis l’administration.</p>
      </div>
    <?php else: ?>
      <div class="ln-grid-books">
        <?php foreach ($books as $b):
          $cover = '';
          if (!empty($b['cover_url'])) {
              $cover = $b['cover_url'];
          } elseif (!empty($b['cover_image'])) {
              $cover = $b['cover_image'];
          }
          $cc = isset($b['cover_color']) ? $b['cover_color'] : '#1e1b4b';
        ?>
          <div class="ln-card-book" onclick="openDiscoverModal(<?php echo (int)$b['id']; ?>)">
            <div class="ln-cover">
              <?php if ($cover !== ''): ?>
                <img src="<?php echo e($cover); ?>" alt="">
              <?php else: ?>
                <div class="ln-cover-fallback" style="background:linear-gradient(160deg,<?php echo e($cc); ?> 0%,#0a0a0a 100%);">
                  <strong><?php echo e($b['title']); ?></strong>
                  <em><?php echo e($b['author']); ?></em>
                </div>
              <?php endif; ?>
              <?php if (!empty($b['user_status'])): ?>
                <span class="ln-chip"><?php echo $b['user_status'] === 'done' ? 'Lu' : ($b['user_status'] === 'reading' ? 'En cours' : 'Liste'); ?></span>
              <?php endif; ?>
            </div>
            <div class="ln-card-body">
              <div class="ln-card-title"><?php echo e($b['title']); ?></div>
              <div class="ln-card-author"><?php echo e($b['author']); ?></div>
              <div class="ln-card-meta">
                <span class="ln-stars">★ <?php echo number_format((float)$b['rating'], 1); ?></span>
                <span><?php echo e($b['genre']); ?></span>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

  </div>
</div>
</div>

<div class="overlay" id="overlay" onclick="if(event.target===this)closeModal()">
  <div class="modal-box" id="modal-box"></div>
</div>
<div class="toast" id="toast"><span id="t-icon">✅</span><span id="t-msg"></span></div>

<?php include 'includes/librinova_footer.php'; ?>

<script src="js/main.js"></script>
<script>
  document.getElementById('discSearch').addEventListener('keydown', function (e) {
    if (e.key === 'Enter' && this.value.trim()) {
      location.href = 'decouvrir.php?search=' + encodeURIComponent(this.value.trim());
    }
  });

  function closeModal() {
    document.getElementById('overlay').classList.remove('open');
  }

  function openDiscoverModal(bookId) {
    document.getElementById('overlay').classList.add('open');
    document.getElementById('modal-box').innerHTML = '<div style="padding:40px;text-align:center;color:var(--muted);">Chargement...</div>';
    fetch('api/book.php?id=' + bookId)
      .then(function (r) { return r.json(); })
      .then(function (res) {
        if (!res.success || !res.book) {
          document.getElementById('modal-box').innerHTML = '<p style="padding:24px;">Livre introuvable.</p>';
          return;
        }
        var b = res.book;
        var desc = b.description ? String(b.description) : 'Aucune description disponible.';
        document.getElementById('modal-box').innerHTML =
          '<div class="modal-book-header">' +
            '<div class="modal-thumb"><div class="book-thumb-inner" style="background:linear-gradient(160deg,' + b.cover_color + ' 0%,#000);height:100%;"><div class="book-thumb-title" style="font-size:11px;">' + escapeHtml(b.title) + '</div></div></div>' +
            '<div class="modal-info">' +
              '<h2>' + escapeHtml(b.title) + '</h2>' +
              '<div class="modal-author">' + escapeHtml(b.author) + '</div>' +
              '<div class="modal-stars">★ ' + parseFloat(b.rating).toFixed(1) + ' / 5</div>' +
              '<div class="modal-tags" style="margin-top:8px;">' +
                (b.genre ? '<span class="modal-tag">' + escapeHtml(b.genre) + '</span>' : '') +
                (b.pages ? '<span class="modal-tag">' + b.pages + ' p.</span>' : '') +
              '</div>' +
            '</div>' +
          '</div>' +
          '<p class="modal-desc">' + escapeHtml(desc) + '</p>' +
          '<div class="modal-actions">' +
            '<a href="lecture.php?id=' + b.id + '" class="btn btn-primary">Lire en ligne</a>' +
            '<a href="book_details.php?id=' + b.id + '" class="btn btn-outline">Fiche détaillée</a>' +
            '<button type="button" class="btn btn-outline" onclick="addToLib(' + b.id + ',\'reading\')">Ma bibliothèque</button>' +
            '<button type="button" class="btn btn-outline" onclick="addToLib(' + b.id + ',\'wish\')">Favoris</button>' +
            '<button type="button" class="btn btn-ghost" onclick="closeModal()">Fermer</button>' +
          '</div>';
      })
      .catch(function () {
        document.getElementById('modal-box').innerHTML = '<p style="padding:24px;color:#b91c1c;">Erreur réseau.</p>';
      });
  }

  function escapeHtml(s) {
    return String(s)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;');
  }

  function addToLib(bookId, status) {
    fetch('api/library.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ book_id: bookId, status: status })
    })
      .then(function (r) { return r.json(); })
      .then(function (d) {
        if (typeof toast === 'function') {
          toast(d.success ? 'Ajouté à votre bibliothèque.' : (d.error || 'Erreur'));
        }
      });
  }
</script>
</body>
</html>
