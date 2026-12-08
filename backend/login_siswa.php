<?php
require_once dirname(__DIR__) . '/config/database.php';
init_secure_session();

// Redirect if already logged in as student
if (!empty($_SESSION['siswa_id'])) {
    header('Location: dashboard-siswa');
    exit;
}

$error = '';
$identifier = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_validate();

    // Rate Limiting (Maksimal 5x percobaan gagal per 5 menit)
    $rate = check_rate_limit('login_siswa', 5, 300);
    if (!$rate['allowed']) {
        $menit = ceil($rate['wait_seconds'] / 60);
        $error = "Terlalu banyak percobaan login gagal. Demi keamanan akun Anda, silakan coba kembali setelah {$menit} menit.";
    } else {
        $identifier = clean_str($_POST['identifier'] ?? '');
        $password = $_POST['password'] ?? '';

        if ($identifier === '' || $password === '') {
            $error = 'Nomor Registrasi / NISN dan Password wajib diisi.';
        } else {
            try {
                $stmt = $pdo->prepare("SELECT id, nomor_pendaftaran, nisn, nama_lengkap, password_hash, status FROM pendaftar WHERE nisn = ? OR nomor_pendaftaran = ? LIMIT 1");
                $stmt->execute([$identifier, $identifier]);
                $siswa = $stmt->fetch();

                if ($siswa && !empty($siswa['password_hash']) && password_verify($password, $siswa['password_hash'])) {
                    clear_rate_limit('login_siswa');
                    session_regenerate_id(true);
                    $_SESSION['siswa_id'] = $siswa['id'];
                    $_SESSION['siswa_nomor'] = $siswa['nomor_pendaftaran'];
                    $_SESSION['siswa_nisn'] = $siswa['nisn'];
                    $_SESSION['siswa_nama'] = $siswa['nama_lengkap'];
                    
                    header('Location: dashboard-siswa');
                    exit;
                } else {
                    record_rate_limit_failure('login_siswa', 5, 300);
                    $error = 'Nomor Registrasi / NISN atau Password yang Anda masukkan tidak sesuai.';
                }
            } catch (Throwable $e) {
                error_log("Login Siswa Error: " . $e->getMessage());
                $error = 'Terjadi kendala teknis saat memproses login. Silakan coba beberapa saat lagi.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Calon Siswa - Portal PPDB BKKA</title>
    <link rel="preconnect" href="https://cdnjs.cloudflare.com" crossorigin>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        body {
            min-height: 100vh;
            background: linear-gradient(135deg, #051426 0%, #0b2a4a 60%, #154570 100%);
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
            color: #334155;
            margin: 0;
            padding: 0;
        }
        .portal-nav {
            padding: 16px 24px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .portal-logo {
            display: flex;
            align-items: center;
            gap: 12px;
            color: #fff;
            text-decoration: none;
            font-weight: 700;
            font-size: 18px;
        }
        .portal-logo img {
            height: 38px;
        }
        .portal-nav-links a {
            color: #e2e8f0;
            text-decoration: none;
            font-size: 14px;
            font-weight: 600;
            padding: 8px 14px;
            border-radius: 8px;
            transition: all 0.2s;
        }
        .portal-nav-links a:hover {
            color: #facc15;
            background: rgba(255,255,255,0.08);
        }
        .login-wrap {
            max-width: 460px;
            width: 90%;
            margin: 30px auto;
            background: #ffffff;
            border-radius: 20px;
            box-shadow: 0 25px 60px -15px rgba(0,0,0,0.35), 0 0 0 1px rgba(255,255,255,0.2);
            overflow: hidden;
            animation: fadeIn 0.4s ease;
        }
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(12px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .login-header {
            background: linear-gradient(135deg, #0b2a4a 0%, #173f67 100%);
            color: #ffffff;
            padding: 28px 24px;
            text-align: center;
            position: relative;
        }
        .login-header::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, #0284c7 0%, #facc15 50%, #10b981 100%);
        }
        .login-icon-badge {
            width: 60px;
            height: 60px;
            border-radius: 16px;
            background: rgba(250, 204, 21, 0.15);
            color: #facc15;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 26px;
            margin-bottom: 12px;
            border: 2px solid rgba(250, 204, 21, 0.3);
        }
        .login-header h2 {
            margin: 0 0 6px;
            font-size: 20px;
            font-weight: 700;
        }
        .login-header p {
            margin: 0;
            font-size: 13.5px;
            color: #cbd5e1;
        }
        .login-body {
            padding: 30px 28px;
        }
        .form-group {
            margin-bottom: 18px;
        }
        .form-label {
            display: block;
            font-size: 13px;
            font-weight: 600;
            color: #1e293b;
            margin-bottom: 7px;
        }
        .input-group {
            position: relative;
            display: flex;
            align-items: center;
        }
        .input-icon {
            position: absolute;
            left: 14px;
            color: #94a3b8;
            font-size: 15px;
            pointer-events: none;
        }
        .form-control {
            width: 100%;
            padding: 12px 14px 12px 42px;
            border: 1.5px solid #cbd5e1;
            border-radius: 10px;
            font-size: 14.5px;
            outline: none;
            transition: all 0.2s;
            box-sizing: border-box;
        }
        .form-control:focus {
            border-color: #0284c7;
            box-shadow: 0 0 0 3.5px rgba(2, 132, 199, 0.15);
        }
        .btn-submit {
            width: 100%;
            padding: 13px;
            background: linear-gradient(135deg, #0b2a4a 0%, #173f67 100%);
            color: #ffffff;
            border: none;
            border-radius: 10px;
            font-size: 15px;
            font-weight: 700;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 9px;
            transition: all 0.2s;
            box-shadow: 0 4px 12px rgba(11, 42, 74, 0.25);
        }
        .btn-submit:hover {
            transform: translateY(-1px);
            box-shadow: 0 6px 18px rgba(11, 42, 74, 0.35);
            background: linear-gradient(135deg, #081d33 0%, #0f3050 100%);
        }
        .alert-error {
            background: #fef2f2;
            border-left: 4px solid #ef4444;
            color: #991b1b;
            padding: 12px 16px;
            border-radius: 8px;
            font-size: 13.5px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .login-footer-actions {
            margin-top: 22px;
            padding-top: 20px;
            border-top: 1px dashed #e2e8f0;
            text-align: center;
            font-size: 13.5px;
            color: #64748b;
        }
        .login-footer-actions a {
            color: #0284c7;
            font-weight: 600;
            text-decoration: none;
        }
        .login-footer-actions a:hover {
            text-decoration: underline;
        }
        .help-box {
            margin-top: 18px;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            padding: 12px 14px;
            font-size: 12.5px;
            color: #64748b;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
        }
        .portal-footer {
            text-align: center;
            padding: 20px;
            color: #94a3b8;
            font-size: 13px;
        }
    </style>
</head>
<body>

    <header class="portal-nav">
        <a href="./" class="portal-logo">
            <img src="https://smk.bhinakaryakaranganyar.sch.id/wp-content/uploads/2023/04/LogoDesktopDark-1.png" alt="Logo BKKA">
            <span>SMK Bhina Karya</span>
        </a>
        <nav class="portal-nav-links">
            <a href="./"><i class="fas fa-house"></i> Beranda</a>
            <a href="cek-status"><i class="fas fa-magnifying-glass"></i> Cek Status</a>
            <a href="ppdb" style="color:#facc15;"><i class="fas fa-user-plus"></i> Daftar PPDB</a>
        </nav>
    </header>

    <div class="login-wrap">
        <div class="login-header">
            <div class="login-icon-badge">
                <i class="fas fa-user-graduate"></i>
            </div>
            <h2>Portal Siswa PPDB</h2>
            <p>Masuk untuk mengelola data, unggah ulang berkas & cetak kartu</p>
        </div>

        <div class="login-body">
            <?php if (!empty($error)): ?>
                <div class="alert-error">
                    <i class="fas fa-triangle-exclamation" style="font-size:16px;"></i>
                    <div><?= htmlspecialchars($error) ?></div>
                </div>
            <?php endif; ?>

            <form method="POST" action="">
                <?=csrf_field()?>
                <div class="form-group">
                    <label class="form-label">Nomor Registrasi atau NISN</label>
                    <div class="input-group">
                        <i class="fas fa-id-card input-icon"></i>
                        <input type="text" name="identifier" class="form-control" placeholder="Contoh: BKKA-2026-XXXX atau 0071234567" value="<?= htmlspecialchars($identifier) ?>" required autofocus>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Kata Sandi / Password</label>
                    <div class="input-group">
                        <i class="fas fa-lock input-icon"></i>
                        <input type="password" name="password" id="passInput" class="form-control" placeholder="Password yang dibuat saat pendaftaran" required>
                        <i class="fas fa-eye" id="togglePass" style="position:absolute; right:14px; color:#94a3b8; cursor:pointer;" title="Lihat Password"></i>
                    </div>
                </div>

                <button type="submit" class="btn-submit">
                    <i class="fas fa-arrow-right-to-bracket"></i>
                    <span>Masuk ke Akun Siswa</span>
                </button>
            </form>

            <div class="help-box">
                <div>
                    <i class="fas fa-circle-question" style="color:#0284c7; margin-right:4px;"></i>
                    Lupa password pendaftaran?
                </div>
                <a href="https://wa.me/6281280759980?text=Halo%20Panitia%20PPDB%20SMK%20Bhina%20Karya,%20saya%20lupa%20password%20akun%20pendaftaran%20saya" target="_blank" style="color:#10b981; font-weight:700; text-decoration:none;">
                    <i class="fab fa-whatsapp"></i> Bantuan WA
                </a>
            </div>

            <div class="login-footer-actions">
                Belum mendaftar PPDB? <a href="ppdb">Daftar Sekarang Di Sini</a>
                <br><br>
                Hanya ingin cek status verifikasi? <a href="cek-status">Cek Status Tanpa Login</a>
            </div>
        </div>
    </div>

    <footer class="portal-footer">
        &copy; <?= date('Y') ?> SMK Bhina Karya Karanganyar &bull; Sistem Informasi PPDB
    </footer>

    <script>
        const togglePass = document.getElementById('togglePass');
        const passInput = document.getElementById('passInput');
        if (togglePass && passInput) {
            togglePass.addEventListener('click', function() {
                const type = passInput.getAttribute('type') === 'password' ? 'text' : 'password';
                passInput.setAttribute('type', type);
                this.classList.toggle('fa-eye');
                this.classList.toggle('fa-eye-slash');
            });
        }
    </script>
</body>
</html>
