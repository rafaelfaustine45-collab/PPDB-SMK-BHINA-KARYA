<?php
require_once __DIR__ . '/admin_header.php';

$settingsFile = dirname(__DIR__) . '/config/settings.json';

// Default settings configuration
$settings = [
    'gelombang_nama'  => 'Gelombang 1 - Jalur Prestasi & Reguler 2026/2027',
    'status_ppdb'     => 'buka', // 'buka' or 'tutup'
    'tanggal_mulai'   => '2026-01-05',
    'deadline_ppdb'   => '2026-07-20',
    'tahun_ajaran'    => '2026/2027',
    'no_wa_panitia'   => '0812-8075-9980',
    'biaya_daftar'    => 'GRATIS (Bebas Biaya)',
    'pengumuman_ppdb' => 'Pendaftaran Gelombang 1 tahun ajaran 2026/2027 telah dibuka! Dapatkan fasilitas bebas biaya pendaftaran.',
    'kuota' => [
        'TP'   => 72,
        'TKR'  => 108,
        'PPLG' => 72
    ],
    'updated_at' => date('Y-m-d H:i:s')
];

// Load existing settings if file exists
if (file_exists($settingsFile)) {
    $existing = json_decode(file_get_contents($settingsFile), true);
    if (is_array($existing)) {
        $settings = array_merge($settings, $existing);
        if (isset($existing['kuota']) && is_array($existing['kuota'])) {
            $settings['kuota'] = array_merge($settings['kuota'], $existing['kuota']);
        }
    }
}

$msg_success = '';
$msg_error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        csrf_validate();
        $gelombang_nama  = clean_str($_POST['gelombang_nama'] ?? '');
        $status_ppdb     = trim($_POST['status_ppdb'] ?? 'buka');
        $tanggal_mulai   = trim($_POST['tanggal_mulai'] ?? '');
        $deadline_ppdb   = trim($_POST['deadline_ppdb'] ?? '');
        $tahun_ajaran    = clean_str($_POST['tahun_ajaran'] ?? '2026/2027');
        $no_wa_panitia   = trim($_POST['no_wa_panitia'] ?? '');
        $biaya_daftar    = clean_str($_POST['biaya_daftar'] ?? '');
        $pengumuman_ppdb = clean_str($_POST['pengumuman_ppdb'] ?? '');

        $kuota_tp   = max(1, min(500, (int)($_POST['kuota_tp'] ?? 72)));
        $kuota_tkr  = max(1, min(500, (int)($_POST['kuota_tkr'] ?? 108)));
        $kuota_pplg = max(1, min(500, (int)($_POST['kuota_pplg'] ?? 72)));

        $settings = [
            'gelombang_nama'  => $gelombang_nama ?: 'Gelombang 1 2026/2027',
            'status_ppdb'     => in_array($status_ppdb, ['buka', 'tutup'], true) ? $status_ppdb : 'buka',
            'tanggal_mulai'   => $tanggal_mulai ?: '2026-01-05',
            'deadline_ppdb'   => $deadline_ppdb,
            'tahun_ajaran'    => $tahun_ajaran ?: '2026/2027',
            'no_wa_panitia'   => $no_wa_panitia ?: '0812-8075-9980',
            'biaya_daftar'    => $biaya_daftar ?: 'GRATIS (Bebas Biaya)',
            'pengumuman_ppdb' => $pengumuman_ppdb,
            'kuota' => [
                'TP'   => $kuota_tp,
                'TKR'  => $kuota_tkr,
                'PPLG' => $kuota_pplg
            ],
            'updated_at' => date('Y-m-d H:i:s')
        ];

        file_put_contents($settingsFile, json_encode($settings, JSON_PRETTY_PRINT));
        $msg_success = "Pengaturan gelombang dan kuota PPDB berhasil disimpan!";
    } catch (Throwable $e) {
        $msg_error = "Gagal menyimpan pengaturan: " . $e->getMessage();
    }
}

// Fetch current applicant count per jurusan
$counts = ['TP' => 0, 'TKR' => 0, 'PPLG' => 0];
$stmt_j = $pdo->query("SELECT pilihan_1, COUNT(*) as c FROM pendaftar GROUP BY pilihan_1");
while ($r = $stmt_j->fetch()) {
    if (isset($counts[$r['pilihan_1']])) {
        $counts[$r['pilihan_1']] = (int)$r['c'];
    }
}

$total_kuota   = array_sum($settings['kuota']);
$total_terisi  = array_sum($counts);
$sisa_kuota    = max(0, $total_kuota - $total_terisi);
$pct_total     = $total_kuota > 0 ? min(100, round(($total_terisi / $total_kuota) * 100)) : 0;
$estimasi_rombel = round($total_kuota / 36, 1);

$topbar_action = '
<div style="display:flex; gap:10px; align-items:center;">
    <a href="../ppdb" target="_blank" class="topbar-btn" title="Lihat Formulir Publik">
        <i class="fas fa-eye"></i> <span>Preview Form</span>
    </a>
    <button type="submit" form="formPengaturan" class="topbar-btn primary">
        <i class="fas fa-floppy-disk"></i> <span>Simpan</span>
    </button>
</div>';

render_admin_layout_start('pengaturan', 'Pengaturan Kuota & Gelombang PPDB', ['Pengaturan' => ''], $topbar_action);
?>

<?php if (!empty($msg_success)): ?>
    <div class="admin-alert ok" style="margin-bottom:20px;">
        <i class="fas fa-circle-check" style="font-size:18px;"></i>
        <div><?= h($msg_success) ?></div>
    </div>
<?php endif; ?>

<?php if (!empty($msg_error)): ?>
    <div class="admin-alert warn" style="margin-bottom:20px; background:#fef2f2; border-color:#ef4444; color:#991b1b;">
        <i class="fas fa-triangle-exclamation" style="font-size:18px; color:#ef4444;"></i>
        <div><?= h($msg_error) ?></div>
    </div>
<?php endif; ?>

<!-- PAGE HEADER -->
<div class="page-header-row" style="margin-bottom:20px;">
    <div>
        <h1>Pengaturan Kuota & Gelombang PPDB</h1>
        <p>Atur periode pendaftaran, nama gelombang, status penerimaan, dan target daya tampung per program keahlian secara terpadu.</p>
    </div>
    <div style="display:flex; gap:10px; align-items:center;">
        <span style="font-size:12px; color:#64748b; background:#ffffff; border:1px solid #e2e8f0; padding:6px 12px; border-radius:8px;">
            <i class="fas fa-clock-rotate-left"></i> Terakhir Diperbarui: <strong><?= !empty($settings['updated_at']) ? date('d/m/Y H:i', strtotime($settings['updated_at'])) : '-' ?></strong>
        </span>
    </div>
</div>

<!-- KPI SUMMARY STATS -->
<div class="settings-kpi-grid">
    <!-- KPI 1: Status & Gelombang -->
    <div class="settings-kpi-card">
        <div class="settings-kpi-icon <?= $settings['status_ppdb'] === 'buka' ? 'success' : 'warning' ?>">
            <i class="fas <?= $settings['status_ppdb'] === 'buka' ? 'fa-door-open' : 'fa-lock' ?>"></i>
        </div>
        <div class="settings-kpi-info" style="overflow:hidden;">
            <h4>Status Penerimaan</h4>
            <div class="val" style="font-size:16px;">
                <span style="display:inline-block; padding:2px 8px; border-radius:6px; font-size:12px; font-weight:700; background:<?= $settings['status_ppdb'] === 'buka' ? '#ecfdf5; color:#047857;' : '#fef2f2; color:#b91c1c;' ?>">
                    <i class="fas <?= $settings['status_ppdb'] === 'buka' ? 'fa-circle-check' : 'fa-circle-pause' ?>"></i> <?= strtoupper($settings['status_ppdb']) ?>
                </span>
            </div>
            <div class="sub" style="white-space:nowrap; overflow:hidden; text-overflow:ellipsis;" title="<?= h($settings['gelombang_nama']) ?>">
                <?= h($settings['gelombang_nama']) ?>
            </div>
        </div>
    </div>

    <!-- KPI 2: Total Daya Tampung -->
    <div class="settings-kpi-card">
        <div class="settings-kpi-icon primary">
            <i class="fas fa-users-viewfinder"></i>
        </div>
        <div class="settings-kpi-info">
            <h4>Total Kuota Siswa</h4>
            <div class="val" id="summaryTotalKuota"><?= $total_kuota ?> <span style="font-size:13px; font-weight:600; color:#64748b;">Kursi</span></div>
            <div class="sub" id="summaryRombel">Estimasi ~<?= $estimasi_rombel ?> Rombongan Belajar</div>
        </div>
    </div>

    <!-- KPI 3: Calon Siswa Masuk -->
    <div class="settings-kpi-card">
        <div class="settings-kpi-icon warning">
            <i class="fas fa-user-check"></i>
        </div>
        <div class="settings-kpi-info">
            <h4>Pendaftar Masuk</h4>
            <div class="val"><?= $total_terisi ?> <span style="font-size:13px; font-weight:600; color:#64748b;">Siswa</span></div>
            <div class="sub"><?= $pct_total ?>% kapasitas terisi</div>
        </div>
    </div>

    <!-- KPI 4: Sisa Kuota Sekolah -->
    <div class="settings-kpi-card">
        <div class="settings-kpi-icon indigo">
            <i class="fas fa-chair"></i>
        </div>
        <div class="settings-kpi-info">
            <h4>Sisa Kursi Tersedia</h4>
            <div class="val" id="summarySisaKuota"><?= $sisa_kuota ?> <span style="font-size:13px; font-weight:600; color:#64748b;">Kursi</span></div>
            <div class="sub">Untuk 3 program keahlian</div>
        </div>
    </div>
</div>

<!-- FORM PENGATURAN -->
<form method="POST" action="" id="formPengaturan">
    <?= csrf_field() ?>

    <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(420px, 1fr)); gap:24px; align-items:start;">

        <!-- KOLOM 1: PERIODE & GELOMBANG PENDAFTARAN -->
        <div class="admin-card" style="margin-bottom:0;">
            <div class="admin-card-header">
                <h3><i class="fas fa-calendar-check" style="color:#0284c7;"></i> Periode & Gelombang Pendaftaran</h3>
                <span style="font-size:12px; font-weight:600; color:#0284c7; background:#e0f2fe; padding:3px 8px; border-radius:6px;">
                    TA <?= h($settings['tahun_ajaran'] ?? '2026/2027') ?>
                </span>
            </div>

            <div class="admin-card-body">
                <!-- Status Penerimaan -->
                <div style="margin-bottom:20px;">
                    <label style="display:block; font-size:13px; font-weight:700; color:#1e293b; margin-bottom:8px;">
                        Status Penerimaan Calon Siswa
                    </label>
                    <div class="status-radio-grid">
                        <label class="status-radio-option">
                            <input type="radio" name="status_ppdb" value="buka" <?= $settings['status_ppdb'] === 'buka' ? 'checked' : '' ?>>
                            <div class="status-radio-card buka">
                                <i class="fas fa-circle-check" style="color:#10b981; font-size:18px; margin-top:2px;"></i>
                                <div>
                                    <strong style="display:block; font-size:13.5px; color:#065f46;">Buka Pendaftaran</strong>
                                    <span style="font-size:12px; color:#475569;">Formulir online aktif & menerima pendaftar</span>
                                </div>
                            </div>
                        </label>
                        <label class="status-radio-option">
                            <input type="radio" name="status_ppdb" value="tutup" <?= $settings['status_ppdb'] === 'tutup' ? 'checked' : '' ?>>
                            <div class="status-radio-card tutup">
                                <i class="fas fa-circle-xmark" style="color:#ef4444; font-size:18px; margin-top:2px;"></i>
                                <div>
                                    <strong style="display:block; font-size:13.5px; color:#991b1b;">Tutup Sementara</strong>
                                    <span style="font-size:12px; color:#475569;">Formulir dinonaktifkan sementara</span>
                                </div>
                            </div>
                        </label>
                    </div>
                </div>

                <!-- Nama Gelombang & Presets -->
                <div style="margin-bottom:18px;">
                    <label style="display:block; font-size:13px; font-weight:700; color:#1e293b; margin-bottom:6px;">
                        Nama Gelombang / Jalur Aktif <span style="color:#ef4444;">*</span>
                    </label>
                    <input type="text" id="inputGelombangNama" name="gelombang_nama" value="<?= h($settings['gelombang_nama']) ?>" required
                           style="width:100%; padding:10px 14px; border:1.5px solid #cbd5e1; border-radius:8px; font-size:14px; color:#0f172a; box-sizing:border-box;">
                    
                    <div class="preset-pill-group">
                        <span style="font-size:11.5px; color:#64748b; align-self:center;">Pilih Cepat:</span>
                        <button type="button" class="preset-pill-btn" onclick="setGelombang('Gelombang 1 - Jalur Prestasi & Reguler 2026/2027')">Gelombang 1</button>
                        <button type="button" class="preset-pill-btn" onclick="setGelombang('Gelombang 2 - Jalur Reguler 2026/2027')">Gelombang 2</button>
                        <button type="button" class="preset-pill-btn" onclick="setGelombang('Gelombang Khusus (Early Bird) 2026/2027')">Gelombang Khusus</button>
                        <button type="button" class="preset-pill-btn" onclick="setGelombang('Jalur Prestasi Akademik & Non-Akademik 2026/2027')">Jalur Prestasi</button>
                        <button type="button" class="preset-pill-btn" onclick="setGelombang('Jalur Afirmasi & Mitra Industri 2026/2027')">Jalur Afirmasi</button>
                    </div>
                </div>

                <!-- Tahun Ajaran & Jadwal Rentang -->
                <div style="display:grid; grid-template-columns:1fr 1fr; gap:14px; margin-bottom:18px;">
                    <div>
                        <label style="display:block; font-size:13px; font-weight:700; color:#1e293b; margin-bottom:6px;">
                            Tanggal Mulai Buka
                        </label>
                        <input type="date" name="tanggal_mulai" value="<?= h($settings['tanggal_mulai'] ?? '2026-01-05') ?>"
                               style="width:100%; padding:9px 12px; border:1.5px solid #cbd5e1; border-radius:8px; font-size:13px; color:#0f172a; box-sizing:border-box;">
                    </div>
                    <div>
                        <label style="display:block; font-size:13px; font-weight:700; color:#1e293b; margin-bottom:6px;">
                            Batas Akhir (Deadline)
                        </label>
                        <input type="date" name="deadline_ppdb" value="<?= h($settings['deadline_ppdb']) ?>"
                               style="width:100%; padding:9px 12px; border:1.5px solid #cbd5e1; border-radius:8px; font-size:13px; color:#0f172a; box-sizing:border-box;">
                    </div>
                </div>

                <!-- Kontak WA Panitia & Biaya Pendaftaran -->
                <div style="display:grid; grid-template-columns:1fr 1fr; gap:14px; margin-bottom:18px;">
                    <div>
                        <label style="display:block; font-size:13px; font-weight:700; color:#1e293b; margin-bottom:6px;">
                            WhatsApp Call Center
                        </label>
                        <div style="position:relative;">
                            <input type="text" id="inputNoWa" name="no_wa_panitia" value="<?= h($settings['no_wa_panitia']) ?>" placeholder="0812-xxxx-xxxx"
                                   style="width:100%; padding:9px 12px; border:1.5px solid #cbd5e1; border-radius:8px; font-size:13px; color:#0f172a; box-sizing:border-box;">
                        </div>
                    </div>
                    <div>
                        <label style="display:block; font-size:13px; font-weight:700; color:#1e293b; margin-bottom:6px;">
                            Biaya Pendaftaran
                        </label>
                        <input type="text" name="biaya_daftar" value="<?= h($settings['biaya_daftar']) ?>" placeholder="GRATIS (Bebas Biaya)"
                               style="width:100%; padding:9px 12px; border:1.5px solid #cbd5e1; border-radius:8px; font-size:13px; color:#0f172a; box-sizing:border-box;">
                    </div>
                </div>

                <!-- Pengumuman Tambahan untuk Calon Siswa -->
                <div style="margin-bottom:10px;">
                    <label style="display:block; font-size:13px; font-weight:700; color:#1e293b; margin-bottom:6px;">
                        Pesan Pengumuman / Catatan Panitia <span style="font-weight:400; color:#64748b; font-size:12px;">(Tampil di Form Siswa)</span>
                    </label>
                    <textarea name="pengumuman_ppdb" rows="3" style="width:100%; padding:10px 12px; border:1.5px solid #cbd5e1; border-radius:8px; font-size:13px; color:#0f172a; resize:vertical; box-sizing:border-box;" placeholder="Contoh: Pendaftaran gelombang 1 dibuka hingga 20 Juli 2026. Bebas biaya pendaftaran dan seragam untuk 50 pendaftar pertama."><?= h($settings['pengumuman_ppdb'] ?? '') ?></textarea>
                </div>
            </div>
        </div>

        <!-- KOLOM 2: TARGET KUOTA DAYA TAMPUNG JURUSAN -->
        <div class="admin-card" style="margin-bottom:0;">
            <div class="admin-card-header">
                <h3><i class="fas fa-layer-group" style="color:#10b981;"></i> Target Kuota Daya Tampung Siswa</h3>
                <span style="font-size:12px; color:#64748b; font-weight:600;">Standar 36 Siswa/Rombel</span>
            </div>

            <div class="admin-card-body">
                <p style="color:#64748b; font-size:13px; margin-bottom:18px; line-height:1.5;">
                    Tentukan kapasitas maksimal kursi calon siswa baru per program keahlian. Sisa kuota akan dihitung secara real-time berdasarkan pilihan jurusan pendaftar.
                </p>

                <?php
                $jurusan_configs = [
                    'TP' => [
                        'kode' => 'TP',
                        'field' => 'kuota_tp',
                        'nama' => 'Teknik Pemesinan',
                        'sub' => 'TP - Manufaktur & CNC Presisi',
                        'icon' => 'fa-wrench',
                        'color' => '#0284c7',
                        'bg' => '#eff6ff',
                        'default_rombel' => 2
                    ],
                    'TKR' => [
                        'kode' => 'TKR',
                        'field' => 'kuota_tkr',
                        'nama' => 'Teknik Kendaraan Ringan',
                        'sub' => 'TKR - Otomotif & Diagnostik EFI',
                        'icon' => 'fa-car',
                        'color' => '#10b981',
                        'bg' => '#ecfdf5',
                        'default_rombel' => 3
                    ],
                    'PPLG' => [
                        'kode' => 'PPLG',
                        'field' => 'kuota_pplg',
                        'nama' => 'PPLG (RPL)',
                        'sub' => 'Pengembangan Perangkat Lunak & Gim',
                        'icon' => 'fa-code',
                        'color' => '#f59e0b',
                        'bg' => '#fffbeb',
                        'default_rombel' => 2
                    ]
                ];

                foreach ($jurusan_configs as $k => $jc):
                    $k_val = (int)($settings['kuota'][$k] ?? 72);
                    $c_val = (int)($counts[$k] ?? 0);
                    $rem_val = max(0, $k_val - $c_val);
                    $pct = $k_val > 0 ? min(100, round(($c_val / $k_val) * 100)) : 0;
                ?>
                <!-- KARTU JURUSAN <?= $k ?> -->
                <div class="jurusan-kuota-item" id="cardJurusan_<?= $k ?>">
                    <div class="jurusan-kuota-header">
                        <div class="jurusan-kuota-title">
                            <div class="jurusan-kuota-icon" style="background:<?= $jc['bg'] ?>; color:<?= $jc['color'] ?>;">
                                <i class="fas <?= $jc['icon'] ?>"></i>
                            </div>
                            <div>
                                <span style="display:block; font-size:14px; font-weight:700; color:#0f172a;"><?= $jc['nama'] ?></span>
                                <span style="font-size:11.5px; color:#64748b;"><?= $jc['sub'] ?></span>
                            </div>
                        </div>

                        <div style="text-align:right;">
                            <span id="badgeStatus_<?= $k ?>" style="display:inline-block; font-size:11.5px; font-weight:700; padding:2px 8px; border-radius:6px; background:<?= $rem_val > 0 ? '#ecfdf5; color:#065f46;' : '#fef2f2; color:#991b1b;' ?>">
                                <i class="fas <?= $rem_val > 0 ? 'fa-circle-check' : 'fa-circle-exclamation' ?>"></i> <?= $rem_val > 0 ? 'Tersedia' : 'Penuh' ?>
                            </span>
                        </div>
                    </div>

                    <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px; margin-bottom:10px;">
                        <!-- Stepper Input Kuota -->
                        <div class="kuota-stepper-wrap">
                            <span style="font-size:12.5px; font-weight:600; color:#475569;">Target Kuota:</span>
                            <button type="button" class="kuota-stepper-btn" onclick="stepKuota('<?= $jc['field'] ?>', -10)" title="Kurangi 10">-10</button>
                            <button type="button" class="kuota-stepper-btn" onclick="stepKuota('<?= $jc['field'] ?>', -1)" title="Kurangi 1">-</button>
                            
                            <input type="number" id="input_<?= $jc['field'] ?>" name="<?= $jc['field'] ?>"
                                   value="<?= $k_val ?>" min="1" max="500" required
                                   class="kuota-number-input" oninput="recalcKuota()">
                            
                            <button type="button" class="kuota-stepper-btn" onclick="stepKuota('<?= $jc['field'] ?>', 1)" title="Tambah 1">+</button>
                            <button type="button" class="kuota-stepper-btn" onclick="stepKuota('<?= $jc['field'] ?>', 10)" title="Tambah 10">+10</button>
                            <span style="font-size:13px; font-weight:600; color:#1e293b;">Kursi</span>
                        </div>

                        <!-- Real-time seats stats -->
                        <div style="font-size:12.5px; color:#475569;">
                            Terisi: <strong style="color:#0f172a;"><?= $c_val ?></strong> | 
                            Sisa: <strong id="sisa_<?= $k ?>" style="color:<?= $rem_val > 0 ? '#047857' : '#b91c1c' ?>;"><?= $rem_val ?></strong> Kursi
                            (<span id="pct_text_<?= $k ?>"><?= $pct ?>%</span>)
                        </div>
                    </div>

                    <!-- Preset Rombel Pills -->
                    <div style="display:flex; align-items:center; gap:6px; flex-wrap:wrap; font-size:11px; margin-bottom:8px;">
                        <span style="color:#64748b; font-weight:600;">Set Rombel:</span>
                        <button type="button" class="preset-pill-btn" onclick="setRombel('<?= $jc['field'] ?>', 36)">1 Rbl (36)</button>
                        <button type="button" class="preset-pill-btn" onclick="setRombel('<?= $jc['field'] ?>', 72)">2 Rbl (72)</button>
                        <button type="button" class="preset-pill-btn" onclick="setRombel('<?= $jc['field'] ?>', 108)">3 Rbl (108)</button>
                        <button type="button" class="preset-pill-btn" onclick="setRombel('<?= $jc['field'] ?>', 144)">4 Rbl (144)</button>
                    </div>

                    <!-- Progress Bar -->
                    <div class="kuota-progress-track">
                        <div id="bar_<?= $k ?>" class="kuota-progress-bar" style="width:<?= $pct ?>%; background:<?= $jc['color'] ?>;"></div>
                    </div>
                </div>
                <?php endforeach; ?>

                <!-- Action Button in card -->
                <div style="margin-top:20px; display:flex; gap:12px;">
                    <button type="submit" class="topbar-btn primary" style="flex:1; justify-content:center; padding:12px 18px; font-size:14px; border-radius:10px;">
                        <i class="fas fa-floppy-disk"></i>
                        <span>Simpan Seluruh Pengaturan PPDB</span>
                    </button>
                    <a href="dashboard" class="topbar-btn" style="padding:12px 16px; border-radius:10px;" title="Kembali ke Dashboard">
                        <i class="fas fa-chart-pie"></i>
                    </a>
                </div>
            </div>
        </div>

    </div>
</form>

<script>
// Data pendaftar aktual dari database
const counts = {
    TP: <?= (int)$counts['TP'] ?>,
    TKR: <?= (int)$counts['TKR'] ?>,
    PPLG: <?= (int)$counts['PPLG'] ?>
};

function setGelombang(name) {
    const input = document.getElementById('inputGelombangNama');
    if (input) {
        input.value = name;
        input.focus();
    }
}

function stepKuota(fieldName, delta) {
    const input = document.getElementById('input_' + fieldName);
    if (!input) return;
    let val = parseInt(input.value) || 0;
    val = Math.max(1, Math.min(500, val + delta));
    input.value = val;
    recalcKuota();
}

function setRombel(fieldName, totalKursi) {
    const input = document.getElementById('input_' + fieldName);
    if (!input) return;
    input.value = totalKursi;
    recalcKuota();
}

function recalcKuota() {
    const tpInput = document.getElementById('input_kuota_tp');
    const tkrInput = document.getElementById('input_kuota_tkr');
    const pplgInput = document.getElementById('input_kuota_pplg');

    const tpVal = Math.max(1, parseInt(tpInput ? tpInput.value : 72) || 72);
    const tkrVal = Math.max(1, parseInt(tkrInput ? tkrInput.value : 108) || 108);
    const pplgVal = Math.max(1, parseInt(pplgInput ? pplgInput.value : 72) || 72);

    const values = { TP: tpVal, TKR: tkrVal, PPLG: pplgVal };
    let totalK = 0;
    let totalC = 0;

    for (const [k, maxK] of Object.entries(values)) {
        const c = counts[k] || 0;
        const sisa = Math.max(0, maxK - c);
        const pct = maxK > 0 ? Math.min(100, Math.round((c / maxK) * 100)) : 0;

        totalK += maxK;
        totalC += c;

        // Update elements
        const sisaEl = document.getElementById('sisa_' + k);
        if (sisaEl) {
            sisaEl.textContent = sisa;
            sisaEl.style.color = sisa > 0 ? '#047857' : '#b91c1c';
        }

        const pctEl = document.getElementById('pct_text_' + k);
        if (pctEl) pctEl.textContent = pct + '%';

        const barEl = document.getElementById('bar_' + k);
        if (barEl) barEl.style.width = pct + '%';

        const badgeEl = document.getElementById('badgeStatus_' + k);
        if (badgeEl) {
            if (sisa === 0) {
                badgeEl.style.background = '#fef2f2';
                badgeEl.style.color = '#991b1b';
                badgeEl.innerHTML = '<i class="fas fa-circle-exclamation"></i> Penuh';
            } else if (pct >= 85) {
                badgeEl.style.background = '#fffbeb';
                badgeEl.style.color = '#92400e';
                badgeEl.innerHTML = '<i class="fas fa-triangle-exclamation"></i> Menipis';
            } else {
                badgeEl.style.background = '#ecfdf5';
                badgeEl.style.color = '#065f46';
                badgeEl.innerHTML = '<i class="fas fa-circle-check"></i> Tersedia';
            }
        }
    }

    // Update Top Summary KPI
    const totalKuotaEl = document.getElementById('summaryTotalKuota');
    if (totalKuotaEl) {
        totalKuotaEl.innerHTML = totalK + ' <span style="font-size:13px; font-weight:600; color:#64748b;">Kursi</span>';
    }

    const rombelEl = document.getElementById('summaryRombel');
    if (rombelEl) {
        const r = (totalK / 36).toFixed(1);
        rombelEl.textContent = 'Estimasi ~' + r + ' Rombongan Belajar';
    }

    const sisaKuotaEl = document.getElementById('summarySisaKuota');
    if (sisaKuotaEl) {
        const totalSisa = Math.max(0, totalK - totalC);
        sisaKuotaEl.innerHTML = totalSisa + ' <span style="font-size:13px; font-weight:600; color:#64748b;">Kursi</span>';
    }
}
</script>

<?php
render_admin_layout_end();
?>
