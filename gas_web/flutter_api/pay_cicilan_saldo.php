<?php
// flutter_api/pay_cicilan_saldo.php
// Membayar cicilan pinjaman menggunakan saldo bebas pengguna.
// Accepts POST JSON/form:
// {
//   "payer_user_id": 123,
//   "cicilan_ids": [1,2,3],
//   "pin": "123456"
// }

header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/connection.php';
require_once __DIR__ . '/notif_helper.php';
require_once __DIR__ . '/fcm_helper.php';
require_once __DIR__ . '/transaksi_helper.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method Not Allowed. Use POST.']);
    exit;
}

$raw = file_get_contents('php://input');
$data = json_decode($raw, true);
if (!is_array($data)) {
    $data = $_POST;
}

$payerUserId = isset($data['payer_user_id']) ? intval($data['payer_user_id']) : 0;
$cicilanIdsRaw = $data['cicilan_ids'] ?? null;
$pin = isset($data['pin']) ? trim((string)$data['pin']) : '';

if ($payerUserId <= 0) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid or missing payer_user_id']);
    exit;
}

if (!is_array($cicilanIdsRaw) || empty($cicilanIdsRaw)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'cicilan_ids wajib berupa array dan tidak boleh kosong']);
    exit;
}

if ($pin === '' || !preg_match('/^[0-9]{6}$/', $pin)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'PIN transaksi wajib 6 digit angka']);
    exit;
}

$idsMap = [];
foreach ($cicilanIdsRaw as $value) {
    $id = intval($value);
    if ($id > 0) {
        $idsMap[$id] = true;
    }
}
$cicilanIds = array_keys($idsMap);

if (empty($cicilanIds)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Tidak ada cicilan_id valid']);
    exit;
}

if (!$connect) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database connection failed']);
    exit;
}

function is_paid_status($status)
{
    $s = strtolower(trim((string)$status));
    return in_array($s, ['paid', 'lunas', 'dibayar', 'success', 'berhasil'], true);
}

function clean_cash_markers($keterangan)
{
    $base = (string)$keterangan;
    $base = preg_replace('/\s*\[CASH_REQUESTED[^\]]*\][^\r\n]*/i', ' ', $base);
    $base = preg_replace('/\s*\[CASH_REJECTED[^\]]*\][^\r\n]*/i', ' ', $base);
    $base = preg_replace('/\s*\[CASH_PAID[^\]]*\][^\r\n]*/i', ' ', $base);
    $base = preg_replace('/\s*\[CASH_CONFIRMED[^\]]*\][^\r\n]*/i', ' ', $base);
    $base = trim(preg_replace('/\s+/', ' ', $base));
    return $base;
}

function get_tenor_for_cicilan($connect, $pinjamanType, $pinjamanBiasaId, $pinjamanKreditId)
{
    $pinjamanType = strtolower(trim((string)$pinjamanType));

    if ($pinjamanType === 'kredit' && $pinjamanKreditId > 0) {
        $stmt = $connect->prepare('SELECT tenor FROM pinjaman_kredit WHERE id = ? LIMIT 1');
        if ($stmt) {
            $stmt->bind_param('i', $pinjamanKreditId);
            $stmt->execute();
            $res = $stmt->get_result();
            $row = $res ? $res->fetch_assoc() : null;
            $stmt->close();
            if ($row) {
                return intval($row['tenor'] ?? 0);
            }
        }
    }

    if ($pinjamanBiasaId > 0) {
        $stmt = $connect->prepare('SELECT tenor FROM pinjaman_biasa WHERE id = ? LIMIT 1');
        if ($stmt) {
            $stmt->bind_param('i', $pinjamanBiasaId);
            $stmt->execute();
            $res = $stmt->get_result();
            $row = $res ? $res->fetch_assoc() : null;
            $stmt->close();
            if ($row) {
                return intval($row['tenor'] ?? 0);
            }
        }
    }

    return 0;
}

mysqli_begin_transaction($connect);

try {
    $hasPinColumn = false;
    $pinColCheck = $connect->query("SHOW COLUMNS FROM pengguna LIKE 'pin'");
    if ($pinColCheck && $pinColCheck->num_rows > 0) {
        $hasPinColumn = true;
    }
    if (!$hasPinColumn) {
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'message' => 'Kolom PIN tidak tersedia pada tabel pengguna',
        ]);
        mysqli_rollback($connect);
        exit;
    }

    $hasRejectionReasonColumn = false;
    $colCheck = $connect->query("SHOW COLUMNS FROM cicilan_pembayaran LIKE 'rejection_reason'");
    if ($colCheck && $colCheck->num_rows > 0) {
        $hasRejectionReasonColumn = true;
    }

    $payerStmt = $connect->prepare("SELECT id, saldo, COALESCE(pin, '') AS pin FROM pengguna WHERE id = ? LIMIT 1 FOR UPDATE");
    if (!$payerStmt) {
        throw new Exception('DB prepare failed (payer lock)');
    }
    $payerStmt->bind_param('i', $payerUserId);
    $payerStmt->execute();
    $payerRes = $payerStmt->get_result();
    $payerRow = $payerRes ? $payerRes->fetch_assoc() : null;
    $payerStmt->close();

    if (!$payerRow) {
        throw new Exception('Payer not found');
    }

    $storedPinHash = trim((string)($payerRow['pin'] ?? ''));
    if ($storedPinHash === '') {
        http_response_code(409);
        echo json_encode([
            'success' => false,
            'message' => 'PIN belum diatur. Silakan atur PIN transaksi terlebih dahulu.',
        ]);
        mysqli_rollback($connect);
        exit;
    }

    if (!password_verify($pin, $storedPinHash)) {
        http_response_code(401);
        echo json_encode([
            'success' => false,
            'message' => 'PIN transaksi salah',
        ]);
        mysqli_rollback($connect);
        exit;
    }

    $payerBalance = floatval($payerRow['saldo'] ?? 0);

    $selectCicilanSql = "SELECT id, id_pengguna, no_cicilan, jumlah_cicilan, status,\n                                pinjaman_type, pinjaman_biasa_id, pinjaman_kredit_id,\n                                COALESCE(keterangan, '') AS keterangan\n                         FROM cicilan_pembayaran\n                         WHERE id = ? AND id_pengguna = ?\n                         LIMIT 1 FOR UPDATE";
    $selectCicilanStmt = $connect->prepare($selectCicilanSql);
    if (!$selectCicilanStmt) {
        throw new Exception('DB prepare failed (select cicilan)');
    }

    $rows = [];
    $notFound = [];
    $alreadyPaid = [];
    $totalAmount = 0.0;

    foreach ($cicilanIds as $cid) {
        $selectCicilanStmt->bind_param('ii', $cid, $payerUserId);
        if (!$selectCicilanStmt->execute()) {
            throw new Exception('DB execute failed (select cicilan)');
        }
        $res = $selectCicilanStmt->get_result();
        $row = $res ? $res->fetch_assoc() : null;

        if (!$row) {
            $notFound[] = $cid;
            continue;
        }

        if (is_paid_status($row['status'] ?? '')) {
            $alreadyPaid[] = $cid;
            continue;
        }

        $amount = floatval($row['jumlah_cicilan'] ?? 0);
        if ($amount <= 0) {
            throw new Exception("Nominal cicilan tidak valid untuk id {$cid}");
        }

        $rows[] = $row;
        $totalAmount += $amount;
    }

    $selectCicilanStmt->close();

    if (!empty($notFound)) {
        http_response_code(404);
        echo json_encode([
            'success' => false,
            'message' => 'Cicilan tidak ditemukan atau bukan milik pengguna.',
            'data' => [
                'not_found' => $notFound,
            ],
        ]);
        mysqli_rollback($connect);
        exit;
    }

    if (!empty($alreadyPaid)) {
        http_response_code(409);
        echo json_encode([
            'success' => false,
            'message' => 'Sebagian cicilan sudah berstatus dibayar.',
            'data' => [
                'already_paid' => $alreadyPaid,
            ],
        ]);
        mysqli_rollback($connect);
        exit;
    }

    if (empty($rows)) {
        http_response_code(409);
        echo json_encode([
            'success' => false,
            'message' => 'Tidak ada cicilan yang bisa dibayar.',
        ]);
        mysqli_rollback($connect);
        exit;
    }

    if ($payerBalance < $totalAmount) {
        http_response_code(409);
        echo json_encode([
            'success' => false,
            'message' => 'Saldo bebas tidak mencukupi',
            'available' => number_format($payerBalance, 0, '.', ''),
            'required' => number_format($totalAmount, 0, '.', ''),
        ]);
        mysqli_rollback($connect);
        exit;
    }

    $deductStmt = $connect->prepare('UPDATE pengguna SET saldo = saldo - ? WHERE id = ? AND saldo >= ?');
    if (!$deductStmt) {
        throw new Exception('DB prepare failed (deduct saldo)');
    }
    $deductAmount = number_format($totalAmount, 2, '.', '');
    $deductStmt->bind_param('did', $deductAmount, $payerUserId, $deductAmount);
    $deductStmt->execute();
    $deductedRows = intval($deductStmt->affected_rows);
    $deductStmt->close();

    if ($deductedRows <= 0) {
        throw new Exception('Gagal memotong saldo bebas. Saldo mungkin berubah, silakan coba lagi.');
    }

    $afterStmt = $connect->prepare('SELECT saldo FROM pengguna WHERE id = ? LIMIT 1');
    if (!$afterStmt) {
        throw new Exception('DB prepare failed (read saldo after deduct)');
    }
    $afterStmt->bind_param('i', $payerUserId);
    $afterStmt->execute();
    $afterRes = $afterStmt->get_result();
    $afterRow = $afterRes ? $afterRes->fetch_assoc() : null;
    $afterStmt->close();

    if (!$afterRow) {
        throw new Exception('Gagal membaca saldo terbaru pengguna');
    }

    $saldoAkhir = floatval($afterRow['saldo'] ?? 0);

    if ($hasRejectionReasonColumn) {
        $updateCicilanSql = "UPDATE cicilan_pembayaran\n                             SET status = 'paid',\n                                 tanggal_pembayaran = NOW(),\n                                 rejection_reason = NULL,\n                                 keterangan = ?,\n                                 updated_at = NOW()\n                             WHERE id = ? AND id_pengguna = ?";
    } else {
        $updateCicilanSql = "UPDATE cicilan_pembayaran\n                             SET status = 'paid',\n                                 tanggal_pembayaran = NOW(),\n                                 keterangan = ?,\n                                 updated_at = NOW()\n                             WHERE id = ? AND id_pengguna = ?";
    }
    $updateCicilanStmt = $connect->prepare($updateCicilanSql);
    if (!$updateCicilanStmt) {
        throw new Exception('DB prepare failed (update cicilan)');
    }

    $runningBalanceBefore = $payerBalance;
    $updated = [];
    $transaksiIds = [];

    foreach ($rows as $row) {
        $cid = intval($row['id'] ?? 0);
        $nominal = floatval($row['jumlah_cicilan'] ?? 0);
        $noCicilan = intval($row['no_cicilan'] ?? 0);
        $pinjamanType = strtolower(trim((string)($row['pinjaman_type'] ?? 'biasa')));
        $pinjamanBiasaId = intval($row['pinjaman_biasa_id'] ?? 0);
        $pinjamanKreditId = intval($row['pinjaman_kredit_id'] ?? 0);
        $nominalStr = 'Rp ' . number_format($nominal, 0, ',', '.');
        $approvedDescription = "Pembayaran 1 Cicilan Pinjaman sebesar {$nominalStr} dengan metode pembayaran Saldo Koperasi berhasil.";

        $baseKet = clean_cash_markers($row['keterangan'] ?? '');
        if ($baseKet !== '') {
            $baseKet = rtrim($baseKet, " ,.;") . '. ';
        }
        $newKeterangan = $baseKet
            . $approvedDescription
            . " [PEMBAYARAN_PINJAMAN] [CICILAN_ID:{$cid}] [METODE:SALDO_BEBAS] [SALDO_PAID " . date('Y-m-d H:i:s') . ']';

        $updateCicilanStmt->bind_param('sii', $newKeterangan, $cid, $payerUserId);
        if (!$updateCicilanStmt->execute()) {
            throw new Exception("Gagal update status cicilan {$cid}");
        }

        if ($updateCicilanStmt->affected_rows <= 0) {
            throw new Exception("Cicilan {$cid} gagal ditandai paid");
        }

        $patternCashRequested = "%[CASH_REQUESTED cicilan {$cid}]%";
        $patternCicilanMarker = "%[CICILAN_ID:{$cid}]%";

        // Only update pending cash payment transaksi, NOT all cicilan transaksi
        // because we want to create new transaksi for each saldo_bebas payment
        $txUpdate = $connect->prepare(
            "UPDATE transaksi
             SET status='approved', tanggal=NOW(), keterangan = ?
             WHERE keterangan LIKE ?
               AND COALESCE(NULLIF(LOWER(TRIM(status)), ''), 'pending') IN ('pending','waiting','proses','menunggu')"
        );
        if ($txUpdate) {
            $txUpdate->bind_param('ss', $newKeterangan, $patternCashRequested);
            $txUpdate->execute();
            $txUpdate->close();
        }

        // For saldo_bebas payment, search ONLY for pending cash payment transaksi to update
        // Do NOT reuse existing approved cicilan transaksi because each payment should create its own new transaksi entry
        $idTransaksi = 0;
        $txFind = $connect->prepare(
            "SELECT id_transaksi FROM transaksi
             WHERE keterangan LIKE ?
               AND COALESCE(NULLIF(LOWER(TRIM(status)), ''), 'pending') IN ('pending','waiting','proses','menunggu')
             ORDER BY id_transaksi DESC LIMIT 1"
        );
        if ($txFind) {
            $txFind->bind_param('s', $patternCashRequested);
            if ($txFind->execute()) {
                $txRes = $txFind->get_result();
                $txRow = $txRes ? $txRes->fetch_assoc() : null;
                if ($txRow) {
                    $idTransaksi = intval($txRow['id_transaksi'] ?? 0);
                }
            }
            $txFind->close();
        }

        $saldoSebelumTx = $runningBalanceBefore;
        $saldoSesudahTx = $runningBalanceBefore - $nominal;

        if ($idTransaksi <= 0) {
            $txJenis = ($pinjamanType === 'kredit') ? 'pembayaran_pinjaman_kredit' : 'pembayaran_pinjaman_biasa';
            $idTransaksi = intval(record_transaction($connect, [
                'id_pengguna' => $payerUserId,
                'jenis_transaksi' => $txJenis,
                'jumlah' => number_format($nominal, 2, '.', ''),
                'saldo_sebelum' => number_format($saldoSebelumTx, 2, '.', ''),
                'saldo_sesudah' => number_format($saldoSesudahTx, 2, '.', ''),
                'keterangan' => $newKeterangan,
                'tanggal' => date('Y-m-d H:i:s'),
                'status' => 'approved',
            ]));
        } else {
            $txAdjust = $connect->prepare('UPDATE transaksi SET saldo_sebelum = ?, saldo_sesudah = ? WHERE id_transaksi = ?');
            if ($txAdjust) {
                $sb = number_format($saldoSebelumTx, 2, '.', '');
                $sa = number_format($saldoSesudahTx, 2, '.', '');
                $txAdjust->bind_param('ddi', $sb, $sa, $idTransaksi);
                $txAdjust->execute();
                $txAdjust->close();
            }
        }

        if ($idTransaksi <= 0) {
            throw new Exception("Gagal membuat riwayat transaksi untuk cicilan {$cid}");
        }

        $updated[] = $cid;
        $transaksiIds[] = $idTransaksi;
        $runningBalanceBefore = $saldoSesudahTx;
    }

    $updateCicilanStmt->close();

    // --- Single notification for the whole payment (bulk or single) ---
    $totalPaid = count($rows);
    $lastRow = $rows[$totalPaid - 1];
    $lastPinjamanType  = strtolower(trim((string)($lastRow['pinjaman_type'] ?? 'biasa')));
    $lastPinjamanBiasaId  = intval($lastRow['pinjaman_biasa_id'] ?? 0);
    $lastPinjamanKreditId = intval($lastRow['pinjaman_kredit_id'] ?? 0);
    $lastTenor = get_tenor_for_cicilan($connect, $lastPinjamanType, $lastPinjamanBiasaId, $lastPinjamanKreditId);

    $totalNominalStr = 'Rp ' . number_format($totalAmount, 0, ',', '.');

    $notifBody = "Pembayaran {$totalPaid} Cicilan Pinjaman sebesar {$totalNominalStr} dengan metode pembayaran Saldo Koperasi berhasil.";

    $bulkNotifData = [
        'cicilan_ids'    => $updated,
        'id_transaksi'   => end($transaksiIds),
        'total_cicilan'  => $totalPaid,
        'total_amount'   => $totalAmount,
        'pinjaman_type'  => $lastPinjamanType,
        'method'         => 'saldo_bebas',
    ];
    if ($lastPinjamanBiasaId > 0) {
        $bulkNotifData['pinjaman_biasa_id'] = $lastPinjamanBiasaId;
    }
    if ($lastPinjamanKreditId > 0) {
        $bulkNotifData['pinjaman_kredit_id'] = $lastPinjamanKreditId;
    }

    $notifOk = safe_create_notification(
        $connect,
        $payerUserId,
        'cicilan_paid',
        'Pembayaran Cicilan Pinjaman Berhasil',
        $notifBody,
        json_encode($bulkNotifData)
    );
    if ($notifOk === false) {
        @file_put_contents(
            __DIR__ . '/api_debug.log',
            date('c') . " [pay_cicilan_saldo] notification_failed user={$payerUserId} cicilan_ids=" . implode(',', $updated) . "\n",
            FILE_APPEND
        );
    }

    mysqli_commit($connect);

    try {
        sendNotificationToUser(
            $payerUserId,
            'pembayaran_cicilan',
            'Pembayaran Cicilan Berhasil',
            'Anda telah membayar cicilan sebesar Rp ' . number_format($totalAmount, 0, ',', '.') . '.',
            [
                'id_cicilan' => $updated[0] ?? null,
                'cicilan_ids' => $updated,
                'id_transaksi' => $transaksiIds[0] ?? null,
                'amount' => $totalAmount,
                'method' => 'saldo_bebas',
                'total_cicilan' => count($updated),
            ]
        );
    } catch (Throwable $_fcmErr) {
        @file_put_contents(
            __DIR__ . '/api_debug.log',
            date('c') . " [pay_cicilan_saldo] fcm_send_error user={$payerUserId} err=" . $_fcmErr->getMessage() . "\n",
            FILE_APPEND
        );
    }

    echo json_encode([
        'success' => true,
        'message' => 'Pembayaran cicilan dengan saldo bebas berhasil.',
        'data' => [
            'updated' => $updated,
            'id_transaksi' => $transaksiIds,
            'total_dibayar' => number_format($totalAmount, 0, '.', ''),
            'saldo_sebelum' => number_format($payerBalance, 0, '.', ''),
            'saldo_sesudah' => number_format($saldoAkhir, 0, '.', ''),
        ],
    ]);
} catch (Throwable $e) {
    mysqli_rollback($connect);
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage(),
    ]);
}
