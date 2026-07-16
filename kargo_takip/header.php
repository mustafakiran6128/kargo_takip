<?php
if (session_status() === PHP_SESSION_NONE) { 
    session_start(); 
}
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}
$current_page = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>JetKargo | Yönetim Paneli</title>
    <!-- Google Fonts & Lucide Icons -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/lucide@latest"></script>
    <script>
        // Theme Initializer (Prevents light theme flash)
        if (localStorage.getItem('theme') === 'dark') {
            document.documentElement.classList.add('dark-theme');
        }
    </script>
    <style>
        :root {
            --bg-main: #f8fafc; 
            --box-bg: #ffffff;  
            --sidebar-bg: #0f172a; 
            --sidebar-hover: rgba(255, 255, 255, 0.05); 
            --neon-orange: #f97316; 
            --primary: #4f46e5;
            --primary-hover: #4338ca;
            --success: #10b981;
            --warning: #f59e0b;
            --info: #06b6d4;
            --danger: #ef4444;
            --text-dark: #0f172a;
            --text-muted: #64748b;
            --border-color: #e2e8f0;
        }
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, sans-serif; }
        body { 
            background: radial-gradient(circle at 0% 0%, rgba(99, 102, 241, 0.12) 0%, transparent 50%), 
                        radial-gradient(circle at 100% 0%, rgba(249, 115, 22, 0.1) 0%, transparent 50%), 
                        radial-gradient(circle at 50% 100%, rgba(16, 185, 129, 0.08) 0%, transparent 50%), 
                        #f1f5f9;
            color: var(--text-dark); 
            display: flex; 
            min-height: 100vh; 
            margin: 0; 
        }
        
        /* Sol Menü (Sidebar) */
        .sidebar { 
            width: 280px; 
            background-color: var(--sidebar-bg); 
            color: #fff; 
            padding: 30px 20px; 
            display: flex; 
            flex-direction: column; 
            position: fixed; 
            left: 0;
            top: 0;
            height: 100vh; 
            z-index: 100;
            box-shadow: 10px 0 30px rgba(0, 0, 0, 0.03);
            border-right: 1px solid rgba(255, 255, 255, 0.05);
        }
        
        .sidebar-brand { 
            font-size: 1.8rem; 
            font-weight: 800; 
            margin-bottom: 30px; 
            display: flex; 
            align-items: center; 
            gap: 12px; 
            color: #fff; 
            text-decoration: none; 
            padding-left: 5px;
        }
        .sidebar-brand span {
            background: linear-gradient(135deg, #ffffff 0%, var(--neon-orange) 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .user-profile-box {
            background: rgba(255, 255, 255, 0.03);
            padding: 16px; 
            border-radius: 14px; 
            border: 1px solid rgba(255, 255, 255, 0.05);
            margin-bottom: 25px;
        }
        
        .sidebar-menu { list-style: none; display: flex; flex-direction: column; gap: 8px; }
        
        .sidebar-link { 
            display: flex; 
            align-items: center; 
            gap: 12px; 
            padding: 14px 16px; 
            color: #94a3b8; 
            text-decoration: none; 
            border-radius: 12px; 
            font-weight: 600; 
            font-size: 0.95rem;
            position: relative;
            transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
        }
        .sidebar-link:hover { 
            background-color: var(--sidebar-hover); 
            color: #ffffff; 
            padding-left: 20px;
        }
        .sidebar-link.active {
            background-color: rgba(249, 115, 22, 0.1);
            color: var(--neon-orange);
        }
        .sidebar-link.active::before {
            content: ''; position: absolute; left: 0; top: 25%; height: 50%; width: 4px; background-color: var(--neon-orange); border-radius: 0 4px 4px 0;
        }
        
        /* Sol Menü İçindeki Takip Kutusu */
        .sb-track-card {
            background-color: rgba(255, 255, 255, 0.03); 
            color: #ffffff; 
            padding: 20px; 
            border-radius: 16px; 
            margin-top: auto; 
            border: 1px solid rgba(255, 255, 255, 0.08); 
            margin-bottom: 10px;
        }
        .sb-track-card input {
            width: 100%; 
            padding: 12px; 
            border: 1px solid rgba(255, 255, 255, 0.1); 
            border-radius: 10px; 
            font-size: 0.85rem; 
            margin-top: 10px; 
            background-color: rgba(255, 255, 255, 0.05); 
            color: #ffffff;
            font-weight: 600; 
            outline: none;
            transition: border-color 0.2s;
        }
        .sb-track-card input:focus {
            border-color: var(--neon-orange);
        }
        .sb-track-card .btn-sb-track {
            width: 100%; 
            padding: 12px; 
            background: linear-gradient(135deg, var(--neon-orange) 0%, #ea580c 100%); 
            color: white; 
            border: none; 
            border-radius: 10px; 
            font-weight: 700; 
            cursor: pointer; 
            text-align: center; 
            text-decoration: none; 
            display: block; 
            margin-top: 10px; 
            font-size: 0.9rem;
            transition: transform 0.2s, box-shadow 0.2s;
        }
        .sb-track-card .btn-sb-track:hover {
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(249, 115, 22, 0.2);
        }

        /* Sağ İçerik Alanı */
        .main-content { 
            flex: 1; 
            margin-left: 280px; 
            padding: 40px; 
            width: calc(100% - 280px); 
            box-sizing: border-box;
            background-color: var(--bg-main);
        }
        
        .page-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; }
        .page-title { font-size: 2rem; font-weight: 800; color: var(--text-dark); letter-spacing: -0.5px; }
        
        /* Rapor Kartları Grid */
        .stats-grid { 
            display: grid; 
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); 
            gap: 24px; 
            margin-bottom: 40px; 
            width: 100%;
        }
        .stat-card { 
            background: var(--box-bg); 
            padding: 24px; 
            border-radius: 20px; 
            border: 1px solid var(--border-color); 
            box-shadow: 0 4px 20px rgba(15, 23, 42, 0.03); 
            display: flex; 
            flex-direction: column; 
            justify-content: space-between; 
            position: relative; 
            overflow: hidden; 
            transition: transform 0.2s;
        }
        .stat-card:hover {
            transform: translateY(-2px);
        }
        .stat-card::before { content: ''; position: absolute; top: 0; left: 0; width: 5px; height: 100%; }
        .stat-card.c-total::before { background-color: var(--primary); }
        .stat-card.c-prep::before { background-color: var(--warning); }
        .stat-card.c-ship::before { background-color: var(--info); }
        .stat-card.c-del::before { background-color: var(--success); }
        .stat-card.c-today::before { background-color: var(--text-dark); }
        .stat-label { font-size: 0.85rem; color: var(--text-muted); font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; }
        .stat-value { font-size: 2.2rem; font-weight: 800; margin-top: 10px; color: var(--text-dark); }
        
        .content-card, .about-section { 
            background: rgba(255, 255, 255, 0.8) !important; 
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            padding: 35px; 
            border-radius: 20px; 
            border: 1px solid rgba(255, 255, 255, 0.5) !important; 
            box-shadow: 0 10px 30px rgba(15, 23, 42, 0.03) !important; 
            width: 100%; 
            box-sizing: border-box; 
        }

        /* --- MODERN FORM AND UTILITY STYLES --- */
        .btn-modern {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 12px 24px;
            font-size: 0.95rem;
            font-weight: 700;
            border-radius: 12px;
            border: none;
            cursor: pointer;
            transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
            text-decoration: none;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
        }
        .btn-modern.primary {
            background: linear-gradient(135deg, var(--primary) 0%, #3b82f6 100%);
            color: #ffffff !important;
        }
        .btn-modern.primary:hover {
            transform: translateY(-1px);
            box-shadow: 0 10px 15px -3px rgba(79, 70, 229, 0.3);
        }
        .btn-modern.secondary {
            background: #ffffff;
            color: var(--text-dark) !important;
            border: 1px solid var(--border-color);
        }
        .btn-modern.secondary:hover {
            background: #f1f5f9;
        }
        .btn-modern.danger {
            background: #ef4444;
            color: #ffffff !important;
        }
        .btn-modern.danger:hover {
            background: #dc2626;
            box-shadow: 0 10px 15px -3px rgba(239, 68, 68, 0.3);
        }

        .form-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 24px;
        }
        .form-group {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }
        .form-group.full-width {
            grid-column: span 2;
        }
        .form-group label {
            font-size: 0.85rem;
            font-weight: 700;
            color: var(--text-dark);
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .form-group input, .form-group select, .form-group textarea {
            width: 100%;
            padding: 14px 16px;
            border: 1px solid var(--border-color);
            border-radius: 12px;
            font-size: 0.95rem;
            font-weight: 500;
            color: var(--text-dark);
            background-color: #f8fafc;
            outline: none;
            transition: all 0.2s;
        }
        .form-group input:focus, .form-group select:focus, .form-group textarea:focus {
            border-color: var(--primary);
            background-color: #ffffff;
            box-shadow: 0 0 0 4px rgba(79, 70, 229, 0.1);
        }

        /* Modern Button Container */
        .btn-container {
            display: flex !important;
            flex-direction: row !important;
            justify-content: flex-end;
            align-items: center;
            gap: 12px;
            width: 100%;
        }

        .alert-modern {
            padding: 16px 20px;
            border-radius: 12px;
            font-size: 0.95rem;
            font-weight: 600;
            margin-bottom: 24px;
            border-left: 5px solid transparent;
        }
        .alert-modern.alert-danger {
            background-color: #fee2e2;
            color: #991b1b;
            border-left-color: var(--danger);
        }
        .alert-modern.alert-success {
            background-color: #d1fae5;
            color: #065f46;
            border-left-color: var(--success);
        }

        /* Badge styles */
        .badge-modern {
            display: inline-flex;
            align-items: center;
            padding: 6px 12px;
            border-radius: 50px;
            font-size: 0.8rem;
            font-weight: 700;
        }
        .badge-prep { background-color: #fef3c7; color: #d97706; }
        .badge-hub { background-color: #e0f2fe; color: #0284c7; }
        .badge-ship { background-color: #ecfeff; color: #0891b2; }
        .badge-del { background-color: #d1fae5; color: #059669; }

        /* --- GLOBAL DARK THEME STYLES --- */
        html.dark-theme {
            --bg-main: #0b0f19;
            --box-bg: rgba(30, 41, 59, 0.4);
            --sidebar-bg: #030712;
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
        html.dark-theme input, html.dark-theme select, html.dark-theme textarea {
            background-color: rgba(15, 23, 42, 0.6) !important;
            color: #f1f5f9 !important;
            border-color: rgba(255, 255, 255, 0.1) !important;
        }
        html.dark-theme input::placeholder {
            color: #64748b !important;
        }
        html.dark-theme .pro-table tbody tr {
            background-color: transparent !important;
            color: #f1f5f9 !important;
            border-bottom: 1px solid rgba(255, 255, 255, 0.06);
        }
        html.dark-theme .pro-table tbody tr:hover {
            background-color: rgba(255, 255, 255, 0.02) !important;
        }
        html.dark-theme .pro-table th {
            background: rgba(15, 23, 42, 0.5) !important;
            color: #f1f5f9 !important;
            border-bottom: 2px solid rgba(255, 255, 255, 0.1);
        }
        html.dark-theme .stat-value, 
        html.dark-theme .page-title,
        html.dark-theme h3,
        html.dark-theme strong,
        html.dark-theme .info-val {
            color: #f1f5f9 !important;
        }
        html.dark-theme .badge-prep { background-color: rgba(245, 158, 11, 0.2); color: #fbbf24; }
        html.dark-theme .badge-hub { background-color: rgba(2, 132, 199, 0.2); color: #38bdf8; }
        html.dark-theme .badge-ship { background-color: rgba(8, 145, 178, 0.2); color: #22d3ee; }
        html.dark-theme .badge-del { background-color: rgba(16, 185, 129, 0.2); color: #34d399; }
        html.dark-theme .pro-card, 
        html.dark-theme .about-section, 
        html.dark-theme .content-card, 
        html.dark-theme .sorgu-wrapper, 
        html.dark-theme .login-card {
            background: rgba(30, 41, 59, 0.55) !important;
            border-color: rgba(255, 255, 255, 0.08) !important;
        }
        html.dark-theme .calc-input, html.dark-theme #r_desi, html.dark-theme #r_price {
            background-color: rgba(15, 23, 42, 0.5) !important;
            color: #f1f5f9 !important;
        }
        html.dark-theme .divider span {
            background: #1e293b !important;
            color: #94a3b8 !important;
        }
    </style>
</head>
<body>

<aside class="sidebar">
    <a href="index.php" class="sidebar-brand"><i data-lucide="package" style="color: var(--neon-orange); stroke-width: 2.5; width: 28px; height: 28px;"></i> <span>JetKargo</span></a>
    
    <div class="user-profile-box" style="display: flex; justify-content: space-between; align-items: center; gap: 10px;">
        <div>
            <div style="font-size: 0.85rem; font-weight: 700; color: #fff;"><?= htmlspecialchars($_SESSION['fullname'] ?? 'Personel') ?></div>
            <div style="font-size: 0.7rem; color: var(--neon-orange); font-weight: bold; text-transform: uppercase; display: flex; align-items: center; gap: 4px; margin-top: 3px;">
                <i data-lucide="briefcase" style="width: 12px; height: 12px;"></i> <?= $_SESSION['role'] ?>
            </div>
        </div>
        <button id="themeToggleBtn" style="background: rgba(255,255,255,0.08); border: none; border-radius: 50%; width: 32px; height: 32px; display: flex; align-items: center; justify-content: center; color: #fff; cursor: pointer; transition: background 0.2s;">
            <i id="themeToggleIcon" data-lucide="moon" style="width: 16px; height: 16px;"></i>
        </button>
    </div>
    
    <ul class="sidebar-menu">
        <li><a href="index.php" class="sidebar-link <?= $current_page=='index.php'?'active':'' ?>"><i data-lucide="layout-dashboard" style="width: 18px; height: 18px;"></i> Dashboard</a></li>
        <li><a href="liste.php" class="sidebar-link <?= $current_page=='liste.php'?'active':'' ?>"><i data-lucide="clipboard-list" style="width: 18px; height: 18px;"></i> Kargo Listesi</a></li>
        <?php if ($_SESSION['role'] !== 'Kurye'): ?>
            <li><a href="ekle.php" class="sidebar-link <?= $current_page=='ekle.php'?'active':'' ?>"><i data-lucide="plus-circle" style="width: 18px; height: 18px;"></i> Yeni Kargo Ekle</a></li>
        <?php endif; ?>
        <li><a href="harita.php" class="sidebar-link <?= $current_page=='harita.php'?'active':'' ?>"><i data-lucide="map" style="width: 18px; height: 18px;"></i> Canlı Harita & Rota</a></li>
        <li><a href="teslimat.php" class="sidebar-link <?= $current_page=='teslimat.php'?'active':'' ?>"><i data-lucide="package-check" style="width: 18px; height: 18px;"></i> Kargo Teslim Et</a></li>
        <li><a href="iletisim.php" class="sidebar-link <?= $current_page=='iletisim.php'?'active':'' ?>"><i data-lucide="message-square-plus" style="width: 18px; height: 18px;"></i> Öneri ve Talep</a></li>
        <li><a href="logout.php" class="sidebar-link" style="color: #f43f5e; margin-top: 10px; background: rgba(244,63,94,0.03);"><i data-lucide="log-out" style="width: 18px; height: 18px;"></i> Güvenli Çıkış</a></li>
    </ul>

    <!-- Sol Panele Gömülen Hızlı Takip Alanı Alt Kısma İtildi -->
    <div class="sb-track-card">
        <div style="font-size: 0.85rem; font-weight: 800; color: #fff; display: flex; align-items: center; gap: 8px;"><i data-lucide="search" style="width: 16px; height: 16px; color: var(--neon-orange);"></i> Hızlı Gönderi Takibi</div>
        <input type="text" placeholder="Takip No Girin" readonly onclick="window.location.href='sorgula.php'" style="cursor:pointer;">
        <a href="sorgula.php" class="btn-sb-track">Sorgula</a>
    </div>
<script>
document.addEventListener('DOMContentLoaded', () => {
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
});
</script>
</aside>

<main class="main-content">
