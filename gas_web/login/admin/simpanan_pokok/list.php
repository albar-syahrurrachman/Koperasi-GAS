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

$storageConfig = __DIR__ . '/../../../flutter_api/storage_config.php';
if (file_exists($storageConfig)) {
    require_once $storageConfig;
}

if (!function_exists('getUserPhotoUrl')) {
    function getUserPhotoUrl($userId, $filename) {
        if (empty($filename) || empty($userId)) return null;
        $secret = defined('PROFILE_IMAGE_SECRET') ? PROFILE_IMAGE_SECRET : 'dev-change-this-secret';
        $exp = time() + 86400; // valid for 24 hours
        $payload = $userId . ':' . $filename . ':' . $exp;
        $sig = hash_hmac('sha256', $payload, $secret);
        return '/gas_web/login/user/foto_profil_image.php?id=' . urlencode($userId) . '&exp=' . $exp . '&sig=' . $sig;
    }
}

$db = (isset($con) && $con instanceof mysqli) ? $con : ((isset($koneksi) && $koneksi instanceof mysqli) ? $koneksi : null);
if (!($db instanceof mysqli)) {
    echo json_encode(['success' => false, 'message' => 'Database tidak tersedia']);
    exit();
}

sp_ensure_tables($db);
$requestTable = sp_request_table_name($db);

// Status filter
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

// Sort filter
$sort = strtolower(trim((string)($_GET['sort'] ?? 'newest')));
switch ($sort) {
    case 'oldest':
        $orderClause = 'r.submitted_at ASC, r.id ASC';
        break;
    case 'nominal_desc':
        $orderClause = 'r.jumlah DESC, r.submitted_at DESC';
        break;
    case 'nominal_asc':
        $orderClause = 'r.jumlah ASC, r.submitted_at DESC';
        break;
    case 'newest':
    default:
        $orderClause = 'r.submitted_at DESC, r.id DESC';
        break;
}

$where = [];
$params = [];
$types = '';

if ($status !== 'all') {
    if ($status === 'approved' || $status === 'berhasil') {
        $where[] = "(r.status = 'approved' OR r.status = 'berhasil')";
    } else {
        $where[] = 'r.status = ?';
        $types .= 's';
        $params[] = $status;
    }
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

// 1. Calculate overall summary metrics
$summarySql = "SELECT 
    COUNT(*) as total_all,
    COALESCE(SUM(CASE WHEN r.status IN ('approved', 'berhasil') THEN r.jumlah ELSE 0 END), 0) as total_nominal,
    COALESCE(SUM(CASE WHEN r.status = 'pending' THEN 1 ELSE 0 END), 0) as count_pending,
    COALESCE(SUM(CASE WHEN r.status IN ('approved', 'berhasil') THEN 1 ELSE 0 END), 0) as count_approved,
    COALESCE(SUM(CASE WHEN r.status = 'rejected' THEN 1 ELSE 0 END), 0) as count_rejected
FROM {$requestTable} r";
$sumRes = $db->query($summarySql);
$summaryData = $sumRes ? $sumRes->fetch_assoc() : [
    'total_all' => 0,
    'total_nominal' => 0,
    'count_pending' => 0,
    'count_approved' => 0,
    'count_rejected' => 0,
];

// 2. Count total filtered records
$countSql = "SELECT COUNT(*) as total FROM {$requestTable} r LEFT JOIN pengguna p ON p.id = r.id_pengguna";
if (!empty($where)) {
    $countSql .= ' WHERE ' . implode(' AND ', $where);
}
$totalRecords = 0;
if (!empty($params)) {
    $countStmt = $db->prepare($countSql);
    if ($countStmt) {
        $countStmt->bind_param($types, ...$params);
        $countStmt->execute();
        $totalRecords = (int)$countStmt->get_result()->fetch_assoc()['total'];
        $countStmt->close();
    }
} else {
    $result = $db->query($countSql);
    $totalRecords = $result ? (int)$result->fetch_assoc()['total'] : 0;
}
$totalPages = ceil($totalRecords / $limit);

// 3. Select paginated data
$sql = "SELECT r.id, r.id_pengguna, r.jumlah, r.bank_tujuan, r.no_rekening_tujuan, r.atas_nama_tujuan, r.bukti_transfer, r.status,
               r.alasan_penolakan, r.submitted_at, r.decided_at, r.decided_by,
               p.nama_lengkap, p.no_hp, p.foto_profil
        FROM {$requestTable} r
        LEFT JOIN pengguna p ON p.id = r.id_pengguna";
if (!empty($where)) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}
$sql .= ' ORDER BY ' . $orderClause . ' LIMIT ? OFFSET ?';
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
    $row['foto_url'] = !empty($row['foto_profil']) ? getUserPhotoUrl($row['id_pengguna'], $row['foto_profil']) : null;
    $data[] = $row;
}
$stmt->close();

echo json_encode([
    'success' => true,
    'data' => $data,
    'summary' => [
        'total_all' => (int)($summaryData['total_all'] ?? 0),
        'total_nominal' => (float)($summaryData['total_nominal'] ?? 0),
        'count_pending' => (int)($summaryData['count_pending'] ?? 0),
        'count_approved' => (int)($summaryData['count_approved'] ?? 0),
        'count_rejected' => (int)($summaryData['count_rejected'] ?? 0),
    ],
    'pagination' => [
        'page' => $page,
        'limit' => $limit,
        'total_records' => (int)$totalRecords,
        'total_pages' => (int)$totalPages,
        'has_next' => $page < $totalPages,
        'has_prev' => $page > 1,
    ]
]);
