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
@include_once __DIR__ . '/storage_config.php';

try {
    if (empty($con) || !($con instanceof mysqli)) {
        throw new Exception('Gagal terhubung ke database.');
    }

    $query = "SELECT id, nama_lengkap, no_hp, foto_profil FROM pengguna WHERE status_akun IN ('approved', 'verified') ORDER BY nama_lengkap ASC LIMIT 500";
    $result = $con->query($query);

    if (!$result) {
        throw new Exception('Database query failed: ' . $con->error);
    }

    $secret = defined('PROFILE_IMAGE_SECRET') ? PROFILE_IMAGE_SECRET : 'dev-change-this-secret';
    $pengguna_list = [];
    while ($row = $result->fetch_assoc()) {
        $foto_url = null;
        if (!empty($row['foto_profil'])) {
            $exp = time() + 86400;
            $payload = $row['id'] . ':' . $row['foto_profil'] . ':' . $exp;
            $sig = hash_hmac('sha256', $payload, $secret);
            $foto_url = '/gas_web/login/user/foto_profil_image.php?id=' . urlencode($row['id']) . '&exp=' . $exp . '&sig=' . $sig;
        }

        $pengguna_list[] = [
            'id' => intval($row['id']),
            'nama' => $row['nama_lengkap'] ?? '',
            'nomor_hp' => $row['no_hp'] ?? '',
            'foto_profil' => $row['foto_profil'] ?? null,
            'foto_url' => $foto_url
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
