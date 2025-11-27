/**
 * SMATool Social - Main JavaScript
 */

class SMATool {
    constructor() {
        this.init();
    }

    init() {
        this.setupCharCounter();
        this.setupLikeButtons();
        this.setupThemeToggle();
        this.setupAutoRefresh();
        this.setupImagePreview();
        this.setupEmojiPicker();
        this.setupSearch();
        this.setupNotifications();
        this.setupFriendActions();
        this.setupComments();
        this.loadAllCommentCounts();
    }

    /**
     * Karakter sayacı
     */
    setupCharCounter() {
        const postText = document.getElementById('postText');
        const charCounter = document.getElementById('charCounter');
        const btnPost = document.getElementById('btnPost');

        if (postText) {
            postText.addEventListener('input', function () {
                const count = this.value.length;
                const max = parseInt(this.getAttribute('maxlength')) || 500;

                charCounter.textContent = `${count} / ${max}`;
                charCounter.classList.toggle('warning', count > max * 0.9);
                btnPost.disabled = count === 0 || count > max;
            });
        }
    }

    /**
     * Beğeni sistemi - AJAX
     */
    setupLikeButtons() {
        document.addEventListener('click', (e) => {
            const likeBtn = e.target.closest('.like-btn');
            if (!likeBtn) return;

            e.preventDefault();
            const postId = likeBtn.dataset.id;

            this.toggleLike(postId, likeBtn);
        });
    }

    async toggleLike(postId, button) {
        try {
            const response = await fetch('api/like.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({ post_id: postId })
            });

            const data = await response.json();

            if (data.success) {
                const countSpan = button.querySelector('.count');
                const currentCount = parseInt(countSpan.textContent) || 0;

                if (data.data.action === 'liked') {
                    button.classList.add('liked');
                    countSpan.textContent = currentCount + 1;
                    this.showToast('Gönderi beğenildi!', 'success');
                } else {
                    button.classList.remove('liked');
                    countSpan.textContent = Math.max(0, currentCount - 1);
                }
            }
        } catch (error) {
            console.error('Like error:', error);
            this.showToast('Bir hata oluştu', 'error');
        }
    }

    /**
     * Tema değiştirme - Cookie ile
     */
    setupThemeToggle() {
        const themeToggle = document.querySelector('.theme-toggle');
        if (!themeToggle) return;

        themeToggle.addEventListener('click', (e) => {
            e.preventDefault();

            const html = document.documentElement;
            const currentTheme = html.getAttribute('data-theme');
            const newTheme = currentTheme === 'dark' ? 'light' : 'dark';

            html.setAttribute('data-theme', newTheme);

            // Cookie'ye kaydet
            document.cookie = `darkMode=${newTheme === 'dark'}; path=/; max-age=${365 * 24 * 60 * 60}`;

            // Icon'u güncelle
            themeToggle.textContent = newTheme === 'dark' ? '☀️' : '🌙';
        });
    }

    /**
     * Auto-refresh - AJAX ile
     */
    setupAutoRefresh() {
        // Ana sayfada mı kontrol et
        const urlParams = new URLSearchParams(window.location.search);
        const page = urlParams.get('page') || 'home';

        if (page === 'home') {
            setInterval(() => {
                this.refreshFeed();
            }, 10000); // 10 saniyede bir
        }
    }

    async refreshFeed() {
        try {
            const response = await fetch('api/posts.php?latest=true');
            const data = await response.json();

            if (data.success && data.data.posts.length > 0) {
                // Yeni gönderiler varsa bildirimi göster
                const feed = document.querySelector('.feed');
                if (feed && !feed.querySelector('.empty-state')) {
                    // Sessizce yeni gönderileri kontrol et
                    const firstPost = feed.querySelector('.post');
                    const firstPostId = firstPost?.querySelector('.like-btn')?.dataset.id;

                    if (firstPostId && data.data.posts[0].id > firstPostId) {
                        this.showNewPostsNotification(data.data.posts.length);
                    }
                }
            }
        } catch (error) {
            console.error('Refresh error:', error);
        }
    }

    showNewPostsNotification(count) {
        const notification = document.createElement('div');
        notification.className = 'new-posts-notification';
        notification.innerHTML = `
            <span>${count} yeni gönderi</span>
            <button onclick="location.reload()">Yükle</button>
        `;
        notification.style.cssText = `
            position: fixed;
            top: 80px;
            left: 50%;
            transform: translateX(-50%);
            background: var(--accent-color);
            color: white;
            padding: 12px 24px;
            border-radius: 24px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
            z-index: 1000;
            display: flex;
            gap: 12px;
            align-items: center;
            animation: slideDown 0.3s ease-out;
        `;

        const button = notification.querySelector('button');
        button.style.cssText = `
            background: white;
            color: var(--accent-color);
            border: none;
            padding: 6px 16px;
            border-radius: 12px;
            font-weight: 600;
            cursor: pointer;
        `;

        document.body.appendChild(notification);

        setTimeout(() => {
            notification.remove();
        }, 5000);
    }

    /**
     * Arama Sistemi
     */
    setupSearch() {
        const searchInput = document.getElementById('searchInput');
        const searchResults = document.getElementById('searchResults');
        const filterBtns = document.querySelectorAll('.filter-btn');

        if (!searchInput || !searchResults) return;

        let searchTimeout;
        let currentFilter = 'all';

        // Filtre butonları
        filterBtns.forEach(btn => {
            btn.addEventListener('click', () => {
                filterBtns.forEach(b => b.classList.remove('active'));
                btn.classList.add('active');
                currentFilter = btn.dataset.type;

                if (searchInput.value.length >= 2) {
                    this.performSearch(searchInput.value, currentFilter);
                }
            });
        });

        // Arama input
        searchInput.addEventListener('input', (e) => {
            clearTimeout(searchTimeout);
            const query = e.target.value;

            if (query.length < 2) {
                searchResults.innerHTML = `
                    <div class="search-empty">
                        <span style="font-size: 48px;">🔍</span>
                        <p>En az 2 karakter girin</p>
                    </div>
                `;
                return;
            }

            searchTimeout = setTimeout(() => {
                this.performSearch(query, currentFilter);
            }, 300);
        });
    }

    async performSearch(query, type = 'all') {
        const searchResults = document.getElementById('searchResults');
        searchResults.innerHTML = '<div class="loading">Aranıyor...</div>';

        try {
            const response = await fetch(`api/search.php?q=${encodeURIComponent(query)}&type=${type}`);
            const data = await response.json();

            if (data.success) {
                this.renderSearchResults(data.data, type);
            }
        } catch (error) {
            console.error('Search error:', error);
            searchResults.innerHTML = '<div class="search-empty"><p>Bir hata oluştu</p></div>';
        }
    }

    renderSearchResults(results, type) {
        const searchResults = document.getElementById('searchResults');
        let html = '';

        // Kullanıcılar
        if ((type === 'all' || type === 'users') && results.users && results.users.length > 0) {
            html += '<div class="search-section"><h3>Kullanıcılar</h3>';
            results.users.forEach(user => {
                const avatar = user.profile_photo || `https://ui-avatars.com/api/?name=${encodeURIComponent(user.display_name)}&background=random`;
                html += `
                    <a href="profile.php?u=${user.username}" class="search-user-item">
                        <img src="${avatar}" alt="${user.display_name}" class="user-avatar">
                        <div class="user-info">
                            <div class="user-name">
                                ${user.display_name}
                                ${user.is_verified ? '<span class="verified-badge">✓</span>' : ''}
                            </div>
                            <div class="user-username">@${user.username}</div>
                            ${user.bio ? `<div class="user-bio">${user.bio}</div>` : ''}
                        </div>
                        <div class="user-stats">${user.friend_count} arkadaş</div>
                    </a>
                `;
            });
            html += '</div>';
        }

        // Gönderiler
        if ((type === 'all' || type === 'posts') && results.posts && results.posts.length > 0) {
            html += '<div class="search-section"><h3>Gönderiler</h3>';
            results.posts.forEach(post => {
                const avatar = post.profile_photo || `https://ui-avatars.com/api/?name=${encodeURIComponent(post.display_name)}&background=random`;
                html += `
                    <div class="search-post-item">
                        <img src="${avatar}" alt="${post.display_name}" class="user-avatar">
                        <div class="post-info">
                            <div class="post-header">
                                <strong>${post.display_name}</strong>
                                ${post.is_verified ? '<span class="verified-badge">✓</span>' : ''}
                                <span class="post-meta">@${post.username} · ${post.time_ago}</span>
                            </div>
                            <div class="post-content">${post.content}</div>
                            ${post.image_url ? `<img src="${post.image_url}" class="post-image-small">` : ''}
                        </div>
                    </div>
                `;
            });
            html += '</div>';
        }

        // Hashtags
        if ((type === 'all' || type === 'hashtags') && results.hashtags && results.hashtags.length > 0) {
            html += '<div class="search-section"><h3>Hashtag\'ler</h3>';
            results.hashtags.forEach(tag => {
                html += `
                    <a href="?tag=${tag.tag}" class="search-hashtag-item">
                        <div class="hashtag-icon">#</div>
                        <div class="hashtag-info">
                            <div class="hashtag-name">#${tag.tag}</div>
                            <div class="hashtag-count">${tag.post_count} gönderi</div>
                        </div>
                    </a>
                `;
            });
            html += '</div>';
        }

        if (!html) {
            html = '<div class="search-empty"><p>Sonuç bulunamadı</p></div>';
        }

        searchResults.innerHTML = html;
    }

    /**
     * Bildirimler Sistemi
     */
    setupNotifications() {
        const notificationsList = document.getElementById('notificationsList');
        const markAllBtn = document.getElementById('markAllAsRead');
        const deleteAllBtn = document.getElementById('deleteAllNotifications');
        const filterBtns = document.querySelectorAll('.notification-filters .filter-btn');

        if (notificationsList) {
            this.loadNotifications(); // İlk yükleme
            this.currentNotificationFilter = 'all';

            // 5 saniyede bir bildirimleri sessizce yenile (gerçek zamanlı)
            setInterval(() => {
                this.loadNotifications(true); // silent = true
                this.updateNotificationCount();
            }, 5000);
        }

        if (markAllBtn) {
            markAllBtn.addEventListener('click', () => this.markAllNotificationsAsRead());
        }

        if (deleteAllBtn) {
            deleteAllBtn.addEventListener('click', () => this.deleteAllNotifications());
        }

        // Filtre butonları
        if (filterBtns.length > 0) {
            filterBtns.forEach(btn => {
                btn.addEventListener('click', () => {
                    filterBtns.forEach(b => b.classList.remove('active'));
                    btn.classList.add('active');
                    this.currentNotificationFilter = btn.dataset.filter;
                    this.loadNotifications(); // Filtre değişiminde normal yükleme
                });
            });
        }
    }

    async loadNotifications(silent = false) {
        const notificationsList = document.getElementById('notificationsList');

        if (!notificationsList) {
            console.error('notificationsList element not found!');
            return;
        }

        const filter = this.currentNotificationFilter || 'all';
        const unreadOnly = filter === 'unread';

        // Scroll pozisyonunu kaydet
        const scrollPos = notificationsList.scrollTop;

        try {
            const url = `api/notifications.php?action=list${unreadOnly ? '&unread_only=true' : ''}`;
            console.log('Fetching notifications from:', url);

            const response = await fetch(url);

            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }

            const data = await response.json();
            console.log('Notifications data:', data);

            if (data.success) {
                let notifications = data.data.notifications;

                // "Okunanlar" filtresi için
                if (filter === 'read') {
                    notifications = notifications.filter(n => n.is_read == 1);
                }

                console.log(`Rendering ${notifications.length} notifications`);
                this.renderNotifications(notifications, silent);

                // Scroll pozisyonunu geri yükle (silent mode'da)
                if (silent && notificationsList) {
                    notificationsList.scrollTop = scrollPos;
                }
            } else {
                console.error('API returned success: false', data);
            }
        } catch (error) {
            console.error('Notification load error:', error);
            if (!silent && notificationsList) {
                notificationsList.innerHTML = '<div class="empty-state"><p>Bildirimler yüklenemedi</p></div>';
            }
        }
    }

    renderNotifications(notifications, silent = false) {
        const notificationsList = document.getElementById('notificationsList');

        if (!notifications || notifications.length === 0) {
            if (!silent) {
                notificationsList.innerHTML = `
                    <div class="empty-state">
                        <span style="font-size: 48px;">🔔</span>
                        <p>Henüz bildirim yok</p>
                    </div>
                `;
            }
            return;
        }

        let html = '';
        notifications.forEach(notif => {
            const avatar = notif.profile_photo || `https://ui-avatars.com/api/?name=${encodeURIComponent(notif.display_name || 'User')}&background=random`;
            const unreadClass = notif.is_read == 0 ? 'unread' : '';

            html += `
                <div class="notification-item ${unreadClass}" data-id="${notif.id}">
                    <div class="notif-icon">${notif.icon}</div>
                    ${notif.related_user_id ? `<img src="${avatar}" class="notif-avatar">` : ''}
                    <div class="notif-content">
                        <div class="notif-message">${notif.message}</div>
                        <div class="notif-time">${notif.time_ago}</div>
                    </div>
                    ${notif.type === 'friend_request' ? `
                        <div class="notif-actions">
                            <button class="btn-accept" onclick="smaTool.acceptFriendRequest(${notif.related_user_id}, ${notif.id})">Kabul Et</button>
                            <button class="btn-reject" onclick="smaTool.rejectFriendRequest(${notif.related_user_id}, ${notif.id})">Reddet</button>
                        </div>
                    ` : ''}
                </div>
            `;
        });

        notificationsList.innerHTML = html;

        // Tıklandığında okundu işaretle
        document.querySelectorAll('.notification-item').forEach(item => {
            item.addEventListener('click', (e) => {
                if (!e.target.classList.contains('btn-accept') && !e.target.classList.contains('btn-reject')) {
                    this.markNotificationAsRead(item.dataset.id);
                    item.classList.remove('unread');
                }
            });
        });
    }

    async updateNotificationCount() {
        try {
            const response = await fetch('api/notifications.php?action=unread_count');
            const data = await response.json();

            if (data.success) {
                const badge = document.querySelector('.nav-item .badge');
                const count = data.data.count;

                if (count > 0) {
                    if (badge) {
                        badge.textContent = count > 99 ? '99+' : count;
                    }
                } else if (badge) {
                    badge.remove();
                }
            }
        } catch (error) {
            console.error('Notification count error:', error);
        }
    }

    async markNotificationAsRead(notificationId) {
        try {
            await fetch('api/notifications.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ action: 'mark_as_read', notification_id: parseInt(notificationId) })
            });
            this.updateNotificationCount();
        } catch (error) {
            console.error('Mark as read error:', error);
        }
    }

    async markAllNotificationsAsRead() {
        try {
            const response = await fetch('api/notifications.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ action: 'mark_all_as_read' })
            });

            const data = await response.json();
            if (data.success) {
                document.querySelectorAll('.notification-item').forEach(item => {
                    item.classList.remove('unread');
                });
                this.updateNotificationCount();
                this.showToast('Tüm bildirimler okundu olarak işaretlendi', 'success');
            }
        } catch (error) {
            console.error('Mark all error:', error);
        }
    }

    async deleteAllNotifications() {
        if (!confirm('Tüm bildirimleri silmek istediğinize emin misiniz?')) {
            return;
        }

        try {
            const response = await fetch('api/notifications.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ action: 'delete_all' })
            });

            const data = await response.json();
            if (data.success) {
                this.loadNotifications();
                this.updateNotificationCount();
                this.showToast('Tüm bildirimler silindi', 'success');
            } else {
                this.showToast('Bir hata oluştu', 'error');
            }
        } catch (error) {
            console.error('Delete all error:', error);
            this.showToast('Bir hata oluştu', 'error');
        }
    }

    /**
     * Arkadaşlık İşlemleri
     */
    setupFriendActions() {
        // Bu fonksiyonlar global olarak çağrılabilir
    }

    async sendFriendRequest(userId) {
        try {
            const response = await fetch('api/friends.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ action: 'send_request', friend_id: userId })
            });

            const data = await response.json();
            this.showToast(data.message, data.success ? 'success' : 'error');

            if (data.success) {
                setTimeout(() => location.reload(), 1000);
            }
        } catch (error) {
            this.showToast('Bir hata oluştu', 'error');
        }
    }

    async acceptFriendRequest(userId, notificationId) {
        try {
            const response = await fetch('api/friends.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ action: 'accept_request', friend_id: userId })
            });

            const data = await response.json();
            this.showToast(data.message, data.success ? 'success' : 'error');

            if (data.success) {
                // Bildirimi sil
                await this.markNotificationAsRead(notificationId);
                this.loadNotifications();
            }
        } catch (error) {
            this.showToast('Bir hata oluştu', 'error');
        }
    }

    async rejectFriendRequest(userId, notificationId) {
        try {
            const response = await fetch('api/friends.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ action: 'reject_request', friend_id: userId })
            });

            const data = await response.json();
            this.showToast(data.message, data.success ? 'success' : 'error');

            if (data.success) {
                await this.markNotificationAsRead(notificationId);
                this.loadNotifications();
            }
        } catch (error) {
            this.showToast('Bir hata oluştu', 'error');
        }
    }

    async unfriend(userId) {
        if (!confirm('Bu kişiyi arkadaşlıktan çıkarmak istediğinize emin misiniz?')) {
            return;
        }

        try {
            const response = await fetch('api/friends.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ action: 'unfriend', friend_id: userId })
            });

            const data = await response.json();
            this.showToast(data.message, data.success ? 'success' : 'error');

            if (data.success) {
                setTimeout(() => location.reload(), 1000);
            }
        } catch (error) {
            this.showToast('Bir hata oluştu', 'error');
        }
    }

    /**
     * Toast bildirimi göster
     */
    showToast(message, type = 'success') {
        const toast = document.createElement('div');
        toast.className = `toast ${type}`;
        toast.textContent = message;

        document.body.appendChild(toast);

        setTimeout(() => {
            toast.style.animation = 'slideInUp 0.3s ease-out reverse';
            setTimeout(() => toast.remove(), 300);
        }, 2000);
    }

    /**
     * Resim önizleme
     */
    setupImagePreview() {
        const postImage = document.getElementById('postImage');
        const imagePreview = document.getElementById('imagePreview');
        const previewImg = document.getElementById('previewImg');
        const removeImage = document.getElementById('removeImage');

        if (postImage) {
            postImage.addEventListener('change', function () {
                if (this.files && this.files[0]) {
                    const reader = new FileReader();

                    reader.onload = function (e) {
                        previewImg.src = e.target.result;
                        imagePreview.style.display = 'block';
                    };

                    reader.readAsDataURL(this.files[0]);
                }
            });
        }

        if (removeImage) {
            removeImage.addEventListener('click', function () {
                postImage.value = '';
                imagePreview.style.display = 'none';
                previewImg.src = '';
            });
        }
    }

    /**
     * Emoji Picker
     */
    setupEmojiPicker() {
        const emojiBtn = document.getElementById('emojiBtn');
        const emojiPicker = document.getElementById('emojiPicker');
        const postText = document.getElementById('postText');

        if (!emojiBtn || !emojiPicker || !postText) return;

        // Emoji butonu tıklandığında picker'ı aç/kapat
        emojiBtn.addEventListener('click', (e) => {
            e.stopPropagation();
            const isVisible = emojiPicker.style.display === 'block';
            emojiPicker.style.display = isVisible ? 'none' : 'block';

            if (!isVisible) {
                // Picker'ı butonun altında konumlandır
                const rect = emojiBtn.getBoundingClientRect();
                emojiPicker.style.position = 'absolute';
                emojiPicker.style.top = (rect.bottom + 5) + 'px';
                emojiPicker.style.left = rect.left + 'px';
            }
        });

        // Emoji tıklandığında textarea'ya ekle
        emojiPicker.addEventListener('click', (e) => {
            if (e.target.classList.contains('emoji-item')) {
                const emoji = e.target.dataset.emoji;
                const cursorPos = postText.selectionStart;
                const textBefore = postText.value.substring(0, cursorPos);
                const textAfter = postText.value.substring(cursorPos);

                postText.value = textBefore + emoji + textAfter;
                postText.focus();

                // Cursor'u emoji'den sonraya taşı
                const newPos = cursorPos + emoji.length;
                postText.setSelectionRange(newPos, newPos);

                // Karakter sayacını güncelle
                postText.dispatchEvent(new Event('input'));

                // Picker'ı kapat
                emojiPicker.style.display = 'none';
            }
        });

        // Dışarı tıklandığında picker'ı kapat
        document.addEventListener('click', (e) => {
            if (!emojiPicker.contains(e.target) && e.target !== emojiBtn) {
                emojiPicker.style.display = 'none';
            }
        });
    }

    /**
     * JSON İndirme
     */
    static downloadJSON() {
        window.location.href = 'api/export.php';
    }

    /**
     * URL Kopyalama
     */
    static async copyURL() {
        const url = window.location.origin + window.location.pathname.replace('index.php', '') + 'api/data.json';

        try {
            await navigator.clipboard.writeText(url);
            new SMATool().showToast('API URL kopyalandı!', 'success');
        } catch (err) {
            // Fallback
            const input = document.createElement('input');
            input.value = url;
            document.body.appendChild(input);
            input.select();
            document.execCommand('copy');
            document.body.removeChild(input);
            new SMATool().showToast('URL kopyalandı!', 'success');
        }
    }

    /**
     * JSON URL'den veri çekme (Public API - Session gerektirmez)
     */
    static async fetchFromJSON(url = null) {
        const apiUrl = url || (window.location.origin + window.location.pathname.replace('index.php', '') + 'api/public_posts.php');

        try {
            const response = await fetch(apiUrl);
            const data = await response.json();

            if (data.success) {
                console.log('✅ Veri başarıyla çekildi:', data);
                return data.data.posts;
            } else {
                throw new Error(data.message || 'Veri çekilemedi');
            }
        } catch (error) {
            console.error('❌ JSON çekme hatası:', error);
            new SMATool().showToast('Veri çekilemedi: ' + error.message, 'error');
            return [];
        }
    }

    /**
     * JSON URL'den veri çekip göster
     */
    static async loadPostsFromJSON(url = null) {
        new SMATool().showToast('Veriler yükleniyor...', 'info');

        const posts = await SMATool.fetchFromJSON(url);

        if (posts && posts.length > 0) {
            console.log(`📊 ${posts.length} gönderi yüklendi:`, posts);
            new SMATool().showToast(`${posts.length} gönderi yüklendi!`, 'success');

            // İstatistikler
            const totalLikes = posts.reduce((sum, post) => sum + (post.like_count || 0), 0);
            const avgLikes = (totalLikes / posts.length).toFixed(2);

            console.log('📈 İstatistikler:');
            console.log(`   Toplam Gönderi: ${posts.length}`);
            console.log(`   Toplam Beğeni: ${totalLikes}`);
            console.log(`   Ortalama Beğeni: ${avgLikes}`);

            // En popüler gönderi
            const mostLiked = posts.reduce((max, post) =>
                post.like_count > max.like_count ? post : max, posts[0]
            );
            console.log('🏆 En Popüler:', mostLiked.content.substring(0, 50) + '...', `(${mostLiked.like_count} ❤️)`);

            return posts;
        } else {
            new SMATool().showToast('Henüz gönderi yok', 'info');
            return [];
        }
    }

    /**
     * JSON URL'e yeni gönderi ekle
     */
    static async postToJSON(username, displayName, content, url = null) {
        const apiUrl = url || (window.location.origin + window.location.pathname.replace('index.php', '') + 'api/public_posts.php');

        try {
            const response = await fetch(apiUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    username: username,
                    display_name: displayName,
                    content: content
                })
            });

            const data = await response.json();

            if (data.success) {
                console.log('✅ Gönderi oluşturuldu:', data.data.post);
                new SMATool().showToast('Gönderi başarıyla oluşturuldu!', 'success');
                return data.data.post;
            } else {
                throw new Error(data.message || 'Gönderi oluşturulamadı');
            }
        } catch (error) {
            console.error('❌ Gönderi oluşturma hatası:', error);
            new SMATool().showToast('Gönderi oluşturulamadı: ' + error.message, 'error');
            return null;
        }
    }

    /**
     * JSON API Test Fonksiyonu
     */
    static async testJSONAPI() {
        console.log('🧪 JSON API Test Başlıyor...\n');

        // 1. Veri çekme testi
        console.log('1️⃣ Veri Çekme Testi:');
        const posts = await SMATool.loadPostsFromJSON();

        if (posts.length > 0) {
            // 2. İlk 3 gönderiyi göster
            console.log('\n2️⃣ İlk 3 Gönderi:');
            posts.slice(0, 3).forEach((post, index) => {
                console.log(`\n${index + 1}. ${post.display_name} (@${post.username})`);
                console.log(`   ${post.content}`);
                console.log(`   ❤️ ${post.like_count} beğeni - ${post.time_ago}`);
            });

            // 3. Kullanıcı analizi
            console.log('\n3️⃣ Kullanıcı Analizi:');
            const userStats = {};
            posts.forEach(post => {
                if (!userStats[post.username]) {
                    userStats[post.username] = { count: 0, likes: 0 };
                }
                userStats[post.username].count++;
                userStats[post.username].likes += post.like_count || 0;
            });

            console.log('En Aktif Kullanıcılar:');
            Object.entries(userStats)
                .sort((a, b) => b[1].count - a[1].count)
                .slice(0, 5)
                .forEach(([username, stats]) => {
                    console.log(`   @${username}: ${stats.count} gönderi, ${stats.likes} toplam beğeni`);
                });
        }

        console.log('\n✅ Test Tamamlandı!');
    }

    /**
     * Arkadaşlar modalını göster
     */
    async showFriendsModal(userId) {
        const modal = document.getElementById('friendsModal');
        const friendsList = document.getElementById('friendsList');

        if (!modal || !friendsList) return;

        modal.style.display = 'block';
        friendsList.innerHTML = '<p style="text-align: center; padding: 20px;">Yükleniyor...</p>';

        try {
            const response = await fetch(`api/friends.php?action=friends&user_id=${userId}`);
            const data = await response.json();

            if (data.success && data.data.friends.length > 0) {
                friendsList.innerHTML = data.data.friends.map(friend => `
                    <div class="friend-item">
                        <a href="profile.php?u=${this.escapeHtml(friend.username)}" class="friend-info">
                            <img src="${this.escapeHtml(friend.avatar_url)}" alt="${this.escapeHtml(friend.display_name)}" class="friend-avatar">
                            <div class="friend-details">
                                <span class="friend-name">
                                    ${this.escapeHtml(friend.display_name)}
                                    ${friend.is_verified ? '<span class="verified-badge">✓</span>' : ''}
                                </span>
                                <span class="friend-username">@${this.escapeHtml(friend.username)}</span>
                            </div>
                        </a>
                        ${userId === window.currentUserId ? `
                            <button class="btn-danger btn-sm" onclick="window.smaTool.unfriend(${friend.id}, this)">
                                Arkadaşlıktan Çıkar
                            </button>
                        ` : ''}
                    </div>
                `).join('');
            } else {
                friendsList.innerHTML = '<p style="text-align: center; padding: 20px; color: #666;">Henüz arkadaş yok</p>';
            }
        } catch (error) {
            console.error('Arkadaşlar yüklenemedi:', error);
            friendsList.innerHTML = '<p style="text-align: center; padding: 20px; color: #e74c3c;">Arkadaşlar yüklenirken hata oluştu</p>';
        }
    }

    /**
     * Arkadaşlıktan çıkar
     */
    async unfriend(friendId, button) {
        if (!confirm('Bu kişiyi arkadaşlıktan çıkarmak istediğinizden emin misiniz?')) {
            return;
        }

        button.disabled = true;
        button.textContent = 'İşleniyor...';

        try {
            const response = await fetch('api/friends.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    action: 'unfriend',
                    friend_id: friendId
                })
            });

            const data = await response.json();

            if (data.success) {
                this.showToast('Arkadaşlıktan çıkarıldı', 'success');
                // Modal'ı yeniden yükle
                const userId = new URLSearchParams(window.location.search).get('u') ?
                    button.closest('.friend-item').querySelector('a').href.match(/u=(\d+)/)?.[1] :
                    window.currentUserId;
                setTimeout(() => this.showFriendsModal(userId || window.currentUserId), 500);
            } else {
                this.showToast(data.message || 'Bir hata oluştu', 'error');
                button.disabled = false;
                button.textContent = 'Arkadaşlıktan Çıkar';
            }
        } catch (error) {
            console.error('Unfriend error:', error);
            this.showToast('Bir hata oluştu', 'error');
            button.disabled = false;
            button.textContent = 'Arkadaşlıktan Çıkar';
        }
    }

    /**
     * HTML escape helper
     */
    escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    /**
     * Yorumlar için setup
     */
    setupComments() {
        // Textarea auto-resize
        document.addEventListener('input', (e) => {
            if (e.target.classList.contains('comment-input')) {
                e.target.style.height = 'auto';
                e.target.style.height = e.target.scrollHeight + 'px';
            }
        });

        // Enter tuşu ile gönder (Shift+Enter = yeni satır)
        document.addEventListener('keydown', (e) => {
            if (e.target.classList.contains('comment-input') && e.key === 'Enter' && !e.shiftKey) {
                e.preventDefault();
                const postId = e.target.id.replace('comment-input-', '');
                this.sendComment(postId);
            }
        });
    }

    /**
     * Tüm postların yorum sayılarını yükle
     */
    async loadAllCommentCounts() {
        const posts = document.querySelectorAll('.post');
        for (const post of posts) {
            const postId = post.dataset.postId;
            if (postId) {
                await this.loadCommentCount(postId);
            }
        }
    }

    /**
     * Yorum sayısını yükle
     */
    async loadCommentCount(postId) {
        try {
            const response = await fetch(`api/comments.php?action=count&post_id=${postId}`);
            const data = await response.json();

            if (data.success) {
                const countElement = document.querySelector(`.comment-count-${postId}`);
                if (countElement) {
                    countElement.textContent = data.data.count || 0;
                }
            }
        } catch (error) {
            console.error('Comment count error:', error);
        }
    }

    /**
     * Yorumları toggle et (aç/kapa)
     */
    async toggleComments(postId) {
        const commentsSection = document.getElementById(`comments-${postId}`);

        if (!commentsSection) return;

        if (commentsSection.style.display === 'none') {
            commentsSection.style.display = 'block';
            await this.loadComments(postId);
        } else {
            commentsSection.style.display = 'none';
        }
    }

    /**
     * Yorumları yükle
     */
    async loadComments(postId) {
        const commentsList = document.getElementById(`comments-list-${postId}`);

        if (!commentsList) return;

        commentsList.innerHTML = '<p class="loading-comments">Yorumlar yükleniyor...</p>';

        try {
            const response = await fetch(`api/comments.php?action=list&post_id=${postId}`);
            const data = await response.json();

            if (data.success && data.data.comments.length > 0) {
                commentsList.innerHTML = data.data.comments.map(comment =>
                    this.renderComment(comment, postId)
                ).join('');
            } else {
                commentsList.innerHTML = '<p class="no-comments">Henüz yorum yok. İlk yorumu sen yap!</p>';
            }
        } catch (error) {
            console.error('Load comments error:', error);
            commentsList.innerHTML = '<p class="error-comments">Yorumlar yüklenirken hata oluştu</p>';
        }
    }

    /**
     * Yorum HTML'i oluştur
     */
    renderComment(comment, postId) {
        const isOwnComment = window.currentUserId && comment.user_id == window.currentUserId;
        const mentionedContent = this.linkifyMentions(this.escapeHtml(comment.content));

        return `
            <div class="comment-item" data-comment-id="${comment.id}">
                <a href="profile.php?u=${this.escapeHtml(comment.username)}" class="comment-avatar">
                    <img src="${this.escapeHtml(comment.avatar_url)}" alt="${this.escapeHtml(comment.display_name)}">
                </a>
                <div class="comment-content">
                    <div class="comment-header">
                        <a href="profile.php?u=${this.escapeHtml(comment.username)}" class="comment-author">
                            ${this.escapeHtml(comment.display_name)}
                            ${comment.is_verified ? '<span class="verified-badge">✓</span>' : ''}
                        </a>
                        <span class="comment-username">@${this.escapeHtml(comment.username)}</span>
                        <span class="comment-time">${this.escapeHtml(comment.time_ago)}</span>
                    </div>
                    <div class="comment-text">${mentionedContent}</div>
                    <div class="comment-actions">
                        <button class="comment-action-btn" onclick="window.smaTool.replyToComment(${postId}, ${comment.id}, '@${this.escapeHtml(comment.username)}')">
                            💬 Cevapla
                        </button>
                        ${isOwnComment ? `
                            <button class="comment-action-btn delete-comment" onclick="window.smaTool.deleteComment(${postId}, ${comment.id})">
                                🗑️ Sil
                            </button>
                        ` : ''}
                    </div>
                    ${comment.reply_count > 0 ? `
                        <button class="show-replies-btn" onclick="window.smaTool.toggleReplies(${comment.id})">
                            ${comment.reply_count} cevabı göster
                        </button>
                        <div class="replies-container" id="replies-${comment.id}" style="display: none;"></div>
                    ` : ''}
                </div>
            </div>
        `;
    }

    /**
     * @mentions linklerini oluştur
     */
    linkifyMentions(text) {
        return text.replace(/@([a-zA-Z0-9_]+)/g, '<a href="profile.php?u=$1" class="mention">@$1</a>');
    }

    /**
     * Yorum gönder
     */
    async sendComment(postId, parentCommentId = null) {
        const input = document.getElementById(`comment-input-${postId}`);

        if (!input) return;

        const content = input.value.trim();

        if (!content) {
            this.showToast('Yorum boş olamaz', 'error');
            return;
        }

        if (content.length > 500) {
            this.showToast('Yorum en fazla 500 karakter olabilir', 'error');
            return;
        }

        try {
            const response = await fetch('api/comments.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    action: 'create',
                    post_id: postId,
                    content: content,
                    parent_comment_id: parentCommentId
                })
            });

            const data = await response.json();

            if (data.success) {
                input.value = '';
                input.style.height = 'auto';
                this.showToast('Yorum gönderildi', 'success');
                await this.loadComments(postId);
                await this.loadCommentCount(postId);
            } else {
                this.showToast(data.message || 'Yorum gönderilemedi', 'error');
            }
        } catch (error) {
            console.error('Send comment error:', error);
            this.showToast('Bir hata oluştu', 'error');
        }
    }

    /**
     * Yoruma cevap ver
     */
    replyToComment(postId, commentId, username) {
        const input = document.getElementById(`comment-input-${postId}`);

        if (!input) return;

        input.value = `${username} `;
        input.focus();
        input.setSelectionRange(input.value.length, input.value.length);

        // Parent comment ID'yi sakla
        input.dataset.parentCommentId = commentId;
    }

    /**
     * Yorumu sil
     */
    async deleteComment(postId, commentId) {
        if (!confirm('Bu yorumu silmek istediğinizden emin misiniz?')) {
            return;
        }

        try {
            const response = await fetch('api/comments.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    action: 'delete',
                    comment_id: commentId
                })
            });

            const data = await response.json();

            if (data.success) {
                this.showToast('Yorum silindi', 'success');
                await this.loadComments(postId);
                await this.loadCommentCount(postId);
            } else {
                this.showToast(data.message || 'Yorum silinemedi', 'error');
            }
        } catch (error) {
            console.error('Delete comment error:', error);
            this.showToast('Bir hata oluştu', 'error');
        }
    }

    /**
     * Cevapları göster/gizle
     */
    async toggleReplies(commentId) {
        const repliesContainer = document.getElementById(`replies-${commentId}`);

        if (!repliesContainer) return;

        if (repliesContainer.style.display === 'none') {
            repliesContainer.style.display = 'block';
            await this.loadReplies(commentId);
        } else {
            repliesContainer.style.display = 'none';
        }
    }

    /**
     * Cevapları yükle
     */
    async loadReplies(commentId) {
        const repliesContainer = document.getElementById(`replies-${commentId}`);

        if (!repliesContainer) return;

        repliesContainer.innerHTML = '<p class="loading-replies">Yükleniyor...</p>';

        try {
            const response = await fetch(`api/comments.php?action=replies&comment_id=${commentId}`);
            const data = await response.json();

            if (data.success && data.data.replies.length > 0) {
                repliesContainer.innerHTML = data.data.replies.map(reply => {
                    const isOwnReply = window.currentUserId && reply.user_id == window.currentUserId;
                    const mentionedContent = this.linkifyMentions(this.escapeHtml(reply.content));

                    return `
                        <div class="reply-item">
                            <a href="profile.php?u=${this.escapeHtml(reply.username)}" class="reply-avatar">
                                <img src="${this.escapeHtml(reply.avatar_url)}" alt="${this.escapeHtml(reply.display_name)}">
                            </a>
                            <div class="reply-content">
                                <div class="reply-header">
                                    <a href="profile.php?u=${this.escapeHtml(reply.username)}" class="reply-author">
                                        ${this.escapeHtml(reply.display_name)}
                                    </a>
                                    <span class="reply-time">${this.escapeHtml(reply.time_ago)}</span>
                                </div>
                                <div class="reply-text">${mentionedContent}</div>
                            </div>
                        </div>
                    `;
                }).join('');
            } else {
                repliesContainer.innerHTML = '<p class="no-replies">Henüz cevap yok</p>';
            }
        } catch (error) {
            console.error('Load replies error:', error);
            repliesContainer.innerHTML = '<p class="error-replies">Cevaplar yüklenirken hata oluştu</p>';
        }
    }
}

// Initialize
document.addEventListener('DOMContentLoaded', () => {
    window.smaTool = new SMATool();

    // Current user ID'yi global değişken olarak sakla (PHP'den gelecek)
    const userIdMeta = document.querySelector('meta[name="user-id"]');
    if (userIdMeta) {
        window.currentUserId = parseInt(userIdMeta.content);
    }
});

// Global functions
function downloadJSON() {
    SMATool.downloadJSON();
}

function copyURL() {
    SMATool.copyURL();
}

// JSON API Fonksiyonları (Console'dan kullanılabilir)
async function fetchJSON(url = null) {
    return await SMATool.fetchFromJSON(url);
}

async function loadPosts(url = null) {
    return await SMATool.loadPostsFromJSON(url);
}

async function createPost(username, displayName, content, url = null) {
    return await SMATool.postToJSON(username, displayName, content, url);
}

async function testAPI() {
    return await SMATool.testJSONAPI();
}

