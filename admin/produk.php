<?php
require_once __DIR__ . '/admin_header.php';

// Pastikan folder uploads/produk ada
$uploadDir = dirname(__DIR__) . '/uploads/produk';
if (!is_dir($uploadDir)) {
    @mkdir($uploadDir, 0755, true);
}

// Inisialisasi & Migrasi Tabel Produk BLUD
$pdo->exec("CREATE TABLE IF NOT EXISTS produk (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(150) NOT NULL,
    kategori VARCHAR(100) NOT NULL DEFAULT 'Teaching Factory',
    deskripsi TEXT NOT NULL,
    fitur TEXT DEFAULT NULL,
    harga_label VARCHAR(100) NOT NULL DEFAULT 'Hubungi Kami',
    harga_numeric DECIMAL(12,2) DEFAULT 0,
    ikon VARCHAR(50) DEFAULT 'fa-box-open',
    gambar VARCHAR(255) DEFAULT NULL,
    status ENUM('Aktif', 'Nonaktif') DEFAULT 'Aktif',
    urutan INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

// Auto-seed data awal jika tabel masih kosong
$cekProduk = (int)$pdo->query("SELECT COUNT(*) FROM produk")->fetchColumn();
if ($cekProduk === 0) {
    $seedProduk = [
        [
            'Jasa Pemesinan CNC',
            'Teknik Pemesinan',
            'Pemesanan komponen presisi menggunakan mesin Bubut CNC dan Milling modern untuk kebutuhan industri, prototipe, sparepart, dan manufaktur mesin.',
            "Toleransi presisi mikro & finishing halus\nMaterial: Baja, Aluminium, Kuningan, POM\nSiap produksi satuan prototipe hingga massal",
            'Mulai Rp 50.000/pc',
            50000,
            'fa-cog',
            1
        ],
        [
            'Jasa Servis Kendaraan',
            'Teknik Kendaraan Ringan',
            'Servis berkala, tune-up injeksi/karburator, ganti oli, cek kelistrikan, spooring balancing, dan perbaikan kendaraan ringan oleh siswa kompeten diawasi guru bengkel.',
            "Diagnostic scanner komputer EFI mutakhir\nMekanik siswa tersertifikasi industri\nBergaransi servis & ruang tunggu nyaman",
            'Mulai Rp 75.000',
            75000,
            'fa-screwdriver-wrench',
            2
        ],
        [
            'Robot & Arduino Kit',
            'PPLG & Robotika',
            'Modul rakitan robot cerdas (Line Follower, Obstacle Avoidance, IoT Smart Home) dan trainer kit mikrokontroler siap pakai untuk keperluan edukasi sekolah & hobi.',
            "Full source code & skema perakitan\nKomponen berkualitas & siap lomba\nGratis konsultasi pemrograman awal",
            'Mulai Rp 150.000',
            150000,
            'fa-robot',
            3
        ],
        [
            'Jasa Pembuatan Website',
            'PPLG (Software Lab)',
            'Layanan pembuatan website profesional untuk UMKM, profil perusahaan, portofolio lembaga, dan sistem pendaftaran online dengan tampilan responsif & modern.',
            "Desain mobile friendly & loading cepat\nIntegrasi WhatsApp & Google Maps\nBantuan setup domain & hosting",
            'Mulai Rp 500.000',
            500000,
            'fa-laptop-code',
            4
        ],
        [
            'Game Edukasi & Interaktif',
            'PPLG (Game Dev)',
            'Pengembangan game edukatif berbasis web & Android untuk media pembelajaran interaktif siswa, kuis edukasi, simulasi pengenalan materi, dan promosi kreatif.',
            "Karakter & aset visual kustom\nGameplay edukatif & engaging\nSiap dijalankan di smartphone & PC",
            'Mulai Rp 200.000',
            200000,
            'fa-gamepad',
            5
        ],
        [
            'Jasa Desain Grafis',
            'Desain & Kreatif',
            'Layanan desain identitas visual profesional: pembuatan logo brand, banner promosi, brosur, materi presentasi, dan kemasan produk oleh talenta siswa kreatif BKKA.',
            "Format siap cetak & siap posting sosial media\nRevisi desain hingga sesuai ekspektasi\nFile master lengkap (PNG, PDF, Vector)",
            'Mulai Rp 50.000',
            50000,
            'fa-palette',
            6
        ]
    ];

    $insP = $pdo->prepare("INSERT INTO produk (nama, kategori, deskripsi, fitur, harga_label, harga_numeric, ikon, urutan, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'Aktif')");
    foreach ($seedProduk as $p) {
        $insP->execute([$p[0], $p[1], $p[2], $p[3], $p[4], $p[5], $p[6], $p[7]]);
    }
}

$msg_success = '';
$msg_error = '';

// Helper upload gambar produk
function handle_upload_produk($fileInputName, $existingPath = null) {
    if (empty($_FILES[$fileInputName]) || $_FILES[$fileInputName]['error'] === UPLOAD_ERR_NO_FILE) {
        return $existingPath;
    }
    
    $check = validate_uploaded_document($_FILES[$fileInputName], 3145728);
    if (!$check['valid']) {
        return $existingPath;
    }

    $ext = $check['ext'];
    if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
        throw new Exception("Format gambar harus JPG, JPEG, PNG, atau WEBP.");
    }

    $targetDir = dirname(__DIR__) . '/uploads/produk';
    if (!is_dir($targetDir)) {
        @mkdir($targetDir, 0755, true);
    }

    $fileName = 'produk_' . date('Ymd_His') . '_' . bin2hex(random_bytes(3)) . '.' . $ext;
    $targetPath = $targetDir . '/' . $fileName;

    if (!move_uploaded_file($_FILES[$fileInputName]['tmp_name'], $targetPath)) {
        throw new Exception("Gagal menyimpan berkas gambar ke server.");
    }

    // Hapus file lama jika disimpan di uploads/produk
    if (!empty($existingPath) && strpos($existingPath, 'uploads/produk/') !== false) {
        $oldFile = dirname(__DIR__) . '/' . ltrim($existingPath, '/');
        if (file_exists($oldFile) && is_file($oldFile)) {
            @unlink($oldFile);
        }
    }

    return 'uploads/produk/' . $fileName;
}

// PROSES POST ACTION
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_validate();
    $action = clean_str($_POST['action'] ?? '');

    // 1. TAMBAH PRODUK
    if ($action === 'tambah_produk') {
        try {
            $nama = trim($_POST['nama'] ?? '');
            $kategori = trim($_POST['kategori'] ?? 'Teaching Factory');
            $deskripsi = trim($_POST['deskripsi'] ?? '');
            $fitur = trim($_POST['fitur'] ?? '');
            $harga_label = trim($_POST['harga_label'] ?? 'Mulai Rp 50.000');
            $harga_numeric = (float)($_POST['harga_numeric'] ?? 0);
            $ikon = trim($_POST['ikon'] ?? 'fa-box-open');
            $urutan = (int)($_POST['urutan'] ?? 0);
            $status = in_array($_POST['status'] ?? '', ['Aktif', 'Nonaktif'], true) ? $_POST['status'] : 'Aktif';
            $gambar_url = trim($_POST['gambar_url'] ?? '');

            if ($nama === '' || $deskripsi === '') {
                throw new Exception("Nama produk dan deskripsi wajib diisi.");
            }

            $gambar = handle_upload_produk('gambar_file', $gambar_url);

            $stmt = $pdo->prepare("INSERT INTO produk (nama, kategori, deskripsi, fitur, harga_label, harga_numeric, ikon, gambar, urutan, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$nama, $kategori, $deskripsi, $fitur ?: null, $harga_label, $harga_numeric, $ikon, $gambar ?: null, $urutan, $status]);

            $msg_success = "Produk BLUD '$nama' berhasil ditambahkan ke katalog!";
        } catch (Throwable $e) {
            $msg_error = $e->getMessage();
        }
    }

    // 2. EDIT PRODUK
    if ($action === 'edit_produk') {
        try {
            $id = (int)($_POST['id'] ?? 0);
            $nama = trim($_POST['nama'] ?? '');
            $kategori = trim($_POST['kategori'] ?? 'Teaching Factory');
            $deskripsi = trim($_POST['deskripsi'] ?? '');
            $fitur = trim($_POST['fitur'] ?? '');
            $harga_label = trim($_POST['harga_label'] ?? 'Mulai Rp 50.000');
            $harga_numeric = (float)($_POST['harga_numeric'] ?? 0);
            $ikon = trim($_POST['ikon'] ?? 'fa-box-open');
            $urutan = (int)($_POST['urutan'] ?? 0);
            $status = in_array($_POST['status'] ?? '', ['Aktif', 'Nonaktif'], true) ? $_POST['status'] : 'Aktif';
            $gambar_url = trim($_POST['gambar_url'] ?? '');
            $hapus_gambar = !empty($_POST['hapus_gambar']);

            if ($id <= 0 || $nama === '' || $deskripsi === '') {
                throw new Exception("Data produk tidak valid.");
            }

            $cur = $pdo->prepare("SELECT gambar FROM produk WHERE id = ?");
            $cur->execute([$id]);
            $old = $cur->fetch();
            if (!$old) {
                throw new Exception("Produk tidak ditemukan.");
            }

            $currentImg = $old['gambar'];
            if ($hapus_gambar) {
                if (!empty($currentImg) && strpos($currentImg, 'uploads/produk/') !== false) {
                    $oldFile = dirname(__DIR__) . '/' . ltrim($currentImg, '/');
                    if (file_exists($oldFile)) @unlink($oldFile);
                }
                $currentImg = null;
            }

            if (!empty($gambar_url)) {
                $currentImg = $gambar_url;
            }

            $finalImg = handle_upload_produk('gambar_file', $currentImg);

            $stmt = $pdo->prepare("UPDATE produk SET nama = ?, kategori = ?, deskripsi = ?, fitur = ?, harga_label = ?, harga_numeric = ?, ikon = ?, gambar = ?, urutan = ?, status = ? WHERE id = ?");
            $stmt->execute([$nama, $kategori, $deskripsi, $fitur ?: null, $harga_label, $harga_numeric, $ikon, $finalImg ?: null, $urutan, $status, $id]);

            $msg_success = "Data produk '$nama' berhasil diperbarui!";
        } catch (Throwable $e) {
            $msg_error = $e->getMessage();
        }
    }

    // 3. HAPUS PRODUK
    if ($action === 'hapus_produk') {
        try {
            $id = (int)($_POST['id'] ?? 0);
            if ($id <= 0) {
                throw new Exception("ID produk tidak valid.");
            }

            $stmt = $pdo->prepare("SELECT nama, gambar FROM produk WHERE id = ?");
            $stmt->execute([$id]);
            $item = $stmt->fetch();
            if (!$item) {
                throw new Exception("Produk tidak ditemukan.");
            }

            if (!empty($item['gambar']) && strpos($item['gambar'], 'uploads/produk/') !== false) {
                $oldFile = dirname(__DIR__) . '/' . ltrim($item['gambar'], '/');
                if (file_exists($oldFile)) @unlink($oldFile);
            }

            $del = $pdo->prepare("DELETE FROM produk WHERE id = ?");
            $del->execute([$id]);

            $msg_success = "Produk '{$item['nama']}' berhasil dihapus dari sistem.";
        } catch (Throwable $e) {
            $msg_error = $e->getMessage();
        }
    }

    // 4. TOGGLE STATUS
    if ($action === 'toggle_status') {
        try {
            $id = (int)($_POST['id'] ?? 0);
            $stmt = $pdo->prepare("UPDATE produk SET status = IF(status='Aktif', 'Nonaktif', 'Aktif') WHERE id = ?");
            $stmt->execute([$id]);
            $msg_success = "Status produk berhasil diubah.";
        } catch (Throwable $e) {
            $msg_error = $e->getMessage();
        }
    }
}

// Filter & Pencarian
$q = clean_str($_GET['q'] ?? '');
$kategori_filter = clean_str($_GET['kategori'] ?? '');
$status_filter = clean_str($_GET['status'] ?? '');

$sql = "SELECT * FROM produk WHERE 1=1";
$params = [];

if ($q !== '') {
    $sql .= " AND (nama LIKE ? OR deskripsi LIKE ? OR kategori LIKE ? OR fitur LIKE ?)";
    $like = '%' . escape_like($q) . '%';
    array_push($params, $like, $like, $like, $like);
}

if ($kategori_filter !== '') {
    $sql .= " AND kategori = ?";
    $params[] = $kategori_filter;
}

if ($status_filter !== '' && in_array($status_filter, ['Aktif', 'Nonaktif'], true)) {
    $sql .= " AND status = ?";
    $params[] = $status_filter;
}

$sql .= " ORDER BY urutan ASC, id DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$produkList = $stmt->fetchAll();

// Statistik
$totalProduk = (int)$pdo->query("SELECT COUNT(*) FROM produk")->fetchColumn();
$aktifProduk = (int)$pdo->query("SELECT COUNT(*) FROM produk WHERE status='Aktif'")->fetchColumn();
$nonaktifProduk = (int)$pdo->query("SELECT COUNT(*) FROM produk WHERE status='Nonaktif'")->fetchColumn();
$kategoriProdukList = $pdo->query("SELECT DISTINCT kategori FROM produk WHERE kategori IS NOT NULL AND kategori != '' ORDER BY kategori ASC")->fetchAll(PDO::FETCH_COLUMN);

$totalPesananMasuk = 0;
try {
    $totalPesananMasuk = (int)$pdo->query("SELECT COUNT(*) FROM pesanan_produk")->fetchColumn();
} catch (Throwable $e) {}

$topbar_action = '<button type="button" class="topbar-btn gold" onclick="openTambahModal()"><i class="fas fa-plus-circle"></i> <span>Tambah Produk</span></button>';

render_admin_layout_start('produk', 'Kelola Produk & Jasa BLUD', ['Katalog Produk BLUD' => ''], $topbar_action);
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

<div class="page-header-row">
    <div>
        <h1>Kelola Katalog Produk & Layanan BLUD TEFA</h1>
        <p>Kelola etalase karya Teaching Factory dan jasa vokasi yang dapat dipesan oleh masyarakat umum & industri mitra.</p>
    </div>
    <div style="display:flex; gap:10px; flex-wrap:wrap;">
        <button type="button" class="topbar-btn gold" onclick="openTambahModal()">
            <i class="fas fa-plus"></i>
            <span>Tambah Produk Baru</span>
        </button>
        <a href="data-pesanan" class="topbar-btn primary">
            <i class="fas fa-boxes-stacked"></i>
            <span>Pesanan Masuk (<?= $totalPesananMasuk ?>)</span>
        </a>
        <a href="../produk" target="_blank" class="topbar-btn" style="background:#f1f5f9; color:#0b2a4a; border-color:#cbd5e1;">
            <i class="fas fa-store"></i>
            <span>Katalog Publik</span>
        </a>
    </div>
</div>

<!-- STATS CARDS -->
<div class="stat-grid">
    <div class="stat-card" style="border-left: 4px solid #0b2a4a;">
        <div class="stat-icon" style="background:#e0f2fe; color:#0b2a4a;"><i class="fas fa-boxes-packing"></i></div>
        <div class="stat-info">
            <span class="stat-label">Total Produk/Jasa</span>
            <div class="stat-number"><?= $totalProduk ?></div>
            <span class="stat-sub">Item di sistem</span>
        </div>
    </div>
    <div class="stat-card" style="border-left: 4px solid #10b981;">
        <div class="stat-icon" style="background:#ecfdf5; color:#10b981;"><i class="fas fa-circle-check"></i></div>
        <div class="stat-info">
            <span class="stat-label">Produk Aktif</span>
            <div class="stat-number"><?= $aktifProduk ?></div>
            <span class="stat-sub">Dapat dipesan publik</span>
        </div>
    </div>
    <div class="stat-card" style="border-left: 4px solid #f59e0b;">
        <div class="stat-icon" style="background:#fffbeb; color:#f59e0b;"><i class="fas fa-eye-slash"></i></div>
        <div class="stat-info">
            <span class="stat-label">Produk Nonaktif</span>
            <div class="stat-number"><?= $nonaktifProduk ?></div>
            <span class="stat-sub">Disembunyikan</span>
        </div>
    </div>
    <div class="stat-card" style="border-left: 4px solid #0284c7;">
        <div class="stat-icon" style="background:#f0f9ff; color:#0284c7;"><i class="fas fa-cart-shopping"></i></div>
        <div class="stat-info">
            <span class="stat-label">Pesanan Masuk</span>
            <div class="stat-number"><?= $totalPesananMasuk ?></div>
            <span class="stat-sub">Permintaan pelanggan</span>
        </div>
    </div>
</div>

<!-- FILTER & PENCARIAN -->
<div class="admin-card" style="margin-bottom:24px;">
    <form method="GET" action="" style="display:flex; gap:12px; flex-wrap:wrap; align-items:center;">
        <div style="flex:1; min-width:240px; position:relative;">
            <i class="fas fa-search" style="position:absolute; left:14px; top:50%; transform:translateY(-50%); color:#94a3b8;"></i>
            <input type="text" name="q" value="<?= h($q) ?>" placeholder="Cari nama produk, spesifikasi, atau kata kunci..." class="adm-form-control" style="padding-left:38px;">
        </div>

        <div style="width:200px;">
            <select name="kategori" class="adm-form-control">
                <option value="">Semua Kategori/Jurusan</option>
                <?php foreach ($kategoriProdukList as $kp): ?>
                    <option value="<?= h($kp) ?>" <?= $kategori_filter === $kp ? 'selected' : '' ?>><?= h($kp) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div style="width:170px;">
            <select name="status" class="adm-form-control">
                <option value="">Semua Status</option>
                <option value="Aktif" <?= $status_filter === 'Aktif' ? 'selected' : '' ?>>Aktif (Tampil)</option>
                <option value="Nonaktif" <?= $status_filter === 'Nonaktif' ? 'selected' : '' ?>>Nonaktif</option>
            </select>
        </div>

        <button type="submit" class="topbar-btn primary"><i class="fas fa-filter"></i> Filter</button>
        <?php if ($q !== '' || $kategori_filter !== '' || $status_filter !== ''): ?>
            <a href="produk" class="topbar-btn" style="background:#f1f5f9; color:#64748b; border-color:#cbd5e1;"><i class="fas fa-rotate-left"></i> Reset</a>
        <?php endif; ?>
    </form>
</div>

<!-- TABEL DAFTAR PRODUK -->
<div class="admin-card">
    <div class="admin-card-header" style="display:flex; justify-content:space-between; align-items:center;">
        <h3><i class="fas fa-boxes-packing"></i> Daftar Produk & Layanan BLUD (<?= count($produkList) ?> Item)</h3>
        <span style="font-size:12px; color:#64748b;">Urutan terkecil tampil paling atas pada form & katalog web</span>
    </div>

    <div class="table-responsive">
        <table class="admin-table">
            <thead>
                <tr>
                    <th style="width:60px; text-align:center;">Urutan</th>
                    <th style="width:85px;">Visual</th>
                    <th>Nama Produk & Bidang</th>
                    <th>Estimasi Harga</th>
                    <th>Fitur & Keunggulan</th>
                    <th>Status</th>
                    <th style="text-align:right; width:160px;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($produkList)): ?>
                    <tr>
                        <td colspan="7" style="text-align:center; padding:40px; color:#64748b;">
                            <i class="fas fa-box-open" style="font-size:36px; color:#cbd5e1; margin-bottom:12px; display:block;"></i>
                            Tidak ada produk yang cocok dengan kriteria pencarian.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($produkList as $p): 
                        $imgSrc = $p['gambar'] ? (strpos($p['gambar'], 'http') === 0 ? $p['gambar'] : '../' . ltrim($p['gambar'], '/')) : '';
                        $fiturLines = array_filter(array_map('trim', explode("\n", (string)$p['fitur'])));
                    ?>
                    <tr>
                        <td style="font-weight:700; color:#0b2a4a; text-align:center;">
                            <span style="background:#f1f5f9; padding:4px 8px; border-radius:6px; font-size:13px;">#<?= (int)$p['urutan'] ?></span>
                        </td>
                        <td>
                            <?php if ($imgSrc): ?>
                                <img src="<?= h($imgSrc) ?>" alt="<?= h($p['nama']) ?>" style="width:65px; height:50px; object-fit:cover; border-radius:8px; border:1px solid #cbd5e1; display:block;" onerror="this.onerror=null;this.src='https://placehold.co/100x100?text=Produk';">
                            <?php else: ?>
                                <div style="width:65px; height:50px; background:linear-gradient(135deg, #0b2a4a, #0284c7); border-radius:8px; display:flex; align-items:center; justify-content:center; color:#facc15; font-size:20px;">
                                    <i class="fas <?= h($p['ikon'] ?: 'fa-box-open') ?>"></i>
                                </div>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div style="font-weight:700; color:#0b2a4a; font-size:14px; margin-bottom:4px; display:flex; align-items:center; gap:6px;">
                                <i class="fas <?= h($p['ikon'] ?: 'fa-box-open') ?>" style="color:#0284c7; font-size:13px;"></i>
                                <?= h($p['nama']) ?>
                            </div>
                            <span style="font-size:11px; background:#fef08a; color:#854d0e; padding:2px 8px; border-radius:4px; font-weight:700;">
                                <?= h($p['kategori']) ?>
                            </span>
                            <div style="color:#64748b; font-size:12px; margin-top:4px; max-width:280px; line-height:1.3;">
                                <?= h(mb_strimwidth($p['deskripsi'], 0, 75, '...')) ?>
                            </div>
                        </td>
                        <td>
                            <strong style="color:#059669; font-size:13.5px;"><?= h($p['harga_label']) ?></strong>
                            <?php if ($p['harga_numeric'] > 0): ?>
                                <div style="font-size:11px; color:#64748b;">(Rp <?= number_format($p['harga_numeric'], 0, ',', '.') ?>)</div>
                            <?php endif; ?>
                        </td>
                        <td style="font-size:12px; color:#475569; max-width:240px;">
                            <?php if (!empty($fiturLines)): ?>
                                <ul style="margin:0; padding-left:16px;">
                                    <?php foreach (array_slice($fiturLines, 0, 2) as $fl): ?>
                                        <li><?= h($fl) ?></li>
                                    <?php endforeach; ?>
                                </ul>
                                <?php if (count($fiturLines) > 2): ?>
                                    <small style="color:#94a3b8;">+<?= count($fiturLines) - 2 ?> poin lagi</small>
                                <?php endif; ?>
                            <?php else: ?>
                                <span style="color:#94a3b8;">-</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <form method="POST" action="" style="display:inline;">
                                <?=csrf_field()?>
                                <input type="hidden" name="action" value="toggle_status">
                                <input type="hidden" name="id" value="<?= $p['id'] ?>">
                                <button type="submit" style="background:none; border:none; padding:0; cursor:pointer;" title="Klik untuk mengubah status">
                                    <?php if ($p['status'] === 'Aktif'): ?>
                                        <span class="status-badge" style="background:#ecfdf5; color:#065f46; border:1px solid #a7f3d0; cursor:pointer;">
                                            <i class="fas fa-circle-check"></i> Aktif
                                        </span>
                                    <?php else: ?>
                                        <span class="status-badge" style="background:#f1f5f9; color:#64748b; border:1px solid #cbd5e1; cursor:pointer;">
                                            <i class="fas fa-eye-slash"></i> Nonaktif
                                        </span>
                                    <?php endif; ?>
                                </button>
                            </form>
                        </td>
                        <td style="text-align:right;">
                            <button type="button" class="action-btn-sm" style="background:#f1f5f9; color:#0284c7; border:1px solid #cbd5e1; padding:6px 12px; border-radius:6px; cursor:pointer;" onclick='openEditModal(<?= json_encode($p) ?>)' title="Edit Produk">
                                <i class="fas fa-pencil"></i> Edit
                            </button>
                            <form method="POST" action="" style="display:inline;" onsubmit="return confirm('Apakah Anda yakin ingin menghapus produk <?= h(addslashes($p['nama'])) ?>?');">
                                <?=csrf_field()?>
                                <input type="hidden" name="action" value="hapus_produk">
                                <input type="hidden" name="id" value="<?= $p['id'] ?>">
                                <button type="submit" class="action-btn-sm" style="background:#fee2e2; color:#ef4444; border:1px solid #fca5a5; padding:6px 12px; border-radius:6px; cursor:pointer;" title="Hapus Produk">
                                    <i class="fas fa-trash-can"></i>
                                </button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- ==========================================
     MODAL TAMBAH PRODUK
     ========================================== -->
<div id="modalTambah" class="admin-modal-overlay">
    <div class="admin-modal-card" id="cardModalTambah">
        <div class="admin-modal-header">
            <h3><i class="fas fa-plus-circle" style="color:#0284c7;"></i> Tambah Produk / Jasa BLUD</h3>
            <button type="button" class="admin-modal-close" onclick="closeTambahModal()">&times;</button>
        </div>
        <form method="POST" action="" enctype="multipart/form-data" id="formTambahProduk" style="display:flex; flex-direction:column; overflow:hidden; flex:1;">
            <?=csrf_field()?>
            <input type="hidden" name="action" value="tambah_produk">

            <div class="admin-modal-body">
                <div class="adm-form-grid-3">
                    <div class="adm-form-group">
                        <label class="adm-form-label">Nama Produk / Layanan <span class="req">*</span></label>
                        <input type="text" name="nama" required placeholder="Contoh: Jasa Bubut & Milling CNC" class="adm-form-control">
                    </div>
                    <div class="adm-form-group">
                        <label class="adm-form-label">Urutan Tampil</label>
                        <input type="number" name="urutan" value="1" min="0" class="adm-form-control">
                    </div>
                </div>

                <div class="adm-form-grid-2">
                    <div class="adm-form-group">
                        <label class="adm-form-label">Kategori / Jurusan <span class="req">*</span></label>
                        <input type="text" name="kategori" required list="kategori_produk_suggestions" placeholder="Pilih atau ketik kategori" value="Teknik Pemesinan" class="adm-form-control">
                        <datalist id="kategori_produk_suggestions">
                            <option value="Teknik Pemesinan">
                            <option value="Teknik Kendaraan Ringan">
                            <option value="PPLG & Robotika">
                            <option value="PPLG (Software Lab)">
                            <option value="PPLG (Game Dev)">
                            <option value="Desain & Kreatif">
                            <option value="BLUD Teaching Factory">
                        </datalist>
                    </div>
                    <div class="adm-form-group">
                        <label class="adm-form-label">Ikon FontAwesome</label>
                        <input type="text" name="ikon" id="tambah_ikon" value="fa-cog" placeholder="fa-cog, fa-robot" class="adm-form-control">
                        <div class="icon-quick-pick">
                            <span class="icon-chip" onclick="pilihIkonTambah('fa-cog')"><i class="fas fa-cog"></i> Mesin/Pemesinan</span>
                            <span class="icon-chip" onclick="pilihIkonTambah('fa-screwdriver-wrench')"><i class="fas fa-screwdriver-wrench"></i> Servis Otomotif</span>
                            <span class="icon-chip" onclick="pilihIkonTambah('fa-robot')"><i class="fas fa-robot"></i> Robotika</span>
                            <span class="icon-chip" onclick="pilihIkonTambah('fa-laptop-code')"><i class="fas fa-laptop-code"></i> Software/Web</span>
                            <span class="icon-chip" onclick="pilihIkonTambah('fa-gamepad')"><i class="fas fa-gamepad"></i> Game Dev</span>
                            <span class="icon-chip" onclick="pilihIkonTambah('fa-palette')"><i class="fas fa-palette"></i> Desain</span>
                        </div>
                    </div>
                </div>

                <div class="adm-form-grid-2">
                    <div class="adm-form-group">
                        <label class="adm-form-label">Label Estimasi Harga <span class="req">*</span></label>
                        <input type="text" name="harga_label" required value="Mulai Rp 50.000" placeholder="Contoh: Mulai Rp 50.000/pc" class="adm-form-control">
                    </div>
                    <div class="adm-form-group">
                        <label class="adm-form-label">Nilai Numerik untuk Kalkulator (Rp)</label>
                        <input type="number" name="harga_numeric" value="50000" min="0" step="1000" placeholder="50000" class="adm-form-control">
                    </div>
                </div>

                <div class="adm-form-group">
                    <label class="adm-form-label">Deskripsi Singkat <span class="req">*</span></label>
                    <textarea name="deskripsi" required rows="2" placeholder="Uraikan jenis produk/jasa dan kegunaannya secara menarik..." class="adm-form-control" style="resize:vertical;"></textarea>
                </div>

                <div class="adm-form-group">
                    <label class="adm-form-label">Poin Keunggulan / Fitur (Satu poin per baris)</label>
                    <textarea name="fitur" rows="3" placeholder="Toleransi presisi mikro&#10;Material standar industri&#10;Pengerjaan tepat waktu" class="adm-form-control" style="resize:vertical;"></textarea>
                </div>

                <div class="adm-upload-box adm-form-group">
                    <label class="adm-form-label" style="font-weight:700; color:#0b2a4a; margin-bottom:8px;">
                        <i class="fas fa-image" style="color:#0284c7;"></i> Foto Produk (Opsional)
                    </label>
                    <div style="margin-bottom:12px;">
                        <span style="font-size:12px; color:#64748b; display:block; margin-bottom:5px;">Opsi 1: Unggah berkas gambar (JPG, PNG, WebP maks 3MB)</span>
                        <input type="file" name="gambar_file" id="tambah_gambar_file" accept="image/*" class="adm-form-control" style="padding:7px 10px; font-size:13px;" onchange="previewTambahGambar(this)">
                        <div id="tambah_live_preview" style="display:none; margin-top:10px; align-items:center; gap:12px;">
                            <img id="tambah_live_img" src="" style="width:100px; height:65px; object-fit:cover; border-radius:8px; border:1.5px solid #0284c7;">
                            <span style="font-size:12px; color:#059669; font-weight:600;"><i class="fas fa-circle-check"></i> Foto produk siap diunggah</span>
                        </div>
                    </div>
                    <div>
                        <span style="font-size:12px; color:#64748b; display:block; margin-bottom:5px;">Opsi 2: Atau isi URL tautan gambar eksternal</span>
                        <input type="url" name="gambar_url" placeholder="https://..." class="adm-form-control">
                    </div>
                </div>

                <div class="adm-form-group" style="margin-bottom:0;">
                    <label class="adm-form-label">Status Produk</label>
                    <select name="status" class="adm-form-control">
                        <option value="Aktif">Aktif (Dapat Dipesan di Website)</option>
                        <option value="Nonaktif">Nonaktif (Sembunyikan Sementara)</option>
                    </select>
                </div>
            </div>

            <div class="admin-modal-footer">
                <button type="button" onclick="closeTambahModal()" class="topbar-btn" style="background:#f1f5f9; color:#475569; border-color:#cbd5e1;">Batal</button>
                <button type="submit" class="topbar-btn primary"><i class="fas fa-check"></i> Simpan Produk</button>
            </div>
        </form>
    </div>
</div>

<!-- ==========================================
     MODAL EDIT PRODUK
     ========================================== -->
<div id="modalEdit" class="admin-modal-overlay">
    <div class="admin-modal-card" id="cardModalEdit">
        <div class="admin-modal-header">
            <h3><i class="fas fa-pencil" style="color:#0284c7;"></i> Edit Data Produk BLUD</h3>
            <button type="button" class="admin-modal-close" onclick="closeEditModal()">&times;</button>
        </div>
        <form method="POST" action="" enctype="multipart/form-data" id="formEditProduk" style="display:flex; flex-direction:column; overflow:hidden; flex:1;">
            <?=csrf_field()?>
            <input type="hidden" name="action" value="edit_produk">
            <input type="hidden" name="id" id="edit_id">

            <div class="admin-modal-body">
                <div class="adm-form-grid-3">
                    <div class="adm-form-group">
                        <label class="adm-form-label">Nama Produk / Layanan <span class="req">*</span></label>
                        <input type="text" name="nama" id="edit_nama" required class="adm-form-control">
                    </div>
                    <div class="adm-form-group">
                        <label class="adm-form-label">Urutan Tampil</label>
                        <input type="number" name="urutan" id="edit_urutan" min="0" class="adm-form-control">
                    </div>
                </div>

                <div class="adm-form-grid-2">
                    <div class="adm-form-group">
                        <label class="adm-form-label">Kategori / Jurusan <span class="req">*</span></label>
                        <input type="text" name="kategori" id="edit_kategori" required list="kategori_produk_suggestions" class="adm-form-control">
                    </div>
                    <div class="adm-form-group">
                        <label class="adm-form-label">Ikon FontAwesome</label>
                        <input type="text" name="ikon" id="edit_ikon" class="adm-form-control">
                        <div class="icon-quick-pick">
                            <span class="icon-chip" onclick="pilihIkonEdit('fa-cog')"><i class="fas fa-cog"></i> Mesin/Pemesinan</span>
                            <span class="icon-chip" onclick="pilihIkonEdit('fa-screwdriver-wrench')"><i class="fas fa-screwdriver-wrench"></i> Servis Otomotif</span>
                            <span class="icon-chip" onclick="pilihIkonEdit('fa-robot')"><i class="fas fa-robot"></i> Robotika</span>
                            <span class="icon-chip" onclick="pilihIkonEdit('fa-laptop-code')"><i class="fas fa-laptop-code"></i> Software/Web</span>
                            <span class="icon-chip" onclick="pilihIkonEdit('fa-gamepad')"><i class="fas fa-gamepad"></i> Game Dev</span>
                            <span class="icon-chip" onclick="pilihIkonEdit('fa-palette')"><i class="fas fa-palette"></i> Desain</span>
                        </div>
                    </div>
                </div>

                <div class="adm-form-grid-2">
                    <div class="adm-form-group">
                        <label class="adm-form-label">Label Estimasi Harga <span class="req">*</span></label>
                        <input type="text" name="harga_label" id="edit_harga_label" required class="adm-form-control">
                    </div>
                    <div class="adm-form-group">
                        <label class="adm-form-label">Nilai Numerik untuk Kalkulator (Rp)</label>
                        <input type="number" name="harga_numeric" id="edit_harga_numeric" min="0" step="1000" class="adm-form-control">
                    </div>
                </div>

                <div class="adm-form-group">
                    <label class="adm-form-label">Deskripsi Singkat <span class="req">*</span></label>
                    <textarea name="deskripsi" id="edit_deskripsi" required rows="2" class="adm-form-control" style="resize:vertical;"></textarea>
                </div>

                <div class="adm-form-group">
                    <label class="adm-form-label">Poin Keunggulan / Fitur (Satu poin per baris)</label>
                    <textarea name="fitur" id="edit_fitur" rows="3" class="adm-form-control" style="resize:vertical;"></textarea>
                </div>

                <div class="adm-upload-box adm-form-group">
                    <label class="adm-form-label" style="font-weight:700; color:#0b2a4a; margin-bottom:8px;">
                        <i class="fas fa-image" style="color:#0284c7;"></i> Foto Produk Saat Ini
                    </label>
                    <div id="edit_preview_box" style="margin-bottom:12px; display:flex; align-items:center; gap:14px;">
                        <img id="edit_preview_img" src="" alt="Pratinjau" style="width:110px; height:70px; object-fit:cover; border-radius:8px; border:1px solid #cbd5e1; display:none;">
                        <span id="edit_preview_none" style="font-size:12px; color:#94a3b8;">Belum ada gambar (menggunakan ikon visual gradien).</span>
                    </div>

                    <div style="margin-bottom:10px;">
                        <label style="font-size:12px; color:#ef4444; cursor:pointer; font-weight:600; display:inline-flex; align-items:center; gap:6px;">
                            <input type="checkbox" name="hapus_gambar" value="1"> <i class="fas fa-trash-can"></i> Hapus foto produk yang ada saat ini
                        </label>
                    </div>

                    <div style="margin-bottom:10px;">
                        <span style="font-size:12px; color:#64748b; display:block; margin-bottom:4px;">Ganti dengan Unggahan File Baru:</span>
                        <input type="file" name="gambar_file" accept="image/*" class="adm-form-control" style="padding:7px 10px; font-size:13px;" onchange="previewEditGambar(this)">
                    </div>

                    <div>
                        <span style="font-size:12px; color:#64748b; display:block; margin-bottom:4px;">Atau Tentukan URL Gambar Baru:</span>
                        <input type="url" name="gambar_url" id="edit_gambar_url" placeholder="https://..." class="adm-form-control">
                    </div>
                </div>

                <div class="adm-form-group" style="margin-bottom:0;">
                    <label class="adm-form-label">Status Produk</label>
                    <select name="status" id="edit_status" class="adm-form-control">
                        <option value="Aktif">Aktif (Dapat Dipesan di Website)</option>
                        <option value="Nonaktif">Nonaktif (Sembunyikan Sementara)</option>
                    </select>
                </div>
            </div>

            <div class="admin-modal-footer">
                <button type="button" onclick="closeEditModal()" class="topbar-btn" style="background:#f1f5f9; color:#475569; border-color:#cbd5e1;">Batal</button>
                <button type="submit" class="topbar-btn primary"><i class="fas fa-check"></i> Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>

<script>
// Pastikan modal berada langsung di root <body> agar position: fixed selalu di tengah viewport
document.addEventListener('DOMContentLoaded', function() {
    const mTambah = document.getElementById('modalTambah');
    const mEdit = document.getElementById('modalEdit');
    if (mTambah && mTambah.parentElement !== document.body) {
        document.body.appendChild(mTambah);
    }
    if (mEdit && mEdit.parentElement !== document.body) {
        document.body.appendChild(mEdit);
    }

    // Klik di luar kartu modal untuk menutup
    [mTambah, mEdit].forEach(function(modal) {
        if (!modal) return;
        modal.addEventListener('click', function(e) {
            if (e.target === modal) {
                closeTambahModal();
                closeEditModal();
            }
        });
    });

    // Escape key listener
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            closeTambahModal();
            closeEditModal();
        }
    });
});

function openTambahModal() {
    const modal = document.getElementById('modalTambah');
    const card = document.getElementById('cardModalTambah');
    if (modal) {
        modal.classList.add('active');
        document.body.style.overflow = 'hidden';
        if (card) card.querySelector('.admin-modal-body').scrollTop = 0;
    }
}

function closeTambahModal() {
    const modal = document.getElementById('modalTambah');
    if (modal) {
        modal.classList.remove('active');
        document.body.style.overflow = '';
    }
}

function openEditModal(p) {
    document.getElementById('edit_id').value = p.id;
    document.getElementById('edit_nama').value = p.nama;
    document.getElementById('edit_kategori').value = p.kategori;
    document.getElementById('edit_deskripsi').value = p.deskripsi;
    document.getElementById('edit_fitur').value = p.fitur || '';
    document.getElementById('edit_harga_label').value = p.harga_label || '';
    document.getElementById('edit_harga_numeric').value = p.harga_numeric || 0;
    document.getElementById('edit_ikon').value = p.ikon || 'fa-box-open';
    document.getElementById('edit_urutan').value = p.urutan || 0;
    document.getElementById('edit_status').value = p.status || 'Aktif';

    const prevImg = document.getElementById('edit_preview_img');
    const prevNone = document.getElementById('edit_preview_none');
    const inputUrl = document.getElementById('edit_gambar_url');

    if (p.gambar) {
        let fullPath = p.gambar.startsWith('http') ? p.gambar : '../' + p.gambar.replace(/^\//, '');
        prevImg.src = fullPath;
        prevImg.style.display = 'inline-block';
        prevNone.style.display = 'none';
        inputUrl.value = p.gambar.startsWith('http') ? p.gambar : '';
    } else {
        prevImg.style.display = 'none';
        prevNone.style.display = 'inline-block';
        inputUrl.value = '';
    }

    const modal = document.getElementById('modalEdit');
    const card = document.getElementById('cardModalEdit');
    if (modal) {
        modal.classList.add('active');
        document.body.style.overflow = 'hidden';
        if (card) card.querySelector('.admin-modal-body').scrollTop = 0;
    }
}

function closeEditModal() {
    const modal = document.getElementById('modalEdit');
    if (modal) {
        modal.classList.remove('active');
        document.body.style.overflow = '';
    }
}

function pilihIkonTambah(iconClass) {
    document.getElementById('tambah_ikon').value = iconClass;
}

function pilihIkonEdit(iconClass) {
    document.getElementById('edit_ikon').value = iconClass;
}

function previewTambahGambar(input) {
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            document.getElementById('tambah_live_img').src = e.target.result;
            document.getElementById('tambah_live_preview').style.display = 'flex';
        };
        reader.readAsDataURL(input.files[0]);
    }
}

function previewEditGambar(input) {
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            const prevImg = document.getElementById('edit_preview_img');
            prevImg.src = e.target.result;
            prevImg.style.display = 'inline-block';
            document.getElementById('edit_preview_none').style.display = 'none';
        };
        reader.readAsDataURL(input.files[0]);
    }
}
</script>

<?php
render_admin_layout_end();
?>
