<?php
/**
 * Panel Pengelola Bursa Kerja Khusus (BKK) & Career Center
 * SMK Bhina Karya Karanganyar
 * Full CRUD: Lowongan Kerja, Mitra Industri, dan Pelamar Kerja Masuk
 */
require_once __DIR__ . '/admin_auth.php';
require_once __DIR__ . '/admin_header.php';

global $pdo;
$msg_success = '';
$msg_error = '';

// ==========================================
// 1. SETUP DATABASE OTOMATIS & AUTO-SEEDING
// ==========================================
try {
    // Tabel 1: Lowongan BKK
    $pdo->exec("CREATE TABLE IF NOT EXISTS bkk_lowongan (
        id INT AUTO_INCREMENT PRIMARY KEY,
        judul VARCHAR(150) NOT NULL,
        perusahaan VARCHAR(150) NOT NULL,
        logo_perusahaan VARCHAR(255) DEFAULT NULL,
        kategori_keahlian VARCHAR(100) DEFAULT 'Semua Jurusan',
        tipe_pekerjaan VARCHAR(50) DEFAULT 'Penuh Waktu',
        lokasi VARCHAR(150) NOT NULL,
        gaji VARCHAR(100) DEFAULT 'Standar UMR / Kompetitif',
        persyaratan TEXT NOT NULL,
        deskripsi TEXT NOT NULL,
        kontak_daftar VARCHAR(150) DEFAULT NULL,
        batas_waktu DATE DEFAULT NULL,
        kuota_posisi INT DEFAULT 5,
        status ENUM('Buka', 'Tutup', 'Draft') DEFAULT 'Buka',
        urutan INT DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    // Tabel 2: Mitra Industri BKK
    $pdo->exec("CREATE TABLE IF NOT EXISTS bkk_mitra (
        id INT AUTO_INCREMENT PRIMARY KEY,
        nama_perusahaan VARCHAR(150) NOT NULL,
        bidang_industri VARCHAR(150) NOT NULL,
        logo VARCHAR(255) DEFAULT NULL,
        lokasi VARCHAR(150) NOT NULL,
        status_kerjasama VARCHAR(50) DEFAULT 'MoU Aktif',
        website VARCHAR(255) DEFAULT NULL,
        deskripsi TEXT DEFAULT NULL,
        urutan INT DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    // Tabel 3: Pelamar / Alumni Pendaftar Lamaran
    $pdo->exec("CREATE TABLE IF NOT EXISTS bkk_pelamar (
        id INT AUTO_INCREMENT PRIMARY KEY,
        lowongan_id INT NOT NULL,
        nama_lengkap VARCHAR(150) NOT NULL,
        nisn VARCHAR(20) DEFAULT NULL,
        tahun_lulus VARCHAR(10) NOT NULL,
        jurusan VARCHAR(100) NOT NULL,
        no_wa VARCHAR(30) NOT NULL,
        email VARCHAR(150) NOT NULL,
        alamat TEXT DEFAULT NULL,
        ringkasan_keahlian TEXT DEFAULT NULL,
        link_cv VARCHAR(255) DEFAULT NULL,
        status_seleksi ENUM('Berkas Masuk', 'Lolos Administrasi', 'Tes / Wawancara', 'Diterima Kerja', 'Tidak Lolos') DEFAULT 'Berkas Masuk',
        catatan TEXT DEFAULT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    // Auto seed lowongan jika kosong
    $countLowongan = (int)$pdo->query("SELECT COUNT(*) FROM bkk_lowongan")->fetchColumn();
    if ($countLowongan === 0) {
        $sampleLowongan = [
            [
                'judul' => 'Operator Mesin CNC & Bubut Konvensional',
                'perusahaan' => 'PT Sanoh Indonesia',
                'logo_perusahaan' => 'https://images.unsplash.com/photo-1581092160607-ee22621dd758?w=400&q=80',
                'kategori_keahlian' => 'Teknik Pemesinan',
                'tipe_pekerjaan' => 'Penuh Waktu',
                'lokasi' => 'Kawasan Industri Cikarang, Bekasi',
                'gaji' => 'Standar UMK Bekasi + Lembur & Mess',
                'persyaratan' => "• Lulusan SMK Teknik Pemesinan / Mesin Industri\n• Pria, usia maks 22 tahun\n• Mampu membaca gambar teknik 2D/3D\n• Mahir mengoperasikan mesin bubut/CNC\n• Sehat jasmani, tidak buta warna",
                'deskripsi' => 'Bertanggung jawab atas pengoperasian mesin CNC dan pemesinan presisi untuk pembuatan komponen otomotif internasional sesuai target standar toleransi.',
                'kontak_daftar' => '081280759980',
                'batas_waktu' => date('Y-m-d', strtotime('+30 days')),
                'kuota_posisi' => 15,
                'status' => 'Buka',
                'urutan' => 1
            ],
            [
                'judul' => 'Junior Web Developer & IT Support',
                'perusahaan' => 'PT Telkom Akses (Telkom Group)',
                'logo_perusahaan' => 'https://images.unsplash.com/photo-1517694712202-14dd9538aa97?w=400&q=80',
                'kategori_keahlian' => 'PPLG / Rekayasa Perangkat Lunak',
                'tipe_pekerjaan' => 'Penuh Waktu',
                'lokasi' => 'Solo & Karanganyar',
                'gaji' => 'UMK Karanganyar + Insentif Project',
                'persyaratan' => "• Lulusan SMK jurusan PPLG / RPL / Multimedia\n• Pria/Wanita usia maks 23 tahun\n• Menguasai dasar HTML, CSS, JavaScript, PHP & MySQL\n• Mengerti troubleshooting jaringan komputer dasar\n• Memiliki portofolio aplikasi web/sistem sederhana",
                'deskripsi' => 'Mendukung pemeliharaan website internal, integrasi database laporan monitoring layanan, serta bantuan teknis infrastruktur software perusahaan.',
                'kontak_daftar' => '081280759980',
                'batas_waktu' => date('Y-m-d', strtotime('+20 days')),
                'kuota_posisi' => 4,
                'status' => 'Buka',
                'urutan' => 2
            ],
            [
                'judul' => 'Teknisi Mekanik Kendaraan & Spooring Balancing',
                'perusahaan' => 'Astra International - Auto2000',
                'logo_perusahaan' => 'https://images.unsplash.com/photo-1486006920555-c77dce18193b?w=400&q=80',
                'kategori_keahlian' => 'Teknik Kendaraan Ringan',
                'tipe_pekerjaan' => 'Kontrak',
                'lokasi' => 'Surakarta & Karanganyar',
                'gaji' => 'UMR Solo Raya + Bonus Service',
                'persyaratan' => "• Lulusan SMK Teknik Kendaraan Ringan (TKR)\n• Pria, usia maks 21 tahun\n• Memahami tune up mesin bensin/diesel, EFI sistem kelistrikan\n• Memiliki SIM A/C menjadi nilai tambah\n• Disiplin, pekerja keras, dan komunikatif",
                'deskripsi' => 'Melakukan pemeliharaan berkala kendaraan roda empat, servis kelistrikan, rem, suspensi, spooring-balancing, dan inspeksi pra-serah terima pelanggan.',
                'kontak_daftar' => '081280759980',
                'batas_waktu' => date('Y-m-d', strtotime('+25 days')),
                'kuota_posisi' => 8,
                'status' => 'Buka',
                'urutan' => 3
            ],
            [
                'judul' => 'Junior Unity Game Programmer & Asset Designer',
                'perusahaan' => 'Studio Game Kreasi Digital Nusantara',
                'logo_perusahaan' => 'https://images.unsplash.com/photo-1550745165-9bc0b252726f?w=400&q=80',
                'kategori_keahlian' => 'PPLG / Rekayasa Perangkat Lunak',
                'tipe_pekerjaan' => 'Magang / PKL',
                'lokasi' => 'Yogyakarta (Hybrid / Remote)',
                'gaji' => 'Uang Saku Magang Rp 1.500.000 + Fasilitas PC',
                'persyaratan' => "• Siswa tingkat akhir atau alumni SMK PPLG\n• Menguasai Unity Engine 2D/3D & bahasa C# dasar\n• Mengerti logika game loop, physics, dan UI game\n• Memiliki karya/demo project game yang bisa dimainkan",
                'deskripsi' => 'Bergabung dalam tim produksi indie game untuk implementasi gameplay mechanics, UI interaction, dan bug fixing pada game Android & Steam PC.',
                'kontak_daftar' => '081280759980',
                'batas_waktu' => date('Y-m-d', strtotime('+15 days')),
                'kuota_posisi' => 3,
                'status' => 'Buka',
                'urutan' => 4
            ],
            [
                'judul' => 'Mekanik Sepeda Motor & AHASS Specialist',
                'perusahaan' => 'Bengkel Resmi Astra Honda Motor (AHASS)',
                'logo_perusahaan' => 'https://images.unsplash.com/photo-1558981403-c5f9899a28bc?w=400&q=80',
                'kategori_keahlian' => 'Teknik Kendaraan Ringan',
                'tipe_pekerjaan' => 'Penuh Waktu',
                'lokasi' => 'Karanganyar',
                'gaji' => 'Standar UMK Karanganyar + Insentif Part',
                'persyaratan' => "• Lulusan SMK Teknik Otomotif / Kendaraan Ringan\n• Pria, usia maks 22 tahun\n• Menguasai servis injeksi PGM-FI motor Honda\n• Jujur, teliti, bersedia bekerja target tim",
                'deskripsi' => 'Melayani servis berkala, overhaul mesin matic/manual, pembersihan injector, serta penggantian spare part orisinil Honda kepada pelanggan setia.',
                'kontak_daftar' => '081280759980',
                'batas_waktu' => date('Y-m-d', strtotime('+40 days')),
                'kuota_posisi' => 6,
                'status' => 'Buka',
                'urutan' => 5
            ]
        ];

        $ins = $pdo->prepare("INSERT INTO bkk_lowongan (judul, perusahaan, logo_perusahaan, kategori_keahlian, tipe_pekerjaan, lokasi, gaji, persyaratan, deskripsi, kontak_daftar, batas_waktu, kuota_posisi, status, urutan) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        foreach ($sampleLowongan as $sl) {
            $ins->execute([
                $sl['judul'], $sl['perusahaan'], $sl['logo_perusahaan'], $sl['kategori_keahlian'],
                $sl['tipe_pekerjaan'], $sl['lokasi'], $sl['gaji'], $sl['persyaratan'],
                $sl['deskripsi'], $sl['kontak_daftar'], $sl['batas_waktu'], $sl['kuota_posisi'],
                $sl['status'], $sl['urutan']
            ]);
        }
    }

    // Auto seed mitra jika kosong
    $countMitra = (int)$pdo->query("SELECT COUNT(*) FROM bkk_mitra")->fetchColumn();
    if ($countMitra === 0) {
        $sampleMitra = [
            ['nama_perusahaan' => 'PT Sanoh Indonesia', 'bidang_industri' => 'Komponen Otomotif & Presisi Mesin', 'logo' => 'https://images.unsplash.com/photo-1581092160607-ee22621dd758?w=200&q=80', 'lokasi' => 'Cikarang, Jawa Barat', 'status_kerjasama' => 'MoU Aktif Rekrutmen', 'website' => 'https://sanoh.co.id', 'urutan' => 1],
            ['nama_perusahaan' => 'PT Astra International Tbk', 'bidang_industri' => 'Otomotif & Distribusi Kendaraan', 'logo' => 'https://images.unsplash.com/photo-1486006920555-c77dce18193b?w=200&q=80', 'lokasi' => 'Jakarta & Solo Raya', 'status_kerjasama' => 'MoU Aktif Rekrutmen', 'website' => 'https://astra.co.id', 'urutan' => 2],
            ['nama_perusahaan' => 'PT Telkom Indonesia (Persero) Tbk', 'bidang_industri' => 'Telekomunikasi & Layanan Digital', 'logo' => 'https://images.unsplash.com/photo-1517694712202-14dd9538aa97?w=200&q=80', 'lokasi' => 'Solo Raya', 'status_kerjasama' => 'Mitra Penyaluran & Magang', 'website' => 'https://telkom.co.id', 'urutan' => 3],
            ['nama_perusahaan' => 'PT Toyota Motor Manufacturing Indonesia', 'bidang_industri' => 'Manufaktur Perakitan Mobil', 'logo' => 'https://images.unsplash.com/photo-1581092335397-9583fe92d232?w=200&q=80', 'lokasi' => 'Karawang, Jawa Barat', 'status_kerjasama' => 'MoU Rekrutmen Nasional', 'website' => 'https://toyota.co.id', 'urutan' => 4],
            ['nama_perusahaan' => 'CV Karya Vokasi Mandiri', 'bidang_industri' => 'Fabrikasi Mesin & Bubut Presisi', 'logo' => 'https://images.unsplash.com/photo-1504917599217-d4dc5ebe6122?w=200&q=80', 'lokasi' => 'Karanganyar', 'status_kerjasama' => 'Mitra Industri Lokal', 'website' => '', 'urutan' => 5],
            ['nama_perusahaan' => 'Studio Game Kreasi Digital', 'bidang_industri' => 'Pengembangan Game & Software', 'logo' => 'https://images.unsplash.com/photo-1550745165-9bc0b252726f?w=200&q=80', 'lokasi' => 'Yogyakarta', 'status_kerjasama' => 'Penyaluran Magang PPLG', 'website' => '', 'urutan' => 6]
        ];

        $insM = $pdo->prepare("INSERT INTO bkk_mitra (nama_perusahaan, bidang_industri, logo, lokasi, status_kerjasama, website, urutan) VALUES (?, ?, ?, ?, ?, ?, ?)");
        foreach ($sampleMitra as $sm) {
            $insM->execute([$sm['nama_perusahaan'], $sm['bidang_industri'], $sm['logo'], $sm['lokasi'], $sm['status_kerjasama'], $sm['website'], $sm['urutan']]);
        }
    }

    // Auto seed pelamar contoh jika kosong
    $countPelamar = (int)$pdo->query("SELECT COUNT(*) FROM bkk_pelamar")->fetchColumn();
    if ($countPelamar === 0) {
        $firstLow = (int)$pdo->query("SELECT id FROM bkk_lowongan ORDER BY id ASC LIMIT 1")->fetchColumn();
        if ($firstLow > 0) {
            $samplePelamar = [
                [
                    'lowongan_id' => $firstLow,
                    'nama_lengkap' => 'Bagus Pratama Putra',
                    'nisn' => '0068472910',
                    'tahun_lulus' => '2025',
                    'jurusan' => 'Teknik Pemesinan',
                    'no_wa' => '081234567890',
                    'email' => 'baguspratama@gmail.com',
                    'alamat' => 'Tasikmadu, Karanganyar',
                    'ringkasan_keahlian' => 'Sertifikat BNSP Operator Mesin Bubut & CNC. Berpengalaman PKL 6 bulan di industri manufaktur.',
                    'link_cv' => 'https://drive.google.com/sample_cv_bagus.pdf',
                    'status_seleksi' => 'Lolos Administrasi',
                    'catatan' => 'Berkas lengkap. Diundang tes fisik & wawancara di kampus BKKA hari Kamis.'
                ],
                [
                    'lowongan_id' => $firstLow,
                    'nama_lengkap' => 'Rizky Dwi Anggoro',
                    'nisn' => '0059182341',
                    'tahun_lulus' => '2024',
                    'jurusan' => 'Teknik Pemesinan',
                    'no_wa' => '082198765432',
                    'email' => 'rizkydwi@gmail.com',
                    'alamat' => 'Kebakkramat, Karanganyar',
                    'ringkasan_keahlian' => 'Menguasai mesin bubut konvensional dan frais. Sehat jasmani tanpa kacamata.',
                    'link_cv' => 'https://drive.google.com/sample_cv_rizky.pdf',
                    'status_seleksi' => 'Berkas Masuk',
                    'catatan' => 'Menunggu verifikasi nilai rapor dan sertifikat.'
                ]
            ];
            $insP = $pdo->prepare("INSERT INTO bkk_pelamar (lowongan_id, nama_lengkap, nisn, tahun_lulus, jurusan, no_wa, email, alamat, ringkasan_keahlian, link_cv, status_seleksi, catatan) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            foreach ($samplePelamar as $sp) {
                $insP->execute([$sp['lowongan_id'], $sp['nama_lengkap'], $sp['nisn'], $sp['tahun_lulus'], $sp['jurusan'], $sp['no_wa'], $sp['email'], $sp['alamat'], $sp['ringkasan_keahlian'], $sp['link_cv'], $sp['status_seleksi'], $sp['catatan']]);
            }
        }
    }

} catch (Throwable $e) {
    $msg_error = 'Database Setup Error: ' . $e->getMessage();
}

// Helper upload gambar
function upload_bkk_image($fileField, $subDir = 'bkk') {
    if (!isset($_FILES[$fileField]) || $_FILES[$fileField]['error'] !== UPLOAD_ERR_OK) {
        return null;
    }
    $file = $_FILES[$fileField];
    $allowedMimes = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);

    if (!in_array($mime, $allowedMimes, true)) {
        throw new Exception('Format file harus berupa gambar (JPG, PNG, WebP).');
    }
    if ($file['size'] > 4 * 1024 * 1024) {
        throw new Exception('Ukuran berkas gambar maksimal 4MB.');
    }

    $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = $subDir . '_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . strtolower($ext);
    $uploadDir = dirname(__DIR__) . '/uploads/' . $subDir;
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }
    $targetPath = $uploadDir . '/' . $filename;
    if (!move_uploaded_file($file['tmp_name'], $targetPath)) {
        throw new Exception('Gagal menyimpan file upload ke server.');
    }
    return 'uploads/' . $subDir . '/' . $filename;
}

// ==========================================
// 2. PROSES FORM POST (CRUD BKK)
// ==========================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_validate();
    $action = $_POST['action'] ?? '';

    try {
        // --- A. TAMBAH LOWONGAN ---
        if ($action === 'tambah_lowongan') {
            $judul = clean_str($_POST['judul'] ?? '');
            $perusahaan = clean_str($_POST['perusahaan'] ?? '');
            $kategori_keahlian = clean_str($_POST['kategori_keahlian'] ?? 'Semua Jurusan');
            $tipe_pekerjaan = clean_str($_POST['tipe_pekerjaan'] ?? 'Penuh Waktu');
            $lokasi = clean_str($_POST['lokasi'] ?? '');
            $gaji = clean_str($_POST['gaji'] ?? 'Standar UMR');
            $persyaratan = trim($_POST['persyaratan'] ?? '');
            $deskripsi = trim($_POST['deskripsi'] ?? '');
            $kontak_daftar = clean_str($_POST['kontak_daftar'] ?? '');
            $batas_waktu = !empty($_POST['batas_waktu']) ? $_POST['batas_waktu'] : null;
            $kuota_posisi = (int)($_POST['kuota_posisi'] ?? 5);
            $status = clean_str($_POST['status'] ?? 'Buka');
            $urutan = (int)($_POST['urutan'] ?? 0);

            if ($judul === '' || $perusahaan === '' || $lokasi === '' || $persyaratan === '') {
                throw new Exception('Judul, Perusahaan, Lokasi, dan Persyaratan wajib diisi.');
            }

            $logoPath = null;
            if (isset($_FILES['logo_file']) && $_FILES['logo_file']['error'] === UPLOAD_ERR_OK) {
                $logoPath = upload_bkk_image('logo_file', 'bkk');
            } elseif (!empty($_POST['logo_url'])) {
                $logoPath = clean_str($_POST['logo_url']);
            }

            $stmt = $pdo->prepare("INSERT INTO bkk_lowongan (judul, perusahaan, logo_perusahaan, kategori_keahlian, tipe_pekerjaan, lokasi, gaji, persyaratan, deskripsi, kontak_daftar, batas_waktu, kuota_posisi, status, urutan) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$judul, $perusahaan, $logoPath, $kategori_keahlian, $tipe_pekerjaan, $lokasi, $gaji, $persyaratan, $deskripsi, $kontak_daftar, $batas_waktu, $kuota_posisi, $status, $urutan]);

            $msg_success = "Lowongan kerja '{$judul}' berhasil ditambahkan ke bursa kerja BKK!";
        }

        // --- B. EDIT LOWONGAN ---
        elseif ($action === 'edit_lowongan') {
            $id = (int)($_POST['id'] ?? 0);
            $judul = clean_str($_POST['judul'] ?? '');
            $perusahaan = clean_str($_POST['perusahaan'] ?? '');
            $kategori_keahlian = clean_str($_POST['kategori_keahlian'] ?? 'Semua Jurusan');
            $tipe_pekerjaan = clean_str($_POST['tipe_pekerjaan'] ?? 'Penuh Waktu');
            $lokasi = clean_str($_POST['lokasi'] ?? '');
            $gaji = clean_str($_POST['gaji'] ?? 'Standar UMR');
            $persyaratan = trim($_POST['persyaratan'] ?? '');
            $deskripsi = trim($_POST['deskripsi'] ?? '');
            $kontak_daftar = clean_str($_POST['kontak_daftar'] ?? '');
            $batas_waktu = !empty($_POST['batas_waktu']) ? $_POST['batas_waktu'] : null;
            $kuota_posisi = (int)($_POST['kuota_posisi'] ?? 5);
            $status = clean_str($_POST['status'] ?? 'Buka');
            $urutan = (int)($_POST['urutan'] ?? 0);

            if ($id <= 0 || $judul === '' || $perusahaan === '') {
                throw new Exception('Data lowongan yang diedit tidak valid.');
            }

            $curr = $pdo->prepare("SELECT logo_perusahaan FROM bkk_lowongan WHERE id = ?");
            $curr->execute([$id]);
            $currLogo = $curr->fetchColumn();

            $logoPath = $currLogo;
            if (!empty($_POST['hapus_logo'])) {
                $logoPath = null;
            }

            if (isset($_FILES['logo_file']) && $_FILES['logo_file']['error'] === UPLOAD_ERR_OK) {
                $logoPath = upload_bkk_image('logo_file', 'bkk');
            } elseif (!empty($_POST['logo_url'])) {
                $logoPath = clean_str($_POST['logo_url']);
            }

            $stmt = $pdo->prepare("UPDATE bkk_lowongan SET judul = ?, perusahaan = ?, logo_perusahaan = ?, kategori_keahlian = ?, tipe_pekerjaan = ?, lokasi = ?, gaji = ?, persyaratan = ?, deskripsi = ?, kontak_daftar = ?, batas_waktu = ?, kuota_posisi = ?, status = ?, urutan = ? WHERE id = ?");
            $stmt->execute([$judul, $perusahaan, $logoPath, $kategori_keahlian, $tipe_pekerjaan, $lokasi, $gaji, $persyaratan, $deskripsi, $kontak_daftar, $batas_waktu, $kuota_posisi, $status, $urutan, $id]);

            $msg_success = "Data lowongan kerja '{$judul}' berhasil diperbarui!";
        }

        // --- C. TOGGLE STATUS LOWONGAN ---
        elseif ($action === 'toggle_lowongan') {
            $id = (int)($_POST['id'] ?? 0);
            $stmt = $pdo->prepare("SELECT status, judul FROM bkk_lowongan WHERE id = ?");
            $stmt->execute([$id]);
            $low = $stmt->fetch();
            if ($low) {
                $newStatus = ($low['status'] === 'Buka') ? 'Tutup' : 'Buka';
                $upd = $pdo->prepare("UPDATE bkk_lowongan SET status = ? WHERE id = ?");
                $upd->execute([$newStatus, $id]);
                $msg_success = "Status lowongan '{$low['judul']}' diubah menjadi: {$newStatus}.";
            }
        }

        // --- D. HAPUS LOWONGAN ---
        elseif ($action === 'hapus_lowongan') {
            $id = (int)($_POST['id'] ?? 0);
            $stmt = $pdo->prepare("SELECT judul FROM bkk_lowongan WHERE id = ?");
            $stmt->execute([$id]);
            $j = $stmt->fetchColumn();
            if ($j) {
                $del = $pdo->prepare("DELETE FROM bkk_lowongan WHERE id = ?");
                $del->execute([$id]);
                // Hapus juga riwayat pelamar terkait
                $pdo->prepare("DELETE FROM bkk_pelamar WHERE lowongan_id = ?")->execute([$id]);
                $msg_success = "Lowongan kerja '{$j}' beserta berkas pelamar terkait berhasil dihapus.";
            }
        }

        // --- E. TAMBAH MITRA INDUSTRI ---
        elseif ($action === 'tambah_mitra') {
            $nama = clean_str($_POST['nama_perusahaan'] ?? '');
            $bidang = clean_str($_POST['bidang_industri'] ?? '');
            $lokasi = clean_str($_POST['lokasi'] ?? '');
            $status_kerjasama = clean_str($_POST['status_kerjasama'] ?? 'MoU Aktif');
            $website = clean_str($_POST['website'] ?? '');
            $deskripsi = trim($_POST['deskripsi'] ?? '');
            $urutan = (int)($_POST['urutan'] ?? 0);

            if ($nama === '' || $bidang === '') {
                throw new Exception('Nama Perusahaan dan Bidang Industri wajib diisi.');
            }

            $logoPath = null;
            if (isset($_FILES['logo_mitra_file']) && $_FILES['logo_mitra_file']['error'] === UPLOAD_ERR_OK) {
                $logoPath = upload_bkk_image('logo_mitra_file', 'mitra');
            } elseif (!empty($_POST['logo_mitra_url'])) {
                $logoPath = clean_str($_POST['logo_mitra_url']);
            }

            $stmt = $pdo->prepare("INSERT INTO bkk_mitra (nama_perusahaan, bidang_industri, logo, lokasi, status_kerjasama, website, deskripsi, urutan) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$nama, $bidang, $logoPath, $lokasi, $status_kerjasama, $website, $deskripsi, $urutan]);

            $msg_success = "Mitra Industri '{$nama}' berhasil ditambahkan ke daftar DUDI BKK!";
        }

        // --- F. EDIT MITRA INDUSTRI ---
        elseif ($action === 'edit_mitra') {
            $id = (int)($_POST['id'] ?? 0);
            $nama = clean_str($_POST['nama_perusahaan'] ?? '');
            $bidang = clean_str($_POST['bidang_industri'] ?? '');
            $lokasi = clean_str($_POST['lokasi'] ?? '');
            $status_kerjasama = clean_str($_POST['status_kerjasama'] ?? 'MoU Aktif');
            $website = clean_str($_POST['website'] ?? '');
            $deskripsi = trim($_POST['deskripsi'] ?? '');
            $urutan = (int)($_POST['urutan'] ?? 0);

            if ($id <= 0 || $nama === '') {
                throw new Exception('Data mitra tidak valid.');
            }

            $curr = $pdo->prepare("SELECT logo FROM bkk_mitra WHERE id = ?");
            $curr->execute([$id]);
            $logoPath = $curr->fetchColumn();

            if (!empty($_POST['hapus_logo_mitra'])) {
                $logoPath = null;
            }

            if (isset($_FILES['logo_mitra_file']) && $_FILES['logo_mitra_file']['error'] === UPLOAD_ERR_OK) {
                $logoPath = upload_bkk_image('logo_mitra_file', 'mitra');
            } elseif (!empty($_POST['logo_mitra_url'])) {
                $logoPath = clean_str($_POST['logo_mitra_url']);
            }

            $stmt = $pdo->prepare("UPDATE bkk_mitra SET nama_perusahaan = ?, bidang_industri = ?, logo = ?, lokasi = ?, status_kerjasama = ?, website = ?, deskripsi = ?, urutan = ? WHERE id = ?");
            $stmt->execute([$nama, $bidang, $logoPath, $lokasi, $status_kerjasama, $website, $deskripsi, $urutan, $id]);

            $msg_success = "Data mitra industri '{$nama}' berhasil diperbarui!";
        }

        // --- G. HAPUS MITRA ---
        elseif ($action === 'hapus_mitra') {
            $id = (int)($_POST['id'] ?? 0);
            $stmt = $pdo->prepare("SELECT nama_perusahaan FROM bkk_mitra WHERE id = ?");
            $stmt->execute([$id]);
            $nm = $stmt->fetchColumn();
            if ($nm) {
                $pdo->prepare("DELETE FROM bkk_mitra WHERE id = ?")->execute([$id]);
                $msg_success = "Mitra Industri '{$nm}' berhasil dihapus.";
            }
        }

        // --- H. UPDATE STATUS PELAMAR ---
        elseif ($action === 'update_pelamar_status') {
            $id = (int)($_POST['id'] ?? 0);
            $status_seleksi = clean_str($_POST['status_seleksi'] ?? 'Berkas Masuk');
            $catatan = trim($_POST['catatan'] ?? '');

            if ($id > 0) {
                $stmt = $pdo->prepare("UPDATE bkk_pelamar SET status_seleksi = ?, catatan = ? WHERE id = ?");
                $stmt->execute([$status_seleksi, $catatan, $id]);
                $msg_success = "Status pelamar berhasil diperbarui menjadi: {$status_seleksi}!";
            }
        }

        // --- I. HAPUS PELAMAR ---
        elseif ($action === 'hapus_pelamar') {
            $id = (int)($_POST['id'] ?? 0);
            $stmt = $pdo->prepare("SELECT nama_lengkap FROM bkk_pelamar WHERE id = ?");
            $stmt->execute([$id]);
            $np = $stmt->fetchColumn();
            if ($np) {
                $pdo->prepare("DELETE FROM bkk_pelamar WHERE id = ?")->execute([$id]);
                $msg_success = "Data pelamar '{$np}' berhasil dihapus.";
            }
        }

    } catch (Throwable $e) {
        $msg_error = $e->getMessage();
    }
}

// ==========================================
// 3. QUERY DATA & STATISTIK
// ==========================================
$tab = clean_str($_GET['tab'] ?? 'lowongan');
$q = clean_str($_GET['q'] ?? '');
$kategori_filter = clean_str($_GET['kategori'] ?? '');
$status_filter = clean_str($_GET['status'] ?? '');

// Statistik Umum BKK
$totalLowongan = (int)$pdo->query("SELECT COUNT(*) FROM bkk_lowongan")->fetchColumn();
$lowonganBuka = (int)$pdo->query("SELECT COUNT(*) FROM bkk_lowongan WHERE status = 'Buka'")->fetchColumn();
$totalMitra = (int)$pdo->query("SELECT COUNT(*) FROM bkk_mitra")->fetchColumn();
$totalPelamar = (int)$pdo->query("SELECT COUNT(*) FROM bkk_pelamar")->fetchColumn();
$pelamarDiterima = (int)$pdo->query("SELECT COUNT(*) FROM bkk_pelamar WHERE status_seleksi = 'Diterima Kerja'")->fetchColumn();

// List Lowongan
$sqlL = "SELECT * FROM bkk_lowongan WHERE 1=1";
$paramsL = [];
if ($q !== '' && $tab === 'lowongan') {
    $sqlL .= " AND (judul LIKE ? OR perusahaan LIKE ? OR lokasi LIKE ? OR persyaratan LIKE ?)";
    $lk = '%' . escape_like($q) . '%';
    array_push($paramsL, $lk, $lk, $lk, $lk);
}
if ($kategori_filter !== '') {
    $sqlL .= " AND kategori_keahlian = ?";
    $paramsL[] = $kategori_filter;
}
if ($status_filter !== '') {
    $sqlL .= " AND status = ?";
    $paramsL[] = $status_filter;
}
$sqlL .= " ORDER BY urutan ASC, id DESC";
$stmtL = $pdo->prepare($sqlL);
$stmtL->execute($paramsL);
$lowonganList = $stmtL->fetchAll();

// List Mitra
$sqlM = "SELECT * FROM bkk_mitra WHERE 1=1";
$paramsM = [];
if ($q !== '' && $tab === 'mitra') {
    $sqlM .= " AND (nama_perusahaan LIKE ? OR bidang_industri LIKE ? OR lokasi LIKE ?)";
    $lkm = '%' . escape_like($q) . '%';
    array_push($paramsM, $lkm, $lkm, $lkm);
}
$sqlM .= " ORDER BY urutan ASC, id DESC";
$stmtM = $pdo->prepare($sqlM);
$stmtM->execute($paramsM);
$mitraList = $stmtM->fetchAll();

// List Pelamar Masuk
$sqlP = "SELECT p.*, l.judul as lowongan_judul, l.perusahaan as lowongan_perusahaan 
         FROM bkk_pelamar p 
         LEFT JOIN bkk_lowongan l ON p.lowongan_id = l.id 
         WHERE 1=1";
$paramsP = [];
if ($q !== '' && $tab === 'pelamar') {
    $sqlP .= " AND (p.nama_lengkap LIKE ? OR p.nisn LIKE ? OR p.no_wa LIKE ? OR l.judul LIKE ? OR l.perusahaan LIKE ?)";
    $lkp = '%' . escape_like($q) . '%';
    array_push($paramsP, $lkp, $lkp, $lkp, $lkp, $lkp);
}
$sqlP .= " ORDER BY p.id DESC";
$stmtP = $pdo->prepare($sqlP);
$stmtP->execute($paramsP);
$pelamarList = $stmtP->fetchAll();

$topbar_action = '<button type="button" class="topbar-btn gold" onclick="openTambahLowonganModal()"><i class="fas fa-plus-circle"></i> <span>Pasang Lowongan</span></button>';

render_admin_layout_start('bkk', 'Kelola BKK & Career Center', ['Bursa Kerja Khusus' => ''], $topbar_action);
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

<!-- PAGE HEADER -->
<div class="page-header-row">
    <div>
        <h1>Bursa Kerja Khusus (BKK) & Penyaluran Alumni</h1>
        <p>Pusat rekrutmen tenaga kerja, kerjasama kemitraan DUDI, serta pemantauan pelamar kerja siswa & alumni SMK Bhina Karya Karanganyar.</p>
    </div>
    <div style="display:flex; gap:10px; flex-wrap:wrap;">
        <button type="button" class="topbar-btn gold" onclick="openTambahLowonganModal()">
            <i class="fas fa-plus"></i>
            <span>Tambah Lowongan Baru</span>
        </button>
        <button type="button" class="topbar-btn primary" onclick="openTambahMitraModal()">
            <i class="fas fa-handshake"></i>
            <span>Tambah Mitra DUDI</span>
        </button>
        <a href="../bkk" target="_blank" class="topbar-btn" style="background:#f1f5f9; color:#0b2a4a; border-color:#cbd5e1;">
            <i class="fas fa-globe"></i>
            <span>Halaman BKK Publik</span>
        </a>
    </div>
</div>

<!-- STATS CARDS -->
<div class="stat-grid">
    <div class="stat-card" style="border-left: 4px solid #0b2a4a;">
        <div class="stat-icon" style="background:#e0f2fe; color:#0b2a4a;"><i class="fas fa-briefcase"></i></div>
        <div class="stat-info">
            <span class="stat-label">Total Lowongan</span>
            <div class="stat-number"><?= $totalLowongan ?></div>
            <span class="stat-sub"><?= $lowonganBuka ?> posisi aktif dibuka</span>
        </div>
    </div>
    <div class="stat-card" style="border-left: 4px solid #10b981;">
        <div class="stat-icon" style="background:#ecfdf5; color:#10b981;"><i class="fas fa-handshake"></i></div>
        <div class="stat-info">
            <span class="stat-label">Mitra Industri DUDI</span>
            <div class="stat-number"><?= $totalMitra ?></div>
            <span class="stat-sub">Perusahaan kerjasama resmi</span>
        </div>
    </div>
    <div class="stat-card" style="border-left: 4px solid #0284c7;">
        <div class="stat-icon" style="background:#f0f9ff; color:#0284c7;"><i class="fas fa-user-check"></i></div>
        <div class="stat-info">
            <span class="stat-label">Lamaran Masuk</span>
            <div class="stat-number"><?= $totalPelamar ?></div>
            <span class="stat-sub">Siswa / alumni mendaftar</span>
        </div>
    </div>
    <div class="stat-card" style="border-left: 4px solid #f59e0b;">
        <div class="stat-icon" style="background:#fffbeb; color:#f59e0b;"><i class="fas fa-award"></i></div>
        <div class="stat-info">
            <span class="stat-label">Terserap Kerja</span>
            <div class="stat-number"><?= $pelamarDiterima ?></div>
            <span class="stat-sub">Diterima kerja di DUDI</span>
        </div>
    </div>
</div>

<!-- NAVIGATION TABS -->
<div style="display:flex; gap:10px; border-bottom:2px solid #e2e8f0; margin-bottom:24px; padding-bottom:2px;">
    <a href="bkk?tab=lowongan" style="padding:12px 22px; font-weight:700; font-size:14px; text-decoration:none; border-bottom:3px solid <?= $tab==='lowongan'?'#0b2a4a':'transparent' ?>; color:<?= $tab==='lowongan'?'#0b2a4a':'#64748b' ?>; display:inline-flex; align-items:center; gap:8px;">
        <i class="fas fa-briefcase"></i> Lowongan Kerja (<?= count($lowonganList) ?>)
    </a>
    <a href="bkk?tab=mitra" style="padding:12px 22px; font-weight:700; font-size:14px; text-decoration:none; border-bottom:3px solid <?= $tab==='mitra'?'#0b2a4a':'transparent' ?>; color:<?= $tab==='mitra'?'#0b2a4a':'#64748b' ?>; display:inline-flex; align-items:center; gap:8px;">
        <i class="fas fa-building"></i> Mitra Industri DUDI (<?= count($mitraList) ?>)
    </a>
    <a href="bkk?tab=pelamar" style="padding:12px 22px; font-weight:700; font-size:14px; text-decoration:none; border-bottom:3px solid <?= $tab==='pelamar'?'#0b2a4a':'transparent' ?>; color:<?= $tab==='pelamar'?'#0b2a4a':'#64748b' ?>; display:inline-flex; align-items:center; gap:8px;">
        <i class="fas fa-id-card-clip"></i> Data Pelamar Masuk (<?= count($pelamarList) ?>)
    </a>
</div>

<!-- ==============================================================
     TAB 1: DAFTAR LOWONGAN KERJA
     ============================================================== -->
<?php if ($tab === 'lowongan'): ?>
<div class="admin-card" style="margin-bottom:24px;">
    <form method="GET" action="" style="display:flex; gap:12px; flex-wrap:wrap; align-items:center;">
        <input type="hidden" name="tab" value="lowongan">
        <div style="flex:1; min-width:240px; position:relative;">
            <i class="fas fa-search" style="position:absolute; left:14px; top:50%; transform:translateY(-50%); color:#94a3b8;"></i>
            <input type="text" name="q" value="<?= h($q) ?>" placeholder="Cari posisi pekerjaan, nama perusahaan, kota..." class="adm-form-control" style="padding-left:38px;">
        </div>
        <div style="width:200px;">
            <select name="kategori" class="adm-form-control">
                <option value="">Semua Jurusan</option>
                <option value="Teknik Pemesinan" <?= $kategori_filter==='Teknik Pemesinan'?'selected':'' ?>>Teknik Pemesinan</option>
                <option value="Teknik Kendaraan Ringan" <?= $kategori_filter==='Teknik Kendaraan Ringan'?'selected':'' ?>>Teknik Kendaraan Ringan</option>
                <option value="PPLG / Rekayasa Perangkat Lunak" <?= $kategori_filter==='PPLG / Rekayasa Perangkat Lunak'?'selected':'' ?>>PPLG / RPL</option>
            </select>
        </div>
        <div style="width:160px;">
            <select name="status" class="adm-form-control">
                <option value="">Semua Status</option>
                <option value="Buka" <?= $status_filter==='Buka'?'selected':'' ?>>Buka (Aktif)</option>
                <option value="Tutup" <?= $status_filter==='Tutup'?'selected':'' ?>>Tutup</option>
                <option value="Draft" <?= $status_filter==='Draft'?'selected':'' ?>>Draft</option>
            </select>
        </div>
        <button type="submit" class="topbar-btn primary"><i class="fas fa-filter"></i> Filter</button>
        <?php if ($q !== '' || $kategori_filter !== '' || $status_filter !== ''): ?>
            <a href="bkk?tab=lowongan" class="topbar-btn" style="background:#f1f5f9; color:#64748b; border-color:#cbd5e1;"><i class="fas fa-rotate-left"></i> Reset</a>
        <?php endif; ?>
    </form>
</div>

<div class="admin-card">
    <div class="admin-card-header">
        <h3><i class="fas fa-briefcase" style="color:#0284c7;"></i> Lowongan Kerja Bursa Kerja Khusus (<?= count($lowonganList) ?> Data)</h3>
        <button type="button" class="topbar-btn gold" onclick="openTambahLowonganModal()"><i class="fas fa-plus"></i> Pasang Lowongan</button>
    </div>
    <div class="table-responsive">
        <table class="admin-table">
            <thead>
                <tr>
                    <th style="width:50px; text-align:center;">Urutan</th>
                    <th style="width:70px;">Logo</th>
                    <th>Posisi & Perusahaan</th>
                    <th>Kategori & Tipe</th>
                    <th>Lokasi & Estimasi Gaji</th>
                    <th>Batas Waktu</th>
                    <th>Status</th>
                    <th style="text-align:right; width:160px;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($lowonganList)): ?>
                    <tr>
                        <td colspan="8" style="text-align:center; padding:40px; color:#64748b;">
                            <i class="fas fa-briefcase" style="font-size:36px; color:#cbd5e1; margin-bottom:12px; display:block;"></i>
                            Tidak ada lowongan kerja yang sesuai dengan filter pencarian.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($lowonganList as $l): 
                        $logoSrc = $l['logo_perusahaan'] ? (strpos($l['logo_perusahaan'], 'http') === 0 ? $l['logo_perusahaan'] : '../' . ltrim($l['logo_perusahaan'], '/')) : '';
                        $isExpired = $l['batas_waktu'] && strtotime($l['batas_waktu']) < time();
                    ?>
                    <tr>
                        <td style="text-align:center; font-weight:700; color:#0b2a4a;">
                            <span style="background:#f1f5f9; padding:4px 8px; border-radius:6px; font-size:12px;">#<?= (int)$l['urutan'] ?></span>
                        </td>
                        <td>
                            <?php if ($logoSrc): ?>
                                <img src="<?= h($logoSrc) ?>" alt="Logo" style="width:52px; height:52px; object-fit:cover; border-radius:10px; border:1px solid #e2e8f0;">
                            <?php else: ?>
                                <div style="width:52px; height:52px; background:#e0f2fe; color:#0284c7; border-radius:10px; display:flex; align-items:center; justify-content:center; font-size:20px;">
                                    <i class="fas fa-building"></i>
                                </div>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div style="font-weight:700; color:#0b2a4a; font-size:14px; margin-bottom:3px;"><?= h($l['judul']) ?></div>
                            <div style="color:#0284c7; font-weight:600; font-size:12.5px;">
                                <i class="fas fa-building"></i> <?= h($l['perusahaan']) ?>
                            </div>
                        </td>
                        <td>
                            <span style="font-size:11.5px; background:#e0f2fe; color:#0369a1; padding:3px 8px; border-radius:5px; font-weight:700; display:inline-block; margin-bottom:4px;">
                                <?= h($l['kategori_keahlian']) ?>
                            </span>
                            <div style="font-size:12px; color:#64748b;">
                                <i class="fas fa-clock"></i> <?= h($l['tipe_pekerjaan']) ?>
                            </div>
                        </td>
                        <td>
                            <div style="font-size:12.5px; color:#334155; font-weight:600;"><i class="fas fa-location-dot" style="color:#ef4444;"></i> <?= h($l['lokasi']) ?></div>
                            <div style="font-size:12px; color:#059669; font-weight:600; margin-top:2px;"><i class="fas fa-money-bill-wave"></i> <?= h($l['gaji']) ?></div>
                        </td>
                        <td>
                            <?php if ($l['batas_waktu']): ?>
                                <span style="font-size:12px; color:<?= $isExpired ? '#ef4444' : '#475569' ?>; font-weight:600;">
                                    <?= date('d M Y', strtotime($l['batas_waktu'])) ?>
                                </span>
                                <?php if ($isExpired): ?>
                                    <span style="display:block; font-size:10.5px; color:#ef4444; font-weight:700;">(Kedaluwarsa)</span>
                                <?php endif; ?>
                            <?php else: ?>
                                <span style="font-size:12px; color:#94a3b8;">Tidak ada batas</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <form method="POST" action="" style="display:inline;">
                                <?=csrf_field()?>
                                <input type="hidden" name="action" value="toggle_lowongan">
                                <input type="hidden" name="id" value="<?= $l['id'] ?>">
                                <button type="submit" style="background:none; border:none; padding:0; cursor:pointer;" title="Klik untuk ubah status">
                                    <?php if ($l['status'] === 'Buka'): ?>
                                        <span class="status-badge" style="background:#ecfdf5; color:#065f46; border:1px solid #a7f3d0; cursor:pointer;">
                                            <i class="fas fa-circle-check"></i> Buka
                                        </span>
                                    <?php else: ?>
                                        <span class="status-badge" style="background:#fef2f2; color:#991b1b; border:1px solid #fecaca; cursor:pointer;">
                                            <i class="fas fa-circle-xmark"></i> Tutup
                                        </span>
                                    <?php endif; ?>
                                </button>
                            </form>
                        </td>
                        <td style="text-align:right;">
                            <div style="display:inline-flex; gap:6px;">
                                <button type="button" class="btn-action edit" onclick='openEditLowonganModal(<?= json_encode($l) ?>)' title="Edit Lowongan">
                                    <i class="fas fa-pencil"></i>
                                </button>
                                <form method="POST" action="" style="display:inline;" onsubmit="return confirm('Yakin ingin menghapus lowongan kerja ini beserta semua lamaran yang terhubung?');">
                                    <?=csrf_field()?>
                                    <input type="hidden" name="action" value="hapus_lowongan">
                                    <input type="hidden" name="id" value="<?= $l['id'] ?>">
                                    <button type="submit" class="btn-action del" title="Hapus Lowongan">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

<!-- ==============================================================
     TAB 2: DAFTAR MITRA INDUSTRI DUDI
     ============================================================== -->
<?php if ($tab === 'mitra'): ?>
<div class="admin-card">
    <div class="admin-card-header">
        <h3><i class="fas fa-handshake" style="color:#0284c7;"></i> Daftar Perusahaan Mitra Industri DUDI (<?= count($mitraList) ?> Mitra)</h3>
        <button type="button" class="topbar-btn primary" onclick="openTambahMitraModal()"><i class="fas fa-plus"></i> Tambah Mitra Baru</button>
    </div>
    <div class="table-responsive">
        <table class="admin-table">
            <thead>
                <tr>
                    <th style="width:50px; text-align:center;">Urutan</th>
                    <th style="width:70px;">Logo</th>
                    <th>Nama Perusahaan</th>
                    <th>Bidang Industri</th>
                    <th>Domisili / Lokasi</th>
                    <th>Status Kerjasama</th>
                    <th>Website</th>
                    <th style="text-align:right; width:140px;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($mitraList)): ?>
                    <tr>
                        <td colspan="8" style="text-align:center; padding:40px; color:#64748b;">
                            Belum ada data mitra industri terdaftar.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($mitraList as $m): 
                        $logoM = $m['logo'] ? (strpos($m['logo'], 'http') === 0 ? $m['logo'] : '../' . ltrim($m['logo'], '/')) : '';
                    ?>
                    <tr>
                        <td style="text-align:center; font-weight:700;">#<?= (int)$m['urutan'] ?></td>
                        <td>
                            <?php if ($logoM): ?>
                                <img src="<?= h($logoM) ?>" alt="Logo" style="width:50px; height:50px; object-fit:cover; border-radius:10px; border:1px solid #e2e8f0;">
                            <?php else: ?>
                                <div style="width:50px; height:50px; background:#f1f5f9; color:#0b2a4a; border-radius:10px; display:flex; align-items:center; justify-content:center; font-size:18px;">
                                    <i class="fas fa-building"></i>
                                </div>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div style="font-weight:700; color:#0b2a4a; font-size:14px;"><?= h($m['nama_perusahaan']) ?></div>
                        </td>
                        <td style="color:#334155; font-size:13px;"><?= h($m['bidang_industri']) ?></td>
                        <td style="color:#64748b; font-size:13px;"><i class="fas fa-location-dot" style="color:#ef4444;"></i> <?= h($m['lokasi']) ?></td>
                        <td>
                            <span class="status-badge" style="background:#e0f2fe; color:#0369a1; border:1px solid #bae6fd; font-weight:700;">
                                <i class="fas fa-shield-halved"></i> <?= h($m['status_kerjasama']) ?>
                            </span>
                        </td>
                        <td>
                            <?php if ($m['website']): ?>
                                <a href="<?= h($m['website']) ?>" target="_blank" style="color:#0284c7; text-decoration:none; font-size:12.5px; display:inline-flex; align-items:center; gap:4px;">
                                    <i class="fas fa-arrow-up-right-from-square"></i> Kunjungi
                                </a>
                            <?php else: ?>
                                <span style="color:#94a3b8; font-size:12px;">-</span>
                            <?php endif; ?>
                        </td>
                        <td style="text-align:right;">
                            <div style="display:inline-flex; gap:6px;">
                                <button type="button" class="btn-action edit" onclick='openEditMitraModal(<?= json_encode($m) ?>)' title="Edit Mitra">
                                    <i class="fas fa-pencil"></i>
                                </button>
                                <form method="POST" action="" style="display:inline;" onsubmit="return confirm('Hapus mitra industri ini?');">
                                    <?=csrf_field()?>
                                    <input type="hidden" name="action" value="hapus_mitra">
                                    <input type="hidden" name="id" value="<?= $m['id'] ?>">
                                    <button type="submit" class="btn-action del" title="Hapus Mitra">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

<!-- ==============================================================
     TAB 3: DATA PELAMAR MASUK
     ============================================================== -->
<?php if ($tab === 'pelamar'): ?>
<div class="admin-card">
    <div class="admin-card-header">
        <h3><i class="fas fa-users-viewfinder" style="color:#0284c7;"></i> Berkas Pelamar Masuk dari Siswa & Alumni (<?= count($pelamarList) ?> Lamaran)</h3>
        <span style="font-size:12px; color:#64748b;">Pengelola dapat mengupdate status seleksi dan menghubungi via WhatsApp</span>
    </div>
    <div class="table-responsive">
        <table class="admin-table">
            <thead>
                <tr>
                    <th style="width:40px;">#</th>
                    <th>Nama & Data Pelamar</th>
                    <th>Lowongan & Perusahaan</th>
                    <th>Kontak WhatsApp / Email</th>
                    <th>Ringkasan / Portofolio</th>
                    <th>Status Seleksi</th>
                    <th style="text-align:right; width:160px;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($pelamarList)): ?>
                    <tr>
                        <td colspan="7" style="text-align:center; padding:40px; color:#64748b;">
                            Belum ada berkas pelamar kerja yang masuk.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($pelamarList as $idx => $p): 
                        $statusColor = [
                            'Berkas Masuk' => ['bg'=>'#eff6ff', 'color'=>'#1d4ed8', 'border'=>'#bfdbfe'],
                            'Lolos Administrasi' => ['bg'=>'#f0fdf4', 'color'=>'#15803d', 'border'=>'#bbf7d0'],
                            'Tes / Wawancara' => ['bg'=>'#fffbeb', 'color'=>'#b45309', 'border'=>'#fde68a'],
                            'Diterima Kerja' => ['bg'=>'#ecfdf5', 'color'=>'#047857', 'border'=>'#a7f3d0'],
                            'Tidak Lolos' => ['bg'=>'#fef2f2', 'color'=>'#b91c1c', 'border'=>'#fecaca'],
                        ][$p['status_seleksi']] ?? ['bg'=>'#f1f5f9', 'color'=>'#475569', 'border'=>'#cbd5e1'];
                        
                        $cleanWa = preg_replace('/[^0-9]/', '', $p['no_wa']);
                        if (strpos($cleanWa, '0') === 0) {
                            $cleanWa = '62' . substr($cleanWa, 1);
                        }
                    ?>
                    <tr>
                        <td style="font-weight:700; color:#64748b;"><?= $idx + 1 ?></td>
                        <td>
                            <div style="font-weight:700; color:#0b2a4a; font-size:14px;"><?= h($p['nama_lengkap']) ?></div>
                            <div style="font-size:12px; color:#64748b; margin-top:2px;">
                                Jurusan: <strong><?= h($p['jurusan']) ?></strong> • Lulus: <strong><?= h($p['tahun_lulus']) ?></strong>
                            </div>
                            <?php if ($p['nisn']): ?>
                                <span style="font-size:11px; color:#94a3b8;">NISN: <?= h($p['nisn']) ?></span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div style="font-weight:600; color:#0b2a4a; font-size:13px;"><?= h($p['lowongan_judul'] ?: 'Lowongan Terhapus') ?></div>
                            <span style="font-size:12px; color:#0284c7;"><i class="fas fa-building"></i> <?= h($p['lowongan_perusahaan'] ?: '-') ?></span>
                        </td>
                        <td>
                            <div style="margin-bottom:3px;">
                                <a href="https://wa.me/<?= $cleanWa ?>?text=Halo%20<?= urlencode($p['nama_lengkap']) ?>,%20kami%20dari%20BKK%20SMK%20Bhina%20Karya%20Karanganyar%20terkait%20lamaran%20pekerjaan%20<?= urlencode($p['lowongan_judul'] ?? '') ?>..." target="_blank" style="color:#059669; font-weight:700; font-size:13px; text-decoration:none; display:inline-flex; align-items:center; gap:5px;">
                                    <i class="fab fa-whatsapp" style="font-size:15px;"></i> <?= h($p['no_wa']) ?>
                                </a>
                            </div>
                            <div style="font-size:12px; color:#64748b;"><i class="fas fa-envelope"></i> <?= h($p['email']) ?></div>
                        </td>
                        <td style="max-width:240px; font-size:12.5px; color:#475569;">
                            <div style="margin-bottom:4px;"><?= h(mb_strimwidth($p['ringkasan_keahlian'] ?? '-', 0, 80, '...')) ?></div>
                            <?php if ($p['link_cv']): ?>
                                <a href="<?= h($p['link_cv']) ?>" target="_blank" style="display:inline-flex; align-items:center; gap:4px; background:#eff6ff; color:#1d4ed8; padding:2px 8px; border-radius:4px; font-size:11.5px; font-weight:700; text-decoration:none;">
                                    <i class="fas fa-file-pdf"></i> Lihat CV / Berkas
                                </a>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="status-badge" style="background:<?= $statusColor['bg'] ?>; color:<?= $statusColor['color'] ?>; border:1px solid <?= $statusColor['border'] ?>; font-weight:700;">
                                <?= h($p['status_seleksi']) ?>
                            </span>
                            <?php if (!empty($p['catatan'])): ?>
                                <div style="font-size:11px; color:#64748b; margin-top:3px; max-width:180px;">
                                    <i class="fas fa-info-circle"></i> <?= h(mb_strimwidth($p['catatan'], 0, 50, '...')) ?>
                                </div>
                            <?php endif; ?>
                        </td>
                        <td style="text-align:right;">
                            <div style="display:inline-flex; gap:6px;">
                                <button type="button" class="btn-action edit" onclick='openUpdatePelamarModal(<?= json_encode($p) ?>)' title="Update Seleksi">
                                    <i class="fas fa-user-pen"></i>
                                </button>
                                <form method="POST" action="" style="display:inline;" onsubmit="return confirm('Hapus pelamar ini dari data lamaran?');">
                                    <?=csrf_field()?>
                                    <input type="hidden" name="action" value="hapus_pelamar">
                                    <input type="hidden" name="id" value="<?= $p['id'] ?>">
                                    <button type="submit" class="btn-action del" title="Hapus Pelamar">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>


<!-- ==============================================================
     MODAL TAMBAH LOWONGAN
     ============================================================== -->
<div id="modalTambahLowongan" class="admin-modal-overlay">
    <div class="admin-modal-card" id="cardModalTambahLowongan">
        <div class="admin-modal-header">
            <h3><i class="fas fa-briefcase" style="color:#0284c7;"></i> Pasang Lowongan Kerja Baru BKK</h3>
            <button type="button" class="admin-modal-close" onclick="closeTambahLowonganModal()">&times;</button>
        </div>
        <form method="POST" action="" enctype="multipart/form-data" style="display:flex; flex-direction:column; overflow:hidden; flex:1;">
            <?=csrf_field()?>
            <input type="hidden" name="action" value="tambah_lowongan">

            <div class="admin-modal-body">
                <div class="adm-form-grid-2">
                    <div class="adm-form-group">
                        <label class="adm-form-label">Posisi / Judul Pekerjaan <span class="req">*</span></label>
                        <input type="text" name="judul" required placeholder="Contoh: Operator Mesin CNC" class="adm-form-control">
                    </div>
                    <div class="adm-form-group">
                        <label class="adm-form-label">Nama Perusahaan <span class="req">*</span></label>
                        <input type="text" name="perusahaan" required placeholder="Contoh: PT Toyota Manufacturing" class="adm-form-control">
                    </div>
                </div>

                <div class="adm-form-grid-3">
                    <div class="adm-form-group">
                        <label class="adm-form-label">Target Jurusan / Keahlian <span class="req">*</span></label>
                        <select name="kategori_keahlian" class="adm-form-control" required>
                            <option value="Semua Jurusan">Semua Jurusan / Terbuka Umum</option>
                            <option value="Teknik Pemesinan">Teknik Pemesinan</option>
                            <option value="Teknik Kendaraan Ringan">Teknik Kendaraan Ringan</option>
                            <option value="PPLG / Rekayasa Perangkat Lunak">PPLG / Rekayasa Perangkat Lunak</option>
                        </select>
                    </div>
                    <div class="adm-form-group">
                        <label class="adm-form-label">Tipe Pekerjaan</label>
                        <select name="tipe_pekerjaan" class="adm-form-control">
                            <option value="Penuh Waktu">Penuh Waktu (Full Time)</option>
                            <option value="Kontrak">Kontrak (PKWT)</option>
                            <option value="Magang / PKL">Magang / PKL</option>
                            <option value="Paruh Waktu">Paruh Waktu</option>
                        </select>
                    </div>
                </div>

                <div class="adm-form-grid-2">
                    <div class="adm-form-group">
                        <label class="adm-form-label">Lokasi / Kota Penempatan <span class="req">*</span></label>
                        <input type="text" name="lokasi" required placeholder="Contoh: Karanganyar / Cikarang" class="adm-form-control">
                    </div>
                    <div class="adm-form-group">
                        <label class="adm-form-label">Estimasi Gaji / Benefit</label>
                        <input type="text" name="gaji" placeholder="Standar UMR / UMK + Mess" value="Standar UMR / UMK" class="adm-form-control">
                    </div>
                </div>

                <div class="adm-form-group">
                    <label class="adm-form-label">Persyaratan Kualifikasi (Satu per baris) <span class="req">*</span></label>
                    <textarea name="persyaratan" required rows="4" placeholder="• Lulusan SMK Jurusan Mesin&#10;• Pria/Wanita maks 22 tahun&#10;• Sehat jasmani, tidak buta warna" class="adm-form-control"></textarea>
                </div>

                <div class="adm-form-group">
                    <label class="adm-form-label">Deskripsi Pekerjaan & Tugas</label>
                    <textarea name="deskripsi" rows="3" placeholder="Tanggung jawab dan deskripsi ruang lingkup pekerjaan..." class="adm-form-control"></textarea>
                </div>

                <div class="adm-upload-box adm-form-group">
                    <label class="adm-form-label" style="font-weight:700; color:#0b2a4a; margin-bottom:8px;">
                        <i class="fas fa-image" style="color:#0284c7;"></i> Logo / Banner Perusahaan
                    </label>
                    <div style="margin-bottom:10px;">
                        <span style="font-size:12px; color:#64748b; display:block; margin-bottom:4px;">Upload Berkas Foto:</span>
                        <input type="file" name="logo_file" accept="image/*" class="adm-form-control" style="padding:6px 10px; font-size:13px;" onchange="previewTambahLogo(this)">
                        <div id="tambah_logo_preview" style="display:none; margin-top:8px; align-items:center; gap:10px;">
                            <img id="tambah_logo_img" src="" style="width:70px; height:70px; object-fit:cover; border-radius:8px; border:1px solid #0284c7;">
                            <span style="font-size:12px; color:#059669; font-weight:600;"><i class="fas fa-check-circle"></i> Berkas logo siap diupload</span>
                        </div>
                    </div>
                    <div>
                        <span style="font-size:12px; color:#64748b; display:block; margin-bottom:4px;">Atau Tentukan URL Gambar:</span>
                        <input type="url" name="logo_url" placeholder="https://..." class="adm-form-control">
                    </div>
                </div>

                <div class="adm-form-grid-3">
                    <div class="adm-form-group">
                        <label class="adm-form-label">Batas Akhir Pendaftaran</label>
                        <input type="date" name="batas_waktu" class="adm-form-control">
                    </div>
                    <div class="adm-form-group">
                        <label class="adm-form-label">Urutan Tampil</label>
                        <input type="number" name="urutan" value="1" min="0" class="adm-form-control">
                    </div>
                </div>

                <div class="adm-form-group" style="margin-bottom:0;">
                    <label class="adm-form-label">Status Lowongan</label>
                    <select name="status" class="adm-form-control">
                        <option value="Buka">Buka (Tampilkan di Portal BKK)</option>
                        <option value="Tutup">Tutup (Pendaftaran Berakhir)</option>
                        <option value="Draft">Draft (Simpan Sementara)</option>
                    </select>
                </div>
            </div>

            <div class="admin-modal-footer">
                <button type="button" onclick="closeTambahLowonganModal()" class="topbar-btn" style="background:#f1f5f9; color:#475569; border-color:#cbd5e1;">Batal</button>
                <button type="submit" class="topbar-btn primary"><i class="fas fa-check"></i> Terbitkan Lowongan</button>
            </div>
        </form>
    </div>
</div>

<!-- ==============================================================
     MODAL EDIT LOWONGAN
     ============================================================== -->
<div id="modalEditLowongan" class="admin-modal-overlay">
    <div class="admin-modal-card" id="cardModalEditLowongan">
        <div class="admin-modal-header">
            <h3><i class="fas fa-pencil" style="color:#0284c7;"></i> Edit Data Lowongan Kerja</h3>
            <button type="button" class="admin-modal-close" onclick="closeEditLowonganModal()">&times;</button>
        </div>
        <form method="POST" action="" enctype="multipart/form-data" style="display:flex; flex-direction:column; overflow:hidden; flex:1;">
            <?=csrf_field()?>
            <input type="hidden" name="action" value="edit_lowongan">
            <input type="hidden" name="id" id="edit_low_id">

            <div class="admin-modal-body">
                <div class="adm-form-grid-2">
                    <div class="adm-form-group">
                        <label class="adm-form-label">Posisi / Judul Pekerjaan <span class="req">*</span></label>
                        <input type="text" name="judul" id="edit_low_judul" required class="adm-form-control">
                    </div>
                    <div class="adm-form-group">
                        <label class="adm-form-label">Nama Perusahaan <span class="req">*</span></label>
                        <input type="text" name="perusahaan" id="edit_low_perusahaan" required class="adm-form-control">
                    </div>
                </div>

                <div class="adm-form-grid-3">
                    <div class="adm-form-group">
                        <label class="adm-form-label">Target Jurusan / Keahlian <span class="req">*</span></label>
                        <select name="kategori_keahlian" id="edit_low_kategori" class="adm-form-control" required>
                            <option value="Semua Jurusan">Semua Jurusan / Terbuka Umum</option>
                            <option value="Teknik Pemesinan">Teknik Pemesinan</option>
                            <option value="Teknik Kendaraan Ringan">Teknik Kendaraan Ringan</option>
                            <option value="PPLG / Rekayasa Perangkat Lunak">PPLG / Rekayasa Perangkat Lunak</option>
                        </select>
                    </div>
                    <div class="adm-form-group">
                        <label class="adm-form-label">Tipe Pekerjaan</label>
                        <select name="tipe_pekerjaan" id="edit_low_tipe" class="adm-form-control">
                            <option value="Penuh Waktu">Penuh Waktu (Full Time)</option>
                            <option value="Kontrak">Kontrak (PKWT)</option>
                            <option value="Magang / PKL">Magang / PKL</option>
                            <option value="Paruh Waktu">Paruh Waktu</option>
                        </select>
                    </div>
                </div>

                <div class="adm-form-grid-2">
                    <div class="adm-form-group">
                        <label class="adm-form-label">Lokasi / Kota Penempatan <span class="req">*</span></label>
                        <input type="text" name="lokasi" id="edit_low_lokasi" required class="adm-form-control">
                    </div>
                    <div class="adm-form-group">
                        <label class="adm-form-label">Estimasi Gaji / Benefit</label>
                        <input type="text" name="gaji" id="edit_low_gaji" class="adm-form-control">
                    </div>
                </div>

                <div class="adm-form-group">
                    <label class="adm-form-label">Persyaratan Kualifikasi <span class="req">*</span></label>
                    <textarea name="persyaratan" id="edit_low_persyaratan" required rows="4" class="adm-form-control"></textarea>
                </div>

                <div class="adm-form-group">
                    <label class="adm-form-label">Deskripsi Pekerjaan & Tugas</label>
                    <textarea name="deskripsi" id="edit_low_deskripsi" rows="3" class="adm-form-control"></textarea>
                </div>

                <div class="adm-upload-box adm-form-group">
                    <label class="adm-form-label" style="font-weight:700; color:#0b2a4a; margin-bottom:8px;">
                        <i class="fas fa-image" style="color:#0284c7;"></i> Logo Perusahaan Saat Ini
                    </label>
                    <div id="edit_low_preview_box" style="margin-bottom:10px; display:flex; align-items:center; gap:12px;">
                        <img id="edit_low_preview_img" src="" alt="Logo" style="width:70px; height:70px; object-fit:cover; border-radius:8px; border:1px solid #cbd5e1; display:none;">
                        <span id="edit_low_preview_none" style="font-size:12px; color:#94a3b8;">Belum ada logo (menggunakan ikon bawaan).</span>
                    </div>
                    <div style="margin-bottom:8px;">
                        <label style="font-size:12px; color:#ef4444; font-weight:600; cursor:pointer;">
                            <input type="checkbox" name="hapus_logo" value="1"> Hapus logo saat ini
                        </label>
                    </div>
                    <div style="margin-bottom:8px;">
                        <span style="font-size:12px; color:#64748b; display:block; margin-bottom:3px;">Ganti Berkas:</span>
                        <input type="file" name="logo_file" accept="image/*" class="adm-form-control" style="padding:6px 10px; font-size:13px;">
                    </div>
                    <div>
                        <span style="font-size:12px; color:#64748b; display:block; margin-bottom:3px;">Atau Tentukan URL Gambar:</span>
                        <input type="url" name="logo_url" id="edit_low_logo_url" class="adm-form-control">
                    </div>
                </div>

                <div class="adm-form-grid-3">
                    <div class="adm-form-group">
                        <label class="adm-form-label">Batas Akhir Pendaftaran</label>
                        <input type="date" name="batas_waktu" id="edit_low_batas_waktu" class="adm-form-control">
                    </div>
                    <div class="adm-form-group">
                        <label class="adm-form-label">Urutan Tampil</label>
                        <input type="number" name="urutan" id="edit_low_urutan" min="0" class="adm-form-control">
                    </div>
                </div>

                <div class="adm-form-group" style="margin-bottom:0;">
                    <label class="adm-form-label">Status Lowongan</label>
                    <select name="status" id="edit_low_status" class="adm-form-control">
                        <option value="Buka">Buka (Tampilkan di Portal BKK)</option>
                        <option value="Tutup">Tutup (Pendaftaran Berakhir)</option>
                        <option value="Draft">Draft (Simpan Sementara)</option>
                    </select>
                </div>
            </div>

            <div class="admin-modal-footer">
                <button type="button" onclick="closeEditLowonganModal()" class="topbar-btn" style="background:#f1f5f9; color:#475569; border-color:#cbd5e1;">Batal</button>
                <button type="submit" class="topbar-btn primary"><i class="fas fa-check"></i> Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>

<!-- ==============================================================
     MODAL TAMBAH MITRA
     ============================================================== -->
<div id="modalTambahMitra" class="admin-modal-overlay">
    <div class="admin-modal-card" id="cardModalTambahMitra">
        <div class="admin-modal-header">
            <h3><i class="fas fa-handshake" style="color:#0284c7;"></i> Tambah Mitra Industri DUDI Baru</h3>
            <button type="button" class="admin-modal-close" onclick="closeTambahMitraModal()">&times;</button>
        </div>
        <form method="POST" action="" enctype="multipart/form-data" style="display:flex; flex-direction:column; overflow:hidden; flex:1;">
            <?=csrf_field()?>
            <input type="hidden" name="action" value="tambah_mitra">

            <div class="admin-modal-body">
                <div class="adm-form-group">
                    <label class="adm-form-label">Nama Perusahaan Industri <span class="req">*</span></label>
                    <input type="text" name="nama_perusahaan" required placeholder="Contoh: PT Astra Daihatsu Motor" class="adm-form-control">
                </div>

                <div class="adm-form-grid-2">
                    <div class="adm-form-group">
                        <label class="adm-form-label">Bidang Industri <span class="req">*</span></label>
                        <input type="text" name="bidang_industri" required placeholder="Contoh: Manufaktur & Perakitan Otomotif" class="adm-form-control">
                    </div>
                    <div class="adm-form-group">
                        <label class="adm-form-label">Domisili / Lokasi</label>
                        <input type="text" name="lokasi" placeholder="Contoh: Jakarta / Solo Raya" class="adm-form-control">
                    </div>
                </div>

                <div class="adm-form-grid-2">
                    <div class="adm-form-group">
                        <label class="adm-form-label">Status Kerjasama</label>
                        <select name="status_kerjasama" class="adm-form-control">
                            <option value="MoU Aktif Rekrutmen">MoU Aktif Rekrutmen</option>
                            <option value="Penyaluran Magang & PKL">Penyaluran Magang & PKL</option>
                            <option value="Guru Tamu & Sertifikasi">Guru Tamu & Sertifikasi</option>
                            <option value="Mitra DUDI Lokal">Mitra DUDI Lokal</option>
                        </select>
                    </div>
                    <div class="adm-form-group">
                        <label class="adm-form-label">Tautan Website Resmi</label>
                        <input type="url" name="website" placeholder="https://..." class="adm-form-control">
                    </div>
                </div>

                <div class="adm-upload-box adm-form-group">
                    <label class="adm-form-label" style="font-weight:700; color:#0b2a4a; margin-bottom:8px;">
                        <i class="fas fa-image" style="color:#0284c7;"></i> Logo Perusahaan
                    </label>
                    <div style="margin-bottom:8px;">
                        <span style="font-size:12px; color:#64748b; display:block; margin-bottom:3px;">Upload Berkas Logo:</span>
                        <input type="file" name="logo_mitra_file" accept="image/*" class="adm-form-control" style="padding:6px 10px; font-size:13px;">
                    </div>
                    <div>
                        <span style="font-size:12px; color:#64748b; display:block; margin-bottom:3px;">Atau Tentukan URL Gambar:</span>
                        <input type="url" name="logo_mitra_url" placeholder="https://..." class="adm-form-control">
                    </div>
                </div>

                <div class="adm-form-group" style="margin-bottom:0;">
                    <label class="adm-form-label">Urutan Tampil</label>
                    <input type="number" name="urutan" value="1" min="0" class="adm-form-control">
                </div>
            </div>

            <div class="admin-modal-footer">
                <button type="button" onclick="closeTambahMitraModal()" class="topbar-btn" style="background:#f1f5f9; color:#475569; border-color:#cbd5e1;">Batal</button>
                <button type="submit" class="topbar-btn primary"><i class="fas fa-check"></i> Simpan Mitra Industri</button>
            </div>
        </form>
    </div>
</div>

<!-- ==============================================================
     MODAL EDIT MITRA
     ============================================================== -->
<div id="modalEditMitra" class="admin-modal-overlay">
    <div class="admin-modal-card" id="cardModalEditMitra">
        <div class="admin-modal-header">
            <h3><i class="fas fa-pencil" style="color:#0284c7;"></i> Edit Mitra Industri DUDI</h3>
            <button type="button" class="admin-modal-close" onclick="closeEditMitraModal()">&times;</button>
        </div>
        <form method="POST" action="" enctype="multipart/form-data" style="display:flex; flex-direction:column; overflow:hidden; flex:1;">
            <?=csrf_field()?>
            <input type="hidden" name="action" value="edit_mitra">
            <input type="hidden" name="id" id="edit_mitra_id">

            <div class="admin-modal-body">
                <div class="adm-form-group">
                    <label class="adm-form-label">Nama Perusahaan Industri <span class="req">*</span></label>
                    <input type="text" name="nama_perusahaan" id="edit_mitra_nama" required class="adm-form-control">
                </div>

                <div class="adm-form-grid-2">
                    <div class="adm-form-group">
                        <label class="adm-form-label">Bidang Industri <span class="req">*</span></label>
                        <input type="text" name="bidang_industri" id="edit_mitra_bidang" required class="adm-form-control">
                    </div>
                    <div class="adm-form-group">
                        <label class="adm-form-label">Domisili / Lokasi</label>
                        <input type="text" name="lokasi" id="edit_mitra_lokasi" class="adm-form-control">
                    </div>
                </div>

                <div class="adm-form-grid-2">
                    <div class="adm-form-group">
                        <label class="adm-form-label">Status Kerjasama</label>
                        <select name="status_kerjasama" id="edit_mitra_status" class="adm-form-control">
                            <option value="MoU Aktif Rekrutmen">MoU Aktif Rekrutmen</option>
                            <option value="Penyaluran Magang & PKL">Penyaluran Magang & PKL</option>
                            <option value="Guru Tamu & Sertifikasi">Guru Tamu & Sertifikasi</option>
                            <option value="Mitra DUDI Lokal">Mitra DUDI Lokal</option>
                        </select>
                    </div>
                    <div class="adm-form-group">
                        <label class="adm-form-label">Tautan Website Resmi</label>
                        <input type="url" name="website" id="edit_mitra_website" class="adm-form-control">
                    </div>
                </div>

                <div class="adm-upload-box adm-form-group">
                    <label class="adm-form-label" style="font-weight:700; color:#0b2a4a; margin-bottom:8px;">
                        <i class="fas fa-image" style="color:#0284c7;"></i> Logo Perusahaan
                    </label>
                    <div id="edit_mitra_preview_box" style="margin-bottom:10px; display:flex; align-items:center; gap:12px;">
                        <img id="edit_mitra_preview_img" src="" alt="Logo" style="width:60px; height:60px; object-fit:cover; border-radius:8px; border:1px solid #cbd5e1; display:none;">
                        <span id="edit_mitra_preview_none" style="font-size:12px; color:#94a3b8;">Belum ada logo.</span>
                    </div>
                    <div style="margin-bottom:8px;">
                        <label style="font-size:12px; color:#ef4444; font-weight:600; cursor:pointer;">
                            <input type="checkbox" name="hapus_logo_mitra" value="1"> Hapus logo saat ini
                        </label>
                    </div>
                    <div style="margin-bottom:8px;">
                        <span style="font-size:12px; color:#64748b; display:block; margin-bottom:3px;">Ganti Berkas:</span>
                        <input type="file" name="logo_mitra_file" accept="image/*" class="adm-form-control" style="padding:6px 10px; font-size:13px;">
                    </div>
                    <div>
                        <span style="font-size:12px; color:#64748b; display:block; margin-bottom:3px;">Atau Tentukan URL Gambar:</span>
                        <input type="url" name="logo_mitra_url" id="edit_mitra_logo_url" class="adm-form-control">
                    </div>
                </div>

                <div class="adm-form-group" style="margin-bottom:0;">
                    <label class="adm-form-label">Urutan Tampil</label>
                    <input type="number" name="urutan" id="edit_mitra_urutan" min="0" class="adm-form-control">
                </div>
            </div>

            <div class="admin-modal-footer">
                <button type="button" onclick="closeEditMitraModal()" class="topbar-btn" style="background:#f1f5f9; color:#475569; border-color:#cbd5e1;">Batal</button>
                <button type="submit" class="topbar-btn primary"><i class="fas fa-check"></i> Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>

<!-- ==============================================================
     MODAL UPDATE STATUS PELAMAR
     ============================================================== -->
<div id="modalUpdatePelamar" class="admin-modal-overlay">
    <div class="admin-modal-card" id="cardModalUpdatePelamar">
        <div class="admin-modal-header">
            <h3><i class="fas fa-user-pen" style="color:#0284c7;"></i> Update Status Seleksi Pelamar</h3>
            <button type="button" class="admin-modal-close" onclick="closeUpdatePelamarModal()">&times;</button>
        </div>
        <form method="POST" action="" style="display:flex; flex-direction:column; overflow:hidden; flex:1;">
            <?=csrf_field()?>
            <input type="hidden" name="action" value="update_pelamar_status">
            <input type="hidden" name="id" id="pelamar_id">

            <div class="admin-modal-body">
                <div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:12px; padding:14px; margin-bottom:16px;">
                    <div style="font-weight:700; color:#0b2a4a; font-size:15px;" id="pelamar_nama">-</div>
                    <div style="font-size:13px; color:#64748b; margin-top:2px;" id="pelamar_info">-</div>
                </div>

                <div class="adm-form-group">
                    <label class="adm-form-label">Tahapan Status Seleksi <span class="req">*</span></label>
                    <select name="status_seleksi" id="pelamar_status" class="adm-form-control" required>
                        <option value="Berkas Masuk">Berkas Masuk (Belum Diverifikasi)</option>
                        <option value="Lolos Administrasi">Lolos Administrasi (Memenuhi Syarat)</option>
                        <option value="Tes / Wawancara">Tes / Wawancara (Diundang ke Kampus / DUDI)</option>
                        <option value="Diterima Kerja">Diterima Kerja (Penempatan Resmi)</option>
                        <option value="Tidak Lolos">Tidak Lolos</option>
                    </select>
                </div>

                <div class="adm-form-group" style="margin-bottom:0;">
                    <label class="adm-form-label">Catatan Panitia BKK</label>
                    <textarea name="catatan" id="pelamar_catatan" rows="3" placeholder="Contoh: Berkas lengkap, dijadwalkan psikotes Kamis 24 Oktober pukul 09.00 WIB di aula..." class="adm-form-control"></textarea>
                </div>
            </div>

            <div class="admin-modal-footer">
                <button type="button" onclick="closeUpdatePelamarModal()" class="topbar-btn" style="background:#f1f5f9; color:#475569; border-color:#cbd5e1;">Batal</button>
                <button type="submit" class="topbar-btn primary"><i class="fas fa-check"></i> Simpan Status Seleksi</button>
            </div>
        </form>
    </div>
</div>

<script>
// Pastikan semua modal dipindahkan ke root document.body agar position: fixed selalu di tengah viewport
document.addEventListener('DOMContentLoaded', function() {
    const modals = [
        document.getElementById('modalTambahLowongan'),
        document.getElementById('modalEditLowongan'),
        document.getElementById('modalTambahMitra'),
        document.getElementById('modalEditMitra'),
        document.getElementById('modalUpdatePelamar')
    ];

    modals.forEach(function(modal) {
        if (modal && modal.parentElement !== document.body) {
            document.body.appendChild(modal);
        }
        if (modal) {
            modal.addEventListener('click', function(e) {
                if (e.target === modal) {
                    closeAllModals();
                }
            });
        }
    });

    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            closeAllModals();
        }
    });
});

function closeAllModals() {
    closeTambahLowonganModal();
    closeEditLowonganModal();
    closeTambahMitraModal();
    closeEditMitraModal();
    closeUpdatePelamarModal();
}

function openTambahLowonganModal() {
    const m = document.getElementById('modalTambahLowongan');
    const c = document.getElementById('cardModalTambahLowongan');
    if (m) {
        m.classList.add('active');
        document.body.style.overflow = 'hidden';
        if (c) c.querySelector('.admin-modal-body').scrollTop = 0;
    }
}
function closeTambahLowonganModal() {
    const m = document.getElementById('modalTambahLowongan');
    if (m) {
        m.classList.remove('active');
        document.body.style.overflow = '';
    }
}

function openEditLowonganModal(l) {
    document.getElementById('edit_low_id').value = l.id;
    document.getElementById('edit_low_judul').value = l.judul;
    document.getElementById('edit_low_perusahaan').value = l.perusahaan;
    document.getElementById('edit_low_kategori').value = l.kategori_keahlian || 'Semua Jurusan';
    document.getElementById('edit_low_tipe').value = l.tipe_pekerjaan || 'Penuh Waktu';
    document.getElementById('edit_low_lokasi').value = l.lokasi;
    document.getElementById('edit_low_gaji').value = l.gaji || '';
    document.getElementById('edit_low_persyaratan').value = l.persyaratan || '';
    document.getElementById('edit_low_deskripsi').value = l.deskripsi || '';
    document.getElementById('edit_low_batas_waktu').value = l.batas_waktu || '';
    document.getElementById('edit_low_urutan').value = l.urutan || 0;
    document.getElementById('edit_low_status').value = l.status || 'Buka';

    const prevImg = document.getElementById('edit_low_preview_img');
    const prevNone = document.getElementById('edit_low_preview_none');
    const inputUrl = document.getElementById('edit_low_logo_url');

    if (l.logo_perusahaan) {
        let fullPath = l.logo_perusahaan.startsWith('http') ? l.logo_perusahaan : '../' + l.logo_perusahaan.replace(/^\//, '');
        prevImg.src = fullPath;
        prevImg.style.display = 'inline-block';
        prevNone.style.display = 'none';
        inputUrl.value = l.logo_perusahaan.startsWith('http') ? l.logo_perusahaan : '';
    } else {
        prevImg.style.display = 'none';
        prevNone.style.display = 'inline-block';
        inputUrl.value = '';
    }

    const m = document.getElementById('modalEditLowongan');
    const c = document.getElementById('cardModalEditLowongan');
    if (m) {
        m.classList.add('active');
        document.body.style.overflow = 'hidden';
        if (c) c.querySelector('.admin-modal-body').scrollTop = 0;
    }
}
function closeEditLowonganModal() {
    const m = document.getElementById('modalEditLowongan');
    if (m) {
        m.classList.remove('active');
        document.body.style.overflow = '';
    }
}

function openTambahMitraModal() {
    const m = document.getElementById('modalTambahMitra');
    const c = document.getElementById('cardModalTambahMitra');
    if (m) {
        m.classList.add('active');
        document.body.style.overflow = 'hidden';
        if (c) c.querySelector('.admin-modal-body').scrollTop = 0;
    }
}
function closeTambahMitraModal() {
    const m = document.getElementById('modalTambahMitra');
    if (m) {
        m.classList.remove('active');
        document.body.style.overflow = '';
    }
}

function openEditMitraModal(mitra) {
    document.getElementById('edit_mitra_id').value = mitra.id;
    document.getElementById('edit_mitra_nama').value = mitra.nama_perusahaan;
    document.getElementById('edit_mitra_bidang').value = mitra.bidang_industri;
    document.getElementById('edit_mitra_lokasi').value = mitra.lokasi || '';
    document.getElementById('edit_mitra_status').value = mitra.status_kerjasama || 'MoU Aktif Rekrutmen';
    document.getElementById('edit_mitra_website').value = mitra.website || '';
    document.getElementById('edit_mitra_urutan').value = mitra.urutan || 0;

    const prevImg = document.getElementById('edit_mitra_preview_img');
    const prevNone = document.getElementById('edit_mitra_preview_none');
    const inputUrl = document.getElementById('edit_mitra_logo_url');

    if (mitra.logo) {
        let fullPath = mitra.logo.startsWith('http') ? mitra.logo : '../' + mitra.logo.replace(/^\//, '');
        prevImg.src = fullPath;
        prevImg.style.display = 'inline-block';
        prevNone.style.display = 'none';
        inputUrl.value = mitra.logo.startsWith('http') ? mitra.logo : '';
    } else {
        prevImg.style.display = 'none';
        prevNone.style.display = 'inline-block';
        inputUrl.value = '';
    }

    const m = document.getElementById('modalEditMitra');
    const c = document.getElementById('cardModalEditMitra');
    if (m) {
        m.classList.add('active');
        document.body.style.overflow = 'hidden';
        if (c) c.querySelector('.admin-modal-body').scrollTop = 0;
    }
}
function closeEditMitraModal() {
    const m = document.getElementById('modalEditMitra');
    if (m) {
        m.classList.remove('active');
        document.body.style.overflow = '';
    }
}

function openUpdatePelamarModal(p) {
    document.getElementById('pelamar_id').value = p.id;
    document.getElementById('pelamar_nama').innerText = p.nama_lengkap + ' (' + p.jurusan + ' - ' + p.tahun_lulus + ')';
    document.getElementById('pelamar_info').innerText = 'Melamar: ' + (p.lowongan_judul || '-') + ' @ ' + (p.lowongan_perusahaan || '-');
    document.getElementById('pelamar_status').value = p.status_seleksi || 'Berkas Masuk';
    document.getElementById('pelamar_catatan').value = p.catatan || '';

    const m = document.getElementById('modalUpdatePelamar');
    const c = document.getElementById('cardModalUpdatePelamar');
    if (m) {
        m.classList.add('active');
        document.body.style.overflow = 'hidden';
        if (c) c.querySelector('.admin-modal-body').scrollTop = 0;
    }
}
function closeUpdatePelamarModal() {
    const m = document.getElementById('modalUpdatePelamar');
    if (m) {
        m.classList.remove('active');
        document.body.style.overflow = '';
    }
}

function previewTambahLogo(input) {
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            document.getElementById('tambah_logo_img').src = e.target.result;
            document.getElementById('tambah_logo_preview').style.display = 'flex';
        };
        reader.readAsDataURL(input.files[0]);
    }
}
</script>

<?php
render_admin_layout_end();
?>
