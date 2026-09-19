<?php
/**
 * Endpoint: Remove FCM Token
 * Method: POST
 * Purpose: Nonaktifkan FCM token saat user logout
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

$authUserId = fcm_authenticate_user_id($connect);
if (!$authUserId || $authUserId <= 0) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$raw      = file_get_contents('php://input');
$input    = json_decode((string)$raw, true);
$fcmToken = trim((string)($input['fcm_token'] ?? ''));

try {
    if ($fcmToken !== '') {
        // Nonaktifkan token spesifik
        $stmt = $connect->prepare("
            UPDATE user_fcm_tokens 
            SET is_active = 0, updated_at = NOW()
            WHERE fcm_token = ? AND id_pengguna = ?
        ");
        if (!$stmt) throw new Exception('Database error');
        $stmt->bind_param('si', $fcmToken, $authUserId);
        $stmt->execute();
        $stmt->close();
    } else {
        // Nonaktifkan semua token user (logout semua device)
        $stmt = $connect->prepare("
            UPDATE user_fcm_tokens 
            SET is_active = 0, updated_at = NOW()
            WHERE id_pengguna = ?
        ");
        if (!$stmt) throw new Exception('Database error');
        $stmt->bind_param('i', $authUserId);
        $stmt->execute();
        $stmt->close();
    }

    echo json_encode([
        'success' => true,
        'message' => 'Token berhasil dihapus',
    ]);

} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}