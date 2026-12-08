<?php
require_once __DIR__ . '/admin_auth.php';

function h($v) {
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
}

function jurusan_full($v) {
    return [
        'TP' => 'Teknik Pemesinan (TP)',
        'TKR' => 'Teknik Kendaraan Ringan (TKR)',
        'PPLG' => 'PPLG (Rekayasa Perangkat Lunak & Gim)'
    ][$v] ?? $v;
}

$status_filter = clean_str($_GET['status'] ?? 'Semua');
$jurusan_filter = clean_str($_GET['jurusan'] ?? 'Semua');

$allowed_statuses = ['Semua', 'Menunggu Verifikasi', 'Diverifikasi', 'Diterima', 'Tidak Diterima'];
if (!in_array($status_filter, $allowed_statuses, true)) {
    $status_filter = 'Semua';
}

$allowed_jurusan = ['Semua', 'TP', 'TKR', 'PPLG'];
if (!in_array($jurusan_filter, $allowed_jurusan, true)) {
    $jurusan_filter = 'Semua';
}

$sql = "SELECT id, nomor_pendaftaran, nisn, nama_lengkap, jenis_kelamin, asal_sekolah, pilihan_1, pilihan_2, status, created_at FROM pendaftar WHERE 1=1";
$params = [];

if ($status_filter !== 'Semua') {
    $sql .= " AND status = ?";
    $params[] = $status_filter;
}

if ($jurusan_filter !== 'Semua') {
    $sql .= " AND (pilihan_1 = ? OR pilihan_2 = ?)";
    $params[] = $jurusan_filter;
    $params[] = $jurusan_filter;
}

$sql .= " ORDER BY status ASC, pilihan_1 ASC, nama_lengkap ASC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

// Statistics calculation
$total_count = count($rows);
$laki_count = 0;
$perempuan_count = 0;
foreach ($rows as $r) {
    if ($r['jenis_kelamin'] === 'L') $laki_count++;
    if ($r['jenis_kelamin'] === 'P') $perempuan_count++;
}

// Indonesian month formatting
$bulanIndo = [
    1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
    'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
];
$tglCetak = date('j') . ' ' . $bulanIndo[(int)date('n')] . ' ' . date('Y');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rekapitulasi Resmi PPDB 2026/2027 - SMK Bhina Karya Karanganyar</title>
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
            background: #cbd5e1;
            padding: 30px 10px;
        }

        /* Screen Controls Toolbar */
        .no-print-toolbar {
            max-width: 210mm;
            margin: 0 auto 20px;
            background: #ffffff;
            padding: 16px 22px;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 12px;
            font-family: 'Segoe UI', system-ui, sans-serif;
        }
        .toolbar-group {
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
        }
        .toolbar-select {
            padding: 8px 12px;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            font-size: 13.5px;
            outline: none;
            background: #f8fafc;
        }
        .btn-tool {
            padding: 8px 16px;
            border-radius: 8px;
            font-size: 13.5px;
            font-weight: 600;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 7px;
            cursor: pointer;
            border: none;
            transition: all 0.2s;
        }
        .btn-tool.print {
            background: #0b2a4a;
            color: #ffffff;
        }
        .btn-tool.print:hover {
            background: #0284c7;
        }
        .btn-tool.back {
            background: #e2e8f0;
            color: #334155;
        }

        /* Paper Sheet */
        .paper-sheet {
            background: #ffffff;
            width: 210mm;
            min-height: 297mm;
            margin: 0 auto;
            padding: 18mm 20mm 15mm;
            box-shadow: 0 10px 30px rgba(0,0,0,0.15);
        }

        /* Kop Surat */
        .kop-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            padding-bottom: 12px;
        }
        .kop-logo {
            width: 82px;
            height: auto;
        }
        .kop-text {
            flex: 1;
            text-align: center;
        }
        .kop-text h4 {
            font-size: 14px;
            font-weight: bold;
            letter-spacing: 0.8px;
            text-transform: uppercase;
        }
        .kop-text h2 {
            font-size: 20px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin: 2px 0;
            color: #0b2a4a;
        }
        .kop-meta {
            font-size: 11px;
            color: #334155;
            margin-bottom: 2px;
        }
        .kop-address {
            font-size: 10.5px;
            line-height: 1.35;
            color: #475569;
        }
        .kop-divider {
            border-top: 3px double #111827;
            margin-bottom: 20px;
        }

        /* Document Title */
        .doc-title-block {
            text-align: center;
            margin-bottom: 18px;
        }
        .doc-title-block h3 {
            font-size: 15px;
            font-weight: bold;
            text-decoration: underline;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .doc-title-block span {
            font-size: 12px;
            display: block;
            margin-top: 3px;
        }

        /* Meta table info */
        .meta-summary-table {
            width: 100%;
            margin-bottom: 16px;
            font-size: 12px;
        }
        .meta-summary-table td {
            padding: 3px 0;
        }

        /* Table Data */
        .rekap-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 11px;
            margin-bottom: 24px;
        }
        .rekap-table th, .rekap-table td {
            border: 1px solid #334155;
            padding: 6px 7px;
            vertical-align: middle;
        }
        .rekap-table th {
            background: #f1f5f9;
            font-weight: bold;
            text-align: center;
            text-transform: uppercase;
        }

        /* Signature block */
        .signature-section {
            margin-top: 30px;
            display: flex;
            justify-content: space-between;
            font-size: 12px;
            page-break-inside: avoid;
        }
        .sign-col {
            width: 250px;
            text-align: center;
        }
        .sign-space {
            height: 70px;
        }

        /* PRINT STYLES */
        @media print {
            body {
                background: #ffffff;
                padding: 0;
            }
            .no-print-toolbar {
                display: none !important;
            }
            .paper-sheet {
                box-shadow: none;
                margin: 0;
                width: 100%;
                min-height: auto;
                padding: 10mm 15mm;
            }
            @page {
                size: A4 portrait;
                margin: 10mm 10mm 10mm 10mm;
            }
        }
    </style>
</head>
<body>

    <!-- SCREEN ONLY TOOLBAR -->
    <div class="no-print-toolbar">
        <form method="GET" action="" class="toolbar-group">
            <span style="font-size:13px; font-weight:700; color:#0b2a4a;"><i class="fas fa-filter"></i> Filter:</span>
            
            <select name="status" class="toolbar-select" onchange="this.form.submit()">
                <option value="Semua" <?= $status_filter==='Semua'?'selected':'' ?>>Semua Status Seleksi</option>
                <option value="Diterima" <?= $status_filter==='Diterima'?'selected':'' ?>>Hanya Diterima</option>
                <option value="Diverifikasi" <?= $status_filter==='Diverifikasi'?'selected':'' ?>>Diverifikasi</option>
                <option value="Menunggu Verifikasi" <?= $status_filter==='Menunggu Verifikasi'?'selected':'' ?>>Menunggu Verifikasi</option>
                <option value="Tidak Diterima" <?= $status_filter==='Tidak Diterima'?'selected':'' ?>>Tidak Diterima</option>
            </select>

            <select name="jurusan" class="toolbar-select" onchange="this.form.submit()">
                <option value="Semua" <?= $jurusan_filter==='Semua'?'selected':'' ?>>Semua Program Keahlian</option>
                <option value="TP" <?= $jurusan_filter==='TP'?'selected':'' ?>>Teknik Pemesinan (TP)</option>
                <option value="TKR" <?= $jurusan_filter==='TKR'?'selected':'' ?>>Teknik Kendaraan Ringan (TKR)</option>
                <option value="PPLG" <?= $jurusan_filter==='PPLG'?'selected':'' ?>>PPLG</option>
            </select>
        </form>

        <div class="toolbar-group">
            <a href="dashboard" class="btn-tool back">
                <i class="fas fa-arrow-left"></i> Kembali ke Dashboard
            </a>
            <button onclick="window.print()" class="btn-tool print">
                <i class="fas fa-print"></i> Cetak / Simpan PDF (A4)
            </button>
        </div>
    </div>

    <!-- PRINTABLE PAPER SHEET -->
    <div class="paper-sheet">
        <!-- KOP SURAT RESMI -->
        <div class="kop-header">
            <img src="https://smk.bhinakaryakaranganyar.sch.id/wp-content/uploads/2023/04/LogoDesktopDark-1.png" alt="Logo Sekolah" class="kop-logo">
            <div class="kop-text">
                <h4>YAYASAN PENDIDIKAN BHINA KARYA KARANGANYAR</h4>
                <h2>SMK BHINA KARYA KARANGANYAR</h2>
                <div class="kop-meta">NSS: 322031301004 &bull; NPSN: 20312061 &bull; Akreditasi: <strong>A (Unggul)</strong></div>
                <div class="kop-address">
                    Jl. Kapten Mulyadi, Cangakan, Kec. Karanganyar, Kab. Karanganyar, Jawa Tengah 57712<br>
                    Telepon: (0271) 495147 &bull; WhatsApp: 0812-8075-9980 &bull; Website: smk.bhinakaryakaranganyar.sch.id
                </div>
            </div>
        </div>
        <div class="kop-divider"></div>

        <!-- JUDUL SURAT -->
        <div class="doc-title-block">
            <h3>BERITA ACARA REKAPITULASI PENDAFTARAN PESERTA DIDIK BARU</h3>
            <span>TAHUN PELAJARAN 2026/2027</span>
        </div>

        <!-- RINGKASAN DATA -->
        <table class="meta-summary-table">
            <tr>
                <td style="width:160px;"><strong>Status Filter</strong></td>
                <td style="width:10px;">:</td>
                <td><?= h($status_filter) ?></td>
                <td style="width:140px;"><strong>Jumlah Calon Siswa</strong></td>
                <td style="width:10px;">:</td>
                <td><strong><?= $total_count ?></strong> Orang</td>
            </tr>
            <tr>
                <td><strong>Program Keahlian</strong></td>
                <td>:</td>
                <td><?= $jurusan_filter === 'Semua' ? 'Seluruh Jurusan (TP, TKR, PPLG)' : jurusan_full($jurusan_filter) ?></td>
                <td><strong>Komposisi Gender</strong></td>
                <td>:</td>
                <td>Laki-laki: <?= $laki_count ?> | Perempuan: <?= $perempuan_count ?></td>
            </tr>
            <tr>
                <td><strong>Tanggal Cetak Laporan</strong></td>
                <td>:</td>
                <td><?= $tglCetak ?> WIB</td>
                <td><strong>Pengesahan</strong></td>
                <td>:</td>
                <td>Panitia Resmi PPDB</td>
            </tr>
        </table>

        <!-- TABEL REKAPITULASI -->
        <table class="rekap-table">
            <thead>
                <tr>
                    <th style="width:30px;">No</th>
                    <th style="width:115px;">No. Registrasi</th>
                    <th style="width:85px;">NISN</th>
                    <th>Nama Lengkap Siswa</th>
                    <th style="width:35px;">L/P</th>
                    <th>Asal SMP / MTs</th>
                    <th style="width:75px;">Pilihan 1</th>
                    <th style="width:90px;">Status</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($rows)): ?>
                <tr>
                    <td colspan="8" style="text-align:center; padding:30px; font-style:italic; color:#64748b;">
                        Tidak ada data calon siswa yang sesuai dengan filter yang dipilih.
                    </td>
                </tr>
                <?php else: ?>
                    <?php $no = 1; foreach ($rows as $r): ?>
                    <tr>
                        <td style="text-align:center;"><?= $no++ ?></td>
                        <td style="font-family:monospace; font-weight:bold; text-align:center;"><?= h($r['nomor_pendaftaran']) ?></td>
                        <td style="text-align:center;"><?= h($r['nisn']) ?></td>
                        <td><strong><?= h($r['nama_lengkap']) ?></strong></td>
                        <td style="text-align:center; font-weight:bold;"><?= h($r['jenis_kelamin']) ?></td>
                        <td><?= h($r['asal_sekolah'] ?: '-') ?></td>
                        <td style="text-align:center; font-weight:bold; color:#0b2a4a;"><?= h($r['pilihan_1']) ?></td>
                        <td style="text-align:center;">
                            <strong><?= h($r['status']) ?></strong>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>

        <!-- KOLOM TANDA TANGAN RESMI -->
        <div class="signature-section">
            <div class="sign-col">
                <p>Mengetahui,<br>Kepala SMK Bhina Karya Karanganyar</p>
                <div class="sign-space"></div>
                <p><strong><u>Drs. H. Purnomo, M.Pd.</u></strong><br>NIP. 19680512 199403 1 008</p>
            </div>

            <div class="sign-col">
                <p>Karanganyar, <?= $tglCetak ?><br>Ketua Panitia PPDB 2026/2027</p>
                <div class="sign-space"></div>
                <p><strong><u>Suyatno, S.T., M.Eng.</u></strong><br>NUPTK. 4238751653200022</p>
            </div>
        </div>

    </div>

</body>
</html>
