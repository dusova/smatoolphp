<?php
/**
 * Post Model Sınıfı
 */
class Post {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance()->getPDO();
    }
    
    /**
     * Tüm gönderileri getir
     */
    public function getAll($limit = null, $offset = 0) {
        $sql = "
            SELECT 
                p.*,
                u.username,
                u.display_name,
                u.is_verified,
                u.profile_photo,
                COUNT(DISTINCT l.id) as like_count
            FROM posts p
            JOIN users u ON p.user_id = u.id
            LEFT JOIN likes l ON p.id = l.post_id
            GROUP BY p.id
            ORDER BY p.created_at DESC
        ";
        
        if ($limit) {
            $sql .= " LIMIT ? OFFSET ?";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([$limit, $offset]);
        } else {
            $stmt = $this->db->query($sql);
        }
        
        return $stmt->fetchAll();
    }
    
    /**
     * Kullanıcıya göre gönderileri getir
     */
    public function getByUser($userId, $limit = null) {
        $sql = "
            SELECT 
                p.*,
                u.username,
                u.display_name,
                u.is_verified,
                u.profile_photo,
                COUNT(DISTINCT l.id) as like_count
            FROM posts p
            JOIN users u ON p.user_id = u.id
            LEFT JOIN likes l ON p.id = l.post_id
            WHERE p.user_id = ?
            GROUP BY p.id
            ORDER BY p.created_at DESC
        ";
        
        if ($limit) {
            $sql .= " LIMIT ?";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([$userId, $limit]);
        } else {
            $stmt = $this->db->prepare($sql);
            $stmt->execute([$userId]);
        }
        
        return $stmt->fetchAll();
    }
    
    /**
     * Tek bir gönderiyi ID'ye göre getir
     */
    public function getPost($postId) {
        $stmt = $this->db->prepare("
            SELECT 
                p.*,
                u.username,
                u.display_name,
                u.is_verified,
                u.profile_photo
            FROM posts p
            JOIN users u ON p.user_id = u.id
            WHERE p.id = ?
        ");
        $stmt->execute([$postId]);
        return $stmt->fetch();
    }
    
    /**
     * Yeni gönderi oluştur
     */
    public function create($userId, $content, $imageUrl = null) {
        $content = trim($content);
        
        if (empty($content) || strlen($content) > MAX_POST_LENGTH) {
            return false;
        }
        
        $stmt = $this->db->prepare("
            INSERT INTO posts (user_id, content, image_url) 
            VALUES (?, ?, ?)
        ");
        
        if ($stmt->execute([$userId, $content, $imageUrl])) {
            return $this->db->lastInsertId();
        }
        
        return false;
    }
    
    /**
     * Gönderi sil (admin veya gönderi sahibi)
     */
    public function delete($postId, $userId, $isAdmin = false) {
        if ($isAdmin) {
            // Admin ise tüm gönderileri silebilir
            $stmt = $this->db->prepare("DELETE FROM posts WHERE id = ?");
            return $stmt->execute([$postId]);
        } else {
            // Normal kullanıcı sadece kendi gönderilerini silebilir
            $stmt = $this->db->prepare("DELETE FROM posts WHERE id = ? AND user_id = ?");
            return $stmt->execute([$postId, $userId]);
        }
    }
    
    /**
     * JSON dosyasından gönderi sil
     */
    public function deleteFromJSON($postId) {
        $jsonFile = __DIR__ . '/../api/data.json';
        
        if (!file_exists($jsonFile)) {
            return false;
        }
        
        $jsonData = json_decode(file_get_contents($jsonFile), true) ?: [];
        
        // ID'ye göre gönderiyi bul ve sil
        $jsonData = array_filter($jsonData, function($post) use ($postId) {
            return $post['id'] != $postId;
        });
        
        // Array'i yeniden indeksle
        $jsonData = array_values($jsonData);
        
        // JSON'a yaz
        $json = json_encode($jsonData, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        return file_put_contents($jsonFile, $json) !== false;
    }
    
    /**
     * Gönderiyi beğen/beğenmekten vazgeç
     */
    public function toggleLike($postId, $userId) {
        // Önce beğeni var mı kontrol et
        $stmt = $this->db->prepare("
            SELECT id FROM likes 
            WHERE post_id = ? AND user_id = ?
        ");
        $stmt->execute([$postId, $userId]);
        
        if ($stmt->fetch()) {
            // Beğeniyi kaldır
            $stmt = $this->db->prepare("
                DELETE FROM likes 
                WHERE post_id = ? AND user_id = ?
            ");
            $stmt->execute([$postId, $userId]);
            return ['action' => 'unliked'];
        } else {
            // Beğeni ekle
            $stmt = $this->db->prepare("
                INSERT INTO likes (post_id, user_id) 
                VALUES (?, ?)
            ");
            $stmt->execute([$postId, $userId]);
            
            // Gönderi sahibine bildirim gönder (kendi gönderisini beğenmediyse)
            $post = $this->getPost($postId);
            if ($post && $post['user_id'] != $userId) {
                require_once __DIR__ . '/Notification.php';
                $notification = new Notification();
                $notification->create(
                    $post['user_id'],
                    Notification::TYPE_LIKE,
                    $userId,
                    $postId
                );
            }
            
            return ['action' => 'liked'];
        }
    }
    
    /**
     * Kullanıcının beğendiği gönderiler
     */
    public function getUserLikes($userId) {
        $stmt = $this->db->prepare("
            SELECT post_id FROM likes WHERE user_id = ?
        ");
        $stmt->execute([$userId]);
        return array_column($stmt->fetchAll(), 'post_id');
    }
    
    /**
     * İstatistikler
     */
    public function getStats() {
        $stmt = $this->db->query("
            SELECT 
                COUNT(*) as total_posts,
                COUNT(DISTINCT user_id) as total_users
            FROM posts
        ");
        
        return $stmt->fetch();
    }
}
