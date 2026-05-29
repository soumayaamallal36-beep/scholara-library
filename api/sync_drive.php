<?php
/**
 * api/sync_drive.php
 */
require_once __DIR__ . '/../config.php';

define('SERVICE_ACCOUNT_JSON', __DIR__ . '/../credentials/scholaradrive-495814-b9dfa05a14ae.json');
define('DRIVE_FOLDER_ID', '17YyNAspus7lRvOpp-30mz3463icIv5RV');

function getAccessToken() {
    $json = file_get_contents(SERVICE_ACCOUNT_JSON);
    $config = json_decode($json, true);
    if (!$config) throw new Exception("Fichier JSON invalide");
    $header = base64_encode(json_encode(['alg' => 'RS256', 'typ' => 'JWT']));
    $now = time();
    $payload = [
        'iss' => $config['client_email'],
        'scope' => 'https://www.googleapis.com/auth/drive.readonly',
        'aud' => 'https://oauth2.googleapis.com/token',
        'exp' => $now + 3600,
        'iat' => $now
    ];
    $payload = base64_encode(json_encode($payload));
    $openssl_key = openssl_pkey_get_private($config['private_key']);
    openssl_sign($header . '.' . $payload, $signature, $openssl_key, 'SHA256');
    $signature = base64_encode($signature);
    $jwt = $header . '.' . $payload . '.' . $signature;
    $ch = curl_init('https://oauth2.googleapis.com/token');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query([
        'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
        'assertion' => $jwt
    ]));
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    $response = curl_exec($ch);
    curl_close($ch);
    $data = json_decode($response, true);
    if (!isset($data['access_token'])) throw new Exception("Erreur token");
    return $data['access_token'];
}

function listPdfFiles($token) {
    $url = 'https://www.googleapis.com/drive/v3/files';
    $query = http_build_query([
        'q' => "'" . DRIVE_FOLDER_ID . "' in parents and mimeType='application/pdf'",
        'fields' => 'nextPageToken, files(id, name)',
        'pageSize' => 100
    ]);
    $url .= '?' . $query;
    $files = [];
    $pageToken = null;
    do {
        $urlPage = $url . ($pageToken ? '&pageToken=' . $pageToken : '');
        $ch = curl_init($urlPage);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Authorization: Bearer ' . $token]);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        $response = curl_exec($ch);
        if (curl_errno($ch)) {
            echo "Erreur curl : " . curl_error($ch) . "\n";
            curl_close($ch);
            break;
        }
        curl_close($ch);
        $data = json_decode($response, true);
        if (isset($data['error'])) {
            echo "Erreur API : " . print_r($data['error'], true) . "\n";
            break;
        }
        if (isset($data['files'])) {
            $files = array_merge($files, $data['files']);
        }
        $pageToken = $data['nextPageToken'] ?? null;
    } while ($pageToken);
    return $files;
}

function extractMetadata($filename) {
    $basename = pathinfo($filename, PATHINFO_FILENAME);
    $parts = explode('_', $basename);
    if (count($parts) < 3) return false;
    $category = array_shift($parts);
    $author = array_pop($parts);
    $title = implode('_', $parts);
    // Supprimer éventuellement le mot "arabes" s'il est au début du titre
    $title = preg_replace('/^arabes_/i', '', $title);
    // Remplacer les underscores par des espaces (optionnel)
    // $title = str_replace('_', ' ', $title);
    return ['category' => $category, 'title' => $title, 'author' => $author];
}


$added = 0; $exists = 0; $errors = 0;
try {
    $token = getAccessToken();
    $files = listPdfFiles($token);
    echo "Trouvé " . count($files) . " fichier(s) PDF.\n";
    foreach ($files as $file) {
        $fileId = $file['id'];
        $fileName = $file['name'];
        $check = $pdo->prepare("SELECT id FROM books WHERE google_drive_file_id = ?");
        $check->execute([$fileId]);
        if ($check->fetch()) { $exists++; continue; }
        $meta = extractMetadata($fileName);
        if (!$meta) { $errors++; continue; }
        $downloadUrl = "https://drive.google.com/uc?export=download&id=" . $fileId;
        $insert = $pdo->prepare("INSERT INTO books (title, author, genre, external_url, google_drive_file_id, created_at) VALUES (?, ?, ?, ?, ?, NOW())");
        $insert->execute([$meta['title'], $meta['author'], $meta['category'], $downloadUrl, $fileId]);
        echo "[AJOUTÉ] {$meta['title']} (catégorie: {$meta['category']})\n";
        $added++;
    }
    echo "\n✅ Terminé : $added ajouté(s), $exists existant(s), $errors erreur(s).\n";
} catch (Exception $e) {
    echo "❌ Erreur : " . $e->getMessage() . "\n";
}
?>