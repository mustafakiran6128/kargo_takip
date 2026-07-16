<?php 
// 1. Veritabanı ve Şık Sol Menü Bağlantıları
include 'db.php';
include 'header.php';

$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$status_filter = isset($_GET['status']) ? trim($_GET['status']) : '';

// Simülatör / Veritabanı sorgularının hazırlanması
$queryStr = "SELECT * FROM cargos WHERE 1=1";
$params = [];

if ($_SESSION['role'] === 'Kurye') {
    $queryStr .= " AND (status = 'Dağıtımda' OR assigned_kurye_id = ?)";
    $params[] = $_SESSION['user_id'];
}

if (!empty($search)) { $queryStr .= " AND tracking_no LIKE ?"; $params[] = "%$search%"; }
if (!empty($status_filter)) { $queryStr .= " AND status = ?"; $params[] = $status_filter; }
$queryStr .= " ORDER BY id DESC";

$stmt = $db->prepare($queryStr); $stmt->execute($params); $kargolar = $stmt->fetchAll();
?>

<!-- Sayfaya Özel Geliştirilmiş Kurumsal UI/UX Stilleri -->
<style>
    /* Üst Filtre Çubuğu Alanı */
    .pro-filter-bar {
        display: grid;
        grid-template-columns: 2fr 1.2fr 1fr;
        gap: 16px;
        margin-bottom: 5px;
        width: 100%;
    }
    .pro-input-style {
        border: 1px solid #cbd5e1 !important;
        border-radius: 12px !important;
        padding: 14px 16px !important;
        font-weight: 600;
        color: #0f172a;
        background-color: #f8fafc !important;
        outline: none;
        transition: all 0.2s;
    }
    .pro-input-style:focus {
        border-color: #4f46e5 !important;
        background-color: #ffffff !important;
        box-shadow: 0 0 0 4px rgba(79, 70, 229, 0.1);
    }

    /* Tablo Tasarımı İyileştirmeleri */
    .pro-table {
        width: 100%;
        border-collapse: collapse;
        text-align: left;
    }
    .pro-table th {
        background-color: #f8fafc;
        padding: 18px 20px;
        font-size: 0.85rem;
        font-weight: 800;
        color: var(--text-muted);
        text-transform: uppercase;
        letter-spacing: 0.5px;
        border-bottom: 2px solid #e2e8f0;
    }
    .pro-table td {
        padding: 18px 20px;
        border-bottom: 1px solid #e2e8f0;
        font-size: 0.95rem;
        color: #334155;
        font-weight: 500;
    }
    .pro-table tr:hover {
        background-color: #f8fafc;
    }

    /* Tablo İçi Küçük İşlem Butonları */
    .btn-action-sm {
        padding: 8px 16px;
        border-radius: 10px;
        font-weight: 700;
        font-size: 0.85rem;
        cursor: pointer;
        border: none;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        transition: all 0.2s ease;
    }
    .btn-action-sm.label-print { background: linear-gradient(135deg, #4f46e5 0%, #3b82f6 100%); color: #fff !important; }
    .btn-action-sm.label-print:hover { transform: translateY(-1px); box-shadow: 0 4px 12px rgba(79, 70, 229, 0.2); }
    .btn-action-sm.edit-item { background: #f1f5f9; color: var(--text-dark) !important; border: 1px solid #e2e8f0; }
    .btn-action-sm.edit-item:hover { background: #e2e8f0; }
    .btn-action-sm.delete-item { background: rgba(239, 68, 68, 0.1); color: #ef4444 !important; }
    .btn-action-sm.delete-item:hover { background: #ef4444; color: #fff !important; }

    /* --- MODAL EFEKT AYARLARI --- */
    .pro-modal-overlay {
        display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%;
        background: rgba(15, 23, 42, 0.6); backdrop-filter: blur(5px);
        justify-content: center; align-items: center; z-index: 9999;
    }
    .pro-modal-box {
        background: #ffffff; border-radius: 24px; width: 460px; padding: 40px 35px;
        box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25); border: 1px solid #e2e8f0; text-align: center;
    }
</style>

<div class="page-header" style="margin-top: 0; align-items: center;">
    <h1 class="page-title" style="font-size: 1.8rem; font-weight: 900; display: flex; align-items: center; gap: 10px;"><i data-lucide="clipboard-list" style="color: var(--primary); width: 28px; height: 28px;"></i> Kargo Takip Listesi</h1>
    
    <div style="display: flex; gap: 10px; align-items: center;">
        <?php if ($_SESSION['role'] !== 'Kurye'): ?>
            <a href="ekle.php" class="btn-modern primary" style="background: linear-gradient(135deg, var(--primary) 0%, #3b82f6 100%); color: white !important; text-decoration: none; padding: 12px 20px; border-radius: 10px; font-weight: 700; font-size: 0.9rem; display: inline-flex; align-items: center; gap: 8px; box-shadow: 0 4px 12px rgba(79, 70, 229, 0.2);">
                <i data-lucide="plus" style="width: 18px; height: 18px;"></i> Yeni Kargo Ekle
            </a>
        <?php endif; ?>
        
        <!-- Excel İndirme Butonu: Üst Başlığın Sağına Simetrik Yerleşti -->
        <a href="excel.php" class="btn-modern" style="background:#16a34a; color:white; text-decoration:none; padding:12px 20px; border-radius:10px; font-weight:700; font-size:0.9rem; box-shadow: 0 4px 12px rgba(22, 163, 74, 0.2); display: inline-flex; align-items: center; gap: 8px;">
            <i data-lucide="file-spreadsheet" style="width: 18px; height: 18px;"></i> Excel Raporu İndir
        </a>
    </div>
</div>

<!-- Arama ve Filtreleme Paneli -->
<div class="content-card" style="padding: 20px; margin-bottom: 25px;">
    <form method="GET" class="pro-filter-bar">
        <input type="text" name="search" class="pro-input-style" placeholder="🔍 Kargo Takip No ile Ara..." value="<?= htmlspecialchars($search) ?>">
        <select name="status" class="pro-input-style" style="cursor: pointer;">
            <option value="">Tüm Durumlar</option>
            <option value="Hazırlanıyor" <?= $status_filter == 'Hazırlanıyor' ? 'selected' : '' ?>>🕒 Hazırlanıyor</option>
            <option value="Şubede" <?= $status_filter == 'Şubede' ? 'selected' : '' ?>>🏢 Şubede</option>
            <option value="Dağıtımda" <?= $status_filter == 'Dağıtımda' ? 'selected' : '' ?>>🚚 Dağıtımda</option>
            <option value="Teslim Edildi" <?= $status_filter == 'Teslim Edildi' ? 'selected' : '' ?>>✅ Teslim Edildi</option>
        </select>
        <button type="submit" class="btn-modern primary" style="background: linear-gradient(135deg, #ff8e53 0%, #ff5500 100%); border-radius:10px; font-weight:800;">Sorgula</button>
    </form>
</div>

<!-- Ana Kargo Veri Listeleme Tablosu -->
<div class="content-card table-wrapper" style="padding: 10px 0 0 0; overflow: hidden;">
    <table class="pro-table">
        <thead>
            <tr>
                <th>Takip No</th>
                <th>Alıcı</th>
                <th>Sorumlu Birim</th>
                <th>Ölçü / Ücret</th>
                <th>Durum</th>
                <th style="text-align: center;">İşlemler</th>
            </tr>
        </thead>
        <tbody>
            <?php if(count($kargolar) > 0): foreach($kargolar as $kargo): 
                // İş Kuralı 3: Zaman Aşımı / Gecikme Kontrolü
                $bugun = date('Y-m-d');
                $gecikme_alarmi = false;
                if ($kargo['delivery_date'] < $bugun && $kargo['status'] !== 'Teslim Edildi') {
                    $gecikme_alarmi = true;
                }
            ?>
            <tr style="<?= $gecikme_alarmi ? 'background-color: #fee2e2; border-left: 4px solid #ef4444;' : ''; ?>">
                <td>
                    <strong style="font-size: 1rem; color: #1e293b;">#<?= htmlspecialchars($kargo['tracking_no']) ?></strong>
                    <?php if($gecikme_alarmi): ?><br><span style="color:#dc2626; font-size:0.7rem; font-weight:800; letter-spacing:0.3px; display: inline-flex; align-items: center; gap: 4px; margin-top: 4px;"><i data-lucide="alert-triangle" style="width: 12px; height: 12px;"></i> GECİKMİŞ GÖNDERİ</span><?php endif; ?>
                </td>
                <td><strong style="color:#1e293b;"><?= htmlspecialchars($kargo['receiver_name']) ?></strong></td>
                <td><span style="font-size:0.85rem; font-weight:700; color:#475569;"><?= htmlspecialchars($kargo['branch_name']) ?></span></td>
                <td>
                    <span class="badge-modern badge-hub" style="font-size:0.75rem; background:#cbd5e1; color:#334155;"><?= $kargo['desi'] ?> Desi</span> 
                    <strong style="color:#16a34a; font-size:0.9rem; margin-left:5px;"><?= $kargo['price'] ?> TL</strong>
                </td>
                <td>
                    <?php 
                    $bClass = 'badge-prep'; 
                    if($kargo['status'] == 'Şubede') $bClass = 'badge-hub';
                    if($kargo['status'] == 'Dağıtımda') $bClass = 'badge-ship';
                    if($kargo['status'] == 'Teslim Edildi') $bClass = 'badge-del';
                    ?>
                    <span class="badge-modern <?= $bClass ?>"><?= $kargo['status'] ?></span>
                </td>
                <td style="text-align: center;">
                    <a href="etiket.php?id=<?= $kargo['id'] ?>" target="_blank" class="btn-action-sm label-print"><i data-lucide="printer" style="width: 14px; height: 14px;"></i> Etiket</a>
                    <a href="guncelle.php?id=<?= $kargo['id'] ?>" class="btn-action-sm edit-item" style="margin: 0 4px;"><i data-lucide="pencil" style="width: 14px; height: 14px;"></i> Düzenle</a>
                    
                    <!-- İş Kuralı: Sadece ADMIN kargo silebilir, kurye ve operatör butonunu göremez -->
                    <?php if ($_SESSION['role'] === 'Admin'): ?>
                        <button class="btn-action-sm delete-item" onclick="tetikleSilmeOnayi(<?= $kargo['id'] ?>, '<?= $kargo['tracking_no'] ?>')"><i data-lucide="trash-2" style="width: 14px; height: 14px;"></i> Sil</button>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; else: ?>
            <tr><td colspan="6" style="text-align:center; color:var(--text-muted); padding:40px; font-weight:600;">Sistemde kayıtlı kargo dökümü bulunmamaktadır.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<!-- PREMIUM GÜVENLİK MODALI (Sayfa altına düz düşen alan kaldırıldı, şık cam panele alındı) -->
<div class="pro-modal-overlay" id="silOnayKutusu">
  <div class="pro-modal-box">
    <div style="margin-bottom: 15px; display: flex; justify-content: center;"><i data-lucide="alert-triangle" style="color: #ef4444; width: 56px; height: 56px;"></i></div>
    <div style="font-size: 1.3rem; font-weight: 800; color: #1e293b; margin-bottom: 8px;">Kargoyu Siliyorsunuz</div>
    <div style="color: #64748b; font-size: 0.95rem; margin-bottom: 25px; line-height: 1.5;">
        <strong id="hedefKargoNo" style="color: #1e293b;"></strong> numaralı gönderi kaydı kalıcı olarak sistemden kaldırılacaktır. Onaylıyor musunuz?
    </div>
    <div style="display: flex; gap: 12px; justify-content: center;">
        <button type="button" class="btn-modern secondary" onclick="modalikapat()" style="padding: 10px 20px; border-radius: 8px;">İptal Et</button>
        <a id="kesinSilmeLinki" href="#" class="btn-modern danger" style="padding: 10px 20px; border-radius: 8px; font-weight:700; background:#dc3545; color:white; text-decoration:none;">Evet, Sil</a>
    </div>
  </div>
</div>

<script>
// Onay modalını ekranın ortasında şıkça açan JavaScript tetikleyicisi
function tetikleSilmeOnayi(id, takipNo) {
    document.getElementById('hedefKargoNo').innerText = '#' + takipNo;
