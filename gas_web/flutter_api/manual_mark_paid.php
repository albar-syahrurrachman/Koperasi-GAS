<?php
// flutter_api/manual_mark_paid.php
// Admin endpoint: mark one or more cicilan_pembayaran as paid (manual operation)
// Accepts POST JSON: { cicilan_ids: [1,2,3], admin_id: 1 }
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/connection.php';
require_once __DIR__ . '/notif_helper.php';
require_once __DIR__ . '/fcm_helper.php';
require_once __DIR__ . '/transaksi_helper.php';

$raw = file_get_contents('php://input');
$data = json_decode($raw, true);
if (!is_array($data)) $data = $_POST;

$cicilanIds = isset($data['cicilan_ids']) && is_array($data['cicilan_ids']) ? $data['cicilan_ids'] : [];
if (empty($cicilanIds)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'cicilan_ids required']);
    exit;
}

if (!$connect) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'DB connection failed']);
    exit;
}

$updated = [];
$errors = [];

// Accumulators for single aggregated transaction + notification
$totalNotifAmount   = 0.0;
$notifUid           = 0;
$notifPinjamanType  = 'biasa';
$notifBiasaId       = 0;
$notifKreditId      = 0;

mysqli_begin_transaction($connect);
try {
    $updateSql = "UPDATE cicilan_pembayaran SET status='paid', tanggal_pembayaran=NOW(), keterangan = CONCAT(COALESCE(keterangan,''), '\n[MANUAL_PAID by admin ', NOW(), ']') WHERE id = ? AND LOWER(COALESCE(status,'')) NOT IN ('paid','lunas','dibayar','success','berhasil')";
    $updateStmt = $connect->prepare($updateSql);
    if (!$updateStmt) throw new Exception('Prepare failed: ' . $connect->error);

    // Extended query to fetch cicilan details including pinjaman info
    $getCicilanStmt = $connect->prepare("SELECT id_pengguna, jumlah_cicilan, pinjaman_type, pinjaman_biasa_id, pinjaman_kredit_id, no_cicilan FROM cicilan_pembayaran WHERE id = ? LIMIT 1");
    if (!$getCicilanStmt) throw new Exception('Prepare failed: ' . $connect->error);

    // Prepare insert for transaksi; jenis will be set per pinjaman type
    $insertTx = null;

    foreach ($cicilanIds as $cidRaw) {
        $cid = intval($cidRaw);
        if ($cid <= 0) continue;

        // fetch cicilan details
        $getCicilanStmt->bind_param('i', $cid);
        $getCicilanStmt->execute();
        $r = $getCicilanStmt->get_result();
        $row = $r ? $r->fetch_assoc() : null;
        
        if (!$row) {
            $errors[] = "Cicilan {$cid} not found";
            continue;
        }
        
        $uid = intval($row['id_pengguna']);
        $nominal = floatval($row['jumlah_cicilan']);
        $pinjamanType = $row['pinjaman_type'] ?? 'biasa';
        $pinjamanBiasaId = intval($row['pinjaman_biasa_id'] ?? 0);
        $pinjamanKreditId = intval($row['pinjaman_kredit_id'] ?? 0);
        $noCicilan = intval($row['no_cicilan'] ?? 0);
        
        // Get pinjaman details for better notification
        $tenor = 0;
        $jumlahPinjaman = 0;
        if ($pinjamanType === 'biasa' && $pinjamanBiasaId > 0) {
            $pbStmt = $connect->prepare("SELECT jumlah_pinjaman, tenor FROM pinjaman_biasa WHERE id = ? LIMIT 1");
            if ($pbStmt) {
                $pbStmt->bind_param('i', $pinjamanBiasaId);
                $pbStmt->execute();
                $pbRes = $pbStmt->get_result();
                if ($pbRow = $pbRes->fetch_assoc()) {
                    $tenor = intval($pbRow['tenor'] ?? 0);
                    $jumlahPinjaman = floatval($pbRow['jumlah_pinjaman'] ?? 0);
                }
                $pbStmt->close();
            }
        } elseif ($pinjamanType === 'kredit' && $pinjamanKreditId > 0) {
            $pkStmt = $connect->prepare("SELECT harga, tenor FROM pinjaman_kredit WHERE id = ? LIMIT 1");
            if ($pkStmt) {
                $pkStmt->bind_param('i', $pinjamanKreditId);
                $pkStmt->execute();
                $pkRes = $pkStmt->get_result();
                if ($pkRow = $pkRes->fetch_assoc()) {
                    $tenor = intval($pkRow['tenor'] ?? 0);
                    $jumlahPinjaman = floatval($pkRow['harga'] ?? 0);
                }
                $pkStmt->close();
            }
        }

        $updateStmt->bind_param('i', $cid);
        $updateStmt->execute();
        if ($updateStmt->affected_rows > 0) {
            $updated[] = $cid;

            $nominalStr = 'Rp ' . number_format($nominal, 0, ',', '.');
            $approvedDescription = "Pembayaran 1 Cicilan Pinjaman sebesar {$nominalStr} dengan metode pembayaran Cash (Bayar di kantor) oleh admin berhasil.";

            $txKetApproved = "{$approvedDescription} [PEMBAYARAN_PINJAMAN] [CICILAN_ID:{$cid}] [MANUAL_PAID]";
            if ($pinjamanBiasaId > 0) {
                $txKetApproved .= " [PINJAMAN_BIASA_ID:{$pinjamanBiasaId}]";
            }
            if ($pinjamanKreditId > 0) {
                $txKetApproved .= " [PINJAMAN_KREDIT_ID:{$pinjamanKreditId}]";
            }

            if ($uid <= 0) {
                throw new Exception("ID pengguna tidak valid untuk cicilan {$cid}");
            }

            $patternCashRequested = "%[CASH_REQUESTED cicilan {$cid}]%";
            $patternCicilanMarker = "%[CICILAN_ID:{$cid}]%";

            // Update EXISTING pending cash payment transaksi for this cicilan (if any).
            $txUpdate = $connect->prepare(
                "UPDATE transaksi
                 SET status='approved', tanggal=NOW(), keterangan = ?
                 WHERE (keterangan LIKE ? OR keterangan LIKE ?)
                   AND COALESCE(NULLIF(LOWER(TRIM(status)), ''), 'pending') IN ('pending','waiting','proses','menunggu')"
            );
            if ($txUpdate) {
                $txUpdate->bind_param('sss', $txKetApproved, $patternCashRequested, $patternCicilanMarker);
                $txUpdate->execute();
                $txUpdate->close();
            }

            // Accumulate for single aggregated transaction + notification (created after loop).
            $totalNotifAmount  += $nominal;
            if ($notifUid <= 0)      $notifUid          = $uid;
            if ($notifBiasaId <= 0)  $notifBiasaId      = $pinjamanBiasaId;
            if ($notifKreditId <= 0) $notifKreditId     = $pinjamanKreditId;
            $notifPinjamanType = $pinjamanType;
        }
    }

    $updateStmt->close();
    $getCicilanStmt->close();

    // --- Single aggregated transaction record + single notification ---
    $totalPaid = count($updated);
    if ($totalPaid > 0 && $notifUid > 0) {
        $totalNominalStr = 'Rp ' . number_format($totalNotifAmount, 0, ',', '.');
        $aggDescription  = "Pembayaran {$totalPaid} Cicilan Pinjaman sebesar {$totalNominalStr} dengan metode pembayaran Cash (Bayar di kantor) oleh admin berhasil.";
        $cicIdsStr       = implode(',', $updated);
        $aggKeterangan   = "{$aggDescription} [PEMBAYARAN_PINJAMAN] [CICILAN_IDS:{$cicIdsStr}] [MANUAL_PAID]";
        if ($notifBiasaId > 0)  $aggKeterangan .= " [PINJAMAN_BIASA_ID:{$notifBiasaId}]";
        if ($notifKreditId > 0) $aggKeterangan .= " [PINJAMAN_KREDIT_ID:{$notifKreditId}]";

        $txJenis = ($notifPinjamanType === 'kredit') ? 'pembayaran_pinjaman_kredit' : 'pembayaran_pinjaman_biasa';
        $aggIdTransaksi = intval(record_transaction($connect, [
            'id_pengguna'     => $notifUid,
            'jenis_transaksi' => $txJenis,
            'jumlah'          => $totalNotifAmount,
            'saldo_sebelum'   => 0,
            'saldo_sesudah'   => 0,
            'keterangan'      => $aggKeterangan,
            'tanggal'         => date('Y-m-d H:i:s'),
            'status'          => 'approved',
        ]));

        if ($aggIdTransaksi <= 0) {
            throw new Exception("Gagal membuat riwayat transaksi pembayaran cicilan");
        }

        $bulkNotifData = [
            'cicilan_ids'   => $updated,
            'id_transaksi'  => $aggIdTransaksi,
            'total_cicilan' => $totalPaid,
            'total_amount'  => $totalNotifAmount,
            'pinjaman_type' => $notifPinjamanType,
            'method'        => 'manual',
        ];
        if ($notifBiasaId > 0)  $bulkNotifData['pinjaman_biasa_id']  = $notifBiasaId;
        if ($notifKreditId > 0) $bulkNotifData['pinjaman_kredit_id'] = $notifKreditId;

        $notifId = safe_create_notification($connect, $notifUid, 'cicilan_paid', 'Pembayaran Cicilan Pinjaman Berhasil', $aggDescription, json_encode($bulkNotifData));
        if ($notifId === false) {
            throw new Exception("Gagal membuat notifikasi pembayaran cicilan");
        }

        try {
            sendNotificationToUser(
                $notifUid,
                'pembayaran_cicilan',
                'Pembayaran Cicilan Berhasil',
                'Anda telah membayar cicilan sebesar Rp ' . number_format($totalNotifAmount, 0, ',', '.') . '.',
                [
                    'id_cicilan' => !empty($updated) ? intval($updated[0]) : null,
                    'cicilan_ids' => $updated,
                    'id_transaksi' => $aggIdTransaksi,
                    'amount' => $totalNotifAmount,
                    'method' => 'cash_manual',
                    'total_cicilan' => $totalPaid,
                ]
            );
        } catch (Throwable $_fcmErr) {
            @file_put_contents(__DIR__ . '/api_debug.log', date('c') . " [manual_mark_paid] fcm_send_error user={$notifUid} err=" . $_fcmErr->getMessage() . "\n", FILE_APPEND);
        }
    }

    mysqli_commit($connect);

    echo json_encode(['success' => true, 'updated' => $updated, 'errors' => $errors]);
} catch (Exception $e) {
    mysqli_rollback($connect);
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
