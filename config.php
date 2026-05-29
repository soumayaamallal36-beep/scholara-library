<?php
// ══════════════════════════════════════════════════════
//  SCHOLARA v3 — config.php
//  Version Compatible EasyPHP (PHP 5.x / 7.x)
// ══════════════════════════════════════════════════════

// ── Base de données ──
define('DB_HOST',    'localhost');
define('DB_NAME',    'scholara_db'); // Vérifie bien que c'est le nom de ta base dans phpMyAdmin
define('DB_USER',    'root');
define('DB_PASS',    '');
define('DB_CHARSET', 'utf8mb4');

// ── Application ──
define('SITE_NAME',    'Scholara');
define('SITE_URL',     'http://localhost/scholara');
define('UPLOAD_DIR',   __DIR__ . '/uploads/');
define('MAX_FILE_SIZE', 50 * 1024 * 1024); // 50 MB

// ── API Google Books ──
define('GOOGLE_BOOKS_API_KEY', '');  
define('GOOGLE_BOOKS_API_URL', 'https://www.googleapis.com/books/v1/volumes');

// ── Google Drive API ──
define('GOOGLE_DRIVE_CLIENT_ID',     '');  
define('GOOGLE_DRIVE_CLIENT_SECRET', '');
define('GOOGLE_DRIVE_REDIRECT_URI',  SITE_URL . '/api/gdrive_callback.php');

// ── Connexion PDO ──
try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET,
        DB_USER, DB_PASS,
        array(
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        )
    );
} catch (PDOException $e) {
    error_log("Scholara DB Error: " . $e->getMessage());
    if (defined('API_MODE') && API_MODE) {
        header('Content-Type: application/json');
        http_response_code(503);
        die(json_encode(array('error' => 'Service indisponible.')));
    }
    die('<div style="font-family:sans-serif;padding:40px;background:#fdecea;color:#c0392b;border-radius:8px;margin:20px;">
        <h2>⚠️ Erreur de connexion à la base de données</h2>
        <p>Vérifiez que MySQL est démarré sur EasyPHP et que la base <strong>' . DB_NAME . '</strong> existe.</p>
        <p style="font-size:12px;color:#666;">Détail : ' . htmlspecialchars($e->getMessage()) . '</p>
    </div>');
}

// ════════════════════════════════════════════════════════
//  HELPERS (Version compatible ancienne version PHP)
// ════════════════════════════════════════════════════════

function e($str) {
    return htmlspecialchars($str, ENT_QUOTES, 'UTF-8');
}

function redirect($url) {
    header("Location: $url");
    exit();
}

function isLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

function isAdmin() {
    $role = isset($_SESSION['user_role']) ? $_SESSION['user_role'] : '';
    return isLoggedIn() && $role === 'admin';
}

function requireLogin($redirect = 'login.php') {
    if (!isLoggedIn()) {
        $_SESSION['auth_notice'] = 'Veuillez vous connecter ou créer un compte pour accéder à cette fonctionnalité.';
        redirect($redirect);
    }
}

function requireAdmin($redirect = 'login.php') {
    if (!isAdmin()) {
        if (!isLoggedIn()) {
            $_SESSION['auth_notice'] = 'Veuillez vous connecter ou créer un compte pour accéder à cette fonctionnalité.';
        }
        redirect($redirect);
    }
}

function jsonResponse($data, $code = 200) {
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data);
    exit();
}

function sanitize($str) {
    return htmlspecialchars(strip_tags(trim($str)), ENT_QUOTES, 'UTF-8');
}

function formatFileSize($bytes) {
    if ($bytes >= 1073741824) return round($bytes / 1073741824, 1) . ' GB';
    if ($bytes >= 1048576)    return round($bytes / 1048576, 1) . ' MB';
    if ($bytes >= 1024)       return round($bytes / 1024, 0) . ' KB';
    return $bytes . ' B';
}

function timeAgo($datetime) {
    $diff = time() - strtotime($datetime);
    if ($diff < 60)     return 'À l\'instant';
    if ($diff < 3600)   return floor($diff/60) . ' min';
    if ($diff < 86400)  return floor($diff/3600) . 'h';
    if ($diff < 604800) return floor($diff/86400) . 'j';
    return date('d/m/Y', strtotime($datetime));
}

// ── Cover colors par catégorie ──
function getCoverColor($genre) {
    $map = array(
        'IA & ML'          => '#1e1b4b',
        'Machine Learning' => '#1d3461',
        'Deep Learning'    => '#0f172a',
        'Algorithmique'    => '#7f1d1d',
        'Réseaux'          => '#134e4a',
        'Génie logiciel'   => '#1e3a5f',
        'Data Science'     => '#4a044e',
        'NLP'              => '#3b0764',
        'Mathématiques'    => '#7c2d12',
        'Analyse'          => '#78350f',
        'Physique'         => '#581c87',
        'Chimie'           => '#3b0764',
        'Biologie'         => '#064e3b',
        'Littérature'      => '#292524',
        'Roman'            => '#1c1917',
        'Économie'         => '#14532d',
        'Architecture'     => '#1e1e2e',
    );
    foreach ($map as $key => $color) {
        if (stripos($genre, $key) !== false) return $color;
    }
    return '#1e2130';
}
// ════════════════════════════════════════════════════════
//  GESTION DES PARAMÈTRES DYNAMIQUE (Admin Settings)
// ════════════════════════════════════════════════════════

try {
    // 1. جلب الإعدادات من الداتابيز
    $stmtSettings = $pdo->query("SELECT * FROM site_settings WHERE id = 1");
    $dbSettings = $stmtSettings->fetch();

    if ($dbSettings) {
        define('APP_NAME', $dbSettings['site_name']);
        define('ADMIN_EMAIL', $dbSettings['admin_email']);
        // FORCE FALSE: Hna rddnaha false dima bach n-7iydu l-maintenance completely en local
        define('IS_MAINTENANCE', false); 
    } else {
        define('APP_NAME', 'Scholara');
        define('ADMIN_EMAIL', 'admin@scholara.com');
        define('IS_MAINTENANCE', false);
    }
} catch (Exception $e) {
    define('APP_NAME', 'Scholara');
    define('IS_MAINTENANCE', false);
}

// 2. تطبيق "Mode Maintenance" (المنع)
// Rj3at la condition khawya 7it IS_MAINTENANCE rddnaha false dima
if (IS_MAINTENANCE) {
    // Bla ma i-ydkhlo hna s-serveur ghad i-skup-iha automatic
}

// 2. تطبيق "Mode Maintenance" (المنع)
// Islah la condition dyal l-Admin o l-Bypass en local
$userIsAdmin = (isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin') || (isset($_SESSION['role']) && $_SESSION['role'] === 'admin');

if (IS_MAINTENANCE && !$userIsAdmin) {
    $currentPage = basename($_SERVER['PHP_SELF']);
    // Khllina l-pages l-asassiyyin y-khdmo dima bla blocage
    if ($currentPage !== 'connexion.php' && $currentPage !== 'login.php' && $currentPage !== 'contact.php' && !defined('API_MODE')) {
        header('Content-Type: text/html; charset=utf-8');
        die("
        <div style='font-family:sans-serif; text-align:center; padding:100px 20px; background:#faf8f4; min-height:100vh;'>
            <h1 style='font-size:60px;'>🛠️</h1>
            <h1 style='color:#0f1117;'>Mode Maintenance</h1>
            <p style='color:#7a7d8f; max-width:500px; margin:20px auto; line-height:1.6;'>
                Désolé, <strong>" . APP_NAME . "</strong> est actuellement en cours de mise à jour pour vous offrir une meilleure expérience. Revenez dans quelques instants !
            </p>
            <a href='login.php' style='color:#3b4fd8; text-decoration:none; font-weight:700;'>Connexion Admin →</a>
        </div>");
    }
}