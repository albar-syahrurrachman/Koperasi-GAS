<?php
/**
 * ============================================================================
 * API: Update Foto Profil Pengguna
 * ============================================================================
 * 
 * File: flutter_api/update_foto_profil.php
 * Tujuan: Menerima upload foto profil dari aplikasi Flutter Mobile
 * Method: POST
 * Content-Type: multipart/form-data
 */

require_once dirname(__DIR__) . '/config/database.php';
require_once __DIR__ . '/storage_config.php';

@ini_set('upload_max_filesize', '12M');
@ini_set('post_max_size', '14M');
@ini_set('max_execution_time', '120');

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    if (ob_get_length()) @ob_end_clean();
    echo json_encode(['status' => false, 'message' => 'Method tidak diizinkan. Gunakan POST.']);
    exit();
}

// ── Validasi input ────────────────────────────────────────────────────────────
$id_pengguna = isset($_POST['id_pengguna']) ? trim($_POST['id_pengguna']) : '';

if (empty($id_pengguna)) {
    http_response_code(422);
    if (ob_get_length()) @ob_end_clean();
    echo json_encode(['status' => false, 'message' => 'ID pengguna tidak ditemukan']);
    exit();
}

if (!isset($_FILES['foto_profil']) || empty($_FILES['foto_profil']['name'])) {
    http_response_code(422);
    if (ob_get_length()) @ob_end_clean();
    echo json_encode(['status' => false, 'message' => 'File foto tidak ditemukan']);
    exit();
}

// ── Validasi file ─────────────────────────────────────────────────────────────
$file_tmp   = $_FILES['foto_profil']['tmp_name'];
$file_name  = $_FILES['foto_profil']['name'];
$file_size  = $_FILES['foto_profil']['size'];
$file_error = $_FILES['foto_profil']['error'];

if ($file_error !== UPLOAD_ERR_OK) {
    http_response_code(422);
    echo json_encode(['status' => false, 'message' => 'Gagal upload file. Error code: ' . $file_error]);
    exit();
}

if ($file_size > 10 * 1024 * 1024) {
    http_response_code(422);
    echo json_encode(['status' => false, 'message' => 'Ukuran file terlalu besar. Maksimal 10MB']);
    exit();
}

$file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
if (!in_array($file_ext, ['jpg', 'jpeg', 'png'])) {
    http_response_code(422);
    echo json_encode(['status' => false, 'message' => 'Format file tidak didukung. Hanya JPG, JPEG, PNG']);
    exit();
}

// Validasi MIME type
$finfo = @finfo_open(FILEINFO_MIME_TYPE);
if ($finfo) {
    $mime_type = @finfo_file($finfo, $file_tmp);
    @finfo_close($finfo);
    $allowed_mimes = ['image/jpeg', 'image/pjpeg', 'image/jpg', 'image/png', 'image/x-png'];
    if (!in_array($mime_type, $allowed_mimes)) {
        @file_put_contents(__DIR__ . '/api_debug.log', date('c') . " [update_foto_profil] Invalid MIME: {$mime_type}\n", FILE_APPEND);
        http_response_code(422);
        echo json_encode(['status' => false, 'message' => 'Tipe MIME file tidak valid. Hanya JPEG dan PNG']);
        exit();
    }
}

// Validasi sebagai image
$image_info = @getimagesize($file_tmp);
if ($image_info === false) {
    @file_put_contents(__DIR__ . '/api_debug.log', date('c') . " [update_foto_profil] getimagesize failed: {$file_name}\n", FILE_APPEND);
    http_response_code(422);
    if (ob_get_length()) @ob_end_clean();
    echo json_encode(['status' => false, 'message' => 'File bukan gambar yang valid']);
    exit();
}

// ── Persiapan folder ──────────────────────────────────────────────────────────
$upload_dir = PROFILE_STORAGE_PHOTO . $id_pengguna . DIRECTORY_SEPARATOR;

if (!profile_ensure_dir(PROFILE_STORAGE_BASE)) {
    http_response_code(500);
    if (ob_get_length()) @ob_end_clean();
    echo json_encode(['status' => false, 'message' => 'Folder profile storage tidak dapat dibuat (base)']);
    exit();
}

if (!profile_ensure_dir($upload_dir)) {
    http_response_code(500);
    if (ob_get_length()) @ob_end_clean();
    echo json_encode(['status' => false, 'message' => 'Folder profile storage pengguna tidak dapat dibuat']);
    exit();
}

if (!is_writable($upload_dir)) {
    http_response_code(500);
    if (ob_get_length()) @ob_end_clean();
    echo json_encode(['status' => false, 'message' => 'Folder profile storage tidak dapat ditulis']);
    exit();
}

// ── Generate nama file ────────────────────────────────────────────────────────
$finfo     = @finfo_open(FILEINFO_MIME_TYPE);
$mime_type = $finfo ? @finfo_file($finfo, $file_tmp) : mime_content_type($file_tmp);
if ($finfo) @finfo_close($finfo);

$allowed_mimes = ['image/jpeg', 'image/pjpeg', 'image/jpg', 'image/png', 'image/x-png'];
if (!in_array($mime_type, $allowed_mimes)) {
    http_response_code(422);
    if (ob_get_length()) @ob_end_clean();
    echo json_encode(['status' => false, 'message' => 'Tipe file tidak didukung. Hanya JPEG dan PNG']);
    exit();
}

$new_filename  = profile_generate_filename($id_pengguna, $mime_type);
$new_file_path = $upload_dir . $new_filename;

$tries = 0;
while (file_exists($new_file_path) && $tries < 5) {
    $new_filename  = profile_generate_filename($id_pengguna, $mime_type);
    $new_file_path = $upload_dir . $new_filename;
    $tries++;
}

// ── Simpan file ───────────────────────────────────────────────────────────────
if (!move_uploaded_file($file_tmp, $new_file_path)) {
    http_response_code(500);
    if (ob_get_length()) @ob_end_clean();
    echo json_encode(['status' => false, 'message' => 'Gagal menyimpan file ke server']);
    exit();
}
@chmod($new_file_path, 0644);

// Log sukses
@file_put_contents(__DIR__ . '/logs/update_foto_profil.log',
    date('c') . " Saved file: {$new_file_path} from original: {$file_name}\n", FILE_APPEND);

// ── Update database ───────────────────────────────────────────────────────────
$conn = getConnection();
if (!$conn) {
    @unlink($new_file_path);
    http_response_code(500);
    echo json_encode(['status' => false, 'message' => 'Koneksi database gagal']);
    exit();
}

// Ambil filename lama untuk dihapus nanti
$stmt_old = $conn->prepare("SELECT foto_profil FROM pengguna WHERE id = ? LIMIT 1");
$stmt_old->bind_param('s', $id_pengguna);
$stmt_old->execute();
$res_old      = $stmt_old->get_result();
$old_row      = $res_old ? $res_old->fetch_assoc() : null;
$old_filename = $old_row['foto_profil'] ?? null;
$stmt_old->close();

$now   = time();
$intId = intval($id_pengguna);

try {
    $hasColRes  = $conn->query("SHOW COLUMNS FROM pengguna LIKE 'foto_profil_updated_at'");
    $useUpdatedAt = ($hasColRes && $hasColRes->num_rows > 0);

    if ($useUpdatedAt) {
        $stmt = $conn->prepare("UPDATE pengguna SET foto_profil = ?, foto_profil_updated_at = ? WHERE id = ? LIMIT 1");
        if (!$stmt) throw new Exception('Prepare failed: ' . $conn->error);
        $stmt->bind_param('sii', $new_filename, $now, $intId);
    } else {
        $stmt = $conn->prepare("UPDATE pengguna SET foto_profil = ? WHERE id = ? LIMIT 1");
        if (!$stmt) throw new Exception('Prepare failed: ' . $conn->error);
        $stmt->bind_param('si', $new_filename, $intId);
    }

    if (!$stmt->execute()) {
        $err = $stmt->error;
        $stmt->close();
        throw new Exception('Execute failed: ' . $err);
    }
    $stmt->close();

} catch (Throwable $e) {
    @unlink($new_file_path);
    http_response_code(500);
    if (ob_get_length()) @ob_end_clean();
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['status' => false, 'message' => 'Gagal update database: ' . $e->getMessage()]);
    exit();
}

// Hapus file lama (best-effort)
if (!empty($old_filename)) {
    $old_path1 = PROFILE_STORAGE_PHOTO . $id_pengguna . DIRECTORY_SEPARATOR . $old_filename;
    $old_path2 = PROFILE_STORAGE_PHOTO . $old_filename;
    if (file_exists($old_path1) && is_file($old_path1) && realpath($old_path1) !== realpath($new_file_path)) {
        @unlink($old_path1);
    } elseif (file_exists($old_path2) && is_file($old_path2) && realpath($old_path2) !== realpath($new_file_path)) {
        @unlink($old_path2);
    }
}

// ── Generate signed proxy URL ─────────────────────────────────────────────────
// ✅ FIXED: Hapus '/gas/' dari path — di Hostinger tidak ada prefix /gas/
$exp     = time() + 86400;
$payload = $id_pengguna . ':' . $new_filename . ':' . $exp;
$sig     = hash_hmac('sha256', $payload, PROFILE_IMAGE_SECRET);

$proxy_url = 'https://koperasi.coglinetech.com/gas_web/login/user/foto_profil_image.php'
    . '?id=' . urlencode($id_pengguna)
    . '&exp=' . $exp
    . '&sig=' . $sig;

// ── Response ──────────────────────────────────────────────────────────────────
if (ob_get_length()) @ob_end_clean();
http_response_code(200);
header('Content-Type: application/json; charset=utf-8');
echo json_encode([
    'status'               => true,
    'success'              => true,
    'message'              => 'Foto profil berhasil diperbarui',
    'foto_profil'          => $new_filename,
    'foto_profil_updated_at' => $now,
    'foto_profil_url'      => $proxy_url,
    'foto_profil_key'      => $new_filename,
]);
exit();