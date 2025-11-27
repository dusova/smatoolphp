<?php
/**
 * Like API Endpoint
 */
require_once __DIR__ . '/../config/config.php';
require_once INCLUDES_PATH . '/Database.php';
require_once INCLUDES_PATH . '/Post.php';
require_once INCLUDES_PATH . '/Security.php';
require_once INCLUDES_PATH . '/helpers.php';

// Session'ı sadece başlatılmamışsa başlat
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header('Content-Type: application/json; charset=utf-8');

// Giriş kontrolü
if (!isset($_SESSION['user'])) {
    errorResponse('Unauthorized', 401);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    errorResponse('Invalid request method', 405);
}

// Rate limiting
if (!Security::checkRateLimit('like', 30, 60)) {
    errorResponse('Çok fazla istek. Lütfen bekleyin.', 429);
}

$input = json_decode(file_get_contents('php://input'), true);
$postId = isset($input['post_id']) ? (int)$input['post_id'] : 0;

if (!$postId) {
    errorResponse('Post ID gerekli');
}

$postModel = new Post();
$result = $postModel->toggleLike($postId, $_SESSION['user']['id']);

if ($result) {
    successResponse($result);
} else {
    errorResponse('İşlem başarısız', 500);
}
