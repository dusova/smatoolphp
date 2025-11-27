<?php
/**
 * Login Page - Basit giriş sistemi
 */
require_once __DIR__ . '/config/config.php';
require_once INCLUDES_PATH . '/Database.php';
require_once INCLUDES_PATH . '/Security.php';
require_once INCLUDES_PATH . '/User.php';
require_once INCLUDES_PATH . '/helpers.php';

session_start();

// Zaten giriş yapmışsa ana sayfaya yönlendir
if (isset($_SESSION['user'])) {
    Security::redirect('index.php');
}

$error = '';
$userModel = new User();

// Login işlemi
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
    $username = Security::sanitize($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if (!empty($username) && !empty($password)) {
        $user = $userModel->login($username, $password);
        
        if ($user) {
            $_SESSION['user'] = $user;
            Security::redirect('index.php');
        } else {
            $error = 'Kullanıcı adı veya şifre hatalı';
        }
    } else {
        $error = 'Lütfen tüm alanları doldurun';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['register'])) {
    $username = Security::sanitize($_POST['username'] ?? '');
    $displayName = Security::sanitize($_POST['display_name'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';
    
    if (empty($username) || empty($displayName) || empty($password)) {
        $error = 'Lütfen tüm alanları doldurun';
    } elseif ($password !== $confirmPassword) {
        $error = 'Şifreler eşleşmiyor';
    } else {
        $result = $userModel->register($username, $password, $displayName);
        
        if ($result['success']) {
            $user = $userModel->getById($result['id']);
            $_SESSION['user'] = [
                'id' => $user['id'],
                'username' => $user['username'],
                'displayName' => $user['display_name'],
                'is_admin' => $user['is_admin'] ?? 0,
                'is_verified' => $user['is_verified'] ?? 0
            ];
            Security::redirect('index.php');
        } else {
            $error = $result['error'];
        }
    }
}

$darkMode = isset($_COOKIE['darkMode']) && $_COOKIE['darkMode'] === 'true';
?>
<!DOCTYPE html>
<html lang="tr" data-theme="<?php echo $darkMode ? 'dark' : 'light'; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Giriş Yap - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .login-container {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        
        .login-box {
            background: var(--bg-primary);
            border: 1px solid var(--border-color);
            border-radius: 16px;
            padding: 40px;
            max-width: 400px;
            width: 100%;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }
        
        .login-header {
            text-align: center;
            margin-bottom: 30px;
        }
        
        .login-logo {
            width: 64px;
            height: 64px;
            background: var(--accent-color);
            border-radius: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 32px;
            font-weight: 700;
            margin: 0 auto 16px;
        }
        
        .login-title {
            font-size: 24px;
            font-weight: 700;
            color: var(--text-primary);
            margin-bottom: 8px;
        }
        
        .login-subtitle {
            font-size: 15px;
            color: var(--text-secondary);
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-label {
            display: block;
            font-size: 14px;
            font-weight: 600;
            color: var(--text-primary);
            margin-bottom: 8px;
        }
        
        .form-input {
            width: 100%;
            padding: 12px 16px;
            font-size: 15px;
            border: 1px solid var(--border-color);
            border-radius: 8px;
            background: var(--bg-primary);
            color: var(--text-primary);
            transition: border-color 0.2s;
        }
        
        .form-input:focus {
            outline: none;
            border-color: var(--accent-color);
        }
        
        .btn-primary {
            width: 100%;
            padding: 12px 24px;
            background: var(--accent-color);
            color: white;
            border: none;
            border-radius: 9999px;
            font-size: 15px;
            font-weight: 700;
            cursor: pointer;
            transition: background 0.2s;
        }
        
        .btn-primary:hover {
            background: var(--accent-hover);
        }
        
        .error-message {
            background: rgba(244, 33, 46, 0.1);
            border: 1px solid var(--danger-color);
            color: var(--danger-color);
            padding: 12px 16px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 14px;
        }
        
        .form-tabs {
            display: flex;
            gap: 8px;
            margin-bottom: 24px;
        }
        
        .form-tab {
            flex: 1;
            padding: 8px;
            text-align: center;
            border-bottom: 2px solid var(--border-color);
            color: var(--text-secondary);
            cursor: pointer;
            font-weight: 600;
            transition: all 0.2s;
        }
        
        .form-tab.active {
            border-bottom-color: var(--accent-color);
            color: var(--accent-color);
        }
        
        #registerForm {
            display: none;
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="login-box">
            <div class="login-header">
                <div class="login-logo">S</div>
                <h1 class="login-title"><?php echo APP_NAME; ?></h1>
                <p class="login-subtitle">Sosyal medya analiz platformu</p>
            </div>
            
            <?php if ($error): ?>
            <div class="error-message"><?php echo Security::escape($error); ?></div>
            <?php endif; ?>
            
            <div class="form-tabs">
                <div class="form-tab active" onclick="switchTab('login')">Giriş Yap</div>
                <div class="form-tab" onclick="switchTab('register')">Kayıt Ol</div>
            </div>
            
            <!-- Login Form -->
            <form method="POST" id="loginForm">
                <div class="form-group">
                    <label class="form-label">Kullanıcı Adı</label>
                    <input type="text" name="username" class="form-input" required autofocus>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Şifre</label>
                    <input type="password" name="password" class="form-input" required>
                </div>
                
                <button type="submit" name="login" class="btn-primary">Giriş Yap</button>
            </form>
            
            <!-- Register Form -->
            <form method="POST" id="registerForm">
                <div class="form-group">
                    <label class="form-label">Kullanıcı Adı</label>
                    <input type="text" name="username" class="form-input" 
                           minlength="4" maxlength="20" 
                           pattern="[a-zA-Z0-9_]+" 
                           title="4-20 karakter, sadece harf, rakam ve alt çizgi"
                           placeholder="ornekkullanici"
                           required>
                    <small style="color: var(--text-secondary); font-size: 12px;">4-20 karakter, sadece harf, rakam ve alt çizgi</small>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Görünen Ad</label>
                    <input type="text" name="display_name" class="form-input" 
                           placeholder="Örnek Kullanıcı"
                           required>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Şifre</label>
                    <input type="password" name="password" class="form-input" minlength="6" 
                           placeholder="En az 6 karakter"
                           required>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Şifre Tekrar</label>
                    <input type="password" name="confirm_password" class="form-input" minlength="6" required>
                </div>
                
                <button type="submit" name="register" class="btn-primary">Kayıt Ol</button>
            </form>
        </div>
    </div>
    
    <script>
        function switchTab(tab) {
            const loginForm = document.getElementById('loginForm');
            const registerForm = document.getElementById('registerForm');
            const tabs = document.querySelectorAll('.form-tab');
            
            tabs.forEach(t => t.classList.remove('active'));
            
            if (tab === 'login') {
                loginForm.style.display = 'block';
                registerForm.style.display = 'none';
                tabs[0].classList.add('active');
            } else {
                loginForm.style.display = 'none';
                registerForm.style.display = 'block';
                tabs[1].classList.add('active');
            }
        }
    </script>
</body>
</html>
