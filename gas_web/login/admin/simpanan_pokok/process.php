<?php
header('Content-Type: application/json');

require_once __DIR__ . '/../../middleware/Auth.php';
Auth::check();
if (!Auth::isAdmin() && !Auth::isPetugas()) {
    echo json_encode(['success' => false, 'message' => 'Akses ditolak']);
    exit();
}

require_once __DIR__ . '/../../koneksi/config.php';
require_once __DIR__ . '/../../../flutter_api/simpanan_pokok_helper.php';
require_once __DIR__ . '/../../../flutter_api/notif_helper.php';
require_once __DIR__ . '/../../../flutter_api/fcm_helper.php';
require_once __DIR__ . '/../../../otp_helper.php';
require_once __DIR__ . '/../../function/ledger_helpers.php';

$configPath = __DIR__ . '/../../../config/fonnte_constants.php';
if (file_exists($configPath) && !defined('FONNTE_TOKEN')) {
    require_once $configPath;
}

$db = (isset($con) && $con instanceof mysqli) ? $con : ((isset($koneksi) && $koneksi instanceof mysqli) ? $koneksi : null);
if (!($db instanceof mysqli)) {
    echo json_encode(['success' => false, 'message' => 'Database tidak tersedia']);
    exit();
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit();
}

$requestId = intval($_POST['request_id'] ?? 0);
$action = strtolower(trim((string)($_POST['action'] ?? '')));
$reason = trim((string)($_POST['reason'] ?? ''));
$adminName = trim((string)($_SESSION['nama_user'] ?? $_SESSION['username'] ?? 'Admin'));

if ($requestId <= 0) {
    echo json_encode(['success' => false, 'message' => 'request_id wajib diisi']);
    exit();
}
if (!in_array($action, ['approve', 'reject'], true)) {
    echo json_encode(['success' => false, 'message' => 'action harus approve/reject']);
    exit();
}
if ($action === 'reject' && $reason === '') {
    echo json_encode(['success' => false, 'message' => 'Alasan penolakan wajib diisi']);
    exit();
}

sp_ensure_tables($db);
$requestTable = sp_request_table_name($db);

try {
    $db->begin_transaction();

    $stmt = $db->prepare("SELECT r.*, p.nama_lengkap, p.no_hp FROM {$requestTable} r LEFT JOIN pengguna p ON p.id = r.id_pengguna WHERE r.id = ? FOR UPDATE");
    if (!$stmt) {
        throw new Exception('Prepare select request gagal');
    }
    $stmt->bind_param('i', $requestId);
    $stmt->execute();
    $res = $stmt->get_result();
    $req = ($res && $res->num_rows > 0) ? $res->fetch_assoc() : null;
    $stmt->close();

    if (!$req) {
        throw new Exception('Request tidak ditemukan');
    }

    $idPengguna = (int)$req['id_pengguna'];
    $namaPengguna = (string)($req['nama_lengkap'] ?? 'Anggota');
    $noHp = (string)($req['no_hp'] ?? '');
    $jumlah = (float)$req['jumlah'];
    $statusNow = strtolower((string)$req['status']);

    if ($statusNow !== 'pending') {
        throw new Exception('Request sudah diproses dengan status: ' . $req['status']);
    }

    $newStatus = $action === 'approve' ? 'approved' : 'rejected';
    $rejectReason = $action === 'reject' ? $reason : null;
    $noTransaksiGenerated = '';

    if ($action === 'approve') {
        // Pastikan jenis tabungan Simpanan Pokok tersedia.
        $jenisNameCol = 'nama';
        $chk = $db->query("SHOW COLUMNS FROM jenis_tabungan LIKE 'nama'");
        if (!($chk && $chk->num_rows > 0)) {
            $jenisNameCol = 'nama_jenis';
        }

        $jenisLabel = 'Simpanan Pokok';
        $jenisId = null;
        $qJenis = $db->prepare("SELECT id FROM jenis_tabungan WHERE LOWER(TRIM($jenisNameCol)) = LOWER(TRIM(?)) LIMIT 1");
        if ($qJenis) {
            $qJenis->bind_param('s', $jenisLabel);
            $qJenis->execute();
            $rJenis = $qJenis->get_result();
            if ($rJenis && $rJenis->num_rows > 0) {
                $jenisId = (int)$rJenis->fetch_assoc()['id'];
            }
            $qJenis->close();
        }

        if ($jenisId === null) {
            // Auto-create jenis tabungan agar proses approval tidak gagal saat data master belum di-seed.
            $insJenis = $db->prepare("INSERT INTO jenis_tabungan ($jenisNameCol) VALUES (?)");
            if ($insJenis) {
                $insJenis->bind_param('s', $jenisLabel);
                $insJenis->execute();
                $insJenis->close();
            }

            $qJenis2 = $db->prepare("SELECT id FROM jenis_tabungan WHERE LOWER(TRIM($jenisNameCol)) = LOWER(TRIM(?)) ORDER BY id DESC LIMIT 1");
            if ($qJenis2) {
                $qJenis2->bind_param('s', $jenisLabel);
                $qJenis2->execute();
                $rJenis2 = $qJenis2->get_result();
                if ($rJenis2 && $rJenis2->num_rows > 0) {
                    $jenisId = (int)$rJenis2->fetch_assoc()['id'];
                }
                $qJenis2->close();
            }
        }

        if ($jenisId === null) {
            throw new Exception("Jenis tabungan 'Simpanan Pokok' belum tersedia dan gagal dibuat otomatis");
        }

        $ketMasuk = 'Simpanan Pokok Disetujui (request ' . $requestId . ')';
        $okMasuk = insert_ledger_masuk($db, $idPengguna, $jumlah, $ketMasuk, $jenisId);
        if (!$okMasuk) {
            throw new Exception('Insert tabungan_masuk gagal: struktur tabel tidak kompatibel atau query gagal');
        }

        $tbl = $db->query("SHOW TABLES LIKE 'simpanan_pokok'");
        if ($tbl && $tbl->num_rows > 0) {
            $sp = $db->prepare("INSERT INTO simpanan_pokok (id_pengguna, jumlah, status) VALUES (?, ?, 'lunas') ON DUPLICATE KEY UPDATE jumlah = VALUES(jumlah), status = 'lunas'");
            if ($sp) {
                $sp->bind_param('id', $idPengguna, $jumlah);
                $sp->execute();
                $sp->close();
            }
        }

        $txMarker = '%request ' . $requestId . '%';
        $nominalFmt2 = 'Rp ' . number_format((int)$jumlah, 0, ',', '.');
        $txKet = 'Pembayaran Simpanan Pokok Anda sebesar ' . $nominalFmt2 . ' telah disetujui.';
        $txU = $db->prepare("UPDATE transaksi SET status = 'approved', jenis_transaksi = 'simpanan_pokok', keterangan = ?, tanggal = NOW() WHERE id_pengguna = ? AND jenis_transaksi = 'setoran' AND status = 'pending' AND keterangan LIKE ?");
        if ($txU) {
            $txU->bind_param('sis', $txKet, $idPengguna, $txMarker);
            $txU->execute();
            $affected = $txU->affected_rows;
            $txU->close();

            if ($affected > 0) {
                $rowQ = $db->prepare("SELECT id_transaksi FROM transaksi WHERE id_pengguna = ? AND jenis_transaksi = 'simpanan_pokok' AND keterangan = ? ORDER BY id_transaksi DESC LIMIT 1");
                if ($rowQ) {
                    $rowQ->bind_param('is', $idPengguna, $txKet);
                    $rowQ->execute();
                    $rowQ->bind_result($newTxId);
                    $rowQ->fetch();
                    $rowQ->close();
                    if (!empty($newTxId)) {
                        require_once __DIR__ . '/../../../flutter_api/no_transaksi_helper.php';
                        $generatedNo = generate_no_transaksi($db, $newTxId, 'simpanan_pokok');
                        if ($generatedNo !== false && $generatedNo !== null) {
                            $noTransaksiGenerated = $generatedNo;
                        }
                    }
                }
            }
        }
    } else {
        $txMarker = '%request ' . $requestId . '%';
        $nominalFmt2 = 'Rp ' . number_format((int)$jumlah, 0, ',', '.');
        $txKet = 'Pembayaran Simpanan Pokok Anda sebesar ' . $nominalFmt2 . ' ditolak dengan alasan: ' . $reason;
        $txU = $db->prepare("UPDATE transaksi SET status = 'rejected', jenis_transaksi = 'simpanan_pokok', keterangan = ?, tanggal = NOW() WHERE id_pengguna = ? AND jenis_transaksi = 'setoran' AND status = 'pending' AND keterangan LIKE ?");
        if ($txU) {
            $txU->bind_param('sis', $txKet, $idPengguna, $txMarker);
            $txU->execute();
            $affected = $txU->affected_rows;
            $txU->close();

            if ($affected > 0) {
                $rowQ = $db->prepare("SELECT id_transaksi FROM transaksi WHERE id_pengguna = ? AND jenis_transaksi = 'simpanan_pokok' AND keterangan = ? ORDER BY id_transaksi DESC LIMIT 1");
                if ($rowQ) {
                    $rowQ->bind_param('is', $idPengguna, $txKet);
                    $rowQ->execute();
                    $rowQ->bind_result($newTxId);
                    $rowQ->fetch();
                    $rowQ->close();
                    if (!empty($newTxId)) {
                        require_once __DIR__ . '/../../../flutter_api/no_transaksi_helper.php';
                        $generatedNo = generate_no_transaksi($db, $newTxId, 'simpanan_pokok');
                        if ($generatedNo !== false && $generatedNo !== null) {
                            $noTransaksiGenerated = $generatedNo;
                        }
                    }
                }
            }
        }
    }

    $upd = $db->prepare("UPDATE {$requestTable} SET status = ?, alasan_penolakan = ?, decided_at = NOW(), decided_by = ?, updated_at = NOW() WHERE id = ?");
    if (!$upd) {
        throw new Exception('Prepare update request gagal');
    }
    $upd->bind_param('sssi', $newStatus, $rejectReason, $adminName, $requestId);
    if (!$upd->execute()) {
        throw new Exception('Update request gagal: ' . $upd->error);
    }
    $upd->close();

    $db->commit();

    // Notifications (best-effort, non-fatal)
    $nominalFmt = 'Rp ' . number_format((int)$jumlah, 0, ',', '.');
    $notifTitle = 'Simpanan Pokok';
    if ($action === 'approve') {
        $title = 'Simpanan Pokok Disetujui';
        $message = 'Pembayaran Simpanan Pokok Anda sebesar ' . $nominalFmt . ' telah disetujui.';
        $waText = "Yth. Bapak/Ibu {$namaPengguna},\n\nKami informasikan bahwa pembayaran Simpanan Pokok Anda sebesar {$nominalFmt} telah disetujui.\n\nTerima kasih telah melakukan pembayaran Simpanan Pokok.\n\nJika mengalami kendala, silakan hubungi Admin GAS di +62 811-1056-9900.\n\nTerima kasih.";
    } else {
        $title = 'Simpanan Pokok Ditolak';
        $message = 'Pembayaran Simpanan Pokok Anda sebesar ' . $nominalFmt . ' ditolak dengan Alasan: ' . $reason;
        $waText = "Yth. Bapak/Ibu {$namaPengguna},\n\nKami informasikan bahwa pengajuan Simpanan Pokok Anda belum dapat diproses dengan alasan: {$reason}.\n\nMohon lakukan langkah berikut:\n1. Login ke akun Anda\n2. Perbarui bukti transfer dengan benar\n3. Ajukan kembali pembayaran Simpanan Pokok Anda\n\nJika mengalami kendala, silakan hubungi Admin GAS di +62 811-1056-9900.\n\nTerima kasih.";
    }

    $payload = json_encode([
        'simpanan_pokok_request_id' => $requestId,
        'status' => $newStatus,
        'jumlah' => $jumlah,
        'alasan_penolakan' => $reason,
        'id_transaksi' => $newTxId ?? 0,
        'no_transaksi' => $noTransaksiGenerated ?? '',
        'jenis_tabungan' => 'Simpanan Pokok',
    ]);
    @safe_create_notification($db, $idPengguna, 'simpanan_pokok', $title, $message, $payload);

    try {
        @sendNotificationToUser($idPengguna, 'simpanan_pokok', $title, $message, [
            'type' => 'simpanan_pokok',
            'status' => $newStatus,
            'simpanan_pokok_request_id' => (string)$requestId,
            'jumlah' => (string)$jumlah,
            'alasan_penolakan' => (string)$reason,
            'id_transaksi' => (string)($newTxId ?? 0),
            'no_transaksi' => $noTransaksiGenerated ?? '',
            'jenis_tabungan' => 'Simpanan Pokok',
        ]);
    } catch (Throwable $e) {
    }

    if ($noHp !== '' && defined('FONNTE_TOKEN') && !empty(FONNTE_TOKEN)) {
        try {
            @sendWhatsAppMessage($noHp, $waText, FONNTE_TOKEN);
        } catch (Throwable $e) {
        }
    }

    echo json_encode(['success' => true, 'message' => 'Request berhasil diproses', 'status' => $newStatus]);
    exit();
} catch (Throwable $e) {
    if ($db->errno === 0) {
        $db->rollback();
    } else {
        @mysqli_rollback($db);
    }
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    exit();
}
