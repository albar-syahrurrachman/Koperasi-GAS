<?php
// api/pinjaman/submit.php
// Endpoint untuk submit pengajuan pinjaman

declare(strict_types=1);

// Debug / error reporting
// Disable display of errors to avoid corrupting JSON responses in production/testing
ini_set('display_errors', '0');
ini_set('display_startup_errors', '0');
error_reporting(0);

// Response JSON
header('Content-Type: application/json; charset=utf-8');
// Ensure basic CORS headers are present as early as possible so browser clients
// (Flutter web / JS) will not fail with opaque "Failed to fetch" errors when
// something goes wrong later in the script.
$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
if ($origin) {
    header('Access-Control-Allow-Origin: ' . $origin);
    header('Access-Control-Allow-Credentials: true');
} else {
    header('Access-Control-Allow-Origin: *');
}
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With, Accept');

// Start output buffering to capture any accidental HTML or warnings
ob_start();

// Log request headers and raw body for debugging (non-sensitive, local)
$logPath = __DIR__ . '/debug.log';
$rawBody = file_get_contents('php://input');
$headersToLog = [];
if (function_exists('getallheaders')) {
    $h = getallheaders();
    if (is_array($h)) {
        foreach ($h as $k => $v) {
            if (strtolower($k) === 'authorization') continue; // skip tokens
            $headersToLog[$k] = $v;
        }
    }
}
@file_put_contents($logPath, date('Y-m-d H:i:s') . " REQ headers: " . json_encode($headersToLog) . " body: " . substr($rawBody,0,2000) . "\n", FILE_APPEND | LOCK_EX);

// Helper to emit a clean JSON error and log captured output
function emit_json_error_and_exit($code, $message, $logPath, $extra = null) {
    // Capture any buffered output (like HTML or warnings)
    $captured = trim((string)ob_get_clean());
    if ($captured !== '') {
        @file_put_contents($logPath, date('Y-m-d H:i:s') . " CAPTURED OUTPUT:\n" . substr($captured,0,4000) . "\n", FILE_APPEND | LOCK_EX);
    }

    // Ensure CORS headers are present even on errors so browser won't block the response
    $origin = $_SERVER['HTTP_ORIGIN'] ?? '';
    if ($origin) {
        header('Access-Control-Allow-Origin: ' . $origin);
        header('Access-Control-Allow-Credentials: true');
    } else {
        header('Access-Control-Allow-Origin: *');
    }
    header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With, Accept');
    header('Access-Control-Allow-Methods: POST, OPTIONS');

    $payload = ['status' => false, 'message' => $message];
    if ($extra) $payload['detail'] = $extra;

    header('Content-Type: application/json; charset=utf-8', true, $code);
    echo json_encode($payload);
    exit;
}

// Main execution wrapped in try/catch
try {


// CORS untuk testing — echo incoming Origin to satisfy browsers and allow common headers
$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
if ($origin) {
    header('Access-Control-Allow-Origin: ' . $origin);
    header('Access-Control-Allow-Credentials: true');
} else {
    header('Access-Control-Allow-Origin: *');
}
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With, Accept');

// Handle preflight and log it for debugging
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') {
    @file_put_contents($logPath, date('Y-m-d H:i:s') . " PRELIGHT OPTIONS from origin: " . ($origin ?: 'none') . " headers: " . json_encode(getallheaders()) . "\n", FILE_APPEND | LOCK_EX);
    http_response_code(204);
    exit;
} 

// Non-POST request
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    http_response_code(405);
    echo json_encode([
        'status' => false,
        'message' => 'Gagal mengajukan pinjaman',
        'error' => 'Method Not Allowed. Gunakan POST.'
    ]);
    exit;
}

// Include DB
require_once __DIR__ . '/../../config/db.php';

function _table_exists(mysqli $con, string $table): bool {
    $safe = mysqli_real_escape_string($con, $table);
    $q = mysqli_query($con, "SELECT COUNT(*) AS c FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = '{$safe}'");
    if (!$q) return false;
    $r = mysqli_fetch_assoc($q);
    mysqli_free_result($q);
    return isset($r['c']) && (int)$r['c'] > 0;
}

function _pick_existing_column(mysqli $con, string $table, array $candidates): ?string {
    $safeTable = mysqli_real_escape_string($con, $table);
    foreach ($candidates as $col) {
        $safeCol = mysqli_real_escape_string($con, $col);
        $q = mysqli_query($con, "SELECT COUNT(*) AS c FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = '{$safeTable}' AND COLUMN_NAME = '{$safeCol}'");
        if (!$q) continue;
        $r = mysqli_fetch_assoc($q);
        mysqli_free_result($q);
        if (isset($r['c']) && (int)$r['c'] > 0) return $col;
    }
    return null;
}

function _column_exists(mysqli $con, string $table, string $column): bool {
    return _pick_existing_column($con, $table, [$column]) !== null;
}

function _resolve_biasa_table(mysqli $con): ?string {
    foreach (['pinjaman_biasa', 'pinjaman'] as $candidate) {
        if (_table_exists($con, $candidate)) return $candidate;
    }
    return null;
}

function _get_cicilan_progress_by_loan(mysqli $con, int $userId, string $loanType): array {
    if ($userId <= 0 || !_table_exists($con, 'cicilan_pembayaran')) return [];

    $fkCol = $loanType === 'kredit' ? 'pinjaman_kredit_id' : 'pinjaman_biasa_id';
    if (!_column_exists($con, 'cicilan_pembayaran', $fkCol)) return [];

    $hasStatus = _column_exists($con, 'cicilan_pembayaran', 'status');
    $hasPaidAt = _column_exists($con, 'cicilan_pembayaran', 'tanggal_pembayaran');
    $hasKeterangan = _column_exists($con, 'cicilan_pembayaran', 'keterangan');

    $paidConditions = [];
    if ($hasStatus) {
        $paidConditions[] = "LOWER(COALESCE(NULLIF(TRIM(status), ''), '')) IN ('paid','lunas','dibayar','success','berhasil','approved','disetujui')";
    }
    if ($hasPaidAt) {
        $paidConditions[] = "NULLIF(TRIM(COALESCE(tanggal_pembayaran, '')), '') IS NOT NULL";
    }
    if ($hasKeterangan) {
        $paidConditions[] = "UPPER(COALESCE(keterangan, '')) LIKE '%[CASH_CONFIRMED]%'";
        $paidConditions[] = "UPPER(COALESCE(keterangan, '')) LIKE '%[CASH_CONFIRMED AT%'";
        $paidConditions[] = "UPPER(COALESCE(keterangan, '')) LIKE '%[MANUAL_PAID]%'";
        $paidConditions[] = "UPPER(COALESCE(keterangan, '')) LIKE '%[CASH_PAID]%'";
        $paidConditions[] = "UPPER(COALESCE(keterangan, '')) LIKE '%[SALDO_PAID%'";
        $paidConditions[] = "UPPER(COALESCE(keterangan, '')) LIKE '%[PEMBAYARAN_PINJAMAN]%'";
    }

    $paidCase = '0';
    if (!empty($paidConditions)) {
        $paidCase = 'CASE WHEN ' . implode(' OR ', $paidConditions) . ' THEN 1 ELSE 0 END';
    }

    $sql = "SELECT {$fkCol} AS loan_id, COUNT(*) AS total_cicilan, SUM({$paidCase}) AS paid_cicilan\n"
         . "FROM cicilan_pembayaran\n"
         . "WHERE {$fkCol} IS NOT NULL AND {$fkCol} > 0\n"
         . "GROUP BY {$fkCol}";

    $stmt = mysqli_prepare($con, $sql);
    if (!$stmt) return [];
    if (!mysqli_stmt_execute($stmt)) {
        mysqli_stmt_close($stmt);
        return [];
    }

    $res = mysqli_stmt_get_result($stmt);
    $map = [];
    while ($res && ($row = mysqli_fetch_assoc($res))) {
        $loanId = (int)($row['loan_id'] ?? 0);
        if ($loanId <= 0) continue;
        $map[$loanId] = [
            'total' => (int)($row['total_cicilan'] ?? 0),
            'paid' => (int)($row['paid_cicilan'] ?? 0),
        ];
    }
    if ($res) mysqli_free_result($res);
    mysqli_stmt_close($stmt);

    return $map;
}

function _count_active_loan_rows(mysqli $con, string $table, int $userId, string $loanType): int {
    if ($userId <= 0 || !_table_exists($con, $table)) return 0;

    $userCol = _pick_existing_column($con, $table, ['id_pengguna', 'pengguna_id', 'id_user', 'user_id']);
    if ($userCol === null) return 0;

    $statusCol = _pick_existing_column($con, $table, ['status', 'status_pinjaman', 'state']);
    $idCol = _pick_existing_column($con, $table, ['id', 'id_pinjaman', 'id_pinjaman_biasa', 'id_pinjaman_kredit']);

    $selectStatus = $statusCol !== null ? "`" . str_replace('`', '', $statusCol) . "` AS loan_status" : "'' AS loan_status";
    $selectId = $idCol !== null ? "`" . str_replace('`', '', $idCol) . "` AS loan_id" : "0 AS loan_id";

    $sql = "SELECT {$selectId}, {$selectStatus} FROM `" . str_replace('`', '', $table) . "` WHERE `" . str_replace('`', '', $userCol) . "` = ?";

    $stmt = mysqli_prepare($con, $sql);
    if (!$stmt) return 0;
    mysqli_stmt_bind_param($stmt, 'i', $userId);
    if (!mysqli_stmt_execute($stmt)) {
        mysqli_stmt_close($stmt);
        return 0;
    }

    $res = mysqli_stmt_get_result($stmt);
    if (!$res) {
        mysqli_stmt_close($stmt);
        return 0;
    }

    $progressByLoanId = _get_cicilan_progress_by_loan($con, $userId, $loanType);
    $count = 0;

    while ($row = mysqli_fetch_assoc($res)) {
        $status = strtolower(trim((string)($row['loan_status'] ?? '')));
        $isActive = ($status === 'approved' || $status === 'berjalan');
        if (!$isActive) {
            continue;
        }

        $loanId = (int)($row['loan_id'] ?? 0);
        $progress = $loanId > 0 ? ($progressByLoanId[$loanId] ?? null) : null;
        $totalCicilan = (int)($progress['total'] ?? 0);
        $cicilanDibayar = (int)($progress['paid'] ?? 0);
        if ($totalCicilan > 0 && $cicilanDibayar > $totalCicilan) {
            $cicilanDibayar = $totalCicilan;
        }

        $isLunasByProgress = $totalCicilan > 0 && $cicilanDibayar >= $totalCicilan;
        if ($isLunasByProgress) {
            continue;
        }

        $count++;
    }

    mysqli_free_result($res);
    mysqli_stmt_close($stmt);

    return $count;
}

function _reapply_cooldown_remaining_seconds(mysqli $con, string $table, int $userId, int $cooldownHours = 12): int {
    if ($userId <= 0 || !_table_exists($con, $table)) return 0;

    $userCol   = _pick_existing_column($con, $table, ['id_pengguna', 'pengguna_id', 'id_user', 'user_id']);
    $statusCol = _pick_existing_column($con, $table, ['status', 'status_pinjaman', 'state']);
    $dateCol   = _pick_existing_column($con, $table, ['created_at', 'tanggal_pengajuan', 'tanggal', 'date', 'updated_at']);

    if ($userCol === null || $statusCol === null || $dateCol === null) return 0;

    $t  = str_replace('`', '', $table);
    $uc = str_replace('`', '', $userCol);
    $sc = str_replace('`', '', $statusCol);
    $dc = str_replace('`', '', $dateCol);

    $sqlRej = "SELECT MAX(`{$dc}`) AS last_rejected_at
               FROM `{$t}`
               WHERE `{$uc}` = ?
                 AND LOWER(COALESCE(`{$sc}`, '')) IN ('rejected', 'ditolak')";
    $stmtRej = mysqli_prepare($con, $sqlRej);
    if (!$stmtRej) return 0;
    mysqli_stmt_bind_param($stmtRej, 'i', $userId);
    if (!mysqli_stmt_execute($stmtRej)) { mysqli_stmt_close($stmtRej); return 0; }
    $resRej = mysqli_stmt_get_result($stmtRej);
    $lastRejectedAt = null;
    if ($resRej && ($rowRej = mysqli_fetch_assoc($resRej))) {
        $lastRejectedAt = $rowRej['last_rejected_at'] ?? null;
        mysqli_free_result($resRej);
    }
    mysqli_stmt_close($stmtRej);

    if (empty($lastRejectedAt)) return 0;

    $sqlNewer = "SELECT COUNT(*) AS cnt
                 FROM `{$t}`
                 WHERE `{$uc}` = ?
                   AND LOWER(COALESCE(`{$sc}`, '')) NOT IN ('rejected', 'ditolak')
                   AND `{$dc}` > ?";
    $stmtNewer = mysqli_prepare($con, $sqlNewer);
    if (!$stmtNewer) return 0;
    mysqli_stmt_bind_param($stmtNewer, 'is', $userId, $lastRejectedAt);
    if (!mysqli_stmt_execute($stmtNewer)) { mysqli_stmt_close($stmtNewer); return 0; }
    $resNewer = mysqli_stmt_get_result($stmtNewer);
    $newerCount = 0;
    if ($resNewer && ($rowNewer = mysqli_fetch_assoc($resNewer))) {
        $newerCount = (int)($rowNewer['cnt'] ?? 0);
        mysqli_free_result($resNewer);
    }
    mysqli_stmt_close($stmtNewer);

    if ($newerCount > 0) return 0;

    $sqlRemaining = "SELECT (UNIX_TIMESTAMP(DATE_ADD(?, INTERVAL ? HOUR)) - UNIX_TIMESTAMP(NOW())) AS remaining";
    $stmtRem = mysqli_prepare($con, $sqlRemaining);
    if (!$stmtRem) return 0;
    mysqli_stmt_bind_param($stmtRem, 'si', $lastRejectedAt, $cooldownHours);
    if (!mysqli_stmt_execute($stmtRem)) { mysqli_stmt_close($stmtRem); return 0; }
    $resRem = mysqli_stmt_get_result($stmtRem);
    $remaining = 0;
    if ($resRem && ($rowRem = mysqli_fetch_assoc($resRem))) {
        $remaining = (int)($rowRem['remaining'] ?? 0);
        mysqli_free_result($resRem);
    }
    mysqli_stmt_close($stmtRem);

    return max(0, $remaining);
}

function _format_remaining_time_hm(int $seconds): string {
    $seconds = max(0, $seconds);
    $hours = intdiv($seconds, 3600);
    $minutes = intdiv($seconds % 3600, 60);
    if ($hours > 0) return $hours . ' jam ' . $minutes . ' menit';
    return max(1, $minutes) . ' menit';
}

// Baca input JSON atau form-data
$input = $_POST;
$contentType = $_SERVER['CONTENT_TYPE'] ?? $_SERVER['HTTP_CONTENT_TYPE'] ?? '';
if (empty($input) && stripos((string)$contentType, 'application/json') !== false) {
    $raw = file_get_contents('php://input');
    $decoded = json_decode($raw, true);
    if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
        $input = $decoded;
    } else {
        http_response_code(400);
        echo json_encode([
            'status' => false,
            'message' => 'Gagal mengajukan pinjaman',
            'error' => 'JSON tidak valid'
        ]);
        exit;
    }
}

// Debug log
file_put_contents(__DIR__ . '/debug.log', "[" . date('Y-m-d H:i:s') . "] INPUT: " . var_export($input, true) . "\n", FILE_APPEND);
file_put_contents(__DIR__ . '/debug.log', "[" . date('Y-m-d H:i:s') . "] DB CON: " . var_export($con, true) . "\n", FILE_APPEND);

// Ambil parameter
$id_pengguna = $input['id_pengguna'] ?? null;
$jumlah_pinjaman = $input['jumlah_pinjaman'] ?? null;

// Validasi
if ($id_pengguna === null || !is_numeric($id_pengguna) || (int)$id_pengguna <= 0) {
    http_response_code(400);
    echo json_encode([
        'status' => false,
        'message' => 'Gagal mengajukan pinjaman',
        'error' => 'Parameter id_pengguna wajib dan harus angka.'
    ]);
    exit;
}

if ($jumlah_pinjaman === null || !is_numeric($jumlah_pinjaman) || (float)$jumlah_pinjaman <= 0) {
    http_response_code(400);
    echo json_encode([
        'status' => false,
        'message' => 'Gagal mengajukan pinjaman',
        'error' => 'Parameter jumlah_pinjaman wajib dan harus > 0.'
    ]);
    exit;
}

// Enforce minimum loan amount for 'pinjaman biasa' to avoid client-side bypass
if ((float)$jumlah_pinjaman < 500000.0) {
    http_response_code(400);
    echo json_encode([
        'status' => false,
        'message' => 'Gagal mengajukan pinjaman',
        'error' => 'Nominal minimal pinjaman Rp 500.000'
    ]);
    exit;
}

$id_pengguna = (int)$id_pengguna;
$jumlah_val = (float)$jumlah_pinjaman;

// Detect which table to use: prefer 'pinjaman', then 'pinjaman_biasa', then any table like 'pinjaman%'
$escapedTable = null;
$tableCandidates = ['pinjaman', 'pinjaman_biasa'];
foreach ($tableCandidates as $t) {
    $chk = mysqli_query($con, "SELECT COUNT(*) AS c FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = '$t'");
    if ($chk) {
        $rchk = mysqli_fetch_assoc($chk);
        mysqli_free_result($chk);
        if (isset($rchk['c']) && (int)$rchk['c'] > 0) {
            $escapedTable = $t;
            break;
        }
    }
}
if ($escapedTable === null) {
    $r = mysqli_query($con, "SELECT TABLE_NAME FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME LIKE 'pinjaman%' LIMIT 1");
    if ($r && $rw = mysqli_fetch_assoc($r)) {
        $escapedTable = $rw['TABLE_NAME'];
        mysqli_free_result($r);
    }
}

$biasaTable = _resolve_biasa_table($con);
$activeBiasa = $biasaTable ? _count_active_loan_rows($con, $biasaTable, $id_pengguna, 'biasa') : 0;
$activeKredit = _count_active_loan_rows($con, 'pinjaman_kredit', $id_pengguna, 'kredit');

if ($activeBiasa > 0 && $activeKredit > 0) {
    http_response_code(409);
    echo json_encode([
        'status' => false,
        'message' => 'Anda masih memiliki pinjaman biasa dan pinjaman kredit yang aktif. Silakan lunasi terlebih dahulu sebelum mengajukan pinjaman baru.',
        'error' => 'Kedua jenis pinjaman masih aktif.'
    ]);
    exit;
}

if ($activeBiasa > 0) {
    http_response_code(409);
    echo json_encode([
        'status' => false,
        'message' => 'Anda masih memiliki pinjaman biasa yang belum lunas. Silakan lunasi terlebih dahulu sebelum mengajukan pinjaman biasa baru.',
        'error' => 'Pinjaman biasa aktif masih ada.'
    ]);
    exit;
}

$targetTableForCooldown = $biasaTable ?? $escapedTable;
$remainingCooldown = $targetTableForCooldown ? _reapply_cooldown_remaining_seconds($con, $targetTableForCooldown, $id_pengguna, 12) : 0;
if ($remainingCooldown > 0) {
    http_response_code(429);
    echo json_encode([
        'status' => false,
        'cooldown' => true,
        'retry_after_seconds' => $remainingCooldown,
        'message' => 'Pengajuan pinjaman sebelumnya ditolak. Silakan ajukan kembali setelah ' . _format_remaining_time_hm($remainingCooldown) . '.',
        'error' => 'Mohon tunggu 12 jam setelah penolakan terakhir untuk mencegah spam pengajuan.'
    ]);
    exit;
}
if ($escapedTable === null) {
    http_response_code(500);
    echo json_encode([
        'status' => false,
        'message' => 'Gagal mengajukan pinjaman',
        'error' => 'Tabel pinjaman tidak ditemukan pada database.'
    ]);
    exit;
}

$tableQuoted = '`' . str_replace('`', '', $escapedTable) . '`';
@file_put_contents(__DIR__ . '/debug.log', date('Y-m-d H:i:s') . " USING TABLE: $escapedTable\n", FILE_APPEND | LOCK_EX);

// === Ambil parameter tambahan ===
$tenor_val = isset($input['tenor']) && is_numeric($input['tenor']) ? (int)$input['tenor'] : 0;
$tujuan_val = isset($input['tujuan_penggunaan']) ? trim((string)$input['tujuan_penggunaan']) : '';

// [PERUBAHAN 1] Ambil metode pencairan pinjaman
$metode_val = isset($input['metode']) && in_array($input['metode'], ['tunai_kantor', 'saldo_bebas'])
    ? $input['metode']
    : 'tunai_kantor'; // default tunai_kantor jika tidak dikirim

if ($tenor_val <= 0) {
    http_response_code(400);
    echo json_encode([
        'status' => false,
        'message' => 'Gagal mengajukan pinjaman',
        'error' => 'Tenor harus lebih besar dari 0 (bulan).'
    ]);
    exit;
}

$total_int = (int)floor($jumlah_val);
if ($total_int <= 0) {
    http_response_code(400);
    echo json_encode([
        'status' => false,
        'message' => 'Gagal mengajukan pinjaman',
        'error' => 'Jumlah pinjaman harus lebih besar dari 0.'
    ]);
    exit;
}
$base = intdiv($total_int, $tenor_val);
if ($base < 0) $base = 0;
$cicilan_val = (int)$base;

$has_cicilan_col = false;
$chk = mysqli_query($con, "SELECT COUNT(*) AS c FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = '" . mysqli_real_escape_string($con, $escapedTable) . "' AND COLUMN_NAME = 'cicilan_per_bulan'");
if ($chk) {
    $row_chk = mysqli_fetch_assoc($chk);
    if (isset($row_chk['c']) && (int)$row_chk['c'] > 0) $has_cicilan_col = true;
    mysqli_free_result($chk);
}

if (!$has_cicilan_col && $escapedTable === 'pinjaman_biasa') {
    $alterSql = "ALTER TABLE `" . mysqli_real_escape_string($con, $escapedTable) . "` ADD COLUMN `cicilan_per_bulan` BIGINT UNSIGNED NOT NULL DEFAULT 0";
    if (mysqli_query($con, $alterSql)) {
        @file_put_contents($logPath, date('Y-m-d H:i:s') . " INFO: Added cicilan_per_bulan column to $escapedTable\n", FILE_APPEND | LOCK_EX);
        $has_cicilan_col = true;
    } else {
        @file_put_contents($logPath, date('Y-m-d H:i:s') . " WARN: Failed to add cicilan_per_bulan to $escapedTable: " . mysqli_error($con) . "\n", FILE_APPEND | LOCK_EX);
    }
}

if ($has_cicilan_col) {
    // [PERUBAHAN 2] Insert dengan kolom metode + cicilan_per_bulan
    $sql = "INSERT INTO " . $tableQuoted . " (id_pengguna, jumlah_pinjaman, tenor, tujuan_penggunaan, metode, cicilan_per_bulan, status, created_at) VALUES (?, ?, ?, ?, ?, ?, 'pending', NOW())";
    $stmt = mysqli_prepare($con, $sql);
    if ($stmt === false) {
        $err = mysqli_error($con);
        http_response_code(500);
        echo json_encode([
            'status' => false,
            'message' => 'Gagal mengajukan pinjaman',
            'error' => $err
        ]);
        exit;
    }

    $cicilan_bind = (int)$cicilan_val;
    if (!mysqli_stmt_bind_param($stmt, 'idissi', $id_pengguna, $jumlah_val, $tenor_val, $tujuan_val, $metode_val, $cicilan_bind)) {
        $err = mysqli_stmt_error($stmt);
        mysqli_stmt_close($stmt);
        http_response_code(500);
        echo json_encode([
            'status' => false,
            'message' => 'Gagal mengajukan pinjaman',
            'error' => $err
        ]);
        exit;
    }
} else {
    // [PERUBAHAN 3] Fallback insert dengan kolom metode (tanpa cicilan_per_bulan)
    $sql = "INSERT INTO " . $tableQuoted . " (id_pengguna, jumlah_pinjaman, tenor, tujuan_penggunaan, metode, status, created_at) VALUES (?, ?, ?, ?, ?, 'pending', NOW())";
    $stmt = mysqli_prepare($con, $sql);
    if ($stmt === false) {
        $err = mysqli_error($con);
        http_response_code(500);
        echo json_encode([
            'status' => false,
            'message' => 'Gagal mengajukan pinjaman',
            'error' => $err
        ]);
        exit;
    }

    if (!mysqli_stmt_bind_param($stmt, 'idiss', $id_pengguna, $jumlah_val, $tenor_val, $tujuan_val, $metode_val)) {
        $err = mysqli_stmt_error($stmt);
        mysqli_stmt_close($stmt);
        http_response_code(500);
        echo json_encode([
            'status' => false,
            'message' => 'Gagal mengajukan pinjaman',
            'error' => $err
        ]);
        exit;
    }
}

// Execute
if (!mysqli_stmt_execute($stmt)) {
    $err = mysqli_stmt_error($stmt);
    mysqli_stmt_close($stmt);
    http_response_code(500);
    echo json_encode([
        'status' => false,
        'message' => 'Gagal mengajukan pinjaman',
        'error' => $err
    ]);
    exit;
}

$affected = mysqli_stmt_affected_rows($stmt);
$insertId = mysqli_insert_id($con);
mysqli_stmt_close($stmt);

// Response sukses
if ($affected > 0) {
    $row = null;
    $safeId = (int)$insertId;

    $has_jumlah_pinjaman = false;
    $has_jumlah = false;
    $has_cicilan = false;
    $tbl = mysqli_real_escape_string($con, $escapedTable);
    $resCols = mysqli_query($con, "SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = '$tbl' AND COLUMN_NAME IN ('jumlah_pinjaman','jumlah','cicilan_per_bulan')");
    if ($resCols) {
        while ($col = mysqli_fetch_assoc($resCols)) {
            if ($col['COLUMN_NAME'] === 'jumlah_pinjaman') $has_jumlah_pinjaman = true;
            if ($col['COLUMN_NAME'] === 'jumlah') $has_jumlah = true;
            if ($col['COLUMN_NAME'] === 'cicilan_per_bulan') $has_cicilan = true;
        }
        mysqli_free_result($resCols);
    }

    $selectCols = ['id', 'id_pengguna'];
    if ($has_jumlah_pinjaman && $has_jumlah) {
        $selectCols[] = 'COALESCE(jumlah_pinjaman, jumlah) AS jumlah_pinjaman';
    } elseif ($has_jumlah_pinjaman) {
        $selectCols[] = 'jumlah_pinjaman AS jumlah_pinjaman';
    } elseif ($has_jumlah) {
        $selectCols[] = 'jumlah AS jumlah_pinjaman';
    } else {
        $selectCols[] = '0 AS jumlah_pinjaman';
    }

    if ($has_cicilan) {
        $selectCols[] = 'cicilan_per_bulan';
    }

    $selectCols[] = 'tenor';
    $selectCols[] = 'tujuan_penggunaan';
    $selectCols[] = 'metode';
    $selectCols[] = 'status';
    $selectCols[] = 'created_at';

    $q = "SELECT " . implode(', ', $selectCols) . " FROM `" . $tbl . "` WHERE id = $safeId LIMIT 1";

    $r = mysqli_query($con, $q);
    if ($r) {
        $row = mysqli_fetch_assoc($r);
        mysqli_free_result($r);
    } else {
        @file_put_contents($logPath, date('Y-m-d H:i:s') . " WARNING: fetch row failed: " . mysqli_error($con) . " query: " . $q . "\n", FILE_APPEND | LOCK_EX);
    }

    if ($has_cicilan_col) {
        $fix_sql_single = "UPDATE `" . $tbl . "` SET cicilan_per_bulan = CAST(tujuan_penggunaan AS UNSIGNED), tujuan_penggunaan = '' WHERE id = $insertId AND (cicilan_per_bulan IS NULL OR cicilan_per_bulan = 0) AND tujuan_penggunaan REGEXP '^[0-9]+$'";
        @mysqli_query($con, $fix_sql_single);
        $fixed_single = mysqli_affected_rows($con);
        if ($fixed_single > 0) {
            @file_put_contents($logPath, date('Y-m-d H:i:s') . " FIXED single inserted id={$insertId}, moved numeric tujuan to cicilan_per_bulan\n", FILE_APPEND | LOCK_EX);
        }

        $fix_sql_all = "UPDATE `" . $tbl . "` SET cicilan_per_bulan = CAST(tujuan_penggunaan AS UNSIGNED), tujuan_penggunaan = '' WHERE (cicilan_per_bulan IS NULL OR cicilan_per_bulan = 0) AND tujuan_penggunaan REGEXP '^[0-9]+$'";
        @mysqli_query($con, $fix_sql_all);
        $fixed_all = mysqli_affected_rows($con);
        if ($fixed_all > 0) {
            @file_put_contents($logPath, date('Y-m-d H:i:s') . " BACKFILL FIXED rows={$fixed_all} (numeric tujuan -> cicilan_per_bulan)\n", FILE_APPEND | LOCK_EX);
        }

        $r2 = mysqli_query($con, $q);
        if ($r2) {
            $row = mysqli_fetch_assoc($r2);
            mysqli_free_result($r2);
        }
    }

    $captured = trim((string)ob_get_clean());
    if ($captured !== '') @file_put_contents(__DIR__ . '/debug.log', date('Y-m-d H:i:s') . " CAPTURED OUTPUT BEFORE SUCCESS: " . substr($captured,0,4000) . "\n", FILE_APPEND | LOCK_EX);

    @file_put_contents(__DIR__ . '/debug.log', date('Y-m-d H:i:s') . " inserted id={$insertId} row=" . json_encode($row) . "\n", FILE_APPEND | LOCK_EX);
    @file_put_contents(__DIR__ . '/debug.log', date('Y-m-d H:i:s') . " SUCCESS RESPONSE origin={$origin} inserted_id={$insertId}\n", FILE_APPEND | LOCK_EX);

    $notif_id = null;
    if (file_exists(__DIR__ . '/../../flutter_api/notif_helper.php')) {
        @include_once __DIR__ . '/../../flutter_api/notif_helper.php';
        if (function_exists('safe_create_notification')) {
            try {
                $notif_id = @safe_create_notification($con, (int)$id_pengguna, 'pinjaman', 'Pengajuan Pinjaman Diajukan', 'Pengajuan Pinjaman sebesar ' . ('Rp ' . number_format($total_int, 0, ',', '.')) . ' untuk tenor ' . intval($tenor_val) . ' bulan sedang menunggu persetujuan admin.', json_encode(['application_id' => (int)$insertId, 'amount' => (int)$total_int, 'tenor' => intval($tenor_val), 'status' => 'menunggu']));
            } catch (Throwable $_e) {
                @file_put_contents(__DIR__ . '/debug.log', date('Y-m-d H:i:s') . " NOTIF FAILED: " . $_e->getMessage() . "\n", FILE_APPEND | LOCK_EX);
            }
        }
    }

    $id_transaksi = null;
    if (file_exists(__DIR__ . '/../../flutter_api/transaksi_helper.php')) {
        @include_once __DIR__ . '/../../flutter_api/transaksi_helper.php';
        if (function_exists('record_transaction')) {
            $tenorKet = $tenor_val > 0 ? (' untuk tenor ' . $tenor_val . ' bulan') : '';
            $ketPengajuan = 'Pengajuan Pinjaman Anda sebesar Rp ' . number_format($total_int, 0, ',', '.') . $tenorKet . ' sedang menunggu persetujuan admin. [PINJAMAN_BIASA_ID:' . (int)$insertId . ']';
            $txPayload = [
                'id_pengguna' => (int)$id_pengguna,
                'jenis_transaksi' => 'pinjaman_biasa',
                'jumlah' => (int)$total_int,
                'saldo_sebelum' => 0,
                'saldo_sesudah' => 0,
                'keterangan' => $ketPengajuan,
                'tanggal' => date('Y-m-d H:i:s'),
                'status' => 'pending',
            ];
            try {
                $txResult = @record_transaction($con, $txPayload);
                if ($txResult) {
                    $id_transaksi = (int)$txResult;
                }
            } catch (Throwable $txe) {
                @file_put_contents(__DIR__ . '/debug.log', date('Y-m-d H:i:s') . " TRANSAKSI_INSERT_FAILED: " . $txe->getMessage() . "\n", FILE_APPEND | LOCK_EX);
            }
        }
    }

    http_response_code(201);
    echo json_encode([
        'status' => true,
        'message' => 'Pengajuan pinjaman berhasil',
        'id' => $insertId,
        'id_transaksi' => $id_transaksi,
        'row' => $row,
        'notif_id' => $notif_id
    ]);
    exit;
}

ob_start();
emit_json_error_and_exit(500, 'Gagal mengajukan pinjaman', $logPath, 'Unknown error');

} catch (Throwable $e) {
    $err = '['.get_class($e).'] '.$e->getMessage();
    $headers_dump = function_exists('getallheaders') ? json_encode(getallheaders()) : json_encode([]);
    @file_put_contents($logPath, date('Y-m-d H:i:s') . " EXCEPTION: " . $err . "\nHeaders: " . $headers_dump . "\n" . $e->getTraceAsString() . "\n", FILE_APPEND | LOCK_EX);
    emit_json_error_and_exit(500, 'Terjadi kesalahan server. Silakan coba lagi.', $logPath);
}