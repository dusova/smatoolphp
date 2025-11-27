<?php
/**
 * Friendship Model - Arkadaşlık Yönetimi
 */

class Friendship {
    private $db;
    
    const STATUS_PENDING = 'pending';
    const STATUS_ACCEPTED = 'accepted';
    const STATUS_BLOCKED = 'blocked';
    
    public function __construct() {
        $this->db = Database::getInstance()->getPDO();
    }
    
    /**
     * Arkadaşlık isteği gönder
     */
    public function sendRequest($userId, $friendId) {
        // Kendine istek gönderemez
        if ($userId == $friendId) {
            return ['success' => false, 'message' => 'Kendinize arkadaşlık isteği gönderemezsiniz'];
        }
        
        // Zaten istek var mı?
        if ($this->requestExists($userId, $friendId)) {
            return ['success' => false, 'message' => 'Zaten bir arkadaşlık isteği mevcut'];
        }
        
        try {
            $stmt = $this->db->prepare("
                INSERT INTO friendships (user_id, friend_id, status)
                VALUES (?, ?, ?)
            ");
            $stmt->execute([$userId, $friendId, self::STATUS_PENDING]);
            
            // Bildirim oluştur
            $notification = new Notification();
            $notification->create($friendId, 'friend_request', $userId, null, 'Arkadaşlık isteği gönderdi');
            
            return ['success' => true, 'message' => 'Arkadaşlık isteği gönderildi'];
        } catch (PDOException $e) {
            return ['success' => false, 'message' => 'Bir hata oluştu'];
        }
    }
    
    /**
     * Arkadaşlık isteğini kabul et
     */
    public function acceptRequest($userId, $friendId) {
        try {
            $this->db->beginTransaction();
            
            // İsteği kabul et
            $stmt = $this->db->prepare("
                UPDATE friendships 
                SET status = ?, updated_at = CURRENT_TIMESTAMP
                WHERE friend_id = ? AND user_id = ? AND status = ?
            ");
            $stmt->execute([self::STATUS_ACCEPTED, $userId, $friendId, self::STATUS_PENDING]);
            
            // Karşılıklı arkadaşlık oluştur
            $stmt = $this->db->prepare("
                INSERT OR IGNORE INTO friendships (user_id, friend_id, status)
                VALUES (?, ?, ?)
            ");
            $stmt->execute([$userId, $friendId, self::STATUS_ACCEPTED]);
            
            $this->db->commit();
            
            // Bildirim oluştur
            $notification = new Notification();
            $notification->create($friendId, 'friend_accept', $userId, null, 'Arkadaşlık isteğinizi kabul etti');
            
            return ['success' => true, 'message' => 'Arkadaşlık isteği kabul edildi'];
        } catch (PDOException $e) {
            $this->db->rollBack();
            return ['success' => false, 'message' => 'Bir hata oluştu'];
        }
    }
    
    /**
     * Arkadaşlık isteğini reddet
     */
    public function rejectRequest($userId, $friendId) {
        try {
            $stmt = $this->db->prepare("
                DELETE FROM friendships 
                WHERE friend_id = ? AND user_id = ? AND status = ?
            ");
            $stmt->execute([$userId, $friendId, self::STATUS_PENDING]);
            
            return ['success' => true, 'message' => 'Arkadaşlık isteği reddedildi'];
        } catch (PDOException $e) {
            return ['success' => false, 'message' => 'Bir hata oluştu'];
        }
    }
    
    /**
     * Arkadaşlığı kaldır
     */
    public function unfriend($userId, $friendId) {
        try {
            $stmt = $this->db->prepare("
                DELETE FROM friendships 
                WHERE (user_id = ? AND friend_id = ?) OR (user_id = ? AND friend_id = ?)
            ");
            $stmt->execute([$userId, $friendId, $friendId, $userId]);
            
            return ['success' => true, 'message' => 'Arkadaşlıktan çıkarıldı'];
        } catch (PDOException $e) {
            return ['success' => false, 'message' => 'Bir hata oluştu'];
        }
    }
    
    /**
     * İki kullanıcı arasındaki arkadaşlık durumunu kontrol et
     */
    public function getStatus($userId, $friendId) {
        $stmt = $this->db->prepare("
            SELECT status, user_id, friend_id 
            FROM friendships 
            WHERE (user_id = ? AND friend_id = ?) OR (user_id = ? AND friend_id = ?)
        ");
        $stmt->execute([$userId, $friendId, $friendId, $userId]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$result) {
            return ['status' => 'none', 'direction' => null];
        }
        
        $direction = $result['user_id'] == $userId ? 'sent' : 'received';
        return ['status' => $result['status'], 'direction' => $direction];
    }
    
    /**
     * Kullanıcının arkadaşlarını getir
     */
    public function getFriends($userId, $limit = 50) {
        $stmt = $this->db->prepare("
            SELECT DISTINCT
                u.id, u.username, u.display_name, u.profile_photo, u.is_verified,
                f.created_at as friend_since
            FROM friendships f
            JOIN users u ON (
                (f.user_id = ? AND u.id = f.friend_id) OR
                (f.friend_id = ? AND u.id = f.user_id)
            )
            WHERE (f.user_id = ? OR f.friend_id = ?) 
            AND f.status = ?
            AND u.id != ?
            ORDER BY f.created_at DESC
            LIMIT ?
        ");
        $stmt->execute([$userId, $userId, $userId, $userId, self::STATUS_ACCEPTED, $userId, $limit]);
        $friends = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Avatar URL ekle
        foreach ($friends as &$friend) {
            require_once __DIR__ . '/helpers.php';
            $friend['avatar_url'] = getAvatarUrl($friend['display_name'], $friend['profile_photo']);
        }
        
        return $friends;
    }
    
    /**
     * Arkadaşlık isteklerini getir
     */
    public function getPendingRequests($userId) {
        $stmt = $this->db->prepare("
            SELECT 
                u.id, u.username, u.display_name, u.profile_photo, u.is_verified,
                f.created_at
            FROM friendships f
            JOIN users u ON u.id = f.user_id
            WHERE f.friend_id = ? AND f.status = ?
            ORDER BY f.created_at DESC
        ");
        $stmt->execute([$userId, self::STATUS_PENDING]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Arkadaş önerileri getir
     */
    public function getSuggestions($userId, $limit = 10) {
        // Arkadaşların arkadaşları + popüler kullanıcılar
        $stmt = $this->db->prepare("
            SELECT DISTINCT 
                u.id, u.username, u.display_name, u.profile_photo, u.is_verified,
                COUNT(DISTINCT p.id) as post_count,
                COUNT(DISTINCT f2.id) as mutual_friends
            FROM users u
            LEFT JOIN posts p ON p.user_id = u.id
            LEFT JOIN friendships f1 ON f1.friend_id = u.id AND f1.user_id IN (
                SELECT CASE 
                    WHEN user_id = ? THEN friend_id 
                    ELSE user_id 
                END
                FROM friendships 
                WHERE (user_id = ? OR friend_id = ?) AND status = ?
            )
            LEFT JOIN friendships f2 ON (f2.user_id = u.id OR f2.friend_id = u.id) AND f2.status = ?
            WHERE u.id != ?
            AND u.id NOT IN (
                SELECT CASE 
                    WHEN user_id = ? THEN friend_id 
                    ELSE user_id 
                END
                FROM friendships 
                WHERE (user_id = ? OR friend_id = ?)
            )
            GROUP BY u.id
            ORDER BY mutual_friends DESC, post_count DESC, u.created_at DESC
            LIMIT ?
        ");
        $stmt->execute([
            $userId, $userId, $userId, self::STATUS_ACCEPTED,
            self::STATUS_ACCEPTED,
            $userId,
            $userId, $userId, $userId,
            $limit
        ]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Arkadaş sayısını getir
     */
    public function getFriendCount($userId) {
        // Her arkadaşlık 2 kayıt (karşılıklı) olduğu için, user_id ile sınırlıyoruz
        $stmt = $this->db->prepare("
            SELECT COUNT(DISTINCT friend_id) as count 
            FROM friendships 
            WHERE user_id = ? AND status = ?
        ");
        $stmt->execute([$userId, self::STATUS_ACCEPTED]);
        return $stmt->fetch(PDO::FETCH_ASSOC)['count'];
    }
    
    /**
     * İstek var mı kontrol et
     */
    private function requestExists($userId, $friendId) {
        $stmt = $this->db->prepare("
            SELECT id FROM friendships 
            WHERE (user_id = ? AND friend_id = ?) OR (user_id = ? AND friend_id = ?)
        ");
        $stmt->execute([$userId, $friendId, $friendId, $userId]);
        return $stmt->fetch() !== false;
    }
}
