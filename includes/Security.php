<?php
/**
 * Güvenlik İşlemleri Sınıfı
 */
class Security {
    /**
     * CSRF token oluştur
     */
    public static function generateCSRFToken() {
        if (!isset($_SESSION[CSRF_TOKEN_NAME]) || 
            !isset($_SESSION[CSRF_TOKEN_NAME . '_time']) ||
            (time() - $_SESSION[CSRF_TOKEN_NAME . '_time']) > CSRF_TOKEN_EXPIRE) {
            
            $_SESSION[CSRF_TOKEN_NAME] = bin2hex(random_bytes(32));
            $_SESSION[CSRF_TOKEN_NAME . '_time'] = time();
        }
        return $_SESSION[CSRF_TOKEN_NAME];
    }
    
    /**
     * CSRF token doğrula
     */
    public static function validateCSRFToken($token) {
        if (!isset($_SESSION[CSRF_TOKEN_NAME])) {
            return false;
        }
        
        if ((time() - $_SESSION[CSRF_TOKEN_NAME . '_time']) > CSRF_TOKEN_EXPIRE) {
            return false;
        }
        
        return hash_equals($_SESSION[CSRF_TOKEN_NAME], $token);
    }
    
    /**
     * XSS koruması - HTML escape
     */
    public static function escape($value) {
        if (is_array($value)) {
            return array_map([self::class, 'escape'], $value);
        }
        return htmlspecialchars($value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }
    
    /**
     * Input temizleme
     */
    public static function sanitize($value) {
        if (is_array($value)) {
            return array_map([self::class, 'sanitize'], $value);
        }
        return trim(strip_tags($value));
    }
    
    /**
     * Güvenli redirect
     */
    public static function redirect($url) {
        if (!headers_sent()) {
            header('Location: ' . $url);
            exit();
        }
        echo '<script>window.location.href="' . self::escape($url) . '";</script>';
        exit();
    }
    
    /**
     * Rate limiting kontrolü
     */
    public static function checkRateLimit($action, $limit = 10, $period = 60) {
        $key = 'rate_limit_' . $action . '_' . ($_SESSION['user']['id'] ?? session_id());
        
        if (!isset($_SESSION[$key])) {
            $_SESSION[$key] = ['count' => 0, 'start' => time()];
        }
        
        if (time() - $_SESSION[$key]['start'] > $period) {
            $_SESSION[$key] = ['count' => 1, 'start' => time()];
            return true;
        }
        
        if ($_SESSION[$key]['count'] >= $limit) {
            return false;
        }
        
        $_SESSION[$key]['count']++;
        return true;
    }
}
