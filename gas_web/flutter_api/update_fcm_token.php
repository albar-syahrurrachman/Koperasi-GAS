<?php
/**
 * Endpoint: Update FCM Token
 * Method: POST
 * Purpose: Save/update authenticated user's FCM token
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

require_once __DIR__ . '/connection.php';
require_once __DIR__ . '/fcm_helper.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    http_response_code(405);
    echo json_encode([
        'success' => false,
        'message' => 'Method not allowed',
    ]);
    exit;
}

$raw = file_get_contents('php://input');
$input = json_decode((string)$raw, true);
if (!is_array($input)) {
    $input = $_POST;
}

$response = [
    'success' => false,
    'message' => 'Unknown error',
];

try {
    $userId = fcm_authenticate_user_id($connect);
    if (!$userId || $userId <= 0) {
        http_response_code(401);
        echo json_encode([
            'success' => false,
            'message' => 'Unauthorized',
        ]);
        exit;
    }

    $fcmToken = trim((string)($input['fcm_token'] ?? ''));
    if ($fcmToken === '') {
        throw new Exception('FCM token is required');
    }

    $checkQuery = 'SELECT id FROM user_fcm_tokens WHERE id_pengguna = ? AND fcm_token = ? LIMIT 1';
    $checkStmt = $connect->prepare($checkQuery);
    if (!$checkStmt) {
        throw new Exception('Database prepare error: ' . $connect->error);
    }

    $checkStmt->bind_param('is', $userId, $fcmToken);
    if (!$checkStmt->execute()) {
        $checkStmt->close();
        throw new Exception('Database execute error: ' . $connect->error);
    }

    $checkResult = $checkStmt->get_result();
    $exists = ($checkResult && $checkResult->num_rows > 0);
    $checkStmt->close();

    if ($exists) {
        $updateQuery = 'UPDATE user_fcm_tokens SET updated_at = NOW() WHERE id_pengguna = ? AND fcm_token = ?';
        $updateStmt = $connect->prepare($updateQuery);

        if (!$updateStmt) {
            throw new Exception('Database prepare error: ' . $connect->error);
        }

        $updateStmt->bind_param('is', $userId, $fcmToken);
        if (!$updateStmt->execute()) {
            $updateStmt->close();
            throw new Exception('Database update error: ' . $connect->error);
        }
        $updateStmt->close();

        $response['success'] = true;
        $response['message'] = 'FCM token updated (already exists)';
        $response['is_new'] = false;
    } else {
        $insertQuery = 'INSERT INTO user_fcm_tokens (id_pengguna, fcm_token, created_at, updated_at) VALUES (?, ?, NOW(), NOW())';
        $insertStmt = $connect->prepare($insertQuery);

        if (!$insertStmt) {
            throw new Exception('Database prepare error: ' . $connect->error);
        }

        $insertStmt->bind_param('is', $userId, $fcmToken);
        if (!$insertStmt->execute()) {
            $insertStmt->close();
            throw new Exception('Database insert error: ' . $connect->error);
        }
        $insertStmt->close();

        $response['success'] = true;
        $response['message'] = 'FCM token saved successfully';
        $response['is_new'] = true;
    }

    $countQuery = 'SELECT COUNT(*) AS total FROM user_fcm_tokens WHERE id_pengguna = ?';
    $countStmt = $connect->prepare($countQuery);
    if (!$countStmt) {
        throw new Exception('Database prepare error: ' . $connect->error);
    }
    $countStmt->bind_param('i', $userId);
    $countStmt->execute();
    $countResult = $countStmt->get_result();
    $countRow = $countResult ? $countResult->fetch_assoc() : ['total' => 0];
    $countStmt->close();

    $response['tokens_count'] = (int)($countRow['total'] ?? 0);
    $response['user_id'] = $userId;
} catch (Throwable $e) {
    $response['success'] = false;
    $response['message'] = $e->getMessage();
}

http_response_code($response['success'] ? 200 : 400);
echo json_encode($response);
exit;
