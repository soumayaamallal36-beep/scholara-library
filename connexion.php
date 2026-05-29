<?php
require_once 'config.php';
session_start();

// دالة مساعدة للتأكد من وجود e() لتجنب الأخطاء
if (!function_exists('e')) {
    function e($string) {
        return htmlspecialchars($string, ENT_QUOTES, 'UTF-8');
    }
}

$message = '';
$msgType = 'error';
if (!empty($_SESSION['auth_notice'])) {
    $message = $_SESSION['auth_notice'];
    $msgType = 'info';
    unset($_SESSION['auth_notice']);
}

// Redirection si déjà connecté
if (isLoggedIn()) {
    redirect(isAdmin() ? 'admin.php' : 'index.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Correction pour PHP 5 (EasyPHP)
    $email    = isset($_POST['email']) ? trim($_POST['email']) : '';
    $password = isset($_POST['password']) ? $_POST['password'] : '';

    if (empty($email) || empty($password)) {
        $message = 'Veuillez remplir tous les champs.';
    } else {
        // البحث عن المستخدم
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? LIMIT 1");
        $stmt->execute(array($email));
        $user = $stmt->fetch();

        if ($user) {
            // التحقق من المود باس
            if (password_verify($password, $user['password'])) {
                
                // Mise à jour de la dernière connexion
                $upd = $pdo->prepare("UPDATE users SET last_login = NOW() WHERE id = ?");
                $upd->execute(array($user['id']));

                $_SESSION['user_id']   = $user['id'];
                $_SESSION['user_nom']  = $user['nom_complet'];
                $_SESSION['user_role'] = $user['role'];

                $redirect = isset($_GET['redirect']) ? trim($_GET['redirect']) : '';
                $safeRedirect = '';
                if ($redirect !== '' && preg_match('#^[a-zA-Z0-9_/\\-]+\\.php(\\?[^\\s#]*)?$#', $redirect)) {
                    $safeRedirect = $redirect;
                }

                if ($user['role'] === 'admin') {
                    header('Location: admin.php');
                } else {
                    if ($safeRedirect !== '') {
                        header('Location: ' . $safeRedirect);
                    } else {
                        header('Location: index.php');
                    }
                }
                exit();
            } else {
                // هاد السطر اختياري، كيبين ليك طول المود باس المخزن فالداتابيز باش تعرف واش مقطوع
                // $message = 'Mot de passe incorrect. (Hash length: ' . strlen($user['password']) . ')';
                $message = 'Email ou mot de passe incorrect.';
            }
        } else {
            $message = 'Email ou mot de passe incorrect.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion — Scholara</title>
    <link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;500;600;700;800&family=Lora&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/stylee.css">
</head>
<body class="auth-page">

<div class="auth-box">
  <div class="auth-logo">
    <div class="logo-icon" style="width:40px;height:40px;border-radius:10px;background:#4f46e5;display:flex;align-items:center;justify-content:center;font-size:20px;">📚</div>
    <span style="font-size:24px;font-weight:800;">Scholara</span>
  </div>

  <h1 class="auth-title">Bon retour 👋</h1>
  <p class="auth-sub">Accédez à votre bibliothèque académique</p>

  <?php if ($message): ?>
    <div class="msg <?php echo $msgType; ?>" style="<?php echo $msgType === 'info' ? 'background:#e0f2fe;color:#0369a1;' : 'background: #fee2e2; color: #b91c1c;'; ?> padding: 12px; border-radius: 8px; margin-bottom: 15px; text-align: center;">
        <?php echo e($message); ?>
    </div>
  <?php endif; ?>

  <form method="POST" autocomplete="on">
    <div class="form-group">
      <label for="email">Adresse email</label>
      <input type="email" id="email" name="email"
             placeholder="votre@email.ma" required autofocus
             value="<?php echo isset($_POST['email']) ? e($_POST['email']) : ''; ?>">
    </div>
    <div class="form-group">
      <label for="password">Mot de passe</label>
      <input type="password" id="password" name="password"
             placeholder="••••••••" required>
    </div>
    <button type="submit" class="auth-btn">Se connecter →</button>
  </form>

  <div class="auth-footer" style="margin-top:16px;">
    <a href="mot_de_passe_oublie.php">Mot de passe oublié ?</a>
  </div>
  <div class="auth-footer">
    Pas encore de compte ? <a href="register.php">Créer un compte</a>
  </div>
</div>

</body>
</html>