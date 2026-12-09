<?php
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Content-Type: application/json');

require_once __DIR__ . '/api_bootstrap.php';
require_once __DIR__ . '/../config/fonnte_constants.php';
require_once __DIR__ . '/../message_templates.php';
require_once __DIR__ . '/../otp_helper.php';

$logFile = __DIR__ . '/log_db.txt';

// ============================================================================
// FUNGSI: Kirim OTP ke WhatsApp via Fonnte API (terpusat + anti-spam pacing)
// ============================================================================
function sendOTPViaCURL($target, $otp, $type = 'password') {
    $message = "Koperasi GAS\n";
    if ($type === 'pin') {
        $message .= "Kode OTP untuk reset PIN Transaksi Anda adalah:\n";
    } else {
        $message .= "Kode OTP untuk reset password akun Anda adalah:\n";
    }
    $message .= "{$otp}\n\n";
    $message .= "Kode ini bersifat rahasia dan berlaku selama 3 menit.\n";
    $message .= "Jangan bagikan kode ini kepada siapa pun, termasuk pihak yang mengaku sebagai admin.";

    if (!defined('FONNTE_TOKEN') || empty(FONNTE_TOKEN)) {
        return array('success' => false, 'message' => 'Token pengiriman WhatsApp belum dikonfigurasi pada server', 'response' => null);
    }

    return sendOTPViaFonnte($target, $otp, FONNTE_TOKEN, $message);
}

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        safeJsonResponse(false, 'Method not allowed', array('status' => false));
    }

    $no_hp = getPostData('no_hp');

    if (empty($no_hp)) {
        safeJsonResponse(false, 'Nomor HP wajib diisi', array('status' => false));
    }

    $no_hp = trim($no_hp);

    // Normalize input: local 08 for DB lookup, international 62 for OTP
    $no_hp_local = sanitizePhone($no_hp);
    if (empty($no_hp_local)) {
        safeJsonResponse(false, 'Nomor HP tidak valid', array('status' => false));
    }
    $no_wa_normalized = phone_to_international62($no_hp);
    if ($no_wa_normalized === false) {
        safeJsonResponse(false, 'Nomor HP tidak valid', array('status' => false));
    }

    // Cek apakah nomor HP terdaftar (DB menyimpan 08...)
    $sql = 'SELECT id FROM pengguna WHERE no_hp = ? LIMIT 1';
    $stmt = $connect->prepare($sql);
    if (!$stmt) {
        throw new Exception('Prepare statement gagal: ' . $connect->error);
    }

    $stmt->bind_param('s', $no_hp_local);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 0) {
        $stmt->close();
        safeJsonResponse(false, 'Nomor HP tidak terdaftar', array('status' => false));
    }

    $stmt->close();

    // ========================================================================
    // RATE LIMITING: Cegah OTP request terlalu cepat & batasi per jam
    // ========================================================================
    $rate_check = checkWaOtpRateLimit($no_wa_normalized, 60, 5);
    if (!$rate_check['allowed']) {
        @file_put_contents($logFile, date('Y-m-d H:i:s') . ' - FORGOT_PASSWORD_RATE_LIMITED: ' . $rate_check['message'] . PHP_EOL, FILE_APPEND);
        http_response_code(429);
        safeJsonResponse(false, $rate_check['message'], array('status' => false, 'retry_after' => $rate_check['retry_after'] ?? 60));
    }

    // Generate OTP 6 digit (do not persist until send succeeds)
    $otp = sprintf('%06d', random_int(0, 999999));
    $expired_at = date('Y-m-d H:i:s', strtotime('+3 minutes'));

    // ========================================================================
    // OTP Reset Password - Kirim via Fontte dengan pesan template
    // ========================================================================
    // Gunakan template pesan profesional (tanpa nama user untuk kesederhanaan)
    // Pesan format: Kode OTP untuk reset password
    // Message akan ditangani oleh sendOTPViaCURL sebagai simple message
    
    // Deteksi tipe reset: 'pin' untuk reset PIN Transaksi, default 'password'
    $type = getPostData('type');
    if (empty($type)) $type = 'password';

    $sendRes = sendOTPViaCURL($no_wa_normalized, $otp, $type);
    if (empty($sendRes) || empty($sendRes['success'])) {
        @file_put_contents($logFile, date('Y-m-d H:i:s') . ' - FORGOT_PASSWORD_SEND_FAIL: ' . substr(json_encode($sendRes),0,1000) . PHP_EOL, FILE_APPEND);
        safeJsonResponse(false, 'Gagal mengirim OTP ke WhatsApp. Silakan coba lagi nanti atau hubungi admin.', array('status' => false));
    }

    // Insert OTP ke database (table: katasandi_reset_otps) AFTER successful send
    $sql_insert = 'INSERT INTO katasandi_reset_otps (no_hp, kode_otp, expired_at, status, created_at) VALUES (?, ?, ?, ?, NOW())';
    $stmt_insert = $connect->prepare($sql_insert);
    if (!$stmt_insert) {
        throw new Exception('Prepare insert gagal: ' . $connect->error);
    }

    $status_belum = 'belum';
    $stmt_insert->bind_param('ssss', $no_wa_normalized, $otp, $expired_at, $status_belum);

    if (!$stmt_insert->execute()) {
        @file_put_contents($logFile, date('Y-m-d H:i:s') . ' - FORGOT_PASSWORD_INSERT_ERROR: ' . $stmt_insert->error . PHP_EOL, FILE_APPEND);
        $stmt_insert->close();
        safeJsonResponse(false, 'Gagal menyimpan kode OTP. Silakan coba lagi nanti.', array('status' => false));
    }

    $stmt_insert->close();

    @file_put_contents($logFile, date('Y-m-d H:i:s') . ' - FORGOT_PASSWORD_OTP_SENT: no_hp=' . $no_wa_normalized . ' otp=' . $otp . PHP_EOL, FILE_APPEND);

    safeJsonResponse(true, 'Kode OTP telah dikirim ke WhatsApp Anda', array('status' => true));

} catch (Exception $e) {
    @file_put_contents($logFile, date('Y-m-d H:i:s') . ' - FORGOT_PASSWORD_ERROR: ' . $e->getMessage() . PHP_EOL, FILE_APPEND);
    safeJsonResponse(false, 'Gagal mengirim OTP: ' . $e->getMessage(), array('status' => false));
}
