<?php
session_start();
header('Content-Type: application/json; charset=UTF-8');

function resetPasswordResponse($success, $message, $statusCode = 200)
{
    http_response_code($statusCode);
    echo json_encode([
        'success' => $success,
        'message' => $message
    ], JSON_UNESCAPED_UNICODE);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    resetPasswordResponse(false, 'Metode request tidak diizinkan.', 405);
}

require_once __DIR__ . '/../../middleware/Auth.php';
if (!isset($_SESSION['id_user'], $_SESSION['akses']) || !Auth::isAdmin()) {
    resetPasswordResponse(false, 'Akses ditolak. Admin harus login.', 403);
}

require_once __DIR__ . '/../../koneksi/config.php';
require_once __DIR__ . '/../../../otp_helper.php';
require_once __DIR__ . '/../../../config/fonnte_constants.php';

$userId = filter_input(INPUT_POST, 'user_id', FILTER_VALIDATE_INT);
if ($userId === false || $userId === null || $userId <= 0) {
    resetPasswordResponse(false, 'user_id tidak valid.', 400);
}

if (!isset($con) || !($con instanceof mysqli) || $con->connect_errno) {
    resetPasswordResponse(false, 'Koneksi database gagal.', 500);
}

try {
    $columnCheck = $con->query("SHOW COLUMNS FROM `pengguna` LIKE 'force_password_change'");
    if (!$columnCheck || $columnCheck->num_rows === 0) {
        resetPasswordResponse(false, 'Kolom force_password_change belum tersedia. Jalankan query ALTER TABLE yang disediakan.', 500);
    }
    $columnCheck->free();

    $select = $con->prepare('SELECT no_hp, nama_lengkap FROM pengguna WHERE id = ? LIMIT 1');
    if (!$select) {
        resetPasswordResponse(false, 'Gagal menyiapkan query pengguna.', 500);
    }
    $select->bind_param('i', $userId);
    if (!$select->execute()) {
        $select->close();
        resetPasswordResponse(false, 'Gagal mengambil data pengguna.', 500);
    }
    $result = $select->get_result();
    $user = $result ? $result->fetch_assoc() : null;
    $select->close();

    if (!$user) {
        resetPasswordResponse(false, 'Pengguna tidak ditemukan.', 404);
    }

    $uppercase = 'ABCDEFGHJKLMNPQRSTUVWXYZ';
    $lowercase = 'abcdefghijkmnopqrstuvwxyz';
    $digits = '23456789';
    $allCharacters = $uppercase . $lowercase . $digits;
    $newPassword = $uppercase[random_int(0, strlen($uppercase) - 1)]
        . $lowercase[random_int(0, strlen($lowercase) - 1)]
        . $digits[random_int(0, strlen($digits) - 1)];
    for ($index = 3; $index < 8; $index++) {
        $newPassword .= $allCharacters[random_int(0, strlen($allCharacters) - 1)];
    }
    $passwordCharacters = str_split($newPassword);
    for ($index = count($passwordCharacters) - 1; $index > 0; $index--) {
        $swapIndex = random_int(0, $index);
        [$passwordCharacters[$index], $passwordCharacters[$swapIndex]] = [$passwordCharacters[$swapIndex], $passwordCharacters[$index]];
    }
    $newPassword = implode('', $passwordCharacters);
    $passwordHash = password_hash($newPassword, PASSWORD_DEFAULT);
    if ($passwordHash === false) {
        resetPasswordResponse(false, 'Gagal membuat password baru.', 500);
    }

    if (!$con->begin_transaction()) {
        resetPasswordResponse(false, 'Gagal memulai transaksi database.', 500);
    }

    $update = $con->prepare('UPDATE pengguna SET kata_sandi = ?, force_password_change = 1 WHERE id = ?');
    if (!$update) {
        $con->rollback();
        resetPasswordResponse(false, 'Gagal menyiapkan update password.', 500);
    }
    $update->bind_param('si', $passwordHash, $userId);
    if (!$update->execute()) {
        $update->close();
        $con->rollback();
        resetPasswordResponse(false, 'Gagal menyimpan password baru.', 500);
    }
    $update->close();
    $con->commit();

    $name = trim((string)($user['nama_lengkap'] ?? ''));
    $message = "Halo {$name}, password akun GAS Anda telah direset oleh admin.\n"
        . "Password sementara Anda: {$newPassword}\n"
        . "Silakan login dan segera ganti password Anda demi keamanan akun.";
    $whatsappResult = sendWhatsAppMessage($user['no_hp'] ?? '', $message, FONNTE_TOKEN);

    if (empty($whatsappResult['success'])) {
        resetPasswordResponse(true, 'Password berhasil direset, tetapi WhatsApp gagal terkirim.');
    }

    resetPasswordResponse(true, 'Password berhasil direset dan dikirim melalui WhatsApp.');
} catch (Throwable $exception) {
    if (isset($con) && $con instanceof mysqli && $con->errno) {
        @$con->rollback();
    }
    error_log('reset_password.php: ' . $exception->getMessage());
    resetPasswordResponse(false, 'Terjadi kesalahan server.', 500);
}
