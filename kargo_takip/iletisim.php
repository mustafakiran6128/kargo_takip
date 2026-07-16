<?php 
// 1. Veritabanı ve Güvenlikli Üst Menü Bağlantıları
include 'db.php';
include 'header.php';

$hata = ''; $basari = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $subject = trim($_POST['subject']);
    $message_text = trim($_POST['message_text']);
    $user_fullname = $_SESSION['fullname'];
    $user_role = $_SESSION['role'];

    if (empty($subject) || empty($message_text)) {
        $hata = "⚠️ Lütfen bildirim türünü ve mesajınızı boş bırakmayınız!";
    } else {
        $stmt = $db->prepare("INSERT INTO messages (user_fullname, user_role, subject, message_text) VALUES (?, ?, ?, ?)");
        if ($stmt->execute([$user_fullname, $user_role, $subject, $message_text])) {
            $basari = "✅ Bildiriminiz başarıyla sisteme kaydedildi.";
        } else {
            $hata = "❌ Bildirim gönderilirken teknik bir hata oluştu.";
        }
    }
}

$mesajlar = [];
if ($_SESSION['role'] === 'Admin') {
    $msg_stmt = $db->query("SELECT * FROM messages ORDER BY id DESC");
    $mesajlar = $msg_stmt->fetchAll();
}
?>

<!-- Sayfaya Özel Geliştirilmiş Üst Düzey UI/UX Stilleri -->
<style>
    .pro-card {
        background: #ffffff;
        border-radius: 20px;
        padding: 35px 30px;
        border: 1px solid #e2e8f0;
        box-shadow: 0 10px 30px rgba(15, 23, 42, 0.04);
    }
    .pro-input, .pro-select {
        border: 1px solid #cbd5e1 !important;
        border-radius: 12px !important;
        padding: 14px !important;
        background-color: #f8fafc !important;
        font-weight: 600;
        color: #0f172a;
        width: 100%;
        margin-top: 5px;
        outline: none;
        transition: all 0.2s;
    }
    .pro-input:focus, .pro-select:focus {
        border-color: #4f46e5 !important;
        background-color: #ffffff !important;
        box-shadow: 0 0 0 4px rgba(79, 70, 229, 0.1);
    }
    
    .btn-send {
        width: 100%;
        padding: 15px;
        background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
        color: #ffffff !important;
        border: none;
        border-radius: 12px;
        font-size: 1rem;
        font-weight: 700;
        cursor: pointer;
        margin-top: 15px;
        transition: all 0.2s;
    }
    .btn-send:hover {
        background: #334155;
        transform: translateY(-1px);
        box-shadow: 0 10px 15px -3px rgba(15, 23, 42, 0.15);
    }
    
    .btn-help {
        display: block;
        width: 100%;
        padding: 16px;
        background: linear-gradient(135deg, #f97316 0%, #ea580c 100%);
        color: #ffffff !important;
        text-decoration: none;
        text-align: center;
        border-radius: 12px;
        font-weight: 700;
        font-size: 1.05rem;
        margin-top: 15px;
        transition: all 0.2s;
        box-shadow: 0 4px 10px rgba(249, 115, 22, 0.2);
    }
    .btn-help:hover {
        transform: translateY(-1px);
        box-shadow: 0 10px 15px -3px rgba(249, 115, 22, 0.35);
    }
    
    .sm-grid {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 12px;
        margin-top: 10px;
    }
    .sm-item {
        padding: 12px;
        border-radius: 10px;
        font-size: 0.85rem;
        font-weight: 700;
        text-align: center;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        color: #334155;
    }
    .info-row {
        background: #f8fafc;
        padding: 16px;
        border-radius: 12px;
        border: 1px solid #e2e8f0;
        display: flex;
        align-items: center;
        gap: 15px;
        margin-top: 15px;
    }
</style>

<div class="page-header">
    <h1 class="page-title" style="font-size: 1.9rem; font-weight: 900; color: #1e293b; display: flex; align-items: center; gap: 10px;"><i data-lucide="help-circle" style="color: var(--primary); width: 28px; height: 28px;"></i> Öneri, Talep ve İletişim Merkezi</h1>
</div>

<!-- İki Kolonlu Şık Izgara Düzeni -->
<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap: 35px; align-items: start; margin-bottom: 40px;">
    
    <!-- 1. KUTU: Öneri ve Talep Gönderme Formu -->
    <div class="pro-card">
        <h3 style="margin-top: 0; margin-bottom: 8px; color: #1e293b; font-size: 1.3rem; font-weight: 800; display: flex; align-items: center; gap: 8px;"><i data-lucide="pen-tool" style="color: var(--primary); width: 22px; height: 22px;"></i> Öneri & Talep Bildirimi</h3>
        <p style="font-size: 0.85rem; color: var(--text-muted); margin-bottom: 25px;">Yönetim merkezine öneri veya hata bildirimlerinizi iletebilirsiniz.</p>
        
        <?php if($hata): ?> <div class="alert-modern alert-danger"><?= $hata ?></div> <?php endif; ?>
        <?php if($basari): ?> <div class="alert-modern alert-success"><?= $basari ?></div> <?php endif; ?>

        <form method="POST">
            <div class="form-group">
                <label style="font-weight: 700; color: #1e293b;">Bildirim Türü</label>
                <select name="subject" class="pro-select">
                    <option value="💡 Geliştirme Önerisi">💡 Geliştirme Önerisi</option>
                    <option value="🐛 Hata / Bug Bildirimi">🐛 Hata / Bug Bildirimi</option>
                    <option value="🏢 Şube / Talep Talebi">🏢 Şube / Talep Talebi</option>
                    <option value="❓ Genel Talep">❓ Genel Talep</option>
                </select>
            </div>
            
            <div class="form-group" style="margin-top:15px;">
                <label style="font-weight: 700; color: #1e293b;">Detaylı Açıklamanız</label>
                <textarea name="message_text" class="pro-input" rows="5" placeholder="Talebinizi buraya yazınız..." required style="resize: none;"></textarea>
            </div>
            
            <button type="submit" class="btn-send" style="display: flex; align-items: center; justify-content: center; gap: 8px;"><i data-lucide="send" style="width: 18px; height: 18px;"></i> Talebi Merkeze Gönder</button>
        </form>
    </div>

    <!-- 2. KUTU: Kurumsal İletişim Bilgileri -->
    <div class="pro-card">
        <h3 style="margin-top: 0; margin-bottom: 4px; color: #1e293b; font-size: 1.3rem; font-weight: 800; display: flex; align-items: center; gap: 8px;"><i data-lucide="phone-call" style="color: var(--neon-orange); width: 22px; height: 22px;"></i> Şirket İletişim Bilgileri</h3>
        <p style="font-size: 0.85rem; color: var(--text-muted); margin-bottom: 15px;">Genel Merkez kurumsal iletişim kanalları.</p>
        
        <div class="info-row" style="border-left: 5px solid #4f46e5;">
            <i data-lucide="phone" style="color: var(--primary); width: 24px; height: 24px; flex-shrink: 0;"></i>
            <div>
                <div style="font-size: 0.75rem; color: var(--text-muted); font-weight: 800;">MÜŞTERİ HİZMETLERİ</div>
                <div style="font-weight: 800; color: #1e293b;">444 0 999 / 0850 222 00 00</div>
            </div>
        </div>

        <div class="info-row" style="border-left: 5px solid #f97316;">
            <i data-lucide="map-pin" style="color: var(--neon-orange); width: 24px; height: 24px; flex-shrink: 0;"></i>
            <div>
                <div style="font-size: 0.75rem; color: var(--text-muted); font-weight: 800;">GENEL MERKEZ ADRESİ</div>
                <div style="font-weight: 700; color: #334155; font-size: 0.85rem;">Lojistik Plaza, No:144 Kadıköy / İstanbul</div>
            </div>
        </div>

        <div style="margin-top:15px;">
            <div style="font-size: 0.85rem; font-weight: 800; color: #1e293b; margin-bottom: 10px; display: flex; align-items: center; gap: 6px;"><i data-lucide="globe" style="width: 16px; height: 16px; color: var(--primary);"></i> Kurumsal Sosyal Medya</div>
            <div class="sm-grid">
                <div class="sm-item">Instagram</div>
                <div class="sm-item">Twitter (X)</div>
                <div class="sm-item">LinkedIn</div>
            </div>
        </div>

        <a href="sorgula.php" target="_blank" class="btn-help" style="display: flex; align-items: center; justify-content: center; gap: 8px;"><i data-lucide="help-circle" style="width: 18px; height: 18px;"></i> Yardıma mı İhtiyacınız Var? (Kargo Destek)</a>
    </div>
</div>

<!-- 3. BÖLÜM: Gelen Kutusu Listesi (Sadece Admin Görebilir) -->
<?php if ($_SESSION['role'] === 'Admin'): ?>
<div class="pro-card" style="max-height: 500px; overflow-y: auto; margin-bottom: 30px;">
    <h3 style="margin-top: 0; margin-bottom: 20px; color: #1e293b; font-size: 1.3rem; font-weight: 800; display: flex; align-items: center; gap: 8px;"><i data-lucide="inbox" style="color: var(--primary); width: 22px; height: 22px;"></i> Gelen Personel Talep & Önerileri (Yönetici Özel)</h3>
    <?php if (count($mesajlar) > 0): foreach($mesajlar as $m): ?>
        <div style="background: #ffffff; padding: 20px; border-radius: 12px; border: 1px solid #e2e8f0; border-left: 4px solid #4f46e5; margin-bottom: 15px;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                <span style="font-weight: 800; color: #1e293b; font-size: 1rem;"><?= htmlspecialchars($m['subject']) ?></span>
                <span style="font-size: 0.75rem; color: var(--text-muted); font-weight: 600;"><?= date('d.m.Y H:i', strtotime($m['created_at'])) ?></span>
            </div>
            <p style="font-size: 0.95rem; color: #475569; line-height: 1.6; margin: 0 0 12px 0; white-space: pre-line;"><?= htmlspecialchars($m['message_text']) ?></p>
            <div style="font-size: 0.75rem; color: #64748b; font-weight: bold; border-top: 1px dashed #e2e8f0; padding-top: 10px; display: flex; align-items: center; gap: 4px;">
                <i data-lucide="user" style="width: 12px; height: 12px;"></i> Gönderen Personel: <?= htmlspecialchars($m['user_fullname']) ?> (<?= $m['user_role'] ?>)
            </div>
        </div>
    <?php endforeach; else: ?>
        <div style="text-align: center; color: var(--text-muted); padding: 50px 0; font-weight: 600; display: flex; flex-direction: column; align-items: center; gap: 10px;">
            <i data-lucide="inbox" style="width: 32px; height: 32px; color: var(--text-muted);"></i> Henüz yeni bir bildirim bulunmamaktadır.
        </div>
    <?php endif; ?>
</div>
<?php endif; ?>

<?php 
include 'footer.php'; 
?>
