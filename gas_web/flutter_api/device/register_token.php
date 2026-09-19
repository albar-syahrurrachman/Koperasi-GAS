<?php
/**
 * Endpoint: Register FCM Token
 * Method: POST
 * Purpose: Simpan/update FCM token device milik user yang login
 */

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

require_once __DIR__ . '/../connection.php';
require_once __DIR__ . '/../fcm_helper.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

// Validasi auth token
$authUserId = fcm_authenticate_user_id($connect);
if (!$authUserId || $authUserId <= 0) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

// Baca input
$raw   = file_get_contents('php://input');
$input = json_decode((string)$raw, true);
if (!is_array($input)) {
    $input = $_POST;
}

$fcmToken   = trim((string)($input['fcm_token']   ?? ''));
$deviceType = trim((string)($input['device_type'] ?? 'android'));
$deviceId   = trim((string)($input['device_id']   ?? ''));

if ($fcmToken === '') {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'fcm_token wajib diisi']);
    exit;
}

// Kalau device_id kosong, generate dari hash token
if ($deviceId === '') {
    $deviceId = substr(md5($fcmToken), 0, 32);
}

// Validasi device_type
if (!in_array($deviceType, ['android', 'ios', 'web'], true)) {
    $deviceType = 'android';
}

try {
    // Nonaktifkan token lama dari device yang sama tapi user berbeda
    $stmt = $connect->prepare("
        UPDATE user_fcm_tokens 
        SET is_active = 0, updated_at = NOW()
        WHERE device_id = ? AND id_pengguna != ?
    ");
    if ($stmt) {
        $stmt->bind_param('si', $deviceId, $authUserId);
        $stmt->execute();
        $stmt->close();
    }

    // Nonaktifkan semua token lama milik user ini di device lain
    // supaya setiap user hanya punya 1 token aktif
    $stmt = $connect->prepare("
        UPDATE user_fcm_tokens 
        SET is_active = 0, updated_at = NOW()
        WHERE id_pengguna = ? AND device_id != ?
    ");
    if ($stmt) {
        $stmt->bind_param('is', $authUserId, $deviceId);
        $stmt->execute();
        $stmt->close();
    }

    // Cek apakah token sudah ada untuk user + device ini
    $stmt = $connect->prepare("
        SELECT id FROM user_fcm_tokens 
        WHERE id_pengguna = ? AND device_id = ?
        LIMIT 1
    ");

    $existing = null;
    if ($stmt) {
        $stmt->bind_param('is', $authUserId, $deviceId);
        $stmt->execute();
        $result = $stmt->get_result();
        $existing = $result ? $result->fetch_assoc() : null;
        $stmt->close();
    }

    if ($existing) {
        // Update token yang sudah ada
        $stmt = $connect->prepare("
            UPDATE user_fcm_tokens 
            SET fcm_token   = ?,
                device_type = ?,
                is_active   = 1,
                updated_at  = NOW()
            WHERE id = ?
        ");
        if (!$stmt) {
            throw new Exception('Database prepare error: ' . $connect->error);
        }
        $stmt->bind_param('ssi', $fcmToken, $deviceType, $existing['id']);
        $stmt->execute();
        $stmt->close();
    } else {
        // Insert token baru
        $stmt = $connect->prepare("
            INSERT INTO user_fcm_tokens 
                (id_pengguna, fcm_token, device_type, device_id, is_active, created_at, updated_at)
            VALUES 
                (?, ?, ?, ?, 1, NOW(), NOW())
        ");
        if (!$stmt) {
            throw new Exception('Database prepare error: ' . $connect->error);
        }
        $stmt->bind_param('isss', $authUserId, $fcmToken, $deviceType, $deviceId);
        $stmt->execute();
        $stmt->close();
    }

    echo json_encode([
        'success' => true,
        'message' => 'Token berhasil didaftarkan',
        'user_id' => $authUserId,
    ]);

} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Server error: ' . $e->getMessage(),
    ]);
}