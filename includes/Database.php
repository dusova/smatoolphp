<?php
/**
 * Veritabanı İşlemleri Sınıfı
 */
class Database {
    private static $instance = null;
    private $pdo;
    
    private function __construct() {
        try {
            $this->pdo = new PDO('sqlite:' . DB_PATH);
            $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $this->pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
            $this->createTables();
        } catch (PDOException $e) {
            die('Database connection failed: ' . $e->getMessage());
        }
    }
    
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    public function getPDO() {
        return $this->pdo;
    }
    
    private function createTables() {
        // Users tablosu
        $this->pdo->exec("
            CREATE TABLE IF NOT EXISTS users (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                username TEXT UNIQUE NOT NULL,
                password TEXT NOT NULL,
                display_name TEXT NOT NULL,
                email TEXT,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                last_login DATETIME
            )
        ");
        
        // Posts tablosu
        $this->pdo->exec("
            CREATE TABLE IF NOT EXISTS posts (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                user_id INTEGER NOT NULL,
                content TEXT NOT NULL,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME,
                FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
            )
        ");
        
        // Likes tablosu
        $this->pdo->exec("
            CREATE TABLE IF NOT EXISTS likes (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                post_id INTEGER NOT NULL,
                user_id INTEGER NOT NULL,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                UNIQUE(post_id, user_id),
                FOREIGN KEY (post_id) REFERENCES posts(id) ON DELETE CASCADE,
                FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
            )
        ");
        
        // Index'ler
        $this->pdo->exec("CREATE INDEX IF NOT EXISTS idx_posts_user_id ON posts(user_id)");
        $this->pdo->exec("CREATE INDEX IF NOT EXISTS idx_posts_created_at ON posts(created_at DESC)");
        $this->pdo->exec("CREATE INDEX IF NOT EXISTS idx_likes_post_id ON likes(post_id)");
    }
    
    /**
     * JSON'dan SQLite'a veri taşıma
     */
    public function migrateFromJSON($jsonFile) {
        if (!file_exists($jsonFile)) {
            return false;
        }
        
        $data = json_decode(file_get_contents($jsonFile), true);
        if (!$data) {
            return false;
        }
        
        try {
            $this->pdo->beginTransaction();
            
            $userStmt = $this->pdo->prepare("
                INSERT OR IGNORE INTO users (username, display_name, password) 
                VALUES (?, ?, ?)
            ");
            
            $postStmt = $this->pdo->prepare("
                INSERT INTO posts (user_id, content, created_at) 
                VALUES ((SELECT id FROM users WHERE username = ?), ?, ?)
            ");
            
            foreach ($data as $post) {
                // Kullanıcı ekle
                $userStmt->execute([
                    $post['kullanici'],
                    $post['displayName'],
                    password_hash($post['kullanici'], PASSWORD_DEFAULT) // Geçici şifre
                ]);
                
                // Gönderi ekle
                $postStmt->execute([
                    $post['kullanici'],
                    $post['metin'],
                    $post['tarih']
                ]);
            }
            
            $this->pdo->commit();
            return true;
        } catch (Exception $e) {
            $this->pdo->rollBack();
            return false;
        }
    }
}
