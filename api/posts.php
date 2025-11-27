<?php
/**
 * Posts API Endpoint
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

$postModel = new Post();

// GET - Gönderileri listele
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $latest = isset($_GET['latest']) && $_GET['latest'] === 'true';
    $userId = isset($_GET['user_id']) ? (int)$_GET['user_id'] : null;
    $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : POSTS_PER_PAGE;
    $offset = isset($_GET['offset']) ? (int)$_GET['offset'] : 0;
    
    if ($userId) {
        $posts = $postModel->getByUser($userId, $limit);
    } else {
        $posts = $postModel->getAll($limit, $offset);
    }
    
    // Kullanıcının beğendiklerini al
    $userLikes = $postModel->getUserLikes($_SESSION['user']['id']);
    
    // Post'ları formatla
    foreach ($posts as &$post) {
        $post['is_liked'] = in_array($post['id'], $userLikes);
        $post['time_ago'] = timeAgo($post['created_at']);
        $post['avatar_url'] = getAvatarUrl($post['username']);
    }
    
    successResponse(['posts' => $posts]);
}

// POST - Yeni gönderi oluştur
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    
    // CSRF koruması
    if (!isset($input['csrf_token']) || !Security::validateCSRFToken($input['csrf_token'])) {
        errorResponse('Invalid CSRF token', 403);
    }
    
    // Rate limiting
    if (!Security::checkRateLimit('create_post', 10, 60)) {
        errorResponse('Çok fazla gönderi oluşturdunuz. Lütfen bekleyin.', 429);
    }
    
    $content = isset($input['content']) ? Security::sanitize($input['content']) : '';
    
    if (empty($content)) {
        errorResponse('Gönderi içeriği boş olamaz');
    }
    
    if (strlen($content) > MAX_POST_LENGTH) {
        errorResponse('Gönderi çok uzun (max ' . MAX_POST_LENGTH . ' karakter)');
    }
    
    if ($postModel->create($_SESSION['user']['id'], $content)) {
        successResponse([], 'Gönderi oluşturuldu');
    } else {
        errorResponse('Gönderi oluşturulamadı', 500);
    }
}

// DELETE - Gönderi sil
if ($_SERVER['REQUEST_METHOD'] === 'DELETE') {
    $input = json_decode(file_get_contents('php://input'), true);
    $postId = isset($input['post_id']) ? (int)$input['post_id'] : 0;
    
    if ($postModel->delete($postId, $_SESSION['user']['id'])) {
        successResponse([], 'Gönderi silindi');
    } else {
        errorResponse('Gönderi silinemedi', 500);
    }
}

errorResponse('Invalid request method', 405);
