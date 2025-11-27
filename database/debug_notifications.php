<?php
/**
 * Debug Notifications API
 */

session_start();

// Kullanıcı 1 olarak oturum aç
$_SESSION['user'] = [
    'id' => 1,
    'username' => 'arda',
    'display_name' => 'Mustafa Arda Düşova'
];

require_once __DIR__ . '/../config/config.php';
require_once INCLUDES_PATH . '/Database.php';
require_once INCLUDES_PATH . '/Notification.php';

echo "🔍 Bildirimler Debug\n";
echo str_repeat("=", 60) . "\n\n";

$notification = new Notification();
$userId = $_SESSION['user']['id'];

echo "👤 Kullanıcı: {$_SESSION['user']['display_name']} (ID: {$userId})\n\n";

// 1. Veritabanından direkt bildirim say
$db = Database::getInstance()->getPDO();
$stmt = $db->prepare("SELECT COUNT(*) as count FROM notifications WHERE user_id = ?");
$stmt->execute([$userId]);
$dbCount = $stmt->fetchColumn();

echo "📊 Veritabanında Toplam Bildirim: {$dbCount}\n\n";

// 2. getUserNotifications ile bildirim çek
echo "📥 getUserNotifications() ile bildirimleri çekme:\n";
$notifications = $notification->getUserNotifications($userId, 20);
echo "   Dönen bildirim sayısı: " . count($notifications) . "\n\n";

if (count($notifications) > 0) {
    echo "📋 Son 5 Bildirim:\n";
    foreach (array_slice($notifications, 0, 5) as $notif) {
        $readStatus = $notif['is_read'] ? '✓' : '○';
        echo "   {$readStatus} [{$notif['type']}] {$notif['created_at']}\n";
        if (isset($notif['display_name'])) {
            echo "      From: {$notif['display_name']}\n";
        }
    }
    echo "\n";
}

// 3. API endpoint'i simüle et
echo "🌐 API Endpoint Test:\n";
$_GET['action'] = 'list';

ob_start();
require __DIR__ . '/../api/notifications.php';
$apiResponse = ob_get_clean();

echo "   Raw Response Length: " . strlen($apiResponse) . " bytes\n";

$apiData = json_decode($apiResponse, true);
if ($apiData) {
    echo "   ✅ Valid JSON\n";
    echo "   Success: " . ($apiData['success'] ? 'true' : 'false') . "\n";
    if (isset($apiData['data']['notifications'])) {
        echo "   Notifications Count: " . count($apiData['data']['notifications']) . "\n";
        echo "   Unread Count: " . ($apiData['data']['unread_count'] ?? 'N/A') . "\n";
    }
    if (isset($apiData['message'])) {
        echo "   Message: {$apiData['message']}\n";
    }
} else {
    echo "   ❌ Invalid JSON\n";
    echo "   Response: " . substr($apiResponse, 0, 200) . "\n";
}

echo "\n";

// 4. Son eklenen bildirimleri göster
echo "🆕 Son Eklenen 3 Bildirim (Direkt DB):\n";
$stmt = $db->prepare("
    SELECT n.*, u.username, u.display_name 
    FROM notifications n
    LEFT JOIN users u ON n.related_user_id = u.id
    WHERE n.user_id = ?
    ORDER BY n.created_at DESC
    LIMIT 3
");
$stmt->execute([$userId]);
$recentNotifs = $stmt->fetchAll();

foreach ($recentNotifs as $notif) {
    echo "   [{$notif['type']}] - {$notif['created_at']}\n";
    echo "   Related User: " . ($notif['username'] ?? 'N/A') . "\n";
    echo "   Read: " . ($notif['is_read'] ? 'Yes' : 'No') . "\n";
    echo "\n";
}

// 5. JavaScript console komutu
echo str_repeat("=", 60) . "\n";
echo "🔧 JavaScript Console Test:\n";
echo "Tarayıcı console'una yapıştır:\n\n";
echo "fetch('api/notifications.php?action=list')\n";
echo "  .then(r => r.json())\n";
echo "  .then(data => {\n";
echo "    console.log('Success:', data.success);\n";
echo "    console.log('Count:', data.data.notifications.length);\n";
echo "    console.table(data.data.notifications);\n";
echo "  });\n";
