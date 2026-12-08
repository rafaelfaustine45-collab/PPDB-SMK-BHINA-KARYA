<?php
require_once __DIR__ . '/admin_header.php';

$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare('SELECT * FROM pendaftar WHERE id = ?');
$stmt->execute([$id]);
$r = $stmt->fetch();

if (!$r) {
    http_response_code(404);
    render_admin_layout_start('pendaftar', 'Data Tidak Ditemukan', ['Data Pendaftar' => 'data-pendaftar', 'Error' => '']);
    echo '<div class="admin-card" style="padding:40px; text-align:center;"><h3>Data Pendaftar Tidak Ditemukan</h3><p style="margin:10px 0 20px;">Data yang Anda ingin edit tidak ada dalam database.</p><a href="data-pendaftar" class="topbar-btn primary">Kembali ke Data Pendaftar</a></div>';
    render_admin_layout_end();
    exit;
}

$error = '';
$success = '';

function upload_admin($field, $nisn, $old) {
    if (!isset($_FILES[$field]) || $_FILES[$field]['error'] === UPLOAD_ERR_NO_FILE) {
        return $old;
    }

    $val = validate_uploaded_document($_FILES[$field], 2 * 1024 * 1024);
    $ext = $val['ext'];

    $cleanNisn = preg_replace('/\D/', '', $nisn);
    $name = $field . '_' . $cleanNisn . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
    $uploadDir = realpath(dirname(__DIR__) . '/uploads');
    if (!$uploadDir) {
        $uploadDir = dirname(__DIR__) . '/uploads';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }
    }
    $targetPath = $uploadDir . '/' . $name;

    if (!move_uploaded_file($_FILES[$field]['tmp_name'], $targetPath)) {
        throw new Exception('Dokumen ' . $field . ' tidak dapat disimpan.');
    }

    // Hapus berkas lama secara aman (hanya jika berada di dalam folder uploads)
    if (!empty($old)) {
        $oldReal = realpath(dirname(__DIR__) . '/' . $old);
        $realUploadDir = realpath(dirname(__DIR__) . '/uploads');
        if ($oldReal && $realUploadDir && strpos($oldReal, $realUploadDir) === 0 && is_file($oldReal)) {
            @unlink($oldReal);
        }
    }
    return 'uploads/' . $name;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        csrf_validate();
        $fields = [
            'nisn', 'nama_lengkap', 'tempat_lahir', 'tanggal_lahir', 'jenis_kelamin', 'agama',
            'email', 'no_wa', 'asal_sekolah', 'alamat_sekolah_asal', 'alamat_lengkap',
            'nama_ayah', 'pekerjaan_ayah', 'nama_ibu', 'pekerjaan_ibu', 'no_hp_ortu',
            'penghasilan_ortu', 'pilihan_1', 'pilihan_2', 'status', 'catatan'
        ];
        $d = [];
        foreach ($fields as $f) {
            $d[$f] = trim((string)($_POST[$f] ?? ''));
        }

        if (!preg_match('/^\d{10}$/', $d['nisn'])) {
            throw new Exception('NISN harus terdiri dari 10 digit angka.');
        }
        if (!filter_var($d['email'], FILTER_VALIDATE_EMAIL)) {
            throw new Exception('Format email tidak valid.');
        }
        if ($d['nama_lengkap'] === '' || $d['tanggal_lahir'] === '' || $d['jenis_kelamin'] === '' || $d['agama'] === '' || $d['asal_sekolah'] === '' || $d['alamat_lengkap'] === '' || $d['pilihan_1'] === '') {
            throw new Exception('Mohon lengkapi seluruh kolom data yang wajib diisi.');
        }

        $cek = $pdo->prepare('SELECT id FROM pendaftar WHERE (nisn = ? OR email = ?) AND id <> ?');
        $cek->execute([$d['nisn'], $d['email'], $id]);
        if ($cek->fetch()) {
            throw new Exception('NISN atau email sudah terdaftar pada calon siswa lain.');
        }

        $d['dokumen_kk'] = upload_admin('kk', $d['nisn'], $r['dokumen_kk']);
        $d['dokumen_ijazah'] = upload_admin('ijazah', $d['nisn'], $r['dokumen_ijazah']);
        $d['dokumen_akta'] = upload_admin('akta', $d['nisn'], $r['dokumen_akta']);

        $sql = 'UPDATE pendaftar SET 
            nisn = ?, nama_lengkap = ?, tempat_lahir = ?, tanggal_lahir = ?, jenis_kelamin = ?, agama = ?,
            email = ?, no_wa = ?, asal_sekolah = ?, alamat_sekolah_asal = ?, alamat_lengkap = ?,
            nama_ayah = ?, pekerjaan_ayah = ?, nama_ibu = ?, pekerjaan_ibu = ?, no_hp_ortu = ?, penghasilan_ortu = ?,
            pilihan_1 = ?, pilihan_2 = ?, dokumen_kk = ?, dokumen_ijazah = ?, dokumen_akta = ?,
            status = ?, catatan = ?, updated_at = NOW()
            WHERE id = ?';

        $pdo->prepare($sql)->execute([
            $d['nisn'], $d['nama_lengkap'], $d['tempat_lahir'], $d['tanggal_lahir'], $d['jenis_kelamin'], $d['agama'],
            $d['email'], $d['no_wa'], $d['asal_sekolah'], $d['alamat_sekolah_asal'], $d['alamat_lengkap'],
            $d['nama_ayah'], $d['pekerjaan_ayah'], $d['nama_ibu'], $d['pekerjaan_ibu'], $d['no_hp_ortu'], $d['penghasilan_ortu'],
            $d['pilihan_1'], $d['pilihan_2'] ?: null, $d['dokumen_kk'], $d['dokumen_ijazah'], $d['dokumen_akta'],
            $d['status'], $d['catatan'], $id
        ]);

        $success = 'Data pendaftar berhasil diperbarui!';
        // Refresh local record
        $stmt->execute([$id]);
        $r = $stmt->fetch();
    } catch (Throwable $e) {
        $error = $e->getMessage();
    }
}

$topbar_action = '<a href="detail-pendaftar?id='.$id.'" class="topbar-btn"><i class="fas fa-eye"></i> <span>Lihat Detail</span></a>';

render_admin_layout_start('pendaftar', 'Edit Pendaftar - ' . $r['nama_lengkap'], ['Data Pendaftar' => 'data-pendaftar', 'Edit' => ''], $topbar_action);
?>

<div class="page-header-row">
    <div>
        <h1>Edit Data Pendaftar</h1>
        <p>
            Nomor Registrasi: <span class="reg-badge"><?=h($r['nomor_pendaftaran'])?></span> &bull; 
            Calon Siswa: <strong><?=h($r['nama_lengkap'])?></strong>
        </p>
    </div>
    <div style="display:flex; gap:10px;">
        <a href="detail-pendaftar?id=<?=$id?>" class="topbar-btn">
            <i class="fas fa-eye"></i>
            <span>Detail</span>
        </a>
        <a href="data-pendaftar" class="topbar-btn">
            <i class="fas fa-arrow-left"></i>
            <span>Kembali ke Daftar</span>
        </a>
    </div>
</div>

<?php if ($success): ?>
<div class="admin-alert ok">
    <i class="fas fa-circle-check" style="font-size:18px;"></i>
    <div><?=h($success)?></div>
</div>
<?php endif; ?>

<?php if ($error): ?>
<div class="admin-alert err">
    <i class="fas fa-circle-exclamation" style="font-size:18px;"></i>
    <div><?=h($error)?></div>
</div>
<?php endif; ?>

<form method="post" enctype="multipart/form-data">
    <?=csrf_field()?>
    <!-- CARD: STATUS & JURUSAN -->
    <div class="admin-card">
        <div class="admin-card-header">
            <h3><i class="fas fa-sliders"></i> Status Seleksi & Program Keahlian</h3>
        </div>
        <div class="admin-card-body">
            <div class="form-grid-two">
                <div class="form-group">
                    <label>Status Verifikasi / Hasil Seleksi *</label>
                    <select name="status" required>
                        <?php foreach (['Menunggu Verifikasi', 'Diverifikasi', 'Diterima', 'Tidak Diterima'] as $s): ?>
                            <option value="<?=h($s)?>" <?=$r['status'] === $s ? 'selected' : ''?>><?=h($s)?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label>Pilihan 1 (Utama) *</label>
                    <select name="pilihan_1" required>
                        <?php foreach (['TP' => 'Teknik Pemesinan', 'TKR' => 'Teknik Kendaraan Ringan', 'PPLG' => 'PPLG (Pengembangan Perangkat Lunak & Gim)'] as $k => $v): ?>
                            <option value="<?=$k?>" <?=$r['pilihan_1'] === $k ? 'selected' : ''?>><?=h($v)?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label>Pilihan 2 (Alternatif)</label>
                    <select name="pilihan_2">
                        <option value="">-- Tidak Memilih Pilihan 2 --</option>
                        <?php foreach (['TP' => 'Teknik Pemesinan', 'TKR' => 'Teknik Kendaraan Ringan', 'PPLG' => 'PPLG (Pengembangan Perangkat Lunak & Gim)'] as $k => $v): ?>
                            <option value="<?=$k?>" <?=$r['pilihan_2'] === $k ? 'selected' : ''?>><?=h($v)?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label>Catatan Admin / Evaluasi Seleksi</label>
                    <input type="text" name="catatan" value="<?=h($r['catatan'])?>" placeholder="Contoh: Berkas lengkap, lulus tes wawancara">
                </div>
            </div>
        </div>
    </div>

    <!-- CARD: DATA PRIBADI SISWA -->
    <div class="admin-card">
        <div class="admin-card-header">
            <h3><i class="fas fa-user-pen"></i> Data Pribadi Siswa</h3>
        </div>
        <div class="admin-card-body">
            <div class="form-grid-two">
                <div class="form-group">
                    <label>NISN (10 Digit Angka) *</label>
                    <input type="text" name="nisn" value="<?=h($r['nisn'])?>" maxlength="10" required>
                </div>

                <div class="form-group">
                    <label>Nama Lengkap Siswa *</label>
                    <input type="text" name="nama_lengkap" value="<?=h($r['nama_lengkap'])?>" required>
                </div>

                <div class="form-group">
                    <label>Tempat Lahir</label>
                    <input type="text" name="tempat_lahir" value="<?=h($r['tempat_lahir'])?>">
                </div>

                <div class="form-group">
                    <label>Tanggal Lahir *</label>
                    <input type="date" name="tanggal_lahir" value="<?=h($r['tanggal_lahir'])?>" required>
                </div>

                <div class="form-group">
                    <label>Jenis Kelamin *</label>
                    <select name="jenis_kelamin" required>
                        <option value="L" <?=$r['jenis_kelamin'] === 'L' ? 'selected' : ''?>>Laki-laki</option>
                        <option value="P" <?=$r['jenis_kelamin'] === 'P' ? 'selected' : ''?>>Perempuan</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>Agama *</label>
                    <select name="agama" required>
                        <?php foreach (['Islam', 'Kristen', 'Katolik', 'Hindu', 'Buddha', 'Konghucu'] as $ag): ?>
                            <option value="<?=$ag?>" <?=$r['agama'] === $ag ? 'selected' : ''?>><?=$ag?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label>Email Siswa / Akun *</label>
                    <input type="email" name="email" value="<?=h($r['email'])?>" required>
                </div>

                <div class="form-group">
                    <label>No. WhatsApp Siswa</label>
                    <input type="text" name="no_wa" value="<?=h($r['no_wa'])?>">
                </div>

                <div class="form-group">
                    <label>Asal Sekolah (SMP/MTs) *</label>
                    <input type="text" name="asal_sekolah" value="<?=h($r['asal_sekolah'])?>" required>
                </div>

                <div class="form-group">
                    <label>Alamat Sekolah Asal</label>
                    <input type="text" name="alamat_sekolah_asal" value="<?=h($r['alamat_sekolah_asal'])?>">
                </div>

                <div class="form-group full">
                    <label>Alamat Lengkap Tempat Tinggal *</label>
                    <textarea name="alamat_lengkap" required><?=h($r['alamat_lengkap'])?></textarea>
                </div>
            </div>
        </div>
    </div>

    <!-- CARD: DATA ORANG TUA -->
    <div class="admin-card">
        <div class="admin-card-header">
            <h3><i class="fas fa-users"></i> Data Orang Tua / Wali</h3>
        </div>
        <div class="admin-card-body">
            <div class="form-grid-two">
                <div class="form-group">
                    <label>Nama Ayah</label>
                    <input type="text" name="nama_ayah" value="<?=h($r['nama_ayah'])?>">
                </div>

                <div class="form-group">
                    <label>Pekerjaan Ayah</label>
                    <input type="text" name="pekerjaan_ayah" value="<?=h($r['pekerjaan_ayah'])?>">
                </div>

                <div class="form-group">
                    <label>Nama Ibu</label>
                    <input type="text" name="nama_ibu" value="<?=h($r['nama_ibu'])?>">
                </div>

                <div class="form-group">
                    <label>Pekerjaan Ibu</label>
                    <input type="text" name="pekerjaan_ibu" value="<?=h($r['pekerjaan_ibu'])?>">
                </div>

                <div class="form-group">
                    <label>No. HP / WhatsApp Orang Tua</label>
                    <input type="text" name="no_hp_ortu" value="<?=h($r['no_hp_ortu'])?>">
                </div>

                <div class="form-group">
                    <label>Penghasilan Orang Tua</label>
                    <select name="penghasilan_ortu">
                        <option value="">-- Pilih Penghasilan --</option>
                        <?php foreach (['< Rp 1.000.000', 'Rp 1.000.000 - Rp 3.000.000', 'Rp 3.000.000 - Rp 5.000.000', '> Rp 5.000.000'] as $p): ?>
                            <option value="<?=$p?>" <?=$r['penghasilan_ortu'] === $p ? 'selected' : ''?>><?=$p?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
        </div>
    </div>

    <!-- CARD: DOKUMEN & BERKAS -->
    <div class="admin-card">
        <div class="admin-card-header">
            <h3><i class="fas fa-cloud-arrow-up"></i> Perbarui Berkas & Dokumen (Opsional)</h3>
        </div>
        <div class="admin-card-body">
            <div class="form-grid-two">
                <div class="form-group">
                    <label>Kartu Keluarga (KK)</label>
                    <input type="file" name="kk" accept=".jpg,.jpeg,.png,.pdf">
                    <div class="file-hint-status">
                        <i class="fas fa-circle-info"></i>
                        <span>Saat ini: <strong><?=$r['dokumen_kk'] ? basename($r['dokumen_kk']) : 'Belum ada'?></strong></span>
                    </div>
                </div>

                <div class="form-group">
                    <label>Ijazah / SKL</label>
                    <input type="file" name="ijazah" accept=".jpg,.jpeg,.png,.pdf">
                    <div class="file-hint-status">
                        <i class="fas fa-circle-info"></i>
                        <span>Saat ini: <strong><?=$r['dokumen_ijazah'] ? basename($r['dokumen_ijazah']) : 'Belum ada'?></strong></span>
                    </div>
                </div>

                <div class="form-group">
                    <label>Akta Kelahiran</label>
                    <input type="file" name="akta" accept=".jpg,.jpeg,.png,.pdf">
                    <div class="file-hint-status">
                        <i class="fas fa-circle-info"></i>
                        <span>Saat ini: <strong><?=$r['dokumen_akta'] ? basename($r['dokumen_akta']) : 'Belum ada'?></strong></span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- SUBMIT ACTIONS -->
    <div style="display:flex; gap:12px; margin-top:20px; margin-bottom:40px;">
        <button type="submit" class="topbar-btn primary" style="padding:12px 24px; font-size:14px; font-weight:700;">
            <i class="fas fa-floppy-disk"></i>
            <span>Simpan Perubahan</span>
        </button>
        <a href="detail-pendaftar?id=<?=$id?>" class="topbar-btn" style="padding:12px 20px;">
            <span>Batal</span>
        </a>
    </div>
</form>

<?php
render_admin_layout_end();
?>
