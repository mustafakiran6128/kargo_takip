<?php 
// 1. Veritabanı ve Güvenlikli Üst Menü Bağlantıları
include 'db.php';
include 'header.php';

$hata = ''; $basari = '';

// Kargo Teslimat İşlemini (POST) Yönetelim
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'deliver') {
    $cargo_id = intval($_POST['cargo_id']);
    $otp_code = trim($_POST['otp_code']);
    
    // Kargo detaylarını çekelim
    $c_stmt = $db->prepare("SELECT * FROM cargos WHERE id = ?");
    $c_stmt->execute([$cargo_id]);
    $c_item = $c_stmt->fetch();
    
    if ($c_item) {
        // Müşteri OTP Kodu Eşleşme Kontrolü
        if ($otp_code === $c_item['delivery_code']) {
            // Durumu 'Teslim Edildi' yapalım
            $up_stmt = $db->prepare("UPDATE cargos SET status = 'Teslim Edildi' WHERE id = ?");
            if ($up_stmt->execute([$cargo_id])) {
                // Yolculuk Geçmişine Log Yazalım
                $log_stmt = $db->prepare("INSERT INTO cargo_logs (cargo_id, status_text, note) VALUES (?, ?, ?)");
                $log_stmt->execute([$cargo_id, 'Teslim Edildi', "Kargo, kurye " . $_SESSION['fullname'] . " tarafından OTP doğrulamasıyla teslim edildi."]);
                
                // SMS Simülasyonu Kaydı
                if (!isset($_SESSION['simulated_notifications'])) {
                    $_SESSION['simulated_notifications'] = [];
                }
                $_SESSION['simulated_notifications'][] = [
                    'time' => date('H:i:s'),
                    'type' => 'SMS',
                    'to' => $c_item['phone'],
                    'msg' => "JetKargo: Sayın " . $c_item['receiver_name'] . ", #" . $c_item['tracking_no'] . " nolu kargonuz kuryemiz tarafından başarıyla teslim edilmiştir. Teşekkür ederiz."
                ];
                
                $basari = "Tebrikler! Kargo #" . $c_item['tracking_no'] . " başarıyla teslim edildi.";
            } else {
                $hata = "Güncelleme sırasında bir veritabanı hatası oluştu.";
            }
        } else {
            $hata = "Hatalı Doğrulama Kodu (OTP)! Kargo #" . $c_item['tracking_no'] . " teslimatı onaylanamadı.";
        }
    } else {
        $hata = "Belirtilen kargo kaydı sistemde bulunamadı.";
    }
}

// Dağıtımdaki kargoları listeleyelim (Kurye ise sadece kendi kargoları)
$role = $_SESSION['role'];
$user_id = $_SESSION['user_id'];

if ($role === 'Kurye') {
    $query = "SELECT * FROM cargos WHERE status = 'Dağıtımda' AND assigned_kurye_id = ? ORDER BY id DESC";
    $stmt = $db->prepare($query);
    $stmt->execute([$user_id]);
} else {
    $query = "SELECT * FROM cargos WHERE status = 'Dağıtımda' ORDER BY id DESC";
    $stmt = $db->prepare($query);
    $stmt->execute();
}

$cargolar = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<script src="https://unpkg.com/html5-qrcode"></script>

<div class="page-header" style="margin-top: 0; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 15px; border-bottom: 1px solid rgba(0,0,0,0.05); padding-bottom: 15px; margin-bottom: 25px;">
    <h1 class="page-title" style="display: flex; align-items: center; gap: 10px; margin: 0;"><i data-lucide="package-check" style="color: var(--primary); width: 28px; height: 28px;"></i> Kargo Teslimatı ve OTP Doğrulama</h1>
    
    <button type="button" class="btn-modern primary" onclick="acQrKamera()" style="display: inline-flex; align-items: center; gap: 8px; background: linear-gradient(135deg, var(--primary) 0%, #3b82f6 100%);">
        <i data-lucide="qr-code" style="width: 18px; height: 18px;"></i> Kamerayla QR/Barkod Tara
    </button>
</div>

<!-- QR Okuyucu Canlı Tarama Penceresi -->
<div id="qrReaderContainer" style="display: none; margin-bottom: 25px; background: rgba(255, 255, 255, 0.8); backdrop-filter: blur(12px); -webkit-backdrop-filter: blur(12px); border: 1px solid rgba(255,255,255,0.5); border-radius: 16px; padding: 25px; text-align: center; box-shadow: 0 10px 30px rgba(0,0,0,0.03);">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px;">
        <h4 style="margin:0; font-size:1.05rem; font-weight:800; display:flex; align-items:center; gap:8px; color: var(--text-dark);"><i data-lucide="scan-line" style="color:var(--primary); animation: pulse 2s infinite;"></i> Canlı Kargo Etiketi Tarayıcı</h4>
        <button type="button" class="btn-modern secondary" onclick="kapatQrKamera()" style="padding: 6px 12px; font-size: 0.8rem; border-radius: 6px;">Kapat</button>
    </div>
    <div id="reader" style="width: 100%; max-width: 480px; margin: 0 auto; border-radius: 12px; overflow: hidden; border: 1px solid #cbd5e1;"></div>
    <p style="font-size: 0.8rem; color: var(--text-muted); margin-top: 10px;">Lütfen kargo etiketindeki QR kodu kamera kadrajının ortasına getirin.</p>
</div>

<?php if($hata): ?> <div class="alert-modern alert-danger" style="display: flex; align-items: center; gap: 8px;"><i data-lucide="alert-circle" style="width: 18px; height: 18px;"></i> <?= $hata ?></div> <?php endif; ?>
<?php if($basari): ?> <div class="alert-modern alert-success" style="display: flex; align-items: center; gap: 8px;"><i data-lucide="check-circle-2" style="width: 18px; height: 18px;"></i> <?= $basari ?></div> <?php endif; ?>

<!-- Kargo Dağıtım Listesi Grid -->
<?php if (count($cargolar) > 0): ?>
    <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(350px, 1fr)); gap: 20px; margin-bottom: 40px;">
        <?php foreach ($cargolar as $c): ?>
            <div class="pro-card" style="padding: 24px; border-radius: 16px; display: flex; flex-direction: column; justify-content: space-between; height: 100%;">
                <div>
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px; border-bottom: 1px solid #e2e8f0; padding-bottom: 8px;">
                        <span style="font-weight: 800; font-size: 1.05rem; color: #1e293b;">#<?= htmlspecialchars($c['tracking_no']) ?></span>
                        <span class="badge-modern badge-ship"><?= htmlspecialchars($c['status']) ?></span>
                    </div>
                    
                    <div style="display: flex; flex-direction: column; gap: 8px; font-size: 0.9rem; color: #475569; margin-bottom: 18px;">
                        <div style="display: flex; align-items: center; gap: 6px;"><i data-lucide="user" style="width: 16px; height: 16px; color: var(--primary);"></i> <strong>Alıcı:</strong> <?= htmlspecialchars($c['receiver_name']) ?></div>
                        <div style="display: flex; align-items: center; gap: 6px;"><i data-lucide="phone" style="width: 16px; height: 16px; color: var(--primary);"></i> <strong>Telefon:</strong> <?= htmlspecialchars($c['phone']) ?></div>
                        <div style="display: flex; align-items: start; gap: 6px;"><i data-lucide="map-pin" style="width: 16px; height: 16px; color: var(--neon-orange); margin-top: 2px;"></i> <div><strong>Adres:</strong> <?= htmlspecialchars($c['address']) ?></div></div>
                        <div style="display: flex; align-items: center; gap: 6px;"><i data-lucide="building-2" style="width: 16px; height: 16px; color: var(--neon-orange);"></i> <strong>Sorumlu Birim:</strong> <?= htmlspecialchars($c['branch_name']) ?></div>
                    </div>
                </div>
                
                <button type="button" class="btn-modern primary" onclick="acTeslimatModal(<?= $c['id'] ?>, '<?= htmlspecialchars($c['tracking_no']) ?>', '<?= htmlspecialchars($c['delivery_code']) ?>')" style="width: 100%;"><i data-lucide="key" style="width: 16px; height: 16px;"></i> Teslimatı Tamamla</button>
            </div>
        <?php endforeach; ?>
    </div>
<?php else: ?>
    <!-- Boş Durum Paneli -->
    <div class="content-card" style="text-align: center; padding: 60px 40px; display: flex; flex-direction: column; align-items: center; gap: 15px; border-radius: 16px; margin-bottom: 40px;">
        <div style="width: 64px; height: 64px; border-radius: 50%; background: rgba(16, 185, 129, 0.1); display: flex; align-items: center; justify-content: center; color: #10b981; margin-bottom: 5px;">
            <i data-lucide="check-circle-2" style="width: 36px; height: 36px;"></i>
        </div>
        <h3 style="margin: 0; color: #1e293b; font-size: 1.3rem; font-weight: 800;">Dağıtımda Kargo Bulunmuyor!</h3>
        <p style="margin: 0; color: var(--text-muted); font-size: 0.95rem; max-width: 450px;">
            Şu anda size veya şubenize atanmış dağıtımda olan herhangi bir kargo dökümü bulunmamaktadır. Harika iş çıkardınız!
        </p>
    </div>
<?php endif; ?>

<!-- OTP DOĞRULAMA MODALI -->
<div class="pro-modal-overlay" id="teslimatModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(15, 23, 42, 0.3); backdrop-filter: blur(8px); display: flex; align-items: center; justify-content: center; z-index: 1000;">
    <div class="pro-card" style="width: 420px; padding: 35px 30px; text-align: center; border-radius: 20px; box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25); border: 1px solid #e2e8f0; background: #ffffff;">
        <div style="margin-bottom: 15px; display: flex; justify-content: center;"><i data-lucide="key" style="color: var(--primary); width: 48px; height: 48px;"></i></div>
        <h3 style="font-size: 1.25rem; font-weight: 800; color: #1e293b; margin-bottom: 8px;">Kargo Teslimatı Onayı</h3>
        <p style="color: #64748b; font-size: 0.85rem; margin-bottom: 20px; line-height: 1.5;">
            <strong id="modalKargoNo" style="color: #1e293b;"></strong> numaralı gönderiyi teslim etmek için müşterinin telefonundaki 4 haneli kodu girin.
        </p>
        
        <form method="POST" action="teslimat.php">
            <input type="hidden" name="action" value="deliver">
            <input type="hidden" name="cargo_id" id="modalCargoId">
            
            <div class="form-group" style="margin-bottom: 20px; align-items: center;">
                <input type="text" name="otp_code" placeholder="4 Haneli OTP Kodu" maxlength="4" required style="font-size: 1.3rem; tracking: 6px; text-align: center; font-weight: 800; max-width: 220px; border: 2px solid #e2e8f0; border-radius: 12px;">
                <span style="font-size: 0.75rem; color: #64748b; margin-top: 6px;">(Test Amaçlı Sistemdeki Kod: <strong id="modalTestKod" style="color: var(--primary);"></strong>)</span>
            </div>
            
            <div style="display: flex; gap: 12px; justify-content: center; border-top: 1px solid #e2e8f0; padding-top: 20px;">
                <button type="button" class="btn-modern secondary" onclick="kapatTeslimatModal()" style="padding: 10px 20px; border-radius: 8px;">Vazgeç</button>
                <button type="submit" class="btn-modern primary" style="padding: 10px 20px; border-radius: 8px;">Kodu Doğrula ve Teslim Et</button>
            </div>
        </form>
    </div>
</div>

<script>
let html5QrcodeScanner = null;

function acQrKamera() {
    const qrDiv = document.getElementById('qrReaderContainer');
    qrDiv.style.display = 'block';
    
    // Tarayıcıyı başlatalım
    html5QrcodeScanner = new Html5Qrcode("reader");
    const config = { fps: 15, qrbox: { width: 250, height: 250 } };
    
    html5QrcodeScanner.start(
        { facingMode: "environment" }, 
        config,
        (decodedText, decodedResult) => {
            // QR Kod taranıp metin elde edildiğinde:
            kapatQrKamera();
            
            const trackingNo = decodedText.trim();
            let found = false;
            
            // Sayfadaki kargo kartlarını tarayıp eşleşeni arayalım
            const cards = document.querySelectorAll('.pro-card');
            cards.forEach(card => {
                const headerSpan = card.querySelector('span');
                if (headerSpan) {
                    const headerText = headerSpan.innerText; // Örn: "#123456"
                    if (headerText.includes(trackingNo)) {
                        found = true;
                        const btn = card.querySelector('button');
                        if (btn) {
                            btn.click(); // Teslim et modali tetiğini çalıştır!
                        }
                    }
                }
            });
            
            if (!found) {
                alert("Bilgi: TRK-" + trackingNo + " nolu kargo dağıtım listenizde bulunmuyor.");
            }
        },
        (errorMessage) => {
            // Hatalar arka planda sessizce yutulur
        }
    ).catch(err => {
        alert("Kamera bağlantı hatası: Kamera izni verilmemiş olabilir.");
        qrDiv.style.display = 'none';
    });
}

function kapatQrKamera() {
    const qrDiv = document.getElementById('qrReaderContainer');
    qrDiv.style.display = 'none';
    if (html5QrcodeScanner) {
        html5QrcodeScanner.stop().then(() => {
            html5QrcodeScanner = null;
        }).catch(err => {
            html5QrcodeScanner = null;
        });
    }
}

// Teslimat Modalı Tetikleyici Fonksiyon
function acTeslimatModal(id, trackingNo, testOtp) {
    document.getElementById('modalCargoId').value = id;
    document.getElementById('modalKargoNo').innerText = '#' + trackingNo;
    document.getElementById('modalTestKod').innerText = testOtp;
    
    const modal = document.getElementById('teslimatModal');
    modal.style.display = 'flex';
}

function kapatTeslimatModal() {
    const modal = document.getElementById('teslimatModal');
    modal.style.display = 'none';
}

// Modal dışına tıklandığında modalı kapat
window.onclick = function(event) {
    const modal = document.getElementById('teslimatModal');
    if (event.target == modal) {
        modal.style.display = 'none';
    }
}
</script>

<?php 
include 'footer.php';
?>
