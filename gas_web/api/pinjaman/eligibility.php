<?php
// api/pinjaman/eligibility.php
// Cek cepat eligibility pengajuan pinjaman (biasa/kredit)
// GET/POST params:
// - id_pengguna (required)
// - jenis (optional: biasa|kredit, default: biasa)


declare(strict_types=1);

ini_set('display_errors', '0');
error_reporting(0);
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../../config/db.php';

function emit_json(int $code, array $payload): void {
    http_response_code($code);
    echo json_encode($payload);
    exit;
}

function table_exists(mysqli $con, string $table): bool {
    $safe = mysqli_real_escape_string($con, $table);
    $q = mysqli_query($con, "SELECT COUNT(*) AS c FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = '{$safe}'");
    if (!$q) return false;
    $r = mysqli_fetch_assoc($q);
    mysqli_free_result($q);
    return isset($r['c']) && (int)$r['c'] > 0;
}

function pick_existing_column(mysqli $con, string $table, array $candidates): ?string {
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

function column_exists(mysqli $con, string $table, string $column): bool {
    return pick_existing_column($con, $table, [$column]) !== null;
}

function resolve_biasa_table(mysqli $con): ?string {
    foreach (['pinjaman_biasa', 'pinjaman'] as $candidate) {
        if (table_exists($con, $candidate)) return $candidate;
    }
    return null;
}

function get_cicilan_progress_by_loan(mysqli $con, int $userId, string $loanType): array {
    if ($userId <= 0 || !table_exists($con, 'cicilan_pembayaran')) return [];

    $fkCol = $loanType === 'kredit' ? 'pinjaman_kredit_id' : 'pinjaman_biasa_id';
    if (!column_exists($con, 'cicilan_pembayaran', $fkCol)) return [];

    $hasStatus     = column_exists($con, 'cicilan_pembayaran', 'status');
    $hasPaidAt     = column_exists($con, 'cicilan_pembayaran', 'tanggal_pembayaran');
    $hasKeterangan = column_exists($con, 'cicilan_pembayaran', 'keterangan');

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

    // Filter only by the FK column (pinjaman_biasa_id / pinjaman_kredit_id).
    // Do NOT filter by id_pengguna here: some cicilan rows may have been
    // inserted without id_pengguna (e.g. via approval_helpers), and adding
    // that filter would cause a partial count, making fully-paid loans appear
    // still active. The FK column uniquely ties a cicilan to its parent loan.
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

function count_active_loan_rows(mysqli $con, string $table, int $userId, string $loanType): int {
    if ($userId <= 0 || !table_exists($con, $table)) return 0;

    $userCol = pick_existing_column($con, $table, ['id_pengguna', 'pengguna_id', 'id_user', 'user_id']);
    if ($userCol === null) return 0;

    $statusCol = pick_existing_column($con, $table, ['status', 'status_pinjaman', 'state']);
    $idCol = pick_existing_column($con, $table, ['id', 'id_pinjaman', 'id_pinjaman_biasa', 'id_pinjaman_kredit']);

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

    $progressByLoanId = get_cicilan_progress_by_loan($con, $userId, $loanType);
    $count = 0;

    while ($row = mysqli_fetch_assoc($res)) {
        $status = strtolower(trim((string)($row['loan_status'] ?? '')));
        // Only count loans that are genuinely active (approved/berjalan).
        // Skip rejected, cancelled, lunas, AND also skip pending/menunggu
        // loans (not yet approved — no cicilan exist yet, so they'd always
        // look active and would block the user without showing in Belum Lunas).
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

function cooldown_remaining_seconds(mysqli $con, string $table, int $userId, int $cooldownHours = 12): int {
    if ($userId <= 0 || !table_exists($con, $table)) return 0;

    $userCol   = pick_existing_column($con, $table, ['id_pengguna', 'pengguna_id', 'id_user', 'user_id']);
    $statusCol = pick_existing_column($con, $table, ['status', 'status_pinjaman', 'state']);
    $dateCol   = pick_existing_column($con, $table, ['created_at', 'tanggal_pengajuan', 'tanggal', 'date', 'updated_at']);

    if ($userCol === null || $statusCol === null || $dateCol === null) return 0;

    $t  = str_replace('`', '', $table);
    $uc = str_replace('`', '', $userCol);
    $sc = str_replace('`', '', $statusCol);
    $dc = str_replace('`', '', $dateCol);

    // Find the date of the most recent rejected loan.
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

    // If a MORE RECENT non-rejected loan was submitted after the rejection,
    // the user has already re-applied — do NOT impose a cooldown.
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

    if ($newerCount > 0) return 0; // already re-applied after rejection

    // Compute remaining cooldown seconds.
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

function format_remaining_time_hm(int $seconds): string {
    $seconds = max(0, $seconds);
    $hours = intdiv($seconds, 3600);
    $minutes = intdiv($seconds % 3600, 60);
    if ($hours > 0) return $hours . ' jam ' . $minutes . ' menit';
    return max(1, $minutes) . ' menit';
}

$input = $_GET;
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $input = $_POST;
    $contentType = $_SERVER['CONTENT_TYPE'] ?? $_SERVER['HTTP_CONTENT_TYPE'] ?? '';
    if (empty($input) && stripos((string)$contentType, 'application/json') !== false) {
        $raw = file_get_contents('php://input');
        $decoded = json_decode((string)$raw, true);
        if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
            $input = $decoded;
        }
    }
}

$id_pengguna = isset($input['id_pengguna']) ? (int)$input['id_pengguna'] : 0;
$jenis = strtolower(trim((string)($input['jenis'] ?? 'biasa')));
if (!in_array($jenis, ['biasa', 'kredit'], true)) $jenis = 'biasa';

if ($id_pengguna <= 0) {
    emit_json(400, [
        'status' => false,
        'message' => 'id_pengguna wajib diisi dan harus valid'
    ]);
}

$biasaTable = resolve_biasa_table($con);
$activeBiasa = $biasaTable ? count_active_loan_rows($con, $biasaTable, $id_pengguna, 'biasa') : 0;
$activeKredit = count_active_loan_rows($con, 'pinjaman_kredit', $id_pengguna, 'kredit');

$targetTable = ($jenis === 'kredit') ? 'pinjaman_kredit' : ($biasaTable ?? 'pinjaman_biasa');
$cooldownSeconds = cooldown_remaining_seconds($con, $targetTable, $id_pengguna, 12);

$canApply = true;
$message = 'Anda dapat mengajukan pinjaman.';
$reasonCode = 'eligible';

if ($activeBiasa > 0 && $activeKredit > 0) {
    $canApply = false;
    $reasonCode = 'both_active';
    $message = 'Anda masih memiliki pinjaman biasa dan pinjaman kredit yang aktif. Silakan lunasi terlebih dahulu sebelum mengajukan pinjaman baru.';
} elseif ($jenis === 'biasa' && $activeBiasa > 0) {
    $canApply = false;
    $reasonCode = 'biasa_active';
    $message = 'Anda masih memiliki pinjaman biasa yang belum lunas. Silakan lunasi terlebih dahulu sebelum mengajukan pinjaman biasa baru.';
} elseif ($jenis === 'kredit' && $activeKredit > 0) {
    $canApply = false;
    $reasonCode = 'kredit_active';
    $message = 'Anda masih memiliki pinjaman kredit yang belum lunas. Silakan lunasi terlebih dahulu sebelum mengajukan pinjaman kredit baru.';
} elseif ($cooldownSeconds > 0) {
    $canApply = false;
    $reasonCode = 'cooldown';
    $labelJenis = $jenis === 'kredit' ? 'pinjaman kredit' : 'pinjaman';
    $message = 'Pengajuan ' . $labelJenis . ' sebelumnya ditolak. Silakan ajukan kembali setelah ' . format_remaining_time_hm($cooldownSeconds) . '.';
}

emit_json(200, [
    'status' => true,
    'data' => [
        'can_apply' => $canApply,
        'jenis' => $jenis,
        'reason_code' => $reasonCode,
        'message' => $message,
        'active_biasa' => $activeBiasa,
        'active_kredit' => $activeKredit,
        'cooldown_seconds' => $cooldownSeconds,
    ]
]);
