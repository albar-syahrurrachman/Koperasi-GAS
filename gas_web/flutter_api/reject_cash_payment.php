<?php
// flutter_api/reject_cash_payment.php
// Mark a previously requested cash cicilan as rejected (called by admin/petugas)
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/connection.php';
require_once __DIR__ . '/notif_helper.php';
require_once __DIR__ . '/transaksi_helper.php';

$raw = file_get_contents('php://input');
$data = json_decode($raw, true);
if (!is_array($data)) {
    $data = $_POST;
}

$cicilanId = isset($data['cicilan_id']) && is_numeric($data['cicilan_id']) ? intval($data['cicilan_id']) : 0;
$rejectionReason = isset($data['rejection_reason']) ? trim($data['rejection_reason']) : '';

if ($cicilanId <= 0) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid cicilan_id']);
    exit;
}

// Rejection reason is required
if (empty($rejectionReason)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Alasan penolakan wajib diisi']);
    exit;
}

if (!$connect) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database connection failed']);
    exit;
}

function ensure_rejected_status_supported($connect)
{
    $statusColCheck = $connect->query("SHOW COLUMNS FROM cicilan_pembayaran WHERE Field = 'status'");
    if (!$statusColCheck || !($statusRow = $statusColCheck->fetch_assoc())) {
        return;
    }

    $statusTypeOriginal = (string)($statusRow['Type'] ?? '');
    $statusTypeLower = strtolower($statusTypeOriginal);
    if (strpos($statusTypeLower, 'enum') === false || strpos($statusTypeLower, "'rejected'") !== false) {
        return;
    }

    if (preg_match("/enum\((.*)\)/i", $statusTypeOriginal, $matches) && isset($matches[1])) {
        $newType = "enum({$matches[1]},'rejected','ditolak')";
        $connect->query("ALTER TABLE cicilan_pembayaran MODIFY COLUMN status {$newType}");
    }
}

function fetch_tenor_for_cicilan($connect, $pinjamanType, $pinjamanBiasaId, $pinjamanKreditId)
{
    $tenor = 0;
    if ($pinjamanType === 'kredit' && $pinjamanKreditId > 0) {
        $stmt = $connect->prepare("SELECT tenor FROM pinjaman_kredit WHERE id = ? LIMIT 1");
        if ($stmt) {
            $stmt->bind_param('i', $pinjamanKreditId);
            if ($stmt->execute()) {
                $res = $stmt->get_result();
                if ($row = $res->fetch_assoc()) {
                    $tenor = intval($row['tenor'] ?? 0);
                }
            }
            $stmt->close();
        }
    } elseif ($pinjamanBiasaId > 0) {
        $stmt = $connect->prepare("SELECT tenor FROM pinjaman_biasa WHERE id = ? LIMIT 1");
        if ($stmt) {
            $stmt->bind_param('i', $pinjamanBiasaId);
            if ($stmt->execute()) {
                $res = $stmt->get_result();
                if ($row = $res->fetch_assoc()) {
                    $tenor = intval($row['tenor'] ?? 0);
                }
            }
            $stmt->close();
        }
    }

    return $tenor;
}

try {
    mysqli_begin_transaction($connect);

    // -----------------------------------------------------------------------
    // AGGREGATED REJECTION: handle all pending cicilan for the user instead of
    // only the single id passed in.  After performing this block we exit so the
    // legacy per‑cicilan code below is never executed.
    // -----------------------------------------------------------------------
    // ensure schema has rejection_reason and 'rejected' enum
    $colCheck = $connect->query("SHOW COLUMNS FROM cicilan_pembayaran LIKE 'rejection_reason'");
    if ($colCheck && $colCheck->num_rows === 0) {
        $connect->query("ALTER TABLE cicilan_pembayaran ADD COLUMN rejection_reason TEXT NULL AFTER keterangan");
    }
    ensure_rejected_status_supported($connect);

    // find owner of supplied cicilan
    $userId = 0;
    $chk = $connect->prepare("SELECT id_pengguna FROM cicilan_pembayaran WHERE id = ? LIMIT 1");
    if ($chk) {
        $chk->bind_param('i', $cicilanId);
        $chk->execute();
        $rchk = $chk->get_result();
        if ($rr = $rchk->fetch_assoc()) {
            $userId = intval($rr['id_pengguna']);
        }
        $chk->close();
    }
    if ($userId <= 0) {
        mysqli_rollback($connect);
        http_response_code(404);
        echo json_encode(['success'=>false,'message'=>'Cicilan tidak ditemukan']);
        exit;
    }

    // load all pending cash requests for this user
    $getAll = $connect->prepare(
        "SELECT id, jumlah_cicilan, pinjaman_type, pinjaman_biasa_id, pinjaman_kredit_id, no_cicilan, COALESCE(keterangan,'') AS keterangan
         FROM cicilan_pembayaran
         WHERE id_pengguna = ?
           AND keterangan LIKE ?
           AND LOWER(status) NOT IN ('paid','lunas','dibayar','success','berhasil','rejected','ditolak')
         ORDER BY id ASC"
    );
    if (!$getAll) throw new Exception('DB prepare failed: ' . $connect->error);
    $pat = "%[CASH_REQUESTED%";
    $getAll->bind_param('is', $userId, $pat);
    $getAll->execute();
    $ra = $getAll->get_result();
    $pendings = [];
    while ($row = $ra->fetch_assoc()) {
        $pendings[] = $row;
    }
    $getAll->close();

    if (empty($pendings)) {
        mysqli_rollback($connect);
        http_response_code(404);
        echo json_encode(['success'=>false,'message'=>'Tidak ada cicilan pending untuk ditolak']);
        exit;
    }

    $totalCount = 0;
    $totalAmount = 0;
    $firstTxId = 0;
    foreach ($pendings as $d) {
        $cid = intval($d['id']);
        $nom = floatval($d['jumlah_cicilan']);
        $ptype = strtolower(trim((string)($d['pinjaman_type'] ?? 'biasa')));
        $pbid = intval($d['pinjaman_biasa_id'] ?? 0);
        $pkid = intval($d['pinjaman_kredit_id'] ?? 0);
        $nocic = intval($d['no_cicilan'] ?? 0);
        $ten = fetch_tenor_for_cicilan($connect, $ptype, $pbid, $pkid);

        $totalCount++;
        $totalAmount += $nom;

        // update cicilan
        $base = trim(preg_replace('/\s*\[CASH_REJECTED[^\]]*\][^\r\n]*/i',' ',$d['keterangan']));
        if (stripos($base,'[CASH_REQUESTED')===false) {
            $base = trim($base.' [CASH_REQUESTED cicilan '.$cid.']');
        }
        $newk = $base."\n[CASH_REJECTED " . date('Y-m-d H:i:s') . "] Alasan: " . $rejectionReason;
        $u = $connect->prepare("UPDATE cicilan_pembayaran SET status='rejected', rejection_reason=?, tanggal_pembayaran=NULL, keterangan=? WHERE id=?");
        if ($u) {
            $u->bind_param('ssi',$rejectionReason,$newk,$cid);
            $u->execute();
            $u->close();
        }

        // update transaksi for this cicilan
        $txDesc = "Pembayaran cicilan Pinjaman ke-{$nocic} sebesar Rp" . number_format($nom,0,',','.') .
                  " dengan metode pembayaran Cash (Bayar di kantor) ditolak oleh admin. Alasan: {$rejectionReason} " .
                  "[PEMBAYARAN_PINJAMAN] [CICILAN_ID:{$cid}] [CASH_REQUESTED cicilan {$cid}] [CASH_REJECTED]";
        if ($pbid>0) $txDesc .= " [PINJAMAN_BIASA_ID:{$pbid}]";
        if ($pkid>0) $txDesc .= " [PINJAMAN_KREDIT_ID:{$pkid}]";
        $txPat = "%[CASH_REQUESTED cicilan {$cid}]%";
        $txMark = "%[CICILAN_ID:{$cid}]%";
        $txu = $connect->prepare(
            "UPDATE transaksi SET status='rejected', tanggal=NOW(), keterangan=? 
             WHERE (keterangan LIKE ? OR keterangan LIKE ?) 
               AND COALESCE(NULLIF(LOWER(TRIM(status)),''),'pending') IN ('pending','waiting','proses','menunggu')"
        );
        if ($txu) {
            $txu->bind_param('sss',$txDesc,$txPat,$txMark);
            $txu->execute();
            $firstTxId = $firstTxId ?: intval($txu->insert_id);
            $updatedTxRows += max(0,intval($txu->affected_rows));
            $txu->close();
        }

        if (!$firstTxId && $userId) {
            $jenis = ($ptype==='kredit') ? 'pembayaran_pinjaman_kredit' : 'pembayaran_pinjaman_biasa';
            $firstTxId = intval(record_transaction($connect, [
                'id_pengguna'=>$userId,
                'jenis_transaksi'=>$jenis,
                'jumlah'=>$nom,
                'saldo_sebelum'=>0,
                'saldo_sesudah'=>0,
                'keterangan'=>$txDesc,
                'tanggal'=>date('Y-m-d H:i:s'),
                'status'=>'rejected',
            ]));
        }
    }

    // send one aggregated notification
    if ($userId && $totalCount>0) {
        $jumlahFmt = 'Rp ' . number_format($totalAmount,0,',','.');
        $title = 'Pembayaran Cicilan Pinjaman Ditolak';
        $msg = "Pembayaran {$totalCount} cicilan pinjaman sebesar {$jumlahFmt} dengan metode Cash (Bayar di kantor) ditolak oleh admin. Alasan: {$rejectionReason}";

        // When we rejected multiple cicilan we may have updated/created many
        // transaksi rows.  Pick the first one as the canonical reference for
        // the client so that the notification can navigate to a valid detail
        // page and display a transaction number.  Use the existing
        // `$firstTxId` computed during the loop above.
        $primaryTxId = $firstTxId;
        $primaryNoTransaksi = '';
        if ($primaryTxId > 0) {
            $r = $connect->query(
                "SELECT no_transaksi FROM transaksi WHERE id_transaksi = " . intval($primaryTxId) . " LIMIT 1"
            );
            if ($r && ($row = $r->fetch_assoc())) {
                $primaryNoTransaksi = (string)($row['no_transaksi'] ?? '');
            }
        }

        $notifData = [
            'count'=>$totalCount,
            'total'=>$totalAmount,
            'method'=>'cash',
            'rejection_reason'=>$rejectionReason,
            'cicilan_ids'=>array_map(function($x){return intval($x['id']);},$pendings),
            // expose one transaction id/number so mobile app can fetch
            // precisely the right record instead of inventing a synthetic one.
            'id_transaksi' => $primaryTxId > 0 ? $primaryTxId : null,
            'no_transaksi' => $primaryNoTransaksi,
        ];

        $notifId = safe_create_notification($connect,$userId,'cicilan_rejected',$title,$msg,json_encode($notifData));
        if ($notifId===false) {
            $notifId = safe_create_notification($connect,$userId,'pinjaman',$title,$msg,json_encode($notifData));
        }
    }

    mysqli_commit($connect);
    echo json_encode(['success'=>true,'message'=>'Cicilan ditolak','data'=>['count'=>$totalCount,'total'=>$totalAmount,'updated_transaksi_rows'=>$updatedTxRows,'notification_id'=>$notifId]]);
    exit;


    // Check if rejection_reason column exists, if not add it
    $colCheck = $connect->query("SHOW COLUMNS FROM cicilan_pembayaran LIKE 'rejection_reason'");
    if ($colCheck && $colCheck->num_rows === 0) {
        $connect->query("ALTER TABLE cicilan_pembayaran ADD COLUMN rejection_reason TEXT NULL AFTER keterangan");
    }

    ensure_rejected_status_supported($connect);

    $detailStmt = $connect->prepare("SELECT id_pengguna, jumlah_cicilan, pinjaman_type, pinjaman_biasa_id, pinjaman_kredit_id, no_cicilan, COALESCE(keterangan,'') AS keterangan, COALESCE(status,'') AS status FROM cicilan_pembayaran WHERE id = ? LIMIT 1 FOR UPDATE");
    if (!$detailStmt) {
        throw new Exception('DB prepare failed (detail): ' . $connect->error);
    }
    $detailStmt->bind_param('i', $cicilanId);
    $detailStmt->execute();
    $detailRes = $detailStmt->get_result();
    $detail = $detailRes ? $detailRes->fetch_assoc() : null;
    $detailStmt->close();

    if (!$detail) {
        mysqli_rollback($connect);
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Cicilan tidak ditemukan']);
        exit;
    }

    $statusNow = strtolower(trim((string)($detail['status'] ?? '')));
    if (in_array($statusNow, ['paid', 'lunas', 'dibayar', 'success', 'berhasil', 'approved', 'disetujui'], true)) {
        mysqli_rollback($connect);
        http_response_code(409);
        echo json_encode(['success' => false, 'message' => 'Cicilan sudah lunas/disetujui dan tidak dapat ditolak']);
        exit;
    }

    $uid = intval($detail['id_pengguna'] ?? 0);
    $nominal = floatval($detail['jumlah_cicilan'] ?? 0);
    $pinjamanType = strtolower(trim((string)($detail['pinjaman_type'] ?? 'biasa')));
    $pinjamanBiasaId = intval($detail['pinjaman_biasa_id'] ?? 0);
    $pinjamanKreditId = intval($detail['pinjaman_kredit_id'] ?? 0);
    $noCicilan = intval($detail['no_cicilan'] ?? 0);
    $tenor = fetch_tenor_for_cicilan($connect, $pinjamanType, $pinjamanBiasaId, $pinjamanKreditId);
    $nominalStr = 'Rp ' . number_format($nominal, 0, ',', '.');
    $installmentLabel = $noCicilan > 0
        ? "Pembayaran cicilan Pinjaman ke-{$noCicilan}" . ($tenor > 0 ? " dari {$tenor}" : '')
        : 'Pembayaran cicilan Pinjaman';
    $rejectedDescription = "{$installmentLabel} sebesar {$nominalStr} dengan metode pembayaran Cash (Bayar di kantor) ditolak oleh admin. Alasan: {$rejectionReason}";

    $txKeteranganRejected = "{$rejectedDescription} [PEMBAYARAN_PINJAMAN] [CICILAN_ID:{$cicilanId}] [CASH_REQUESTED cicilan {$cicilanId}] [CASH_REJECTED]";
    if ($pinjamanBiasaId > 0) {
        $txKeteranganRejected .= " [PINJAMAN_BIASA_ID:{$pinjamanBiasaId}]";
    }
    if ($pinjamanKreditId > 0) {
        $txKeteranganRejected .= " [PINJAMAN_KREDIT_ID:{$pinjamanKreditId}]";
    }

    $baseKeterangan = (string)($detail['keterangan'] ?? '');
    $baseKeterangan = preg_replace('/\s*\[CASH_REJECTED[^\]]*\][^\r\n]*/i', ' ', $baseKeterangan);
    $baseKeterangan = trim((string)preg_replace('/\s+/', ' ', (string)$baseKeterangan));
    if (stripos($baseKeterangan, '[CASH_REQUESTED') === false) {
        $baseKeterangan = trim($baseKeterangan . ' [CASH_REQUESTED cicilan ' . $cicilanId . ']');
    }
    $newKeterangan = trim($baseKeterangan) . "\n[CASH_REJECTED " . date('Y-m-d H:i:s') . "] Alasan: " . $rejectionReason;

    $sql = "UPDATE cicilan_pembayaran 
            SET status = 'rejected', 
                rejection_reason = ?,
                tanggal_pembayaran = NULL,
                keterangan = ?
            WHERE id = ?";
    $stmt = $connect->prepare($sql);
    if (!$stmt) {
        throw new Exception('DB prepare failed: ' . $connect->error);
    }
    $stmt->bind_param('ssi', $rejectionReason, $newKeterangan, $cicilanId);
    $stmt->execute();
    $stmt->close();

    $patternCashRequested = "%[CASH_REQUESTED cicilan {$cicilanId}]%";
    $patternCicilanMarker = "%[CICILAN_ID:{$cicilanId}]%";

    $transUpdate = $connect->prepare(
        "UPDATE transaksi
         SET status='rejected',
             tanggal=NOW(),
             keterangan = ?
         WHERE (keterangan LIKE ? OR keterangan LIKE ?)
           AND COALESCE(NULLIF(LOWER(TRIM(status)), ''), 'pending') IN ('pending','waiting','proses','menunggu')"
    );
    $updatedTxRows = 0;
    if ($transUpdate) {
        $transUpdate->bind_param('sss', $txKeteranganRejected, $patternCashRequested, $patternCicilanMarker);
        $transUpdate->execute();
        $updatedTxRows = max(0, intval($transUpdate->affected_rows));
        $transUpdate->close();
    }

    $txId = 0;
    $txFind = $connect->prepare("SELECT id_transaksi FROM transaksi WHERE (keterangan LIKE ? OR keterangan LIKE ?) ORDER BY id_transaksi DESC LIMIT 1");
    if ($txFind) {
        $txFind->bind_param('ss', $patternCashRequested, $patternCicilanMarker);
        if ($txFind->execute()) {
            $txRes = $txFind->get_result();
            if ($txRow = $txRes->fetch_assoc()) {
                $txId = intval($txRow['id_transaksi'] ?? 0);
            }
        }
        $txFind->close();
    }

    if ($txId <= 0 && $uid > 0) {
        $txKet = $txKeteranganRejected;
        $txJenis = ($pinjamanType === 'kredit') ? 'pembayaran_pinjaman_kredit' : 'pembayaran_pinjaman_biasa';
        $txId = intval(record_transaction($connect, [
            'id_pengguna' => $uid,
            'jenis_transaksi' => $txJenis,
            'jumlah' => $nominal,
            'saldo_sebelum' => 0,
            'saldo_sesudah' => 0,
            'keterangan' => $txKet,
            'tanggal' => date('Y-m-d H:i:s'),
            'status' => 'rejected',
        ]));
    }

    $notifId = false;
    if ($uid > 0) {
        $title = 'Pembayaran Cicilan Pinjaman Ditolak';
        $message = $rejectedDescription;
        $notifData = [
            'cicilan_id' => $cicilanId,
            'id_transaksi' => $txId > 0 ? $txId : null,
            'no_cicilan' => $noCicilan,
            'amount' => $nominal,
            'tenor' => $tenor,
            'pinjaman_type' => $pinjamanType,
            'status' => 'rejected',
            'method' => 'cash',
            'rejection_reason' => $rejectionReason,
            'pinjaman_biasa_id' => $pinjamanBiasaId > 0 ? $pinjamanBiasaId : null,
            'pinjaman_kredit_id' => $pinjamanKreditId > 0 ? $pinjamanKreditId : null,
        ];

        $notifId = safe_create_notification($connect, $uid, 'cicilan_rejected', $title, $message, json_encode($notifData));
        if ($notifId === false) {
            $notifId = safe_create_notification($connect, $uid, 'pinjaman', $title, $message, json_encode($notifData));
        }
    }

    mysqli_commit($connect);

    echo json_encode([
        'success' => true,
        'message' => 'Cicilan ditolak',
        'data' => [
            'cicilan_id' => $cicilanId,
            'id_transaksi' => $txId,
            'updated_transaksi_rows' => $updatedTxRows,
            'notification_id' => $notifId,
        ],
    ]);
} catch (Exception $e) {
    mysqli_rollback($connect);
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
