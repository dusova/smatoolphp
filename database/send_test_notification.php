<?php
/**
 * Quick Test - Manuel Bildirim Oluştur
 */

require_once __DIR__ . '/../config/config.php';
require_once INCLUDES_PATH . '/Database.php';
require_once INCLUDES_PATH . '/Notification.php';
require_once INCLUDES_PATH . '/User.php';

// İlk iki kullanıcıyı al
$user = new User();
$db = Database::getInstance()->getPDO();

$stmt = $db->query("SELECT id, username, display_name FROM users LIMIT 2");
$users = $stmt->fetchAll();

if (count($users) < 2) {
    echo "❌ En az 2 kullanıcı gerekli!\n";
    exit;
}

$user1 = $users[0];
$user2 = $users[1];

echo "📧 Bildirim Gönderiliyor...\n";
echo "From: {$user2['display_name']} (@{$user2['username']})\n";
echo "To: {$user1['display_name']} (@{$user1['username']})\n\n";

$notification = new Notification();

// Test bildirimi oluştur
$result = $notification->create(
    $user1['id'],           // Bildirim alacak kullanıcı
    'like',                 // Bildirim tipi
    $user2['id'],          // İlgili kullanıcı
    null                    // İlgili post (opsiyonel)
);

if ($result) {
    echo "✅ Bildirim başarıyla oluşturuldu!\n";
    echo "🔔 Şimdi {$user1['username']} kullanıcısıyla giriş yapıp bildirimlere bakın.\n";
    echo "   Bildirimler sayfası 5 saniyede bir otomatik yenileniyor.\n";
} else {
    echo "❌ Bildirim oluşturulamadı!\n";
}

echo "\n📊 {$user1['username']} kullanıcısının son 5 bildirimi:\n";
$notifications = $notification->getUserNotifications($user1['id'], 5);

foreach ($notifications as $notif) {
    $readStatus = $notif['is_read'] ? '✓' : '○';
    echo "   {$readStatus} [{$notif['type']}] " . Notification::formatMessage($notif) . " - " . $notif['created_at'] . "\n";
}
