<?php
require_once 'config.php';
session_start();
requireLogin();

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

$stmt = $pdo->prepare("SELECT * FROM books WHERE id=?");
$stmt->execute([$id]);

$book = $stmt->fetch(PDO::FETCH_ASSOC);

if(!$book){
    die('Livre introuvable');
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Checkout — <?= htmlspecialchars($book['title']) ?></title>

<link href="https://fonts.googleapis.com/css2?family=Cairo:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

<style>

*{
    margin:0;
    padding:0;
    box-sizing:border-box;
}

body{
    font-family:'Cairo',sans-serif;
    background:#f5f5f5;
    color:#111827;
}

.container{
    width:min(1200px,92%);
    margin:auto;
    padding:80px 0;
}

.grid{
    display:grid;
    grid-template-columns:1fr 420px;
    gap:40px;
}

.form,
.summary{
    background:white;
    padding:40px;
    border-radius:30px;
    box-shadow:0 10px 30px rgba(0,0,0,.05);
}

.title{
    font-size:42px;
    margin-bottom:10px;
}

.subtitle{
    color:#6b7280;
    margin-bottom:40px;
}

.form-group{
    margin-bottom:22px;
}

label{
    display:block;
    margin-bottom:10px;
    font-weight:700;
}

input,
textarea,
select{
    width:100%;
    padding:18px;
    border:1px solid #e5e7eb;
    border-radius:16px;
    font-size:16px;
    font-family:inherit;
    outline:none;
    transition:.3s;
}

input:focus,
textarea:focus,
select:focus{
    border-color:#4338ca;
    box-shadow:0 0 0 4px rgba(67,56,202,.1);
}

textarea{
    min-height:120px;
    resize:vertical;
}

.row{
    display:grid;
    grid-template-columns:1fr 1fr;
    gap:20px;
}

.checkout-btn{
    width:100%;
    border:none;
    background:#4338ca;
    color:white;
    padding:20px;
    border-radius:18px;
    font-size:18px;
    font-weight:800;
    cursor:pointer;
    transition:.3s;
    margin-top:10px;
}

.checkout-btn:hover{
    background:#312e81;
    transform:translateY(-3px);
}

.secure{
    text-align:center;
    margin-top:20px;
    color:#6b7280;
    font-size:14px;
}

.summary img{
    width:100%;
    height:420px;
    object-fit:cover;
    border-radius:24px;
    margin-bottom:25px;
}

.book-title{
    font-size:32px;
    margin-bottom:10px;
}

.author{
    color:#6b7280;
    margin-bottom:20px;
}

.price-box{
    display:flex;
    align-items:center;
    gap:15px;
    margin:25px 0;
}

.old-price{
    font-size:24px;
    text-decoration:line-through;
    color:#9ca3af;
}

.new-price{
    font-size:48px;
    color:#4338ca;
    font-weight:800;
}

.feature{
    display:flex;
    align-items:center;
    gap:12px;
    margin-bottom:16px;
    color:#374151;
}

.badge{
    display:inline-flex;
    align-items:center;
    gap:8px;
    background:#eef2ff;
    color:#4338ca;
    padding:10px 18px;
    border-radius:999px;
    font-weight:700;
    margin-bottom:25px;
}

.whatsapp-btn{
    display:flex;
    align-items:center;
    justify-content:center;
    gap:10px;
    width:100%;
    margin-top:20px;
    background:#25D366;
    color:white;
    padding:18px;
    border-radius:18px;
    font-weight:800;
    text-decoration:none;
    transition:.3s;
}

.whatsapp-btn:hover{
    transform:translateY(-3px);
}

.order-box{
    margin-top:30px;
    padding-top:30px;
    border-top:1px solid #e5e7eb;
}

.order-row{
    display:flex;
    justify-content:space-between;
    margin-bottom:15px;
}

.total{
    font-size:28px;
    font-weight:800;
    color:#4338ca;
}

@media(max-width:1000px){

.grid{
    grid-template-columns:1fr;
}

.row{
    grid-template-columns:1fr;
}

.summary{
    order:-1;
}

}

</style>

</head>

<body>

<div class="container">

<div class="grid">

<!-- FORM -->

<div class="form">

<h1 class="title">
Finaliser Votre Commande
</h1>

<p class="subtitle">
Complétez vos informations pour accéder immédiatement au livre.
</p>

<form method="POST" action="commande.php">

<input type="hidden" name="book_id" value="<?= $book['id'] ?>">

<div class="row">

<div class="form-group">
<label>Prénom</label>
<input type="text" name="firstname" required>
</div>

<div class="form-group">
<label>Nom</label>
<input type="text" name="lastname" required>
</div>

</div>

<div class="form-group">
<label>Email</label>
<input type="email" name="email" required>
</div>

<div class="form-group">
<label>Téléphone</label>
<input type="text" name="phone" required>
</div>

<div class="row">

<div class="form-group">
<label>Ville</label>
<input type="text" name="city" required>
</div>

<div class="form-group">
<label>Pays</label>
<select name="country">
<option>Maroc</option>
<option>France</option>
<option>Belgique</option>
<option>Canada</option>
</select>
</div>

</div>

<div class="form-group">
<label>Adresse</label>
<textarea name="address"></textarea>
</div>

<div class="form-group">
<label>Code Promo</label>
<input type="text" name="promo">
</div>

<button class="checkout-btn">
Confirmer la Commande
</button>

<div class="secure">
🔒 Paiement sécurisé • Accès instantané
</div>

</form>

</div>

<!-- SUMMARY -->

<div class="summary">

<div class="badge">
⭐ Livre Premium
</div>

<img src="<?= htmlspecialchars($book['cover_url'] ? $book['cover_url'] : 'data:image/svg+xml,%3Csvg xmlns=%22http://www.w3.org/2000/svg%22 width=%22400%22 height=%22560%22%3E%3Crect fill=%22%23e5e7eb%22 width=%22400%22 height=%22560%22/%3E%3Ctext x=%2250%25%22 y=%2250%25%22 dominant-baseline=%22middle%22 text-anchor=%22middle%22 fill=%22%2394a3b8%22 font-family=%22sans-serif%22 font-size=%2220%22%3EPas de couverture%3C/text%3E%3C/svg%3E') ?>">

<h2 class="book-title">
<?= htmlspecialchars($book['title']) ?>
</h2>

<div class="author">
<?= htmlspecialchars($book['author']) ?>
</div>

<div class="price-box">

<div class="old-price">
499 DH
</div>

<div class="new-price">
149 DH
</div>

</div>

<div class="feature">
✅ Accès immédiat
</div>

<div class="feature">
✅ Lecture illimitée
</div>

<div class="feature">
✅ Compatible mobile/tablette
</div>

<div class="feature">
✅ Synchronisation cloud
</div>

<div class="feature">
✅ Support premium
</div>

<div class="order-box">

<div class="order-row">
<span>Sous-total</span>
<strong>149 DH</strong>
</div>

<div class="order-row">
<span>Réduction</span>
<strong>-350 DH</strong>
</div>

<div class="order-row total">
<span>Total</span>
<span>149 DH</span>
</div>

</div>

<a 
href="https://wa.me/212600000000?text=Bonjour%20je%20veux%20acheter%20<?= urlencode($book['title']) ?>" 
class="whatsapp-btn"
target="_blank"
>
📱 Commander via WhatsApp
</a>

</div>

</div>

</div>

</body>
</html>