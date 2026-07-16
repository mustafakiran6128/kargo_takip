<?php 
// 1. Veritabanı ve Güvenlikli Üst Menü Bağlantıları
include 'db.php';
include 'header.php';

// Güvenlik Kuralı: Kuryeler yeni kargo ekleme sayfasına erişemez, listeye fırlatılır
if ($_SESSION['role'] === 'Kurye') {
    header("Location: liste.php");
    exit;
}

$hata = ''; $basari = '';
$kuryeler = $db->query("SELECT id, fullname FROM users WHERE role = 'Kurye'")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $tracking_no   = trim($_POST['tracking_no']);
    $sender_name   = trim($_POST['sender_name']);
    $receiver_name = trim($_POST['receiver_name']);
    $phone         = trim($_POST['phone']);
    $address       = trim($_POST['address']);
    $cargo_type    = trim($_POST['cargo_type']);
    $delivery_date = $_POST['delivery_date'];
    $delivery_time = $_POST['delivery_time'];
    $status        = $_POST['status'];
    $desi          = intval($_POST['desi']);
    $price         = floatval($_POST['price']);
    $assigned_kurye_id = !empty($_POST['assigned_kurye_id']) ? intval($_POST['assigned_kurye_id']) : null;
    
    // Güvenlik için 4 Haneli Rastgele Teslimat Doğrulama Kodu (OTP) üretimi
    $delivery_code = (string)rand(1000, 9999);

    // İŞ KURALI 2: Telefon alanı boş bırakılamaz
    if (empty($phone)) {
        $hata = "<i data-lucide='alert-circle' style='width: 16px; height: 16px; display: inline-block; vertical-align: middle; margin-right: 4px;'></i> Telefon alanı boş bırakılamaz!";
    } 
    // İŞ KURALI 3: Teslimat tarihi geçmiş bir tarih olamaz
    elseif (strtotime($delivery_date) < strtotime(date('Y-m-d'))) {
        $hata = "<i data-lucide='alert-circle' style='width: 16px; height: 16px; display: inline-block; vertical-align: middle; margin-right: 4px;'></i> Teslim tarihi geçmiş bir tarih olamaz!";
    } 
    else {
        // İŞ KURALI 1: Aynı takip numarası sistemde ikinci kez girilemez (Mükerrer Kontrolü)
        $kontrol = $db->prepare("SELECT id FROM cargos WHERE tracking_no = ?");
        $kontrol->execute([$tracking_no]);
        
        if ($kontrol->rowCount() > 0) {
            $hata = "<i data-lucide='alert-circle' style='width: 16px; height: 16px; display: inline-block; vertical-align: middle; margin-right: 4px;'></i> Bu takip numarası zaten sistemde kayıtlı!";
        } else {
            
            // 📝 ÖZELLİK 2: Kelime Analizli Otomatik Şube Atama Algoritması
            $branch_name = "Merkez Dağıtım Şubesi"; // Eşleşme olmazsa atanacak varsayılan şube
            $lower_address = mb_strtolower($address, 'UTF-8');

            if (strpos($lower_address, 'kadıköy') !== false || strpos($lower_address, 'üsküdar') !== false || strpos($lower_address, 'ümraniye') !== false) {
                $branch_name = "İstanbul Anadolu Şubesi";
            } elseif (strpos($lower_address, 'beşiktaş') !== false || strpos($lower_address, 'şişli') !== false || strpos($lower_address, 'fatih') !== false) {
                $branch_name = "İstanbul Avrupa Şubesi";
            } elseif (strpos($lower_address, 'çankaya') !== false || strpos($lower_address, 'kızılay') !== false || strpos($lower_address, 'yenimahalle') !== false) {
                $branch_name = "Ankara Bölge Şubesi";
            } elseif (strpos($lower_address, 'izmir') !== false || strpos($lower_address, 'konak') !== false || strpos($lower_address, 'bornova') !== false) {
                $branch_name = "İzmir Ege Şubesi";
            }

            // 💾 PDO Prepared Statement Kullanılarak Güvenli Veritabanı Kaydı
            $sql = "INSERT INTO cargos (tracking_no, sender_name, receiver_name, phone, address, cargo_type, delivery_date, delivery_time, status, delivery_code, desi, price, branch_name, assigned_kurye_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            $stmt = $db->prepare($sql);
            
            if ($stmt->execute([$tracking_no, $sender_name, $receiver_name, $phone, $address, $cargo_type, $delivery_date, $delivery_time, $status, $delivery_code, $desi, $price, $branch_name, $assigned_kurye_id])) {
                
                $last_id = $db->lastInsertId();
                
                // 📊 ÖZELLİK 1: Yeni Kargo Yolculuğu Geçmiş Log İzini Otomatik Başlatma
                $log_stmt = $db->prepare("INSERT INTO cargo_logs (cargo_id, status_text, note) VALUES (?, ?, ?)");
                $log_stmt->execute([$last_id, $status, "Kargo gönderi kaydı sistemde ilk defa oluşturuldu. Sorumlu Şube: " . $branch_name]);

                // SMS Simülasyonu Kaydı
                if (!isset($_SESSION['simulated_notifications'])) {
                    $_SESSION['simulated_notifications'] = [];
                }
                $_SESSION['simulated_notifications'][] = [
                    'time' => date('H:i:s'),
                    'type' => 'SMS',
                    'to' => $phone,
                    'msg' => "JetKargo: Sayın " . $receiver_name . ", #" . $tracking_no . " nolu kargonuz kayda alındı. Teslimat Kodu (OTP): " . $delivery_code
                ];
                if (!empty($assigned_kurye_id)) {
                    $kurye_name = '';
                    foreach ($kuryeler as $k) {
                        if ($k['id'] == $assigned_kurye_id) { $kurye_name = $k['fullname']; break; }
                    }
                    $_SESSION['simulated_notifications'][] = [
                        'time' => date('H:i:s'),
                        'type' => 'SMS',
                        'to' => $phone,
                        'msg' => "JetKargo: Kargonuz kuryemiz " . $kurye_name . " isimli personele atanmıştır."
                    ];
                }

                $basari = "<span style='display:inline-flex; align-items:center; gap:6px; font-weight:700;'><i data-lucide='check-circle-2' style='width:18px; height:18px;'></i> Kargo başarıyla sisteme kayıt edildi!</span><br><span style='display:inline-flex; align-items:center; gap:6px; margin-top:8px;'><i data-lucide='key' style='width:16px; height:16px; color:var(--primary);'></i> <strong>Alıcı Teslimat Doğrulama Kodu (OTP): " . $delivery_code . "</strong></span><br><span style='display:inline-flex; align-items:center; gap:6px; margin-top:4px;'><i data-lucide='building-2' style='width:16px; height:16px; color:var(--neon-orange);'></i> <strong>Atanan Otomatik Şube: " . $branch_name . "</strong></span>";
            } else { 
                $hata = "<i data-lucide='alert-circle' style='width: 16px; height: 16px; display: inline-block; vertical-align: middle; margin-right: 4px;'></i> Kayıt işlemi sırasında beklenmedik bir veritabanı hatası oluştu."; 
            }
        }
    }
}
?>

<div class="page-header"><h1 class="page-title" style="display: flex; align-items: center; gap: 10px;"><i data-lucide="file-plus" style="color: var(--primary); width: 28px; height: 28px;"></i> Yeni Gönderi Kaydı</h1></div>

<div class="content-card">
    <?php if($hata): ?> <div class="alert-modern alert-danger"><?= $hata ?></div> <?php endif; ?>
    <?php if($basari): ?> <div class="alert-modern alert-success"><?= $basari ?></div> <?php endif; ?>
    
    <form method="POST" class="form-grid" id="cargoForm">
        <!-- Takip Numarası Girişi (Sistem otomatik olarak benzersiz 6 haneli sayı üretir) -->
        <div class="form-group"><label>Takip Numarası</label><input type="text" name="tracking_no" value="<?= rand(100000,999999) ?>" required style="font-weight:700;"></div>
        <div class="form-group"><label>Kargo Türü</label><input type="text" name="cargo_type" placeholder="Örn: Dosya, Koli, Paket" required></div>
        <div class="form-group"><label>Gönderici Adı Soyadı</label><input type="text" name="sender_name" required></div>
        <div class="form-group"><label>Alıcı Adı Soyadı</label><input type="text" name="receiver_name" required></div>
        <div class="form-group"><label>Alıcı Telefon Numarası</label><input type="text" name="phone" placeholder="05xx xxx xx xx" required></div>
        
        <div class="form-group" style="display:flex; gap:10px;">
            <div style="flex:1;"><label>Tahmini Teslim Tarihi</label><input type="date" name="delivery_date" value="<?= date('Y-m-d') ?>" min="<?= date('Y-m-d') ?>" required></div>
            <div style="flex:1;"><label>Saat</label><input type="time" name="delivery_time" value="17:00" required></div>
        </div>
        
        <!-- 📐 ÖZELLİK 3: Gerçek Zamanlı Desi & Fiyat Hesaplama Arayüzü (Yerel Çevrimdışı Mod) -->
        <div class="form-group full-width" style="background: rgba(180, 150, 120, 0.05); padding: 20px; border-radius: 12px; border: 1px dashed rgba(180, 150, 120, 0.4);">
            <label style="color: var(--primary); margin-bottom: 12px; display: flex; align-items: center; gap: 8px; font-weight:700;"><i data-lucide="ruler" style="width: 20px; height: 20px;"></i> Paket Ölçü ve Ücret Hesaplama Modülü</label>
            <div style="display: grid; grid-template-columns: repeat(5, 1fr); gap: 12px;">
                <div><label style="font-size:0.75rem; color:var(--text-muted);">En (cm)</label><input type="number" id="c_width" value="0" class="calc-input" min="0"></div>
                <div><label style="font-size:0.75rem; color:var(--text-muted);">Boy (cm)</label><input type="number" id="c_length" value="0" class="calc-input" min="0"></div>
                <div><label style="font-size:0.75rem; color:var(--text-muted);">Yükseklik (cm)</label><input type="number" id="c_height" value="0" class="calc-input" min="0"></div>
                <div><label style="font-size:0.75rem; font-weight:700;">Hesaplanan Desi</label><input type="number" name="desi" id="r_desi" value="0" readonly style="background:rgba(180, 150, 120, 0.1); font-weight:800; text-align:center;"></div>
                <div><label style="font-size:0.75rem; font-weight:700;">Maliyet (TL)</label><input type="number" step="0.01" name="price" id="r_price" value="0.00" readonly style="background:rgba(180, 150, 120, 0.1); font-weight:800; color:#16a34a; text-align:center;"></div>
            </div>
        </div>

        <div class="form-group full-width">
            <label>Teslimat Adresi (Yazılan ilçeye göre otomatik şube atanacaktır)</label>
            <textarea name="address" rows="3" placeholder="Örn: İsmet paşa mah. hürriyet cad. No:12 Kadıköy / İstanbul" required></textarea>
        </div>
        
        <div class="form-group full-width">
            <label>Atanacak Kurye (Opsiyonel)</label>
            <select name="assigned_kurye_id" style="cursor: pointer;">
                <option value="">Kurye Atama (Boş Bırakılabilir)</option>
                <?php foreach($kuryeler as $kurye): ?>
                    <option value="<?= $kurye['id'] ?>"><?= htmlspecialchars($kurye['fullname']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        
        <div class="form-group full-width"><label>Kargo Başlangıç Durumu</label>
            <select name="status" style="cursor: pointer;">
                <option value="Hazırlanıyor">🕒 Hazırlanıyor</option>
                <option value="Şubede">🏢 Şubede</option>
                <option value="Dağıtımda">🚚 Dağıtımda</option>
                <option value="Teslim Edildi">✅ Teslim Edildi</option>
            </select>
        </div>
        
        <div class="form-group full-width btn-container" style="border-top: 1px solid rgba(180, 150, 120, 0.2); padding-top: 20px; margin-top: 10px;">
            <button type="submit" class="btn-modern primary" style="background: linear-gradient(135deg, #ff8e53 0%, #ff5500 100%);"><i data-lucide="save" style="width: 18px; height: 18px;"></i> Gönderiyi Kaydet ve Başlat</button>
        </div>
    </form>
</div>

<!-- Anlık Çalışan JavaScript Matematiksel Desi Formülü Algoritması -->
<script>
const inputs = document.querySelectorAll('.calc-input');
inputs.forEach(input => {
    input.addEventListener('input', () => {
        let w = parseFloat(document.getElementById('c_width').value) || 0;
        let l = parseFloat(document.getElementById('c_length').value) || 0;
        let h = parseFloat(document.getElementById('c_height').value) || 0;
        
        // Uluslararası Lojistik Desi Standart Formülü: (En x Boy x Yükseklik) / 3000
        let desi = Math.ceil((w * l * h) / 3000);
        if(desi === 0 && (w > 0 || l > 0 || h > 0)) desi = 1;
        
        // Ticari Fiyatlandırma Kuralı: Desi başı 25 TL + 40 TL Taban Sabit Dağıtım Ücreti
        let price = desi > 0 ? (desi * 25) + 40 : 0;
        
        document.getElementById('r_desi').value = desi;
        document.getElementById('r_price').value = price.toFixed(2);
    });
});
</script>

<?php 
// 6. Ortak Alt Kapanış Parçası Bağlantısı
include 'footer.php'; 
?>
