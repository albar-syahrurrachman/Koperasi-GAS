<?php
/**
 * fetch_keluar_admin.php
 * Server-side backend for DataTables (Pencairan Tabungan Tunai - Admin)
 * Filters: metode=tunai_kantor, status, jenis_tabungan, date range
 * Returns 7 columns: No | Tanggal Pengajuan | Nama Pengguna | Jumlah Pencairan | Jadwal Ambil | Status | Aksi
 */

header('Content-Type: application/json; charset=utf-8');
ini_set('display_errors', '0');
error_reporting(0);
ob_start();

// Helper: konversi UTC ke WIB (+7 jam)
function toWIB($datetime) {
    if (!$datetime) return '-';
    return date('d-m-Y H:i', strtotime($datetime) + 7 * 3600);
}
function toWIBDate($datetime) {
    if (!$datetime) return '-';
    return date('d-m-Y', strtotime($datetime) + 7 * 3600);
}

try {
    require_once dirname(__DIR__) . '/koneksi/config.php';

    $db = null;
    if (isset($koneksi) && $koneksi instanceof mysqli) $db = $koneksi;
    elseif (isset($connect) && $connect instanceof mysqli) $db = $connect;
    elseif (isset($con) && $con instanceof mysqli) $db = $con;
    else throw new RuntimeException('db_unavailable');

    // DataTables params
    $draw = isset($_POST['draw']) ? intval($_POST['draw']) : 1;
    $start = isset($_POST['start']) ? max(0, intval($_POST['start'])) : 0;
    $length = isset($_POST['length']) ? intval($_POST['length']) : 10;
    $searchValue = isset($_POST['search']['value']) ? trim($_POST['search']['value']) : '';

    // Filters
    $statusFilter = isset($_POST['status']) && $_POST['status'] !== '' ? strtolower(trim($_POST['status'])) : 'all';
    $allowedStatuses = ['pending','approved','rejected','completed','all'];
    if (!in_array($statusFilter, $allowedStatuses, true)) $statusFilter = 'all';

    $jenisFilter = isset($_POST['jenis_tabungan']) ? intval($_POST['jenis_tabungan']) : 0;
    $dateFrom = isset($_POST['date_from']) && $_POST['date_from'] !== '' ? trim($_POST['date_from']) : '';
    $dateTo = isset($_POST['date_to']) && $_POST['date_to'] !== '' ? trim($_POST['date_to']) : '';

    // Base WHERE: always filter tunai_kantor only
    $whereClauses = ["tk.metode = 'tunai_kantor'"];
    $bindParams = [];
    $bindTypes = '';

    if ($statusFilter !== 'all') {
        $whereClauses[] = 'LOWER(tk.status) = LOWER(?)';
        $bindParams[] = $statusFilter;
        $bindTypes .= 's';
    }

    if ($jenisFilter > 0) {
        $whereClauses[] = 'tk.id_jenis_tabungan = ?';
        $bindParams[] = $jenisFilter;
        $bindTypes .= 'i';
    }

    if ($dateFrom !== '') {
        $whereClauses[] = 'DATE(tk.created_at) >= ?';
        $bindParams[] = $dateFrom;
        $bindTypes .= 's';
    }

    if ($dateTo !== '') {
        $whereClauses[] = 'DATE(tk.created_at) <= ?';
        $bindParams[] = $dateTo;
        $bindTypes .= 's';
    }

    if ($searchValue !== '') {
        $whereClauses[] = '(p.nama_lengkap LIKE ? OR jt.nama_jenis LIKE ? OR tk.id = ?)';
        $bindParams[] = '%' . $searchValue . '%';
        $bindParams[] = '%' . $searchValue . '%';
        $bindParams[] = ctype_digit($searchValue) ? intval($searchValue) : -1;
        $bindTypes .= 'ssi';
    }

    $whereSql = 'WHERE ' . implode(' AND ', $whereClauses);

    // For recordsTotal: count with base filters only (no search)
    $whereNoSearch = $whereClauses;
    if ($searchValue !== '') array_pop($whereNoSearch);
    $whereTotalSql = 'WHERE ' . implode(' AND ', $whereNoSearch);
    $bindTotalParams = $searchValue !== '' ? array_slice($bindParams, 0, -3) : $bindParams;
    $bindTotalTypes = $searchValue !== '' ? substr($bindTypes, 0, -3) : $bindTypes;

    // ORDER BY mapping
    $allowedOrder = [
        1 => 'tk.created_at',
        2 => 'p.nama_lengkap',
        3 => 'tk.jumlah',
        4 => 'tk.schedule_date',
        5 => 'tk.status'
    ];
    $orderColIndex = isset($_POST['order'][0]['column']) ? intval($_POST['order'][0]['column']) : 1;
    $orderDir = (isset($_POST['order'][0]['dir']) && strtolower($_POST['order'][0]['dir']) === 'desc') ? 'DESC' : 'ASC';
    $orderBy = isset($allowedOrder[$orderColIndex]) ? $allowedOrder[$orderColIndex] : 'tk.created_at';

    $len = ($length == -1) ? 1000000 : max(1, $length);
    $offset = max(0, $start);

    $joinSql = "FROM tabungan_keluar tk
                JOIN pengguna p ON p.id = tk.id_pengguna
                JOIN jenis_tabungan jt ON jt.id = tk.id_jenis_tabungan";

    // recordsTotal
    $sqlTotal = "SELECT COUNT(*) $joinSql $whereTotalSql";
    $stmt = $db->prepare($sqlTotal);
    if ($stmt === false) throw new RuntimeException('DB prepare failed: ' . $db->error);
    if (!empty($bindTotalParams)) $stmt->bind_param($bindTotalTypes, ...$bindTotalParams);
    $stmt->execute();
    $stmt->bind_result($countTotal);
    $stmt->fetch();
    $stmt->close();
    $recordsTotal = intval($countTotal ?? 0);

    // recordsFiltered
    if ($searchValue !== '') {
        $sqlFiltered = "SELECT COUNT(*) $joinSql $whereSql";
        $stmt = $db->prepare($sqlFiltered);
        if ($stmt === false) throw new RuntimeException('DB prepare failed: ' . $db->error);
        if (!empty($bindParams)) $stmt->bind_param($bindTypes, ...$bindParams);
        $stmt->execute();
        $stmt->bind_result($countFiltered);
        $stmt->fetch();
        $stmt->close();
        $recordsFiltered = intval($countFiltered ?? 0);
    } else {
        $recordsFiltered = $recordsTotal;
    }

    // Data query
    $sqlData = "SELECT tk.id, tk.id_pengguna, p.nama_lengkap, jt.nama_jenis, tk.id_jenis_tabungan,
                       tk.jumlah, tk.keterangan, tk.status, tk.metode,
                       tk.created_at, tk.updated_at, tk.schedule_date,
                       tk.approved_at, tk.completed_at,
                       tk.rejected_reason, tk.admin_notes
                $joinSql $whereSql ORDER BY $orderBy $orderDir LIMIT ?, ?";
    $stmt = $db->prepare($sqlData);
    if ($stmt === false) throw new RuntimeException('DB prepare failed: ' . $db->error);

    $bindVals = $bindParams;
    $bindT = $bindTypes;
    $bindVals[] = $offset;
    $bindVals[] = $len;
    $bindT .= 'ii';
    if (!empty($bindVals)) $stmt->bind_param($bindT, ...$bindVals);
    $stmt->execute();
    $res = $stmt->get_result();
    $rows = $res->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    // Build response rows
    $data = [];
    $seq = $start + 1;
    foreach ($rows as $r) {
        // created_at & schedule_date: tersimpan UTC di DB → +7 jam
        $tanggalDisplay  = toWIB($r['created_at'] ?? null);
        $scheduleDisplay = toWIBDate($r['schedule_date'] ?? null);
        // approved_at & completed_at: sudah tersimpan WIB (via CONVERT_TZ) → tampilkan langsung tanpa +7
        $approvedRaw  = $r['approved_at'] ?? null;
        $completedRaw = $r['completed_at'] ?? null;
        $approvedDisplay  = $approvedRaw  ? date('d-m-Y H:i', strtotime($approvedRaw))  : '-';
        $completedDisplay = $completedRaw ? date('d-m-Y H:i', strtotime($completedRaw)) : '-';

        $name = $r['nama_lengkap'] ?? '';
        $jumlahRaw = $r['jumlah'] ?? 0;
        $formattedJumlah = 'Rp ' . number_format((float)$jumlahRaw, 0, ',', '.');

        $statusVal = strtolower($r['status'] ?? 'pending');
        $statusMap = [
            'approved'  => 'Disetujui',
            'rejected'  => 'Ditolak',
            'pending'   => 'Menunggu',
            'completed' => 'Selesai'
        ];
        $statusLabel = $statusMap[$statusVal] ?? ucfirst($statusVal);

        // Build no_keluar identifier
        $noVal = null;
        if (isset($r['created_at']) && isset($r['id'])) {
            $ts = strtotime($r['created_at']);
            if ($ts === false) $ts = time();
            $noVal = 'TK-' . date('YmdHis', $ts) . '-' . intval($r['id']);
        }

        // Full detail JSON for action column
        $actionPayload = json_encode([
            'id'               => (int)($r['id'] ?? 0),
            'no'               => $noVal,
            'status'           => $statusVal,
            'nama'             => $name,
            'nominal'          => (float)$jumlahRaw,
            'nominal_fmt'      => $formattedJumlah,
            'metode'           => $r['metode'] ?? 'tunai_kantor',
            'jenis_tabungan'   => $r['nama_jenis'] ?? '',
            'schedule_date'    => $scheduleDisplay,
            'created_at'       => $tanggalDisplay,
            'approved_at'      => $approvedDisplay,
            'completed_at'     => $completedDisplay,
            'rejected_reason'  => $r['rejected_reason'] ?? '',
            'admin_notes'      => $r['admin_notes'] ?? '',
            'keterangan'       => $r['keterangan'] ?? ''
        ]);

        $data[] = [
            (string)$seq++,
            (string)$tanggalDisplay,
            (string)$name,
            (string)$formattedJumlah,
            (string)$scheduleDisplay,
            (string)$statusLabel,
            $actionPayload
        ];
    }

    $out = ['draw' => intval($draw), 'recordsTotal' => intval($recordsTotal), 'recordsFiltered' => intval($recordsFiltered), 'data' => $data];

    $extra = '';
    if (ob_get_level()) $extra = ob_get_clean();
    if (!empty($extra)) {
        @file_put_contents(__DIR__ . '/../logs/fetch_keluar_admin_output_debug.log', date('c') . " stray_output:\n" . $extra . "\n", FILE_APPEND);
    }

    echo json_encode($out, JSON_UNESCAPED_UNICODE);
    exit;

} catch (Throwable $e) {
    $extra = '';
    if (ob_get_level()) $extra = ob_get_clean();
    @file_put_contents(__DIR__ . '/../logs/fetch_keluar_admin_error.log', date('c') . " ajax error: " . $e->getMessage() . "\nextra:\n" . $extra . "\n", FILE_APPEND);
    $draw = isset($_POST['draw']) ? intval($_POST['draw']) : 1;
    echo json_encode(['draw' => $draw, 'recordsTotal' => 0, 'recordsFiltered' => 0, 'data' => [], 'error' => 'server_error'], JSON_UNESCAPED_UNICODE);
    exit;
}