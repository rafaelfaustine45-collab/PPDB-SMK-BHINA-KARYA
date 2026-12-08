<?php
/**
 * Security & Anti-SQL Injection Framework
 * SMK Bhina Karya Karanganyar
 * 
 * Fitur Keamanan:
 * 1. Session hardening (HttpOnly, SameSite=Lax, Secure cookie params)
 * 2. CSRF (Cross-Site Request Forgery) token generation & validation
 * 3. Safe LIKE parameter escaping untuk mencegah Wildcard Abuse pada SQL
 * 4. Input sanitization (penghapusan null-byte dan strip characters berbahaya)
 * 5. Rate limiting untuk pencegahan Brute-Force pada form login
 * 6. CSV Formula Injection protection pada ekspor data
 * 7. Secure File Upload validation (MIME-type check via finfo)
 */

if (!defined('APP_SECURITY_LOADED')) {
    define('APP_SECURITY_LOADED', true);
}

/**
 * Dapatkan base URL aplikasi secara dinamis (mendukung root domain maupun subdirektori XAMPP)
 */
function app_base_url(): string {
    $scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
    $base = preg_replace('#/(?:admin|backend)/.*$|/index\.php$#i', '', $scriptName);
    return rtrim($base, '/');
}

/**
 * Inisialisasi session dengan konfigurasi cookie yang aman
 */
function init_secure_session(): void {
    if (session_status() === PHP_SESSION_NONE) {
        $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || 
                   (!empty($_SERVER['SERVER_PORT']) && $_SERVER['SERVER_PORT'] == 443);
        
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'domain'   => '',
            'secure'   => $isHttps,
            'httponly' => true,
            'samesite' => 'Lax'
        ]);
        
        session_start();
    }
}

/**
 * Dapatkan atau buat token CSRF untuk session saat ini
 */
function csrf_token(): string {
    init_secure_session();
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Render elemen HTML input hidden berisi token CSRF
 */
function csrf_field(): string {
    $token = htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8');
    return '<input type="hidden" name="csrf_token" value="' . $token . '">';
}

/**
 * Validasi token CSRF dari request POST atau GET
 * Melempar Exception jika token tidak cocok / hilang
 */
function csrf_validate(?string $providedToken = null): bool {
    init_secure_session();
    $sessionToken = $_SESSION['csrf_token'] ?? '';
    
    if ($providedToken === null) {
        $providedToken = $_POST['csrf_token'] ?? $_GET['csrf_token'] ?? '';
    }
    
    if (empty($sessionToken) || empty($providedToken) || !hash_equals($sessionToken, $providedToken)) {
        http_response_code(403);
        die("<h3>403 Akses Ditolak (Sesi Keamanan Kedaluwarsa)</h3><p>Permintaan Anda gagal divalidasi karena token keamanan (CSRF) tidak cocok atau sesi telah berakhir. Silakan kembali dan muat ulang halaman.</p>");
    }
    
    return true;
}

/**
 * Escape karakter wildcard SQL LIKE (% dan _) untuk mencegah manipulasi query pencarian
 */
function escape_like(string $str): string {
    return strtr($str, [
        '\\' => '\\\\',
        '%'  => '\%',
        '_'  => '\_'
    ]);
}

/**
 * Sanitasi string input dasar: buang null byte (\0) dan spasi berlebih
 */
function clean_str($v): string {
    if ($v === null) return '';
    $s = (string)$v;
    $s = str_replace(chr(0), '', $s); // Remove null bytes
    return trim($s);
}

/**
 * Sanitasi nilai sel untuk ekspor CSV agar kebal terhadap CSV / Formula Injection
 * (Mencegah eksekusi rumus Excel seperti =CMD|'...', +1+1, dsb)
 */
function sanitize_csv_cell($val): string {
    if ($val === null) return '';
    $str = (string)$val;
    $firstChar = substr($str, 0, 1);
    
    // Jika diawali karakter formula Excel (=, +, -, @, tab, newline)
    if (in_array($firstChar, ['=', '+', '-', '@', "\t", "\r", "\n"], true)) {
        return "'" . $str; // Prefix dengan petik tunggal agar Excel membacanya sebagai literal teks
    }
    
    return $str;
}

/**
 * Rate Limiter sederhana berbasis Session / IP untuk menangkis Brute-Force Login
 * @param string $action Nama aksi (misal: 'login_admin', 'login_siswa')
 * @param int $maxAttempts Maksimal percobaan gagal (default: 5 kali)
 * @param int $lockoutSeconds Durasi blokir dalam detik (default: 300 detik / 5 menit)
 * @return array ['allowed' => bool, 'remaining' => int, 'wait_seconds' => int]
 */
function check_rate_limit(string $action, int $maxAttempts = 5, int $lockoutSeconds = 300): array {
    init_secure_session();
    $key = 'rate_limit_' . $action;
    $now = time();
    
    $data = $_SESSION[$key] ?? [
        'attempts' => 0,
        'locked_until' => 0
    ];
    
    // Jika masih dalam status terkunci
    if ($data['locked_until'] > $now) {
        $wait = $data['locked_until'] - $now;
        return [
            'allowed' => false,
            'remaining' => 0,
            'wait_seconds' => $wait
        ];
    }
    
    // Jika waktu blokir sudah lewat, reset
    if ($data['locked_until'] > 0 && $data['locked_until'] <= $now) {
        $data = ['attempts' => 0, 'locked_until' => 0];
        $_SESSION[$key] = $data;
    }
    
    $remaining = max(0, $maxAttempts - $data['attempts']);
    return [
        'allowed' => true,
        'remaining' => $remaining,
        'wait_seconds' => 0
    ];
}

/**
 * Catat kegagalan percobaan login pada rate limiter
 */
function record_rate_limit_failure(string $action, int $maxAttempts = 5, int $lockoutSeconds = 300): void {
    init_secure_session();
    $key = 'rate_limit_' . $action;
    $now = time();
    
    $data = $_SESSION[$key] ?? [
        'attempts' => 0,
        'locked_until' => 0
    ];
    
    $data['attempts']++;
    if ($data['attempts'] >= $maxAttempts) {
        $data['locked_until'] = $now + $lockoutSeconds;
    }
    
    $_SESSION[$key] = $data;
}

/**
 * Bersihkan status rate limiter setelah login berhasil
 */
function clear_rate_limit(string $action): void {
    init_secure_session();
    $key = 'rate_limit_' . $action;
    unset($_SESSION[$key]);
}

/**
 * Validasi file upload secara ketat (ukuran, ekstensi, dan MIME-Type asli via finfo)
 */
function validate_uploaded_document(array $file, int $maxBytes = 2097152): array {
    if (!isset($file['error']) || is_array($file['error'])) {
        throw new Exception("Parameter berkas tidak valid.");
    }

    if ($file['error'] === UPLOAD_ERR_NO_FILE) {
        return ['valid' => false, 'reason' => 'NO_FILE'];
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new Exception("Terjadi galat saat mengunggah berkas (Kode: " . $file['error'] . ").");
    }

    if ($file['size'] > $maxBytes) {
        throw new Exception("Ukuran berkas melebihi batas maksimal " . round($maxBytes / (1024 * 1024)) . " MB.");
    }

    $allowedExtensions = ['jpg', 'jpeg', 'png', 'pdf'];
    $allowedMimeTypes = [
        'image/jpeg'      => 'jpg',
        'image/pjpeg'     => 'jpg',
        'image/png'       => 'png',
        'image/x-png'     => 'png',
        'application/pdf' => 'pdf'
    ];

    $filename = $file['name'];
    $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));

    if (!in_array($ext, $allowedExtensions, true)) {
        throw new Exception("Format ekstensi berkas harus JPG, JPEG, PNG, atau PDF.");
    }

    // Periksa MIME Type asli file secara biner menggunakan finfo
    if (function_exists('finfo_open')) {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);

        if (!array_key_exists($mime, $allowedMimeTypes)) {
            throw new Exception("Tipe konten berkas tidak sah ($mime). Hanya diperbolehkan dokumen PDF atau gambar asli.");
        }
    }

    return ['valid' => true, 'ext' => $ext];
}
