<?php
require_once dirname(__DIR__) . '/config/database.php';
init_secure_session();

$adminDashboardUrl = app_base_url() . '/admin/dashboard';

if (!empty($_SESSION['admin_id'])) {
    header('Location: ' . $adminDashboardUrl);
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_validate();

    // Cek Rate Limiting (Maksimal 5x gagal berturut-turut dalam 5 menit)
    $rate = check_rate_limit('login_admin', 5, 300);
    if (!$rate['allowed']) {
        $menit = ceil($rate['wait_seconds'] / 60);
        $error = "Terlalu banyak percobaan login gagal. Demi keamanan, akun dikunci sementara selama {$menit} menit.";
    } else {
        $username = clean_str($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';

        if ($username === '' || $password === '') {
            $error = 'Username dan password wajib diisi.';
        } else {
            $stmt = $pdo->prepare("SELECT id_user, username, password, nama, role FROM users WHERE username = ? LIMIT 1");
            $stmt->execute([$username]);
            $user = $stmt->fetch();

            if ($user) {
                $valid = password_verify($password, $user['password']);

                // Dukungan untuk hash MD5 lama. Setelah berhasil login, otomatis di-upgrade ke password_hash().
                if (!$valid && preg_match('/^[a-f0-9]{32}$/i', $user['password'])) {
                    $legacyHash = md5($password);
                    $valid = hash_equals($user['password'], $legacyHash);
                    if ($valid) {
                        $newHash = password_hash($password, PASSWORD_DEFAULT);
                        $update = $pdo->prepare("UPDATE users SET password = ? WHERE id_user = ?");
                        $update->execute([$newHash, $user['id_user']]);
                    }
                }

                if ($valid) {
                    clear_rate_limit('login_admin');
                    session_regenerate_id(true);
                    $_SESSION['admin_id'] = $user['id_user'];
                    $_SESSION['admin_username'] = $user['username'];
                    $_SESSION['admin_nama'] = $user['nama'];
                    $_SESSION['admin_role'] = 'Administrator';
                    header('Location: ' . $adminDashboardUrl);
                    exit;
                }
            }

            record_rate_limit_failure('login_admin', 5, 300);
            $error = 'Username atau password salah.';
        }
    }
}
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Login Pengelola - PPDB BKKA</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
            background: linear-gradient(135deg, #051426 0%, #0b2a4a 50%, #123e66 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
            position: relative;
            overflow-x: hidden;
        }
        body::before {
            content: '';
            position: absolute;
            top: -20%;
            right: -10%;
            width: 500px;
            height: 500px;
            background: radial-gradient(circle, rgba(250, 204, 21, 0.12) 0%, transparent 70%);
            border-radius: 50%;
            pointer-events: none;
        }
        body::after {
            content: '';
            position: absolute;
            bottom: -20%;
            left: -10%;
            width: 450px;
            height: 450px;
            background: radial-gradient(circle, rgba(14, 165, 233, 0.12) 0%, transparent 70%);
            border-radius: 50%;
            pointer-events: none;
        }
        .login-card {
            width: 100%;
            max-width: 420px;
            background: rgba(255, 255, 255, 0.98);
            border-radius: 24px;
            padding: 40px 36px;
            box-shadow: 0 25px 60px rgba(0, 0, 0, 0.35);
            position: relative;
            z-index: 1;
            border: 1px solid rgba(255, 255, 255, 0.5);
        }
        .logo-wrap {
            text-align: center;
            margin-bottom: 28px;
        }
        .logo-icon {
            width: 68px;
            height: 68px;
            border-radius: 20px;
            background: linear-gradient(135deg, #0b2a4a 0%, #163d66 100%);
            color: #facc15;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 28px;
            margin: 0 auto 16px;
            box-shadow: 0 10px 22px rgba(11, 42, 74, 0.28);
        }
        .logo-wrap h1 {
            font-size: 24px;
            font-weight: 800;
            color: #0b2a4a;
            margin: 0;
            letter-spacing: 0.5px;
        }
        .logo-wrap h1 span {
            color: #facc15;
        }
        .logo-wrap p {
            color: #64748b;
            font-size: 13.5px;
            margin-top: 6px;
            font-weight: 500;
        }
        .alert-error {
            padding: 12px 16px;
            border-radius: 12px;
            background: #fef2f2;
            color: #991b1b;
            border: 1px solid rgba(239, 68, 68, 0.2);
            margin-bottom: 22px;
            font-size: 13.5px;
            display: flex;
            align-items: center;
            gap: 10px;
            font-weight: 600;
        }
        .input-group {
            margin-bottom: 18px;
        }
        .input-group label {
            display: block;
            font-weight: 700;
            color: #334155;
            font-size: 13px;
            margin-bottom: 7px;
        }
        .input-field-wrap {
            position: relative;
            display: flex;
            align-items: center;
        }
        .input-field-wrap i.prefix-icon {
            position: absolute;
            left: 14px;
            color: #94a3b8;
            font-size: 15px;
            pointer-events: none;
        }
        .input-field-wrap input {
            width: 100%;
            padding: 13px 40px 13px 40px;
            border: 1px solid #d8e0e8;
            border-radius: 12px;
            outline: none;
            font-size: 14.5px;
            color: #1e293b;
            background: #ffffff;
            transition: all 0.2s ease;
        }
        .input-field-wrap input:focus {
            border-color: #0b2a4a;
            box-shadow: 0 0 0 3.5px rgba(11, 42, 74, 0.08);
        }
        .toggle-pwd {
            position: absolute;
            right: 14px;
            background: transparent;
            border: none;
            color: #94a3b8;
            cursor: pointer;
            font-size: 15px;
            padding: 4px;
            transition: color 0.2s;
        }
        .toggle-pwd:hover {
            color: #0b2a4a;
        }
        .login-submit-btn {
            width: 100%;
            border: 0;
            border-radius: 12px;
            padding: 14px;
            background: linear-gradient(135deg, #0b2a4a 0%, #163d66 100%);
            color: #ffffff;
            font-weight: 700;
            font-size: 15px;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            margin-top: 10px;
            transition: all 0.25s ease;
            box-shadow: 0 8px 20px rgba(11, 42, 74, 0.25);
        }
        .login-submit-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 12px 26px rgba(11, 42, 74, 0.35);
            background: linear-gradient(135deg, #0e345c 0%, #1d4d80 100%);
        }
        .back-link {
            text-align: center;
            margin-top: 22px;
        }
        .back-link a {
            color: #0b2a4a;
            text-decoration: none;
            font-size: 13.5px;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.2s;
        }
        .back-link a:hover {
            color: #f59e0b;
            transform: translateX(-3px);
        }
        .bottom-hint {
            margin-top: 20px;
            padding: 12px 14px;
            background: #f8fafc;
            border-radius: 12px;
            border: 1px solid #edf2f7;
            font-size: 12px;
            color: #64748b;
            text-align: center;
            line-height: 1.5;
        }
    </style>
</head>
<body>
    <div class="login-card">
        <div class="logo-wrap">
            <div class="logo-icon">
                <i class="fas fa-shield-halved"></i>
            </div>
            <h1>BKKA<span>+</span></h1>
            <p>Portal Pengelola PPDB Sekolah</p>
        </div>

        <?php if ($error): ?>
        <div class="alert-error">
            <i class="fas fa-circle-exclamation"></i>
            <span><?=htmlspecialchars($error)?></span>
        </div>
        <?php endif; ?>

        <form method="post" autocomplete="on">
            <?=csrf_field()?>
            <div class="input-group">
                <label for="username">Username</label>
                <div class="input-field-wrap">
                    <i class="fas fa-user prefix-icon"></i>
                    <input id="username" name="username" type="text" autocomplete="username" placeholder="Masukkan username" required>
                </div>
            </div>

            <div class="input-group">
                <label for="password">Password</label>
                <div class="input-field-wrap">
                    <i class="fas fa-lock prefix-icon"></i>
                    <input id="password" name="password" type="password" autocomplete="current-password" placeholder="Masukkan password" required>
                    <button type="button" class="toggle-pwd" id="togglePwd" aria-label="Toggle password">
                        <i class="fas fa-eye" id="toggleIcon"></i>
                    </button>
                </div>
            </div>

            <button class="login-submit-btn" type="submit">
                <i class="fas fa-right-to-bracket"></i>
                <span>Masuk ke Dashboard</span>
            </button>
        </form>

        <div class="back-link">
            <a href="./">
                <i class="fas fa-arrow-left"></i>
                <span>Kembali ke Website Utama</span>
            </a>
        </div>

        <div class="bottom-hint">
            Halaman ini diperuntukkan bagi panitia dan Administrator PPDB SMK Bhina Karya Karanganyar.
        </div>
    </div>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const toggleBtn = document.getElementById('togglePwd');
        const pwdInput = document.getElementById('password');
        const icon = document.getElementById('toggleIcon');

        if (toggleBtn && pwdInput && icon) {
            toggleBtn.addEventListener('click', function() {
                if (pwdInput.type === 'password') {
                    pwdInput.type = 'text';
                    icon.classList.remove('fa-eye');
                    icon.classList.add('fa-eye-slash');
                } else {
                    pwdInput.type = 'password';
                    icon.classList.remove('fa-eye-slash');
                    icon.classList.add('fa-eye');
                }
            });
        }
    });
    </script>
</body>
</html>
