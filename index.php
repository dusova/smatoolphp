<?php
/**
 * SMATool Social - Ana Sayfa (İyileştirilmiş Versiyon)
 * 
 * İyileştirmeler:
 * - Dosya yapısı organize edildi
 * - SQLite veritabanı entegrasyonu
 * - CSRF koruması eklendi
 * - XSS koruması güçlendirildi
 * - Rate limiting eklendi
 * - Class-based yapı
 * - Responsive tasarım iyileştirildi
 * - AJAX desteği
 */

// Gerekli dosyaları dahil et
require_once __DIR__ . '/config/config.php';
require_once INCLUDES_PATH . '/Database.php';
require_once INCLUDES_PATH . '/Security.php';
require_once INCLUDES_PATH . '/User.php';
require_once INCLUDES_PATH . '/Post.php';
require_once INCLUDES_PATH . '/Hashtag.php';
require_once INCLUDES_PATH . '/Friendship.php';
require_once INCLUDES_PATH . '/Notification.php';
require_once INCLUDES_PATH . '/helpers.php';

session_start();

// Giriş kontrolü
requireLogin();

$currentUser = $_SESSION['user'];

// Session'da admin/verified/profile_photo bilgisi yoksa veritabanından güncelle
if (!isset($currentUser['is_admin']) || !isset($currentUser['is_verified']) || !isset($currentUser['profile_photo'])) {
    $db = Database::getInstance()->getPDO();
    $stmt = $db->prepare("SELECT is_admin, is_verified, profile_photo FROM users WHERE id = ?");
    $stmt->execute([$currentUser['id']]);
    $userInfo = $stmt->fetch();
    
    if ($userInfo) {
        $currentUser['is_admin'] = $userInfo['is_admin'] ?? 0;
        $currentUser['is_verified'] = $userInfo['is_verified'] ?? 0;
        $currentUser['profile_photo'] = $userInfo['profile_photo'] ?? null;
        $_SESSION['user'] = $currentUser;
    }
}

// Çıkış işlemi
if (isset($_GET['logout'])) {
    session_destroy();
    Security::redirect('login.php');
}

// Sayfa belirleme
$allowedPages = ['home', 'explore', 'notifications', 'profile', 'search'];
$page = isset($_GET['page']) && in_array($_GET['page'], $allowedPages) ? $_GET['page'] : 'home';

// Dark mode kontrolü (Cookie'den)
$darkMode = isset($_COOKIE['darkMode']) && $_COOKIE['darkMode'] === 'true';

// Model'leri başlat
$postModel = new Post();
$userModel = new User();
$hashtagModel = new Hashtag();
$friendshipModel = new Friendship();
$notificationModel = new Notification();

// Bildirim sayısını al
$unreadNotifications = $notificationModel->getUnreadCount($currentUser['id']);

// Gönderi silme işlemi (admin veya gönderi sahibi)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_post'])) {
    if (!isset($_POST[CSRF_TOKEN_NAME]) || !Security::validateCSRFToken($_POST[CSRF_TOKEN_NAME])) {
        die('CSRF token hatası');
    }
    
    $postId = (int)$_POST['post_id'];
    $isAdmin = isset($currentUser['is_admin']) && $currentUser['is_admin'] == 1;
    
    // SQLite'dan sil
    if ($postModel->delete($postId, $currentUser['id'], $isAdmin)) {
        // JSON'dan da sil
        $postModel->deleteFromJSON($postId);
        Security::redirect('index.php?page=' . ($page ?? 'home'));
    }
}

// Yeni gönderi ekleme (CSRF korumalı + resim)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_post'])) {
    require_once INCLUDES_PATH . '/FileUpload.php';
    
    // CSRF doğrulama
    if (!isset($_POST[CSRF_TOKEN_NAME]) || !Security::validateCSRFToken($_POST[CSRF_TOKEN_NAME])) {
        die('CSRF token hatası');
    }
    
    // Rate limiting
    if (!Security::checkRateLimit('create_post', 10, 60)) {
        die('Çok fazla gönderi oluşturdunuz. Lütfen bekleyin.');
    }
    
    $metin = Security::sanitize($_POST['metin']);
    $imageUrl = null;
    
    // Resim yüklendiyse işle
    if (isset($_FILES['post_image']) && $_FILES['post_image']['error'] === UPLOAD_ERR_OK) {
        $uploadResult = FileUpload::uploadImage($_FILES['post_image'], 'posts', 1200, 1200);
        if ($uploadResult['success']) {
            $imageUrl = $uploadResult['path'];
        }
    }
    
    if (!empty($metin) && strlen($metin) <= MAX_POST_LENGTH) {
        // SQLite'a kaydet (resim URL'si ile)
        $lastPostId = $postModel->create($currentUser['id'], $metin, $imageUrl);
        
        if ($lastPostId) {
            // Hashtag'leri kaydet
            $hashtagModel->savePostHashtags($lastPostId, $metin);
            
            // JSON dosyasına da kaydet (SQLite ID'sini kullan)
            $jsonFile = __DIR__ . '/api/data.json';
            $jsonData = [];
            
            if (file_exists($jsonFile)) {
                $content = file_get_contents($jsonFile);
                $jsonData = json_decode($content, true) ?: [];
            }
            
            // Yeni gönderi
            $newPost = [
                'kullanici' => $currentUser['username'],
                'displayName' => $currentUser['displayName'],
                'metin' => $metin,
                'tarih' => date('c'),
                'id' => (string)$lastPostId,
                'image_url' => $imageUrl
            ];
            
            // Array'e ekle ve kaydet
            $jsonData[] = $newPost;
            $json = json_encode($jsonData, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
            file_put_contents($jsonFile, $json);
            
            Security::redirect('index.php?page=home');
        }
    }
}

// Veri migration (ilk çalıştırmada JSON'dan SQLite'a)
$jsonFile = __DIR__ . '/data.json';
if (file_exists($jsonFile) && filesize($jsonFile) > 0) {
    Database::getInstance()->migrateFromJSON($jsonFile);
    // Backup oluştur ve orijinal dosyayı temizle
    rename($jsonFile, __DIR__ . '/data.json.backup');
}

// Gönderileri getir
$posts = [];
$userPosts = [];
$hashtagPosts = [];
$selectedHashtag = null;

// Hashtag sayfası kontrolü
if (isset($_GET['tag'])) {
    $page = 'hashtag';
    $selectedHashtag = $_GET['tag'];
    $hashtagPosts = $hashtagModel->getPostsByHashtag($selectedHashtag, 50);
    $hashtagStats = $hashtagModel->getHashtagStats($selectedHashtag);
}

if ($page === 'home' || $page === 'profile') {
    $posts = $postModel->getAll(POSTS_PER_PAGE);
    $userPosts = $postModel->getByUser($currentUser['id']);
}

if ($page === 'explore') {
    $posts = $postModel->getAll(10);
}

if ($page === 'notifications') {
    $posts = $postModel->getAll(5);
}

// Kullanıcının beğendiği gönderiler
$userLikes = $postModel->getUserLikes($currentUser['id']);

// İstatistikler
$stats = $postModel->getStats();

// Trend hashtag'leri getir (max 5 tane)
$trendingHashtags = $hashtagModel->getTrending(5, 7);

// CSRF token oluştur
$csrfToken = Security::generateCSRFToken();
?>
<!DOCTYPE html>
<html lang="tr" data-theme="<?php echo $darkMode ? 'dark' : 'light'; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="SMATool Social - Sosyal medya analiz aracı için interaktif platform">
    <meta name="theme-color" content="<?php echo $darkMode ? '#15202b' : '#ffffff'; ?>">
    <meta name="user-id" content="<?php echo $currentUser['id']; ?>">
    <title><?php echo getPageTitle($page); ?> - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <div class="layout">
        <!-- Left Sidebar -->
        <div class="sidebar-left">
            <div class="logo">
                <div class="logo-icon">S</div>
                <span>SMATool</span>
            </div>
            <nav class="nav-menu">
                <a href="?page=home" class="nav-item <?php echo $page === 'home' ? 'active' : ''; ?>">
                    <span class="nav-icon">🏠</span>
                    <span>Ana Sayfa</span>
                </a>
                <a href="?page=search" class="nav-item <?php echo $page === 'search' ? 'active' : ''; ?>">
                    <span class="nav-icon">🔍</span>
                    <span>Ara</span>
                </a>
                <a href="?page=notifications" class="nav-item <?php echo $page === 'notifications' ? 'active' : ''; ?>">
                    <span class="nav-icon">🔔</span>
                    <span>Bildirimler</span>
                </a>
                <a href="profile.php?u=<?php echo $currentUser['username']; ?>" class="nav-item">
                    <span class="nav-icon">👤</span>
                    <span>Profil</span>
                </a>
            </nav>
        </div>

        <!-- Main Content -->
        <div class="main-content">
            <div class="header">
                <h1><?php echo Security::escape(getPageTitle($page)); ?></h1>
                <button type="button" class="theme-toggle">
                    <?php echo $darkMode ? '☀️' : '🌙'; ?>
                </button>
            </div>

            <?php if ($page === 'home'): ?>
                <!-- Ana Sayfa İçeriği -->
                <div class="user-bar">
                    <div class="user-info-compact">
                        <div class="user-avatar-small">
                            <img src="<?php echo getAvatarUrl($currentUser['displayName'], $currentUser['profile_photo'] ?? null); ?>" 
                                 alt="<?php echo Security::escape($currentUser['displayName']); ?>">
                        </div>
                        <div class="user-names">
                            <h3><?php echo Security::escape($currentUser['displayName']); ?></h3>
                            <p>@<?php echo Security::escape($currentUser['username']); ?></p>
                        </div>
                    </div>
                    <a href="?logout" class="btn-logout">Çıkış</a>
                </div>

                <div class="compose-box">
                    <form method="POST" id="postForm" enctype="multipart/form-data">
                        <?php echo csrfField(); ?>
                        <div class="compose-inner">
                            <div class="compose-avatar">
                                <img src="<?php echo getAvatarUrl($currentUser['displayName'], $currentUser['profile_photo'] ?? null); ?>" alt="Avatar">
                            </div>
                            <div class="compose-form">
                                <textarea name="metin" id="postText" 
                                          placeholder="Neler oluyor?" 
                                          maxlength="<?php echo MAX_POST_LENGTH; ?>" 
                                          required></textarea>
                                
                                <!-- Resim Önizleme -->
                                <div id="imagePreview" style="display:none; margin-top: 10px;">
                                    <img id="previewImg" src="" alt="Preview" style="max-width: 100%; border-radius: 12px;">
                                    <button type="button" id="removeImage" style="margin-top: 5px;">❌ Resmi Kaldır</button>
                                </div>
                                
                                <div class="compose-actions">
                                    <div class="compose-buttons">
                                        <!-- Fotoğraf Yükleme -->
                                        <input type="file" name="post_image" id="postImage" accept="image/*" style="display:none">
                                        <button type="button" onclick="document.getElementById('postImage').click()" class="btn-icon" title="Fotoğraf ekle">
                                            📷
                                        </button>
                                        
                                        <!-- GIF Buton (gelecek özellik) -->
                                        <button type="button" class="btn-icon" title="GIF ekle (yakında)" disabled style="opacity: 0.5;">
                                            🎞️
                                        </button>
                                        
                                        <!-- Emoji Picker -->
                                        <button type="button" class="btn-icon" id="emojiBtn" title="Emoji ekle">
                                            😊
                                        </button>
                                        
                                        <!-- Poll/Anket (gelecek özellik) -->
                                        <button type="button" class="btn-icon" title="Anket oluştur (yakında)" disabled style="opacity: 0.5;">
                                            📊
                                        </button>
                                        
                                        <!-- Konum (gelecek özellik) -->
                                        <button type="button" class="btn-icon" title="Konum ekle (yakında)" disabled style="opacity: 0.5;">
                                            📍
                                        </button>
                                    </div>
                                    <div class="compose-submit">
                                        <span class="char-counter" id="charCounter">0 / <?php echo MAX_POST_LENGTH; ?></span>
                                        <button type="submit" name="create_post" class="btn-post" id="btnPost" disabled>
                                            Gönder
                                        </button>
                                    </div>
                                </div>
                                
                                <!-- Emoji Picker Modal -->
                                <div id="emojiPicker" style="display:none; position: absolute; background: white; border: 1px solid #ddd; border-radius: 12px; padding: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); z-index: 1000; max-height: 200px; overflow-y: auto;">
                                    <div style="display: grid; grid-template-columns: repeat(8, 1fr); gap: 5px;">
                                        <?php
                                        $emojis = ['😀', '😃', '😄', '😁', '😅', '😂', '🤣', '😊', '😇', '🙂', '🙃', '😉', '😌', '😍', '🥰', '😘', '😗', '😙', '😚', '😋', '😛', '😝', '😜', '🤪', '🤨', '🧐', '🤓', '😎', '🥳', '😏', '😒', '😞', '😔', '😟', '😕', '🙁', '☹️', '😣', '😖', '😫', '😩', '🥺', '😢', '😭', '😤', '😠', '😡', '🤬', '🤯', '😳', '🥵', '🥶', '😱', '😨', '😰', '😥', '😓', '🤗', '🤔', '🤭', '🤫', '🤥', '😶', '😐', '😑', '😬', '🙄', '😯', '😦', '😧', '😮', '😲', '🥱', '😴', '🤤', '😪', '😵', '🤐', '🥴', '🤢', '🤮', '🤧', '😷', '🤒', '🤕', '👍', '👎', '👏', '🙌', '🤝', '🙏', '❤️', '💕', '💖', '💗', '💙', '💚', '💛', '🧡', '💜', '🖤', '💯', '💫', '⭐', '🌟', '✨', '🔥', '💥', '💢', '💨', '🎉', '🎊', '🎈'];
                                        foreach ($emojis as $emoji) {
                                            echo '<button type="button" class="emoji-item" data-emoji="' . $emoji . '" style="border: none; background: none; font-size: 24px; cursor: pointer; padding: 5px; transition: transform 0.1s;" onmouseover="this.style.transform=\'scale(1.3)\'" onmouseout="this.style.transform=\'scale(1)\'">' . $emoji . '</button>';
                                        }
                                        ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>

                <div class="feed">
                    <?php if (empty($posts)): ?>
                    <div class="empty-state">
                        <p>Hoş geldiniz</p>
                        <span>İlk gönderiyi siz oluşturun</span>
                    </div>
                    <?php else: ?>
                        <?php foreach ($posts as $post): 
                            $isLiked = in_array($post['id'], $userLikes);
                        ?>
                        <div class="post" data-post-id="<?php echo $post['id']; ?>">
                            <div class="post-inner">
                                <div class="post-avatar">
                                    <img src="<?php echo getAvatarUrl($post['display_name'], $post['profile_photo'] ?? null); ?>" alt="Avatar">
                                </div>
                                <div class="post-content-wrapper">
                                    <?php echo renderPostHeader($post, $currentUser); ?>
                                    <div class="post-text"><?php echo Hashtag::linkifyHashtags(Security::escape($post['content'])); ?></div>
                                    
                                    <?php if (!empty($post['image_url'])): ?>
                                    <div class="post-image-wrapper">
                                        <img src="<?php echo Security::escape($post['image_url']); ?>" 
                                             alt="Post image" 
                                             class="post-image">
                                    </div>
                                    <?php endif; ?>
                                    
                                    <div class="post-actions">
                                        <div class="action-btn like-btn <?php echo $isLiked ? 'liked' : ''; ?>" 
                                             data-id="<?php echo $post['id']; ?>">
                                            <span class="icon">❤️</span>
                                            <span class="count"><?php echo $post['like_count']; ?></span>
                                        </div>
                                        <div class="action-btn comment-btn" 
                                             data-id="<?php echo $post['id']; ?>"
                                             onclick="window.smaTool.toggleComments(<?php echo $post['id']; ?>)">
                                            <span class="icon">💬</span>
                                            <span class="count comment-count-<?php echo $post['id']; ?>">0</span>
                                        </div>
                                    </div>
                                    
                                    <!-- Yorum Bölümü -->
                                    <div class="comments-section" id="comments-<?php echo $post['id']; ?>" style="display: none;">
                                        <div class="comments-list" id="comments-list-<?php echo $post['id']; ?>">
                                            <p class="loading-comments">Yorumlar yükleniyor...</p>
                                        </div>
                                        <div class="comment-input-wrapper">
                                            <textarea 
                                                class="comment-input" 
                                                id="comment-input-<?php echo $post['id']; ?>"
                                                placeholder="Yorum yaz... (@kullaniciadi ile mention yapabilirsin)"
                                                maxlength="500"
                                                rows="1"></textarea>
                                            <button 
                                                class="btn-comment-send" 
                                                onclick="window.smaTool.sendComment(<?php echo $post['id']; ?>)">
                                                Gönder
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>

            <?php elseif ($page === 'explore'): ?>
                <!-- Keşfet Sayfası -->
                <div class="page-title">
                    <h2>Keşfet</h2>
                    <p>En popüler gönderileri keşfedin</p>
                </div>
                <div class="feed">
                    <?php foreach ($posts as $post): 
                        $isLiked = in_array($post['id'], $userLikes);
                    ?>
                    <div class="post">
                        <div class="post-inner">
                            <div class="post-avatar">
                                <img src="<?php echo getAvatarUrl($post['display_name'], $post['profile_photo'] ?? null); ?>" alt="Avatar">
                            </div>
                            <div class="post-content-wrapper">
                                <div class="post-header">
                                    <span class="post-name"><?php echo Security::escape($post['display_name']); ?></span>
                                    <span class="post-username">@<?php echo Security::escape($post['username']); ?></span>
                                    <span class="post-time">· <?php echo timeAgo($post['created_at']); ?></span>
                                </div>
                                <div class="post-text"><?php echo Hashtag::linkifyHashtags(Security::escape($post['content'])); ?></div>
                                <div class="post-actions">
                                    <div class="action-btn like-btn <?php echo $isLiked ? 'liked' : ''; ?>" 
                                         data-id="<?php echo $post['id']; ?>">
                                        <span class="icon">❤️</span>
                                        <span class="count"><?php echo $post['like_count']; ?></span>
                                    </div>
                                    <div class="action-btn comment-btn" 
                                         data-id="<?php echo $post['id']; ?>"
                                         onclick="window.smaTool.toggleComments(<?php echo $post['id']; ?>)">
                                        <span class="icon">💬</span>
                                        <span class="count comment-count-<?php echo $post['id']; ?>">0</span>
                                    </div>
                                </div>
                                
                                <!-- Yorum Bölümü -->
                                <div class="comments-section" id="comments-<?php echo $post['id']; ?>" style="display: none;">
                                    <div class="comments-list" id="comments-list-<?php echo $post['id']; ?>">
                                        <p class="loading-comments">Yorumlar yükleniyor...</p>
                                    </div>
                                    <div class="comment-input-wrapper">
                                        <textarea 
                                            class="comment-input" 
                                            id="comment-input-<?php echo $post['id']; ?>"
                                            placeholder="Yorum yaz... (@kullaniciadi ile mention yapabilirsin)"
                                            maxlength="500"
                                            rows="1"></textarea>
                                        <button 
                                            class="btn-comment-send" 
                                            onclick="window.smaTool.sendComment(<?php echo $post['id']; ?>)">
                                            Gönder
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>

            <?php elseif ($page === 'notifications'): ?>
                <!-- Bildirimler Sayfası -->
                <div class="page-title">
                    <h2>Bildirimler</h2>
                    <p>Son aktiviteler</p>
                </div>
                <div class="feed">
                    <?php foreach ($posts as $post): ?>
                    <div class="post">
                        <div class="post-inner">
                            <div class="post-avatar">
                                <img src="<?php echo getAvatarUrl($post['display_name'], $post['profile_photo'] ?? null); ?>" alt="Avatar">
                            </div>
                            <div class="post-content-wrapper">
                                <div class="post-header">
                                    <span class="post-name"><?php echo Security::escape($post['display_name']); ?></span>
                                    <span class="post-username">yeni bir gönderi paylaştı</span>
                                    <span class="post-time">· <?php echo timeAgo($post['created_at']); ?></span>
                                </div>
                                <div class="post-text"><?php echo Security::escape($post['content']); ?></div>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>

            <?php elseif ($page === 'hashtag'): ?>
                <!-- Hashtag Sayfası -->
                <div class="page-title">
                    <h2>#<?php echo Security::escape($selectedHashtag); ?></h2>
                    <?php if (isset($hashtagStats)): ?>
                    <p><?php echo $hashtagStats['post_count']; ?> gönderi</p>
                    <?php endif; ?>
                </div>
                <div class="feed">
                    <?php if (empty($hashtagPosts)): ?>
                    <div class="empty-state">
                        <p>Bu hashtag ile henüz gönderi yok</p>
                    </div>
                    <?php else: ?>
                        <?php foreach ($hashtagPosts as $post): 
                            $isLiked = in_array($post['id'], $userLikes);
                        ?>
                        <div class="post">
                            <div class="post-inner">
                                <div class="post-avatar">
                                    <img src="<?php echo getAvatarUrl($post['display_name'], $post['profile_photo'] ?? null); ?>" alt="Avatar">
                                </div>
                                <div class="post-content-wrapper">
                                    <div class="post-header">
                                        <span class="post-name"><?php echo Security::escape($post['display_name']); ?></span>
                                        <span class="post-username">@<?php echo Security::escape($post['username']); ?></span>
                                        <span class="post-time">· <?php echo timeAgo($post['created_at']); ?></span>
                                    </div>
                                    <div class="post-text"><?php echo Hashtag::linkifyHashtags(Security::escape($post['content'])); ?></div>
                                    <div class="post-actions">
                                        <div class="action-btn like-btn <?php echo $isLiked ? 'liked' : ''; ?>" 
                                             data-id="<?php echo $post['id']; ?>">
                                            <span class="icon">❤️</span>
                                            <span class="count"><?php echo $post['like_count']; ?></span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>

            <?php elseif ($page === 'hashtag'): ?>
                <!-- Hashtag Sayfası -->
                <div class="page-title">
                    <h2>#<?php echo Security::escape($selectedHashtag); ?></h2>
                    <?php if (isset($hashtagStats)): ?>
                        <p><?php echo $hashtagStats['post_count']; ?> gönderi</p>
                    <?php endif; ?>
                </div>
                
                <div class="feed">
                    <?php if (empty($hashtagPosts)): ?>
                    <div class="empty-state">
                        <p>Bu hashtag ile gönderi yok</p>
                    </div>
                    <?php else: ?>
                        <?php foreach ($hashtagPosts as $post): 
                            $isLiked = in_array($post['id'], $userLikes);
                        ?>
                        <div class="post">
                            <div class="post-inner">
                                <div class="post-avatar">
                                    <img src="<?php echo getAvatarUrl($post['display_name'], $post['profile_photo'] ?? null); ?>" alt="Avatar">
                                </div>
                                <div class="post-content-wrapper">
                                    <?php echo renderPostHeader($post, $currentUser); ?>
                                    <div class="post-text"><?php echo Hashtag::linkifyHashtags(Security::escape($post['content'])); ?></div>
                                    
                                    <?php if (!empty($post['image_url'])): ?>
                                    <div class="post-image-wrapper">
                                        <img src="<?php echo Security::escape($post['image_url']); ?>" 
                                             alt="Post image" 
                                             class="post-image">
                                    </div>
                                    <?php endif; ?>
                                    
                                    <div class="post-actions">
                                        <div class="action-btn like-btn <?php echo $isLiked ? 'liked' : ''; ?>" 
                                             data-id="<?php echo $post['id']; ?>">
                                            <span class="icon">❤️</span>
                                            <span class="count"><?php echo $post['like_count']; ?></span>
                                        </div>
                                        <div class="action-btn comment-btn" 
                                             data-id="<?php echo $post['id']; ?>"
                                             onclick="window.smaTool.toggleComments(<?php echo $post['id']; ?>)">
                                            <span class="icon">💬</span>
                                            <span class="count comment-count-<?php echo $post['id']; ?>">0</span>
                                        </div>
                                    </div>
                                    
                                    <!-- Yorum Bölümü -->
                                    <div class="comments-section" id="comments-<?php echo $post['id']; ?>" style="display: none;">
                                        <div class="comments-list" id="comments-list-<?php echo $post['id']; ?>">
                                            <p class="loading-comments">Yorumlar yükleniyor...</p>
                                        </div>
                                        <div class="comment-input-wrapper">
                                            <textarea 
                                                class="comment-input" 
                                                id="comment-input-<?php echo $post['id']; ?>"
                                                placeholder="Yorum yaz... (@kullaniciadi ile mention yapabilirsin)"
                                                maxlength="500"
                                                rows="1"></textarea>
                                            <button 
                                                class="btn-comment-send" 
                                                onclick="window.smaTool.sendComment(<?php echo $post['id']; ?>)">
                                                Gönder
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            <?php elseif ($page === 'search'): ?>
                <!-- Arama Sayfası -->
                <div class="search-page">
                    <div class="search-box-large">
                        <input type="text" id="searchInput" placeholder="Kullanıcı, gönderi veya hashtag ara..." class="search-input">
                        <div class="search-filters">
                            <button class="filter-btn active" data-type="all">Tümü</button>
                            <button class="filter-btn" data-type="users">Kullanıcılar</button>
                            <button class="filter-btn" data-type="posts">Gönderiler</button>
                            <button class="filter-btn" data-type="hashtags">Hashtag'ler</button>
                        </div>
                    </div>
                    
                    <div id="searchResults">
                        <div class="search-empty">
                            <span style="font-size: 48px;">🔍</span>
                            <p>Arama yapmaya başlayın</p>
                        </div>
                    </div>
                </div>
            <?php elseif ($page === 'notifications'): ?>
                <!-- Bildirimler Sayfası -->
                <div class="notifications-page">
                    <div class="notifications-header">
                        <h2>Bildirimler</h2>
                        <div class="notification-actions">
                            <button class="btn-text" id="markAllAsRead">✓ Tümünü Okundu İşaretle</button>
                            <button class="btn-text btn-danger" id="deleteAllNotifications">🗑️ Tümünü Sil</button>
                        </div>
                    </div>
                    
                    <div class="notification-filters">
                        <button class="filter-btn active" data-filter="all">Tümü</button>
                        <button class="filter-btn" data-filter="unread">Okunmayanlar</button>
                        <button class="filter-btn" data-filter="read">Okunanlar</button>
                    </div>
                    
                    <div id="notificationsList">
                        <div class="loading">Yükleniyor...</div>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <!-- Right Sidebar -->
        <div class="sidebar-right">
            <div class="widget">
                <div class="widget-header">İstatistikler</div>
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-number"><?php echo $stats['total_posts']; ?></div>
                        <div class="stat-label">Gönderi</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-number"><?php echo $stats['total_users']; ?></div>
                        <div class="stat-label">Kullanıcı</div>
                    </div>
                </div>
            </div>

            <div class="widget">
                <div class="widget-header">Trendler</div>
                <div class="widget-content">
                    <?php if (!empty($trendingHashtags)): ?>
                        <?php foreach ($trendingHashtags as $trend): ?>
                        <a href="?tag=<?php echo urlencode($trend['tag']); ?>" class="trend-item">
                            <div class="trend-category">Trend</div>
                            <div class="trend-title">#<?php echo Security::escape($trend['tag']); ?></div>
                            <div class="trend-stats"><?php echo $trend['post_count']; ?> gönderi</div>
                        </a>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="trend-item">
                            <div class="trend-stats">Henüz trend hashtag yok</div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="widget">
                <div class="widget-header">JSON İşlemleri</div>
                <div class="json-actions">
                    <button class="btn-json" onclick="downloadJSON()">📥 İndir</button>
                    <button class="btn-json" onclick="copyURL()">🔗 API</button>
                </div>
            </div>

            <div class="widget">
                <div class="widget-header">Hakkında</div>
                <div class="widget-content">
                    <div style="font-size:13px;color:var(--text-secondary);line-height:1.6;">
                        <div style="display:flex;align-items:center;gap:8px;margin-bottom:8px;color:inherit;">
                            <span style="font-size:18px;">🚀</span>
                            <strong style="color:inherit;"><?php echo APP_NAME; ?></strong>
                            <span style="padding:2px 6px;border-radius:6px;font-size:11px;background:rgba(127,127,127,.15);color:inherit;">
                                v<?php echo APP_VERSION; ?>
                            </span>
                        </div>
                        <p style="margin:0 0 10px 0;">
                            Sosyal medya analiz aracı için geliştirilmiş modern ve etkileşimli bir platform.
                        </p>
                        <div style="display:flex;flex-wrap:wrap;gap:6px;margin-bottom:10px;">
                            <span style="padding:4px 8px;border-radius:999px;background:rgba(127,127,127,.15);">PHP</span>
                            <span style="padding:4px 8px;border-radius:999px;background:rgba(127,127,127,.15);">SQLite</span>
                            <span style="padding:4px 8px;border-radius:999px;background:rgba(127,127,127,.15);">AJAX</span>
                            <span style="padding:4px 8px;border-radius:999px;background:rgba(127,127,127,.15);">CSRF • XSS</span>
                        </div>
                        <div>
                            Geliştirici:
                            <a href="https://github.com/dusova" target="_blank" rel="noopener">Mustafa Arda Düşova</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="assets/js/main.js"></script>
</body>
</html>


