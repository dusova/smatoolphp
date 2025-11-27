<?php
require 'config/config.php';
require 'includes/Database.php';
require 'includes/User.php';
require 'includes/Post.php';
require 'includes/Hashtag.php';
require 'includes/FileUpload.php';
require 'includes/Security.php';
require 'includes/helpers.php';

session_start();

if (!isset($_SESSION['user'])) {
    header('Location: login.php');
    exit;
}

$userModel = new User();
$postModel = new Post();

// Profil sahibini belirle
$profileUsername = $_GET['u'] ?? $_SESSION['user']['username'];
$profileUser = $userModel->getByUsername($profileUsername);

if (!$profileUser) {
    die('Kullanıcı bulunamadı');
}

$isOwnProfile = $profileUser['id'] == $_SESSION['user']['id'];

// Profil güncelleme
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $isOwnProfile) {
    if (isset($_POST['update_profile'])) {
        $userModel->updateProfile($_SESSION['user']['id'], $_POST);
        header('Location: profile.php?u=' . $profileUsername);
        exit;
    }
    
    // Profil fotoğrafı yükleme
    if (isset($_FILES['profile_photo']) && $_FILES['profile_photo']['error'] === UPLOAD_ERR_OK) {
        $result = FileUpload::uploadImage($_FILES['profile_photo'], 'profiles', 400, 400);
        if ($result['success']) {
            if ($profileUser['profile_photo']) {
                FileUpload::deleteFile($profileUser['profile_photo']);
            }
            $userModel->updateProfilePhoto($_SESSION['user']['id'], $result['path']);
            header('Location: profile.php?u=' . $profileUsername);
            exit;
        }
    }
}

// Kullanıcının gönderileri
$userPosts = $postModel->getByUser($profileUser['id']);
$userLikes = $postModel->getUserLikes($_SESSION['user']['id']);
$stats = $userModel->getStats($profileUser['id']);

$pageTitle = $profileUser['display_name'] . ' (@' . $profileUser['username'] . ')';
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle) ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <div class="container" style="max-width: 800px; margin: 0 auto; padding: 20px;">
        
        <!-- Üst Bar -->
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; padding-bottom: 15px; border-bottom: 1px solid var(--border-color);">
            <a href="index.php" style="text-decoration: none; color: var(--text-primary); font-weight: 600; font-size: 16px;">← Ana Sayfa</a>
            <?php if ($isOwnProfile): ?>
                <button id="editProfileBtn" class="btn-primary" style="padding: 8px 20px; border-radius: 20px;">Profili Düzenle</button>
            <?php endif; ?>
        </div>

        <!-- Profil Kartı -->
        <div style="background: var(--bg-secondary); border-radius: 16px; padding: 40px; margin-bottom: 30px; border: 1px solid var(--border-color);">
            
            <!-- Avatar -->
            <div style="text-align: center; margin-bottom: 25px;">
                <div style="width: 130px; height: 130px; margin: 0 auto; position: relative;">
                    <img src="<?= getAvatarUrl($profileUser['display_name'], $profileUser['profile_photo']) ?>" 
                         alt="<?= htmlspecialchars($profileUser['display_name']) ?>"
                         style="width: 100%; height: 100%; border-radius: 50%; object-fit: cover; border: 5px solid var(--bg-primary); box-shadow: 0 4px 12px rgba(0,0,0,0.1);">
                    
                    <?php if ($isOwnProfile): ?>
                        <form method="POST" enctype="multipart/form-data" style="position: absolute; bottom: 5px; right: 5px;">
                            <input type="file" name="profile_photo" id="profilePhotoInput" accept="image/*" style="display:none">
                            <button type="button" onclick="document.getElementById('profilePhotoInput').click()" 
                                    style="width: 40px; height: 40px; border-radius: 50%; background: var(--accent-color); color: white; border: 4px solid var(--bg-secondary); cursor: pointer; font-size: 18px; box-shadow: 0 2px 8px rgba(0,0,0,0.15);">
                                📷
                            </button>
                        </form>
                        <script>
                            document.getElementById('profilePhotoInput').addEventListener('change', function() {
                                if (this.files.length > 0) this.form.submit();
                            });
                        </script>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Profil Bilgileri -->
            <div style="text-align: center;">
                <h1 style="font-size: 26px; font-weight: 800; margin: 0 0 8px 0; display: flex; align-items: center; justify-content: center; gap: 8px;">
                    <?= htmlspecialchars($profileUser['display_name']) ?>
                    <?php if ($profileUser['is_verified']): ?>
                        <span class="verified-badge">✓</span>
                    <?php endif; ?>
                </h1>
                <p style="color: var(--text-secondary); margin: 0 0 20px 0; font-size: 16px;">@<?= htmlspecialchars($profileUser['username']) ?></p>
                
                <?php if ($profileUser['bio']): ?>
                    <p style="margin: 20px auto; line-height: 1.7; max-width: 500px; color: var(--text-primary);"><?= nl2br(htmlspecialchars($profileUser['bio'])) ?></p>
                <?php endif; ?>
                
                <div style="display: flex; justify-content: center; gap: 24px; margin: 20px 0; flex-wrap: wrap; color: var(--text-secondary); font-size: 15px;">
                    <?php if ($profileUser['location']): ?>
                        <span style="display: flex; align-items: center; gap: 6px;">📍 <?= htmlspecialchars($profileUser['location']) ?></span>
                    <?php endif; ?>
                    <?php if ($profileUser['website']): ?>
                        <span style="display: flex; align-items: center; gap: 6px;">🔗 <a href="<?= htmlspecialchars($profileUser['website']) ?>" target="_blank" style="color: var(--accent-color); text-decoration: none;"><?= htmlspecialchars($profileUser['website']) ?></a></span>
                    <?php endif; ?>
                    <span style="display: flex; align-items: center; gap: 6px;">📅 <?= date('F Y', strtotime($profileUser['created_at'])) ?></span>
                </div>
                
                <!-- İstatistikler -->
                <div style="display: flex; justify-content: center; gap: 40px; margin-top: 25px; padding-top: 25px; border-top: 1px solid var(--border-color);">
                    <div style="text-align: center;">
                        <div style="font-size: 24px; font-weight: 800; color: var(--text-primary);"><?= $stats['posts'] ?></div>
                        <div style="color: var(--text-secondary); font-size: 14px; margin-top: 4px;">Gönderi</div>
                    </div>
                    <div style="text-align: center;">
                        <div style="font-size: 24px; font-weight: 800; color: var(--text-primary);"><?= $stats['friends'] ?></div>
                        <div style="color: var(--text-secondary); font-size: 14px; margin-top: 4px;">Arkadaş</div>
                    </div>
                    <div style="text-align: center;">
                        <div style="font-size: 24px; font-weight: 800; color: var(--text-primary);"><?= $stats['likes'] ?></div>
                        <div style="color: var(--text-secondary); font-size: 14px; margin-top: 4px;">Beğeni</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Gönderiler Başlığı -->
        <h2 style="font-size: 20px; font-weight: 700; margin: 0 0 20px 0; padding-left: 5px;">Gönderiler</h2>

        <!-- Kullanıcının Gönderileri -->
        <div class="feed">
            <?php if (empty($userPosts)): ?>
                <div style="text-align: center; padding: 60px 20px; background: var(--bg-secondary); border-radius: 16px; border: 1px solid var(--border-color);">
                    <div style="font-size: 48px; margin-bottom: 15px;">📝</div>
                    <p style="font-size: 18px; font-weight: 600; margin: 0 0 8px 0;">Henüz gönderi yok</p>
                    <p style="color: var(--text-secondary); margin: 0;">İlk gönderiyi paylaşın!</p>
                </div>
            <?php else: ?>
                <?php foreach ($userPosts as $post): 
                    $isLiked = in_array($post['id'], $userLikes);
                ?>
                    <div class="post" data-post-id="<?= $post['id'] ?>">
                        <div class="post-inner">
                            <div class="post-avatar">
                                <img src="<?= getAvatarUrl($post['display_name']) ?>" alt="Avatar">
                            </div>
                            <div class="post-content-wrapper">
                                <?= renderPostHeader($post, $_SESSION['user']) ?>
                                
                                <div class="post-text"><?= Hashtag::linkifyHashtags(Security::escape($post['content'])) ?></div>
                                
                                <?php if (!empty($post['image_url'])): ?>
                                    <div class="post-image-wrapper">
                                        <img src="<?= htmlspecialchars($post['image_url']) ?>" alt="Post image" class="post-image">
                                    </div>
                                <?php endif; ?>
                                
                                <div class="post-actions">
                                    <div class="action-btn like-btn <?= $isLiked ? 'liked' : '' ?>" data-id="<?= $post['id'] ?>">
                                        <span class="icon">❤️</span>
                                        <span class="count"><?= $post['like_count'] ?></span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <!-- Profil Düzenleme Modal -->
    <?php if ($isOwnProfile): ?>
    <div id="editModal" class="modal" style="display:none">
        <div class="modal-content">
            <span class="close">&times;</span>
            <h2>Profili Düzenle</h2>
            <form method="POST">
                <input type="hidden" name="update_profile" value="1">
                
                <label>Ad Soyad:</label>
                <input type="text" name="display_name" value="<?= htmlspecialchars($profileUser['display_name']) ?>" required>
                
                <label>Bio:</label>
                <textarea name="bio" rows="4" maxlength="160" placeholder="Kendinizi tanıtın..."><?= htmlspecialchars($profileUser['bio'] ?? '') ?></textarea>
                
                <label>Konum:</label>
                <input type="text" name="location" value="<?= htmlspecialchars($profileUser['location'] ?? '') ?>" maxlength="100" placeholder="İstanbul, Türkiye">
                
                <label>Website:</label>
                <input type="url" name="website" value="<?= htmlspecialchars($profileUser['website'] ?? '') ?>" maxlength="255" placeholder="https://example.com">
                
                <button type="submit" class="btn-primary">Kaydet</button>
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
        }
    </script>
    <?php endif; ?>
    
    <script src="assets/js/main.js"></script>
</body>
</html>
