<?php
/**
 * Halaman Portal Bursa Kerja Khusus (BKK) & Career Center
 * SMK Bhina Karya Karanganyar
 * Terhubung Dinamis dengan Database Lowongan Kerja, Mitra Industri DUDI, & Form Pelamar Online
 */
$lowonganList = [];
$mitraList = [];
$lamaranSuccess = false;
$lamaranError = '';
$submittedData = [];

// Proses Submit Lamaran Online dari Siswa / Alumni
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'submit_lamaran') {
    try {
        $dbFile = dirname(__DIR__) . '/config/database.php';
        if (file_exists($dbFile)) {
            require_once $dbFile;
            if (isset($pdo) && $pdo instanceof PDO) {
                $lowongan_id = (int)($_POST['lowongan_id'] ?? 0);
                $nama_lengkap = trim(strip_tags($_POST['nama_lengkap'] ?? ''));
                $nisn = trim(strip_tags($_POST['nisn'] ?? ''));
                $tahun_lulus = trim(strip_tags($_POST['tahun_lulus'] ?? ''));
                $jurusan = trim(strip_tags($_POST['jurusan'] ?? ''));
                $no_wa = trim(strip_tags($_POST['no_wa'] ?? ''));
                $email = trim(strip_tags($_POST['email'] ?? ''));
                $alamat = trim(strip_tags($_POST['alamat'] ?? ''));
                $ringkasan_keahlian = trim(strip_tags($_POST['ringkasan_keahlian'] ?? ''));
                $link_cv = trim(strip_tags($_POST['link_cv'] ?? ''));

                if ($lowongan_id <= 0 || empty($nama_lengkap) || empty($no_wa) || empty($jurusan) || empty($tahun_lulus)) {
                    throw new Exception('Mohon lengkapi nama lengkap, jurusan, tahun lulus, dan nomor WhatsApp aktif Anda.');
                }

                $stmt = $pdo->prepare("INSERT INTO bkk_pelamar (lowongan_id, nama_lengkap, nisn, tahun_lulus, jurusan, no_wa, email, alamat, ringkasan_keahlian, link_cv, status_seleksi) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Berkas Masuk')");
                $stmt->execute([$lowongan_id, $nama_lengkap, $nisn, $tahun_lulus, $jurusan, $no_wa, $email, $alamat, $ringkasan_keahlian, $link_cv]);

                $lowDetail = $pdo->prepare("SELECT judul, perusahaan FROM bkk_lowongan WHERE id = ?");
                $lowDetail->execute([$lowongan_id]);
                $lowInfo = $lowDetail->fetch();

                $lamaranSuccess = true;
                $submittedData = [
                    'nama' => $nama_lengkap,
                    'posisi' => $lowInfo['judul'] ?? 'Lowongan Pekerjaan',
                    'perusahaan' => $lowInfo['perusahaan'] ?? 'Mitra Industri',
                    'no_wa' => $no_wa
                ];
            }
        }
    } catch (Throwable $e) {
        $lamaranError = $e->getMessage();
    }
}

// Ambil Data Lowongan & Mitra dari Database
try {
    $dbFile = dirname(__DIR__) . '/config/database.php';
    if (file_exists($dbFile)) {
        require_once $dbFile;
        if (isset($pdo) && $pdo instanceof PDO) {
            // Ambil lowongan buka
            $stmtL = $pdo->query("SELECT * FROM bkk_lowongan WHERE status = 'Buka' ORDER BY urutan ASC, id DESC");
            $lowonganList = $stmtL->fetchAll();

            // Ambil mitra industri
            $stmtM = $pdo->query("SELECT * FROM bkk_mitra ORDER BY urutan ASC, id ASC");
            $mitraList = $stmtM->fetchAll();
        }
    }
} catch (Throwable $e) {
    error_log("BKK Frontend DB Error: " . $e->getMessage());
}

// Fallback data jika database belum siap
if (empty($lowonganList)) {
    $lowonganList = [
        [
            'id' => 1,
            'judul' => 'Operator Mesin CNC & Bubut Konvensional',
            'perusahaan' => 'PT Sanoh Indonesia',
            'logo_perusahaan' => 'https://images.unsplash.com/photo-1581092160607-ee22621dd758?w=400&q=80',
            'kategori_keahlian' => 'Teknik Pemesinan',
            'tipe_pekerjaan' => 'Penuh Waktu',
            'lokasi' => 'Kawasan Industri Cikarang, Bekasi',
            'gaji' => 'Standar UMK Bekasi + Lembur & Mess',
            'persyaratan' => "• Lulusan SMK Teknik Pemesinan / Mesin Industri\n• Pria, usia maks 22 tahun\n• Mampu membaca gambar teknik 2D/3D\n• Mahir mengoperasikan mesin bubut/CNC\n• Sehat jasmani, tidak buta warna",
            'deskripsi' => 'Bertanggung jawab atas pengoperasian mesin CNC dan pemesinan presisi untuk pembuatan komponen otomotif internasional sesuai target standar toleransi.',
            'batas_waktu' => date('Y-m-d', strtotime('+30 days'))
        ],
        [
            'id' => 2,
            'judul' => 'Junior Web Developer & IT Support',
            'perusahaan' => 'PT Telkom Akses (Telkom Group)',
            'logo_perusahaan' => 'https://images.unsplash.com/photo-1517694712202-14dd9538aa97?w=400&q=80',
            'kategori_keahlian' => 'PPLG / Rekayasa Perangkat Lunak',
            'tipe_pekerjaan' => 'Penuh Waktu',
            'lokasi' => 'Solo & Karanganyar',
            'gaji' => 'UMK Karanganyar + Insentif Project',
            'persyaratan' => "• Lulusan SMK jurusan PPLG / RPL / Multimedia\n• Pria/Wanita usia maks 23 tahun\n• Menguasai dasar HTML, CSS, JavaScript, PHP & MySQL\n• Mengerti troubleshooting jaringan komputer dasar\n• Memiliki portofolio aplikasi web/sistem sederhana",
            'deskripsi' => 'Mendukung pemeliharaan website internal, integrasi database laporan monitoring layanan, serta bantuan teknis infrastruktur software perusahaan.',
            'batas_waktu' => date('Y-m-d', strtotime('+20 days'))
        ],
        [
            'id' => 3,
            'judul' => 'Teknisi Mekanik Kendaraan & Spooring Balancing',
            'perusahaan' => 'Astra International - Auto2000',
            'logo_perusahaan' => 'https://images.unsplash.com/photo-1486006920555-c77dce18193b?w=400&q=80',
            'kategori_keahlian' => 'Teknik Kendaraan Ringan',
            'tipe_pekerjaan' => 'Kontrak',
            'lokasi' => 'Surakarta & Karanganyar',
            'gaji' => 'UMR Solo Raya + Bonus Service',
            'persyaratan' => "• Lulusan SMK Teknik Kendaraan Ringan (TKR)\n• Pria, usia maks 21 tahun\n• Memahami tune up mesin bensin/diesel, EFI sistem kelistrikan\n• Memiliki SIM A/C menjadi nilai tambah\n• Disiplin, pekerja keras, dan komunikatif",
            'deskripsi' => 'Melakukan pemeliharaan berkala kendaraan roda empat, servis kelistrikan, rem, suspensi, spooring-balancing, dan inspeksi pra-serah terima pelanggan.',
            'batas_waktu' => date('Y-m-d', strtotime('+25 days'))
        ]
    ];
}

if (empty($mitraList)) {
    $mitraList = [
        ['nama_perusahaan' => 'PT Sanoh Indonesia', 'bidang_industri' => 'Komponen Otomotif & Presisi Mesin', 'logo' => 'https://images.unsplash.com/photo-1581092160607-ee22621dd758?w=200&q=80', 'lokasi' => 'Cikarang, Jawa Barat', 'status_kerjasama' => 'MoU Aktif Rekrutmen'],
        ['nama_perusahaan' => 'PT Astra International Tbk', 'bidang_industri' => 'Otomotif & Distribusi Kendaraan', 'logo' => 'https://images.unsplash.com/photo-1486006920555-c77dce18193b?w=200&q=80', 'lokasi' => 'Jakarta & Solo Raya', 'status_kerjasama' => 'MoU Aktif Rekrutmen'],
        ['nama_perusahaan' => 'PT Telkom Indonesia (Persero) Tbk', 'bidang_industri' => 'Telekomunikasi & Layanan Digital', 'logo' => 'https://images.unsplash.com/photo-1517694712202-14dd9538aa97?w=200&q=80', 'lokasi' => 'Solo Raya', 'status_kerjasama' => 'Mitra Penyaluran & Magang'],
        ['nama_perusahaan' => 'PT Toyota Motor Manufacturing Indonesia', 'bidang_industri' => 'Manufaktur Perakitan Mobil', 'logo' => 'https://images.unsplash.com/photo-1581092335397-9583fe92d232?w=200&q=80', 'lokasi' => 'Karawang, Jawa Barat', 'status_kerjasama' => 'MoU Rekrutmen Nasional']
    ];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>BKK & Career Center - Bursa Kerja Khusus SMK Bhina Karya Karanganyar</title>
    <meta name="description" content="Pusat informasi lowongan kerja resmi, penyaluran magang & rekrutmen alumni SMK Bhina Karya Karanganyar bekerjasama dengan 35+ mitra industri terkemuka." />
    <link rel="preconnect" href="https://cdnjs.cloudflare.com" crossorigin />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" />
    <link rel="stylesheet" href="assets/css/style.css" />
    <style>
        /* STYLING MODERN PORTAL BKK */
        .bkk-hero {
            background: linear-gradient(135deg, #06182c 0%, #0b2a4a 60%, #163d66 100%);
            color: #ffffff;
            padding: 85px 0 65px;
            position: relative;
            overflow: hidden;
        }
        .bkk-hero::before {
            content: '';
            position: absolute;
            top: 0; left: 0; right: 0; bottom: 0;
            background: radial-gradient(circle at 85% 20%, rgba(250, 204, 21, 0.15) 0%, transparent 45%);
            pointer-events: none;
        }
        .bkk-hero-badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: rgba(250, 204, 21, 0.18);
            border: 1px solid rgba(250, 204, 21, 0.4);
            color: #facc15;
            padding: 6px 16px;
            border-radius: 99px;
            font-size: 13px;
            font-weight: 700;
            letter-spacing: 0.5px;
            text-transform: uppercase;
            margin-bottom: 20px;
        }
        .bkk-hero h1 {
            font-size: clamp(28px, 4.5vw, 46px);
            font-weight: 800;
            line-height: 1.2;
            margin-bottom: 16px;
            color: #ffffff;
        }
        .bkk-hero h1 span {
            color: #facc15;
        }
        .bkk-hero p {
            font-size: 16px;
            color: #cbd5e1;
            max-width: 680px;
            line-height: 1.6;
            margin-bottom: 30px;
        }
        .bkk-hero-actions {
            display: flex;
            gap: 14px;
            flex-wrap: wrap;
        }
        .bkk-btn-gold {
            background: #facc15;
            color: #0b2a4a;
            font-weight: 700;
            padding: 13px 28px;
            border-radius: 10px;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.25s ease;
            box-shadow: 0 4px 15px rgba(250, 204, 21, 0.3);
            border: none;
            cursor: pointer;
        }
        .bkk-btn-gold:hover {
            background: #eab308;
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(250, 204, 21, 0.4);
        }
        .bkk-btn-outline {
            background: rgba(255, 255, 255, 0.08);
            border: 1.5px solid rgba(255, 255, 255, 0.25);
            color: #ffffff;
            font-weight: 600;
            padding: 13px 26px;
            border-radius: 10px;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.25s ease;
        }
        .bkk-btn-outline:hover {
            background: rgba(255, 255, 255, 0.18);
            border-color: #ffffff;
            transform: translateY(-2px);
        }

        /* STATS COUNTER STRIP */
        .bkk-stats-strip {
            background: #ffffff;
            padding: 35px 0;
            box-shadow: 0 8px 30px rgba(0, 0, 0, 0.06);
            position: relative;
            z-index: 10;
            margin-top: -30px;
            border-radius: 20px;
            border: 1px solid #f1f5f9;
        }
        .bkk-stats-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 20px;
            text-align: center;
        }
        @media (max-width: 900px) {
            .bkk-stats-grid { grid-template-columns: repeat(2, 1fr); }
        }
        @media (max-width: 500px) {
            .bkk-stats-grid { grid-template-columns: 1fr; }
        }
        .bkk-stat-box {
            padding: 10px 15px;
            border-right: 1px solid #e2e8f0;
        }
        .bkk-stat-box:last-child {
            border-right: none;
        }
        .bkk-stat-num {
            font-size: 34px;
            font-weight: 900;
            color: #0b2a4a;
            line-height: 1;
            margin-bottom: 6px;
        }
        .bkk-stat-num span {
            color: #0284c7;
        }
        .bkk-stat-txt {
            font-size: 13.5px;
            color: #64748b;
            font-weight: 600;
        }

        /* FILTER TABS */
        .bkk-filters {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            justify-content: center;
            margin: 40px 0 35px;
        }
        .bkk-tab-btn {
            background: #ffffff;
            border: 1.5px solid #cbd5e1;
            padding: 10px 20px;
            border-radius: 99px;
            font-weight: 700;
            font-size: 13.5px;
            color: #475569;
            cursor: pointer;
            transition: all 0.2s ease;
            display: inline-flex;
            align-items: center;
            gap: 7px;
        }
        .bkk-tab-btn:hover, .bkk-tab-btn.active {
            background: #0b2a4a;
            border-color: #0b2a4a;
            color: #ffffff;
            box-shadow: 0 4px 12px rgba(11, 42, 74, 0.2);
        }

        /* JOB CARDS GRID */
        .bkk-cards-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(340px, 1fr));
            gap: 26px;
            margin-bottom: 60px;
        }
        .job-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 18px;
            padding: 24px;
            display: flex;
            flex-direction: column;
            transition: all 0.3s cubic-bezier(0.16, 1, 0.3, 1);
            position: relative;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.04);
        }
        .job-card:hover {
            transform: translateY(-5px);
            border-color: #0284c7;
            box-shadow: 0 16px 35px rgba(2, 132, 199, 0.12);
        }
        .job-card-top {
            display: flex;
            align-items: flex-start;
            gap: 16px;
            margin-bottom: 16px;
        }
        .job-company-logo {
            width: 58px;
            height: 58px;
            border-radius: 12px;
            object-fit: cover;
            border: 1px solid #e2e8f0;
            background: #f8fafc;
            flex-shrink: 0;
        }
        .job-top-meta {
            flex: 1;
        }
        .job-company-name {
            font-size: 13px;
            font-weight: 700;
            color: #0284c7;
            margin-bottom: 4px;
            display: flex;
            align-items: center;
            gap: 5px;
        }
        .job-title {
            font-size: 17px;
            font-weight: 800;
            color: #0b2a4a;
            line-height: 1.3;
            margin-bottom: 6px;
        }
        .job-badge-pill {
            display: inline-block;
            font-size: 11px;
            font-weight: 700;
            padding: 3px 10px;
            border-radius: 99px;
            background: #e0f2fe;
            color: #0369a1;
        }
        .job-details-list {
            margin: 16px 0;
            display: flex;
            flex-direction: column;
            gap: 8px;
            font-size: 13px;
            color: #475569;
            border-top: 1px dashed #e2e8f0;
            border-bottom: 1px dashed #e2e8f0;
            padding: 14px 0;
        }
        .job-detail-row {
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .job-detail-row i {
            width: 16px;
            color: #0284c7;
            text-align: center;
        }
        .job-req-box {
            font-size: 12.5px;
            color: #64748b;
            line-height: 1.5;
            margin-bottom: 20px;
            flex: 1;
            background: #f8fafc;
            padding: 12px 14px;
            border-radius: 10px;
        }
        .job-req-box strong {
            color: #1e293b;
            display: block;
            margin-bottom: 4px;
        }
        .job-actions {
            display: flex;
            gap: 10px;
            margin-top: auto;
        }
        .btn-lamar {
            flex: 1;
            background: #0b2a4a;
            color: #ffffff;
            font-weight: 700;
            font-size: 13.5px;
            padding: 11px 16px;
            border-radius: 10px;
            border: none;
            cursor: pointer;
            text-align: center;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            transition: all 0.2s ease;
        }
        .btn-lamar:hover {
            background: #0284c7;
            color: #ffffff;
        }
        .btn-detail {
            background: #f1f5f9;
            color: #475569;
            font-weight: 700;
            font-size: 13px;
            padding: 11px 16px;
            border-radius: 10px;
            border: 1px solid #cbd5e1;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 5px;
            transition: all 0.2s;
        }
        .btn-detail:hover {
            background: #e2e8f0;
            color: #0b2a4a;
        }

        /* MITRA LOGO SHOWCASE */
        .mitra-section {
            background: #f8fafc;
            padding: 70px 0;
            border-top: 1px solid #e2e8f0;
        }
        .mitra-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
            gap: 20px;
            margin-top: 35px;
        }
        .mitra-box {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 14px;
            padding: 18px 20px;
            display: flex;
            align-items: center;
            gap: 14px;
            transition: all 0.25s ease;
            box-shadow: 0 2px 8px rgba(0,0,0,0.03);
        }
        .mitra-box:hover {
            transform: translateY(-3px);
            border-color: #0284c7;
            box-shadow: 0 8px 20px rgba(11, 42, 74, 0.08);
        }
        .mitra-logo-mini {
            width: 48px;
            height: 48px;
            object-fit: cover;
            border-radius: 10px;
            border: 1px solid #cbd5e1;
            flex-shrink: 0;
        }
        .mitra-name {
            font-size: 13.5px;
            font-weight: 700;
            color: #0b2a4a;
            line-height: 1.25;
            margin-bottom: 2px;
        }
        .mitra-bidang {
            font-size: 11.5px;
            color: #64748b;
        }

        /* ALUR BKK */
        .flow-section {
            padding: 75px 0;
            background: #ffffff;
        }
        .flow-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 24px;
            margin-top: 40px;
        }
        @media (max-width: 900px) {
            .flow-grid { grid-template-columns: repeat(2, 1fr); }
        }
        @media (max-width: 550px) {
            .flow-grid { grid-template-columns: 1fr; }
        }
        .flow-step-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 16px;
            padding: 26px 20px;
            position: relative;
            text-align: center;
            box-shadow: 0 4px 15px rgba(0,0,0,0.03);
            transition: transform 0.25s;
        }
        .flow-step-card:hover {
            transform: translateY(-4px);
        }
        .flow-step-number {
            position: absolute;
            top: -14px;
            left: 50%;
            transform: translateX(-50%);
            width: 32px;
            height: 32px;
            border-radius: 50%;
            background: #facc15;
            color: #0b2a4a;
            font-weight: 900;
            font-size: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 3px 8px rgba(250, 204, 21, 0.4);
        }
        .flow-icon {
            font-size: 32px;
            color: #0284c7;
            margin: 10px 0 16px;
        }
        .flow-title {
            font-size: 16px;
            font-weight: 800;
            color: #0b2a4a;
            margin-bottom: 8px;
        }
        .flow-desc {
            font-size: 13px;
            color: #64748b;
            line-height: 1.5;
        }

        /* MODAL LAMAR PEKERJAAN */
        .bkk-modal-overlay {
            position: fixed;
            top: 0; left: 0; right: 0; bottom: 0;
            background: rgba(11, 42, 74, 0.7);
            backdrop-filter: blur(5px);
            -webkit-backdrop-filter: blur(5px);
            z-index: 999999;
            display: none;
            align-items: center;
            justify-content: center;
            padding: 20px;
            box-sizing: border-box;
        }
        .bkk-modal-overlay.active {
            display: flex;
        }
        .bkk-modal-card {
            background: #ffffff;
            border-radius: 20px;
            max-width: 620px;
            width: 100%;
            max-height: 92vh;
            display: flex;
            flex-direction: column;
            overflow: hidden;
            box-shadow: 0 25px 60px rgba(0,0,0,0.3);
            animation: modalFadeIn 0.25s ease;
        }
        @keyframes modalFadeIn {
            from { opacity: 0; transform: scale(0.95); }
            to { opacity: 1; transform: scale(1); }
        }
        .bkk-modal-header {
            padding: 20px 24px;
            background: #0b2a4a;
            color: #ffffff;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .bkk-modal-header h3 {
            margin: 0;
            font-size: 18px;
            font-weight: 800;
            color: #ffffff;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .bkk-modal-close {
            background: rgba(255, 255, 255, 0.15);
            border: none;
            color: #ffffff;
            width: 32px;
            height: 32px;
            border-radius: 50%;
            font-size: 16px;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.2s;
        }
        .bkk-modal-close:hover {
            background: #ef4444;
        }
        .bkk-modal-body {
            padding: 24px;
            overflow-y: auto;
            flex: 1;
        }
        .bkk-input-group {
            margin-bottom: 16px;
        }
        .bkk-input-label {
            display: block;
            font-size: 13px;
            font-weight: 700;
            color: #1e293b;
            margin-bottom: 6px;
        }
        .bkk-input-label span.req {
            color: #ef4444;
        }
        .bkk-input-control {
            width: 100%;
            padding: 10px 14px;
            border: 1.5px solid #cbd5e1;
            border-radius: 10px;
            font-size: 14px;
            color: #0f172a;
            background: #ffffff;
            box-sizing: border-box;
            font-family: inherit;
            transition: border-color 0.2s;
        }
        .bkk-input-control:focus {
            border-color: #0284c7;
            outline: none;
            box-shadow: 0 0 0 3px rgba(2, 132, 199, 0.15);
        }
        .bkk-modal-footer {
            padding: 16px 24px;
            background: #f8fafc;
            border-top: 1px solid #e2e8f0;
            display: flex;
            justify-content: flex-end;
            gap: 12px;
        }
    </style>
</head>
<body>

    <!-- NAVBAR RESMI -->
    <nav>
        <div class="container">
            <div class="logo">
                <img src="https://smk.bhinakaryakaranganyar.sch.id/wp-content/uploads/2023/04/LogoDesktopDark-1.png" alt="Logo BKKA" /> BKKA<span>+</span>
            </div>
            <div class="nav-links">
                <a href="./">Beranda</a>
                <a href="profil">Profil</a>
                <a href="jurusan">Program Keahlian</a>
                <a href="prestasi">Prestasi</a>
                <a href="fasilitas">Fasilitas</a>
                <a href="produk">Produk</a>
                <a href="bkk" class="active">BKK</a>
                <a href="kontak">Kontak</a>
                <a href="cek-status"><i class="fas fa-magnifying-glass"></i> Cek Status</a>
                <a href="ppdb" class="nav-ppdb"><i class="fas fa-user-plus"></i> Daftar PPDB</a>
            </div>
            <div class="hamburger" id="hamburger"><i class="fas fa-bars"></i></div>
        </div>
    </nav>

    <!-- HERO SECTION BKK -->
    <header class="bkk-hero">
        <div class="container">
            <div class="bkk-hero-badge">
                <i class="fas fa-award"></i> Bursa Kerja Khusus (BKK) Berizin Resmi Disnaker
            </div>
            <h1>Jembatan Karir Nyata Menuju <span>Industri Impian</span></h1>
            <p>BKK SMK Bhina Karya Karanganyar secara aktif menyalurkan ribuan lulusan ke perusahaan manufaktur multinasional, industri otomotif presisi, dan studio teknologi digital di seluruh Indonesia.</p>
            <div class="bkk-hero-actions">
                <a href="#lowongan" class="bkk-btn-gold">
                    <i class="fas fa-briefcase"></i> Lihat Lowongan Terbaru
                </a>
                <a href="#alur" class="bkk-btn-outline">
                    <i class="fas fa-circle-nodes"></i> Alur Rekrutmen BKK
                </a>
                <a href="https://wa.me/6281280759980?text=Halo%20BKK%20SMK%20Bhina%20Karya%20Karanganyar,%20saya%20alumni%20ingin%20konsultasi%20karir..." target="_blank" class="bkk-btn-outline">
                    <i class="fab fa-whatsapp"></i> Konsultasi Karir Alumni
                </a>
            </div>
        </div>
    </header>

    <!-- STATS COUNTER STRIP -->
    <div class="container">
        <div class="bkk-stats-strip">
            <div class="bkk-stats-grid">
                <div class="bkk-stat-box">
                    <div class="bkk-stat-num">35<span>+</span></div>
                    <div class="bkk-stat-txt">Mitra Industri Aktif (MoU)</div>
                </div>
                <div class="bkk-stat-box">
                    <div class="bkk-stat-num">95<span>%</span></div>
                    <div class="bkk-stat-txt">Lulusan Terserap Kerja</div>
                </div>
                <div class="bkk-stat-box">
                    <div class="bkk-stat-num">&lt; 3<span> Bulan</span></div>
                    <div class="bkk-stat-txt">Rata-rata Waktu Tunggu</div>
                </div>
                <div class="bkk-stat-box">
                    <div class="bkk-stat-num">500<span>+</span></div>
                    <div class="bkk-stat-txt">Alumni Tersalurkan / Tahun</div>
                </div>
            </div>
        </div>
    </div>

    <!-- NOTIFIKASI SUKSES / ERROR LAMARAN -->
    <?php if ($lamaranSuccess): ?>
    <div class="container" style="margin-top:30px;">
        <div style="background:#ecfdf5; border:1.5px solid #10b981; border-radius:16px; padding:24px; color:#065f46; display:flex; align-items:center; gap:20px; flex-wrap:wrap;">
            <div style="width:56px; height:56px; border-radius:50%; background:#10b981; color:#fff; display:flex; align-items:center; justify-content:center; font-size:26px; flex-shrink:0;">
                <i class="fas fa-check"></i>
            </div>
            <div style="flex:1; min-width:260px;">
                <h3 style="margin:0 0 6px; font-size:20px; color:#065f46;">Lamaran Kerja Berhasil Terkirim!</h3>
                <p style="margin:0; font-size:14px; color:#047857; line-height:1.5;">
                    Terima kasih <strong><?= htmlspecialchars($submittedData['nama']) ?></strong>! Berkas lamaran Anda untuk posisi <strong><?= htmlspecialchars($submittedData['posisi']) ?></strong> di <strong><?= htmlspecialchars($submittedData['perusahaan']) ?></strong> telah masuk ke basis data seleksi BKK SMK Bhina Karya Karanganyar.
                </p>
            </div>
            <div>
                <?php 
                $waText = urlencode("Halo Tim BKK SMK Bhina Karya Karanganyar,\nSaya telah mendaftar lamaran online via website BKK:\n- Nama: {$submittedData['nama']}\n- Posisi: {$submittedData['posisi']}\n- Perusahaan: {$submittedData['perusahaan']}\nMohon konfirmasi berkas saya. Terima kasih!");
                ?>
                <a href="https://wa.me/6281280759980?text=<?= $waText ?>" target="_blank" class="bkk-btn-gold" style="padding:10px 20px; font-size:13px;">
                    <i class="fab fa-whatsapp"></i> Konfirmasi ke WA BKK
                </a>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <?php if ($lamaranError): ?>
    <div class="container" style="margin-top:30px;">
        <div style="background:#fef2f2; border:1.5px solid #ef4444; border-radius:14px; padding:18px 24px; color:#991b1b; display:flex; align-items:center; gap:14px;">
            <i class="fas fa-triangle-exclamation" style="font-size:24px; color:#ef4444;"></i>
            <div>
                <strong>Pengiriman Gagal:</strong> <?= htmlspecialchars($lamaranError) ?>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- SECTION LOWONGAN KERJA -->
    <section id="lowongan" style="padding: 60px 0 80px;">
        <div class="container">
            <div style="text-align: center; max-width: 650px; margin: 0 auto;">
                <span style="font-size: 13px; font-weight: 800; color: #0284c7; text-transform: uppercase; letter-spacing: 1px;">Bursa Kerja Resmi</span>
                <h2 style="font-size: 32px; font-weight: 800; color: #0b2a4a; margin: 8px 0 12px;">Lowongan Kerja & Magang Terbaru</h2>
                <p style="color: #64748b; font-size: 15px; margin: 0;">Peluang karir terbaik khusus lulusan dan siswa SMK Bhina Karya Karanganyar yang telah siap diterjunkan langsung ke dunia industri.</p>
            </div>

            <!-- FILTER TABS -->
            <div class="bkk-filters">
                <button type="button" class="bkk-tab-btn active" onclick="filterBkk('semua')">
                    <i class="fas fa-layer-group"></i> Semua Posisi (<?= count($lowonganList) ?>)
                </button>
                <button type="button" class="bkk-tab-btn" onclick="filterBkk('Teknik Pemesinan')">
                    <i class="fas fa-wrench"></i> Teknik Pemesinan
                </button>
                <button type="button" class="bkk-tab-btn" onclick="filterBkk('Teknik Kendaraan Ringan')">
                    <i class="fas fa-car-side"></i> Teknik Kendaraan Ringan
                </button>
                <button type="button" class="bkk-tab-btn" onclick="filterBkk('PPLG / Rekayasa Perangkat Lunak')">
                    <i class="fas fa-code"></i> PPLG / Game Dev
                </button>
            </div>

            <!-- GRID LOWONGAN -->
            <div class="bkk-cards-grid" id="lowonganGrid">
                <?php foreach ($lowonganList as $low): 
                    $logoImg = $low['logo_perusahaan'] ? (strpos($low['logo_perusahaan'], 'http') === 0 ? $low['logo_perusahaan'] : $low['logo_perusahaan']) : '';
                    $deadlineTxt = $low['batas_waktu'] ? date('d M Y', strtotime($low['batas_waktu'])) : 'Hingga Kuota Terpenuhi';
                ?>
                <div class="job-card" data-category="<?= htmlspecialchars($low['kategori_keahlian']) ?>">
                    <div class="job-card-top">
                        <?php if ($logoImg): ?>
                            <img src="<?= htmlspecialchars($logoImg) ?>" alt="<?= htmlspecialchars($low['perusahaan']) ?>" class="job-company-logo" onerror="this.onerror=null;this.src='https://placehold.co/80x80?text=Mitra';">
                        <?php else: ?>
                            <div class="job-company-logo" style="display:flex; align-items:center; justify-content:center; background:#e0f2fe; color:#0284c7; font-size:22px;">
                                <i class="fas fa-building"></i>
                            </div>
                        <?php endif; ?>

                        <div class="job-top-meta">
                            <div class="job-company-name">
                                <i class="fas fa-circle-check" style="font-size:12px; color:#10b981;"></i> <?= htmlspecialchars($low['perusahaan']) ?>
                            </div>
                            <h3 class="job-title"><?= htmlspecialchars($low['judul']) ?></h3>
                            <span class="job-badge-pill"><?= htmlspecialchars($low['kategori_keahlian']) ?></span>
                        </div>
                    </div>

                    <div class="job-details-list">
                        <div class="job-detail-row">
                            <i class="fas fa-briefcase"></i>
                            <span>Tipe: <strong><?= htmlspecialchars($low['tipe_pekerjaan'] ?? 'Penuh Waktu') ?></strong></span>
                        </div>
                        <div class="job-detail-row">
                            <i class="fas fa-location-dot" style="color:#ef4444;"></i>
                            <span>Lokasi: <strong><?= htmlspecialchars($low['lokasi']) ?></strong></span>
                        </div>
                        <div class="job-detail-row">
                            <i class="fas fa-money-bill-wave" style="color:#10b981;"></i>
                            <span>Gaji: <strong><?= htmlspecialchars($low['gaji'] ?? 'Standar UMR') ?></strong></span>
                        </div>
                        <div class="job-detail-row">
                            <i class="fas fa-calendar-clock" style="color:#f59e0b;"></i>
                            <span>Batas Lamaran: <strong><?= $deadlineTxt ?></strong></span>
                        </div>
                    </div>

                    <div class="job-req-box">
                        <strong>Kualifikasi Pelamar:</strong>
                        <?= nl2br(htmlspecialchars(mb_strimwidth($low['persyaratan'], 0, 150, '...'))) ?>
                    </div>

                    <div class="job-actions">
                        <button type="button" class="btn-lamar" onclick='openModalLamar(<?= json_encode($low) ?>)'>
                            <i class="fas fa-paper-plane"></i> Lamar Sekarang
                        </button>
                        <button type="button" class="btn-detail" onclick='openModalDetail(<?= json_encode($low) ?>)'>
                            <i class="fas fa-circle-info"></i> Detail
                        </button>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- SECTION MITRA INDUSTRI RESMI -->
    <section class="mitra-section">
        <div class="container">
            <div style="text-align: center; max-width: 650px; margin: 0 auto;">
                <span style="font-size: 13px; font-weight: 800; color: #0284c7; text-transform: uppercase; letter-spacing: 1px;">Kemitraan Strategis DUDI</span>
                <h2 style="font-size: 30px; font-weight: 800; color: #0b2a4a; margin: 8px 0 10px;">Perusahaan Mitra Penyaluran Kerja</h2>
                <p style="color: #64748b; font-size: 14.5px; margin: 0;">SMK Bhina Karya Karanganyar telah menandatangani MoU rekrutmen prioritas dengan puluhan korporasi manufaktur & teknologi terkemuka.</p>
            </div>

            <div class="mitra-grid">
                <?php foreach ($mitraList as $mit): 
                    $logoM = $mit['logo'] ? (strpos($mit['logo'], 'http') === 0 ? $mit['logo'] : $mit['logo']) : '';
                ?>
                <div class="mitra-box">
                    <?php if ($logoM): ?>
                        <img src="<?= htmlspecialchars($logoM) ?>" alt="<?= htmlspecialchars($mit['nama_perusahaan']) ?>" class="mitra-logo-mini" onerror="this.onerror=null;this.src='https://placehold.co/60x60?text=Mitra';">
                    <?php else: ?>
                        <div class="mitra-logo-mini" style="display:flex; align-items:center; justify-content:center; background:#f1f5f9; color:#0b2a4a; font-size:18px;">
                            <i class="fas fa-building"></i>
                        </div>
                    <?php endif; ?>
                    <div>
                        <div class="mitra-name"><?= htmlspecialchars($mit['nama_perusahaan']) ?></div>
                        <div class="mitra-bidang"><?= htmlspecialchars($mit['bidang_industri']) ?></div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- SECTION ALUR REKRUTMEN BKK -->
    <section class="flow-section" id="alur">
        <div class="container">
            <div style="text-align: center; max-width: 600px; margin: 0 auto;">
                <span style="font-size: 13px; font-weight: 800; color: #0284c7; text-transform: uppercase; letter-spacing: 1px;">Transparan & Terarah</span>
                <h2 style="font-size: 30px; font-weight: 800; color: #0b2a4a; margin: 8px 0 10px;">4 Tahap Penyaluran Kerja BKK</h2>
                <p style="color: #64748b; font-size: 14.5px; margin: 0;">Proses seleksi resmi yang diselenggarakan di kampus SMK Bhina Karya Karanganyar bersama HRD perusahaan mitra.</p>
            </div>

            <div class="flow-grid">
                <div class="flow-step-card">
                    <div class="flow-step-number">1</div>
                    <div class="flow-icon"><i class="fas fa-user-plus"></i></div>
                    <h3 class="flow-title">Pendaftaran Online</h3>
                    <p class="flow-desc">Alumni atau siswa tingkat akhir memilih lowongan dan mengisi form pendaftaran online beserta berkas CV & portofolio.</p>
                </div>
                <div class="flow-step-card">
                    <div class="flow-step-number">2</div>
                    <div class="flow-icon"><i class="fas fa-clipboard-check"></i></div>
                    <h3 class="flow-title">Verifikasi Berkas</h3>
                    <p class="flow-desc">Tim BKK memverifikasi kesesuaian nilai rapor, sertifikat uji kompetensi (LSP/BNSP), serta kualifikasi kesehatan pelamar.</p>
                </div>
                <div class="flow-step-card">
                    <div class="flow-step-number">3</div>
                    <div class="flow-icon"><i class="fas fa-users-viewfinder"></i></div>
                    <h3 class="flow-title">Tes & Wawancara</h3>
                    <p class="flow-desc">Pelamar yang lolos diundang mengikuti psikotes, tes kejuruan praktik, dan wawancara langsung oleh tim HRD industri di aula sekolah.</p>
                </div>
                <div class="flow-step-card">
                    <div class="flow-step-number">4</div>
                    <div class="flow-icon"><i class="fas fa-handshake-angle"></i></div>
                    <h3 class="flow-title">Penempatan & Kontrak</h3>
                    <p class="flow-desc">Penandatanganan kontrak kerja resmi (PKWT/PKWTT), pembekalan etos kerja industri, serta pelepasan keberangkatan tenaga kerja.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- BANNER CALL TO ACTION -->
    <section class="cta-banner">
        <div class="container">
            <h2>Perusahaan Anda Membutuhkan <span>Tenaga Kerja Siap Pakai</span>?</h2>
            <p>BKK SMK Bhina Karya Karanganyar siap memfasilitasi rekrutmen massal (Campus Hiring) dan penyaluran siswa magang bersertifikat standar industri.</p>
            <a href="https://wa.me/6281280759980?text=Halo%20BKK%20SMK%20Bhina%20Karya,%20kami%20dari%20perusahaan%20ingin%20membuka%20rekrutmen%20kerjasama%20DUDI..." target="_blank" class="btn" style="background:#facc15; color:#0b2a4a; font-weight:800;">
                <i class="fas fa-handshake"></i> Hubungi BKK Kemitraan Industri
            </a>
        </div>
    </section>

    <!-- FOOTER RESMI -->
    <footer>
        <div class="container">
            <div class="footer-grid">
                <div class="footer-col">
                    <h4>SMK Bhina Karya Karanganyar</h4>
                    <p>Sekolah Menengah Kejuruan Pusat Keunggulan dengan kurikulum vokasi berbasis Teaching Factory (TEFA) & BKK berdaya serap tinggi.</p>
                </div>
                <div class="footer-col">
                    <h4>Program Keahlian</h4>
                    <ul>
                        <li><a href="jurusan">Teknik Pemesinan (CNC)</a></li>
                        <li><a href="jurusan">Teknik Kendaraan Ringan (Otomotif)</a></li>
                        <li><a href="jurusan">PPLG (Game Dev & Software)</a></li>
                    </ul>
                </div>
                <div class="footer-col">
                    <h4>Layanan Utama</h4>
                    <ul>
                        <li><a href="bkk">Bursa Kerja Khusus (BKK)</a></li>
                        <li><a href="produk">Produk & Jasa BLUD</a></li>
                        <li><a href="fasilitas">Fasilitas Bengkel & Lab</a></li>
                        <li><a href="ppdb">Pendaftaran Siswa Baru</a></li>
                    </ul>
                </div>
                <div class="footer-col">
                    <h4>Kontak BKK & Sekolah</h4>
                    <ul>
                        <li><i class="fas fa-location-dot" style="color:#facc15; margin-right:8px;"></i> Jl. Ronggowarsito, Pos Deket, Karanganyar</li>
                        <li><i class="fas fa-phone" style="color:#facc15; margin-right:8px;"></i> (0271) 495147</li>
                        <li><i class="fab fa-whatsapp" style="color:#facc15; margin-right:8px;"></i> Hotline BKK: 0812-8075-9980</li>
                    </ul>
                </div>
            </div>
            <div class="footer-bottom">&copy; 2026 BKK & Career Center - SMK Bhina Karya Karanganyar. All Rights Reserved.</div>
        </div>
    </footer>

    <!-- ==============================================================
         MODAL FORMULIR LAMAR PEKERJAAN ONLINE
         ============================================================== -->
    <div id="modalLamarBkk" class="bkk-modal-overlay">
        <div class="bkk-modal-card">
            <div class="bkk-modal-header">
                <h3><i class="fas fa-paper-plane" style="color:#facc15;"></i> Formulir Lamaran Kerja Online</h3>
                <button type="button" class="bkk-modal-close" onclick="closeModalLamar()">&times;</button>
            </div>
            <form method="POST" action="" style="display:flex; flex-direction:column; overflow:hidden; flex:1;">
                <input type="hidden" name="action" value="submit_lamaran">
                <input type="hidden" name="lowongan_id" id="form_lowongan_id">

                <div class="bkk-modal-body">
                    <div style="background:#e0f2fe; border:1px solid #bae6fd; border-radius:12px; padding:12px 16px; margin-bottom:18px;">
                        <span style="font-size:12px; color:#0369a1; font-weight:700; text-transform:uppercase;">Posisi Yang Dilamar:</span>
                        <div id="modal_posisi_title" style="font-size:16px; font-weight:800; color:#0b2a4a; margin-top:2px;">-</div>
                        <div id="modal_perusahaan_name" style="font-size:13px; color:#0284c7; font-weight:600;">-</div>
                    </div>

                    <div class="bkk-input-group">
                        <label class="bkk-input-label">Nama Lengkap Pelamar <span class="req">*</span></label>
                        <input type="text" name="nama_lengkap" required placeholder="Sesuai ijazah / KTP" class="bkk-input-control">
                    </div>

                    <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px;">
                        <div class="bkk-input-group">
                            <label class="bkk-input-label">Jurusan di SMK <span class="req">*</span></label>
                            <select name="jurusan" required class="bkk-input-control">
                                <option value="Teknik Pemesinan">Teknik Pemesinan</option>
                                <option value="Teknik Kendaraan Ringan">Teknik Kendaraan Ringan</option>
                                <option value="PPLG / Rekayasa Perangkat Lunak">PPLG / Game Dev</option>
                                <option value="Jurusan Lainnya">Jurusan Lainnya</option>
                            </select>
                        </div>
                        <div class="bkk-input-group">
                            <label class="bkk-input-label">Tahun Lulus <span class="req">*</span></label>
                            <select name="tahun_lulus" required class="bkk-input-control">
                                <option value="2026">2026 (Siswa Tingkat Akhir)</option>
                                <option value="2025" selected>2025</option>
                                <option value="2024">2024</option>
                                <option value="2023">2023</option>
                                <option value="2022">2022</option>
                                <option value="Sebelum 2022">Sebelum 2022</option>
                            </select>
                        </div>
                    </div>

                    <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px;">
                        <div class="bkk-input-group">
                            <label class="bkk-input-label">Nomor WhatsApp Aktif <span class="req">*</span></label>
                            <input type="tel" name="no_wa" required placeholder="081234567890" class="bkk-input-control">
                        </div>
                        <div class="bkk-input-group">
                            <label class="bkk-input-label">NISN (Nomor Induk Siswa)</label>
                            <input type="text" name="nisn" placeholder="Contoh: 0068472910" class="bkk-input-control">
                        </div>
                    </div>

                    <div class="bkk-input-group">
                        <label class="bkk-input-label">Alamat Email Aktif <span class="req">*</span></label>
                        <input type="email" name="email" required placeholder="alamat.email@gmail.com" class="bkk-input-control">
                    </div>

                    <div class="bkk-input-group">
                        <label class="bkk-input-label">Alamat Domisili Saat Ini</label>
                        <input type="text" name="alamat" placeholder="Kecamatan, Kota / Kabupaten" class="bkk-input-control">
                    </div>

                    <div class="bkk-input-group">
                        <label class="bkk-input-label">Ringkasan Keahlian & Pengalaman Praktik (PKL)</label>
                        <textarea name="ringkasan_keahlian" rows="2" placeholder="Contoh: Menguasai mesin bubut CNC, sertifikat BNSP, pengalaman PKL 6 bulan di bengkel..." class="bkk-input-control"></textarea>
                    </div>

                    <div class="bkk-input-group" style="margin-bottom:0;">
                        <label class="bkk-input-label">Link Berkas CV / Portofolio (Google Drive / LinkedIn)</label>
                        <input type="url" name="link_cv" placeholder="https://drive.google.com/..." class="bkk-input-control">
                        <span style="font-size:11.5px; color:#64748b; margin-top:3px; display:block;">Pastikan akses tautan Google Drive disetel ke <em>'Siapa saja yang memiliki link dapat melihat'</em>.</span>
                    </div>
                </div>

                <div class="bkk-modal-footer">
                    <button type="button" onclick="closeModalLamar()" class="btn-detail" style="border:none;">Batal</button>
                    <button type="submit" class="bkk-btn-gold" style="padding:10px 24px; font-size:14px;">
                        <i class="fas fa-check"></i> Kirim Lamaran Sekarang
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- ==============================================================
         MODAL DETAIL LOWONGAN KERJA
         ============================================================== -->
    <div id="modalDetailBkk" class="bkk-modal-overlay">
        <div class="bkk-modal-card">
            <div class="bkk-modal-header">
                <h3><i class="fas fa-briefcase" style="color:#facc15;"></i> Informasi Detail Lowongan</h3>
                <button type="button" class="bkk-modal-close" onclick="closeModalDetail()">&times;</button>
            </div>
            <div class="bkk-modal-body">
                <div style="margin-bottom:18px;">
                    <span id="detail_kategori" class="job-badge-pill" style="margin-bottom:6px;">-</span>
                    <h2 id="detail_judul" style="font-size:22px; font-weight:800; color:#0b2a4a; margin:6px 0 2px;">-</h2>
                    <div id="detail_perusahaan" style="font-size:14px; color:#0284c7; font-weight:700;"><i class="fas fa-building"></i> -</div>
                </div>

                <div class="job-details-list" style="margin-bottom:18px;">
                    <div class="job-detail-row">
                        <i class="fas fa-location-dot" style="color:#ef4444;"></i>
                        <span>Lokasi: <strong id="detail_lokasi">-</strong></span>
                    </div>
                    <div class="job-detail-row">
                        <i class="fas fa-money-bill-wave" style="color:#10b981;"></i>
                        <span>Estimasi Gaji: <strong id="detail_gaji">-</strong></span>
                    </div>
                    <div class="job-detail-row">
                        <i class="fas fa-clock" style="color:#f59e0b;"></i>
                        <span>Tipe Kerja: <strong id="detail_tipe">-</strong></span>
                    </div>
                    <div class="job-detail-row">
                        <i class="fas fa-calendar" style="color:#0284c7;"></i>
                        <span>Batas Waktu: <strong id="detail_deadline">-</strong></span>
                    </div>
                </div>

                <div style="margin-bottom:16px;">
                    <h4 style="font-size:14.5px; font-weight:700; color:#0b2a4a; margin-bottom:6px;"><i class="fas fa-list-check" style="color:#0284c7;"></i> Kualifikasi & Persyaratan:</h4>
                    <div id="detail_persyaratan" style="font-size:13.5px; color:#475569; line-height:1.6; white-space:pre-line; background:#f8fafc; padding:12px 14px; border-radius:10px;">-</div>
                </div>

                <div style="margin-bottom:10px;">
                    <h4 style="font-size:14.5px; font-weight:700; color:#0b2a4a; margin-bottom:6px;"><i class="fas fa-file-lines" style="color:#0284c7;"></i> Deskripsi Pekerjaan:</h4>
                    <div id="detail_deskripsi" style="font-size:13.5px; color:#475569; line-height:1.6;">-</div>
                </div>
            </div>
            <div class="bkk-modal-footer">
                <button type="button" onclick="closeModalDetail()" class="btn-detail" style="border:none;">Tutup</button>
                <button type="button" id="btn_detail_lamar" class="bkk-btn-gold" style="padding:10px 24px; font-size:14px;">
                    <i class="fas fa-paper-plane"></i> Lamar Posisi Ini
                </button>
            </div>
        </div>
    </div>

    <!-- SCRIPT INTERAKTIF -->
    <script>
    function filterBkk(category) {
        const btns = document.querySelectorAll('.bkk-tab-btn');
        btns.forEach(b => b.classList.remove('active'));
        event.currentTarget.classList.add('active');

        const cards = document.querySelectorAll('#lowonganGrid .job-card');
        cards.forEach(card => {
            const cat = card.getAttribute('data-category');
            if (category === 'semua' || cat === category) {
                card.style.display = 'flex';
            } else {
                card.style.display = 'none';
            }
        });
    }

    let currentJob = null;

    function openModalLamar(job) {
        currentJob = job;
        document.getElementById('form_lowongan_id').value = job.id;
        document.getElementById('modal_posisi_title').innerText = job.judul;
        document.getElementById('modal_perusahaan_name').innerText = job.perusahaan;
        document.getElementById('modalLamarBkk').classList.add('active');
        document.body.style.overflow = 'hidden';
    }

    function closeModalLamar() {
        document.getElementById('modalLamarBkk').classList.remove('active');
        document.body.style.overflow = '';
    }

    function openModalDetail(job) {
        currentJob = job;
        document.getElementById('detail_kategori').innerText = job.kategori_keahlian || 'Umum';
        document.getElementById('detail_judul').innerText = job.judul;
        document.getElementById('detail_perusahaan').innerHTML = '<i class="fas fa-building"></i> ' + job.perusahaan;
        document.getElementById('detail_lokasi').innerText = job.lokasi;
        document.getElementById('detail_gaji').innerText = job.gaji || 'Standar UMR';
        document.getElementById('detail_tipe').innerText = job.tipe_pekerjaan || 'Penuh Waktu';
        document.getElementById('detail_deadline').innerText = job.batas_waktu ? job.batas_waktu : 'Hingga Kuota Terpenuhi';
        document.getElementById('detail_persyaratan').innerText = job.persyaratan;
        document.getElementById('detail_deskripsi').innerText = job.deskripsi || 'Deskripsi detail akan disampaikan saat sesi pengarahan pra-seleksi.';

        document.getElementById('btn_detail_lamar').onclick = function() {
            closeModalDetail();
            openModalLamar(job);
        };

        document.getElementById('modalDetailBkk').classList.add('active');
        document.body.style.overflow = 'hidden';
    }

    function closeModalDetail() {
        document.getElementById('modalDetailBkk').classList.remove('active');
        document.body.style.overflow = '';
    }

    // Tutup modal jika klik di luar kartu
    document.querySelectorAll('.bkk-modal-overlay').forEach(modal => {
        modal.addEventListener('click', function(e) {
            if (e.target === modal) {
                closeModalLamar();
                closeModalDetail();
            }
        });
    });

    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            closeModalLamar();
            closeModalDetail();
        }
    });
    </script>
    <script src="assets/js/script.js"></script>
</body>
</html>
