<?php
/**
 * Yardımcı Fonksiyonlar
 */

/**
 * Zaman farkı hesaplama - Gerçek saat formatı
 */
function timeAgo($datetime) {
    // Türkiye saat dilimi
    date_default_timezone_set('Europe/Istanbul');
    
    // SQLite UTC olarak saklıyor, local'e çevir
    $time = strtotime($datetime . ' UTC');
    
    // Türkçe ay isimleri
    $months = [
        'Jan' => 'Oca', 'Feb' => 'Şub', 'Mar' => 'Mar', 'Apr' => 'Nis',
        'May' => 'May', 'Jun' => 'Haz', 'Jul' => 'Tem', 'Aug' => 'Ağu',
        'Sep' => 'Eyl', 'Oct' => 'Eki', 'Nov' => 'Kas', 'Dec' => 'Ara'
    ];
    
    // Bugün içinde ise saat göster
    if (date('Y-m-d', $time) === date('Y-m-d')) {
        return date('H:i', $time); // Örn: 14:30
    }
    
    // Dün ise
    if (date('Y-m-d', $time) === date('Y-m-d', strtotime('-1 day'))) {
        return 'Dün ' . date('H:i', $time);
    }
    
    // Bu yıl içinde ise
    if (date('Y', $time) === date('Y')) {
        $monthEn = date('M', $time);
        $monthTr = $months[$monthEn] ?? $monthEn;
        return date('d', $time) . ' ' . $monthTr;
    }
    
    // Geçmiş yıllar
    $monthEn = date('M', $time);
    $monthTr = $months[$monthEn] ?? $monthEn;
    return date('d', $time) . ' ' . $monthTr . ' ' . date('Y', $time);
}

/**
 * Tarihi Türkçe formatta göster
 * @param string $datetime - Tarih (Y-m-d H:i:s formatında)
 * @param string $format - Format (varsayılan: 'F Y' - "Ekim 2025")
 */
function formatDateTurkish($datetime, $format = 'F Y') {
    $monthsTr = [
        'January' => 'Ocak', 'February' => 'Şubat', 'March' => 'Mart', 
        'April' => 'Nisan', 'May' => 'Mayıs', 'June' => 'Haziran',
        'July' => 'Temmuz', 'August' => 'Ağustos', 'September' => 'Eylül', 
        'October' => 'Ekim', 'November' => 'Kasım', 'December' => 'Aralık'
    ];
    
    $daysTr = [
        'Monday' => 'Pazartesi', 'Tuesday' => 'Salı', 'Wednesday' => 'Çarşamba',
        'Thursday' => 'Perşembe', 'Friday' => 'Cuma', 'Saturday' => 'Cumartesi', 'Sunday' => 'Pazar'
    ];
    
    $dateEn = date($format, strtotime($datetime));
    
    // Ay isimlerini çevir
    foreach ($monthsTr as $en => $tr) {
        $dateEn = str_replace($en, $tr, $dateEn);
    }
    
    // Gün isimlerini çevir
    foreach ($daysTr as $en => $tr) {
        $dateEn = str_replace($en, $tr, $dateEn);
    }
    
    return $dateEn;
}

/**
 * Avatar URL oluştur (profil fotoğrafı veya placeholder)
 * @param string $displayName - Kullanıcının tam adı (baş harfler için)
 * @param string|null $profilePhoto - Profil fotoğrafı yolu
 */
function getAvatarUrl($displayName, $profilePhoto = null) {
    if ($profilePhoto) {
        return $profilePhoto;
    }
    
    // Null/boş kontrol
    if (empty($displayName)) {
        $displayName = 'User';
    }
    
    // İsmin baş harflerini al (örn: "Arda Düşova" -> "AD")
    $words = explode(' ', trim($displayName));
    $initials = '';
    
    if (count($words) >= 2) {
        // İki kelime varsa her ikisinin ilk harfi
        $initials = mb_substr($words[0], 0, 1) . mb_substr($words[1], 0, 1);
    } else {
        // Tek kelime varsa ilk iki harf
        $initials = mb_substr($displayName, 0, min(2, mb_strlen($displayName)));
    }
    
    $initials = mb_strtoupper($initials);
    
    // Boş initials kontrolü
    if (empty($initials)) {
        $initials = 'U';
    }
    
    // UI Avatars API kullan (harici servis)
    // https://ui-avatars.com/
    $params = http_build_query([
        'name' => $initials,
        'background' => 'random',
        'color' => 'fff',
        'size' => 200,
        'bold' => 'true',
        'rounded' => 'true'
    ]);
    
    return 'https://ui-avatars.com/api/?' . $params;
}

/**
 * JSON response gönder
 */
function jsonResponse($data, $statusCode = 200) {
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

/**
 * Hata response gönder
 */
function errorResponse($message, $statusCode = 400) {
    jsonResponse(['success' => false, 'error' => $message], $statusCode);
}

/**
 * Başarı response gönder
 */
function successResponse($data = [], $message = 'Success') {
    jsonResponse(['success' => true, 'message' => $message, 'data' => $data]);
}

/**
 * Sayfa başlığını al
 */
function getPageTitle($page) {
    $titles = [
        'home' => 'Ana Sayfa',
        'explore' => 'Keşfet',
        'notifications' => 'Bildirimler',
        'profile' => 'Profil'
    ];
    
    return $titles[$page] ?? 'Ana Sayfa';
}

/**
 * CSRF token input field
 */
function csrfField() {
    $token = Security::generateCSRFToken();
    return '<input type="hidden" name="' . CSRF_TOKEN_NAME . '" value="' . $token . '">';
}

/**
 * Kullanıcı giriş kontrolü
 */
function requireLogin() {
    if (!isset($_SESSION['user'])) {
        Security::redirect('login.php');
    }
}

/**
 * Metin kısalt
 */
function truncate($text, $length = 100) {
    if (mb_strlen($text) <= $length) {
        return $text;
    }
    return mb_substr($text, 0, $length) . '...';
}

/**
 * Post header HTML oluştur (verified badge ve delete button ile)
 */
function renderPostHeader($post, $currentUser) {
    $html = '<div class="post-header">';
    
    // İsim (tıklanabilir)
    $html .= '<a href="profile.php?u=' . Security::escape($post['username']) . '" class="post-name">';
    $html .= Security::escape($post['display_name']);
    
    // Verified badge
    if (isset($post['is_verified']) && $post['is_verified']) {
        $html .= '<span class="verified-badge" title="Doğrulanmış hesap">✓</span>';
    }
    $html .= '</a>';
    
    // Kullanıcı adı (tıklanabilir)
    $html .= '<a href="profile.php?u=' . Security::escape($post['username']) . '" class="post-username">@' . Security::escape($post['username']) . '</a>';
    $html .= '<span class="post-time">· ' . timeAgo($post['created_at']) . '</span>';
    
    // Delete button (admin veya gönderi sahibi için)
    $isAdmin = isset($currentUser['is_admin']) && $currentUser['is_admin'] == 1;
    $isOwner = isset($post['user_id']) && isset($currentUser['id']) && $post['user_id'] == $currentUser['id'];
    
    if ($isAdmin || $isOwner) {
        $html .= '<form method="POST" style="display: inline; margin-left: auto;" onsubmit="return confirm(\'Bu gönderiyi silmek istediğinize emin misiniz?\')">';
        $html .= csrfField();
        $html .= '<input type="hidden" name="post_id" value="' . $post['id'] . '">';
        $html .= '<button type="submit" name="delete_post" class="delete-btn" title="Sil">🗑️</button>';
        $html .= '</form>';
    }
    
    $html .= '</div>';
    return $html;
}
