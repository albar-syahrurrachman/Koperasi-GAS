<?php
// Aktifkan error reporting untuk debug
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
// ============================================================================
// FILE: admin_upload_foto_verifikasi.php
// FUNGSI: Menerima foto KTP atau selfie yang di-upload oleh admin untuk pengguna,
//         menyimpannya ke folder verifikasi_pengguna, lalu insert/update DB.
// ============================================================================

header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: *");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Content-Type: application/json; charset=UTF-8");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once __DIR__ . '/api_bootstrap.php';

if (!function_exists('safeJsonResponse')) {
    function safeJsonResponse($success, $message, $data = null) {
        if (ob_get_level() && ($buf = ob_get_clean()) !== null) {
            $trim = trim($buf);
            if ($trim !== '') {
                $script = $_SERVER['SCRIPT_FILENAME'] ?? ($_SERVER['SCRIPT_NAME'] ?? 'unknown');
                $uri = $_SERVER['REQUEST_URI'] ?? '';
                $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
                $summary = mb_substr($trim, 0, 2000);
                @file_put_contents(__DIR__ . '/api_debug.log', date('c') . " [admin_upload_foto_verifikasi] Unexpected buffered output for {$script} {$uri} {$ip}: " . $summary . "\n", FILE_APPEND);
            }
            if (ob_get_level() === 0) ob_start();
        }
        sendJsonResponse($success, $message, $data);
    }
}

@file_put_contents(__DIR__ . '/api_debug.log', date('c') . " [admin_upload_foto_verifikasi] START from " . ($_SERVER['REMOTE_ADDR'] ?? 'unknown') . "\n", FILE_APPEND);

$koneksi = $connect;

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    safeJsonResponse(false, 'Hanya POST method yang diperbolehkan.');
}

if (!isset($_POST['id_pengguna']) || empty($_POST['id_pengguna'])) {
    @file_put_contents(__DIR__ . '/api_debug.log', date('c') . " [admin_upload_foto_verifikasi] Missing id_pengguna\n", FILE_APPEND);
    safeJsonResponse(false, 'ID pengguna tidak ditemukan atau kosong.');
}

$id_pengguna = intval($_POST['id_pengguna']);
if ($id_pengguna <= 0) {
    safeJsonResponse(false, 'ID pengguna harus berupa angka positif.');
}

$checkUser = $koneksi->prepare("SELECT 1 FROM pengguna WHERE id = ? LIMIT 1");
if (!$checkUser) {
    @file_put_contents(__DIR__ . '/api_debug.log', date('c') . " [admin_upload_foto_verifikasi] User check prepare failed: " . $koneksi->error . "\n", FILE_APPEND);
    safeJsonResponse(false, 'Gagal memeriksa pengguna: ' . $koneksi->error);
}
$checkUser->bind_param('i', $id_pengguna);
$checkUser->execute();
$checkUser->store_result();
if ($checkUser->num_rows === 0) {
    $checkUser->close();
    safeJsonResponse(false, 'ID pengguna tidak ditemukan.');
}
$checkUser->close();

$hasKtp = isset($_FILES['foto_ktp']) && $_FILES['foto_ktp']['error'] !== UPLOAD_ERR_NO_FILE;
$hasSelfie = isset($_FILES['foto_selfie']) && $_FILES['foto_selfie']['error'] !== UPLOAD_ERR_NO_FILE;
if (!$hasKtp && !$hasSelfie) {
    safeJsonResponse(false, 'Tidak ada file foto KTP atau selfie yang dikirim.');
}

function parse_size($size) {
    $unit = strtolower(substr(trim($size), -1));
    $val = (int)$size;
    if ($unit === 'g') $val *= 1024 * 1024 * 1024;
    elseif ($unit === 'm') $val *= 1024 * 1024;
    elseif ($unit === 'k') $val *= 1024;
    return $val;
}

$maxPost = max(10 * 1024 * 1024, 2 * KYC_MAX_FILE_SIZE + 1 * 1024 * 1024);
if (!empty($_SERVER['CONTENT_LENGTH']) && intval($_SERVER['CONTENT_LENGTH']) > $maxPost) {
    @file_put_contents(__DIR__ . '/api_debug.log', date('c') . " [admin_upload_foto_verifikasi] Oversized POST: " . ($_SERVER['CONTENT_LENGTH'] ?? '') . "\n", FILE_APPEND);
    safeJsonResponse(false, 'Ukuran upload terlalu besar (max ' . intval($maxPost / (1024*1024)) . 'MB)');
}

if (empty($_POST) && empty($_FILES) && !empty($_SERVER['CONTENT_LENGTH'])) {
    $postLimit = ini_get('post_max_size');
    if ($postLimit && parse_size($postLimit) < (2 * KYC_MAX_FILE_SIZE)) {
        safeJsonResponse(false, 'Ukuran upload terlalu besar atau server membatasi POST. Pastikan upload_max_filesize/post_max_size di php.ini >= ' . intval((2 * KYC_MAX_FILE_SIZE) / (1024*1024)) . 'MB.');
    }
}

$allowedMimes = isset($KYC_ALLOWED_MIMES) ? $KYC_ALLOWED_MIMES : ['image/jpeg', 'image/png'];
$allowedText = 'JPG atau PNG';
if (in_array('image/heic', $allowedMimes, true)) {
    $allowedText .= ' (atau HEIC)';
}

$ktpMime = null;
$selfieMime = null;
$ktpFullPath = null;
$selfieFullPath = null;

function validateUploadFile($file, $label, $allowedMimes) {
    global $allowedText;
    if ($file['error'] !== UPLOAD_ERR_OK) {
        if (in_array($file['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) {
            safeJsonResponse(false, "Ukuran {$label} terlalu besar menurut konfigurasi server. Pastikan upload_max_filesize/post_max_size memadai.");
        }
        safeJsonResponse(false, "{$label} gagal di-upload (kode error: " . intval($file['error']) . ").");
    }
    if ($file['size'] > KYC_MAX_FILE_SIZE) {
        safeJsonResponse(false, "Ukuran {$label} terlalu besar (max " . intval(KYC_MAX_FILE_SIZE / (1024*1024)) . "MB).\n");
    }
    $mime = @mime_content_type($file['tmp_name']) ?: '';
    if (!in_array($mime, $allowedMimes, true)) {
        safeJsonResponse(false, "{$label} harus berformat {$allowedText}.");
    }
    return $mime;
}

if ($hasKtp) {
    $ktpMime = validateUploadFile($_FILES['foto_ktp'], 'Foto KTP', $allowedMimes);
}
if ($hasSelfie) {
    $selfieMime = validateUploadFile($_FILES['foto_selfie'], 'Foto Selfie', $allowedMimes);
}

if (!defined('KYC_STORAGE_BASE')) {
    @file_put_contents(__DIR__ . '/api_debug.log', date('c') . " [admin_upload_foto_verifikasi] Missing KYC_STORAGE_BASE\n", FILE_APPEND);
    safeJsonResponse(false, 'Server tidak dikonfigurasi untuk menyimpan file verifikasi.');
}

if (!kyc_ensure_user_dir($id_pengguna, 'ktp')) {
    safeJsonResponse(false, 'Gagal membuat folder penyimpanan KTP untuk pengguna.');
}
if (!kyc_ensure_user_dir($id_pengguna, 'selfie')) {
    safeJsonResponse(false, 'Gagal membuat folder penyimpanan selfie untuk pengguna.');
}

if ($hasKtp) {
    $ktpExt = kyc_mime_to_ext($ktpMime);
    $ktpFileName = 'ktp.' . $ktpExt;
    $ktpFullPath = kyc_user_dir($id_pengguna, 'ktp') . $ktpFileName;
    if (!move_uploaded_file($_FILES['foto_ktp']['tmp_name'], $ktpFullPath)) {
        safeJsonResponse(false, 'Gagal menyimpan foto KTP.');
    }
}

if ($hasSelfie) {
    $selfieExt = kyc_mime_to_ext($selfieMime);
    $selfieFileName = 'selfie.' . $selfieExt;
    $selfieFullPath = kyc_user_dir($id_pengguna, 'selfie') . $selfieFileName;
    if (!move_uploaded_file($_FILES['foto_selfie']['tmp_name'], $selfieFullPath)) {
        if ($ktpFullPath) {
            @unlink($ktpFullPath);
        }
        safeJsonResponse(false, 'Gagal menyimpan foto selfie.');
    }
}

$existing = $koneksi->prepare("SELECT id FROM verifikasi_pengguna WHERE id_pengguna = ? LIMIT 1");
if (!$existing) {
    @unlink($ktpFullPath);
    @unlink($selfieFullPath);
    safeJsonResponse(false, 'Gagal memeriksa status verifikasi pengguna: ' . $koneksi->error);
}
$existing->bind_param('i', $id_pengguna);
$existing->execute();
$existing->store_result();
$hasRow = ($existing->num_rows > 0);
$existing->close();

if ($hasRow) {
    $updates = [];
    $types = '';
    $values = [];
    if ($ktpFullPath) {
        $updates[] = 'foto_ktp = ?';
        $types .= 's';
        $values[] = $ktpFullPath;
    }
    if ($selfieFullPath) {
        $updates[] = 'foto_selfie = ?';
        $types .= 's';
        $values[] = $selfieFullPath;
    }
    $updates[] = 'updated_at = NOW()';
    $sql = 'UPDATE verifikasi_pengguna SET ' . implode(', ', $updates) . ' WHERE id_pengguna = ?';
    $stmt = $koneksi->prepare($sql);
    if (!$stmt) {
        @unlink($ktpFullPath);
        @unlink($selfieFullPath);
        safeJsonResponse(false, 'Gagal mempersiapkan pembaruan verifikasi: ' . $koneksi->error);
    }

    $bindParams = [];
    $bindTypes = $types . 'i';
    foreach ($values as $idx => $value) {
        $bindParams[] = &$values[$idx];
    }
    $bindParams[] = &$id_pengguna;
    array_unshift($bindParams, $bindTypes);
    call_user_func_array([$stmt, 'bind_param'], $bindParams);

    if (!$stmt->execute()) {
        @unlink($ktpFullPath);
        @unlink($selfieFullPath);
        safeJsonResponse(false, 'Gagal memperbarui data verifikasi: ' . $stmt->error);
    }
    $stmt->close();
} else {
    $query = $koneksi->prepare("INSERT INTO verifikasi_pengguna (id_pengguna, foto_ktp, foto_selfie, created_at, updated_at) VALUES (?, ?, ?, NOW(), NOW())");
    if (!$query) {
        @unlink($ktpFullPath);
        @unlink($selfieFullPath);
        safeJsonResponse(false, 'Gagal mempersiapkan penyimpanan verifikasi: ' . $koneksi->error);
    }
    $foto_ktp_db = $ktpFullPath;
    $foto_selfie_db = $selfieFullPath;
    $query->bind_param('iss', $id_pengguna, $foto_ktp_db, $foto_selfie_db);
    if (!$query->execute()) {
        @unlink($ktpFullPath);
        @unlink($selfieFullPath);
        safeJsonResponse(false, 'Gagal menyimpan verifikasi: ' . $query->error);
    }
    $query->close();
}

$koneksi->close();

safeJsonResponse(true, 'Foto verifikasi berhasil disimpan.', [
    'id_pengguna' => $id_pengguna,
    'foto_ktp' => $ktpFullPath ? basename($ktpFullPath) : null,
    'foto_selfie' => $selfieFullPath ? basename($selfieFullPath) : null,
]);
