<?php
/**
 * Search API - Arama İşlemleri
 */

require_once __DIR__ . '/../config/config.php';
require_once INCLUDES_PATH . '/Database.php';
require_once INCLUDES_PATH . '/Security.php';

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

$query = isset($_GET['q']) ? Security::sanitize($_GET['q']) : '';
$type = isset($_GET['type']) ? $_GET['type'] : 'all'; // all, users, posts
$limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 20;

if (empty($query) || strlen($query) < 2) {
    echo json_encode([
        'success' => true,
        'data' => ['users' => [], 'posts' => [], 'hashtags' => []]
    ]);
    exit;
}

$db = Database::getInstance()->getPDO();
$results = [];

// Kullanıcı arama
if ($type === 'all' || $type === 'users') {
    $stmt = $db->prepare("
        SELECT 
            id, username, display_name, profile_photo, is_verified, bio,
            (SELECT COUNT(*) FROM friendships WHERE (user_id = users.id OR friend_id = users.id) AND status = 'accepted') as friend_count
        FROM users
        WHERE username LIKE ? OR display_name LIKE ?
        ORDER BY is_verified DESC, username ASC
        LIMIT ?
    ");
    $searchTerm = '%' . $query . '%';
    $stmt->execute([$searchTerm, $searchTerm, $limit]);
    $results['users'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Post arama
if ($type === 'all' || $type === 'posts') {
    $stmt = $db->prepare("
        SELECT 
            p.*, 
            u.username, u.display_name, u.profile_photo, u.is_verified
        FROM posts p
        JOIN users u ON u.id = p.user_id
        WHERE p.content LIKE ?
        ORDER BY p.created_at DESC
        LIMIT ?
    ");
    $searchTerm = '%' . $query . '%';
    $stmt->execute([$searchTerm, $limit]);
    $posts = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Zamanları formatla
    foreach ($posts as &$post) {
        $post['time_ago'] = timeAgo($post['created_at']);
    }
    
    $results['posts'] = $posts;
}

// Hashtag arama
if ($type === 'all' || $type === 'hashtags') {
    if (str_starts_with($query, '#')) {
        $query = substr($query, 1);
    }
    
    $stmt = $db->prepare("
        SELECT 
            tag,
            COUNT(*) as post_count
        FROM hashtags
        WHERE tag LIKE ?
        GROUP BY tag
        ORDER BY post_count DESC
        LIMIT ?
    ");
    $searchTerm = '%' . $query . '%';
    $stmt->execute([$searchTerm, $limit]);
    $results['hashtags'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

echo json_encode([
    'success' => true,
    'data' => $results,
    'query' => $query
]);
