<?php
require_once '../config.php';
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Content-Type: application/json');
    echo json_encode(array('success' => false, 'error' => 'Session expirée'));
    exit;
}

header('Content-Type: application/json; charset=utf-8');
$data = json_decode(file_get_contents('php://input'), true);

$book_id = isset($data['book_id']) ? (int)$data['book_id'] : 0;
$rating  = isset($data['rating'])  ? (int)$data['rating']  : 5;
$comment = isset($data['comment']) ? trim($data['comment']) : '';

if (empty($comment)) {
    echo json_encode(array('success' => false, 'error' => 'Commentaire vide'));
    exit;
}

try {
    $sql = "INSERT INTO reviews (book_id, user_id, rating, comment, status, created_at) VALUES (?, ?, ?, ?, 'pending', NOW())";
    $stmt = $pdo->prepare($sql);
    $success = $stmt->execute(array($book_id, $_SESSION['user_id'], $rating, $comment));
    echo json_encode(array('success' => $success));
} catch (Exception $e) {
    echo json_encode(array('success' => false, 'error' => $e->getMessage()));
}