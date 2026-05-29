<?php
define('API_MODE', true);
require_once '../config.php';
session_start();
if (!isAdmin()) { http_response_code(403); exit; }
$data = json_decode(file_get_contents('php://input'), true);
if ($_SERVER['REQUEST_METHOD'] === 'DELETE') {
    $id = $data['id'];
    $stmt = $pdo->prepare("DELETE FROM users WHERE id=?");
    $stmt->execute([$id]);
    echo json_encode(['success'=>true]);
}