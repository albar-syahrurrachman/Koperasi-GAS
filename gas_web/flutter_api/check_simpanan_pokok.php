<?php
// API: Cek status Simpanan Pokok user
// Method: GET
// Params: id_pengguna
// Returns: { success: true, sudah_bayar: bool, jumlah: 100000 }

header('Content-Type: application/json');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit(); }
require_once __DIR__ . '/api_bootstrap.php';
require_once __DIR__ . '/simpanan_pokok_helper.php';

$id_pengguna = isset($_REQUEST['id_pengguna']) ? intval($_REQUEST['id_pengguna']) : 0;
if ($id_pengguna <= 0) {
    echo json_encode(["success" => false, "message" => "id_pengguna wajib diisi"]);
    exit();
}
if (empty($connect)) {
    echo json_encode(["success" => false, "message" => "Internal server error"]);
    exit();
}

try {
    $cfg = sp_get_config($connect);
    $sudah_bayar = sp_has_lunas($connect, $id_pengguna);
    $latest = sp_get_latest_request($connect, $id_pengguna);

    $status = 'belum_bayar';
    if ($sudah_bayar) {
        $status = 'approved';
    } elseif ($latest) {
        $raw = strtolower((string)$latest['status']);
        if ($raw === 'approved' || $raw === 'rejected' || $raw === 'pending') {
            $status = $raw;
        }
    }

    echo json_encode([
        "success"     => true,
        "sudah_bayar" => $sudah_bayar,
        "jumlah"      => (int)$cfg['nominal'],
        "status"      => $status,
        "rekening"    => [
            "bank_nama"   => $cfg['bank_nama'],
            "no_rekening" => $cfg['no_rekening'],
            "atas_nama"   => $cfg['atas_nama']
        ],
        "request"     => $latest ? [
            "id" => (int)$latest['id'],
            "status" => (string)$latest['status'],
            "alasan_penolakan" => (string)($latest['alasan_penolakan'] ?? ''),
            "bukti_transfer" => (string)($latest['bukti_transfer'] ?? ''),
            "bukti_transfer_url" => !empty($latest['bukti_transfer']) ? sp_public_upload_url((string)$latest['bukti_transfer']) : null,
            "submitted_at" => (string)($latest['submitted_at'] ?? ''),
            "decided_at" => (string)($latest['decided_at'] ?? ''),
            "jumlah" => (float)($latest['jumlah'] ?? 0)
        ] : null
    ]);
    exit();

} catch (Exception $e) {
    echo json_encode(["success" => false, "message" => $e->getMessage()]);
    exit();
}
