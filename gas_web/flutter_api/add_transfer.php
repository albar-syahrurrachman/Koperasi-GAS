<?php
ini_set('display_errors', 0);
error_reporting(E_ALL);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/add_transfer_debug.log');

require_once __DIR__ . '/auth_middleware.php';

/**
 * API: Add Transfer (Mobile User)
 * Untuk transfer antar akun di mobile app
 * 
 * FIXED: Sekarang membuat notifikasi untuk KEDUA pihak:
 * - Pengirim (User A): "Kirim Uang"
 * - Penerima (User B): "Terima Uang"
 */
include 'connection.php';
date_default_timezone_set("Asia/Jakarta");
date_default_timezone_set('Asia/Jakarta');
date_default_timezone_set("Asia/Jakarta");

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Get IP
    if(!empty($_SERVER['HTTP_CLIENT_IP'])){
        $ip=$_SERVER['HTTP_CLIENT_IP'];
    } elseif(!empty($_SERVER['HTTP_X_FORWARDED_FOR'])){
        $ip=$_SERVER['HTTP_X_FORWARDED_FOR'];
    } else {
        $ip=$_SERVER['REMOTE_ADDR'];
    }
    
    $tanggal = date('Y-m-d H:i:s');
    $no_transfer = 'TF-' . date('YmdHis');
    
    // Get input
    $raw_id_pengirim = trim($_POST['id_pengirim'] ?? $_POST['id_tabungan'] ?? $_POST['user_id'] ?? '');
    $raw_id_penerima = trim($_POST['id_penerima'] ?? $_POST['id_target'] ?? $_POST['target'] ?? '');

    $normalize_phone_number = function(string $value): string {
        $value = trim($value);
        $clean = preg_replace('/[^0-9]/', '', $value);

        if (substr($clean, 0, 2) === '62' && strlen($clean) > 8) {
            return '0' . substr($clean, 2);
        }

        return $clean;
    };

    $id_pengirim = $connect->real_escape_string($normalize_phone_number($raw_id_pengirim));
    $id_penerima = $connect->real_escape_string($normalize_phone_number($raw_id_penerima));
    // PIN (6 digits) used to authorize transfer. Required.
    $pin = $connect->real_escape_string($_POST['pin'] ?? '');
    $keterangan = $connect->real_escape_string($_POST['keterangan'] ?? $_POST['ket'] ?? 'Transfer');
    $nominal = floatval($_POST['nominal'] ?? 0);
    
    // Validasi input
    if (empty($id_pengirim) || empty($id_penerima) || empty($pin) || $nominal <= 0) {
        echo json_encode(array(
            "success" => false,
            "message" => "Data transfer tidak lengkap"
        ));
        exit();
    }

    // PIN must be 6 numeric digits
    if (!preg_match('/^[0-9]{6}$/', $pin)) {
        echo json_encode(array(
            "success" => false,
            "message" => "PIN tidak valid"
        ));
        exit();
    }
    
    // Start transaction
    $connect->begin_transaction();
    
    try {
        // Helper: check if a column exists in a table
        $column_exists = function($table, $col) use ($connect) {
            $r = $connect->query("SHOW COLUMNS FROM `" . $connect->real_escape_string($table) . "` LIKE '" . $connect->real_escape_string($col) . "'");
            return ($r && $r->num_rows > 0);
        };

        // Build safe select fragments for name/status/kelas/pin
        if ($column_exists('pengguna', 'nama')) {
            $name_select = "nama as nama";
        } else if ($column_exists('pengguna', 'nama_lengkap')) {
            $name_select = "nama_lengkap as nama";
        } else {
            $name_select = "'' as nama";
        }

        if ($column_exists('pengguna', 'kelas')) {
            $kelas_select = "COALESCE(kelas, '') as kelas";
        } else {
            $kelas_select = "'' as kelas";
        }

        if ($column_exists('pengguna', 'pin')) {
            $pin_select = "pin";
        } else {
            $pin_select = "NULL as pin";
        }

        if ($column_exists('pengguna', 'password')) {
            $password_select = 'password';
        } else if ($column_exists('pengguna', 'kata_sandi')) {
            $password_select = 'kata_sandi as password';
        } else {
            $password_select = 'NULL as password';
        }
        // 1. Validasi pengirim (dengan PIN)
        // Support lookup by DB id, id_pengguna, nis or phone number (no_hp)
        // Support schemas using `id_pengguna` instead of `id_pengguna`.
        // Select conservative set of columns compatible with different schemas
        // Build WHERE matching only existing columns
        $where_parts = ["id='$id_pengirim'", "no_hp='$id_pengirim'"];
        if ($column_exists('pengguna', 'nis')) $where_parts[] = "nis='$id_pengirim'";
        $where_sql = '(' . implode(' OR ', $where_parts) . ')';
        // Build status check depending on available columns
        $status_checks = [];
        if ($column_exists('pengguna', 'status')) $status_checks[] = "status='aktif'";
        if ($column_exists('pengguna', 'status_akun')) $status_checks[] = "LOWER(status_akun) IN ('approved', 'verified')";
        $status_sql = count($status_checks) ? ' AND (' . implode(' OR ', $status_checks) . ')' : '';
        $sql_pengirim = "SELECT id, no_hp, {$name_select}, {$kelas_select}, saldo, {$password_select}, {$pin_select} FROM pengguna 
            WHERE {$where_sql} {$status_sql} LIMIT 1";
        $result_pengirim = $connect->query($sql_pengirim);
        if ($result_pengirim === false) {
            error_log('add_transfer.php: pengirim lookup error: ' . $connect->error);
            throw new Exception('Terjadi kesalahan pada server (pengirim)');
        }
        if ($result_pengirim->num_rows == 0) {
            throw new Exception("Pengirim tidak ditemukan");
        }
        
        $data_pengirim = $result_pengirim->fetch_assoc();
        $nama_pengirim = $data_pengirim['nama'];
        $kelas_pengirim = $data_pengirim['kelas'];
        // prefer id_pengguna when present, else use DB id
        $id_pengirim_actual = !empty($data_pengirim['id_pengguna']) ? $data_pengirim['id_pengguna'] : $data_pengirim['id'];
        // numeric DB id (used for ledger updates and transaksi.id_tabungan)
        $db_id_pengirim = intval($data_pengirim['id']);

        // Compute sender balance from Tabungan Sukarela instead of pengguna.saldo
        $sukarela_id = null;
        $jenisNameCol = 'nama';
        $chkNama = $connect->query("SHOW COLUMNS FROM jenis_tabungan LIKE 'nama'");
        if (!($chkNama && $chkNama->num_rows > 0)) {
            $jenisNameCol = 'nama_jenis';
        }
        $jq = $connect->prepare("SELECT id FROM jenis_tabungan WHERE $jenisNameCol = ? LIMIT 1");
        if ($jq) {
            foreach (['Tabungan Sukarela', 'Simpanan Sukarela', 'Tabungan Reguler'] as $jname) {
                if ($sukarela_id !== null) break;
                $jq->bind_param('s', $jname);
                $jq->execute();
                $jr = $jq->get_result();
                if ($jr && $jr->num_rows > 0) {
                    $sukarela_id = intval($jr->fetch_assoc()['id']);
                }
            }
            $jq->close();
        }

        $saldo_pengirim = 0.0;
        if ($sukarela_id !== null) {
            $totalIn = 0;
            $has_status = false;
            $c = $connect->query("SHOW COLUMNS FROM tabungan_masuk LIKE 'status'");
            if ($c && $c->num_rows > 0) $has_status = true;
            $statusClause = $has_status ? " AND status IN ('berhasil','approved','disetujui')" : '';

            $stmtIn = $connect->prepare(
                "SELECT COALESCE(SUM(jumlah),0) AS total_in FROM tabungan_masuk " .
                "WHERE id_pengguna = ? AND id_jenis_tabungan = ?" . $statusClause
            );
            if ($stmtIn) {
                $stmtIn->bind_param('ii', $db_id_pengirim, $sukarela_id);
                $stmtIn->execute();
                $rowIn = $stmtIn->get_result()->fetch_assoc();
                $totalIn = intval($rowIn['total_in'] ?? 0);
                $stmtIn->close();
            }

            $totalOut = 0;
            $ct = $connect->query("SHOW TABLES LIKE 'tabungan_keluar'");
            if ($ct && $ct->num_rows > 0) {
                $has_status_col = false;
                $chkS = $connect->query("SHOW COLUMNS FROM tabungan_keluar LIKE 'status'");
                if ($chkS && $chkS->num_rows > 0) $has_status_col = true;
                $statusClauseOut = $has_status_col
                    ? " AND ((LOWER(TRIM(metode)) IN ('tunai_kantor','tunai kantor','tunai-kantor') AND status = 'completed') OR (LOWER(TRIM(metode)) NOT IN ('tunai_kantor','tunai kantor','tunai-kantor') AND status IN ('approved','completed')))"
                    : "";

                $stmtOut = $connect->prepare(
                    "SELECT COALESCE(SUM(jumlah),0) AS total_out FROM tabungan_keluar " .
                    "WHERE id_pengguna = ? AND id_jenis_tabungan = ?" . $statusClauseOut
                );
                if ($stmtOut) {
                    $stmtOut->bind_param('ii', $db_id_pengirim, $sukarela_id);
                    $stmtOut->execute();
                    $rowOut = $stmtOut->get_result()->fetch_assoc();
                    $totalOut = intval($rowOut['total_out'] ?? 0);
                    $stmtOut->close();
                }
            }

            $saldo_pengirim = max(0, $totalIn - $totalOut);
        }

        // Verifikasi PIN
        if (empty($data_pengirim['pin'])) {
            throw new Exception("PIN belum diatur. Silakan atur PIN terlebih dahulu di menu Pengaturan.");
        }
        if (!password_verify($pin, $data_pengirim['pin'])) {
            throw new Exception("PIN salah");
        }
        
        // 2. Validasi penerima
        // 2. Validasi penerima -- lookup by id, id_pengguna, nis or phone
        // Support schemas using `id_pengguna` instead of `id_pengguna`.
        $where_parts2 = ["id='$id_penerima'", "no_hp='$id_penerima'"];
        if ($column_exists('pengguna', 'nis')) $where_parts2[] = "nis='$id_penerima'";
        $where_sql2 = '(' . implode(' OR ', $where_parts2) . ')';
        $sql_penerima = "SELECT id, no_hp, {$name_select}, {$kelas_select}, saldo FROM pengguna 
            WHERE {$where_sql2} {$status_sql} LIMIT 1";
        $result_penerima = $connect->query($sql_penerima);
        if ($result_penerima === false) {
            error_log('add_transfer.php: penerima lookup error: ' . $connect->error);
            throw new Exception('Terjadi kesalahan pada server (penerima)');
        }
        if ($result_penerima->num_rows == 0) {
            throw new Exception("Penerima tidak ditemukan");
        }
        
        $data_penerima = $result_penerima->fetch_assoc();
        $nama_penerima = $data_penerima['nama'];
        $kelas_penerima = $data_penerima['kelas'];
        $saldo_penerima = floatval($data_penerima['saldo']);
        $id_penerima_actual = !empty($data_penerima['id_pengguna']) ? $data_penerima['id_pengguna'] : $data_penerima['id'];
        // numeric DB id (used for ledger updates and transaksi.id_tabungan)
        $db_id_penerima = intval($data_penerima['id']);
        
        // 3. Validasi saldo cukup
        if ($saldo_pengirim < $nominal) {
            throw new Exception("Saldo tidak cukup. Saldo Anda: Rp. " . number_format($saldo_pengirim, 0, ',', '.'));
        }
        
        // 4. Cek tidak ada duplikasi (only if t_transfer exists)
        $result_check = null;
        $has_t_transfer_check = $connect->query("SHOW TABLES LIKE 't_transfer'");
        if ($has_t_transfer_check && $has_t_transfer_check->num_rows > 0) {
            $sql_check = "SELECT id_transfer FROM t_transfer WHERE no_transfer='$no_transfer' LIMIT 1";
            $result_check = $connect->query($sql_check);
            if ($result_check && $result_check->num_rows > 0) {
                throw new Exception("Nomor transfer sudah ada");
            }
        }
        
        // 5. Debit sender's Tabungan Sukarela by inserting a withdrawal record
        $insertKeluar = $connect->prepare(
            "INSERT INTO tabungan_keluar (id_pengguna, id_jenis_tabungan, jumlah, keterangan, status, created_at) " .
            "VALUES (?, ?, ?, ?, 'completed', NOW())"
        );
        if (!$insertKeluar) {
            error_log('add_transfer.php: prepare failed tabungan_keluar insert: ' . $connect->error);
            throw new Exception('Terjadi kesalahan pada server saat memproses debit Tabungan Sukarela');
        }
        $keterangan_keluar = 'Transfer ke ' . $nama_penerima;
        $insertKeluar->bind_param('iids', $db_id_pengirim, $sukarela_id, $nominal, $keterangan_keluar);
        if (!$insertKeluar->execute()) {
            $insertKeluar->close();
            error_log('add_transfer.php: execute failed tabungan_keluar insert: ' . $insertKeluar->error);
            throw new Exception('Gagal mencatat pengurangan Tabungan Sukarela untuk transfer');
        }
        $insertKeluar->close();

        // 6. Credit receiver's Tabungan Sukarela by inserting a deposit record
        $insertMasuk = $connect->prepare(
            "INSERT INTO tabungan_masuk (id_pengguna, id_jenis_tabungan, jumlah, keterangan, created_at) " .
            "VALUES (?, ?, ?, ?, NOW())"
        );
        if (!$insertMasuk) {
            error_log('add_transfer.php: prepare failed tabungan_masuk insert: ' . $connect->error);
            throw new Exception('Terjadi kesalahan pada server saat memproses kredit Tabungan Sukarela penerima');
        }
        $keterangan_masuk = 'Transfer dari ' . $nama_pengirim;
        $insertMasuk->bind_param('iids', $db_id_penerima, $sukarela_id, $nominal, $keterangan_masuk);
        if (!$insertMasuk->execute()) {
            $insertMasuk->close();
            error_log('add_transfer.php: execute failed tabungan_masuk insert: ' . $insertMasuk->error);
            throw new Exception('Gagal mencatat penambahan Tabungan Sukarela penerima');
        }
        $insertMasuk->close();
        
        // 7. Insert ke t_transfer
        // Insert into t_transfer only if table exists (some deployments don't have this table)
        $has_t_transfer = $connect->query("SHOW TABLES LIKE 't_transfer'");
        if ($has_t_transfer && $has_t_transfer->num_rows > 0) {
            $stmt = $connect->prepare("INSERT INTO t_transfer 
                        (no_transfer, id_pengirim, nama_pengirim, kelas_pengirim, id_penerima, nama_penerima, kelas_penerima, jumlah, keterangan, tanggal, created_at)
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            if (!$stmt) {
                error_log('add_transfer.php: prepare failed t_transfer: ' . $connect->error);
                throw new Exception('Terjadi kesalahan pada server (prepare transfer)');
            }
            $stmt->bind_param('sssssssdsss', $no_transfer, $id_pengirim_actual, $nama_pengirim, $kelas_pengirim, $id_penerima_actual, $nama_penerima, $kelas_penerima, $nominal, $keterangan, $tanggal, $tanggal);
            $ok = $stmt->execute();
            if (!$ok) {
                error_log('add_transfer.php: execute failed t_transfer: ' . $stmt->error);
                $stmt->close();
                throw new Exception('Terjadi kesalahan pada server (insert transfer)');
            }
            $stmt->close();
        } else {
            // Not fatal: continue without t_transfer table
            error_log('add_transfer.php: t_transfer table missing, skipping insert');
        }
        
        // 8. Insert ke transaksi (untuk histori pengirim - keluar)
        // Insert transaksi records compatible with current schema (uses id_pengguna)
        $saldo_sebelum_pengirim = $saldo_pengirim;
        $saldo_sesudah_pengirim = $saldo_pengirim - $nominal;
        $stmt2 = $connect->prepare("INSERT INTO transaksi (id_pengguna, jenis_transaksi, jumlah, saldo_sebelum, saldo_sesudah, keterangan, tanggal, status) VALUES (?, 'transfer_keluar', ?, ?, ?, ?, ?, 'approved')");
        if (!$stmt2) {
            error_log('add_transfer.php: prepare failed transaksi keluar: ' . $connect->error);
            throw new Exception('Terjadi kesalahan pada server (prepare transaksi keluar)');
        }
        $stmt2->bind_param('iddsss', $db_id_pengirim, $nominal, $saldo_sebelum_pengirim, $saldo_sesudah_pengirim, $keterangan, $tanggal);
        $ok = $stmt2->execute();
        if (!$ok) {
            error_log('add_transfer.php: execute failed transaksi keluar: ' . $stmt2->error);
            $stmt2->close();
            throw new Exception('Terjadi kesalahan pada server (insert transaksi keluar)');
        }
        // Capture the auto-increment id_transaksi for the sender's record
        $id_transaksi_keluar = $connect->insert_id;
        $stmt2->close();

        // Generate no_transaksi for transfer_keluar (will be shared with transfer_masuk)
        require_once __DIR__ . '/no_transaksi_helper.php';
        $no_transaksi_transfer = generate_no_transaksi($connect, $id_transaksi_keluar, 'transfer_keluar');
        
        // 9. Insert ke transaksi (untuk histori penerima - masuk)
        $saldo_sebelum_penerima = $saldo_penerima;
        $saldo_sesudah_penerima = $saldo_penerima + $nominal;
        // Build receiver-specific keterangan (different from sender's keterangan)
        $nominal_fmt_ket = 'Rp ' . number_format($nominal, 0, ',', '.');
        $note_ket = trim($keterangan);
        $note_ket_label = $note_ket !== '' ? $note_ket : '-';
        $keterangan_penerima = "Terima Uang $nominal_fmt_ket dari {$nama_pengirim}, Catatan: {$note_ket_label}";
        $stmt3 = $connect->prepare("INSERT INTO transaksi (id_pengguna, jenis_transaksi, jumlah, saldo_sebelum, saldo_sesudah, keterangan, tanggal, status) VALUES (?, 'transfer_masuk', ?, ?, ?, ?, ?, 'approved')");
        if (!$stmt3) {
            error_log('add_transfer.php: prepare failed transaksi masuk: ' . $connect->error);
            throw new Exception('Terjadi kesalahan pada server (prepare transaksi masuk)');
        }
        $stmt3->bind_param('iddsss', $db_id_penerima, $nominal, $saldo_sebelum_penerima, $saldo_sesudah_penerima, $keterangan_penerima, $tanggal);
        $ok = $stmt3->execute();
        if (!$ok) {
            error_log('add_transfer.php: execute failed transaksi masuk: ' . $stmt3->error);
            $stmt3->close();
            throw new Exception('Terjadi kesalahan pada server (insert transaksi masuk)');
        }
        $id_transaksi_masuk = $connect->insert_id;
        $stmt3->close();

        // Set the SAME no_transaksi on transfer_masuk (paired with transfer_keluar)
        if ($no_transaksi_transfer) {
            set_no_transaksi($connect, $id_transaksi_masuk, $no_transaksi_transfer);
        }
        
        // 10. Insert notification for BOTH penerima DAN pengirim
        // Create table if doesn't exist (non-fatal)
        $create_notif_table = "CREATE TABLE IF NOT EXISTS notifikasi (
            id INT AUTO_INCREMENT PRIMARY KEY,
            id_pengguna INT NOT NULL,
            type VARCHAR(50) NOT NULL,
            title VARCHAR(255) DEFAULT NULL,
            message TEXT DEFAULT NULL,
            data JSON DEFAULT NULL,
            read_status TINYINT(1) DEFAULT 0,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
        $connect->query($create_notif_table);

        // Prepare notification content - format nominal untuk display
        $nominal_formatted = 'Rp ' . number_format($nominal, 0, ',', '.');
        $note_clean = trim($keterangan);
        $note_label = $note_clean !== '' ? $note_clean : '-';

        // Use safe notification helper to filter and dedupe
        require_once __DIR__ . '/notif_helper.php';
        require_once __DIR__ . '/fcm_helper.php';
        
        // ===== NOTIFIKASI UNTUK PENERIMA (User B) - "Terima Uang" =====
        $title_notif_penerima = 'Terima Uang';
        $message_notif_penerima = "Terima Uang $nominal_formatted dari {$nama_pengirim}, Catatan: {$note_label}";
        $data_json_penerima = json_encode(array(
            'no_transfer' => $no_transfer,
            'nama_pengirim' => $nama_pengirim,
            'nominal' => $nominal,
            'keterangan' => $note_clean,
            'id_transaksi' => (int)$id_transaksi_masuk,
            'no_transaksi' => $no_transaksi_transfer ? $no_transaksi_transfer : '',
            'status' => 'berhasil',
            'amount' => $nominal,
            'type' => 'transfer_masuk',
        ));

        // Keep in-app inbox notification for receiver so "Terima Uang" appears in Notifikasi page.
        $notif_res_penerima = safe_create_notification(
            $connect,
            $db_id_penerima,
            'transaksi',
            $title_notif_penerima,
            $message_notif_penerima,
            $data_json_penerima
        );
        if ($notif_res_penerima === false) {
            error_log('[add_transfer.php] Notification for penerima may have been skipped or failed');
            @file_put_contents(__DIR__ . '/add_transfer_error.log', date('c') . " WARNING: Notifikasi penerima skipped/failed user={$db_id_penerima} no_transfer={$no_transfer}\n", FILE_APPEND);
        } else {
            error_log('[add_transfer.php] Notification for penerima created successfully: nid=' . $notif_res_penerima);
        }
        
        // ===== NOTIFIKASI UNTUK PENGIRIM (User A) - "Kirim Uang" ===== 
        // 🆕 BARU: Tambahkan notifikasi untuk pengirim juga!
        $title_notif_pengirim = 'Kirim Uang';
        $message_notif_pengirim = "Kirim Uang $nominal_formatted ke {$nama_penerima} - {$data_penerima['no_hp']} Berhasil, Catatan: {$note_label}";
        $data_json_pengirim = json_encode(array(
            'no_transfer' => $no_transfer,
            'nama_penerima' => $nama_penerima,
            'nominal' => $nominal,
            'keterangan' => $note_clean,
            'id_transaksi' => (int)$id_transaksi_keluar,
            'no_transaksi' => $no_transaksi_transfer ? $no_transaksi_transfer : '',
            'status' => 'berhasil',
            'amount' => $nominal,
            'type' => 'transfer_keluar',
        ));

        $notif_res_pengirim = safe_create_notification($connect, $db_id_pengirim, 'transaksi', $title_notif_pengirim, $message_notif_pengirim, $data_json_pengirim);
        if ($notif_res_pengirim === false) {
            // Notification creation may have been filtered or failed - log it
            error_log('[add_transfer.php] Notification for pengirim creation may have been skipped or failed');
            @file_put_contents(__DIR__ . '/add_transfer_error.log', date('c') . " WARNING: Notifikasi pengirim skipped/failed user={$db_id_pengirim} no_transfer={$no_transfer}\n", FILE_APPEND);
        } else {
            error_log('[add_transfer.php] Notification for pengirim created successfully: nid=' . $notif_res_pengirim);
        }
        
        // Commit transaction
        $connect->commit();

        // Send push notification to receiver (terima_uang) and sender (kirim_uang)
        // after DB commit so external network calls do not affect transaction integrity.
        try {
            $notifTitlePenerimaFcm = 'Terima Uang';
            $notifBodyPenerimaFcm = 'Anda menerima Rp ' . number_format($nominal, 0, ',', '.') . ' dari ' . $nama_pengirim . '.';
            sendNotificationToUser(
                $db_id_penerima,
                'terima_uang',
                $notifTitlePenerimaFcm,
                $notifBodyPenerimaFcm,
                [
                    'id_transaksi' => (int)$id_transaksi_masuk,
                    'amount' => $nominal,
                    'sender' => $nama_pengirim,
                    'no_transaksi' => $no_transaksi_transfer ?: '',
                    'no_transfer' => $no_transfer,
                ]
            );

            $notifTitlePengirimFcm = 'Kirim Uang';
            $notifBodyPengirimFcm = 'Anda mengirim Rp ' . number_format($nominal, 0, ',', '.') . ' ke ' . $nama_penerima . '.';
            sendNotificationToUser(
                $db_id_pengirim,
                'kirim_uang',
                $notifTitlePengirimFcm,
                $notifBodyPengirimFcm,
                [
                    'id_transaksi' => (int)$id_transaksi_keluar,
                    'amount' => $nominal,
                    'recipient' => $nama_penerima,
                    'no_transaksi' => $no_transaksi_transfer ?: '',
                    'no_transfer' => $no_transfer,
                ]
            );
        } catch (Throwable $_fcmErr) {
            @file_put_contents(__DIR__ . '/add_transfer_error.log', date('c') . " FCM_SEND_ERROR: " . $_fcmErr->getMessage() . "\n", FILE_APPEND);
        }
        
        echo json_encode(array(
            "success" => true,
            "message" => "Transfer berhasil",
            "data" => array(
                "no_transfer" => $no_transfer,
                "no_transaksi" => $no_transaksi_transfer ? $no_transaksi_transfer : '',
                "id_transaksi" => (int)$id_transaksi_keluar,
                "nama_pengirim" => $nama_pengirim,
                "nama_penerima" => $nama_penerima,
                "nominal" => $nominal,
                "saldo_baru" => $saldo_pengirim - $nominal,
                "tanggal" => $tanggal
            )
        ));
        
    } catch (Exception $e) {
        $connect->rollback();
        // Write debug info to log for diagnosis (safe for dev only)
        @file_put_contents(__DIR__ . '/add_transfer_error.log', date('c') . " ERROR: " . $e->getMessage() . " POST: " . json_encode($_POST) . " DBERR: " . $connect->error . "\n", FILE_APPEND);
        echo json_encode(array(
            "success" => false,
            "message" => "Transfer gagal: " . $e->getMessage()
        ));
    }
    
} else {
    echo json_encode(array(
        "success" => false,
        "message" => "Method not allowed. Use POST"
    ));
}