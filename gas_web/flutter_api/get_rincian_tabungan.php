<?php
// API: Get rincian tabungan per jenis
// Params: id_tabungan (GET/POST)
header('Content-Type: application/json');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit(); }
include 'connection.php';
$id_tabungan = isset($_REQUEST['id_tabungan']) ? trim($_REQUEST['id_tabungan']) : '';
if ($id_tabungan === '') { echo json_encode(["success"=>false,"message"=>"id_tabungan wajib diisi"]); exit(); }
if (empty($connect)) { echo json_encode(["success"=>false,"message"=>"Internal server error"]); exit(); }
try {
    // ============================================================
    // REVISI: Tambah Simpanan Pokok, Simpanan Wajib
    //         Ganti 'Tabungan Reguler' -> 'Tabungan Sukarela'
    // ============================================================
$jenisList = [
    'Simpanan Pokok',
    'Simpanan Wajib',
    'Tabungan Sukarela',
    'Dividen',
    'SHU',
    'Tabungan Pelajar',
    'Tabungan Lebaran',
    'Tabungan Qurban',
    'Tabungan Aqiqah',
    'Tabungan Umroh',
    'Tabungan Investasi',
    'Tabungan Daerah'
];

    // Try to resolve internal pengguna.id so we can compute outgoing (tabungan_keluar) correctly
    $user_id = null;
    $id_safe = $connect->real_escape_string($id_tabungan);
    $possibleCols = ['id_tabungan','username','no_hp','id','id_pengguna'];
    $whereParts = [];
    foreach ($possibleCols as $col) {
        $chk = $connect->query("SHOW COLUMNS FROM pengguna LIKE '$col'");
        if ($chk && $chk->num_rows > 0) $whereParts[] = "$col = '$id_safe'";
    }
    if (!empty($whereParts)) {
        $where = implode(' OR ', $whereParts);
        $q = $connect->query("SELECT id FROM pengguna WHERE ($where) LIMIT 1");
        if ($q && $q->num_rows > 0) $user_id = intval($q->fetch_assoc()['id']);
    }

    // detect which column stores jenis name to avoid schema errors
    $jenisNameCol = null;
    $chkNama = $connect->query("SHOW COLUMNS FROM jenis_tabungan LIKE 'nama'");
    $chkNamaJenis = $connect->query("SHOW COLUMNS FROM jenis_tabungan LIKE 'nama_jenis'");
    if ($chkNama && $chkNama->num_rows > 0) $jenisNameCol = 'nama';
    elseif ($chkNamaJenis && $chkNamaJenis->num_rows > 0) $jenisNameCol = 'nama_jenis';

    $data = [];
    foreach ($jenisList as $jname) {
        $totalIn = 0; $totalOut = 0;
        $ct_in = $connect->query("SHOW TABLES LIKE 'tabungan_masuk'");
        if ($ct_in && $ct_in->num_rows > 0) {
            $has_status = false;
            $c = $connect->query("SHOW COLUMNS FROM tabungan_masuk LIKE 'status'"); if ($c && $c->num_rows > 0) $has_status = true;
            $statusClause = $has_status ? " AND status = 'berhasil'" : '';

            $jenisId = null;
            if ($jenisNameCol !== null) {
                // Coba exact match, lalu fallback ke normalisasi
                $candidates = [$jname, trim(preg_replace('/\btabungan\b/i','',$jname))];
                if (strpos($jname, ':') !== false) {
                    foreach (explode(':', $jname) as $p) $candidates[] = trim($p);
                }
                if (strpos($jname, '-') !== false) {
                    foreach (explode('-', $jname) as $p) $candidates[] = trim($p);
                }
                // Jika nama adalah 'Tabungan Sukarela', juga coba nama lama sebagai fallback
                // (untuk data lama yang belum diupdate namanya)
                if ($jname === 'Tabungan Sukarela') {
                    $candidates[] = 'Simpanan Sukarela';
                    $candidates[] = 'Tabungan Reguler';
                }
                foreach (array_values(array_unique(array_filter($candidates))) as $cand) {
                    if ($cand === '') continue;
                    $jr2 = $connect->prepare("SELECT id FROM jenis_tabungan WHERE $jenisNameCol = ? LIMIT 1");
                    if (!$jr2) continue;
                    $jr2->bind_param('s', $cand);
                    $jr2->execute();
                    $rjr2 = $jr2->get_result();
                    if ($rjr2 && $rjr2->num_rows > 0) {
                        $jenisId = intval($rjr2->fetch_assoc()['id']);
                        $jr2->close();
                        break;
                    }
                    $jr2->close();
                }
            }

            if ($user_id !== null) {
                if ($jenisId !== null) {
                    $stmtIn = $connect->prepare("SELECT COALESCE(SUM(jumlah),0) AS total FROM tabungan_masuk WHERE id_pengguna = ? AND id_jenis_tabungan = ?" . $statusClause);
                    $stmtIn->bind_param('ii', $user_id, $jenisId);
                    if ($stmtIn) { $stmtIn->execute(); $rIn = $stmtIn->get_result()->fetch_assoc(); $totalIn = intval($rIn['total'] ?? 0); $stmtIn->close(); }
                } else {
                    $totalIn = 0;
                }
            } else {
                if ($jenisId !== null) {
                    $sql = "SELECT COALESCE(SUM(m.jumlah),0) AS total FROM tabungan_masuk m WHERE m.id_pengguna IN (SELECT id FROM pengguna WHERE id_tabungan = ? OR username = ? OR no_hp = ? LIMIT 1) AND m.id_jenis_tabungan = ?" . $statusClause;
                    $q = $connect->prepare($sql);
                    if ($q) { $q->bind_param('sssi', $id_tabungan, $id_tabungan, $id_tabungan, $jenisId); $q->execute(); $rIn = $q->get_result()->fetch_assoc(); $totalIn = intval($rIn['total'] ?? 0); $q->close(); }
                } else {
                    $totalIn = 0;
                }
            }
        }

        // outgoing
        if ($user_id !== null) {
            $has_status_out = false;
            $chkStatusOut = $connect->query("SHOW COLUMNS FROM tabungan_keluar LIKE 'status'"); if ($chkStatusOut && $chkStatusOut->num_rows > 0) $has_status_out = true;
            $statusClauseOut = $has_status_out ? " AND ((LOWER(TRIM(metode)) IN ('tunai_kantor','tunai kantor','tunai-kantor') AND status = 'completed') OR (LOWER(TRIM(metode)) NOT IN ('tunai_kantor','tunai kantor','tunai-kantor') AND status IN ('approved','completed')))" : "";

            $jenisId = null;
            if ($jenisNameCol !== null) {
                $candidates = [$jname, trim(preg_replace('/\btabungan\b/i','',$jname))];
                if ($jname === 'Tabungan Sukarela') {
                    $candidates[] = 'Simpanan Sukarela';
                    $candidates[] = 'Tabungan Reguler';
                }
                foreach (array_values(array_unique(array_filter($candidates))) as $cand) {
                    if ($cand === '') continue;
                    $jr = $connect->prepare("SELECT id FROM jenis_tabungan WHERE $jenisNameCol = ? LIMIT 1");
                    if (!$jr) continue;
                    $jr->bind_param('s', $cand);
                    $jr->execute(); $rjr = $jr->get_result();
                    if ($rjr && $rjr->num_rows > 0) { $jenisId = intval($rjr->fetch_assoc()['id']); $jr->close(); break; }
                    $jr->close();
                }
            }
            if ($jenisId !== null) {
                $sqlOut = "SELECT COALESCE(SUM(jumlah),0) AS total FROM tabungan_keluar WHERE id_pengguna = ? AND id_jenis_tabungan = ?" . $statusClauseOut;
                $qOut = $connect->prepare($sqlOut);
                if ($qOut) { $qOut->bind_param('ii', $user_id, $jenisId); $qOut->execute(); $rOut = $qOut->get_result()->fetch_assoc(); $totalOut = intval($rOut['total'] ?? 0); $qOut->close(); }
            }
        }

        $balance = max(0, $totalIn - $totalOut);

        // Resolve jenis id untuk response
        $jenisId = null;
        if ($jenisNameCol !== null) {
            $candidates = [$jname];
            if ($jname === 'Tabungan Sukarela') {
                $candidates[] = 'Simpanan Sukarela';
                $candidates[] = 'Tabungan Reguler';
            }
            foreach (array_values(array_unique(array_filter($candidates))) as $cand) {
                if ($cand === '') continue;
                $jr = $connect->prepare("SELECT id FROM jenis_tabungan WHERE $jenisNameCol = ? LIMIT 1");
                if (!$jr) continue;
                $jr->bind_param('s', $cand);
                $jr->execute();
                $rjr = $jr->get_result();
                if ($rjr && $rjr->num_rows > 0) { $jenisId = intval($rjr->fetch_assoc()['id']); $jr->close(); break; }
                $jr->close();
            }
        }

        $data[] = [
            'id'               => $jenisId,
            'id_jenis_tabungan'=> $jenisId,
            'jenis'            => $jname,
            'total'            => $balance,
            'total_masuk'      => $totalIn,
            'total_keluar'     => $totalOut
        ];
    }

    echo json_encode(["success"=>true, "data"=>$data]);
    exit();
} catch (Exception $e) {
    @file_put_contents(__DIR__.'/api_debug.log', date('c')." [get_rincian_tabungan] Error: ". $e->getMessage()."\n", FILE_APPEND);
    echo json_encode(["success"=>false,"message"=>"Internal server error"]);
    exit();
}
