<?php
require_once 'config.php';
session_start();
requireLogin();

$userId  = $_SESSION['user_id'];
$message = '';
$msgType = 'success';

// Récupérer les imports récents
$imports = $pdo->prepare("SELECT * FROM imports WHERE user_id = ? ORDER BY created_at DESC LIMIT 10");
$imports->execute([$userId]);
$recentImports = $imports->fetchAll();

// Traiter l'upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['book_file'])) {
    $file      = $_FILES['book_file'];
    $allowed   = ['pdf', 'epub', 'mobi', 'txt'];
    $ext       = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

    if (!in_array($ext, $allowed)) {
        $message = 'Format non supporté. Formats acceptés : PDF, EPUB, MOBI, TXT.';
        $msgType = 'error';
    } elseif ($file['size'] > MAX_FILE_SIZE) {
        $message = 'Fichier trop volumineux (max 50 MB).';
        $msgType = 'error';
    } else {
        if (!is_dir(UPLOAD_DIR)) mkdir(UPLOAD_DIR, 0755, true);
        $filename  = uniqid() . '_' . preg_replace('/[^a-z0-9._-]/i', '_', $file['name']);
        $dest      = UPLOAD_DIR . $filename;

        if (move_uploaded_file($file['tmp_name'], $dest)) {
            $stmt = $pdo->prepare(
                "INSERT INTO imports (user_id, filename, file_path, file_size, file_type) VALUES (?, ?, ?, ?, ?)"
            );
            $stmt->execute([$userId, $file['name'], $filename, $file['size'], strtoupper($ext)]);
            $message = 'Fichier importé avec succès : ' . htmlspecialchars($file['name']);
            $msgType = 'success';
            // Recharger
            $imports->execute([$userId]);
            $recentImports = $pdo->query("SELECT * FROM imports WHERE user_id = $userId ORDER BY created_at DESC LIMIT 10")->fetchAll();
        } else {
            $message = 'Erreur lors de l\'upload.';
            $msgType = 'error';
        }
    }
}

$activePage = 'import';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Importer — Scholara</title>
<link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;500;600;700;800&family=Lora&display=swap" rel="stylesheet">
<link rel="stylesheet" href="css/stylee.css">
<link rel="stylesheet" href="css/librinova-user.css">
</head>
<body class="ln-store">
<?php
$lnNavActive = 'home';
include 'includes/librinova_header.php';
?>
<div class="ln-page-wrap">
<div class="main">
  <div class="topbar">
    <div><div class="topbar-title">Importer un livre</div></div>
    <div class="search-bar">
      <span class="search-icon">🔍</span>
      <input type="text" id="searchInput" placeholder="Rechercher...">
    </div>
    <div class="topbar-right">
      <span style="font-size:12px;color:var(--muted);">Max 50 MB</span>
    </div>
  </div>

  <div class="content-area ln-content">

    <?php if ($message): ?>
      <div class="msg <?= $msgType ?>" style="margin-bottom:20px;"><?= $message ?></div>
    <?php endif; ?>

    <!-- ZONE D'UPLOAD -->
    <form method="POST" enctype="multipart/form-data" id="upload-form">
      <div class="upload-zone" id="upload-zone" onclick="document.getElementById('file-input').click()">
        <input type="file" id="file-input" name="book_file" accept=".pdf,.epub,.mobi,.txt" style="display:none;" onchange="handleFileSelect(this)">
        <div class="upload-icon">📤</div>
        <div class="upload-title">Importer vos livres & documents</div>
        <div class="upload-sub">Glissez-déposez vos fichiers ici, ou cliquez pour parcourir</div>
        <div class="format-pills">
          <span class="fmt fmt-pdf">PDF</span>
          <span class="fmt fmt-epub">EPUB</span>
          <span class="fmt fmt-mobi">MOBI</span>
          <span class="fmt fmt-txt">TXT</span>
        </div>
        <div id="selected-file" style="display:none;margin-top:16px;padding:10px 16px;background:var(--indigo-lt);border-radius:var(--r);font-size:13px;color:var(--indigo);font-weight:600;"></div>
      </div>
      <div id="submit-area" style="display:none;margin-top:12px;text-align:center;">
        <button type="submit" class="btn btn-primary">⬆️ Importer ce fichier</button>
      </div>
    </form>

    <!-- IMPORT URL + RECHERCHE -->
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;margin-bottom:24px;">
      <div style="background:white;border:1px solid var(--border);border-radius:var(--r-lg);padding:20px;">
        <div style="font-weight:700;margin-bottom:14px;font-size:14px;">📡 Importer depuis une URL</div>
        <input type="text" id="urlInput" placeholder="https://exemple.com/livre.pdf"
               style="width:100%;padding:10px 12px;border:1.5px solid var(--border2);border-radius:var(--r);font-family:'Syne',sans-serif;font-size:13px;outline:none;">
        <button class="btn btn-primary" style="margin-top:10px;width:100%;" onclick="importUrl()">Importer</button>
      </div>
      <div style="background:white;border:1px solid var(--border);border-radius:var(--r-lg);padding:20px;">
        <div style="font-weight:700;margin-bottom:14px;font-size:14px;">🔍 Rechercher dans le catalogue</div>
        <input type="text" id="catalogSearch" placeholder="Titre, ISBN, auteur..."
               style="width:100%;padding:10px 12px;border:1.5px solid var(--border2);border-radius:var(--r);font-family:'Syne',sans-serif;font-size:13px;outline:none;">
        <button class="btn btn-primary" style="margin-top:10px;width:100%;" onclick="searchCatalog()">Rechercher</button>
      </div>
    </div>

    <!-- IMPORTS RÉCENTS -->
    <div style="background:white;border:1px solid var(--border);border-radius:var(--r-lg);padding:22px;">
      <div style="font-weight:700;margin-bottom:16px;font-size:14px;">📥 Imports récents</div>

      <?php if (empty($recentImports)): ?>
        <div style="text-align:center;padding:30px;color:var(--muted);font-size:13px;">Aucun import pour le moment.</div>
      <?php else: ?>
        <div style="display:flex;flex-direction:column;gap:10px;">
          <?php foreach ($recentImports as $imp): ?>
            <?php
              $icons = ['PDF' => '📄', 'EPUB' => '📗', 'MOBI' => '📕', 'TXT' => '📝'];
              $icon  = $icons[$imp['file_type']] ?? '📁';
              $size  = round($imp['file_size'] / 1024 / 1024, 1);
              $date  = date('d/m/Y H:i', strtotime($imp['created_at']));
            ?>
            <div style="display:flex;align-items:center;gap:12px;padding:12px;background:var(--cream);border-radius:var(--r);">
              <span style="font-size:22px;"><?= $icon ?></span>
              <div style="flex:1;min-width:0;">
                <div style="font-weight:600;font-size:13px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;"><?= e($imp['filename']) ?></div>
                <div style="font-size:11px;color:var(--muted);margin-top:2px;"><?= e($imp['file_type']) ?> • <?= $size ?> MB • <?= $date ?></div>
              </div>
              <a href="lecture.php" class="btn btn-outline btn-sm">Lire</a>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>

  </div>
</div>
</div>

<?php include 'includes/librinova_footer.php'; ?>

<div class="toast" id="toast"><span id="t-icon">✅</span><span id="t-msg"></span></div>

<script src="js/main.js"></script>
<script>
  // Drag & drop
  const zone = document.getElementById('upload-zone');
  zone.addEventListener('dragover', e => { e.preventDefault(); zone.classList.add('drag-over'); });
  zone.addEventListener('dragleave', () => zone.classList.remove('drag-over'));
  zone.addEventListener('drop', e => {
    e.preventDefault();
    zone.classList.remove('drag-over');
    const files = e.dataTransfer.files;
    if (files.length) {
      document.getElementById('file-input').files = files;
      handleFileSelect({ files });
    }
  });

  function handleFileSelect(input) {
    const file = input.files[0];
    if (!file) return;
    const el = document.getElementById('selected-file');
    el.style.display = 'block';
    el.textContent = '📄 ' + file.name + ' (' + (file.size/1024/1024).toFixed(1) + ' MB)';
    document.getElementById('submit-area').style.display = 'block';
  }

  function importUrl() {
    const url = document.getElementById('urlInput').value.trim();
    if (!url) { toast('❌ Veuillez saisir une URL'); return; }
    toast('🔗 Import depuis URL démarré (simulation)');
  }

  function searchCatalog() {
    const q = document.getElementById('catalogSearch').value.trim();
    if (!q) return;
    window.location.href = 'decouvrir.php?search=' + encodeURIComponent(q);
  }

  document.getElementById('searchInput').addEventListener('keydown', function(e) {
    if (e.key === 'Enter' && this.value.trim()) {
      window.location.href = 'bibliotheque.php?search=' + encodeURIComponent(this.value.trim());
    }
  });
</script>
</body>
</html>