<?php
/**
 * Arkadaşlık ve Bildirim Sistemi Test
 */

require_once __DIR__ . '/../config/config.php';
require_once INCLUDES_PATH . '/Database.php';
require_once INCLUDES_PATH . '/Friendship.php';
require_once INCLUDES_PATH . '/Notification.php';

$db = Database::getInstance()->getPDO();
$friendship = new Friendship();
$notification = new Notification();

echo "=== ARKADAŞLIK VE BİLDİRİM SİSTEMİ TEST ===\n\n";

// Kullanıcıları al
$users = $db->query("SELECT id, username, display_name FROM users LIMIT 5")->fetchAll(PDO::FETCH_ASSOC);

if (count($users) < 2) {
    die("En az 2 kullanıcı olmalı!\n");
}

echo "👥 Kullanıcılar:\n";
foreach ($users as $user) {
    echo "  - ID: {$user['id']}, @{$user['username']} ({$user['display_name']})\n";
}

// İlk kullanıcıdan ikinciye arkadaşlık isteği
$user1 = $users[0];
$user2 = $users[1];

echo "\n📤 Test 1: Arkadaşlık İsteği Gönderme\n";
echo "  {$user1['display_name']} -> {$user2['display_name']}\n";

$result = $friendship->sendRequest($user1['id'], $user2['id']);
echo "  Sonuç: " . ($result['success'] ? '✅ ' . $result['message'] : '❌ ' . $result['message']) . "\n";

// Durum kontrolü
echo "\n🔍 Test 2: Arkadaşlık Durumu\n";
$status = $friendship->getStatus($user1['id'], $user2['id']);
echo "  Durum: {$status['status']}, Yön: {$status['direction']}\n";

// Bekleyen istekleri göster
echo "\n📨 Test 3: Bekleyen İstekler\n";
$requests = $friendship->getPendingRequests($user2['id']);
echo "  {$user2['display_name']} için: " . count($requests) . " bekleyen istek\n";
foreach ($requests as $req) {
    echo "    - {$req['display_name']} (@{$req['username']})\n";
}

// Bildirimleri kontrol et
echo "\n🔔 Test 4: Bildirimler\n";
$notifications = $notification->getUserNotifications($user2['id'], 10);
echo "  {$user2['display_name']} için: " . count($notifications) . " bildirim\n";
foreach ($notifications as $notif) {
    $msg = Notification::formatMessage($notif);
    $icon = Notification::getIcon($notif['type']);
    echo "    $icon $msg (Okundu: " . ($notif['is_read'] ? 'Evet' : 'Hayır') . ")\n";
}

// Arkadaş önerileri
echo "\n💡 Test 5: Arkadaş Önerileri\n";
$suggestions = $friendship->getSuggestions($user1['id'], 5);
echo "  {$user1['display_name']} için: " . count($suggestions) . " öneri\n";
foreach ($suggestions as $sug) {
    echo "    - {$sug['display_name']} (@{$sug['username']}) - {$sug['mutual_friends']} ortak arkadaş\n";
}

echo "\n✅ Test Tamamlandı!\n";
