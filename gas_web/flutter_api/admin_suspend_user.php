<?php
date_default_timezone_set('Asia/Jakarta');
ob_start();
require_once 'connection.php';
header('Content-Type: application/json; charset=utf-8');

$id_raw = isset($_POST['id']) ? trim($_POST['id']) : null;
$action = isset($_POST['action']) ? trim($_POST['action']) : 'suspend';

if (empty($id_raw) || !is_numeric($id_raw)) {
    ob_clean();
    echo json_encode(['success' => false, 'message' => 'ID tidak valid']);
    exit();
}

$id = intval($id_raw);
$new_status = ($action === 'unsuspend') ? 'approved' : 'suspended';
$now = date('Y-m-d H:i:s');

$stmt = $connect->prepare("UPDATE pengguna SET status_akun = ?, updated_at = ? WHERE id = ? LIMIT 1");
if (!$stmt) {
    ob_clean();
    echo json_encode(['success' => false, 'message' => 'Prepare gagal: ' . $connect->error]);
    exit();
}

$stmt->bind_param('ssi', $new_status, $now, $id);
$res = $stmt->execute();

if (!$res) {
    ob_clean();
    echo json_encode(['success' => false, 'message' => 'Execute gagal: ' . $stmt->error]);
    $stmt->close();
    exit();
}

$stmt->close();
ob_clean();
echo json_encode(['success' => true, 'message' => 'Status akun berhasil diperbarui', 'status' => $new_status]);
exit();