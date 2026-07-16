<?php
include 'db.php';
$id = $_GET['id'] ?? null;
if(!$id) { die("Geçersiz Erişim"); }

$stmt = $db->prepare("SELECT * FROM cargos WHERE id = ?");
$stmt->execute([$id]);
$kargo = $stmt->fetch();
if(!$kargo) { die("Kargo Bulunamadı"); }
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <title>Kargo Barkod Etiketi - #<?= $kargo['tracking_no'] ?></title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Courier New', monospace; }
        body { background: #fff; padding: 10px; display: flex; justify-content: center; }
        .barcode-label { width: 380px; height: auto; border: 3px solid #000; padding: 15px; border-radius: 8px; position: relative; }
        .brand { font-size: 1.5rem; font-weight: 900; border-bottom: 2px dashed #000; padding-bottom: 5px; margin-bottom: 10px; text-align: center; }
        .section { margin-bottom: 8px; font-size: 0.85rem; }
        .title { font-weight: bold; text-transform: uppercase; text-decoration: underline; }
        .barcode-box { border: 2px solid #000; padding: 10px; text-align: center; font-size: 1.6rem; letter-spacing: 5px; font-weight: bold; margin: 15px 0; background: #f0f0f0; }
        .footer-metrics { display: flex; justify-content: space-between; border-top: 2px dashed #000; padding-top: 5px; font-size: 0.8rem; font-weight: bold; }
    </style>
</head>
<!-- Sayfa yüklendiğinde otomatik yazdır ve pencereyi kapat -->
<body onload="window.print(); window.onafterprint = function(){ window.close(); }">

<div class="barcode-label">
    <div class="brand">📦 JETKARGO LOJİSTİK</div>
    
    <div class="section">
        <span class="title">GÖNDERİCİ:</span> <br>
        <?= htmlspecialchars($kargo['sender_name']) ?>
    </div>
    
    <div class="section">
        <span class="title">ALICI:</span> <br>
        <?= htmlspecialchars($kargo['receiver_name']) ?> <br>
        Tel: <?= htmlspecialchars($kargo['phone']) ?>
    </div>
    
    <div class="section">
        <span class="title">TESLİMAT ADRESİ:</span> <br>
        <?= htmlspecialchars($kargo['address']) ?>
    </div>
    
    <!-- Dinamik, Taranabilir Barkod / QR Kod Alanı -->
    <div style="display: flex; justify-content: space-between; align-items: center; margin: 15px 0; border: 2px solid #000; padding: 10px; border-radius: 6px; background: #fff;">
        <div style="text-align: left; display: flex; flex-direction: column; justify-content: center;">
            <div style="font-size: 1.1rem; font-weight: 900; letter-spacing: 1px;">TRK-<?= $kargo['tracking_no'] ?></div>
            <div style="font-size: 0.75rem; margin-top: 5px; color: #000; font-weight: bold;">KURYE KAMERA / QR OKUMA ALANI</div>
        </div>
        <img src="https://api.qrserver.com/v1/create-qr-code/?size=80x80&data=<?= $kargo['tracking_no'] ?>" alt="QR Code" style="width: 80px; height: 80px; display: block;">
    </div>
    
    <div class="footer-metrics">
        <span>ÖLÇÜ: <?= $kargo['desi'] ?> DESİ</span>
        <span>TUTAR: <?= $kargo['price'] ?> TL</span>
    </div>
</div>

</body>
</html>
