<?php
require_once 'config.php';
session_start();
requireLogin();

$bookId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if (!$bookId) redirect('decouvrir.php');

$userId = $_SESSION['user_id'];

// ==========================================
// traitement الإضافة إلى المكتبة (AJAX)
// ==========================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_to_library') {
    header('Content-Type: application/json');
    $check = $pdo->prepare("SELECT COUNT(*) FROM user_books WHERE user_id = ? AND book_id = ?");
    $check->execute([$userId, $bookId]);
    
    if ($check->fetchColumn() == 0) {
        $insert = $pdo->prepare("INSERT INTO user_books (user_id, book_id, status, added_at) VALUES (?, ?, 'wish', NOW())");
        $insert->execute([$userId, $bookId]);
        echo json_encode(array('success' => true, 'message' => 'Livre ajouté !'));
    } else {
        echo json_encode(array('success' => true, 'message' => 'Déjà dans votre bibliothèque'));
    }
    exit;
}

// Récupérer le livre + statut utilisateur
$stmt = $pdo->prepare("
    SELECT b.*, c.name AS category_name, c.icon AS category_icon,
           ub.status, ub.progress,
           u.nom_complet AS added_by_name
    FROM books b
    LEFT JOIN categories c ON c.id = b.category_id
    LEFT JOIN user_books ub ON ub.book_id = b.id AND ub.user_id = ?
    LEFT JOIN users u ON u.id = b.added_by
    WHERE b.id = ?
");
$stmt->execute([$userId, $bookId]);
$book = $stmt->fetch();

if (!$book) redirect('decouvrir.php');

// ==========================================
// Traitement  Envoi d l'Avis
// ==========================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_review'])) {
    $comment = trim($_POST['comment']);
    $rating = isset($_POST['rating']) ? (int)$_POST['rating'] : 5; 

    if (!empty($comment)) {
        $stmtReview = $pdo->prepare("
            INSERT INTO reviews (book_id, user_id, rating, comment, status, created_at) 
            VALUES (?, ?, ?, ?, 'pending', NOW())
        ");
        $stmtReview->execute([$bookId, $userId, $rating, $comment]);

        header("Location: book_details.php?id=" . $bookId . "&status=submitted");
        exit;
    }
}

// Livres similaires (catégorie puis genre)
$similarBooks = array();
if (!empty($book['category_id'])) {
    $similar = $pdo->prepare("SELECT * FROM books WHERE category_id = ? AND id != ? ORDER BY rating DESC LIMIT 6");
    $similar->execute(array($book['category_id'], $bookId));
    $similarBooks = $similar->fetchAll();
}
if (empty($similarBooks) && !empty($book['genre'])) {
    $similar = $pdo->prepare("SELECT * FROM books WHERE genre = ? AND id != ? ORDER BY rating DESC LIMIT 6");
    $similar->execute(array($book['genre'], $bookId));
    $similarBooks = $similar->fetchAll();
}

// Annotations de ce livre
$annos = $pdo->prepare("SELECT * FROM annotations WHERE book_id = ? AND user_id = ? ORDER BY created_at DESC LIMIT 5");
$annos->execute([$bookId, $userId]);
$annotations = $annos->fetchAll();

$activePage = 'reading';
$lnNavActive = 'lib';

$coverMain = '';
if (!empty($book['cover_url'])) {
    $coverMain = $book['cover_url'];
} elseif (!empty($book['cover_image'])) {
    $coverMain = $book['cover_image'];
}

$priceLabel = 'Accès membre';
if (isset($book['price']) && $book['price'] !== '' && $book['price'] !== null && is_numeric($book['price'])) {
    $priceLabel = number_format((float)$book['price'], 2, ',', ' ') . ' €';
}

// 🛑 إصلاح كلاسيكي متوافق مع جميع نسخ PHP القديمة لتفادي الـ Parse Error
$displayAuthor = 'Auteur anonyme';
if (isset($book['author']) && !empty($book['author'])) {
    $displayAuthor = $book['author'];
} elseif (isset($book['added_by_name']) && !empty($book['added_by_name'])) {
    $displayAuthor = $book['added_by_name'];
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($book['title']) ?> — Scholara</title>
    <link href="https://googleapis.com" rel="stylesheet">
    <link rel="stylesheet" href="css/stylee.css">
    <link rel="stylesheet" href="css/librinova-user.css">
</head>
<body class="ln-store">
<?php include 'includes/librinova_header.php'; ?>

<div class="ln-page-wrap">
    <div class="main">
        <div class="content-area ln-content">
            
            <!-- HERO BLOCK DETAILED -->
            <div class="ln-hero-book" style="background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%); padding: 40px; border-radius: 20px; color: white; display: flex; gap: 30px; margin-bottom: 40px;">
    <div class="ln-hero-cover-zone">
        <?php if ($coverMain): ?>
            <img src="<?= htmlspecialchars($coverMain) ?>" style="width: 180px; border-radius: 12px; box-shadow: 0 10px 25px rgba(0,0,0,0.3);">
        <?php else: ?>
            <!-- 🛑 تم إصلاح هاد السطر لتفادي خطأ الـ Parse Error فـ السيرفر القديم -->
            <div style="width: 180px; height: 260px; background: <?= htmlspecialchars(isset($book['cover_color']) ? $book['cover_color'] : '#4f46e5') ?>; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-weight: bold; text-align: center; padding: 10px;">
                <?= htmlspecialchars($book['title']) ?>
            </div>
        <?php endif; ?>
    </div>
                <div style="flex: 1;">
                    <h1 style="font-family: 'Syne', sans-serif; font-size: 32px; font-weight: 800; margin: 0 0 8px 0;"><?= htmlspecialchars($book['title']) ?></h1>
                    
                    <!-- 🛑 السطر لي كان فيه الخطأ تم إصلاحه هنا -->
                   <p style="color: #94a3b8; margin: 0 0 20px 0;">Par <strong><?= htmlspecialchars($displayAuthor) ?></strong></p>
                    <div style="background: rgba(255,255,255,0.1); padding: 6px 12px; border-radius: 8px; display: inline-block; font-size: 14px; font-weight: 600; margin-bottom: 20px;">
                        <?= htmlspecialchars($priceLabel) ?>
                    </div>
                    
                    <div style="color: #fbbf24; font-size: 16px; margin-bottom: 30px;">
                        <?php for($i=1; $i<=5; $i++) echo ($i <= $book['rating'] ? '★' : '☆'); ?>
                        <span style="color: #94a3b8; font-size: 14px; margin-left: 5px;"><?= number_format((float)$book['rating'], 1) ?>/5.0</span>
                    </div>
                    
                    <div style="display: flex; gap: 12px; align-items: center;">
                        <a href="lecture.php?id=<?= $book['id'] ?>" class="ln-btn ln-btn-primary" style="background: #4f46e5; color: white; padding: 12px 24px; border-radius: 10px; text-decoration: none; font-weight: 700;">💻 Commencer la lecture</a>
                        
                        <!-- 🛑 زر الإضافة معدل مع معرّف ID وحالة ذكية إذا كان الكتاب مضافاً مسبقاً -->
                        <?php if (!empty($book['status'])): ?>
                            <button type="button" class="ln-btn ln-btn-outline" style="background: #10b981; color: white; border: none; padding: 12px 24px; border-radius: 10px;" disabled>✓ Dans votre bibliothèque</button>
                        <?php else: ?>
                            <button type="button" id="btn-add-library" class="ln-btn ln-btn-outline" style="background: transparent; color: white; border: 1px solid rgba(255,255,255,0.3); padding: 12px 24px; border-radius: 10px; cursor: pointer; font-weight: 600;">📁 Ajouter à ma bibliothèque</button>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- DESCRIPTION AND STATS SECTION -->
            <div style="margin-bottom: 40px;">
                <h2 style="font-family: 'Syne', sans-serif; font-size: 22px; margin-bottom: 15px;">📝 Description</h2>
                <div style="background: white; border: 1px solid #e2e8f0; padding: 25px; border-radius: 16px; color: #334155; line-height: 1.6;">
                   <?= nl2br(htmlspecialchars(isset($book['description']) ? $book['description'] : 'Aucune description disponible pour ce livre.')) ?>
                </div>
            </div>

            <div style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 16px; margin-bottom: 40px;">
    <div style="background: white; border: 1px solid #e2e8f0; padding: 20px; border-radius: 12px; text-align: center;">
        <span style="color: #64748b; font-size: 12px; display: block; margin-bottom: 6px;">Genre</span>
        <strong><?= htmlspecialchars(isset($book['genre']) ? $book['genre'] : '—') ?></strong>
    </div>
    <div style="background: white; border: 1px solid #e2e8f0; padding: 20px; border-radius: 12px; text-align: center;">
        <span style="color: #64748b; font-size: 12px; display: block; margin-bottom: 6px;">Pages</span>
        <strong><?= isset($book['pages']) ? (int)$book['pages'] : '—' ?></strong>
    </div>
    <div style="background: white; border: 1px solid #e2e8f0; padding: 20px; border-radius: 12px; text-align: center;">
        <span style="color: #64748b; font-size: 12px; display: block; margin-bottom: 6px;">Note Moyenne</span>
        <strong>⭐ <?= number_format((float)$book['rating'], 1) ?></strong>
    </div>
    <div style="background: white; border: 1px solid #e2e8f0; padding: 20px; border-radius: 12px; text-align: center;">
        <span style="color: #64748b; font-size: 12px; display: block; margin-bottom: 6px;">Langue</span>
        <strong>FR</strong>
    </div>
</div>

            <!-- FORMULAIRE DE COMMENTAIRE -->
            <div style="background: white; border: 1px solid #e2e8f0; padding: 30px; border-radius: 16px;">
                <h3 style="font-family: 'Syne', sans-serif; font-size: 20px; margin-bottom: 20px;">✍️ Laisser un avis</h3>
                <?php if (isset($_GET['status']) && $_GET['status'] === 'submitted'): ?>
                    <div style="background: #ecfdf5; border: 1px solid #10b981; color: #065f46; padding: 15px; border-radius: 8px; margin-bottom: 20px; font-size: 14px; font-weight: 600;">
                        ✅ Votre avis a été envoyé avec succès et est en attente de modération par l'administrateur !
                    </div>
                <?php endif; ?>
                <form method="POST">
                    <div style="margin-bottom: 15px;">
                        <label style="display:block; font-size:13px; font-weight:600; margin-bottom:6px;">Votre note :</label>
                        <select name="rating" style="padding: 10px; border-radius: 8px; border: 1px solid #cbd5e1; outline: none; background: #f8fafc; font-weight: 600;">
                            <option value="5">⭐⭐⭐⭐⭐ (5/5)</option>
                            <option value="4">⭐⭐⭐⭐ (4/5)</option>
                            <option value="3">⭐⭐⭐ (3/5)</option>
                            <option value="2">⭐⭐ (2/5)</option>
                            <option value="1">⭐ (1/5)</option>
                        </select>
                    </div>
                    <div style="margin-bottom: 20px;">
                        <label style="display:block; font-size:13px; font-weight:600; margin-bottom:6px;">Votre commentaire :</label>
                        <textarea name="comment" required placeholder="Qu'avez-vous pensé de ce livre ?" style="width: 100%; height: 100px; padding: 15px; border-radius: 8px; border: 1px solid #cbd5e1; outline: none; font-family: inherit; resize: none; background: #f8fafc;"></textarea>
                    </div>
                    <button type="submit" name="submit_review" style="background: #1e293b; color: white; border: none; padding: 12px 24px; border-radius: 8px; font-weight: 700; cursor: pointer;">Envoyer mon avis</button>
                </form>
            </div>

        </div>
    </div>
</div>

<?php include 'includes/librinova_footer.php'; ?>

<!-- 🛑 كود الجافاسكريبت السحري لمعالجة الإضافة السريعة دون ريفريش للمتصفح -->
<script>
const btnAdd = document.getElementById('btn-add-library');
if (btnAdd) {
    btnAdd.addEventListener('click', function() {
        fetch(window.location.href, {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: 'action=add_to_library'
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                btnAdd.innerHTML = "✓ Dans votre bibliothèque";
                btnAdd.style.background = "#10b981";
                btnAdd.style.color = "#white";
                btnAdd.style.borderColor = "#10b981";
                btnAdd.disabled = true;
            }
        })
        .catch(err => console.error("Erreur d'ajout:", err));
    });
}
</script>
</body>
</html>

<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<title><?= e($book['title']) ?> — Scholara</title>
<link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;500;600;700;800&family=Lora:ital,wght@0,400;0,600;1,400&family=JetBrains+Mono:wght@400;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="css/stylee.css">
<link rel="stylesheet" href="css/librinova-user.css">
<style>
  .book-detail-hero {
    background: linear-gradient(135deg, var(--ink2) 0%, var(--ink3) 100%);
    border-radius: var(--r-xl);
    padding: 40px;
    margin-bottom: 28px;
    display: grid;
    grid-template-columns: 200px 1fr;
    gap: 32px;
    position: relative;
    overflow: hidden;
  }
  .book-detail-hero::before {
    content: '';
    position: absolute;
    top: -100px;
    right: -100px;
    width: 400px;
    height: 400px;
    background: radial-gradient(circle, rgba(59,79,216,0.15), transparent 70%);
    pointer-events: none;
  }
  .book-detail-cover {
    width: 200px;
    aspect-ratio: 3/4;
    border-radius: var(--r-lg);
    overflow: hidden;
    box-shadow: 0 20px 60px rgba(0,0,0,0.5);
    position: relative;
    z-index: 1;
  }
  .book-detail-cover-inner {
    width: 100%;
    height: 100%;
    display: flex;
    flex-direction: column;
    justify-content: flex-end;
    padding: 20px 16px;
    background-size: cover;
    background-position: center;
  }
  .book-detail-info {
    position: relative;
    z-index: 1;
    color: white;
  }
  .book-category-badge {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    background: rgba(255,255,255,0.15);
    backdrop-filter: blur(8px);
    padding: 6px 14px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 600;
    margin-bottom: 14px;
  }
  .book-detail-title {
    font-family: 'Lora', serif;
    font-size: 32px;
    line-height: 1.2;
    margin-bottom: 10px;
  }
  .book-detail-author {
    font-size: 16px;
    opacity: 0.75;
    margin-bottom: 16px;
  }
  .book-rating {
    display: flex;
    align-items: center;
    gap: 8px;
    margin-bottom: 20px;
  }
  .stars {
    color: var(--gold);
    font-size: 18px;
    letter-spacing: 2px;
  }
  .rating-num {
    font-weight: 700;
    font-size: 16px;
  }
  .book-meta-row {
    display: flex;
    gap: 24px;
    margin-bottom: 24px;
    font-size: 13px;
  }
  .book-meta-item {
    display: flex;
    align-items: center;
    gap: 6px;
    opacity: 0.8;
  }
  .book-actions-row {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
  }
  
  .book-detail-body {
    background: white;
    border: 1px solid var(--border);
    border-radius: var(--r-lg);
    padding: 32px;
    margin-bottom: 24px;
  }
  .section-title {
    font-size: 18px;
    font-weight: 700;
    margin-bottom: 16px;
    display: flex;
    align-items: center;
    gap: 8px;
  }
  .book-description {
    font-size: 15px;
    line-height: 1.8;
    color: var(--ink2);
    margin-bottom: 28px;
  }
  
  .info-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(140px, 1fr));
    gap: 16px;
    margin-bottom: 28px;
  }
  .info-card {
    background: var(--cream);
    border: 1px solid var(--border);
    border-radius: var(--r);
    padding: 14px;
    text-align: center;
  }
  .info-card-label {
    font-size: 11px;
    color: var(--muted);
    margin-bottom: 6px;
  }
  .info-card-value {
    font-size: 18px;
    font-weight: 700;
    color: var(--ink);
  }
  
  .download-options {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 12px;
    margin-bottom: 28px;
  }
  .download-card {
    background: var(--cream);
    border: 2px solid var(--border);
    border-radius: var(--r-lg);
    padding: 18px;
    text-align: center;
    cursor: pointer;
    transition: all 0.2s;
  }
  .download-card:hover {
    border-color: var(--indigo);
    background: var(--indigo-lt);
    transform: translateY(-2px);
  }
  .download-icon {
    font-size: 32px;
    margin-bottom: 10px;
  }
  .download-label {
    font-size: 14px;
    font-weight: 600;
    margin-bottom: 4px;
  }
  .download-size {
    font-size: 11px;
    color: var(--muted);
  }
  
  .similar-books {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(140px, 1fr));
    gap: 16px;
  }
</style>
</head>
<body class="ln-store">
<?php include 'includes/librinova_header.php'; ?>
<div class="ln-page-wrap">
<div class="main">
  <div class="topbar">
    <a href="bibliotheque.php" class="btn btn-ghost btn-sm">← Librairie</a>
    <div class="topbar-title"><?= e($book['title']) ?></div>
    <div class="topbar-right">
      <a class="btn btn-outline btn-sm" href="panier.php?add=<?= (int)$bookId ?>">🛒 Panier</a>
      <button class="icon-btn" onclick="toggleFavorite()" title="Ajouter aux favoris">⭐</button>
      <button class="icon-btn" onclick="shareBook()" title="Partager">📤</button>
    </div>
  </div>

  <div class="content-area ln-content">
    
    <!-- HERO -->
    <div class="book-detail-hero ln-detail-layout" style="grid-template-columns:minmax(220px,280px) 1fr;">
      <div class="book-detail-cover ln-detail-cover">
        <?php if ($coverMain !== ''): ?>
          <img src="<?= e($coverMain) ?>" alt="<?= e($book['title']) ?>" style="width:100%;height:100%;object-fit:cover;">
        <?php else: ?>
          <div class="book-detail-cover-inner" style="background:linear-gradient(160deg,<?= e($book['cover_color']) ?> 0%,#000 100%);">
            <div style="font-family:'Lora',serif;font-size:13px;color:white;line-height:1.3;"><?= e($book['title']) ?></div>
          </div>
        <?php endif; ?>
      </div>
      
      <div class="book-detail-info">
        <?php if ($book['category_name']): ?>
          <div class="book-category-badge">
            <span><?= $book['category_icon'] ?></span>
            <span><?= e($book['category_name']) ?></span>
          </div>
        <?php endif; ?>
        
        <h1 class="book-detail-title"><?= e($book['title']) ?></h1>
        <div class="book-detail-author">Par <?= e($book['author']) ?></div>
        
        <div style="display:flex;align-items:center;gap:14px;flex-wrap:wrap;margin-bottom:16px;">
          <span style="font-size:1.35rem;font-weight:800;color:#fff;"><?= e($priceLabel) ?></span>
        </div>

        <div class="book-rating">
          <span class="stars">★★★★★</span>
          <span class="rating-num"><?= number_format($book['rating'], 1) ?> / 5.0</span>
        </div>
        
        <div class="book-meta-row">
          <?php if ($book['pages']): ?><div class="book-meta-item">📄 <?= $book['pages'] ?> pages</div><?php endif; ?>
          <?php if ($book['published_at']): ?><div class="book-meta-item">📅 <?= $book['published_at'] ?></div><?php endif; ?>
          <?php if ($book['language']): ?><div class="book-meta-item">🌐 <?= strtoupper($book['language']) ?></div><?php endif; ?>
          <?php if ($book['isbn']): ?><div class="book-meta-item">📘 ISBN: <?= e($book['isbn']) ?></div><?php endif; ?>
        </div>
        
        <div class="book-actions-row">
          <a href="lecture.php?id=<?= $bookId ?>" class="btn btn-primary btn-lg">
            📖 <?= $book['status'] === 'reading' ? 'Continuer la lecture' : 'Commencer la lecture' ?>
          </a>
          
          <?php if ($book['status']): ?>
            <button class="btn btn-outline" onclick="updateStatus('<?= $book['status'] === 'done' ? 'reading' : 'done' ?>')">
              <?= $book['status'] === 'done' ? '♻️ Relire' : '✅ Marquer terminé' ?>
            </button>
          <?php else: ?>
            <button class="btn btn-outline" onclick="updateStatus('reading')">📚 Ajouter à ma bibliothèque</button>
          <?php endif; ?>
          
          <button class="btn btn-ghost" onclick="openAnnotationPanel()">📝 Annoter</button>
        </div>
      </div>
    </div>

    <!-- DESCRIPTION -->
    <div class="book-detail-body">
      <div class="section-title">📚 Description</div>
      <div class="book-description">
        <?= $book['description'] ? nl2br(e($book['description'])) : '<em style="color:var(--muted);">Aucune description disponible.</em>' ?>
      </div>
      
      <!-- INFO GRID -->
      <div class="info-grid">
        <div class="info-card">
          <div class="info-card-label">Genre</div>
        <div class="info-card-value" style="font-size:14px;"><?= e(isset($book['genre']) ? $book['genre'] : '—') ?></div>
        </div>
        <div class="info-card">
          <div class="info-card-label">Pages</div>
          <div class="info-card-value"><?= $book['pages'] ?: '—' ?></div>
        </div>
        <div class="info-card">
          <div class="info-card-label">Note moyenne</div>
          <div class="info-card-value"><?= number_format($book['rating'], 1) ?> ★</div>
        </div>
        <div class="info-card">
          <div class="info-card-label">Langue</div>
       <div class="info-card">
    <div class="info-card-label text-muted small">
        <i class="fa-solid fa-globe me-1"></i> Langue
    </div>
    <div class="info-card-value">
        <span class="badge bg-light text-dark border px-3 py-2 rounded-pill fw-semibold shadow-sm">
            <i class="fa-solid fa-language text-secondary me-1"></i> 
            <?= isset($book['language']) ? strtoupper($book['language']) : 'FR' ?>
        </span>
    </div>
</div>
        </div>
        <?php if ($book['status']): ?>
        <div class="info-card">
          <div class="info-card-label">Progression</div>
         <div class="info-card-value">
    <?= isset($book['progress']) ? $book['progress'] : 0 ?>%
</div>

        </div>
        <?php endif; ?>
      </div>
    </div>


    
    <!-- SECTION NOTATION ET COMMENTAIRES -->
<div class="book-detail-body">
  <div class="section-title" style="font-size: 1.5rem; font-weight: 700; color: #0f172a; margin-bottom: 15px;">⭐ Avis des lecteurs</div>
  
  <?php
  $avg = round((float)$book['rating'], 1);
  $totalRatings = 0;
  try {
      // Calcul dyal l-moyenne mn table reviews 3la 7sab l-manti9 dyal l-admin
      $avgRating = $pdo->prepare("SELECT AVG(rating) AS avg, COUNT(*) AS total FROM reviews WHERE book_id = ? AND status = 'approved'");
      $avgRating->execute(array($bookId));
      $rt = $avgRating->fetch();
      if ($rt && isset($rt['avg']) && $rt['avg'] !== null) {
          $avg = round((float)$rt['avg'], 1);
      }
      if ($rt && isset($rt['total'])) {
          $totalRatings = (int)$rt['total'];
      }
  } catch (Exception $e) {
      // Table ratings absente ou erreur : on garde la note du livre
  }
  ?>
  
  <div style="margin-bottom: 25px; font-size: 1.1rem; color: #334155;">
    <span style="font-size: 28px; font-weight: 800; color: #0f172a;"><?= $avg ?></span> / 5 
    <span style="color: #64748b; margin-left: 5px;">(<?= $totalRatings ?> avis approuvés)</span>
  </div>

  <!-- Section Affichage dyal les notifications (Génération success) -->
  <?php if (isset($_GET['status']) && $_GET['status'] === 'submitted'): ?>
      <div class="alert alert-success" style="padding: 12px; background: #e0f2fe; color: #0369a1; border: 1px solid #bae6fd; border-radius: 8px; margin-bottom: 20px; font-weight: 600;">
          📥 Votre avis a été soumis avec succès et est en attente de modération par l'administrateur.
      </div>
  <?php endif; ?>

  <div class="reviews-section">
    <?php if (isset($_SESSION['user_id'])): ?>
      <!-- Formulaire unique m-gadd fih l-Select d n-nojoom o l-Textarea d l-kitaba -->
      <div class="add-review-box" style="background: white; padding: 25px; border: 1px solid #e2e8f0; border-radius: 12px; margin-bottom: 35px; box-shadow: 0 1px 3px rgba(0,0,0,0.05);">
        <h4 style="margin-bottom: 20px; font-weight: 700; color: #0f172a;">Donnez votre avis</h4>
       
        <form method="POST" action="">
          
          <!-- Select dyal la note (1 à 5) -->
          <div class="form-group" style="margin-bottom: 15px;">
            <label style="font-weight: 600; margin-bottom: 5px; display: block; color: #475569; font-size: 0.85rem; text-transform: uppercase;">Note (1 à 5)</label>
            <select name="rating" class="form-select" style="width: 100%; padding: 10px; border: 1px solid #cbd5e1; border-radius: 8px; background: white; font-family: inherit;">
              <option value="5" selected>5 étoiles (Excellent)</option>
              <option value="4">4 étoiles (Très bien)</option>
              <option value="3">3 étoiles (Moyen)</option>
              <option value="2">2 étoiles (Médiocre)</option>
              <option value="1">1 étoile (Mauvais)</option>
            </select>
          </div>

          <!-- Textarea dyal l-comment -->
          <div class="form-group" style="margin-bottom: 20px;">
            <label style="font-weight: 600; margin-bottom: 5px; display: block; color: #475569; font-size: 0.85rem; text-transform: uppercase;">Commentaire</label>
            <textarea id="commentText" name="comment" rows="3" style="width:100%; border: 1px solid #cbd5e1; border-radius: 8px; padding: 12px; font-family: inherit; font-size: 0.95rem;" placeholder="Partagez votre avis sur ce livre..." required></textarea>
          </div>
          
          <!-- Bouton unique d'envoi -->
          <button type="submit" name="submit_review" class="btn btn-primary" style="background: #4f46e5; color: white; border: none; padding: 12px 24px; border-radius: 8px; font-weight: 600; cursor: pointer; transition: background 0.2s;">
              Envoyer l'avis
          </button>
        </form>
      </div>
    <?php else: ?>
      <p style="background: #f1f5f9; padding: 15px; border-radius: 8px; color: #475569;"><a href="login.php" style="color: #4f46e5; font-weight: 600; text-decoration: none;">Connectez-vous</a> pour noter et commenter ce livre.</p>
    <?php endif; ?>

    <!-- Section Affichage dyal les commentaires approuvés -->
    <h3 style="font-weight: 700; color: #0f172a; margin-top: 30px; margin-bottom: 20px;">Commentaires récents</h3>
    <?php
    $commentsStmt = $pdo->prepare("
        SELECT r.*, u.nom_complet 
        FROM reviews r 
        JOIN users u ON u.id = r.user_id 
        WHERE r.book_id = ? AND r.status = 'approved' 
        ORDER BY r.created_at DESC LIMIT 20
    ");
    $commentsStmt->execute([$bookId]);
    $comments = $commentsStmt->fetchAll();
    
    if (count($comments) > 0):
        foreach ($comments as $c):
    ?>
      <div style="border-bottom:1px solid #e2e8f0; padding: 15px 0;">
        <strong style="color: #1e293b;"><?= htmlspecialchars($c['nom_complet']) ?></strong> 
        <span style="color: #fbbf24; font-size: 0.85rem; margin-left: 10px;"><?= str_repeat('★', $c['rating']) . str_repeat('☆', 5 - $c['rating']) ?></span>
        <span style="color: #94a3b8; font-size: 0.85rem; margin-left: 8px;">– <?= date('d/m/Y H:i', strtotime($c['created_at'])) ?></span>
        <div style="margin-top: 8px; color: #334155; line-height: 1.5; font-style: italic;">"<?= nl2br(htmlspecialchars($c['comment'])) ?>"</div>
      </div>
    <?php 
        endforeach;
    else:
    ?>
      <p style="color: #94a3b8; font-style: italic;">Aucun commentaire pour le moment. Soyez le premier à donner votre avis !</p>
    <?php endif; ?>
  </div>
</div>

<script>
document.getElementById('reviewForm')?.addEventListener('submit', async function(e) {
  e.preventDefault();
  const rating = document.getElementById('ratingSelect').value;
  const comment = document.getElementById('commentText').value;
  if (!comment.trim()) { toast('Veuillez écrire un commentaire'); return; }
  const res = await fetch('api/add_review.php', {
    method: 'POST',
    headers: {'Content-Type': 'application/json'},
    body: JSON.stringify({book_id: <?= $bookId ?>, rating: rating, comment: comment})
  });
  const data = await res.json();
  if (data.success) {
    toast('Merci ! Votre avis sera visible après validation.');
    setTimeout(() => location.reload(), 2000);
  } else {
    toast('Erreur : ' + (data.error || 'inconnue'));
  }
});
</script>

    <!-- TÉLÉCHARGEMENT -->
    <div class="book-detail-body">
      <div class="section-title">💾 Télécharger le livre</div>
      <div class="download-options">
        <div class="download-card" onclick="downloadBook('pdf')">
          <div class="download-icon">📕</div>
          <div class="download-label">Format PDF</div>
          <div class="download-size">Compatible tous appareils</div>
        </div>
        <div class="download-card" onclick="downloadBook('epub')">
          <div class="download-icon">📗</div>
          <div class="download-label">Format EPUB</div>
          <div class="download-size">Liseuses & tablettes</div>
        </div>
        <div class="download-card" onclick="downloadBook('mobi')">
          <div class="download-icon">📘</div>
          <div class="download-label">Format MOBI</div>
          <div class="download-size">Kindle</div>
        </div>
        <?php if ($book['external_url']): ?>
        <div class="download-card" onclick="window.open('<?= e($book['external_url']) ?>', '_blank')">
          <div class="download-icon">🔗</div>
          <div class="download-label">Lien externe</div>
          <div class="download-size">Google Books</div>
        </div>
        <?php endif; ?>
      </div>
    </div>

    <!-- ANNOTATIONS -->
    <?php if ($annotations): ?>
    <div class="book-detail-body">
      <div class="section-title">📝 Mes annotations</div>
      <?php foreach ($annotations as $a): ?>
        <div style="background:<?= e($a['color']) ?>;border-left:3px solid var(--indigo);padding:12px 16px;border-radius:var(--r);margin-bottom:10px;">
          <div style="font-size:14px;line-height:1.6;margin-bottom:6px;"><?= e($a['text']) ?></div>
          <?php if ($a['note']): ?>
            <div style="font-size:12px;color:var(--muted);font-weight:600;">💡 <?= e($a['note']) ?></div>
          <?php endif; ?>
        </div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <!-- LIVRES SIMILAIRES -->
    <?php if ($similarBooks): ?>
    <div class="book-detail-body">
      <div class="section-title">📚 Livres similaires</div>
      <div class="similar-books">
        <?php foreach ($similarBooks as $s): ?>
          <a href="book_details.php?id=<?= $s['id'] ?>" class="book-card" style="text-decoration:none;">
            <div class="book-thumb">
              <?php if ($s['cover_url']): ?>
                <img src="<?= e($s['cover_url']) ?>" alt="<?= e($s['title']) ?>" style="width:100%;height:100%;object-fit:cover;">
              <?php else: ?>
                <div class="book-thumb-inner" style="background:linear-gradient(160deg,<?= e($s['cover_color']) ?> 0%,#000 100%);">
                  <div class="book-thumb-title" style="font-size:10px;"><?= e($s['title']) ?></div>
                </div>
              <?php endif; ?>
            </div>
            <div class="book-name" style="font-size:12px;"><?= e($s['title']) ?></div>
            <div class="book-by" style="font-size:11px;"><?= e($s['author']) ?></div>
          </a>
        <?php endforeach; ?>
      </div>
    </div>
    <?php endif; ?>

  </div>
</div>
</div>

<?php include 'includes/librinova_footer.php'; ?>

<div class="toast" id="toast"><span id="t-icon">✅</span><span id="t-msg"></span></div>

<script src="js/main.js"></script>
<?php 
// Had l-ligne kiy-sdd ga3 les boucles li b9aw mfto7ine f l-wst d la page bla mouchkil
while(@ob_end_clean()); 
?>
<script>
function updateStatus(status) {
  fetch('api/library.php', {
    method: 'POST',
    headers: {'Content-Type': 'application/json'},
    body: JSON.stringify({book_id: <?= $bookId ?>, status: status})
  })
  .then(r => r.json())
  .then(d => {
    if (d.success) {
      toast('✅ Statut mis à jour !');
      setTimeout(() => location.reload(), 1000);
    } else {
      toast('❌ Erreur');
    }
  });
}

function downloadBook(format) {
  toast('📥 Téléchargement ' + format.toUpperCase() + ' en cours...');
  setTimeout(() => {
    const link = document.createElement('a');
    link.href = 'api/download.php?id=<?= $bookId ?>&format=' + format;
    link.download = '<?= isset($book['title']) ? addslashes($book['title']) : "livre" ?>.' + format;
    link.click();
  }, 800);
}

function toggleFavorite() {
  updateStatus('wish');
}

function shareBook() {
  if (navigator.share) {
    navigator.share({
      title: '<?= isset($book['title']) ? addslashes($book['title']) : "Scholara" ?>',
      text: 'Découvrez ce livre sur Scholara',
      url: window.location.href
    });
  } else {
    navigator.clipboard.writeText(window.location.href);
    toast('🔗 Lien copié !');
  }
}

function openAnnotationPanel() {
  window.location.href = 'lecture.php?id=<?= $bookId ?>#annotate';
<?php
// Khlli had la section khawya bla endif zayd
?>
</script>
</body>
</html>