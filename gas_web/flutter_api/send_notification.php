<?php
/**
 * Endpoint: Send Notification
 * Method: POST
 * Purpose: Send FCM notification to all tokens of a user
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

$authUserId = fcm_authenticate_user_id($connect);
if (!$authUserId || $authUserId <= 0) {
    http_response_code(401);
    echo json_encode([
        'success' => false,
        'message' => 'Unauthorized',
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
    $requiredFields = ['user_id', 'type', 'title', 'body'];
    foreach ($requiredFields as $field) {
        if (!isset($input[$field]) || trim((string)$input[$field]) === '') {
            throw new Exception("Missing required field: {$field}");
        }
    }

    $userId = (int)$input['user_id'];
    $notificationType = trim((string)$input['type']);
    $title = trim((string)$input['title']);
    $body = trim((string)$input['body']);
    $data = isset($input['data']) && is_array($input['data']) ? $input['data'] : [];

    if ($userId <= 0) {
        throw new Exception('Invalid user_id');
    }

    $userStmt = $connect->prepare('SELECT id FROM pengguna WHERE id = ? LIMIT 1');
    if (!$userStmt) {
        throw new Exception('Database error');
    }
    $userStmt->bind_param('i', $userId);
    $userStmt->execute();
    $userResult = $userStmt->get_result();
    $userExists = $userResult && $userResult->num_rows > 0;
    $userStmt->close();

    if (!$userExists) {
        throw new Exception('User not found');
    }

    $data['type'] = $notificationType;

    $sendResult = sendFCMNotificationToUser($connect, $userId, $title, $body, $data);

    if (!empty($sendResult['success'])) {
        $response['success'] = true;
        $response['message'] = 'Notification processed';
        $response['sent_to_tokens'] = (int)($sendResult['success_count'] ?? 0);
        $response['failed_tokens'] = (int)($sendResult['failure_count'] ?? 0);
        $response['requester_user_id'] = (int)$authUserId;
        $response['target_user_id'] = (int)$userId;
        $response['details'] = $sendResult['details'] ?? [];
    } else {
        $response['success'] = false;
        $response['message'] = (string)($sendResult['error'] ?? 'Failed to send notification');
    }
} catch (Throwable $e) {
    $response['success'] = false;
    $response['message'] = $e->getMessage();
}

http_response_code($response['success'] ? 200 : 400);
echo json_encode($response);
exit;
