<?php
require_once dirname(__DIR__) . '/config/database.php';
init_secure_session();

if (empty($_SESSION['siswa_id'])) {
    header('Location: login-siswa');
    exit;
}

$id = (int)$_SESSION['siswa_id'];
$msg_success = '';
$msg_error = '';

// Re-usable file upload helper dengan validasi MIME-Type ketat
function uploadDoc($field, $nisn) {
    if (!isset($_FILES[$field]) || $_FILES[$field]['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }

    $val = validate_uploaded_document($_FILES[$field], 2 * 1024 * 1024);
    $ext = $val['ext'];

    $uploadDir = realpath(dirname(__DIR__) . '/uploads');
    if (!$uploadDir) {
        $uploadDir = dirname(__DIR__) . '/uploads';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }
    }

    $cleanNisn = preg_replace('/[^0-9]/', '', $nisn);
    $filename = $field . '_' . $cleanNisn . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
    $destination = $uploadDir . '/' . $filename;

    if (!move_uploaded_file($_FILES[$field]['tmp_name'], $destination)) {
        throw new Exception("Gagal menyimpan dokumen $field.");
    }
    return 'uploads/' . $filename;
}

// Handle Form Submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_validate();
    $action = clean_str($_POST['action'] ?? '');

    // Action 1: Update Biodata
    if ($action === 'update_biodata') {
        try {
            $nama = trim($_POST['nama_lengkap'] ?? '');
            $tempat = trim($_POST['tempat_lahir'] ?? '');
            $tanggal = trim($_POST['tanggal_lahir'] ?? '');
            $jk = trim($_POST['jenis_kelamin'] ?? '');
            $agama = trim($_POST['agama'] ?? '');
            $no_wa = trim($_POST['no_wa'] ?? '');
            $email = trim($_POST['email'] ?? '');
            $alamat = trim($_POST['alamat_lengkap'] ?? '');
            $asal = trim($_POST['asal_sekolah'] ?? '');
            $alamat_asal = trim($_POST['alamat_sekolah_asal'] ?? '');

            $nama_ayah = trim($_POST['nama_ayah'] ?? '');
            $pekerjaan_ayah = trim($_POST['pekerjaan_ayah'] ?? '');
            $nama_ibu = trim($_POST['nama_ibu'] ?? '');
            $pekerjaan_ibu = trim($_POST['pekerjaan_ibu'] ?? '');
            $no_hp_ortu = trim($_POST['no_hp_ortu'] ?? '');
            $penghasilan_ortu = trim($_POST['penghasilan_ortu'] ?? '');

            if ($nama === '' || $tanggal === '' || $no_wa === '' || $alamat === '') {
                throw new Exception("Nama lengkap, tanggal lahir, nomor WhatsApp, dan alamat lengkap wajib diisi.");
            }

            $sql = "UPDATE pendaftar SET 
                nama_lengkap = ?, tempat_lahir = ?, tanggal_lahir = ?, jenis_kelamin = ?, agama = ?,
                no_wa = ?, email = ?, alamat_lengkap = ?, asal_sekolah = ?, alamat_sekolah_asal = ?,
                nama_ayah = ?, pekerjaan_ayah = ?, nama_ibu = ?, pekerjaan_ibu = ?, no_hp_ortu = ?, penghasilan_ortu = ?,
                updated_at = NOW()
                WHERE id = ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                $nama, $tempat, $tanggal, $jk, $agama,
                $no_wa, $email, $alamat, $asal, $alamat_asal,
                $nama_ayah, $pekerjaan_ayah, $nama_ibu, $pekerjaan_ibu, $no_hp_ortu, $penghasilan_ortu,
                $id
            ]);

            $_SESSION['siswa_nama'] = $nama;
            $msg_success = 'Biodata Anda berhasil diperbarui!';
        } catch (Throwable $e) {
            $msg_error = $e->getMessage();
        }
    }

    // Action 2: Re-upload Dokumen
    if ($action === 'upload_dokumen') {
        try {
            // Get student NISN first
            $checkNisn = $pdo->prepare("SELECT nisn, dokumen_kk, dokumen_ijazah, dokumen_akta FROM pendaftar WHERE id = ?");
            $checkNisn->execute([$id]);
            $currDoc = $checkNisn->fetch();

            $updatedDocs = 0;
            $kk = uploadDoc('kk', $currDoc['nisn']);
            $ijazah = uploadDoc('ijazah', $currDoc['nisn']);
            $akta = uploadDoc('akta', $currDoc['nisn']);

            if ($kk) {
                $pdo->prepare("UPDATE pendaftar SET dokumen_kk = ?, updated_at = NOW() WHERE id = ?")->execute([$kk, $id]);
                $updatedDocs++;
            }
            if ($ijazah) {
                $pdo->prepare("UPDATE pendaftar SET dokumen_ijazah = ?, updated_at = NOW() WHERE id = ?")->execute([$ijazah, $id]);
                $updatedDocs++;
            }
            if ($akta) {
                $pdo->prepare("UPDATE pendaftar SET dokumen_akta = ?, updated_at = NOW() WHERE id = ?")->execute([$akta, $id]);
                $updatedDocs++;
            }

            if ($updatedDocs > 0) {
                $msg_success = "Berhasil mengunggah $updatedDocs berkas dokumen baru. Panitia akan memvalidasi dokumen Anda.";
            } else {
                $msg_error = "Silakan pilih setidaknya satu berkas dokumen untuk diunggah.";
            }
        } catch (Throwable $e) {
            $msg_error = $e->getMessage();
        }
    }

    // Action 3: Ganti Password
    if ($action === 'change_password') {
        try {
            $old_pass = $_POST['old_password'] ?? '';
            $new_pass = $_POST['new_password'] ?? '';
            $confirm_pass = $_POST['confirm_password'] ?? '';

            if (strlen($new_pass) < 8) {
                throw new Exception("Password baru minimal 8 karakter.");
            }
            if ($new_pass !== $confirm_pass) {
                throw new Exception("Konfirmasi password baru tidak cocok.");
            }

            $stmtCheck = $pdo->prepare("SELECT password_hash FROM pendaftar WHERE id = ?");
            $stmtCheck->execute([$id]);
            $resCheck = $stmtCheck->fetch();

            if (!password_verify($old_pass, $resCheck['password_hash'])) {
                throw new Exception("Password lama Anda salah.");
            }

            $newHash = password_hash($new_pass, PASSWORD_DEFAULT);
            $pdo->prepare("UPDATE pendaftar SET password_hash = ?, updated_at = NOW() WHERE id = ?")->execute([$newHash, $id]);
            $msg_success = "Password akun Anda berhasil diganti!";
        } catch (Throwable $e) {
            $msg_error = $e->getMessage();
        }
    }
}

// Fetch student data
$stmt = $pdo->prepare("SELECT * FROM pendaftar WHERE id = ? LIMIT 1");
$stmt->execute([$id]);
$s = $stmt->fetch();

if (!$s) {
    session_destroy();
    header('Location: login-siswa');
    exit;
}

function jurusan_nama($v) {
    return [
        'TP' => 'Teknik Pemesinan (TP)',
        'TKR' => 'Teknik Kendaraan Ringan (TKR)',
        'PPLG' => 'PPLG (Pengembangan Perangkat Lunak & Gim)'
    ][$v] ?? $v;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Siswa - <?= htmlspecialchars($s['nama_lengkap']) ?> - PPDB BKKA</title>
    <link rel="preconnect" href="https://cdnjs.cloudflare.com" crossorigin>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        body {
            background: #f1f5f9;
            color: #1e293b;
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
            margin: 0;
            padding: 0;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }
        /* Top Navigation */
        .dash-nav {
            background: #0b2a4a;
            color: #ffffff;
            padding: 14px 28px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            box-shadow: 0 4px 15px rgba(11, 42, 74, 0.2);
            position: sticky;
            top: 0;
            z-index: 100;
        }
        .dash-brand {
            display: flex;
            align-items: center;
            gap: 12px;
            text-decoration: none;
            color: #ffffff;
            font-weight: 700;
            font-size: 17px;
        }
        .dash-brand img {
            height: 36px;
        }
        .dash-user-actions {
            display: flex;
            align-items: center;
            gap: 14px;
        }
        .dash-user-name {
            font-size: 13.5px;
            color: #cbd5e1;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .dash-user-name strong {
            color: #ffffff;
        }
        .btn-nav-logout {
            background: rgba(239, 68, 68, 0.15);
            color: #f87171;
            border: 1px solid rgba(239, 68, 68, 0.3);
            padding: 6px 14px;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 600;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            transition: all 0.2s;
        }
        .btn-nav-logout:hover {
            background: #ef4444;
            color: #ffffff;
        }

        /* Container */
        .dash-container {
            max-width: 1100px;
            width: 92%;
            margin: 28px auto 40px;
            flex: 1;
        }

        /* Alerts */
        .alert-dash {
            padding: 14px 18px;
            border-radius: 12px;
            margin-bottom: 22px;
            display: flex;
            align-items: center;
            gap: 12px;
            font-size: 14px;
            font-weight: 500;
            box-shadow: 0 2px 8px rgba(0,0,0,0.04);
        }
        .alert-dash.success {
            background: #ecfdf5;
            border-left: 4px solid #10b981;
            color: #065f46;
        }
        .alert-dash.danger {
            background: #fef2f2;
            border-left: 4px solid #ef4444;
            color: #991b1b;
        }

        /* Hero Card */
        .dash-hero-card {
            background: #ffffff;
            border-radius: 18px;
            padding: 26px 30px;
            box-shadow: 0 10px 30px -8px rgba(11, 42, 74, 0.08), 0 0 0 1px rgba(226, 232, 240, 0.8);
            margin-bottom: 26px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 20px;
        }
        .dash-hero-left {
            display: flex;
            align-items: center;
            gap: 20px;
        }
        .dash-avatar {
            width: 64px;
            height: 64px;
            border-radius: 18px;
            background: linear-gradient(135deg, #0b2a4a 0%, #1e3a5f 100%);
            color: #facc15;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 26px;
            font-weight: 800;
            box-shadow: 0 4px 12px rgba(11, 42, 74, 0.2);
        }
        .dash-hero-title h2 {
            margin: 0 0 6px;
            font-size: 22px;
            color: #0b2a4a;
            font-weight: 800;
        }
        .dash-meta-pills {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }
        .dash-pill {
            background: #f1f5f9;
            color: #475569;
            font-size: 12.5px;
            font-weight: 600;
            padding: 4px 10px;
            border-radius: 6px;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        .dash-hero-actions {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }
        .btn-act {
            padding: 10px 18px;
            border-radius: 10px;
            font-size: 13.5px;
            font-weight: 700;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.2s;
            cursor: pointer;
            border: none;
        }
        .btn-act.print {
            background: #0284c7;
            color: #ffffff;
            box-shadow: 0 4px 12px rgba(2, 132, 199, 0.25);
        }
        .btn-act.print:hover {
            background: #0369a1;
            transform: translateY(-1px);
        }
        .btn-act.wa {
            background: #10b981;
            color: #ffffff;
            box-shadow: 0 4px 12px rgba(16, 185, 129, 0.25);
        }
        .btn-act.wa:hover {
            background: #059669;
            transform: translateY(-1px);
        }

        /* Status Callout Banner */
        .status-banner {
            border-radius: 16px;
            padding: 22px 26px;
            margin-bottom: 26px;
            display: flex;
            align-items: flex-start;
            gap: 18px;
            position: relative;
            overflow: hidden;
        }
        .status-banner.diterima {
            background: linear-gradient(135deg, #065f46 0%, #047857 100%);
            color: #ffffff;
        }
        .status-banner.diverifikasi {
            background: linear-gradient(135deg, #0369a1 0%, #0284c7 100%);
            color: #ffffff;
        }
        .status-banner.menunggu {
            background: linear-gradient(135deg, #b45309 0%, #d97706 100%);
            color: #ffffff;
        }
        .status-banner.tidak-diterima {
            background: linear-gradient(135deg, #991b1b 0%, #b91c1c 100%);
            color: #ffffff;
        }
        .status-banner-icon {
            font-size: 36px;
            line-height: 1;
        }
        .status-banner-content h3 {
            margin: 0 0 6px;
            font-size: 18px;
            font-weight: 700;
        }
        .status-banner-content p {
            margin: 0;
            font-size: 14px;
            line-height: 1.5;
            opacity: 0.95;
        }

        /* Nav Tabs */
        .dash-tabs {
            display: flex;
            gap: 8px;
            margin-bottom: 20px;
            border-bottom: 2px solid #e2e8f0;
            padding-bottom: 2px;
            overflow-x: auto;
        }
        .tab-btn {
            background: none;
            border: none;
            padding: 12px 20px;
            font-size: 14px;
            font-weight: 700;
            color: #64748b;
            cursor: pointer;
            border-radius: 10px 10px 0 0;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.2s;
            white-space: nowrap;
        }
        .tab-btn:hover {
            color: #0b2a4a;
            background: #e2e8f0;
        }
        .tab-btn.active {
            color: #0284c7;
            background: #ffffff;
            border-bottom: 3px solid #0284c7;
        }

        /* Tab Content */
        .tab-content {
            display: none;
            background: #ffffff;
            border-radius: 18px;
            padding: 28px;
            box-shadow: 0 8px 24px -6px rgba(11, 42, 74, 0.06), 0 0 0 1px rgba(226, 232, 240, 0.8);
            animation: tabFade 0.3s ease;
        }
        .tab-content.active {
            display: block;
        }
        @keyframes tabFade {
            from { opacity: 0; transform: translateY(6px); }
            to { opacity: 1; transform: translateY(0); }
        }

        /* Information Grid */
        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
            gap: 18px;
            margin-bottom: 24px;
        }
        .info-card {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 16px;
        }
        .info-card h4 {
            margin: 0 0 12px;
            font-size: 13.5px;
            color: #0b2a4a;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .info-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 8px;
            font-size: 13px;
        }
        .info-row:last-child {
            margin-bottom: 0;
        }
        .info-row .label {
            color: #64748b;
        }
        .info-row .val {
            font-weight: 600;
            color: #1e293b;
            text-align: right;
            max-width: 60%;
        }

        /* Document Previews */
        .doc-list {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
            gap: 16px;
            margin-top: 14px;
        }
        .doc-item {
            border: 1.5px solid #e2e8f0;
            border-radius: 12px;
            padding: 16px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            background: #f8fafc;
        }
        .doc-left {
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .doc-icon {
            width: 44px;
            height: 44px;
            border-radius: 10px;
            background: rgba(2, 132, 199, 0.1);
            color: #0284c7;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
        }
        .doc-info strong {
            display: block;
            font-size: 13.5px;
            color: #0b2a4a;
        }
        .doc-info span {
            font-size: 12px;
            color: #64748b;
        }

        /* Forms */
        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 18px;
            margin-bottom: 20px;
        }
        .form-group label {
            display: block;
            font-size: 13px;
            font-weight: 600;
            color: #334155;
            margin-bottom: 6px;
        }
        .form-group input, .form-group select, .form-group textarea {
            width: 100%;
            padding: 11px 14px;
            border: 1.5px solid #cbd5e1;
            border-radius: 9px;
            font-size: 14px;
            box-sizing: border-box;
            outline: none;
            transition: all 0.2s;
        }
        .form-group input:focus, .form-group select:focus, .form-group textarea:focus {
            border-color: #0284c7;
            box-shadow: 0 0 0 3px rgba(2, 132, 199, 0.15);
        }
        .btn-save {
            background: #0b2a4a;
            color: #ffffff;
            padding: 12px 26px;
            border-radius: 10px;
            font-weight: 700;
            font-size: 14px;
            border: none;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.2s;
        }
        .btn-save:hover {
            background: #154570;
            transform: translateY(-1px);
        }
        .dash-footer {
            text-align: center;
            padding: 24px;
            color: #64748b;
            font-size: 13px;
            margin-top: auto;
        }
    </style>
</head>
<body>

    <!-- TOPBAR -->
    <header class="dash-nav">
        <a href="./" class="dash-brand">
            <img src="https://smk.bhinakaryakaranganyar.sch.id/wp-content/uploads/2023/04/LogoDesktopDark-1.png" alt="Logo BKKA">
            <span>Portal Siswa PPDB</span>
        </a>
        <div class="dash-user-actions">
            <div class="dash-user-name">
                <i class="fas fa-circle-user" style="font-size:16px; color:#facc15;"></i>
                <span>Halo, <strong><?= htmlspecialchars(explode(' ', $s['nama_lengkap'])[0]) ?></strong></span>
            </div>
            <a href="logout-siswa" class="btn-nav-logout" onclick="return confirm('Apakah Anda yakin ingin keluar?');">
                <i class="fas fa-right-from-bracket"></i>
                <span>Keluar</span>
            </a>
        </div>
    </header>

    <div class="dash-container">

        <!-- Flash messages -->
        <?php if (!empty($msg_success)): ?>
            <div class="alert-dash success">
                <i class="fas fa-circle-check" style="font-size:18px;"></i>
                <div><?= htmlspecialchars($msg_success) ?></div>
            </div>
        <?php endif; ?>
        <?php if (!empty($msg_error)): ?>
            <div class="alert-dash danger">
                <i class="fas fa-triangle-exclamation" style="font-size:18px;"></i>
                <div><?= htmlspecialchars($msg_error) ?></div>
            </div>
        <?php endif; ?>

        <!-- HERO CARD -->
        <div class="dash-hero-card">
            <div class="dash-hero-left">
                <div class="dash-avatar">
                    <?= strtoupper(substr($s['nama_lengkap'], 0, 1)) ?>
                </div>
                <div class="dash-hero-title">
                    <h2><?= htmlspecialchars($s['nama_lengkap']) ?></h2>
                    <div class="dash-meta-pills">
                        <span class="dash-pill"><i class="fas fa-hashtag"></i> Reg: <?= htmlspecialchars($s['nomor_pendaftaran']) ?></span>
                        <span class="dash-pill"><i class="fas fa-id-card"></i> NISN: <?= htmlspecialchars($s['nisn']) ?></span>
                        <span class="dash-pill"><i class="fas fa-graduation-cap"></i> Jurusan: <?= htmlspecialchars($s['pilihan_1']) ?></span>
                    </div>
                </div>
            </div>

            <div class="dash-hero-actions">
                <a href="cetak-bukti?id=<?= $s['id'] ?>&print=1" target="_blank" class="btn-act print">
                    <i class="fas fa-print"></i>
                    <span>Cetak Kartu Bukti</span>
                </a>
                <a href="https://wa.me/6281280759980?text=Halo%20Panitia%20PPDB%20SMK%20Bhina%20Karya,%20saya%20<?= urlencode($s['nama_lengkap']) ?>%20(No.%20Reg:%20<?= urlencode($s['nomor_pendaftaran']) ?>)%20ingin%20konsultasi%20pendaftaran" target="_blank" class="btn-act wa">
                    <i class="fab fa-whatsapp"></i>
                    <span>Tanya Panitia</span>
                </a>
            </div>
        </div>

        <!-- STATUS CALLOUT -->
        <?php if ($s['status'] === 'Diterima'): ?>
            <div class="status-banner diterima">
                <div class="status-banner-icon"><i class="fas fa-circle-check"></i></div>
                <div class="status-banner-content">
                    <h3>SELAMAT! ANDA DINYATAKAN DITERIMA</h3>
                    <p>Selamat bergabung di keluarga besar SMK Bhina Karya Karanganyar pada program keahlian <strong><?= jurusan_nama($s['pilihan_1']) ?></strong>. Silakan segera cetak Kartu Tanda Bukti Pendaftaran di atas dan bawa ke sekretariat sekolah saat jadwal daftar ulang.</p>
                </div>
            </div>
        <?php elseif ($s['status'] === 'Diverifikasi'): ?>
            <div class="status-banner diverifikasi">
                <div class="status-banner-icon"><i class="fas fa-shield-halved"></i></div>
                <div class="status-banner-content">
                    <h3>BERKAS PENDAFTARAN TELAH DIVERIFIKASI</h3>
                    <p>Seluruh kelengkapan berkas fisik dan digital Anda telah diperiksa dan dinyatakan sah oleh panitia PPDB. Pantau pengumuman hasil seleksi akhir di portal ini atau melalui grup WhatsApp resmi.</p>
                </div>
            </div>
        <?php elseif ($s['status'] === 'Tidak Diterima'): ?>
            <div class="status-banner tidak-diterima">
                <div class="status-banner-icon"><i class="fas fa-circle-xmark"></i></div>
                <div class="status-banner-content">
                    <h3>MOHON MAAF, ANDA BELUM DITERIMA</h3>
                    <p><?= !empty($s['catatan']) ? htmlspecialchars($s['catatan']) : 'Berdasarkan hasil seleksi dan kuota jurusan yang telah terpenuhi, Anda belum dapat diterima pada periode ini. Hubungi panitia untuk informasi gelombang berikutnya.' ?></p>
                </div>
            </div>
        <?php else: ?>
            <div class="status-banner menunggu">
                <div class="status-banner-icon"><i class="fas fa-clock"></i></div>
                <div class="status-banner-content">
                    <h3>MENUNGGU VERIFIKASI PANITIA</h3>
                    <p>Formulir pendaftaran dan dokumen Anda sedang dalam antrean pemeriksaan panitia PPDB. Pastikan dokumen yang diunggah terbaca jelas. Jika ada berkas buram atau keliru, Anda dapat memperbaruinya di tab Unggah Berkas.</p>
                </div>
            </div>
        <?php endif; ?>

        <!-- TABS -->
        <div class="dash-tabs">
            <button class="tab-btn active" onclick="openTab('tab-ringkasan', this)"><i class="fas fa-id-badge"></i> Data Pendaftaran</button>
            <button class="tab-btn" onclick="openTab('tab-edit', this)"><i class="fas fa-user-pen"></i> Edit Biodata</button>
            <button class="tab-btn" onclick="openTab('tab-dokumen', this)"><i class="fas fa-file-arrow-up"></i> Unggah Ulang Berkas</button>
            <button class="tab-btn" onclick="openTab('tab-security', this)"><i class="fas fa-lock"></i> Ganti Password</button>
        </div>

        <!-- TAB 1: RINGKASAN -->
        <div id="tab-ringkasan" class="tab-content active">
            <div class="info-grid">
                <div class="info-card">
                    <h4><i class="fas fa-user"></i> Biodata Pribadi</h4>
                    <div class="info-row"><span class="label">Nama Lengkap</span><span class="val"><?= htmlspecialchars($s['nama_lengkap']) ?></span></div>
                    <div class="info-row"><span class="label">NISN</span><span class="val"><?= htmlspecialchars($s['nisn']) ?></span></div>
                    <div class="info-row"><span class="label">Tempat, Tgl Lahir</span><span class="val"><?= htmlspecialchars($s['tempat_lahir'] . ', ' . date('d/m/Y', strtotime($s['tanggal_lahir']))) ?></span></div>
                    <div class="info-row"><span class="label">Jenis Kelamin</span><span class="val"><?= $s['jenis_kelamin'] === 'L' ? 'Laki-laki' : 'Perempuan' ?></span></div>
                    <div class="info-row"><span class="label">Agama</span><span class="val"><?= htmlspecialchars($s['agama']) ?></span></div>
                    <div class="info-row"><span class="label">No. WhatsApp</span><span class="val"><?= htmlspecialchars($s['no_wa']) ?></span></div>
                    <div class="info-row"><span class="label">Email</span><span class="val"><?= htmlspecialchars($s['email']) ?></span></div>
                </div>

                <div class="info-card">
                    <h4><i class="fas fa-school"></i> Sekolah & Jurusan</h4>
                    <div class="info-row"><span class="label">Asal Sekolah</span><span class="val"><?= htmlspecialchars($s['asal_sekolah']) ?></span></div>
                    <div class="info-row"><span class="label">Alamat Sekolah</span><span class="val"><?= htmlspecialchars($s['alamat_sekolah_asal'] ?: '-') ?></span></div>
                    <div class="info-row"><span class="label">Pilihan 1 (Utama)</span><span class="val" style="color:#0284c7; font-weight:700;"><?= jurusan_nama($s['pilihan_1']) ?></span></div>
                    <div class="info-row"><span class="label">Pilihan 2 (Cadangan)</span><span class="val"><?= !empty($s['pilihan_2']) ? jurusan_nama($s['pilihan_2']) : '-' ?></span></div>
                    <div class="info-row"><span class="label">Tanggal Daftar</span><span class="val"><?= date('d M Y, H:i', strtotime($s['created_at'])) ?></span></div>
                </div>

                <div class="info-card">
                    <h4><i class="fas fa-people-roof"></i> Data Orang Tua</h4>
                    <div class="info-row"><span class="label">Nama Ayah</span><span class="val"><?= htmlspecialchars($s['nama_ayah'] ?: '-') ?></span></div>
                    <div class="info-row"><span class="label">Pekerjaan Ayah</span><span class="val"><?= htmlspecialchars($s['pekerjaan_ayah'] ?: '-') ?></span></div>
                    <div class="info-row"><span class="label">Nama Ibu</span><span class="val"><?= htmlspecialchars($s['nama_ibu'] ?: '-') ?></span></div>
                    <div class="info-row"><span class="label">Pekerjaan Ibu</span><span class="val"><?= htmlspecialchars($s['pekerjaan_ibu'] ?: '-') ?></span></div>
                    <div class="info-row"><span class="label">No. HP Orang Tua</span><span class="val"><?= htmlspecialchars($s['no_hp_ortu'] ?: '-') ?></span></div>
                    <div class="info-row"><span class="label">Penghasilan</span><span class="val"><?= htmlspecialchars($s['penghasilan_ortu'] ?: '-') ?></span></div>
                </div>
            </div>

            <div class="info-card" style="margin-top:16px;">
                <h4><i class="fas fa-location-dot"></i> Alamat Tempat Tinggal</h4>
                <p style="margin:0; font-size:13.5px; color:#334155; line-height:1.6;"><?= nl2br(htmlspecialchars($s['alamat_lengkap'])) ?></p>
            </div>

            <h4 style="margin:26px 0 10px; color:#0b2a4a;"><i class="fas fa-folder-open"></i> Berkas Dokumen yang Telah Diunggah</h4>
            <div class="doc-list">
                <div class="doc-item">
                    <div class="doc-left">
                        <div class="doc-icon"><i class="fas fa-file-lines"></i></div>
                        <div class="doc-info">
                            <strong>Kartu Keluarga (KK)</strong>
                            <span><?= !empty($s['dokumen_kk']) ? 'Sudah Diunggah' : 'Belum Ada' ?></span>
                        </div>
                    </div>
                    <?php if (!empty($s['dokumen_kk'])): ?>
                        <a href="../<?= htmlspecialchars($s['dokumen_kk']) ?>" target="_blank" class="btn-act" style="background:#e0f2fe; color:#0284c7; padding:6px 12px; font-size:12px;"><i class="fas fa-eye"></i> Lihat</a>
                    <?php endif; ?>
                </div>

                <div class="doc-item">
                    <div class="doc-left">
                        <div class="doc-icon"><i class="fas fa-certificate"></i></div>
                        <div class="doc-info">
                            <strong>Ijazah / SKL / Rapor</strong>
                            <span><?= !empty($s['dokumen_ijazah']) ? 'Sudah Diunggah' : 'Belum Ada' ?></span>
                        </div>
                    </div>
                    <?php if (!empty($s['dokumen_ijazah'])): ?>
                        <a href="../<?= htmlspecialchars($s['dokumen_ijazah']) ?>" target="_blank" class="btn-act" style="background:#e0f2fe; color:#0284c7; padding:6px 12px; font-size:12px;"><i class="fas fa-eye"></i> Lihat</a>
                    <?php endif; ?>
                </div>

                <div class="doc-item">
                    <div class="doc-left">
                        <div class="doc-icon"><i class="fas fa-id-badge"></i></div>
                        <div class="doc-info">
                            <strong>Akta Kelahiran</strong>
                            <span><?= !empty($s['dokumen_akta']) ? 'Sudah Diunggah' : 'Belum Ada' ?></span>
                        </div>
                    </div>
                    <?php if (!empty($s['dokumen_akta'])): ?>
                        <a href="../<?= htmlspecialchars($s['dokumen_akta']) ?>" target="_blank" class="btn-act" style="background:#e0f2fe; color:#0284c7; padding:6px 12px; font-size:12px;"><i class="fas fa-eye"></i> Lihat</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- TAB 2: EDIT BIODATA -->
        <div id="tab-edit" class="tab-content">
            <h3 style="margin-top:0; color:#0b2a4a; font-size:18px;"><i class="fas fa-user-pen"></i> Perbarui Biodata Calon Siswa</h3>
            <p style="color:#64748b; font-size:13.5px; margin-bottom:20px;">Pastikan data kontak dan alamat Anda selalu valid agar panitia dapat menghubungi Anda dengan mudah.</p>

            <form method="POST" action="">
                <?=csrf_field()?>
                <input type="hidden" name="action" value="update_biodata">

                <div class="form-grid">
                    <div class="form-group">
                        <label>Nama Lengkap *</label>
                        <input type="text" name="nama_lengkap" value="<?= htmlspecialchars($s['nama_lengkap']) ?>" required>
                    </div>
                    <div class="form-group">
                        <label>NISN (Tidak dapat diubah)</label>
                        <input type="text" value="<?= htmlspecialchars($s['nisn']) ?>" disabled style="background:#f1f5f9; cursor:not-allowed;">
                    </div>
                    <div class="form-group">
                        <label>Tempat Lahir *</label>
                        <input type="text" name="tempat_lahir" value="<?= htmlspecialchars($s['tempat_lahir']) ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Tanggal Lahir *</label>
                        <input type="date" name="tanggal_lahir" value="<?= htmlspecialchars($s['tanggal_lahir']) ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Jenis Kelamin *</label>
                        <select name="jenis_kelamin" required>
                            <option value="L" <?= $s['jenis_kelamin'] === 'L' ? 'selected' : '' ?>>Laki-laki</option>
                            <option value="P" <?= $s['jenis_kelamin'] === 'P' ? 'selected' : '' ?>>Perempuan</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Agama *</label>
                        <select name="agama" required>
                            <?php foreach(['Islam','Kristen','Katolik','Hindu','Buddha','Konghucu'] as $ag): ?>
                                <option value="<?= $ag ?>" <?= $s['agama'] === $ag ? 'selected' : '' ?>><?= $ag ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Nomor WhatsApp Aktif *</label>
                        <input type="text" name="no_wa" value="<?= htmlspecialchars($s['no_wa']) ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Alamat Email</label>
                        <input type="email" name="email" value="<?= htmlspecialchars($s['email']) ?>">
                    </div>
                    <div class="form-group">
                        <label>Asal SMP / MTs *</label>
                        <input type="text" name="asal_sekolah" value="<?= htmlspecialchars($s['asal_sekolah']) ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Alamat Sekolah Asal</label>
                        <input type="text" name="alamat_sekolah_asal" value="<?= htmlspecialchars($s['alamat_sekolah_asal']) ?>">
                    </div>
                </div>

                <h4 style="margin:24px 0 12px; color:#0b2a4a;"><i class="fas fa-people-roof"></i> Data Orang Tua / Wali</h4>
                <div class="form-grid">
                    <div class="form-group">
                        <label>Nama Ayah</label>
                        <input type="text" name="nama_ayah" value="<?= htmlspecialchars($s['nama_ayah']) ?>">
                    </div>
                    <div class="form-group">
                        <label>Pekerjaan Ayah</label>
                        <input type="text" name="pekerjaan_ayah" value="<?= htmlspecialchars($s['pekerjaan_ayah']) ?>">
                    </div>
                    <div class="form-group">
                        <label>Nama Ibu</label>
                        <input type="text" name="nama_ibu" value="<?= htmlspecialchars($s['nama_ibu']) ?>">
                    </div>
                    <div class="form-group">
                        <label>Pekerjaan Ibu</label>
                        <input type="text" name="pekerjaan_ibu" value="<?= htmlspecialchars($s['pekerjaan_ibu']) ?>">
                    </div>
                    <div class="form-group">
                        <label>Nomor HP Orang Tua</label>
                        <input type="text" name="no_hp_ortu" value="<?= htmlspecialchars($s['no_hp_ortu']) ?>">
                    </div>
                    <div class="form-group">
                        <label>Penghasilan Orang Tua</label>
                        <select name="penghasilan_ortu">
                            <option value="">Pilih Rentang Penghasilan</option>
                            <?php foreach(['< Rp 1.000.000', 'Rp 1.000.000 - Rp 2.500.000', 'Rp 2.500.000 - Rp 5.000.000', '> Rp 5.000.000'] as $p): ?>
                                <option value="<?= $p ?>" <?= $s['penghasilan_ortu'] === $p ? 'selected' : '' ?>><?= $p ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="form-group" style="margin-bottom:24px;">
                    <label>Alamat Lengkap Tempat Tinggal (Jalan, RT/RW, Kelurahan, Kecamatan, Kab/Kota) *</label>
                    <textarea name="alamat_lengkap" rows="3" required><?= htmlspecialchars($s['alamat_lengkap']) ?></textarea>
                </div>

                <button type="submit" class="btn-save">
                    <i class="fas fa-floppy-disk"></i>
                    <span>Simpan Perubahan Biodata</span>
                </button>
            </form>
        </div>

        <!-- TAB 3: UNGGAH ULANG BERKAS -->
        <div id="tab-dokumen" class="tab-content">
            <h3 style="margin-top:0; color:#0b2a4a; font-size:18px;"><i class="fas fa-file-arrow-up"></i> Unggah Ulang / Perbarui Berkas Dokumen</h3>
            <p style="color:#64748b; font-size:13.5px; margin-bottom:20px;">Gunakan menu ini jika ada berkas yang buram, keliru, atau diminta panitia untuk diperbaiki. Format berkas: <strong>PDF, JPG, PNG</strong> (maksimal 2 MB per berkas).</p>

            <form method="POST" action="" enctype="multipart/form-data">
                <?=csrf_field()?>
                <input type="hidden" name="action" value="upload_dokumen">

                <div class="form-grid">
                    <div class="form-group">
                        <label>Kartu Keluarga (KK)</label>
                        <input type="file" name="kk" accept=".jpg,.jpeg,.png,.pdf">
                        <small style="color:#64748b; display:block; margin-top:4px;">Saat ini: <?= !empty($s['dokumen_kk']) ? 'Tersedia' : 'Belum diunggah' ?></small>
                    </div>
                    <div class="form-group">
                        <label>Ijazah / SKL / Rapor</label>
                        <input type="file" name="ijazah" accept=".jpg,.jpeg,.png,.pdf">
                        <small style="color:#64748b; display:block; margin-top:4px;">Saat ini: <?= !empty($s['dokumen_ijazah']) ? 'Tersedia' : 'Belum diunggah' ?></small>
                    </div>
                    <div class="form-group">
                        <label>Akta Kelahiran</label>
                        <input type="file" name="akta" accept=".jpg,.jpeg,.png,.pdf">
                        <small style="color:#64748b; display:block; margin-top:4px;">Saat ini: <?= !empty($s['dokumen_akta']) ? 'Tersedia' : 'Belum diunggah' ?></small>
                    </div>
                </div>

                <button type="submit" class="btn-save" style="background:#0284c7;">
                    <i class="fas fa-cloud-arrow-up"></i>
                    <span>Unggah Berkas Baru</span>
                </button>
            </form>
        </div>

        <!-- TAB 4: GANTI PASSWORD -->
        <div id="tab-security" class="tab-content">
            <h3 style="margin-top:0; color:#0b2a4a; font-size:18px;"><i class="fas fa-lock"></i> Ganti Password Akun Portal Siswa</h3>
            <p style="color:#64748b; font-size:13.5px; margin-bottom:20px;">Amankan akun pendaftaran Anda dengan password yang kuat dan mudah diingat.</p>

            <form method="POST" action="" style="max-width:480px;">
                <?=csrf_field()?>
                <input type="hidden" name="action" value="change_password">

                <div class="form-group" style="margin-bottom:16px;">
                    <label>Password Lama</label>
                    <input type="password" name="old_password" required placeholder="Masukkan password saat ini">
                </div>
                <div class="form-group" style="margin-bottom:16px;">
                    <label>Password Baru (Minimal 8 karakter)</label>
                    <input type="password" name="new_password" required minlength="8" placeholder="Masukkan password baru">
                </div>
                <div class="form-group" style="margin-bottom:24px;">
                    <label>Konfirmasi Password Baru</label>
                    <input type="password" name="confirm_password" required minlength="8" placeholder="Ulangi password baru">
                </div>

                <button type="submit" class="btn-save">
                    <i class="fas fa-key"></i>
                    <span>Perbarui Password</span>
                </button>
            </form>
        </div>

    </div>

    <footer class="dash-footer">
        &copy; <?= date('Y') ?> SMK Bhina Karya Karanganyar &bull; Pusat Layanan PPDB Online
    </footer>

    <script>
        function openTab(tabId, btn) {
            document.querySelectorAll('.tab-content').forEach(function(el) {
                el.classList.remove('active');
            });
            document.querySelectorAll('.tab-btn').forEach(function(el) {
                el.classList.remove('active');
            });
            document.getElementById(tabId).classList.add('active');
            btn.classList.add('active');
        }
    </script>
</body>
</html>
