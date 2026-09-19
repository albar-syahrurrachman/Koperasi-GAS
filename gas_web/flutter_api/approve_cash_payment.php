<?php
// flutter_api/approve_cash_payment.php
// Mark a previously requested cash cicilan as paid (called by admin app or web AJAX)
// Accepts POST JSON: { cicilan_id: 123 }

header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/connection.php';
require_once __DIR__ . '/notif_helper.php';
require_once __DIR__ . '/fcm_helper.php';
require_once __DIR__ . '/transaksi_helper.php';

$raw = file_get_contents('php://input');
$data = json_decode($raw, true);
if (!is_array($data)) {
    $data = $_POST;
}

$cicilanId = isset($data['cicilan_id']) && is_numeric($data['cicilan_id']) ? intval($data['cicilan_id']) : 0;
if ($cicilanId <= 0) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid cicilan_id']);
    exit;
}

$marker = '[CASH_REQUESTED]';

if (!$connect) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database connection failed']);
    exit;
}

try {
    // First, find the user_id and check if there are multiple pending cicilan from same user
    $checkUser = $connect->prepare(
        "SELECT id_pengguna FROM cicilan_pembayaran WHERE id = ? LIMIT 1"
    );
    if (!$checkUser) {
        throw new Exception('DB prepare failed: ' . $connect->error);
    }
    $checkUser->bind_param('i', $cicilanId);
    $checkUser->execute();
    $userRes = $checkUser->get_result();
    $userRow = $userRes ? $userRes->fetch_assoc() : null;
    $checkUser->close();
    
    if (!$userRow) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Cicilan tidak ditemukan']);
        exit;
    }
    
    $userId = intval($userRow['id_pengguna']);
    
    // Find ALL cicilan pending dari user ini dengan [CASH_REQUESTED] marker
    // dan approve semua sekaligus (untuk handle agregasi di halaman admin)
    $getAllPending = $connect->prepare(
        "SELECT id FROM cicilan_pembayaran 
         WHERE id_pengguna = ? 
           AND keterangan LIKE ? 
           AND LOWER(status) NOT IN ('paid','lunas','dibayar','success','berhasil')
         ORDER BY id ASC"
    );
    if (!$getAllPending) {
        throw new Exception('DB prepare failed: ' . $connect->error);
    }
    $pattern = "%[CASH_REQUESTED%";
    $getAllPending->bind_param('is', $userId, $pattern);
    $getAllPending->execute();
    $pendingRes = $getAllPending->get_result();
    $allCicilanIds = [];
    while ($row = $pendingRes->fetch_assoc()) {
        $allCicilanIds[] = intval($row['id']);
    }
    $getAllPending->close();
    
    if (empty($allCicilanIds)) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Tidak ada cicilan pending untuk disetujui']);
        exit;
    }
    
    // Approve semua cicilan yang pending (loop melalui masing-masing)
    require_once __DIR__ . '/notif_helper.php';
    $totalApproved = 0;
    $totalAmount = 0;
    $userForNotif = $userId; // determined earlier when fetching user
    $primaryTxId = 0;
    $primaryNoTransaksi = '';

    foreach ($allCicilanIds as $cid) {
        $sql = "UPDATE cicilan_pembayaran 
                SET status='paid', tanggal_pembayaran=NOW(), 
                    keterangan = CONCAT(keterangan, '\\n[CASH_PAID ', NOW(), ']','\\n[CASH_CONFIRMED at ', NOW(), ']') 
                WHERE id = ? 
                  AND keterangan LIKE ? 
                  AND LOWER(status) NOT IN ('paid','lunas','dibayar','success','berhasil')";
        $stmt = $connect->prepare($sql);
        if (!$stmt) {
            throw new Exception('DB prepare failed: ' . $connect->error);
        }
        $markerPattern = "%[CASH_REQUESTED%";
        $stmt->bind_param('is', $cid, $markerPattern);
        if (!$stmt->execute()) {
            throw new Exception('Failed to update cicilan ' . $cid);
        }
        if ($stmt->affected_rows > 0) {
            $totalApproved++;
        }
        $stmt->close();

        // Also update corresponding transaksi record to 'approved' status
        $txUpdateSql = "UPDATE transaksi 
                        SET status='approved', tanggal=NOW() 
                        WHERE keterangan LIKE ? 
                          AND COALESCE(NULLIF(LOWER(TRIM(status)), ''), 'pending') IN ('pending','waiting','proses','menunggu')";
        $txPattern = "%[CASH_REQUESTED cicilan {$cid}]%";
        $txStmt = $connect->prepare($txUpdateSql);
        if ($txStmt) {
            $txStmt->bind_param('s', $txPattern);
            $txStmt->execute();
            $txStmt->close();
        }

        // Resolve a canonical transaction reference for notification deep-linking.
        $txRefStmt = $connect->prepare(
            "SELECT id_transaksi, no_transaksi
             FROM transaksi
             WHERE keterangan LIKE ?
             ORDER BY id_transaksi DESC
             LIMIT 1"
        );
        if ($txRefStmt) {
            $txRefStmt->bind_param('s', $txPattern);
            if ($txRefStmt->execute()) {
                $txRefRes = $txRefStmt->get_result();
                $txRefRow = $txRefRes ? $txRefRes->fetch_assoc() : null;
                if ($txRefRow) {
                    $candidateId = intval($txRefRow['id_transaksi'] ?? 0);
                    $candidateNo = trim((string)($txRefRow['no_transaksi'] ?? ''));

                    $isBetterId = $candidateId > $primaryTxId;
                    $fillsMissingNo = $primaryNoTransaksi === '' && $candidateNo !== '';
                    if (($candidateId > 0 && $isBetterId) || $fillsMissingNo) {
                        $primaryTxId = $candidateId;
                        $primaryNoTransaksi = $candidateNo;
                    }
                }
            }
            $txRefStmt->close();
        }

        // Get cicilan details to accumulate amount
        $detailStmt = $connect->prepare(
            "SELECT id_pengguna, jumlah_cicilan, pinjaman_type, pinjaman_biasa_id, pinjaman_kredit_id, no_cicilan 
             FROM cicilan_pembayaran WHERE id = ? LIMIT 1"
        );
        if ($detailStmt) {
            $detailStmt->bind_param('i', $cid);
            if ($detailStmt->execute()) {
                $detailRes = $detailStmt->get_result();
                if ($detailRow = $detailRes->fetch_assoc()) {
                    // accumulate for summary notification
                    $notifNominal = floatval($detailRow['jumlah_cicilan']);
                    $totalAmount += $notifNominal;
                }
            }
            $detailStmt->close();
        }
    }

    // send aggregated notification
    if ($totalApproved > 0 && $userForNotif) {
        $jumlahFormatted = 'Rp ' . number_format($totalAmount, 0, ',', '.');
        $notifTitle = 'Pembayaran Cicilan Disetujui';
        $notifMsg = "Pembayaran {$totalApproved} cicilan pinjaman sebesar {$jumlahFormatted} dengan metode Cash (Bayar di kantor) telah disetujui oleh admin.";
        $notifData = [
            'count' => $totalApproved,
            'total' => $totalAmount,
            'method' => 'cash',
            'cicilan_ids' => $allCicilanIds,
            'cicilan_id' => !empty($allCicilanIds) ? intval($allCicilanIds[0]) : null,
            'id_transaksi' => $primaryTxId > 0 ? $primaryTxId : null,
            'no_transaksi' => $primaryNoTransaksi,
        ];
        safe_create_notification($connect, $userForNotif, 'cicilan_paid', $notifTitle, $notifMsg, json_encode($notifData));

        try {
            sendNotificationToUser(
                $userForNotif,
                'pembayaran_cicilan',
                'Pembayaran Cicilan Berhasil',
                'Anda telah membayar cicilan sebesar Rp ' . number_format($totalAmount, 0, ',', '.') . '.',
                [
                    'id_cicilan' => !empty($allCicilanIds) ? intval($allCicilanIds[0]) : null,
                    'cicilan_ids' => $allCicilanIds,
                    'id_transaksi' => $primaryTxId > 0 ? $primaryTxId : null,
                    'amount' => $totalAmount,
                    'method' => 'cash',
                    'total_cicilan' => $totalApproved,
                ]
            );
        } catch (Throwable $_fcmErr) {
            @file_put_contents(__DIR__ . '/api_debug.log', date('c') . " [approve_cash_payment] fcm_send_error user={$userForNotif} err=" . $_fcmErr->getMessage() . "\n", FILE_APPEND);
        }
    }

    // Return success mentioning all cicilan yang di-approve
    $message = 'Cicilan berhasil ditandai sebagai dibayar tunai. (' . $totalApproved . ' cicilan disetujui.)';
    
    // Untuk backward compatibility, kembalikan response
    echo json_encode(['success' => true, 'message' => $message, 'approved_count' => $totalApproved]);
    exit;

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
    exit;
}