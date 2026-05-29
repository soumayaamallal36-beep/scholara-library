<?php
// ══════════════════════════════════════════════════
//  SCHOLARA — deconnexion.php
//  Version compatible PHP 5.4+ (EasyPHP 14)
// ══════════════════════════════════════════════════

session_start();

// Check ila config.php kayna bach may tragicch error khor
if (file_exists('config.php')) {
    require_once 'config.php';
}

// Correction dyal Line 10 & 11 (remplacement de ?? par isset)
$userName = isset($_SESSION['user_nom']) ? $_SESSION['user_nom'] : 'Utilisateur';
$userRole = isset($_SESSION['user_role']) ? $_SESSION['user_role'] : 'user';

// Détruire complètement la session
$_SESSION = array();

if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(), '', time() - 42000,
        $params['path'], $params['domain'],
        $params['secure'], $params['httponly']
    );
}

session_destroy();

// Fonction de secours si e() n'existe pas dans config.php
if (!function_exists('e')) {
    function e($text) {
        return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1.0">
    <title>Déconnexion — Scholara</title>
    <link href="https://googleapis.com" rel="stylesheet">
    <!-- Verifier bien que le fichier stylee.css existe dans le dossier css/ -->
    <link rel="stylesheet" href="css/stylee.css">
    <style>
      :root {
        --indigo: #4f46e5;
        --indigo-lt: #c7d2fe;
        --cream: #f9fafb;
        --border: #e5e7eb;
        --ink: #111827;
        --muted: #6b7280;
        --muted2: #9ca3af;
        --r-xl: 1rem;
        --shadow-lg: 0 10px 15px -3px rgba(0, 0, 0, 0.1);
        --bounce: cubic-bezier(0.34, 1.56, 0.64, 1);
      }
      body {
        background: var(--cream);
        display: flex;
        align-items: center;
        justify-content: center;
        min-height: 100vh;
        margin: 0;
        font-family: 'Syne', sans-serif;
        overflow: hidden;
      }
      .logout-card {
        background: white;
        border: 1px solid var(--border);
        border-radius: var(--r-xl);
        padding: 48px 40px;
        text-align: center;
        max-width: 420px;
        width: 90%;
        box-shadow: var(--shadow-lg);
        animation: cardIn 0.5s var(--bounce) both;
      }
      @keyframes cardIn {
        from { opacity:0; transform:translateY(24px) scale(0.96); }
        to   { opacity:1; transform:translateY(0) scale(1); }
      }
      .logout-icon {
        width: 72px; height: 72px; border-radius: 50%;
        background: linear-gradient(135deg, var(--indigo-lt), #e0e7ff);
        display: flex; align-items: center; justify-content: center;
        font-size: 30px; margin: 0 auto 20px;
        animation: iconPop 0.6s 0.2s var(--bounce) both;
      }
      @keyframes iconPop {
        from { transform: scale(0); }
        to   { transform: scale(1); }
      }
      .logout-title {
        font-family: 'Lora', serif;
        font-size: 22px; font-weight: 600;
        margin: 0 0 8px 0; color: var(--ink);
      }
      .logout-sub {
        font-size: 13px; color: var(--muted);
        line-height: 1.6; margin-bottom: 28px;
      }
      .logout-sub strong { color: var(--ink); }
      .countdown {
        font-size: 12px; color: var(--muted2);
        margin-bottom: 20px;
        font-family: monospace;
      }
      .progress-ring {
        width: 36px; height: 36px;
        margin: 0 auto 16px;
        transform: rotate(-90deg);
      }
      .progress-ring circle {
        fill: none;
        stroke-width: 3;
        stroke-linecap: round;
      }
      .ring-bg  { stroke: #f3f4f6; }
      .ring-fill {
        stroke: var(--indigo);
        stroke-dasharray: 100;
        stroke-dashoffset: 0;
        transition: stroke-dashoffset 1s linear;
      }
      .btn-group { display: flex; gap: 10px; justify-content: center; flex-wrap: wrap; }
      .btn {
        padding: 10px 20px; border-radius: 8px; text-decoration: none; font-weight: 600; font-size: 14px;
      }
      .btn-primary { background: var(--indigo); color: white; }
      .btn-outline { border: 1px solid var(--border); color: var(--ink); }
      .divider-or {
        display: flex; align-items: center; gap: 12px;
        margin: 20px 0; font-size: 11px; color: var(--muted2);
      }
      .divider-or::before, .divider-or::after {
        content: ''; flex: 1; height: 1px; background: var(--border);
      }
    </style>
</head>
<body>

<div class="logout-card">
  <div class="logout-icon">👋</div>

  <h1 class="logout-title">Au revoir, <?php echo e(current(explode(' ', $userName))); ?> !</h1>
  <p class="logout-sub">
    Vous avez été déconnecté de <strong>Scholara</strong> avec succès.<br>
    Vos données de lecture ont été sauvegardées.
  </p>

  <svg class="progress-ring" viewBox="0 0 36 36">
    <circle class="ring-bg" cx="18" cy="18" r="15.9"/>
    <circle class="ring-fill" cx="18" cy="18" r="15.9" id="ring"/>
  </svg>

  <div class="countdown">Redirection dans <span id="timer">4</span>s…</div>

  <div class="btn-group">
    <a href="connexion.php" class="btn btn-primary">🔐 Se reconnecter</a>
    <a href="inscription.php" class="btn btn-outline">📚 Créer un compte</a>
  </div>

  <div class="divider-or">ou</div>

  <div style="font-size:12px; color:var(--muted);">
    Retourner à l'accueil ?
    <a href="connexion.php" style="color:var(--indigo); font-weight:600; text-decoration:none; margin-left:4px;">
      Page de connexion →
    </a>
  </div>
</div>

<script>
let sec = 4;
const timerEl = document.getElementById('timer');
const ringEl  = document.getElementById('ring');
const total   = 100;

const iv = setInterval(() => {
  sec--;
  if (timerEl) timerEl.textContent = sec;
  
  if (ringEl) {
    ringEl.style.strokeDashoffset = total - (total * (4 - sec) / 4);
  }

  if (sec <= 0) {
    clearInterval(iv);
    window.location.href = 'connexion.php';
  }
}, 1000);
</script>

</body>
</html>