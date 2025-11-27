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

// Profil sahibini belirle (URL'den veya kendi profilim)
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
        header('Location: profile.php');
        exit;
    }
    
    // Profil fotoğrafı yükleme
    if (isset($_FILES['profile_photo']) && $_FILES['profile_photo']['error'] === UPLOAD_ERR_OK) {
        $result = FileUpload::uploadImage($_FILES['profile_photo'], 'profiles', 400, 400);
        if ($result['success']) {
            // Eski fotoğrafı sil
            if ($profileUser['profile_photo']) {
                FileUpload::deleteFile($profileUser['profile_photo']);
            }
            $userModel->updateProfilePhoto($_SESSION['user']['id'], $result['path']);
            header('Location: profile.php');
            exit;
        }
    }
    
    // Kapak fotoğrafı yükleme
    if (isset($_FILES['cover_photo']) && $_FILES['cover_photo']['error'] === UPLOAD_ERR_OK) {
        $result = FileUpload::uploadImage($_FILES['cover_photo'], 'covers', 1500, 500);
        if ($result['success']) {
            if ($profileUser['cover_photo']) {
                FileUpload::deleteFile($profileUser['cover_photo']);
            }
            $userModel->updateCoverPhoto($_SESSION['user']['id'], $result['path']);
            header('Location: profile.php');
            exit;
        }
    }
}

// Kullanıcının gönderileri
$userPosts = $postModel->getByUser($profileUser['id']);

// Kullanıcının beğenileri
$userLikes = $postModel->getUserLikes($_SESSION['user']['id']);

// İstatistikler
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
            <a href="index.php" style="text-decoration: none; color: var(--text-primary); font-weight: 600;">← Ana Sayfa</a>
            <?php if ($isOwnProfile): ?>
                <button id="editProfileBtn" class="btn-primary">Profili Düzenle</button>
            <?php endif; ?>
        </div>

        <!-- Profil Kartı -->
        <div style="background: var(--bg-secondary); border-radius: 12px; padding: 30px; margin-bottom: 30px;">
            <!-- Avatar -->
            <div style="text-align: center; margin-bottom: 20px;">
                <div style="width: 120px; height: 120px; margin: 0 auto; position: relative;">
                    <img src="<?= getAvatarUrl($profileUser['display_name'], $profileUser['profile_photo']) ?>" 
                         alt="<?= htmlspecialchars($profileUser['display_name']) ?>"
                         style="width: 100%; height: 100%; border-radius: 50%; object-fit: cover; border: 4px solid var(--bg-primary);">
                    
                    <?php if ($isOwnProfile): ?>
                        <form method="POST" enctype="multipart/form-data" style="position: absolute; bottom: 0; right: 0;">
                            <input type="file" name="profile_photo" id="profilePhotoInput" accept="image/*" style="display:none">
                            <button type="button" onclick="document.getElementById('profilePhotoInput').click()" 
                                    style="width: 36px; height: 36px; border-radius: 50%; background: var(--accent-color); color: white; border: 3px solid var(--bg-secondary); cursor: pointer; font-size: 16px;">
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
                <h1 style="font-size: 24px; font-weight: 700; margin: 0 0 5px 0; display: inline-flex; align-items: center; gap: 6px;">
                    <?= htmlspecialchars($profileUser['display_name']) ?>
                    <?php if ($profileUser['is_verified']): ?>
                        <span class="verified-badge">✓</span>
                    <?php endif; ?>
                </h1>
                <p style="color: var(--text-secondary); margin: 0 0 15px 0;">@<?= htmlspecialchars($profileUser['username']) ?></p>
                
                <?php if ($profileUser['bio']): ?>
                    <p style="margin: 15px 0; line-height: 1.6;"><?= nl2br(htmlspecialchars($profileUser['bio'])) ?></p>
                <?php endif; ?>
                
                <div style="display: flex; justify-content: center; gap: 20px; margin: 15px 0; flex-wrap: wrap; color: var(--text-secondary); font-size: 14px;">
                    <?php if ($profileUser['location']): ?>
                        <span>📍 <?= htmlspecialchars($profileUser['location']) ?></span>
                    <?php endif; ?>
                    <?php if ($profileUser['website']): ?>
                        <span>🔗 <a href="<?= htmlspecialchars($profileUser['website']) ?>" target="_blank" style="color: var(--accent-color);"><?= htmlspecialchars($profileUser['website']) ?></a></span>
                    <?php endif; ?>
                    <span>📅 <?= date('F Y', strtotime($profileUser['created_at'])) ?></span>
                </div>
                
                <!-- İstatistikler -->
                <div style="display: flex; justify-content: center; gap: 30px; margin-top: 20px; padding-top: 20px; border-top: 1px solid var(--border-color);">
                    <div style="text-align: center;">
                        <div style="font-size: 20px; font-weight: 700;"><?= $stats['posts'] ?></div>
                        <div style="color: var(--text-secondary); font-size: 13px;">Gönderi</div>
                    </div>
                    <div style="text-align: center;">
                        <div style="font-size: 20px; font-weight: 700;"><?= $stats['friends'] ?></div>
                        <div style="color: var(--text-secondary); font-size: 13px;">Arkadaş</div>
                    </div>
                    <div style="text-align: center;">
                        <div style="font-size: 20px; font-weight: 700;"><?= $stats['likes'] ?></div>
                        <div style="color: var(--text-secondary); font-size: 13px;">Beğeni</div>
                    </div>
                </div>
            </div>
        </div>
        .profile-page {
            max-width: 600px;
            margin: 0 auto;
            background: var(--bg-primary);
        }
        
        .profile-nav {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 12px 16px;
            border-bottom: 1px solid var(--border-color);
        }
        
        .profile-nav a {
            color: var(--text-primary);
            text-decoration: none;
            font-size: 18px;
        }
        
        .profile-cover {
            width: 100%;
            height: 200px;
            background-size: cover;
            background-position: center;
            position: relative;
        }
        
        .profile-info-section {
            padding: 0 16px;
            position: relative;
        }
        
        .profile-avatar-large {
            width: 134px;
            height: 134px;
            border-radius: 50%;
            border: 4px solid var(--bg-primary);
            margin-top: -67px;
            position: relative;
            background: var(--bg-secondary);
            overflow: hidden;
        }
        
        .profile-avatar-large img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        .profile-edit-section {
            display: flex;
            justify-content: flex-end;
            padding: 12px 0;
        }
        
        .btn-edit-profile {
            padding: 8px 16px;
            border: 1px solid var(--border-color);
            border-radius: 20px;
            background: var(--bg-primary);
            color: var(--text-primary);
            font-weight: 600;
            cursor: pointer;
            transition: background 0.2s;
        }
        
        .btn-edit-profile:hover {
            background: var(--bg-secondary);
        }
        
        .profile-details {
            padding-bottom: 16px;
            border-bottom: 1px solid var(--border-color);
        }
        
        .profile-name-section h1 {
            font-size: 20px;
            font-weight: 800;
            margin: 0;
            display: flex;
            align-items: center;
            gap: 4px;
        }
        
        .profile-username-text {
            color: var(--text-secondary);
            font-size: 15px;
            margin: 4px 0 12px 0;
        }
        
        .profile-bio {
            margin: 12px 0;
            line-height: 1.5;
        }
        
        .profile-metadata {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            color: var(--text-secondary);
            font-size: 15px;
            margin: 12px 0;
        }
        
        .profile-metadata span {
            display: flex;
            align-items: center;
            gap: 4px;
        }
        
        .profile-metadata a {
            color: var(--accent-color);
            text-decoration: none;
        }
        
        .profile-stats-bar {
            display: flex;
            gap: 20px;
            margin-top: 12px;
        }
        
        .stat-item {
            display: flex;
            gap: 4px;
        }
        
        .stat-item strong {
            font-weight: 700;
            color: var(--text-primary);
        }
        
        .stat-item span {
            color: var(--text-secondary);
        }
        
        .profile-tabs {
            display: flex;
            border-bottom: 1px solid var(--border-color);
        }
        
        .profile-tab {
            flex: 1;
            text-align: center;
            padding: 16px;
            font-weight: 600;
            color: var(--text-secondary);
            cursor: pointer;
            border-bottom: 2px solid transparent;
            transition: all 0.2s;
        }
        
        .profile-tab.active {
            color: var(--text-primary);
            border-bottom-color: var(--accent-color);
        }
        
        .upload-overlay {
            position: absolute;
            bottom: 8px;
            right: 8px;
        }
        
        .upload-overlay button {
            background: rgba(0, 0, 0, 0.6);
            color: white;
            border: none;
            padding: 6px 12px;
            border-radius: 4px;
            cursor: pointer;
            font-size: 13px;
            font-weight: 600;
        }
        
        .upload-overlay button:hover {
            background: rgba(0, 0, 0, 0.8);
        }
        
        .avatar-edit-btn {
            position: absolute;
            bottom: 0;
            right: 0;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: var(--accent-color);
            color: white;
            border: 3px solid var(--bg-primary);
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 18px;
        }
        
        .avatar-edit-btn:hover {
            background: var(--accent-hover);
        }
    </style>
</head>
<body>
    <div class="profile-page">
        <!-- Navigation -->
        <div class="profile-nav">
            <a href="index.php">← Geri</a>
            <?php if ($isOwnProfile): ?>
                <button id="editProfileBtn" class="btn-edit-profile">Profili Düzenle</button>
            <?php endif; ?>
        </div>

        <!-- Kapak Fotoğrafı -->
        <div class="profile-cover" style="background: <?= $profileUser['cover_photo'] ? 'url(\'' . htmlspecialchars($profileUser['cover_photo']) . '\') center/cover' : 'url(\'https://source.unsplash.com/random/1500x500/?abstract,gradient\') center/cover' ?>">
            <?php if ($isOwnProfile): ?>
                <div class="upload-overlay">
                    <form method="POST" enctype="multipart/form-data" style="display: inline;">
                        <input type="file" name="cover_photo" id="coverPhotoInput" accept="image/*" style="display:none">
                        <button type="button" onclick="document.getElementById('coverPhotoInput').click()">
                            📷 Kapak Fotoğrafı
                        </button>
                    </form>
                </div>
                <script>
                    document.getElementById('coverPhotoInput').addEventListener('change', function() {
                        if (this.files.length > 0) {
                            this.form.submit();
                        }
                    });
                </script>
            <?php endif; ?>
        </div>

        <!-- Profil Bilgileri -->
        <div class="profile-info-section">
            <!-- Avatar -->
            <div class="profile-avatar-large">
                <img src="<?= getAvatarUrl($profileUser['display_name'], $profileUser['profile_photo']) ?>" 
                     alt="<?= htmlspecialchars($profileUser['display_name']) ?>">
                <?php if ($isOwnProfile): ?>
                    <form method="POST" enctype="multipart/form-data" style="display: inline;">
                        <input type="file" name="profile_photo" id="profilePhotoInput" accept="image/*" style="display:none">
                        <button type="button" class="avatar-edit-btn" onclick="document.getElementById('profilePhotoInput').click()">
                            📷
                        </button>
                    </form>
                    <script>
                        document.getElementById('profilePhotoInput').addEventListener('change', function() {
                            if (this.files.length > 0) {
                                this.form.submit();
                            }
                        });
                    </script>
                <?php endif; ?>
            </div>
            
            <!-- Profil Detayları -->
            <div class="profile-details">
                <div class="profile-name-section">
                    <h1>
                        <?= htmlspecialchars($profileUser['display_name']) ?>
                        <?php if ($profileUser['is_verified']): ?>
                            <span class="verified-badge">✓</span>
                        <?php endif; ?>
                    </h1>
                    <p class="profile-username-text">@<?= htmlspecialchars($profileUser['username']) ?></p>
                </div>
                
                <?php if ($profileUser['bio']): ?>
                    <div class="profile-bio"><?= nl2br(htmlspecialchars($profileUser['bio'])) ?></div>
                <?php endif; ?>
                
                <div class="profile-metadata">
                    <?php if ($profileUser['location']): ?>
                        <span>📍 <?= htmlspecialchars($profileUser['location']) ?></span>
                    <?php endif; ?>
                    <?php if ($profileUser['website']): ?>
                        <span>🔗 <a href="<?= htmlspecialchars($profileUser['website']) ?>" target="_blank"><?= htmlspecialchars($profileUser['website']) ?></a></span>
                    <?php endif; ?>
                    <span>📅 <?= date('F Y', strtotime($profileUser['created_at'])) ?> tarihinde katıldı</span>
                </div>
                
                <div class="profile-stats-bar">
                    <div class="stat-item">
                        <strong><?= $stats['posts'] ?></strong>
                        <span>Gönderi</span>
                    </div>
                    <div class="stat-item">
                        <strong><?= $stats['friends'] ?></strong>
                        <span>Arkadaş</span>
                    </div>
                    <div class="stat-item">
                        <strong><?= $stats['likes'] ?></strong>
                        <span>Beğeni</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Tabs -->
        <div class="profile-tabs">
            <div class="profile-tab active">Gönderiler</div>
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
                    <textarea name="bio" rows="4" maxlength="160"><?= htmlspecialchars($profileUser['bio'] ?? '') ?></textarea>
                    
                    <label>Konum:</label>
                    <input type="text" name="location" value="<?= htmlspecialchars($profileUser['location'] ?? '') ?>" maxlength="100">
                    
                    <label>Website:</label>
                    <input type="url" name="website" value="<?= htmlspecialchars($profileUser['website'] ?? '') ?>" maxlength="255">
                    
                    <button type="submit" class="btn-primary">Kaydet</button>
                </form>
            </div>
        </div>
        <?php endif; ?>

        <!-- Kullanıcının Gönderileri -->
        <div class="feed" style="border-top: none;">
            <?php if (empty($userPosts)): ?>
                <div style="padding: 40px; text-align: center; color: var(--text-secondary);">
                    <p style="font-size: 18px; margin: 0;">Henüz gönderi yok</p>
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

    <?php if ($isOwnProfile): ?>
    <script>
        const modal = document.getElementById('editModal');
        const btn = document.getElementById('editProfileBtn');
        const span = document.getElementsByClassName('close')[0];

        btn.onclick = () => modal.style.display = 'block';
        span.onclick = () => modal.style.display = 'none';
        window.onclick = (e) => {
            if (e.target == modal) modal.style.display = 'none';
        }
    </script>
    <?php endif; ?>
    
    <script src="assets/js/main.js"></script>
</body>
</html>
