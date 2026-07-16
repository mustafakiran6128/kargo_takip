<?php
include 'db.php';

// Tarayıcıya Excel indirme başlıklarını gönderiyoruz
header("Content-Type: application/vnd.ms-excel; charset=utf-8");
header("Content-Disposition: attachment; filename=JetKargo_Rapor_" . date('Y-m-d') . ".xls");
header("Pragma: no-cache");
header("Expires: 0");

// Türkçe karakter sorunu yaşanmaması için UTF-8 Byte Order Mark ekliyoruz
echo "\xEF\xBB\xBF"; 

$stmt = $db->query("SELECT * FROM cargos ORDER BY id DESC");
$kargolar = $stmt->fetchAll();
?>
<table border="1">
    <tr style="background-color: #ff8e53; color: white; font-weight: bold;">
        <th>Takip No</th>
        <th>Gönderici</th>
        <th>Alıcı</th>
        <th>Telefon</th>
        <th>Kargo Türü</th>
        <th>Desi</th>
        <th>Ücret (TL)</th>
        <th>Durum</th>
        <th>Kayıt Tarihi</th>
    </tr>
    <?php foreach($kargolar as $k): ?>
    <tr>
        <td>'<?= $k['tracking_no'] ?></td> <!-- Excel'in sayıyı bozmaması için başına tek tırnak koyduk -->
        <td><?= htmlspecialchars($k['sender_name']) ?></td>
        <td><?= htmlspecialchars($k['receiver_name']) ?></td>
        <td><?= htmlspecialchars($k['phone']) ?></td>
        <td><?= htmlspecialchars($k['cargo_type']) ?></td>
        <td><?= $k['desi'] ?></td>
        <td><?= $k['price'] ?></td>
        <td><?= $k['status'] ?></td>
        <td><?= $k['created_at'] ?></td>
    </tr>
    <?php endforeach; ?>
</table>
