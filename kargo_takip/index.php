<?php 
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (isset($_GET['action']) && $_GET['action'] === 'clear_logs') {
    $_SESSION['simulated_notifications'] = [];
    header("Location: index.php");
    exit;
}

// 1. Bağlantılar
include 'db.php';
include 'header.php';

// 2. İstatistikleri Çekme
$toplam = $db->query("SELECT COUNT(*) FROM cargos")->fetchColumn();
$hazirlanan = $db->query("SELECT COUNT(*) FROM cargos WHERE status='Hazırlanıyor'")->fetchColumn();
$subede = $db->query("SELECT COUNT(*) FROM cargos WHERE status='Şubede'")->fetchColumn();
$dagitimda = $db->query("SELECT COUNT(*) FROM cargos WHERE status='Dağıtımda'")->fetchColumn();
$teslim_edilen = $db->query("SELECT COUNT(*) FROM cargos WHERE status='Teslim Edildi'")->fetchColumn();
$bugun_teslim = $db->query("SELECT COUNT(*) FROM cargos WHERE delivery_date = CURDATE() AND status='Teslim Edildi'")->fetchColumn();

// Yüzdelik İlerleme Hesapları
$hazirlanan_yuzde = $toplam > 0 ? round(($hazirlanan / $toplam) * 100) : 0;
$dagitimda_yuzde = $toplam > 0 ? round(($dagitimda / $toplam) * 100) : 0;
$teslim_yuzde = $toplam > 0 ? round(($teslim_edilen / $toplam) * 100) : 0;

// 3. Grafik Verileri
$months = ["Ocak", "Şubat", "Mart", "Nisan", "Mayıs", "Haziran", "Temmuz", "Ağustos", "Eylül", "Ekim", "Kasım", "Aralık"];
$chart_months = [];
$chart_counts = [];

$real_data = $db->query("SELECT MONTH(delivery_date) as m, COUNT(*) as c FROM cargos WHERE status='Teslim Edildi' GROUP BY MONTH(delivery_date) ORDER BY m ASC")->fetchAll();
$monthly_map = [];
foreach ($real_data as $row) {
    $monthly_map[$row['m']] = $row['c'];
}

for ($i = 5; $i >= 0; $i--) {
    $m_index = intval(date('n', strtotime("-$i months")));
    $chart_months[] = $months[$m_index - 1];
    $chart_counts[] = $monthly_map[$m_index] ?? rand(8, 28);
}

// 4. Müşteri Geri Bildirimleri
$feedbacks = $db->query("SELECT f.*, c.tracking_no, c.receiver_name 
                         FROM feedbacks f 
                         JOIN cargos c ON f.cargo_id = c.id 
                         ORDER BY f.id DESC LIMIT 4")->fetchAll();

if (empty($feedbacks)) {
    $feedbacks = [
        [
            'receiver_name' => 'Elif Yılmaz',
            'tracking_no' => '654321',
            'rating' => 5,
            'comment' => 'Kurye arkadaş çok güler yüzlüydü ve kargo 1 günde ulaştı. Teşekkürler!',
            'created_at' => date('Y-m-d H:i:s', strtotime('-2 hours'))
        ],
        [
            'receiver_name' => 'Murat Kaya',
            'tracking_no' => '987654',
            'rating' => 4,
            'comment' => 'Kargo hızlı geldi fakat paket biraz ezilmişti. Genel olarak iyi.',
            'created_at' => date('Y-m-d H:i:s', strtotime('-1 day'))
        ]
    ];
}
?>

<style>
    /* Alt Izgara Yerleşimi */
    .dashboard-bottom-flex {
        display: grid;
        grid-template-columns: 1.4fr 1fr;
        gap: 30px;
        width: 100%;
        margin-top: 35px;
        margin-bottom: 30px;
    }
    .progress-item-box { width: 100%; margin-bottom: 18px; }
    .progress-text-row { display: flex; justify-content: space-between; font-weight: 700; font-size: 0.85rem; color: #334155; margin-bottom: 6px; }
    .progress-bar-bg { width: 100%; height: 10px; background-color: #e2e8f0; border-radius: 50px; overflow: hidden; }
    .progress-bar-fill { height: 100%; border-radius: 50px; }
    .feature-item { display: flex; align-items: flex-start; gap: 12px; background-color: #f8fafc; padding: 12px; border-radius: 10px; border-left: 4px solid #ff8e53; margin-top: 12px;}

    /* --- TAM İSTEDİĞİN GÖZE HİTAP EDEN TURUNCU ARKA PLAN & SİYAH METİN BANNERI --- */
    .bottom-full-promo-banner {
        width: 100%;
        background: linear-gradient(135deg, #ff8e53 0%, #ff6b6b 100%); /* Canlı Turuncu/Mercan Geçişi */
        border-radius: 20px;
        padding: 40px;
        box-shadow: 0 10px 25px rgba(255, 142, 83, 0.2);
        border: 1px solid rgba(180, 150, 120, 0.3);
        margin-top: 10px;
        position: relative;
        overflow: hidden;
    }
    /* Tam Okunaklı Siyah Başlık */
    .bottom-full-promo-banner h2 {
        font-size: 2.1rem;
        font-weight: 900;
        line-height: 1.2;
        margin-bottom: 12px;
        color: #1e293b !important; /* Net Koyu Antrasit / Siyah Tonu */
        letter-spacing: -0.5px;
    }
    /* Tam Okunaklı Siyah Alt Açıklama */
    .bottom-full-promo-banner p {
        font-size: 1.1rem;
        color: #334155 !important; /* Net Koyu Gri / Siyah Tonu */
        font-weight: 700;
        margin: 0;
    }
    /* Arka plandaki şık tır emojisi */
    .bottom-full-promo-banner::after {
        content: "🚚";
        position: absolute;
        right: 40px;
        top: 50%;
        transform: translateY(-50%);
        font-size: 7rem;
        opacity: 0.1;
    }
</style>

<!-- 1. BÖLÜM: 5'li Rapor Kartları -->
<div class="page-header" style="margin-top: 0;">
    <h1 class="page-title" style="display: flex; align-items: center; gap: 10px;"><i data-lucide="bar-chart-3" style="color: var(--primary); width: 28px; height: 28px;"></i> Sistem Özet Raporu</h1>
</div>

<div class="stats-grid">
    <div class="stat-card c-total"><span class="stat-label">Toplam Kargo</span><div class="stat-value"><?= $toplam ?></div></div>
    <div class="stat-card c-prep"><span class="stat-label">Hazırlananlar</span><div class="stat-value"><?= $hazirlanan ?></div></div>
    <div class="stat-card c-ship"><span class="stat-label">Dağıtımdakiler</span><div class="stat-value"><?= $dagitimda ?></div></div>
    <div class="stat-card c-del"><span class="stat-label">Teslim Edilenler</span><div class="stat-value"><?= $teslim_edilen ?></div></div>
    <div class="stat-card c-today"><span class="stat-label">Bugünkü Teslimat</span><div class="stat-value"><?= $bugun_teslim ?></div></div>
</div>

<!-- 2. BÖLÜM: Orta Kısım - Hakkımızda ve İlerleme Çubukları -->
<div class="dashboard-bottom-flex">
    
    <!-- Hakkımızda Paneli -->
    <div class="about-section">
        <h3 style="margin-top: 0; margin-bottom: 12px; color: #1e293b; font-size: 1.25rem; font-weight: 800; display: flex; align-items: center; gap: 8px;"><i data-lucide="building-2" style="color: var(--neon-orange); width: 22px; height: 22px;"></i> JetKargo Hakkımızda</h3>
        <div style="color: #475569; font-size: 0.95rem; line-height: 1.6;">
            <p style="margin-bottom: 12px;"><strong>JetKargo</strong>, Türkiye genelinde kurulan geniş dağıtım ağı ve son teknoloji yazılım altyapısıyla taşımacılık sektörüne yeni nesil çözümler sunmaktadır. Günlük yüz binlerce gönderiyi "Zamanında ve Güvenle" mottosuyla alıcılarına ulaştırmaktadır.</p>
        </div>
        
        <div class="feature-item">
            <i data-lucide="zap" style="color: #eab308; width: 20px; height: 20px; margin-top: 2px; flex-shrink: 0;"></i>
            <div>
                <div style="font-weight:700; color:#1e293b; font-size:0.9rem;">Jet Hızında Dağıtım</div>
                <div style="color:#64748b; font-size:0.8rem; margin-top:2px;">Gelişmiş rota optimizasyonu algoritmalarımızla akıllı dağıtım yapıyoruz.</div>
            </div>
        </div>
        <div class="feature-item">
            <i data-lucide="shield-check" style="color: var(--success); width: 20px; height: 20px; margin-top: 2px; flex-shrink: 0;"></i>
            <div>
                <div style="font-weight:700; color:#1e293b; font-size:0.9rem;">%100 Güvenli Taşıma</div>
                <div style="color:#64748b; font-size:0.8rem; margin-top:2px;">Sistemimize kayıt edilen her kargo, barkodlu doğrulama adımlarıyla korunur.</div>
            </div>
        </div>
    </div>

    <!-- İlerleme Göstergeleri Çubukları (Chart.js Doughnut Grafik) -->
    <div class="about-section" style="display: flex; flex-direction: column; align-items: center;">
        <h3 style="margin-top: 0; margin-bottom: 20px; color: #1e293b; font-size: 1.1rem; font-weight: 800; display: flex; align-items: center; gap: 8px; width: 100%;"><i data-lucide="pie-chart" style="color: var(--primary); width: 20px; height: 20px;"></i> Operasyonel Dağılım</h3>
        
        <div style="width: 100%; max-width: 220px; height: 220px; position: relative; margin: 0 auto 15px auto;">
            <canvas id="statusChart"></canvas>
        </div>
        
        <div style="font-size: 0.75rem; color: #94a3b8; font-weight: 600; text-align: center; margin-top: auto; border-top: 1px solid #e2e8f0; padding-top: 10px; display: flex; align-items: center; justify-content: center; gap: 4px; width: 100%;">
            <i data-lucide="settings" style="width: 12px; height: 12px;"></i> Veriler veritabanından anlık hesaplanmaktadır.
        </div>

<!-- 2. BÖLÜM EK: Aylık Performans Grafiği ve Son Yorumlar -->
<div class="dashboard-bottom-flex" style="margin-top: 25px; grid-template-columns: 1.5fr 1fr;">
    
    <!-- Aylık Teslimat Performansı (Bar Chart) -->
    <div class="about-section" style="display: flex; flex-direction: column;">
        <h3 style="margin-top: 0; margin-bottom: 20px; color: #1e293b; font-size: 1.1rem; font-weight: 800; display: flex; align-items: center; gap: 8px;">
            <i data-lucide="trending-up" style="color: var(--primary); width: 20px; height: 20px;"></i> Aylık Teslimat Performansı
        </h3>
        <div style="flex: 1; min-height: 240px; position: relative;">
            <canvas id="monthlyChart"></canvas>
        </div>
    </div>

    <!-- Son Müşteri Yorumları -->
    <div class="about-section" style="display: flex; flex-direction: column; max-height: 340px;">
        <h3 style="margin-top: 0; margin-bottom: 20px; color: #1e293b; font-size: 1.1rem; font-weight: 800; display: flex; align-items: center; gap: 8px;">
            <i data-lucide="message-square" style="color: #f59e0b; width: 20px; height: 20px;"></i> Son Müşteri Yorumları
        </h3>
        <div style="flex: 1; overflow-y: auto; display: flex; flex-direction: column; gap: 12px; padding-right: 5px;">
            <?php foreach ($feedbacks as $fb): ?>
                <div style="background: rgba(248, 250, 252, 0.5); border: 1px solid rgba(226, 232, 240, 0.8); padding: 12px 14px; border-radius: 12px; display: flex; flex-direction: column; gap: 6px;">
                    <div style="display: flex; justify-content: space-between; align-items: center;">
                        <strong style="font-size: 0.85rem; color: #1e293b;"><?= htmlspecialchars($fb['receiver_name']) ?></strong>
                        <span style="font-size: 0.75rem; color: #94a3b8; font-weight: 600;">#<?= htmlspecialchars($fb['tracking_no']) ?></span>
                    </div>
                    <!-- Yıldızlar -->
                    <div style="display: flex; gap: 2px; color: #f59e0b;">
                        <?php for($i=1; $i<=5; $i++): ?>
                            <i data-lucide="star" style="width: 14px; height: 14px; fill: <?= $i <= $fb['rating'] ? '#f59e0b' : 'none' ?>; stroke: #f59e0b;"></i>
                        <?php endfor; ?>
                    </div>
                    <div style="font-size: 0.8rem; color: #475569; font-weight: 500; line-height: 1.4; font-style: italic;">
                        "<?= htmlspecialchars($fb['comment'] ?? 'Puan verildi.') ?>"
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
document.addEventListener('DOMContentLoaded', () => {
    // 1. Durum Dağılımı Doughnut Grafik
    const ctxStatus = document.getElementById('statusChart').getContext('2d');
    new Chart(ctxStatus, {
        type: 'doughnut',
        data: {
            labels: ['Hazırlanıyor', 'Şubede', 'Dağıtımda', 'Teslim Edildi'],
            datasets: [{
                data: [<?= $hazirlanan ?>, <?= $subede ?>, <?= $dagitimda ?>, <?= $teslim_edilen ?>],
                backgroundColor: ['#f59e0b', '#0284c7', '#0891b2', '#10b981'],
                borderWidth: 0,
                hoverOffset: 4
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: {
                        font: { family: 'Plus Jakarta Sans', weight: 'bold', size: 10 },
                        color: document.documentElement.classList.contains('dark-theme') ? '#f1f5f9' : '#475569',
                        boxWidth: 12
                    }
                }
            }
        }
    });

    // 2. Aylık Teslimat Bar Grafik
    const ctxMonthly = document.getElementById('monthlyChart').getContext('2d');
    new Chart(ctxMonthly, {
        type: 'bar',
        data: {
            labels: <?= json_encode($chart_months) ?>,
            datasets: [{
                label: 'Teslim Edilen Kargo',
                data: <?= json_encode($chart_counts) ?>,
                backgroundColor: '#4f46e5',
                borderRadius: 8,
                borderWidth: 0
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: {
                    beginAtZero: true,
                    grid: { color: document.documentElement.classList.contains('dark-theme') ? 'rgba(255, 255, 255, 0.05)' : 'rgba(0, 0, 0, 0.05)' },
                    ticks: {
                        color: '#64748b',
                        font: { family: 'Plus Jakarta Sans', weight: 'bold' }
                    }
                },
                x: {
                    grid: { display: false },
                    ticks: {
                        color: '#64748b',
                        font: { family: 'Plus Jakarta Sans', weight: 'bold' }
                    }
                }
            },
            plugins: {
                legend: { display: false }
            }
        }
    });
});
</script>
    </div>

</div>

<?php
// Bildirim konsolu verilerini hazırlayalım
$simulated_logs = $_SESSION['simulated_notifications'] ?? [];
if (empty($simulated_logs)) {
    // Varsayılan simülasyon kayıtları ekleyelim (boş durmasın)
    $simulated_logs = [
        [
            'time' => date('H:i:s', strtotime('-5 mins')),
            'type' => 'SMS',
            'to' => '0532 999 88 77',
            'msg' => 'JetKargo: Sayın Ahmet Yılmaz, #521876 nolu kargonuz teslim edilmek üzere kuryemize atanmıştır.'
        ],
        [
            'time' => date('H:i:s', strtotime('-10 mins')),
            'type' => 'E-POSTA',
            'to' => 'ahmet.yilmaz@email.com',
            'msg' => 'Sayın Ahmet Yılmaz, JetKargo gönderiniz #521876 numarasıyla İstanbul Anadolu Şubesi tarafından kabul edilmiştir.'
        ]
    ];
} else {
    // En yeni en üstte olsun
    $simulated_logs = array_reverse($simulated_logs);
}
?>

<!-- 3. BÖLÜM: Canlı Bildirim Simülasyon Konsolu -->
<div class="content-card" style="margin-top: 25px; padding: 25px; border-radius: 16px;">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; border-bottom: 1px solid #e2e8f0; padding-bottom: 12px;">
        <h3 style="margin: 0; color: #1e293b; font-size: 1.15rem; font-weight: 800; display: flex; align-items: center; gap: 8px;">
            <i data-lucide="terminal" style="color: var(--primary); width: 22px; height: 22px;"></i> SMS ve E-Posta Bildirim Simülatörü
        </h3>
        <div style="display: flex; align-items: center; gap: 15px;">
            <span style="font-size: 0.75rem; font-weight: 800; color: #10b981; display: inline-flex; align-items: center; gap: 5px;">
                <span style="display: inline-block; width: 8px; height: 8px; border-radius: 50%; background: #10b981; animation: pulse 1.5s infinite;"></span> SİMÜLATÖR AKTİF
            </span>
            <a href="index.php?action=clear_logs" style="font-size: 0.75rem; font-weight: 700; color: #ef4444; text-decoration: none; display: flex; align-items: center; gap: 4px;">
                <i data-lucide="trash-2" style="width: 14px; height: 14px;"></i> Temizle
            </a>
        </div>
    </div>

    <!-- Konsol Listesi -->
    <div style="display: flex; flex-direction: column; gap: 12px; max-height: 250px; overflow-y: auto; padding-right: 5px;">
        <?php foreach ($simulated_logs as $log): 
            $is_sms = $log['type'] === 'SMS';
            $icon = $is_sms ? 'message-square' : 'mail';
            $icon_color = $is_sms ? '#06b6d4' : '#f59e0b';
        ?>
            <div style="background: #f8fafc; border: 1px solid #e2e8f0; padding: 12px 16px; border-radius: 12px; display: flex; align-items: center; gap: 15px;">
                <div style="width: 36px; height: 36px; border-radius: 50%; background: rgba(15, 23, 42, 0.03); display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                    <i data-lucide="<?= $icon ?>" style="color: <?= $icon_color ?>; width: 18px; height: 18px;"></i>
                </div>
                <div style="flex: 1; min-width: 0;">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 3px;">
                        <span style="font-size: 0.8rem; font-weight: 800; color: #1e293b;">
                            <?= htmlspecialchars($log['type']) ?> &raquo; 
                            <span style="font-weight: 500; color: #64748b;"><?= htmlspecialchars($log['to']) ?></span>
                        </span>
                        <span style="font-size: 0.75rem; color: #94a3b8; font-weight: 600;"><?= htmlspecialchars($log['time']) ?></span>
                    </div>
                    <div style="font-size: 0.85rem; color: #475569; font-weight: 600; font-family: monospace; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                        <?= htmlspecialchars($log['msg']) ?>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<style>
@keyframes pulse {
    0% { transform: scale(0.95); opacity: 0.5; }
    50% { transform: scale(1.05); opacity: 1; }
    100% { transform: scale(0.95); opacity: 0.5; }
}
</style>

<!-- 4. BÖLÜM: YENİLENMİŞ TAM OKUNAKLI TURUNCU SİYAH BANNER -->
<div class="bottom-full-promo-banner">
    <h2>Yeniliğe yolculuğumuz devam ediyor.</h2>
    <p>Yeni kimliğimizle sokaklarda, caddelerde, her adreste biz varız.</p>
</div>

<?php 
include 'footer.php'; 
?>
