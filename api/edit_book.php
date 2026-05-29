<?php
require_once '../config.php';
session_start();

// Check Admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['success' => false, 'error' => 'Accès refusé']);
    exit;
}

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // 1. Jbed l-m3loumat mn l-formulaire
    $id          = (int)($_POST['id'] ?? 0);
    $title       = trim($_POST['title'] ?? '');
    $author      = trim($_POST['author'] ?? '');
    $genre       = trim($_POST['genre'] ?? '');
    $description = trim($_POST['description'] ?? '');

    if ($id <= 0 || empty($title) || empty($author)) {
        echo json_encode(['success' => false, 'error' => 'Champs obligatoires manquants']);
        exit;
    }

    // 2. Dir l-UPDATE f l-base de données
    // Nota: Ista3melna smiyat l-columns s7a7 li lqina f phpMyAdmin
    $sql = "UPDATE books SET title = ?, author = ?, genre = ?, description = ? WHERE id = ?";
    $stmt = $pdo->prepare($sql);
    $success = $stmt->execute([$title, $author, $genre, $description, $id]);

    if ($success) {
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'error' => 'Erreur lors de la modification']);
    }
}