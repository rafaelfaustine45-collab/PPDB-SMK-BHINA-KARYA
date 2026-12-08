<?php
/**
 * Utilitas Pemeriksaan & Sinkronisasi Akun Pengelola (Admin & Operator)
 * SMK Bhina Karya Karanganyar
 */
require_once dirname(__DIR__) . '/config/database.php';
init_secure_session();

$msg = '';
$msg_type = 'info';

// Proses Aksi
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // Otomatis pastikan semua akun role admin
    try {
        $pdo->exec("UPDATE users SET role = 'admin' WHERE role = 'operator'");
    } catch (Throwable $e) {}

    if ($action === 'sync_admin') {
        $hash = password_hash('admin123', PASSWORD_DEFAULT);
        $check = $pdo->prepare("SELECT id_user FROM users WHERE username = 'admin'");
        $check->execute();
        $exists = $check->fetch();

        if ($exists) {
            $stmt = $pdo->prepare("UPDATE users SET password = ?, role = 'admin', nama = 'Administrator' WHERE username = 'admin'");
            $stmt->execute([$hash]);
            $msg = "Akun <strong>admin</strong> berhasil diperbarui! Password disetel ke <code>admin123</code>.";
        } else {
            $stmt = $pdo->prepare("INSERT INTO users (username, password, nama, role, created_at) VALUES ('admin', ?, 'Administrator', 'admin', NOW())");
            $stmt->execute([$hash]);
            $msg = "Akun baru <strong>admin</strong> berhasil dibuat! Password: <code>admin123</code> (Role: Admin).";
        }
        clear_rate_limit('login_admin');
        $msg_type = 'success';
    }

    if ($action === 'clear_lock') {
        clear_rate_limit('login_admin');
        $msg = "Kunci rate limiting percobaan login berhasil dihapus! Anda dapat mencoba login kembali sekarang.";
        $msg_type = 'success';
    }
}

// Ambil semua pengguna di database
$users = [];
try {
    $users = $pdo->query("SELECT id_user, username, nama, role, created_at FROM users ORDER BY role ASC, id_user ASC")->fetchAll();
} catch (Throwable $e) {
    $msg = "Gagal mengambil data dari tabel users: " . $e->getMessage();
    $msg_type = 'error';
}

$loginUrl = app_base_url() . '/login';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pemeriksaan Akun Pengelola - PPDB BKKA</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
            background: #091e36;
            color: #f1f5f9;
            min-height: 100vh;
            padding: 40px 20px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .card {
            background: #0f2c4d;
            border: 1px solid rgba(255,255,255,0.1);
            border-radius: 16px;
            max-width: 760px;
            width: 100%;
            padding: 32px;
            box-shadow: 0 25px 50px rgba(0,0,0,0.4);
        }
        h1 { font-size: 22px; color: #facc15; margin-bottom: 6px; display: flex; align-items: center; gap: 10px; }
        p.subtitle { color: #94a3b8; font-size: 14px; margin-bottom: 24px; }
        .alert {
            padding: 14px 18px;
            border-radius: 10px;
            font-size: 14px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .alert-success { background: rgba(34, 197, 94, 0.15); border: 1px solid #22c55e; color: #86efac; }
        .alert-error { background: rgba(239, 68, 68, 0.15); border: 1px solid #ef4444; color: #fca5a5; }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 24px;
            background: rgba(5, 20, 38, 0.6);
            border-radius: 10px;
            overflow: hidden;
        }
        th, td {
            padding: 12px 16px;
            text-align: left;
            font-size: 14px;
            border-bottom: 1px solid rgba(255,255,255,0.06);
        }
        th { background: rgba(0,0,0,0.25); color: #94a3b8; font-weight: 600; text-transform: uppercase; font-size: 12px; }
        code { background: rgba(250, 204, 21, 0.15); color: #fde047; padding: 3px 8px; border-radius: 6px; font-size: 13px; }
        .badge {
            display: inline-block;
            padding: 3px 10px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
        }
        .badge-admin { background: #facc15; color: #0f172a; }
        .badge-op { background: #38bdf8; color: #0f172a; }
        .actions-box {
            background: rgba(255,255,255,0.03);
            border: 1px solid rgba(255,255,255,0.08);
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 24px;
        }
        .actions-box h3 { font-size: 15px; margin-bottom: 12px; color: #e2e8f0; }
        .btn-group { display: flex; flex-wrap: wrap; gap: 10px; }
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 10px 18px;
            border-radius: 8px;
            border: none;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            transition: all 0.2s;
        }
        .btn-gold { background: #facc15; color: #0f172a; }
        .btn-gold:hover { background: #eab308; }
        .btn-blue { background: #0284c7; color: #ffffff; }
        .btn-blue:hover { background: #0369a1; }
        .btn-outline { background: transparent; border: 1px solid #475569; color: #cbd5e1; }
        .btn-outline:hover { background: rgba(255,255,255,0.05); color: #fff; }
        .footer-nav {
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-top: 1px solid rgba(255,255,255,0.08);
            padding-top: 18px;
            font-size: 13px;
            color: #94a3b8;
        }
    </style>
</head>
<body>

<div class="card">
    <h1><i class="fas fa-users-gear"></i> Daftar Akun Pengelola di Database</h1>
    <p class="subtitle">Halaman ini membaca langsung tabel <code>users</code> pada database MySQL <code>web_ppdb_sekolah</code>.</p>

    <?php if ($msg): ?>
        <div class="alert alert-<?=$msg_type?>">
            <i class="fas fa-<?= $msg_type === 'success' ? 'circle-check' : 'triangle-exclamation' ?>"></i>
            <div><?=$msg?></div>
        </div>
    <?php endif; ?>

    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Username</th>
                <th>Nama Lengkap</th>
                <th>Role</th>
                <th>Waktu Dibuat</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($users)): ?>
                <tr>
                    <td colspan="5" style="text-align:center; color:#94a3b8; padding:24px;">
                        <em>Tidak ada akun yang ditemukan di tabel <code>users</code>. Silakan klik tombol buat akun di bawah.</em>
                    </td>
                </tr>
            <?php else: ?>
                <?php foreach ($users as $u): ?>
                    <tr>
                        <td>#<?= htmlspecialchars($u['id_user']) ?></td>
                        <td><code><?= htmlspecialchars($u['username']) ?></code></td>
                        <td><strong><?= htmlspecialchars($u['nama']) ?></strong></td>
                        <td>
                            <span class="badge badge-<?= $u['role'] === 'admin' ? 'admin' : 'op' ?>">
                                <?= htmlspecialchars($u['role']) ?>
                            </span>
                        </td>
                        <td style="color:#94a3b8; font-size:12px;">
                            <?= !empty($u['created_at']) ? date('d M Y, H:i', strtotime($u['created_at'])) : '-' ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>

    <div class="actions-box">
        <h3><i class="fas fa-wrench"></i> Tindakan Cepat (1-Klik Sinkronisasi Administrator)</h3>
        <p style="font-size:13px; color:#94a3b8; margin-bottom:14px;">Jika akun admin belum ada atau password salah, klik tombol di bawah untuk membuat atau menyetel ulang password administrator secara instan:</p>
        <div class="btn-group">
            <form method="POST" style="display:inline;">
                <input type="hidden" name="action" value="sync_admin">
                <button type="submit" class="btn btn-gold">
                    <i class="fas fa-shield-halved"></i> Setel Ulang / Buat Akun <code>admin</code> (Password: <code>admin123</code>)
                </button>
            </form>

            <form method="POST" style="display:inline;">
                <input type="hidden" name="action" value="clear_lock">
                <button type="submit" class="btn btn-outline" title="Buka kunci jika terkunci akibat salah input password 5x">
                    <i class="fas fa-lock-open"></i> Buka Kunci Percobaan Login
                </button>
            </form>
        </div>
    </div>

    <div class="footer-nav">
        <span>PPDB SMK Bhina Karya Karanganyar</span>
        <a href="<?=$loginUrl?>" class="btn btn-gold" style="padding:8px 16px; font-size:13px;">
            <i class="fas fa-arrow-right-to-bracket"></i> Buka Halaman Login
        </a>
    </div>
</div>

</body>
</html>
