<?php
require_once 'config.php';
session_start();

// 1. جلب معلومات الكتاب
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$stmt = $pdo->prepare("SELECT * FROM books WHERE id = ?");
$stmt->execute([$id]);
$book = $stmt->fetch();

if (!$book) { die("Livre introuvable !"); }

// 2. معالجة التعديل (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title         = $_POST['title'];
    $id_auteur     = (int)$_POST['id_auteur']; // التعديل الجديد لربط المعرف الذكي
    $genre         = $_POST['genre'];
    $description   = $_POST['description'];
    $cover_color   = $_POST['cover_color'];
    $external_url  = $_POST['external_url'];
    $download_link = $_POST['download_link'];

    // معالجة الصورة (إلا بدلتيها)
    $cover_url = $book['cover_url']; // القيمة القديمة
    if (isset($_FILES['cover_image']) && $_FILES['cover_image']['error'] === 0) {
        $uploadDir = 'uploads/covers/';
        $filename = time() . '_' . $_FILES['cover_image']['name'];
        if (move_uploaded_file($_FILES['cover_image']['tmp_name'], $uploadDir . $filename)) {
            $cover_url = $uploadDir . $filename;
        }
    }

    // تعديل الاستعلام ليشمل id_auteur في قاعدة البيانات بدلاً من الاسم النصي القديم
    $sql = "UPDATE books SET 
            title=?, id_auteur=?, genre=?, description=?, 
            cover_color=?, cover_url=?, external_url=?, file_path=? 
            WHERE id=?";
    
    $stmt = $pdo->prepare($sql);
    if ($stmt->execute([$title, $id_auteur, $genre, $description, $cover_color, $cover_url, $external_url, $download_link, $id])) {
        header("Location: admin.php?success=updated");
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Modifier : <?= htmlspecialchars($book['title']) ?></title>
    <link rel="stylesheet" href="css/stylee.css">
    <style>
        .admin-layout { display: flex; min-height: 100vh; background: var(--cream); }
        .admin-main { flex: 1; margin-left: 260px; padding: 40px; display: flex; justify-content: center; }
        
        .edit-card { 
            background: white; padding: 35px; border-radius: var(--r-lg); 
            box-shadow: var(--shadow); width: 100%; max-width: 700px; border: 1px solid var(--border);
        }
        .form-group { margin-bottom: 20px; }
        label { display: block; margin-bottom: 8px; font-weight: 700; font-size: 13px; color: var(--ink); }
        input[type="text"], textarea, select { 
            width: 100%; padding: 12px; border: 1.5px solid var(--border2); 
            border-radius: var(--r); font-family: 'Syne', sans-serif; font-size: 14px;
        }
        .grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
        .btn-save { background: var(--indigo); color: white; border: none; padding: 14px; border-radius: var(--r); cursor: pointer; font-weight: 700; width: 100%; }
        .btn-save:hover { background: var(--indigo2); }
        h2 { font-family: 'Lora', serif; font-size: 24px; margin-bottom: 25px; }
    </style>
</head>
<body>

<div class="admin-layout">
    <!-- استدعاء السايدبار -->
    <?php include 'sidebaree.php'; ?>

    <div class="admin-main">
        <div class="edit-card">
            <h2>✏️ Modifier le livre</h2>
            
            <form method="POST" enctype="multipart/form-data">
                <div class="grid-2">
                    <div class="form-group">
                        <label>Titre du livre</label>
                        <input type="text" name="title" value="<?= htmlspecialchars($book['title']) ?>" required>
                    </div>
                    
                    <!-- التعديل الجديد: قائمة الاختيار الذكية والمربوطة بجدول المؤلفين -->
                    <div class="form-group">
                        <label>Auteur</label>
                        <select name="id_auteur" required>
                            <option value="">-- Sélectionner l'auteur --</option>
                            <?php
                            $auth_stmt = $pdo->query("SELECT id, nom FROM auteurs ORDER BY nom ASC");
                            while ($auth = $auth_stmt->fetch()) {
                                $selected = ($auth['id'] == $book['id_auteur']) ? 'selected' : '';
                                echo '<option value="'.$auth['id'].'" '.$selected.'>'.htmlspecialchars($auth['nom']).'</option>';
                            }
                            ?>
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label>Genre / Catégorie</label>
                    <select name="genre">
                        <?php
                        $cats = $pdo->query("SELECT name FROM categories ORDER BY name")->fetchAll();
                        foreach ($cats as $cat) {
                            $selected = ($cat['name'] == $book['genre']) ? 'selected' : '';
                            echo '<option value="'.htmlspecialchars($cat['name']).'" '.$selected.'>'.htmlspecialchars($cat['name']).'</option>';
                        }
                        ?>
                    </select>
                </div>

                <div class="form-group">
                    <label>Description / Résumé</label>
                    <textarea name="description"><?= htmlspecialchars($book['description']) ?></textarea>
                </div>

                <div class="grid-2">
                    <div class="form-group">
                        <label>Couleur de secours (Hex)</label>
                        <input type="color" name="cover_color" value="<?= $book['cover_color'] ?: '#4f46e5' ?>" style="height:45px; cursor:pointer; width:100%; border:none;">
                    </div>
                    <div class="form-group">
                        <label>Image de couverture (Modifier)</label>
                        <input type="file" name="cover_image" accept="image/*">
                        <?php if($book['cover_url']): ?>
                            <small style="color:var(--muted)">Image actuelle : <?= basename($book['cover_url']) ?></small>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="form-group">
                    <label>Lien Source (Externe)</label>
                    <input type="text" name="external_url" value="<?= htmlspecialchars($book['external_url']) ?>">
                </div>

                <div class="form-group">
                    <label>Lien direct PDF (Téléchargement)</label>
                    <input type="text" name="download_link" value="<?= htmlspecialchars($book['file_path']) ?>">
                </div>

                <div style="display:flex; gap:15px; margin-top:30px;">
                    <button type="submit" class="btn-save">💾 Sauvegarder les modifications</button>
                    <a href="admin.php" class="btn btn-ghost" style="text-align:center; flex:1; text-decoration:none; padding:14px; border:1px solid var(--border); border-radius:var(--r);">Annuler</a>
                </div>
            </form>
        </div>
    </div>
</div>

</body>
</html>