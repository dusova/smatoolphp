<?php
/**
 * Hashtag Model Sınıfı
 */
class Hashtag {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance()->getPDO();
    }
    
    /**
     * Metinden hashtag'leri çıkar
     */
    public static function extractHashtags($text) {
        // # işaretini bul ve sonrasındaki kelimeyi al
        // Sadece boşluk veya satır başında olan # işaretlerini kabul et
        preg_match_all('/(?:^|\s)#([a-zA-Z0-9çğıöşüÇĞİÖŞÜ]+)/u', $text, $matches);
        return array_unique($matches[1]);
    }
    
    /**
     * Gönderi için hashtag'leri kaydet
     */
    public function savePostHashtags($postId, $content) {
        $hashtags = self::extractHashtags($content);
        
        if (empty($hashtags)) {
            return; // Hashtag yoksa işlem yapma
        }
        
        foreach ($hashtags as $tag) {
            $tag = mb_strtolower($tag);
            
            // Önce hashtag var mı kontrol et
            $stmt = $this->db->prepare("SELECT id FROM hashtags WHERE LOWER(tag) = ?");
            $stmt->execute([$tag]);
            $hashtagId = $stmt->fetchColumn();
            
            if ($hashtagId) {
                // Varsa count'u artır
                $stmt = $this->db->prepare("
                    UPDATE hashtags 
                    SET count = count + 1, last_used_at = CURRENT_TIMESTAMP 
                    WHERE id = ?
                ");
                $stmt->execute([$hashtagId]);
            } else {
                // Yoksa yeni ekle
                $stmt = $this->db->prepare("
                    INSERT INTO hashtags (tag, count, last_used_at) 
                    VALUES (?, 1, CURRENT_TIMESTAMP)
                ");
                $stmt->execute([$tag]);
                $hashtagId = $this->db->lastInsertId();
            }
            
            // Post-Hashtag ilişkisini kaydet
            $stmt = $this->db->prepare("
                INSERT OR IGNORE INTO post_hashtags (post_id, hashtag_id) 
                VALUES (?, ?)
            ");
            $stmt->execute([$postId, $hashtagId]);
        }
    }
    
    /**
     * Trend olan hashtag'leri getir
     */
    public function getTrending($limit = 10, $days = 7) {
        $stmt = $this->db->prepare("
            SELECT 
                h.tag,
                COUNT(DISTINCT ph.post_id) as post_count,
                h.last_used_at
            FROM hashtags h
            INNER JOIN post_hashtags ph ON h.id = ph.hashtag_id
            INNER JOIN posts p ON ph.post_id = p.id
            WHERE p.created_at >= datetime('now', '-' || ? || ' days')
            GROUP BY h.id
            ORDER BY post_count DESC, h.last_used_at DESC
            LIMIT ?
        ");
        
        $stmt->execute([$days, $limit]);
        return $stmt->fetchAll();
    }
    
    /**
     * Hashtag'e göre gönderileri getir
     */
    public function getPostsByHashtag($tag, $limit = 50) {
        $tag = mb_strtolower($tag);
        
        $stmt = $this->db->prepare("
            SELECT 
                p.*,
                u.username,
                u.display_name,
                u.is_verified,
                u.profile_photo,
                COUNT(DISTINCT l.id) as like_count
            FROM posts p
            JOIN users u ON p.user_id = u.id
            INNER JOIN post_hashtags ph ON p.id = ph.post_id
            INNER JOIN hashtags h ON ph.hashtag_id = h.id
            LEFT JOIN likes l ON p.id = l.post_id
            WHERE h.tag = ?
            GROUP BY p.id
            ORDER BY p.created_at DESC
            LIMIT ?
        ");
        
        $stmt->execute([$tag, $limit]);
        return $stmt->fetchAll();
    }
    
    /**
     * Hashtag istatistiklerini getir
     */
    public function getHashtagStats($tag) {
        $tag = mb_strtolower($tag);
        
        $stmt = $this->db->prepare("
            SELECT 
                h.tag,
                h.count as total_uses,
                COUNT(DISTINCT ph.post_id) as post_count,
                h.created_at,
                h.last_used_at
            FROM hashtags h
            LEFT JOIN post_hashtags ph ON h.id = ph.hashtag_id
            WHERE h.tag = ?
            GROUP BY h.id
        ");
        
        $stmt->execute([$tag]);
        return $stmt->fetch();
    }
    
    /**
     * Metindeki hashtag'leri linklendir
     */
    public static function linkifyHashtags($text) {
        // Sadece boşluk veya satır başındaki # işaretlerini linkle
        return preg_replace(
            '/(?:^|\s)\K#([a-zA-Z0-9çğıöşüÇĞİÖŞÜ]+)/u',
            '<a href="?page=hashtag&tag=$1" class="hashtag">#$1</a>',
            $text
        );
    }
}
