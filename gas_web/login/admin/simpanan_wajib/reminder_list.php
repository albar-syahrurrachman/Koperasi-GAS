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

$tanggal = trim((string)($_GET['tanggal'] ?? ''));
$tipe    = trim((string)($_GET['tipe']    ?? 'all'));
$keyword = trim((string)($_GET['q']       ?? ''));

/* -----------------------------------------------------------------------
   Build query — join reminder_logs dengan pengguna
   ----------------------------------------------------------------------- */
$where  = [];
$params = [];
$types  = '';

if ($tanggal !== '') {
    $where[]  = "DATE(rl.created_at) = ?";
    $params[] = $tanggal;
    $types   .= 's';
}

if ($tipe !== 'all' && in_array($tipe, ['h3_reminder', 'h1_reminder'], true)) {
    $where[]  = "rl.type = ?";
    $params[] = $tipe;
    $types   .= 's';
}

if ($keyword !== '') {
    $kw       = '%' . $keyword . '%';
    $where[]  = "(p.nama_lengkap LIKE ? OR p.no_hp LIKE ? OR rl.user_id LIKE ?)";
    $params[] = $kw;
    $params[] = $kw;
    $params[] = $kw;
    $types   .= 'sss';
}

$whereSQL = count($where) > 0 ? 'WHERE ' . implode(' AND ', $where) : '';

$sql = "SELECT
            rl.id,
            rl.user_id,
            rl.type,
            rl.message,
            rl.created_at,
            p.nama_lengkap,
            p.no_hp
        FROM reminder_logs rl
        LEFT JOIN pengguna p ON p.id = rl.user_id
        {$whereSQL}
        ORDER BY rl.created_at DESC
        LIMIT 500";

$stmt = $db->prepare($sql);
if (!$stmt) {
    echo json_encode(['success' => false, 'message' => 'Query gagal: ' . $db->error]);
    exit();
}

if (count($params) > 0) {
    $stmt->bind_param($types, ...$params);
}

$stmt->execute();
$result = $stmt->get_result();

$rows = [];
while ($row = $result->fetch_assoc()) {
    $rows[] = [
        'id'           => (int)$row['id'],
        'user_id'      => (int)$row['user_id'],
        'nama_lengkap' => (string)($row['nama_lengkap'] ?? '-'),
        'no_hp'        => (string)($row['no_hp']        ?? '-'),
        'type'         => (string)$row['type'],
        'message'      => (string)$row['message'],
        'created_at'   => (string)$row['created_at'],
    ];
}
$stmt->close();

echo json_encode([
    'success' => true,
    'total'   => count($rows),
    'data'    => $rows,
]);