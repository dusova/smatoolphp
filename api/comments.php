<?php
/**
 * Comments API - Yorum İşlemleri
 */

require_once __DIR__ . '/../config/config.php';
require_once INCLUDES_PATH . '/Database.php';
require_once INCLUDES_PATH . '/Security.php';
require_once INCLUDES_PATH . '/Comment.php';
require_once INCLUDES_PATH . '/helpers.php';

// Session'ı sadece başlatılmamışsa başlat
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header('Content-Type: application/json');

// Login kontrolü
if (!isset($_SESSION['user'])) {
    echo json_encode(['success' => false, 'message' => 'Oturum açmanız gerekiyor']);
    exit;
}

$currentUser = $_SESSION['user'];
$comment = new Comment();

// GET istekleri
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $action = $_GET['action'] ?? 'list';
    
    switch ($action) {
        case 'list':
            $postId = isset($_GET['post_id']) ? (int)$_GET['post_id'] : 0;
            if (!$postId) {
                echo json_encode(['success' => false, 'message' => 'Post ID gerekli']);
                exit;
            }
            
            $comments = $comment->getByPost($postId);
            
            // Avatar URL'leri ekle ve zamanı formatla
            foreach ($comments as &$c) {
                $c['avatar_url'] = getAvatarUrl($c['display_name'], $c['profile_photo']);
                $c['time_ago'] = timeAgo($c['created_at']);
            }
            
            echo json_encode([
                'success' => true,
                'data' => [
                    'comments' => $comments,
                    'count' => count($comments)
                ]
            ]);
            break;
            
        case 'replies':
            $commentId = isset($_GET['comment_id']) ? (int)$_GET['comment_id'] : 0;
            if (!$commentId) {
                echo json_encode(['success' => false, 'message' => 'Comment ID gerekli']);
                exit;
            }
            
            $replies = $comment->getReplies($commentId);
            
            // Avatar URL'leri ekle ve zamanı formatla
            foreach ($replies as &$r) {
                $r['avatar_url'] = getAvatarUrl($r['display_name'], $r['profile_photo']);
                $r['time_ago'] = timeAgo($r['created_at']);
            }
            
            echo json_encode([
                'success' => true,
                'data' => [
                    'replies' => $replies,
                    'count' => count($replies)
                ]
            ]);
            break;
            
        case 'count':
            $postId = isset($_GET['post_id']) ? (int)$_GET['post_id'] : 0;
            if (!$postId) {
                echo json_encode(['success' => false, 'message' => 'Post ID gerekli']);
                exit;
            }
            
            $count = $comment->getCount($postId);
            echo json_encode(['success' => true, 'data' => ['count' => $count]]);
            break;
            
        default:
            echo json_encode(['success' => false, 'message' => 'Geçersiz işlem']);
    }
    exit;
}

// POST istekleri
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    $action = $input['action'] ?? '';
    
    switch ($action) {
        case 'create':
            $postId = isset($input['post_id']) ? (int)$input['post_id'] : 0;
            $content = isset($input['content']) ? trim($input['content']) : '';
            $parentCommentId = isset($input['parent_comment_id']) ? (int)$input['parent_comment_id'] : null;
            
            if (!$postId || empty($content)) {
                echo json_encode(['success' => false, 'message' => 'Post ID ve yorum içeriği gerekli']);
                exit;
            }
            
            $result = $comment->create($postId, $currentUser['id'], $content, $parentCommentId);
            echo json_encode($result);
            break;
            
        case 'delete':
            $commentId = isset($input['comment_id']) ? (int)$input['comment_id'] : 0;
            
            if (!$commentId) {
                echo json_encode(['success' => false, 'message' => 'Comment ID gerekli']);
                exit;
            }
            
            $result = $comment->delete($commentId, $currentUser['id']);
            echo json_encode($result);
            break;
            
        default:
            echo json_encode(['success' => false, 'message' => 'Geçersiz işlem']);
    }
    exit;
}

echo json_encode(['success' => false, 'message' => 'Geçersiz istek']);
