<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

// Set timezone FIRST before any other operations
date_default_timezone_set('Asia/Jakarta');
error_log("[send_notification] Initial timezone set: " . date_default_timezone_get());

session_start();

require_once dirname(__DIR__, 2) . '/config/database.php';
require_once dirname(__DIR__, 2) . '/flutter_api/fcm_helper.php';

if (!isset($con) || !$con || !($con instanceof mysqli)) {
    error_log('[send_notification] DB connection unavailable after require config/database.php');
    http_response_code(500);
    echo json_encode(['status' => false, 'message' => 'Koneksi database gagal']);
    exit;
}

// Set MySQL timezone for this connection explicitly
if (!$con->query("SET time_zone = '+07:00'")) {
    error_log('[send_notification] Failed to set MySQL timezone: ' . $con->error);
}

// Ensure timezone is set to Asia/Jakarta for consistency
error_log("[send_notification] Before set timezone: " . date_default_timezone_get());
date_default_timezone_set('Asia/Jakarta');
error_log("[send_notification] After set timezone: " . date_default_timezone_get() . ", Current time: " . date('Y-m-d H:i:s'));

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['status' => false, 'message' => 'Method tidak diizinkan']);
    exit;
}

// Cek session admin
if (!isset($_SESSION['akses']) || $_SESSION['akses'] !== 'admin') {
    http_response_code(403);
    echo json_encode(['status' => false, 'message' => 'Akses ditolak']);
    exit;
}

// Ambil input
$input = json_decode(file_get_contents('php://input'), true);
$title = trim($input['title'] ?? '');
$body  = trim($input['body']  ?? '');
$type  = trim($input['type']  ?? 'info');

if ($title === '' || $body === '') {
    echo json_encode(['status' => false, 'message' => 'Title dan body wajib diisi']);
    exit;
}

$allowedTypes = ['maintenance', 'bug', 'info', 'update'];
if (!in_array($type, $allowedTypes, true)) {
    $type = 'info';
}

// Simpan ke tabel system_notifications
$adminId  = (int)($_SESSION['id_user'] ?? 0);
$stmtSave = $con->prepare(
    'INSERT INTO system_notifications (title, body, type, sent_by, sent_at) VALUES (?, ?, ?, ?, NOW())'
);
$stmtSave->bind_param('sssi', $title, $body, $type, $adminId);
$stmtSave->execute();
$notifId = $con->insert_id;
$stmtSave->close();

// Insert ke tabel notifikasi untuk semua user
$usersStmt = $con->prepare("SELECT id FROM pengguna");
$usersStmt->execute();
$usersResult = $usersStmt->get_result();
$currentTime = date('Y-m-d H:i:s');
error_log("[send_notification] Creating currentTime: {$currentTime}, Timezone: " . date_default_timezone_get());
$insertStmt = $con->prepare(
    "INSERT INTO notifikasi (id_pengguna, type, title, message, data, read_status, created_at) VALUES (?, ?, ?, ?, NULL, 0, ?)"
);
while ($userRow = $usersResult->fetch_assoc()) {
    $userId = $userRow['id'];
    $insertStmt->bind_param('issss', $userId, $type, $title, $body, $currentTime);
    $insertStmt->execute();
}
$insertStmt->close();
$usersStmt->close();
$con->commit();

// Ambil semua FCM token aktif
$stmtTokens = $con->prepare(
    'SELECT DISTINCT fcm_token FROM user_fcm_tokens WHERE is_active = 1 AND fcm_token IS NOT NULL AND fcm_token != ""'
);
$stmtTokens->execute();
$resultTokens = $stmtTokens->get_result();

$tokens = [];
while ($row = $resultTokens->fetch_assoc()) {
    $tokens[] = $row['fcm_token'];
}
$stmtTokens->close();

if (empty($tokens)) {
    echo json_encode([
        'status'  => true,
        'message' => 'Notifikasi disimpan, tapi tidak ada user dengan FCM token aktif.',
        'data'    => ['notif_id' => $notifId, 'success_count' => 0, 'failure_count' => 0]
    ]);
    exit;
}

// Kirim ke semua token
$successCount = 0;
$failureCount = 0;

foreach ($tokens as $token) {
    $result = sendFCMNotification($token, $title, $body, [
        'type'     => $type,
        'notif_id' => (string)$notifId,
    ]);

    if (!empty($result['success'])) {
        $successCount++;
    } else {
        $failureCount++;
    }
}

echo json_encode([
    'status'  => true,
    'message' => 'Notifikasi sistem berhasil dikirim!',
    'data'    => [
        'notif_id'      => $notifId,
        'total_token'   => count($tokens),
        'success_count' => $successCount,
        'failure_count' => $failureCount,
    ]
]);