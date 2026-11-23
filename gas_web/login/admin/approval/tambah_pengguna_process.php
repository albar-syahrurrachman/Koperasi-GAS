<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
// Process manual admin creation of a pengguna + KYC uploads.
// Uses the same KYC storage helpers as flutter_api/register_tahap2.php.

// Load config safely using the same path resolution as approval_users.php
$configCandidates = [
    realpath(__DIR__ . '/../koneksi/config.php'),
    realpath(__DIR__ . '/../../koneksi/config.php'),
    realpath(dirname(__DIR__,2) . '/koneksi/config.php')
];
$cfgOk = false;
foreach ($configCandidates as $c) {
    if ($c && file_exists($c)) {
        require_once $c;
        $cfgOk = true;
        break;
    }
}
if (!$cfgOk) {
    http_response_code(500);
    echo 'Server config not found. Checked: ' . json_encode($configCandidates);
    exit();
}

include __DIR__ . '/../../../flutter_api/helpers.php';
require_once __DIR__ . '/../../../flutter_api/storage_config.php';

function redirectToForm($message) {
    if (isset($_POST['is_ajax']) && $_POST['is_ajax'] === '1') {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['status' => false, 'message' => $message]);
        exit();
    }
    header('Location: tambah_pengguna.php?error=' . urlencode($message));
    exit();
}

function redirectToUsers($message, array $extraData = []) {
    if (isset($_POST['is_ajax']) && $_POST['is_ajax'] === '1') {
        header('Content-Type: application/json; charset=utf-8');
        $resp = array_merge(['status' => true, 'message' => $message], $extraData);
        echo json_encode($resp);
        exit();
    }
    header('Location: approval_users.php?success=' . urlencode($message));
    exit();
}

function pengguna_column_exists(mysqli $con, string $column): bool {
    $safe = $con->real_escape_string($column);
    $res = $con->query("SHOW COLUMNS FROM pengguna LIKE '{$safe}'");
    return $res && $res->num_rows > 0;
}

function parseDateInput(string $value): string {
    $value = trim($value);
    if ($value === '') return '';
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
        return $value;
    }
    if (preg_match('/^\d{2}\/\d{2}\/\d{4}$/', $value)) {
        [$day, $month, $year] = explode('/', $value);
        return sprintf('%04d-%02d-%02d', intval($year), intval($month), intval($day));
    }
    $timestamp = strtotime(str_replace('/', '-', $value));
    if ($timestamp === false) {
        return '';
    }
    return date('Y-m-d', $timestamp);
}

function cleanupUserAndFiles(mysqli $con, int $id, array $paths = []) {
    if ($id > 0) {
        $safeId = intval($id);
        $con->query("DELETE FROM pengguna WHERE id = {$safeId} LIMIT 1");
    }
    foreach ($paths as $path) {
        if (!empty($path) && is_file($path)) {
            @unlink($path);
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirectToForm('Metode tidak valid. Harap gunakan form tambah pengguna.');
}

$nama_lengkap = trim($_POST['nama_lengkap'] ?? '');
$no_hp = trim($_POST['no_hp'] ?? '');
$kata_sandi = $_POST['kata_sandi'] ?? '';
$alamat_domisili = trim($_POST['alamat_domisili'] ?? '');
$tanggal_lahir_raw = trim($_POST['tanggal_lahir'] ?? '');

if ($nama_lengkap === '' || $no_hp === '' || $kata_sandi === '' || $alamat_domisili === '' || $tanggal_lahir_raw === '') {
    redirectToForm('Semua field wajib diisi.');
}

$no_hp_normalized = sanitizePhone($no_hp);
if ($no_hp_normalized === '') {
    redirectToForm('Format nomor HP tidak valid. Gunakan format 08... atau 62...');
}

$tanggal_lahir = parseDateInput($tanggal_lahir_raw);
if ($tanggal_lahir === '') {
    redirectToForm('Format tanggal lahir tidak valid. Gunakan YYYY-MM-DD atau DD/MM/YYYY.');
}

if (!isset($_FILES['foto_ktp']) || !isset($_FILES['foto_selfie'])) {
    redirectToForm('Foto KTP dan foto selfie wajib diunggah.');
}

if ($_FILES['foto_ktp']['error'] !== UPLOAD_ERR_OK) {
    redirectToForm('Upload foto KTP gagal (kode: ' . intval($_FILES['foto_ktp']['error']) . ').');
}
if ($_FILES['foto_selfie']['error'] !== UPLOAD_ERR_OK) {
    redirectToForm('Upload foto selfie gagal (kode: ' . intval($_FILES['foto_selfie']['error']) . ').');
}

$allowedMimes = ['image/jpeg', 'image/png', 'image/heic'];
$ktpMime = @mime_content_type($_FILES['foto_ktp']['tmp_name']) ?: '';
$selfieMime = @mime_content_type($_FILES['foto_selfie']['tmp_name']) ?: '';
if (!in_array($ktpMime, $allowedMimes, true)) {
    redirectToForm('Foto KTP harus berformat JPG/PNG/HEIC.');
}
if (!in_array($selfieMime, $allowedMimes, true)) {
    redirectToForm('Foto selfie harus berformat JPG/PNG/HEIC.');
}

if ($_FILES['foto_ktp']['size'] > KYC_MAX_FILE_SIZE) {
    redirectToForm('Ukuran foto KTP terlalu besar. Maksimum ' . intval(KYC_MAX_FILE_SIZE / (1024 * 1024)) . 'MB.');
}
if ($_FILES['foto_selfie']['size'] > KYC_MAX_FILE_SIZE) {
    redirectToForm('Ukuran foto selfie terlalu besar. Maksimum ' . intval(KYC_MAX_FILE_SIZE / (1024 * 1024)) . 'MB.');
}

$checkPhoneStmt = $con->prepare('SELECT id FROM pengguna WHERE no_hp = ? LIMIT 1');
if (!$checkPhoneStmt) {
    redirectToForm('Gagal memeriksa nomor HP: ' . $con->error);
}
$checkPhoneStmt->bind_param('s', $no_hp_normalized);
$checkPhoneStmt->execute();
$checkPhoneStmt->store_result();
if ($checkPhoneStmt->num_rows > 0) {
    $checkPhoneStmt->close();
    redirectToForm('Nomor HP sudah terdaftar.');
}
$checkPhoneStmt->close();

$passwordHash = password_hash($kata_sandi, PASSWORD_DEFAULT);
if ($passwordHash === false) {
    redirectToForm('Gagal memproses kata sandi.');
}

$hasStatusAkun = pengguna_column_exists($con, 'status_akun');
$hasStatus = pengguna_column_exists($con, 'status');
$hasStatusVerifikasi = pengguna_column_exists($con, 'status_verifikasi');
$hasSetuju = pengguna_column_exists($con, 'setuju_syarat');
$hasCreatedAt = pengguna_column_exists($con, 'created_at');
$hasUpdatedAt = pengguna_column_exists($con, 'updated_at');

$columns = ['no_hp', 'kata_sandi', 'nama_lengkap', 'alamat_domisili', 'tanggal_lahir'];
$placeholders = ['?', '?', '?', '?', '?'];
$types = 'sssss';
$params = [$no_hp_normalized, $passwordHash, $nama_lengkap, $alamat_domisili, $tanggal_lahir];

if ($hasSetuju) {
    $columns[] = 'setuju_syarat';
    $placeholders[] = '1';
}

// Status akun: otomatis verified jika disetujui, atau pending jika switch dimatikan
$statusTarget = (isset($_POST['status_akun']) && strtolower(trim($_POST['status_akun'])) === 'pending') ? 'pending' : 'verified';
if ($hasStatusAkun) {
    $columns[] = 'status_akun';
    $placeholders[] = '?';
    $types .= 's';
    $params[] = $statusTarget;
} elseif ($hasStatus) {
    $columns[] = 'status';
    $placeholders[] = '?';
    $types .= 's';
    $params[] = $statusTarget;
}

if ($hasStatusVerifikasi) {
    $columns[] = 'status_verifikasi';
    $placeholders[] = '?';
    $types .= 's';
    $params[] = $statusTarget;
}

if ($hasCreatedAt) {
    $columns[] = 'created_at';
    $placeholders[] = 'NOW()';
}
if ($hasUpdatedAt) {
    $columns[] = 'updated_at';
    $placeholders[] = 'NOW()';
}

$insertSql = 'INSERT INTO pengguna (' . implode(', ', $columns) . ') VALUES (' . implode(', ', $placeholders) . ')';
$stmt = $con->prepare($insertSql);
if (!$stmt) {
    redirectToForm('Gagal menyiapkan query pengguna: ' . $con->error);
}

if (!$stmt->bind_param($types, ...$params)) {
    $stmt->close();
    redirectToForm('Gagal menyiapkan parameter pengguna.');
}

if (method_exists($con, 'begin_transaction')) {
    $con->begin_transaction();
}

if (!$stmt->execute()) {
    $stmt->close();
    if (method_exists($con, 'rollback')) {
        $con->rollback();
    }
    redirectToForm('Gagal menyimpan pengguna: ' . $stmt->error);
}
$stmt->close();

$newUserId = intval($con->insert_id);
if ($newUserId <= 0) {
    $findIdStmt = $con->prepare('SELECT id FROM pengguna WHERE no_hp = ? ORDER BY created_at DESC LIMIT 1');
    if ($findIdStmt) {
        $findIdStmt->bind_param('s', $no_hp_normalized);
        $findIdStmt->execute();
        $findIdStmt->bind_result($foundId);
        if ($findIdStmt->fetch()) {
            $newUserId = intval($foundId);
        }
        $findIdStmt->close();
    }
}
if ($newUserId <= 0) {
    if (method_exists($con, 'rollback')) {
        $con->rollback();
    }
    redirectToForm('Gagal mendapatkan ID pengguna yang baru dibuat.');
}

$userKtpDir = kyc_user_dir($newUserId, 'ktp');
$userSelfieDir = kyc_user_dir($newUserId, 'selfie');

if (!kyc_ensure_user_dir($newUserId, 'ktp') || !kyc_ensure_user_dir($newUserId, 'selfie')) {
    cleanupUserAndFiles($con, $newUserId);
    if (method_exists($con, 'rollback')) {
        $con->rollback();
    }
    redirectToForm('Gagal membuat folder penyimpanan untuk foto verifikasi.');
}

$ktpExt = kyc_mime_to_ext($ktpMime);
$selfieExt = kyc_mime_to_ext($selfieMime);
$ktpPath = rtrim($userKtpDir, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'ktp.' . $ktpExt;
$selfiePath = rtrim($userSelfieDir, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'selfie.' . $selfieExt;

if (!move_uploaded_file($_FILES['foto_ktp']['tmp_name'], $ktpPath)) {
    cleanupUserAndFiles($con, $newUserId, [$ktpPath]);
    if (method_exists($con, 'rollback')) {
        $con->rollback();
    }
    redirectToForm('Gagal menyimpan foto KTP.');
}

if (!move_uploaded_file($_FILES['foto_selfie']['tmp_name'], $selfiePath)) {
    cleanupUserAndFiles($con, $newUserId, [$ktpPath, $selfiePath]);
    if (method_exists($con, 'rollback')) {
        $con->rollback();
    }
    redirectToForm('Gagal menyimpan foto selfie.');
}

$verifHasCreatedAt = false;
$verifHasUpdatedAt = false;
$verifCreated = $con->query("SHOW COLUMNS FROM verifikasi_pengguna LIKE 'created_at'");
if ($verifCreated && $verifCreated->num_rows > 0) {
    $verifHasCreatedAt = true;
}
$verifUpdated = $con->query("SHOW COLUMNS FROM verifikasi_pengguna LIKE 'updated_at'");
if ($verifUpdated && $verifUpdated->num_rows > 0) {
    $verifHasUpdatedAt = true;
}

$verifColumns = ['id_pengguna', 'foto_ktp', 'foto_selfie'];
$verifPlaceholders = ['?', '?', '?'];
$verifTypes = 'iss';
$verifParams = [$newUserId, $ktpPath, $selfiePath];
if ($verifHasCreatedAt) {
    $verifColumns[] = 'created_at';
    $verifPlaceholders[] = 'NOW()';
}
if ($verifHasUpdatedAt) {
    $verifColumns[] = 'updated_at';
    $verifPlaceholders[] = 'NOW()';
}

$verifSql = 'INSERT INTO verifikasi_pengguna (' . implode(', ', $verifColumns) . ') VALUES (' . implode(', ', $verifPlaceholders) . ')';
$verifStmt = $con->prepare($verifSql);
if (!$verifStmt) {
    cleanupUserAndFiles($con, $newUserId, [$ktpPath, $selfiePath]);
    if (method_exists($con, 'rollback')) {
        $con->rollback();
    }
    redirectToForm('Gagal menyiapkan insert verifikasi: ' . $con->error);
}

if (!$verifStmt->bind_param($verifTypes, ...$verifParams)) {
    $verifStmt->close();
    cleanupUserAndFiles($con, $newUserId, [$ktpPath, $selfiePath]);
    if (method_exists($con, 'rollback')) {
        $con->rollback();
    }
    redirectToForm('Gagal menyiapkan parameter verifikasi.');
}

if (!$verifStmt->execute()) {
    $error = $verifStmt->error;
    $verifStmt->close();
    cleanupUserAndFiles($con, $newUserId, [$ktpPath, $selfiePath]);
    if (method_exists($con, 'rollback')) {
        $con->rollback();
    }
    redirectToForm('Gagal menyimpan data verifikasi: ' . $error);
}
$verifStmt->close();

if (method_exists($con, 'commit')) {
    $con->commit();
}

redirectToUsers('Pengguna berhasil ditambahkan', [
    'user' => [
        'id' => $newUserId,
        'nama_lengkap' => $nama_lengkap,
        'no_hp' => $no_hp_normalized,
        'kata_sandi' => $kata_sandi
    ]
]);