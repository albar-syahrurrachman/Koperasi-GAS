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

$id_pengguna = isset($_POST['id_pengguna']) ? intval($_POST['id_pengguna']) : 0;
if ($id_pengguna <= 0) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'id_pengguna wajib diisi']);
    exit;
}

function kyc_resolve_file_path(string $storedPath, int $userId, string $type): ?string {
    if ($storedPath === '') return null;

    $candidates = [];

    if (strpos($storedPath, '/') === false && strpos($storedPath, '\\') === false) {
        $name = basename($storedPath);
        $legacy = __DIR__ . '/foto_verifikasi/' . $name;
        $candidates[] = $legacy;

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

function build_verification_image_url(int $userId, string $type): string {
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https://' : 'http://';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $scriptName = $_SERVER['SCRIPT_NAME'] ?? '/gas_web/flutter_api/get_foto_verifikasi.php';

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

try {
    $stmt = $connect->prepare("SELECT foto_ktp, foto_selfie FROM verifikasi_pengguna WHERE id_pengguna = ? ORDER BY created_at DESC LIMIT 1");
    if (!$stmt) {
        throw new RuntimeException('Prepare failed: ' . $connect->error);
    }

    $stmt->bind_param('i', $id_pengguna);
    $stmt->execute();
    $res = $stmt->get_result();
    $row = $res ? $res->fetch_assoc() : null;
    $stmt->close();

    if (!$row) {
        echo json_encode(['success' => false]);
        exit;
    }

    $ktpPath = isset($row['foto_ktp']) ? trim((string)$row['foto_ktp']) : '';
    $selfiePath = isset($row['foto_selfie']) ? trim((string)$row['foto_selfie']) : '';

    $ktpReal = kyc_resolve_file_path($ktpPath, $id_pengguna, 'ktp');
    $selfieReal = kyc_resolve_file_path($selfiePath, $id_pengguna, 'selfie');

    if (!$ktpReal && !$selfieReal) {
        echo json_encode(['success' => false]);
        exit;
    }

    $fotoKtpUrl = $ktpReal ? build_verification_image_url($id_pengguna, 'ktp') : null;
    $fotoSelfieUrl = $selfieReal ? build_verification_image_url($id_pengguna, 'selfie') : null;

    echo json_encode([
        'success' => true,
        'foto_ktp_url' => $fotoKtpUrl,
        'foto_selfie_url' => $fotoSelfieUrl,
    ]);
    exit;
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Server error: ' . $e->getMessage()]);
    exit;
}
