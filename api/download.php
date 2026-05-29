<?php
require_once '../config.php';
session_start();
requireLogin();

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$format = isset($_GET['format']) ? $_GET['format'] : 'pdf';
$stmt = $pdo->prepare("SELECT external_url, file_path, title FROM books WHERE id = ?");
$stmt->execute(array($id));
$book = $stmt->fetch();
if ($book) {
    $target = '';
    if (!empty($book['file_path']) && preg_match('/\.pdf$/i', $book['file_path'])) {
        $target = $book['file_path'];
    }
    if ($target === '' && !empty($book['external_url'])) {
        $target = $book['external_url'];
    }
    if ($target !== '') {
        header('Location: ' . $target);
        exit;
    }
}
http_response_code(404);
header('Content-Type: text/plain; charset=utf-8');
echo 'Fichier non disponible pour ce livre.';