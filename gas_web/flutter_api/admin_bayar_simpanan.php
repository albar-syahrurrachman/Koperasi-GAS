<?php
header('Content-Type: application/json; charset=utf-8');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') {
    http_response_code(200);
    exit();
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    echo json_encode([
        'success' => false,
        'message' => 'Method not allowed',
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit();
}

require_once __DIR__ . '/../config/database.php';

@require_once __DIR__ . '/notif_helper.php';
@require_once __DIR__ . '/fcm_helper.php';
@require_once __DIR__ . '/../otp_helper.php';

$configPath = __DIR__ . '/../config/fonnte_constants.php';
if (file_exists($configPath) && !defined('FONNTE_TOKEN')) {
    require_once $configPath;
}

$con = getConnection();
if ($con) {
    $con->query("SET SESSION time_zone = '+07:00'");
}
if (!$con) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Gagal terhubung ke database',
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit();
}

$input = $_POST;
if (empty($input)) {
    $raw = file_get_contents('php://input');
    if (!empty($raw)) {
        $json = json_decode($raw, true);
        if (is_array($json)) {
            $input = $json;
        }
    }
}

$type = trim((string)($input['type'] ?? ''));
$id_pengguna = intval($input['id_pengguna'] ?? 0);
$bulan = intval($input['bulan'] ?? 0);
$tahun = intval($input['tahun'] ?? 0);
$admin_id = intval($input['admin_id'] ?? 0);

if ($type !== 'simpanan_pokok' && $type !== 'simpanan_wajib') {
    echo json_encode([
        'success' => false,
        'message' => 'type harus simpanan_pokok atau simpanan_wajib',
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit();
}

if ($id_pengguna <= 0) {
    echo json_encode([
        'success' => false,
        'message' => 'id_pengguna tidak valid',
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit();
}

if ($admin_id <= 0) {
    echo json_encode([
        'success' => false,
        'message' => 'admin_id tidak valid',
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit();
}

if ($type === 'simpanan_wajib') {
    if ($bulan < 1 || $bulan > 12) {
        echo json_encode([
            'success' => false,
            'message' => 'bulan tidak valid',
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit();
    }

    if ($tahun < 2000 || $tahun > 2100) {
        echo json_encode([
            'success' => false,
            'message' => 'tahun tidak valid',
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit();
    }
}

$jenisNameCol = 'nama';
$colCheck = $con->query("SHOW COLUMNS FROM jenis_tabungan LIKE 'nama'");
if (!($colCheck && $colCheck->num_rows > 0)) {
    $jenisNameCol = 'nama_jenis';
}

function getJenisTabunganId(mysqli $con, string $nameCol, string $jenisName): ?int
{
    $stmt = $con->prepare("SELECT id FROM jenis_tabungan WHERE {$nameCol} = ? LIMIT 1");
    if (!$stmt) {
        return null;
    }

    $stmt->bind_param('s', $jenisName);
    $stmt->execute();
    $res = $stmt->get_result();
    $row = $res ? $res->fetch_assoc() : null;
    $stmt->close();

    if (!$row || !isset($row['id'])) {
        return null;
    }

    return intval($row['id']);
}

$namaBulan = [
    1 => 'Januari',
    2 => 'Februari',
    3 => 'Maret',
    4 => 'April',
    5 => 'Mei',
    6 => 'Juni',
    7 => 'Juli',
    8 => 'Agustus',
    9 => 'September',
    10 => 'Oktober',
    11 => 'November',
    12 => 'Desember',
];

// ===== AMBIL REKENING DARI simpanan_pokok_config =====
$bankTujuan = 'BRI';
$noRek      = '404201699000568';
$atasNama   = 'KOPERASI KONSUMEN GUSTI ARTHA SEJAHTERA';
$cfgQ = $con->query("SELECT bank_nama, no_rekening, atas_nama FROM simpanan_pokok_config LIMIT 1");
if ($cfgQ && $cfgQ->num_rows > 0) {
    $cfgRow   = $cfgQ->fetch_assoc();
    $bankTujuan = $cfgRow['bank_nama']   ?? $bankTujuan;
    $noRek      = $cfgRow['no_rekening'] ?? $noRek;
    $atasNama   = $cfgRow['atas_nama']   ?? $atasNama;
}
// =====================================================

try {
    $con->begin_transaction();

    if ($type === 'simpanan_pokok') {
        $check = $con->prepare("SELECT id FROM simpanan_pokok WHERE id_pengguna = ? LIMIT 1");
        if (!$check) {
            throw new Exception('Gagal menyiapkan query cek simpanan pokok');
        }

        $check->bind_param('i', $id_pengguna);
        $check->execute();
        $exists = $check->get_result();
        $alreadyPaid = $exists && $exists->num_rows > 0;
        $check->close();

        if ($alreadyPaid) {
            $con->rollback();
            echo json_encode([
                'success' => false,
                'message' => 'Simpanan Pokok sudah dibayar',
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            exit();
        }

        $insertPokok = $con->prepare("INSERT INTO simpanan_pokok (id_pengguna, jumlah, tanggal_bayar, status) VALUES (?, 100000, NOW(), 'lunas')");
        if (!$insertPokok) {
            throw new Exception('Gagal menyiapkan insert simpanan pokok');
        }
        $insertPokok->bind_param('i', $id_pengguna);
        if (!$insertPokok->execute()) {
            $err = $insertPokok->error;
            $insertPokok->close();
            throw new Exception('Gagal insert simpanan pokok: ' . $err);
        }
        $insertPokok->close();

        $jenisId = getJenisTabunganId($con, $jenisNameCol, 'Simpanan Pokok');
        if (!$jenisId) {
            throw new Exception('Jenis tabungan Simpanan Pokok tidak ditemukan');
        }

        $hasStatus = false;
        $checkCol = $con->query("SHOW COLUMNS FROM tabungan_masuk LIKE 'status'");
        if ($checkCol && $checkCol->num_rows > 0) $hasStatus = true;

        $ket = 'Simpanan Pokok - Dibayar Admin';
        if ($hasStatus) {
            $statusBerhasil = 'berhasil';
            $insertMasuk = $con->prepare("INSERT INTO tabungan_masuk (id_pengguna, id_jenis_tabungan, jumlah, keterangan, status) VALUES (?, ?, 100000, ?, ?)");
            if (!$insertMasuk) {
                throw new Exception('Gagal menyiapkan insert tabungan_masuk');
            }
            $insertMasuk->bind_param('iiss', $id_pengguna, $jenisId, $ket, $statusBerhasil);
        } else {
            $insertMasuk = $con->prepare("INSERT INTO tabungan_masuk (id_pengguna, id_jenis_tabungan, jumlah, keterangan) VALUES (?, ?, 100000, ?)");
            if (!$insertMasuk) {
                throw new Exception('Gagal menyiapkan insert tabungan_masuk');
            }
            $insertMasuk->bind_param('iis', $id_pengguna, $jenisId, $ket);
        }
        if (!$insertMasuk->execute()) {
            $err = $insertMasuk->error;
            $insertMasuk->close();
            throw new Exception('Gagal insert tabungan_masuk: ' . $err);
        }
        $insertMasuk->close();

        // Insert ke tabel transaksi agar muncul di Riwayat Transaksi
        $keteranganTrans = 'Pembayaran Simpanan Pokok sebesar Rp 100.000 sudah berhasil diproses oleh admin.';
        $jenisTrans = 'simpanan_pokok';
        $statusTrans = 'approved';
        $stmtTrans = $con->prepare(
            "INSERT INTO transaksi (id_pengguna, jenis_transaksi, jumlah, saldo_sebelum, saldo_sesudah, keterangan, tanggal, status) VALUES (?, ?, 100000, 0, 0, ?, NOW(), ?)"
        );
        if ($stmtTrans) {
            $stmtTrans->bind_param('isss', $id_pengguna, $jenisTrans, $keteranganTrans, $statusTrans);
            $stmtTrans->execute();
            $newTransId = $con->insert_id;
            $stmtTrans->close();
            if ($newTransId > 0) {
                $noTransaksi = 'SPK-' . date('Ymd') . '-' . str_pad($newTransId, 6, '0', STR_PAD_LEFT);
                $stmtNo = $con->prepare("UPDATE transaksi SET no_transaksi = ? WHERE id_transaksi = ?");
                if ($stmtNo) { $stmtNo->bind_param('si', $noTransaksi, $newTransId); $stmtNo->execute(); $stmtNo->close(); }
            }
        }

        // Insert ke simpanan_pokok_request agar muncul di Persetujuan Simpanan Pokok admin
        $bukti = 'admin_manual';
        $catatan = 'Dibayar manual oleh admin';
        $statusReq = 'berhasil';
        $decidedBy = 'Admin';
        $stmtReq = $con->prepare(
            "INSERT INTO simpanan_pokok_request (id_pengguna, jumlah, bank_tujuan, no_rekening_tujuan, atas_nama_tujuan, bukti_transfer, catatan_user, status, decided_at, decided_by) VALUES (?, 100000, ?, ?, ?, ?, ?, ?, NOW(), ?)"
        );
        if ($stmtReq) {
            $stmtReq->bind_param('isssssss', $id_pengguna, $bankTujuan, $noRek, $atasNama, $bukti, $catatan, $statusReq, $decidedBy);
            $stmtReq->execute();
            $stmtReq->close();
        }

        $con->commit();

        // Fetch user phone number untuk WhatsApp
        $stmtUser = $con->prepare("SELECT nama_lengkap, no_hp FROM pengguna WHERE id = ? LIMIT 1");
        $namaUser = 'Pengguna';
        $noHpUser = '';
        if ($stmtUser) {
            $stmtUser->bind_param('i', $id_pengguna);
            $stmtUser->execute();
            $resUser = $stmtUser->get_result();
            if ($resUser && $resUser->num_rows > 0) {
                $rowUser = $resUser->fetch_assoc();
                $namaUser = (string)($rowUser['nama_lengkap'] ?? 'Pengguna');
                $noHpUser = (string)($rowUser['no_hp'] ?? '');
            }
            $stmtUser->close();
        }

        // Kirim notifikasi ke user
        try {
            $notifTitle = 'Simpanan Pokok Berhasil';
            $notifMessage = 'Pembayaran Simpanan Pokok sebesar Rp 100.000 sudah berhasil diproses oleh admin.';
            $notifDataArr = [
                'type' => 'simpanan_pokok',
                'jenis_transaksi' => 'simpanan_pokok',
                'jumlah' => 100000,
                'status' => 'berhasil',
                'id_transaksi' => $newTransId ?? 0,
                'no_transaksi' => $noTransaksi ?? '',
                'keterangan' => $notifMessage,
            ];
            $notifDataJson = json_encode($notifDataArr, JSON_UNESCAPED_UNICODE);

            if (function_exists('safe_create_notification')) {
                safe_create_notification($con, $id_pengguna, 'simpanan_pokok', $notifTitle, $notifMessage, $notifDataJson);
            }
            if (function_exists('sendNotificationToUser')) {
                sendNotificationToUser((int)$id_pengguna, 'simpanan_pokok', $notifTitle, $notifMessage, $notifDataArr);
            }

            if ($noHpUser !== '' && defined('FONNTE_TOKEN') && !empty(FONNTE_TOKEN)) {
                try {
                    $waMessage = "Yth. Bapak/Ibu {$namaUser},\n\n";
                    $waMessage .= "Kami informasikan bahwa pembayaran Simpanan Pokok Anda sebesar Rp 100.000 telah berhasil.\n\n";
                    $waMessage .= "Terima kasih telah melakukan pembayaran Simpanan Pokok.\n\n";
                    $waMessage .= "Jika mengalami kendala, silakan hubungi Admin GAS di +62 811-1056-9900.\n\n";
                    $waMessage .= "Terima kasih.";
                    @sendWhatsAppMessage($noHpUser, $waMessage, FONNTE_TOKEN);
                } catch (Throwable $waEx) {
                    error_log('admin_bayar_simpanan WhatsApp error: ' . $waEx->getMessage());
                }
            }
        } catch (Exception $notifEx) {
            error_log('admin_bayar_simpanan notif error: ' . $notifEx->getMessage());
        }

        echo json_encode([
            'success' => true,
            'message' => 'Simpanan Pokok berhasil dibayar oleh admin',
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit();
    }

    $checkWajib = $con->prepare("SELECT id FROM simpanan_wajib WHERE id_pengguna = ? AND bulan = ? AND tahun = ? LIMIT 1");
    if (!$checkWajib) {
        throw new Exception('Gagal menyiapkan query cek simpanan wajib');
    }
    $checkWajib->bind_param('iii', $id_pengguna, $bulan, $tahun);
    $checkWajib->execute();
    $existsWajib = $checkWajib->get_result();
    $alreadyWajib = $existsWajib && $existsWajib->num_rows > 0;
    $checkWajib->close();

    if ($alreadyWajib) {
        $con->rollback();
        echo json_encode([
            'success' => false,
            'message' => 'Simpanan Wajib periode tersebut sudah dibayar',
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit();
    }

    $insertWajib = $con->prepare("INSERT INTO simpanan_wajib (id_pengguna, bulan, tahun, jumlah, tanggal_bayar, status) VALUES (?, ?, ?, 15000, NOW(), 'lunas')");
    if (!$insertWajib) {
        throw new Exception('Gagal menyiapkan insert simpanan wajib');
    }
    $insertWajib->bind_param('iii', $id_pengguna, $bulan, $tahun);
    if (!$insertWajib->execute()) {
        $err = $insertWajib->error;
        $insertWajib->close();
        throw new Exception('Gagal insert simpanan wajib: ' . $err);
    }
    $insertWajib->close();

    $jenisIdWajib = getJenisTabunganId($con, $jenisNameCol, 'Simpanan Wajib');
    if (!$jenisIdWajib) {
        throw new Exception('Jenis tabungan Simpanan Wajib tidak ditemukan');
    }

    $labelBulan = $namaBulan[$bulan] ?? (string)$bulan;
    $keterangan = 'Simpanan Wajib ' . $labelBulan . ' ' . $tahun . ' - Dibayar Admin';

    $hasStatusWajib = false;
    $checkColWajib = $con->query("SHOW COLUMNS FROM tabungan_masuk LIKE 'status'");
    if ($checkColWajib && $checkColWajib->num_rows > 0) $hasStatusWajib = true;

    if ($hasStatusWajib) {
        $statusWajib = 'berhasil';
        $insertMasukWajib = $con->prepare("INSERT INTO tabungan_masuk (id_pengguna, id_jenis_tabungan, jumlah, keterangan, status) VALUES (?, ?, 15000, ?, ?)");
        if (!$insertMasukWajib) {
            throw new Exception('Gagal menyiapkan insert tabungan_masuk wajib');
        }
        $insertMasukWajib->bind_param('iiss', $id_pengguna, $jenisIdWajib, $keterangan, $statusWajib);
    } else {
        $insertMasukWajib = $con->prepare("INSERT INTO tabungan_masuk (id_pengguna, id_jenis_tabungan, jumlah, keterangan) VALUES (?, ?, 15000, ?)");
        if (!$insertMasukWajib) {
            throw new Exception('Gagal menyiapkan insert tabungan_masuk wajib');
        }
        $insertMasukWajib->bind_param('iis', $id_pengguna, $jenisIdWajib, $keterangan);
    }
    if (!$insertMasukWajib->execute()) {
        $err = $insertMasukWajib->error;
        $insertMasukWajib->close();
        throw new Exception('Gagal insert tabungan_masuk wajib: ' . $err);
    }
    $insertMasukWajib->close();

    $keteranganTrans = 'Pembayaran Simpanan Wajib periode bulan ' . $labelBulan . ' ' . $tahun . ' sebesar Rp 15.000 sudah berhasil diproses oleh admin.';
    $jenisTrans = 'simpanan_wajib';
    $statusTrans = 'approved';
    $stmtTrans = $con->prepare(
        "INSERT INTO transaksi (id_pengguna, jenis_transaksi, jumlah, saldo_sebelum, saldo_sesudah, keterangan, tanggal, status) VALUES (?, ?, 15000, 0, 0, ?, NOW(), ?)"
    );
    if ($stmtTrans) {
        $stmtTrans->bind_param('isss', $id_pengguna, $jenisTrans, $keteranganTrans, $statusTrans);
        $stmtTrans->execute();
        $newTransId = $con->insert_id;
        $stmtTrans->close();
        if ($newTransId > 0) {
            $noTransaksi = 'SWJ-' . date('Ymd') . '-' . str_pad($newTransId, 6, '0', STR_PAD_LEFT);
            $stmtNo = $con->prepare("UPDATE transaksi SET no_transaksi = ? WHERE id_transaksi = ?");
            if ($stmtNo) { $stmtNo->bind_param('si', $noTransaksi, $newTransId); $stmtNo->execute(); $stmtNo->close(); }
        }
    }

    $con->commit();

    try {
        global $connect;
        $connect = $con;

        $notifTitle = 'Simpanan Wajib Berhasil';
        $notifMessage = 'Pembayaran Simpanan Wajib periode bulan ' . $labelBulan . ' ' . $tahun . ' sebesar Rp 15.000 sudah berhasil diproses oleh admin.';
        $notifDataArr = [
            'type' => 'simpanan_wajib',
            'jenis_transaksi' => 'simpanan_wajib',
            'jumlah' => 15000,
            'bulan' => $bulan,
            'tahun' => $tahun,
            'label_bulan' => $labelBulan,
            'status' => 'berhasil',
            'id_transaksi' => $newTransId ?? 0,
            'no_transaksi' => $noTransaksi ?? '',
            'keterangan' => $notifMessage,
            'admin_paid_at' => date('Y-m-d H:i:s'),
            'unique_key' => uniqid('adm_sw_', true),
        ];
        $notifDataJson = json_encode($notifDataArr, JSON_UNESCAPED_UNICODE);

        error_log('[DEBUG-SW] Calling safe_create_notification user=' . $id_pengguna . ' type=simpanan_wajib title=' . $notifTitle);

        if (function_exists('safe_create_notification')) {
            $nidResult = safe_create_notification($con, $id_pengguna, 'simpanan_wajib', $notifTitle, $notifMessage, $notifDataJson);
            error_log('[DEBUG-SW] safe_create_notification result=' . var_export($nidResult, true));
        } else {
            error_log('[DEBUG-SW] safe_create_notification function NOT FOUND');
        }

        if (function_exists('sendNotificationToUser')) {
            sendNotificationToUser((int)$id_pengguna, 'simpanan_wajib', $notifTitle, $notifMessage, $notifDataArr);
        }

        $stmtUserWa = $con->prepare("SELECT nama_lengkap, no_hp FROM pengguna WHERE id = ? LIMIT 1");
        $namaUserWa = 'Pengguna';
        $noHpUserWa = '';
        if ($stmtUserWa) {
            $stmtUserWa->bind_param('i', $id_pengguna);
            $stmtUserWa->execute();
            $resUserWa = $stmtUserWa->get_result();
            if ($resUserWa && $resUserWa->num_rows > 0) {
                $rowUserWa = $resUserWa->fetch_assoc();
                $namaUserWa = (string)($rowUserWa['nama_lengkap'] ?? 'Pengguna');
                $noHpUserWa = (string)($rowUserWa['no_hp'] ?? '');
            }
            $stmtUserWa->close();
        }

        if ($noHpUserWa !== '' && defined('FONNTE_TOKEN') && !empty(FONNTE_TOKEN)) {
            try {
                $jumlahWaFmt = 'Rp ' . number_format(15000, 0, ',', '.');
                $waMessage = "Yth. {$namaUserWa},\n\n";
                $waMessage .= "Kami informasikan bahwa pembayaran Simpanan Wajib Anda sebesar {$jumlahWaFmt} untuk periode bulan {$labelBulan} {$tahun} berhasil.\n\n";
                $waMessage .= "Terima kasih telah melakukan pembayaran Simpanan Wajib.\n\n";
                $waMessage .= "Jika mengalami kendala, silakan hubungi Admin GAS di +62 811-1056-9900.\n\n";
                $waMessage .= "Terima kasih.";
                @sendWhatsAppMessage($noHpUserWa, $waMessage, FONNTE_TOKEN);
            } catch (Throwable $waEx) {
                error_log('admin_bayar_simpanan WhatsApp error: ' . $waEx->getMessage());
            }
        }
    } catch (Exception $notifEx) {
        error_log('[DEBUG-SW] notif error: ' . $notifEx->getMessage());
    }

    echo json_encode([
        'success' => true,
        'message' => 'Simpanan Wajib berhasil dibayar oleh admin',
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit();
} catch (Throwable $e) {
    if ($con instanceof mysqli) {
        $con->rollback();
    }

    echo json_encode([
        'success' => false,
        'message' => $e->getMessage(),
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit();
}
?>