<?php
require_once 'config.php';
session_start();

// حماية الصفحة
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
    die("Accès refusé !");
}

$message = "";

// 1. إضافة تصنيف جديد
if (isset($_POST['add_category'])) {
    $name = trim($_POST['cat_name']);
    if (!empty($name)) {
        try {
            $stmt = $pdo->prepare("INSERT INTO categories (name) VALUES (?)");
            $stmt->execute([$name]);
            $message = "<div class='alert success'>✅ Catégorie '$name' ajoutée !</div>";
        } catch (Exception $e) {
            $message = "<div class='alert danger'>❌ Erreur : Cette catégorie existe déjà.</div>";
        }
    }
}

// 2. حذف تصنيف
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $pdo->prepare("DELETE FROM categories WHERE id = ?")->execute([$id]);
    header("Location: admin_categories.php");
    exit;
}

// 3. جلب جميع التصنيفات
$categories = $pdo->query("SELECT * FROM categories ORDER BY name ASC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Gestion des Catégories — Scholara</title>
    <link rel="stylesheet" href="css/stylee.css">
    <style>
        .admin-layout { display: flex; min-height: 100vh; background: #f8fafc; }
        .admin-main { flex: 1; margin-left: 260px; padding: 40px; }
        
        .page-header { margin-bottom: 30px; }
        .page-header h1 { font-family: 'Syne', sans-serif; font-size: 28px; font-weight: 800; color: #1e293b; }

        .cat-manager { display: grid; grid-template-columns: 1fr 1.5fr; gap: 30px; }

        /* ستايل الفورم */
        .card { background: white; padding: 25px; border-radius: 16px; border: 1px solid #e2e8f0; box-shadow: 0 4px 6px rgba(0,0,0,0.05); height: fit-content; }
        .card h3 { margin-bottom: 20px; font-size: 18px; color: #334155; }
        
        .form-group { margin-bottom: 15px; }
        input[type="text"] { width: 100%; padding: 12px; border: 1.5px solid #e2e8f0; border-radius: 10px; font-family: inherit; }
        .btn-add { width: 100%; background: #4f46e5; color: white; border: none; padding: 12px; border-radius: 10px; font-weight: 700; cursor: pointer; transition: 0.3s; }
        .btn-add:hover { background: #4338ca; transform: translateY(-2px); }

        /* ستايل الجدول */
        .cat-table { width: 100%; border-collapse: collapse; background: white; border-radius: 12px; overflow: hidden; border: 1px solid #e2e8f0; }
        .cat-table th, .cat-table td { padding: 15px; text-align: left; border-bottom: 1px solid #f1f5f9; }
        .cat-table th { background: #f8fafc; font-size: 12px; text-transform: uppercase; color: #64748b; font-weight: 700; }
        
        .btn-del { color: #ef4444; text-decoration: none; font-weight: 600; font-size: 13px; padding: 5px 10px; border-radius: 6px; transition: 0.2s; }
        .btn-del:hover { background: #fef2f2; }

        .alert { padding: 15px; border-radius: 10px; margin-bottom: 20px; font-size: 14px; font-weight: 600; }
        .success { background: #ecfdf5; color: #059669; border: 1px solid #10b981; }
        .danger { background: #fef2f2; color: #dc2626; border: 1px solid #ef4444; }
    </style>
</head>
<body>

<div class="admin-layout">
    <?php include 'sidebaree.php'; ?>

    <div class="admin-main">
        <div class="page-header">
            <h1>📁 Gestion des Catégories</h1>
            <p>Ajoutez ou supprimez les genres littéraires disponibles sur la plateforme.</p>
        </div>

        <?= $message ?>

        <div class="cat-manager">
            <!-- فورم الإضافة -->
            <div class="card">
                <h3>Ajouter un genre</h3>
                <form method="POST">
                    <div class="form-group">
                        <input type="text" name="cat_name" placeholder="Nom (ex: Informatique, Poésie...)" required>
                    </div>
                    <button type="submit" name="add_category" class="btn-add">➕ Créer la catégorie</button>
                </form>
            </div>

            <!-- لاليست ديال التصنيفات -->
            <div class="card" style="padding: 0;">
                <table class="cat-table">
                    <thead>
                        <tr>
                            <th>Nom de la catégorie</th>
                            <th style="text-align: right;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($categories as $cat): ?>
                        <tr>
                            <td style="font-weight: 600; color: #1e293b;"><?= htmlspecialchars($cat['name']) ?></td>
                            <td style="text-align: right;">
                                <a href="admin_categories.php?delete=<?= $cat['id'] ?>" class="btn-del" onclick="return confirm('Supprimer cette catégorie ؟')">🗑️ Supprimer</a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if(empty($categories)) echo "<tr><td colspan='2' style='text-align:center; color:#94a3b8;'>Aucune catégorie trouvée.</td></tr>"; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

</body>
</html>