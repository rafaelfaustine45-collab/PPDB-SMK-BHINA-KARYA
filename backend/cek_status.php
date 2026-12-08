<?php
require_once dirname(__DIR__) . '/config/database.php';

$keyword = clean_str($_GET['keyword'] ?? $_GET['no'] ?? '');
$result = null;
$searched = false;
$error = '';

if ($keyword !== '') {
    $searched = true;
    try {
        $stmt = $pdo->prepare("SELECT id, nomor_pendaftaran, nisn, nama_lengkap, asal_sekolah, pilihan_1, pilihan_2, status, created_at, catatan FROM pendaftar WHERE nomor_pendaftaran = ? OR nisn = ? LIMIT 1");
        $stmt->execute([$keyword, $keyword]);
        $result = $stmt->fetch();
        if (!$result) {
            $error = 'Data pendaftar dengan nomor registrasi atau NISN "' . htmlspecialchars($keyword) . '" tidak ditemukan. Mohon periksa kembali nomor yang Anda masukkan.';
        }
    } catch (Throwable $e) {
        error_log("Cek Status Error: " . $e->getMessage());
        $error = 'Terjadi kendala pada sistem saat mencari data. Silakan coba beberapa saat lagi.';
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Cek Status Pendaftaran SPMB - SMK Bhina Karya Karanganyar</title>
    <meta name="description" content="Cek status verifikasi dan hasil seleksi pendaftaran siswa baru SPMB SMK Bhina Karya Karanganyar secara realtime." />
    <meta property="og:title" content="Cek Status Pendaftaran SPMB - SMK Bhina Karya Karanganyar" />
    <meta property="og:description" content="Cek status verifikasi dan hasil seleksi calon siswa baru SMK Bhina Karya Karanganyar." />
    <meta property="og:image" content="https://smk.bhinakaryakaranganyar.sch.id/wp-content/uploads/2023/04/LogoDesktopDark-1.png" />
    <meta property="og:type" content="website" />
    <link rel="preconnect" href="https://cdnjs.cloudflare.com" crossorigin />
    <link rel="dns-prefetch" href="https://cdnjs.cloudflare.com" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" />
    <link rel="stylesheet" href="assets/css/style.css" />
    <style>
        .cek-status-hero {
            background: linear-gradient(135deg, #051426 0%, #0b2a4a 60%, #154570 100%);
            color: #ffffff;
            padding: 30px 0 32px;
            text-align: center;
            position: relative;
        }
        .cek-status-hero h1 {
            font-size: 26px;
            font-weight: 800;
            margin-bottom: 6px;
            color: #ffffff;
        }
        .cek-status-hero h1 span {
            color: #facc15;
        }
        .cek-status-hero p {
            font-size: 14.5px;
            color: #cbd5e1;
            max-width: 650px;
            margin: 0 auto 20px;
            line-height: 1.5;
        }
        /* ===== COOL HIGH-TECH SEARCH BOX ===== */
        .search-box-card {
            background: #ffffff;
            border-radius: 22px;
            box-shadow: 0 20px 50px -10px rgba(11, 42, 74, 0.28), 0 0 0 1px rgba(226, 232, 240, 0.8), 0 0 35px rgba(250, 204, 21, 0.12);
            padding: 28px 30px 22px;
            max-width: 720px;
            margin: 0 auto;
            position: relative;
            z-index: 10;
            overflow: hidden;
            transition: all 0.3s ease;
        }
        .search-box-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, #0284c7 0%, #facc15 50%, #10b981 100%);
        }

        .search-header-meta {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 14px;
            flex-wrap: wrap;
            gap: 10px;
        }
        .search-live-badge {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            background: rgba(2, 132, 199, 0.08);
            color: #0284c7;
            font-size: 12px;
            font-weight: 700;
            padding: 4px 12px;
            border-radius: 20px;
            letter-spacing: 0.3px;
        }
        .live-dot {
            width: 7px;
            height: 7px;
            background: #22c55e;
            border-radius: 50%;
            display: inline-block;
            box-shadow: 0 0 0 3px rgba(34, 197, 94, 0.25);
            animation: pulseDot 1.8s infinite;
        }
        @keyframes pulseDot {
            0%, 100% { transform: scale(1); opacity: 1; }
            50% { transform: scale(1.3); opacity: 0.6; }
        }

        .format-indicator-pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-size: 12px;
            font-weight: 600;
            color: #64748b;
            background: #f8fafc;
            padding: 4px 10px;
            border-radius: 8px;
            border: 1px solid #e2e8f0;
            transition: all 0.25s;
        }
        .format-indicator-pill.active-reg {
            background: #fef08a;
            color: #854d0e;
            border-color: #facc15;
            font-weight: 700;
        }
        .format-indicator-pill.active-nisn {
            background: #e0f2fe;
            color: #0369a1;
            border-color: #38bdf8;
            font-weight: 700;
        }

        .search-form-group {
            display: flex;
            gap: 10px;
            align-items: stretch;
            background: #f8fafc;
            border: 2px solid #cbd5e1;
            border-radius: 16px;
            padding: 6px;
            transition: all 0.3s cubic-bezier(0.16, 1, 0.3, 1);
            position: relative;
        }
        .search-form-group:focus-within {
            border-color: #0284c7;
            background: #ffffff;
            box-shadow: 0 0 0 4px rgba(2, 132, 199, 0.15), 0 8px 24px rgba(11, 42, 74, 0.08);
            transform: translateY(-1px);
        }

        .input-icon-prefix {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 44px;
            color: #64748b;
            font-size: 18px;
            padding-left: 8px;
            transition: color 0.25s;
        }
        .search-form-group:focus-within .input-icon-prefix {
            color: #0284c7;
        }

        .search-form-group input {
            flex: 1;
            padding: 12px 10px;
            border: none;
            background: transparent;
            font-size: 16px;
            font-weight: 700;
            color: #0b2a4a;
            outline: none;
            letter-spacing: 0.5px;
            min-width: 0;
            text-transform: uppercase;
        }
        .search-form-group input::placeholder {
            text-transform: none;
            font-weight: 500;
            color: #94a3b8;
            letter-spacing: normal;
            font-size: 15px;
        }

        .clear-btn {
            background: none;
            border: none;
            color: #94a3b8;
            cursor: pointer;
            padding: 0 10px;
            display: none;
            align-items: center;
            justify-content: center;
            font-size: 16px;
            transition: color 0.2s;
        }
        .clear-btn:hover {
            color: #ef4444;
        }

        .search-form-group button[type="submit"] {
            background: linear-gradient(135deg, #0b2a4a 0%, #154570 100%);
            color: #ffffff;
            border: none;
            padding: 12px 26px;
            border-radius: 12px;
            font-size: 15px;
            font-weight: 700;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 10px;
            transition: all 0.25s;
            white-space: nowrap;
            box-shadow: 0 4px 12px rgba(11, 42, 74, 0.25);
            position: relative;
            overflow: hidden;
        }
        .search-form-group button[type="submit"]::before {
            content: '';
            position: absolute;
            top: 0; left: -100%; width: 100%; height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
            transition: 0.5s;
        }
        .search-form-group button[type="submit"]:hover::before {
            left: 100%;
        }
        .search-form-group button[type="submit"]:hover {
            background: linear-gradient(135deg, #facc15 0%, #eab308 100%);
            color: #0b2a4a;
            transform: translateY(-1px);
            box-shadow: 0 6px 20px rgba(250, 204, 21, 0.45);
        }
        .search-form-group button[type="submit"]:hover i {
            transform: scale(1.15) rotate(10deg);
        }
        .search-form-group button[type="submit"] i {
            transition: transform 0.25s ease;
        }

        /* Format helper chips */
        .format-chips-container {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-top: 14px;
            flex-wrap: wrap;
            font-size: 12.5px;
        }
        .format-chips-title {
            color: #64748b;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }
        .format-chip-btn {
            background: #f1f5f9;
            color: #334155;
            border: 1px solid #e2e8f0;
            border-radius: 20px;
            padding: 4px 12px;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        .format-chip-btn:hover {
            background: #e0f2fe;
            color: #0284c7;
            border-color: #38bdf8;
            transform: translateY(-1px);
        }
        .format-chip-btn code {
            background: #ffffff;
            padding: 2px 6px;
            border-radius: 4px;
            font-size: 11.5px;
            color: #0b2a4a;
            border: 1px solid #cbd5e1;
            font-family: monospace;
        }

        /* Bottom trust info */
        .search-trust-footer {
            margin-top: 16px;
            padding-top: 14px;
            border-top: 1px solid #f1f5f9;
            display: flex;
            align-items: center;
            justify-content: space-between;
            font-size: 12px;
            color: #64748b;
            flex-wrap: wrap;
            gap: 10px;
        }
        .search-trust-item {
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        @media (max-width: 640px) {
            .search-box-card {
                padding: 20px 16px 16px;
                border-radius: 18px;
            }
            .search-form-group {
                flex-direction: column;
                gap: 8px;
                padding: 8px;
            }
            .search-form-group button[type="submit"] {
                width: 100%;
                justify-content: center;
                padding: 12px;
            }
            .input-icon-prefix {
                display: none;
            }
            .search-header-meta {
                flex-direction: column;
                align-items: flex-start;
                gap: 6px;
            }
            .search-trust-footer {
                justify-content: center;
                text-align: center;
            }
        }

        /* Result Section */
        .result-section {
            padding: 50px 0 80px;
            background: #f4f7fc;
            min-height: 400px;
        }
        .status-result-card {
            background: #ffffff;
            border-radius: 20px;
            box-shadow: 0 10px 30px rgba(11,42,74,0.08);
            border: 1px solid #e2e8f0;
            overflow: hidden;
            max-width: 820px;
            margin: 0 auto;
        }
        .status-header {
            padding: 28px 32px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 16px;
            border-bottom: 1px solid #e2e8f0;
        }
        .status-header.diterima {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            color: white;
        }
        .status-header.diverifikasi {
            background: linear-gradient(135deg, #0284c7 0%, #0369a1 100%);
            color: white;
        }
        .status-header.menunggu {
            background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);
            color: white;
        }
        .status-header.ditolak {
            background: linear-gradient(135deg, #ef4444 0%, #b91c1c 100%);
            color: white;
        }
        .status-badge-big {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 8px 18px;
            border-radius: 50px;
            font-size: 14px;
            font-weight: 800;
            letter-spacing: 0.5px;
            background: rgba(255,255,255,0.22);
            backdrop-filter: blur(5px);
            border: 1px solid rgba(255,255,255,0.4);
            color: white;
        }
        .status-body {
            padding: 32px;
        }
        .applicant-info-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 20px;
            margin-bottom: 30px;
        }
        @media (max-width: 650px) {
            .applicant-info-grid {
                grid-template-columns: 1fr;
            }
            .search-form-group {
                flex-direction: column;
            }
            .search-form-group button {
                padding: 16px;
                justify-content: center;
            }
        }
        .info-cell {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 14px 18px;
        }
        .info-cell .label {
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #64748b;
            font-weight: 700;
            margin-bottom: 4px;
            display: block;
        }
        .info-cell .val {
            font-size: 15px;
            color: #0b2a4a;
            font-weight: 700;
        }
        .action-cta-box {
            display: flex;
            gap: 14px;
            flex-wrap: wrap;
            padding-top: 24px;
            border-top: 1px dashed #cbd5e1;
        }
        .action-cta-box a, .action-cta-box button {
            flex: 1;
            min-width: 220px;
            padding: 14px 22px;
            border-radius: 12px;
            font-weight: 700;
            font-size: 15px;
            text-align: center;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            cursor: pointer;
            transition: 0.25s;
        }
        .btn-print {
            background: #0b2a4a;
            color: #ffffff;
            border: none;
        }
        .btn-print:hover {
            background: #facc15;
            color: #0b2a4a;
            box-shadow: 0 6px 16px rgba(250,204,21,0.3);
        }
        .btn-wa-confirm {
            background: #25D366;
            color: #ffffff;
            border: none;
        }
        .btn-wa-confirm:hover {
            background: #1eb855;
            box-shadow: 0 6px 16px rgba(37,211,102,0.3);
        }
        .guide-box {
            margin-top: 30px;
            padding: 20px;
            background: #eff6ff;
            border-left: 4px solid #0284c7;
            border-radius: 0 12px 12px 0;
            font-size: 14px;
            line-height: 1.6;
            color: #1e3a8a;
        }
        .guide-box strong {
            display: block;
            margin-bottom: 6px;
        }
        .notfound-card {
            background: #ffffff;
            border-radius: 18px;
            padding: 40px 30px;
            text-align: center;
            max-width: 600px;
            margin: 0 auto;
            border: 1px solid #fee2e2;
            box-shadow: 0 10px 25px rgba(239,68,68,0.08);
        }
        .notfound-icon {
            width: 70px;
            height: 70px;
            background: #fee2e2;
            color: #ef4444;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 28px;
            margin: 0 auto 18px;
        }
    </style>
</head>
<body>

    <!-- NAVBAR -->
    <nav>
        <div class="container">
            <div class="logo">
                <img src="https://smk.bhinakaryakaranganyar.sch.id/wp-content/uploads/2023/04/LogoDesktopDark-1.png" alt="Logo BKKA" />
                BKKA<span>+</span>
            </div>
            <div class="nav-links">
                <a href="./">Beranda</a>
                <a href="profil">Profil</a>
                <a href="jurusan">Program Keahlian</a>
                <a href="prestasi">Prestasi</a>
                <a href="fasilitas">Fasilitas</a>
                <a href="produk">Produk</a>
                <a href="bkk">BKK</a>
                <a href="kontak">Kontak</a>
                <a href="cek-status" class="active"><i class="fas fa-magnifying-glass"></i> Cek Status</a>
                <a href="ppdb" class="nav-ppdb"><i class="fas fa-user-plus"></i> Daftar PPDB</a>
            </div>
            <div class="hamburger" id="hamburger"><i class="fas fa-bars"></i></div>
        </div>
    </nav>

    <!-- HERO & SEARCH -->
    <div class="cek-status-hero">
        <div class="container">
            <h1>Cek Status <span>Pendaftaran SPMB</span></h1>
            <p>Masukkan Nomor Registrasi Pendaftaran Anda (contoh: <strong>BKKA-2026-XXXX</strong>) atau <strong>NISN 10 Digit</strong> untuk melacak status verifikasi berkas dan hasil seleksi secara realtime.</p>
            
            <div class="search-box-card">
                <div class="search-header-meta">
                    <span class="search-live-badge">
                        <span class="live-dot"></span> Server Verifikasi Aktif
                    </span>
                    <span class="format-indicator-pill" id="formatIndicator">
                        <i class="fas fa-keyboard"></i> Masukkan No. Reg / NISN
                    </span>
                </div>

                <form action="cek-status" method="GET" class="search-form-group" id="searchStatusForm">
                    <div class="input-icon-prefix" id="inputPrefixIcon">
                        <i class="fas fa-id-card-clip"></i>
                    </div>
                    <input 
                        type="text" 
                        name="keyword" 
                        id="statusKeywordInput"
                        value="<?= htmlspecialchars($keyword) ?>" 
                        placeholder="Ketik No. Registrasi atau NISN..." 
                        required 
                        autocomplete="off"
                        autofocus
                    />
                    <button type="button" class="clear-btn" id="clearKeywordBtn" title="Hapus teks input">
                        <i class="fas fa-times-circle"></i>
                    </button>
                    <button type="submit" id="submitSearchBtn">
                        <i class="fas fa-magnifying-glass"></i>
                        <span>Cek Status</span>
                    </button>
                </form>

                <div class="format-chips-container">
                    <span class="format-chips-title"><i class="fas fa-lightbulb" style="color:#f59e0b;"></i> Klik contoh format:</span>
                    <button type="button" class="format-chip-btn" onclick="fillKeyword('BKKA-2026-')">
                        <i class="fas fa-receipt"></i> No. Registrasi: <code>BKKA-2026-XXXX</code>
                    </button>
                    <button type="button" class="format-chip-btn" onclick="fillKeyword('3313')">
                        <i class="fas fa-id-card"></i> NISN: <code>10 Digit Angka</code>
                    </button>
                </div>

                <div class="search-trust-footer">
                    <span class="search-trust-item">
                        <i class="fas fa-shield-halved" style="color:#10b981;"></i> Data Resmi SPMB 2026/2027
                    </span>
                    <span class="search-trust-item">
                        <i class="fas fa-bolt" style="color:#f59e0b;"></i> Pelacakan Realtime
                    </span>
                    <span class="search-trust-item">
                        <i class="fas fa-lock" style="color:#0284c7;"></i> SSL Terenkripsi
                    </span>
                </div>
            </div>
        </div>
    </div>

    <!-- RESULT SECTION -->
    <section class="result-section">
        <div class="container">
            <?php if ($searched && $result): 
                $status = $result['status'] ?? 'Menunggu Verifikasi';
                $themeClass = 'menunggu';
                $statusIcon = 'fa-clock';
                $statusTitle = 'Pendaftaran Sedang Menunggu Verifikasi';
                $statusDesc = 'Data formulir dan berkas Anda sudah masuk ke sistem kami. Tim panitia PPDB sedang memeriksa kelengkapan dokumen.';

                if ($status === 'Diverifikasi') {
                    $themeClass = 'diverifikasi';
                    $statusIcon = 'fa-check-circle';
                    $statusTitle = 'Berkas Berhasil Diverifikasi';
                    $statusDesc = 'Selamat! Seluruh berkas pendaftaran Anda telah dinyatakan lengkap dan valid. Mohon pantau jadwal tes/pengumuman hasil seleksi.';
                } elseif ($status === 'Diterima') {
                    $themeClass = 'diterima';
                    $statusIcon = 'fa-trophy';
                    $statusTitle = 'SELAMAT! ANDA DINYATAKAN DITERIMA';
                    $statusDesc = 'Selamat datang calon siswa baru SMK Bhina Karya Karanganyar! Silakan unduh dan cetak kartu bukti pendaftaran untuk daftar ulang.';
                } elseif ($status === 'Tidak Diterima') {
                    $themeClass = 'ditolak';
                    $statusIcon = 'fa-circle-xmark';
                    $statusTitle = 'Hasil Seleksi: Belum Diterima';
                    $statusDesc = 'Mohon maaf, saat ini pendaftaran Anda belum memenuhi kualifikasi kuota jurusan yang dipilih.';
                }

                $waPesan = "Halo Panitia PPDB SMK Bhina Karya Karanganyar, saya calon siswa baru:%0ANama: " . urlencode($result['nama_lengkap']) . "%0ANo. Pendaftaran: " . urlencode($result['nomor_pendaftaran']) . "%0ANISN: " . urlencode($result['nisn']) . "%0ASaya ingin konfirmasi status verifikasi pendaftaran saya.";
                $waLink = "https://api.whatsapp.com/send?phone=6281280759980&text=" . $waPesan;
            ?>
                <div class="status-result-card">
                    <div class="status-header <?= $themeClass ?>">
                        <div>
                            <span class="status-badge-big">
                                <i class="fas <?= $statusIcon ?>"></i> <?= htmlspecialchars($status) ?>
                            </span>
                            <h2 style="font-size: 22px; font-weight:800; margin-top: 10px;"><?= $statusTitle ?></h2>
                            <p style="font-size: 14px; opacity: 0.95; margin: 4px 0 0;"><?= $statusDesc ?></p>
                        </div>
                        <div style="text-align: right;">
                            <span style="font-size: 12px; opacity:0.8; display:block;">No. Registrasi:</span>
                            <span style="font-size: 18px; font-weight:800; font-family: monospace; background:rgba(0,0,0,0.2); padding:4px 10px; border-radius:6px;">
                                <?= htmlspecialchars($result['nomor_pendaftaran']) ?>
                            </span>
                        </div>
                    </div>

                    <div class="status-body">
                        <div class="applicant-info-grid">
                            <div class="info-cell">
                                <span class="label"><i class="fas fa-user"></i> Nama Lengkap</span>
                                <div class="val"><?= htmlspecialchars($result['nama_lengkap']) ?></div>
                            </div>
                            <div class="info-cell">
                                <span class="label"><i class="fas fa-id-card"></i> NISN</span>
                                <div class="val"><?= htmlspecialchars($result['nisn']) ?></div>
                            </div>
                            <div class="info-cell">
                                <span class="label"><i class="fas fa-school"></i> Asal Sekolah</span>
                                <div class="val"><?= htmlspecialchars($result['asal_sekolah'] ?: '-') ?></div>
                            </div>
                            <div class="info-cell">
                                <span class="label"><i class="fas fa-calendar-day"></i> Tanggal Mendaftar</span>
                                <div class="val"><?= date('d F Y - H:i', strtotime($result['created_at'])) ?> WIB</div>
                            </div>
                            <div class="info-cell">
                                <span class="label"><i class="fas fa-wrench"></i> Pilihan Jurusan 1 (Utama)</span>
                                <div class="val" style="color:#0284c7; font-size:16px;"><?= htmlspecialchars($result['pilihan_1']) ?></div>
                            </div>
                            <div class="info-cell">
                                <span class="label"><i class="fas fa-layer-group"></i> Pilihan Jurusan 2 (Cadangan)</span>
                                <div class="val"><?= htmlspecialchars($result['pilihan_2'] ?: '-') ?></div>
                            </div>
                        </div>

                        <div class="guide-box">
                            <strong><i class="fas fa-clipboard-list"></i> Petunjuk Langkah Selanjutnya:</strong>
                            <ol style="margin-left: 20px; margin-top: 6px;">
                                <li>Silakan klik tombol <strong>"Cetak Kartu Bukti Pendaftaran"</strong> di bawah ini dan simpan file PDF atau cetak rangkap 2.</li>
                                <li>Bawa kartu pendaftaran beserta kelengkapan berkas fisik (FC Kartu Keluarga, FC Akta Kelahiran, SKL/Ijazah, dan Pas Foto) ke Sekretariat SPMB SMK Bhina Karya Karanganyar.</li>
                                <li>Layanan sekretariat buka hari <strong>Senin - Jumat pukul 07.30 - 15.00 WIB</strong> di Jl. Kapten Mulyadi, Cangakan, Karanganyar.</li>
                            </ol>
                        </div>

                        <div class="action-cta-box">
                            <a href="cetak-bukti?no=<?= urlencode($result['nomor_pendaftaran']) ?>" target="_blank" class="btn-print">
                                <i class="fas fa-print"></i> Cetak Kartu Bukti Pendaftaran
                            </a>
                            <a href="login-siswa" class="btn-print" style="background:#0284c7; color:#fff;">
                                <i class="fas fa-user-lock"></i> Masuk ke Portal Siswa
                            </a>
                            <a href="<?= $waLink ?>" target="_blank" class="btn-wa-confirm">
                                <i class="fab fa-whatsapp"></i> Chat Panitia PPDB (WA)
                            </a>
                            <a href="ppdb" class="btn-print" style="background:#f1f5f9; color:#475569; border:1px solid #cbd5e1;">
                                <i class="fas fa-plus-circle"></i> Daftar Calon Baru
                            </a>
                        </div>
                    </div>
                </div>

            <?php elseif ($searched && $error): ?>
                <div class="notfound-card">
                    <div class="notfound-icon">
                        <i class="fas fa-search-minus"></i>
                    </div>
                    <h3 style="color:#0b2a4a; font-size:20px; margin-bottom:10px;">Data Tidak Ditemukan</h3>
                    <p style="color:#64748b; font-size:15px; margin-bottom:24px; line-height:1.5;">
                        <?= htmlspecialchars($error) ?>
                    </p>
                    <div style="display:flex; justify-content:center; gap:12px; flex-wrap:wrap;">
                        <a href="cek-status" class="btn" style="background:#0b2a4a; color:#fff; padding:12px 20px; border-radius:10px; font-weight:700;">
                            <i class="fas fa-rotate-left"></i> Coba Cari Lagi
                        </a>
                        <a href="ppdb" class="btn" style="background:#facc15; color:#0b2a4a; padding:12px 20px; border-radius:10px; font-weight:700;">
                            <i class="fas fa-user-plus"></i> Formulir Pendaftaran Baru
                        </a>
                        <a href="https://api.whatsapp.com/send?phone=6281280759980&text=Halo%20Admin%20PPDB%20SMK%20Bhina%20Karya,%20saya%20mengalami%20kendala%20saat%20cek%20status%20pendaftaran." target="_blank" class="btn" style="background:#25D366; color:#fff; padding:12px 20px; border-radius:10px; font-weight:700;">
                            <i class="fab fa-whatsapp"></i> Bantuan Panitia (0812-8075-9980)
                        </a>
                    </div>
                </div>
            <?php else: ?>
                <!-- INITIAL PROMO BOX -->
                <div style="max-width: 820px; margin: 0 auto; display:grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap:20px;">
                    <div style="background:#fff; padding:25px; border-radius:16px; border:1px solid #e2e8f0; text-align:center;">
                        <div style="width:50px; height:50px; background:#eff6ff; color:#0284c7; border-radius:50%; display:flex; align-items:center; justify-content:center; font-size:20px; margin:0 auto 15px;">
                            <i class="fas fa-bolt"></i>
                        </div>
                        <h4 style="color:#0b2a4a; margin-bottom:8px;">Pengecekan Realtime</h4>
                        <p style="font-size:13px; color:#64748b; line-height:1.5;">Status verifikasi langsung terhubung dengan database sekretariat panitia penerimaan siswa baru.</p>
                    </div>
                    <div style="background:#fff; padding:25px; border-radius:16px; border:1px solid #e2e8f0; text-align:center;">
                        <div style="width:50px; height:50px; background:#ecfdf5; color:#10b981; border-radius:50%; display:flex; align-items:center; justify-content:center; font-size:20px; margin:0 auto 15px;">
                            <i class="fas fa-print"></i>
                        </div>
                        <h4 style="color:#0b2a4a; margin-bottom:8px;">Cetak Kartu Bukti</h4>
                        <p style="font-size:13px; color:#64748b; line-height:1.5;">Unduh bukti registrasi resmi berkop sekolah untuk syarat administrasi daftar ulang.</p>
                    </div>
                    <div style="background:#fff; padding:25px; border-radius:16px; border:1px solid #e2e8f0; text-align:center;">
                        <div style="width:50px; height:50px; background:#fef3c7; color:#d97706; border-radius:50%; display:flex; align-items:center; justify-content:center; font-size:20px; margin:0 auto 15px;">
                            <i class="fab fa-whatsapp"></i>
                        </div>
                        <h4 style="color:#0b2a4a; margin-bottom:8px;">Bantuan Panitia WA</h4>
                        <p style="font-size:13px; color:#64748b; line-height:1.5;">Jika mengalami kendala data, hubungi langsung nomor WA panitia di <strong>0812-8075-9980</strong>.</p>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <!-- FOOTER -->
    <footer>
        <div class="container">
            <div class="footer-grid">
                <div class="footer-col">
                    <h4>SMK Bhina Karya Karanganyar</h4>
                    <p>Membentuk teknisi vokasi unggulan berkarakter, siap kerja, dan berdaya saing global.</p>
                </div>
                <div class="footer-col">
                    <h4>Menu PPDB</h4>
                    <ul>
                        <li><a href="ppdb">Pendaftaran Online</a></li>
                        <li><a href="cek-status">Cek Status & Hasil Seleksi</a></li>
                        <li><a href="jurusan">Informasi Program Keahlian</a></li>
                    </ul>
                </div>
                <div class="footer-col">
                    <h4>Kontak Panitia</h4>
                    <ul>
                        <li><i class="fas fa-map-marker-alt" style="color:#facc15;margin-right:8px;"></i> Jl. Kapten Mulyadi, Cangakan, Karanganyar</li>
                        <li><i class="fas fa-phone" style="color:#facc15;margin-right:8px;"></i> 0271-495714</li>
                        <li><i class="fab fa-whatsapp" style="color:#facc15;margin-right:8px;"></i> 0812-8075-9980</li>
                    </ul>
                </div>
            </div>
            <div class="footer-bottom">
                <p>&copy; 2026 SMK Bhina Karya Karanganyar. All rights reserved.</p>
            </div>
        </div>
    </footer>

    <script src="assets/js/script.js"></script>
    <script>
    function fillKeyword(val) {
        const input = document.getElementById('statusKeywordInput');
        if (!input) return;
        input.value = val;
        input.focus();
        input.dispatchEvent(new Event('input'));
    }

    document.addEventListener('DOMContentLoaded', function() {
        const input = document.getElementById('statusKeywordInput');
        const clearBtn = document.getElementById('clearKeywordBtn');
        const indicator = document.getElementById('formatIndicator');
        const prefixIcon = document.getElementById('inputPrefixIcon');

        if (!input) return;

        function detectFormat() {
            const val = input.value.trim().toUpperCase();

            if (clearBtn) {
                clearBtn.style.display = val.length > 0 ? 'inline-flex' : 'none';
            }

            if (!val) {
                indicator.className = 'format-indicator-pill';
                indicator.innerHTML = '<i class="fas fa-keyboard"></i> Masukkan No. Reg / NISN';
                if (prefixIcon) prefixIcon.innerHTML = '<i class="fas fa-id-card-clip"></i>';
                return;
            }

            // Detect if looks like No. Registrasi
            if (val.startsWith('BKKA') || val.includes('-') || /[A-Z]/.test(val)) {
                indicator.className = 'format-indicator-pill active-reg';
                indicator.innerHTML = '<i class="fas fa-ticket-simple"></i> Format: No. Registrasi (' + val.length + ' char)';
                if (prefixIcon) prefixIcon.innerHTML = '<i class="fas fa-qrcode" style="color:#ca8a04;"></i>';
            } 
            // Detect if numbers only (NISN)
            else if (/^\d+$/.test(val)) {
                const isFull = val.length === 10;
                indicator.className = 'format-indicator-pill active-nisn';
                indicator.innerHTML = '<i class="fas fa-id-badge"></i> Format: NISN (' + val.length + '/10 digit' + (isFull ? ' <i class="fas fa-check-circle" style="color:#0284c7;"></i>' : '') + ')';
                if (prefixIcon) prefixIcon.innerHTML = '<i class="fas fa-fingerprint" style="color:#0284c7;"></i>';
            } 
            else {
                indicator.className = 'format-indicator-pill';
                indicator.innerHTML = '<i class="fas fa-magnifying-glass"></i> Mencari: ' + val;
                if (prefixIcon) prefixIcon.innerHTML = '<i class="fas fa-search"></i>';
            }
        }

        input.addEventListener('input', detectFormat);
        detectFormat();

        if (clearBtn) {
            clearBtn.addEventListener('click', function() {
                input.value = '';
                input.focus();
                detectFormat();
            });
        }
    });
    </script>
</body>
</html>
