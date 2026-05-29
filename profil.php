<?php
require_once 'config.php';
session_start();
requireLogin();

$userId   = $_SESSION['user_id'];
$userName = $_SESSION['user_nom'];

// Infos complètes depuis DB
$stmtUser = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmtUser->execute([$userId]);
$user = $stmtUser->fetch();

// Stats de lecture
$stmtStats = $pdo->prepare("
    SELECT
        SUM(CASE WHEN ub.status='reading' THEN 1 ELSE 0 END) AS en_cours,
        SUM(CASE WHEN ub.status='done' THEN 1 ELSE 0 END) AS termines,
        SUM(CASE WHEN ub.status='wish' THEN 1 ELSE 0 END) AS favoris,
        COUNT(*) AS total,
        COALESCE(SUM(b.pages * ub.progress / 100), 0) AS pages_lues,
        COALESCE(AVG(b.rating), 0) AS note_moy
    FROM user_books ub
    JOIN books b ON b.id = ub.book_id
    WHERE ub.user_id = ?
");
$stmtStats->execute([$userId]);
$stats = $stmtStats->fetch();

// Initialiser toutes les clés pour éviter les warnings
$stats['en_cours']   = isset($stats['en_cours']) ? $stats['en_cours'] : 0;
$stats['termines']   = isset($stats['termines']) ? $stats['termines'] : 0;
$stats['favoris']    = isset($stats['favoris']) ? $stats['favoris'] : 0;
$stats['pages_lues'] = isset($stats['pages_lues']) ? $stats['pages_lues'] : 0;
$stats['note_moy']   = isset($stats['note_moy']) ? $stats['note_moy'] : 0;


// Annotations
$annoCount = $pdo->prepare("SELECT COUNT(*) FROM annotations WHERE user_id = ?");
$annoCount->execute([$userId]);
$nAnnotations = (int)$annoCount->fetchColumn();

// Livres par mois (12 derniers mois)
$monthly = $pdo->prepare("
    SELECT MONTH(added_at) AS mois, COUNT(*) AS total
    FROM user_books
    WHERE user_id = ? AND YEAR(added_at) = YEAR(NOW())
    GROUP BY MONTH(added_at)
");
$monthly->execute([$userId]);
$monthlyData = array_fill(1, 12, 0);
foreach ($monthly->fetchAll() as $row) {
    $monthlyData[(int)$row['mois']] = (int)$row['total'];
}

// Mettre à jour le profil (POST)
$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_profile') {
        $nom = isset($_POST['nom']) ? trim($_POST['nom']) : '';
    $bio = isset($_POST['bio']) ? trim($_POST['bio']) : '';
    $filiere = isset($_POST['filiere']) ? trim($_POST['filiere']) : '';
    if ($nom) {
        $pdo->prepare("UPDATE users SET nom_complet = ?, bio = ?, filiere = ? WHERE id = ?")
            ->execute([$nom, $bio, $filiere, $userId]);
        $_SESSION['user_nom'] = $nom;
        $userName = $nom;
        $user['bio'] = $bio;
        $user['filiere'] = $filiere;
        $message = 'Profil mis à jour avec succès !';
    }
}

$activePage = 'profile';
$lnNavActive = 'home';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Mon profil — Scholara</title>
<link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;500;600;700;800&family=Lora&family=JetBrains+Mono:wght@400;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="css/stylee.css">
<link rel="stylesheet" href="css/librinova-user.css">
</head>
<body class="ln-store">
<?php include 'includes/librinova_header.php'; ?>
<div class="ln-page-wrap">
<div class="main">
  <div class="topbar">
    <div><div class="topbar-title">Mon profil</div></div>
    <div class="search-bar">
      <span class="search-icon">🔍</span>
      <input type="text" id="searchInput" placeholder="Rechercher...">
    </div>
    <div class="topbar-right">
      <a href="importer.php" class="btn btn-primary">+ Importer</a>
    </div>
  </div>

  <div class="content-area ln-content">

    <?php if ($message): ?>
      <div style="background:var(--green-lt);border:1px solid var(--green);color:var(--green);padding:12px 16px;border-radius:var(--r);margin-bottom:20px;font-size:13px;">
        ✅ <?= e($message) ?>
      </div>
    <?php endif; ?>

    <!-- PROFIL HEADER -->
    <div class="profile-header">
      <div class="profile-av"><?= strtoupper(substr($userName, 0, 2)) ?></div>
      <div style="flex:1;">
        <div class="profile-name"><?= e($userName) ?></div>
       <div class="profile-role"><?= e(isset($user['bio']) && !empty($user['bio']) ? $user['bio'] : 'Étudiant — Scholara') ?></div>
        <?php if ($user['filiere']): ?>
          <div style="font-size:12px;color:var(--muted);margin-top:4px;">🎓 <?= e($user['filiere']) ?></div>
        <?php endif; ?>
        <div class="profile-badges" style="margin-top:12px;">
          <span class="badge badge-indigo">🎓 Membre</span>
          <?php if ($stats['termines'] >= 5): ?><span class="badge badge-gold">⭐ Lecteur assidu</span><?php endif; ?>
          <?php if ($stats['termines'] >= 10): ?><span class="badge badge-green">🏆 Expert</span><?php endif; ?>
        </div>
      </div>
      <button class="btn btn-outline" onclick="document.getElementById('edit-modal').classList.add('open')">✏️ Modifier</button>
    </div>

    <!-- STATS -->
    <div class="stats-section">
      <div class="stat-card"><div class="stat-big"><?= $stats['termines'] ?></div><div class="stat-lbl">Livres lus</div></div>
      <div class="stat-card"><div class="stat-big"><?= number_format($stats['pages_lues']) ?></div><div class="stat-lbl">Pages lues</div></div>
      <div class="stat-card"><div class="stat-big"><?= $nAnnotations ?></div><div class="stat-lbl">Annotations</div></div>
      <div class="stat-card"><div class="stat-big"><?= $stats['en_cours'] ?></div><div class="stat-lbl">En cours</div></div>
      <div class="stat-card"><div class="stat-big"><?= number_format($stats['note_moy'], 1) ?>★</div><div class="stat-lbl">Note moyenne</div></div>
      <div class="stat-card"><div class="stat-big"><?= $stats['favoris'] ?></div><div class="stat-lbl">Favoris</div></div>
    </div>

    <!-- GRAPHIQUE ACTIVITÉ -->
    <div style="background:white;border:1px solid var(--border);border-radius:var(--r-lg);padding:24px;margin-bottom:24px;">
      <div style="font-weight:700;margin-bottom:16px;">📈 Activité de lecture (cette année)</div>
      <div id="bar-chart" style="display:flex;align-items:flex-end;gap:8px;height:100px;"></div>
      <div style="display:flex;justify-content:space-between;font-size:10px;color:var(--muted2);margin-top:6px;">
        <?php foreach (['Jan','Fév','Mar','Avr','Mai','Jun','Jul','Aoû','Sep','Oct','Nov','Déc'] as $m): ?>
          <span><?= $m ?></span>
        <?php endforeach; ?>
      </div>
    </div>

    <!-- COMPTE -->
    <div style="background:white;border:1px solid var(--border);border-radius:var(--r-lg);padding:24px;">
      <div style="font-weight:700;margin-bottom:14px;">⚙️ Informations du compte</div>
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;font-size:13px;">
        <div><span style="color:var(--muted);">Email</span><div style="margin-top:4px;font-weight:600;"><?= e($user['email']) ?></div></div>
        <div><span style="color:var(--muted);">Rôle</span><div style="margin-top:4px;"><span class="badge <?= $user['role']==='admin' ? 'badge-indigo' : 'badge-user' ?>"><?= e($user['role']) ?></span></div></div>
        <div><span style="color:var(--muted);">Membre depuis</span><div style="margin-top:4px;font-weight:600;"><?= date('d M Y', strtotime($user['created_at'])) ?></div></div>
        <div><span style="color:var(--muted);">Dernière connexion</span><div style="margin-top:4px;font-weight:600;"><?= $user['last_login'] ? date('d M Y H:i', strtotime($user['last_login'])) : 'Aujourd\'hui' ?></div></div>
      </div>
      <div style="margin-top:18px;padding-top:18px;border-top:1px solid var(--border);display:flex;gap:10px;">
        <a href="mot_de_passe_oublie.php" class="btn btn-outline btn-sm">🔐 Changer le mot de passe</a>
        <a href="deconnexion.php" class="btn btn-ghost btn-sm" style="color:var(--red);">🔓 Déconnexion</a>
      </div>
    </div>

  </div>
</div>
</div>

<!-- MODAL ÉDITION -->
<div class="overlay" id="edit-modal" onclick="if(event.target===this)this.classList.remove('open')">
  <div class="modal-box">
    <h2 style="margin-bottom:20px;font-size:20px;">✏️ Modifier le profil</h2>
    <form method="POST">
      <input type="hidden" name="action" value="update_profile">
      <div class="form-group">
        <label>Nom complet</label>
        <input type="text" name="nom" value="<?= e($userName) ?>" required style="width:100%;padding:11px 14px;border:1.5px solid var(--border2);border-radius:var(--r);font-family:'Syne',sans-serif;font-size:13px;outline:none;">
      </div>
      <div class="form-group">
        <label>Biographie / Rôle</label>
       <input type="text" name="bio" value="<?= e(isset($user['bio']) ? $user['bio'] : '') ?>" placeholder="Ex: Étudiant en Master 2 Informatique" style="width:100%;padding:11px 14px;border:1.5px solid var(--border2);border-radius:var(--r);font-family:'Syne',sans-serif;font-size:13px;outline:none;">
      </div>
      <div class="form-group">
        <label>Filière / Spécialité</label>
      <input type="text" name="filiere" value="<?= e(isset($user['filiere']) ? $user['filiere'] : '') ?>" placeholder="Ex: Master Informatique" style="width:100%;padding:11px 14px;border:1.5px solid var(--border2);border-radius:var(--r);font-family:'Syne',sans-serif;font-size:13px;outline:none;">
      </div>
      <div style="display:flex;gap:10px;margin-top:20px;">
        <button type="submit" class="btn btn-primary">Enregistrer</button>
        <button type="button" class="btn btn-ghost" onclick="document.getElementById('edit-modal').classList.remove('open')">Annuler</button>
      </div>
    </form>
  </div>
</div>

<div class="toast" id="toast"><span id="t-icon">✅</span><span id="t-msg"></span></div>

<script src="js/main.js"></script>
<script>
  const data = <?= json_encode(array_values($monthlyData)) ?>;
  const max  = Math.max(...data, 1);
  const container = document.getElementById('bar-chart');
  const months = ['Jan','Fév','Mar','Avr','Mai','Jun','Jul','Aoû','Sep','Oct','Nov','Déc'];
  container.innerHTML = data.map((v, i) =>
    `<div style="flex:1;display:flex;flex-direction:column;align-items:center;gap:4px;">
       <span style="font-size:10px;color:var(--muted2);font-weight:600;">${v||''}</span>
       <div style="width:100%;background:${v === max && v > 0 ? 'var(--indigo)' : '#e8e4da'};border-radius:4px 4px 0 0;height:${Math.max((v/max)*80, 4)}px;cursor:pointer;transition:opacity 0.2s;" title="${v} livre(s) en ${months[i]}" onmouseover="this.style.opacity='0.7'" onmouseout="this.style.opacity='1'"></div>
     </div>`
  ).join('');

  document.getElementById('searchInput').addEventListener('keydown', function(e) {
    if (e.key === 'Enter' && this.value.trim()) {
      window.location.href = 'bibliotheque.php?search=' + encodeURIComponent(this.value.trim());
    }
  });
</script>

<?php include 'includes/librinova_footer.php'; ?>
</body>
</html>