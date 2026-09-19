<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') {
    http_response_code(200);
    echo json_encode(['success' => true]);
    exit;
}

require_once __DIR__ . '/api_bootstrap.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$noHp         = trim((string)($_POST['no_hp']           ?? ''));
$namaLengkap  = trim((string)($_POST['nama_lengkap']    ?? ''));
$alamat       = trim((string)($_POST['alamat_domisili'] ?? ''));
$tanggalLahir = trim((string)($_POST['tanggal_lahir']   ?? ''));
$kataSandi    = trim((string)($_POST['kata_sandi']      ?? ''));

if ($noHp === '') {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'no_hp wajib diisi']);
    exit;
}

function ur_build_verification_image_url(int $userId, string $type): string {
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https://' : 'http://';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $scriptName = $_SERVER['SCRIPT_NAME'] ?? '/gas_web/flutter_api/update_registration.php';

    $basePath = preg_replace('#/flutter_api/[^/]+$#', '', $scriptName);
    if (!$basePath || $basePath === $scriptName) {
        $basePath = '/gas_web';
    }

    $exp = time() + 900;
    $payload = $userId . '|' . $type . '|' . $exp;
    $hmac = hash_hmac('sha256', $payload, PROFILE_IMAGE_SECRET);
    $token = base64_encode($userId . ':' . $type . ':' . $exp . ':' . $hmac);

    return $scheme . $host . $basePath . '/login/admin/verification_image.php?user_id=' . $userId . '&type=' . rawurlencode($type) . '&token=' . rawurlencode($token);
}

function ur_resolve_file_path(string $storedPath, int $userId, string $type): ?string {
    if ($storedPath === '') return null;

    $candidates = [];
    if (strpos($storedPath, '/') === false && strpos($storedPath, '\\') === false) {
        $name = basename($storedPath);
        $candidates[] = __DIR__ . '/foto_verifikasi/' . $name;
        if ($type === 'selfie') {
            $candidates[] = KYC_STORAGE_SELFIE . $name;
            $candidates[] = KYC_STORAGE_SELFIE . $userId . DIRECTORY_SEPARATOR . $name;
        } else {
            $candidates[] = KYC_STORAGE_KTP . $name;
            $candidates[] = KYC_STORAGE_KTP . $userId . DIRECTORY_SEPARATOR . $name;
        }
    } else {
        $candidates[] = $storedPath;
    }

    foreach ($candidates as $path) {
        $real = realpath($path);
        if ($real && is_file($real) && is_readable($real)) {
            if (function_exists('kyc_path_is_inside_base')) {
                if (kyc_path_is_inside_base($real) || stripos($real, 'foto_verifikasi') !== false) {
                    return $real;
                }
            } else {
                return $real;
            }
        }
    }

    return null;
}

try {
    // Cek user ada dan statusnya rejected
    $stmt = $connect->prepare("SELECT id FROM pengguna WHERE no_hp = ? AND status_akun = 'rejected' LIMIT 1");
    if (!$stmt) throw new Exception('DB error: ' . $connect->error);
    $stmt->bind_param('s', $noHp);
    $stmt->execute();
    $result = $stmt->get_result();
    $user   = $result->fetch_assoc();
    $stmt->close();

    if (!$user) {
        echo json_encode(['success' => false, 'message' => 'Akun tidak ditemukan atau status bukan ditolak']);
        exit;
    }

    $userId = (int)$user['id'];

    // Update data saja (status_akun tetap 'rejected' sampai user aktivasi manual)
    if ($kataSandi !== '') {
        $hashedPass = password_hash($kataSandi, PASSWORD_DEFAULT);
        $stmt = $connect->prepare("
            UPDATE pengguna 
            SET nama_lengkap = ?, alamat_domisili = ?, tanggal_lahir = ?,
                kata_sandi = ?, updated_at = NOW()
            WHERE id = ?
        ");
        if (!$stmt) throw new Exception('DB prepare error: ' . $connect->error);
        $stmt->bind_param('ssssi', $namaLengkap, $alamat, $tanggalLahir, $hashedPass, $userId);
    } else {
        $stmt = $connect->prepare("
            UPDATE pengguna 
            SET nama_lengkap = ?, alamat_domisili = ?, tanggal_lahir = ?,
                updated_at = NOW()
            WHERE id = ?
        ");
        if (!$stmt) throw new Exception('DB prepare error: ' . $connect->error);
        $stmt->bind_param('sssi', $namaLengkap, $alamat, $tanggalLahir, $userId);
    }

    $stmt->execute();
    $stmt->close();

    $fotoKtpUrl = null;
    $fotoSelfieUrl = null;

    $stmtFoto = $connect->prepare("SELECT foto_ktp, foto_selfie FROM verifikasi_pengguna WHERE id_pengguna = ? ORDER BY created_at DESC LIMIT 1");
    if ($stmtFoto) {
        $stmtFoto->bind_param('i', $userId);
        $stmtFoto->execute();
        $fotoRes = $stmtFoto->get_result();
        $fotoRow = $fotoRes ? $fotoRes->fetch_assoc() : null;
        $stmtFoto->close();

        if ($fotoRow) {
            $ktpPath = trim((string)($fotoRow['foto_ktp'] ?? ''));
            $selfiePath = trim((string)($fotoRow['foto_selfie'] ?? ''));

            $ktpReal = ur_resolve_file_path($ktpPath, $userId, 'ktp');
            $selfieReal = ur_resolve_file_path($selfiePath, $userId, 'selfie');

            if ($ktpReal) {
                $fotoKtpUrl = ur_build_verification_image_url($userId, 'ktp');
            }
            if ($selfieReal) {
                $fotoSelfieUrl = ur_build_verification_image_url($userId, 'selfie');
            }
        }
    }

    echo json_encode([
        'success'     => true,
        'message'     => 'Data berhasil diperbarui. Silakan lanjut aktivasi akun untuk mengajukan ulang.',
        'id_pengguna' => $userId,
        'pengguna_id' => $userId,
        'foto_ktp_url' => $fotoKtpUrl,
        'foto_selfie_url' => $fotoSelfieUrl,
    ]);

} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Server error: ' . $e->getMessage()]);
}