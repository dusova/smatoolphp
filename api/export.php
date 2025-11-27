<?php
/**
 * Export/Download API Endpoint
 */
require_once __DIR__ . '/../config/config.php';
require_once INCLUDES_PATH . '/Database.php';
require_once INCLUDES_PATH . '/Post.php';
require_once INCLUDES_PATH . '/Security.php';

// Session'ı sadece başlatılmamışsa başlat
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Giriş kontrolü
if (!isset($_SESSION['user'])) {
    header('Location: ../login.php');
    exit();
}

$postModel = new Post();
$posts = $postModel->getAll();

// JSON formatına dönüştür
$exportData = [];
foreach ($posts as $post) {
    $exportData[] = [
        'id' => (string)$post['id'],
        'kullanici' => $post['username'],
        'displayName' => $post['display_name'],
        'metin' => $post['content'],
        'tarih' => $post['created_at'],
        'likes' => (int)$post['like_count']
    ];
}

// JSON dosyası olarak indir
header('Content-Type: application/json; charset=utf-8');
header('Content-Disposition: attachment; filename="smatool-export-' . date('Y-m-d-His') . '.json"');
echo json_encode($exportData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
