<?php
require_once '../config.php';
session_start();

// Protection Admin
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Content-Type: application/json');
    echo json_encode(array());
    exit;
}

header('Content-Type: application/json; charset=utf-8');

try {
    // On récupère les avis 'pending' avec les noms du livre et de l'user
    $sql = "SELECT r.*, b.title as book_title, u.nom_complet as user_name 
            FROM reviews r
            JOIN books b ON r.book_id = b.id
            JOIN users u ON r.user_id = u.id
            WHERE r.status = 'pending'
            ORDER BY r.created_at DESC";
            
    $stmt = $pdo->query($sql);
    $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode($data);
} catch (Exception $e) {
    // Ila kān chi ghalat f l-SQL ghadi y-bān hna
    echo json_encode(array('error' => $e->getMessage()));
}