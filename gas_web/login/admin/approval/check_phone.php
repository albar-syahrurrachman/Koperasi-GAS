<?php
// Endpoint for real-time duplicate phone validation
header('Content-Type: application/json; charset=utf-8');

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
if (!$cfgOk || !isset($con)) {
    echo json_encode(['status' => false, 'message' => 'Database connection error']);
    exit;
}

include_once __DIR__ . '/../../../flutter_api/helpers.php';

$no_hp = trim($_GET['no_hp'] ?? ($_POST['no_hp'] ?? ''));
if ($no_hp === '') {
    echo json_encode(['status' => false, 'message' => 'Nomor HP kosong']);
    exit;
}

$sanitized = function_exists('sanitizePhone') ? sanitizePhone($no_hp) : preg_replace('/[^0-9]/', '', $no_hp);
if (strlen($sanitized) < 10) {
    echo json_encode(['status' => false, 'message' => 'Nomor HP minimal 10 digit']);
    exit;
}

$stmt = $con->prepare("SELECT id, nama_lengkap FROM pengguna WHERE no_hp = ? LIMIT 1");
if (!$stmt) {
    echo json_encode(['status' => false, 'message' => 'Query error: ' . $con->error]);
    exit;
}
$stmt->bind_param('s', $sanitized);
$stmt->execute();
$stmt->store_result();
if ($stmt->num_rows > 0) {
    $stmt->bind_result($foundId, $foundName);
    $stmt->fetch();
    $stmt->close();
    echo json_encode([
        'status' => true,
        'available' => false,
        'message' => 'Nomor HP ini sudah terdaftar atas nama: ' . $foundName,
        'existing_name' => $foundName
    ]);
    exit;
}
$stmt->close();

echo json_encode([
    'status' => true,
    'available' => true,
    'message' => 'Nomor HP tersedia untuk didaftarkan'
]);
exit;
