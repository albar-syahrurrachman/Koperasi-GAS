<?php
// API: Bayar Simpanan Pokok
// Method: POST
// Body: { id_pengguna: int, pin: string }
// Returns: { success: bool, message: string }
header('Content-Type: application/json');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit(); }
include 'connection.php';

@require_once __DIR__ . '/no_transaksi_helper.php';

$rawInput = file_get_contents('php://input');
$input    = json_decode($rawInput, true) ?: [];
if (empty($input) && !empty($_POST)) $input = $_POST;

$id_pengguna = intval($input['id_pengguna'] ?? 0);
$pin         = trim($input['pin'] ?? '');

if ($id_pengguna <= 0) { echo json_encode(["success" => false, "message" => "id_pengguna wajib diisi"]); exit(); }
if (empty($pin))       { echo json_encode(["success" => false, "message" => "PIN wajib diisi"]); exit(); }
if (empty($connect))   { echo json_encode(["success" => false, "message" => "Internal server error"]); exit(); }

try {
    // 1. Verifikasi PIN
    $qp = $connect->prepare("SELECT pin FROM pengguna WHERE id = ? LIMIT 1");
    $qp->bind_param('i', $id_pengguna);
    $qp->execute();
    $rp = $qp->get_result()->fetch_assoc();
    $qp->close();

    if (!$rp || empty($rp['pin']) || !password_verify($pin, $rp['pin'])) {
        echo json_encode(["success" => false, "message" => "PIN tidak valid"]); exit();
    }

    // 2. Cek apakah sudah pernah bayar
    $tbl = $connect->query("SHOW TABLES LIKE 'simpanan_pokok'");
    if ($tbl && $tbl->num_rows > 0) {
        $q = $connect->prepare("SELECT id FROM simpanan_pokok WHERE id_pengguna = ? LIMIT 1");
        $q->bind_param('i', $id_pengguna);
        $q->execute();
        if ($q->get_result()->num_rows > 0) {
            $q->close();
            echo json_encode(["success" => false, "message" => "Simpanan Pokok sudah pernah dibayar sebelumnya"]); exit();
        }
        $q->close();
    }

    // 3. Cari id jenis 'Simpanan Pokok'
    $jenisNameCol = 'nama';
    $chk = $connect->query("SHOW COLUMNS FROM jenis_tabungan LIKE 'nama'");
    if (!($chk && $chk->num_rows > 0)) $jenisNameCol = 'nama_jenis';

    $jenisId = null;
    $jq = $connect->prepare("SELECT id FROM jenis_tabungan WHERE $jenisNameCol = 'Simpanan Pokok' LIMIT 1");
    if ($jq) {
        $jq->execute();
        $jr = $jq->get_result();
        if ($jr && $jr->num_rows > 0) $jenisId = intval($jr->fetch_assoc()['id']);
        $jq->close();
    }

    if ($jenisId === null) {
        echo json_encode(["success" => false, "message" => "Jenis 'Simpanan Pokok' tidak ditemukan. Pastikan sudah menjalankan migration SQL."]);
        exit();
    }

    $jumlah = 100000;

    // 4. Simpan transaksi
    $connect->begin_transaction();

    // Insert tabungan_masuk
    $sm = $connect->prepare(
        "INSERT INTO tabungan_masuk (id_pengguna, id_jenis_tabungan, jumlah, keterangan, status) VALUES (?, ?, ?, 'Simpanan Pokok - Pembayaran Awal', 'berhasil')"
    );
    $sm->bind_param('iid', $id_pengguna, $jenisId, $jumlah);
    if (!$sm->execute()) {
        $err = $sm->error;
        $sm->close();
        $connect->rollback();
        echo json_encode(["success" => false, "message" => $err]);
        exit();
    }
    $sm->close();

    // Insert ke tabel simpanan_pokok (jika ada)
    $tbl2 = $connect->query("SHOW TABLES LIKE 'simpanan_pokok'");
    if ($tbl2 && $tbl2->num_rows > 0) {
        $sp = $connect->prepare("INSERT IGNORE INTO simpanan_pokok (id_pengguna, jumlah, status) VALUES (?, ?, 'lunas')");
        $sp->bind_param('id', $id_pengguna, $jumlah);
        $sp->execute();
        $sp->close();
    }

    // TAMBAHAN: Insert ke tabel transaksi untuk generate no_transaksi
    $keteranganTransaksi = "Pembayaran Simpanan Pokok sebesar Rp " . number_format($jumlah, 0, ',', '.') . " berhasil.";
    $jenisTrans = 'simpanan_pokok';
    $statusTrans = 'approved';
    $saldoSebelum = 0.00;
    $saldoSesudah = 0.00;
    $noTransaksi = false;

    $stmtTrans = $connect->prepare(
        "INSERT INTO transaksi (id_pengguna, jenis_transaksi, jumlah, saldo_sebelum, saldo_sesudah, keterangan, tanggal, status)
         VALUES (?, ?, ?, ?, ?, ?, NOW(), ?)"
    );
    if ($stmtTrans) {
        $stmtTrans->bind_param('isdddss', $id_pengguna, $jenisTrans, $jumlah, $saldoSebelum, $saldoSesudah, $keteranganTransaksi, $statusTrans);
        $stmtTrans->execute();
        $newTransId = $connect->insert_id;
        $stmtTrans->close();

        // Generate no_transaksi: SPK-YYYYMMDD-XXXXXX
        if ($newTransId > 0) {
            $kodeTrans = 'SPK';
            $tanggalTrans = date('Ymd');
            $paddedId = str_pad($newTransId, 6, '0', STR_PAD_LEFT);
            $noTransaksi = $kodeTrans . '-' . $tanggalTrans . '-' . $paddedId;
            $stmtUpdateNo = $connect->prepare("UPDATE transaksi SET no_transaksi = ? WHERE id_transaksi = ?");
            if ($stmtUpdateNo) {
                $stmtUpdateNo->bind_param('si', $noTransaksi, $newTransId);
                $stmtUpdateNo->execute();
                $stmtUpdateNo->close();
            }
        }
    }

    $connect->commit();

    echo json_encode([
        "success" => true,
        "message" => "Simpanan Pokok sebesar Rp 100.000 berhasil dibayar",
        "no_transaksi" => $noTransaksi ?: '',
        "keterangan" => $keteranganTransaksi,
        "status" => "approved",
        "jenis_transaksi" => "simpanan_pokok",
    ]);
    exit();

} catch (Exception $e) {
    if (isset($connect)) $connect->rollback();
    echo json_encode(["success" => false, "message" => $e->getMessage()]);
    exit();
}