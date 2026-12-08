<?php
require_once __DIR__ . '/admin_header.php';

$id = (int)($_GET['id'] ?? 0);
$msg_success = '';
$stmt = $pdo->prepare('SELECT * FROM pendaftar WHERE id = ?');
$stmt->execute([$id]);
$r = $stmt->fetch();

if (!$r) {
    http_response_code(404);
    render_admin_layout_start('pendaftar', 'Data Tidak Ditemukan', ['Data Pendaftar' => 'data-pendaftar', 'Error' => '']);
    echo '<div class="admin-card" style="padding:40px; text-align:center;"><h3>Data Pendaftar Tidak Ditemukan</h3><p style="margin:10px 0 20px;">Data yang Anda cari mungkin sudah dihapus.</p><a href="data-pendaftar" class="topbar-btn primary">Kembali ke Data Pendaftar</a></div>';
    render_admin_layout_end();
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_status') {
    csrf_validate();
    $new_status = clean_str($_POST['status'] ?? '');
    $catatan = clean_str($_POST['catatan'] ?? '');
    $allowed = ['Menunggu Verifikasi', 'Diverifikasi', 'Diterima', 'Tidak Diterima'];
    if (in_array($new_status, $allowed, true)) {
        $up = $pdo->prepare('UPDATE pendaftar SET status = ?, catatan = ?, updated_at = NOW() WHERE id = ?');
        $up->execute([$new_status, $catatan, $id]);
        $msg_success = "Status pendaftar berhasil diperbarui menjadi '$new_status'!";
        // Refresh local data
        $stmt->execute([$id]);
        $r = $stmt->fetch();
    }
}

function data_row($label, $value) {
    $display = ($value !== null && $value !== '') ? h($value) : '<span style="color:#94a3b8; font-style:italic;">Tidak diisi</span>';
    echo '<div class="data-pair-item"><span class="label">'.h($label).'</span><strong class="val">'.$display.'</strong></div>';
}

$initial = strtoupper(substr($r['nama_lengkap'], 0, 1));
$created_date = date('d F Y, H:i', strtotime($r['created_at']));
$updated_date = $r['updated_at'] ? date('d F Y, H:i', strtotime($r['updated_at'])) : '-';

// WhatsApp notification link
$raw_phone = preg_replace('/[^0-9]/', '', $r['no_wa'] ?: $r['no_hp_ortu'] ?: '');
$wa_phone = '';
if (!empty($raw_phone)) {
    if (str_starts_with($raw_phone, '0')) {
        $wa_phone = '62' . substr($raw_phone, 1);
    } elseif (str_starts_with($raw_phone, '62')) {
        $wa_phone = $raw_phone;
    } else {
        $wa_phone = '62' . $raw_phone;
    }
}

$jurusan_text = jurusan_admin($r['pilihan_1']);
if ($r['status'] === 'Diterima') {
    $wa_msg = "Halo {$r['nama_lengkap']}, Selamat! Berdasarkan hasil seleksi PPDB SMK Bhina Karya Karanganyar, Anda dinyatakan *DITERIMA* pada Program Keahlian *{$jurusan_text}* (No. Registrasi: {$r['nomor_pendaftaran']}). Silakan cek status dan cetak bukti pendaftaran di website atau hadir ke sekretariat sekolah untuk daftar ulang. Terima kasih!";
} elseif ($r['status'] === 'Diverifikasi') {
    $wa_msg = "Halo {$r['nama_lengkap']}, Panitia PPDB SMK Bhina Karya Karanganyar menginformasikan bahwa berkas pendaftaran Anda (No. Registrasi: {$r['nomor_pendaftaran']}) telah berhasil *DIVERIFIKASI*. Silakan pantau website untuk jadwal seleksi selanjutnya. Terima kasih!";
} else {
    $wa_msg = "Halo {$r['nama_lengkap']}, Panitia PPDB SMK Bhina Karya Karanganyar menginformasikan bahwa status pendaftaran Anda (No. Registrasi: {$r['nomor_pendaftaran']}) saat ini adalah: *{$r['status']}*. Silakan cek informasi selengkapnya di portal website sekolah.";
}
$wa_link = !empty($wa_phone) ? "https://api.whatsapp.com/send?phone={$wa_phone}&text=" . urlencode($wa_msg) : '';

$topbar_action = '<a href="data-pendaftar" class="topbar-btn"><i class="fas fa-arrow-left"></i> <span>Kembali</span></a>';

render_admin_layout_start('pendaftar', 'Detail Pendaftar - ' . $r['nama_lengkap'], ['Data Pendaftar' => 'data-pendaftar', 'Detail' => ''], $topbar_action);
?>

<?php if (!empty($msg_success)): ?>
<div class="admin-alert ok" style="margin-bottom:20px;">
    <i class="fas fa-circle-check" style="font-size:18px;"></i>
    <div><?=h($msg_success)?></div>
</div>
<?php endif; ?>

<!-- PROFILE SUMMARY BANNER -->
<div class="profile-summary-header">
    <div class="profile-summary-main">
        <div class="profile-avatar-large">
            <?=$initial?>
        </div>
        <div class="profile-details-text">
            <h2><?=h($r['nama_lengkap'])?></h2>
            <p>
                No. Registrasi: <span class="reg-badge" style="background:rgba(255,255,255,0.15); color:#fff; border-color:rgba(255,255,255,0.3); font-size:13px;"><?=h($r['nomor_pendaftaran'])?></span>
                &bull; NISN: <strong><?=h($r['nisn'])?></strong>
            </p>
            <div style="margin-top:10px;">
                <?=status_badge($r['status'])?>
            </div>
        </div>
    </div>

    <div class="profile-summary-actions">
        <a href="../cetak-bukti?no=<?=urlencode($r['nomor_pendaftaran'])?>" target="_blank" class="topbar-btn" style="background:rgba(255,255,255,0.15); color:#fff; border-color:rgba(255,255,255,0.3);">
            <i class="fas fa-print"></i>
            <span>Cetak Kartu Tanda Bukti</span>
        </a>
        <a href="edit-pendaftar?id=<?=$r['id']?>" class="topbar-btn gold">
            <i class="fas fa-pen-to-square"></i>
            <span>Edit Lengkap</span>
        </a>
        <a href="hapus-pendaftar?id=<?=$r['id']?>&csrf_token=<?=csrf_token()?>" class="topbar-btn" style="background:#fee2e2; color:#ef4444; border-color:#fca5a5;" onclick="return confirm('Apakah Anda yakin ingin menghapus data calon siswa ini?');">
            <i class="fas fa-trash-can"></i>
            <span>Hapus</span>
        </a>
    </div>
</div>

<!-- QUICK VERIFICATION & STATUS ACTION CARD -->
<div class="admin-card" style="margin-bottom:24px; border:2px solid #0284c7; background:linear-gradient(to right, #f8fafc, #f0f9ff);">
    <div class="admin-card-header" style="background:transparent; border-bottom:1px solid #e2e8f0; padding-bottom:12px;">
        <h3 style="color:#0369a1; display:flex; align-items:center; gap:8px;">
            <i class="fas fa-stamp" style="font-size:18px;"></i>
            Panel Verifikasi Berkas & Penetapan Status Kelulusan
        </h3>
    </div>
    <div class="admin-card-body">
        <form method="post" style="display:flex; flex-direction:column; gap:16px;">
            <?=csrf_field()?>
            <input type="hidden" name="action" value="update_status">
            
            <div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap:16px; align-items:flex-end;">
                <div>
                    <label style="display:block; font-weight:700; color:#0b2a4a; font-size:13.5px; margin-bottom:6px;">
                        Status Verifikasi / Kelulusan Sekolah:
                    </label>
                    <select name="status" style="width:100%; padding:10px 12px; border-radius:8px; border:1.5px solid #cbd5e1; font-weight:700; font-size:14px; background:#fff; color:#0b2a4a; cursor:pointer;">
                        <?php foreach (['Menunggu Verifikasi', 'Diverifikasi', 'Diterima', 'Tidak Diterima'] as $s): ?>
                            <option value="<?=h($s)?>" <?=$r['status'] === $s ? 'selected' : ''?>>
                                <?=h($s)?> <?=$s === 'Diterima' ? '🏆 (Lulus / Diterima)' : ($s === 'Diverifikasi' ? '✅ (Berkas Lengkap)' : '')?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div>
                    <label style="display:block; font-weight:700; color:#0b2a4a; font-size:13.5px; margin-bottom:6px;">
                        Catatan Admin / Keterangan Seleksi:
                    </label>
                    <input type="text" name="catatan" value="<?=h($r['catatan'])?>" placeholder="Contoh: Lulus seleksi berkas & wawancara. Silakan daftar ulang." style="width:100%; padding:9px 12px; border-radius:8px; border:1.5px solid #cbd5e1; font-size:13.5px; background:#fff;">
                </div>

                <div style="display:flex; gap:10px; flex-wrap:wrap;">
                    <button type="submit" class="topbar-btn primary" style="padding:10px 20px; font-weight:700; cursor:pointer;">
                        <i class="fas fa-check-double"></i>
                        <span>Simpan Status</span>
                    </button>
                    <?php if (!empty($wa_link)): ?>
                        <a href="<?=$wa_link?>" target="_blank" class="topbar-btn" style="background:#22c55e; color:#ffffff; border-color:#16a34a; padding:10px 16px; font-weight:700;" title="Kirim notifikasi penerimaan langsung ke WhatsApp calon siswa">
                            <i class="fab fa-whatsapp" style="font-size:16px;"></i>
                            <span>Kirim Info WA</span>
                        </a>
                    <?php endif; ?>
                </div>
            </div>
            <small style="color:#64748b;">
                <i class="fas fa-circle-info" style="color:#0284c7;"></i> Jika status diubah menjadi <strong>Diterima</strong>, calon siswa yang melakukan <strong>Cek Status</strong> di website akan langsung melihat pengumuman kelulusan resmi dan panduan daftar ulang.
            </small>
        </form>
    </div>
</div>

<!-- WHATSAPP NOTIFICATION CENTER (MULTI-TEMPLATE) -->
<div class="admin-card" style="margin-bottom:24px; border:1.5px solid #22c55e; background:#f0fdf4;">
    <div class="admin-card-header" style="background:transparent; border-bottom:1px solid #bbf7d0; padding-bottom:12px;">
        <h3 style="color:#15803d; display:flex; align-items:center; gap:8px;">
            <i class="fab fa-whatsapp" style="font-size:20px; color:#22c55e;"></i>
            Kirim Notifikasi WhatsApp Calon Siswa (Template Cepat Panitia)
        </h3>
        <span style="font-size:12.5px; color:#166534; font-weight:600;">
            No. Tujuan: <strong><?= !empty($wa_phone) ? '+' . $wa_phone : '(Belum ada nomor WA)' ?></strong>
        </span>
    </div>
    <div class="admin-card-body">
        <?php if (empty($wa_phone)): ?>
            <p style="color:#b91c1c; margin:0;"><i class="fas fa-triangle-exclamation"></i> Calon siswa ini belum mencantumkan nomor WhatsApp yang valid.</p>
        <?php else: ?>
            <div style="display:flex; gap:8px; flex-wrap:wrap; margin-bottom:12px;">
                <button type="button" class="topbar-btn" onclick="applyTemplate('status')" style="background:#fff; border-color:#86efac; color:#15803d; font-size:12.5px; padding:6px 12px; cursor:pointer;">
                    <i class="fas fa-bullhorn"></i> Status Seleksi (<?= h($r['status']) ?>)
                </button>
                <button type="button" class="topbar-btn" onclick="applyTemplate('wawancara')" style="background:#fff; border-color:#86efac; color:#15803d; font-size:12.5px; padding:6px 12px; cursor:pointer;">
                    <i class="fas fa-calendar-check"></i> Undangan Tes & Wawancara
                </button>
                <button type="button" class="topbar-btn" onclick="applyTemplate('revisi')" style="background:#fff; border-color:#86efac; color:#15803d; font-size:12.5px; padding:6px 12px; cursor:pointer;">
                    <i class="fas fa-triangle-exclamation"></i> Berkas Belum Lengkap
                </button>
                <button type="button" class="topbar-btn" onclick="applyTemplate('daftar_ulang')" style="background:#fff; border-color:#86efac; color:#15803d; font-size:12.5px; padding:6px 12px; cursor:pointer;">
                    <i class="fas fa-clipboard-check"></i> Panduan Daftar Ulang
                </button>
            </div>

            <textarea id="waTextPreview" rows="4" style="width:100%; padding:10px 12px; border:1.5px solid #86efac; border-radius:8px; font-family:inherit; font-size:13px; line-height:1.5; box-sizing:border-box; background:#fff; margin-bottom:12px;"></textarea>

            <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px;">
                <span style="font-size:12px; color:#166534;"><i class="fas fa-info-circle"></i> Teks di atas dapat diedit bebas sebelum dikirim ke WhatsApp siswa/wali.</span>
                <a id="btnSendWa" href="#" target="_blank" class="topbar-btn" style="background:#22c55e; color:#fff; border:none; padding:9px 18px; font-weight:700;">
                    <i class="fab fa-whatsapp" style="font-size:16px;"></i>
                    <span>Kirim Pesan WhatsApp Sekarang</span>
                </a>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- DETAILS GRID -->
<div class="info-cards-grid">
    <!-- DATA PRIBADI -->
    <div class="admin-card">
        <div class="admin-card-header">
            <h3><i class="fas fa-user"></i> Data Pribadi Calon Siswa</h3>
        </div>
        <div class="admin-card-body">
            <div class="data-pair-grid">
                <?php
                data_row('Nama Lengkap', $r['nama_lengkap']);
                data_row('NISN', $r['nisn']);
                data_row('Tempat Lahir', $r['tempat_lahir']);
                data_row('Tanggal Lahir', $r['tanggal_lahir'] ? date('d/m/Y', strtotime($r['tanggal_lahir'])) : '-');
                data_row('Jenis Kelamin', $r['jenis_kelamin'] === 'L' ? 'Laki-laki' : ($r['jenis_kelamin'] === 'P' ? 'Perempuan' : $r['jenis_kelamin']));
                data_row('Agama', $r['agama']);
                data_row('Email', $r['email']);
                data_row('No. WhatsApp', $r['no_wa']);
                data_row('Asal Sekolah', $r['asal_sekolah']);
                data_row('Alamat Sekolah Asal', $r['alamat_sekolah_asal']);
                ?>
            </div>
            <div style="margin-top:14px;">
                <div class="data-pair-item">
                    <span class="label">Alamat Lengkap Tempat Tinggal</span>
                    <strong class="val"><?=h($r['alamat_lengkap'] ?: '-')?></strong>
                </div>
            </div>
        </div>
    </div>

    <!-- DATA ORANG TUA / WALI -->
    <div class="admin-card">
        <div class="admin-card-header">
            <h3><i class="fas fa-users-rectangle"></i> Data Orang Tua / Wali</h3>
        </div>
        <div class="admin-card-body">
            <div class="data-pair-grid">
                <?php
                data_row('Nama Ayah', $r['nama_ayah']);
                data_row('Pekerjaan Ayah', $r['pekerjaan_ayah']);
                data_row('Nama Ibu', $r['nama_ibu']);
                data_row('Pekerjaan Ibu', $r['pekerjaan_ibu']);
                data_row('No. HP / WhatsApp Ortu', $r['no_hp_ortu']);
                data_row('Penghasilan Orang Tua', $r['penghasilan_ortu']);
                ?>
            </div>
        </div>
    </div>

    <!-- PROGRAM KEAHLIAN & STATUS -->
    <div class="admin-card">
        <div class="admin-card-header">
            <h3><i class="fas fa-graduation-cap"></i> Pilihan Program Keahlian</h3>
        </div>
        <div class="admin-card-body">
            <div class="data-pair-grid">
                <div class="data-pair-item">
                    <span class="label">Pilihan Pertama (Utama)</span>
                    <strong class="val" style="color:#0b2a4a; font-size:15px;"><?=h(jurusan_admin($r['pilihan_1']))?></strong>
                </div>
                <div class="data-pair-item">
                    <span class="label">Pilihan Kedua</span>
                    <strong class="val"><?=h($r['pilihan_2'] ? jurusan_admin($r['pilihan_2']) : 'Tidak memilih')?></strong>
                </div>
                <div class="data-pair-item">
                    <span class="label">Waktu Pendaftaran</span>
                    <strong class="val"><?=h($created_date)?></strong>
                </div>
                <div class="data-pair-item">
                    <span class="label">Terakhir Diperbarui</span>
                    <strong class="val"><?=h($updated_date)?></strong>
                </div>
            </div>
            <div style="margin-top:14px;">
                <div class="data-pair-item">
                    <span class="label">Catatan Admin / Keterangan</span>
                    <strong class="val"><?=nl2br(h($r['catatan'] ?: 'Tidak ada catatan'))?></strong>
                </div>
            </div>
        </div>
    </div>

    <!-- DOKUMEN & BERKAS PERSYARATAN -->
    <div class="admin-card">
        <div class="admin-card-header">
            <h3><i class="fas fa-folder-closed"></i> Dokumen Berkas Terlampir</h3>
        </div>
        <div class="admin-card-body">
            <?php
            $docs = [
                ['key' => 'dokumen_kk', 'title' => 'Kartu Keluarga (KK)', 'icon' => 'fa-file-lines'],
                ['key' => 'dokumen_ijazah', 'title' => 'Ijazah / Surat Keterangan Lulus (SKL)', 'icon' => 'fa-file-certificate'],
                ['key' => 'dokumen_akta', 'title' => 'Akta Kelahiran', 'icon' => 'fa-file-contract'],
            ];

            foreach ($docs as $d):
                $filePath = $r[$d['key']];
                $hasFile = !empty($filePath);
            ?>
            <div class="doc-attachment-card">
                <div class="doc-attachment-info">
                    <i class="fas <?=$d['icon']?>"></i>
                    <div>
                        <h5><?=h($d['title'])?></h5>
                        <span><?=$hasFile ? 'File terlampir' : '<em style="color:#94a3b8;">Belum diunggah</em>'?></span>
                    </div>
                </div>

                <div>
                    <?php if ($hasFile): ?>
                        <a href="../<?=h(ltrim($filePath, '/'))?>" target="_blank" class="topbar-btn primary" style="padding:6px 12px; font-size:12px;">
                            <i class="fas fa-arrow-up-right-from-square"></i>
                            <span>Buka Berkas</span>
                        </a>
                    <?php else: ?>
                        <span class="status-badge badge-default" style="font-size:11px;">Tidak Ada</span>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<script>
const waPhone = <?= json_encode($wa_phone) ?>;
const studentName = <?= json_encode($r['nama_lengkap']) ?>;
const regNo = <?= json_encode($r['nomor_pendaftaran']) ?>;
const statusSiswa = <?= json_encode($r['status']) ?>;
const jurusanText = <?= json_encode($jurusan_text) ?>;

const templates = {
    status: `Halo ${studentName}, Panitia PPDB SMK Bhina Karya Karanganyar menginformasikan bahwa status pendaftaran Anda (No. Registrasi: ${regNo}) saat ini adalah: *${statusSiswa}*. Silakan cek status lengkap atau cetak bukti di website sekolah. Terima kasih!`,
    wawancara: `Halo ${studentName} (No. Registrasi: ${regNo}), Panitia PPDB SMK Bhina Karya Karanganyar mengundang Anda untuk hadir mengikuti *Tes Minat Bakat & Wawancara* pada:\nHari/Tgl: [Tentukan Hari/Tgl]\nWaktu: 08.00 WIB - Selesai\nTempat: Kampus SMK Bhina Karya Karanganyar (Jl. Kapten Mulyadi, Cangakan)\nPakaian: Seragam SMP/MTs asal & bersepatu.\nMohon membawa Kartu Bukti Pendaftaran fisik. Terima kasih!`,
    revisi: `Halo ${studentName}, setelah diverifikasi oleh Panitia PPDB SMK Bhina Karya Karanganyar, berkas pendaftaran Anda (No. Registrasi: ${regNo}) *masih ada yang kurang lengkap / buram*.\n\nSilakan segera login ke *Portal Siswa PPDB* pada website sekolah untuk mengunggah ulang berkas perbaikan agar proses verifikasi dapat diselesaikan. Terima kasih!`,
    daftar_ulang: `Selamat siang Bapak/Ibu wali dari ${studentName} (No. Registrasi: ${regNo}). Kami menginformasikan jadwal *Daftar Ulang & Pengukuran Seragam* calon siswa baru SMK Bhina Karya Karanganyar jurusan *${jurusanText}*.\nSilakan hadir ke Sekretariat SPMB sekolah dengan membawa Kartu Tanda Bukti Pendaftaran dan berkas fisik (FC KK, Akta, Ijazah/SKL). Terima kasih!`
};

function applyTemplate(key) {
    const area = document.getElementById('waTextPreview');
    if (!area) return;
    area.value = templates[key] || '';
    updateWaLink();
}

function updateWaLink() {
    const area = document.getElementById('waTextPreview');
    const btn = document.getElementById('btnSendWa');
    if (!area || !btn) return;
    btn.href = 'https://api.whatsapp.com/send?phone=' + waPhone + '&text=' + encodeURIComponent(area.value);
}

document.addEventListener('DOMContentLoaded', function() {
    const area = document.getElementById('waTextPreview');
    if (area) {
        applyTemplate('status');
        area.addEventListener('input', updateWaLink);
    }
});
</script>

<?php
render_admin_layout_end();
?>
