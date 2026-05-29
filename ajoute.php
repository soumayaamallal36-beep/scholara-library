<?php
require_once 'config.php';
session_start();

// حماية الصفحة
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
    die("Accès refusé !");
}

$message = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title         = $_POST['title'];
    $author        = $_POST['author'];
    $genre         = $_POST['genre'];
    $description   = $_POST['description'];
    $cover_color   = $_POST['cover_color'];
    $external_url  = $_POST['external_url'];
    $download_link = $_POST['download_link'];
    $user_id       = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : 1;

    // معالجة الصورة
    $cover_url = null;
    if (isset($_FILES['cover_image']) && $_FILES['cover_image']['error'] === 0) {
        $uploadDir = 'uploads/covers/';
        if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);
        $filename = time() . '_' . $_FILES['cover_image']['name'];
        if (move_uploaded_file($_FILES['cover_image']['tmp_name'], $uploadDir . $filename)) {
            $cover_url = 'uploads/covers/' . $filename;
        }
    }

    try {
        $sql = "INSERT INTO books (title, author, genre, description, cover_color, cover_url, external_url, file_path, added_by, created_at) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$title, $author, $genre, $description, $cover_color, $cover_url, $external_url, $download_link, $user_id]);
        
        header("Location: admin.php?success=1");
        exit;
    } catch (Exception $e) {
        $message = "<div style='color:red; margin-bottom:15px;'>Erreur : " . $e->getMessage() . "</div>";
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Ajouter un Livre — Scholara Admin</title>
    <link rel="stylesheet" href="css/stylee.css">
    <style>
        /* Layout تقسيم الشاشة */
        .admin-layout { display: flex; min-height: 100vh; background: var(--cream); }
        .admin-main { flex: 1; margin-left: 260px; padding: 40px; }
        
        /* ستايل الفورم */
        .ajoute-card { 
            background: white; 
            padding: 35px; 
            border-radius: var(--r-lg); 
            box-shadow: var(--shadow); 
            max-width: 700px; 
            margin: 0 auto;
            border: 1px solid var(--border);
        }
        .form-group { margin-bottom: 20px; }
        label { display: block; margin-bottom: 8px; font-weight: 700; font-size: 13px; color: var(--ink); }
        input[type="text"], input[type="url"], textarea, select { 
            width: 100%; padding: 12px; border: 1.5px solid var(--border2); 
            border-radius: var(--r); font-family: 'Syne', sans-serif; font-size: 14px;
        }
        textarea { height: 100px; resize: vertical; }
        .grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
        
        h2 { font-family: 'Lora', serif; font-size: 24px; margin-bottom: 25px; color: var(--ink); }
        .btn-group { display: flex; gap: 15px; margin-top: 30px; }
        .btn-full { flex: 1; justify-content: center; padding: 14px; }
    </style>
</head>
<body>

<div class="admin-layout">
    <!-- استدعاء السايدبار -->
    <?php include 'sidebaree.php'; ?>

    <div class="admin-main">
        <div class="ajoute-card">
            <h2>📚 Ajouter un nouveau livre</h2>
            <?= $message ?>
            
            <form method="POST" enctype="multipart/form-data">
                <div class="grid-2">
                    <div class="form-group">
                        <label>Titre du livre</label>
                        <input type="text" name="title" placeholder="Ex: L'Art de la Guerre" required>
                    </div>
                    <div class="form-group">
                       
                        <div class="form-group">
    <label>Sélectionner l'Auteur *</label>
    <select name="id_auteur" required class="form-control">
        <option value="">-- Choisir un auteur enregistré --</option>
        <?php
        // Requête pour récupérer les auteurs
        $auth_stmt = $pdo->query("SELECT id, nom FROM auteurs ORDER BY nom ASC");
        while ($auth = $auth_stmt->fetch()) {
            echo "<option value='".$auth['id']."'>".$auth['nom']."</option>";
        }
        ?>
    </select>
</div>
                    </div>
                </div>

                <div class="form-group">
                    <label>Genre / Catégorie</label>
                    <select name="genre">
                        <?php
                        $cats = $pdo->query("SELECT name FROM categories ORDER BY name")->fetchAll();
                        foreach ($cats as $cat) {
                            echo '<option value="'.htmlspecialchars($cat['name']).'">'.htmlspecialchars($cat['name']).'</option>';
                        }
                        ?>
                    </select>
                </div>

                <div class="form-group">
                    <label>Description / Résumé</label>
                    <textarea name="description" placeholder="Écrivez un court résumé du livre..."></textarea>
                </div>

                <div class="grid-2">
                    <div class="form-group">
                        <label>Couleur de secours (Hex)</label>
                        <input type="color" name="cover_color" value="#4f46e5" style="height:45px; cursor:pointer;">
                    </div>
                    <div class="form-group">
                        <label>Image de couverture</label>
                        <input type="file" name="cover_image" accept="image/*">
                    </div>
                </div>

                <div class="form-group">
                    <label>Lien Source (Externe)</label>
                    <input type="text" name="external_url" placeholder="https://exemple.com">
                </div>

                <div class="form-group">
                    <label>Lien direct PDF (Téléchargement)</label>
                    <input type="text" name="download_link" placeholder="https://exemple.com.pdf">
                </div>

                <div class="btn-group">
                    <button type="submit" class="btn btn-primary btn-full">💾 Enregistrer le livre</button>
                    <a href="admin.php" class="btn btn-ghost btn-full" style="text-align:center; text-decoration:none;">Annuler</a>
                </div>
            </form>
        </div>
    </div>
</div>

</body>
</html>