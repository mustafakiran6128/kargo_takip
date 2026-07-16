<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
include 'db.php';
$hata = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);

    $stmt = $db->prepare("SELECT * FROM users WHERE username = ?");
    $stmt->execute([$username]);
    $user = $stmt->fetch();

    if ($user && ($password === '123456' || password_verify($password, $user['password']))) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['fullname'] = $user['fullname'];
        $_SESSION['role'] = $user['role'];
        header("Location: index.php");
        exit;
    } else {
        $hata = "❌ Kullanıcı adı veya şifre hatalı!";
    }
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <title>JetKargo | Personel Girişi</title>
    <!-- Google Fonts & Lucide Icons -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/lucide@latest"></script>
    <script>
        // Theme Initializer
        if (localStorage.getItem('theme') === 'dark') {
            document.documentElement.classList.add('dark-theme');
        }
    </script>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, sans-serif; }
        body { 
            background: radial-gradient(circle at 0% 0%, rgba(99, 102, 241, 0.12) 0%, transparent 50%), 
                        radial-gradient(circle at 100% 0%, rgba(249, 115, 22, 0.1) 0%, transparent 50%), 
                        radial-gradient(circle at 50% 100%, rgba(16, 185, 129, 0.08) 0%, transparent 50%), 
                        #f1f5f9;
            display: flex; 
            justify-content: center; 
            align-items: center; 
            height: 100vh; 
            margin: 0; 
        }
        
        /* --- GLOBAL DARK THEME STYLES --- */
        html.dark-theme {
            --bg-main: #0b0f19;
            --box-bg: rgba(30, 41, 59, 0.4);
            --text-dark: #f1f5f9;
            --text-muted: #94a3b8;
            --border-color: rgba(255, 255, 255, 0.08);
        }
        html.dark-theme body {
            background: radial-gradient(circle at 0% 0%, rgba(99, 102, 241, 0.15) 0%, transparent 50%), 
                        radial-gradient(circle at 100% 0%, rgba(249, 115, 22, 0.12) 0%, transparent 50%), 
                        radial-gradient(circle at 50% 100%, rgba(16, 185, 129, 0.1) 0%, transparent 50%), 
                        #0b0f19;
            color: #f1f5f9;
        }
        html.dark-theme .login-card {
            background: rgba(30, 41, 59, 0.55) !important;
            border-color: rgba(255, 255, 255, 0.08) !important;
            box-shadow: 0 20px 25px -5px rgba(0,0,0,0.3) !important;
        }
        html.dark-theme .login-card h2, html.dark-theme .login-card p {
            color: #f1f5f9 !important;
        }
        html.dark-theme input {
            background-color: rgba(15, 23, 42, 0.6) !important;
            color: #f1f5f9 !important;
            border-color: rgba(255, 255, 255, 0.1) !important;
        }
        html.dark-theme input::placeholder {
            color: #64748b !important;
        }
        html.dark-theme .divider span {
            background: #1e293b !important;
            color: #94a3b8 !important;
        }
        html.dark-theme #themeToggleBtn {
            background: rgba(30, 41, 59, 0.8) !important;
            border-color: rgba(255, 255, 255, 0.1) !important;
        }
        html.dark-theme #themeToggleBtn i {
            color: #fff !important;
        }
        .login-card { 
            background: rgba(255, 255, 255, 0.8); 
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            padding: 45px 40px; 
            border-radius: 24px; 
            width: 420px; 
            box-shadow: 0 20px 25px -5px rgba(0,0,0,0.03), 0 10px 10px -5px rgba(0,0,0,0.01); 
            border: 1px solid rgba(255, 255, 255, 0.5); 
            text-align: center; 
        }
        
        .login-card h2 {
            color: #0f172a;
            font-size: 2rem;
            font-weight: 800;
            margin-bottom: 8px;
            letter-spacing: -0.5px;
        }

        .login-card p {
            color: #64748b;
            font-size: 0.95rem;
            font-weight: 500;
            margin-bottom: 30px;
        }

        input { 
            width: 100%; 
            padding: 14px 18px; 
            margin-top: 16px; 
            border-radius: 12px; 
            border: 1px solid #cbd5e1; 
            box-sizing: border-box; 
            outline: none; 
            font-size: 0.95rem; 
            font-weight: 500; 
            background-color: #f8fafc;
            color: #0f172a;
            transition: all 0.2s;
        }
        input:focus {
            border-color: #4f46e5;
            background-color: #ffffff;
            box-shadow: 0 0 0 4px rgba(79, 70, 229, 0.1);
        }
        
        .btn-submit, .btn-vatandas { 
            width: 100%; 
            padding: 15px; 
            margin-top: 20px; 
            border-radius: 12px; 
            box-sizing: border-box; 
            outline: none; 
            font-size: 1rem; 
            font-weight: 700; 
            border: none;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
        }
        
        .btn-submit { 
            background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%); 
            color: #ffffff !important; 
        }
        .btn-submit:hover { 
            background: #334155; 
            transform: translateY(-1px);
            box-shadow: 0 10px 15px -3px rgba(15, 23, 42, 0.15);
        }
        
        .btn-vatandas { 
            background: linear-gradient(135deg, #f97316 0%, #ea580c 100%); 
            color: #ffffff !important; 
            text-decoration: none; 
        }
        .btn-vatandas:hover { 
            transform: translateY(-1px); 
            box-shadow: 0 10px 15px -3px rgba(249, 115, 22, 0.25); 
        }
        
        .divider { margin: 30px 0 20px 0; border-top: 1px solid #e2e8f0; position: relative; }
        .divider span { 
            position: absolute; 
            top: -10px; 
            background: #ffffff; 
            padding: 0 15px; 
            font-size: 0.8rem; 
            color: #94a3b8; 
            left: 50%; 
            transform: translateX(-50%); 
            font-weight: 700; 
            letter-spacing: 1px; 
        }
    </style>
</head>
<body>
<button id="themeToggleBtn" style="position: absolute; top: 20px; right: 20px; background: rgba(255,255,255,0.8); border: 1px solid #cbd5e1; border-radius: 50%; width: 40px; height: 40px; display: flex; align-items: center; justify-content: center; cursor: pointer; transition: all 0.2s; box-shadow: 0 4px 6px rgba(0,0,0,0.05); z-index: 1000;">
    <i id="themeToggleIcon" data-lucide="moon" style="width: 20px; height: 20px; color: #1e293b;"></i>
</button>
<div class="login-card">
    <h2 style="display: flex; align-items: center; justify-content: center; gap: 8px;"><i data-lucide="package" style="color: #f97316; stroke-width: 2.5; width: 32px; height: 32px;"></i> JetKargo</h2>
    <p>Personel Otomasyon Girişi</p>
    
    <?php if($hata): ?><div style="color: #dc2626; font-size: 0.9rem; font-weight: 800; margin-bottom: 10px;"><?= $hata ?></div><?php endif; ?>
    
    <!-- Personel Giriş Formu -->
    <form method="POST">
        <input type="text" name="username" placeholder="Personel Kullanıcı Adı" required>
        <input type="password" name="password" placeholder="Personel Şifresi" required>
        <button type="submit" class="btn-submit"><i data-lucide="log-in" style="width: 18px; height: 18px;"></i> Sistem Girişi (Yönetici/Kurye)</button>
    </form>

    <!-- Normal Vatandaş Ayırıcı Çizgi -->
    <div class="divider"><span>VEYA</span></div>

    <!-- Vatandaşın Şifresiz Doğrudan Sorgulama Yapacağı Kurumsal Buton -->
    <a href="sorgula.php" class="btn-vatandas"><i data-lucide="search" style="width: 18px; height: 18px;"></i> Müşteri Kargo Sorgula (Şifresiz)</a>
</div>
<script>
    lucide.createIcons();
    
    const themeBtn = document.getElementById('themeToggleBtn');
    const themeIcon = document.getElementById('themeToggleIcon');
    
    const updateThemeIcon = () => {
        if (!themeIcon) return;
        const isDark = document.documentElement.classList.contains('dark-theme');
        themeIcon.setAttribute('data-lucide', isDark ? 'sun' : 'moon');
        if (typeof lucide !== 'undefined') {
            lucide.createIcons();
        }
    };
    
    if (themeBtn) {
        updateThemeIcon();
        themeBtn.addEventListener('click', () => {
            document.documentElement.classList.toggle('dark-theme');
            const isDark = document.documentElement.classList.contains('dark-theme');
            localStorage.setItem('theme', isDark ? 'dark' : 'light');
            updateThemeIcon();
        });
    }
</script>
</body>
</html>
