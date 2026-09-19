<?php
// API: Bayar Simpanan Wajib Bulanan (Rp 15.000/bulan)
// Method: POST
// Body: { id_pengguna: int, pin: string, bulan: int (opsional), tahun: int (opsional) }
// Returns: { success: bool, message: string }

header('Content-Type: application/json');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit(); }
include 'connection.php';

@require_once __DIR__ . '/notif_helper.php';
@require_once __DIR__ . '/fcm_helper.php';
@require_once __DIR__ . '/../otp_helper.php';
@require_once __DIR__ . '/../config/fonnte_constants.php';
@require_once __DIR__ . '/no_transaksi_helper.php';

$rawInput = file_get_contents('php://input');
$input    = json_decode($rawInput, true) ?: [];
if (empty($input) && !empty($_POST)) $input = $_POST;

$id_pengguna = intval($input['id_pengguna'] ?? 0);
$pin         = trim($input['pin'] ?? '');
$bulan       = intval($input['bulan'] ?? date('n'));
$tahun       = intval($input['tahun'] ?? date('Y'));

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

    // 2. Cek apakah bulan ini sudah bayar
    $tbl = $connect->query("SHOW TABLES LIKE 'simpanan_wajib'");
    if ($tbl && $tbl->num_rows > 0) {
        $q = $connect->prepare(
            "SELECT id FROM simpanan_wajib WHERE id_pengguna = ? AND bulan = ? AND tahun = ? LIMIT 1"
        );
        $q->bind_param('iii', $id_pengguna, $bulan, $tahun);
        $q->execute();
        if ($q->get_result()->num_rows > 0) {
            $q->close();
            $namaBulan = ['','Januari','Februari','Maret','April','Mei','Juni',
                          'Juli','Agustus','September','Oktober','November','Desember'];
            $label = ($namaBulan[$bulan] ?? $bulan) . ' ' . $tahun;
            echo json_encode(["success" => false, "message" => "Simpanan Wajib bulan $label sudah dibayar"]);
            exit();
        }
        $q->close();
    }

    // 3. Cari id jenis 'Simpanan Wajib' dan 'Tabungan Sukarela'
    $jenisNameCol = 'nama';
    $chk = $connect->query("SHOW COLUMNS FROM jenis_tabungan LIKE 'nama'");
    if (!($chk && $chk->num_rows > 0)) $jenisNameCol = 'nama_jenis';

    $jenisId = null;
    $jq = $connect->prepare("SELECT id FROM jenis_tabungan WHERE $jenisNameCol = 'Simpanan Wajib' LIMIT 1");
    if ($jq) {
        $jq->execute();
        $jr = $jq->get_result();
        if ($jr && $jr->num_rows > 0) {
            $jenisId = intval($jr->fetch_assoc()['id']);
        }
        $jq->close();
    }

    if ($jenisId === null) {
        $jenisCols = [];
        $colRes = $connect->query("SHOW COLUMNS FROM jenis_tabungan");
        if ($colRes) {
            while ($col = $colRes->fetch_assoc()) {
                $jenisCols[] = $col['Field'];
            }
        }

        $insertCols = [];
        $insertVals = [];

        if ($jenisNameCol === 'nama' && in_array('nama', $jenisCols, true)) {
            $insertCols[] = 'nama';
            $insertVals[] = "'Simpanan Wajib'";
        } elseif (in_array('nama_jenis', $jenisCols, true)) {
            $insertCols[] = 'nama_jenis';
            $insertVals[] = "'Simpanan Wajib'";
        }

        if (in_array('setoran_minimum', $jenisCols, true)) {
            $insertCols[] = 'setoran_minimum';
            $insertVals[] = '0';
        }
        if (in_array('saldo_minimum', $jenisCols, true)) {
            $insertCols[] = 'saldo_minimum';
            $insertVals[] = '0';
        }
        if (in_array('biaya_administrasi', $jenisCols, true)) {
            $insertCols[] = 'biaya_administrasi';
            $insertVals[] = '0';
        }
        if (in_array('status', $jenisCols, true)) {
            $insertCols[] = 'status';
            $insertVals[] = '1';
        }

        if (!empty($insertCols)) {
            $sqlInsertJenis = "INSERT INTO jenis_tabungan (" . implode(', ', $insertCols) . ") VALUES (" . implode(', ', $insertVals) . ")";
            $insertJenis = $connect->prepare($sqlInsertJenis);
            if ($insertJenis) {
                $insertJenis->execute();
                $insertJenis->close();

                $jq = $connect->prepare("SELECT id FROM jenis_tabungan WHERE $jenisNameCol = 'Simpanan Wajib' LIMIT 1");
                if ($jq) {
                    $jq->execute();
                    $jr = $jq->get_result();
                    if ($jr && $jr->num_rows > 0) $jenisId = intval($jr->fetch_assoc()['id']);
                    $jq->close();
                }
            }
        }
    }

    if ($jenisId === null) {
        echo json_encode(["success" => false, "message" => "Jenis 'Simpanan Wajib' tidak siap. Silakan buka halaman pengaturan jenis tabungan terlebih dahulu."]);
        exit();
    }

    $jenisSukarelaId = null;
    $jqS = $connect->prepare("SELECT id FROM jenis_tabungan WHERE $jenisNameCol = ? LIMIT 1");
    if ($jqS) {
        foreach (['Tabungan Sukarela', 'Simpanan Sukarela', 'Tabungan Reguler'] as $namaSukarela) {
            if ($jenisSukarelaId !== null) break;
            $jqS->bind_param('s', $namaSukarela);
            $jqS->execute();
            $jrS = $jqS->get_result();
            if ($jrS && $jrS->num_rows > 0) {
                $jenisSukarelaId = intval($jrS->fetch_assoc()['id']);
            }
        }
        $jqS->close();
    }

    if ($jenisSukarelaId === null) {
        echo json_encode([
            "success" => false,
            "message" => "Jenis Tabungan Sukarela tidak ditemukan"
        ]);
        exit();
    }

    $jumlah    = 15000;
    $namaBulan = ['','Januari','Februari','Maret','April','Mei','Juni',
                  'Juli','Agustus','September','Oktober','November','Desember'];
    $labelBulan = ($namaBulan[$bulan] ?? $bulan) . ' ' . $tahun;
    $keterangan = 'Simpanan Wajib ' . $labelBulan;

    // 4. Pastikan saldo Tabungan Sukarela cukup untuk pembayaran
    $hasTabunganMasukStatus = false;
    $statusInCheck = $connect->query("SHOW COLUMNS FROM tabungan_masuk LIKE 'status'");
    if ($statusInCheck && $statusInCheck->num_rows > 0) $hasTabunganMasukStatus = true;
    $statusClauseIn = $hasTabunganMasukStatus ? " AND status = 'berhasil'" : '';

    $totalIn = 0;
    $stmtIn = $connect->prepare(
        "SELECT COALESCE(SUM(jumlah),0) AS total_in
         FROM tabungan_masuk
         WHERE id_pengguna = ? AND id_jenis_tabungan = ?" . $statusClauseIn
    );
    if ($stmtIn) {
        $stmtIn->bind_param('ii', $id_pengguna, $jenisSukarelaId);
        $stmtIn->execute();
        $rowIn = $stmtIn->get_result()->fetch_assoc();
        $totalIn = intval($rowIn['total_in'] ?? 0);
        $stmtIn->close();
    }

    $hasTabunganKeluarStatus = false;
    $statusOutCheck = $connect->query("SHOW COLUMNS FROM tabungan_keluar LIKE 'status'");
    if ($statusOutCheck && $statusOutCheck->num_rows > 0) $hasTabunganKeluarStatus = true;
    $statusClauseOut = $hasTabunganKeluarStatus
        ? " AND ((LOWER(TRIM(metode)) IN ('tunai_kantor','tunai kantor','tunai-kantor') AND status = 'completed') OR (LOWER(TRIM(metode)) NOT IN ('tunai_kantor','tunai kantor','tunai-kantor') AND status IN ('approved','completed')))"
        : "";

    $totalOut = 0;
    $stmtOut = $connect->prepare(
        "SELECT COALESCE(SUM(jumlah),0) AS total_out
         FROM tabungan_keluar
         WHERE id_pengguna = ? AND id_jenis_tabungan = ?" . $statusClauseOut
    );
    if ($stmtOut) {
        $stmtOut->bind_param('ii', $id_pengguna, $jenisSukarelaId);
        $stmtOut->execute();
        $rowOut = $stmtOut->get_result()->fetch_assoc();
        $totalOut = intval($rowOut['total_out'] ?? 0);
        $stmtOut->close();
    }

    $saldoSukarela = max(0, $totalIn - $totalOut);
    if ($saldoSukarela < $jumlah) {
        echo json_encode([
            "success" => false,
            "message" => "Saldo Tabungan Sukarela tidak cukup",
            "saldo_sukarela" => $saldoSukarela,
            "jumlah_wajib" => $jumlah,
        ]);
        exit();
    }

    // 5. Ambil saldo sebelum untuk tabel transaksi
    $saldoSebelum = $saldoSukarela;
    $saldoSesudah = max(0, $saldoSukarela - $jumlah);

    // 6. Simpan transaksi
    $connect->begin_transaction();

    $hasColumn = function($table, $column) use ($connect) {
        $tableEsc = $connect->real_escape_string($table);
        $colEsc = $connect->real_escape_string($column);
        $q = $connect->query("SHOW COLUMNS FROM `{$tableEsc}` LIKE '{$colEsc}'");
        return ($q && $q->num_rows > 0);
    };

    // Catat pengurangan dari Tabungan Sukarela
    $tabunganKeluarCols = ['id_pengguna', 'id_jenis_tabungan', 'jumlah', 'keterangan'];
    $tabunganKeluarVals = ['?', '?', '?', '?'];
    if ($hasColumn('tabungan_keluar', 'metode')) {
        $tabunganKeluarCols[] = 'metode';
        $tabunganKeluarVals[] = "'saldo_bebas'";
    }
    if ($hasColumn('tabungan_keluar', 'status')) {
        $tabunganKeluarCols[] = 'status';
        $tabunganKeluarVals[] = "'approved'";
    }
    if ($hasColumn('tabungan_keluar', 'schedule_date')) {
        $tabunganKeluarCols[] = 'schedule_date';
        $tabunganKeluarVals[] = 'NULL';
    }

    $keteranganKeluar = 'Pembayaran ' . $keterangan;
    $sqlKeluar = "INSERT INTO tabungan_keluar (" . implode(', ', $tabunganKeluarCols) . ") VALUES (" . implode(', ', $tabunganKeluarVals) . ")";
    $sk = $connect->prepare($sqlKeluar);
    if (!$sk) {
        $connect->rollback();
        echo json_encode(["success" => false, "message" => "Gagal menyiapkan pengurangan saldo"]);
        exit();
    }
    $sk->bind_param('iids', $id_pengguna, $jenisSukarelaId, $jumlah, $keteranganKeluar);
    if (!$sk->execute()) {
        $err = $sk->error;
        $sk->close();
        $connect->rollback();
        echo json_encode(["success" => false, "message" => $err]);
        exit();
    }
    $sk->close();

    $tabunganMasukCols = ['id_pengguna', 'id_jenis_tabungan', 'jumlah', 'keterangan'];
    $tabunganMasukVals = ['?', '?', '?', '?'];
    if ($hasColumn('tabungan_masuk', 'status')) {
        $tabunganMasukCols[] = 'status';
        $tabunganMasukVals[] = "'berhasil'";
    }
    $sqlMasuk = "INSERT INTO tabungan_masuk (" . implode(', ', $tabunganMasukCols) . ") VALUES (" . implode(', ', $tabunganMasukVals) . ")";
    $sm = $connect->prepare($sqlMasuk);
    if (!$sm) {
        $connect->rollback();
        echo json_encode(["success" => false, "message" => "Gagal menyiapkan simpanan masuk"]);
        exit();
    }
    $sm->bind_param('iids', $id_pengguna, $jenisId, $jumlah, $keterangan);
    if (!$sm->execute()) {
        $err = $sm->error;
        $sm->close();
        $connect->rollback();
        echo json_encode(["success" => false, "message" => $err]);
        exit();
    }
    $sm->close();

    // Insert ke tabel simpanan_wajib (jika ada)
    $tbl2 = $connect->query("SHOW TABLES LIKE 'simpanan_wajib'");
    if ($tbl2 && $tbl2->num_rows > 0) {
        $swCols = ['id_pengguna', 'bulan', 'tahun', 'jumlah'];
        $swVals = ['?', '?', '?', '?'];

        if ($hasColumn('simpanan_wajib', 'tanggal_bayar')) {
            $swCols[] = 'tanggal_bayar';
            $swVals[] = 'NOW()';
        }
        if ($hasColumn('simpanan_wajib', 'status')) {
            $swCols[] = 'status';
            $swVals[] = "'lunas'";
        }

        $sqlWajib = "INSERT INTO simpanan_wajib (" . implode(', ', $swCols) . ") VALUES (" . implode(', ', $swVals) . ")";
        $sw = $connect->prepare($sqlWajib);
        if (!$sw) {
            $connect->rollback();
            echo json_encode(["success" => false, "message" => "Gagal menyiapkan simpanan wajib"]);
            exit();
        }
        $sw->bind_param('iiid', $id_pengguna, $bulan, $tahun, $jumlah);
        $sw->execute();
        if ($sw->errno) {
            $err = $sw->error;
            $sw->close();
            $connect->rollback();
            echo json_encode(["success" => false, "message" => $err]);
            exit();
        }
        $sw->close();
    }

    // TAMBAHAN: Insert ke tabel transaksi untuk generate no_transaksi
    $keteranganTransaksi = "Pembayaran Simpanan Wajib periode bulan {$labelBulan} sebesar Rp " . number_format($jumlah, 0, ',', '.') . " berhasil.";
    $jenisTrans = 'simpanan_wajib';
    $statusTrans = 'approved';
    $stmtTrans = $connect->prepare(
        "INSERT INTO transaksi (id_pengguna, jenis_transaksi, jumlah, saldo_sebelum, saldo_sesudah, keterangan, tanggal, status)
         VALUES (?, ?, ?, ?, ?, ?, NOW(), ?)"
    );
    if ($stmtTrans) {
        $stmtTrans->bind_param('isdddss', $id_pengguna, $jenisTrans, $jumlah, $saldoSebelum, $saldoSesudah, $keteranganTransaksi, $statusTrans);
        $stmtTrans->execute();
        $newTransId = $connect->insert_id;
        $stmtTrans->close();

        // Generate no_transaksi: SWJ-YYYYMMDD-XXXXXX
        $noTransaksi = false;
        if ($newTransId > 0) {
            $kodeTrans = 'SWJ';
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
    } else {
        $noTransaksi = false;
    }

    $connect->commit();

    // 7. Create inbox notification + send FCM push (non-fatal)
    try {
        $notifTitle = 'Simpanan Wajib Berhasil';
        $notifMessage = "Pembayaran Simpanan Wajib periode bulan {$labelBulan} sebesar Rp " . number_format($jumlah, 0, ',', '.') . " berhasil";

        $notifDataArr = [
            'status' => 'approved',
            'jenis_transaksi' => 'simpanan_wajib',
            'jenis_tabungan' => 'Simpanan Wajib',
            'jumlah' => (float)$jumlah,
            'bulan' => $bulan,
            'tahun' => $tahun,
            'label_bulan' => $labelBulan,
            'type' => 'tabungan',
            'keterangan' => $keteranganTransaksi,
            'no_transaksi' => $noTransaksi ?: '',
        ];
        $notifDataJson = json_encode($notifDataArr, JSON_UNESCAPED_UNICODE);

        $notifCreated = false;
        if (function_exists('safe_create_notification')) {
            $nid = safe_create_notification(
                $connect,
                $id_pengguna,
                'tabungan',
                $notifTitle,
                $notifMessage,
                $notifDataJson
            );
            $notifCreated = ($nid !== false);
            @file_put_contents(
                __DIR__ . '/api_debug.log',
                date('c') . " [bayar_simpanan_wajib] NOTIF_" . ($notifCreated ? 'CREATED' : 'SKIPPED') . " user={$id_pengguna} title={$notifTitle}\n",
                FILE_APPEND
            );
        }

        $pushSent = false;
        if (function_exists('sendNotificationToUser')) {
            $pushSent = sendNotificationToUser(
                (int)$id_pengguna,
                'tabungan',
                $notifTitle,
                $notifMessage,
                $notifDataArr
            );
            @file_put_contents(
                __DIR__ . '/api_debug.log',
                date('c') . " [bayar_simpanan_wajib] FCM_" . ($pushSent ? 'SENT' : 'NOT_SENT') . " user={$id_pengguna} title={$notifTitle}\n",
                FILE_APPEND
            );
        }

        if (defined('FONNTE_TOKEN') && !empty(FONNTE_TOKEN) && function_exists('sendWhatsAppMessage')) {
            $waNama = 'Bapak/Ibu';
            $namaCol = null;
            $chkNama = $connect->query("SHOW COLUMNS FROM pengguna LIKE 'nama'");
            if ($chkNama && $chkNama->num_rows > 0) {
                $namaCol = 'nama';
            } else {
                $chkNama2 = $connect->query("SHOW COLUMNS FROM pengguna LIKE 'nama_lengkap'");
                if ($chkNama2 && $chkNama2->num_rows > 0) {
                    $namaCol = 'nama_lengkap';
                }
            }

            $waNoHp = '';
            $waQ = null;
            if ($namaCol !== null) {
                $waQ = $connect->prepare("SELECT no_hp, {$namaCol} AS nama_pengguna FROM pengguna WHERE id = ? LIMIT 1");
            } else {
                $waQ = $connect->prepare("SELECT no_hp, '' AS nama_pengguna FROM pengguna WHERE id = ? LIMIT 1");
            }
            if ($waQ) {
                $waQ->bind_param('i', $id_pengguna);
                if ($waQ->execute()) {
                    $waRes = $waQ->get_result();
                    if ($waRes && $waRes->num_rows > 0) {
                        $waRow = $waRes->fetch_assoc();
                        $waNoHp = trim((string)($waRow['no_hp'] ?? ''));
                        $namaPengguna = trim((string)($waRow['nama_pengguna'] ?? ''));
                        if ($namaPengguna !== '') {
                            $waNama = $namaPengguna;
                        }
                    }
                }
                $waQ->close();
            }

            $waMessage = "Yth. {$waNama},\n\n";
            $waMessage .= "Kami informasikan bahwa pembayaran Simpanan Wajib Anda sebesar Rp " . number_format($jumlah, 0, ',', '.') . " untuk periode bulan {$labelBulan} berhasil.\n\n";
            $waMessage .= "Terima kasih telah melakukan pembayaran Simpanan Wajib.\n\n";
            $waMessage .= "Jika mengalami kendala, silakan hubungi Admin GAS di +62 811-1056-9900.\n\n";
            $waMessage .= "Terima kasih.";

            if ($waNoHp !== '') {
                $waResult = @sendWhatsAppMessage($waNoHp, $waMessage, FONNTE_TOKEN);
                @file_put_contents(
                    __DIR__ . '/api_debug.log',
                    date('c') . " [bayar_simpanan_wajib] WA_" . (!empty($waResult['success']) ? 'SENT' : 'NOT_SENT') . " user={$id_pengguna} no_hp={$waNoHp}\n",
                    FILE_APPEND
                );
            }
        }
    } catch (Exception $notifEx) {
        @file_put_contents(
            __DIR__ . '/api_debug.log',
            date('c') . " [bayar_simpanan_wajib] NOTIF_EXCEPTION user={$id_pengguna} err=" . $notifEx->getMessage() . "\n",
            FILE_APPEND
        );
    }

    echo json_encode([
        "success" => true,
        "message" => "$keterangan berhasil dibayar",
        "jumlah" => $jumlah,
        "label_bulan" => $labelBulan,
        "no_transaksi" => $noTransaksi ?: '',
        "saldo_sukarela_tersisa" => max(0, $saldoSukarela - $jumlah)
    ]);
    exit();

} catch (Exception $e) {
    if (isset($connect)) $connect->rollback();
    echo json_encode(["success" => false, "message" => $e->getMessage()]);
    exit();
}