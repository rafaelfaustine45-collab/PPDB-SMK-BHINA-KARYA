<?php
require_once __DIR__ . '/admin_header.php';

$msg_success = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_validate();
    $action = clean_str($_POST['action'] ?? '');
    $pid = (int)($_POST['id'] ?? 0);
    if ($action === 'update_status' && $pid > 0) {
        $new_status = clean_str($_POST['new_status'] ?? '');
        $allowed = ['Menunggu Verifikasi', 'Diverifikasi', 'Diterima', 'Tidak Diterima'];
        if (in_array($new_status, $allowed, true)) {
            $stmt = $pdo->prepare("UPDATE pendaftar SET status = ?, updated_at = NOW() WHERE id = ?");
            $stmt->execute([$new_status, $pid]);
            $msg_success = "Status calon siswa berhasil diperbarui menjadi '$new_status'.";
        }
    }
}

$q = clean_str($_GET['q'] ?? '');
$status = clean_str($_GET['status'] ?? '');

$sql = 'SELECT id, nomor_pendaftaran, nisn, nama_lengkap, email, no_wa, asal_sekolah, pilihan_1, pilihan_2, status, created_at FROM pendaftar WHERE 1=1';
$params = [];

if ($q !== '') {
    $sql .= ' AND (nomor_pendaftaran LIKE ? OR nisn LIKE ? OR nama_lengkap LIKE ? OR email LIKE ? OR asal_sekolah LIKE ?)';
    $like = '%' . escape_like($q) . '%';
    array_push($params, $like, $like, $like, $like, $like);
}

$allowed_statuses = ['Menunggu Verifikasi', 'Diverifikasi', 'Diterima', 'Tidak Diterima'];
if ($status !== '' && in_array($status, $allowed_statuses, true)) {
    $sql .= ' AND status = ?';
    $params[] = $status;
}

$sql .= ' ORDER BY created_at DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

$topbar_action = '<a href="../ppdb" target="_blank" class="topbar-btn gold"><i class="fas fa-user-plus"></i> <span>Input Pendaftar</span></a>';

render_admin_layout_start('pendaftar', 'Data Pendaftar', ['Data Pendaftar' => ''], $topbar_action);
?>

<?php if (!empty($msg_success)): ?>
<div class="admin-alert ok" style="margin-bottom:20px;">
    <i class="fas fa-circle-check" style="font-size:18px;"></i>
    <div><?=h($msg_success)?></div>
</div>
<?php endif; ?>

<div class="page-header-row">
    <div>
        <h1>Data Pendaftar PPDB</h1>
        <p>Kelola seluruh pendaftar, verifikasi berkas, perbarui status, dan pantau calon siswa.</p>
    </div>
    <div style="display:flex; gap:10px; flex-wrap:wrap;">
        <a href="export-pendaftar?q=<?=urlencode($q)?>&status=<?=urlencode($status)?>" class="topbar-btn" style="background:#10b981; color:#fff; border-color:#059669;" title="Download Rekap Data ke Excel (CSV)">
            <i class="fas fa-file-excel"></i>
            <span>Export Excel</span>
        </a>
        <a href="../ppdb" target="_blank" class="topbar-btn gold">
            <i class="fas fa-plus"></i>
            <span>Tambah Pendaftar Baru</span>
        </a>
    </div>
</div>

<!-- SEARCH & FILTER TOOLBAR -->
<form class="admin-toolbar" method="get">
    <div class="search-box">
        <i class="fas fa-magnifying-glass"></i>
        <input type="text" name="q" value="<?=h($q)?>" placeholder="Cari nama, NISN, no pendaftaran, asal sekolah, email...">
    </div>

    <select name="status" class="filter-select">
        <option value="">Semua Status</option>
        <?php foreach(['Menunggu Verifikasi', 'Diverifikasi', 'Diterima', 'Tidak Diterima'] as $s): ?>
            <option value="<?=h($s)?>" <?=$status===$s?'selected':''?>><?=h($s)?></option>
        <?php endforeach; ?>
    </select>

    <button type="submit" class="topbar-btn primary">
        <i class="fas fa-filter"></i>
        <span>Filter</span>
    </button>

    <?php if ($q !== '' || $status !== ''): ?>
        <a href="data-pendaftar" class="topbar-btn" title="Reset Pencarian">
            <i class="fas fa-rotate-left"></i>
            <span>Reset</span>
        </a>
    <?php endif; ?>

    <div style="margin-left:auto; font-size:13px; color:#64748b; font-weight:600;">
        Total: <span style="color:#0b2a4a; font-weight:700;"><?=count($rows)?></span> pendaftar ditemukan
    </div>
</form>

<!-- DATA TABLE CARD -->
<div class="admin-card">
    <div class="table-scroll-hint">
        <i class="fas fa-arrows-left-right" style="color:#0284c7;"></i>
        <span>Geser atau drag tabel ke samping untuk melihat kolom kontak, status, dan aksi lengkap</span>
    </div>
    <div class="table-responsive">
        <table class="admin-table">
            <thead>
                <tr>
                    <th style="width: 50px;">No</th>
                    <th>No. Pendaftaran</th>
                    <th>Calon Siswa</th>
                    <th>Kontak</th>
                    <th>Asal Sekolah</th>
                    <th>Pilihan Jurusan</th>
                    <th>Status</th>
                    <th>Tanggal</th>
                    <th style="text-align:right;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($rows as $i => $r): 
                    $initial = strtoupper(substr($r['nama_lengkap'], 0, 1));
                    $date = date('d/m/Y', strtotime($r['created_at']));
                ?>
                <tr>
                    <td style="color:#94a3b8; font-weight:600; text-align:center;"><?=$i+1?></td>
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
                        <div style="font-size:13px; color:#1e293b;"><?=h($r['email'])?></div>
                        <small style="color:#64748b;"><i class="fab fa-whatsapp" style="color:#22c55e;"></i> <?=h($r['no_wa'] ?: '-')?></small>
                    </td>
                    <td>
                        <span style="font-weight:600; color:#334155;"><?=h($r['asal_sekolah'])?></span>
                    </td>
                    <td>
                        <div style="font-weight:700; color:#0b2a4a; font-size:13px;">
                            <?=h(jurusan_admin($r['pilihan_1']))?>
                        </div>
                        <?php if ($r['pilihan_2']): ?>
                            <small style="color:#64748b;">Pil 2: <?=h(jurusan_admin($r['pilihan_2']))?></small>
                        <?php endif; ?>
                    </td>
                    <td>
                        <div style="margin-bottom:6px;"><?=status_badge($r['status'])?></div>
                        <form method="post" style="display:inline-block;" onchange="this.submit()">
                            <?=csrf_field()?>
                            <input type="hidden" name="action" value="update_status">
                            <input type="hidden" name="id" value="<?=$r['id']?>">
                            <select name="new_status" style="font-size:11.5px; padding:4px 7px; border-radius:6px; border:1px solid #cbd5e1; background:#ffffff; color:#334155; font-weight:600; cursor:pointer;" title="Ubah Status Seleksi Cepat">
                                <?php foreach(['Menunggu Verifikasi', 'Diverifikasi', 'Diterima', 'Tidak Diterima'] as $st): ?>
                                    <option value="<?=h($st)?>" <?=$r['status']===$st?'selected':''?>><?=h($st)?></option>
                                <?php endforeach; ?>
                            </select>
                        </form>
                    </td>
                    <td>
                        <span style="font-size:12.5px; color:#64748b;"><?=h($date)?></span>
                    </td>
                    <td style="text-align:right;">
                        <div class="action-btns" style="justify-content: flex-end;">
                            <a href="../cetak-bukti?no=<?=urlencode($r['nomor_pendaftaran'])?>" target="_blank" class="act-btn" style="background:#e0f2fe; color:#0284c7;" title="Cetak Kartu Bukti Pendaftaran">
                                <i class="fas fa-print"></i>
                            </a>
                            <a href="detail-pendaftar?id=<?=$r['id']?>" class="act-btn detail" title="Lihat Detail Lengkap">
                                <i class="fas fa-eye"></i>
                            </a>
                            <a href="edit-pendaftar?id=<?=$r['id']?>" class="act-btn edit" title="Edit Data & Status">
                                <i class="fas fa-pen-to-square"></i>
                            </a>
                            <a href="hapus-pendaftar?id=<?=$r['id']?>&csrf_token=<?=csrf_token()?>" class="act-btn delete" title="Hapus Data" onclick="return confirm('Apakah Anda yakin ingin menghapus data calon siswa ini? Semua dokumen yang diunggah akan dihapus permanen.');">
                                <i class="fas fa-trash-can"></i>
                            </a>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>

                <?php if (empty($rows)): ?>
                <tr>
                    <td colspan="9" style="text-align:center; padding:60px 20px; color:#64748b;">
                        <i class="fas fa-folder-open" style="font-size:42px; color:#cbd5e1; margin-bottom:14px; display:block;"></i>
                        <h4 style="color:#334155; margin-bottom:6px;">Tidak ada data pendaftar yang cocok</h4>
                        <p style="font-size:13px;">Coba gunakan kata kunci lain atau reset filter status.</p>
                        <?php if ($q !== '' || $status !== ''): ?>
                            <a href="data-pendaftar" class="topbar-btn primary" style="margin-top:15px;">
                                <i class="fas fa-rotate-left"></i> Reset Filter
                            </a>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php
render_admin_layout_end();
?>
