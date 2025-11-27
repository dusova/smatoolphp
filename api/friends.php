<?php
/**
 * Friends API - Arkadaşlık İşlemleri
 */

require_once __DIR__ . '/../config/config.php';
require_once INCLUDES_PATH . '/Database.php';
require_once INCLUDES_PATH . '/Security.php';
require_once INCLUDES_PATH . '/Friendship.php';
require_once INCLUDES_PATH . '/Notification.php';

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
$friendship = new Friendship();

// GET istekleri
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $action = $_GET['action'] ?? '';
    
    switch ($action) {
        case 'friends':
            // user_id parametresi varsa o kullanıcının arkadaşlarını, yoksa kendi arkadaşlarını getir
            $userId = isset($_GET['user_id']) ? (int)$_GET['user_id'] : $currentUser['id'];
            $friends = $friendship->getFriends($userId);
            echo json_encode([
                'success' => true,
                'data' => ['friends' => $friends, 'count' => count($friends)]
            ]);
            break;
            
        case 'requests':
            $requests = $friendship->getPendingRequests($currentUser['id']);
            echo json_encode([
                'success' => true,
                'data' => ['requests' => $requests, 'count' => count($requests)]
            ]);
            break;
            
        case 'suggestions':
            $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 10;
            $suggestions = $friendship->getSuggestions($currentUser['id'], $limit);
            echo json_encode([
                'success' => true,
                'data' => ['suggestions' => $suggestions, 'count' => count($suggestions)]
            ]);
            break;
            
        case 'status':
            $friendId = isset($_GET['friend_id']) ? (int)$_GET['friend_id'] : 0;
            if ($friendId) {
                $status = $friendship->getStatus($currentUser['id'], $friendId);
                echo json_encode(['success' => true, 'data' => $status]);
            } else {
                echo json_encode(['success' => false, 'message' => 'Kullanıcı ID gerekli']);
            }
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
    $friendId = isset($input['friend_id']) ? (int)$input['friend_id'] : 0;
    
    if (!$friendId) {
        echo json_encode(['success' => false, 'message' => 'Kullanıcı ID gerekli']);
        exit;
    }
    
    switch ($action) {
        case 'send_request':
            $result = $friendship->sendRequest($currentUser['id'], $friendId);
            echo json_encode($result);
            break;
            
        case 'accept_request':
            $result = $friendship->acceptRequest($currentUser['id'], $friendId);
            echo json_encode($result);
            break;
            
        case 'reject_request':
            $result = $friendship->rejectRequest($currentUser['id'], $friendId);
            echo json_encode($result);
            break;
            
        case 'unfriend':
            $result = $friendship->unfriend($currentUser['id'], $friendId);
            echo json_encode($result);
            break;
            
        default:
            echo json_encode(['success' => false, 'message' => 'Geçersiz işlem']);
    }
    exit;
}

echo json_encode(['success' => false, 'message' => 'Geçersiz istek']);
