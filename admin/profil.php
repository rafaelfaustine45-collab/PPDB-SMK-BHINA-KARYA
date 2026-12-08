<?php
require_once __DIR__ . '/admin_header.php';

$current_user_id = (int)($_SESSION['admin_id'] ?? 0);
$msg_success = '';
$msg_error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_validate();
    $action = clean_str($_POST['action'] ?? '');

    if ($action === 'update_profile') {
        try {
            $nama = trim($_POST['nama'] ?? '');
            $username = trim($_POST['username'] ?? '');

            if ($nama === '' || $username === '') {
                throw new Exception("Nama dan username tidak boleh kosong.");
            }

            // Check username duplicate for other users
            $chk = $pdo->prepare("SELECT id_user FROM users WHERE username = ? AND id_user != ?");
            $chk->execute([$username, $current_user_id]);
            if ($chk->fetch()) {
                throw new Exception("Username '$username' sudah dipakai oleh pengguna lain.");
            }

            $up = $pdo->prepare("UPDATE users SET nama = ?, username = ? WHERE id_user = ?");
            $up->execute([$nama, $username, $current_user_id]);

            $_SESSION['admin_nama'] = $nama;
            $_SESSION['admin_username'] = $username;
            $msg_success = "Profil Anda berhasil diperbarui!";
        } catch (Throwable $e) {
            $msg_error = $e->getMessage();
        }
    }

    if ($action === 'change_password') {
        try {
            $old_pass = $_POST['old_password'] ?? '';
            $new_pass = $_POST['new_password'] ?? '';
            $confirm_pass = $_POST['confirm_password'] ?? '';

            if (strlen($new_pass) < 6) {
                throw new Exception("Password baru minimal 6 karakter.");
            }
            if ($new_pass !== $confirm_pass) {
                throw new Exception("Konfirmasi password baru tidak cocok.");
            }

            $stmt = $pdo->prepare("SELECT password FROM users WHERE id_user = ?");
            $stmt->execute([$current_user_id]);
            $u = $stmt->fetch();

            if (!password_verify($old_pass, $u['password'])) {
                // Check legacy MD5 just in case
                if (!hash_equals($u['password'], md5($old_pass))) {
                    throw new Exception("Password saat ini (lama) yang Anda masukkan salah.");
                }
            }

            $newHash = password_hash($new_pass, PASSWORD_DEFAULT);
            $up = $pdo->prepare("UPDATE users SET password = ? WHERE id_user = ?");
            $up->execute([$newHash, $current_user_id]);

            $msg_success = "Kata sandi Anda berhasil diperbarui!";
        } catch (Throwable $e) {
            $msg_error = $e->getMessage();
        }
    }
}

// Fetch fresh user data
$stmt = $pdo->prepare("SELECT * FROM users WHERE id_user = ?");
$stmt->execute([$current_user_id]);
$curUser = $stmt->fetch();

render_admin_layout_start('profil', 'Profil Pengelola', ['Profil Akun' => '']);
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
        <h1>Profil Akun Pengelola</h1>
        <p>Kelola identitas akun dan keamanan kata sandi Anda.</p>
    </div>
    <a href="users" class="topbar-btn">
        <i class="fas fa-arrow-left"></i>
        <span>Manajemen Pengguna</span>
    </a>
</div>

<div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(320px, 1fr)); gap:24px;">
    <!-- CARD PROFIL -->
    <div class="admin-card">
        <div class="admin-card-header">
            <h3><i class="fas fa-user-pen"></i> Informasi Akun</h3>
        </div>
        <form method="POST" action="">
            <?=csrf_field()?>
            <input type="hidden" name="action" value="update_profile">

            <div style="margin-bottom:16px;">
                <label style="display:block; font-size:13px; font-weight:600; color:#334155; margin-bottom:6px;">Nama Lengkap</label>
                <input type="text" name="nama" value="<?= h($curUser['nama']) ?>" required style="width:100%; padding:11px 14px; border:1.5px solid #cbd5e1; border-radius:9px; box-sizing:border-box;">
            </div>

            <div style="margin-bottom:16px;">
                <label style="display:block; font-size:13px; font-weight:600; color:#334155; margin-bottom:6px;">Username</label>
                <input type="text" name="username" value="<?= h($curUser['username']) ?>" required style="width:100%; padding:11px 14px; border:1.5px solid #cbd5e1; border-radius:9px; box-sizing:border-box;">
            </div>

            <div style="margin-bottom:24px;">
                <label style="display:block; font-size:13px; font-weight:600; color:#334155; margin-bottom:6px;">Peran (Role)</label>
                <input type="text" value="<?= ucfirst(h($curUser['role'])) ?>" disabled style="width:100%; padding:11px 14px; border:1.5px solid #cbd5e1; border-radius:9px; background:#f1f5f9; cursor:not-allowed; box-sizing:border-box;">
            </div>

            <button type="submit" class="topbar-btn primary">
                <i class="fas fa-floppy-disk"></i>
                <span>Simpan Profil</span>
            </button>
        </form>
    </div>

    <!-- CARD GANTI PASSWORD -->
    <div class="admin-card">
        <div class="admin-card-header">
            <h3><i class="fas fa-shield-halved"></i> Perbarui Kata Sandi</h3>
        </div>
        <form method="POST" action="">
            <?=csrf_field()?>
            <input type="hidden" name="action" value="change_password">

            <div style="margin-bottom:16px;">
                <label style="display:block; font-size:13px; font-weight:600; color:#334155; margin-bottom:6px;">Password Lama</label>
                <input type="password" name="old_password" required placeholder="Masukkan password saat ini" style="width:100%; padding:11px 14px; border:1.5px solid #cbd5e1; border-radius:9px; box-sizing:border-box;">
            </div>

            <div style="margin-bottom:16px;">
                <label style="display:block; font-size:13px; font-weight:600; color:#334155; margin-bottom:6px;">Password Baru</label>
                <input type="password" name="new_password" required minlength="6" placeholder="Minimal 6 karakter" style="width:100%; padding:11px 14px; border:1.5px solid #cbd5e1; border-radius:9px; box-sizing:border-box;">
            </div>

            <div style="margin-bottom:24px;">
                <label style="display:block; font-size:13px; font-weight:600; color:#334155; margin-bottom:6px;">Konfirmasi Password Baru</label>
                <input type="password" name="confirm_password" required minlength="6" placeholder="Ulangi password baru" style="width:100%; padding:11px 14px; border:1.5px solid #cbd5e1; border-radius:9px; box-sizing:border-box;">
            </div>

            <button type="submit" class="topbar-btn gold">
                <i class="fas fa-key"></i>
                <span>Ubah Password</span>
            </button>
        </form>
    </div>
</div>

<?php
render_admin_layout_end();
?>
