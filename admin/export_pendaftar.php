<?php
require_once __DIR__ . '/admin_auth.php';

$q = clean_str($_GET['q'] ?? '');
$status = clean_str($_GET['status'] ?? '');

$sql = 'SELECT * FROM pendaftar WHERE 1=1';
$params = [];

if ($q !== '') {
    $sql .= ' AND (nomor_pendaftaran LIKE ? OR nisn LIKE ? OR nama_lengkap LIKE ? OR email LIKE ? OR asal_sekolah LIKE ?)';
    $like = '%' . escape_like($q) . '%';
    array_push($params, $like, $like, $like, $like, $like);
}

$allowed_statuses = ['Menunggu Verifikasi', 'Diverifikasi', 'Diterima', 'Tidak Diterima'];
if ($status !== '' && in_array($status, $allowed_statuses, true)) {
    $sql .= ' AND status = ?';
    $params[] = $status;
}

$sql .= ' ORDER BY created_at DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

$filename = 'Rekap_Pendaftar_PPDB_BKKA_' . date('Ymd_His') . '.csv';

header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Pragma: no-cache');
header('Expires: 0');

$output = fopen('php://output', 'w');

// UTF-8 BOM for Microsoft Excel compatibility
fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));

// Header columns
fputcsv($output, [
    'No',
    'No. Pendaftaran',
    'NISN',
    'Nama Lengkap',
    'L/P',
    'Tempat Lahir',
    'Tanggal Lahir',
    'Agama',
    'Asal Sekolah (SMP/MTs)',
    'Alamat Sekolah Asal',
    'Alamat Rumah',
    'Pilihan Jurusan 1',
    'Pilihan Jurusan 2',
    'Nama Ayah',
    'Pekerjaan Ayah',
    'Nama Ibu',
    'Pekerjaan Ibu',
    'No. HP Ortu',
    'Penghasilan Ortu',
    'No. WA Siswa',
    'Email Siswa',
    'Status Pendaftaran',
    'Waktu Mendaftar'
]);

$no = 1;
foreach ($rows as $r) {
    // Sanitize every field to protect against CSV Formula Injection
    $row = [
        $no++,
        sanitize_csv_cell($r['nomor_pendaftaran'] ?? ''),
        // Prefix with space to avoid Excel scientific notation for 10 digits
        ' ' . sanitize_csv_cell($r['nisn'] ?? ''),
        sanitize_csv_cell(strtoupper($r['nama_lengkap'] ?? '')),
        sanitize_csv_cell($r['jenis_kelamin'] ?? ''),
        sanitize_csv_cell($r['tempat_lahir'] ?? ''),
        $r['tanggal_lahir'] ? date('d/m/Y', strtotime($r['tanggal_lahir'])) : '',
        sanitize_csv_cell($r['agama'] ?? ''),
        sanitize_csv_cell($r['asal_sekolah'] ?? ''),
        sanitize_csv_cell($r['alamat_sekolah_asal'] ?? ''),
        sanitize_csv_cell($r['alamat_lengkap'] ?? ''),
        sanitize_csv_cell($r['pilihan_1'] ?? ''),
        sanitize_csv_cell($r['pilihan_2'] ?? ''),
        sanitize_csv_cell($r['nama_ayah'] ?? ''),
        sanitize_csv_cell($r['pekerjaan_ayah'] ?? ''),
        sanitize_csv_cell($r['nama_ibu'] ?? ''),
        sanitize_csv_cell($r['pekerjaan_ibu'] ?? ''),
        ' ' . sanitize_csv_cell($r['no_hp_ortu'] ?? ''),
        sanitize_csv_cell($r['penghasilan_ortu'] ?? ''),
        ' ' . sanitize_csv_cell($r['no_wa'] ?? ''),
        sanitize_csv_cell($r['email'] ?? ''),
        sanitize_csv_cell($r['status'] ?? 'Menunggu Verifikasi'),
        $r['created_at'] ? date('d/m/Y H:i', strtotime($r['created_at'])) : ''
    ];
    fputcsv($output, $row);
}

fclose($output);
exit;
