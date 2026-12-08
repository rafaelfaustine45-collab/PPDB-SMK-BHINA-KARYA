<?php
require_once __DIR__ . '/admin_header.php';

$total = (int)$pdo->query('SELECT COUNT(*) FROM pendaftar')->fetchColumn();
$menunggu = (int)$pdo->query("SELECT COUNT(*) FROM pendaftar WHERE status='Menunggu Verifikasi'")->fetchColumn();
$diverifikasi = (int)$pdo->query("SELECT COUNT(*) FROM pendaftar WHERE status='Diverifikasi'")->fetchColumn();
$diterima = (int)$pdo->query("SELECT COUNT(*) FROM pendaftar WHERE status='Diterima'")->fetchColumn();
$ditolak = (int)$pdo->query("SELECT COUNT(*) FROM pendaftar WHERE status='Tidak Diterima'")->fetchColumn();

$recent = $pdo->query('SELECT id, nomor_pendaftaran, nisn, nama_lengkap, asal_sekolah, pilihan_1, pilihan_2, status, created_at FROM pendaftar ORDER BY created_at DESC LIMIT 8')->fetchAll();

$total_pesanan = 0;
$pesanan_baru = 0;
try {
    $total_pesanan = (int)$pdo->query('SELECT COUNT(*) FROM pesanan_produk')->fetchColumn();
    $pesanan_baru = (int)$pdo->query("SELECT COUNT(*) FROM pesanan_produk WHERE status='Menunggu Konfirmasi'")->fetchColumn();
} catch (Throwable $e) {}

// --- DATA UNTUK GRAFIK & ANALITIK ---
// 1. Peminat Jurusan (Pilihan 1)
$jurusan_counts = ['TP' => 0, 'TKR' => 0, 'PPLG' => 0];
$stmt_j = $pdo->query("SELECT pilihan_1, COUNT(*) as c FROM pendaftar GROUP BY pilihan_1");
while ($row = $stmt_j->fetch()) {
    if (isset($jurusan_counts[$row['pilihan_1']])) {
        $jurusan_counts[$row['pilihan_1']] = (int)$row['c'];
    }
}

// 2. Top 5 SMP/MTs Asal Sekolah
$stmt_s = $pdo->query("SELECT asal_sekolah, COUNT(*) as c FROM pendaftar WHERE asal_sekolah IS NOT NULL AND asal_sekolah != '' GROUP BY asal_sekolah ORDER BY c DESC LIMIT 5");
$top_sekolah = $stmt_s->fetchAll();

// 3. Distribusi Gender
$gender_counts = ['L' => 0, 'P' => 0];
$stmt_g = $pdo->query("SELECT jenis_kelamin, COUNT(*) as c FROM pendaftar GROUP BY jenis_kelamin");
while ($row = $stmt_g->fetch()) {
    if ($row['jenis_kelamin'] === 'L' || $row['jenis_kelamin'] === 'P') {
        $gender_counts[$row['jenis_kelamin']] = (int)$row['c'];
    }
}

// 4. Tren Pendaftaran 7 Hari Terakhir
$trend_labels = [];
$trend_data = [];
for ($i = 6; $i >= 0; $i--) {
    $d = date('Y-m-d', strtotime("-$i days"));
    $d_label = date('d M', strtotime("-$i days"));
    $trend_labels[] = $d_label;
    $trend_data[$d] = 0;
}
$stmt_t = $pdo->query("SELECT DATE(created_at) as tgl, COUNT(*) as c FROM pendaftar WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 6 DAY) GROUP BY DATE(created_at)");
while ($row = $stmt_t->fetch()) {
    if (isset($trend_data[$row['tgl']])) {
        $trend_data[$row['tgl']] = (int)$row['c'];
    }
}
$trend_values = array_values($trend_data);

// 5. Kuota Jurusan
$kuota = ['TP' => 72, 'TKR' => 108, 'PPLG' => 72];
$settingsFile = dirname(__DIR__) . '/config/settings.json';
if (file_exists($settingsFile)) {
    $settingsData = json_decode(file_get_contents($settingsFile), true);
    if (!empty($settingsData['kuota'])) {
        $kuota = array_merge($kuota, $settingsData['kuota']);
    }
}

$topbar_action = '<a href="data-pendaftar" class="topbar-btn primary"><i class="fas fa-list-check"></i> <span>Kelola Data</span></a>';

render_admin_layout_start('dashboard', 'Dashboard Admin', ['Dashboard' => ''], $topbar_action);
?>

<div class="page-header-row">
    <div>
        <h1>Dashboard PPDB</h1>
        <p>Ringkasan statistik penerimaan peserta didik baru SMK Bhina Karya Karanganyar.</p>
    </div>
    <div style="display:flex; gap:10px;">
        <a href="data-pendaftar" class="topbar-btn primary">
            <i class="fas fa-users"></i>
            <span>Semua Data (<?=$total?>)</span>
        </a>
        <a href="../ppdb" target="_blank" class="topbar-btn gold">
            <i class="fas fa-user-plus"></i>
            <span>Input Pendaftar</span>
        </a>
    </div>
</div>

<?php
$gelombang_aktif = $settingsData['gelombang_nama'] ?? 'Gelombang 1 - 2026/2027';
$status_ppdb_aktif = $settingsData['status_ppdb'] ?? 'buka';
$wa_panitia_aktif = $settingsData['no_wa_panitia'] ?? '0812-8075-9980';
$biaya_daftar_aktif = $settingsData['biaya_daftar'] ?? 'GRATIS (Bebas Biaya)';
?>
<!-- KARTU PROFIL SEKOLAH & LOGO RESMI (DASHBOARD HERO) -->
<div class="school-profile-card">
    <div class="school-profile-main">
        <div class="school-logo-badge" title="Logo Resmi SMK Bhina Karya Karanganyar">
            <img src="https://smk.bhinakaryakaranganyar.sch.id/wp-content/uploads/2023/04/LogoDesktopDark-1.png" alt="Logo SMK Bhina Karya Karanganyar" class="school-logo-img">
        </div>
        <div class="school-profile-info">
            <div class="school-profile-tags">
                <span class="tag-akreditasi"><i class="fas fa-award"></i> Akreditasi A (Unggul)</span>
                <span class="tag-npsn"><i class="fas fa-hashtag"></i> NPSN: 20312015</span>
                <span class="tag-status"><i class="fas fa-circle-check"></i> PPDB <?=strtoupper(h($status_ppdb_aktif))?></span>
            </div>
            <h2>SMK Bhina Karya Karanganyar</h2>
            <p class="school-address">
                <i class="fas fa-location-dot"></i> Jl. Ronggowarsito, Pos Deket, Karanganyar, Jawa Tengah 57714
                <span class="bullet-sep">•</span>
                <i class="fas fa-phone"></i> (0271) 495147
                <span class="bullet-sep">•</span>
                <i class="fab fa-whatsapp"></i> WA: <?=h($wa_panitia_aktif)?>
            </p>
            <div class="school-meta-pills">
                <span class="pill-item">
                    <i class="fas fa-calendar-check"></i>
                    <strong>Gelombang:</strong> <?=h($gelombang_aktif)?>
                </span>
                <span class="pill-item">
                    <i class="fas fa-users-viewfinder"></i>
                    <strong>Daya Tampung:</strong> <?=array_sum($kuota)?> Kursi (TP, TKR, PPLG)
                </span>
                <span class="pill-item">
                    <i class="fas fa-tag"></i>
                    <strong>Biaya:</strong> <?=h($biaya_daftar_aktif)?>
                </span>
            </div>
        </div>
    </div>
    <div class="school-profile-actions">
        <a href="../" target="_blank" class="school-act-btn website" title="Kunjungi Website Publik Sekolah">
            <i class="fas fa-globe"></i>
            <span>Portal Sekolah</span>
        </a>
        <a href="pengaturan" class="school-act-btn kuota" title="Atur Kuota & Gelombang Pendaftaran">
            <i class="fas fa-sliders"></i>
            <span>Pengaturan PPDB</span>
        </a>
        <a href="cetak-rekap" class="school-act-btn rekap" title="Buka Rekapitulasi Berita Acara">
            <i class="fas fa-file-invoice"></i>
            <span>Cetak Rekap</span>
        </a>
    </div>
</div>

<!-- STATS CARDS -->
<div class="admin-stats-grid">
    <div class="stat-box primary">
        <div class="stat-icon">
            <i class="fas fa-users"></i>
        </div>
        <div class="stat-info">
            <span class="stat-title">Total Pendaftar</span>
            <h3 class="stat-value"><?=$total?></h3>
        </div>
    </div>

    <div class="stat-box warning">
        <div class="stat-icon">
            <i class="fas fa-hourglass-half"></i>
        </div>
        <div class="stat-info">
            <span class="stat-title">Menunggu</span>
            <h3 class="stat-value"><?=$menunggu?></h3>
        </div>
    </div>

    <div class="stat-box info">
        <div class="stat-icon">
            <i class="fas fa-shield-halved"></i>
        </div>
        <div class="stat-info">
            <span class="stat-title">Diverifikasi</span>
            <h3 class="stat-value"><?=$diverifikasi?></h3>
        </div>
    </div>

    <div class="stat-box success">
        <div class="stat-icon">
            <i class="fas fa-circle-check"></i>
        </div>
        <div class="stat-info">
            <span class="stat-title">Diterima</span>
            <h3 class="stat-value"><?=$diterima?></h3>
        </div>
    </div>

    <div class="stat-box danger">
        <div class="stat-icon">
            <i class="fas fa-circle-xmark"></i>
        </div>
        <div class="stat-info">
            <span class="stat-title">Tidak Diterima</span>
            <h3 class="stat-value"><?=$ditolak?></h3>
        </div>
    </div>
</div>

<!-- QUICK BLUD BANNER -->
<div class="admin-card" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:16px; margin-bottom:25px; background:linear-gradient(135deg, #0b2a4a 0%, #1e3a5f 100%); color:#fff; border:none; padding:22px 28px;">
    <div style="display:flex; align-items:center; gap:16px;">
        <div style="width:52px; height:52px; border-radius:14px; background:rgba(250,204,21,0.2); color:#facc15; display:flex; align-items:center; justify-content:center; font-size:24px;">
            <i class="fas fa-boxes-stacked"></i>
        </div>
        <div>
            <h3 style="color:#fff; font-size:18px; margin-bottom:4px;">Pesanan Produk BLUD (Teaching Factory)</h3>
            <p style="color:#cbd5e1; font-size:13.5px; margin:0;">Terdapat <strong style="color:#facc15;"><?=$pesanan_baru?> pesanan baru</strong> yang masuk dari formulir website (Total <?=$total_pesanan?> pesanan).</p>
        </div>
    </div>
    <div style="display:flex; gap:10px; flex-wrap:wrap;">
        <a href="produk" class="topbar-btn" style="background:rgba(255,255,255,0.2); color:#fff; border:none;">
            <i class="fas fa-boxes-packing"></i>
            <span>Kelola Produk</span>
        </a>
        <a href="fasilitas" class="topbar-btn" style="background:rgba(255,255,255,0.2); color:#fff; border:none;">
            <i class="fas fa-school"></i>
            <span>Kelola Fasilitas</span>
        </a>
        <a href="bkk" class="topbar-btn" style="background:rgba(255,255,255,0.2); color:#fff; border:none;">
            <i class="fas fa-briefcase"></i>
            <span>Kelola BKK</span>
        </a>
        <a href="data-pesanan" class="topbar-btn gold">
            <i class="fas fa-list-check"></i>
            <span>Pesanan Masuk (<?=$total_pesanan?>)</span>
        </a>
    </div>
</div>

<!-- ANALYTICS CHARTS GRID -->
<div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(360px, 1fr)); gap:22px; margin-bottom:25px;">
    <!-- Chart 1: Peminat Jurusan & Kuota Progress -->
    <div class="admin-card" style="margin-bottom:0;">
        <div class="admin-card-header">
            <h3><i class="fas fa-chart-pie" style="color:#0284c7;"></i> Peminat & Kuota Jurusan</h3>
            <a href="pengaturan" class="topbar-btn" style="font-size:12px; padding:4px 10px;" title="Atur Kuota">
                <i class="fas fa-sliders"></i> Atur Kuota
            </a>
        </div>
        <div style="position:relative; height:240px; margin-bottom:16px;">
            <canvas id="chartJurusan"></canvas>
        </div>
        <!-- Progress Bars Kuota -->
        <div style="display:flex; flex-direction:column; gap:12px; border-top:1px dashed #e2e8f0; padding-top:16px;">
            <?php 
            $jur_names = [
                'TP' => ['label' => 'Teknik Pemesinan (TP)', 'color' => '#0284c7'],
                'TKR' => ['label' => 'Teknik Kendaraan Ringan (TKR)', 'color' => '#10b981'],
                'PPLG' => ['label' => 'PPLG (RPL / Rekayasa Perangkat Lunak)', 'color' => '#f59e0b'],
            ];
            foreach ($jur_names as $jk => $jcfg): 
                $count = $jurusan_counts[$jk] ?? 0;
                $max_k = max(1, $kuota[$jk] ?? 72);
                $pct = min(100, round(($count / $max_k) * 100));
            ?>
            <div>
                <div style="display:flex; justify-content:space-between; font-size:12.5px; font-weight:600; margin-bottom:4px;">
                    <span style="color:#334155;"><?=$jcfg['label']?></span>
                    <span style="color:#0b2a4a;"><strong><?=$count?></strong> / <?=$max_k?> Siswa (<?=$pct?>%)</span>
                </div>
                <div style="width:100%; height:8px; background:#e2e8f0; border-radius:4px; overflow:hidden;">
                    <div style="width:<?=$pct?>%; height:100%; background:<?=$jcfg['color']?>; border-radius:4px; transition:width 0.6s ease;"></div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Chart 2: Tren Pendaftaran 7 Hari -->
    <div class="admin-card" style="margin-bottom:0;">
        <div class="admin-card-header">
            <h3><i class="fas fa-chart-line" style="color:#10b981;"></i> Tren Pendaftaran 7 Hari Terakhir</h3>
            <span style="font-size:12px; color:#64748b; font-weight:600;">Update Realtime</span>
        </div>
        <div style="position:relative; height:240px; margin-bottom:14px;">
            <canvas id="chartTren"></canvas>
        </div>
        <p style="font-size:12.5px; color:#64748b; margin:0; line-height:1.5; border-top:1px dashed #e2e8f0; padding-top:12px;">
            <i class="fas fa-circle-info" style="color:#0284c7;"></i> Grafik memantau laju pendaftaran online calon siswa baru untuk mengukur efektivitas sosialisasi dan promosi sekolah.
        </p>
    </div>
</div>

<div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(360px, 1fr)); gap:22px; margin-bottom:25px;">
    <!-- Chart 3: Top 5 SMP/MTs -->
    <div class="admin-card" style="margin-bottom:0;">
        <div class="admin-card-header">
            <h3><i class="fas fa-school" style="color:#8b5cf6;"></i> Top Asal Sekolah (SMP / MTs)</h3>
            <span style="font-size:12px; color:#64748b; font-weight:600;">Terbanyak</span>
        </div>
        <div style="position:relative; height:220px;">
            <canvas id="chartSekolah"></canvas>
        </div>
    </div>

    <!-- Chart 4: Rasio Gender Siswa -->
    <div class="admin-card" style="margin-bottom:0;">
        <div class="admin-card-header">
            <h3><i class="fas fa-venus-mars" style="color:#ec4899;"></i> Rasio Gender Pendaftar</h3>
            <span style="font-size:12px; color:#64748b; font-weight:600;">Laki-laki vs Perempuan</span>
        </div>
        <div style="position:relative; height:220px;">
            <canvas id="chartGender"></canvas>
        </div>
    </div>
</div>

<!-- RECENT APPLICANTS TABLE -->
<div class="admin-card">
    <div class="admin-card-header">
        <h3><i class="fas fa-clock-rotate-left"></i> Pendaftar Terbaru</h3>
        <a href="data-pendaftar" class="topbar-btn">
            <span>Lihat Semua Pendaftar</span>
            <i class="fas fa-chevron-right" style="font-size:11px;"></i>
        </a>
    </div>

    <div class="table-scroll-hint">
        <i class="fas fa-arrows-left-right" style="color:#0284c7;"></i>
        <span>Geser atau drag tabel ke samping untuk melihat kolom lengkap</span>
    </div>
    <div class="table-responsive">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>No. Pendaftaran</th>
                    <th>Calon Siswa</th>
                    <th>Asal Sekolah</th>
                    <th>Pilihan Jurusan</th>
                    <th>Status</th>
                    <th>Waktu Daftar</th>
                    <th style="text-align:right;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($recent as $r): 
                    $initial = strtoupper(substr($r['nama_lengkap'], 0, 1));
                    $date = date('d M Y, H:i', strtotime($r['created_at']));
                ?>
                <tr>
                    <td>
                        <span class="reg-badge"><?=h($r['nomor_pendaftaran'])?></span>
                    </td>
                    <td>
                        <div class="applicant-cell">
                            <div class="applicant-avatar"><?=$initial?></div>
                            <div class="applicant-meta">
                                <h5><?=h($r['nama_lengkap'])?></h5>
                                <small>NISN: <?=h($r['nisn'])?></small>
                            </div>
                        </div>
                    </td>
                    <td>
                        <span style="font-weight:600; color:#334155;"><?=h($r['asal_sekolah'])?></span>
                    </td>
                    <td>
                        <div style="font-size:13px; font-weight:600; color:#0b2a4a;">
                            <?=h(jurusan_admin($r['pilihan_1']))?>
                        </div>
                        <?php if ($r['pilihan_2']): ?>
                            <small style="color:#64748b;">Pil 2: <?=h(jurusan_admin($r['pilihan_2']))?></small>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?=status_badge($r['status'])?>
                    </td>
                    <td>
                        <span style="font-size:12.5px; color:#64748b;"><?=h($date)?></span>
                    </td>
                    <td style="text-align:right;">
                        <div class="action-btns" style="justify-content: flex-end;">
                            <a href="detail_pendaftar.php?id=<?=$r['id']?>" class="act-btn detail" title="Lihat Detail">
                                <i class="fas fa-eye"></i>
                            </a>
                            <a href="edit_pendaftar.php?id=<?=$r['id']?>" class="act-btn edit" title="Edit Data">
                                <i class="fas fa-pen-to-square"></i>
                            </a>
                            <a href="hapus_pendaftar.php?id=<?=$r['id']?>" class="act-btn delete" title="Hapus Data" onclick="return confirm('Apakah Anda yakin ingin menghapus data pendaftar ini? Dokumen terkait juga akan dihapus.');">
                                <i class="fas fa-trash-can"></i>
                            </a>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>

                <?php if (empty($recent)): ?>
                <tr>
                    <td colspan="7" style="text-align:center; padding:50px 20px; color:#64748b;">
                        <i class="fas fa-user-slash" style="font-size:36px; color:#cbd5e1; margin-bottom:12px; display:block;"></i>
                        Belum ada data pendaftar masuk.
                    </td>
                </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // 1. Chart Peminat Jurusan
    const ctxJurusan = document.getElementById('chartJurusan');
    if (ctxJurusan) {
        new Chart(ctxJurusan, {
            type: 'doughnut',
            data: {
                labels: ['Teknik Pemesinan', 'Teknik Kendaraan Ringan', 'PPLG'],
                datasets: [{
                    data: [<?= (int)$jurusan_counts['TP'] ?>, <?= (int)$jurusan_counts['TKR'] ?>, <?= (int)$jurusan_counts['PPLG'] ?>],
                    backgroundColor: ['#0284c7', '#10b981', '#f59e0b'],
                    borderWidth: 2,
                    borderColor: '#ffffff',
                    hoverOffset: 6
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { position: 'bottom', labels: { boxWidth: 12, font: { size: 12 } } }
                },
                cutout: '65%'
            }
        });
    }

    // 2. Chart Tren Pendaftaran (7 Hari)
    const ctxTren = document.getElementById('chartTren');
    if (ctxTren) {
        new Chart(ctxTren, {
            type: 'line',
            data: {
                labels: <?= json_encode($trend_labels) ?>,
                datasets: [{
                    label: 'Pendaftar Baru',
                    data: <?= json_encode($trend_values) ?>,
                    borderColor: '#10b981',
                    backgroundColor: 'rgba(16, 185, 129, 0.1)',
                    fill: true,
                    tension: 0.35,
                    pointBackgroundColor: '#10b981',
                    pointRadius: 4,
                    pointHoverRadius: 6
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: { stepSize: 1 }
                    }
                },
                plugins: {
                    legend: { display: false }
                }
            }
        });
    }

    // 3. Chart Top Sekolah
    const ctxSekolah = document.getElementById('chartSekolah');
    if (ctxSekolah) {
        const sekolahLabels = <?= json_encode(array_column($top_sekolah, 'asal_sekolah')) ?>;
        const sekolahData = <?= json_encode(array_map('intval', array_column($top_sekolah, 'c'))) ?>;
        new Chart(ctxSekolah, {
            type: 'bar',
            data: {
                labels: sekolahLabels.length > 0 ? sekolahLabels : ['Belum ada data'],
                datasets: [{
                    label: 'Jumlah Siswa',
                    data: sekolahData.length > 0 ? sekolahData : [0],
                    backgroundColor: '#8b5cf6',
                    borderRadius: 6
                }]
            },
            options: {
                indexAxis: 'y',
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    x: { beginAtZero: true, ticks: { stepSize: 1 } }
                },
                plugins: {
                    legend: { display: false }
                }
            }
        });
    }

    // 4. Chart Gender
    const ctxGender = document.getElementById('chartGender');
    if (ctxGender) {
        new Chart(ctxGender, {
            type: 'pie',
            data: {
                labels: ['Laki-laki (L)', 'Perempuan (P)'],
                datasets: [{
                    data: [<?= (int)$gender_counts['L'] ?>, <?= (int)$gender_counts['P'] ?>],
                    backgroundColor: ['#0284c7', '#ec4899'],
                    borderWidth: 2,
                    borderColor: '#ffffff'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { position: 'bottom', labels: { boxWidth: 12, font: { size: 12 } } }
                }
            }
        });
    }
});
</script>

<?php
render_admin_layout_end();
?>
