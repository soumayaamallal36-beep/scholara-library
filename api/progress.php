<?php
// ══════════════════════════════════════════════════
//  SCHOLARA — api/progress.php
//  Mettre à jour la progression de lecture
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
$progress = min(100, max(0, (int)($input['progress'] ?? 0)));

if (!$bookId) {
    jsonResponse(['error' => 'book_id requis'], 400);
}

// Mettre à jour la progression
$stmt = $pdo->prepare("
    UPDATE user_books
    SET progress = ?, updated_at = CURRENT_TIMESTAMP
    WHERE user_id = ? AND book_id = ?
");

$stmt->execute([$progress, $_SESSION['user_id'], $bookId]);

if ($stmt->rowCount() === 0) {
    // Si l'enregistrement n'existe pas, le créer
    $pdo->prepare("INSERT INTO user_books (user_id, book_id, status, progress) VALUES (?, ?, 'reading', ?)")
        ->execute([$_SESSION['user_id'], $bookId, $progress]);
}

jsonResponse(['success' => true, 'progress' => $progress]);