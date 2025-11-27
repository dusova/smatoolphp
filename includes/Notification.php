<?php
/**
 * Notification Model - Bildirim Yönetimi
 */

class Notification {
    private $db;
    
    const TYPE_LIKE = 'like';
    const TYPE_COMMENT = 'comment';
    const TYPE_FRIEND_REQUEST = 'friend_request';
    const TYPE_FRIEND_ACCEPT = 'friend_accept';
    const TYPE_MESSAGE = 'message';
    const TYPE_MENTION = 'mention';
    
    public function __construct() {
        $this->db = Database::getInstance()->getPDO();
    }
    
    /**
     * Bildirim oluştur
     */
    public function create($userId, $type, $relatedUserId = null, $relatedPostId = null, $content = '') {
        try {
            // Aynı bildirim zaten varsa tekrar oluşturma
            if ($this->isDuplicate($userId, $type, $relatedUserId, $relatedPostId)) {
                return false;
            }
            
            $stmt = $this->db->prepare("
                INSERT INTO notifications (user_id, type, related_user_id, related_post_id, content)
                VALUES (?, ?, ?, ?, ?)
            ");
            return $stmt->execute([$userId, $type, $relatedUserId, $relatedPostId, $content]);
        } catch (PDOException $e) {
            return false;
        }
    }
    
    /**
     * Kullanıcının bildirimlerini getir
     */
    public function getUserNotifications($userId, $limit = 50, $unreadOnly = false) {
        $sql = "
            SELECT 
                n.*,
                u.username, u.display_name, u.profile_photo, u.is_verified
            FROM notifications n
            LEFT JOIN users u ON u.id = n.related_user_id
            WHERE n.user_id = ?
        ";
        
        if ($unreadOnly) {
            $sql .= " AND n.is_read = 0";
        }
        
        $sql .= " ORDER BY n.created_at DESC LIMIT ?";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$userId, $limit]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Okunmamış bildirim sayısı
     */
    public function getUnreadCount($userId) {
        $stmt = $this->db->prepare("
            SELECT COUNT(*) as count 
            FROM notifications 
            WHERE user_id = ? AND is_read = 0
        ");
        $stmt->execute([$userId]);
        return $stmt->fetch(PDO::FETCH_ASSOC)['count'];
    }
    
    /**
     * Bildirimi okundu olarak işaretle
     */
    public function markAsRead($notificationId, $userId) {
        $stmt = $this->db->prepare("
            UPDATE notifications 
            SET is_read = 1 
            WHERE id = ? AND user_id = ?
        ");
        return $stmt->execute([$notificationId, $userId]);
    }
    
    /**
     * Tüm bildirimleri okundu olarak işaretle
     */
    public function markAllAsRead($userId) {
        $stmt = $this->db->prepare("
            UPDATE notifications 
            SET is_read = 1 
            WHERE user_id = ? AND is_read = 0
        ");
        return $stmt->execute([$userId]);
    }
    
    /**
     * Bildirimi sil
     */
    public function delete($notificationId, $userId) {
        $stmt = $this->db->prepare("
            DELETE FROM notifications 
            WHERE id = ? AND user_id = ?
        ");
        return $stmt->execute([$notificationId, $userId]);
    }
    
    /**
     * Kullanıcının tüm bildirimlerini sil
     */
    public function deleteAll($userId) {
        $stmt = $this->db->prepare("
            DELETE FROM notifications 
            WHERE user_id = ?
        ");
        return $stmt->execute([$userId]);
    }
    
    /**
     * Bildirimin mesajını formatla
     */
    public static function formatMessage($notification) {
        $name = htmlspecialchars($notification['display_name'] ?? 'Bir kullanıcı', ENT_QUOTES, 'UTF-8');
        
        switch ($notification['type']) {
            case self::TYPE_LIKE:
                return "$name gönderinizi beğendi";
            case self::TYPE_COMMENT:
                return "$name gönderinize yorum yaptı";
            case self::TYPE_FRIEND_REQUEST:
                return "$name size arkadaşlık isteği gönderdi";
            case self::TYPE_FRIEND_ACCEPT:
                return "$name arkadaşlık isteğinizi kabul etti";
            case self::TYPE_MESSAGE:
                return "$name size mesaj gönderdi";
            case self::TYPE_MENTION:
                return "$name sizi bir gönderide bahsetti";
            default:
                return htmlspecialchars($notification['content'] ?? '', ENT_QUOTES, 'UTF-8');
        }
    }
    
    /**
     * Bildirim ikonu getir
     */
    public static function getIcon($type) {
        $icons = [
            self::TYPE_LIKE => '❤️',
            self::TYPE_COMMENT => '💬',
            self::TYPE_FRIEND_REQUEST => '👥',
            self::TYPE_FRIEND_ACCEPT => '✅',
            self::TYPE_MESSAGE => '✉️',
            self::TYPE_MENTION => '@️',
        ];
        return $icons[$type] ?? '🔔';
    }
    
    /**
     * Duplikasyon kontrolü
     */
    private function isDuplicate($userId, $type, $relatedUserId, $relatedPostId) {
        $stmt = $this->db->prepare("
            SELECT id FROM notifications 
            WHERE user_id = ? 
            AND type = ? 
            AND related_user_id = ? 
            AND related_post_id = ?
            AND is_read = 0
            AND created_at > datetime('now', '-1 hour')
        ");
        $stmt->execute([$userId, $type, $relatedUserId, $relatedPostId]);
        return $stmt->fetch() !== false;
    }
}
