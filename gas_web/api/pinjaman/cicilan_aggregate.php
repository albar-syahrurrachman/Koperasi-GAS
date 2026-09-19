<?php
// api/pinjaman/cicilan_aggregate.php
// Aggregate cicilan progress per loan in one request

declare(strict_types=1);

ini_set('display_errors', '0');
error_reporting(0);
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../../config/database.php';

if (!isset($con) || !($con instanceof mysqli)) {
    http_response_code(500);
    echo json_encode(['status' => false, 'message' => 'Server database belum terkonfigurasi.']);
    exit;
}

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function get_bearer_token_from_request_agg()
{
    if (function_exists('getallheaders')) {
        $hdrs = getallheaders();
        $ah = $hdrs['Authorization'] ?? ($hdrs['authorization'] ?? null);
        if ($ah && preg_match('/Bearer\s+(.+)/i', $ah, $m)) return trim($m[1]);
    }
    $ah = $_SERVER['HTTP_AUTHORIZATION'] ?? ($_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? null);
    if ($ah && preg_match('/Bearer\s+(.+)/i', $ah, $m)) return trim($m[1]);
    if (function_exists('apache_request_headers')) {
        $hdrs = apache_request_headers();
        $ah = $hdrs['Authorization'] ?? ($hdrs['authorization'] ?? null);
        if ($ah && preg_match('/Bearer\s+(.+)/i', $ah, $m)) return trim($m[1]);
    }
    return null;
}

$auth_user_id = null;
if (isset($_SESSION['id_user']) && is_numeric($_SESSION['id_user'])) {
    $auth_user_id = (int)$_SESSION['id_user'];
}

if ($auth_user_id === null) {
    $token = get_bearer_token_from_request_agg();
    if (!empty($token)) {
        $stmt = mysqli_prepare($con, "SELECT id FROM pengguna WHERE api_token = ? LIMIT 1");
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, 's', $token);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_bind_result($stmt, $uid);
            mysqli_stmt_fetch($stmt);
            mysqli_stmt_close($stmt);
            if (!empty($uid)) {
                $auth_user_id = (int)$uid;
            }
        }
    }
}

if ($auth_user_id === null || $auth_user_id <= 0) {
    http_response_code(401);
    echo json_encode(['status' => false, 'message' => 'Autentikasi diperlukan.']);
    exit;
}

$jenis = isset($_REQUEST['jenis']) ? strtolower(trim((string)$_REQUEST['jenis'])) : 'biasa';
if (!in_array($jenis, ['biasa', 'kredit'], true)) {
    http_response_code(400);
    echo json_encode(['status' => false, 'message' => 'Parameter jenis tidak valid. Gunakan biasa atau kredit.']);
    exit;
}

$fkCol = $jenis === 'kredit' ? 'pinjaman_kredit_id' : 'pinjaman_biasa_id';

// Ensure cicilan_pembayaran and fk column exist
$tblCheck = mysqli_query($con, "SELECT COUNT(*) AS cnt FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'cicilan_pembayaran'");
$tblRow = $tblCheck ? mysqli_fetch_assoc($tblCheck) : null;
if (!$tblRow || (int)($tblRow['cnt'] ?? 0) === 0) {
    echo json_encode(['status' => true, 'jenis' => $jenis, 'data' => []]);
    exit;
}

$colCheckSql = "SELECT COUNT(*) AS cnt FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'cicilan_pembayaran' AND column_name = ?";
$colStmt = mysqli_prepare($con, $colCheckSql);
if (!$colStmt) {
    http_response_code(500);
    echo json_encode(['status' => false, 'message' => 'Gagal validasi kolom cicilan.']);
    exit;
}
mysqli_stmt_bind_param($colStmt, 's', $fkCol);
mysqli_stmt_execute($colStmt);
$colRes = mysqli_stmt_get_result($colStmt);
$colRow = $colRes ? mysqli_fetch_assoc($colRes) : null;
mysqli_stmt_close($colStmt);
if (!$colRow || (int)($colRow['cnt'] ?? 0) === 0) {
    echo json_encode(['status' => true, 'jenis' => $jenis, 'data' => []]);
    exit;
}

$sql = "SELECT
            $fkCol AS loan_id,
            COUNT(*) AS cicilan_total,
            SUM(CASE WHEN LOWER(COALESCE(status,'')) IN ('paid','lunas','success','berhasil') THEN 1 ELSE 0 END) AS cicilan_dibayar
        FROM cicilan_pembayaran
        WHERE id_pengguna = ? AND $fkCol IS NOT NULL AND $fkCol > 0
        GROUP BY $fkCol";

$stmt = mysqli_prepare($con, $sql);
if (!$stmt) {
    http_response_code(500);
    echo json_encode(['status' => false, 'message' => 'Gagal mengambil aggregate cicilan.']);
    exit;
}

$uid = $auth_user_id;
mysqli_stmt_bind_param($stmt, 'i', $uid);
if (!mysqli_stmt_execute($stmt)) {
    $err = mysqli_stmt_error($stmt);
    mysqli_stmt_close($stmt);
    http_response_code(500);
    echo json_encode(['status' => false, 'message' => 'Gagal eksekusi aggregate cicilan.', 'error' => $err]);
    exit;
}

$res = mysqli_stmt_get_result($stmt);
$rows = [];
if ($res) {
    while ($r = mysqli_fetch_assoc($res)) {
        $rows[] = [
            'loan_id' => (int)($r['loan_id'] ?? 0),
            'cicilan_total' => (int)($r['cicilan_total'] ?? 0),
            'cicilan_dibayar' => (int)($r['cicilan_dibayar'] ?? 0),
        ];
    }
    mysqli_free_result($res);
}
mysqli_stmt_close($stmt);

echo json_encode([
    'status' => true,
    'jenis' => $jenis,
    'data' => $rows,
]);
exit;
