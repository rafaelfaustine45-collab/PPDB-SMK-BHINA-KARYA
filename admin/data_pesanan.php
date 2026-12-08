<?php
require_once __DIR__ . '/admin_header.php';

// Pastikan tabel pesanan_produk sudah ada
$pdo->exec("CREATE TABLE IF NOT EXISTS pesanan_produk (
    id INT AUTO_INCREMENT PRIMARY KEY,
    kode_pesanan VARCHAR(60) NOT NULL UNIQUE,
    nama_pemesan VARCHAR(150) NOT NULL,
    whatsapp VARCHAR(50) NOT NULL,
    email VARCHAR(100) DEFAULT NULL,
    produk VARCHAR(150) NOT NULL,
    jumlah INT NOT NULL DEFAULT 1,
    tipe_layanan VARCHAR(100) DEFAULT 'Ambil di Bengkel Sekolah',
    alamat TEXT DEFAULT NULL,
    deadline DATE DEFAULT NULL,
    catatan TEXT DEFAULT NULL,
    estimasi_harga VARCHAR(100) DEFAULT NULL,
    status ENUM('Menunggu Konfirmasi','Sedang Diproses','Selesai','Dibatalkan') DEFAULT 'Menunggu Konfirmasi',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

$msg_success = '';
$msg_error = '';

// Handle aksi update status atau hapus
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_validate();
    $action = clean_str($_POST['action'] ?? '');
    $id = (int)($_POST['id'] ?? 0);

    if ($action === 'update_status' && $id > 0) {
        $new_status = clean_str($_POST['new_status'] ?? '');
        $allowed = ['Menunggu Konfirmasi', 'Sedang Diproses', 'Selesai', 'Dibatalkan'];
        if (in_array($new_status, $allowed, true)) {
            $stmt = $pdo->prepare("UPDATE pesanan_produk SET status = ? WHERE id = ?");
            $stmt->execute([$new_status, $id]);
            $msg_success = "Status pesanan berhasil diperbarui menjadi '$new_status'.";
        }
    } elseif ($action === 'delete' && $id > 0) {
        $stmt = $pdo->prepare("DELETE FROM pesanan_produk WHERE id = ?");
        $stmt->execute([$id]);
        $msg_success = "Data pesanan berhasil dihapus.";
    }
}

// Filter dan pencarian
$q = clean_str($_GET['q'] ?? '');
$status = clean_str($_GET['status'] ?? '');

$sql = "SELECT * FROM pesanan_produk WHERE 1=1";
$params = [];

if ($q !== '') {
    $sql .= " AND (kode_pesanan LIKE ? OR nama_pemesan LIKE ? OR whatsapp LIKE ? OR produk LIKE ? OR catatan LIKE ?)";
    $like = '%' . escape_like($q) . '%';
    array_push($params, $like, $like, $like, $like, $like);
}

$allowed_statuses = ['Menunggu Konfirmasi', 'Sedang Diproses', 'Selesai', 'Dibatalkan'];
if ($status !== '' && in_array($status, $allowed_statuses, true)) {
    $sql .= " AND status = ?";
    $params[] = $status;
}

$sql .= " ORDER BY created_at DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

// Statistik
$total = (int)$pdo->query("SELECT COUNT(*) FROM pesanan_produk")->fetchColumn();
$menunggu = (int)$pdo->query("SELECT COUNT(*) FROM pesanan_produk WHERE status='Menunggu Konfirmasi'")->fetchColumn();
$proses = (int)$pdo->query("SELECT COUNT(*) FROM pesanan_produk WHERE status='Sedang Diproses'")->fetchColumn();
$selesai = (int)$pdo->query("SELECT COUNT(*) FROM pesanan_produk WHERE status='Selesai'")->fetchColumn();

$topbar_action = '<a href="../produk#form-pemesanan" target="_blank" class="topbar-btn gold"><i class="fas fa-cart-plus"></i> <span>Formulir Pemesanan</span></a>';

render_admin_layout_start('pesanan', 'Pesanan Produk BLUD', ['Pesanan Produk BLUD' => ''], $topbar_action);
?>

<div class="page-header-row">
    <div>
        <h1>Pesanan Produk & Layanan BLUD</h1>
        <p>Kelola pesanan unit Teaching Factory yang masuk dari formulir website dan konfirmasi pelanggan.</p>
    </div>
    <div style="display:flex; gap:10px; flex-wrap:wrap;">
        <a href="export-pesanan?q=<?=urlencode($q)?>&status=<?=urlencode($status)?>" class="topbar-btn" style="background:#10b981; color:#fff; border-color:#059669;" title="Download Rekap Pesanan ke Excel (CSV)">
            <i class="fas fa-file-excel"></i>
            <span>Export Excel</span>
        </a>
        <a href="../produk" target="_blank" class="topbar-btn primary">
            <i class="fas fa-store"></i>
            <span>Lihat Halaman Produk</span>
        </a>
    </div>
</div>

<?php if ($msg_success): ?>
<div class="step-info-box success" style="margin-bottom:20px;">
    <p><strong><i class="fas fa-check-circle" style="color:#22c55e;"></i> Berhasil:</strong> <?=h($msg_success)?></p>
</div>
<?php endif; ?>

<!-- STATS CARDS -->
<div class="admin-stats-grid" style="margin-bottom:25px;">
    <div class="stat-box primary">
        <div class="stat-icon">
            <i class="fas fa-boxes-stacked"></i>
        </div>
        <div class="stat-info">
            <span class="stat-title">Total Pesanan</span>
            <h3 class="stat-value"><?=$total?></h3>
        </div>
    </div>

    <div class="stat-box warning">
        <div class="stat-icon">
            <i class="fas fa-clock"></i>
        </div>
        <div class="stat-info">
            <span class="stat-title">Menunggu Konfirmasi</span>
            <h3 class="stat-value"><?=$menunggu?></h3>
        </div>
    </div>

    <div class="stat-box info">
        <div class="stat-icon">
            <i class="fas fa-screwdriver-wrench"></i>
        </div>
        <div class="stat-info">
            <span class="stat-title">Sedang Diproses</span>
            <h3 class="stat-value"><?=$proses?></h3>
        </div>
    </div>

    <div class="stat-box success">
        <div class="stat-icon">
            <i class="fas fa-circle-check"></i>
        </div>
        <div class="stat-info">
            <span class="stat-title">Selesai</span>
            <h3 class="stat-value"><?=$selesai?></h3>
        </div>
    </div>
</div>

<!-- TOOLBAR PENCARIAN & FILTER -->
<form class="admin-toolbar" method="get">
    <div class="search-box">
        <i class="fas fa-magnifying-glass"></i>
        <input type="text" name="q" value="<?=h($q)?>" placeholder="Cari kode tiket, nama pemesan, nomor WA, nama produk...">
    </div>

    <select name="status" class="filter-select">
        <option value="">Semua Status</option>
        <?php foreach(['Menunggu Konfirmasi', 'Sedang Diproses', 'Selesai', 'Dibatalkan'] as $s): ?>
            <option value="<?=h($s)?>" <?=$status===$s?'selected':''?>><?=h($s)?></option>
        <?php endforeach; ?>
    </select>

    <button type="submit" class="topbar-btn primary">
        <i class="fas fa-filter"></i>
        <span>Filter</span>
    </button>

    <?php if ($q !== '' || $status !== ''): ?>
        <a href="data-pesanan" class="topbar-btn" title="Reset Filter">
            <i class="fas fa-rotate-left"></i>
            <span>Reset</span>
        </a>
    <?php endif; ?>

    <div style="margin-left:auto; font-size:13px; color:#64748b; font-weight:600;">
        Total: <span style="color:#0b2a4a; font-weight:700;"><?=count($rows)?></span> pesanan
    </div>
</form>

<!-- TABEL DATA PESANAN -->
<div class="admin-card">
    <div class="table-scroll-hint">
        <i class="fas fa-arrows-left-right" style="color:#0284c7;"></i>
        <span>Geser tabel ke samping untuk melihat detail spesifikasi, status, dan aksi chat</span>
    </div>
    <div class="table-responsive">
        <table class="admin-table">
            <thead>
                <tr>
                    <th style="width: 45px;">No</th>
                    <th>No. Tiket</th>
                    <th>Pemesan & Kontak</th>
                    <th>Produk / Jasa</th>
                    <th>Jumlah</th>
                    <th>Layanan & Lokasi</th>
                    <th>Status</th>
                    <th>Tanggal Masuk</th>
                    <th style="text-align:right;">Aksi & Status</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($rows)): ?>
                <tr>
                    <td colspan="9" style="text-align:center; padding:40px; color:#94a3b8;">
                        <i class="fas fa-box-open" style="font-size:36px; margin-bottom:10px; display:block; opacity:0.5;"></i>
                        Belum ada pesanan produk yang masuk sesuai filter yang dipilih.
                    </td>
                </tr>
                <?php else: ?>
                    <?php foreach ($rows as $i => $r): 
                        $wa_clean = preg_replace('/[^0-9]/', '', $r['whatsapp']);
                        if (str_starts_with($wa_clean, '0')) {
                            $wa_clean = '62' . substr($wa_clean, 1);
                        }
                        $wa_chat_msg = "Halo Bpk/Ibu " . $r['nama_pemesan'] . ", kami dari BLUD SMK Bhina Karya Karanganyar mengonfirmasi pesanan Anda dengan tiket *" . $r['kode_pesanan'] . "* untuk produk *" . $r['produk'] . "*.";
                        $wa_link = "https://wa.me/" . $wa_clean . "?text=" . urlencode($wa_chat_msg);
                    ?>
                    <tr>
                        <td><?=$i + 1?></td>
                        <td>
                            <strong style="font-family:monospace; font-size:12.5px; color:#0b2a4a; background:#f1f5f9; padding:4px 8px; border-radius:6px;">
                                <?=h($r['kode_pesanan'])?>
                            </strong>
                        </td>
                        <td>
                            <strong style="color:#0f172a; display:block; font-size:14px;"><?=h($r['nama_pemesan'])?></strong>
                            <div style="margin-top:3px; display:flex; align-items:center; gap:8px;">
                                <a href="<?=$wa_link?>" target="_blank" style="color:#16a34a; font-size:12.5px; font-weight:600; display:inline-flex; align-items:center; gap:4px;">
                                    <i class="fab fa-whatsapp"></i> <?=h($r['whatsapp'])?>
                                </a>
                                <?php if (!empty($r['email'])): ?>
                                    <span style="color:#94a3b8; font-size:11px;">(<?=h($r['email'])?>)</span>
                                <?php endif; ?>
                            </div>
                        </td>
                        <td>
                            <div style="font-weight:700; color:#0b2a4a;"><?=h($r['produk'])?></div>
                            <?php if (!empty($r['estimasi_harga'])): ?>
                                <small style="color:#d97706; font-weight:600;"><?=h($r['estimasi_harga'])?></small>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="badge" style="background:#e0f2fe; color:#0369a1; font-weight:700;">
                                <?=h($r['jumlah'])?> unit
                            </span>
                        </td>
                        <td>
                            <div style="font-size:13px; font-weight:600; color:#334155;"><?=h($r['tipe_layanan'])?></div>
                            <?php if (!empty($r['alamat'])): ?>
                                <small style="color:#64748b; display:block; max-width:200px; white-space:normal; font-size:11.5px;"><?=h($r['alamat'])?></small>
                            <?php endif; ?>
                            <?php if (!empty($r['deadline'])): ?>
                                <small style="color:#2563eb; display:block; font-size:11.5px;">Deadline: <?=date('d/m/Y', strtotime($r['deadline']))?></small>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?=status_pesanan_badge($r['status'])?>
                        </td>
                        <td style="font-size:12.5px; color:#64748b; white-space:nowrap;">
                            <?=date('d/m/Y H:i', strtotime($r['created_at']))?>
                        </td>
                        <td style="text-align:right;">
                            <div style="display:flex; justify-content:flex-end; gap:6px; align-items:center;">
                                <!-- Tombol Chat WhatsApp -->
                                <a href="<?=$wa_link?>" target="_blank" class="topbar-btn" style="background:#dcfce7; color:#15803d; border-color:#bbf7d0; padding:6px 10px;" title="Hubungi Pemesan di WhatsApp">
                                    <i class="fab fa-whatsapp"></i>
                                </a>

                                <!-- Form Ubah Status Cepat -->
                                <form method="post" style="display:inline-block;" onchange="this.submit()">
                                    <?=csrf_field()?>
                                    <input type="hidden" name="action" value="update_status">
                                    <input type="hidden" name="id" value="<?=$r['id']?>">
                                    <select name="new_status" style="font-size:12px; padding:5px 8px; border-radius:8px; border:1px solid #cbd5e1; background:#ffffff; color:#334155; font-weight:600; cursor:pointer;" title="Ubah Status">
                                        <?php foreach(['Menunggu Konfirmasi', 'Sedang Diproses', 'Selesai', 'Dibatalkan'] as $st): ?>
                                            <option value="<?=h($st)?>" <?=$r['status']===$st?'selected':''?>><?=h($st)?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </form>

                                <!-- Tombol Hapus -->
                                <form method="post" style="display:inline-block;" onsubmit="return confirm('Apakah Anda yakin ingin menghapus pesanan <?=h($r['kode_pesanan'])?>?');">
                                    <?=csrf_field()?>
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?=$r['id']?>">
                                    <button type="submit" class="topbar-btn" style="background:#fee2e2; color:#b91c1c; border-color:#fecaca; padding:6px 10px;" title="Hapus Pesanan">
                                        <i class="fas fa-trash-can"></i>
                                    </button>
                                </form>
                            </div>
                            <?php if (!empty($r['catatan'])): ?>
                                <div style="margin-top:6px; text-align:left; background:#fffbeb; padding:5px 8px; border-radius:6px; font-size:11.5px; color:#92400e; border:1px solid #fde68a;">
                                    <strong>Catatan:</strong> <?=h($r['catatan'])?>
                                </div>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php
// Layout footer (tutup struktur HTML admin)
?>
        </div><!-- END admin-content -->
    </div><!-- END admin-app -->
</body>
</html>
