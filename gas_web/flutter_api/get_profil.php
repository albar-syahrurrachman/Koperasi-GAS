<?php
/**
 * ============================================================================
 * API: Get Profil Pengguna
 * ============================================================================
 */

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

require_once __DIR__ . '/api_bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

try {
    $conn = $connect ?? null;

$conn = getConnection();
if (!$conn) {
    sendJsonResponse(false, 'Koneksi database gagal');
}

$id_pengguna = isset($_POST['id_pengguna']) ? trim($_POST['id_pengguna']) : 
               (isset($_GET['id_pengguna']) ? trim($_GET['id_pengguna']) : '');

$no_hp = isset($_POST['no_hp']) ? trim($_POST['no_hp']) : 
         (isset($_GET['no_hp']) ? trim($_GET['no_hp']) : '');

if (empty($id_pengguna) && empty($no_hp)) {
    if (ob_get_length()) ob_end_clean();
    http_response_code(422);
    echo json_encode(['status' => false, 'success' => false, 'message' => 'ID pengguna atau nomor HP harus disediakan']);
    exit();
}

function runQueryWithLog($conn, $sql) {
    $res = @mysqli_query($conn, $sql);
    if ($res === false) {
        $err = mysqli_error($conn);
        @file_put_contents(__DIR__ . '/api_debug.log', date('c') . " [get_profil] Query failed: " . $err . "\nQUERY: " . $sql . "\n", FILE_APPEND);
    }
    return $res;
}

function build_verification_image_url($userId, $type) {
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https://' : 'http://';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $scriptName = $_SERVER['SCRIPT_NAME'] ?? '/gas_web/flutter_api/get_profil.php';
    $basePath = preg_replace('#/flutter_api/[^/]+$#', '', $scriptName);
    if (!$basePath || $basePath === $scriptName) {
        $basePath = '/gas_web';
    }
    $exp = time() + 900;
    $payload = $userId . '|' . $type . '|' . $exp;
    $hmac = hash_hmac('sha256', $payload, PROFILE_IMAGE_SECRET);
    $token = base64_encode($userId . ':' . $type . ':' . $exp . ':' . $hmac);
    return $scheme . $host . $basePath . '/login/admin/verification_image.php?user_id=' . intval($userId) . '&type=' . rawurlencode($type) . '&token=' . rawurlencode($token);
}

$id_escaped = mysqli_real_escape_string($conn, $id_pengguna);
$no_hp_escaped = mysqli_real_escape_string($conn, $no_hp);

$identifier_column = 'id';
$cols_res = runQueryWithLog($conn, "SHOW COLUMNS FROM pengguna");
$cols = [];
if ($cols_res) {
    while ($c = mysqli_fetch_assoc($cols_res)) $cols[] = $c['Field'];
}
if (in_array('id', $cols)) $identifier_column = 'id';
elseif (in_array('id_pengguna', $cols)) $identifier_column = 'id_pengguna';
elseif (count($cols) > 0) $identifier_column = $cols[0];
@file_put_contents(__DIR__ . '/api_debug.log', date('c') . " [get_profil] Using identifier column: " . $identifier_column . "\n", FILE_APPEND);

$where_clause = '';
if (!empty($id_pengguna)) {
    $where_clause = "`" . $identifier_column . "` = '$id_escaped'";
} else {
    $no_hp_clean = preg_replace('/[^0-9]/', '', $no_hp);
    if (strlen($no_hp_clean) < 9) {
        sendJsonResponse(false, 'Format nomor HP tidak valid');
    }
    if (substr($no_hp_clean, 0, 1) === '0') {
        $no_hp_clean = '62' . substr($no_hp_clean, 1);
    }
    $no_hp_clean_escaped = mysqli_real_escape_string($conn, $no_hp_clean);
    $where_clause = "no_hp = '$no_hp_clean_escaped'";
}

$id_select = "`" . $identifier_column . "` AS id";

$select_extra = '';
$has_foto_updated = runQueryWithLog($conn, "SHOW COLUMNS FROM pengguna LIKE 'foto_profil_updated_at'");
if ($has_foto_updated && mysqli_num_rows($has_foto_updated) > 0) {
    $select_extra .= ', foto_profil_updated_at';
}
$has_verif = runQueryWithLog($conn, "SHOW COLUMNS FROM pengguna LIKE 'status_verifikasi'");
if ($has_verif && mysqli_num_rows($has_verif) > 0) {
    $select_extra .= ', status_verifikasi';
}
$query = "SELECT 
            " . $id_select . ",
            no_hp,
            nama_lengkap,
            alamat_domisili,
            tanggal_lahir,
            status_akun,
            created_at,
            saldo,
            foto_profil" . $select_extra . "
          FROM pengguna
          WHERE $where_clause
          LIMIT 1";

$result = runQueryWithLog($conn, $query);

if (!$result) {
    sendJsonResponse(false, 'Error query database: ' . mysqli_error($conn));
}

if (mysqli_num_rows($result) === 0) {
    sendJsonResponse(false, 'Pengguna tidak ditemukan');
}

$user_data = mysqli_fetch_assoc($result);

// ── Proses foto profil ────────────────────────────────────────────────────────
$foto_profil_url       = null;
$foto_profil_thumb_url = null;

if (!empty($user_data['foto_profil'])) {
    $filename = $user_data['foto_profil'];

    $per_user_candidate = PROFILE_STORAGE_PHOTO . ($user_data['id'] ?? '') . DIRECTORY_SEPARATOR . $filename;
    $profile_candidate  = PROFILE_STORAGE_PHOTO . $filename;
    $legacy_candidate   = dirname(__DIR__) . '/uploads/foto_profil/' . $filename;

    $file_exists = false;
    $found_path  = null;
    if (file_exists($per_user_candidate) && is_file($per_user_candidate)) {
        $file_exists = true;
        $found_path  = $per_user_candidate;
    } elseif (file_exists($profile_candidate) && is_file($profile_candidate)) {
        $file_exists = true;
        $found_path  = $profile_candidate;
    } elseif (file_exists($legacy_candidate) && is_file($legacy_candidate)) {
        $file_exists = true;
        $found_path  = $legacy_candidate;
    }

    if ($file_exists) {
        if ($found_path !== $per_user_candidate) {
            @file_put_contents(__DIR__ . '/api_debug.log', date('c') . " [get_profil] migrating file user_id=" . ($user_data['id'] ?? '') . " src={$found_path} dst={$per_user_candidate}\n", FILE_APPEND | LOCK_EX);
            @mkdir(dirname($per_user_candidate), 0755, true);
            if (!file_exists($per_user_candidate)) {
                @copy($found_path, $per_user_candidate);
                @chmod($per_user_candidate, 0644);
                $found_path = $per_user_candidate;
            }
        }

        @file_put_contents(__DIR__ . '/api_debug.log', date('c') . " [get_profil] found_path={$found_path} user_id=" . ($user_data['id'] ?? '') . " filename={$filename}\n", FILE_APPEND | LOCK_EX);

        $exp     = time() + 86400;
        $payload = ($user_data['id'] ?? '') . ':' . $filename . ':' . $exp;
        $sig     = hash_hmac('sha256', $payload, PROFILE_IMAGE_SECRET);

        // ✅ FIXED: Hapus '/gas/' — path yang benar di Hostinger
        $foto_profil_url = 'https://koperasi.coglinetech.com/gas_web/login/user/foto_profil_image.php?id=' . urlencode($user_data['id']) . '&exp=' . $exp . '&sig=' . $sig;

        $thumb_filename = 'thumb_' . $filename;
        $thumb_per_user = PROFILE_STORAGE_PHOTO . ($user_data['id'] ?? '') . DIRECTORY_SEPARATOR . $thumb_filename;
        $thumb_flat     = PROFILE_STORAGE_PHOTO . $thumb_filename;
        $thumb_legacy   = dirname(__DIR__) . '/uploads/foto_profil/' . $thumb_filename;
        if (file_exists($thumb_per_user) || file_exists($thumb_flat) || file_exists($thumb_legacy)) {
            $exp2     = time() + 86400;
            $payload2 = ($user_data['id'] ?? '') . ':' . $thumb_filename . ':' . $exp2;
            $sig2     = hash_hmac('sha256', $payload2, PROFILE_IMAGE_SECRET);
            // ✅ FIXED: Hapus '/gas/' — path yang benar di Hostinger
            $foto_profil_thumb_url = 'https://koperasi.coglinetech.com/gas_web/login/user/foto_profil_image.php?id=' . urlencode($user_data['id']) . '&exp=' . $exp2 . '&sig=' . $sig2 . '&thumb=1';
        } else {
            $foto_profil_thumb_url = null;
        }
    } else {
        $foto_profil_url       = null;
        $foto_profil_thumb_url = null;
    }
}

// ── Hitung saldo Tabungan Sukarela ───────────────────────────────────────────
$saldo_calculated = null;
$user_id = intval($user_data['id'] ?? ($user_data['id_pengguna'] ?? 0));

if ($user_id > 0) {
    $jenisNameCol = 'nama';
    $chkNama = runQueryWithLog($conn, "SHOW COLUMNS FROM jenis_tabungan LIKE 'nama'");
    if (!($chkNama && mysqli_num_rows($chkNama) > 0)) {
        $jenisNameCol = 'nama_jenis';
    }

    $sukarela_id = null;
    $stmtJenis = $conn->prepare("SELECT id FROM jenis_tabungan WHERE {$jenisNameCol} = ? LIMIT 1");
    if ($stmtJenis) {
        foreach (['Tabungan Sukarela', 'Simpanan Sukarela', 'Tabungan Reguler'] as $jname) {
            if ($sukarela_id !== null) break;
            $stmtJenis->bind_param('s', $jname);
            $stmtJenis->execute();
            $jr = $stmtJenis->get_result();
            if ($jr && $jr->num_rows > 0) {
                $sukarela_id = intval($jr->fetch_assoc()['id']);
            }
        }
        $stmtJenis->close();
    }

    if ($sukarela_id !== null) {
        $totalIn = 0;
        $has_status = false;
        $c = $conn->query("SHOW COLUMNS FROM tabungan_masuk LIKE 'status'");
        if ($c && $c->num_rows > 0) $has_status = true;
        $statusClause = $has_status ? " AND status IN ('berhasil','approved','disetujui')" : '';

        $stmtIn = $conn->prepare(
            "SELECT COALESCE(SUM(jumlah),0) AS total_in FROM tabungan_masuk " .
            "WHERE id_pengguna = ? AND id_jenis_tabungan = ?" . $statusClause
        );
        if ($stmtIn) {
            $stmtIn->bind_param('ii', $user_id, $sukarela_id);
            $stmtIn->execute();
            $rowIn = $stmtIn->get_result()->fetch_assoc();
            $totalIn = intval($rowIn['total_in'] ?? 0);
            $stmtIn->close();
        }

        $totalOut = 0;
        $ct = $conn->query("SHOW TABLES LIKE 'tabungan_keluar'");
        if ($ct && $ct->num_rows > 0) {
            $has_status_col = false;
            $chkS = $conn->query("SHOW COLUMNS FROM tabungan_keluar LIKE 'status'");
            if ($chkS && $chkS->num_rows > 0) $has_status_col = true;
            $statusClauseOut = $has_status_col
                ? " AND ((LOWER(TRIM(metode)) IN ('tunai_kantor','tunai kantor','tunai-kantor') AND status = 'completed') OR (LOWER(TRIM(metode)) NOT IN ('tunai_kantor','tunai kantor','tunai-kantor') AND status IN ('approved','completed')))"
                : "";

            $stmtOut = $conn->prepare(
                "SELECT COALESCE(SUM(jumlah),0) AS total_out FROM tabungan_keluar " .
                "WHERE id_pengguna = ? AND id_jenis_tabungan = ?" . $statusClauseOut
            );
            if ($stmtOut) {
                $stmtOut->bind_param('ii', $user_id, $sukarela_id);
                $stmtOut->execute();
                $rowOut = $stmtOut->get_result()->fetch_assoc();
                $totalOut = intval($rowOut['total_out'] ?? 0);
                $stmtOut->close();
            }
        }

        $saldo_calculated = max(0, $totalIn - $totalOut);
    }
}

$saldo_db = intval($user_data['saldo'] ?? 0);
if ($saldo_calculated === null) {
    $saldo_calculated = $saldo_db;
}

if (intval($saldo_calculated) !== intval($saldo_db)) {
    $userIdValue = $user_data['id'] ?? ($user_data['id_pengguna'] ?? null);
    $idColumn    = null;
    if ($userIdValue !== null) {
        if (isset($user_data['id'])) $idColumn = 'id';
        elseif (isset($user_data['id_pengguna'])) $idColumn = 'id_pengguna';
    }
    if ($idColumn !== null) {
        $safe_id = mysqli_real_escape_string($conn, $userIdValue);
        runQueryWithLog($conn, "UPDATE pengguna SET saldo='" . intval($saldo_calculated) . "' WHERE $idColumn='" . $safe_id . "' LIMIT 1");
        $user_data['saldo'] = intval($saldo_calculated);
    }
}

$created_at_wib = null;
if (!empty($user_data['created_at'])) {
    $created_at_wib = $user_data['created_at'];
}

// ── Data verifikasi ───────────────────────────────────────────────────────────
$foto_ktp_url    = null;
$foto_selfie_url = null;
if (!empty($user_data['id'])) {
    $safeId    = mysqli_real_escape_string($conn, $user_data['id']);
    $order_col = 'created_at';
    $cols_res  = runQueryWithLog($conn, "SHOW COLUMNS FROM verifikasi_pengguna");
    $cols      = [];
    if ($cols_res) {
        while ($c = mysqli_fetch_assoc($cols_res)) $cols[] = $c['Field'];
        if (in_array('id', $cols)) $order_col = 'id';
        elseif (in_array('updated_at', $cols)) $order_col = 'updated_at';
        elseif (in_array('created_at', $cols)) $order_col = 'created_at';
        elseif (count($cols) > 0) $order_col = $cols[0];
    }
    if (!preg_match('/^[A-Za-z0-9_]+$/', $order_col)) $order_col = 'created_at';

    $ver_id_col = null;
    if (!empty($cols)) {
        if (in_array('id', $cols)) $ver_id_col = 'id';
        elseif (in_array('id_verifikasi', $cols)) $ver_id_col = 'id_verifikasi';
        elseif (in_array('verifikasi_id', $cols)) $ver_id_col = 'verifikasi_id';
        else {
            foreach ($cols as $c) {
                if ($c !== 'id_pengguna') { $ver_id_col = $c; break; }
            }
            if ($ver_id_col === null) $ver_id_col = $cols[0];
        }
    } else {
        $ver_id_col = 'id';
    }

    $ver_id_select = "`" . $ver_id_col . "` AS ver_id";
    $res_ver = runQueryWithLog($conn, "SELECT " . $ver_id_select . ", foto_ktp, foto_selfie FROM verifikasi_pengguna WHERE id_pengguna='" . $safeId . "' ORDER BY " . $order_col . " DESC LIMIT 1");
    if ($res_ver && mysqli_num_rows($res_ver) > 0) {
        $row_ver    = mysqli_fetch_assoc($res_ver);
        $ktpPath    = $row_ver['foto_ktp'] ?? null;
        $selfiePath = $row_ver['foto_selfie'] ?? null;
        $ver_id     = $row_ver['ver_id'] ?? null;
        if (!is_numeric($ver_id)) $ver_id = null;

        $foto_ktp_url    = null;
        $foto_selfie_url = null;
        $has_ktp         = false;
        $has_selfie      = false;

        if (session_status() === PHP_SESSION_NONE) session_start();

        if (!empty($ktpPath)) {
            if (file_exists($ktpPath) || file_exists(dirname(__DIR__) . '/flutter_api/foto_verifikasi/' . basename($ktpPath))) {
                $has_ktp = true;
                $foto_ktp_url = build_verification_image_url($user_data['id'], 'ktp');
            }
        }
        if (!empty($selfiePath)) {
            if (file_exists($selfiePath) || file_exists(dirname(__DIR__) . '/flutter_api/foto_verifikasi/' . basename($selfiePath))) {
                $has_selfie = true;
                $foto_selfie_url = build_verification_image_url($user_data['id'], 'selfie');
            }
        }
    } else {
        $has_ktp    = false;
        $has_selfie = false;
        $ver_id     = null;
    }
}

// ── Response data ─────────────────────────────────────────────────────────────
$profile_data = [
    'id'                     => $user_data['id'],
    'no_hp'                  => $user_data['no_hp'],
    'nama_lengkap'           => $user_data['nama_lengkap'],
    'alamat_domisili'        => $user_data['alamat_domisili'],
    'tanggal_lahir'          => $user_data['tanggal_lahir'],
    'status_akun'            => $user_data['status_akun'],
    'created_at'             => ($created_at_wib !== null ? $created_at_wib : $user_data['created_at']),
    'saldo'                  => intval($saldo_calculated),
    'saldo_calculated'       => intval($saldo_calculated),
    'foto_profil'            => $foto_profil_url,
    'foto'                   => $foto_profil_url,
    'foto_profil_thumb'      => $foto_profil_thumb_url,
    'foto_profil_updated_at' => (isset($user_data['foto_profil_updated_at']) ? intval($user_data['foto_profil_updated_at']) : null),
    'foto_ktp'               => $foto_ktp_url,
    'foto_ktp_url'           => $foto_ktp_url,
    'foto_selfie'            => $foto_selfie_url,
    'foto_selfie_url'        => $foto_selfie_url,
    'verifikasi_id'          => $ver_id ?? null,
    'has_ktp'                => (isset($has_ktp) ? (bool)$has_ktp : false),
    'has_selfie'             => (isset($has_selfie) ? (bool)$has_selfie : false),
    'status_verifikasi'      => $user_data['status_verifikasi'] ?? null,
];

sendJsonResponse(true, 'Data profil berhasil diambil', array('data' => $profile_data));

} catch (Exception $e) {
    @file_put_contents(__DIR__ . '/api_debug.log', date('c') . " [get_profil] Exception: " . $e->getMessage() . "\n", FILE_APPEND);
    sendJsonResponse(false, $e->getMessage());
}