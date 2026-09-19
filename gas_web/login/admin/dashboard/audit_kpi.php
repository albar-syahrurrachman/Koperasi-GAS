<?php
// Admin KPI audit endpoint.
// Purpose: compare dashboard helper outputs with raw table counts/sums
// to detect duplicate-source risk and data drift.

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, proxy-revalidate');

// Keep diagnostics available to avoid blank HTTP 500 in production.
error_reporting(E_ALL);
ini_set('display_errors', '0');

register_shutdown_function(function () {
    $fatal = error_get_last();
    if ($fatal && in_array($fatal['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) {
        if (!headers_sent()) {
            http_response_code(500);
        }
        echo json_encode([
            'success' => false,
            'phase' => 'shutdown',
            'fatal' => $fatal,
        ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    }
});

set_exception_handler(function ($e) {
    if (!headers_sent()) {
        http_response_code(500);
    }
    echo json_encode([
        'success' => false,
        'phase' => 'exception',
        'message' => $e->getMessage(),
        'file' => $e->getFile(),
        'line' => $e->getLine(),
    ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit;
});

$adminMiddlewarePath = __DIR__ . '/../../middleware/AdminMiddleware.php';
if (file_exists($adminMiddlewarePath)) {
    require_once $adminMiddlewarePath;
    if (class_exists('AdminMiddleware')) {
        AdminMiddleware::handle();
    }
}

if (!isset($con)) {
    $configPath = __DIR__ . '/../../koneksi/config.php';
    if (file_exists($configPath)) {
        include $configPath;
    }
}

if (!isset($con) || !($con instanceof mysqli)) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'phase' => 'bootstrap',
        'message' => 'Database connection is not available in $con',
    ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit;
}

$helpersPath = __DIR__ . '/../../dashboard_helpers.php';
if (!file_exists($helpersPath)) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'phase' => 'bootstrap',
        'message' => 'dashboard_helpers.php not found',
        'expected_path' => $helpersPath,
    ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit;
}
require_once $helpersPath;

function table_exists_local($con, $table)
{
    if (!($con instanceof mysqli)) {
        return false;
    }
    $escaped = $con->real_escape_string($table);
    $res = $con->query("SHOW TABLES LIKE '{$escaped}'");
    return $res && $res->num_rows > 0;
}

function scalar_local($con, $sql, $field)
{
    if (!($con instanceof mysqli)) {
        return 0;
    }
    $res = $con->query($sql);
    if (!$res) {
        return 0;
    }
    $row = $res->fetch_assoc();
    return $row[$field] ?? 0;
}

$kpis = dashboard_collect_kpis($con);
$summary = dashboard_transaction_summary($con);
$components = function_exists('dashboard_total_koperasi_components')
    ? dashboard_total_koperasi_components($con)
    : [];

$approvedCount = 0;
$nonPendingCount = 0;

if (table_exists_local($con, 'pengguna')) {
    if (dashboard_column_exists($con, 'pengguna', 'status_akun')) {
        $approvedCount = (int)scalar_local($con, "SELECT COUNT(*) AS v FROM pengguna WHERE LOWER(status_akun) = 'approved'", 'v');
        $nonPendingCount = (int)scalar_local($con, "SELECT COUNT(*) AS v FROM pengguna WHERE LOWER(status_akun) != 'pending'", 'v');
    } elseif (dashboard_column_exists($con, 'pengguna', 'status')) {
        $approvedCount = (int)scalar_local($con, "SELECT COUNT(*) AS v FROM pengguna WHERE LOWER(status) = 'aktif'", 'v');
        $nonPendingCount = (int)scalar_local($con, "SELECT COUNT(*) AS v FROM pengguna WHERE LOWER(status) != 'pending'", 'v');
    } else {
        $approvedCount = (int)scalar_local($con, "SELECT COUNT(*) AS v FROM pengguna", 'v');
        $nonPendingCount = $approvedCount;
    }
}

$raw = [
    'pengguna' => [
        'approved_count' => $approvedCount,
        'non_pending_count' => $nonPendingCount,
    ],
    'transactions_count_by_table' => [],
    'pending_count_by_table' => [],
    'pending_sum_by_table' => [],
];

$txnTables = ['transaksi', 't_masuk', 't_keluar', 't_transfer', 'tabungan', 'tabungan_masuk', 'tabungan_keluar', 'transfer'];
foreach ($txnTables as $t) {
    if (!table_exists_local($con, $t)) {
        continue;
    }
    $raw['transactions_count_by_table'][$t] = (int)scalar_local($con, "SELECT COUNT(*) AS v FROM `{$t}`", 'v');
}

$pendingStates = "'pending','menunggu_admin','menunggu_penyerahan','menunggu','waiting'";
$pendingCandidates = ['mulai_nabung', 'pending_transactions', 'pending_transaksi', 'tabungan_masuk', 't_masuk', 'tabungan'];

foreach ($pendingCandidates as $t) {
    if (!table_exists_local($con, $t)) {
        continue;
    }

    $statusCol = null;
    foreach (['status', 'state', 'approval_status'] as $c) {
        if (dashboard_column_exists($con, $t, $c)) {
            $statusCol = $c;
            break;
        }
    }

    $amountCol = null;
    foreach (['nominal', 'jumlah', 'amount', 'total'] as $c) {
        if (dashboard_column_exists($con, $t, $c)) {
            $amountCol = $c;
            break;
        }
    }

    $whereParts = [];
    if ($statusCol) {
        $whereParts[] = "LOWER(`{$statusCol}`) IN ({$pendingStates})";
    }
    if ($t === 'tabungan' && dashboard_column_exists($con, $t, 'jenis')) {
        $whereParts[] = "`jenis` = 'masuk'";
    }

    if (empty($whereParts)) {
        continue;
    }

    $whereSql = implode(' AND ', $whereParts);
    $raw['pending_count_by_table'][$t] = (int)scalar_local($con, "SELECT COUNT(*) AS v FROM `{$t}` WHERE {$whereSql}", 'v');

    if ($amountCol) {
        $raw['pending_sum_by_table'][$t] = (float)scalar_local($con, "SELECT COALESCE(SUM(`{$amountCol}`),0) AS v FROM `{$t}` WHERE {$whereSql}", 'v');
    }
}

echo json_encode([
    'server_time' => date('c'),
    'dashboard_kpis' => $kpis,
    'dashboard_transaction_summary' => $summary,
    'dashboard_balance_components' => $components,
    'raw_audit' => $raw,
    'notes' => [
        'dashboard helpers now use single-primary-source logic to reduce duplicate counting',
        'compare dashboard_kpis with raw_audit to detect schema drift or duplicated writes',
    ],
], JSON_UNESCAPED_UNICODE | JSON_NUMERIC_CHECK | JSON_PRETTY_PRINT);

exit;
