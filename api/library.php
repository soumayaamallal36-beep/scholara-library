<?php
// ══════════════════════════════════════════════════
//  SCHOLARA — api/library.php
//  Ajouter/modifier un livre dans la bibliothèque
// ══════════════════════════════════════════════════

define('API_MODE', true);
require_once '../config.php';
session_start();
requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['error' => 'Méthode POST requise'], 405);
}

$input = json_decode(file_get_contents('php://input'), true) ?? [];

$bookId   = (int)($input['book_id'] ?? 0);
$status   = $input['status'] ?? 'wish';
$progress = (int)($input['progress'] ?? 0);

// Validation
if (!$bookId) {
    jsonResponse(['error' => 'book_id requis'], 400);
}

if (!in_array($status, ['reading', 'done', 'wish'])) {
    jsonResponse(['error' => 'Statut invalide'], 400);
}

// Vérifier que le livre existe
$bookExists = $pdo->prepare("SELECT id FROM books WHERE id = ?");
$bookExists->execute([$bookId]);
if (!$bookExists->fetch()) {
    jsonResponse(['error' => 'Livre non trouvé'], 404);
}

// Insérer ou mettre à jour
$stmt = $pdo->prepare("
    INSERT INTO user_books (user_id, book_id, status, progress)
    VALUES (?, ?, ?, ?)
    ON DUPLICATE KEY UPDATE
        status = VALUES(status),
        progress = VALUES(progress),
        updated_at = CURRENT_TIMESTAMP
");

try {
    $stmt->execute([$_SESSION['user_id'], $bookId, $status, $progress]);
    jsonResponse(['success' => true, 'message' => 'Bibliothèque mise à jour']);
} catch (PDOException $e) {
    error_log("Library update error: " . $e->getMessage());
    jsonResponse(['error' => 'Erreur lors de la mise à jour'], 500);
}