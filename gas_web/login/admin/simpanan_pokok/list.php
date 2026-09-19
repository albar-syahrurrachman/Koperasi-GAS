<?php
header('Content-Type: application/json');

require_once __DIR__ . '/../../middleware/Auth.php';
Auth::check();
if (!Auth::isAdmin() && !Auth::isPetugas()) {
    echo json_encode(['success' => false, 'message' => 'Akses ditolak']);
    exit();
}

require_once __DIR__ . '/../../koneksi/config.php';
require_once __DIR__ . '/../../../flutter_api/simpanan_pokok_helper.php';

$db = (isset($con) && $con instanceof mysqli) ? $con : ((isset($koneksi) && $koneksi instanceof mysqli) ? $koneksi : null);
if (!($db instanceof mysqli)) {
    echo json_encode(['success' => false, 'message' => 'Database tidak tersedia']);
    exit();
}

sp_ensure_tables($db);
$requestTable = sp_request_table_name($db);

$status = strtolower(trim((string)($_GET['status'] ?? 'all')));
$allowed = ['pending', 'approved', 'rejected', 'berhasil', 'all'];
if (!in_array($status, $allowed, true)) {
    $status = 'all';
}

$keyword = trim((string)($_GET['q'] ?? ''));
$page = max(1, intval($_GET['page'] ?? 1));
$limit = intval($_GET['limit'] ?? 10);
if ($limit <= 0 || $limit > 500) {
    $limit = 10;
}
$offset = ($page - 1) * $limit;

$where = [];
$params = [];
$types = '';

if ($status !== 'all') {
    $where[] = 'r.status = ?';
    $types .= 's';
    $params[] = $status;
}

if ($keyword !== '') {
    $where[] = "(p.nama_lengkap LIKE ? OR p.no_hp LIKE ? OR r.id = ?)";
    $kwLike = '%' . $keyword . '%';
    $kwId = ctype_digit($keyword) ? intval($keyword) : -1;
    $types .= 'ssi';
    $params[] = $kwLike;
    $params[] = $kwLike;
    $params[] = $kwId;
}

// Count total records with proper prepared statement
$countSql = "SELECT COUNT(*) as total FROM {$requestTable} r LEFT JOIN pengguna p ON p.id = r.id_pengguna";
if (!empty($where)) {
    $countSql .= ' WHERE ' . implode(' AND ', $where);
}
$totalRecords = 0;
if (!empty($params)) {
    // Use filter params only (exclude limit and offset which haven't been added yet)
    $filterTypes = substr($types, 0, strlen($types));
    $filterParams = $params;
    $countStmt = $db->prepare($countSql);
    if ($countStmt) {
        if (!empty($filterParams)) {
            $countStmt->bind_param($filterTypes, ...$filterParams);
        }
        $countStmt->execute();
        $totalRecords = $countStmt->get_result()->fetch_assoc()['total'];
        $countStmt->close();
    }
} else {
    $result = $db->query($countSql);
    $totalRecords = $result ? $result->fetch_assoc()['total'] : 0;
}
$totalPages = ceil($totalRecords / $limit);

$sql = "SELECT r.id, r.id_pengguna, r.jumlah, r.bank_tujuan, r.no_rekening_tujuan, r.atas_nama_tujuan, r.bukti_transfer, r.status,
               r.alasan_penolakan, r.submitted_at, r.decided_at, r.decided_by,
               p.nama_lengkap, p.no_hp
        FROM {$requestTable} r
        LEFT JOIN pengguna p ON p.id = r.id_pengguna";
if (!empty($where)) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}
$sql .= ' ORDER BY r.submitted_at ASC, r.id ASC LIMIT ? OFFSET ?';
$types .= 'ii';
$params[] = $limit;
$params[] = $offset;

$stmt = $db->prepare($sql);
if (!$stmt) {
    echo json_encode(['success' => false, 'message' => 'Query prepare gagal: ' . $db->error]);
    exit();
}

$stmt->bind_param($types, ...$params);
$stmt->execute();
$res = $stmt->get_result();
$data = [];
while ($row = $res->fetch_assoc()) {
    $row['id'] = (int)$row['id'];
    $row['id_pengguna'] = (int)$row['id_pengguna'];
    $row['jumlah'] = (float)$row['jumlah'];
    $row['bukti_transfer_url'] = !empty($row['bukti_transfer']) ? sp_public_upload_url((string)$row['bukti_transfer']) : null;
    $data[] = $row;
}
$stmt->close();

echo json_encode([
    'success' => true,
    'data' => $data,
    'pagination' => [
        'page' => $page,
        'limit' => $limit,
        'total_records' => (int)$totalRecords,
        'total_pages' => (int)$totalPages,
        'has_next' => $page < $totalPages,
        'has_prev' => $page > 1,
    ]
]);
