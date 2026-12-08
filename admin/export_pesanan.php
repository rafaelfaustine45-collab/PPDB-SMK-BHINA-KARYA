<?php
require_once __DIR__ . '/admin_auth.php';

$q = clean_str($_GET['q'] ?? '');
$status = clean_str($_GET['status'] ?? '');

$sql = 'SELECT * FROM pesanan_produk WHERE 1=1';
$params = [];

if ($q !== '') {
    $sql .= ' AND (kode_pesanan LIKE ? OR nama_pemesan LIKE ? OR whatsapp LIKE ? OR produk LIKE ?)';
    $like = '%' . escape_like($q) . '%';
    array_push($params, $like, $like, $like, $like);
}

$allowed_statuses = ['Menunggu Konfirmasi', 'Sedang Diproses', 'Selesai', 'Dibatalkan'];
if ($status !== '' && in_array($status, $allowed_statuses, true)) {
    $sql .= ' AND status = ?';
    $params[] = $status;
}

$sql .= ' ORDER BY created_at DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

$filename = 'Rekap_Pesanan_Produk_BKKA_' . date('Ymd_His') . '.csv';

header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Pragma: no-cache');
header('Expires: 0');

$output = fopen('php://output', 'w');

// UTF-8 BOM
fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));

// Header columns
fputcsv($output, [
    'No',
    'Kode Pesanan',
    'Tanggal Pesan',
    'Nama Pemesan / Instansi',
    'No. WhatsApp',
    'Email',
    'Nama Produk / Layanan',
    'Jumlah',
    'Tipe Layanan / Pengiriman',
    'Alamat Pengiriman',
    'Target Deadline',
    'Estimasi Harga',
    'Metode Pembayaran',
    'Status Pesanan',
    'Catatan / Spesifikasi Khusus'
]);

$no = 1;
foreach ($rows as $r) {
    fputcsv($output, [
        $no++,
        sanitize_csv_cell($r['kode_pesanan'] ?? ''),
        $r['created_at'] ? date('d/m/Y H:i', strtotime($r['created_at'])) : '',
        sanitize_csv_cell($r['nama_pemesan'] ?? ''),
        ' ' . sanitize_csv_cell($r['whatsapp'] ?? ''),
        sanitize_csv_cell($r['email'] ?? ''),
        sanitize_csv_cell($r['produk'] ?? ''),
        (int)($r['jumlah'] ?? 1),
        sanitize_csv_cell($r['tipe_layanan'] ?? ''),
        sanitize_csv_cell($r['alamat'] ?? ''),
        $r['deadline'] ? date('d/m/Y', strtotime($r['deadline'])) : '-',
        sanitize_csv_cell($r['estimasi_harga'] ?? '-'),
        sanitize_csv_cell($r['metode_pembayaran'] ?? 'Transfer Bank / Bayar di Sekolah'),
        sanitize_csv_cell($r['status'] ?? 'Menunggu Konfirmasi'),
        sanitize_csv_cell($r['catatan'] ?? '')
    ]);
}

fclose($output);
exit;
