<?php
// ══════════════════════════════════════════════════
//  SCHOLARA — api/book.php
//  Récupérer les détails d'un livre
// ══════════════════════════════════════════════════

define('API_MODE', true);
require_once '../config.php';
session_start();
requireLogin();

$bookId = (int)($_GET['id'] ?? 0);

if (!$bookId) {
    jsonResponse(['error' => 'ID livre requis'], 400);
}

// Récupérer le livre avec le statut utilisateur
$stmt = $pdo->prepare("
    SELECT 
        b.*,
        c.name AS category_name,
        c.icon AS category_icon,
        ub.status,
        ub.progress,
        u.nom_complet AS added_by_name
    FROM books b
    LEFT JOIN categories c ON c.id = b.category_id
    LEFT JOIN user_books ub ON ub.book_id = b.id AND ub.user_id = ?
    LEFT JOIN users u ON u.id = b.added_by
    WHERE b.id = ?
");

$stmt->execute([$_SESSION['user_id'], $bookId]);
$book = $stmt->fetch();

if (!$book) {
    jsonResponse(['error' => 'Livre non trouvé'], 404);
}

// Parser tags si JSON
if ($book['tags']) {
    $book['tags'] = json_decode($book['tags'], true) ?? [];
}

jsonResponse(['success' => true, 'book' => $book]);