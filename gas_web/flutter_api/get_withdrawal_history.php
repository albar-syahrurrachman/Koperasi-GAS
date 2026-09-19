<?php
/**
 * API: Get Withdrawal History
 * Returns withdrawal history for a user with optional filters.
 *
 * GET parameters:
 *   - id_pengguna (required): user ID
 *   - metode (optional): 'saldo_bebas' | 'tunai_kantor' | 'all' (default: 'all')
 *   - status (optional): 'pending' | 'approved' | 'completed' | 'rejected' | 'all' (default: 'all')
 *   - limit (optional): max rows (default: 50)
 */

date_default_timezone_set('Asia/Jakarta');
error_reporting(0);
ini_set('display_errors', '0');
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit(); }

require_once 'connection.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    echo json_encode(['status' => false, 'message' => 'Method not allowed. Use GET']);
    exit();
}

$id_pengguna = isset($_GET['id_pengguna']) ? trim($_GET['id_pengguna']) : '';
if (empty($id_pengguna) || !ctype_digit($id_pengguna)) {
    echo json_encode(['status' => false, 'message' => 'Parameter id_pengguna wajib dan harus numerik']);
    exit();
}
$user_id = intval($id_pengguna);

$metode_filter = isset($_GET['metode']) ? trim($_GET['metode']) : 'all';
$status_filter = isset($_GET['status']) ? trim($_GET['status']) : 'all';
$limit = isset($_GET['limit']) ? intval($_GET['limit']) : 50;
if ($limit <= 0 || $limit > 200) $limit = 50;

// Verify user exists
$stmtUser = $connect->prepare("SELECT id FROM pengguna WHERE id = ? LIMIT 1");
if (!$stmtUser) {
    echo json_encode(['status' => false, 'message' => 'Database error']);
    exit();
}
$stmtUser->bind_param('i', $user_id);
$stmtUser->execute();
$rUser = $stmtUser->get_result();
if (!$rUser || $rUser->num_rows === 0) {
    echo json_encode(['status' => false, 'message' => 'Pengguna tidak ditemukan']);
    exit();
}
$stmtUser->close();

// Build query with optional filters
$sql = "SELECT tk.id, tk.id_pengguna, tk.id_jenis_tabungan, tk.jumlah AS nominal, 
               tk.metode, tk.status, tk.schedule_date, tk.admin_notes,
               tk.keterangan, tk.created_at, tk.updated_at, tk.completed_at,
               jt.nama_jenis
        FROM tabungan_keluar tk
        LEFT JOIN jenis_tabungan jt ON jt.id = tk.id_jenis_tabungan
        WHERE tk.id_pengguna = ?";
$params = [$user_id];
$types = 'i';

$valid_metodes = ['saldo_bebas', 'tunai_kantor'];
if ($metode_filter !== 'all' && in_array($metode_filter, $valid_metodes)) {
    $sql .= " AND tk.metode = ?";
    $types .= 's';
    $params[] = $metode_filter;
}

$valid_statuses = ['pending', 'approved', 'completed', 'rejected'];
if ($status_filter !== 'all' && in_array($status_filter, $valid_statuses)) {
    $sql .= " AND tk.status = ?";
    $types .= 's';
    $params[] = $status_filter;
}

$sql .= " ORDER BY tk.created_at DESC LIMIT ?";
$types .= 'i';
$params[] = $limit;

$stmt = $connect->prepare($sql);
if (!$stmt) {
    echo json_encode(['status' => false, 'message' => 'Database error']);
    exit();
}
$stmt->bind_param($types, ...$params);
$stmt->execute();
$result = $stmt->get_result();

$history = [];
while ($row = $result->fetch_assoc()) {
    $history[] = [
        'id' => intval($row['id']),
        'id_pengguna' => intval($row['id_pengguna']),
        'id_jenis_tabungan' => intval($row['id_jenis_tabungan']),
        'nama_jenis' => $row['nama_jenis'] ?? '',
        'nominal' => intval($row['nominal']),
        'metode' => $row['metode'] ?? 'saldo_bebas',
        'status' => $row['status'] ?? 'pending',
        'schedule_date' => $row['schedule_date'],
        'admin_notes' => $row['admin_notes'],
        'created_at' => $row['created_at'],
        'updated_at' => $row['updated_at'],
        'completed_at' => $row['completed_at'],
    ];
}
$stmt->close();

$GLOBALS['FLUTTER_API_JSON_OUTPUT'] = true;
echo json_encode([
    'status' => true,
    'data' => $history,
    'count' => count($history),
]);
