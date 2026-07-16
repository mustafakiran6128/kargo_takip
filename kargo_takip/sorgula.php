<?php
// Güvenlik kodu doğrulaması için session başlatıyoruz
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
include 'db.php';

// Eğer session içinde bir güvenlik kodu yoksa rastgele 5 haneli bir kod üretelim
if (!isset($_SESSION['captcha_code'])) {
    $_SESSION['captcha_code'] = (string)rand(10000, 99999);
}

// "Yenile" butonuna basılırsa kodu değiştirmek için küçük bir logic
if (isset($_GET['action']) && $_GET['action'] == 'refresh') {
    $_SESSION['captcha_code'] = (string)rand(10000, 99999);
    header("Location: sorgula.php");
    exit;
}

$hata = ''; $kargo_sonuc = null; $feedback_success = ''; $feedback_error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action']) && $_POST['action'] === 'submit_feedback') {
        $cargo_id = intval($_POST['cargo_id']);
        $rating = intval($_POST['rating']);
        $comment = trim($_POST['comment']);
        
        $c_stmt = $db->prepare("SELECT * FROM cargos WHERE id = ? AND status = 'Teslim Edildi'");
        $c_stmt->execute([$cargo_id]);
        $c_chk = $c_stmt->fetch();
        
        if ($c_chk) {
            $f_check = $db->prepare("SELECT COUNT(*) FROM feedbacks WHERE cargo_id = ?");
            $f_check->execute([$cargo_id]);
            if ($f_check->fetchColumn() == 0) {
                $f_stmt = $db->prepare("INSERT INTO feedbacks (cargo_id, rating, comment) VALUES (?, ?, ?)");
                $f_stmt->execute([$cargo_id, $rating, $comment]);
                $feedback_success = "Değerlendirmeniz başarıyla gönderildi. Katkılarınız için teşekkür ederiz!";
            } else {
                $feedback_error = "Bu gönderi için zaten geri bildirim yapılmış.";
            }
        } else {
            $feedback_error = "Geçersiz kargo veya işlem.";
        }
        
        // Sonucu ekranda tutmak için kargoyu tekrar çekelim
        $tracking_no = trim($_POST['tracking_no']);
        $stmt = $db->prepare("SELECT * FROM cargos WHERE tracking_no = ?");
        $stmt->execute([$tracking_no]);
        $kargo_sonuc = $stmt->fetch();
        if ($kargo_sonuc) {
            $log_stmt = $db->prepare("SELECT * FROM cargo_logs WHERE cargo_id = ? ORDER BY id ASC");
            $log_stmt->execute([$kargo_sonuc['id']]);
            $kargo_gecmis = $log_stmt->fetchAll();
        }
    } else {
        $tracking_no = trim($_POST['tracking_no']);
        $security_code = trim($_POST['security_code']);

        // İş Kuralı ve Güvenlik Doğrulaması
        if ($security_code !== $_SESSION['captcha_code']) {
            $hata = "Girdiğiniz güvenlik kodu hatalı! Lütfen tekrar deneyiniz.";
            $_SESSION['captcha_code'] = (string)rand(10000, 99999);
        } else {
            $stmt = $db->prepare("SELECT * FROM cargos WHERE tracking_no = ?");
            $stmt->execute([$tracking_no]);
            $kargo_sonuc = $stmt->fetch();

            if (!$kargo_sonuc) {
                $hata = "Bu takip numarasına ait bir kargo bulunamadı. Lütfen numarayı kontrol ediniz.";
            } else {
                $log_stmt = $db->prepare("SELECT * FROM cargo_logs WHERE cargo_id = ? ORDER BY id ASC");
            $log_stmt->execute([$kargo_sonuc['id']]);
            $kargo_gecmis = $log_stmt->fetchAll();
            }
        }
        
        // Başarılı sorgulamadan sonra da kodu yenileyelim
        $_SESSION['captcha_code'] = (string)rand(10000, 99999);
    }
}

// Geri bildirim yapılıp yapılmadığını kontrol et
$already_has_feedback = false;
if ($kargo_sonuc && $kargo_sonuc['status'] === 'Teslim Edildi') {
    $f_stmt = $db->prepare("SELECT COUNT(*) FROM feedbacks WHERE cargo_id = ?");
    $f_stmt->execute([$kargo_sonuc['id']]);
    $already_has_feedback = ($f_stmt->fetchColumn() > 0);
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>JetKargo | Kargom Nerede?</title>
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
        :root {
            --primary: #4f46e5;
            --primary-hover: #4338ca;
            --danger: #ef4444;
            --success: #10b981;
            --text-dark: #0f172a;
            --text-muted: #64748b;
            --border: #e2e8f0;
            --bg-main: #f1f5f9;
        }
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, sans-serif; }
        body { 
            background: radial-gradient(circle at 0% 0%, rgba(99, 102, 241, 0.12) 0%, transparent 50%), 
                        radial-gradient(circle at 100% 0%, rgba(249, 115, 22, 0.1) 0%, transparent 50%), 
                        radial-gradient(circle at 50% 100%, rgba(16, 185, 129, 0.08) 0%, transparent 50%), 
                        #f1f5f9;
            color: var(--text-dark); 
            display: flex; 
            justify-content: center; 
            align-items: center; 
            min-height: 100vh; 
            padding: 20px; 
        }
        
        .sorgu-wrapper { 
            width: 100%; 
            max-width: 600px; 
            background: rgba(255, 255, 255, 0.8); 
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            padding: 45px 40px; 
            border-radius: 24px; 
            box-shadow: 0 20px 25px -5px rgba(0,0,0,0.03), 0 10px 10px -5px rgba(0,0,0,0.01); 
            border: 1px solid rgba(255, 255, 255, 0.5); 
            text-align: center; 
        }
        
        .logo-area { 
            font-size: 2.2rem; 
            font-weight: 800; 
            color: var(--primary); 
            margin-bottom: 12px; 
            display: inline-block; 
            text-decoration: none; 
            letter-spacing: -0.5px;
        }
        .title { font-size: 1.6rem; font-weight: 800; color: #0f172a; margin-bottom: 10px; letter-spacing: -0.5px; }
        .subtitle { font-size: 0.95rem; color: var(--text-muted); line-height: 1.6; margin-bottom: 35px; font-weight: 500; }
        
        .form-group { display: flex; align-items: center; margin-bottom: 24px; position: relative; text-align: left; gap: 16px; }
        .form-group label { width: 150px; font-size: 0.9rem; font-weight: 700; color: #334155; text-transform: uppercase; letter-spacing: 0.5px; }
        .form-control { 
            flex: 1; 
            padding: 14px 18px; 
            border: 1px solid var(--border); 
            border-radius: 12px; 
            font-size: 0.95rem; 
            font-weight: 500;
            background-color: #f8fafc; 
            outline: none; 
            transition: all 0.2s; 
        }
        .form-control:focus { border-color: var(--primary); background-color: #ffffff; box-shadow: 0 0 0 4px rgba(79, 70, 229, 0.1); }
        
        /* Güvenlik Kodu Alanı */
        .captcha-box { 
            background: #f8fafc; 
            padding: 12px 24px; 
            border-radius: 12px; 
            font-weight: 800; 
            font-size: 1.4rem; 
            letter-spacing: 6px; 
            color: #334155; 
            font-family: monospace; 
            user-select: none; 
            border: 1px dashed var(--border); 
            margin-right: 5px; 
        }
        .captcha-actions { display: flex; gap: 15px; align-items: center; }
        .captcha-btn { color: var(--primary); text-decoration: none; font-size: 0.9rem; font-weight: 700; display: inline-flex; align-items: center; gap: 4px; transition: color 0.2s; }
        .captcha-btn:hover { color: var(--primary-hover); text-decoration: underline; }

        /* Buton */
        .btn-submit { 
            width: 100%; 
            padding: 16px; 
            background-color: #ef4444; 
            color: #ffffff; 
            border: none; 
            border-radius: 12px; 
            font-size: 1rem; 
            font-weight: 700; 
            cursor: pointer; 
            transition: all 0.2s; 
            margin-top: 15px; 
            box-shadow: 0 4px 12px rgba(239, 68, 68, 0.2); 
        }
        .btn-submit:hover { 
            background-color: #dc2626; 
            transform: translateY(-1px);
            box-shadow: 0 8px 16px rgba(239, 68, 68, 0.3);
        }
        
        /* Bildirimler */
        .alert { padding: 16px 20px; border-radius: 12px; margin-bottom: 30px; font-size: 0.95rem; font-weight: 600; text-align: left; border-left: 5px solid transparent; }
        .alert-danger { background-color: #fee2e2; color: #991b1b; border-left-color: var(--danger); }
        
        /* Kargo Sonuç Kartı */
        .result-card { border: 1px solid var(--border); border-radius: 16px; margin-top: 35px; text-align: left; overflow: hidden; background: #ffffff; box-shadow: 0 4px 20px rgba(0,0,0,0.02); }
        .result-header { padding: 18px 24px; background: var(--primary); color: white; display: flex; justify-content: space-between; align-items: center; font-weight: 700; font-size: 1rem; }
        .result-body { padding: 24px; display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
        .info-item { display: flex; flex-direction: column; gap: 6px; }
        .info-label { font-size: 0.8rem; color: var(--text-muted); font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; }
        .info-val { font-size: 1rem; font-weight: 700; color: #0f172a; }
        
        /* Durum Çubuğu */
        .status-badge { padding: 6px 14px; border-radius: 50px; font-size: 0.8rem; font-weight: 800; display: inline-flex; align-items: center; }
        .s-Hazırlanıyor { background-color: #fef3c7; color: #d97706; }
        .s-Şubede { background-color: #e0f2fe; color: #0284c7; }
        .s-Dağıtımda { background-color: #ecfeff; color: #0891b2; }
        .s-Teslim_Edildi { background-color: #d1fae5; color: #059669; }

        /* Zaman Çizelgesi (Timeline) Stilleri */
        .timeline-card { border: 1px solid var(--border); border-radius: 16px; margin-top: 25px; text-align: left; background: #ffffff; box-shadow: 0 4px 20px rgba(0,0,0,0.02); padding: 24px; }
        .timeline-title { font-size: 1.1rem; font-weight: 800; color: #0f172a; margin-bottom: 20px; display: flex; align-items: center; gap: 8px; }
        .timeline-wrapper { position: relative; padding-left: 32px; border-left: 2px solid #e2e8f0; margin-left: 10px; }
        .timeline-item { position: relative; margin-bottom: 24px; }
        .timeline-item:last-child { margin-bottom: 0; }
        .timeline-dot { 
            position: absolute; 
            left: -42px; 
            top: 2px; 
            width: 18px; 
            height: 18px; 
            border-radius: 50%; 
            background: #ffffff; 
            border: 4px solid #cbd5e1; 
            transition: all 0.3s;
        }
        .timeline-item.active .timeline-dot {
            border-color: var(--primary);
            background: var(--primary);
            box-shadow: 0 0 0 4px rgba(79, 70, 229, 0.15);
        }
        .timeline-item.delivered .timeline-dot {
            border-color: var(--success);
            background: var(--success);
            box-shadow: 0 0 0 4px rgba(16, 185, 129, 0.15);
        }
        .timeline-content { display: flex; flex-direction: column; gap: 4px; }
        .timeline-status { font-size: 0.95rem; font-weight: 800; color: #1e293b; }
        .timeline-note { font-size: 0.85rem; color: var(--text-muted); font-weight: 500; }
        .timeline-time { font-size: 0.75rem; color: #94a3b8; font-weight: 700; }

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
        html.dark-theme .sorgu-wrapper {
            background: rgba(30, 41, 59, 0.55) !important;
            border-color: rgba(255, 255, 255, 0.08) !important;
            box-shadow: 0 20px 25px -5px rgba(0,0,0,0.3) !important;
        }
        html.dark-theme .sorgu-wrapper h2, 
        html.dark-theme .sorgu-wrapper p, 
        html.dark-theme .sorgu-wrapper label, 
        html.dark-theme .sorgu-wrapper span, 
        html.dark-theme .sorgu-wrapper strong,
        html.dark-theme .info-val {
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
        html.dark-theme .logo-area i {
            color: var(--primary) !important;
        }
        html.dark-theme .timeline-card {
            background: rgba(30, 41, 59, 0.55) !important;
            border-color: rgba(255, 255, 255, 0.08) !important;
        }
        html.dark-theme .timeline-status, 
        html.dark-theme .timeline-title {
            color: #f1f5f9 !important;
        }
        html.dark-theme #themeToggleBtn {
            background: rgba(30, 41, 59, 0.8) !important;
            border-color: rgba(255, 255, 255, 0.1) !important;
        }
        html.dark-theme #themeToggleBtn i {
            color: #fff !important;
        }
    </style>
</head>
<body>
<button id="themeToggleBtn" style="position: absolute; top: 20px; right: 20px; background: rgba(255,255,255,0.8); border: 1px solid #cbd5e1; border-radius: 50%; width: 40px; height: 40px; display: flex; align-items: center; justify-content: center; cursor: pointer; transition: all 0.2s; box-shadow: 0 4px 6px rgba(0,0,0,0.05); z-index: 1000;">
    <i id="themeToggleIcon" data-lucide="moon" style="width: 20px; height: 20px; color: #1e293b;"></i>
</button>

<div class="sorgu-wrapper">
    <a href="sorgula.php" class="logo-area" style="display: flex; align-items: center; justify-content: center; gap: 8px;"><i data-lucide="package" style="color: var(--primary); stroke-width: 2.5; width: 32px; height: 32px;"></i> JetKargo</a>
    <h2 class="title">Kargom Nerede?</h2>
    <p class="subtitle">Kargonuzu sorgulamak için Kargo Takip No / Sipariş Kodu ve Güvenlik Kodu bilgilerini girdikten sonra Sorgula butonuna tıklayabilirsiniz.</p>

    <?php if($hata): ?>
        <div class="alert alert-danger" style="display: flex; align-items: center; gap: 8px;"><i data-lucide="alert-circle" style="width: 18px; height: 18px;"></i> <?= $hata ?></div>
    <?php endif; ?>

    <form method="POST">
        <!-- Takip Numarası Girişi -->
        <div class="form-group">
            <label for="tracking_no">Kargo Takip No:</label>
            <input type="text" id="tracking_no" name="tracking_no" class="form-control" placeholder="Kargo Takip No / Sipariş Kodu" value="<?= isset($_POST['tracking_no']) ? htmlspecialchars($_POST['tracking_no']) : '' ?>" required>
        </div>

        <!-- Görseldeki Gibi Kod Gösterme Alanı -->
        <div class="form-group" style="margin-bottom: 25px;">
            <label></label>
            <div class="captcha-box"><?= $_SESSION['captcha_code'] ?></div>
            <div class="captcha-actions">
                <a href="sorgula.php?action=refresh" class="captcha-btn"><i data-lucide="refresh-cw" style="width: 14px; height: 14px;"></i> Yenile</a>
            </div>
        </div>

        <!-- Güvenlik Kodu Girişi -->
        <div class="form-group">
            <label for="security_code">Güvenlik Kodu:</label>
            <input type="text" id="security_code" name="security_code" class="form-control" placeholder="Kargonuzu takip etmek için yukarıdaki kodu girin" autocomplete="off" required>
        </div>

        <button type="submit" class="btn-submit">Sorgula</button>
    </form>

    <!-- Kargo Bulunduysa Sonuçları Göster -->
    <?php if($kargo_sonuc): ?>
        <div class="result-card">
            <div class="result-header">
                <span style="display: flex; align-items: center; gap: 8px;"><i data-lucide="package-check" style="width: 18px; height: 18px;"></i> Durum Detayları</span>
                <?php 
                    $badgeStyle = str_replace(' ', '_', $kargo_sonuc['status']); 
                ?>
                <span class="status-badge s-<?= $badgeStyle ?>"><?= $kargo_sonuc['status'] ?></span>
            </div>
            <div class="result-body">
                <div class="info-item"><span class="info-label">Takip No</span><span class="info-val">#<?= htmlspecialchars($kargo_sonuc['tracking_no']) ?></span></div>
                <div class="info-item"><span class="info-label">Kargo Türü</span><span class="info-val"><?= htmlspecialchars($kargo_sonuc['cargo_type']) ?></span></div>
                <div class="info-item"><span class="info-label">Gönderici</span><span class="info-val"><?= htmlspecialchars($kargo_sonuc['sender_name']) ?></span></div>
                <div class="info-item"><span class="info-label">Alıcı</span><span class="info-val"><?= htmlspecialchars($kargo_sonuc['receiver_name']) ?></span></div>
                <div class="info-item" style="grid-column: span 2;"><span class="info-label">Tahmini / Gerçekleşen Teslimat</span><span class="info-val"><?= $kargo_sonuc['delivery_date'] ?> - <?= $kargo_sonuc['delivery_time'] ?></span></div>
            </div>
        </div>

        <!-- Müşteri Geri Bildirim Puanlama Modülü -->
        <?php if ($kargo_sonuc['status'] === 'Teslim Edildi'): ?>
            <div class="timeline-card" style="margin-top: 25px;">
                <div class="timeline-title" style="margin-bottom: 12px; color: #1e293b; display: flex; align-items: center; gap: 8px;">
                    <i data-lucide="star" style="color: #f59e0b; width: 22px; height: 22px;"></i> Kurye & Hizmet Değerlendirme
                </div>
                
                <?php if ($feedback_success): ?>
                    <div style="background: rgba(16, 185, 129, 0.1); color: #059669; border: 1px solid rgba(16, 185, 129, 0.2); padding: 16px; border-radius: 12px; font-size: 0.85rem; font-weight: 700; text-align: center;">
                        <?= $feedback_success ?>
                    </div>
                <?php elseif ($already_has_feedback): ?>
                    <div style="background: rgba(241, 245, 249, 0.6); color: #64748b; border: 1px solid #e2e8f0; padding: 16px; border-radius: 12px; font-size: 0.85rem; font-weight: 600; text-align: center;">
                        <i data-lucide="check" style="width: 14px; height: 14px; vertical-align: middle; display: inline-block;"></i> Bu kargo teslimatı için değerlendirme zaten yapılmış. Teşekkürler!
                    </div>
                <?php else: ?>
                    <?php if ($feedback_error): ?>
                        <div style="background: rgba(239, 68, 68, 0.1); color: #dc2626; padding: 10px; border-radius: 10px; font-size: 0.8rem; font-weight: bold; margin-bottom: 10px; text-align: center;"><?= $feedback_error ?></div>
                    <?php endif; ?>
                    
                    <form method="POST" action="sorgula.php" style="margin: 0; display: flex; flex-direction: column; gap: 15px;">
                        <input type="hidden" name="action" value="submit_feedback">
                        <input type="hidden" name="cargo_id" value="<?= $kargo_sonuc['id'] ?>">
                        <input type="hidden" name="tracking_no" value="<?= htmlspecialchars($kargo_sonuc['tracking_no']) ?>">
                        
                        <div style="text-align: center; margin: 10px 0;">
                            <div style="font-size: 0.85rem; color: var(--text-muted); font-weight: 700; margin-bottom: 8px;">KURYEMİZE PUAN VERİN</div>
                            <div id="starRatingContainer" style="display: inline-flex; gap: 8px; justify-content: center;">
                                <i data-lucide="star" data-value="1" class="feedback-star" style="width: 28px; height: 28px; color: #cbd5e1; cursor: pointer; fill: none; transition: all 0.2s;"></i>
                                <i data-lucide="star" data-value="2" class="feedback-star" style="width: 28px; height: 28px; color: #cbd5e1; cursor: pointer; fill: none; transition: all 0.2s;"></i>
                                <i data-lucide="star" data-value="3" class="feedback-star" style="width: 28px; height: 28px; color: #cbd5e1; cursor: pointer; fill: none; transition: all 0.2s;"></i>
                                <i data-lucide="star" data-value="4" class="feedback-star" style="width: 28px; height: 28px; color: #cbd5e1; cursor: pointer; fill: none; transition: all 0.2s;"></i>
                                <i data-lucide="star" data-value="5" class="feedback-star" style="width: 28px; height: 28px; color: #cbd5e1; cursor: pointer; fill: none; transition: all 0.2s;"></i>
                            </div>
                            <input type="hidden" id="selectedRating" name="rating" value="5" required>
                        </div>
                        
                        <div class="form-group" style="text-align: left;">
                            <label style="font-size: 0.8rem; font-weight: 700;">Deneyiminizi Kısaca Yorumlayın (İsteğe Bağlı):</label>
                            <textarea name="comment" placeholder="Kuryemizin teslimat hızından ve davranışından memnun kaldınız mı? Yazın..." rows="3" style="width:100%; border:1px solid #cbd5e1; border-radius:12px; padding:12px; font-size:0.85rem; font-family:inherit; outline:none; resize: none;"></textarea>
                        </div>
                        
                        <button type="submit" class="btn-submit" style="margin: 0; padding: 12px; background: linear-gradient(135deg, #10b981 0%, #059669 100%);">Değerlendirmeyi Gönder</button>
                    </form>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <!-- Kargo Geçmişi / Yolculuk Zaman Çizelgesi -->
        <?php if(!empty($kargo_gecmis)): ?>
            <div class="timeline-card">
                <div class="timeline-title">
                    <i data-lucide="git-commit" style="color: var(--primary); width: 22px; height: 22px;"></i> Kargo Gönderi Yolculuk Akışı
                </div>
                <div class="timeline-wrapper">
                    <?php foreach($kargo_gecmis as $index => $log): 
                        $is_last = ($index === count($kargo_gecmis) - 1);
                        $item_class = 'timeline-item';
                        if ($is_last) {
                            $item_class .= ($log['status_text'] === 'Teslim Edildi') ? ' delivered' : ' active';
                        }
                    ?>
                        <div class="<?= $item_class ?>">
                            <div class="timeline-dot"></div>
                            <div class="timeline-content">
                                <div class="timeline-status"><?= htmlspecialchars($log['status_text']) ?></div>
                                <div class="timeline-note"><?= htmlspecialchars($log['note']) ?></div>
                                <div class="timeline-time"><?= date('d.m.Y - H:i', strtotime($log['created_at'])) ?></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>
    <?php endif; ?>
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

    // Yıldız Değerlendirme JavaScript Dinamikleri
    const stars = document.querySelectorAll('.feedback-star');
    const ratingInput = document.getElementById('selectedRating');
    
    if (stars.length > 0 && ratingInput) {
        const highlightStars = (rating) => {
            stars.forEach(star => {
                const val = parseInt(star.getAttribute('data-value'));
                if (val <= rating) {
                    star.style.color = '#f59e0b';
                    star.style.fill = '#f59e0b';
                } else {
                    star.style.color = '#cbd5e1';
                    star.style.fill = 'none';
                }
            });
        };
        
        highlightStars(5); // Varsayılan 5 yıldız seçili başlasın
        
        stars.forEach(star => {
            star.addEventListener('click', () => {
                const rating = parseInt(star.getAttribute('data-value'));
                ratingInput.value = rating;
                highlightStars(rating);
            });
            
            star.addEventListener('mouseover', () => {
                const rating = parseInt(star.getAttribute('data-value'));
                highlightStars(rating);
            });
        });
        
        const ratingContainer = document.getElementById('starRatingContainer');
        if (ratingContainer) {
            ratingContainer.addEventListener('mouseleave', () => {
                highlightStars(parseInt(ratingInput.value));
            });
        }
    }
</script>
</body>
</html>
