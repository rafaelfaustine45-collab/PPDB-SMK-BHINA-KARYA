<?php
/**
 * Halaman Fasilitas Sekolah Dinamis
 * SMK Bhina Karya Karanganyar
 */
$fasilitasList = [];

try {
    $dbFile = dirname(__DIR__) . '/config/database.php';
    if (file_exists($dbFile)) {
        require_once $dbFile;
        if (isset($pdo) && $pdo instanceof PDO) {
            // Pastikan tabel ada
            $pdo->exec("CREATE TABLE IF NOT EXISTS fasilitas (
                id INT AUTO_INCREMENT PRIMARY KEY,
                nama VARCHAR(150) NOT NULL,
                kategori VARCHAR(100) DEFAULT 'Umum',
                deskripsi TEXT NOT NULL,
                gambar VARCHAR(255) DEFAULT NULL,
                ikon VARCHAR(50) DEFAULT 'fa-school',
                urutan INT DEFAULT 0,
                status ENUM('Aktif', 'Nonaktif') DEFAULT 'Aktif',
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

            $stmt = $pdo->query("SELECT * FROM fasilitas WHERE status = 'Aktif' ORDER BY urutan ASC, id ASC");
            $fasilitasList = $stmt->fetchAll();
        }
    }
} catch (Throwable $e) {
    error_log("Fasilitas Frontend DB Error: " . $e->getMessage());
}

// Fallback jika database belum ada isinya
if (empty($fasilitasList)) {
    $fasilitasList = [
        [
            'nama' => 'Bengkel Sekolah & CNC',
            'kategori' => 'Praktik Vokasi',
            'deskripsi' => 'Bengkel lengkap dengan peralatan standar industri untuk praktik siswa jurusan Teknik Pemesinan dan Teknik Kendaraan Ringan. Dilengkapi mesin bubut konvensional & CNC, mesin frais, kompresor, dan diagnostik otomotif.',
            'gambar' => 'https://smk.bhinakaryakaranganyar.sch.id/wp-content/uploads/2022/04/labkom.jpg',
            'ikon' => 'fa-wrench'
        ],
        [
            'nama' => 'Lab Bahasa Interaktif',
            'kategori' => 'Akademik',
            'deskripsi' => 'Ruang laboratorium bahasa modern dengan perangkat audio headset stereo interaktif. Pembelajaran bahasa Inggris dan komunikasi internasional dilakukan secara aplikatif dan menyenangkan.',
            'gambar' => 'https://smk.bhinakaryakaranganyar.sch.id/wp-content/uploads/2022/04/HTB1kTRuLVXXXXXyXVXXq6xXFXXXI.jpeg',
            'ikon' => 'fa-language'
        ],
        [
            'nama' => 'Perpustakaan Digital',
            'kategori' => 'Akademik',
            'deskripsi' => 'Perpustakaan ber-AC dengan koleksi ribuan buku teknologi vokasi, literasi umum, ruang baca representatif, dan akses e-library digital untuk mendukung belajar mandiri siswa.',
            'gambar' => 'https://smk.bhinakaryakaranganyar.sch.id/wp-content/uploads/2022/04/baca.jpg',
            'ikon' => 'fa-book-open'
        ],
        [
            'nama' => 'Lab Komputer & Game Dev',
            'kategori' => 'Praktik Vokasi',
            'deskripsi' => 'Laboratorium komputer berspesifikasi tinggi (Core i7, GPU dedicated, RAM 16GB) khusus praktik software development, web & mobile coding, animasi, dan game dev jurusan PPLG.',
            'gambar' => 'https://images.unsplash.com/photo-1517694712202-14dd9538aa97?w=800&auto=format&fit=crop&q=80',
            'ikon' => 'fa-desktop'
        ],
        [
            'nama' => 'Lapangan Olahraga Serbaguna',
            'kategori' => 'Olahraga & Seni',
            'deskripsi' => 'Sarana olahraga outdoor multifungsi untuk futsal, bola voli, basket, dan kegiatan upacara bendera serta ekstrakurikuler pembinaan karakter fisik siswa.',
            'gambar' => 'https://images.unsplash.com/photo-1574629810360-7efbbe195018?w=800&auto=format&fit=crop&q=80',
            'ikon' => 'fa-futbol'
        ],
        [
            'nama' => 'Mushola Al-Kautsar',
            'kategori' => 'Ibadah & Karakter',
            'deskripsi' => 'Sarana ibadah yang bersih, nyaman, dan sejuk untuk kegiatan shalat berjamaah, kajian keputrian, dan pembiasaan shalat dhuha bagi seluruh warga sekolah.',
            'gambar' => 'https://images.unsplash.com/photo-1564769625905-50e93615e769?w=800&auto=format&fit=crop&q=80',
            'ikon' => 'fa-mosque'
        ]
    ];
}

// Ambil daftar kategori unik
$categories = ['Semua'];
foreach ($fasilitasList as $f) {
    if (!empty($f['kategori']) && !in_array($f['kategori'], $categories, true)) {
        $categories[] = $f['kategori'];
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Fasilitas Sekolah - SMK Bhina Karya Karanganyar</title>
    <meta name="description" content="Sarana dan prasarana penunjang kegiatan belajar mengajar berstandar industri di SMK Bhina Karya Karanganyar: Bengkel Mesin & Otomotif, Lab Komputer, Bahasa, dan Perpustakaan." />
    <link rel="preconnect" href="https://cdnjs.cloudflare.com" crossorigin />
    <link rel="dns-prefetch" href="https://cdnjs.cloudflare.com" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" />
    <link rel="stylesheet" href="assets/css/style.css" />
    <style>
        .fasilitas-filter-tabs {
            display: flex;
            justify-content: center;
            gap: 10px;
            flex-wrap: wrap;
            margin-bottom: 35px;
        }
        .filter-tab-btn {
            background: #ffffff;
            border: 1.5px solid #cbd5e1;
            color: #475569;
            padding: 8px 18px;
            border-radius: 24px;
            font-size: 13.5px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.25s ease;
        }
        .filter-tab-btn:hover,
        .filter-tab-btn.active {
            background: #0b2a4a;
            color: #facc15;
            border-color: #0b2a4a;
            box-shadow: 0 4px 12px rgba(11, 42, 74, 0.15);
        }
        .fasilitas-card {
            display: flex;
            flex-direction: column;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            position: relative;
            overflow: hidden;
        }
        .fasilitas-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 12px 28px rgba(11, 42, 74, 0.12);
        }
        .fasilitas-badge-pill {
            position: absolute;
            top: 14px;
            left: 14px;
            background: rgba(11, 42, 74, 0.85);
            color: #facc15;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 700;
            backdrop-filter: blur(4px);
            z-index: 2;
            box-shadow: 0 2px 8px rgba(0,0,0,0.2);
        }
        .fasilitas-icon-header {
            height: 180px;
            background: linear-gradient(135deg, #0b2a4a 0%, #1e3a8a 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: #facc15;
            font-size: 64px;
        }
        .fasilitas-card img {
            width: 100%;
            height: 200px;
            object-fit: cover;
            display: block;
        }
    </style>
</head>
<body>

    <!-- NAVBAR -->
    <nav>
        <div class="container">
            <div class="logo"><img src="https://smk.bhinakaryakaranganyar.sch.id/wp-content/uploads/2023/04/LogoDesktopDark-1.png" alt="Logo BKKA" /> BKKA<span>+</span></div>
            <div class="nav-links">
                <a href="./">Beranda</a>
                <a href="profil">Profil</a>
                <a href="jurusan">Program Keahlian</a>
                <a href="prestasi">Prestasi</a>
                <a href="fasilitas" class="active">Fasilitas</a>
                <a href="produk">Produk</a>
                <a href="bkk">BKK</a>
                <a href="kontak">Kontak</a>
                <a href="cek-status"><i class="fas fa-magnifying-glass"></i> Cek Status</a>
                <a href="ppdb" class="nav-ppdb"><i class="fas fa-user-plus"></i> Daftar PPDB</a>
            </div>
            <div class="hamburger" id="hamburger"><i class="fas fa-bars"></i></div>
        </div>
    </nav>

    <div class="page-header">
        <div class="container">
            <h1>Fasilitas Sekolah</h1>
            <p>Sarana dan prasarana penunjang kegiatan belajar mengajar berstandar industri</p>
            <div class="breadcrumb"><a href="./">Beranda</a> / Fasilitas</div>
        </div>
    </div>

    <section class="page-fasilitas">
        <div class="container">
            <div class="section-title"><span>Sarana & Prasarana</span></div>
            <p class="section-sub">Fasilitas lengkap untuk mendukung pembelajaran vokasi dan pembentukan karakter unggul</p>

            <!-- TABS FILTER KATEGORI -->
            <?php if (count($categories) > 2): ?>
            <div class="fasilitas-filter-tabs">
                <?php foreach ($categories as $index => $cat): ?>
                    <button type="button" class="filter-tab-btn <?= $index === 0 ? 'active' : '' ?>" onclick="filterFasilitas('<?= htmlspecialchars($cat, ENT_QUOTES) ?>', this)">
                        <?= htmlspecialchars($cat) ?>
                    </button>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>

            <div class="fasilitas-grid" id="fasilitasGrid">
                <?php foreach ($fasilitasList as $f): 
                    $catClass = htmlspecialchars($f['kategori'] ?? 'Umum');
                    $imgUrl = !empty($f['gambar']) ? $f['gambar'] : '';
                    if (!empty($imgUrl) && strpos($imgUrl, 'http') !== 0) {
                        $imgUrl = ltrim($imgUrl, '/');
                    }
                    $icon = !empty($f['ikon']) ? $f['ikon'] : 'fa-school';
                ?>
                <div class="fasilitas-card" data-category="<?= htmlspecialchars($f['kategori'] ?? 'Umum') ?>">
                    <span class="fasilitas-badge-pill"><i class="fas <?= htmlspecialchars($icon) ?>"></i> <?= htmlspecialchars($f['kategori'] ?? 'Fasilitas') ?></span>
                    
                    <?php if (!empty($imgUrl)): ?>
                        <img src="<?= htmlspecialchars($imgUrl) ?>" alt="<?= htmlspecialchars($f['nama']) ?>" loading="lazy" decoding="async" onerror="this.onerror=null;this.parentElement.querySelector('.fasilitas-icon-header') ? this.remove() : this.src='https://placehold.co/600x400?text=Fasilitas+BKKA';" />
                    <?php else: ?>
                        <div class="fasilitas-icon-header">
                            <i class="fas <?= htmlspecialchars($icon) ?>"></i>
                        </div>
                    <?php endif; ?>

                    <div class="fasilitas-card-body">
                        <h4><i class="fas <?= htmlspecialchars($icon) ?>"></i> <?= htmlspecialchars($f['nama']) ?></h4>
                        <p><?= nl2br(htmlspecialchars($f['deskripsi'])) ?></p>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- CTA BANNER -->
    <section class="cta-banner">
        <div class="container">
            <h2>Ingin Merasakan <span>Fasilitas</span> Kami?</h2>
            <p>Daftar sebagai peserta didik baru dan nikmati sarana prasarana terbaik SMK Bhina Karya Karanganyar.</p>
            <a href="ppdb" class="btn"><i class="fas fa-user-plus"></i> Daftar SPMB 2026/2027</a>
        </div>
    </section>

    <!-- FOOTER -->
    <footer>
        <div class="container">
            <div class="footer-grid">
                <div class="footer-col"><h4>SMK Bhina Karya Karanganyar</h4><p>Sekolah menengah kejuruan unggulan di Karanganyar yang berkomitmen mencetak tenaga kerja profesional dan wirausahawan berakhlak mulia.</p></div>
                <div class="footer-col"><h4>Program Keahlian</h4><ul><li><a href="jurusan">Teknik Pemesinan</a></li><li><a href="jurusan">Teknik Kendaraan Ringan</a></li><li><a href="jurusan">PPLG (Game Dev & Software)</a></li></ul></div>
                <div class="footer-col"><h4>Menu Utama</h4><ul><li><a href="profil">Profil Sekolah</a></li><li><a href="prestasi">Prestasi</a></li><li><a href="fasilitas">Fasilitas</a></li><li><a href="produk">Produk BLUD</a></li><li><a href="bkk">BKK</a></li></ul></div>
                <div class="footer-col"><h4>Kontak Kami</h4><ul><li><i class="fas fa-map-marker-alt" style="color:#facc15;margin-right:8px;"></i> Jl. Kapten Mulyadi, Cangakan, Karanganyar</li><li><i class="fas fa-phone" style="color:#facc15;margin-right:8px;"></i> 0271-495714</li><li><i class="fas fa-envelope" style="color:#facc15;margin-right:8px;"></i> bhinakaryasmk@gmail.com</li></ul></div>
            </div>
            <div class="footer-bottom">&copy; 2026 SMK Bhina Karya Karanganyar. All Rights Reserved.</div>
        </div>
    </footer>

    <div class="chat-float-btn" id="chatFloatBtn"><i class="fas fa-robot"></i></div>
    <div class="chat-popup" id="chatPopup">
        <div class="chat-popup-header"><i class="fas fa-robot"></i><span>Asisten BKKA</span><small><i class="fas fa-circle" style="color:#4ade80;"></i> Online</small><button class="chat-popup-close" id="chatPopupClose"><i class="fas fa-times"></i></button></div>
        <div class="chat-box" id="chatBox"><div class="chat-msg bot">Halo! Saya asisten SMK Bhina Karya Karanganyar. Tanyakan tentang SPMB, jurusan, fasilitas, prestasi, atau info lainnya.</div></div>
        <div class="chat-input-area"><input type="text" id="chatInput" placeholder="Ketik pertanyaan..." /><button id="chatSend"><i class="fas fa-paper-plane"></i></button></div>
    </div>
    
    <script src="assets/js/script.js"></script>
    <script>
    function filterFasilitas(category, btn) {
        document.querySelectorAll('.filter-tab-btn').forEach(b => b.classList.remove('active'));
        btn.classList.add('active');

        const cards = document.querySelectorAll('.fasilitas-card');
        cards.forEach(card => {
            const cardCat = card.getAttribute('data-category');
            if (category === 'Semua' || cardCat === category) {
                card.style.display = 'flex';
            } else {
                card.style.display = 'none';
            }
        });
    }
    </script>
</body>
</html>
