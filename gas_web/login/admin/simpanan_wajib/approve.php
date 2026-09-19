<?php
header('Content-Type: application/json');

require_once __DIR__ . '/../../middleware/Auth.php';
Auth::check();
if (!Auth::isAdmin() && !Auth::isPetugas()) {
    echo json_encode(['success' => false, 'message' => 'Akses ditolak']);
    exit();
}

require_once __DIR__ . '/../../koneksi/config.php';

$db = (isset($con) && $con instanceof mysqli)
    ? $con
    : ((isset($koneksi) && $koneksi instanceof mysqli) ? $koneksi : null);

if (!($db instanceof mysqli)) {
    echo json_encode(['success' => false, 'message' => 'Database tidak tersedia']);
    exit();
}

/* -----------------------------------------------------------------------
   Baca input (support JSON body atau POST form)
   ----------------------------------------------------------------------- */
$input  = json_decode(file_get_contents('php://input'), true) ?? [];
$action = strtolower(trim((string)($input['action'] ?? $_POST['action'] ?? '')));
$sw_id  = intval($input['sw_id'] ?? $_POST['sw_id'] ?? 0);

if (!in_array($action, ['approve', 'reject'], true) || $sw_id <= 0) {
    echo json_encode(['success' => false, 'message' => 'Parameter tidak valid']);
    exit();
}

/* -----------------------------------------------------------------------
   Cek kolom tanggal_bayar (untuk diisi saat approve jika masih kosong)
   ----------------------------------------------------------------------- */
$swDateCol   = null;
$dateColumns = ['tanggal_bayar', 'created_at', 'updated_at'];
foreach ($dateColumns as $col) {
    $safeCol = $db->real_escape_string($col);
    $q = $db->query("SHOW COLUMNS FROM `simpanan_wajib` LIKE '{$safeCol}'");
    if ($q && $q->num_rows > 0) { $swDateCol = $col; break; }
}

/* -----------------------------------------------------------------------
   Update status
   - Approve → status = 'disetujui', isi tanggal_bayar jika masih NULL
   - Reject  → status = 'ditolak'
   ----------------------------------------------------------------------- */
if ($action === 'approve') {
    $newStatus = 'disetujui';
    if ($swDateCol) {
        // Isi tanggal_bayar dengan waktu sekarang jika masih NULL
        $sql  = "UPDATE simpanan_wajib SET status = ?, `{$swDateCol}` = COALESCE(`{$swDateCol}`, NOW()) WHERE id = ?";
    } else {
        $sql  = "UPDATE simpanan_wajib SET status = ? WHERE id = ?";
    }
    $msg = 'Pembayaran berhasil disetujui';
} else {
    $newStatus = 'ditolak';
    $sql       = "UPDATE simpanan_wajib SET status = ? WHERE id = ?";
    $msg       = 'Pembayaran berhasil ditolak';
}

$stmt = $db->prepare($sql);
if (!$stmt) {
    echo json_encode(['success' => false, 'message' => 'Query gagal disiapkan: ' . $db->error]);
    exit();
}

$stmt->bind_param('si', $newStatus, $sw_id);
$stmt->execute();
$affected = $stmt->affected_rows;
$stmt->close();

if ($affected > 0) {
    echo json_encode(['success' => true, 'message' => $msg]);
} else {
    echo json_encode(['success' => false, 'message' => 'Data tidak ditemukan atau sudah diperbarui sebelumnya']);
}