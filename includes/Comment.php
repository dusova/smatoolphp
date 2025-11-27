<?php
/**
 * Comment Model - Yorum İşlemleri
 */

class Comment {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance()->getPDO();
    }
    
    /**
     * Yeni yorum ekle
     */
    public function create($postId, $userId, $content, $parentCommentId = null) {
        $content = trim($content);
        
        if (empty($content) || strlen($content) > 500) {
            return ['success' => false, 'message' => 'Yorum 1-500 karakter arası olmalıdır'];
        }
        
        // Post var mı kontrol et
        $stmt = $this->db->prepare("SELECT user_id FROM posts WHERE id = ?");
        $stmt->execute([$postId]);
        $post = $stmt->fetch();
        
        if (!$post) {
            return ['success' => false, 'message' => 'Gönderi bulunamadı'];
        }
        
        // Parent comment kontrolü
        if ($parentCommentId) {
            $stmt = $this->db->prepare("SELECT id, user_id FROM comments WHERE id = ? AND post_id = ?");
            $stmt->execute([$parentCommentId, $postId]);
            $parentComment = $stmt->fetch();
            
            if (!$parentComment) {
                return ['success' => false, 'message' => 'Üst yorum bulunamadı'];
            }
        }
        
        // Yorumu ekle
        $stmt = $this->db->prepare("
            INSERT INTO comments (post_id, user_id, parent_comment_id, content) 
            VALUES (?, ?, ?, ?)
        ");
        $stmt->execute([$postId, $userId, $parentCommentId, $content]);
        $commentId = $this->db->lastInsertId();
        
        // Bildirimleri oluştur
        require_once __DIR__ . '/Notification.php';
        $notification = new Notification();
        
        // 1. Post sahibine yorum bildirimi (kendi postuna yorum yapmadıysa)
        if ($post['user_id'] != $userId) {
            $notification->create(
                $post['user_id'],
                Notification::TYPE_COMMENT,
                $userId,
                $postId
            );
        }
        
        // 2. Eğer cevap ise, üst yorumun sahibine bildirim (kendine cevap vermedi ise)
        if ($parentCommentId && $parentComment['user_id'] != $userId) {
            $notification->create(
                $parentComment['user_id'],
                Notification::TYPE_COMMENT,
                $userId,
                $postId
            );
        }
        
        // 3. Mention edilenler için bildirim (@username)
        $this->processMentions($content, $userId, $postId);
        
        return [
            'success' => true,
            'message' => 'Yorum eklendi',
            'data' => ['comment_id' => $commentId]
        ];
    }
    
    /**
     * Mention işleme (@username)
     */
    private function processMentions($content, $fromUserId, $postId) {
        // @username pattern'i bul
        preg_match_all('/@([a-zA-Z0-9_]+)/', $content, $matches);
        
        if (empty($matches[1])) {
            return;
        }
        
        require_once __DIR__ . '/Notification.php';
        require_once __DIR__ . '/User.php';
        $notification = new Notification();
        $user = new User();
        
        foreach ($matches[1] as $username) {
            $mentionedUser = $user->getByUsername($username);
            
            // Kullanıcı var mı ve kendisine mention atmadı mı?
            if ($mentionedUser && $mentionedUser['id'] != $fromUserId) {
                $notification->create(
                    $mentionedUser['id'],
                    Notification::TYPE_MENTION,
                    $fromUserId,
                    $postId
                );
            }
        }
    }
    
    /**
     * Post'un yorumlarını getir
     */
    public function getByPost($postId, $limit = 100) {
        $stmt = $this->db->prepare("
            SELECT 
                c.*,
                u.username,
                u.display_name,
                u.is_verified,
                u.profile_photo,
                (SELECT COUNT(*) FROM comments WHERE parent_comment_id = c.id) as reply_count
            FROM comments c
            JOIN users u ON c.user_id = u.id
            WHERE c.post_id = ?
            ORDER BY c.created_at ASC
            LIMIT ?
        ");
        $stmt->execute([$postId, $limit]);
        return $stmt->fetchAll();
    }
    
    /**
     * Belirli bir yorumun cevaplarını getir
     */
    public function getReplies($commentId, $limit = 50) {
        $stmt = $this->db->prepare("
            SELECT 
                c.*,
                u.username,
                u.display_name,
                u.is_verified,
                u.profile_photo
            FROM comments c
            JOIN users u ON c.user_id = u.id
            WHERE c.parent_comment_id = ?
            ORDER BY c.created_at ASC
            LIMIT ?
        ");
        $stmt->execute([$commentId, $limit]);
        return $stmt->fetchAll();
    }
    
    /**
     * Yorum sil
     */
    public function delete($commentId, $userId) {
        // Yorum sahibi mi kontrol et
        $stmt = $this->db->prepare("SELECT user_id FROM comments WHERE id = ?");
        $stmt->execute([$commentId]);
        $comment = $stmt->fetch();
        
        if (!$comment) {
            return ['success' => false, 'message' => 'Yorum bulunamadı'];
        }
        
        if ($comment['user_id'] != $userId) {
            return ['success' => false, 'message' => 'Bu yorumu silme yetkiniz yok'];
        }
        
        // Yorumu sil (cascade ile cevaplar da silinir)
        $stmt = $this->db->prepare("DELETE FROM comments WHERE id = ?");
        $stmt->execute([$commentId]);
        
        return ['success' => true, 'message' => 'Yorum silindi'];
    }
    
    /**
     * Post'un yorum sayısını getir
     */
    public function getCount($postId) {
        $stmt = $this->db->prepare("SELECT COUNT(*) as count FROM comments WHERE post_id = ?");
        $stmt->execute([$postId]);
        return $stmt->fetchColumn();
    }
    
    /**
     * Kullanıcının yorum sayısını getir
     */
    public function getUserCommentCount($userId) {
        $stmt = $this->db->prepare("SELECT COUNT(*) as count FROM comments WHERE user_id = ?");
        $stmt->execute([$userId]);
        return $stmt->fetchColumn();
    }
}
