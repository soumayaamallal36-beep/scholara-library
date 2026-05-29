<?php
require_once 'config.php';
session_start();
requireLogin();

$bookId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if (!$bookId) {
    redirect('bibliotheque.php');
}

$stmt = $pdo->prepare("SELECT * FROM books WHERE id = ?");
$stmt->execute(array($bookId));
$book = $stmt->fetch();
if (!$book) {
    redirect('bibliotheque.php');
}

$userId = (int)$_SESSION['user_id'];
$ub = $pdo->prepare("SELECT progress, status FROM user_books WHERE user_id = ? AND book_id = ? LIMIT 1");
$ub->execute(array($userId, $bookId));
$userBook = $ub->fetch();
$initialProgress = $userBook && isset($userBook['progress']) ? (int)$userBook['progress'] : 0;

function ln_resolve_reader_src(array $book) {
    if (!empty($book['file_path'])) {
        $p = $book['file_path'];
        if (preg_match('#^https?://#i', $p)) {
            return $p;
        }
        $local = __DIR__ . '/' . ltrim(str_replace('\\', '/', $p), '/');
        if (is_readable($local) && preg_match('/\.pdf$/i', $p)) {
            return $p;
        }
    }
    if (!empty($book['external_url'])) {
        $u = $book['external_url'];
        if (stripos($u, '.pdf') !== false || stripos($u, 'application/pdf') !== false) {
            return $u;
        }
    }
    return '';
}

$pdfSrc = ln_resolve_reader_src($book);
$lnNavActive = 'lib';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo e($book['title']); ?> — Lecture</title>
    <link rel="stylesheet" href="css/stylee.css">
    <link rel="stylesheet" href="css/librinova-user.css">
    <style>
        .reader-shell { display:flex; flex-direction:column; min-height:100vh; background:var(--ln-bg, #faf9f7); }
        .reader-bar { display:flex; align-items:center; gap:10px; padding:10px 16px; border-bottom:1px solid var(--ln-line, rgba(0,0,0,.08)); background:#fff; flex-wrap:wrap; position:sticky; top:0; z-index:20; }
        .reader-bar .title { flex:1; min-width:160px; font-weight:800; font-size:0.95rem; }
        .reader-frame-wrap { flex:1; display:flex; flex-direction:column; min-height:0; }
        .reader-frame { flex:1; border:none; width:100%; min-height:72vh; background:#111827; }
        .reader-side { border-top:1px solid var(--ln-line, rgba(0,0,0,.08)); background:#fff; padding:14px 16px 18px; }
        .reader-dark .reader-bar, .reader-dark .reader-side { background:#141824; color:#e5e7eb; border-color:rgba(255,255,255,.08); }
        .reader-dark .reader-bar .title { color:#f8fafc; }
        .prog-row { display:flex; align-items:center; gap:12px; flex-wrap:wrap; margin-top:10px; }
        .prog-row input[type=range] { flex:1; min-width:180px; }
        .anno-box { margin-top:12px; padding:12px; border-radius:12px; border:1px dashed rgba(0,0,0,.12); }
        .reader-dark .anno-box { border-color:rgba(255,255,255,.15); }
    </style>
</head>
<body class="ln-store reader-shell" id="readerBody">
<?php include 'includes/librinova_header.php'; ?>

<div class="reader-bar">
    <a class="ln-btn ln-btn-ghost" style="padding:8px 14px;font-size:0.8rem;" href="book_details.php?id=<?php echo (int)$bookId; ?>">← Fiche livre</a>
    <div class="title"><?php echo e($book['title']); ?></div>
    <button type="button" class="ln-btn ln-btn-ghost" style="padding:8px 14px;font-size:0.8rem;" id="btnDark">Mode sombre</button>
    <a class="ln-btn ln-btn-primary" style="padding:8px 14px;font-size:0.8rem;" href="api/download.php?id=<?php echo (int)$bookId; ?>&format=pdf">Télécharger</a>
</div>

<div class="reader-frame-wrap">
    <?php if ($pdfSrc !== ''): ?>
        <iframe class="reader-frame" title="Lecteur PDF" src="<?php echo e($pdfSrc); ?>"></iframe>
    <?php else: ?>
        <div style="flex:1;display:flex;align-items:center;justify-content:center;padding:40px;text-align:center;color:var(--ln-muted,#64748b);">
            <div>
                <div style="font-size:2.5rem;margin-bottom:12px;">📖</div>
                <p style="font-weight:800;color:var(--ln-ink,#0f172a);margin-bottom:8px;">Aperçu PDF non disponible</p>
                <p style="max-width:46ch;margin:0 auto 16px;line-height:1.6;">Ajoutez un fichier PDF local (<code>file_path</code>) ou une URL directe vers un PDF dans <code>external_url</code> depuis l’administration.</p>
                <?php if (!empty($book['external_url'])): ?>
                    <a class="ln-btn ln-btn-primary" href="<?php echo e($book['external_url']); ?>" target="_blank" rel="noopener">Ouvrir la ressource liée</a>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>
</div>

<div class="reader-side" id="annotate">
    <strong style="font-size:0.95rem;">Progression de lecture</strong>
    <div class="prog-row">
        <input type="range" id="progSlider" min="0" max="100" value="<?php echo (int)$initialProgress; ?>">
        <span id="progLabel" style="font-weight:800;min-width:48px;"><?php echo (int)$initialProgress; ?>%</span>
    </div>
    <p style="font-size:0.78rem;color:var(--ln-muted,#64748b);margin-top:8px;">La progression est enregistrée sur ce compte (table <code>user_books</code>).</p>

    <div class="anno-box">
        <strong style="font-size:0.95rem;">Annotation rapide</strong>
        <textarea id="annoText" rows="3" style="width:100%;margin-top:8px;padding:10px;border-radius:10px;border:1px solid rgba(0,0,0,.12);font:inherit;"></textarea>
        <input type="text" id="annoNote" placeholder="Note (optionnel)" style="width:100%;margin-top:8px;padding:10px;border-radius:10px;border:1px solid rgba(0,0,0,.12);font:inherit;">
        <button type="button" class="ln-btn ln-btn-primary" style="margin-top:10px;width:100%;" id="btnSaveAnno">Enregistrer l’annotation</button>
        <p id="annoStatus" style="font-size:0.8rem;margin-top:8px;color:var(--ln-muted);"></p>
    </div>
</div>

<script>
(function () {
  var bookId = <?php echo (int)$bookId; ?>;
  var slider = document.getElementById('progSlider');
  var label = document.getElementById('progLabel');
  var body = document.getElementById('readerBody');
  var darkKey = 'scholara_reader_dark';

  function applyDark(on) {
    if (on) {
      body.classList.add('reader-dark');
    } else {
      body.classList.remove('reader-dark');
    }
    localStorage.setItem(darkKey, on ? '1' : '0');
  }
  applyDark(localStorage.getItem(darkKey) === '1');
  document.getElementById('btnDark').addEventListener('click', function () {
    applyDark(!body.classList.contains('reader-dark'));
  });

  function sendProgress(v) {
    fetch('api/progress.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ book_id: bookId, progress: v })
    }).catch(function () {});
  }

  if (slider) {
    slider.addEventListener('input', function () {
      label.textContent = slider.value + '%';
    });
    slider.addEventListener('change', function () {
      sendProgress(parseInt(slider.value, 10) || 0);
    });
    window.addEventListener('beforeunload', function () {
      sendProgress(parseInt(slider.value, 10) || 0);
    });
  }

  document.getElementById('btnSaveAnno').addEventListener('click', function () {
    var text = document.getElementById('annoText').value.trim();
    var note = document.getElementById('annoNote').value.trim();
    var st = document.getElementById('annoStatus');
    if (!text) { st.textContent = 'Veuillez saisir un extrait ou une pensée.'; return; }
    st.textContent = 'Enregistrement…';
    fetch('api/annotation.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ book_id: bookId, text: text, note: note, color: '#eef2ff' })
    })
      .then(function (r) { return r.json(); })
      .then(function (d) {
        if (d.success) {
          st.textContent = 'Annotation enregistrée.';
          document.getElementById('annoText').value = '';
          document.getElementById('annoNote').value = '';
        } else {
          st.textContent = d.error || 'Erreur';
        }
      })
      .catch(function () { st.textContent = 'Erreur réseau.'; });
  });
})();
</script>
</body>
</html>
