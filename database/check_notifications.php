<?php
session_start();
$_SESSION['user'] = ['id' => 1, 'username' => 'test'];

require_once __DIR__ . '/../config/config.php';
require_once INCLUDES_PATH . '/Database.php';
require_once INCLUDES_PATH . '/Notification.php';
require_once INCLUDES_PATH . '/helpers.php';

$notification = new Notification();
$notifications = $notification->getUserNotifications(1, 10);

echo "✅ Veritabanında " . count($notifications) . " bildirim var\n\n";

if (count($notifications) > 0) {
    echo "Son 3 bildirim:\n";
    for ($i = 0; $i < min(3, count($notifications)); $i++) {
        $n = $notifications[$i];
        echo "  - [{$n['type']}] {$n['created_at']}\n";
    }
}

echo "\n🔍 API Test:\n";

// API'yi simüle et
$_SERVER['REQUEST_METHOD'] = 'GET';
$_GET['action'] = 'list';

ob_start();
include __DIR__ . '/../api/notifications.php';
$output = ob_get_clean();

echo "API Response Length: " . strlen($output) . " bytes\n";

// JSON geçerli mi kontrol et
$json = json_decode($output, true);
if ($json === null) {
    echo "❌ HATA: API geçersiz JSON döndürüyor!\n";
    echo "İlk 500 karakter:\n";
    echo substr($output, 0, 500) . "\n";
} else {
    echo "✅ API JSON döndürüyor\n";
    echo "Success: " . ($json['success'] ? 'true' : 'false') . "\n";
    if ($json['success']) {
        echo "Dönen bildirim sayısı: " . count($json['data']['notifications']) . "\n";
    }
}
