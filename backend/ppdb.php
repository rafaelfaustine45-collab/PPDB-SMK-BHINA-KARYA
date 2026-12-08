<?php
require_once dirname(__DIR__) . '/config/database.php';
init_secure_session();

$error = '';
$success = false;
$registration_number = '';

// Load Settings PPDB
$settingsFile = dirname(__DIR__) . '/config/settings.json';
$settings = [
    'gelombang_nama'  => 'Gelombang 1 - Jalur Prestasi & Reguler 2026/2027',
    'status_ppdb'     => 'buka',
    'tanggal_mulai'   => '2026-01-05',
    'deadline_ppdb'   => '2026-07-20',
    'no_wa_panitia'   => '0812-8075-9980',
    'biaya_daftar'    => 'GRATIS (Bebas Biaya)',
    'pengumuman_ppdb' => '',
    'kuota'           => ['TP' => 72, 'TKR' => 108, 'PPLG' => 72]
];
if (file_exists($settingsFile)) {
    $existing = json_decode(file_get_contents($settingsFile), true);
    if (is_array($existing)) {
        $settings = array_merge($settings, $existing);
        if (isset($existing['kuota']) && is_array($existing['kuota'])) {
            $settings['kuota'] = array_merge($settings['kuota'], $existing['kuota']);
        }
    }
}

function clean($value) {
    return clean_str($value);
}

function uploadFile($field, $nisn) {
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
        throw new Exception("Dokumen " . $field . " tidak dapat disimpan.");
    }

    return 'uploads/' . $filename;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        csrf_validate();
        if ($settings['status_ppdb'] === 'tutup') {
            throw new Exception("Mohon maaf, pendaftaran calon siswa baru saat ini sedang ditutup oleh panitia. Silakan hubungi Call Center WhatsApp: " . $settings['no_wa_panitia']);
        }
        $nisn = clean($_POST['nisn'] ?? '');
        $nama = clean($_POST['nama_lengkap'] ?? '');
        $tempat = clean($_POST['tempat_lahir'] ?? '');
        $tanggal = clean($_POST['tanggal_lahir'] ?? '');
        $jk = clean($_POST['jenis_kelamin'] ?? '');
        $agama = clean($_POST['agama'] ?? '');
        $email = clean($_POST['email'] ?? '');
        $no_wa = clean($_POST['no_wa'] ?? '');
        $password = $_POST['password'] ?? '';
        $password_confirm = $_POST['password_confirm'] ?? '';

        $asal = clean($_POST['asal_sekolah'] ?? '');
        $alamat_asal = clean($_POST['alamat_sekolah_asal'] ?? '');
        $alamat = clean($_POST['alamat_lengkap'] ?? '');
        $ayah = clean($_POST['nama_ayah'] ?? '');
        $pekerjaan_ayah = clean($_POST['pekerjaan_ayah'] ?? '');
        $ibu = clean($_POST['nama_ibu'] ?? '');
        $pekerjaan_ibu = clean($_POST['pekerjaan_ibu'] ?? '');
        $no_hp_ortu = clean($_POST['no_hp_ortu'] ?? '');
        $penghasilan = clean($_POST['penghasilan_ortu'] ?? '');
        $pilihan1 = clean($_POST['pilihan_1'] ?? '');
        $pilihan2 = clean($_POST['pilihan_2'] ?? '');

        if (!preg_match('/^\d{10}$/', $nisn)) throw new Exception('NISN harus terdiri dari 10 digit angka.');
        if ($password !== $password_confirm) throw new Exception('Konfirmasi password tidak sama.');
        if (strlen($password) < 8) throw new Exception('Password minimal 8 karakter.');
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) throw new Exception('Format email tidak valid.');
        if ($nama === '' || $tanggal === '' || $jk === '' || $agama === '' || $asal === '' || $alamat === '' || $pilihan1 === '') {
            throw new Exception('Mohon lengkapi data PPDB yang wajib diisi.');
        }

        $cek = $pdo->prepare("SELECT id FROM pendaftar WHERE nisn = ? OR email = ?");
        $cek->execute([$nisn, $email]);
        if ($cek->fetch()) {
            throw new Exception('NISN atau email tersebut sudah terdaftar.');
        }

        $kk = uploadFile('kk', $nisn);
        $ijazah = uploadFile('ijazah', $nisn);
        $akta = uploadFile('akta', $nisn);

        $password_hash = password_hash($password, PASSWORD_DEFAULT);
        $registration_number = 'BKKA-' . date('Y') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 6));

        $sql = "INSERT INTO pendaftar
        (nomor_pendaftaran, nisn, nama_lengkap, tempat_lahir, tanggal_lahir, jenis_kelamin, agama,
        email, no_wa, password_hash, asal_sekolah, alamat_sekolah_asal, alamat_lengkap,
        nama_ayah, pekerjaan_ayah, nama_ibu, pekerjaan_ibu, no_hp_ortu, penghasilan_ortu,
        pilihan_1, pilihan_2, dokumen_kk, dokumen_ijazah, dokumen_akta, status)
        VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([
        $registration_number, $nisn, $nama, $tempat, $tanggal, $jk, $agama,
        $email, $no_wa, $password_hash, $asal, $alamat_asal, $alamat,
        $ayah, $pekerjaan_ayah, $ibu, $pekerjaan_ibu, $no_hp_ortu, $penghasilan,
        $pilihan1, $pilihan2 ?: null, $kk, $ijazah, $akta, 'Menunggu Verifikasi'
        ]);

        $success = true;
    } catch (Throwable $e) {
        $error = $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />
<title>Pendaftaran SPMB 2026/2027 - SMK Bhina Karya Karanganyar</title>
<meta name="description" content="Formulir resmi pendaftaran calon siswa baru (SPMB) tahun ajaran 2026/2027 SMK Bhina Karya Karanganyar. Daftar sekarang secara online!" />
<meta property="og:title" content="Pendaftaran SPMB 2026/2027 - SMK Bhina Karya Karanganyar" />
<meta property="og:description" content="Pendaftaran online siswa baru SMK Bhina Karya Karanganyar jurusan Teknik Pemesinan, TKR, dan PPLG." />
<meta property="og:image" content="https://smk.bhinakaryakaranganyar.sch.id/wp-content/uploads/2023/04/LogoDesktopDark-1.png" />
<meta property="og:type" content="website" />
<meta name="theme-color" content="#0b2a4a" />
<link rel="preconnect" href="https://cdnjs.cloudflare.com" crossorigin />
<link rel="dns-prefetch" href="https://cdnjs.cloudflare.com" />
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" />
<link rel="stylesheet" href="assets/css/style.css" />
</head>
<body>

<!-- NAVBAR -->
<nav>
<div class="container">
<div class="logo">
<img src="https://smk.bhinakaryakaranganyar.sch.id/wp-content/uploads/2023/04/LogoDesktopDark-1.png" alt="Logo BKKA" />
BKKA<span>+</span>
</div>
<div class="nav-links">
<a href="./">Beranda</a>
<a href="profil">Profil</a>
<a href="jurusan">Program Keahlian</a>
<a href="prestasi">Prestasi</a>
<a href="fasilitas">Fasilitas</a>
<a href="produk">Produk</a>
<a href="bkk">BKK</a>
<a href="kontak">Kontak</a>
<a href="cek-status"><i class="fas fa-magnifying-glass"></i> Cek Status</a>
<a href="ppdb" class="nav-ppdb active"><i class="fas fa-user-plus"></i> Daftar PPDB</a>
</div>
<div class="hamburger" id="hamburger"><i class="fas fa-bars"></i></div>
</div>
</nav>

<!-- PAGE HEADER -->
<div class="page-header">
<div class="container">
<h1>Pendaftaran SPMB <?= htmlspecialchars($settings['tahun_ajaran'] ?? '2026/2027') ?></h1>
<p>Sistem Penerimaan Murid Baru - SMK Bhina Karya Karanganyar</p>
<div class="breadcrumb"><a href="./">Beranda</a> / SPMB / Pendaftaran</div>

<div style="display:flex; justify-content:center; gap:10px; flex-wrap:wrap; margin-top:16px;">
    <span style="background:rgba(250,204,21,0.2); color:#facc15; padding:5px 14px; border-radius:20px; font-weight:700; font-size:13px; display:inline-flex; align-items:center; gap:7px; border:1px solid rgba(250,204,21,0.35);">
        <i class="fas fa-calendar-check"></i> <?= htmlspecialchars($settings['gelombang_nama']) ?>
    </span>
    <span style="background:rgba(255,255,255,0.15); color:#ffffff; padding:5px 14px; border-radius:20px; font-weight:600; font-size:13px; display:inline-flex; align-items:center; gap:7px; border:1px solid rgba(255,255,255,0.2);">
        <i class="fas fa-hourglass-half"></i> Batas: <?= !empty($settings['deadline_ppdb']) ? date('d F Y', strtotime($settings['deadline_ppdb'])) : '-' ?>
    </span>
    <span style="background:rgba(16,185,129,0.22); color:#6ee7b7; padding:5px 14px; border-radius:20px; font-weight:700; font-size:13px; display:inline-flex; align-items:center; gap:7px; border:1px solid rgba(16,185,129,0.35);">
        <i class="fas fa-tag"></i> <?= htmlspecialchars($settings['biaya_daftar']) ?>
    </span>
</div>
</div>
</div>

<?php if (!empty($settings['pengumuman_ppdb'])): ?>
<div class="container" style="padding-top:24px;">
    <div style="background:#eff6ff; border:1.5px solid #93c5fd; border-radius:12px; padding:14px 20px; display:flex; align-items:center; gap:14px; color:#1e40af; font-size:14px; box-shadow:0 4px 12px rgba(2,132,199,0.06);">
        <i class="fas fa-bullhorn" style="font-size:20px; color:#0284c7; flex-shrink:0;"></i>
        <div>
            <strong>Pengumuman Panitia:</strong> <?= htmlspecialchars($settings['pengumuman_ppdb']) ?>
        </div>
    </div>
</div>
<?php endif; ?>

<?php if ($success): ?>
<div class="container" style="padding-top:25px;">
<div class="step-info-box success" style="padding:24px 28px; border-radius:16px;">
<div style="display:flex; align-items:flex-start; gap:16px; flex-wrap:wrap;">
    <div style="font-size:32px; color:#22c55e;"><i class="fas fa-check-circle"></i></div>
    <div style="flex:1; min-width:260px;">
        <h3 style="margin:0 0 6px; font-size:18px; color:#0b2a4a;">Pendaftaran Berhasil Disimpan!</h3>
        <p style="margin:0 0 14px; font-size:14px; color:#334155; line-height:1.5;">
            Nomor registrasi Anda: <strong style="font-size:16px; color:#0284c7; font-family:monospace; background:#e0f2fe; padding:2px 8px; border-radius:4px;"><?= htmlspecialchars($registration_number) ?></strong>. Data pendaftaran telah berhasil dicatat dalam database resmi sekolah.
        </p>
        <div style="display:flex; gap:10px; flex-wrap:wrap;">
            <a href="login-siswa" class="btn" style="background:#0284c7; color:#fff; padding:10px 18px; font-size:13.5px; border-radius:8px;">
                <i class="fas fa-user-lock"></i> Masuk ke Portal Siswa
            </a>
            <a href="cetak-bukti?no=<?= urlencode($registration_number) ?>" target="_blank" class="btn" style="background:#0b2a4a; color:#fff; padding:10px 18px; font-size:13.5px; border-radius:8px;">
                <i class="fas fa-print"></i> Cetak Kartu Bukti Pendaftaran
            </a>
            <a href="cek-status?keyword=<?= urlencode($registration_number) ?>" class="btn" style="background:#facc15; color:#0b2a4a; padding:10px 18px; font-size:13.5px; border-radius:8px;">
                <i class="fas fa-search"></i> Cek Status Pendaftaran
            </a>
            <a href="https://api.whatsapp.com/send?phone=<?= preg_replace('/[^0-9]/', '', $settings['no_wa_panitia']) ?>&text=Halo%20Panitia%20PPDB%20SMK%20Bhina%20Karya,%20saya%20sudah%20mendaftar%20online%20dengan%20No%20Registrasi%20<?= urlencode($registration_number) ?>." target="_blank" class="btn" style="background:#25D366; color:#fff; padding:10px 18px; font-size:13.5px; border-radius:8px;">
                <i class="fab fa-whatsapp"></i> Konfirmasi ke Panitia
            </a>
        </div>
    </div>
</div>
</div>
</div>
<?php elseif ($error): ?>
<div class="container" style="padding-top:25px;">
<div class="step-info-box warning" style="padding:20px; border-radius:14px;">
<p><strong><i class="fas fa-exclamation-triangle"></i> Pendaftaran gagal:</strong> <?= htmlspecialchars($error) ?></p>
</div>
</div>
<?php endif; ?>

<?php if ($settings['status_ppdb'] === 'tutup'): ?>
<!-- NOTICE JIKA PPDB SEDANG TUTUP -->
<section style="background: #f4f7fc; padding: 60px 0 90px;">
<div class="container" style="max-width: 760px;">
    <div style="background:#ffffff; border:2px solid #ef4444; border-radius:18px; padding:36px 32px; text-align:center; box-shadow:0 10px 30px rgba(0,0,0,0.06);">
        <div style="width:68px; height:68px; border-radius:50%; background:#fef2f2; color:#ef4444; font-size:30px; display:inline-flex; align-items:center; justify-content:center; margin-bottom:16px;">
            <i class="fas fa-lock"></i>
        </div>
        <h2 style="color:#0b2a4a; font-size:22px; font-weight:800; margin-bottom:8px;">Pendaftaran Sedang Ditutup Sementara</h2>
        <p style="color:#475569; font-size:14.5px; line-height:1.6; margin-bottom:24px;">
            Periode pendaftaran <strong><?= htmlspecialchars($settings['gelombang_nama']) ?></strong> saat ini sedang tidak menerima pendaftar baru. Tim panitia sedang melakukan proses verifikasi dan seleksi administrasi berkas gelombang yang telah masuk.
        </p>
        <div style="display:flex; justify-content:center; gap:12px; flex-wrap:wrap;">
            <a href="https://api.whatsapp.com/send?phone=<?= preg_replace('/[^0-9]/', '', $settings['no_wa_panitia']) ?>&text=Halo%20Panitia%20PPDB%20SMK%20Bhina%20Karya,%20kapan%20gelombang%20berikutnya%20dibuka?" target="_blank" class="btn" style="background:#25D366; color:#fff; padding:12px 24px; font-weight:700; border-radius:10px;">
                <i class="fab fa-whatsapp"></i> Hubungi Panitia (WA: <?= htmlspecialchars($settings['no_wa_panitia']) ?>)
            </a>
            <a href="cek-status" class="btn" style="background:#0b2a4a; color:#fff; padding:12px 24px; font-weight:700; border-radius:10px;">
                <i class="fas fa-search"></i> Cek Status Pendaftar
            </a>
            <a href="./" class="btn btn-outline" style="padding:12px 24px; border-radius:10px;">
                <i class="fas fa-home"></i> Kembali ke Beranda
            </a>
        </div>
    </div>
</div>
</section>
<?php else: ?>

<!-- WIZARD -->
<section style="background: #f4f7fc; padding: 50px 0 80px;">
<div class="container">
<form class="ppdb-wizard" method="POST" action="ppdb" enctype="multipart/form-data">
<?=csrf_field()?>

<!-- STEPPER -->
<div class="stepper" id="stepper">
<div class="stepper-progress" id="stepperProgress"></div>
<div class="step-item active" data-step="1">
<div class="step-circle">1</div>
<div class="step-label">Pengajuan Akun</div>
</div>
<div class="step-item" data-step="2">
<div class="step-circle">2</div>
<div class="step-label">Verifikasi Akun</div>
</div>
<div class="step-item" data-step="3">
<div class="step-circle">3</div>
<div class="step-label">Aktivasi Akun</div>
</div>
<div class="step-item" data-step="4">
<div class="step-circle">4</div>
<div class="step-label">Daftar Sekolah</div>
</div>
<div class="step-item" data-step="5">
<div class="step-circle">5</div>
<div class="step-label">Hasil Seleksi</div>
</div>
<div class="step-item" data-step="6">
<div class="step-circle">6</div>
<div class="step-label">Daftar Ulang</div>
</div>
</div>

<!-- STEP 1: Pengajuan Akun -->
<div class="step-content active" id="step1">
<h2><i class="fas fa-user-plus" style="color:#facc15;"></i> Pengajuan Akun</h2>
<p class="step-desc">Langkah pertama adalah membuat akun pendaftaran. Isi data diri Anda dengan benar untuk membuat akun SPMB.</p>

<div class="step-info-box">
<p><strong><i class="fas fa-info-circle"></i> Catatan Penting:</strong> Pastikan NISN (Nomor Induk Siswa Nasional) yang Anda masukkan sudah benar. NISN akan digunakan sebagai identitas utama selama proses pendaftaran.</p>
</div>

<div class="step-form-row">
<div class="step-form-group">
<label>NISN (10 digit)</label>
<input type="text" placeholder="Contoh: 0012345678" maxlength="10" name="nisn" required />
</div>
<div class="step-form-group">
<label>Nama Lengkap (sesuai Ijazah)</label>
<input type="text" placeholder="Masukkan nama lengkap" name="nama_lengkap" required />
</div>
</div>

<div class="step-form-row">
<div class="step-form-group">
<label>Tempat Lahir</label>
<input type="text" placeholder="Contoh: Karanganyar" name="tempat_lahir" required />
</div>
<div class="step-form-group">
<label>Tanggal Lahir</label>
<input type="date" name="tanggal_lahir" required />
</div>
</div>

<div class="step-form-row">
<div class="step-form-group">
<label>Jenis Kelamin</label>
<select name="jenis_kelamin" required>
<option value="">Pilih Jenis Kelamin</option>
<option value="L">Laki-laki</option>
<option value="P">Perempuan</option>
</select>
</div>
<div class="step-form-group">
<label>Agama</label>
<select name="agama" required>
<option value="">Pilih Agama</option>
<option>Islam</option>
<option>Kristen</option>
<option>Katolik</option>
<option>Hindu</option>
<option>Buddha</option>
<option>Konghucu</option>
</select>
</div>
</div>

<div class="step-form-row">
<div class="step-form-group">
<label>Email Aktif</label>
<input type="email" placeholder="contoh@email.com" name="email" required />
</div>
<div class="step-form-group">
<label>Nomor WhatsApp</label>
<input type="text" placeholder="08xxxxxxxxxx" name="no_wa" required />
</div>
</div>

<div class="step-form-row">
<div class="step-form-group">
<label>Password</label>
<input type="password" placeholder="Minimal 8 karakter" name="password" minlength="8" required />
</div>
<div class="step-form-group">
<label>Konfirmasi Password</label>
<input type="password" placeholder="Ulangi password" name="password_confirm" minlength="8" required />
</div>
</div>

<div class="step-form-check">
<input type="checkbox" id="agreeTerms1" />
<label for="agreeTerms1">Saya menyatakan bahwa data yang saya masukkan adalah benar dan saya menyetujui <a href="#">syarat & ketentuan</a> yang berlaku.</label>
</div>

<div class="step-nav">
<div></div>
<button class="step-btn step-btn-next" onclick="PPDBWizard.nextStep()">Selanjutnya <i class="fas fa-arrow-right"></i></button>
</div>
</div>

<!-- STEP 2: Verifikasi Akun -->
<div class="step-content" id="step2">
<h2><i class="fas fa-shield-alt" style="color:#facc15;"></i> Verifikasi Akun</h2>
<p class="step-desc">Kami telah mengirimkan kode verifikasi ke email Anda. Masukkan kode verifikasi untuk memverifikasi akun Anda.</p>

<div class="step-info-box">
<p><strong><i class="fas fa-envelope"></i> Email Verifikasi:</strong> Kode verifikasi telah dikirim ke <strong>***@gmail.com</strong>. Periksa folder inbox atau spam jika Anda tidak melihat email tersebut.</p>
</div>

<div class="step-form-group" style="max-width: 400px; margin: 0 auto;">
<label style="text-align:center; font-size:16px;">Masukkan Kode Verifikasi</label>
<div style="display:flex; gap:10px; justify-content:center; margin-top:15px;">
<input type="text" maxlength="1" style="width:50px; height:60px; text-align:center; font-size:24px; font-weight:700; border-radius:12px;" />
<input type="text" maxlength="1" style="width:50px; height:60px; text-align:center; font-size:24px; font-weight:700; border-radius:12px;" />
<input type="text" maxlength="1" style="width:50px; height:60px; text-align:center; font-size:24px; font-weight:700; border-radius:12px;" />
<input type="text" maxlength="1" style="width:50px; height:60px; text-align:center; font-size:24px; font-weight:700; border-radius:12px;" />
<input type="text" maxlength="1" style="width:50px; height:60px; text-align:center; font-size:24px; font-weight:700; border-radius:12px;" />
<input type="text" maxlength="1" style="width:50px; height:60px; text-align:center; font-size:24px; font-weight:700; border-radius:12px;" />
</div>
</div>

<div style="text-align:center; margin-top:25px;">
<p style="color:#666; font-size:14px;">Tidak menerima kode? <a href="#" style="color:#0b2a4a; font-weight:600;">Kirim ulang kode</a></p>
</div>

<div class="step-nav">
<button class="step-btn step-btn-prev" onclick="PPDBWizard.prevStep()"><i class="fas fa-arrow-left"></i> Sebelumnya</button>
<button class="step-btn step-btn-next" onclick="PPDBWizard.nextStep()">Verifikasi <i class="fas fa-check"></i></button>
</div>
</div>

<!-- STEP 3: Aktivasi Akun -->
<div class="step-content" id="step3">
<h2><i class="fas fa-check-circle" style="color:#22c55e;"></i> Aktivasi Akun</h2>
<p class="step-desc">Akun Anda telah berhasil diaktifkan! Anda sudah dapat melanjutkan ke proses pendaftaran sekolah.</p>

<div class="step-info-box success">
<p><strong><i class="fas fa-check-circle" style="color:#22c55e;"></i> Aktivasi Berhasil!</strong> Akun Anda dengan NISN <strong>0012345678</strong> telah aktif. Silakan lanjutkan ke langkah berikutnya untuk mengisi formulir pendaftaran sekolah.</p>
</div>

<div style="background:#f9fafb; border-radius:16px; padding:30px; margin:20px 0;">
<h4 style="color:#0b2a4a; margin-bottom:15px;"><i class="fas fa-user" style="color:#facc15;"></i> Ringkasan Akun</h4>
<div class="result-detail">
<div class="result-detail-item">
<label>NISN</label>
<p>0012345678</p>
</div>
<div class="result-detail-item">
<label>Nama Lengkap</label>
<p>Calon Siswa</p>
</div>
<div class="result-detail-item">
<label>Email</label>
<p>calon@gmail.com</p>
</div>
<div class="result-detail-item">
<label>Status Akun</label>
<p style="color:#22c55e;"><i class="fas fa-check-circle"></i> Aktif</p>
</div>
</div>
</div>

<div class="step-nav">
<button class="step-btn step-btn-prev" onclick="PPDBWizard.prevStep()"><i class="fas fa-arrow-left"></i> Sebelumnya</button>
<button class="step-btn step-btn-next" onclick="PPDBWizard.nextStep()">Lanjutkan <i class="fas fa-arrow-right"></i></button>
</div>
</div>

<!-- STEP 4: Daftar Sekolah -->
<div class="step-content" id="step4">
<h2><i class="fas fa-school" style="color:#facc15;"></i> Formulir Pendaftaran</h2>
<p class="step-desc">Lengkapi data pendaftaran Anda. Pilih program keahlian yang diinginkan dan unggah dokumen yang diperlukan.</p>

<div class="step-info-box warning">
<p><strong><i class="fas fa-exclamation-triangle"></i> Perhatian:</strong> Pastikan semua data yang diisi sudah benar. Data yang sudah dikirim tidak dapat diubah.</p>
</div>

<h3 style="font-size:18px; color:#0b2a4a; margin-bottom:20px; margin-top:10px;"><i class="fas fa-user-edit" style="color:#facc15;"></i> Data Pribadi</h3>

<div class="step-form-row">
<div class="step-form-group">
<label>Asal Sekolah (SMP/MTs)</label>
<input type="text" placeholder="Nama sekolah asal" name="asal_sekolah" required />
</div>
<div class="step-form-group">
<label>Alamat Sekolah Asal</label>
<input type="text" placeholder="Kota/Kabupaten" name="alamat_sekolah_asal" required />
</div>
</div>

<div class="step-form-row">
<div class="step-form-group">
<label>Alamat Lengkap (KTP/KK)</label>
<textarea style="height:70px;" placeholder="Jalan, RT/RW, Kelurahan, Kecamatan, Kota/Kab, Provinsi" name="alamat_lengkap" required></textarea>
</div>
</div>

<h3 style="font-size:18px; color:#0b2a4a; margin:25px 0 20px;"><i class="fas fa-users" style="color:#facc15;"></i> Data Orang Tua / Wali</h3>

<div class="step-form-row">
<div class="step-form-group">
<label>Nama Ayah</label>
<input type="text" placeholder="Nama lengkap ayah" name="nama_ayah" required />
</div>
<div class="step-form-group">
<label>Pekerjaan Ayah</label>
<input type="text" placeholder="Contoh: Wiraswasta" name="pekerjaan_ayah" required />
</div>
</div>

<div class="step-form-row">
<div class="step-form-group">
<label>Nama Ibu</label>
<input type="text" placeholder="Nama lengkap ibu" name="nama_ibu" required />
</div>
<div class="step-form-group">
<label>Pekerjaan Ibu</label>
<input type="text" placeholder="Contoh: Guru" name="pekerjaan_ibu" required />
</div>
</div>

<div class="step-form-row">
<div class="step-form-group">
<label>No. HP Orang Tua</label>
<input type="text" placeholder="08xxxxxxxxxx" name="no_hp_ortu" required />
</div>
<div class="step-form-group">
<label>Penghasilan Orang Tua/bulan</label>
<select name="penghasilan_ortu" required>
<option value="">Pilih Rentang</option>
<option>&lt; Rp 1.000.000</option>
<option>Rp 1.000.000 - 3.000.000</option>
<option>Rp 3.000.000 - 5.000.000</option>
<option>Rp 5.000.000 - 10.000.000</option>
<option>&gt; Rp 10.000.000</option>
</select>
</div>
</div>

<h3 style="font-size:18px; color:#0b2a4a; margin:25px 0 20px;"><i class="fas fa-graduation-cap" style="color:#facc15;"></i> Pilihan Program Keahlian</h3>

<div class="step-form-row">
<div class="step-form-group">
<label>Pilihan Pertama</label>
<select name="pilihan_1" required>
<option value="">Pilih Program Keahlian</option>
<option value="TP">Teknik Pemesinan</option>
<option value="TKR">Teknik Kendaraan Ringan</option>
<option value="PPLG">Pengembangan Perangkat Lunak & Gim</option>
</select>
</div>
<div class="step-form-group">
<label>Pilihan Kedua (Opsional)</label>
<select name="pilihan_2">
<option value="">Pilih Program Keahlian</option>
<option value="TP">Teknik Pemesinan</option>
<option value="TKR">Teknik Kendaraan Ringan</option>
<option value="PPLG">Pengembangan Perangkat Lunak & Gim</option>
</select>
</div>
</div>

<h3 style="font-size:18px; color:#0b2a4a; margin:25px 0 20px;"><i class="fas fa-file-upload" style="color:#facc15;"></i> Unggah Dokumen</h3>

<div class="step-form-row">
<div class="step-form-group">
<label>Foto Kartu Keluarga</label>
<div class="upload-area">
<i class="fas fa-cloud-upload-alt"></i>
<p><input type="file" name="kk" accept=".jpg,.jpeg,.png,.pdf"></p>
<p class="upload-hint">Format: JPG, PNG, PDF (Maks. 2MB)</p>
</div>
</div>
<div class="step-form-group">
<label>Foto Ijazah / SKL</label>
<div class="upload-area">
<i class="fas fa-cloud-upload-alt"></i>
<p><input type="file" name="ijazah" accept=".jpg,.jpeg,.png,.pdf"></p>
<p class="upload-hint">Format: JPG, PNG, PDF (Maks. 2MB)</p>
</div>
</div>
</div>

<div class="step-form-group">
<label>Foto Akta Kelahiran</label>
<div class="upload-area" style="max-width:calc(50% - 10px);">
<i class="fas fa-cloud-upload-alt"></i>
<p><input type="file" name="akta" accept=".jpg,.jpeg,.png,.pdf"></p>
<p class="upload-hint">Format: JPG, PNG, PDF (Maks. 2MB)</p>
</div>
</div>

<div class="step-form-check">
<input type="checkbox" id="agreeTerms4" />
<label for="agreeTerms4">Saya menyatakan bahwa seluruh data dan dokumen yang saya unggah adalah benar dan saya bersedia bertanggung jawab atas kebenarannya.</label>
</div>

<div class="step-nav">
<button class="step-btn step-btn-prev" onclick="PPDBWizard.prevStep()"><i class="fas fa-arrow-left"></i> Sebelumnya</button>
<button class="step-btn step-btn-submit" type="submit"><i class="fas fa-paper-plane"></i> Kirim Pendaftaran</button>
</div>
</div>

<!-- STEP 5: Hasil Seleksi -->
<div class="step-content" id="step5">
<h2><i class="fas fa-clipboard-check" style="color:#facc15;"></i> Hasil Seleksi</h2>
<p class="step-desc">Berikut adalah hasil seleksi pendaftaran Anda. Pastikan untuk melihat status pendaftaran dan jadwal selanjutnya.</p>

<div class="result-card">
<h3>Selamat!</h3>
<div class="result-status"><i class="fas fa-check"></i> DITERIMA</div>
<p>Anda diterima di program keahlian pilihan pertama</p>
</div>

<div style="background:#f9fafb; border-radius:16px; padding:30px; margin-bottom:25px;">
<h4 style="color:#0b2a4a; margin-bottom:20px;"><i class="fas fa-file-alt" style="color:#facc15;"></i> Detail Hasil Seleksi</h4>
<div class="result-detail">
<div class="result-detail-item">
<label>NISN</label>
<p>0012345678</p>
</div>
<div class="result-detail-item">
<label>Nama</label>
<p>Calon Siswa</p>
</div>
<div class="result-detail-item">
<label>Program Keahlian</label>
<p>Teknik Pemesinan</p>
</div>
<div class="result-detail-item">
<label>Peringkat</label>
<p>#12 dari 120</p>
</div>
<div class="result-detail-item">
<label>Nomor Pendaftaran</label>
<p><?= htmlspecialchars($registration_number ?: "BKKA-2026-XXXXXX") ?></p>
</div>
<div class="result-detail-item">
<label>Tanggal Pengumuman</label>
<p>15 Januari 2027</p>
</div>
</div>
</div>

<div class="step-info-box warning">
<p><strong><i class="fas fa-exclamation-triangle"></i> Penting:</strong> Jika Anda diterima, silakan lanjutkan ke langkah Daftar Ulang sesuai jadwal yang telah ditentukan. Jika tidak diterima, Anda dapat mendaftar ke sekolah lain atau mengikuti Seleksi Susulan.</p>
</div>

<div class="step-nav">
<button class="step-btn step-btn-prev" onclick="PPDBWizard.prevStep()"><i class="fas fa-arrow-left"></i> Sebelumnya</button>
<button class="step-btn step-btn-next" onclick="PPDBWizard.nextStep()">Daftar Ulang <i class="fas fa-arrow-right"></i></button>
</div>
</div>

<!-- STEP 6: Daftar Ulang -->
<div class="step-content" id="step6">
<h2><i class="fas fa-clipboard-list" style="color:#facc15;"></i> Daftar Ulang</h2>
<p class="step-desc">Konfirmasi kehadiran Anda untuk melanjutkan proses menjadi siswa resmi SMK Bhina Karya Karanganyar.</p>

<div class="step-info-box success">
<p><strong><i class="fas fa-check-circle" style="color:#22c55e;"></i> Selamat!</strong> Anda telah diterima di SMK Bhina Karya Karanganyar. Silakan lengkapi proses daftar ulang di bawah ini untuk menjadi siswa resmi.</p>
</div>

<h3 style="font-size:18px; color:#0b2a4a; margin-bottom:20px;"><i class="fas fa-calendar-check" style="color:#facc15;"></i> Jadwal Daftar Ulang</h3>

<div class="rereg-timeline">
<div class="rereg-item">
<h4><i class="fas fa-check-circle" style="color:#22c55e;"></i> Tahap 1 - Konfirmasi Kehadiran</h4>
<p>Klik tombol "Konfirmasi Kehadiran" untuk menyatakan bahwa Anda akan melanjutkan studi di BKKA.</p>
<span class="rereg-badge">Sebelum 20 Januari 2027</span>
</div>
<div class="rereg-item">
<h4><i class="fas fa-file-invoice" style="color:#3b82f6;"></i> Tahap 2 - Unggah Berkas Daftar Ulang</h4>
<p>Unggah dokumen daftar ulang: Foto 3x4, Surat Keterangan Sehat, Surat Pernyataan Orang Tua, dan Bukti Pembayaran.</p>
<span class="rereg-badge">20 - 25 Januari 2027</span>
</div>
<div class="rereg-item">
<h4><i class="fas fa-money-bill-wave" style="color:#f59e0b;"></i> Tahap 3 - Pembayaran Biaya</h4>
<p>Biaya daftar ulang meliputi: SPP, Uang Masuk (jika ada), Seragam, dan Uang Kegiatan. Pembayaran bisa via transfer atau tunai di sekolah.</p>
<span class="rereg-badge">20 - 25 Januari 2027</span>
</div>
<div class="rereg-item">
<h4><i class="fas fa-id-card" style="color:#8b5cf6;"></i> Tahap 4 - Pengambilan Kartu Pelajar</h4>
<p>Setelah verifikasi berkas selesai, Anda dapat mengambil kartu pelajar di sekolah.</p>
<span class="rereg-badge">27 - 31 Januari 2027</span>
</div>
<div class="rereg-item">
<h4><i class="fas fa-flag-checkered" style="color:#22c55e;"></i> Tahap 5 - Masa Pengenalan Lingkungan Sekolah (MPLS)</h4>
<p>MPLS dilaksanakan selama 3 hari sebelum pelajaran dimulai. Kehadiran wajib bagi seluruh siswa baru.</p>
<span class="rereg-badge">1 - 3 Februari 2027</span>
</div>
</div>

<div style="background:#f9fafb; border-radius:16px; padding:30px; margin:30px 0;">
<h4 style="color:#0b2a4a; margin-bottom:20px;"><i class="fas fa-file-upload" style="color:#facc15;"></i> Unggah Berkas Daftar Ulang</h4>
<div class="step-form-row">
<div class="step-form-group">
<label>Foto 3x4 (latar merah)</label>
<div class="upload-area">
<i class="fas fa-cloud-upload-alt"></i>
<p>Klik atau seret file ke sini</p>
<p class="upload-hint">Format: JPG, PNG (Maks. 2MB)</p>
</div>
</div>
<div class="step-form-group">
<label>Surat Keterangan Sehat</label>
<div class="upload-area">
<i class="fas fa-cloud-upload-alt"></i>
<p>Klik atau seret file ke sini</p>
<p class="upload-hint">Format: JPG, PNG, PDF (Maks. 2MB)</p>
</div>
</div>
</div>
<div class="step-form-row">
<div class="step-form-group">
<label>Surat Pernyataan Orang Tua</label>
<div class="upload-area">
<i class="fas fa-cloud-upload-alt"></i>
<p>Klik atau seret file ke sini</p>
<p class="upload-hint">Format: JPG, PNG, PDF (Maks. 2MB)</p>
</div>
</div>
<div class="step-form-group">
<label>Bukti Pembayaran</label>
<div class="upload-area">
<i class="fas fa-cloud-upload-alt"></i>
<p>Klik atau seret file ke sini</p>
<p class="upload-hint">Format: JPG, PNG (Maks. 2MB)</p>
</div>
</div>
</div>
</div>

<div class="step-form-check">
<input type="checkbox" id="agreeTerms6" />
<label for="agreeTerms6">Saya menyatakan bersedia menjadi siswa SMK Bhina Karya Karanganyar dan bersedia mengikuti seluruh ketentuan yang berlaku.</label>
</div>

<div class="step-nav">
<button class="step-btn step-btn-prev" onclick="PPDBWizard.prevStep()"><i class="fas fa-arrow-left"></i> Sebelumnya</button>
<button class="step-btn step-btn-submit" onclick="PPDBWizard.finish()"><i class="fas fa-check-circle"></i> Selesaikan Pendaftaran</button>
</div>
</div>

<!-- STEP 6 DONE (hidden by default) -->
<div class="step-content" id="stepDone" style="text-align:center; padding:60px 40px;">
<div style="width:80px; height:80px; background:#22c55e; border-radius:50%; display:flex; align-items:center; justify-content:center; margin:0 auto 20px;">
<i class="fas fa-check" style="color:white; font-size:36px;"></i>
</div>
<h2 style="margin-bottom:10px;">Pendaftaran Selesai!</h2>
<p class="step-desc" style="max-width:550px; margin:0 auto 20px;">Selamat! Proses formulir SPMB SMK Bhina Karya Karanganyar telah selesai. Simpan nomor registrasi Anda dan unduh kartu bukti untuk verifikasi berkas.</p>
<div style="background:#f1f5f9; display:inline-block; padding:20px 40px; border-radius:16px; margin:10px 0 25px; border:1px solid #e2e8f0;">
<p style="color:#64748b; font-size:13px; margin-bottom:5px; font-weight:600;">Nomor Pendaftaran Resmi Anda</p>
<p style="font-size:26px; font-weight:800; color:#0b2a4a; letter-spacing:2px; font-family:monospace;"><?= htmlspecialchars($registration_number ?: "BKKA-2026-XXXXXX") ?></p>
</div>
<br>
<div style="display:flex; justify-content:center; gap:12px; flex-wrap:wrap; margin-top:10px;">
<a href="cetak-bukti?no=<?= urlencode($registration_number) ?>" target="_blank" class="btn" style="background:#0b2a4a; color:#fff; padding:12px 22px; border-radius:10px; font-weight:700;"><i class="fas fa-print"></i> Cetak Bukti Pendaftaran</a>
<a href="cek-status?keyword=<?= urlencode($registration_number) ?>" class="btn" style="background:#facc15; color:#0b2a4a; padding:12px 22px; border-radius:10px; font-weight:700;"><i class="fas fa-search"></i> Cek Status Pendaftaran</a>
<a href="https://api.whatsapp.com/send?phone=6281280759980&text=Halo%20Panitia%20PPDB%20BKKA,%20saya%20sudah%20mendaftar%20dengan%20No%20Registrasi%20<?= urlencode($registration_number) ?>." target="_blank" class="btn" style="background:#25D366; color:#fff; padding:12px 22px; border-radius:10px; font-weight:700;"><i class="fab fa-whatsapp"></i> Chat Panitia (0812-8075-9980)</a>
<a href="./" class="btn btn-outline" style="padding:12px 22px; border-radius:10px;"><i class="fas fa-home"></i> Beranda</a>
</div>
</div>

</form>
</div>
</section>
<?php endif; ?>

<!-- FAQ SECTION -->
<section style="background: #ffffff; padding: 70px 0; border-top: 1px solid #e2e8f0;">
<div class="container" style="max-width: 900px;">
    <div style="text-align: center; margin-bottom: 40px;">
        <span style="color:#0284c7; font-weight:800; font-size:12px; text-transform:uppercase; letter-spacing:1px; background:#eff6ff; padding:6px 14px; border-radius:30px; display:inline-block; margin-bottom:10px;">Pusat Bantuan Calon Siswa</span>
        <h2 style="font-size: 28px; color: #0b2a4a; font-weight: 800; margin:0 0 10px;">Pertanyaan yang Sering Diajukan (FAQ)</h2>
        <p style="color: #64748b; font-size: 15px; max-width:650px; margin:0 auto; line-height:1.6;">Panduan lengkap seputar alur pendaftaran, persyaratan berkas, beasiswa, dan jadwal seleksi di SMK Bhina Karya Karanganyar.</p>
    </div>

    <div class="faq-container" style="display:flex; flex-direction:column; gap:14px;">
        <div class="faq-card" style="border:1px solid #e2e8f0; border-radius:14px; overflow:hidden; transition:0.3s; background:#f8fafc;">
            <div class="faq-q" style="padding:18px 22px; cursor:pointer; display:flex; justify-content:space-between; align-items:center; font-weight:700; color:#0b2a4a; font-size:16px;">
                <span><i class="fas fa-question-circle" style="color:#0284c7; margin-right:10px;"></i> Kapan periode pendaftaran SPMB 2026/2027 dibuka?</span>
                <i class="fas fa-chevron-down" style="color:#94a3b8; transition:0.3s;"></i>
            </div>
            <div class="faq-a" style="padding:0 22px 18px; color:#475569; font-size:14.5px; line-height:1.6; display:none;">
                Pendaftaran SPMB tahun ajaran 2026/2027 dibuka dalam 3 gelombang: Gelombang Khusus (Early Bird), Gelombang 1, dan Gelombang 2. Pendaftaran online dapat dilakukan 24 jam melalui website ini atau langsung di Sekretariat PPDB sekolah.
            </div>
        </div>

        <div class="faq-card" style="border:1px solid #e2e8f0; border-radius:14px; overflow:hidden; transition:0.3s; background:#f8fafc;">
            <div class="faq-q" style="padding:18px 22px; cursor:pointer; display:flex; justify-content:space-between; align-items:center; font-weight:700; color:#0b2a4a; font-size:16px;">
                <span><i class="fas fa-question-circle" style="color:#0284c7; margin-right:10px;"></i> Apa saja berkas yang harus disiapkan saat verifikasi fisik?</span>
                <i class="fas fa-chevron-down" style="color:#94a3b8; transition:0.3s;"></i>
            </div>
            <div class="faq-a" style="padding:0 22px 18px; color:#475569; font-size:14.5px; line-height:1.6; display:none;">
                Berkas yang perlu dibawa ke sekolah adalah: (1) Cetak Bukti Pendaftaran, (2) Fotokopi KK & Akta Kelahiran 2 lembar, (3) Pas foto 3x4 berwarna 3 lembar, (4) Fotokopi SKL/Ijazah legalisir, dan (5) Fotokopi KIP/Piagam Penghargaan bagi yang memiliki.
            </div>
        </div>

        <div class="faq-card" style="border:1px solid #e2e8f0; border-radius:14px; overflow:hidden; transition:0.3s; background:#f8fafc;">
            <div class="faq-q" style="padding:18px 22px; cursor:pointer; display:flex; justify-content:space-between; align-items:center; font-weight:700; color:#0b2a4a; font-size:16px;">
                <span><i class="fas fa-question-circle" style="color:#0284c7; margin-right:10px;"></i> Bagaimana jika saya belum memiliki ijazah SMP (masih kelas 9)?</span>
                <i class="fas fa-chevron-down" style="color:#94a3b8; transition:0.3s;"></i>
            </div>
            <div class="faq-a" style="padding:0 22px 18px; color:#475569; font-size:14.5px; line-height:1.6; display:none;">
                Tidak masalah! Calon peserta didik yang masih duduk di kelas 9 dapat mendaftar menggunakan Surat Keterangan Siswa Aktif atau fotokopi Rapor semester 1-5. Ijazah/SKL asli dapat disusulkan setelah pengumuman kelulusan SMP/MTs.
            </div>
        </div>

        <div class="faq-card" style="border:1px solid #e2e8f0; border-radius:14px; overflow:hidden; transition:0.3s; background:#f8fafc;">
            <div class="faq-q" style="padding:18px 22px; cursor:pointer; display:flex; justify-content:space-between; align-items:center; font-weight:700; color:#0b2a4a; font-size:16px;">
                <span><i class="fas fa-question-circle" style="color:#0284c7; margin-right:10px;"></i> Apakah tersedia program beasiswa di SMK Bhina Karya?</span>
                <i class="fas fa-chevron-down" style="color:#94a3b8; transition:0.3s;"></i>
            </div>
            <div class="faq-a" style="padding:0 22px 18px; color:#475569; font-size:14.5px; line-height:1.6; display:none;">
                Ya, kami menyediakan berbagai jalur beasiswa: Beasiswa Prestasi Akademik & Non-Akademik (Juara LKS, O2SN, Seni, Olahraga), Beasiswa Afirmasi PIP/KIP/PKH, serta potongan khusus bagi pendaftar gelombang dini.
            </div>
        </div>

        <div class="faq-card" style="border:1px solid #e2e8f0; border-radius:14px; overflow:hidden; transition:0.3s; background:#f8fafc;">
            <div class="faq-q" style="padding:18px 22px; cursor:pointer; display:flex; justify-content:space-between; align-items:center; font-weight:700; color:#0b2a4a; font-size:16px;">
                <span><i class="fas fa-question-circle" style="color:#0284c7; margin-right:10px;"></i> Bagaimana cara mengetahui apakah saya dinyatakan diterima?</span>
                <i class="fas fa-chevron-down" style="color:#94a3b8; transition:0.3s;"></i>
            </div>
            <div class="faq-a" style="padding:0 22px 18px; color:#475569; font-size:14.5px; line-height:1.6; display:none;">
                Anda dapat mengecek status kelulusan secara mandiri melalui menu <strong><a href="cek-status" style="color:#0284c7; font-weight:700;">Cek Status</a></strong> di website ini dengan memasukkan No. Registrasi atau NISN. Panitia juga akan mengirimkan notifikasi resmi via WhatsApp ke nomor calon siswa/orang tua.
            </div>
        </div>
    </div>
</div>
</section>

<!-- FOOTER -->
<footer>
<div class="container">
<div class="footer-grid">
<div class="footer-col"><h4>SMK Bhina Karya Karanganyar</h4><p>Sekolah menengah kejuruan unggulan di Karanganyar.</p></div>
<div class="footer-col"><h4>Program Keahlian</h4><ul><li><a href="jurusan">Teknik Pemesinan</a></li><li><a href="jurusan">Teknik Kendaraan Ringan</a></li><li><a href="jurusan">PPLG (Game Dev)</a></li></ul></div>
<div class="footer-col"><h4>Menu Utama</h4><ul><li><a href="profil">Profil</a></li><li><a href="prestasi">Prestasi</a></li><li><a href="fasilitas">Fasilitas</a></li><li><a href="produk">Produk</a></li><li><a href="bkk">BKK</a></li></ul></div>
<div class="footer-col"><h4>Kontak</h4><ul><li><i class="fas fa-map-marker-alt" style="color:#facc15;margin-right:8px;"></i> Jl. Kapten Mulyadi, Cangakan, Karanganyar</li><li><i class="fas fa-phone" style="color:#facc15;margin-right:8px;"></i> 0271-495714</li></ul></div>
</div>
<div class="footer-bottom">&copy; 2026 SMK Bhina Karya Karanganyar. All Rights Reserved.</div>
</div>
</footer>

<!-- CHATBOT -->
<div class="chat-float-btn" id="chatFloatBtn"><i class="fas fa-robot"></i></div>
<div class="chat-popup" id="chatPopup">
<div class="chat-popup-header"><i class="fas fa-robot"></i><span>Asisten BKKA</span><small><i class="fas fa-circle" style="color:#4ade80;"></i> Online</small><button class="chat-popup-close" id="chatPopupClose"><i class="fas fa-times"></i></button></div>
<div class="chat-box" id="chatBox"><div class="chat-msg bot">Halo! Saya asisten SMK Bhina Karya Karanganyar. Tanyakan tentang SPMB, jurusan, fasilitas, prestasi, atau info lainnya.</div></div>
<div class="chat-input-area"><input type="text" id="chatInput" placeholder="Ketik pertanyaan..." /><button id="chatSend"><i class="fas fa-paper-plane"></i></button></div>
</div>

<script>
<?php if ($success): ?>
document.addEventListener('DOMContentLoaded', function () {
    if (typeof PPDBWizard !== 'undefined') {
        PPDBWizard.finish();
    }
});
<?php endif; ?>
</script>
<script src="assets/js/script.js"></script>
</body>
</html>
