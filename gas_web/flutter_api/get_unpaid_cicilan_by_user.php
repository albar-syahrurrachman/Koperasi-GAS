<?php
// flutter_api/get_unpaid_cicilan_by_user.php
// Return unpaid cicilan_pembayaran rows for a given user id (id_pengguna)
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/connection.php';

$raw = file_get_contents('php://input');
$data = json_decode($raw, true);
if (!is_array($data)) $data = $_REQUEST;

$uid = isset($data['id_pengguna']) ? intval($data['id_pengguna']) : 0;
if ($uid <= 0) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Missing id_pengguna']);
    exit;
}

if (!$connect) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'DB connection failed']);
    exit;
}

try {
        $sql = "SELECT id, pinjaman_type, pinjaman_biasa_id, pinjaman_kredit_id, no_cicilan, jumlah_cicilan, tanggal_jatuh_tempo, status, keterangan, rejection_reason
                        FROM cicilan_pembayaran
                        WHERE id_pengguna = ?
                            AND COALESCE(NULLIF(LOWER(TRIM(status)), ''), 'pending') NOT IN ('paid', 'lunas', 'dibayar', 'success', 'berhasil', 'approved', 'disetujui')
                        ORDER BY tanggal_jatuh_tempo ASC";
    $stmt = $connect->prepare($sql);
    if (!$stmt) throw new Exception('Prepare failed: ' . $connect->error);
    $stmt->bind_param('i', $uid);
    $stmt->execute();
    $res = $stmt->get_result();
    $rows = [];
    while ($r = $res->fetch_assoc()) {
        $rows[] = $r;
    }
    $stmt->close();

    echo json_encode(['success' => true, 'data' => $rows]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
