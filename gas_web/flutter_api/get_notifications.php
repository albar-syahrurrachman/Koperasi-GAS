<?php
/**
 * API: Get Notifications for a user
 * POST/GET: id_pengguna, created_after (optional ISO 8601 timestamp)
 * 
 * CHANGES:
 * - Added support for created_after filter (untuk incremental sync)
 * - Return server timestamp untuk client tracking
 * - Lebih efficient queries
 * - FIX: Added id DESC as tiebreaker in ORDER BY to ensure consistent ordering
 *        when multiple notifications have the same created_at timestamp
 */
include 'connection.php';
header('Content-Type: application/json');
date_default_timezone_set('Asia/Jakarta');

// CRITICAL: Set MySQL session timezone to ensure consistent timestamps
// This ensures NOW() and CURRENT_TIMESTAMP in DB queries use Jakarta time (UTC+7)
if ($connect instanceof mysqli && !$connect->connect_error) {
    $connect->query("SET SESSION time_zone = '+07:00'");
}

// Accept both POST (normal API) and GET (manual browser/debug) requests
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
if (!in_array($method, ['POST', 'GET'])) {
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit();
}

// Support id_pengguna via POST or GET for ease of debugging in a browser
$id_pengguna_input = null;
$created_after = null;

if ($method === 'POST') {
    $id_pengguna_input = $_POST['id_pengguna'] ?? null;
    $created_after = $_POST['created_after'] ?? null;
} else {
    // GET
    $id_pengguna_input = $_GET['id_pengguna'] ?? null;
    $created_after = $_GET['created_after'] ?? null;
}

// Ensure numeric id_pengguna for safe binding
$id_pengguna = intval($id_pengguna_input ?? 0);
if ($id_pengguna <= 0) {
    echo json_encode(['success' => false, 'message' => 'id_pengguna dibutuhkan dan harus numerik (POST/GET param id_pengguna)']);
    exit();
}

try {
    $list = [];

    // Query 1: user notifications
    // FIX: ORDER BY created_at DESC, id DESC
    // Tambah "id DESC" sebagai tiebreaker supaya notifikasi dengan
    // created_at yang sama persis tetap urut dari ID terbesar (terbaru) ke terkecil
    $sql = "SELECT id, id_pengguna, type, title, message, data, read_status, created_at 
            FROM notifikasi WHERE id_pengguna = ?";
    $params = [$id_pengguna];
    $types = 'i';
    if ($created_after) {
        $sql .= " AND created_at > ?";
        $params[] = $created_after;
        $types .= 's';
    }
    $sql .= " ORDER BY created_at DESC, id DESC LIMIT 200";

    $stmt = $connect->prepare($sql);
    if (!$stmt) throw new Exception('Prepare failed: ' . $connect->error);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $res = $stmt->get_result();
    while ($row = $res->fetch_assoc()) {
        @file_put_contents(__DIR__ . '/api_debug.log', date('c') . " [get_notifications] row id={$row['id']} user={$id_pengguna} type={$row['type']} title={$row['title']} created_at={$row['created_at']}\n", FILE_APPEND);
        $list[] = $row;
    }
    $stmt->close();

    // Query 2: Get unread count
    $unreadStmt = $connect->prepare("SELECT COUNT(*) as unread_count FROM notifikasi WHERE id_pengguna = ? AND read_status = 0");
    $unreadStmt->bind_param('i', $id_pengguna);
    $unreadStmt->execute();
    $unreadResult = $unreadStmt->get_result();
    $unreadRow = $unreadResult->fetch_assoc();
    $unreadCount = (int)$unreadRow['unread_count'];
    $unreadStmt->close();

    $result = [];
    foreach ($list as $row) {
        $title_l = mb_strtolower($row['title'] ?? '');
        $msg_l = mb_strtolower($row['message'] ?? '');
        if (strpos($title_l, 'cashback') !== false || strpos($msg_l, 'cashback') !== false) continue;

        @file_put_contents(__DIR__ . '/api_debug.log', date('c') . " [get_notif_loop] id={$row['id']} type={$row['type']} title={$row['title']} user={$id_pengguna}\n", FILE_APPEND);
        $type = trim($row['type'] ?? '');
        if ($type === 'mulai_nabung') $type = 'tabungan';
        if (in_array($type, ['withdrawal_pending','withdrawal_approved','withdrawal_rejected'])) $type = 'tabungan';
        // Keep simpanan_wajib and simpanan_pokok as-is - do NOT transform them
        if ($type === '') {
            if (strpos($title_l, 'setoran') !== false || strpos($title_l, 'pencairan') !== false) {
                $type = 'tabungan';
            } else {
                $type = 'transaksi';
            }
        }
        $data_parsed = $row['data'] ? json_decode($row['data'], true) : [];
        if (!is_array($data_parsed)) $data_parsed = [];
        $result[] = [
            'id'         => (int)$row['id'],
            'type'       => $type,
            'title'      => $row['title'],
            'message'    => $row['message'],
            'data'       => !empty($data_parsed) ? $data_parsed : null,
            'read'       => (bool)$row['read_status'],
            'created_at' => $row['created_at'],
        ];
    }

    @file_put_contents(__DIR__ . '/api_debug.log', date('c') . " [get_notif_result] total=" . count($result) . " user={$id_pengguna}\n", FILE_APPEND);
    echo json_encode([
        'success'     => true,
        'data'        => $result,
        'unread_count' => $unreadCount,
        'timestamp'   => date('c'),
        'server_time' => date('Y-m-d H:i:s'),
    ]);
} catch (Exception $e) {
    error_log('get_notifications.php error: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Terjadi kesalahan pada server']);
}
?>