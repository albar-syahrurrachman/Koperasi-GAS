<?php
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once __DIR__ . '/api_bootstrap.php';

try {
    if (empty($con) || !($con instanceof mysqli)) {
        throw new Exception('Gagal terhubung ke database.');
    }

    $query = "SELECT id, nama_lengkap, no_hp FROM pengguna WHERE status_akun IN ('approved', 'verified') ORDER BY nama_lengkap ASC LIMIT 500";
    $result = $con->query($query);

    if (!$result) {
        throw new Exception('Database query failed: ' . $con->error);
    }

    $pengguna_list = [];
    while ($row = $result->fetch_assoc()) {
        $pengguna_list[] = [
            'id' => intval($row['id']),
            'nama' => $row['nama_lengkap'] ?? '',
            'nomor_hp' => $row['no_hp'] ?? ''
        ];
    }

    echo json_encode([
        'success' => true,
        'data' => $pengguna_list,
        'count' => count($pengguna_list)
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

} catch (Exception $e) {
    http_response_code(500);
    error_log('get_pengguna_aktif.php Error: ' . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}
?>
