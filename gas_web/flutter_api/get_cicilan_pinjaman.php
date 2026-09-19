<?php
// flutter_api/get_cicilan_pinjaman.php
// Return list cicilan (installments) for a given pinjaman_biasa_id or pinjaman_kredit_id
// Accepts: GET/POST { pinjaman_biasa_id | pinjaman_kredit_id }
// Returns: [ { id, no_cicilan, tanggal_jatuh_tempo, jumlah_cicilan, status, tanggal_pembayaran } ... ]

header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/connection.php';

$pinjaman_biasa_id = isset($_REQUEST['pinjaman_biasa_id']) ? intval($_REQUEST['pinjaman_biasa_id']) : 0;
$pinjaman_kredit_id = isset($_REQUEST['pinjaman_kredit_id']) ? intval($_REQUEST['pinjaman_kredit_id']) : 0;

if ($pinjaman_biasa_id <= 0 && $pinjaman_kredit_id <= 0) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'pinjaman_biasa_id atau pinjaman_kredit_id wajib diisi']);
    exit;
}

$where = '';
$params = [];
if ($pinjaman_biasa_id > 0) {
    $where = 'pinjaman_biasa_id = ?';
    $params[] = $pinjaman_biasa_id;
} else {
    $where = 'pinjaman_kredit_id = ?';
    $params[] = $pinjaman_kredit_id;
}

$sql = "SELECT id, no_cicilan, tanggal_jatuh_tempo, jumlah_cicilan, status, tanggal_pembayaran, keterangan, rejection_reason FROM cicilan_pembayaran WHERE $where ORDER BY tanggal_jatuh_tempo ASC";
$stmt = $connect->prepare($sql);
if (!$stmt) {
    // Try without rejection_reason column in case it doesn't exist yet
    $sql = "SELECT id, no_cicilan, tanggal_jatuh_tempo, jumlah_cicilan, status, tanggal_pembayaran, keterangan FROM cicilan_pembayaran WHERE $where ORDER BY tanggal_jatuh_tempo ASC";
    $stmt = $connect->prepare($sql);
    if (!$stmt) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'DB prepare failed']);
        exit;
    }
}
$stmt->bind_param('i', $params[0]);
$stmt->execute();
$res = $stmt->get_result();
$data = [];
while ($row = $res->fetch_assoc()) {
    // Backward-compatible aliases for older mobile code
    $row['jatuh_tempo'] = $row['tanggal_jatuh_tempo'] ?? null;
    $row['jumlah'] = $row['jumlah_cicilan'] ?? null;
    $row['paid_at'] = $row['tanggal_pembayaran'] ?? null;
    $data[] = $row;
}
$stmt->close();
echo json_encode(['success' => true, 'data' => $data]);
