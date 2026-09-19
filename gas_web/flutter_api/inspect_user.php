<?php
require_once __DIR__ . '/auth_middleware.php';

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once __DIR__ . '/connection.php';
require_once __DIR__ . '/storage_config.php';

function build_profile_photo_url($userId, $filename) {
    $filename = trim((string)$filename);
    if ($filename === '') return null;

    $safeFilename = basename($filename);
    $exp = time() + 86400;
    $payload = (string)$userId . ':' . $safeFilename . ':' . $exp;
    $sig = hash_hmac('sha256', $payload, PROFILE_IMAGE_SECRET);

    return 'https://koperasi.coglinetech.com/gas_web/login/user/foto_profil_image.php?id='
        . urlencode((string)$userId)
        . '&exp=' . $exp
        . '&sig=' . $sig;
}

$raw = file_get_contents('php://input');
$body = json_decode($raw, true);

$q = '';
if (is_array($body) && !empty($body['phone'])) {
    $q = trim($body['phone']);
} elseif (!empty($_POST['phone'])) {
    $q = trim($_POST['phone']);
} elseif (!empty($_GET['phone'])) {
    $q = trim($_GET['phone']);
} elseif (!empty($_POST['query'])) {
    $q = trim($_POST['query']);
}

if ($q === '') {
    echo json_encode(['success' => false, 'message' => 'Query kosong']);
    exit();
}

// Normalize: strip non-digits
$clean = preg_replace('/[^0-9]/', '', $q);

// Build phone number variants
$variants = array_values(array_unique(array_filter([
    $q,
    $clean,
    (strlen($clean) > 1 && substr($clean, 0, 1) === '0') ? '62' . substr($clean, 1) : null,
    (strlen($clean) > 2 && substr($clean, 0, 2) === '62') ? '0' . substr($clean, 2) : null,
])));

$column_exists = function($col) use ($connect) {
    $r = $connect->query("SHOW COLUMNS FROM pengguna LIKE '" . $connect->real_escape_string($col) . "'");
    return ($r && $r->num_rows > 0);
};

// Pilih kolom nama yang tersedia
if ($column_exists('nama')) {
    $name_select = 'nama as nama';
} elseif ($column_exists('nama_lengkap')) {
    $name_select = 'nama_lengkap as nama';
} else {
    $name_select = "'' as nama";
}

// Pilih kolom status yang tersedia
if ($column_exists('status')) {
    $status_select = 'status as status_akun';
} elseif ($column_exists('status_akun')) {
    $status_select = 'status_akun as status_akun';
} else {
    $status_select = "'' as status_akun";
}

// Pilih kolom foto yang tersedia
if ($column_exists('foto_profil')) {
    $foto_select = 'foto_profil as foto';
} elseif ($column_exists('foto')) {
    $foto_select = 'foto as foto';
} else {
    $foto_select = "'' as foto";
}

// Build WHERE: semua variants dicek ke no_hp
$parts = [];
foreach ($variants as $v) {
    $esc = $connect->real_escape_string($v);
    $parts[] = "no_hp = '$esc'";
}

// Cek ID hanya kalau input murni angka dan pendek (bukan nomor HP)
if (ctype_digit($q) && strlen($q) <= 10) {
    $esc_id = $connect->real_escape_string($q);
    $parts[] = "id = '$esc_id'";
}

// Cek kolom nis kalau ada
$r = $connect->query("SHOW COLUMNS FROM pengguna LIKE 'nis'");
if ($r && $r->num_rows > 0) {
    $esc_nis = $connect->real_escape_string($clean);
    $parts[] = "nis = '$esc_nis'";
}

$where = '(' . implode(' OR ', $parts) . ')';

// Build status filter
$status_checks = [];
if ($column_exists('status')) $status_checks[] = "status = 'aktif'";
if ($column_exists('status_akun')) $status_checks[] = "LOWER(status_akun) IN ('approved', 'verified')";
$status_sql = count($status_checks) ? '(' . implode(' OR ', $status_checks) . ') AND ' : '';

$sql = "SELECT id, no_hp, {$name_select}, saldo, {$status_select}, {$foto_select} 
        FROM pengguna 
        WHERE {$status_sql} {$where} 
        LIMIT 1";

$res = $connect->query($sql);

if ($res === false) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $connect->error]);
    exit();
}

if ($res->num_rows > 0) {
    $row = $res->fetch_assoc();
    $foto = isset($row['foto']) ? trim((string)$row['foto']) : '';
    $fotoUrl = null;
    if ($foto !== '') {
        if (preg_match('/^https?:\/\//i', $foto)) {
            $fotoUrl = $foto;
        } else {
            $fotoUrl = build_profile_photo_url($row['id'] ?? '', $foto);
        }
    }

    echo json_encode(['success' => true, 'user' => [
        'id'         => $row['id'],
        'id_pengguna'=> $row['id'],
        'nis'        => $row['nis'] ?? '',
        'nama'       => $row['nama'],
        'no_hp'      => $row['no_hp'],
        'saldo'      => floatval($row['saldo'] ?? 0),
        'status_akun'=> $row['status_akun'] ?? '',
        'foto'       => $foto !== '' ? $foto : null,
        'foto_url'   => $fotoUrl,
    ]]);
} else {
    echo json_encode(['success' => false, 'message' => 'Pengguna tidak ditemukan']);
}

exit();