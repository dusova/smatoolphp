<?php
/**
 * Test Notifications - Bildirimleri Test Et
 */

require_once __DIR__ . '/../config/config.php';
require_once INCLUDES_PATH . '/Database.php';
require_once INCLUDES_PATH . '/User.php';
require_once INCLUDES_PATH . '/Post.php';
require_once INCLUDES_PATH . '/Comment.php';
require_once INCLUDES_PATH . '/Friendship.php';
require_once INCLUDES_PATH . '/Notification.php';

echo "🧪 Bildirim Sistemi Testi\n";
echo str_repeat("=", 50) . "\n\n";

// Kullanıcıları getir
$user = new User();
$allUsers = $user->getAll();

if (count($allUsers) < 2) {
    echo "❌ Test için en az 2 kullanıcı gerekli!\n";
    exit;
}

$user1 = $allUsers[0]; // İlk kullanıcı
$user2 = $allUsers[1]; // İkinci kullanıcı

echo "👤 Test Kullanıcıları:\n";
echo "   User 1: {$user1['display_name']} (@{$user1['username']}) - ID: {$user1['id']}\n";
echo "   User 2: {$user2['display_name']} (@{$user2['username']}) - ID: {$user2['id']}\n\n";

$notification = new Notification();
$post = new Post();
$comment = new Comment();
$friendship = new Friendship();

// Test 1: Beğeni Bildirimi
echo "📝 Test 1: Beğeni Bildirimi\n";
echo "   User 1 bir gönderi oluşturuyor...\n";

$postId = $post->create($user1['id'], "Test gönderisi - beğeni için");
if ($postId) {
    echo "   ✅ Gönderi oluşturuldu (ID: {$postId})\n";
    
    echo "   User 2 gönderiyi beğeniyor...\n";
    $likeResult = $post->toggleLike($postId, $user2['id']);
    echo "   ✅ Beğeni: " . $likeResult['action'] . "\n";
    
    // Bildirimleri kontrol et
    sleep(1);
    $notifications = $notification->getUserNotifications($user1['id'], 10);
    $likeNotification = array_filter($notifications, function($n) use ($postId) {
        return $n['type'] === 'like' && $n['related_post_id'] == $postId;
    });
    
    if (!empty($likeNotification)) {
        echo "   ✅ Beğeni bildirimi oluşturuldu!\n";
        echo "   📧 Bildirim: " . Notification::formatMessage(reset($likeNotification)) . "\n";
    } else {
        echo "   ❌ Beğeni bildirimi oluşturulmadı!\n";
    }
} else {
    echo "   ❌ Gönderi oluşturulamadı\n";
}

echo "\n";

// Test 2: Yorum Bildirimi
echo "📝 Test 2: Yorum Bildirimi\n";

// Yeni bir gönderi oluştur
$postId2 = $post->create($user1['id'], "Test gönderisi - yorum için");
if ($postId2) {
    echo "   ✅ Gönderi oluşturuldu (ID: {$postId2})\n";
    
    echo "   User 2 yorum yapıyor...\n";
    $commentResult = $comment->create($postId2, $user2['id'], "Harika bir gönderi!");
    
    if ($commentResult['success']) {
        echo "   ✅ Yorum eklendi\n";
        
        // Bildirimleri kontrol et
        sleep(1); // Bildirim oluşması için kısa bekleme
        $notifications = $notification->getUserNotifications($user1['id'], 10);
        $commentNotification = array_filter($notifications, function($n) use ($postId2) {
            return $n['type'] === 'comment' && $n['related_post_id'] == $postId2;
        });
        
        if (!empty($commentNotification)) {
            echo "   ✅ Yorum bildirimi oluşturuldu!\n";
            echo "   📧 Bildirim: " . Notification::formatMessage(reset($commentNotification)) . "\n";
        } else {
            echo "   ❌ Yorum bildirimi oluşturulmadı!\n";
        }
    } else {
        echo "   ❌ Yorum eklenemedi: " . $commentResult['message'] . "\n";
    }
}

echo "\n";

// Test 3: Mention Bildirimi
echo "📝 Test 3: Mention Bildirimi\n";

$postId3 = $post->create($user1['id'], "Üçüncü test gönderisi");
if ($postId3) {
    echo "   ✅ Gönderi oluşturuldu (ID: {$postId3})\n";
    
    echo "   User 2, User 1'i mention ederek yorum yapıyor...\n";
    $commentResult2 = $comment->create($postId3, $user2['id'], "@{$user1['username']} Bu gönderi harika!");
    
    if ($commentResult2['success']) {
        echo "   ✅ Mention'lu yorum eklendi\n";
        
        // Bildirimleri kontrol et
        sleep(1);
        $notifications = $notification->getUserNotifications($user1['id'], 10);
        $mentionNotification = array_filter($notifications, function($n) use ($postId3) {
            return $n['type'] === 'mention' && $n['related_post_id'] == $postId3;
        });
        
        if (!empty($mentionNotification)) {
            echo "   ✅ Mention bildirimi oluşturuldu!\n";
            echo "   📧 Bildirim: " . Notification::formatMessage(reset($mentionNotification)) . "\n";
        } else {
            echo "   ❌ Mention bildirimi oluşturulmadı!\n";
        }
    }
}

echo "\n";

// Test 4: Arkadaşlık İstegi Bildirimi
echo "📝 Test 4: Arkadaşlık İsteği Bildirimi\n";

// Önce var olan arkadaşlığı temizle
$friendship->unfriend($user1['id'], $user2['id']);

echo "   User 1, User 2'ye arkadaşlık isteği gönderiyor...\n";
$friendResult = $friendship->sendRequest($user1['id'], $user2['id']);

if ($friendResult['success']) {
    echo "   ✅ Arkadaşlık isteği gönderildi\n";
    
    // Bildirimleri kontrol et
    sleep(1);
    $notifications = $notification->getUserNotifications($user2['id'], 10);
    $friendRequestNotification = array_filter($notifications, function($n) use ($user1) {
        return $n['type'] === 'friend_request' && $n['related_user_id'] == $user1['id'];
    });
    
    if (!empty($friendRequestNotification)) {
        echo "   ✅ Arkadaşlık isteği bildirimi oluşturuldu!\n";
        echo "   📧 Bildirim: " . Notification::formatMessage(reset($friendRequestNotification)) . "\n";
    } else {
        echo "   ❌ Arkadaşlık isteği bildirimi oluşturulmadı!\n";
    }
} else {
    echo "   ⚠️  " . $friendResult['message'] . "\n";
}

echo "\n";

// Test 5: Arkadaşlık Kabul Bildirimi
echo "📝 Test 5: Arkadaşlık Kabul Bildirimi\n";

echo "   User 2, arkadaşlık isteğini kabul ediyor...\n";
$acceptResult = $friendship->acceptRequest($user2['id'], $user1['id']);

if ($acceptResult['success']) {
    echo "   ✅ Arkadaşlık isteği kabul edildi\n";
    
    // Bildirimleri kontrol et
    sleep(1);
    $notifications = $notification->getUserNotifications($user1['id'], 10);
    $friendAcceptNotification = array_filter($notifications, function($n) use ($user2) {
        return $n['type'] === 'friend_accept' && $n['related_user_id'] == $user2['id'];
    });
    
    if (!empty($friendAcceptNotification)) {
        echo "   ✅ Arkadaşlık kabul bildirimi oluşturuldu!\n";
        echo "   📧 Bildirim: " . Notification::formatMessage(reset($friendAcceptNotification)) . "\n";
    } else {
        echo "   ❌ Arkadaşlık kabul bildirimi oluşturulmadı!\n";
    }
} else {
    echo "   ⚠️  " . $acceptResult['message'] . "\n";
}

echo "\n" . str_repeat("=", 50) . "\n";
echo "✅ Testler tamamlandı!\n\n";

echo "📊 User 1'in tüm bildirimleri:\n";
$allNotifications = $notification->getUserNotifications($user1['id'], 20);
foreach ($allNotifications as $notif) {
    echo "   - [{$notif['type']}] " . Notification::formatMessage($notif) . "\n";
}
