<?php
/**
 * SMATool Social - Profil Sayfası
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
require_once INCLUDES_PATH . '/FileUpload.php';
require_once INCLUDES_PATH . '/helpers.php';

session_start();

// Giriş kontrolü
requireLogin();

$currentUser = $_SESSION['user'];

// Model'leri başlat
$userModel = new User();
$postModel = new Post();
$friendshipModel = new Friendship();
$notificationModel = new Notification();

// Profil sahibini belirle
$profileUsername = $_GET['u'] ?? $currentUser['username'];
$profileUser = $userModel->getByUsername($profileUsername);

if (!$profileUser) {
    die('Kullanıcı bulunamadı');
}

$isOwnProfile = $profileUser['id'] == $currentUser['id'];

// Dark mode kontrolü
$darkMode = isset($_COOKIE['darkMode']) && $_COOKIE['darkMode'] === 'true';

// Profil güncelleme
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $isOwnProfile) {
    if (isset($_POST['update_profile'])) {
        if (!isset($_POST[CSRF_TOKEN_NAME]) || !Security::validateCSRFToken($_POST[CSRF_TOKEN_NAME])) {
            die('CSRF token hatası');
        }
        $userModel->updateProfile($currentUser['id'], $_POST);
        Security::redirect('profile.php?u=' . $profileUsername);
    }
    
    // Profil fotoğrafı yükleme
    if (isset($_FILES['profile_photo']) && $_FILES['profile_photo']['error'] === UPLOAD_ERR_OK) {
        $result = FileUpload::uploadImage($_FILES['profile_photo'], 'profiles', 400, 400);
        if ($result['success']) {
            if ($profileUser['profile_photo']) {
                FileUpload::deleteFile($profileUser['profile_photo']);
            }
            $userModel->updateProfilePhoto($currentUser['id'], $result['path']);
            Security::redirect('profile.php?u=' . $profileUsername);
        }
    }
    
    // Kapak fotoğrafı yükleme
    if (isset($_FILES['cover_photo']) && $_FILES['cover_photo']['error'] === UPLOAD_ERR_OK) {
        $result = FileUpload::uploadImage($_FILES['cover_photo'], 'covers', 1500, 500);
        if ($result['success']) {
            if ($profileUser['cover_photo']) {
                FileUpload::deleteFile($profileUser['cover_photo']);
            }
            $userModel->updateCoverPhoto($currentUser['id'], $result['path']);
            Security::redirect('profile.php?u=' . $profileUsername);
        }
    }
}

// Kullanıcının gönderileri
$userPosts = $postModel->getByUser($profileUser['id']);
$userLikes = $postModel->getUserLikes($currentUser['id']);
$stats = $userModel->getStats($profileUser['id']);

// Arkadaşlık durumu (profil sahibiyle)
$friendshipStatus = null;
if (!$isOwnProfile) {
    $friendshipStatus = $friendshipModel->getStatus($currentUser['id'], $profileUser['id']);
}

// Arkadaş sayısı
$friendCount = $friendshipModel->getFriendCount($profileUser['id']);

// Arkadaş önerileri (kendi profilinde ise)
$friendSuggestions = [];
if ($isOwnProfile) {
    $friendSuggestions = $friendshipModel->getSuggestions($currentUser['id'], 5);
} else {
    // Başkasının profilindeyse, ortak arkadaşları göster
    $mutualFriends = $friendshipModel->getFriends($profileUser['id'], 3);
}

$pageTitle = $profileUser['display_name'] . ' (@' . $profileUser['username'] . ')';
?>
<!DOCTYPE html>
<html lang="tr" data-theme="<?= $darkMode ? 'dark' : 'light' ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="user-id" content="<?= $currentUser['id'] ?>">
    <title><?= Security::escape($pageTitle) ?> - SMATool</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <script>
        window.currentUserId = <?= $currentUser['id'] ?>;
    </script>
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
                <a href="index.php" class="nav-item">
                    <span class="nav-icon">🏠</span>
                    <span>Ana Sayfa</span>
                </a>
                <a href="index.php?page=search" class="nav-item">
                    <span class="nav-icon">🔍</span>
                    <span>Ara</span>
                </a>
                <a href="index.php?page=notifications" class="nav-item">
                    <span class="nav-icon">🔔</span>
                    <span>Bildirimler</span>
                </a>
                <a href="profile.php?u=<?= $currentUser['username'] ?>" class="nav-item active">
                    <span class="nav-icon">👤</span>
                    <span>Profil</span>
                </a>
            </nav>
        </div>

        <!-- Main Content -->
        <div class="main-content">
            <div class="header">
                <h1><?= Security::escape($profileUser['display_name']) ?></h1>
                <button type="button" class="theme-toggle">
                    <?= $darkMode ? '☀️' : '🌙' ?>
                </button>
            </div>

            <!-- Profil Kartı -->
            <div class="profile-card">
                <!-- Kapak Fotoğrafı -->
                <div class="profile-cover">
                    <?php if (!empty($profileUser['cover_photo'])): ?>
                        <img src="<?= Security::escape($profileUser['cover_photo']) ?>" alt="Cover" class="cover-image">
                    <?php else: ?>
                        <div class="cover-placeholder"></div>
                    <?php endif; ?>
                </div>
                
                <div class="profile-header">
                    <div class="profile-avatar-container">
                        <img src="<?= getAvatarUrl($profileUser['display_name'], $profileUser['profile_photo'] ?? null) ?>" 
                             alt="<?= Security::escape($profileUser['display_name']) ?>"
                             class="profile-avatar">
                    </div>
                    
                    <?php if ($isOwnProfile): ?>
                        <button type="button" class="edit-profile-btn" id="editProfileBtn">Profili Düzenle</button>
                    <?php else: ?>
                        <!-- Arkadaşlık Butonları -->
                        <?php if ($friendshipStatus['status'] === 'accepted'): ?>
                            <button type="button" class="btn-unfriend" onclick="smaTool.unfriend(<?= $profileUser['id'] ?>)">
                                ✓ Arkadaş
                            </button>
                        <?php elseif ($friendshipStatus['status'] === 'pending' && $friendshipStatus['direction'] === 'sent'): ?>
                            <button type="button" class="btn-pending" disabled>
                                ⏳ İstek Gönderildi
                            </button>
                        <?php elseif ($friendshipStatus['status'] === 'pending' && $friendshipStatus['direction'] === 'received'): ?>
                            <button type="button" class="btn-accept" onclick="smaTool.acceptFriendRequest(<?= $profileUser['id'] ?>, 0)">
                                ✓ Kabul Et
                            </button>
                            <button type="button" class="btn-reject" onclick="smaTool.rejectFriendRequest(<?= $profileUser['id'] ?>, 0)">
                                ✕ Reddet
                            </button>
                        <?php else: ?>
                            <button type="button" class="btn-add-friend" onclick="smaTool.sendFriendRequest(<?= $profileUser['id'] ?>)">
                                + Arkadaş Ekle
                            </button>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
                
                <div class="profile-info">
                    <h2 class="profile-name">
                        <?= Security::escape($profileUser['display_name']) ?>
                        <?php if ($profileUser['is_verified']): ?>
                            <span class="verified-badge">✓</span>
                        <?php endif; ?>
                    </h2>
                    <p class="profile-username">@<?= Security::escape($profileUser['username']) ?></p>
                    
                    <?php if ($profileUser['bio']): ?>
                        <p class="profile-bio"><?= nl2br(Security::escape($profileUser['bio'])) ?></p>
                    <?php endif; ?>
                    
                    <?php if ($profileUser['location'] || $profileUser['website'] || $profileUser['created_at']): ?>
                        <div class="profile-metadata">
                            <?php if ($profileUser['location']): ?>
                                <span>📍 <?= Security::escape($profileUser['location']) ?></span>
                            <?php endif; ?>
                            <?php if ($profileUser['website']): ?>
                                <span>🔗 <a href="<?= Security::escape($profileUser['website']) ?>" target="_blank" rel="noopener"><?= Security::escape($profileUser['website']) ?></a></span>
                            <?php endif; ?>
                            <span>📅 <?= formatDateTurkish($profileUser['created_at'], 'F Y') ?> tarihinde katıldı</span>
                        </div>
                    <?php endif; ?>
                    
                    <div class="profile-stats">
                        <div class="stat-item">
                            <span class="stat-value"><?= $stats['posts'] ?></span>
                            <span class="stat-label">Gönderi</span>
                        </div>
                        <div class="stat-item friends-stat" style="cursor: pointer;" onclick="window.smaTool.showFriendsModal(<?= $profileUser['id'] ?>)">
                            <span class="stat-value"><?= $friendCount ?></span>
                            <span class="stat-label">Arkadaş</span>
                        </div>
                        <div class="stat-item">
                            <span class="stat-value"><?= $stats['likes'] ?></span>
                            <span class="stat-label">Beğeni</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Gönderiler -->
            <div class="feed">
                <?php if (empty($userPosts)): ?>
                    <div class="empty-state">
                        <p>Henüz gönderi yok</p>
                        <span><?= $isOwnProfile ? 'İlk gönderiyi paylaşın!' : 'Bu kullanıcı henüz gönderi paylaşmamış.' ?></span>
                    </div>
                <?php else: ?>
                    <?php foreach ($userPosts as $post): 
                        $isLiked = in_array($post['id'], $userLikes);
                    ?>
                        <div class="post" data-post-id="<?= $post['id'] ?>">
                            <div class="post-inner">
                                <div class="post-avatar">
                                    <img src="<?= getAvatarUrl($post['display_name'], $post['profile_photo'] ?? null) ?>" alt="Avatar">
                                </div>
                                <div class="post-content-wrapper">
                                    <?= renderPostHeader($post, $currentUser) ?>
                                    
                                    <div class="post-text"><?= Hashtag::linkifyHashtags(Security::escape($post['content'])) ?></div>
                                    
                                    <?php if (!empty($post['image_url'])): ?>
                                        <div class="post-image-wrapper">
                                            <img src="<?= Security::escape($post['image_url']) ?>" alt="Post image" class="post-image">
                                        </div>
                                    <?php endif; ?>
                                    
                                    <div class="post-actions">
                                        <div class="action-btn like-btn <?= $isLiked ? 'liked' : '' ?>" data-id="<?= $post['id'] ?>">
                                            <span class="icon">❤️</span>
                                            <span class="count"><?= $post['like_count'] ?></span>
                                        </div>
                                        <div class="action-btn comment-btn" 
                                             data-id="<?= $post['id'] ?>"
                                             onclick="window.smaTool.toggleComments(<?= $post['id'] ?>)">
                                            <span class="icon">💬</span>
                                            <span class="count comment-count-<?= $post['id'] ?>">0</span>
                                        </div>
                                    </div>
                                    
                                    <!-- Yorum Bölümü -->
                                    <div class="comments-section" id="comments-<?= $post['id'] ?>" style="display: none;">
                                        <div class="comments-list" id="comments-list-<?= $post['id'] ?>">
                                            <p class="loading-comments">Yorumlar yükleniyor...</p>
                                        </div>
                                        <div class="comment-input-wrapper">
                                            <textarea 
                                                class="comment-input" 
                                                id="comment-input-<?= $post['id'] ?>"
                                                placeholder="Yorum yaz... (@kullaniciadi ile mention yapabilirsin)"
                                                maxlength="500"
                                                rows="1"></textarea>
                                            <button 
                                                class="btn-comment-send" 
                                                onclick="window.smaTool.sendComment(<?= $post['id'] ?>)">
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
        </div>

        <!-- Right Sidebar -->
        <div class="sidebar-right">
            <?php if ($isOwnProfile && !empty($friendSuggestions)): ?>
            <!-- Arkadaş Önerileri -->
            <div class="widget">
                <div class="widget-header">Tanıyor olabileceğin kişiler</div>
                <div class="widget-content">
                    <?php foreach ($friendSuggestions as $suggestion): ?>
                    <div class="suggestion-item">
                        <a href="profile.php?u=<?= $suggestion['username'] ?>" class="suggestion-user">
                            <img src="<?= getAvatarUrl($suggestion['display_name'], $suggestion['profile_photo'] ?? null) ?>" 
                                 alt="<?= Security::escape($suggestion['display_name']) ?>"
                                 class="suggestion-avatar">
                            <div class="suggestion-info">
                                <div class="suggestion-name">
                                    <?= Security::escape($suggestion['display_name']) ?>
                                    <?php if ($suggestion['is_verified']): ?>
                                        <span class="verified-badge">✓</span>
                                    <?php endif; ?>
                                </div>
                                <div class="suggestion-username">@<?= Security::escape($suggestion['username']) ?></div>
                                <?php if ($suggestion['mutual_friends'] > 0): ?>
                                    <div class="suggestion-meta"><?= $suggestion['mutual_friends'] ?> ortak arkadaş</div>
                                <?php endif; ?>
                            </div>
                        </a>
                        <button type="button" class="btn-add-friend-small" onclick="smaTool.sendFriendRequest(<?= $suggestion['id'] ?>)">
                            +
                        </button>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php elseif (!$isOwnProfile && isset($mutualFriends) && !empty($mutualFriends)): ?>
            <!-- Ortak Arkadaşlar -->
            <div class="widget">
                <div class="widget-header">Ortak Arkadaşlar</div>
                <div class="widget-content">
                    <?php foreach ($mutualFriends as $friend): ?>
                    <a href="profile.php?u=<?= $friend['username'] ?>" class="suggestion-item">
                        <img src="<?= getAvatarUrl($friend['display_name'], $friend['profile_photo'] ?? null) ?>" 
                             alt="<?= Security::escape($friend['display_name']) ?>"
                             class="suggestion-avatar">
                        <div class="suggestion-info">
                            <div class="suggestion-name">
                                <?= Security::escape($friend['display_name']) ?>
                                <?php if ($friend['is_verified']): ?>
                                    <span class="verified-badge">✓</span>
                                <?php endif; ?>
                            </div>
                            <div class="suggestion-username">@<?= Security::escape($friend['username']) ?></div>
                        </div>
                    </a>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>
            
            <div class="widget">
                <div class="widget-header">Trendler</div>
                <div class="widget-content">
                    <?php
                    $hashtagModel = new Hashtag();
                    $trendingHashtags = $hashtagModel->getTrending(5, 7);
                    
                    if (!empty($trendingHashtags)): ?>
                        <?php foreach ($trendingHashtags as $trend): ?>
                        <a href="index.php?tag=<?= urlencode($trend['tag']) ?>" class="trend-item">
                            <div class="trend-category">Trend</div>
                            <div class="trend-title">#<?= Security::escape($trend['tag']) ?></div>
                            <div class="trend-stats"><?= $trend['post_count'] ?> gönderi</div>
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
                <div class="widget-header">Hakkında</div>
                <div class="widget-content">
                    <div style="font-size:13px;color:var(--text-secondary);line-height:1.6;">
                        <div style="display:flex;align-items:center;gap:8px;margin-bottom:8px;color:inherit;">
                            <span style="font-size:18px;">🚀</span>
                            <strong style="color:inherit;">SMATool</strong>
                            <span style="padding:2px 6px;border-radius:6px;font-size:11px;background:rgba(127,127,127,.15);color:inherit;">
                                v1.0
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

    <!-- Profil Düzenleme Modal -->
    <?php if ($isOwnProfile): ?>
    <div id="editModal" class="modal" style="display:none">
        <div class="modal-content">
            <span class="close">&times;</span>
            <h2>Profili Düzenle</h2>
            
            <!-- Profil Fotoğrafı Yükleme -->
            <form method="POST" enctype="multipart/form-data" style="margin-bottom: 20px; padding-bottom: 20px; border-bottom: 1px solid var(--border-color);">
                <label>Profil Fotoğrafı:</label>
                <div style="display: flex; align-items: center; gap: 15px; margin-top: 10px;">
                    <img src="<?= getAvatarUrl($profileUser['display_name'], $profileUser['profile_photo'] ?? null) ?>" 
                         alt="Current" 
                         style="width: 80px; height: 80px; border-radius: 50%; object-fit: cover; border: 2px solid var(--border-color);">
                    <div>
                        <input type="file" name="profile_photo" id="profilePhotoInput" accept="image/*" style="display:none">
                        <button type="button" onclick="document.getElementById('profilePhotoInput').click()" class="btn-primary" style="margin: 0;">
                            📷 Profil Fotoğrafı Seç
                        </button>
                        <p style="font-size: 12px; color: var(--text-secondary); margin: 5px 0 0 0;">Önerilen: 400x400px</p>
                    </div>
                </div>
                <script>
                    document.getElementById('profilePhotoInput').addEventListener('change', function() {
                        if (this.files.length > 0) {
                            this.form.submit();
                        }
                    });
                </script>
            </form>
            
            <!-- Kapak Fotoğrafı Yükleme -->
            <form method="POST" enctype="multipart/form-data" style="margin-bottom: 20px; padding-bottom: 20px; border-bottom: 1px solid var(--border-color);">
                <label>Kapak Fotoğrafı:</label>
                <div style="margin-top: 10px;">
                    <?php if (!empty($profileUser['cover_photo'])): ?>
                        <img src="<?= Security::escape($profileUser['cover_photo']) ?>" 
                             alt="Current Cover" 
                             style="width: 100%; max-height: 150px; object-fit: cover; border-radius: 8px; margin-bottom: 10px; border: 2px solid var(--border-color);">
                    <?php else: ?>
                        <div style="width: 100%; height: 150px; background: var(--bg-secondary); border-radius: 8px; margin-bottom: 10px; border: 2px solid var(--border-color); display: flex; align-items: center; justify-content: center; color: var(--text-secondary);">
                            Kapak fotoğrafı yok
                        </div>
                    <?php endif; ?>
                    <input type="file" name="cover_photo" id="coverPhotoInput" accept="image/*" style="display:none">
                    <button type="button" onclick="document.getElementById('coverPhotoInput').click()" class="btn-primary" style="margin: 0;">
                        🖼️ Kapak Fotoğrafı Seç
                    </button>
                    <p style="font-size: 12px; color: var(--text-secondary); margin: 5px 0 0 0;">Önerilen: 1500x500px</p>
                </div>
                <script>
                    document.getElementById('coverPhotoInput').addEventListener('change', function() {
                        if (this.files.length > 0) {
                            this.form.submit();
                        }
                    });
                </script>
            </form>
            
            <!-- Profil Bilgileri Formu -->
            <form method="POST">
                <?= csrfField() ?>
                <input type="hidden" name="update_profile" value="1">
                
                <label>Ad Soyad:</label>
                <input type="text" name="display_name" value="<?= Security::escape($profileUser['display_name']) ?>" required>
                
                <label>Bio:</label>
                <textarea name="bio" rows="4" maxlength="160" placeholder="Kendinizi tanıtın..."><?= Security::escape($profileUser['bio'] ?? '') ?></textarea>
                
                <label>Konum:</label>
                <input type="text" name="location" value="<?= Security::escape($profileUser['location'] ?? '') ?>" maxlength="100" placeholder="İstanbul, Türkiye">
                
                <label>Website:</label>
                <input type="url" name="website" value="<?= Security::escape($profileUser['website'] ?? '') ?>" maxlength="255" placeholder="https://example.com">
                
                <button type="submit" class="btn-primary">Bilgileri Kaydet</button>
            </form>
        </div>
    </div>
    
    <script>
        const modal = document.getElementById('editModal');
        const btn = document.getElementById('editProfileBtn');
        const span = document.getElementsByClassName('close')[0];

        if (btn) btn.onclick = () => modal.style.display = 'block';
        if (span) span.onclick = () => modal.style.display = 'none';
        window.onclick = (e) => {
            if (e.target == modal) modal.style.display = 'none';
            if (e.target == document.getElementById('friendsModal')) {
                document.getElementById('friendsModal').style.display = 'none';
            }
        }
    </script>
    <?php endif; ?>
    
    <!-- Arkadaşlar Modalı -->
    <div id="friendsModal" class="modal" style="display: none;">
        <div class="modal-content">
            <span class="close" onclick="document.getElementById('friendsModal').style.display='none'">&times;</span>
            <h2>Arkadaşlar</h2>
            <div id="friendsList" class="friends-list">
                <p style="text-align: center; padding: 20px;">Yükleniyor...</p>
            </div>
        </div>
    </div>
    
    <script src="assets/js/main.js"></script>
</body>
</html>
