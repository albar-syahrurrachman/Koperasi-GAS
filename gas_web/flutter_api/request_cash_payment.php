<?php
// flutter_api/request_cash_payment.php
// Mencatat permintaan pembayaran cicilan via cash (bayar di kantor)
// Accepts POST JSON/form:
// {
//   "payer_user_id": 123,
//   "cicilan_ids": [1,2,3]
// }

header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/connection.php';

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
$cicilanIds = $data['cicilan_ids'] ?? null;

if ($payerUserId <= 0) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid or missing payer_user_id']);
    exit;
}

if (!is_array($cicilanIds) || empty($cicilanIds)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'cicilan_ids wajib berupa array dan tidak boleh kosong']);
    exit;
}

$ids = [];
foreach ($cicilanIds as $value) {
    $id = intval($value);
    if ($id > 0) {
        $ids[$id] = true;
    }
}
$ids = array_keys($ids);

if (empty($ids)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Tidak ada cicilan_id valid']);
    exit;
}

if (!$connect) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database connection failed']);
    exit;
}

mysqli_begin_transaction($connect);

try {
    $now = date('Y-m-d H:i:s');
    $marker = '[CASH_REQUESTED]';

    $hasRejectionReasonColumn = false;
    $colCheck = $connect->query("SHOW COLUMNS FROM cicilan_pembayaran LIKE 'rejection_reason'");
    if ($colCheck && $colCheck->num_rows > 0) {
        $hasRejectionReasonColumn = true;
    }

    // include extra columns so we can return them to client and build table-aligned data
    // also compute username via join so UI can display "NAMA ANGGOTA" if necessary
    $selectSql = "SELECT cp.id, cp.status, COALESCE(cp.keterangan, '') AS keterangan,
                        cp.jumlah_cicilan, cp.no_cicilan, cp.tanggal_jatuh_tempo,
                        cp.id_pengguna, COALESCE(u.nama_lengkap, '') AS nama_pengguna
                 FROM cicilan_pembayaran cp
                 LEFT JOIN pengguna u ON u.id = cp.id_pengguna
                 WHERE cp.id = ? AND cp.id_pengguna = ? LIMIT 1 FOR UPDATE";
    $selectStmt = $connect->prepare($selectSql);
    if (!$selectStmt) {
        throw new Exception('DB prepare failed (select)');
    }

    if ($hasRejectionReasonColumn) {
        $updateSql = "UPDATE cicilan_pembayaran SET status = 'pending', rejection_reason = NULL, keterangan = ?, updated_at = NOW() WHERE id = ? AND id_pengguna = ?";
    } else {
        $updateSql = "UPDATE cicilan_pembayaran SET status = 'pending', keterangan = ?, updated_at = NOW() WHERE id = ? AND id_pengguna = ?";
    }
    $updateStmt = $connect->prepare($updateSql);
    if (!$updateStmt) {
        throw new Exception('DB prepare failed (update)');
    }

    $updated = 0;
    $alreadyRequested = 0;
    $skippedPaid = 0;
    $notFound = [];
    $updatedRows = [];            // collect rows for response
    $totalNominal = 0;            // sum of amounts actually marked pending
    $countNotifs = 0;             // count of cicilan included in notif

    foreach ($ids as $cicilanId) {
        $selectStmt->bind_param('ii', $cicilanId, $payerUserId);
        if (!$selectStmt->execute()) {
            throw new Exception('DB execute failed (select)');
        }
        $res = $selectStmt->get_result();
        $row = $res ? $res->fetch_assoc() : null;

        if (!$row) {
            $notFound[] = $cicilanId;
            continue;
        }

        $status = strtolower(trim((string)($row['status'] ?? '')));
        if (in_array($status, ['paid', 'lunas', 'dibayar', 'success', 'berhasil'], true)) {
            $skippedPaid++;
            continue;
        }

        $keterangan = trim((string)$row['keterangan']);
        $hasCashRequestedMarker = (preg_match('/\[CASH_REQUESTED[^\]]*\]/i', $keterangan) === 1);
        if ($status === 'pending' && $hasCashRequestedMarker) {
            $alreadyRequested++;
            continue;
        }

        // build a readable description with payment method
        // strip any existing cash-workflow markers from prior attempts
        $base = $keterangan;
        $base = preg_replace('/\s*\[CASH_REQUESTED[^\]]*\][^\r\n]*/i', ' ', $base);
        $base = preg_replace('/\s*\[CASH_REJECTED[^\]]*\][^\r\n]*/i', ' ', $base);
        $base = preg_replace('/\s*\[CASH_PAID[^\]]*\][^\r\n]*/i', ' ', $base);
        $base = preg_replace('/\s*\[CASH_CONFIRMED[^\]]*\][^\r\n]*/i', ' ', $base);
        $base = trim(preg_replace('/\s+/', ' ', (string)$base));
        if ($base === '') {
            // if somehow empty, fall back to generic text (shouldn't happen normally)
            $base = 'Cicilan';
        }
        if (stripos($base, 'Metode Pembayaran') === false) {
            $base = rtrim($base, " ,.;") . ', Metode Pembayaran "Uang Tunai".';
        }
        $newKeterangan = $base . "\n" . $marker . " diajukan pada " . $now;

        $updateStmt->bind_param('sii', $newKeterangan, $cicilanId, $payerUserId);
        if (!$updateStmt->execute()) {
            throw new Exception('DB execute failed (update)');
        }

        if ($updateStmt->affected_rows > 0) {
            $updated++;
            // accumulate for response and notification
            $totalNominal += floatval($row['jumlah_cicilan'] ?? 0);
            $countNotifs++;
            $updatedRows[] = [
                'id' => intval($row['id']),
                'id_pengguna' => intval($row['id_pengguna']),
                'nama_pengguna' => $row['nama_pengguna'] ?? '',
                'no_cicilan' => intval($row['no_cicilan']),
                'jumlah_cicilan' => floatval($row['jumlah_cicilan'] ?? 0),
                'tanggal_jatuh_tempo' => $row['tanggal_jatuh_tempo'] ?? null,
                'status' => $row['status'],
                'keterangan' => $newKeterangan,
            ];

            // Fetch cicilan details for backwards-compat notification logic (needed later)
            $nominal          = floatval($row['jumlah_cicilan'] ?? 0);
            $noCicilan        = intval($row['no_cicilan'] ?? 0);
            $pinjamanType     = strtolower(trim((string)($row['pinjaman_type'] ?? 'biasa')));
            $pinjamanBiasaId  = intval($row['pinjaman_biasa_id'] ?? 0);
            $pinjamanKreditId = intval($row['pinjaman_kredit_id'] ?? 0);
            $tenor            = 0;
            $nmStmt = $connect->prepare("SELECT jumlah_cicilan, pinjaman_type, no_cicilan, pinjaman_biasa_id, pinjaman_kredit_id FROM cicilan_pembayaran WHERE id = ? LIMIT 1");
            if ($nmStmt) {
                $nmStmt->bind_param('i', $cicilanId);
                if ($nmStmt->execute()) {
                    $nmRes = $nmStmt->get_result();
                    $nmRow = $nmRes ? $nmRes->fetch_assoc() : null;
                    if ($nmRow) {
                        $nominal          = floatval($nmRow['jumlah_cicilan']);
                        $pinjamanType     = strtolower(trim((string)($nmRow['pinjaman_type'] ?? 'biasa')));
                        $noCicilan        = intval($nmRow['no_cicilan'] ?? 0);
                        $pinjamanBiasaId  = intval($nmRow['pinjaman_biasa_id'] ?? 0);
                        $pinjamanKreditId = intval($nmRow['pinjaman_kredit_id'] ?? 0);
                    }
                }
                $nmStmt->close();
            }
            // Fetch tenor from the related pinjaman table
            if ($pinjamanType === 'kredit' && $pinjamanKreditId > 0) {
                $tenorStmt = $connect->prepare("SELECT tenor FROM pinjaman_kredit WHERE id = ? LIMIT 1");
                if ($tenorStmt) {
                    $tenorStmt->bind_param('i', $pinjamanKreditId);
                    $tenorStmt->execute();
                    $tenorRes = $tenorStmt->get_result();
                    if ($tenorRow = $tenorRes->fetch_assoc()) {
                        $tenor = intval($tenorRow['tenor'] ?? 0);
                    }
                    $tenorStmt->close();
                }
            } elseif ($pinjamanBiasaId > 0) {
                $tenorStmt = $connect->prepare("SELECT tenor FROM pinjaman_biasa WHERE id = ? LIMIT 1");
                if ($tenorStmt) {
                    $tenorStmt->bind_param('i', $pinjamanBiasaId);
                    $tenorStmt->execute();
                    $tenorRes = $tenorStmt->get_result();
                    if ($tenorRow = $tenorRes->fetch_assoc()) {
                        $tenor = intval($tenorRow['tenor'] ?? 0);
                    }
                    $tenorStmt->close();
                }
            }
            // We will send a single aggregated notification after the loop.  details stored in $updatedRows,
            // $totalNominal and $countNotifs.
        }
    }

    $selectStmt->close();
    $updateStmt->close();

    // Create transaksi records for each cicilan that was marked pending
    require_once __DIR__ . '/transaksi_helper.php';
    require_once __DIR__ . '/no_transaksi_helper.php';
    foreach ($updatedRows as $row) {
        $cid = intval($row['id']);
        $uid = intval($row['id_pengguna']);
        $nominal = floatval($row['jumlah_cicilan']);
        $noCicilan = intval($row['no_cicilan']);
        
        // Determine pinjaman_type and IDs for transaction type
        $cicilanStmt = $connect->prepare("SELECT pinjaman_type, pinjaman_biasa_id, pinjaman_kredit_id FROM cicilan_pembayaran WHERE id = ? LIMIT 1");
        if ($cicilanStmt) {
            $cicilanStmt->bind_param('i', $cid);
            $cicilanStmt->execute();
            $cRes = $cicilanStmt->get_result();
            $cRow = $cRes ? $cRes->fetch_assoc() : null;
            $cicilanStmt->close();
            
            $pinjamanType = $cRow ? strtolower(trim((string)($cRow['pinjaman_type'] ?? 'biasa'))) : 'biasa';
            $pinjamanBiasaId = $cRow ? intval($cRow['pinjaman_biasa_id'] ?? 0) : 0;
            $pinjamanKreditId = $cRow ? intval($cRow['pinjaman_kredit_id'] ?? 0) : 0;
        } else {
            $pinjamanType = 'biasa';
            $pinjamanBiasaId = 0;
            $pinjamanKreditId = 0;
        }
        
        $txJenis = ($pinjamanType === 'kredit') ? 'pembayaran_pinjaman_kredit' : 'pembayaran_pinjaman_biasa';
        $txKeterangan = "Permintaan pembayaran cicilan ke-{$noCicilan} sebesar Rp" . number_format($nominal, 0, ',', '.') . " dengan metode Cash (Bayar di kantor) menunggu persetujuan admin. [CASH_REQUESTED cicilan {$cid}]";
        
        $txId = intval(record_transaction($connect, [
            'id_pengguna' => $uid,
            'jenis_transaksi' => $txJenis,
            'jumlah' => $nominal,
            'saldo_sebelum' => 0,
            'saldo_sesudah' => 0,
            'keterangan' => $txKeterangan,
            'tanggal' => $now,
            'status' => 'pending',
        ]));
        
        if ($txId > 0) {
            generate_no_transaksi($connect, $txId, $txJenis);
        }
    }

    mysqli_commit($connect);

    // if we actually marked any cicilan pending, send a single summary notification
    if ($countNotifs > 0) {
        require_once __DIR__ . '/notif_helper.php';
        $jumlahFormatted = 'Rp ' . number_format($totalNominal, 0, ',', '.');
        $judul = 'Pembayaran Cicilan Diajukan';
        $pesan = "Pembayaran {$countNotifs} cicilan pinjaman sebesar {$jumlahFormatted} dengan metode Cash (Bayar di kantor) menunggu persetujuan admin.";
        $notifData = [
            'count' => $countNotifs,
            'total' => $totalNominal,
            'method' => 'cash',
            'rows' => $updatedRows,      // full details matching table columns
        ];
        safe_create_notification($connect, $payerUserId, 'cicilan_pending', $judul, $pesan, json_encode($notifData));
    }

    if ($updated <= 0) {
        http_response_code(409);
        $message = 'Tidak ada pengajuan pembayaran cash baru yang dikirim.';
        if ($alreadyRequested > 0 && $skippedPaid === 0 && empty($notFound)) {
            $message = 'Semua cicilan yang dipilih sudah diajukan dan sedang menunggu verifikasi admin.';
        } elseif ($skippedPaid > 0 && $alreadyRequested === 0 && empty($notFound)) {
            $message = 'Semua cicilan yang dipilih sudah berstatus dibayar.';
        }
        echo json_encode([
            'success' => false,
            'message' => $message,
            'data' => [
                'updated' => $updated,
                'already_requested' => $alreadyRequested,
                'skipped_paid' => $skippedPaid,
                'not_found' => $notFound,
            ],
        ]);
        exit;
    }

    echo json_encode([
        'success' => true,
        'message' => 'Permintaan pembayaran cash berhasil dicatat.',
        'data' => [
            'updated' => $updated,
            'already_requested' => $alreadyRequested,
            'skipped_paid' => $skippedPaid,
            'not_found' => $notFound,
            'rows' => $updatedRows,      // detailed info for UI/table
        ],
    ]);
} catch (Throwable $e) {
    mysqli_rollback($connect);
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Gagal mencatat permintaan pembayaran cash.',
        'error' => $e->getMessage(),
    ]);
}
