<?php
/**
 * Notifications API - Bildirim İşlemleri
 */

require_once __DIR__ . '/../config/config.php';
require_once INCLUDES_PATH . '/Database.php';
require_once INCLUDES_PATH . '/Security.php';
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
$notification = new Notification();

// GET istekleri
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $action = $_GET['action'] ?? 'list';
    
    switch ($action) {
        case 'list':
            $unreadOnly = isset($_GET['unread_only']) && $_GET['unread_only'] === 'true';
            $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 50;
            
            $notifications = $notification->getUserNotifications($currentUser['id'], $limit, $unreadOnly);
            $unreadCount = $notification->getUnreadCount($currentUser['id']);
            
            // Bildirimleri formatla
            foreach ($notifications as &$notif) {
                $notif['message'] = Notification::formatMessage($notif);
                $notif['icon'] = Notification::getIcon($notif['type']);
                $notif['time_ago'] = timeAgo($notif['created_at']);
            }
            
            echo json_encode([
                'success' => true,
                'data' => [
                    'notifications' => $notifications,
                    'count' => count($notifications),
                    'unread_count' => $unreadCount
                ]
            ]);
            break;
            
        case 'unread_count':
            $count = $notification->getUnreadCount($currentUser['id']);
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
        case 'mark_as_read':
            $notificationId = isset($input['notification_id']) ? (int)$input['notification_id'] : 0;
            if ($notificationId) {
                $result = $notification->markAsRead($notificationId, $currentUser['id']);
                echo json_encode([
                    'success' => $result,
                    'message' => $result ? 'Bildirim okundu olarak işaretlendi' : 'Bir hata oluştu'
                ]);
            } else {
                echo json_encode(['success' => false, 'message' => 'Bildirim ID gerekli']);
            }
            break;
            
        case 'mark_all_as_read':
            $result = $notification->markAllAsRead($currentUser['id']);
            echo json_encode([
                'success' => $result,
                'message' => $result ? 'Tüm bildirimler okundu olarak işaretlendi' : 'Bir hata oluştu'
            ]);
            break;
            
        case 'delete':
            $notificationId = isset($input['notification_id']) ? (int)$input['notification_id'] : 0;
            if ($notificationId) {
                $result = $notification->delete($notificationId, $currentUser['id']);
                echo json_encode([
                    'success' => $result,
                    'message' => $result ? 'Bildirim silindi' : 'Bir hata oluştu'
                ]);
            } else {
                echo json_encode(['success' => false, 'message' => 'Bildirim ID gerekli']);
            }
            break;
            
        case 'delete_all':
            $result = $notification->deleteAll($currentUser['id']);
            echo json_encode([
                'success' => $result,
                'message' => $result ? 'Tüm bildirimler silindi' : 'Bir hata oluştu'
            ]);
            break;
            
        default:
            echo json_encode(['success' => false, 'message' => 'Geçersiz işlem']);
    }
    exit;
}

echo json_encode(['success' => false, 'message' => 'Geçersiz istek']);
