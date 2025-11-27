<?php
/**
 * Comments Tablosu Oluştur
 */

require_once __DIR__ . '/../config/config.php';
require_once INCLUDES_PATH . '/Database.php';

$db = Database::getInstance()->getPDO();

// SQL dosyasını oku ve çalıştır
$sql = file_get_contents(__DIR__ . '/setup_comments.sql');

try {
    $db->exec($sql);
    echo "✅ Comments tablosu başarıyla oluşturuldu!\n";
    
    // Tablo yapısını kontrol et
    $stmt = $db->query("PRAGMA table_info(comments)");
    $columns = $stmt->fetchAll();
    
    echo "\n📋 Comments Tablosu Yapısı:\n";
    foreach ($columns as $col) {
        echo "   - {$col['name']} ({$col['type']})\n";
    }
    
} catch (Exception $e) {
    echo "❌ Hata: " . $e->getMessage() . "\n";
}
