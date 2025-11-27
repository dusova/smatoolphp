<?php
/**
 * Friendships Tablosu Oluşturma Scripti
 */

require_once __DIR__ . '/../config/config.php';
require_once INCLUDES_PATH . '/Database.php';

try {
    $db = Database::getInstance()->getPDO();
    
    // Friendships tablosu
    $db->exec("
        CREATE TABLE IF NOT EXISTS friendships (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            user_id INTEGER NOT NULL,
            friend_id INTEGER NOT NULL,
            status TEXT NOT NULL DEFAULT 'pending',
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
            FOREIGN KEY (friend_id) REFERENCES users(id) ON DELETE CASCADE,
            UNIQUE(user_id, friend_id)
        )
    ");
    
    // İndeksler
    $db->exec("CREATE INDEX IF NOT EXISTS idx_friendships_user ON friendships(user_id)");
    $db->exec("CREATE INDEX IF NOT EXISTS idx_friendships_friend ON friendships(friend_id)");
    $db->exec("CREATE INDEX IF NOT EXISTS idx_friendships_status ON friendships(status)");
    
    // Notifications tablosu
    $db->exec("
        CREATE TABLE IF NOT EXISTS notifications (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            user_id INTEGER NOT NULL,
            type TEXT NOT NULL,
            related_user_id INTEGER,
            related_post_id INTEGER,
            content TEXT,
            is_read INTEGER DEFAULT 0,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
            FOREIGN KEY (related_user_id) REFERENCES users(id) ON DELETE CASCADE,
            FOREIGN KEY (related_post_id) REFERENCES posts(id) ON DELETE CASCADE
        )
    ");
    
    // Notifications indeksleri
    $db->exec("CREATE INDEX IF NOT EXISTS idx_notifications_user ON notifications(user_id)");
    $db->exec("CREATE INDEX IF NOT EXISTS idx_notifications_is_read ON notifications(is_read)");
    $db->exec("CREATE INDEX IF NOT EXISTS idx_notifications_type ON notifications(type)");
    
    echo "✅ Tablolar başarıyla oluşturuldu!\n\n";
    
    // Tablo bilgilerini göster
    echo "📊 Friendships Tablosu:\n";
    $result = $db->query("PRAGMA table_info(friendships)");
    foreach ($result->fetchAll(PDO::FETCH_ASSOC) as $column) {
        echo "  - {$column['name']} ({$column['type']})\n";
    }
    
    echo "\n📊 Notifications Tablosu:\n";
    $result = $db->query("PRAGMA table_info(notifications)");
    foreach ($result->fetchAll(PDO::FETCH_ASSOC) as $column) {
        echo "  - {$column['name']} ({$column['type']})\n";
    }
    
    echo "\n✅ Veritabanı hazır!\n";
    
} catch (PDOException $e) {
    die("❌ Hata: " . $e->getMessage() . "\n");
}
