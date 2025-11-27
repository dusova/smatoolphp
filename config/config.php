<?php
/**
 * SMATool Social - Yapılandırma Dosyası
 */

// Hata raporlama (production'da kapatın)
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Timezone
date_default_timezone_set('Europe/Istanbul');

// Veritabanı ayarları
define('DB_PATH', __DIR__ . '/../database/smatool.db');

// Güvenlik ayarları
define('CSRF_TOKEN_NAME', 'csrf_token');
define('CSRF_TOKEN_EXPIRE', 3600); // 1 saat

// Session ayarları
ini_set('session.cookie_httponly', 1);
ini_set('session.use_only_cookies', 1);
ini_set('session.cookie_samesite', 'Strict');

if (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') {
    ini_set('session.cookie_secure', 1);
}

// Uygulama ayarları
define('APP_NAME', 'SMATool Social');
define('APP_VERSION', '0.9.1 Beta');
define('MAX_POST_LENGTH', 500);
define('POSTS_PER_PAGE', 20);

// Dosya yolları
define('ROOT_PATH', dirname(__DIR__));
define('INCLUDES_PATH', ROOT_PATH . '/includes');
define('ASSETS_PATH', ROOT_PATH . '/assets');

// URL ayarları
$protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https://' : 'http://';
$host = $_SERVER['HTTP_HOST'];
$scriptName = dirname($_SERVER['SCRIPT_NAME']);
define('BASE_URL', $protocol . $host . $scriptName);

// Avatar servisi
define('AVATAR_SERVICE', 'https://i.pravatar.cc/150');
