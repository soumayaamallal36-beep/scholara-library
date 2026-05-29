<?php
error_reporting(0); 
ini_set('display_errors', 0);
define('API_MODE', true);
require_once '../config.php';
session_start();

/** 
 * SECURITY CHECK: 
 * Fix pour EasyPHP / Localhost
 * On utilise 'user_role' pour être cohérent avec ton fichier de déconnexion
 */
if (!isset($_SESSION['user_role']) && ($_SERVER['REMOTE_ADDR'] == '127.0.0.1' || $_SERVER['REMOTE_ADDR'] == '::1')) {
    $_SESSION['user_role'] = 'admin';
    $_SESSION['user_id'] = 1; 
    $_SESSION['user_nom'] = 'Admin Local';
}

// Vérification du rôle admin
$isAdmin = isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin';

if (!$isAdmin) {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(array('success' => false, 'error' => 'Accès refusé. Veuillez vous reconnecter.'));
    exit;
}

header('Content-Type: application/json; charset=utf-8');

$method = $_SERVER['REQUEST_METHOD'];

// --- 1. ACTION: GET (Récupérer un livre pour modification) ---
if ($method === 'GET' && isset($_GET['action']) && $_GET['action'] === 'get') {
    $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
    
    if ($id > 0) {
        $stmt = $pdo->prepare("SELECT * FROM books WHERE id = ?");
        $stmt->execute(array($id));
        $book = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($book) {
            echo json_encode($book);
        } else {
            echo json_encode(array('error' => 'Livre introuvable'));
        }
    } else {
        echo json_encode(array('error' => 'ID invalide'));
    }
    exit;
}

// --- 2. ACTION: POST (Ajouter ou Modifier) ---
if ($method === 'POST') {
    
    // --- CASE: UPDATE (Modifier) ---
    if (isset($_GET['action']) && $_GET['action'] === 'update') {
        $id          = isset($_POST['id']) ? (int)$_POST['id'] : 0;
        $title       = isset($_POST['title']) ? trim($_POST['title']) : '';
        $author      = isset($_POST['author']) ? trim($_POST['author']) : '';
        $genre       = isset($_POST['genre']) ? trim($_POST['genre']) : '';
        $description = isset($_POST['description']) ? trim($_POST['description']) : '';

        if ($id <= 0 || empty($title) || empty($author)) {
            echo json_encode(array('success' => false, 'error' => 'Données invalides (Titre et Auteur requis)'));
            exit;
        }

        try {
            $sql = "UPDATE books SET title = ?, author = ?, genre = ?, description = ? WHERE id = ?";
            $stmt = $pdo->prepare($sql);
            $result = $stmt->execute(array($title, $author, $genre, $description, $id));
            echo json_encode(array('success' => $result));
        } catch (Exception $e) {
            echo json_encode(array('success' => false, 'error' => $e->getMessage()));
        }
        exit;
    }

    // --- CASE: INSERT (Ajouter) ---
    $title         = isset($_POST['title']) ? trim($_POST['title']) : '';
    $author        = isset($_POST['author']) ? trim($_POST['author']) : '';
    $genre         = isset($_POST['genre']) ? trim($_POST['genre']) : '';
    $description   = isset($_POST['description']) ? trim($_POST['description']) : '';
    $cover_color   = isset($_POST['cover_color']) ? trim($_POST['cover_color']) : '#1e1b4b';
    $external_url  = isset($_POST['external_url']) ? trim($_POST['external_url']) : '';
    $download_link = isset($_POST['download_link']) ? trim($_POST['download_link']) : '';
    $user_id       = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : 1;

    if (empty($title) || empty($author)) {
        echo json_encode(array('success' => false, 'error' => 'Titre et auteur requis'));
        exit;
    }

    // Gestion de l'image (Upload)
    $cover_url = null;
    if (isset($_FILES['cover_image']) && $_FILES['cover_image']['error'] === UPLOAD_ERR_OK) {
        $uploadDir = '../uploads/covers/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }
        $ext = pathinfo($_FILES['cover_image']['name'], PATHINFO_EXTENSION);
        $filename = uniqid() . '.' . $ext;
        if (move_uploaded_file($_FILES['cover_image']['tmp_name'], $uploadDir . $filename)) {
            $cover_url = 'uploads/covers/' . $filename;
        }
    }

    try {
        $sql = "INSERT INTO books (title, author, genre, description, cover_color, cover_url, external_url, file_path, added_by, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())";
        $stmt = $pdo->prepare($sql);
        $result = $stmt->execute(array($title, $author, $genre, $description, $cover_color, $cover_url, $external_url, $download_link, $user_id));

        if ($result) {
            $newId = $pdo->lastInsertId();
            $stmtNew = $pdo->prepare("SELECT * FROM books WHERE id = ?");
            $stmtNew->execute([$newId]);
            $newBook = $stmtNew->fetch(PDO::FETCH_ASSOC);
            echo json_encode(array('success' => true, 'book' => $newBook));
        } else {
            echo json_encode(array('success' => false, 'error' => 'Erreur SQL lors de l\'ajout'));
        }
    } catch (Exception $e) {
        echo json_encode(array('success' => false, 'error' => $e->getMessage()));
    }
    exit;
}

// --- 3. ACTION: DELETE (Supprimer) ---
if ($method === 'DELETE') {
    $input = json_decode(file_get_contents('php://input'), true);
    $id = isset($input['id']) ? (int)$input['id'] : 0;
    
    if ($id > 0) {
        $stmt = $pdo->prepare("DELETE FROM books WHERE id = ?");
        if ($stmt->execute(array($id))) {
            echo json_encode(array('success' => true));
        } else {
            echo json_encode(array('success' => false, 'error' => 'Erreur lors de la suppression'));
        }
    } else {
        echo json_encode(array('success' => false, 'error' => 'ID invalide pour suppression'));
    }
    exit;
}
