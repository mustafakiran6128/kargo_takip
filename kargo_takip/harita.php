<?php 
// 1. Veritabanı ve Güvenlikli Üst Menü Bağlantıları
include 'db.php';
include 'header.php';

// Dağıtımdaki kargoları çekelim (Eğer kurye ise sadece kendisine ait olanları)
$role = $_SESSION['role'];
$user_id = $_SESSION['user_id'];

if ($role === 'Kurye') {
    $query = "SELECT c.*, u.fullname as kurye_fullname 
              FROM cargos c 
              LEFT JOIN users u ON c.assigned_kurye_id = u.id 
              WHERE c.status = 'Dağıtımda' AND c.assigned_kurye_id = ?";
    $stmt = $db->prepare($query);
    $stmt->execute([$user_id]);
} else {
    $query = "SELECT c.*, u.fullname as kurye_fullname 
              FROM cargos c 
              LEFT JOIN users u ON c.assigned_kurye_id = u.id 
              WHERE c.status = 'Dağıtımda'";
    $stmt = $db->prepare($query);
    $stmt->execute();
}

$cargos = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Koordinat Simülasyonu Veritabanı Sözlüğü
$districts = [
    'kadıköy'  => [40.9901, 29.0270],
    'üsküdar'  => [41.0267, 29.0157],
    'ümraniye' => [41.0256, 29.1171],
    'beşiktaş' => [41.0428, 29.0075],
    'şişli'    => [41.0600, 28.9870],
    'fatih'    => [41.0122, 28.9395],
    'çankaya'  => [39.9081, 32.8617],
    'konak'    => [38.4190, 27.1287]
];

$cargos_with_coords = [];

// Merkez Şube (Genel Merkez Lojistik Plaza)
$center_coords = [41.0150, 29.0700];

foreach ($cargos as $cargo) {
    $address = mb_strtolower($cargo['address'], 'UTF-8');
    $coords = null;

    foreach ($districts as $district => $coord) {
        if (strpos($address, $district) !== false) {
            // Aynı ilçedeki kargoların üst üste binmemesi için ufak bir rastgele sapma (jitter)
            $jitter_lat = (rand(-120, 120) / 100000.0);
            $jitter_lng = (rand(-120, 120) / 100000.0);
            $coords = [$coord[0] + $jitter_lat, $coord[1] + $jitter_lng];
            break;
        }
    }

    // Eşleşme yoksa Merkez şubenin yakınına rastgele ata
    if (!$coords) {
        $jitter_lat = (rand(-300, 300) / 100000.0);
        $jitter_lng = (rand(-300, 300) / 100000.0);
        $coords = [$center_coords[0] + $jitter_lat, $center_coords[1] + $jitter_lng];
    }

    $cargos_with_coords[] = [
        'tracking_no'   => $cargo['tracking_no'],
        'receiver_name' => htmlspecialchars($cargo['receiver_name']),
        'phone'         => htmlspecialchars($cargo['phone']),
        'address'       => htmlspecialchars($cargo['address']),
        'kurye'         => htmlspecialchars($cargo['kurye_fullname'] ?? 'Atanmamış'),
        'lat'           => $coords[0],
        'lng'           => $coords[1]
    ];
}
?>

<!-- Leaflet.js Map Styles & CDN Scripts -->
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin=""/>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>

<div class="page-header" style="margin-top: 0;">
    <h1 class="page-title" style="display: flex; align-items: center; gap: 10px;"><i data-lucide="map" style="color: var(--primary); width: 28px; height: 28px;"></i> Akıllı Rota ve Canlı Harita</h1>
</div>

<div class="dashboard-bottom-flex" style="flex-direction: column; gap: 20px;">
    <!-- Harita Alanı -->
    <div class="about-section" style="width: 100%; padding: 15px; border-radius: 16px;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px; border-bottom: 1px solid #e2e8f0; padding-bottom: 10px;">
            <span style="font-weight: 800; color: #1e293b; display: flex; align-items: center; gap: 6px;"><i data-lucide="navigation" style="color: var(--primary); width: 18px; height: 18px;"></i> Aktif Teslimat Haritası (Dağıtımdakiler)</span>
            <span class="badge-modern badge-prep" style="font-weight: 700; background: rgba(79, 70, 229, 0.1); color: var(--primary);"><span id="cargo-count"><?= count($cargos_with_coords) ?></span> Gönderi Bulundu</span>
        </div>
        
        <!-- Harita Kutusu -->
        <div id="map" style="height: 550px; border-radius: 12px; z-index: 1;"></div>
    </div>

    <!-- Bilgi Paneli -->
    <div class="about-section" style="width: 100%; padding: 20px; border-radius: 16px;">
        <h3 style="margin-top: 0; margin-bottom: 12px; color: #1e293b; font-size: 1.15rem; font-weight: 800; display: flex; align-items: center; gap: 8px;"><i data-lucide="zap" style="color: var(--neon-orange); width: 20px; height: 20px;"></i> Rota Optimizasyonu Açıklaması</h3>
        <p style="font-size: 0.9rem; color: #475569; line-height: 1.6;">
            Sistemimiz dağıtımdaki tüm gönderilerin konum koordinatlarını analiz ederek kuryelerimiz için en kısa mesafeli teslimat rotasını **Nearest Neighbor (En Yakın Komşu)** algoritması ile anlık olarak hesaplar. Harita üzerindeki kesikli çizgiler Merkez Şube lojistik çıkışından itibaren takip edilecek sıradaki en verimli dağıtım rotasını temsil etmektedir.
        </p>
    </div>
</div>

<script>
    // Haritayı Genel Merkez (Plaza) odaklı başlatalım
    const centerLatLng = [41.0150, 29.0700];
    const map = L.map('map').setView(centerLatLng, 12);

    // Açık kaynak OpenStreetMap katmanını yükleyelim
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
    }).addTo(map);

    // Kargo Verilerini JS Nesnesine aktaralım
    const cargoData = <?= json_encode($cargos_with_coords) ?>;

    // Özel Merkez Şube İkonu Tanımı
    const centerIcon = L.icon({
        iconUrl: 'https://raw.githubusercontent.com/pointhi/leaflet-color-markers/master/img/marker-icon-2x-orange.png',
        shadowUrl: 'https://cdnjs.cloudflare.com/ajax/libs/leaflet/0.7.7/images/marker-shadow.png',
        iconSize: [25, 41],
        iconAnchor: [12, 41],
        popupAnchor: [1, -34],
        shadowSize: [41, 41]
    });

    // Özel Teslimat Noktası İkonu Tanımı (Mavi)
    const cargoIcon = L.icon({
        iconUrl: 'https://raw.githubusercontent.com/pointhi/leaflet-color-markers/master/img/marker-icon-2x-violet.png',
        shadowUrl: 'https://cdnjs.cloudflare.com/ajax/libs/leaflet/0.7.7/images/marker-shadow.png',
        iconSize: [25, 41],
        iconAnchor: [12, 41],
        popupAnchor: [1, -34],
        shadowSize: [41, 41]
    });

    // Merkez Şube İşaretçisi
    L.marker(centerLatLng, {icon: centerIcon}).addTo(map)
        .bindPopup(`<strong>🏢 Genel Merkez Lojistik Plaza</strong><br>Dağıtım çıkış noktası.`);

    // En Yakın Komşu (Nearest Neighbor) Rota Hesaplama Algoritması
    let currentPos = [...centerLatLng];
    let remainingPoints = [...cargoData];
    let routeCoords = [centerLatLng];

    while (remainingPoints.length > 0) {
        let closestIdx = 0;
        let closestDist = Infinity;

        for (let i = 0; i < remainingPoints.length; i++) {
            let latDiff = remainingPoints[i].lat - currentPos[0];
            let lngDiff = remainingPoints[i].lng - currentPos[1];
            // Öklid mesafesi karesi
            let dist = (latDiff * latDiff) + (lngDiff * lngDiff);

            if (dist < closestDist) {
                closestDist = dist;
                closestIdx = i;
            }
        }

        let nextPoint = remainingPoints.splice(closestIdx, 1)[0];
        const nextLatLng = [nextPoint.lat, nextPoint.lng];
        routeCoords.push(nextLatLng);
        currentPos = nextLatLng;

        // Haritada Kargo İşaretçisini Çizelim
        L.marker(nextLatLng, {icon: cargoIcon}).addTo(map)
            .bindPopup(`
                <div style="font-family: 'Plus Jakarta Sans', sans-serif; font-size: 0.85rem; line-height: 1.5;">
                    <strong style="color: #4f46e5; font-size: 0.95rem;">📦 Kargo No: #${nextPoint.tracking_no}</strong><br>
                    <strong>👤 Alıcı:</strong> ${nextPoint.receiver_name}<br>
                    <strong>📞 Telefon:</strong> ${nextPoint.phone}<br>
                    <strong>🏢 Kurye:</strong> ${nextPoint.kurye}<br>
                    <strong>📍 Adres:</strong> ${nextPoint.address}
                </div>
            `);
    }

    // Eğer dağıtımda kargo varsa rota çizgilerini çizelim
    if (cargoData.length > 0) {
        const polyline = L.polyline(routeCoords, {
            color: '#4f46e5', 
            weight: 4, 
            opacity: 0.75, 
            dashArray: '10, 12'
        }).addTo(map);

        // Harita sınırlarını kargo işaretçilerine göre otomatik ayarlayalım
        const group = new L.featureGroup(
            routeCoords.map(coord => L.marker(coord))
        );
        map.fitBounds(group.getBounds().pad(0.15));
    }
</script>

<?php 
include 'footer.php';
?>
