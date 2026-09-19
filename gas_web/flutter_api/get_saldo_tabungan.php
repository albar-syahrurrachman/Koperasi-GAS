<?php
// API: Get Saldo Tabungan Sukarela
// Saldo ini yang ditampilkan di dashboard (saldo bebas = Tabungan Sukarela)
// Method: GET
// Params: id_tabungan
// Returns: { success: true, saldo: <int> }

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

include 'connection.php';

$id_tabungan = isset($_GET['id_tabungan']) ? trim($_GET['id_tabungan']) : '';

if ($id_tabungan === '') {
    echo json_encode(["success" => false, "message" => "id_tabungan wajib diisi"]);
    exit();
}

if (empty($connect)) {
    echo json_encode(["success" => false, "message" => "Internal server error"]);
    exit();
}

try {
    // ----------------------------------------------------------------
    // Resolve internal pengguna.id
    // ----------------------------------------------------------------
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

    // ----------------------------------------------------------------
    // Resolve ID jenis 'Tabungan Sukarela'
    // (fallback ke 'Simpanan Sukarela' dan 'Tabungan Reguler' untuk data lama)
    // ----------------------------------------------------------------
    $jenisNameCol = 'nama';
    $chkNama = $connect->query("SHOW COLUMNS FROM jenis_tabungan LIKE 'nama'");
    if (!($chkNama && $chkNama->num_rows > 0)) $jenisNameCol = 'nama_jenis';

    $sukarela_id = null;
    $jq = $connect->prepare("SELECT id FROM jenis_tabungan WHERE $jenisNameCol = ? LIMIT 1");
    if ($jq) {
        foreach (['Tabungan Sukarela', 'Simpanan Sukarela', 'Tabungan Reguler'] as $jname) {
            if ($sukarela_id !== null) break;
            $jq->bind_param('s', $jname);
            $jq->execute();
            $jr = $jq->get_result();
            if ($jr && $jr->num_rows > 0) $sukarela_id = intval($jr->fetch_assoc()['id']);
        }
        $jq->close();
    }

    // Jika jenis tidak ditemukan di master, return saldo 0
    if ($sukarela_id === null) {
        echo json_encode(["success" => true, "saldo" => 0, "note" => "Jenis Tabungan Sukarela belum ada di database"]);
        exit();
    }

    // ----------------------------------------------------------------
    // Hitung total masuk Tabungan Sukarela
    // ----------------------------------------------------------------
    $totalIn = 0;
    $ct_in = $connect->query("SHOW TABLES LIKE 'tabungan_masuk'");
    if ($ct_in && $ct_in->num_rows > 0) {
        $has_status = false;
        $c = $connect->query("SHOW COLUMNS FROM tabungan_masuk LIKE 'status'");
        if ($c && $c->num_rows > 0) $has_status = true;
        $statusClause = $has_status ? " AND status = 'berhasil'" : '';

        if ($user_id !== null) {
            $stmtIn = $connect->prepare(
                "SELECT COALESCE(SUM(jumlah),0) AS total_in FROM tabungan_masuk WHERE id_pengguna = ? AND id_jenis_tabungan = ?" . $statusClause
            );
            $stmtIn->bind_param('ii', $user_id, $sukarela_id);
            $stmtIn->execute();
            $rowIn = $stmtIn->get_result()->fetch_assoc();
            $totalIn = intval($rowIn['total_in'] ?? 0);
            $stmtIn->close();
        } else {
            $sql = "SELECT COALESCE(SUM(m.jumlah),0) AS total_in FROM tabungan_masuk m
                    WHERE m.id_pengguna IN (SELECT id FROM pengguna WHERE id_tabungan = ? OR username = ? OR no_hp = ? LIMIT 1)
                    AND m.id_jenis_tabungan = ?" . $statusClause;
            $stmtIn2 = $connect->prepare($sql);
            if ($stmtIn2) {
                $stmtIn2->bind_param('sssi', $id_tabungan, $id_tabungan, $id_tabungan, $sukarela_id);
                $stmtIn2->execute();
                $rowIn = $stmtIn2->get_result()->fetch_assoc();
                $totalIn = intval($rowIn['total_in'] ?? 0);
                $stmtIn2->close();
            }
        }
    }

    // ----------------------------------------------------------------
    // Hitung total keluar Tabungan Sukarela
    // ----------------------------------------------------------------
    $totalOut = 0;
    $ct = $connect->query("SHOW TABLES LIKE 'tabungan_keluar'");
    if ($ct && $ct->num_rows > 0) {
        $has_status_col = false;
        $chkS = $connect->query("SHOW COLUMNS FROM tabungan_keluar LIKE 'status'");
        if ($chkS && $chkS->num_rows > 0) $has_status_col = true;
        $statusClauseOut = $has_status_col
            ? " AND ((LOWER(TRIM(metode)) IN ('tunai_kantor','tunai kantor','tunai-kantor') AND status = 'completed') OR (LOWER(TRIM(metode)) NOT IN ('tunai_kantor','tunai kantor','tunai-kantor') AND status IN ('approved','completed')))"
            : "";

        if ($user_id !== null) {
            $sqlOut = "SELECT COALESCE(SUM(jumlah),0) AS total_out FROM tabungan_keluar WHERE id_pengguna = ? AND id_jenis_tabungan = ?" . $statusClauseOut;
            $stmtOut = $connect->prepare($sqlOut);
            if ($stmtOut) {
                $stmtOut->bind_param('ii', $user_id, $sukarela_id);
                $stmtOut->execute();
                $rOut = $stmtOut->get_result()->fetch_assoc();
                $totalOut = intval($rOut['total_out'] ?? 0);
                $stmtOut->close();
            }
        } else {
            $sqlOut2 = "SELECT COALESCE(SUM(jumlah),0) AS total_out FROM tabungan_keluar
                        WHERE id_pengguna IN (SELECT id FROM pengguna WHERE id_tabungan = ? OR username = ? OR no_hp = ? LIMIT 1)
                        AND id_jenis_tabungan = ?" . $statusClauseOut;
            $stmtOut2 = $connect->prepare($sqlOut2);
            if ($stmtOut2) {
                $stmtOut2->bind_param('sssi', $id_tabungan, $id_tabungan, $id_tabungan, $sukarela_id);
                $stmtOut2->execute();
                $rOut = $stmtOut2->get_result()->fetch_assoc();
                $totalOut = intval($rOut['total_out'] ?? 0);
                $stmtOut2->close();
            }
        }
    }

    $saldo = max(0, $totalIn - $totalOut);
    echo json_encode(["success" => true, "saldo" => $saldo]);
    exit();

} catch (Exception $e) {
    @file_put_contents(__DIR__ . '/api_debug.log', date('c') . " [get_saldo_tabungan] Error: " . $e->getMessage() . "\n", FILE_APPEND);
    echo json_encode(["success" => false, "message" => "Internal server error"]);
    exit();
}
