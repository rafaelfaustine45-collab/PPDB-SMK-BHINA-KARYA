<?php
/**
 * Router & Entry Point - SMK Bhina Karya Karanganyar
 * Mendukung Clean URL / Pretty URLs untuk seluruh halaman
 */

$route = $_GET['route'] ?? '';

// Jika tidak ada query param route, deteksi dari REQUEST_URI
if ($route === '') {
    $requestUri = $_SERVER['REQUEST_URI'] ?? '/';
    $path = parse_url($requestUri, PHP_URL_PATH);
    
    // Hilangkan folder path jika di dalam subfolder (misal /web_PPDB_sekolah/)
    $scriptDir = dirname($_SERVER['SCRIPT_NAME']);
    if ($scriptDir !== '/' && $scriptDir !== '\\' && strpos($path, $scriptDir) === 0) {
        $path = substr($path, strlen($scriptDir));
    }
    $route = trim($path, '/');
}

// Peta routing Clean URL
$routes = [
    '' => 'frontend/index.html',
    'beranda' => 'frontend/index.html',
    'profil' => 'frontend/profil.html',
    'jurusan' => 'frontend/jurusan.html',
    'prestasi' => 'frontend/prestasi.html',
    'fasilitas' => 'frontend/fasilitas.php',
    'produk' => 'frontend/produk.php',
    'bkk' => 'frontend/bkk.php',
    'kontak' => 'frontend/kontak.html',
    
    // Calon Siswa & SPMB
    'ppdb' => 'backend/ppdb.php',
    'daftar' => 'backend/ppdb.php',
    'cek-status' => 'backend/cek_status.php',
    'cek_status' => 'backend/cek_status.php',
    'login-siswa' => 'backend/login_siswa.php',
    'login_siswa' => 'backend/login_siswa.php',
    'portal-siswa' => 'backend/login_siswa.php',
    'dashboard-siswa' => 'backend/dashboard_siswa.php',
    'dashboard_siswa' => 'backend/dashboard_siswa.php',
    'cetak-bukti' => 'backend/cetak_bukti.php',
    'cetak_bukti' => 'backend/cetak_bukti.php',
    'logout-siswa' => 'backend/logout_siswa.php',
    'logout_siswa' => 'backend/logout_siswa.php',
    'proses-pesanan' => 'backend/proses_pesanan.php',

    // Admin & Pengelola
    'login' => 'backend/login.php',
    'admin-login' => 'backend/login.php',
    'admin/login' => 'backend/login.php',
    'admin' => 'admin/admin_dashboard.php',
    'admin/dashboard' => 'admin/admin_dashboard.php',
    'admin/data-pendaftar' => 'admin/data_pendaftar.php',
    'admin/pendaftar' => 'admin/data_pendaftar.php',
    'admin/detail-pendaftar' => 'admin/detail_pendaftar.php',
    'admin/edit-pendaftar' => 'admin/edit_pendaftar.php',
    'admin/hapus-pendaftar' => 'admin/hapus_pendaftar.php',
    'admin/cetak-rekap' => 'admin/cetak_rekap.php',
    'admin/pengaturan' => 'admin/pengaturan.php',
    'admin/kuota' => 'admin/pengaturan.php',
    'admin/fasilitas' => 'admin/fasilitas.php',
    'admin/kelola-fasilitas' => 'admin/fasilitas.php',
    'admin/produk' => 'admin/produk.php',
    'admin/kelola-produk' => 'admin/produk.php',
    'admin/bkk' => 'admin/bkk.php',
    'admin/kelola-bkk' => 'admin/bkk.php',
    'admin/pelamar-bkk' => 'admin/bkk.php',
    'admin/data-pesanan' => 'admin/data_pesanan.php',
    'admin/pesanan' => 'admin/data_pesanan.php',
    'admin/users' => 'admin/users.php',
    'admin/profil' => 'admin/profil.php',
    'admin/logout' => 'admin/logout.php',
    'admin/export-pendaftar' => 'admin/export_pendaftar.php',
    'admin/export-pesanan' => 'admin/export_pesanan.php',
];

// Cari target file
$target = $routes[$route] ?? null;

if ($target) {
    $fullPath = __DIR__ . '/' . $target;
    if (file_exists($fullPath)) {
        if (substr($target, -5) === '.html') {
            readfile($fullPath);
            exit;
        } else {
            require $fullPath;
            exit;
        }
    }
}

// Fallback 404 jika rute tidak ditemukan
http_response_code(404);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>404 - Halaman Tidak Ditemukan | SMK Bhina Karya Karanganyar</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        body { min-height: 100vh; display: flex; align-items: center; justify-content: center; background: #0b2a4a; font-family: 'Segoe UI', system-ui, sans-serif; color: #fff; margin: 0; padding: 20px; box-sizing: border-box; }
        .error-card { background: rgba(255, 255, 255, 0.05); backdrop-filter: blur(10px); border: 1px solid rgba(255, 255, 255, 0.15); border-radius: 20px; padding: 40px 30px; max-width: 500px; text-align: center; box-shadow: 0 20px 40px rgba(0,0,0,0.3); }
        .error-code { font-size: 72px; font-weight: 900; color: #facc15; margin: 0 0 10px; line-height: 1; }
        .error-title { font-size: 22px; font-weight: 700; margin-bottom: 12px; }
        .error-desc { font-size: 14px; color: #cbd5e1; line-height: 1.6; margin-bottom: 25px; }
        .btn-home { display: inline-flex; align-items: center; gap: 8px; background: #facc15; color: #0b2a4a; padding: 12px 24px; border-radius: 10px; font-weight: 700; text-decoration: none; transition: 0.2s; }
        .btn-home:hover { background: #eab308; transform: translateY(-2px); }
    </style>
</head>
<body>
    <div class="error-card">
        <div class="error-code">404</div>
        <div class="error-title">Halaman Tidak Ditemukan</div>
        <div class="error-desc">Halaman yang Anda tuju tidak tersedia atau tautan telah dipindahkan ke alamat baru yang lebih rapi.</div>
        <a href="./" class="btn-home"><i class="fas fa-house"></i> Kembali ke Beranda</a>
    </div>
</body>
</html>
