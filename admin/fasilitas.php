<?php
require_once __DIR__ . '/admin_header.php';

// Pastikan folder uploads/fasilitas ada
$uploadDir = dirname(__DIR__) . '/uploads/fasilitas';
if (!is_dir($uploadDir)) {
    @mkdir($uploadDir, 0755, true);
}

// Inisialisasi & Migrasi Tabel Fasilitas
$pdo->exec("CREATE TABLE IF NOT EXISTS fasilitas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(150) NOT NULL,
    kategori VARCHAR(100) DEFAULT 'Umum',
    deskripsi TEXT NOT NULL,
    gambar VARCHAR(255) DEFAULT NULL,
    ikon VARCHAR(50) DEFAULT 'fa-school',
    urutan INT DEFAULT 0,
    status ENUM('Aktif', 'Nonaktif') DEFAULT 'Aktif',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

// Auto-seed data awal jika tabel masih kosong
$cekFasilitas = (int)$pdo->query("SELECT COUNT(*) FROM fasilitas")->fetchColumn();
if ($cekFasilitas === 0) {
    $seedData = [
        [
            'Bengkel Sekolah & CNC',
            'Praktik Vokasi',
            'Bengkel lengkap dengan peralatan standar industri untuk praktik siswa jurusan Teknik Pemesinan dan Teknik Kendaraan Ringan. Dilengkapi mesin bubut konvensional & CNC, mesin frais, kompresor, dan diagnostik otomotif.',
            'https://smk.bhinakaryakaranganyar.sch.id/wp-content/uploads/2022/04/labkom.jpg',
            'fa-wrench',
            1
        ],
        [
            'Lab Bahasa Interaktif',
            'Akademik',
            'Ruang laboratorium bahasa modern dengan perangkat audio headset stereo interaktif. Pembelajaran bahasa Inggris dan komunikasi internasional dilakukan secara aplikatif dan menyenangkan.',
            'https://smk.bhinakaryakaranganyar.sch.id/wp-content/uploads/2022/04/HTB1kTRuLVXXXXXyXVXXq6xXFXXXI.jpeg',
            'fa-language',
            2
        ],
        [
            'Perpustakaan Digital',
            'Akademik',
            'Perpustakaan ber-AC dengan koleksi ribuan buku teknologi vokasi, literasi umum, ruang baca representatif, dan akses e-library digital untuk mendukung belajar mandiri siswa.',
            'https://smk.bhinakaryakaranganyar.sch.id/wp-content/uploads/2022/04/baca.jpg',
            'fa-book-open',
            3
        ],
        [
            'Lab Komputer & Game Dev',
            'Praktik Vokasi',
            'Laboratorium komputer berspesifikasi tinggi (Core i7, GPU dedicated, RAM 16GB) khusus praktik software development, web & mobile coding, animasi, dan game dev jurusan PPLG.',
            'https://images.unsplash.com/photo-1517694712202-14dd9538aa97?w=800&auto=format&fit=crop&q=80',
            'fa-desktop',
            4
        ],
        [
            'Lapangan Olahraga Serbaguna',
            'Olahraga & Seni',
            'Sarana olahraga outdoor multifungsi untuk futsal, bola voli, basket, dan kegiatan upacara bendera serta ekstrakurikuler pembinaan karakter fisik siswa.',
            'https://images.unsplash.com/photo-1574629810360-7efbbe195018?w=800&auto=format&fit=crop&q=80',
            'fa-futbol',
            5
        ],
        [
            'Mushola Al-Kautsar',
            'Ibadah & Karakter',
            'Sarana ibadah yang bersih, nyaman, dan sejuk untuk kegiatan shalat berjamaah, kajian keputrian, dan pembiasaan shalat dhuha bagi seluruh warga sekolah.',
            'https://images.unsplash.com/photo-1564769625905-50e93615e769?w=800&auto=format&fit=crop&q=80',
            'fa-mosque',
            6
        ]
    ];

    $ins = $pdo->prepare("INSERT INTO fasilitas (nama, kategori, deskripsi, gambar, ikon, urutan, status) VALUES (?, ?, ?, ?, ?, ?, 'Aktif')");
    foreach ($seedData as $s) {
        $ins->execute([$s[0], $s[1], $s[2], $s[3], $s[4], $s[5]]);
    }
}

$msg_success = '';
$msg_error = '';

// Helper upload gambar fasilitas
function handle_upload_fasilitas($fileInputName, $existingPath = null) {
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

    $targetDir = dirname(__DIR__) . '/uploads/fasilitas';
    if (!is_dir($targetDir)) {
        @mkdir($targetDir, 0755, true);
    }

    $fileName = 'fasilitas_' . date('Ymd_His') . '_' . bin2hex(random_bytes(3)) . '.' . $ext;
    $targetPath = $targetDir . '/' . $fileName;

    if (!move_uploaded_file($_FILES[$fileInputName]['tmp_name'], $targetPath)) {
        throw new Exception("Gagal menyimpan berkas gambar ke server.");
    }

    // Hapus file lama jika disimpan di uploads/fasilitas
    if (!empty($existingPath) && strpos($existingPath, 'uploads/fasilitas/') !== false) {
        $oldFile = dirname(__DIR__) . '/' . ltrim($existingPath, '/');
        if (file_exists($oldFile) && is_file($oldFile)) {
            @unlink($oldFile);
        }
    }

    return 'uploads/fasilitas/' . $fileName;
}

// PROSES POST ACTION
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_validate();
    $action = clean_str($_POST['action'] ?? '');

    // 1. TAMBAH FASILITAS
    if ($action === 'tambah_fasilitas') {
        try {
            $nama = trim($_POST['nama'] ?? '');
            $kategori = trim($_POST['kategori'] ?? 'Praktik Vokasi');
            $deskripsi = trim($_POST['deskripsi'] ?? '');
            $ikon = trim($_POST['ikon'] ?? 'fa-school');
            $urutan = (int)($_POST['urutan'] ?? 0);
            $status = in_array($_POST['status'] ?? '', ['Aktif', 'Nonaktif'], true) ? $_POST['status'] : 'Aktif';
            $gambar_url = trim($_POST['gambar_url'] ?? '');

            if ($nama === '' || $deskripsi === '') {
                throw new Exception("Nama fasilitas dan deskripsi wajib diisi.");
            }

            $gambar = handle_upload_fasilitas('gambar_file', $gambar_url);

            $stmt = $pdo->prepare("INSERT INTO fasilitas (nama, kategori, deskripsi, gambar, ikon, urutan, status) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$nama, $kategori, $deskripsi, $gambar ?: null, $ikon, $urutan, $status]);

            $msg_success = "Fasilitas '$nama' berhasil ditambahkan!";
        } catch (Throwable $e) {
            $msg_error = $e->getMessage();
        }
    }

    // 2. EDIT FASILITAS
    if ($action === 'edit_fasilitas') {
        try {
            $id = (int)($_POST['id'] ?? 0);
            $nama = trim($_POST['nama'] ?? '');
            $kategori = trim($_POST['kategori'] ?? 'Praktik Vokasi');
            $deskripsi = trim($_POST['deskripsi'] ?? '');
            $ikon = trim($_POST['ikon'] ?? 'fa-school');
            $urutan = (int)($_POST['urutan'] ?? 0);
            $status = in_array($_POST['status'] ?? '', ['Aktif', 'Nonaktif'], true) ? $_POST['status'] : 'Aktif';
            $gambar_url = trim($_POST['gambar_url'] ?? '');
            $hapus_gambar = !empty($_POST['hapus_gambar']);

            if ($id <= 0 || $nama === '' || $deskripsi === '') {
                throw new Exception("Data fasilitas tidak valid.");
            }

            $cur = $pdo->prepare("SELECT gambar FROM fasilitas WHERE id = ?");
            $cur->execute([$id]);
            $old = $cur->fetch();
            if (!$old) {
                throw new Exception("Fasilitas tidak ditemukan.");
            }

            $currentImg = $old['gambar'];
            if ($hapus_gambar) {
                if (!empty($currentImg) && strpos($currentImg, 'uploads/fasilitas/') !== false) {
                    $oldFile = dirname(__DIR__) . '/' . ltrim($currentImg, '/');
                    if (file_exists($oldFile)) @unlink($oldFile);
                }
                $currentImg = null;
            }

            if (!empty($gambar_url)) {
                $currentImg = $gambar_url;
            }

            $finalImg = handle_upload_fasilitas('gambar_file', $currentImg);

            $stmt = $pdo->prepare("UPDATE fasilitas SET nama = ?, kategori = ?, deskripsi = ?, gambar = ?, ikon = ?, urutan = ?, status = ? WHERE id = ?");
            $stmt->execute([$nama, $kategori, $deskripsi, $finalImg ?: null, $ikon, $urutan, $status, $id]);

            $msg_success = "Data fasilitas '$nama' berhasil diperbarui!";
        } catch (Throwable $e) {
            $msg_error = $e->getMessage();
        }
    }

    // 3. HAPUS FASILITAS
    if ($action === 'hapus_fasilitas') {
        try {
            $id = (int)($_POST['id'] ?? 0);
            if ($id <= 0) {
                throw new Exception("ID fasilitas tidak valid.");
            }

            $stmt = $pdo->prepare("SELECT nama, gambar FROM fasilitas WHERE id = ?");
            $stmt->execute([$id]);
            $item = $stmt->fetch();
            if (!$item) {
                throw new Exception("Fasilitas tidak ditemukan.");
            }

            if (!empty($item['gambar']) && strpos($item['gambar'], 'uploads/fasilitas/') !== false) {
                $oldFile = dirname(__DIR__) . '/' . ltrim($item['gambar'], '/');
                if (file_exists($oldFile)) @unlink($oldFile);
            }

            $del = $pdo->prepare("DELETE FROM fasilitas WHERE id = ?");
            $del->execute([$id]);

            $msg_success = "Fasilitas '{$item['nama']}' berhasil dihapus.";
        } catch (Throwable $e) {
            $msg_error = $e->getMessage();
        }
    }

    // 4. TOGGLE STATUS
    if ($action === 'toggle_status') {
        try {
            $id = (int)($_POST['id'] ?? 0);
            $stmt = $pdo->prepare("UPDATE fasilitas SET status = IF(status='Aktif', 'Nonaktif', 'Aktif') WHERE id = ?");
            $stmt->execute([$id]);
            $msg_success = "Status fasilitas berhasil diubah.";
        } catch (Throwable $e) {
            $msg_error = $e->getMessage();
        }
    }
}

// Filter & Pencarian
$q = clean_str($_GET['q'] ?? '');
$kategori_filter = clean_str($_GET['kategori'] ?? '');
$status_filter = clean_str($_GET['status'] ?? '');

$sql = "SELECT * FROM fasilitas WHERE 1=1";
$params = [];

if ($q !== '') {
    $sql .= " AND (nama LIKE ? OR deskripsi LIKE ? OR kategori LIKE ?)";
    $like = '%' . escape_like($q) . '%';
    array_push($params, $like, $like, $like);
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
$fasilitasList = $stmt->fetchAll();

// Statistik
$totalFasilitas = (int)$pdo->query("SELECT COUNT(*) FROM fasilitas")->fetchColumn();
$aktifFasilitas = (int)$pdo->query("SELECT COUNT(*) FROM fasilitas WHERE status='Aktif'")->fetchColumn();
$nonaktifFasilitas = (int)$pdo->query("SELECT COUNT(*) FROM fasilitas WHERE status='Nonaktif'")->fetchColumn();
$kategoriList = $pdo->query("SELECT DISTINCT kategori FROM fasilitas WHERE kategori IS NOT NULL AND kategori != '' ORDER BY kategori ASC")->fetchAll(PDO::FETCH_COLUMN);

$topbar_action = '<button type="button" class="topbar-btn gold" onclick="openTambahModal()"><i class="fas fa-plus-circle"></i> <span>Tambah Fasilitas</span></button>';

render_admin_layout_start('fasilitas', 'Kelola Fasilitas Sekolah', ['Fasilitas Sekolah' => ''], $topbar_action);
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
        <h1>Kelola Fasilitas & Sarana Prasarana</h1>
        <p>Kelola data fasilitas sekolah yang ditampilkan secara publik pada website SMK Bhina Karya Karanganyar.</p>
    </div>
    <div style="display:flex; gap:10px; flex-wrap:wrap;">
        <button type="button" class="topbar-btn gold" onclick="openTambahModal()">
            <i class="fas fa-plus"></i>
            <span>Tambah Fasilitas Baru</span>
        </button>
        <a href="../fasilitas" target="_blank" class="topbar-btn primary">
            <i class="fas fa-eye"></i>
            <span>Lihat Halaman Fasilitas</span>
        </a>
    </div>
</div>

<!-- STATS CARDS -->
<div class="stat-grid">
    <div class="stat-card" style="border-left: 4px solid #0b2a4a;">
        <div class="stat-icon" style="background:#e0f2fe; color:#0b2a4a;"><i class="fas fa-school"></i></div>
        <div class="stat-info">
            <span class="stat-label">Total Fasilitas</span>
            <div class="stat-number"><?= $totalFasilitas ?></div>
            <span class="stat-sub">Terdaftar di sistem</span>
        </div>
    </div>
    <div class="stat-card" style="border-left: 4px solid #10b981;">
        <div class="stat-icon" style="background:#ecfdf5; color:#10b981;"><i class="fas fa-check-circle"></i></div>
        <div class="stat-info">
            <span class="stat-label">Fasilitas Aktif</span>
            <div class="stat-number"><?= $aktifFasilitas ?></div>
            <span class="stat-sub">Tampil di website publik</span>
        </div>
    </div>
    <div class="stat-card" style="border-left: 4px solid #f59e0b;">
        <div class="stat-icon" style="background:#fffbeb; color:#f59e0b;"><i class="fas fa-eye-slash"></i></div>
        <div class="stat-info">
            <span class="stat-label">Fasilitas Nonaktif</span>
            <div class="stat-number"><?= $nonaktifFasilitas ?></div>
            <span class="stat-sub">Disembunyikan dari publik</span>
        </div>
    </div>
    <div class="stat-card" style="border-left: 4px solid #0284c7;">
        <div class="stat-icon" style="background:#f0f9ff; color:#0284c7;"><i class="fas fa-layer-group"></i></div>
        <div class="stat-info">
            <span class="stat-label">Kategori</span>
            <div class="stat-number"><?= count($kategoriList) ?></div>
            <span class="stat-sub">Bidang prasarana</span>
        </div>
    </div>
</div>

<!-- FILTER & PENCARIAN -->
<div class="admin-card" style="margin-bottom:24px;">
    <form method="GET" action="" style="display:flex; gap:12px; flex-wrap:wrap; align-items:center;">
        <div style="flex:1; min-width:240px; position:relative;">
            <i class="fas fa-search" style="position:absolute; left:14px; top:50%; transform:translateY(-50%); color:#94a3b8;"></i>
            <input type="text" name="q" value="<?= h($q) ?>" placeholder="Cari fasilitas, kata kunci, atau deskripsi..." class="adm-form-control" style="padding-left:38px;">
        </div>

        <div style="width:200px;">
            <select name="kategori" class="adm-form-control">
                <option value="">Semua Kategori</option>
                <?php foreach ($kategoriList as $k): ?>
                    <option value="<?= h($k) ?>" <?= $kategori_filter === $k ? 'selected' : '' ?>><?= h($k) ?></option>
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
            <a href="fasilitas" class="topbar-btn" style="background:#f1f5f9; color:#64748b; border-color:#cbd5e1;"><i class="fas fa-rotate-left"></i> Reset</a>
        <?php endif; ?>
    </form>
</div>

<!-- TABEL DAFTAR FASILITAS -->
<div class="admin-card">
    <div class="admin-card-header" style="display:flex; justify-content:space-between; align-items:center;">
        <h3><i class="fas fa-building-columns"></i> Daftar Fasilitas Sekolah (<?= count($fasilitasList) ?> Data)</h3>
        <span style="font-size:12px; color:#64748b;">Urutan terkecil tampil paling depan di website</span>
    </div>

    <div class="table-responsive">
        <table class="admin-table">
            <thead>
                <tr>
                    <th style="width:60px; text-align:center;">Urutan</th>
                    <th style="width:90px;">Foto</th>
                    <th>Nama & Kategori Fasilitas</th>
                    <th>Deskripsi Singkat</th>
                    <th>Status</th>
                    <th style="text-align:right; width:160px;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($fasilitasList)): ?>
                    <tr>
                        <td colspan="6" style="text-align:center; padding:40px; color:#64748b;">
                            <i class="fas fa-folder-open" style="font-size:36px; color:#cbd5e1; margin-bottom:12px; display:block;"></i>
                            Tidak ada data fasilitas yang sesuai dengan pencarian.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($fasilitasList as $f): 
                        $imgSrc = $f['gambar'] ? (strpos($f['gambar'], 'http') === 0 ? $f['gambar'] : '../' . ltrim($f['gambar'], '/')) : '';
                    ?>
                    <tr>
                        <td style="font-weight:700; color:#0b2a4a; text-align:center;">
                            <span style="background:#f1f5f9; padding:4px 8px; border-radius:6px; font-size:13px;">#<?= (int)$f['urutan'] ?></span>
                        </td>
                        <td>
                            <?php if ($imgSrc): ?>
                                <img src="<?= h($imgSrc) ?>" alt="<?= h($f['nama']) ?>" style="width:65px; height:48px; object-fit:cover; border-radius:8px; border:1px solid #cbd5e1; display:block;" onerror="this.onerror=null;this.src='https://placehold.co/120x80?text=Foto';">
                            <?php else: ?>
                                <div style="width:65px; height:48px; background:linear-gradient(135deg, #0b2a4a, #0284c7); border-radius:8px; display:flex; align-items:center; justify-content:center; color:#facc15; font-size:18px;">
                                    <i class="fas <?= h($f['ikon'] ?: 'fa-school') ?>"></i>
                                </div>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div style="font-weight:700; color:#0b2a4a; font-size:14px; margin-bottom:3px; display:flex; align-items:center; gap:6px;">
                                <i class="fas <?= h($f['ikon'] ?: 'fa-school') ?>" style="color:#0284c7; font-size:13px;"></i>
                                <?= h($f['nama']) ?>
                            </div>
                            <span style="font-size:11px; background:#e0f2fe; color:#0369a1; padding:2px 8px; border-radius:4px; font-weight:700;">
                                <?= h($f['kategori']) ?>
                            </span>
                        </td>
                        <td style="color:#475569; font-size:13px; max-width:320px; line-height:1.4;">
                            <?= h(mb_strimwidth($f['deskripsi'], 0, 100, '...')) ?>
                        </td>
                        <td>
                            <form method="POST" action="" style="display:inline;">
                                <?=csrf_field()?>
                                <input type="hidden" name="action" value="toggle_status">
                                <input type="hidden" name="id" value="<?= $f['id'] ?>">
                                <button type="submit" style="background:none; border:none; padding:0; cursor:pointer;" title="Klik untuk mengubah status">
                                    <?php if ($f['status'] === 'Aktif'): ?>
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
                            <button type="button" class="action-btn-sm" style="background:#f1f5f9; color:#0284c7; border:1px solid #cbd5e1; padding:6px 12px; border-radius:6px; cursor:pointer;" onclick='openEditModal(<?= json_encode($f) ?>)' title="Edit Fasilitas">
                                <i class="fas fa-pencil"></i> Edit
                            </button>
                            <form method="POST" action="" style="display:inline;" onsubmit="return confirm('Apakah Anda yakin ingin menghapus fasilitas <?= h(addslashes($f['nama'])) ?>?');">
                                <?=csrf_field()?>
                                <input type="hidden" name="action" value="hapus_fasilitas">
                                <input type="hidden" name="id" value="<?= $f['id'] ?>">
                                <button type="submit" class="action-btn-sm" style="background:#fee2e2; color:#ef4444; border:1px solid #fca5a5; padding:6px 12px; border-radius:6px; cursor:pointer;" title="Hapus Fasilitas">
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
     MODAL TAMBAH FASILITAS
     ========================================== -->
<div id="modalTambah" class="admin-modal-overlay">
    <div class="admin-modal-card" id="cardModalTambah">
        <div class="admin-modal-header">
            <h3><i class="fas fa-plus-circle" style="color:#0284c7;"></i> Tambah Fasilitas Sekolah</h3>
            <button type="button" class="admin-modal-close" onclick="closeTambahModal()">&times;</button>
        </div>
        <form method="POST" action="" enctype="multipart/form-data" id="formTambahFasilitas" style="display:flex; flex-direction:column; overflow:hidden; flex:1;">
            <?=csrf_field()?>
            <input type="hidden" name="action" value="tambah_fasilitas">

            <div class="admin-modal-body">
                <div class="adm-form-grid-3">
                    <div class="adm-form-group">
                        <label class="adm-form-label">Nama Fasilitas <span class="req">*</span></label>
                        <input type="text" name="nama" required placeholder="Contoh: Bengkel Mesin CNC & Bubut" class="adm-form-control">
                    </div>
                    <div class="adm-form-group">
                        <label class="adm-form-label">Urutan Tampil</label>
                        <input type="number" name="urutan" value="1" min="0" class="adm-form-control">
                    </div>
                </div>

                <div class="adm-form-grid-2">
                    <div class="adm-form-group">
                        <label class="adm-form-label">Kategori <span class="req">*</span></label>
                        <input type="text" name="kategori" required list="kategori_suggestions" placeholder="Pilih atau ketik kategori" value="Praktik Vokasi" class="adm-form-control">
                        <datalist id="kategori_suggestions">
                            <option value="Praktik Vokasi">
                            <option value="Akademik">
                            <option value="Olahraga & Seni">
                            <option value="Ibadah & Karakter">
                            <option value="Umum & Layanan">
                        </datalist>
                    </div>
                    <div class="adm-form-group">
                        <label class="adm-form-label">Ikon FontAwesome</label>
                        <input type="text" name="ikon" id="tambah_ikon" value="fa-school" placeholder="fa-school, fa-wrench" class="adm-form-control">
                        <div class="icon-quick-pick">
                            <span class="icon-chip" onclick="pilihIkonTambah('fa-school')"><i class="fas fa-school"></i> Sekolah</span>
                            <span class="icon-chip" onclick="pilihIkonTambah('fa-wrench')"><i class="fas fa-wrench"></i> Bengkel</span>
                            <span class="icon-chip" onclick="pilihIkonTambah('fa-desktop')"><i class="fas fa-desktop"></i> Komputer</span>
                            <span class="icon-chip" onclick="pilihIkonTambah('fa-language')"><i class="fas fa-language"></i> Bahasa</span>
                            <span class="icon-chip" onclick="pilihIkonTambah('fa-book-open')"><i class="fas fa-book-open"></i> Perpustakaan</span>
                            <span class="icon-chip" onclick="pilihIkonTambah('fa-futbol')"><i class="fas fa-futbol"></i> Lapangan</span>
                            <span class="icon-chip" onclick="pilihIkonTambah('fa-mosque')"><i class="fas fa-mosque"></i> Mushola</span>
                        </div>
                    </div>
                </div>

                <div class="adm-form-group">
                    <label class="adm-form-label">Deskripsi Fasilitas <span class="req">*</span></label>
                    <textarea name="deskripsi" required rows="3" placeholder="Jelaskan spesifikasi peralatan dan pemanfaatannya..." class="adm-form-control" style="resize:vertical;"></textarea>
                </div>

                <div class="adm-upload-box adm-form-group">
                    <label class="adm-form-label" style="font-weight:700; color:#0b2a4a; margin-bottom:8px;">
                        <i class="fas fa-image" style="color:#0284c7;"></i> Foto / Gambar Fasilitas
                    </label>
                    
                    <div style="margin-bottom:12px;">
                        <span style="font-size:12px; color:#64748b; display:block; margin-bottom:5px;">Opsi 1: Unggah berkas gambar (JPG, PNG, WebP maks 3MB)</span>
                        <input type="file" name="gambar_file" id="tambah_gambar_file" accept="image/*" class="adm-form-control" style="padding:7px 10px; font-size:13px;" onchange="previewTambahGambar(this)">
                        <div id="tambah_live_preview" style="display:none; margin-top:10px; align-items:center; gap:12px;">
                            <img id="tambah_live_img" src="" style="width:100px; height:65px; object-fit:cover; border-radius:8px; border:1.5px solid #0284c7;">
                            <span style="font-size:12px; color:#059669; font-weight:600;"><i class="fas fa-circle-check"></i> Foto siap diunggah</span>
                        </div>
                    </div>

                    <div>
                        <span style="font-size:12px; color:#64748b; display:block; margin-bottom:5px;">Opsi 2: Atau tempelkan tautan URL gambar</span>
                        <input type="url" name="gambar_url" placeholder="https://..." class="adm-form-control">
                    </div>
                </div>

                <div class="adm-form-group" style="margin-bottom:0;">
                    <label class="adm-form-label">Status Tampilan</label>
                    <select name="status" class="adm-form-control">
                        <option value="Aktif">Aktif (Tampilkan di Website)</option>
                        <option value="Nonaktif">Nonaktif (Sembunyikan Sementara)</option>
                    </select>
                </div>
            </div>

            <div class="admin-modal-footer">
                <button type="button" onclick="closeTambahModal()" class="topbar-btn" style="background:#f1f5f9; color:#475569; border-color:#cbd5e1;">Batal</button>
                <button type="submit" class="topbar-btn primary"><i class="fas fa-check"></i> Simpan Fasilitas</button>
            </div>
        </form>
    </div>
</div>

<!-- ==========================================
     MODAL EDIT FASILITAS
     ========================================== -->
<div id="modalEdit" class="admin-modal-overlay">
    <div class="admin-modal-card" id="cardModalEdit">
        <div class="admin-modal-header">
            <h3><i class="fas fa-pencil" style="color:#0284c7;"></i> Edit Data Fasilitas</h3>
            <button type="button" class="admin-modal-close" onclick="closeEditModal()">&times;</button>
        </div>
        <form method="POST" action="" enctype="multipart/form-data" id="formEditFasilitas" style="display:flex; flex-direction:column; overflow:hidden; flex:1;">
            <?=csrf_field()?>
            <input type="hidden" name="action" value="edit_fasilitas">
            <input type="hidden" name="id" id="edit_id">

            <div class="admin-modal-body">
                <div class="adm-form-grid-3">
                    <div class="adm-form-group">
                        <label class="adm-form-label">Nama Fasilitas <span class="req">*</span></label>
                        <input type="text" name="nama" id="edit_nama" required class="adm-form-control">
                    </div>
                    <div class="adm-form-group">
                        <label class="adm-form-label">Urutan Tampil</label>
                        <input type="number" name="urutan" id="edit_urutan" min="0" class="adm-form-control">
                    </div>
                </div>

                <div class="adm-form-grid-2">
                    <div class="adm-form-group">
                        <label class="adm-form-label">Kategori <span class="req">*</span></label>
                        <input type="text" name="kategori" id="edit_kategori" required list="kategori_suggestions" class="adm-form-control">
                    </div>
                    <div class="adm-form-group">
                        <label class="adm-form-label">Ikon FontAwesome</label>
                        <input type="text" name="ikon" id="edit_ikon" class="adm-form-control">
                        <div class="icon-quick-pick">
                            <span class="icon-chip" onclick="pilihIkonEdit('fa-school')"><i class="fas fa-school"></i> Sekolah</span>
                            <span class="icon-chip" onclick="pilihIkonEdit('fa-wrench')"><i class="fas fa-wrench"></i> Bengkel</span>
                            <span class="icon-chip" onclick="pilihIkonEdit('fa-desktop')"><i class="fas fa-desktop"></i> Komputer</span>
                            <span class="icon-chip" onclick="pilihIkonEdit('fa-language')"><i class="fas fa-language"></i> Bahasa</span>
                            <span class="icon-chip" onclick="pilihIkonEdit('fa-book-open')"><i class="fas fa-book-open"></i> Perpustakaan</span>
                            <span class="icon-chip" onclick="pilihIkonEdit('fa-futbol')"><i class="fas fa-futbol"></i> Lapangan</span>
                            <span class="icon-chip" onclick="pilihIkonEdit('fa-mosque')"><i class="fas fa-mosque"></i> Mushola</span>
                        </div>
                    </div>
                </div>

                <div class="adm-form-group">
                    <label class="adm-form-label">Deskripsi Fasilitas <span class="req">*</span></label>
                    <textarea name="deskripsi" id="edit_deskripsi" required rows="3" class="adm-form-control" style="resize:vertical;"></textarea>
                </div>

                <div class="adm-upload-box adm-form-group">
                    <label class="adm-form-label" style="font-weight:700; color:#0b2a4a; margin-bottom:8px;">
                        <i class="fas fa-image" style="color:#0284c7;"></i> Foto / Gambar Saat Ini
                    </label>
                    
                    <div id="edit_preview_box" style="margin-bottom:12px; display:flex; align-items:center; gap:14px;">
                        <img id="edit_preview_img" src="" alt="Pratinjau" style="width:110px; height:70px; object-fit:cover; border-radius:8px; border:1px solid #cbd5e1; display:none;">
                        <span id="edit_preview_none" style="font-size:12px; color:#94a3b8;">Belum ada gambar (menggunakan ikon visual).</span>
                    </div>

                    <div style="margin-bottom:10px;">
                        <label style="font-size:12px; color:#ef4444; cursor:pointer; font-weight:600; display:inline-flex; align-items:center; gap:6px;">
                            <input type="checkbox" name="hapus_gambar" value="1"> <i class="fas fa-trash-can"></i> Hapus foto yang ada saat ini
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
                    <label class="adm-form-label">Status Tampilan</label>
                    <select name="status" id="edit_status" class="adm-form-control">
                        <option value="Aktif">Aktif (Tampilkan di Website)</option>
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

function openEditModal(f) {
    document.getElementById('edit_id').value = f.id;
    document.getElementById('edit_nama').value = f.nama;
    document.getElementById('edit_kategori').value = f.kategori;
    document.getElementById('edit_deskripsi').value = f.deskripsi;
    document.getElementById('edit_ikon').value = f.ikon || 'fa-school';
    document.getElementById('edit_urutan').value = f.urutan || 0;
    document.getElementById('edit_status').value = f.status || 'Aktif';

    const prevImg = document.getElementById('edit_preview_img');
    const prevNone = document.getElementById('edit_preview_none');
    const inputUrl = document.getElementById('edit_gambar_url');

    if (f.gambar) {
        let fullPath = f.gambar.startsWith('http') ? f.gambar : '../' + f.gambar.replace(/^\//, '');
        prevImg.src = fullPath;
        prevImg.style.display = 'inline-block';
        prevNone.style.display = 'none';
        inputUrl.value = f.gambar.startsWith('http') ? f.gambar : '';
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
