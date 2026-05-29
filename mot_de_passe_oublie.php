<?php
session_start();
require_once 'config.php';
$message = "";
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = $_POST['email'];
    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->execute([$email]);
    if ($stmt->rowCount() > 0) {
        $token = bin2hex(random_bytes(32));
        $_SESSION['reset_token'] = $token;
        $_SESSION['reset_email'] = $email;
        header("Location: reset_password.php?token=$token");
        exit();
    } else {
        $message = "Aucun compte avec cet email.";
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head><meta charset="UTF-8"><title>Mot de passe oublié</title><link rel="stylesheet" href="css/stylee.css"><style>body{background:var(--cream);display:flex;justify-content:center;align-items:center;min-height:100vh;}.box{background:white;padding:40px;border-radius:var(--r-xl);width:400px;}</style></head>
<body>
<div class="box">
    <h2>Réinitialisation</h2>
    <?php if($message) echo "<p style='color:red;'>$message</p>"; ?>
    <form method="POST"><input type="email" name="email" placeholder="Votre email" required style="width:100%;padding:10px;margin:10px 0;"><button type="submit" class="btn btn-primary">Envoyer le lien</button></form>
    <p><a href="connexion.php">Retour à la connexion</a></p>
</div>
</body>
</html>