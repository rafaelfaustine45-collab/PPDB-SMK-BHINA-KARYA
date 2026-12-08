<?php
require_once __DIR__ . '/admin_header.php';

// Otomatis migrasi level operator: Semua pengguna memiliki hak akses Administrator penuh
try {
    $pdo->exec("UPDATE users SET role = 'admin' WHERE role = 'operator'");
} catch (Throwable $e) {}

$current_user_id = (int)($_SESSION['admin_id'] ?? 0);
$_SESSION['admin_role'] = 'Administrator';

$msg_success = '';
$msg_error = '';

// Handle Actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_validate();
    $action = clean_str($_POST['action'] ?? '');

    // Action 1: Tambah User Baru
    if ($action === 'tambah_user') {
        try {
            $username = trim($_POST['username'] ?? '');
            $nama = trim($_POST['nama'] ?? '');
            $password = $_POST['password'] ?? '';
            $role = 'admin'; // Semua pengguna bertindak sebagai Administrator

            if ($username === '' || $nama === '' || $password === '') {
                throw new Exception("Username, Nama Lengkap, dan Password wajib diisi.");
            }
            if (strlen($password) < 6) {
                throw new Exception("Password minimal 6 karakter.");
            }

            // Check username duplicate
            $check = $pdo->prepare("SELECT id_user FROM users WHERE username = ?");
            $check->execute([$username]);
            if ($check->fetch()) {
                throw new Exception("Username '$username' sudah digunakan. Silakan gunakan username lain.");
            }

            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO users (username, password, nama, role, created_at) VALUES (?, ?, ?, ?, NOW())");
            $stmt->execute([$username, $hash, $nama, $role]);

            $msg_success = "Pengguna Administrator '$nama' berhasil ditambahkan ke sistem!";
        } catch (Throwable $e) {
            $msg_error = $e->getMessage();
        }
    }

    // Action 2: Edit User
    if ($action === 'edit_user') {
        try {
            $id_user = (int)($_POST['id_user'] ?? 0);
            $nama = trim($_POST['nama'] ?? '');
            $new_password = $_POST['new_password'] ?? '';
            $role = 'admin';

            if ($id_user <= 0 || $nama === '') {
                throw new Exception("Data pengguna tidak valid.");
            }

            if (!empty($new_password)) {
                if (strlen($new_password) < 6) {
                    throw new Exception("Password baru minimal 6 karakter.");
                }
                $hash = password_hash($new_password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("UPDATE users SET nama = ?, role = 'admin', password = ? WHERE id_user = ?");
                $stmt->execute([$nama, $hash, $id_user]);
            } else {
                $stmt = $pdo->prepare("UPDATE users SET nama = ?, role = 'admin' WHERE id_user = ?");
                $stmt->execute([$nama, $id_user]);
            }

            // If updating currently logged in user, refresh session name
            if ($id_user === $current_user_id) {
                $_SESSION['admin_nama'] = $nama;
                $_SESSION['admin_role'] = 'Administrator';
            }

            $msg_success = "Data pengguna '$nama' berhasil diperbarui!";
        } catch (Throwable $e) {
            $msg_error = $e->getMessage();
        }
    }

    // Action 3: Hapus User
    if ($action === 'hapus_user') {
        try {
            $id_user = (int)($_POST['id_user'] ?? 0);
            if ($id_user <= 0) {
                throw new Exception("ID Pengguna tidak valid.");
            }
            if ($id_user === $current_user_id) {
                throw new Exception("Anda tidak dapat menghapus akun Anda sendiri yang sedang aktif!");
            }

            $countAdmin = (int)$pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
            if ($countAdmin <= 1) {
                throw new Exception("Tidak dapat menghapus admin terakhir. Sistem harus memiliki minimal satu Administrator.");
            }

            $target = $pdo->prepare("SELECT nama FROM users WHERE id_user = ?");
            $target->execute([$id_user]);
            $t = $target->fetch();
            if (!$t) {
                throw new Exception("Pengguna tidak ditemukan.");
            }

            $del = $pdo->prepare("DELETE FROM users WHERE id_user = ?");
            $del->execute([$id_user]);
            $msg_success = "Pengguna '{$t['nama']}' berhasil dihapus dari sistem.";
        } catch (Throwable $e) {
            $msg_error = $e->getMessage();
        }
    }
}

// Fetch all users
$users = $pdo->query("SELECT id_user, username, nama, role, created_at FROM users ORDER BY nama ASC")->fetchAll();

$topbar_action = '<button type="button" class="topbar-btn gold" onclick="openTambahModal()"><i class="fas fa-user-plus"></i> <span>Tambah Admin</span></button>';

render_admin_layout_start('users', 'Manajemen Pengguna Administrator', ['Manajemen Pengguna' => ''], $topbar_action);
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
        <h1>Manajemen Akun Administrator</h1>
        <p>Kelola seluruh akun pengelola sistem penerimaan peserta didik baru dan BLUD SMK Bhina Karya Karanganyar.</p>
    </div>
    <div style="display:flex; gap:10px;">
        <button type="button" class="topbar-btn gold" onclick="openTambahModal()">
            <i class="fas fa-user-plus"></i>
            <span>Tambah Admin Baru</span>
        </button>
        <a href="profil" class="topbar-btn primary">
            <i class="fas fa-user-gear"></i>
            <span>Profil Akun Saya</span>
        </a>
    </div>
</div>

<div class="admin-card">
    <div class="admin-card-header">
        <h3><i class="fas fa-users-gear"></i> Daftar Akun Pengelola (<?= count($users) ?> Akun Administrator)</h3>
    </div>

    <div class="table-responsive">
        <table class="admin-table">
            <thead>
                <tr>
                    <th style="width:60px;">No</th>
                    <th>Nama Lengkap</th>
                    <th>Username</th>
                    <th>Hak Akses</th>
                    <th>Waktu Dibuat</th>
                    <th style="text-align:right;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php $no = 1; foreach ($users as $u): 
                    $isSelf = ($u['id_user'] === $current_user_id);
                    $initial = strtoupper(substr($u['nama'], 0, 1));
                ?>
                <tr>
                    <td><?= $no++ ?></td>
                    <td>
                        <div class="user-meta-cell" style="display:flex; align-items:center; gap:12px;">
                            <div class="sidebar-avatar" style="width:36px; height:36px; font-size:14px; background:#0b2a4a; color:#fff; border-radius:10px; display:flex; align-items:center; justify-content:center; font-weight:700;">
                                <?= $initial ?>
                            </div>
                            <div>
                                <strong style="color:#0b2a4a; font-size:14px;"><?= h($u['nama']) ?></strong>
                                <?php if ($isSelf): ?>
                                    <span style="font-size:11px; background:#fef08a; color:#854d0e; padding:2px 6px; border-radius:4px; font-weight:700; margin-left:6px;">Anda</span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </td>
                    <td><code style="background:#f1f5f9; padding:4px 8px; border-radius:6px; font-size:13px; color:#0f172a;"><?= h($u['username']) ?></code></td>
                    <td>
                        <span class="status-badge" style="background:#fef08a; color:#854d0e; border:1px solid #facc15;">
                            <i class="fas fa-shield-halved"></i> Administrator
                        </span>
                    </td>
                    <td style="color:#64748b; font-size:13px;">
                        <?= !empty($u['created_at']) ? date('d M Y, H:i', strtotime($u['created_at'])) : '-' ?>
                    </td>
                    <td style="text-align:right;">
                        <button type="button" class="action-btn-sm" style="background:#f1f5f9; color:#0284c7; border:1px solid #cbd5e1; padding:6px 12px; border-radius:6px; cursor:pointer;" onclick='openEditModal(<?= json_encode($u) ?>)' title="Edit Pengguna">
                            <i class="fas fa-pencil"></i> Edit
                        </button>
                        <?php if (!$isSelf): ?>
                            <form method="POST" action="" style="display:inline;" onsubmit="return confirm('Apakah Anda yakin ingin menghapus akun <?= h(addslashes($u['nama'])) ?>? Tindakan ini tidak dapat dibatalkan.');">
                                <?=csrf_field()?>
                                <input type="hidden" name="action" value="hapus_user">
                                <input type="hidden" name="id_user" value="<?= $u['id_user'] ?>">
                                <button type="submit" class="action-btn-sm" style="background:#fee2e2; color:#ef4444; border:1px solid #fca5a5; padding:6px 12px; border-radius:6px; cursor:pointer;" title="Hapus Pengguna">
                                    <i class="fas fa-trash-can"></i>
                                </button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- MODAL TAMBAH USER -->
<div id="modalTambah" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.5); z-index:9999; align-items:center; justify-content:center;">
    <div style="background:#fff; border-radius:16px; max-width:480px; width:90%; padding:28px; box-shadow:0 20px 40px rgba(0,0,0,0.2); animation:pop 0.3s ease;">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:20px;">
            <h3 style="margin:0; color:#0b2a4a; font-size:18px;"><i class="fas fa-user-plus" style="color:#0284c7;"></i> Tambah Akun Administrator</h3>
            <button type="button" onclick="closeTambahModal()" style="background:none; border:none; font-size:18px; cursor:pointer; color:#64748b;">&times;</button>
        </div>
        <form method="POST" action="">
            <?=csrf_field()?>
            <input type="hidden" name="action" value="tambah_user">
            
            <div style="margin-bottom:14px;">
                <label style="display:block; font-size:13px; font-weight:600; color:#334155; margin-bottom:5px;">Nama Lengkap *</label>
                <input type="text" name="nama" required placeholder="Contoh: Budi Santoso, S.Kom" style="width:100%; padding:10px 12px; border:1.5px solid #cbd5e1; border-radius:8px; box-sizing:border-box;">
            </div>

            <div style="margin-bottom:14px;">
                <label style="display:block; font-size:13px; font-weight:600; color:#334155; margin-bottom:5px;">Username Login *</label>
                <input type="text" name="username" required placeholder="Contoh: admin_budi" style="width:100%; padding:10px 12px; border:1.5px solid #cbd5e1; border-radius:8px; box-sizing:border-box;">
            </div>

            <div style="margin-bottom:14px;">
                <label style="display:block; font-size:13px; font-weight:600; color:#334155; margin-bottom:5px;">Kata Sandi (Password) *</label>
                <input type="password" name="password" required minlength="6" placeholder="Minimal 6 karakter" style="width:100%; padding:10px 12px; border:1.5px solid #cbd5e1; border-radius:8px; box-sizing:border-box;">
            </div>

            <div style="margin-bottom:20px; padding:12px; background:#f8fafc; border:1px solid #e2e8f0; border-radius:8px; display:flex; align-items:center; gap:10px;">
                <i class="fas fa-shield-halved" style="color:#f59e0b; font-size:20px;"></i>
                <div style="font-size:12px; color:#475569;">
                    <strong>Hak Akses: Administrator Penuh</strong><br>
                    Akun baru otomatis memiliki akses penuh ke seluruh pengelolaan PPDB, Pesanan BLUD, Fasilitas, dan Pengaturan.
                </div>
            </div>

            <div style="display:flex; justify-content:flex-end; gap:10px;">
                <button type="button" onclick="closeTambahModal()" class="topbar-btn" style="background:#f1f5f9; color:#475569; border-color:#cbd5e1;">Batal</button>
                <button type="submit" class="topbar-btn primary"><i class="fas fa-check"></i> Simpan Administrator</button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL EDIT USER -->
<div id="modalEdit" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.5); z-index:9999; align-items:center; justify-content:center;">
    <div style="background:#fff; border-radius:16px; max-width:480px; width:90%; padding:28px; box-shadow:0 20px 40px rgba(0,0,0,0.2); animation:pop 0.3s ease;">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:20px;">
            <h3 style="margin:0; color:#0b2a4a; font-size:18px;"><i class="fas fa-user-pen" style="color:#0284c7;"></i> Edit Administrator</h3>
            <button type="button" onclick="closeEditModal()" style="background:none; border:none; font-size:18px; cursor:pointer; color:#64748b;">&times;</button>
        </div>
        <form method="POST" action="">
            <?=csrf_field()?>
            <input type="hidden" name="action" value="edit_user">
            <input type="hidden" name="id_user" id="edit_id_user">

            <div style="margin-bottom:14px;">
                <label style="display:block; font-size:13px; font-weight:600; color:#334155; margin-bottom:5px;">Username (Tidak dapat diubah)</label>
                <input type="text" id="edit_username" disabled style="width:100%; padding:10px 12px; border:1.5px solid #cbd5e1; border-radius:8px; background:#f1f5f9; cursor:not-allowed; box-sizing:border-box;">
            </div>

            <div style="margin-bottom:14px;">
                <label style="display:block; font-size:13px; font-weight:600; color:#334155; margin-bottom:5px;">Nama Lengkap *</label>
                <input type="text" name="nama" id="edit_nama" required style="width:100%; padding:10px 12px; border:1.5px solid #cbd5e1; border-radius:8px; box-sizing:border-box;">
            </div>

            <div style="margin-bottom:20px;">
                <label style="display:block; font-size:13px; font-weight:600; color:#334155; margin-bottom:5px;">Ganti Password (Kosongkan jika tidak ingin diubah)</label>
                <input type="password" name="new_password" minlength="6" placeholder="Masukkan password baru" style="width:100%; padding:10px 12px; border:1.5px solid #cbd5e1; border-radius:8px; box-sizing:border-box;">
            </div>

            <div style="display:flex; justify-content:flex-end; gap:10px;">
                <button type="button" onclick="closeEditModal()" class="topbar-btn" style="background:#f1f5f9; color:#475569; border-color:#cbd5e1;">Batal</button>
                <button type="submit" class="topbar-btn primary"><i class="fas fa-check"></i> Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>

<script>
function openTambahModal() {
    const m = document.getElementById('modalTambah');
    m.style.display = 'flex';
}
function closeTambahModal() {
    document.getElementById('modalTambah').style.display = 'none';
}
function openEditModal(user) {
    document.getElementById('edit_id_user').value = user.id_user;
    document.getElementById('edit_username').value = user.username;
    document.getElementById('edit_nama').value = user.nama;
    document.getElementById('modalEdit').style.display = 'flex';
}
function closeEditModal() {
    document.getElementById('modalEdit').style.display = 'none';
}
</script>

<?php
render_admin_layout_end();
?>
