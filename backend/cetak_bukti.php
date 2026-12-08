<?php
require_once dirname(__DIR__) . '/config/database.php';

$no = clean_str($_GET['no'] ?? '');
$id = (int)($_GET['id'] ?? 0);
$data = null;

if ($no !== '') {
    $stmt = $pdo->prepare("SELECT * FROM pendaftar WHERE nomor_pendaftaran = ? LIMIT 1");
    $stmt->execute([$no]);
    $data = $stmt->fetch();
} elseif ($id > 0) {
    $stmt = $pdo->prepare("SELECT * FROM pendaftar WHERE id = ? LIMIT 1");
    $stmt->execute([$id]);
    $data = $stmt->fetch();
}

if (!$data) {
    die("
    <!DOCTYPE html>
    <html lang='id'>
    <head><meta charset='UTF-8'><title>Data Pendaftaran Tidak Ditemukan</title><link rel='stylesheet' href='assets/css/style.css'></head>
    <body style='padding:50px; text-align:center; font-family:sans-serif;'>
        <h2>Data Pendaftaran Tidak Ditemukan</h2>
        <p>Nomor registrasi yang Anda tuju tidak valid atau belum terdaftar di sistem.</p>
        <br>
        <a href='cek-status' class='btn' style='background:#0b2a4a; color:#fff; padding:10px 20px; text-decoration:none; border-radius:8px;'>Kembali ke Cek Status</a>
    </body>
    </html>
    ");
}

$autoPrint = isset($_GET['print']) && $_GET['print'] == '1';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bukti Pendaftaran - <?= htmlspecialchars($data['nomor_pendaftaran']) ?> - <?= htmlspecialchars($data['nama_lengkap']) ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }
        body {
            font-family: 'Times New Roman', Times, serif;
            color: #111827;
            background: #e2e8f0;
            padding: 30px 15px;
        }
        .page-sheet {
            background: #ffffff;
            width: 210mm;
            min-height: 297mm;
            margin: 0 auto;
            padding: 20mm 20mm 15mm;
            box-shadow: 0 10px 30px rgba(0,0,0,0.15);
            position: relative;
        }

        /* Top Action Bar */
        .no-print-bar {
            width: 210mm;
            margin: 0 auto 15px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: #0b2a4a;
            color: white;
            padding: 12px 20px;
            border-radius: 10px;
            font-family: system-ui, sans-serif;
            font-size: 14px;
        }
        .no-print-bar a, .no-print-bar button {
            background: #facc15;
            color: #0b2a4a;
            border: none;
            padding: 8px 18px;
            border-radius: 6px;
            font-weight: 700;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-size: 13px;
        }
        .no-print-bar button:hover, .no-print-bar a:hover {
            background: #eab308;
        }

        /* Kop Surat */
        .kop-surat {
            display: flex;
            align-items: center;
            gap: 18px;
            border-bottom: 3px double #000;
            padding-bottom: 12px;
            margin-bottom: 16px;
        }
        .kop-logo {
            width: 85px;
            height: 85px;
            object-fit: contain;
        }
        .kop-text {
            flex: 1;
            text-align: center;
        }
        .kop-text h4 {
            font-size: 14px;
            font-weight: bold;
            letter-spacing: 1px;
            margin-bottom: 2px;
        }
        .kop-text h2 {
            font-size: 21px;
            font-weight: 900;
            letter-spacing: 0.5px;
            color: #051426;
            margin-bottom: 2px;
        }
        .kop-text .akreditasi {
            font-size: 12px;
            font-weight: bold;
            margin-bottom: 2px;
        }
        .kop-text p {
            font-size: 11px;
            line-height: 1.3;
        }

        /* Title */
        .doc-title-box {
            text-align: center;
            margin-bottom: 20px;
        }
        .doc-title {
            font-size: 16px;
            font-weight: bold;
            text-transform: uppercase;
            text-decoration: underline;
            letter-spacing: 0.5px;
        }
        .doc-sub {
            font-size: 13px;
            font-weight: bold;
            margin-top: 2px;
        }

        /* Registration Number Ribbon */
        .reg-number-ribbon {
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: #f8fafc;
            border: 1.5px solid #0b2a4a;
            padding: 8px 16px;
            border-radius: 6px;
            margin-bottom: 18px;
            font-family: system-ui, sans-serif;
        }
        .reg-code {
            font-size: 18px;
            font-weight: 900;
            color: #0b2a4a;
            letter-spacing: 1px;
        }
        .reg-date {
            font-size: 12px;
            color: #475569;
            font-weight: 600;
        }

        /* Data Table */
        .data-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 13px;
            margin-bottom: 16px;
        }
        .data-table td {
            padding: 5px 8px;
            vertical-align: top;
        }
        .data-table td.label-col {
            width: 28%;
            font-weight: bold;
        }
        .data-table td.colon-col {
            width: 2%;
            text-align: center;
        }
        .data-table td.val-col {
            width: 70%;
        }

        /* Section divider */
        .section-label {
            background: #0b2a4a;
            color: #ffffff;
            font-family: system-ui, sans-serif;
            font-size: 11px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            padding: 4px 10px;
            margin: 14px 0 8px;
            border-radius: 3px;
        }

        /* Checklist Box */
        .checklist-box {
            border: 1px solid #94a3b8;
            padding: 10px 14px;
            border-radius: 6px;
            background: #fafafa;
            font-size: 12px;
            margin-bottom: 16px;
        }
        .checklist-box h5 {
            font-size: 12px;
            margin-bottom: 6px;
            font-weight: bold;
        }
        .checklist-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 4px 15px;
        }
        .chk-item {
            display: flex;
            align-items: center;
            gap: 6px;
        }
        .chk-box {
            width: 13px;
            height: 13px;
            border: 1.5px solid #000;
            display: inline-block;
        }

        /* Signatures */
        .sig-section {
            display: flex;
            justify-content: space-between;
            margin-top: 25px;
            font-size: 12px;
            page-break-inside: avoid;
        }
        .sig-box {
            width: 42%;
            text-align: center;
        }
        .sig-space {
            height: 65px;
        }
        .sig-name {
            font-weight: bold;
            text-decoration: underline;
        }

        /* Print Media Styles */
        @media print {
            body {
                background: white;
                padding: 0;
            }
            .no-print-bar {
                display: none !important;
            }
            .page-sheet {
                width: 100%;
                min-height: auto;
                box-shadow: none;
                padding: 0;
                margin: 0;
            }
            @page {
                size: A4 portrait;
                margin: 15mm 15mm 15mm 15mm;
            }
        }
    </style>
</head>
<body>

    <!-- TOP ACTION BAR -->
    <div class="no-print-bar">
        <div>
            <i class="fas fa-file-invoice"></i> <strong>Tanda Bukti Pendaftaran Siswa Baru</strong>
        </div>
        <div style="display:flex; gap:10px;">
            <a href="cek-status?keyword=<?= urlencode($data['nomor_pendaftaran']) ?>"><i class="fas fa-arrow-left"></i> Kembali</a>
            <button onclick="window.print();"><i class="fas fa-print"></i> Cetak / Simpan PDF</button>
        </div>
    </div>

    <!-- PRINT SHEET -->
    <div class="page-sheet">
        <!-- KOP SURAT -->
        <div class="kop-surat">
            <img src="https://smk.bhinakaryakaranganyar.sch.id/wp-content/uploads/2023/04/LogoDesktopDark-1.png" alt="Logo BKKA" class="kop-logo" onerror="this.style.display='none'">
            <div class="kop-text">
                <h4>YAYASAN PENDIDIKAN BHINA KARYA KARANGANYAR</h4>
                <h2>SMK BHINA KARYA KARANGANYAR</h2>
                <div class="akreditasi">TERAKREDITASI "A" &bull; NSS: 324031301015 &bull; NPSN: 20312089</div>
                <p>
                    Jl. Kapten Mulyadi, Cangakan, Kec. Karanganyar, Kab. Karanganyar, Jawa Tengah 57712<br>
                    Website: smk.bhinakaryakaranganyar.sch.id &bull; Email: bhinakaryasmk@gmail.com &bull; Telp: (0271) 495714
                </p>
            </div>
        </div>

        <!-- DOCUMENT TITLE -->
        <div class="doc-title-box">
            <div class="doc-title">TANDA BUKTI PENDAFTARAN SPMB</div>
            <div class="doc-sub">TAHUN AJARAN 2026 / 2027</div>
        </div>

        <!-- REGISTRATION NUMBER -->
        <div class="reg-number-ribbon">
            <div>
                <span style="font-size:11px; text-transform:uppercase; color:#64748b; font-weight:700;">Nomor Registrasi:</span><br>
                <span class="reg-code"><?= htmlspecialchars($data['nomor_pendaftaran']) ?></span>
            </div>
            <div style="text-align:right;">
                <span class="reg-date">Tanggal Daftar: <?= date('d F Y - H:i', strtotime($data['created_at'])) ?> WIB</span><br>
                <span style="font-size:12px; font-weight:800; color:#0284c7;">Status: <?= htmlspecialchars($data['status']) ?></span>
            </div>
        </div>

        <!-- BIODATA CALON SISWA -->
        <div class="section-label">A. BIODATA CALON SISWA</div>
        <table class="data-table">
            <tr>
                <td class="label-col">NISN</td>
                <td class="colon-col">:</td>
                <td class="val-col"><strong><?= htmlspecialchars($data['nisn']) ?></strong></td>
            </tr>
            <tr>
                <td class="label-col">Nama Lengkap</td>
                <td class="colon-col">:</td>
                <td class="val-col"><strong><?= htmlspecialchars(strtoupper($data['nama_lengkap'])) ?></strong></td>
            </tr>
            <tr>
                <td class="label-col">Jenis Kelamin</td>
                <td class="colon-col">:</td>
                <td class="val-col"><?= $data['jenis_kelamin'] === 'L' ? 'Laki-laki' : ($data['jenis_kelamin'] === 'P' ? 'Perempuan' : htmlspecialchars($data['jenis_kelamin'])) ?></td>
            </tr>
            <tr>
                <td class="label-col">Tempat, Tanggal Lahir</td>
                <td class="colon-col">:</td>
                <td class="val-col"><?= htmlspecialchars($data['tempat_lahir'] ?: '-') ?>, <?= $data['tanggal_lahir'] ? date('d F Y', strtotime($data['tanggal_lahir'])) : '-' ?></td>
            </tr>
            <tr>
                <td class="label-col">Agama</td>
                <td class="colon-col">:</td>
                <td class="val-col"><?= htmlspecialchars($data['agama'] ?: '-') ?></td>
            </tr>
            <tr>
                <td class="label-col">Asal Sekolah (SMP/MTs)</td>
                <td class="colon-col">:</td>
                <td class="val-col"><strong><?= htmlspecialchars($data['asal_sekolah'] ?: '-') ?></strong></td>
            </tr>
            <tr>
                <td class="label-col">Alamat Asal Sekolah</td>
                <td class="colon-col">:</td>
                <td class="val-col"><?= htmlspecialchars($data['alamat_sekolah_asal'] ?: '-') ?></td>
            </tr>
            <tr>
                <td class="label-col">Alamat Tempat Tinggal</td>
                <td class="colon-col">:</td>
                <td class="val-col"><?= htmlspecialchars($data['alamat_lengkap'] ?: '-') ?></td>
            </tr>
            <tr>
                <td class="label-col">No. WhatsApp / HP Siswa</td>
                <td class="colon-col">:</td>
                <td class="val-col"><?= htmlspecialchars($data['no_wa'] ?: '-') ?></td>
            </tr>
        </table>

        <!-- PILIHAN PROGRAM KEAHLIAN -->
        <div class="section-label">B. PILIHAN PROGRAM KEAHLIAN</div>
        <table class="data-table">
            <tr>
                <td class="label-col">Pilihan 1 (Utama)</td>
                <td class="colon-col">:</td>
                <td class="val-col"><strong style="font-size:14px;"><?= htmlspecialchars($data['pilihan_1']) ?></strong></td>
            </tr>
            <tr>
                <td class="label-col">Pilihan 2 (Cadangan)</td>
                <td class="colon-col">:</td>
                <td class="val-col"><?= htmlspecialchars($data['pilihan_2'] ?: '-') ?></td>
            </tr>
        </table>

        <!-- DATA ORANG TUA / WALI -->
        <div class="section-label">C. DATA ORANG TUA / WALI</div>
        <table class="data-table">
            <tr>
                <td class="label-col">Nama Ayah / Pekerjaan</td>
                <td class="colon-col">:</td>
                <td class="val-col"><?= htmlspecialchars($data['nama_ayah'] ?: '-') ?> &bull; <?= htmlspecialchars($data['pekerjaan_ayah'] ?: '-') ?></td>
            </tr>
            <tr>
                <td class="label-col">Nama Ibu / Pekerjaan</td>
                <td class="colon-col">:</td>
                <td class="val-col"><?= htmlspecialchars($data['nama_ibu'] ?: '-') ?> &bull; <?= htmlspecialchars($data['pekerjaan_ibu'] ?: '-') ?></td>
            </tr>
            <tr>
                <td class="label-col">No. HP / WhatsApp Ortu</td>
                <td class="colon-col">:</td>
                <td class="val-col"><?= htmlspecialchars($data['no_hp_ortu'] ?: '-') ?></td>
            </tr>
        </table>

        <!-- CHECKLIST BERKAS FISIK -->
        <div class="checklist-box">
            <h5><i class="fas fa-check-double"></i> KELENGKAPAN BERKAS VERIFIKASI OFFLINE DI SEKOLAH:</h5>
            <div class="checklist-grid">
                <div class="chk-item"><span class="chk-box"></span> Cetak Tanda Bukti Pendaftaran (2 lembar)</div>
                <div class="chk-item"><span class="chk-box"></span> Fotokopi Akta Kelahiran (2 lembar)</div>
                <div class="chk-item"><span class="chk-box"></span> Fotokopi Kartu Keluarga (2 lembar)</div>
                <div class="chk-item"><span class="chk-box"></span> Pas Foto Berwarna 3x4 (3 lembar)</div>
                <div class="chk-item"><span class="chk-box"></span> Fotokopi SKL / Ijazah Legalisir (2 lembar)</div>
                <div class="chk-item"><span class="chk-box"></span> KIP / PKH / Piagam Kejuaraan (Bila ada)</div>
            </div>
            <div style="font-size:10.5px; color:#475569; margin-top:6px; font-style:italic;">
                * Seluruh berkas dimasukkan ke dalam map (Teknik Pemesinan: Map Merah, Teknik Kendaraan Ringan: Map Biru, PPLG: Map Kuning).
            </div>
        </div>

        <!-- TANDA TANGAN -->
        <div class="sig-section">
            <div class="sig-box">
                <div>Mengetahui,</div>
                <div>Orang Tua / Calon Siswa</div>
                <div class="sig-space"></div>
                <div class="sig-name">( <?= htmlspecialchars($data['nama_lengkap']) ?> )</div>
            </div>
            <div class="sig-box">
                <div>Karanganyar, <?= date('d F Y') ?></div>
                <div>Panitia SPMB BKKA</div>
                <div class="sig-space"></div>
                <div class="sig-name">( Petugas Verifikator )</div>
            </div>
        </div>
    </div>

    <?php if ($autoPrint): ?>
    <script>
        window.addEventListener('DOMContentLoaded', () => {
            setTimeout(() => { window.print(); }, 600);
        });
    </script>
    <?php endif; ?>
</body>
</html>
