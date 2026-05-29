<?php
require_once 'config.php';
session_start();
requireLogin();

if (!isset($_SESSION['scholara_cart']) || !is_array($_SESSION['scholara_cart'])) {
    $_SESSION['scholara_cart'] = array();
}

if (isset($_GET['add'])) {
    $id = (int)$_GET['add'];
    if ($id > 0) {
        if (!in_array($id, $_SESSION['scholara_cart'], true)) {
            $_SESSION['scholara_cart'][] = $id;
        }
        header('Location: panier.php');
        exit;
    }
}

if (isset($_GET['remove'])) {
    $id = (int)$_GET['remove'];
    $_SESSION['scholara_cart'] = array_values(array_filter($_SESSION['scholara_cart'], function ($x) use ($id) {
        return (int)$x !== $id;
    }));
    header('Location: panier.php');
    exit;
}

$ids = array_values(array_unique(array_map('intval', $_SESSION['scholara_cart'])));
$books = array();
if (!empty($ids)) {
    $in = implode(',', array_fill(0, count($ids), '?'));
    $stmt = $pdo->prepare("SELECT * FROM books WHERE id IN ($in) ORDER BY title ASC");
    $stmt->execute($ids);
    $books = $stmt->fetchAll();
}

$lnNavActive = 'home';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mon panier — <?php echo e(defined('APP_NAME') ? APP_NAME : 'Scholara'); ?></title>
    <link rel="stylesheet" href="css/stylee.css">
    <link rel="stylesheet" href="css/librinova-user.css">
</head>
<body class="ln-store">
<?php include 'includes/librinova_header.php'; ?>

<div class="ln-page-wrap">
    <div class="main">
        <div class="content-area ln-content">
            <div class="ln-section-head" style="margin-top:0;">
                <h2>Mon panier</h2>
                <a class="ln-link" href="bibliotheque.php">Continuer les achats →</a>
            </div>

            <?php if (empty($books)): ?>
                <div style="background:#fff;border:1px solid var(--ln-line);border-radius:var(--ln-radius-lg);padding:40px;text-align:center;color:var(--ln-muted);">
                    <div style="font-size:2rem;margin-bottom:10px;">🛒</div>
                    <p style="font-weight:800;color:var(--ln-ink);">Votre panier est vide</p>
                    <p style="margin-top:8px;">Ajoutez un livre depuis sa fiche détaillée (bouton <strong>Panier</strong>).</p>
                    <a class="ln-btn ln-btn-primary" style="margin-top:18px;display:inline-flex;" href="bibliotheque.php">Parcourir la librairie</a>
                </div>
            <?php else: ?>
                <div style="display:grid;gap:14px;">
                    <?php foreach ($books as $b): ?>
                        <div style="display:flex;gap:16px;align-items:center;background:#fff;border:1px solid var(--ln-line);border-radius:var(--ln-radius);padding:14px;flex-wrap:wrap;">
                            <div style="width:72px;height:96px;border-radius:10px;overflow:hidden;background:#e9edf5;flex-shrink:0;">
                                <?php if (!empty($b['cover_url'])): ?>
                                    <img src="<?php echo e($b['cover_url']); ?>" alt="" style="width:100%;height:100%;object-fit:cover;">
                                <?php else: ?>
                                    <div style="width:100%;height:100%;display:flex;align-items:center;justify-content:center;font-size:0.7rem;padding:6px;text-align:center;font-weight:800;background:linear-gradient(160deg,<?php echo e($b['cover_color']); ?> ,#000);color:#fff;">
                                        <?php echo e($b['title']); ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                            <div style="flex:1;min-width:200px;">
                                <div style="font-weight:800;"><?php echo e($b['title']); ?></div>
                                <div style="color:var(--ln-muted);font-size:0.88rem;margin-top:4px;"><?php echo e($b['author']); ?></div>
                            </div>
                            <div style="display:flex;gap:10px;flex-wrap:wrap;">
                                <a class="ln-btn ln-btn-primary" href="checkout.php?id=<?php echo (int)$b['id']; ?>">Commander</a>
                                <a class="ln-btn ln-btn-ghost" href="book_details.php?id=<?php echo (int)$b['id']; ?>">Fiche</a>
                                <a class="ln-btn ln-btn-ghost" href="panier.php?remove=<?php echo (int)$b['id']; ?>">Retirer</a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include 'includes/librinova_footer.php'; ?>
</body>
</html>
