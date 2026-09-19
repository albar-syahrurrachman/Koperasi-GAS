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

    // Support both GET and POST from DataTables
    $request = $_POST ?: $_GET;

    $draw   = intval($request['draw'] ?? 1);
    $start  = max(0, intval($request['start'] ?? 0));
    $length = intval($request['length'] ?? 10);
    // DataTables uses -1 to indicate "all records"; treat as large number
    if ($length === -1) {
        $length = 1000000;
    }

    $search = trim($request['search']['value'] ?? '');
    // Accept only 'transfer_masuk' or 'transfer_keluar'; default to 'transfer_masuk' for compatibility
    $filterJenis = trim(strtolower($request['filter_jenis'] ?? 'transfer_masuk'));

    /* ================= TOTAL DATA ================= */
    $totalStmt = $connection->query("SELECT COUNT(*) FROM transaksi WHERE jenis_transaksi IN ('transfer_masuk','transfer_keluar')");
    $recordsTotal = (int)$totalStmt->fetchColumn();

    /* ================= FILTER ================= */
    $params = [];
    if ($filterJenis === 'transfer_masuk' || $filterJenis === 'transfer_keluar') {
        $where = " WHERE jenis_transaksi = :filterJenis";
        $params[':filterJenis'] = $filterJenis;
    } else {
        $where = " WHERE jenis_transaksi = :filterJenis";
        $params[':filterJenis'] = 'transfer_masuk';
    }

    if ($search !== '') {
        $where .= " AND (t.id_pengguna LIKE :q OR p.nama_lengkap LIKE :q OR t.jenis_transaksi LIKE :q)";
        $params[':q'] = "%$search%";
    }

    /* ================= FILTERED COUNT ================= */
    $filteredSql = "SELECT COUNT(*) FROM transaksi t LEFT JOIN pengguna p ON p.id = t.id_pengguna $where";
    $filteredStmt = $connection->prepare($filteredSql);
    foreach ($params as $k => $v) {
        $filteredStmt->bindValue($k, $v, PDO::PARAM_STR);
    }
    $filteredStmt->execute();
    $recordsFiltered = (int)$filteredStmt->fetchColumn();

    /* ================= ORDER ================= */
    $columns = [
        0 => 'id_transaksi',
        1 => 'tanggal',
        2 => 'nama_lengkap',
        3 => 'jenis_transaksi',
        4 => 'jumlah',
        5 => 'status'
    ];

    $orderColIndex = intval($request['order'][0]['column'] ?? 3);
    $orderCol = $columns[$orderColIndex] ?? 'tanggal';
    $orderDir = strtoupper($request['order'][0]['dir'] ?? 'ASC');
    $orderDir = in_array($orderDir, ['ASC','DESC']) ? $orderDir : 'ASC';

    /* ================= DATA QUERY ================= */
    $sql = "SELECT t.id_transaksi, t.tanggal, t.id_pengguna, p.nama_lengkap, t.jenis_transaksi, t.jumlah, t.status
            FROM transaksi t
            LEFT JOIN pengguna p ON p.id = t.id_pengguna
            $where ORDER BY $orderCol $orderDir LIMIT :start, :length";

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
        $idTrans = (int)$row['id_transaksi'];
        $tanggal = htmlspecialchars($row['tanggal']);
        $nama = htmlspecialchars($row['nama_lengkap'] ?? '');
        $jenis = htmlspecialchars($row['jenis_transaksi']);
        $jumlah = (float)$row['jumlah'];
        $status = strtolower(trim($row['status'] ?? ''));

        // Human friendly jenis
        $jenisLabel = ($jenis === 'transfer_masuk') ? 'Transfer Masuk' : 'Transfer Keluar';

        // FIX: Status label dalam Bahasa Indonesia
        $statusMap = [
            'approved'  => 'Berhasil',
            'success'   => 'Berhasil',
            'berhasil'  => 'Berhasil',
            'completed' => 'Berhasil',
            'done'      => 'Berhasil',
            'rejected'  => 'Ditolak',
            'failed'    => 'Ditolak',
            'gagal'     => 'Ditolak',
            'pending'   => 'Menunggu',
            'menunggu'  => 'Menunggu',
        ];
        $statusLabel = $statusMap[$status] ?? ucfirst($status);

        // Badge warna sesuai status
        $badgeClass = 'secondary';
        if ($statusLabel === 'Berhasil') $badgeClass = 'success';
        elseif ($statusLabel === 'Ditolak') $badgeClass = 'danger';
        elseif ($statusLabel === 'Menunggu') $badgeClass = 'warning';

        $data[] = [
            "<div class='text-center'>{$no}</div>",
            "<div class='text-center'>".tgl_indo($tanggal)."</div>",
            htmlspecialchars($nama),
            htmlspecialchars($jenisLabel),
            "Rp ".number_format($jumlah,0,',','.'),
            "<div class='text-center'><span class='badge bg-{$badgeClass}'>{$statusLabel}</span></div>",
            "<div class='text-center'>
                <a href='#myModal' class='btn-detail' data-bs-toggle='modal' data-id='".htmlspecialchars($idTrans)."'>
                    <button class='btn btn-primary btn-sm'><i class='fe fe-search'></i></button>
                </a>
            </div>"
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