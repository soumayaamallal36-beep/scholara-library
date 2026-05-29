<?php
// ══════════════════════════════════════════════════
//  SCHOLARA — api/annotation.php
//  Gérer les annotations
// ══════════════════════════════════════════════════

define('API_MODE', true);
require_once '../config.php';
session_start();
requireLogin();

// ── GET : Récupérer les annotations ──
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $bookId = (int)($_GET['book_id'] ?? 0);
    
    if (!$bookId) {
        jsonResponse(['error' => 'book_id requis'], 400);
    }
    
    $stmt = $pdo->prepare("
        SELECT * FROM annotations
        WHERE user_id = ? AND book_id = ?
        ORDER BY created_at DESC
    ");
    $stmt->execute([$_SESSION['user_id'], $bookId]);
    $annotations = $stmt->fetchAll();
    
    jsonResponse(['success' => true, 'annotations' => $annotations]);
}

// ── POST : Créer une annotation ──
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true) ?? [];
    
    $bookId  = (int)($input['book_id'] ?? 0);
    $text    = trim($input['text'] ?? '');
    $note    = trim($input['note'] ?? '');
    $color   = $input['color'] ?? '#eef2ff';
    $pageNum = (int)($input['page_num'] ?? 0) ?: null;
    $chapter = trim($input['chapter'] ?? '') ?: null;
    
    if (!$bookId || !$text) {
        jsonResponse(['error' => 'book_id et text requis'], 400);
    }
    
    $stmt = $pdo->prepare("
        INSERT INTO annotations (user_id, book_id, text, note, color, page_num, chapter)
        VALUES (?, ?, ?, ?, ?, ?, ?)
    ");
    
    try {
        $stmt->execute([$_SESSION['user_id'], $bookId, $text, $note, $color, $pageNum, $chapter]);
        jsonResponse([
            'success' => true,
            'annotation_id' => $pdo->lastInsertId(),
            'message' => 'Annotation enregistrée'
        ]);
    } catch (PDOException $e) {
        error_log("Annotation error: " . $e->getMessage());
        jsonResponse(['error' => 'Erreur lors de l\'enregistrement'], 500);
    }
}

// ── DELETE : Supprimer une annotation ──
if ($_SERVER['REQUEST_METHOD'] === 'DELETE') {
    $input = json_decode(file_get_contents('php://input'), true) ?? [];
    $annoId = (int)($input['id'] ?? 0);
    
    if (!$annoId) {
        jsonResponse(['error' => 'id requis'], 400);
    }
    
    $stmt = $pdo->prepare("DELETE FROM annotations WHERE id = ? AND user_id = ?");
    $stmt->execute([$annoId, $_SESSION['user_id']]);
    
    jsonResponse(['success' => true, 'message' => 'Annotation supprimée']);
}