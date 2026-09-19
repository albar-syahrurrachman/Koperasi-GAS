<?php
header('Content-Type: application/json');
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') { http_response_code(200); exit(); }

require_once __DIR__ . '/api_bootstrap.php';
require_once __DIR__ . '/simpanan_pokok_helper.php';
require_once __DIR__ . '/notif_helper.php';
require_once __DIR__ . '/fcm_helper.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit();
}

$id_pengguna = isset($_POST['id_pengguna']) ? intval($_POST['id_pengguna']) : 0;
$catatan = trim((string)($_POST['catatan'] ?? ''));

if ($id_pengguna <= 0) {
    echo json_encode(['success' => false, 'message' => 'id_pengguna wajib diisi']);
    exit();
}

if (!isset($_FILES['bukti_transfer']) || !is_array($_FILES['bukti_transfer'])) {
    echo json_encode(['success' => false, 'message' => 'Bukti transfer wajib diupload']);
    exit();
}

$file = $_FILES['bukti_transfer'];
if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
    echo json_encode(['success' => false, 'message' => 'Gagal upload bukti transfer']);
    exit();
}

try {
    $cfg = sp_get_config($connect);
    if (sp_has_lunas($connect, $id_pengguna)) {
        echo json_encode(['success' => false, 'message' => 'Simpanan Pokok sudah lunas']);
        exit();
    }
} catch (Throwable $e) {
    @file_put_contents(__DIR__ . '/api_debug.log', date('c') . " [submit_simpanan_pokok] PRECHECK_ERROR: " . $e->getMessage() . "\n", FILE_APPEND);
    echo json_encode(['success' => false, 'message' => 'Internal server error']);
    exit();
}

$requestTable = sp_request_table_name($connect);
$hasRequestStatus = sp_column_exists($connect, $requestTable, 'status');

if ($hasRequestStatus) {
    $pendingCheck = $connect->prepare("SELECT id FROM {$requestTable} WHERE id_pengguna = ? AND LOWER(TRIM(status)) = 'pending' ORDER BY id DESC LIMIT 1");
    if ($pendingCheck) {
        $pendingCheck->bind_param('i', $id_pengguna);
        $pendingCheck->execute();
        $pendingRes = $pendingCheck->get_result();
        if ($pendingRes && $pendingRes->num_rows > 0) {
            $pendingCheck->close();
            echo json_encode(['success' => false, 'message' => 'Masih ada pengajuan yang menunggu persetujuan admin']);
            exit();
        }
        $pendingCheck->close();
    }
}

$allowed = [
    'image/jpeg' => 'jpg',
    'image/png' => 'png',
    'image/webp' => 'webp',
];
$tmpPath = (string)$file['tmp_name'];
$mime = function_exists('mime_content_type') ? mime_content_type($tmpPath) : '';
if (!isset($allowed[$mime])) {
    echo json_encode(['success' => false, 'message' => 'Format file harus JPG, PNG, atau WEBP']);
    exit();
}

$size = (int)($file['size'] ?? 0);
if ($size <= 0 || $size > 5 * 1024 * 1024) {
    echo json_encode(['success' => false, 'message' => 'Ukuran file maksimal 5MB']);
    exit();
}

$ext = $allowed[$mime];
$filename = 'sp_' . $id_pengguna . '_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
$uploadDir = sp_get_upload_dir();
$targetPath = rtrim($uploadDir, '/\\') . DIRECTORY_SEPARATOR . $filename;

if (!@move_uploaded_file($tmpPath, $targetPath)) {
    echo json_encode(['success' => false, 'message' => 'Gagal menyimpan file bukti transfer']);
    exit();
}

$jumlah = (float)$cfg['nominal'];

$connect->begin_transaction();
try {
    $requestId = 0;
    $insertTried = [];

    // Coba beberapa pola INSERT agar tetap jalan di deployment dengan skema berbeda.
    $requestInsertCandidates = [
        [
            'sql' => "INSERT INTO {$requestTable} (id_pengguna, jumlah, bank_tujuan, no_rekening_tujuan, atas_nama_tujuan, bukti_transfer, catatan_user, status, submitted_at) VALUES (?, ?, ?, ?, ?, ?, ?, 'pending', NOW())",
            'types' => 'idsssss',
            'values' => [
                $id_pengguna,
                $jumlah,
                (string)$cfg['bank_nama'],
                (string)$cfg['no_rekening'],
                (string)$cfg['atas_nama'],
                $filename,
                $catatan,
            ],
        ],
        [
            'sql' => "INSERT INTO {$requestTable} (id_pengguna, jumlah, bank_tujuan, no_rekening_tujuan, atas_nama_tujuan, bukti_transfer, status, submitted_at) VALUES (?, ?, ?, ?, ?, ?, 'pending', NOW())",
            'types' => 'idssss',
            'values' => [
                $id_pengguna,
                $jumlah,
                (string)$cfg['bank_nama'],
                (string)$cfg['no_rekening'],
                (string)$cfg['atas_nama'],
                $filename,
            ],
        ],
        [
            'sql' => "INSERT INTO {$requestTable} (id_pengguna, jumlah, bukti_transfer, status, submitted_at) VALUES (?, ?, ?, 'pending', NOW())",
            'types' => 'ids',
            'values' => [
                $id_pengguna,
                $jumlah,
                $filename,
            ],
        ],
        [
            'sql' => "INSERT INTO {$requestTable} (id_pengguna, jumlah, bukti_transfer, status) VALUES (?, ?, ?, 'pending')",
            'types' => 'ids',
            'values' => [
                $id_pengguna,
                $jumlah,
                $filename,
            ],
        ],
    ];

    foreach ($requestInsertCandidates as $candidate) {
        try {
            $stmtReq = $connect->prepare($candidate['sql']);
            if (!$stmtReq) {
                $insertTried[] = 'PREPARE_FAIL: ' . $connect->error;
                continue;
            }

            $vals = $candidate['values'];
            $stmtReq->bind_param($candidate['types'], ...$vals);
            $okReq = $stmtReq->execute();

            if ($okReq) {
                $requestId = (int)$connect->insert_id;
                $stmtReq->close();
                break;
            }

            $insertTried[] = 'EXEC_FAIL: ' . $stmtReq->error;
            $stmtReq->close();
        } catch (Throwable $reqErr) {
            $insertTried[] = 'EXC: ' . $reqErr->getMessage();
        }
    }

    if ($requestId <= 0) {
        throw new Exception('Insert request gagal. Detail: ' . implode(' | ', $insertTried));
    }


    // Buat jejak transaksi pending agar mudah ditracking di riwayat.
    // Skema tabel `transaksi` berbeda antar deployment, jadi insert dibuat adaptif.
    $trxTable = $connect->query("SHOW TABLES LIKE 'transaksi'");
    if ($trxTable && $trxTable->num_rows > 0) {
        $columns = [];
        $colRes = $connect->query("SHOW COLUMNS FROM transaksi");
        if ($colRes) {
            while ($col = $colRes->fetch_assoc()) {
                $columns[strtolower((string)$col['Field'])] = true;
            }
        }

        $txKet = 'Pengajuan Simpanan Pokok (request ' . $requestId . ')';
        $insertCols = [];
        $insertVals = [];

        if (isset($columns['id_pengguna'])) {
            $insertCols[] = 'id_pengguna';
            $insertVals[] = (string)$id_pengguna;
        }
        if (isset($columns['jenis_transaksi'])) {
            $insertCols[] = 'jenis_transaksi';
            $insertVals[] = "'setoran'";
        }
        if (isset($columns['jumlah'])) {
            $insertCols[] = 'jumlah';
            $insertVals[] = (string)floatval($jumlah);
        }
        if (isset($columns['keterangan'])) {
            $insertCols[] = 'keterangan';
            $insertVals[] = "'" . $connect->real_escape_string($txKet) . "'";
        }
        if (isset($columns['status'])) {
            $insertCols[] = 'status';
            $insertVals[] = "'pending'";
        }
        if (isset($columns['tanggal'])) {
            $insertCols[] = 'tanggal';
            $insertVals[] = 'NOW()';
        }

        if (!empty($insertCols) && !empty($insertVals)) {
            $sqlTx = "INSERT INTO transaksi (" . implode(', ', $insertCols) . ") VALUES (" . implode(', ', $insertVals) . ")";
            if (!$connect->query($sqlTx)) {
                @file_put_contents(__DIR__ . '/api_debug.log', date('c') . " [submit_simpanan_pokok] TX_AUDIT_INSERT_FAIL: " . $connect->error . " SQL=" . $sqlTx . "\n", FILE_APPEND);
            }
        }
    }

    $connect->commit();

    // Notif in-app dibuat setelah commit supaya kegagalan helper tidak memutus submit.
    $notifTitle = 'Pengajuan Simpanan Pokok';
    $message = 'Bukti transfer Simpanan Pokok Anda sebesar Rp ' . number_format((int)$jumlah, 0, ',', '.') . ' berhasil dikirim dan sedang menunggu persetujuan admin.';
    $payload = json_encode([
        'simpanan_pokok_request_id' => $requestId,
        'status' => 'pending',
        'jumlah' => $jumlah,
    ]);
    try {
        safe_create_notification($connect, $id_pengguna, 'simpanan_pokok', $notifTitle, $message, $payload);
    } catch (Throwable $notifErr) {
        @file_put_contents(__DIR__ . '/api_debug.log', date('c') . " [submit_simpanan_pokok] NOTIF_ERROR: " . $notifErr->getMessage() . "\n", FILE_APPEND);
    }

    try {
        sendNotificationToUser(
            (int)$id_pengguna,
            'simpanan_pokok',
            $notifTitle,
            $message,
            [
                'type' => 'simpanan_pokok',
                'status' => 'pending',
                'simpanan_pokok_request_id' => (string)$requestId,
                'jumlah' => (string)$jumlah,
            ]
        );
    } catch (Throwable $pushErr) {
        @file_put_contents(__DIR__ . '/api_debug.log', date('c') . " [submit_simpanan_pokok] PUSH_ERROR: " . $pushErr->getMessage() . "\n", FILE_APPEND);
    }

    echo json_encode([
        'success' => true,
        'message' => 'Pengajuan Simpanan Pokok berhasil dikirim. Menunggu persetujuan admin.',
        'data' => [
            'request_id' => $requestId,
            'status' => 'pending',
            'jumlah' => $jumlah,
            'bukti_transfer' => $filename,
            'bukti_transfer_url' => sp_public_upload_url($filename),
        ],
    ]);
    exit();
} catch (Throwable $e) {
    try {
        $connect->rollback();
    } catch (Throwable $rollbackErr) {
        @file_put_contents(__DIR__ . '/api_debug.log', date('c') . " [submit_simpanan_pokok] ROLLBACK_ERROR: " . $rollbackErr->getMessage() . "\n", FILE_APPEND);
    }
    @unlink($targetPath);
    @file_put_contents(__DIR__ . '/api_debug.log', date('c') . " [submit_simpanan_pokok] TX_ERROR: " . $e->getMessage() . "\n", FILE_APPEND);
    echo json_encode(['success' => false, 'message' => 'Internal server error']);
    exit();
}
