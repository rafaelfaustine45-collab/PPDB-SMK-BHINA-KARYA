<?php
require_once __DIR__ . '/admin_auth.php';

// Validasi Token Keamanan CSRF
csrf_validate();

$id = (int)($_POST['id'] ?? $_GET['id'] ?? 0);
if ($id <= 0) {
    header('Location: data-pendaftar');
    exit;
}

$stmt = $pdo->prepare('SELECT dokumen_kk, dokumen_ijazah, dokumen_akta FROM pendaftar WHERE id = ?');
$stmt->execute([$id]);
$r = $stmt->fetch();

if ($r) {
    $uploadDir = realpath(dirname(__DIR__) . '/uploads');
    foreach (['dokumen_kk', 'dokumen_ijazah', 'dokumen_akta'] as $k) {
        if (!empty($r[$k])) {
            $realPath = realpath(dirname(__DIR__) . '/' . $r[$k]);
            // Pastikan path benar-benar berada di dalam folder uploads/ (mencegah path traversal)
            if ($realPath && $uploadDir && strpos($realPath, $uploadDir) === 0 && is_file($realPath)) {
                @unlink($realPath);
            }
        }
    }
    
    $del = $pdo->prepare('DELETE FROM pendaftar WHERE id = ?');
    $del->execute([$id]);
}

header('Location: data-pendaftar');
exit;
