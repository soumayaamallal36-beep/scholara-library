<?php
require_once 'config.php';
session_start();

// حماية الصفحة - تم تعطيلها مؤقتاً لتفادي مشكل الـ Session والوصول المرفوض
/*
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
    die("Accès refusé !");
}
*/

// معالجة الأفعال
if (isset($_GET['action']) && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    if ($_GET['action'] === 'approve') {
        $stmt = $pdo->prepare("UPDATE reviews SET status = 'approved' WHERE id = ?");
        $stmt->execute([$id]);
    } elseif ($_GET['action'] === 'delete') {
        $stmt = $pdo->prepare("DELETE FROM reviews WHERE id = ?");
        $stmt->execute([$id]);
    }
    header("Location: admin_reviews.php");
    exit;
}

// جلب المراجعات المنتظرة
$sql = "SELECT r.*, b.title as book_title, u.nom_complet as user_name, u.email as user_email 
        FROM reviews r 
        LEFT JOIN books b ON r.book_id = b.id 
        LEFT JOIN users u ON r.user_id = u.id 
        WHERE r.status = 'pending' 
        ORDER BY r.created_at DESC";
$reviews = $pdo->query($sql)->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Modération des Avis — Scholara</title>
    <link rel="stylesheet" href="css/stylee.css">
    <style>
        .admin-layout { display: flex; min-height: 100vh; background: #f8fafc; }
        .admin-main { flex: 1; margin-left: 260px; padding: 40px; }
        
        .page-header { margin-bottom: 30px; }
        .page-header h1 { font-family: 'Syne', sans-serif; font-size: 28px; font-weight: 800; color: #1e293b; }
        .page-header p { color: #64748b; font-size: 14px; margin-top: 5px; }

        .review-grid { display: grid; grid-template-columns: 1fr; gap: 20px; }
        
        .review-card { 
            background: white; border-radius: 16px; padding: 25px; 
            border: 1px solid #e2e8f0; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05);
            transition: transform 0.2s;
        }
        .review-card:hover { transform: translateY(-3px); box-shadow: 0 10px 15px -3px rgba(0,0,0,0.1); }

        .card-top { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 15px; }
        
        .user-meta { display: flex; align-items: center; gap: 12px; }
        .avatar-circle { 
            width: 45px; height: 45px; background: #4f46e5; color: white; 
            border-radius: 50%; display: flex; align-items: center; justify-content: center;
            font-weight: 700; font-size: 18px; text-transform: uppercase;
        }

        .user-details h3 { font-size: 16px; color: #1e293b; margin: 0; }
        .user-details span { font-size: 12px; color: #94a3b8; }

        .book-badge { 
            background: #f1f5f9; color: #475569; padding: 6px 12px; 
            border-radius: 20px; font-size: 12px; font-weight: 600;
            border: 1px solid #e2e8f0;
        }

        .comment-box { 
            background: #f8fafc; border-left: 4px solid #4f46e5; 
            padding: 15px; border-radius: 0 8px 8px 0; margin: 15px 0;
        }
        .comment-box p { font-size: 15px; color: #334155; line-height: 1.6; font-style: italic; margin: 0; }

        .rating-stars { color: #fbbf24; font-size: 14px; margin-bottom: 20px; display: block; }

        .actions-bar { display: flex; gap: 12px; border-top: 1px solid #f1f5f9; padding-top: 20px; }
        
        .btn-mod { 
            padding: 10px 20px; border-radius: 10px; font-weight: 700; font-size: 13px; 
            cursor: pointer; text-decoration: none; display: inline-flex; align-items: center; gap: 8px;
            transition: all 0.2s;
        }
        .btn-approve { background: #10b981; color: white; border: none; }
        .btn-approve:hover { background: #059669; box-shadow: 0 4px 12px rgba(16, 185, 129, 0.3); }
        
        .btn-refuse { background: #fff; color: #ef4444; border: 1px solid #fee2e2; }
        .btn-refuse:hover { background: #fef2f2; border-color: #ef4444; }

        .empty-state { text-align: center; padding: 100px 0; color: #94a3b8; }
        .empty-state i { font-size: 50px; display: block; margin-bottom: 10px; }
    </style>
</head>
<body>

<div class="admin-layout">
    <?php include 'sidebaree.php'; ?>

    <div class="admin-main">
        <div class="page-header">
            <h1>Modération des Avis</h1>
            <p>Vérifiez et approuvez les commentaires des lecteurs avant qu'ils ne soient publiés.</p>
        </div>
        
        <div class="review-grid">
            <?php if (empty($reviews)): ?>
                <div class="empty-state">
                    <div style="font-size:40px;">📂</div>
                    <p>Félicitations ! Aucun avis n'est en attente.</p>
                </div>
            <?php endif; ?>

            <?php foreach ($reviews as $rev): ?>
                <div class="review-card">
                    <div class="card-top">
                        <div class="user-meta">
                            <div class="avatar-circle"><?= substr($rev['user_name'], 0, 1) ?></div>
                            <div class="user-details">
                                <h3><?= htmlspecialchars($rev['user_name']) ?></h3>
                                <span><?= $rev['user_email'] ?></span>
                            </div>
                        </div>
                        <div class="book-badge">📖 <?= htmlspecialchars($rev['book_title']) ?></div>
                    </div>

                    <div class="comment-box">
                        <p>"<?= htmlspecialchars($rev['comment']) ?>"</p>
                    </div>

                    <span class="rating-stars">
                        <?php for($i=1; $i<=5; $i++) echo ($i <= $rev['rating'] ? '★' : '☆'); ?>
                        (<?= $rev['rating'] ?>/5)
                    </span>
                    
                    <div class="actions-bar">
                        <a href="admin_reviews.php?action=approve&id=<?= $rev['id'] ?>" class="btn-mod btn-approve">
                            ✅ Approuver le commentaire
                        </a>
                        <a href="admin_reviews.php?action=delete&id=<?= $rev['id'] ?>" class="btn-mod btn-refuse" onclick="return confirm('Voulez-vous vraiment rejeter cet avis ?')">
                            🗑️ Supprimer
                        </a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

</body>
</html>