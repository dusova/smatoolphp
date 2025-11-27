<?php
require_once __DIR__ . '/../config/config.php';
require_once INCLUDES_PATH . '/Database.php';
require_once INCLUDES_PATH . '/Friendship.php';
require_once INCLUDES_PATH . '/Notification.php';

$friendship = new Friendship();
$notification = new Notification();

// Kullanıcı 1'den 2'ye yeni istek gönder (test için eski verileri temizle)
$db = Database::getInstance()->getPDO();

echo "Test: Yeni arkadaşlık isteği\n\n";

// Eski ilişkiyi sil
$db->exec("DELETE FROM friendships WHERE (user_id = 1 AND friend_id = 2) OR (user_id = 2 AND friend_id = 1)");
echo "✅ Eski ilişki silindi\n";

// Yeni istek gönder
$result = $friendship->sendRequest(1, 2);
echo "📤 İstek gönderme: " . ($result['success'] ? '✅' : '❌') . " " . $result['message'] . "\n\n";

// Bildirimleri kontrol et
$notifications = $notification->getUserNotifications(2, 10);
echo "🔔 Kullanıcı 2'nin bildirimleri:\n";
foreach ($notifications as $notif) {
    echo "  - Type: {$notif['type']}, From: {$notif['related_user_id']}, Read: {$notif['is_read']}\n";
    echo "    Message: " . Notification::formatMessage($notif) . "\n";
}
