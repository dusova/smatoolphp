<?php
/**
 * User Model Sınıfı
 */
class User {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance()->getPDO();
    }
    
    /**
     * Kullanıcı girişi
     */
    public function login($username, $password) {
        $stmt = $this->db->prepare("
            SELECT * FROM users WHERE username = ?
        ");
        $stmt->execute([$username]);
        $user = $stmt->fetch();
        
        if ($user && password_verify($password, $user['password'])) {
            // Son giriş zamanını güncelle
            $updateStmt = $this->db->prepare("
                UPDATE users SET last_login = CURRENT_TIMESTAMP WHERE id = ?
            ");
            $updateStmt->execute([$user['id']]);
            
            return [
                'id' => $user['id'],
                'username' => $user['username'],
                'displayName' => $user['display_name'],
                'email' => $user['email'],
                'is_admin' => $user['is_admin'] ?? 0,
                'is_verified' => $user['is_verified'] ?? 0
            ];
        }
        
        return false;
    }
    
    /**
     * Yeni kullanıcı kaydı
     */
    public function register($username, $password, $displayName, $email = null) {
        $username = Security::sanitize($username);
        $displayName = Security::sanitize($displayName);
        
        // Kullanıcı adı validasyonu: 4-20 karakter, sadece harf, rakam ve alt çizgi
        if (strlen($username) < 4 || strlen($username) > 20) {
            return ['success' => false, 'error' => 'Kullanıcı adı 4-20 karakter olmalıdır'];
        }
        
        if (!preg_match('/^[a-zA-Z0-9_]+$/', $username)) {
            return ['success' => false, 'error' => 'Kullanıcı adı sadece harf, rakam ve alt çizgi içerebilir'];
        }
        
        if (strlen($password) < 6) {
            return ['success' => false, 'error' => 'Şifre en az 6 karakter olmalıdır'];
        }
        
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
        
        try {
            $stmt = $this->db->prepare("
                INSERT INTO users (username, password, display_name, email) 
                VALUES (?, ?, ?, ?)
            ");
            
            $stmt->execute([$username, $hashedPassword, $displayName, $email]);
            return ['success' => true, 'id' => $this->db->lastInsertId()];
        } catch (PDOException $e) {
            return ['success' => false, 'error' => 'Bu kullanıcı adı zaten kullanılıyor'];
        }
    }
    
    /**
     * Kullanıcı bilgilerini getir
     */
    public function getById($userId) {
        $stmt = $this->db->prepare("
            SELECT id, username, display_name, email, bio, profile_photo, 
                   cover_photo, location, website, created_at, is_admin, is_verified
            FROM users WHERE id = ?
        ");
        $stmt->execute([$userId]);
        return $stmt->fetch();
    }
    
    /**
     * Kullanıcı adına göre getir
     */
    public function getByUsername($username) {
        $stmt = $this->db->prepare("
            SELECT id, username, display_name, email, bio, profile_photo,
                   cover_photo, location, website, created_at, is_admin, is_verified
            FROM users WHERE username = ?
        ");
        $stmt->execute([$username]);
        return $stmt->fetch();
    }
    
    /**
     * Tüm kullanıcıları getir
     */
    public function getAll($limit = 100) {
        $stmt = $this->db->prepare("
            SELECT id, username, display_name, email, bio, profile_photo,
                   cover_photo, location, website, created_at, is_admin, is_verified
            FROM users
            ORDER BY created_at DESC
            LIMIT ?
        ");
        $stmt->execute([$limit]);
        return $stmt->fetchAll();
    }
    
    /**
     * Profil bilgilerini güncelle
     */
    public function updateProfile($userId, $data) {
        $allowed = ['display_name', 'bio', 'location', 'website'];
        $updates = [];
        $values = [];
        
        foreach ($allowed as $field) {
            if (isset($data[$field])) {
                $updates[] = "$field = ?";
                $values[] = Security::sanitize($data[$field]);
            }
        }
        
        if (empty($updates)) {
            return false;
        }
        
        $values[] = $userId;
        $sql = "UPDATE users SET " . implode(', ', $updates) . " WHERE id = ?";
        
        $stmt = $this->db->prepare($sql);
        return $stmt->execute($values);
    }
    
    /**
     * Profil fotoğrafını güncelle
     */
    public function updateProfilePhoto($userId, $photoPath) {
        $stmt = $this->db->prepare("UPDATE users SET profile_photo = ? WHERE id = ?");
        return $stmt->execute([$photoPath, $userId]);
    }
    
    /**
     * Kapak fotoğrafını güncelle
     */
    public function updateCoverPhoto($userId, $photoPath) {
        $stmt = $this->db->prepare("UPDATE users SET cover_photo = ? WHERE id = ?");
        return $stmt->execute([$photoPath, $userId]);
    }
    
    /**
     * Kullanıcının gönderi, takipçi sayılarını getir
     */
    public function getStats($userId) {
        $stats = [
            'posts' => 0,
            'friends' => 0,
            'likes' => 0
        ];
        
        // Gönderi sayısı
        $stmt = $this->db->prepare("SELECT COUNT(*) as count FROM posts WHERE user_id = ?");
        $stmt->execute([$userId]);
        $stats['posts'] = $stmt->fetch()['count'];
        
        // Beğeni sayısı
        $stmt = $this->db->prepare("
            SELECT COUNT(*) as count FROM likes l
            JOIN posts p ON l.post_id = p.id
            WHERE p.user_id = ?
        ");
        $stmt->execute([$userId]);
        $stats['likes'] = $stmt->fetch()['count'];
        
        return $stats;
    }
}
