<?php
session_start();
require_once 'config.php';
$message = "";
if (!isset($_GET['token']) || $_GET['token'] !== ($_SESSION['reset_token'] ?? '')) {
    die("Lien invalide ou expiré.");
}
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $new = $_POST['password'];
    if (strlen($new) < 6) {
        $message = "Mot de passe trop court (minimum 6 caractères).";
    } else {
        $hashed = password_hash($new, PASSWORD_DEFAULT);
        $email = $_SESSION['reset_email'];
        $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE email = ?");
        $stmt->execute([$hashed, $email]);
        unset($_SESSION['reset_token'], $_SESSION['reset_email']);
        $message = "Mot de passe modifié. <a href='connexion.php'>Connectez-vous</a>";
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head><meta charset="UTF-8"><title>Nouveau mot de passe</title><link rel="stylesheet" href="css/stylee.css"><style>body{background:var(--cream);display:flex;justify-content:center;align-items:center;min-height:100vh;}.box{background:white;padding:40px;border-radius:var(--r-xl);width:400px;}</style></head>
<body>
<div class="box">
    <h2>Nouveau mot de passe</h2>
    <?php if($message) echo "<p>$message</p>"; ?>
    <form method="POST">
        <input type="password" name="password" placeholder="Nouveau mot de passe (6+ caractères)" required style="width:100%;padding:10px;margin:10px 0;">
        <button type="submit" class="btn btn-primary">Modifier</button>
    </form>
</div>
</body>
</html>