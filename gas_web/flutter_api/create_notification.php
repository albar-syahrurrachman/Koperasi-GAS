<?php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

date_default_timezone_set('Asia/Jakarta');

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') {
    http_response_code(200);
    echo json_encode(['success' => true]);
    exit();
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit();
}

include 'connection.php';
include 'notif_helper.php';

$id_pengguna = intval($_POST['id_pengguna'] ?? 0);
$type = trim((string)($_POST['type'] ?? 'transaksi'));
$title = trim((string)($_POST['title'] ?? ''));
$message = trim((string)($_POST['message'] ?? ''));
$dataRaw = $_POST['data'] ?? null;

if ($id_pengguna <= 0 || $title === '' || $message === '') {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'Parameter id_pengguna, title, dan message wajib diisi'
    ]);
    exit();
}

if ($type === '') {
    $type = 'transaksi';
}

$data_json = null;
if ($dataRaw !== null && $dataRaw !== '') {
    if (is_string($dataRaw)) {
        $decoded = json_decode($dataRaw, true);
        if (json_last_error() === JSON_ERROR_NONE) {
            $data_json = json_encode($decoded, JSON_UNESCAPED_UNICODE);
        } else {
            $data_json = json_encode(['raw' => $dataRaw], JSON_UNESCAPED_UNICODE);
        }
    } elseif (is_array($dataRaw)) {
        $data_json = json_encode($dataRaw, JSON_UNESCAPED_UNICODE);
    }
}

try {
    $nid = safe_create_notification($connect, $id_pengguna, $type, $title, $message, $data_json);
    if ($nid === false) {
        echo json_encode([
            'success' => true,
            'skipped' => true,
            'message' => 'Notification skipped (filtered/duplicate)'
        ]);
        exit();
    }

    echo json_encode([
        'success' => true,
        'id' => (int)$nid,
        'message' => 'Notification created'
    ]);
    exit();
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Internal server error'
    ]);
    exit();
}
?>
