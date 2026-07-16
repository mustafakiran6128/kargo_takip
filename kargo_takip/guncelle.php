<?php 
include 'db.php';
include 'header.php';

$id = $_GET['id'] ?? null;
if(!$id) { header("Location: liste.php"); exit; }

$stmt = $db->prepare("SELECT * FROM cargos WHERE id = ?");
$stmt->execute([$id]);
$kargo = $stmt->fetch();
if(!$kargo) { die("Kargo bulunamadı."); }

$hata = ''; $basari = '';
$kuryeler = $db->query("SELECT id, fullname FROM users WHERE role = 'Kurye'")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $sender_name = trim($_POST['sender_name']);
    $receiver_name = trim($_POST['receiver_name']);
    $phone = trim($_POST['phone']);
    $address = trim($_POST['address']);
    $cargo_type = trim($_POST['cargo_type']);
    $delivery_date = $_POST['delivery_date'];
    $delivery_time = $_POST['delivery_time'];
    $status = $_POST['status'];
    $assigned_kurye_id = !empty($_POST['assigned_kurye_id']) ? intval($_POST['assigned_kurye_id']) : null;
    
    // Güvenlik Doğrulaması: Durum teslim edildiyse OTP kodunu kontrol et
    if ($status === 'Teslim Edildi' && isset($_POST['otp_check'])) {
        $entered_otp = trim($_POST['otp_check']);
        if ($entered_otp !== $kargo['delivery_code']) {
            $hata = "<i data-lucide='alert-circle' style='width: 16px; height: 16px; display: inline-block; vertical-align: middle; margin-right: 4px;'></i> Teslimat doğrulama kodu (OTP) geçersiz! Durum güncellenemedi.";
            $status = $kargo['status']; // Eski durumuna geri çekiyoruz koruma amaçlı
        }
    }

    if (empty($phone)) {
        $hata = "<i data-lucide='alert-circle' style='width: 16px; height: 16px; display: inline-block; vertical-align: middle; margin-right: 4px;'></i> Telefon alanı boş bırakılamaz!";
    } elseif(empty($hata)) {
        $sql = "UPDATE cargos SET sender_name=?, receiver_name=?, phone=?, address=?, cargo_type=?, delivery_date=?, delivery_time=?, status=?, assigned_kurye_id=? WHERE id=?";
        $updateStmt = $db->prepare($sql);
        if($updateStmt->execute([$sender_name, $receiver_name, $phone, $address, $cargo_type, $delivery_date, $delivery_time, $status, $assigned_kurye_id, $id])) {
            
            // 📊 Dinamik Yolculuk Geçmiş Log İzini Güncelleme
            if ($status !== $kargo['status']) {
                $log_stmt = $db->prepare("INSERT INTO cargo_logs (cargo_id, status_text, note) VALUES (?, ?, ?)");
                $log_stmt->execute([$id, $status, "Kargo durumu güncellendi: " . $kargo['status'] . " -> " . $status]);
            }
            if (intval($assigned_kurye_id) !== intval($kargo['assigned_kurye_id'])) {
                $log_stmt = $db->prepare("INSERT INTO cargo_logs (cargo_id, status_text, note) VALUES (?, ?, ?)");
                if (!empty($assigned_kurye_id)) {
                    $kurye_name = $db->query("SELECT fullname FROM users WHERE id = " . intval($assigned_kurye_id))->fetchColumn();
                    $log_stmt->execute([$id, $status, "Kargo teslimatı için kurye atandı: " . $kurye_name]);
                } else {
                    $log_stmt->execute([$id, $status, "Kargo kurye ataması kaldırıldı."]);
                }
            }
            if ($status === $kargo['status'] && intval($assigned_kurye_id) === intval($kargo['assigned_kurye_id'])) {
                $log_stmt = $db->prepare("INSERT INTO cargo_logs (cargo_id, status_text, note) VALUES (?, ?, ?)");
                $log_stmt->execute([$id, $status, "Kargo gönderi detayları güncellendi."]);
            }

            // SMS Simülasyonu Kaydı
            if (!isset($_SESSION['simulated_notifications'])) {
                $_SESSION['simulated_notifications'] = [];
            }
            if ($status !== $kargo['status']) {
                $_SESSION['simulated_notifications'][] = [
                    'time' => date('H:i:s'),
                    'type' => 'SMS',
                    'to' => $phone,
                    'msg' => "JetKargo: Sayın " . $receiver_name . ", #" . $kargo['tracking_no'] . " nolu kargonuzun durumu '" . $status . "' olarak güncellenmiştir."
                ];
            }
            if (intval($assigned_kurye_id) !== intval($kargo['assigned_kurye_id']) && !empty($assigned_kurye_id)) {
                $kurye_name = $db->query("SELECT fullname FROM users WHERE id = " . intval($assigned_kurye_id))->fetchColumn();
                $_SESSION['simulated_notifications'][] = [
                    'time' => date('H:i:s'),
                    'type' => 'SMS',
                    'to' => $phone,
                    'msg' => "JetKargo: Sayın " . $receiver_name . ", #" . $kargo['tracking_no'] . " nolu kargonuz kuryemiz " . $kurye_name . " tarafından teslim edilmek üzere teslim alınmıştır."
                ];
            }

            $basari = "<span style='display:inline-flex; align-items:center; gap:6px;'><i data-lucide='check-circle-2' style='width:18px; height:18px;'></i> Kargo başarıyla güncellendi!</span>";
            $stmt->execute([$id]); $kargo = $stmt->fetch();
        }
    }
}
?>

<div style="max-width: 800px; margin: 0 auto; padding-top: 10px;">
    <div class="page-header" style="margin-bottom: 20px;">
        <h1 class="page-title" style="display: flex; align-items: center; gap: 10px;"><i data-lucide="settings" style="color: var(--primary); width: 28px; height: 28px;"></i> Kargo Düzenle <span style="color: var(--text-muted); font-size: 1.1rem; font-weight: 500; margin-left: 10px;">(Takip No: #<?= $kargo['tracking_no'] ?>)</span></h1>
    </div>

    <div class="content-card" style="padding: 35px; border-radius: 16px;">
        <?php if($hata): ?> <div class="alert-modern alert-danger"><?= $hata ?></div> <?php endif; ?>
        <?php if($basari): ?> <div class="alert-modern alert-success"><?= $basari ?></div> <?php endif; ?>
        
        <form method="POST" class="form-grid" id="updateForm">
            <div class="form-group"><label>Kargo Türü</label><input type="text" name="cargo_type" value="<?= htmlspecialchars($kargo['cargo_type']) ?>" required></div>
            <div class="form-group"><label>Alıcı Telefon Numarası</label><input type="text" name="phone" value="<?= htmlspecialchars($kargo['phone']) ?>" required></div>
            <div class="form-group"><label>Gönderici Adı Soyadı</label><input type="text" name="sender_name" value="<?= htmlspecialchars($kargo['sender_name']) ?>" required></div>
            <div class="form-group"><label>Alıcı Adı Soyadı</label><input type="text" name="receiver_name" value="<?= htmlspecialchars($kargo['receiver_name']) ?>" required></div>
            <div class="form-group"><label>Teslim Tarihi</label><input type="date" name="delivery_date" value="<?= $kargo['delivery_date'] ?>" required></div>
            <div class="form-group"><label>Teslim Saati</label><input type="time" name="delivery_time" value="<?= $kargo['delivery_time'] ?>" required></div>
            <div class="form-group full-width"><label>Teslimat Adresi</label><textarea name="address" rows="3" required><?= htmlspecialchars($kargo['address']) ?></textarea></div>
            
            <div class="form-group full-width">
                <label>Atanacak Kurye (Opsiyonel)</label>
                <select name="assigned_kurye_id" style="cursor: pointer;">
                    <option value="">Kurye Atama (Boş Bırakılabilir)</option>
                    <?php foreach($kuryeler as $kurye): ?>
                        <option value="<?= $kurye['id'] ?>" <?= $kargo['assigned_kurye_id'] == $kurye['id'] ? 'selected' : '' ?>><?= htmlspecialchars($kurye['fullname']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="form-group full-width">
                <label>Güncel Kargo Durumu</label>
                <select name="status" id="statusSelector" style="cursor: pointer;">
                    <option value="Hazırlanıyor" <?= $kargo['status']=='Hazırlanıyor'?'selected':'' ?>>🕒 Hazırlanıyor</option>
                    <option value="Şubede" <?= $kargo['status']=='Şubede'?'selected':'' ?>>🏢 Şubede</option>
                    <option value="Dağıtımda" <?= $kargo['status']=='Dağıtımda'?'selected':'' ?>>🚚 Dağıtımda</option>
                    <option value="Teslim Edildi" <?= $kargo['status']=='Teslim Edildi'?'selected':'' ?>>✅ Teslim Edildi</option>
                </select>
            </div>

            <!-- ÖZELLİK 1: Dinamik OTP Güvenlik Kutusu (Sadece 'Teslim Edildi' seçilirse JavaScript ile görünür olur) -->
            <div class="form-group full-width" id="otpGroup" style="display: none; background: #fff1f2; padding: 20px; border-radius: 12px; border: 2px solid #f43f5e;">
                <label style="color:#e11d48; font-weight:800; display: flex; align-items: center; gap: 8px;"><i data-lucide="key" style="color:#e11d48; width: 20px; height: 20px;"></i> Güvenli Teslimat Kodu (OTP Validation)</label>
                <p style="font-size:0.85rem; color:#9f1239; margin-bottom:10px;">Kargoyu teslim edebilmek için müşterinin telefonuna gönderilen 4 haneli doğrulama kodunu girmek zorundasınız.</p>
                <input type="text" name="otp_check" placeholder="4 Haneli Kodu Giriniz" maxlength="4" style="border-color:#fda4af; font-size:1.2rem; tracking:4px; text-align:center; max-width:200px;">
                <span style="font-size:0.75rem; color:#64748b; margin-top:5px;">(Test Amaçlı Sistemdeki Kod: <strong><?= $kargo['delivery_code'] ?></strong>)</span>
            </div>
            
            <div class="form-group full-width btn-container" style="border-top: 1px solid #e2e8f0; padding-top: 20px; margin-top: 10px;">
                <a href="liste.php" class="btn-modern secondary" style="display: inline-flex; align-items: center; gap: 8px;"><i data-lucide="arrow-left" style="width: 16px; height: 16px;"></i> Listeye Dön</a>
                <button type="submit" class="btn-modern primary" style="display: inline-flex; align-items: center; gap: 8px;"><i data-lucide="save" style="width: 18px; height: 18px;"></i> Değişiklikleri Kaydet</button>
            </div>
        </form>
    </div>
</div>

<script>
// "Teslim Edildi" seçildiğinde OTP alanını gösteren dinleyici
const statusSelector = document.getElementById('statusSelector');
const otpGroup = document.getElementById('otpGroup');

function toggleOtp() {
    if(statusSelector.value === 'Teslim Edildi') {
        otpGroup.style.display = 'block';
    } else {
        otpGroup.style.display = 'none';
    }
}
statusSelector.addEventListener('change', toggleOtp);
window.addEventListener('DOMContentLoaded', toggleOtp); // Sayfa açılış kontrolü
</script>

<?php include 'footer.php'; ?>
