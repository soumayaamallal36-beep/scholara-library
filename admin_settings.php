<?php
require_once 'config.php';
session_start();
header('Content-Type: text/html; charset=utf-8');
// حماية الصفحة
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
    die("Accès refusé !");
}

$message = "";

// 1. معالجة تحديث البيانات
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $site_name        = trim($_POST['site_name']);
    $admin_email      = trim($_POST['admin_email']);
    $site_desc        = trim($_POST['site_description']);
    $fb_url           = trim($_POST['facebook_url']);
    $ig_url           = trim($_POST['instagram_url']);
    $li_url           = trim($_POST['linkedin_url']);
    $p_color          = trim($_POST['primary_color']);
    $maintenance_mode = isset($_POST['maintenance_mode']) ? 1 : 0;

    // معالجة رفع اللوغو
    $logo_path = $_POST['current_logo'];
    if (isset($_FILES['site_logo']) && $_FILES['site_logo']['error'] === 0) {
        $uploadDir = 'uploads/';
        if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);
        $filename = 'logo_site.' . pathinfo($_FILES['site_logo']['name'], PATHINFO_EXTENSION);
        if (move_uploaded_file($_FILES['site_logo']['tmp_name'], $uploadDir . $filename)) {
            $logo_path = 'uploads/' . $filename;
        }
    }

    $sql = "UPDATE site_settings SET 
            site_name = ?, admin_email = ?, site_description = ?, 
            facebook_url = ?, instagram_url = ?, linkedin_url = ?, 
            primary_color = ?, maintenance_mode = ?, site_logo = ? 
            WHERE id = 1";
    
    $stmt = $pdo->prepare($sql);
    if ($stmt->execute([$site_name, $admin_email, $site_desc, $fb_url, $ig_url, $li_url, $p_color, $maintenance_mode, $logo_path])) {
        $message = "<div class='alert success'>✅ Paramètres enregistrés avec succès !</div>";
    } else {
        $message = "<div class='alert danger'>❌ Erreur lors de l'enregistrement.</div>";
    }
}

// 2. جلب الإعدادات الحالية
$settings = $pdo->query("SELECT * FROM site_settings WHERE id = 1")->fetch();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Configuration Système — <?= e($settings['site_name']) ?></title>
    <link rel="stylesheet" href="css/stylee.css">
    <style>
        .admin-layout { display: flex; min-height: 100vh; background: #f8fafc; }
        .admin-main { flex: 1; margin-left: 260px; padding: 40px; }
        
        .settings-container { max-width: 800px; background: white; border-radius: 16px; border: 1px solid #e2e8f0; box-shadow: var(--shadow); overflow: hidden; }
        
        /* Tabs */
        .tabs-header { display: flex; background: #f1f5f9; border-bottom: 1px solid #e2e8f0; }
        .tab-btn { padding: 15px 25px; cursor: pointer; font-weight: 700; color: #64748b; border-right: 1px solid #e2e8f0; transition: 0.3s; }
        .tab-btn:hover { background: #e2e8f0; }
        .tab-btn.active { background: white; color: #4f46e5; border-bottom: 2px solid #4f46e5; }
        
        .tab-content { display: none; padding: 30px; }
        .tab-content.active { display: block; }

        .form-group { margin-bottom: 20px; }
        label { display: block; margin-bottom: 8px; font-weight: 700; color: #334155; font-size: 13px; text-transform: uppercase; }
        input[type="text"], input[type="email"], textarea, select { width: 100%; padding: 12px; border: 1.5px solid #e2e8f0; border-radius: 10px; font-family: inherit; }
        
        .alert { padding: 15px; border-radius: 10px; margin-bottom: 20px; font-weight: 600; }
        .success { background: #ecfdf5; color: #059669; border: 1px solid #10b981; }

        .btn-save-all { background: #4f46e5; color: white; border: none; padding: 15px; width: 100%; font-weight: 800; cursor: pointer; border-radius: 0 0 16px 16px; }
    </style>
</head>
<body>

<div class="admin-layout">
    <?php include 'sidebaree.php'; ?>

    <div class="admin-main">
        <div style="margin-bottom: 25px;">
            <h1 style="font-weight: 800; font-size: 28px;">⚙️ Configuration du Système</h1>
            <p style="color: #64748b;">Gérez l'identité visuelle et technique de Scholara.</p>
        </div>

        <?= $message ?>

        <form method="POST" enctype="multipart/form-data" class="settings-container">
            <input type="hidden" name="current_logo" value="<?= e($settings['site_logo']) ?>">

            <div class="tabs-header">
                <div class="tab-btn active" onclick="openTab(event, 'general')">Général</div>
                <div class="tab-btn" onclick="openTab(event, 'seo')">SEO & Visuel</div>
                <div class="tab-btn" onclick="openTab(event, 'social')">Réseaux Sociaux</div>
            </div>

            <!-- Tab 1: Général -->
            <div id="general" class="tab-content active">
                <div class="form-group">
                    <label>Nom de l'application</label>
                    <input type="text" name="site_name" value="<?= e($settings['site_name']) ?>" required>
                </div>
                <div class="form-group">
                    <label>Email de contact (Admin)</label>
                    <input type="email" name="admin_email" value="<?= e($settings['admin_email']) ?>" required>
                </div>
                <div class="form-group">
                    <label>Maintenance du site</label>
                    <label style="display:flex; align-items:center; gap:10px; font-weight:normal; text-transform:none;">
                        <input type="checkbox" name="maintenance_mode" <?= $settings['maintenance_mode'] ? 'checked' : '' ?>> 
                        Activer le mode maintenance (Bloque l'accès aux utilisateurs)
                    </label>
                </div>
            </div>

            <!-- Tab 2: SEO & Logo -->
            <div id="seo" class="tab-content">
                <div class="form-group">
                    <label>Description du site (Meta Tags)</label>
                    <textarea name="site_description" rows="4"><?= e($settings['site_description']) ?></textarea>
                </div>
                <div style="display:grid; grid-template-columns: 1fr 1fr; gap:20px;">
                    <div class="form-group">
                        <label>Couleur Principale (Brand)</label>
                        <input type="color" name="primary_color" value="<?= $settings['primary_color'] ?>" style="height:45px;">
                    </div>
                    <div class="form-group">
                        <label>Logo du site</label>
                        <input type="file" name="site_logo" accept="image/*">
                        <?php if($settings['site_logo']): ?>
                            <img src="<?= $settings['site_logo'] ?>" style="height:30px; margin-top:10px; display:block;">
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Tab 3: Social -->
            <div id="social" class="tab-content">
                <div class="form-group">
                    <label>URL Facebook</label>
                    <input type="text" name="facebook_url" value="<?= e($settings['facebook_url']) ?>" placeholder="https://facebook.com">
                </div>
                <div class="form-group">
                    <label>URL Instagram</label>
                    <input type="text" name="instagram_url" value="<?= e($settings['instagram_url']) ?>" placeholder="https://instagram.com">
                </div>
                <div class="form-group">
                    <label>URL LinkedIn</label>
                    <input type="text" name="linkedin_url" value="<?= e($settings['linkedin_url']) ?>" placeholder="https://linkedin.com">
                </div>
            </div>

            <button type="submit" class="btn-save-all">💾 Enregistrer les modifications</button>
        </form>
    </div>
</div>

<script>
function openTab(evt, tabName) {
    var i, tabcontent, tablinks;
    tabcontent = document.getElementsByClassName("tab-content");
    for (i = 0; i < tabcontent.length; i++) {
        tabcontent[i].classList.remove("active");
    }
    tablinks = document.getElementsByClassName("tab-btn");
    for (i = 0; i < tablinks.length; i++) {
        tablinks[i].classList.remove("active");
    }
    document.getElementById(tabName).classList.add("active");
    evt.currentTarget.classList.add("active");
}
</script>

</body>
</html>