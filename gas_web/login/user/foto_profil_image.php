<?php
/**
 * Proxy endpoint untuk menampilkan foto profil user
 * Path: gas_web/login/user/foto_profil_image.php
 */

ini_set('log_errors', 1);

// ── Load storage config ───────────────────────────────────────────────────────
require_once dirname(__DIR__, 2) . '/flutter_api/storage_config.php';

// ── Ambil parameter ───────────────────────────────────────────────────────────
$id  = isset($_GET['id'])  ? trim($_GET['id'])  : '';
$exp = isset($_GET['exp']) ? intval($_GET['exp']) : 0;
$sig = isset($_GET['sig']) ? trim($_GET['sig']) : '';

// ── Validasi parameter ────────────────────────────────────────────────────────
if (empty($id) || empty($sig) || $exp === 0) {
    http_response_code(400);
    exit('Parameter tidak lengkap');
}

// ── Koneksi database ──────────────────────────────────────────────────────────
// Pakai connection.php langsung (bukan api_bootstrap yang bisa redirect output)
require_once dirname(__DIR__, 2) . '/flutter_api/connection.php';
$conn = getConnection();
if (!$conn) {
    http_response_code(500);
    exit('Koneksi database gagal');
}

$id_safe = mysqli_real_escape_string($conn, $id);
$res     = mysqli_query($conn, "SELECT foto_profil FROM pengguna WHERE id = '$id_safe' LIMIT 1");
if (!$res || mysqli_num_rows($res) === 0) {
    http_response_code(404);
    exit('User tidak ditemukan');
}

$row      = mysqli_fetch_assoc($res);
$filename = $row['foto_profil'] ?? '';

if (empty($filename)) {
    http_response_code(404);
    exit('Foto profil tidak ada');
}

// ── Verifikasi signature ──────────────────────────────────────────────────────
$payload      = $id . ':' . $filename . ':' . $exp;
$expected_sig = hash_hmac('sha256', $payload, PROFILE_IMAGE_SECRET);

if (!hash_equals($expected_sig, $sig)) {
    error_log("[foto_profil_image] Signature mismatch id=$id filename=$filename exp=$exp expected=$expected_sig got=$sig");
    http_response_code(403);
    exit('Akses ditolak');
}

// ── Cek token masih berlaku ───────────────────────────────────────────────────
if (time() > $exp) {
    http_response_code(410);
    exit('Token sudah kadaluarsa');
}

// ── Cari file ─────────────────────────────────────────────────────────────────
$path_per_user = PROFILE_STORAGE_PHOTO . $id . DIRECTORY_SEPARATOR . $filename;
$path_flat     = PROFILE_STORAGE_PHOTO . $filename;

error_log("[foto_profil_image] Looking for: $path_per_user");

if (file_exists($path_per_user) && is_file($path_per_user)) {
    $filepath = $path_per_user;
} elseif (file_exists($path_flat) && is_file($path_flat)) {
    $filepath = $path_flat;
} else {
    error_log("[foto_profil_image] File not found: $path_per_user");
    http_response_code(404);
    exit('File tidak ditemukan di server');
}

// ── Keamanan path ─────────────────────────────────────────────────────────────
if (!profile_path_is_inside_base($filepath)) {
    http_response_code(403);
    exit('Akses file tidak diizinkan');
}

// ── Kirim file ────────────────────────────────────────────────────────────────
$ext  = strtolower(pathinfo($filepath, PATHINFO_EXTENSION));
$mime = ($ext === 'png') ? 'image/png' : 'image/jpeg';

header('Content-Type: ' . $mime);
header('Content-Length: ' . filesize($filepath));
header('Cache-Control: private, max-age=86400');
header('Last-Modified: ' . gmdate('D, d M Y H:i:s', filemtime($filepath)) . ' GMT');

readfile($filepath);
exit;