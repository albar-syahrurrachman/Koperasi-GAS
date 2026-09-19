<?php
header('Content-Type: application/json; charset=utf-8');
ini_set('display_errors', 0);
error_reporting(E_ALL);
ob_start();

try {
    require_once '../koneksi/db_auto.php';
    require_once '../koneksi/fungsi_indotgl.php';
    require_once 'function_all.php';

    if (!isset($connection) || !($connection instanceof PDO)) {
        throw new Exception('DB connection not found');
    }

    $request = $_POST ?: $_GET;
    $draw   = intval($request['draw'] ?? 1);
    $start  = max(0, intval($request['start'] ?? 0));
    $length = intval($request['length'] ?? 10);
    if ($length === -1) {
        $length = 1000000;
    }

    $searchUser = trim($request['filter_user'] ?? '');
    $filterType  = trim(strtolower($request['filter_type'] ?? ''));
    $filterStatus = trim(strtolower($request['filter_status'] ?? ''));

    // total count (all records)
    $totalStmt = $connection->query("SELECT COUNT(*) FROM cicilan_pembayaran");
    $recordsTotal = (int)$totalStmt->fetchColumn();

    // build WHERE clause
    $whereClauses = [];
    $params = [];

    if ($searchUser !== '') {
        $whereClauses[] = "id_pengguna LIKE :user";
        $params[':user'] = "%$searchUser%";
    }

    if ($filterType === 'biasa' || $filterType === 'kredit') {
        $whereClauses[] = "pinjaman_type = :ptype";
        $params[':ptype'] = $filterType;
    }

    if ($filterStatus !== '') {
        // allow partial, e.g. 'paid' or 'pending'
        $whereClauses[] = "LOWER(status) LIKE :st";
        $params[':st'] = "%$filterStatus%";
    }

    $where = '';
    if (count($whereClauses)) {
        $where = ' WHERE ' . implode(' AND ', $whereClauses);
    }

    // filtered count
    $filteredSql = "SELECT COUNT(*) FROM cicilan_pembayaran" . $where;
    $filteredStmt = $connection->prepare($filteredSql);
    foreach ($params as $k => $v) {
        $filteredStmt->bindValue($k, $v, PDO::PARAM_STR);
    }
    $filteredStmt->execute();
    $recordsFiltered = (int)$filteredStmt->fetchColumn();

    // Order rows per loan transaction first, then by cicilan sequence.
    // This avoids mixed/interleaved rows that are hard to review for admins.
    $hasPinjamanBiasaId = false;
    $hasPinjamanKreditId = false;
    try {
        $hasPinjamanBiasaId = ((int)$connection
            ->query("SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cicilan_pembayaran' AND COLUMN_NAME = 'pinjaman_biasa_id'")
            ->fetchColumn()) > 0;
        $hasPinjamanKreditId = ((int)$connection
            ->query("SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cicilan_pembayaran' AND COLUMN_NAME = 'pinjaman_kredit_id'")
            ->fetchColumn()) > 0;
    } catch (Throwable $_) {
        $hasPinjamanBiasaId = false;
        $hasPinjamanKreditId = false;
    }

    if ($hasPinjamanBiasaId && $hasPinjamanKreditId) {
        $loanGroupExpr = "CASE WHEN pinjaman_type = 'kredit' THEN COALESCE(pinjaman_kredit_id, 0) ELSE COALESCE(pinjaman_biasa_id, 0) END";
    } elseif ($hasPinjamanBiasaId) {
        $loanGroupExpr = "COALESCE(pinjaman_biasa_id, 0)";
    } elseif ($hasPinjamanKreditId) {
        $loanGroupExpr = "COALESCE(pinjaman_kredit_id, 0)";
    } else {
        $loanGroupExpr = "0";
    }

    $orderBy = "id_pengguna ASC, pinjaman_type ASC, {$loanGroupExpr} ASC, no_cicilan ASC, tanggal_jatuh_tempo ASC, id ASC";

        $sql = "SELECT id, id_pengguna, pinjaman_type, no_cicilan, jumlah_cicilan, status, keterangan, 
                   tanggal_jatuh_tempo AS tanggal_pembayaran 
            FROM cicilan_pembayaran $where 
            ORDER BY $orderBy 
            LIMIT :start, :length";

    $stmt = $connection->prepare($sql);
    foreach ($params as $k => $v) {
        $stmt->bindValue($k, $v, PDO::PARAM_STR);
    }
    $stmt->bindValue(':start', $start, PDO::PARAM_INT);
    $stmt->bindValue(':length', $length, PDO::PARAM_INT);
    $stmt->execute();

    $data = [];
    $no = $start + 1;

    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $jenisLabel = ($row['pinjaman_type'] === 'biasa') ? 'Biasa' : 'Kredit';
        $tanggal = htmlspecialchars($row['tanggal_pembayaran']);
        $jumlah = (float)$row['jumlah_cicilan'];
        $rawStatus = strtolower(htmlspecialchars($row['status']));
        
        // Map status ke label singkat yang user-friendly
        $statusMapping = [
            'paid' => 'Lunas',
            'pending' => 'Menunggu',
            'overdue' => 'Tunggakan'
        ];
        $status = isset($statusMapping[$rawStatus]) ? $statusMapping[$rawStatus] : ucfirst($rawStatus);
        
        // choose badge class based on raw status value
        $badgeClass = 'bg-secondary';
        switch ($rawStatus) {
            case 'paid':
                $badgeClass = 'bg-success';
                break;
            case 'pending':
                $badgeClass = 'bg-warning text-white';
                break;
            case 'overdue':
                $badgeClass = 'bg-danger';
                break;
        }
        $statusHtml = "<span class='badge $badgeClass'>" . htmlspecialchars($status) . "</span>";

        $rawKeterangan = $row['keterangan'] ?? '';
        // allow quotes to remain in output, only escape other HTML-sensitive characters
        $keterangan = htmlspecialchars($rawKeterangan, ENT_NOQUOTES);

        // if there's a cash request marker, show friendly message with payment method
        if (stripos($rawKeterangan, '[CASH_REQUESTED]') !== false) {
            // extract base text like "Cicilan ke-1 dari 9" if present
            if (preg_match('/Cicilan ke-\d+ dari \d+/i', $rawKeterangan, $m)) {
                $base = $m[0];
            } else {
                // fallback to entire raw keterangan without markers
                $base = preg_replace('/\[CASH_REQUESTED\].*/i', '', $rawKeterangan);
                $base = trim($base);
            }
            $keterangan = htmlspecialchars($base . ' Metode Pembayaran "Uang Tunai"', ENT_NOQUOTES);
        }

        $data[] = [
            "<div class='text-center'>{$no}</div>",
            "<div class='text-center'>".htmlspecialchars($row['id_pengguna'])."</div>",
            htmlspecialchars($jenisLabel),
            "<div class='text-center'>".tgl_indo($tanggal)."</div>",
            "<div class='text-center'>".htmlspecialchars($row['no_cicilan'])."</div>",
            "Rp ".number_format($jumlah,0,',','.'),
            "<div class='text-center'>" . $statusHtml . "</div>",
            htmlspecialchars($keterangan)
        ];
        $no++;
    }

    ob_end_clean();
    echo json_encode([
        'draw' => $draw,
        'recordsTotal' => $recordsTotal,
        'recordsFiltered' => $recordsFiltered,
        'data' => $data
    ], JSON_UNESCAPED_UNICODE);

} catch (Throwable $e) {
    ob_end_clean();
    http_response_code(200);
    echo json_encode([
        'draw' => intval($request['draw'] ?? 1),
        'recordsTotal' => 0,
        'recordsFiltered' => 0,
        'data' => [],
        'error' => $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
}
