<?php
require_once __DIR__ . '/admin_auth.php';

function h($v) {
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
}

function jurusan_admin($v) {
    return ['TP'=>'Teknik Pemesinan','TKR'=>'Teknik Kendaraan Ringan','PPLG'=>'PPLG (Pengembangan Perangkat Lunak & Gim)'][$v] ?? $v;
}

function status_badge($status) {
    $map = [
        'Menunggu Verifikasi' => ['class' => 'badge-pending', 'icon' => 'fa-clock'],
        'Diverifikasi' => ['class' => 'badge-verified', 'icon' => 'fa-shield-halved'],
        'Diterima' => ['class' => 'badge-accepted', 'icon' => 'fa-circle-check'],
        'Tidak Diterima' => ['class' => 'badge-rejected', 'icon' => 'fa-circle-xmark'],
    ];
    $cfg = $map[$status] ?? ['class' => 'badge-default', 'icon' => 'fa-circle-info'];
    return '<span class="status-badge ' . $cfg['class'] . '"><i class="fas ' . $cfg['icon'] . '"></i> ' . h($status) . '</span>';
}

function status_pesanan_badge($status) {
    $map = [
        'Menunggu Konfirmasi' => ['class' => 'badge-pending', 'icon' => 'fa-clock'],
        'Sedang Diproses' => ['class' => 'badge-verified', 'icon' => 'fa-screwdriver-wrench'],
        'Selesai' => ['class' => 'badge-accepted', 'icon' => 'fa-circle-check'],
        'Dibatalkan' => ['class' => 'badge-rejected', 'icon' => 'fa-circle-xmark'],
    ];
    $cfg = $map[$status] ?? ['class' => 'badge-default', 'icon' => 'fa-circle-info'];
    return '<span class="status-badge ' . $cfg['class'] . '"><i class="fas ' . $cfg['icon'] . '"></i> ' . h($status) . '</span>';
}

function render_admin_layout_start($active_page, $title, $breadcrumbs = [], $topbar_actions = '') {
    $admin_nama = $_SESSION['admin_nama'] ?? $_SESSION['admin_username'] ?? 'Administrator';
    $admin_role = 'Administrator';
    $initial = strtoupper(substr($admin_nama, 0, 1));
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?=h($title)?> - Admin PPDB BKKA</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/admin.css?v=<?= file_exists(dirname(__DIR__) . '/assets/css/admin.css') ? filemtime(dirname(__DIR__) . '/assets/css/admin.css') : '2.1' ?>">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
</head>
<body class="admin-body">

    <!-- Mobile Sidebar Backdrop Overlay -->
    <div class="sidebar-overlay" id="sidebarOverlay"></div>

    <div class="admin-app">
        <!-- SIDEBAR -->
        <aside class="admin-sidebar" id="adminSidebar">
            <div class="sidebar-header">
                <a href="dashboard" class="sidebar-brand-wrap" title="Dashboard PPDB SMK Bhina Karya Karanganyar">
                    <div class="sidebar-logo-container">
                        <img src="https://smk.bhinakaryakaranganyar.sch.id/wp-content/uploads/2023/04/LogoDesktopDark-1.png" alt="Logo SMK Bhina Karya Karanganyar" class="sidebar-logo-img">
                    </div>
                    <div class="sidebar-brand-badge">
                        <span><span class="badge-dot"></span> Panel Pengelola</span>
                        <span style="font-size:10px; color:#facc15; font-weight:700;">BKKA+</span>
                    </div>
                </a>
            </div>

            <a href="profil" class="sidebar-user" style="text-decoration:none; color:inherit; cursor:pointer;" title="Klik untuk edit profil & password">
                <div class="sidebar-avatar">
                    <?=$initial?>
                    <span class="avatar-dot"></span>
                </div>
                <div class="sidebar-user-info">
                    <h4><?=h($admin_nama)?></h4>
                    <span><?=h($admin_role)?> <i class="fas fa-gear" style="font-size:10px; margin-left:4px;"></i></span>
                </div>
            </a>

            <nav class="sidebar-nav">
                <div class="nav-group-title">Menu Utama</div>
                <a href="dashboard" class="sidebar-link <?=$active_page==='dashboard'?'active':''?>">
                    <i class="fas fa-chart-pie"></i>
                    <span>Dashboard</span>
                </a>

                <div class="nav-group-title">Pendaftaran</div>
                <a href="data-pendaftar" class="sidebar-link <?=$active_page==='pendaftar'?'active':''?>">
                    <i class="fas fa-users"></i>
                    <span>Data Pendaftar</span>
                </a>
                <a href="cetak-rekap" class="sidebar-link <?=$active_page==='rekap'?'active':''?>">
                    <i class="fas fa-file-invoice"></i>
                    <span>Rekapitulasi Resmi</span>
                </a>
                <a href="pengaturan" class="sidebar-link <?=$active_page==='pengaturan'?'active':''?>">
                    <i class="fas fa-sliders"></i>
                    <span>Kuota & Gelombang</span>
                </a>
                <a href="../ppdb" target="_blank" class="sidebar-link">
                    <i class="fas fa-user-plus"></i>
                    <span>Formulir PPDB</span>
                    <i class="fas fa-arrow-up-right-from-square" style="font-size:11px; margin-left:auto; width:auto;"></i>
                </a>

                <div class="nav-group-title">Layanan BLUD</div>
                <a href="produk" class="sidebar-link <?=$active_page==='produk'?'active':''?>">
                    <i class="fas fa-boxes-packing"></i>
                    <span>Kelola Produk</span>
                </a>
                <a href="data-pesanan" class="sidebar-link <?=$active_page==='pesanan'?'active':''?>">
                    <i class="fas fa-boxes-stacked"></i>
                    <span>Pesanan Produk</span>
                </a>
                <a href="../produk" target="_blank" class="sidebar-link">
                    <i class="fas fa-store"></i>
                    <span>Katalog & Form Produk</span>
                    <i class="fas fa-arrow-up-right-from-square" style="font-size:11px; margin-left:auto; width:auto;"></i>
                </a>

                <div class="nav-group-title">Konten & Sarana</div>
                <a href="fasilitas" class="sidebar-link <?=$active_page==='fasilitas'?'active':''?>">
                    <i class="fas fa-school"></i>
                    <span>Kelola Fasilitas</span>
                </a>
                <a href="../fasilitas" target="_blank" class="sidebar-link">
                    <i class="fas fa-building-columns"></i>
                    <span>Halaman Fasilitas</span>
                    <i class="fas fa-arrow-up-right-from-square" style="font-size:11px; margin-left:auto; width:auto;"></i>
                </a>

                <div class="nav-group-title">Bursa Kerja Khusus (BKK)</div>
                <a href="bkk" class="sidebar-link <?=$active_page==='bkk'?'active':''?>">
                    <i class="fas fa-briefcase"></i>
                    <span>Kelola BKK & Karir</span>
                </a>
                <a href="../bkk" target="_blank" class="sidebar-link">
                    <i class="fas fa-handshake"></i>
                    <span>Portal BKK Publik</span>
                    <i class="fas fa-arrow-up-right-from-square" style="font-size:11px; margin-left:auto; width:auto;"></i>
                </a>

                <div class="nav-group-title">Pengaturan Pengelola</div>
                <a href="users" class="sidebar-link <?=$active_page==='users'?'active':''?>">
                    <i class="fas fa-users-gear"></i>
                    <span>Manajemen User</span>
                </a>
                <a href="profil" class="sidebar-link <?=$active_page==='profil'?'active':''?>">
                    <i class="fas fa-user-lock"></i>
                    <span>Profil & Password</span>
                </a>

                <div class="nav-group-title">Navigasi Luar</div>
                <a href="../login-siswa" target="_blank" class="sidebar-link">
                    <i class="fas fa-user-graduate"></i>
                    <span>Portal Siswa</span>
                    <i class="fas fa-arrow-up-right-from-square" style="font-size:11px; margin-left:auto; width:auto;"></i>
                </a>
                <a href="../" target="_blank" class="sidebar-link">
                    <i class="fas fa-globe"></i>
                    <span>Lihat Website</span>
                    <i class="fas fa-arrow-up-right-from-square" style="font-size:11px; margin-left:auto; width:auto;"></i>
                </a>
            </nav>

            <div class="sidebar-footer">
                <a href="logout" class="sidebar-logout-btn" onclick="return confirm('Apakah Anda yakin ingin keluar dari panel admin?');">
                    <i class="fas fa-arrow-right-from-bracket"></i>
                    <span>Keluar Akun</span>
                </a>
            </div>
        </aside>

        <!-- MAIN CONTENT WRAPPER -->
        <div class="admin-main-wrap">
            <!-- TOPBAR -->
            <header class="admin-topbar">
                <div class="topbar-left">
                    <button class="topbar-toggle" id="sidebarToggle" aria-label="Toggle Sidebar">
                        <i class="fas fa-bars"></i>
                    </button>
                    <nav class="topbar-breadcrumb">
                        <a href="dashboard"><i class="fas fa-house"></i></a>
                        <?php foreach($breadcrumbs as $bTitle => $bLink): ?>
                            <span class="sep"><i class="fas fa-chevron-right"></i></span>
                            <?php if ($bLink): ?>
                                <a href="<?=h($bLink)?>"><?=h($bTitle)?></a>
                            <?php else: ?>
                                <span class="current"><?=h($bTitle)?></span>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </nav>
                </div>

                <div class="topbar-right">
                    <?=$topbar_actions?>
                    <a href="../" target="_blank" class="topbar-btn">
                        <i class="fas fa-arrow-up-right-from-square"></i>
                        <span>Website</span>
                    </a>
                </div>
            </header>

            <!-- CONTENT BODY -->
            <main class="admin-content">
<?php
}

function render_admin_layout_end() {
?>
            </main>
        </div>
    </div>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        // Mobile sidebar drawer toggle
        const toggle = document.getElementById('sidebarToggle');
        const sidebar = document.getElementById('adminSidebar');
        const overlay = document.getElementById('sidebarOverlay');

        if (toggle && sidebar && overlay) {
            function toggleMenu() {
                sidebar.classList.toggle('show');
                overlay.classList.toggle('show');
            }
            toggle.addEventListener('click', toggleMenu);
            overlay.addEventListener('click', toggleMenu);
        }

        // Enable click-and-drag horizontal scrolling for tables
        document.querySelectorAll('.table-responsive').forEach(function(slider) {
            let isDown = false;
            let startX = 0;
            let scrollLeft = 0;

            slider.addEventListener('mousedown', function(e) {
                // Don't drag if clicking buttons, links, or inputs
                if (e.target.closest('a') || e.target.closest('button') || e.target.closest('input') || e.target.closest('select')) return;
                isDown = true;
                slider.style.cursor = 'grabbing';
                slider.style.userSelect = 'none';
                startX = e.pageX - slider.offsetLeft;
                scrollLeft = slider.scrollLeft;
            });

            window.addEventListener('mouseup', function() {
                if (isDown) {
                    isDown = false;
                    slider.style.cursor = 'grab';
                    slider.style.userSelect = '';
                }
            });

            slider.addEventListener('mouseleave', function() {
                if (isDown) {
                    isDown = false;
                    slider.style.cursor = 'grab';
                    slider.style.userSelect = '';
                }
            });

            slider.addEventListener('mousemove', function(e) {
                if (!isDown) return;
                e.preventDefault();
                const x = e.pageX - slider.offsetLeft;
                const walk = (x - startX) * 1.5;
                slider.scrollLeft = scrollLeft - walk;
            });
        });
    });
    </script>
</body>
</html>
<?php
}
?>
