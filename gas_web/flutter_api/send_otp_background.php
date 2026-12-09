<?php
/**
 * FILE: send_otp_background.php
 * TUJUAN: Background script untuk mengirim OTP via Fonnte API
 * 
 * Dipanggil dari aktivasi_akun.php sebagai background process (non-blocking)
 * Script ini berjalan terpisah dari HTTP request, sehingga timeout Fonnte
 * tidak akan mempengaruhi respons ke Flutter app
 * 
 * Panggilan dari parent:
 * shell_exec("nohup php send_otp_background.php '$json_data' > /dev/null 2>&1 &");
 * 
 * $json_data format:
 * {
 *   "target": "62812345678",
 *   "otp": "123456",
 *   "no_hp": "62812345678"
 * }
 */

error_reporting(E_ALL);
ini_set('display_errors', '0');  // Jangan tampilkan error ke stdout

// Ambil data dari argument CLI
$data_json = $argv[1] ?? null;
if (!$data_json) {
    file_put_contents(__DIR__ . '/log_otp_background.txt', date('Y-m-d H:i:s') . " - ERROR: No data passed\n", FILE_APPEND);
    exit(1);
}

$data = json_decode($data_json, true);
if (!$data) {
    file_put_contents(__DIR__ . '/log_otp_background.txt', date('Y-m-d H:i:s') . " - ERROR: Invalid JSON data\n", FILE_APPEND);
    exit(1);
}

$target = $data['target'] ?? null;
$otp = $data['otp'] ?? null;
$no_hp = $data['no_hp'] ?? null;

if (!$target || !$otp || !$no_hp) {
    file_put_contents(__DIR__ . '/log_otp_background.txt', date('Y-m-d H:i:s') . " - ERROR: Missing required data\n", FILE_APPEND);
    exit(1);
}

// Load config & centralized anti-spam OTP helper
require_once __DIR__ . '/../config/fonnte_constants.php';
require_once __DIR__ . '/../otp_helper.php';

$fonnte_token = defined('FONNTE_TOKEN') ? FONNTE_TOKEN : null;
if (!$fonnte_token) {
    file_put_contents(__DIR__ . '/log_otp_background.txt', date('Y-m-d H:i:s') . " - ERROR: Fonnte token not configured\n", FILE_APPEND);
    exit(1);
}

$logFile = __DIR__ . '/log_otp_background.txt';

file_put_contents($logFile, date('Y-m-d H:i:s') . " - STARTING background OTP send target=$target otp=$otp\n", FILE_APPEND);

// ==========================================
// Kirim OTP via Fonnte API (terpusat + anti-spam global pacing)
// ==========================================
$message = "Kode OTP Koperasi GAS Anda adalah: $otp (berlaku 3 menit). Jangan berikan kode ini kepada siapapun.";
$res = sendOTPViaFonnte($target, $otp, $fonnte_token, $message);

if (!empty($res['success'])) {
    file_put_contents($logFile, date('Y-m-d H:i:s') . " - SUCCESS target=$target\n", FILE_APPEND);
    exit(0);
} else {
    file_put_contents($logFile, date('Y-m-d H:i:s') . " - FAILED target=$target msg=" . ($res['message'] ?? 'unknown') . "\n", FILE_APPEND);
    exit(1);
}

