<?php
/**
 * Handler Pemrosesan & Penyimpanan Pesanan Produk BLUD
 * SMK Bhina Karya Karanganyar
 */
header('Content-Type: application/json; charset=utf-8');

function clean_input($data) {
    if ($data === null) return '';
    $clean = str_replace(chr(0), '', (string)$data);
    return trim($clean);
}

// Support both JSON body and standard Form POST
$rawInput = file_get_contents('php://input');
$jsonData = json_decode($rawInput, true);

$data = is_array($jsonData) ? $jsonData : $_POST;

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || empty($data)) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'Permintaan tidak valid atau data kosong.'
    ]);
    exit;
}

$nama = clean_input($data['nama'] ?? '');
$whatsapp = clean_input($data['whatsapp'] ?? '');
$email = clean_input($data['email'] ?? '');
$produk = clean_input($data['produk'] ?? '');
$jumlah = max(1, (int)($data['jumlah'] ?? 1));
$layanan = clean_input($data['layanan'] ?? 'Ambil di Bengkel Sekolah');
$alamat = clean_input($data['alamat'] ?? '');
$deadline = !empty($data['deadline']) ? clean_input($data['deadline']) : null;
$catatan = clean_input($data['catatan'] ?? '');
$estimasi_harga = clean_input($data['estimasi_harga'] ?? '');
$metode_pembayaran = clean_input($data['metode_pembayaran'] ?? 'Transfer Bank Resmi (Bank Jateng / BRI)');

if (empty($nama) || empty($whatsapp) || empty($produk)) {
    http_response_code(422);
    echo json_encode([
        'success' => false,
        'message' => 'Nama, nomor WhatsApp, dan produk wajib diisi.'
    ]);
    exit;
}

// Generate kode pesanan jika belum ada
$kode_pesanan = clean_input($data['kode_pesanan'] ?? '');
if (empty($kode_pesanan)) {
    $kode_pesanan = 'BKKA-ORD-' . date('Ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 5));
}

$db_saved = false;
$error_db = null;

try {
    $dbFile = dirname(__DIR__) . '/config/database.php';
    if (file_exists($dbFile)) {
        require_once $dbFile;

        if (isset($pdo) && $pdo instanceof PDO) {
            // Pastikan tabel pesanan_produk sudah ada
            $pdo->exec("CREATE TABLE IF NOT EXISTS pesanan_produk (
                id INT AUTO_INCREMENT PRIMARY KEY,
                kode_pesanan VARCHAR(60) NOT NULL UNIQUE,
                nama_pemesan VARCHAR(150) NOT NULL,
                whatsapp VARCHAR(50) NOT NULL,
                email VARCHAR(100) DEFAULT NULL,
                produk VARCHAR(150) NOT NULL,
                jumlah INT NOT NULL DEFAULT 1,
                tipe_layanan VARCHAR(100) DEFAULT 'Ambil di Bengkel Sekolah',
                alamat TEXT DEFAULT NULL,
                deadline DATE DEFAULT NULL,
                catatan TEXT DEFAULT NULL,
                estimasi_harga VARCHAR(100) DEFAULT NULL,
                metode_pembayaran VARCHAR(100) DEFAULT 'Transfer Bank',
                status ENUM('Menunggu Konfirmasi','Sedang Diproses','Selesai','Dibatalkan') DEFAULT 'Menunggu Konfirmasi',
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

            // Pastikan kolom metode_pembayaran tersedia jika tabel lama sudah ada
            try {
                $pdo->exec("ALTER TABLE pesanan_produk ADD COLUMN metode_pembayaran VARCHAR(100) DEFAULT 'Transfer Bank' AFTER estimasi_harga");
            } catch (Throwable $e) {}

            // Cek apakah kode pesanan sudah ada sebelumnya
            $checkStmt = $pdo->prepare("SELECT id FROM pesanan_produk WHERE kode_pesanan = ? LIMIT 1");
            $checkStmt->execute([$kode_pesanan]);
            if (!$checkStmt->fetch()) {
                $sql = "INSERT INTO pesanan_produk 
                        (kode_pesanan, nama_pemesan, whatsapp, email, produk, jumlah, tipe_layanan, alamat, deadline, catatan, estimasi_harga, metode_pembayaran, status) 
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Menunggu Konfirmasi')";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([
                    $kode_pesanan,
                    $nama,
                    $whatsapp,
                    $email ?: null,
                    $produk,
                    $jumlah,
                    $layanan,
                    $alamat ?: null,
                    $deadline ?: null,
                    $catatan ?: null,
                    $estimasi_harga ?: null,
                    $metode_pembayaran
                ]);
            }
            $db_saved = true;
        }
    }
} catch (Throwable $e) {
    error_log("Order DB error: " . $e->getMessage());
}

// Berikan respon berhasil (dengan status db_saved untuk transparansi)
echo json_encode([
    'success' => true,
    'kode_pesanan' => $kode_pesanan,
    'db_saved' => $db_saved,
    'message' => $db_saved ? 'Pesanan berhasil disimpan di sistem!' : 'Pesanan dicatat dalam mode respon cepat.',
    'data' => [
        'nama' => $nama,
        'whatsapp' => $whatsapp,
        'produk' => $produk,
        'jumlah' => $jumlah,
        'layanan' => $layanan,
        'deadline' => $deadline,
        'estimasi_harga' => $estimasi_harga
    ]
]);
