<?php
require_once '../config.php'; 
header('Content-Type: application/json; charset=utf-8');

// جلب معرف الكتاب من الرابط
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id <= 0) {
    echo json_encode(['error' => 'ID de livre invalide']);
    exit;
}

try {
    // 1. جلب معلومات الكتاب الأساسية
    $stmtBook = $pdo->prepare("SELECT title, author, description FROM books WHERE id = ?");
    $stmtBook->execute([$id]);
    $book = $stmtBook->fetch(PDO::FETCH_ASSOC);

    if (!$book) {
        echo json_encode(['error' => 'Livre introuvable']);
        exit;
    }

    // 2. جلب التعليقات التي وافق عليها الإدمن فقط (Approved)
    $stmtRev = $pdo->prepare("
        SELECT r.comment, r.rating, u.nom_complet 
        FROM reviews r 
        JOIN users u ON r.user_id = u.id 
        WHERE r.book_id = ? AND r.status = 'approved' 
        ORDER BY r.created_at DESC
    ");
    $stmtRev->execute([$id]);
    $reviews = $stmtRev->fetchAll(PDO::FETCH_ASSOC);

    // إضافة المراجعات إلى مصفوفة الكتاب
    $book['reviews'] = $reviews;
    
    // إرسال النتيجة النهائية كـ JSON
    echo json_encode($book);

} catch (Exception $e) {
    echo json_encode(['error' => 'Erreur Serveur : ' . $e->getMessage()]);
}