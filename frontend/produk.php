<?php
/**
 * Katalog Produk & Layanan BLUD TEFA Dinamis
 * SMK Bhina Karya Karanganyar
 */
$produkList = [];

try {
    $dbFile = dirname(__DIR__) . '/config/database.php';
    if (file_exists($dbFile)) {
        require_once $dbFile;
        if (isset($pdo) && $pdo instanceof PDO) {
            // Pastikan tabel produk ada
            $pdo->exec("CREATE TABLE IF NOT EXISTS produk (
                id INT AUTO_INCREMENT PRIMARY KEY,
                nama VARCHAR(150) NOT NULL,
                kategori VARCHAR(100) NOT NULL DEFAULT 'Teaching Factory',
                deskripsi TEXT NOT NULL,
                fitur TEXT DEFAULT NULL,
                harga_label VARCHAR(100) NOT NULL DEFAULT 'Hubungi Kami',
                harga_numeric DECIMAL(12,2) DEFAULT 0,
                ikon VARCHAR(50) DEFAULT 'fa-box-open',
                gambar VARCHAR(255) DEFAULT NULL,
                status ENUM('Aktif', 'Nonaktif') DEFAULT 'Aktif',
                urutan INT DEFAULT 0,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

            $stmt = $pdo->query("SELECT * FROM produk WHERE status = 'Aktif' ORDER BY urutan ASC, id ASC");
            $produkList = $stmt->fetchAll();
        }
    }
} catch (Throwable $e) {
    error_log("Produk Frontend DB Error: " . $e->getMessage());
}

// Fallback jika database belum ada isinya
if (empty($produkList)) {
    $produkList = [
        [
            'id' => 1,
            'nama' => 'Jasa Pemesinan CNC',
            'kategori' => 'Teknik Pemesinan',
            'deskripsi' => 'Pemesanan komponen presisi menggunakan mesin Bubut CNC dan Milling modern untuk kebutuhan industri, prototipe, sparepart, dan manufaktur mesin.',
            'fitur' => "Toleransi presisi mikro & finishing halus\nMaterial: Baja, Aluminium, Kuningan, POM\nSiap produksi satuan prototipe hingga massal",
            'harga_label' => 'Mulai Rp 50.000/pc',
            'harga_numeric' => 50000,
            'ikon' => 'fa-cog',
            'gambar' => null
        ],
        [
            'id' => 2,
            'nama' => 'Jasa Servis Kendaraan',
            'kategori' => 'Teknik Kendaraan Ringan',
            'deskripsi' => 'Servis berkala, tune-up injeksi/karburator, ganti oli, cek kelistrikan, spooring balancing, dan perbaikan kendaraan ringan oleh siswa kompeten diawasi guru bengkel.',
            'fitur' => "Diagnostic scanner komputer EFI mutakhir\nMekanik siswa tersertifikasi industri\nBergaransi servis & ruang tunggu nyaman",
            'harga_label' => 'Mulai Rp 75.000',
            'harga_numeric' => 75000,
            'ikon' => 'fa-screwdriver-wrench',
            'gambar' => null
        ],
        [
            'id' => 3,
            'nama' => 'Robot & Arduino Kit',
            'kategori' => 'PPLG & Robotika',
            'deskripsi' => 'Modul rakitan robot cerdas (Line Follower, Obstacle Avoidance, IoT Smart Home) dan trainer kit mikrokontroler siap pakai untuk keperluan edukasi sekolah & hobi.',
            'fitur' => "Full source code & skema perakitan\nKomponen berkualitas & siap lomba\nGratis konsultasi pemrograman awal",
            'harga_label' => 'Mulai Rp 150.000',
            'harga_numeric' => 150000,
            'ikon' => 'fa-robot',
            'gambar' => null
        ],
        [
            'id' => 4,
            'nama' => 'Jasa Pembuatan Website',
            'kategori' => 'PPLG (Software Lab)',
            'deskripsi' => 'Layanan pembuatan website profesional untuk UMKM, profil perusahaan, portofolio lembaga, dan sistem pendaftaran online dengan tampilan responsif & modern.',
            'fitur' => "Desain mobile friendly & loading cepat\nIntegrasi WhatsApp & Google Maps\nBantuan setup domain & hosting",
            'harga_label' => 'Mulai Rp 500.000',
            'harga_numeric' => 500000,
            'ikon' => 'fa-laptop-code',
            'gambar' => null
        ],
        [
            'id' => 5,
            'nama' => 'Game Edukasi & Interaktif',
            'kategori' => 'PPLG (Game Dev)',
            'deskripsi' => 'Pengembangan game edukatif berbasis web & Android untuk media pembelajaran interaktif siswa, kuis edukasi, simulasi pengenalan materi, dan promosi kreatif.',
            'fitur' => "Karakter & aset visual kustom\nGameplay edukatif & engaging\nSiap dijalankan di smartphone & PC",
            'harga_label' => 'Mulai Rp 200.000',
            'harga_numeric' => 200000,
            'ikon' => 'fa-gamepad',
            'gambar' => null
        ],
        [
            'id' => 6,
            'nama' => 'Jasa Desain Grafis',
            'kategori' => 'Desain & Kreatif',
            'deskripsi' => 'Layanan desain identitas visual profesional: pembuatan logo brand, banner promosi, brosur, materi presentasi, dan kemasan produk oleh talenta siswa kreatif BKKA.',
            'fitur' => "Format siap cetak & siap posting sosial media\nRevisi desain hingga sesuai ekspektasi\nFile master lengkap (PNG, PDF, Vector)",
            'harga_label' => 'Mulai Rp 50.000',
            'harga_numeric' => 50000,
            'ikon' => 'fa-palette',
            'gambar' => null
        ]
    ];
}

// Susun list kategori unik untuk filter tabs
$categories = ['Semua'];
$bludProductsJson = [];
foreach ($produkList as $p) {
    if (!empty($p['kategori']) && !in_array($p['kategori'], $categories, true)) {
        $categories[] = $p['kategori'];
    }
    $bludProductsJson[$p['nama']] = [
        'price' => (float)$p['harga_numeric'],
        'label' => $p['harga_label'],
        'icon'  => $p['ikon'] ?: 'fa-box-open',
        'cat'   => $p['kategori']
    ];
}
$bludProductsJson['Proyek Custom / Khusus'] = [
    'price' => 0,
    'label' => 'Konsultasi Khusus',
    'icon'  => 'fa-cube',
    'cat'   => 'Custom Order'
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Produk & Layanan BLUD TEFA - SMK Bhina Karya Karanganyar</title>
    <meta name="description" content="Katalog produk dan jasa Teaching Factory (BLUD) SMK Bhina Karya Karanganyar: Pemesinan CNC, Servis Otomotif, Robotika, Web Development, dan Desain Grafis." />
    <meta property="og:title" content="Produk & Jasa BLUD Teaching Factory - SMK Bhina Karya Karanganyar" />
    <meta property="og:description" content="Pesan produk dan jasa vokasi berkualitas industri langsung dari unit Teaching Factory SMK Bhina Karya Karanganyar." />
    <meta property="og:image" content="https://smk.bhinakaryakaranganyar.sch.id/wp-content/uploads/2023/04/LogoDesktopDark-1.png" />
    <meta property="og:type" content="website" />
    <meta name="theme-color" content="#0b2a4a" />
    <link rel="preconnect" href="https://cdnjs.cloudflare.com" crossorigin />
    <link rel="dns-prefetch" href="https://cdnjs.cloudflare.com" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" />
    <link rel="stylesheet" href="assets/css/style.css" />
    <style>
        .produk-filter-tabs {
            display: flex;
            justify-content: center;
            gap: 10px;
            flex-wrap: wrap;
            margin-bottom: 35px;
        }
        .filter-prod-btn {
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
        .filter-prod-btn:hover,
        .filter-prod-btn.active {
            background: #0b2a4a;
            color: #facc15;
            border-color: #0b2a4a;
            box-shadow: 0 4px 12px rgba(11, 42, 74, 0.15);
        }
        .produk-card {
            display: flex;
            flex-direction: column;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }
        .produk-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 14px 30px rgba(11, 42, 74, 0.12);
        }
        .produk-card-img {
            width: 100%;
            height: 160px;
            object-fit: cover;
            border-radius: 12px 12px 0 0;
            margin: -24px -24px 16px -24px;
            width: calc(100% + 48px);
        }
    </style>
</head>
<body>

    <nav>
        <div class="container">
            <div class="logo"><img src="https://smk.bhinakaryakaranganyar.sch.id/wp-content/uploads/2023/04/LogoDesktopDark-1.png" alt="Logo BKKA" /> BKKA<span>+</span></div>
            <div class="nav-links">
                <a href="./">Beranda</a>
                <a href="profil">Profil</a>
                <a href="jurusan">Program Keahlian</a>
                <a href="prestasi">Prestasi</a>
                <a href="fasilitas">Fasilitas</a>
                <a href="produk" class="active">Produk</a>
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
            <h1>Produk Unggulan (BLUD)</h1>
            <p>Hasil karya unit produksi dan Teaching Factory SMK Bhina Karya Karanganyar</p>
            <div class="breadcrumb"><a href="./">Beranda</a> / Produk BLUD</div>
        </div>
    </div>

    <section class="page-produk">
        <div class="container">
            <div class="section-title"><span>Produk & Jasa BLUD</span></div>
            <p class="section-sub">Hasil karya nyata siswa yang diproduksi melalui Teaching Factory dengan bimbingan praktisi & instruktur ahli</p>

            <!-- TABS FILTER KATEGORI PRODUK -->
            <?php if (count($categories) > 2): ?>
            <div class="produk-filter-tabs">
                <?php foreach ($categories as $idx => $c): ?>
                    <button type="button" class="filter-prod-btn <?= $idx === 0 ? 'active' : '' ?>" onclick="filterProduk('<?= htmlspecialchars($c, ENT_QUOTES) ?>', this)">
                        <?= htmlspecialchars($c) ?>
                    </button>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>

            <div class="produk-grid" id="produkGrid">
                <?php foreach ($produkList as $p): 
                    $fiturLines = array_filter(array_map('trim', explode("\n", (string)$p['fitur'])));
                    $imgUrl = !empty($p['gambar']) ? $p['gambar'] : '';
                    if (!empty($imgUrl) && strpos($imgUrl, 'http') !== 0) {
                        $imgUrl = ltrim($imgUrl, '/');
                    }
                    $icon = !empty($p['ikon']) ? $p['ikon'] : 'fa-box-open';
                    $priceNumeric = (float)($p['harga_numeric'] ?? 0);
                    $priceLabel = htmlspecialchars($p['harga_label'] ?? 'Mulai Rp 50.000');
                    $namaProdukEscaped = htmlspecialchars($p['nama'], ENT_QUOTES);
                ?>
                <div class="produk-card" data-category="<?= htmlspecialchars($p['kategori'] ?? 'Umum') ?>">
                    <?php if (!empty($imgUrl)): ?>
                        <img src="<?= htmlspecialchars($imgUrl) ?>" alt="<?= $namaProdukEscaped ?>" class="produk-card-img" loading="lazy" decoding="async" onerror="this.remove();" />
                    <?php endif; ?>
                    <div class="produk-card-top">
                        <div class="produk-card-icon"><i class="fas <?= htmlspecialchars($icon) ?>"></i></div>
                        <span class="produk-badge"><?= htmlspecialchars($p['kategori']) ?></span>
                    </div>
                    <h4><?= htmlspecialchars($p['nama']) ?></h4>
                    <p class="produk-desc"><?= htmlspecialchars($p['deskripsi']) ?></p>
                    
                    <?php if (!empty($fiturLines)): ?>
                    <ul class="produk-features">
                        <?php foreach ($fiturLines as $fl): ?>
                            <li><i class="fas fa-check-circle"></i> <?= htmlspecialchars($fl) ?></li>
                        <?php endforeach; ?>
                    </ul>
                    <?php endif; ?>

                    <div class="produk-card-bottom" style="margin-top:auto;">
                        <div class="harga">
                            <span class="harga-label">Estimasi Biaya</span>
                            <span class="harga-val"><?= $priceLabel ?></span>
                        </div>
                        <button type="button" class="btn-pesan-card" onclick="pilihProduk('<?= $namaProdukEscaped ?>', '<?= (int)$priceNumeric ?>', '<?= $priceLabel ?>')">
                            <i class="fas fa-cart-plus"></i> Pesan Sekarang
                        </button>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- FORMULIR PEMESANAN PRODUK BLUD -->
    <section class="section-pemesanan" id="form-pemesanan">
        <div class="container">
            <div class="pemesanan-header">
                <span class="pemesanan-tag"><i class="fas fa-file-signature"></i> Formulir Pemesanan Resmi BLUD</span>
                <h2>Pesan <span>Produk & Layanan</span> Sekolah</h2>
                <p>Isi formulir di bawah ini untuk memesan produk atau layanan Teaching Factory kami. Anda dapat mengirim pesanan langsung melalui WhatsApp untuk konfirmasi instan atau menyimpan formulir secara online.</p>
            </div>

            <div class="order-grid-layout">
                <!-- SISI KIRI: FORMULIR -->
                <div class="order-form-card" id="orderFormBox">
                    <div class="order-form-title">
                        <i class="fas fa-shopping-cart"></i>
                        <div>
                            <h3>Rincian Formulir Pemesanan</h3>
                            <p>Lengkapi data diri dan spesifikasi pesanan Anda dengan benar</p>
                        </div>
                    </div>

                    <!-- KARTU BUKTI KONFIRMASI SUKSES (INLINE) -->
                    <div id="orderSuccessInline" class="order-success-inline" style="display: none;">
                        <div class="success-inline-banner">
                            <div class="success-inline-icon">
                                <i class="fas fa-check-circle"></i>
                            </div>
                            <div class="success-inline-text">
                                <span class="badge-success-pill"><i class="fas fa-shield-alt"></i> Pesanan Berhasil Diterima</span>
                                <h4>Formulir Pemesanan Resmi BLUD Berhasil Didaftarkan!</h4>
                                <p>Tiket pemesanan Anda telah dibuat di sistem. Tim koordinator Teaching Factory SMK Bhina Karya akan segera memproses spesifikasi pesanan Anda.</p>
                            </div>
                        </div>

                        <div class="success-ticket-box">
                            <div class="ticket-header">
                                <span><i class="fas fa-ticket-alt"></i> NOMOR TIKET PESANAN RESMI</span>
                                <span class="ticket-date" id="inlineTanggalPesanan">Hari Ini</span>
                            </div>
                            <div class="ticket-code-row">
                                <span class="ticket-code" id="inlineKodePesanan">BKKA-ORD-0000</span>
                                <button type="button" class="btn-copy-ticket" id="btnCopyTicket" onclick="copyOrderTicket()" title="Salin Nomor Tiket">
                                    <i class="fas fa-copy"></i> <span id="btnCopyText">Salin Tiket</span>
                                </button>
                            </div>
                            <div class="ticket-details-grid">
                                <div class="ticket-item">
                                    <label>Nama Pemesan</label>
                                    <strong id="inlineNama">-</strong>
                                </div>
                                <div class="ticket-item">
                                    <label>WhatsApp</label>
                                    <strong id="inlineWa">-</strong>
                                </div>
                                <div class="ticket-item">
                                    <label>Produk / Layanan</label>
                                    <strong id="inlineProduk">-</strong>
                                </div>
                                <div class="ticket-item">
                                    <label>Jumlah & Layanan</label>
                                    <strong id="inlineJumlahLayanan">-</strong>
                                </div>
                                <div class="ticket-item full-width">
                                    <label>Estimasi Total Biaya</label>
                                    <strong id="inlineTotal" class="ticket-price">-</strong>
                                </div>
                            </div>
                        </div>

                        <div class="success-actions-box">
                            <a id="inlineBtnWA" href="#" target="_blank" class="btn-inline-wa">
                                <i class="fab fa-whatsapp"></i> Konfirmasi ke WhatsApp Admin Sekarang
                            </a>
                            <div class="inline-secondary-actions">
                                <button type="button" class="btn-inline-modal" onclick="reopenOrderModal()">
                                    <i class="fas fa-receipt"></i> Buka Bukti Nota Lengkap
                                </button>
                                <button type="button" class="btn-inline-reset" onclick="resetOrderFormToNew()">
                                    <i class="fas fa-plus-circle"></i> Buat Pesanan Baru
                                </button>
                            </div>
                        </div>

                        <div class="success-inline-notice">
                            <i class="fas fa-info-circle"></i>
                            <span>Simpan kode tiket di atas untuk pengecekan status pesanan atau sertakan saat transfer ke rekening resmi BLUD sekolah.</span>
                        </div>
                    </div>

                    <form id="produkOrderForm" onsubmit="handleOrderSubmit(event)">
                        <!-- Pilih Produk Dinamis -->
                        <div class="form-group-custom">
                            <label for="orderProduct">Pilihan Produk / Jasa <span class="required">*</span></label>
                            <div class="form-input-wrapper">
                                <select id="orderProduct" name="produk" required onchange="handleProductChange()">
                                    <option value="" disabled selected>-- Pilih Produk / Jasa BLUD --</option>
                                    <?php foreach ($produkList as $p): 
                                        $numPrice = (float)($p['harga_numeric'] ?? 0);
                                        $lblPrice = htmlspecialchars($p['harga_label'] ?? 'Mulai Rp 50.000');
                                    ?>
                                        <option value="<?= htmlspecialchars($p['nama']) ?>" data-price="<?= $numPrice ?>" data-label="<?= $lblPrice ?>">
                                            <?= htmlspecialchars($p['nama']) ?> (<?= $lblPrice ?>)
                                        </option>
                                    <?php endforeach; ?>
                                    <option value="Proyek Custom / Khusus" data-price="0" data-label="Konsultasi Khusus">Proyek Custom / Khusus (Konsultasi Teknis)</option>
                                </select>
                                <i class="fas fa-box-open input-icon"></i>
                            </div>
                        </div>

                        <!-- Data Pemesan: Nama & WhatsApp -->
                        <div class="form-row-custom">
                            <div class="form-group-custom">
                                <label for="orderNama">Nama Lengkap / Instansi <span class="required">*</span></label>
                                <div class="form-input-wrapper">
                                    <input type="text" id="orderNama" name="nama" placeholder="Contoh: Budi Santoso / PT Maju Jaya" required />
                                    <i class="fas fa-user input-icon"></i>
                                </div>
                            </div>
                            <div class="form-group-custom">
                                <label for="orderWhatsapp">Nomor WhatsApp / HP <span class="required">*</span></label>
                                <div class="form-input-wrapper">
                                    <input type="tel" id="orderWhatsapp" name="whatsapp" placeholder="Contoh: 081234567890" required />
                                    <i class="fab fa-whatsapp input-icon"></i>
                                </div>
                            </div>
                        </div>

                        <!-- Email & Kuantitas -->
                        <div class="form-row-custom">
                            <div class="form-group-custom">
                                <label for="orderEmail">Email (Opsional)</label>
                                <div class="form-input-wrapper">
                                    <input type="email" id="orderEmail" name="email" placeholder="nama@email.com" />
                                    <i class="fas fa-envelope input-icon"></i>
                                </div>
                            </div>
                            <div class="form-group-custom">
                                <label for="orderJumlah">Jumlah / Kuantitas <span class="required">*</span></label>
                                <div class="qty-stepper-box">
                                    <button type="button" class="qty-btn" onclick="stepQty(-1)"><i class="fas fa-minus"></i></button>
                                    <input type="number" id="orderJumlah" name="jumlah" class="qty-input" value="1" min="1" max="1000" required onchange="updateSummary()" />
                                    <button type="button" class="qty-btn" onclick="stepQty(1)"><i class="fas fa-plus"></i></button>
                                </div>
                            </div>
                        </div>

                        <!-- Layanan & Tanggal Deadline -->
                        <div class="form-row-custom">
                            <div class="form-group-custom">
                                <label for="orderLayanan">Metode Layanan / Pengiriman <span class="required">*</span></label>
                                <div class="form-input-wrapper">
                                    <select id="orderLayanan" name="layanan" required onchange="handleLayananChange()">
                                        <option value="Ambil di Bengkel Sekolah">Ambil Langsung di Bengkel/Lab Sekolah (Gratis)</option>
                                        <option value="Kirim Ekspedisi / Kurir">Kirim via Ekspedisi / Kurir (JNE/J&T/GoSend)</option>
                                        <option value="Servis / Pengerjaan di Tempat">Pengerjaan di Lokasi Pelanggan (On-site)</option>
                                        <option value="Serah Terima Digital">Serah Terima Digital (Web, Game, Desain)</option>
                                    </select>
                                    <i class="fas fa-truck-ramp-box input-icon"></i>
                                </div>
                            </div>
                            <div class="form-group-custom">
                                <label for="orderDeadline">Estimasi Target Kebutuhan</label>
                                <div class="form-input-wrapper">
                                    <input type="date" id="orderDeadline" name="deadline" />
                                    <i class="fas fa-calendar-day input-icon"></i>
                                </div>
                            </div>
                        </div>

                        <!-- Alamat Pengiriman / Lokasi -->
                        <div class="form-group-custom" id="alamatGroup">
                            <label for="orderAlamat">Alamat Pengiriman / Lokasi Pengerjaan</label>
                            <div class="form-input-wrapper">
                                <textarea id="orderAlamat" name="alamat" rows="2" placeholder="Tuliskan alamat lengkap pengiriman atau lokasi pengerjaan bila diperlukan..."></textarea>
                                <i class="fas fa-location-dot input-icon" style="top:18px;"></i>
                            </div>
                        </div>

                        <!-- Spesifikasi & Catatan Khusus -->
                        <div class="form-group-custom">
                            <label for="orderCatatan">Catatan & Spesifikasi Khusus</label>
                            <div class="form-input-wrapper">
                                <textarea id="orderCatatan" name="catatan" rows="3" placeholder="Sebutkan detail spesifikasi, contoh: ukuran/dimensi komponen, tipe kendaraan, fitur website yang diinginkan, tema warna desain, atau link referensi..."></textarea>
                                <i class="fas fa-pen-to-square input-icon" style="top:18px;"></i>
                            </div>
                        </div>

                        <!-- Pilihan Metode Pembayaran -->
                        <div class="form-group-custom">
                            <label for="orderMetodeBayar">Metode Pembayaran Diinginkan</label>
                            <div class="form-input-wrapper">
                                <select id="orderMetodeBayar" name="metode_pembayaran">
                                    <option value="Transfer Bank Resmi (Bank Jateng / BRI)">Transfer Bank Resmi (Bank Jateng / BRI)</option>
                                    <option value="Bayar Tunai di Bengkel / Kasir Sekolah">Bayar Tunai di Bengkel / Kasir Sekolah</option>
                                    <option value="DP 50% Transfer + Pelunasan Saat Selesai">DP 50% Transfer + Pelunasan Saat Selesai</option>
                                    <option value="Invoice / Surat Pesanan Instansi Resmi">Invoice / Surat Pesanan Instansi Resmi (Dinas/Perusahaan)</option>
                                </select>
                                <i class="fas fa-money-check-dollar input-icon"></i>
                            </div>
                        </div>

                        <!-- Action Buttons -->
                        <div class="order-actions">
                            <button type="button" id="btnOrderWA" class="btn-order-wa" onclick="sendOrderViaWhatsApp()">
                                <i class="fab fa-whatsapp"></i> Pesan via WhatsApp (Respons Cepat)
                            </button>
                            <button type="submit" id="btnOrderOnline" class="btn-order-online">
                                <i class="fas fa-paper-plane"></i> Kirim Formulir Online & Buat Tiket
                            </button>
                            <span class="order-note-hint">
                                <i class="fas fa-shield-halved"></i> Data pesanan Anda aman dan langsung diterima oleh koordinator BLUD sekolah.
                            </span>
                        </div>
                    </form>
                </div>

                <!-- SISI KANAN: RINGKASAN & JAMINAN -->
                <div class="order-sidebar">
                    <div class="order-summary-card">
                        <div class="order-summary-header">
                            <i class="fas fa-receipt"></i>
                            <h4>Ringkasan Pesanan Anda</h4>
                        </div>
                        <div class="selected-prod-box">
                            <div class="selected-prod-icon" id="summaryProdIcon"><i class="fas fa-box"></i></div>
                            <div class="selected-prod-info">
                                <h5 id="summaryProdName">Belum Ada Produk Dipilih</h5>
                                <p id="summaryProdCategory">Pilih produk di atas atau gunakan dropdown</p>
                            </div>
                        </div>
                        <div class="summary-rows">
                            <div class="summary-row">
                                <span>Harga Satuan:</span>
                                <strong id="summaryUnitPrice">-</strong>
                            </div>
                            <div class="summary-row">
                                <span>Jumlah:</span>
                                <strong id="summaryQty">1 unit</strong>
                            </div>
                            <div class="summary-row">
                                <span>Metode Layanan:</span>
                                <strong id="summaryLayanan">Ambil di Sekolah</strong>
                            </div>
                            <div class="summary-row total-row">
                                <span>Estimasi Total:</span>
                                <span id="summaryTotalPrice">-</span>
                            </div>
                        </div>
                        <small style="color:#94a3b8; font-size:11.5px; display:block; line-height:1.4;">*Estimasi biaya akhir akan dikonfirmasi kembali berdasarkan spesifikasi bahan dan teknis pengerjaan.</small>
                    </div>

                    <!-- Kartu Jaminan BLUD -->
                    <div class="blud-trust-card">
                        <h4><i class="fas fa-award"></i> Keunggulan Layanan BLUD</h4>
                        <ul>
                            <li><i class="fas fa-circle-check"></i> <strong>Standar Industri:</strong> Diproduksi dengan SOP mesin dan standar bengkel industri modern.</li>
                            <li><i class="fas fa-circle-check"></i> <strong>Didampingi Ahli:</strong> Siswa diawasi langsung oleh guru produktif dan instruktur profesional.</li>
                            <li><i class="fas fa-circle-check"></i> <strong>Kuitansi & Faktur Resmi:</strong> Melayani instansi pemerintah, UMKM, sekolah, maupun umum.</li>
                            <li><i class="fas fa-circle-check"></i> <strong>Dukung Vokasi:</strong> Setiap pesanan Anda mendukung kemajuan pendidikan vokasi siswa.</li>
                        </ul>
                        <div class="blud-hotline-pill">
                            <span><i class="fas fa-headset"></i> Butuh Konsultasi Cepat?</span>
                            <a href="https://api.whatsapp.com/send?phone=6281280759980&text=Halo%20Admin%20BLUD%20SMK%20Bhina%20Karya,%20saya%20ingin%20tanya%20tentang%20produk%20dan%20jasa." target="_blank">Chat Admin (0812-8075-9980)</a>
                        </div>
                    </div>

                    <!-- REKENING PEMBAYARAN RESMI SEKOLAH -->
                    <div class="order-bank-card" style="background:#ffffff; border-radius:16px; padding:20px; border:1px solid #e2e8f0; margin-top:20px; box-shadow:0 4px 15px rgba(0,0,0,0.04);">
                        <h5 style="color:#0b2a4a; font-size:14px; font-weight:800; margin-bottom:12px; display:flex; align-items:center; gap:8px;">
                            <i class="fas fa-building-columns" style="color:#0284c7;"></i> Rekening Resmi BLUD Sekolah
                        </h5>
                        <div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:10px; padding:12px; margin-bottom:10px;">
                            <div style="display:flex; justify-content:space-between; align-items:center;">
                                <strong style="color:#0b2a4a; font-size:13px;"><i class="fas fa-wallet" style="color:#f59e0b;"></i> Bank Jateng</strong>
                                <button type="button" onclick="navigator.clipboard.writeText('10023489101'); alert('Nomor Rekening Bank Jateng disalin: 10023489101');" style="background:#e0f2fe; color:#0284c7; border:none; padding:3px 8px; border-radius:5px; font-size:11px; cursor:pointer; font-weight:700;">Salin</button>
                            </div>
                            <div style="font-family:monospace; font-size:15px; font-weight:800; color:#0f172a; margin:4px 0;">1-002-348910-1</div>
                            <small style="color:#64748b; font-size:11px;">a.n. SMK BHINA KARYA KARANGANYAR</small>
                        </div>
                        <div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:10px; padding:12px;">
                            <div style="display:flex; justify-content:space-between; align-items:center;">
                                <strong style="color:#0b2a4a; font-size:13px;"><i class="fas fa-wallet" style="color:#0284c7;"></i> Bank BRI</strong>
                                <button type="button" onclick="navigator.clipboard.writeText('014801002345534'); alert('Nomor Rekening BRI disalin: 014801002345534');" style="background:#e0f2fe; color:#0284c7; border:none; padding:3px 8px; border-radius:5px; font-size:11px; cursor:pointer; font-weight:700;">Salin</button>
                            </div>
                            <div style="font-family:monospace; font-size:15px; font-weight:800; color:#0f172a; margin:4px 0;">0148-01-002345-53-4</div>
                            <small style="color:#64748b; font-size:11px;">a.n. SMK BHINA KARYA KARANGANYAR</small>
                        </div>
                        <small style="display:block; margin-top:10px; color:#64748b; font-size:11.5px; line-height:1.4;">
                            <i class="fas fa-info-circle" style="color:#0284c7;"></i> Struk / bukti transfer dapat langsung dikirimkan ke WhatsApp Panitia/Admin di <strong>0812-8075-9980</strong>.
                        </small>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- MODAL KONFIRMASI PEMESANAN -->
    <div class="order-modal-overlay" id="orderModal">
        <div class="order-modal-card">
            <div class="order-modal-header">
                <button type="button" class="close-btn" onclick="closeOrderModal()"><i class="fas fa-times"></i></button>
                <div class="order-success-icon"><i class="fas fa-check"></i></div>
                <h3>Pemesanan Berhasil Disimpan!</h3>
                <p>Terima kasih, formulir pemesanan Anda telah terdaftar di sistem kami.</p>
            </div>
            <div class="order-modal-body">
                <div class="order-code-badge">
                    <span>Nomor Tiket Pesanan</span>
                    <strong id="modalKodePesanan">BKKA-ORD-0000</strong>
                </div>

                <table class="order-details-table">
                    <tr>
                        <td>Nama Pemesan:</td>
                        <td id="modalNama">-</td>
                    </tr>
                    <tr>
                        <td>WhatsApp:</td>
                        <td id="modalWa">-</td>
                    </tr>
                    <tr>
                        <td>Produk / Jasa:</td>
                        <td id="modalProduk">-</td>
                    </tr>
                    <tr>
                        <td>Kuantitas:</td>
                        <td id="modalJumlah">-</td>
                    </tr>
                    <tr>
                        <td>Metode Layanan:</td>
                        <td id="modalLayanan">-</td>
                    </tr>
                    <tr>
                        <td>Target Kebutuhan:</td>
                        <td id="modalDeadline">-</td>
                    </tr>
                    <tr>
                        <td>Estimasi Total:</td>
                        <td id="modalTotal" style="color:#d97706; font-size:15px;">-</td>
                    </tr>
                </table>

                <div class="step-info-box" style="margin-bottom:0;">
                    <p><strong><i class="fas fa-info-circle"></i> Langkah Selanjutnya:</strong> Koordinator Teaching Factory kami akan segera menghubungi nomor WhatsApp Anda untuk konfirmasi teknis pengerjaan dan detail pembayaran.</p>
                </div>
            </div>
            <div class="order-modal-footer">
                <a href="#" target="_blank" class="btn btn-order-wa" id="modalBtnWA" style="flex:1; text-decoration:none; display:inline-flex; align-items:center; justify-content:center; gap:8px;">
                    <i class="fab fa-whatsapp"></i> Chat Admin (0812-8075-9980)
                </a>
                <button type="button" class="btn" style="background:#e2e8f0; color:#1e293b; padding:12px 20px; border-radius:12px; font-weight:700;" onclick="window.print()">
                    <i class="fas fa-print"></i> Cetak Bukti
                </button>
                <button type="button" class="btn" style="background:#0b2a4a; color:#fff; padding:12px 20px; border-radius:12px; font-weight:700;" onclick="closeOrderModal()">
                    Selesai
                </button>
            </div>
        </div>
    </div>

    <!-- JAVASCRIPT LOGIKA PEMESANAN PRODUK DINAMIS -->
    <script>
    const BLUD_PRODUCTS = <?= json_encode($bludProductsJson, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;

    function filterProduk(category, btn) {
        document.querySelectorAll('.filter-prod-btn').forEach(b => b.classList.remove('active'));
        btn.classList.add('active');

        const cards = document.querySelectorAll('.produk-card');
        cards.forEach(card => {
            const cardCat = card.getAttribute('data-category');
            if (category === 'Semua' || cardCat === category) {
                card.style.display = 'flex';
            } else {
                card.style.display = 'none';
            }
        });
    }

    function formatRupiah(num) {
        if (!num || num <= 0) return 'Konsultasi Khusus';
        return 'Rp ' + Number(num).toLocaleString('id-ID');
    }

    function stepQty(delta) {
        const input = document.getElementById('orderJumlah');
        if (!input) return;
        let val = parseInt(input.value, 10) || 1;
        val += delta;
        if (val < 1) val = 1;
        input.value = val;
        updateSummary();
    }

    function pilihProduk(nama, harga, label) {
        const select = document.getElementById('orderProduct');
        if (select) {
            select.value = nama;
        }
        updateSummary();

        // Scroll smooth to order form section
        const formSection = document.getElementById('form-pemesanan');
        if (formSection) {
            formSection.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }

        // Highlight form card
        const formCard = document.getElementById('orderFormBox');
        if (formCard) {
            formCard.classList.remove('form-highlight');
            void formCard.offsetWidth; // retrigger reflow
            formCard.classList.add('form-highlight');
        }

        // Focus nama input
        setTimeout(() => {
            const namaInput = document.getElementById('orderNama');
            if (namaInput) namaInput.focus();
        }, 500);
    }

    function handleProductChange() {
        updateSummary();
    }

    function handleLayananChange() {
        const layanan = document.getElementById('orderLayanan').value;
        const alamatGroup = document.getElementById('alamatGroup');
        const alamatLabel = document.querySelector('label[for="orderAlamat"]');

        if (alamatGroup) {
            if (layanan.includes('Ekspedisi') || layanan.includes('Tempat')) {
                alamatGroup.style.display = 'block';
                if (alamatLabel) alamatLabel.innerHTML = 'Alamat Pengiriman / Lokasi Pengerjaan <span class="required">*</span>';
            } else {
                if (alamatLabel) alamatLabel.innerHTML = 'Alamat / Keterangan Lokasi (Opsional)';
            }
        }
        updateSummary();
    }

    function updateSummary() {
        const select = document.getElementById('orderProduct');
        const prodName = select ? select.value : '';
        const qtyInput = document.getElementById('orderJumlah');
        const qty = parseInt(qtyInput ? qtyInput.value : 1, 10) || 1;
        const layananSelect = document.getElementById('orderLayanan');
        const layanan = layananSelect ? layananSelect.value : 'Ambil di Sekolah';

        const info = BLUD_PRODUCTS[prodName];

        const summaryProdName = document.getElementById('summaryProdName');
        const summaryProdCat = document.getElementById('summaryProdCategory');
        const summaryProdIcon = document.getElementById('summaryProdIcon');
        const summaryUnitPrice = document.getElementById('summaryUnitPrice');
        const summaryQty = document.getElementById('summaryQty');
        const summaryLayanan = document.getElementById('summaryLayanan');
        const summaryTotalPrice = document.getElementById('summaryTotalPrice');

        if (info) {
            if (summaryProdName) summaryProdName.textContent = prodName;
            if (summaryProdCat) summaryProdCat.textContent = info.cat;
            if (summaryProdIcon) summaryProdIcon.innerHTML = '<i class="fas ' + info.icon + '"></i>';
            if (summaryUnitPrice) summaryUnitPrice.textContent = info.price > 0 ? formatRupiah(info.price) : 'Sesuai Spesifikasi';
            if (summaryQty) summaryQty.textContent = qty + ' unit/layanan';
            if (summaryLayanan) summaryLayanan.textContent = layanan;

            if (summaryTotalPrice) {
                if (info.price > 0) {
                    summaryTotalPrice.textContent = formatRupiah(info.price * qty);
                } else {
                    summaryTotalPrice.textContent = 'Menyesuaikan Spesifikasi';
                }
            }
        } else {
            if (summaryProdName) summaryProdName.textContent = 'Belum Ada Produk Dipilih';
            if (summaryProdCat) summaryProdCat.textContent = 'Pilih produk di atas atau gunakan dropdown';
            if (summaryUnitPrice) summaryUnitPrice.textContent = '-';
            if (summaryQty) summaryQty.textContent = qty + ' unit';
            if (summaryLayanan) summaryLayanan.textContent = layanan;
            if (summaryTotalPrice) summaryTotalPrice.textContent = '-';
        }
    }

    function validateOrderForm() {
        const prod = document.getElementById('orderProduct').value;
        const namaInput = document.getElementById('orderNama');
        const waInput = document.getElementById('orderWhatsapp');
        const layanan = document.getElementById('orderLayanan').value;
        const alamatInput = document.getElementById('orderAlamat');

        const nama = namaInput ? namaInput.value.trim() : '';
        const waRaw = waInput ? waInput.value.trim() : '';
        const waDigits = waRaw.replace(/\D/g, '');
        const alamat = alamatInput ? alamatInput.value.trim() : '';

        if (!prod) {
            alert('Silakan pilih produk atau jasa yang ingin Anda pesan terlebih dahulu.');
            const el = document.getElementById('orderProduct');
            if (el) { el.style.borderColor = '#ef4444'; el.focus(); }
            return false;
        }
        if (!nama) {
            alert('Mohon masukkan Nama Lengkap atau Nama Instansi Anda.');
            if (namaInput) { namaInput.style.borderColor = '#ef4444'; namaInput.focus(); }
            return false;
        }
        if (!waDigits || waDigits.length < 9) {
            alert('Mohon masukkan nomor WhatsApp aktif yang valid (minimal 9 digit, contoh: 0812xxxxxxxx).');
            if (waInput) { waInput.style.borderColor = '#ef4444'; waInput.focus(); }
            return false;
        }
        if ((layanan.includes('Ekspedisi') || layanan.includes('Tempat')) && !alamat) {
            alert('Mohon lengkapi alamat pengiriman atau lokasi pengerjaan.');
            if (alamatInput) { alamatInput.style.borderColor = '#ef4444'; alamatInput.focus(); }
            return false;
        }
        return true;
    }

    function generateOrderCode() {
        const d = new Date();
        const y = d.getFullYear();
        const m = String(d.getMonth() + 1).padStart(2, '0');
        const day = String(d.getDate()).padStart(2, '0');
        const rand = Math.random().toString(36).substring(2, 6).toUpperCase();
        return 'BKKA-ORD-' + y + m + day + '-' + rand;
    }

    function sendOrderViaWhatsApp() {
        if (!validateOrderForm()) return;

        const prod = document.getElementById('orderProduct').value;
        const nama = document.getElementById('orderNama').value.trim();
        const wa = document.getElementById('orderWhatsapp').value.trim();
        const email = document.getElementById('orderEmail').value.trim();
        const qty = document.getElementById('orderJumlah').value;
        const layanan = document.getElementById('orderLayanan').value;
        const deadline = document.getElementById('orderDeadline').value;
        const alamat = document.getElementById('orderAlamat').value.trim();
        const catatan = document.getElementById('orderCatatan').value.trim();
        const metodeBayar = document.getElementById('orderMetodeBayar') ? document.getElementById('orderMetodeBayar').value : 'Transfer Bank';

        const kodePesanan = generateOrderCode();
        const info = BLUD_PRODUCTS[prod];
        const estimasiTotal = (info && info.price > 0) ? formatRupiah(info.price * parseInt(qty, 10)) : 'Menyesuaikan Spesifikasi';

        // Simpan pesanan ke database secara async
        saveOrderToBackend({
            kode_pesanan: kodePesanan,
            nama: nama,
            whatsapp: wa,
            email: email,
            produk: prod,
            jumlah: qty,
            layanan: layanan,
            alamat: alamat,
            deadline: deadline,
            catatan: catatan,
            estimasi_harga: estimasiTotal,
            metode_pembayaran: metodeBayar
        });

        // Susun Format Pesan WhatsApp
        let text = `*PEMESANAN PRODUK/JASA BLUD - SMK BHINA KARYA KARANGANYAR*\n`;
        text += `--------------------------------------------------\n`;
        text += `*Kode Tiket:* ${kodePesanan}\n`;
        text += `*Nama Pemesan:* ${nama}\n`;
        text += `*Nomor WhatsApp:* ${wa}\n`;
        if (email) text += `*Email:* ${email}\n`;
        text += `--------------------------------------------------\n`;
        text += `*Produk/Layanan:* ${prod}\n`;
        text += `*Jumlah:* ${qty} unit/layanan\n`;
        text += `*Metode Layanan:* ${layanan}\n`;
        if (deadline) text += `*Estimasi Target Selesai:* ${deadline}\n`;
        if (alamat) text += `*Alamat Pengiriman/Lokasi:* ${alamat}\n`;
        text += `*Metode Bayar:* ${metodeBayar}\n`;
        if (catatan) text += `*Catatan Spesifikasi:* ${catatan}\n`;
        text += `--------------------------------------------------\n`;
        text += `*Estimasi Biaya:* ${estimasiTotal}\n`;
        text += `--------------------------------------------------\n`;
        text += `Mohon info ketersediaan antrean dan prosedur pengerjaannya. Terima kasih!`;

        const waUrl = 'https://api.whatsapp.com/send?phone=6281280759980&text=' + encodeURIComponent(text);

        displayConfirmation({
            kode_pesanan: kodePesanan,
            nama: nama,
            whatsapp: wa,
            produk: prod,
            jumlah: qty + ' unit',
            layanan: layanan,
            deadline: deadline || 'Fleksibel / Sesuai Antrean',
            estimasi_harga: estimasiTotal,
            wa_url: waUrl
        });

        window.open(waUrl, '_blank');
    }

    function handleOrderSubmit(e) {
        e.preventDefault();
        if (!validateOrderForm()) return;

        const submitBtn = document.getElementById('btnOrderOnline');
        const originalText = submitBtn ? submitBtn.innerHTML : '';
        if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Memproses Pendaftaran...';
        }

        const prod = document.getElementById('orderProduct').value;
        const nama = document.getElementById('orderNama').value.trim();
        const wa = document.getElementById('orderWhatsapp').value.trim();
        const email = document.getElementById('orderEmail').value.trim();
        const qty = document.getElementById('orderJumlah').value;
        const layanan = document.getElementById('orderLayanan').value;
        const deadline = document.getElementById('orderDeadline').value;
        const alamat = document.getElementById('orderAlamat').value.trim();
        const catatan = document.getElementById('orderCatatan').value.trim();
        const metodeBayar = document.getElementById('orderMetodeBayar') ? document.getElementById('orderMetodeBayar').value : 'Transfer Bank';

        const kodePesanan = generateOrderCode();
        const info = BLUD_PRODUCTS[prod];
        const estimasiTotal = (info && info.price > 0) ? formatRupiah(info.price * parseInt(qty, 10)) : 'Menyesuaikan Spesifikasi';

        const orderData = {
            kode_pesanan: kodePesanan,
            nama: nama,
            whatsapp: wa,
            email: email,
            produk: prod,
            jumlah: qty,
            layanan: layanan,
            alamat: alamat,
            deadline: deadline,
            catatan: catatan,
            estimasi_harga: estimasiTotal,
            metode_pembayaran: metodeBayar
        };

        let waText = `*PEMESANAN PRODUK/JASA BLUD - SMK BHINA KARYA KARANGANYAR*\n`;
        waText += `*Kode Tiket:* ${kodePesanan}\n`;
        waText += `*Nama:* ${nama} (${wa})\n`;
        waText += `*Produk:* ${prod} (${qty} unit)\n`;
        waText += `*Estimasi:* ${estimasiTotal}\n`;
        waText += `Saya sudah mengisi formulir online di website. Mohon dicek.`;
        const waUrl = 'https://api.whatsapp.com/send?phone=6281280759980&text=' + encodeURIComponent(waText);

        saveOrderToBackend(orderData, function() {
            if (submitBtn) {
                submitBtn.disabled = false;
                submitBtn.innerHTML = originalText;
            }
            displayConfirmation({
                kode_pesanan: kodePesanan,
                nama: nama,
                whatsapp: wa,
                produk: prod,
                jumlah: qty + ' unit',
                layanan: layanan,
                deadline: deadline || 'Fleksibel / Sesuai Antrean',
                estimasi_harga: estimasiTotal,
                wa_url: waUrl
            });
        });
    }

    function saveOrderToBackend(data, callback) {
        fetch('proses-pesanan', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(data)
        })
        .then(res => res.json())
        .then(resData => {
            if (callback) callback(resData);
        })
        .catch(err => {
            if (callback) callback({ success: true, offline: true });
        });
    }

    function displayConfirmation(data) {
        const el = id => document.getElementById(id);

        if (el('inlineKodePesanan')) el('inlineKodePesanan').textContent = data.kode_pesanan;
        if (el('inlineTanggalPesanan')) {
            const now = new Date();
            el('inlineTanggalPesanan').textContent = now.toLocaleDateString('id-ID', {
                day: 'numeric', month: 'short', year: 'numeric'
            }) + ' • ' + now.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' }) + ' WIB';
        }
        if (el('inlineNama')) el('inlineNama').textContent = data.nama;
        if (el('inlineWa')) el('inlineWa').textContent = data.whatsapp;
        if (el('inlineProduk')) el('inlineProduk').textContent = data.produk;
        if (el('inlineJumlahLayanan')) el('inlineJumlahLayanan').textContent = data.jumlah + ' (' + (data.layanan || 'Ambil di Sekolah') + ')';
        if (el('inlineTotal')) el('inlineTotal').textContent = data.estimasi_harga;

        const inlineBtnWA = el('inlineBtnWA');
        if (inlineBtnWA && data.wa_url) {
            inlineBtnWA.href = data.wa_url;
            inlineBtnWA.onclick = function() {
                window.open(data.wa_url, '_blank');
                return true;
            };
        }

        const inlineBox = el('orderSuccessInline');
        if (inlineBox) {
            inlineBox.style.display = 'block';
        }

        if (el('modalKodePesanan')) el('modalKodePesanan').textContent = data.kode_pesanan;
        if (el('modalNama')) el('modalNama').textContent = data.nama;
        if (el('modalWa')) el('modalWa').textContent = data.whatsapp;
        if (el('modalProduk')) el('modalProduk').textContent = data.produk;
        if (el('modalJumlah')) el('modalJumlah').textContent = data.jumlah;
        if (el('modalLayanan')) el('modalLayanan').textContent = data.layanan;
        if (el('modalDeadline')) el('modalDeadline').textContent = data.deadline;
        if (el('modalTotal')) el('modalTotal').textContent = data.estimasi_harga;

        const btnWA = el('modalBtnWA');
        if (btnWA && data.wa_url) {
            btnWA.href = data.wa_url;
            btnWA.onclick = function() {
                window.open(data.wa_url, '_blank');
                return true;
            };
        }

        const modal = el('orderModal');
        if (modal) {
            modal.classList.add('active');
            document.body.style.overflow = 'hidden';
        }

        setTimeout(() => {
            const target = el('orderSuccessInline') || el('orderFormBox');
            if (target) {
                target.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
        }, 120);
    }

    function closeOrderModal() {
        const modal = document.getElementById('orderModal');
        if (modal) modal.classList.remove('active');
        document.body.style.overflow = '';

        const inlineBox = document.getElementById('orderSuccessInline') || document.getElementById('orderFormBox');
        if (inlineBox) {
            inlineBox.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
    }

    function reopenOrderModal() {
        const modal = document.getElementById('orderModal');
        if (modal) {
            modal.classList.add('active');
            document.body.style.overflow = 'hidden';
        }
    }

    function copyOrderTicket() {
        const codeElem = document.getElementById('inlineKodePesanan') || document.getElementById('modalKodePesanan');
        if (!codeElem) return;
        const code = codeElem.textContent.trim();

        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(code).then(() => {
                const btnText = document.getElementById('btnCopyText');
                if (btnText) {
                    const original = btnText.textContent;
                    btnText.textContent = 'Tersalin! ✓';
                    setTimeout(() => { btnText.textContent = original; }, 2000);
                } else {
                    alert('Nomor tiket berhasil disalin: ' + code);
                }
            }).catch(() => {
                prompt('Salin nomor tiket Anda:', code);
            });
        } else {
            prompt('Salin nomor tiket Anda:', code);
        }
    }

    function resetOrderFormToNew() {
        const inlineBox = document.getElementById('orderSuccessInline');
        if (inlineBox) inlineBox.style.display = 'none';

        const form = document.getElementById('produkOrderForm');
        if (form) form.reset();

        updateSummary();

        const formBox = document.getElementById('orderFormBox');
        if (formBox) {
            formBox.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
    }

    document.addEventListener('DOMContentLoaded', function() {
        updateSummary();
    });
    </script>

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

    <div class="chat-float-btn" id="chatFloatBtn"><i class="fas fa-robot"></i></div>
    <div class="chat-popup" id="chatPopup">
        <div class="chat-popup-header"><i class="fas fa-robot"></i><span>Asisten BKKA</span><small><i class="fas fa-circle" style="color:#4ade80;"></i> Online</small><button class="chat-popup-close" id="chatPopupClose"><i class="fas fa-times"></i></button></div>
        <div class="chat-box" id="chatBox"><div class="chat-msg bot">Halo! Saya asisten SMK Bhina Karya Karanganyar. Tanyakan tentang SPMB, jurusan, fasilitas, prestasi, atau info lainnya.</div></div>
        <div class="chat-input-area"><input type="text" id="chatInput" placeholder="Ketik pertanyaan..." /><button id="chatSend"><i class="fas fa-paper-plane"></i></button></div>
    </div>
    <script src="assets/js/script.js"></script>
</body>
</html>
