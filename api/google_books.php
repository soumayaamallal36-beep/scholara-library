<?php
// ══════════════════════════════════════════════════
//  SCHOLARA — api/google_books.php
//  Intégration API Google Books
//  Usage : GET ?q=deep+learning&max=10
//          GET ?isbn=978-...
//          POST action=import (ajoute dans la DB)
// ══════════════════════════════════════════════════

define('API_MODE', true);
require_once '../config.php';
session_start();
requireLogin();

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST');

$action = $_GET['action'] ?? $_POST['action'] ?? 'search';

// ────────────────────────────────────────────────
//  RECHERCHE GOOGLE BOOKS
// ────────────────────────────────────────────────
if ($action === 'search') {
    $query   = trim($_GET['q'] ?? '');
    $isbn    = trim($_GET['isbn'] ?? '');
    $langRes = $_GET['lang'] ?? '';
    $maxRes  = min((int)($_GET['max'] ?? 12), 40);
    $catFilter = trim($_GET['category'] ?? '');

    if (!$query && !$isbn) {
        jsonResponse(['error' => 'Paramètre q ou isbn requis'], 400);
    }

    // Construire la query Google Books
    if ($isbn) {
        $searchQ = 'isbn:' . urlencode($isbn);
    } else {
        $searchQ = urlencode($query);
        if ($catFilter) $searchQ .= '+subject:' . urlencode($catFilter);
    }

    $url = GOOGLE_BOOKS_API_URL . '?q=' . $searchQ
         . '&maxResults=' . $maxRes
         . '&printType=books'
         . '&fields=items(id,volumeInfo)';

    if ($langRes) $url .= '&langRestrict=' . urlencode($langRes);
    if (GOOGLE_BOOKS_API_KEY) $url .= '&key=' . GOOGLE_BOOKS_API_KEY;

    $ctx  = stream_context_create(['http' => [
        'timeout' => 8,
        'header'  => 'User-Agent: Scholara/3.0'
    ]]);
    $raw  = @file_get_contents($url, false, $ctx);

    if ($raw === false) {
        // Fallback : retourner les livres depuis notre DB
        $fallback = searchLocalBooks($pdo, $query, $catFilter);
        jsonResponse(['source' => 'local', 'books' => $fallback]);
    }

    $data  = json_decode($raw, true);
    $items = $data['items'] ?? [];
    $books = [];

    foreach ($items as $item) {
        $info  = $item['volumeInfo'] ?? [];
        $books[] = [
            'google_id'    => $item['id'],
            'title'        => $info['title'] ?? 'Sans titre',
            'author'       => implode(', ', $info['authors'] ?? ['Inconnu']),
            'description'  => strip_tags(mb_substr($info['description'] ?? '', 0, 500)),
            'genre'        => implode(', ', array_slice($info['categories'] ?? [], 0, 2)),
            'pages'        => (int)($info['pageCount'] ?? 0),
            'rating'       => round((float)($info['averageRating'] ?? 0), 1),
            'published_at' => substr($info['publishedDate'] ?? '', 0, 4),
            'language'     => $info['language'] ?? 'en',
            'isbn'         => getIsbn($info),
            'cover_url'    => getCoverUrl($info),
            'cover_color'  => getCoverColor($info['categories'][0] ?? $info['title'] ?? ''),
            'preview_url'  => $info['previewLink'] ?? '',
            'buy_url'      => $info['infoLink'] ?? '',
            'is_free'      => ($info['saleInfo']['saleability'] ?? '') === 'FREE',
            'pdf_url'      => $info['accessInfo']['pdf']['downloadLink'] ?? null,
            'epub_url'     => $info['accessInfo']['epub']['downloadLink'] ?? null,
        ];
    }

    jsonResponse(['source' => 'google', 'total' => count($books), 'books' => $books]);
}

// ────────────────────────────────────────────────
//  IMPORTER UN LIVRE GOOGLE DANS LA DB
// ────────────────────────────────────────────────
if ($action === 'import') {
    $input = json_decode(file_get_contents('php://input'), true) ?? [];

    $googleId = trim($input['google_id'] ?? '');
    if (!$googleId) jsonResponse(['error' => 'google_id requis'], 400);

    // Vérifier si déjà importé
    $exists = $pdo->prepare("SELECT id FROM books WHERE google_books_id = ?");
    $exists->execute([$googleId]);
    if ($row = $exists->fetch()) {
        jsonResponse(['success' => true, 'book_id' => $row['id'], 'already_exists' => true]);
    }

    // Détecter la catégorie
    $categoryId = detectCategory($pdo, $input['genre'] ?? '');

    // Insérer le livre
    $stmt = $pdo->prepare("
        INSERT INTO books (title, author, category_id, genre, description, cover_color,
                           cover_url, external_url, google_books_id, pages, rating,
                           published_at, isbn, language, tags, added_by)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute([
        sanitize($input['title'] ?? ''),
        sanitize($input['author'] ?? ''),
        $categoryId,
        sanitize($input['genre'] ?? ''),
        sanitize($input['description'] ?? ''),
        $input['cover_color'] ?? '#1e2130',
        $input['cover_url'] ?? null,
        $input['preview_url'] ?? null,
        $googleId,
        (int)($input['pages'] ?? 0),
        (float)($input['rating'] ?? 0),
        !empty($input['published_at']) ? (int)$input['published_at'] : null,
        $input['isbn'] ?? null,
        $input['language'] ?? 'en',
        $input['genre'] ? json_encode([$input['genre']]) : null,
        $_SESSION['user_id']
    ]);
    $bookId = $pdo->lastInsertId();

    // Ajouter à la bibliothèque utilisateur
    $pdo->prepare("INSERT IGNORE INTO user_books (user_id, book_id, status) VALUES (?, ?, 'wish')")
        ->execute([$_SESSION['user_id'], $bookId]);

    jsonResponse(['success' => true, 'book_id' => $bookId]);
}

// ────────────────────────────────────────────────
//  LIVRES PAR CATÉGORIE
// ────────────────────────────────────────────────
if ($action === 'by_category') {
    $cat   = trim($_GET['category'] ?? '');
    $lang  = $_GET['lang'] ?? '';
    $max   = min((int)($_GET['max'] ?? 10), 40);

    $queries = [
        'Informatique & IA'   => 'intelligence artificielle machine learning',
        'Mathématiques'       => 'mathématiques analyse algèbre',
        'Algorithmique'       => 'algorithmes structures de données',
        'Réseaux'             => 'réseaux informatiques TCP/IP',
        'Génie Logiciel'      => 'génie logiciel clean code design patterns',
        'Data Science'        => 'data science python pandas',
        'NLP & IA Générative' => 'natural language processing transformers LLM',
        'Sciences'            => 'sciences physique chimie biologie',
        'Littérature'         => 'littérature française roman classique',
        'Économie & Gestion'  => 'économie gestion management',
        'Architecture'        => 'architecture logicielle microservices',
        'Physique & Chimie'   => 'physique chimie organique quantique',
    ];

    $q = $queries[$cat] ?? $cat;
    $url = GOOGLE_BOOKS_API_URL . '?q=' . urlencode($q)
         . '&maxResults=' . $max
         . '&printType=books'
         . '&orderBy=relevance'
         . '&fields=items(id,volumeInfo)';
    if ($lang) $url .= '&langRestrict=' . urlencode($lang);
    if (GOOGLE_BOOKS_API_KEY) $url .= '&key=' . GOOGLE_BOOKS_API_KEY;

    $raw = @file_get_contents($url, false, stream_context_create(['http' => ['timeout' => 6]]));
    if (!$raw) {
        jsonResponse(['source' => 'local', 'books' => searchLocalBooks($pdo, $q, $cat)]);
    }

    $data  = json_decode($raw, true);
    $books = [];
    foreach ($data['items'] ?? [] as $item) {
        $info = $item['volumeInfo'] ?? [];
        $books[] = [
            'google_id'    => $item['id'],
            'title'        => $info['title'] ?? 'Sans titre',
            'author'       => implode(', ', $info['authors'] ?? ['Inconnu']),
            'description'  => strip_tags(mb_substr($info['description'] ?? '', 0, 400)),
            'genre'        => $cat,
            'pages'        => (int)($info['pageCount'] ?? 0),
            'rating'       => round((float)($info['averageRating'] ?? 4.0), 1),
            'cover_url'    => getCoverUrl($info),
            'cover_color'  => getCoverColor($cat),
            'preview_url'  => $info['previewLink'] ?? '',
            'language'     => $info['language'] ?? 'fr',
            'is_free'      => ($info['accessInfo']['viewability'] ?? '') === 'ALL_PAGES',
        ];
    }
    jsonResponse(['source' => 'google', 'category' => $cat, 'books' => $books]);
}

// ────────────────────────────────────────────────
//  HELPERS
// ────────────────────────────────────────────────

function getIsbn(array $info): ?string {
    foreach ($info['industryIdentifiers'] ?? [] as $id) {
        if ($id['type'] === 'ISBN_13') return $id['identifier'];
    }
    foreach ($info['industryIdentifiers'] ?? [] as $id) {
        if ($id['type'] === 'ISBN_10') return $id['identifier'];
    }
    return null;
}

function getCoverUrl(array $info): ?string {
    $images = $info['imageLinks'] ?? [];
    return $images['thumbnail']
        ?? $images['smallThumbnail']
        ?? null;
}

function getCoverColor(string $genre): string {
    $map = [
        'Informatique'    => '#1e1b4b',
        'Machine'         => '#1d3461',
        'Deep'            => '#0f172a',
        'Algorithme'      => '#7f1d1d',
        'Réseau'          => '#134e4a',
        'Logiciel'        => '#1e3a5f',
        'Data'            => '#4a044e',
        'NLP'             => '#3b0764',
        'Mathé'           => '#7c2d12',
        'Physique'        => '#581c87',
        'Chimie'          => '#3b0764',
        'Biologie'        => '#064e3b',
        'Littérature'     => '#292524',
        'Roman'           => '#1c1917',
        'Économie'        => '#14532d',
        'Architecture'    => '#1e1e2e',
        'Génie'           => '#1e3a5f',
        'Science'         => '#0f766e',
    ];
    foreach ($map as $key => $color) {
        if (stripos($genre, $key) !== false) return $color;
    }
    return '#1e2130';
}

function detectCategory(PDO $pdo, string $genre): ?int {
    if (!$genre) return null;
    $stmt = $pdo->prepare("SELECT id FROM categories WHERE name LIKE ? LIMIT 1");
    $stmt->execute(['%' . $genre . '%']);
    return $stmt->fetchColumn() ?: null;
}

function searchLocalBooks(PDO $pdo, string $query, string $cat = ''): array {
    $where  = '1=1';
    $params = [];
    if ($query) {
        $where .= ' AND (b.title LIKE ? OR b.author LIKE ? OR b.genre LIKE ?)';
        $params = array_merge($params, ["%$query%", "%$query%", "%$query%"]);
    }
    if ($cat) {
        $where .= ' AND c.name LIKE ?';
        $params[] = "%$cat%";
    }
    $stmt = $pdo->prepare("
        SELECT b.*, c.name AS category_name
        FROM books b LEFT JOIN categories c ON c.id = b.category_id
        WHERE $where ORDER BY b.rating DESC LIMIT 12
    ");
    $stmt->execute($params);
    return $stmt->fetchAll();
}