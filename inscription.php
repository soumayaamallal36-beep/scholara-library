<?php
require_once 'config.php';
session_start();

if (isLoggedIn()) redirect('index.php');

$message = '';
$msgType = 'error';
$nom = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Correction de l'opérateur ?? pour PHP 5
    $nom     = isset($_POST['nom']) ? trim($_POST['nom']) : '';
    $email   = isset($_POST['email']) ? trim($_POST['email']) : '';
    $pass    = isset($_POST['password']) ? $_POST['password'] : '';
    $confirm = isset($_POST['confirm_password']) ? $_POST['confirm_password'] : '';

    if (!$nom || !$email || !$pass) {
        $message = 'Veuillez remplir tous les champs.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = 'Adresse email invalide.';
    } elseif (strlen($pass) < 8) {
        $message = 'Le mot de passe doit contenir au moins 8 caractères.';
    } elseif ($pass !== $confirm) {
        $message = 'Les mots de passe ne correspondent pas.';
    } else {
        $check = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $check->execute(array($email)); // Utilisation de array() au lieu de []
        if ($check->rowCount() > 0) {
            $message = 'Cette adresse email est déjà utilisée.';
        } else {
            $hashed = password_hash($pass, PASSWORD_DEFAULT);
            $stmt   = $pdo->prepare(
                "INSERT INTO users (nom_complet, email, password, role) VALUES (?, ?, ?, 'user')"
            );
            $stmt->execute(array($nom, $email, $hashed));
            $message = 'Compte créé avec succès !';
            $msgType = 'success';
            $nom = $email = '';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Inscription — Scholara</title>
<link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="css/stylee.css">
</head>
<body class="auth-page">

<div class="auth-box">
  <div class="auth-logo">
    <div class="logo-icon" style="width:40px;height:40px;border-radius:10px;background:#4f46e5;display:flex;align-items:center;justify-content:center;font-size:20px;">📚</div>
    <span style="font-size:24px;font-weight:800;">Scholara</span>
  </div>

  <h1 class="auth-title">Créer un compte</h1>
  <p class="auth-sub">Rejoignez la communauté académique</p>

  <?php if ($message): ?>
    <div class="msg <?php echo $msgType; ?>">
      <?php echo e($message); ?>
      <?php if ($msgType === 'success'): ?>
        &nbsp;<a href="login.php" style="color:#10b981;font-weight:700;">Se connecter →</a>
      <?php endif; ?>
    </div>
  <?php endif; ?>

  <form method="POST" autocomplete="on">
    <div class="form-group">
      <label>Nom complet</label>
      <input type="text" name="nom" placeholder="Amine Karimi" required value="<?php echo e($nom); ?>">
    </div>
    <div class="form-group">
      <label>Email universitaire</label>
      <input type="email" name="email" placeholder="vous@univ.ma" required value="<?php echo e($email); ?>">
    </div>
    <div class="form-group">
      <label>Mot de passe <span style="color:#64748b;font-weight:400;">(8 caractères min.)</span></label>
      <input type="password" name="password" placeholder="••••••••" required>
    </div>
    <div class="form-group">
      <label>Confirmer le mot de passe</label>
      <input type="password" name="confirm_password" placeholder="••••••••" required>
    </div>
    <button type="submit" class="auth-btn">Créer mon compte →</button>
  </form>

  <div class="auth-footer">
    Déjà un compte ? <a href="login.php">Se connecter</a>
  </div>
</div>

</body>
</html>