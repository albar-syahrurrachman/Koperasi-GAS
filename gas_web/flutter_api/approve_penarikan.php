<?php 
/**
 * API: Approve/Reject Penarikan (Admin Only)
 * Untuk admin menyetujui atau menolak penarikan
 */

date_default_timezone_set('Asia/Jakarta');

ini_set('display_errors', '1');
ini_set('display_startup_errors', '1');
error_reporting(E_ALL);

$GLOBALS['FLUTTER_API_DEBUG_MODE'] = true;

include 'connection.php';

require_once __DIR__ . '/../login/function/ledger_helpers.php';
require_once __DIR__ . '/notif_helper.php';

header('Content-Type: application/json');

if (session_status() === PHP_SESSION_NONE) session_start();

$auth_admin_id = null;
$auth_admin_role = null;

if (isset($_SESSION['id_user']) && is_numeric($_SESSION['id_user']) && isset($_SESSION['akses'])) {
    $role = $_SESSION['akses'];
    if ($role === 'admin' || $role === 'petugas') {
        $auth_admin_id = (int)$_SESSION['id_user'];
        $auth_admin_role = $role;
    }
}

if ($auth_admin_id === null) {
    $bearer_token = null;
    if (function_exists('getallheaders')) {
        $hdrs = getallheaders();
        $ah = $hdrs['Authorization'] ?? ($hdrs['authorization'] ?? null);
        if ($ah && preg_match('/Bearer\s+(.+)/i', $ah, $m)) $bearer_token = trim($m[1]);
    }
    if ($bearer_token === null) {
        $ah = $_SERVER['HTTP_AUTHORIZATION'] ?? ($_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? null);
        if ($ah && preg_match('/Bearer\s+(.+)/i', $ah, $m)) $bearer_token = trim($m[1]);
    }
    if ($bearer_token === null && function_exists('apache_request_headers')) {
        $hdrs = apache_request_headers();
        $ah = $hdrs['Authorization'] ?? ($hdrs['authorization'] ?? null);
        if ($ah && preg_match('/Bearer\s+(.+)/i', $ah, $m)) $bearer_token = trim($m[1]);
    }

    if ($bearer_token !== null && $bearer_token !== '') {
        $stmt = $connect->prepare("SELECT id, hak_akses FROM user WHERE api_token = ? AND hak_akses IN ('admin','petugas') LIMIT 1");
        if ($stmt) {
            $stmt->bind_param('s', $bearer_token);
            $stmt->execute();
            $result = $stmt->get_result();
            if ($row = $result->fetch_assoc()) {
                $auth_admin_id = (int)$row['id'];
                $auth_admin_role = $row['hak_akses'];
            }
            $stmt->close();
        }
    }
}

if ($auth_admin_id === null) {
    http_response_code(401);
    echo json_encode(["success" => false, "message" => "Unauthorized. Silakan login sebagai admin/petugas."]);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $required_fields = ['no_keluar', 'action'];
    foreach ($required_fields as $field) {
        if (empty($_POST[$field])) {
            echo json_encode(["success" => false, "message" => "Field $field wajib diisi"]);
            exit();
        }
    }
    
    $no_keluar = $connect->real_escape_string($_POST['no_keluar']);
    $action = $_POST['action'];
    $approved_by = $auth_admin_id;
    $catatan = isset($_POST['catatan']) ? $connect->real_escape_string($_POST['catatan']) : '';
    
    if (!in_array($action, ['approve', 'reject', 'mark_completed'])) {
        echo json_encode(["success" => false, "message" => "Action harus 'approve', 'reject', atau 'mark_completed'"]);
        exit();
    }
    
    $penarikan = null;
    $matches = null;
    $tkid = null;
    if (preg_match('/^(?:TK|WDR|PK)-\d+-(0*\d+)$/i', $no_keluar, $matches)) {
        $tkid = intval($matches[1]);
    } elseif (preg_match('/^TK-\d{14}-(\d+)$/', $no_keluar, $matches)) {
        $tkid = intval($matches[1]);
    } elseif (ctype_digit($no_keluar)) {
        $tkid = intval($no_keluar);
    }

    if ($tkid === null) {
        echo json_encode(["success" => false, "message" => "Identifier tidak valid"]);
        exit();
    }

    $rchk = $connect->query("SHOW TABLES LIKE 'tabungan_keluar'");
    if (!($rchk && $rchk->num_rows > 0)) {
        echo json_encode(["success" => false, "message" => "Server misconfigured: tabungan_keluar not found"]);
        exit();
    }

    $expected_status = ($action === 'mark_completed') ? 'approved' : 'pending';
    $stmtTk = $connect->prepare("SELECT id, id_pengguna, id_jenis_tabungan, jumlah, keterangan, status, metode, schedule_date, created_at FROM tabungan_keluar WHERE id = ? AND status = ? LIMIT 1");
    if (!$stmtTk) {
        echo json_encode(["success" => false, "message" => "DB prepare failed"]);
        exit();
    }
    $stmtTk->bind_param('is', $tkid, $expected_status);
    $stmtTk->execute(); $r = $stmtTk->get_result();
    if (!($r && $r->num_rows > 0)) {
        echo json_encode(["success" => false, "message" => "Data penarikan tidak ditemukan atau sudah diproses"]);
        exit();
    }
    $rowTk = $r->fetch_assoc();
    $penarikan = $rowTk;
    $id_tabungan = $penarikan['id_pengguna'];
    $jumlah = floatval($penarikan['jumlah']);
    $id_jenis_tabungan = intval($penarikan['id_jenis_tabungan']);
    $nama = null;
    $keterangan = $penarikan['keterangan'];
    $tanggal = $penarikan['created_at'];
    $stmtTk->close();

    $jenis_label = 'Tabungan';
    $stmtJenis = $connect->prepare("SELECT nama_jenis FROM jenis_tabungan WHERE id = ? LIMIT 1");
    if ($stmtJenis) {
        $stmtJenis->bind_param('i', $id_jenis_tabungan);
        if ($stmtJenis->execute()) {
            $resJenis = $stmtJenis->get_result();
            if ($resJenis && $resJenis->num_rows > 0) {
                $jenisRow = $resJenis->fetch_assoc();
                $jenis_label = trim((string)($jenisRow['nama_jenis'] ?? '')) ?: 'Tabungan';
            }
        }
        $stmtJenis->close();
    }
    
    $id_tabungan_esc = $connect->real_escape_string($id_tabungan);
    $pengCols = [];
    $rcolsp = $connect->query("SHOW COLUMNS FROM pengguna");
    if ($rcolsp) {
        while ($f = $rcolsp->fetch_assoc()) $pengCols[] = $f['Field'];
    }
    $selParts = [];
    if (in_array('id_pengguna', $pengCols)) $selParts[] = 'id_pengguna AS id_pengguna';
    $selParts[] = 'id AS id';
    if (in_array('saldo', $pengCols)) $selParts[] = 'saldo';
    if (in_array('nis', $pengCols)) $selParts[] = 'nis';
    if (in_array('no_hp', $pengCols)) $selParts[] = 'no_hp';
    if (in_array('nama', $pengCols)) $selParts[] = 'nama';
    if (in_array('status', $pengCols) || in_array('status_akun', $pengCols)) {
        $selParts[] = "COALESCE(" . (in_array('status', $pengCols) ? 'status' : "''") . ", " . (in_array('status_akun', $pengCols) ? 'status_akun' : "''") . ", '') as status_val";
    } else {
        $selParts[] = "'' as status_val";
    }
    $selCols = implode(', ', $selParts);

    $result_siswa = false;
    $candidates = ['nis', 'no_hp', 'id_tabungan', 'nis_siswa'];
    foreach ($candidates as $cand) {
        $rc = $connect->query("SHOW COLUMNS FROM pengguna LIKE '" . $connect->real_escape_string($cand) . "'");
        if ($rc && $rc->num_rows > 0) {
            $sql_siswa = "SELECT $selCols FROM pengguna WHERE " . $cand . "='" . $id_tabungan_esc . "' LIMIT 1";
            $result_siswa = $connect->query($sql_siswa);
            if ($result_siswa && $result_siswa->num_rows > 0) break;
        }
    }

    if ((!$result_siswa) || $result_siswa->num_rows == 0) {
        $sql_siswa = "SELECT $selCols FROM pengguna WHERE id='" . intval($id_tabungan_esc) . "' LIMIT 1";
        $result_siswa = $connect->query($sql_siswa);
    }

    if (!$result_siswa || $result_siswa->num_rows == 0) {
        echo json_encode(["success" => false, "message" => "Data anggota tidak ditemukan"]);
        exit();
    }

    $siswa = $result_siswa->fetch_assoc();
    $id_pengguna = !empty($siswa['id_pengguna']) ? $siswa['id_pengguna'] : $siswa['id'];
    $saldo_current = floatval($siswa['saldo']);
    $status_val = strtolower($siswa['status_val']);
    $ok_status = (strpos($status_val, 'aktif') !== false) || (strpos($status_val, 'verifik') !== false) || trim($status_val) === '1' || $status_val === 'active' || $status_val === '';
    if (!$ok_status) {
        echo json_encode(["success" => false, "message" => "Data anggota tidak ditemukan atau tidak aktif"]);
        exit();
    }

    // ============================================================
    // Use MySQL session timezone and centralized APP_TIMEZONE for timestamps.
    // All connection timestamps should use NOW() after session time zone is configured.
    // ============================================================

    $connect->begin_transaction();
    $approvalNotificationTitle = null;
    $approvalNotificationMessage = null;
    $fcmApprovalMessage = null;
    $txId = 0;
    
    try {
        $stmtLock = $connect->prepare("SELECT status FROM tabungan_keluar WHERE id = ? FOR UPDATE");
        if (!$stmtLock) throw new Exception('DB prepare failed for lock: ' . $connect->error);
        $stmtLock->bind_param('i', $penarikan['id']);
        $stmtLock->execute(); $rlock = $stmtLock->get_result();
        if (!($rlock && $rlock->num_rows > 0)) throw new Exception('Data penarikan tidak ditemukan saat lock');
        $rlrow = $rlock->fetch_assoc();
        if (strtolower($rlrow['status']) !== $expected_status) throw new Exception('Data penarikan tidak ditemukan atau sudah diproses');
        $stmtLock->close();

        $penarikan_metode = isset($penarikan['metode']) ? $penarikan['metode'] : 'saldo_bebas';
        if (function_exists('normalize_withdrawal_metode')) {
            $penarikan_metode = normalize_withdrawal_metode($penarikan_metode);
        } else {
            $m = strtolower(trim((string)$penarikan_metode));
            if ($m === 'tunai kantor' || $m === 'tunai-kantor' || $m === 'tunai di kantor') {
                $penarikan_metode = 'tunai_kantor';
            } else {
                $penarikan_metode = 'saldo_bebas';
            }
        }

        if ($action == 'approve') {
            if ($penarikan_metode === 'tunai_kantor') {
                // TUNAI KANTOR: hanya mark approved, approved_at pakai WIB
                // TIDAK buat transaksi di sini — transaksi dibuat saat mark_completed
                $stmtApprove = $connect->prepare("UPDATE tabungan_keluar SET status = 'approved', approved_at = NOW(), updated_at = NOW() WHERE id = ? AND status = 'pending'");
                if (!$stmtApprove) throw new Exception('DB prepare failed for approve: ' . $connect->error);
                $stmtApprove->bind_param('i', $penarikan['id']);
                $stmtApprove->execute();
                $aff = $stmtApprove->affected_rows;
                $stmtApprove->close();
                if ($aff <= 0) throw new Exception('Data penarikan sudah diproses atau tidak ditemukan');

                $sql_balance = "SELECT COALESCE(SUM(jumlah),0) AS total_saldo FROM tabungan_masuk WHERE id_pengguna = ? AND id_jenis_tabungan = ?";
                $stmtBal = $connect->prepare($sql_balance);
                $stmtBal->bind_param('ii', $id_tabungan, $id_jenis_tabungan);
                $stmtBal->execute(); $rbal = $stmtBal->get_result();
                $new_saldo = floatval(($rbal->fetch_assoc())['total_saldo'] ?? 0);
                $stmtBal->close();

                if (function_exists('build_withdrawal_approved_copy')) {
                    $copy = build_withdrawal_approved_copy($jenis_label, $jumlah, 'tunai_kantor', $saldo_current);
                    $approvalNotificationTitle = $copy['title'] ?? 'Pencairan Tabungan Disetujui';
                    $approvalNotificationMessage = $copy['message'] ?? null;
                    $amountFormatted = number_format($jumlah, 0, ',', '.');
                    $fcmApprovalMessage = 'Pengajuan Pencairan Rp ' . $amountFormatted . ' dari Tabungan ' . $jenis_label . ' Disetujui. Silakan ambil tunai di kantor sesuai jadwal.';
                }
                if (!empty($approvalNotificationMessage)) {
                    $stmtKet = $connect->prepare("UPDATE tabungan_keluar SET keterangan = ?, updated_at = NOW() WHERE id = ? LIMIT 1");
                    if (!$stmtKet) throw new Exception('DB prepare failed for update keterangan: ' . $connect->error);
                    $stmtKet->bind_param('si', $approvalNotificationMessage, $penarikan['id']);
                    if (!$stmtKet->execute()) { $stmtKet->close(); throw new Exception('DB update keterangan failed'); }
                    $stmtKet->close();
                }

                // Ensure approved tunai_kantor has transaksi record so push can open full detail with no_transaksi.
                $txNote = !empty($approvalNotificationMessage) ? $approvalNotificationMessage : 'Pencairan tunai disetujui';
                $txId = create_withdrawal_transaction_record($connect, $id_tabungan, $id_jenis_tabungan, $jumlah, $penarikan['id'], $txNote);
                if ($txId === false) {
                    throw new Exception('Gagal membuat data transaksi untuk pencairan disetujui');
                }

                $message = "Pencairan disetujui. Menunggu pengguna mengambil dana pencairan tunai.";
                $new_peng_saldo = $saldo_current;

            } else {
                // SALDO BEBAS: debit tabungan, kredit wallet, buat transaksi
                require_once __DIR__ . '/../login/function/ledger_helpers.php';
                $new_saldo_per_jenis = withdrawal_deduct_saved_balance($connect, $id_tabungan, $id_jenis_tabungan, $jumlah);
                if ($new_saldo_per_jenis === false) throw new Exception('Saldo tabungan tidak mencukupi atau data berubah');

                $stmtApprove = $connect->prepare("UPDATE tabungan_keluar SET status = 'approved', approved_at = NOW(), updated_at = NOW() WHERE id = ? AND status = 'pending'");
                if (!$stmtApprove) throw new Exception('DB prepare failed for approve: ' . $connect->error);
                $stmtApprove->bind_param('i', $penarikan['id']);
                $stmtApprove->execute();
                $aff = $stmtApprove->affected_rows;
                $stmtApprove->close();
                if ($aff <= 0) throw new Exception('Data penarikan sudah diproses atau tidak ditemukan');

                $new_peng_saldo = withdrawal_credit_wallet($connect, $id_tabungan, $jumlah, "Approval of withdrawal from {$id_jenis_tabungan}");
                if ($new_peng_saldo === false) throw new Exception('Gagal mengkredit saldo pengguna');

                if (function_exists('build_withdrawal_approved_copy')) {
                    $copy = build_withdrawal_approved_copy($jenis_label, $jumlah, 'saldo_bebas', $new_peng_saldo);
                    $approvalNotificationTitle = $copy['title'] ?? 'Pencairan Berhasil';
                    $approvalNotificationMessage = $copy['message'] ?? null;
                    // Prepare short FCM message for push notification (keep long message for database)
                    $amountFormatted = number_format($jumlah, 0, ',', '.');
                    $fcmApprovalMessage = 'Pencairan Rp ' . $amountFormatted . ' dari Tabungan ' . $jenis_label . ' Berhasil.';
                }
                if (!empty($approvalNotificationMessage)) {
                    $stmtKet = $connect->prepare("UPDATE tabungan_keluar SET keterangan = ?, updated_at = NOW() WHERE id = ? LIMIT 1");
                    if (!$stmtKet) throw new Exception('DB prepare failed for update keterangan: ' . $connect->error);
                    $stmtKet->bind_param('si', $approvalNotificationMessage, $penarikan['id']);
                    if (!$stmtKet->execute()) { $stmtKet->close(); throw new Exception('DB update keterangan failed'); }
                    $stmtKet->close();
                }

                $txNote = !empty($approvalNotificationMessage) ? $approvalNotificationMessage : 'Withdrawal approved';
                $txId = create_withdrawal_transaction_record($connect, $id_tabungan, $id_jenis_tabungan, $jumlah, $penarikan['id'], $txNote);
                if ($txId === false) {
                    @file_put_contents(__DIR__ . '/saldo_audit.log', date('c') . " APPROVE_PENARIKAN_TX_CREATION_FAILED user={$id_tabungan} tab_keluar_id={$penarikan['id']}\n", FILE_APPEND);
                }
                $message = "Pencairan disetujui. Saldo sudah ditambahkan ke saldo bebas pengguna.";
                $new_saldo = $new_saldo_per_jenis;
            }

        } else if ($action == 'reject') {
            if (empty($penarikan['id'])) throw new Exception('Validation failed: penarikan id kosong');
            if (empty($id_tabungan) || empty($id_jenis_tabungan)) throw new Exception('Validation failed: id_tabungan atau id_jenis_tabungan kosong');
            
            $stmtReject = $connect->prepare("UPDATE tabungan_keluar SET status = 'rejected', rejected_reason = ?, updated_at = NOW() WHERE id = ? AND status = 'pending'");
            if ($stmtReject === false) throw new Exception('Prepare UPDATE failed: ' . $connect->error);
            if ($stmtReject->bind_param('si', $catatan, $penarikan['id']) === false) { $stmtReject->close(); throw new Exception('Bind parameter failed'); }
            if ($stmtReject->execute() === false) { $error_detail = $stmtReject->error; $stmtReject->close(); throw new Exception('Execute UPDATE failed: ' . $error_detail); }
            $affected_rows = $stmtReject->affected_rows;
            $stmtReject->close();
            if ($affected_rows <= 0) throw new Exception('Rejection update failed: no rows affected.');

            // Update keterangan dengan alasan penolakan admin
            $amountFormatted = number_format($jumlah, 0, ',', '.');
            $alasanAdmin = !empty($catatan) ? $catatan : 'Tidak ada keterangan';
            $rejectionKeterangan = "Pengajuan Pencairan Tabungan {$jenis_label} Anda sebesar Rp {$amountFormatted} ditolak dengan alasan: {$alasanAdmin}. Silakan hubungi admin untuk informasi lebih lanjut.";
            $fcmRejectionMessage = 'Pengajuan Pencairan Rp ' . $amountFormatted . ' dari Tabungan ' . $jenis_label . ' Ditolak.';

            $stmtKetReject = $connect->prepare("UPDATE tabungan_keluar SET keterangan = ?, updated_at = NOW() WHERE id = ? LIMIT 1");
            if ($stmtKetReject) {
                $stmtKetReject->bind_param('si', $rejectionKeterangan, $penarikan['id']);
                $stmtKetReject->execute();
                $stmtKetReject->close();
            }

            $stmtBalance = $connect->prepare("SELECT COALESCE(SUM(jumlah),0) AS total_saldo FROM tabungan_masuk WHERE id_pengguna = ? AND id_jenis_tabungan = ?");
            if ($stmtBalance === false) throw new Exception('Prepare SELECT balance failed: ' . $connect->error);
            $stmtBalance->bind_param('ii', $id_tabungan, $id_jenis_tabungan);
            $stmtBalance->execute();
            $resultBalance = $stmtBalance->get_result();
            $rowBalance = $resultBalance->fetch_assoc();
            $new_saldo = floatval($rowBalance['total_saldo'] ?? 0);
            $stmtBalance->close();

            try {
                $rejectionNote = "Withdrawal rejected: " . ($catatan ?: 'Admin decision');
                $txId = create_withdrawal_transaction_record($connect, $id_tabungan, $id_jenis_tabungan, $jumlah, $penarikan['id'], $rejectionNote);
            } catch (Exception $txErr) {
                error_log('[approve_penarikan REJECT] Transaction record error: ' . $txErr->getMessage());
            }

            $message = "Pencairan ditolak. Notifikasi sudah dikirim ke pengguna.";
            $new_peng_saldo = $saldo_current;

        } else if ($action == 'mark_completed') {
            require_once __DIR__ . '/../login/function/ledger_helpers.php';
            $new_saldo_per_jenis = withdrawal_deduct_saved_balance($connect, $id_tabungan, $id_jenis_tabungan, $jumlah);
            if ($new_saldo_per_jenis === false) throw new Exception('Saldo tabungan tidak mencukupi atau data berubah');

            // completed_at pakai WIB
            $stmtComplete = $connect->prepare("UPDATE tabungan_keluar SET status = 'completed', completed_at = NOW(), admin_notes = ?, updated_at = NOW() WHERE id = ? AND status = 'approved'");
            if (!$stmtComplete) throw new Exception('DB prepare failed for mark_completed: ' . $connect->error);
            $stmtComplete->bind_param('si', $catatan, $penarikan['id']);
            $stmtComplete->execute();
            $aff = $stmtComplete->affected_rows;
            $stmtComplete->close();
            if ($aff <= 0) throw new Exception('Data penarikan sudah diproses atau tidak ditemukan');

            // For legacy rows where approved transaction has not been created yet, create one on completion.
            if (function_exists('create_withdrawal_transaction_record')) {
                $existingTxId = 0;
                $existingMarker = '%[tabungan_keluar_id=' . intval($penarikan['id']) . ']%';
                $stmtExistingTx = $connect->prepare("SELECT id_transaksi FROM transaksi WHERE jenis_transaksi = 'penarikan' AND keterangan LIKE ? ORDER BY id_transaksi DESC LIMIT 1");
                if ($stmtExistingTx) {
                    $stmtExistingTx->bind_param('s', $existingMarker);
                    if ($stmtExistingTx->execute()) {
                        $resExistingTx = $stmtExistingTx->get_result();
                        if ($resExistingTx && $resExistingTx->num_rows > 0) {
                            $existingRow = $resExistingTx->fetch_assoc();
                            $existingTxId = intval($existingRow['id_transaksi'] ?? 0);
                        }
                    }
                    $stmtExistingTx->close();
                }

                if ($existingTxId > 0) {
                    $txId = $existingTxId;
                } else {
                    $createdTxId = create_withdrawal_transaction_record($connect, $id_tabungan, $id_jenis_tabungan, $jumlah, $penarikan['id'], 'Penarikan tunai selesai (completed)');
                    if ($createdTxId !== false) {
                        $txId = (int)$createdTxId;
                    }
                }
            }

            $message = "Pencairan selesai. Saldo tabungan sudah dipotong.";
            $new_saldo = $new_saldo_per_jenis;
            $new_peng_saldo = $saldo_current;
        }
        
        $connect->commit();
        
        error_log("[approve_penarikan] NOTIFICATION_PHASE_STARTED action={$action} user={$id_tabungan}");
        @file_put_contents(__DIR__ . '/api_debug.log', date('c') . " [approve_penarikan] NOTIFICATION_PHASE_STARTED action={$action} user={$id_tabungan}\n", FILE_APPEND);
        
        try {
            require_once __DIR__ . '/fcm_helper.php';
            if ($action == 'approve') {
                // Keep in-app inbox notification so "Pencairan Disetujui/Berhasil" appears in Notifikasi page.
                if (function_exists('create_withdrawal_approved_notification')) {
                    create_withdrawal_approved_notification(
                        $connect,
                        $id_tabungan,
                        $jenis_label,
                        $jumlah,
                        $new_peng_saldo,
                        $penarikan['id'],
                        $penarikan_metode
                    );
                }

                sendNotificationToUser(
                    $id_tabungan, 'cairkan_tabungan',
                    $approvalNotificationTitle ?: ($penarikan_metode === 'tunai_kantor' ? 'Pencairan Tabungan Disetujui' : 'Pencairan Berhasil'),
                    (!empty($fcmApprovalMessage) ? $fcmApprovalMessage : ($approvalNotificationMessage ?: ('Anda telah mencairkan Rp ' . number_format($jumlah, 0, ',', '.')))),
                    [
                        'id_transaksi' => (int)$txId,
                        'tabungan_keluar_id' => (int)$penarikan['id'],
                        'amount' => $jumlah,
                        'status' => 'berhasil',
                        'metode' => $penarikan_metode,
                        'jenis_transaksi' => 'penarikan',
                        'jenis_tabungan' => (string)$jenis_label,
                        'id_jenis_tabungan' => (int)$id_jenis_tabungan,
                        'created_at' => date('Y-m-d H:i:s'),
                    ]
                );
            } else if ($action == 'mark_completed') {
                // Completion push stays push-only by design.
                sendNotificationToUser(
                    $id_tabungan, 'cairkan_tabungan',
                    'Pencairan Tabungan Selesai',
                    'Pencairan Tunai Rp ' . number_format($jumlah, 0, ',', '.') . ' dari Tabungan ' . $jenis_label . ' selesai. Saldo Tabungan ' . $jenis_label . ' berkurang sesuai dengan nominal yang dicairkan.',
                    ['id_transaksi' => (int)$txId, 'tabungan_keluar_id' => (int)$penarikan['id'], 'amount' => $jumlah, 'status' => 'completed', 'metode' => 'tunai_kantor']
                );
            } else {
                // REJECT: kirim notifikasi dengan keterangan lengkap termasuk alasan
                if (function_exists('create_withdrawal_rejected_notification')) {
                    create_withdrawal_rejected_notification($connect, $id_tabungan, $jenis_label, $jumlah, $catatan ?: 'Tidak ada keterangan', $penarikan['id']);
                }
                sendNotificationToUser(
                    $id_tabungan, 'cairkan_tabungan',
                    'Pencairan Tabungan Ditolak',
                    $fcmRejectionMessage,
                    ['id_transaksi' => (int)$txId, 'tabungan_keluar_id' => (int)$penarikan['id'], 'amount' => $jumlah, 'status' => 'rejected', 'reason' => $catatan ?: '']
                );
            }
        } catch (Exception $notifErr) {
            error_log("[approve_penarikan] NOTIFICATION_ERROR: " . $notifErr->getMessage());
            @file_put_contents(__DIR__ . '/api_debug.log', date('c') . " [approve_penarikan] NOTIF_ERROR user={$id_tabungan} err=" . $notifErr->getMessage() . "\n", FILE_APPEND);
        }
        
        $GLOBALS['FLUTTER_API_JSON_OUTPUT'] = true;
        echo json_encode([
            "success" => true,
            "message" => $message,
            "data" => [
                "no_keluar"       => $no_keluar,
                "nama"            => $nama,
                "jumlah"          => $jumlah,
                "saldo_baru"      => $new_saldo,
                "saldo_dashboard" => $new_peng_saldo,
                "status"          => $action == 'approve' ? 'approved' : ($action == 'mark_completed' ? 'completed' : 'rejected')
            ]
        ]);
        
    } catch (Exception $e) {
        $connect->rollback();
        $errorMsg   = $e->getMessage();
        $errorCode  = $e->getCode();
        $errorFile  = $e->getFile();
        $errorLine  = $e->getLine();
        $errorTrace = $e->getTraceAsString();
        error_log("[approve_penarikan ERROR] action={$action} user={$id_tabungan} msg={$errorMsg}");
        @file_put_contents(__DIR__ . '/saldo_audit.log', date('c') . " APPROVE_PENARIKAN_FAILED action={$action} user={$id_tabungan} err={$errorMsg}\n", FILE_APPEND);
        $GLOBALS['FLUTTER_API_JSON_OUTPUT'] = true;
        echo json_encode([
            "success"     => false,
            "message"     => "Gagal memproses {$action}: " . $errorMsg,
            "error_code"  => $errorCode,
            "error_file"  => $errorFile,
            "error_line"  => $errorLine,
            "error_trace" => substr($errorTrace, 0, 500)
        ]);
    }
    
} else {
    echo json_encode(["success" => false, "message" => "Method not allowed. Use POST"]);
}