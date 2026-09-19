<?php
// Always respond with JSON and suppress on-screen errors
header('Content-Type: application/json; charset=utf-8');
ini_set('display_errors', 0);
error_reporting(E_ALL);
ob_start();

try {
    if (file_exists(__DIR__ . '/../koneksi/config.php')) {
        include(__DIR__ . '/../koneksi/config.php');
    } else {
        $con = new mysqli('localhost', 'u655654846_koperasi_gas', 'koperasiGAS123', 'u655654846_tabungan');
        if ($con->connect_error) throw new Exception('DB Connection Error: ' . $con->connect_error);
        $con->set_charset('utf8');
    }

    if (file_exists(__DIR__ . '/../koneksi/fungsi_indotgl.php')) {
        include(__DIR__ . '/../koneksi/fungsi_indotgl.php');
    }

    $draw         = isset($_POST['draw'])   ? intval($_POST['draw'])   : 1;
    $start        = isset($_POST['start'])  ? intval($_POST['start'])  : 0;
    $length       = isset($_POST['length']) ? intval($_POST['length']) : 10;
    $search       = isset($_POST['search']['value']) ? trim($_POST['search']['value']) : '';
    $statusFilter = isset($_POST['status_filter']) ? strtolower(trim((string)$_POST['status_filter'])) : 'all';

    $orderCol = 'm.id_mulai_nabung';
    $orderDir = 'ASC';

    $where = ['1=1'];
    if ($search !== '') {
        $searchTerm = $con->real_escape_string('%' . $search . '%');
        $where[] = "(m.nama_pengguna LIKE '$searchTerm' OR m.nomor_hp LIKE '$searchTerm' OR m.jenis_tabungan LIKE '$searchTerm')";
    }

    if ($statusFilter === 'pending') {
        $where[] = "(LOWER(m.status) IN ('menunggu_admin','menunggu_penyerahan','menunggu','pending'))";
    } elseif (in_array($statusFilter, ['approved','success','berhasil','disetujui'], true)) {
        $where[] = "(LOWER(m.status) IN ('diterima','berhasil','sukses','success','disetujui','diterima_admin'))";
    } elseif ($statusFilter === 'rejected') {
        $where[] = "(LOWER(m.status) IN ('ditolak','gagal','failed','ditolak_admin'))";
    }

    $whereSql = implode(' AND ', $where);

    $baseSql = "SELECT m.id_mulai_nabung, m.tanggal, m.nama_pengguna, m.nomor_hp,
                       m.jenis_tabungan, m.jumlah, m.status, m.sumber, m.keterangan
                FROM mulai_nabung m
                WHERE $whereSql
                ORDER BY $orderCol $orderDir
                LIMIT $start, $length";

    $result = $con->query($baseSql);
    if (!$result) throw new Exception('Query failed: ' . $con->error);
    $rows = $result->fetch_all(MYSQLI_ASSOC);

    $countResult = $con->query("SELECT COUNT(*) AS cnt FROM mulai_nabung m WHERE $whereSql");
    if (!$countResult) throw new Exception('Count query failed: ' . $con->error);
    $filteredTotal = intval($countResult->fetch_assoc()['cnt']);

    $totalResult = $con->query("SELECT COUNT(*) AS cnt FROM mulai_nabung");
    if (!$totalResult) throw new Exception('Total count query failed: ' . $con->error);
    $recordsTotal = intval($totalResult->fetch_assoc()['cnt']);

    $pendingStatuses = ['menunggu_admin','menunggu_penyerahan','menunggu','pending'];

    $data = [];
    foreach ($rows as $row) {
        $sub = [];
        $id  = htmlspecialchars($row['id_mulai_nabung']);

        // 0: No (auto-numbered by drawCallback)
        $sub[] = '<div style="text-align:center;"></div>';

        // 1: Tanggal
        $tanggal_display = date('d-m-Y', strtotime($row['tanggal']));
        $tooltip = function_exists('tgl_indo') ? (tgl_indo($row['tanggal']) ?: $tanggal_display) : $tanggal_display;
        $sub[] = '<div class="cell-ellipsis" style="width:110px;text-align:center;" data-bs-toggle="tooltip" title="' . htmlspecialchars($tooltip, ENT_QUOTES, 'UTF-8') . '">' . htmlspecialchars($tanggal_display) . '</div>';

        // 2: Nama Pengguna
        $sub[] = '<div class="cell-wrap" data-bs-toggle="tooltip" title="' . htmlspecialchars($row['nama_pengguna'], ENT_QUOTES, 'UTF-8') . '">' . htmlspecialchars($row['nama_pengguna']) . '</div>';

        // 3: Jenis Tabungan
        $sub[] = '<div class="cell-ellipsis text-center" data-bs-toggle="tooltip" title="' . htmlspecialchars($row['jenis_tabungan'], ENT_QUOTES, 'UTF-8') . '">' . htmlspecialchars($row['jenis_tabungan']) . '</div>';

        // 4: Jumlah
        $jumlah_display = 'Rp ' . number_format($row['jumlah'], 0, ',', '.');
        $sub[] = '<div class="cell-ellipsis text-end">' . htmlspecialchars($jumlah_display) . '</div>';

        // ── 5: STATUS (badge saja) ──────────────────────────────────────
        $rawStatus = strtolower(trim((string)($row['status'] ?? '')));
        $sumber    = strtolower(trim((string)($row['sumber']  ?? '')));

        if (in_array($rawStatus, $pendingStatuses, true)) {
            $statusBadge = '<span class="badge bg-warning text-dark">Menunggu</span>';
        } elseif ($rawStatus === 'berhasil' || $rawStatus === 'diterima' || $rawStatus === 'sukses' || $rawStatus === 'success') {
            if (in_array($sumber, ['admin','admin_manual'], true)) {
                $statusBadge = '<span class="badge bg-success">Berhasil</span>';
            } else {
                $statusBadge = '<span class="badge bg-success">Disetujui</span>';
            }
        } elseif ($rawStatus === 'ditolak' || $rawStatus === 'gagal' || $rawStatus === 'failed') {
            $statusBadge = '<span class="badge bg-danger">Ditolak</span>';
        } else {
            $statusBadge = '<span class="badge bg-secondary">' . ucfirst(htmlspecialchars($rawStatus)) . '</span>';
        }
        $sub[] = '<div style="text-align:center;">' . $statusBadge . '</div>';

        // ── 6: AKSI (MODERN & PROFESSIONAL) ────────────────────────────
        // ✨ INI BAGIAN YANG SUDAH DIUPDATE DENGAN STYLE BARU ✨
        if (in_array($rawStatus, $pendingStatuses, true)) {
            $actionBtns  = '<div class="action-buttons-group">';
            $actionBtns .= '<button class="btn-action btn-approve" data-id="' . $id . '" title="Setujui Setoran" data-bs-toggle="tooltip">';
            $actionBtns .= '<i class="fas fa-check-circle"></i>';
            $actionBtns .= '</button>';
            $actionBtns .= '<button class="btn-action btn-reject" data-id="' . $id . '" title="Tolak Setoran" data-bs-toggle="tooltip">';
            $actionBtns .= '<i class="fas fa-times-circle"></i>';
            $actionBtns .= '</button>';
            $actionBtns .= '</div>';
        } else {
            $actionBtns  = '<div class="action-buttons-group">';
            $actionBtns .= '<button class="btn-action btn-edit" data-id="' . $id . '" title="Edit Setoran" data-bs-toggle="tooltip">';
            $actionBtns .= '<i class="fas fa-edit"></i> Edit';
            $actionBtns .= '</button>';
            $actionBtns .= '</div>';
        }
        $sub[] = '<div style="text-align:center;">' . $actionBtns . '</div>';

        $data[] = $sub;
    }

    $extra = ob_get_clean();
    if (!empty(trim($extra))) {
        @file_put_contents(__DIR__ . '/../fetch_masuk_debug.log', date('c') . " stray: $extra\n", FILE_APPEND);
    }

    http_response_code(200);
    echo json_encode([
        'draw'            => $draw,
        'recordsTotal'    => $recordsTotal,
        'recordsFiltered' => $filteredTotal,
        'data'            => $data,
    ], JSON_UNESCAPED_UNICODE);

} catch (Throwable $e) {
    $draw  = isset($_POST['draw']) ? intval($_POST['draw']) : 1;
    $extra = ob_get_clean();
    @file_put_contents(__DIR__ . '/../fetch_masuk_error.log', date('c') . ' error: ' . $e->getMessage() . "\n", FILE_APPEND);
    http_response_code(200);
    echo json_encode([
        'draw' => $draw, 'recordsTotal' => 0,
        'recordsFiltered' => 0, 'data' => [], 'error' => 'server_error',
    ], JSON_UNESCAPED_UNICODE);
}
?>