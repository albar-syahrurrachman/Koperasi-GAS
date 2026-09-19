<?php
// flutter_api/get_approved_users.php
// Return a list of pengguna whose akun telah disetujui (status_akun = 'approved').
// Used by the manual payment modal dropdown in admin approval page.

header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/connection.php';

if (!$connect) {
    http_response_code(500);
    echo json_encode(['success'=>false, 'message'=>'DB connection failed']);
    exit;
}

try {
    // Table uses `id` and `nama_lengkap`; provide aliases so JS can use id_pengguna/name
    // and filter by status_akun = 'approved'.
    $sql = "SELECT id AS id_pengguna, nama_lengkap AS name
            FROM pengguna
            WHERE status_akun = 'approved'
            ORDER BY nama_lengkap ASC";
    $stmt = $connect->prepare($sql);
    if (!$stmt) throw new Exception('Prepare failed: ' . $connect->error);
    $stmt->execute();
    $res = $stmt->get_result();
    $users = [];
    while ($u = $res->fetch_assoc()) {
        $users[] = $u;
    }
    $stmt->close();
    echo json_encode(['success'=>true, 'data'=>$users]);
} catch (Exception $e) {
    error_log('get_approved_users error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success'=>false, 'message'=>'Database error']);
}
