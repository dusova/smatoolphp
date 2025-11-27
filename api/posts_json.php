<?php
/**
 * API Endpoint - data.json için okuma/yazma
 * GET: Veriyi oku
 * POST: Yeni gönderi ekle
 */

header('Content-Type: application/json; charset=UTF-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// OPTIONS request
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

$jsonFile = __DIR__ . '/data.json';

// GET - Veriyi oku
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    if (!file_exists($jsonFile)) {
        echo json_encode([], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        exit;
    }
    
    $content = file_get_contents($jsonFile);
    $data = json_decode($content, true);
    
    if (json_last_error() !== JSON_ERROR_NONE) {
        http_response_code(500);
        echo json_encode(['error' => 'JSON parse hatası'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit;
}

// POST - Yeni gönderi ekle
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!$input || !isset($input['kullanici']) || !isset($input['metin'])) {
        http_response_code(400);
        echo json_encode([
            'error' => 'Geçersiz veri',
            'required' => ['kullanici', 'displayName', 'metin']
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }
    
    // Mevcut veriyi oku
    $data = [];
    if (file_exists($jsonFile)) {
        $content = file_get_contents($jsonFile);
        $data = json_decode($content, true) ?: [];
    }
    
    // Yeni ID oluştur
    $maxId = 0;
    foreach ($data as $post) {
        if (isset($post['id'])) {
            $maxId = max($maxId, (int)$post['id']);
        }
    }
    $newId = (string)($maxId + 1);
    
    // Yeni gönderi
    $newPost = [
        'kullanici' => trim($input['kullanici']),
        'displayName' => trim($input['displayName'] ?? $input['kullanici']),
        'metin' => trim($input['metin']),
        'tarih' => date('c'), // ISO 8601
        'id' => $newId
    ];
    
    // Array'e ekle
    $data[] = $newPost;
    
    // JSON'a yaz
    $json = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    
    if (file_put_contents($jsonFile, $json) === false) {
        http_response_code(500);
        echo json_encode([
            'error' => 'Dosyaya yazılamadı',
            'file' => $jsonFile,
            'writable' => is_writable($jsonFile)
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }
    
    // Başarılı response
    http_response_code(201);
    echo json_encode([
        'success' => true,
        'message' => 'Gönderi eklendi',
        'post' => $newPost
    ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit;
}

// Diğer metodlar
http_response_code(405);
echo json_encode(['error' => 'Method not allowed'], JSON_UNESCAPED_UNICODE);
