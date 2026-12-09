<?php
/**
 * FILE: otp_helper.php
 * TUJUAN: Fungsi-fungsi helper untuk sistem OTP
 * 
 * Fungsi-fungsi di file ini:
 * 1. normalizePhoneNumber() - Konversi nomor HP ke format internasional (62xx)
 * 2. generateOTP() - Generate kode OTP 6 digit random
 * 3. isOTPExpired() - Cek apakah OTP sudah expired
 * 4. sendOTPViaFonnte() - Kirim OTP ke WhatsApp via Fonnte API
 */

// Note: Use centralized helpers for phone normalization (normalizePhoneNumber / phone_to_international62)
// The helper functions live in flutter_api/helpers.php and are loaded where needed.
// Ensure helpers are available in this runtime (some entrypoints may not include them).
$helpers_file = __DIR__ . '/flutter_api/helpers.php';
if (!function_exists('normalizePhoneNumber') || !function_exists('phone_to_international62')) {
    if (file_exists($helpers_file)) {
        require_once $helpers_file;
    } else {
        // Record for debugging without breaking functionality elsewhere
        @file_put_contents(__DIR__ . '/otp_helper_debug.log', date('c') . " helpers.php not found at {$helpers_file}\n", FILE_APPEND);
    }
}

// ============================================================================
// FUNGSI 2: Generate OTP 6 digit random
// ============================================================================
/**
 * Generate kode OTP 6 digit random
 * 
 * Format: 000000 - 999999
 * Contoh: 524891, 100234, 987654
 * 
 * @return string Kode OTP 6 digit
 */
function generateOTP() {
    // Menggunakan sprintf untuk memastikan always 6 digit (dengan leading zero jika perlu)
    return sprintf('%06d', random_int(0, 999999));
}

// ============================================================================
// FUNGSI 3: Cek apakah OTP sudah expired
// ============================================================================
/**
 * Cek apakah waktu kadaluarsa sudah lewat
 * 
 * @param string $waktu_kadaluarsa Waktu kadaluarsa (format: Y-m-d H:i:s)
 * @return bool true jika sudah expired, false jika masih valid
 */
function isOTPExpired($waktu_kadaluarsa) {
    if (empty($waktu_kadaluarsa)) {
        return true; // Dianggap expired jika waktu tidak ada
    }

    $expired_time = strtotime($waktu_kadaluarsa);
    $current_time = time();

    return $current_time > $expired_time;
}

// ============================================================================
// ANTI-SPAM PACING & RATE LIMITING HELPERS (FONNTE / WHATSAPP)
// ============================================================================
/**
 * Global pacing lock to ensure all outgoing WhatsApp messages have a natural
 * 4-7 second gap (+ jitter) even under concurrent requests, preventing Meta
 * spam detection and frequent WhatsApp Web disconnects.
 *
 * @param int $min_gap_min Minimum gap in seconds (lower bound)
 * @param int $min_gap_max Minimum gap in seconds (upper bound)
 * @return float Actual seconds waited
 */
function waitForFonnteAntiSpamSlot($min_gap_min = 4, $min_gap_max = 7) {
    $lockPath = rtrim(sys_get_temp_dir(), '/\\') . DIRECTORY_SEPARATOR . 'gas_fonnte_global_pacing.lock';
    $fp = @fopen($lockPath, 'c+');
    if (!$fp) {
        // Fallback lightweight jitter if temp dir is not writable
        $fallbackUs = random_int(1500000, 3000000);
        usleep($fallbackUs);
        return $fallbackUs / 1000000;
    }

    $waited = 0.0;
    if (@flock($fp, LOCK_EX)) {
        rewind($fp);
        $raw = trim((string) stream_get_contents($fp));
        $lastSent = is_numeric($raw) ? (float) $raw : 0.0;
        $now = microtime(true);

        $targetGap = random_int($min_gap_min, $min_gap_max) + (random_int(150, 750) / 1000);
        $elapsed = $now - $lastSent;

        if ($lastSent > 0 && $elapsed >= 0 && $elapsed < $targetGap) {
            $remaining = min(8.0, $targetGap - $elapsed);
            if ($remaining > 0.05) {
                usleep((int) round($remaining * 1000000));
                $waited = $remaining;
            }
        }

        ftruncate($fp, 0);
        rewind($fp);
        fwrite($fp, sprintf('%.4f', microtime(true)));
        fflush($fp);
        @flock($fp, LOCK_UN);
    }
    @fclose($fp);
    return $waited;
}

/**
 * Per-number OTP cooldown and hourly cap to prevent spam bursts from repeated clicks.
 *
 * @param string $no_hp Normalized phone number (62...)
 * @param int $cooldown_seconds Minimum seconds between requests per number
 * @param int $hourly_limit Maximum requests per hour per number
 * @return array ['allowed' => bool, 'retry_after' => int, 'message' => string]
 */
function checkWaOtpRateLimit($no_hp, $cooldown_seconds = 60, $hourly_limit = 5) {
    $clean = preg_replace('/[^0-9]/', '', (string) $no_hp);
    $rlFile = rtrim(sys_get_temp_dir(), '/\\') . DIRECTORY_SEPARATOR . 'gas_wa_otp_rl_' . md5($clean) . '.json';
    $now = time();

    $fp = @fopen($rlFile, 'c+');
    if (!$fp) {
        return ['allowed' => true, 'retry_after' => 0, 'message' => 'OK'];
    }

    $result = ['allowed' => true, 'retry_after' => 0, 'message' => 'OK'];
    if (@flock($fp, LOCK_EX)) {
        rewind($fp);
        $raw = trim((string) stream_get_contents($fp));
        $data = $raw !== '' ? json_decode($raw, true) : null;
        if (!is_array($data)) {
            $data = ['timestamps' => []];
        }

        // Keep only timestamps within the last 1 hour
        $timestamps = array_values(array_filter(
            $data['timestamps'] ?? [],
            static function ($ts) use ($now) {
                return is_int($ts) && ($now - $ts) < 3600;
            }
        ));

        if (!empty($timestamps)) {
            $lastTs = max($timestamps);
            $sinceLast = $now - $lastTs;
            if ($sinceLast < $cooldown_seconds) {
                $retry = $cooldown_seconds - $sinceLast;
                $result = [
                    'allowed' => false,
                    'retry_after' => $retry,
                    'message' => "Mohon tunggu {$retry} detik sebelum meminta kode OTP kembali."
                ];
            } elseif (count($timestamps) >= $hourly_limit) {
                $oldest = min($timestamps);
                $retry = max(60, 3600 - ($now - $oldest));
                $minutes = (int) ceil($retry / 60);
                $result = [
                    'allowed' => false,
                    'retry_after' => $retry,
                    'message' => "Batas permintaan OTP tercapai. Silakan coba lagi dalam {$minutes} menit."
                ];
            }
        }

        if ($result['allowed']) {
            $timestamps[] = $now;
            ftruncate($fp, 0);
            rewind($fp);
            fwrite($fp, json_encode(['timestamps' => $timestamps]));
            fflush($fp);
        }

        @flock($fp, LOCK_UN);
    }
    @fclose($fp);
    return $result;
}

/**
 * Build Fonnte payload with anti-spam human-like delay and typing indicator.
 *
 * @param string $no_hp Normalized target (62...)
 * @param string $message Message body
 * @return string URL-encoded POST body
 */
function buildFonnteAntiSpamPayload($no_hp, $message) {
    return http_build_query(array(
        'target' => $no_hp,
        'message' => $message,
        'countryCode' => '62',
        'delay' => (string) random_int(2, 5),
        'typing' => 'true',
        'connectOnly' => 'true',
        'preview' => 'false'
    ));
}

// ============================================================================
// FUNGSI 4: Kirim OTP via Fonnte API
// ============================================================================
/**
 * Kirim OTP ke nomor HP melalui Fonnte API (WhatsApp)
 * 
 * Parameter Fonnte API:
 * - target: Nomor HP tujuan (format internasional: 62xx)
 * - message: Pesan OTP yang akan dikirim
 * - Authorization: Token Fonnte API
 * 
 * Response Fonnte:
 * {
 *   "status": "success" atau "failed",
 *   "data": { ... },
 *   "reason": "Alasan error (jika failed)" 
 * }
 * 
 * @param string $no_hp Nomor HP tujuan (format: 62xx)
 * @param string $kode_otp Kode OTP 6 digit
 * @param string $token Token Fonnte API
 * @param string|null $custom_message Opsional pesan kustom (jika null pakai template default 3 menit)
 * @return array Array dengan key: 'success' (bool), 'message' (string), 'response' (raw response)
 */
function sendOTPViaFonnte($no_hp, $kode_otp, $token, $custom_message = null) {
    // Validasi input dasar
    if (empty($no_hp) || empty($kode_otp) || empty($token)) {
        return array(
            'success' => false,
            'message' => 'Parameter tidak lengkap (no_hp, kode_otp, atau token kosong)',
            'response' => null
        );
    }

    // Normalize into international format using centralized helper
    $no_hp_int = phone_to_international62($no_hp);
    if ($no_hp_int === false) {
        return array(
            'success' => false,
            'message' => 'Format nomor HP tidak valid. Harus format 08xxx atau 62xxx',
            'response' => null
        );
    }
    $no_hp = $no_hp_int;

    // Validasi pola final (62...) untuk mencegah pengiriman ke format lain
    if (!preg_match('/^62\d{8,13}$/', $no_hp)) {
        return array(
            'success' => false,
            'message' => 'Nomor setelah normalisasi tidak memenuhi format 62...',
            'response' => null
        );
    }

    // Validasi OTP numeric
    if (!ctype_digit((string)$kode_otp)) {
        return array(
            'success' => false,
            'message' => 'OTP harus berupa angka',
            'response' => null
        );
    }

    // Persiapan pesan OTP (berlaku 3 menit agar nyaman saat ada jeda anti-spam)
    $message = $custom_message !== null && trim((string)$custom_message) !== ''
        ? (string) $custom_message
        : "Kode OTP Koperasi GAS Anda adalah: $kode_otp (berlaku 3 menit). Jangan berikan kode ini ke siapapun.";

    if (defined('COGLINE_WA_GATEWAY_URL') && trim((string)COGLINE_WA_GATEWAY_URL) !== '') {
        return sendViaCoglineWaGateway($no_hp, $message);
    }

    // Terapkan jeda anti-spam global antar-pengiriman sebelum memanggil Fonnte
    waitForFonnteAntiSpamSlot(4, 7);

    // Payload form-data dengan anti-spam delay & simulasi mengetik (typing)
    $postFields = buildFonnteAntiSpamPayload($no_hp, $message);

    $curl = curl_init();
    curl_setopt_array($curl, array(
        CURLOPT_URL => 'https://api.fonnte.com/send',
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $postFields,
        CURLOPT_HTTPHEADER => array(
            'Authorization: ' . $token
        ),
        CURLOPT_TIMEOUT => 30,
        CURLOPT_CONNECTTIMEOUT => 10,
    ));

    // Eksekusi cURL
    $response = curl_exec($curl);
    $curl_error = curl_error($curl);
    $curl_info = curl_getinfo($curl);
    curl_close($curl);

    // Logging minimal (jangan tulis token mentah ke log)
    $log_short = date('c') . " | sendOTPViaFonnte target={$no_hp} http_code=" . ($curl_info['http_code'] ?? 'NULL') . "\n";
    @file_put_contents(__DIR__ . '/log_otp_fonte.txt', $log_short, FILE_APPEND);

    // Tangani error cURL
    if ($curl_error) {
        @file_put_contents(__DIR__ . '/api_debug.log', date('c') . " cURL error sending OTP to {$no_hp}: {$curl_error}\n", FILE_APPEND);
        return array(
            'success' => false,
            'message' => 'cURL Error: ' . $curl_error,
            'response' => $response,
            'http_code' => $curl_info['http_code'] ?? null
        );
    }

    // Tangani HTTP error (bukan 200)
    $http_code = $curl_info['http_code'] ?? 0;
    if ($http_code !== 200) {
        $error_msg = 'HTTP Error ' . $http_code . '. ';
        if ($http_code === 401) {
            $error_msg .= 'Token Fonnte tidak valid atau sudah expired.';
        } else if ($http_code === 400) {
            $error_msg .= 'Format nomor HP atau pesan tidak valid.';
        } else if ($http_code >= 500) {
            $error_msg .= 'Server Fonnte sedang bermasalah. Coba lagi nanti.';
        } else {
            $error_msg .= 'Gagal mengirim OTP.';
        }

        @file_put_contents(__DIR__ . '/api_debug.log', date('c') . " HTTP {$http_code} sending OTP to {$no_hp}. Response: {$response}\n", FILE_APPEND);
        return array(
            'success' => false,
            'message' => $error_msg,
            'response' => $response,
            'http_code' => $http_code
        );
    }

    // Parse JSON response dari Fonnte
    $fonnte_response = json_decode($response, true);
    if ($fonnte_response === null) {
        @file_put_contents(__DIR__ . '/api_debug.log', date('c') . " Invalid JSON response sending OTP to {$no_hp}: {$response}\n", FILE_APPEND);
        return array(
            'success' => false,
            'message' => 'Response Fonnte tidak valid (bukan JSON)',
            'response' => $response,
            'http_code' => $http_code
        );
    }

    // Cek status field
    if (!isset($fonnte_response['status'])) {
        @file_put_contents(__DIR__ . '/api_debug.log', date('c') . " Missing status in Fonnte response for {$no_hp}: {$response}\n", FILE_APPEND);
        return array(
            'success' => false,
            'message' => 'Response Fonnte tidak memiliki field status',
            'response' => $response,
            'http_code' => $http_code
        );
    }

    $status = $fonnte_response['status'];
    if ($status === 'success' || $status === true || (is_string($status) && strtolower($status) === 'success')) {
        return array(
            'success' => true,
            'message' => 'OTP berhasil dikirim via WhatsApp',
            'response' => $response,
            'http_code' => $http_code
        );
    }

    $error_reason = isset($fonnte_response['reason']) ? $fonnte_response['reason'] : 'Unknown error';
    @file_put_contents(__DIR__ . '/api_debug.log', date('c') . " Fonnte API returned failed for {$no_hp}: {$error_reason}\n", FILE_APPEND);
    return array(
        'success' => false,
        'message' => 'Fonnte API Error: ' . $error_reason,
        'response' => $response,
        'http_code' => $http_code
    );
}

/**
 * Kirim pesan bebas ke WhatsApp via Fonnte API
 * @param string $no_hp nomor tujuan (62...)
 * @param string $message pesan lengkap
 * @param string $token token Fonnte
 * @return array same contract as sendOTPViaFonnte
 */
function sendWhatsAppMessage($no_hp, $message, $token) {
    if (empty($no_hp) || empty($message) || empty($token)) {
        return ['success' => false, 'message' => 'Parameter tidak lengkap', 'response' => null];
    }

    // Normalize into international format using centralized helper
    $no_hp_int = phone_to_international62($no_hp);
    if ($no_hp_int === false) {
        @file_put_contents(__DIR__ . '/otp_helper_debug.log', date('c') . " phone_to_international62 failed for phone={$no_hp}\n", FILE_APPEND);
        return ['success' => false, 'message' => 'Format nomor HP tidak valid', 'response' => null];
    }
    $no_hp = $no_hp_int;

    // Validate final normalized phone
    if (!preg_match('/^62\d{8,13}$/', $no_hp)) {
        return ['success' => false, 'message' => 'Nomor setelah normalisasi tidak memenuhi format 62...', 'response' => null];
    }

    if (defined('COGLINE_WA_GATEWAY_URL') && trim((string)COGLINE_WA_GATEWAY_URL) !== '') {
        return sendViaCoglineWaGateway($no_hp, $message);
    }

    // Terapkan jeda anti-spam global antar-pengiriman sebelum memanggil Fonnte
    waitForFonnteAntiSpamSlot(4, 7);

    $postFields = buildFonnteAntiSpamPayload($no_hp, $message);

    $curl = curl_init();
    curl_setopt_array($curl, array(
        CURLOPT_URL => 'https://api.fonnte.com/send',
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $postFields,
        CURLOPT_HTTPHEADER => array(
            'Authorization: ' . $token
        ),
        CURLOPT_TIMEOUT => 30,
        CURLOPT_CONNECTTIMEOUT => 10,
    ));

    $response = curl_exec($curl);
    $curl_error = curl_error($curl);
    $curl_info = curl_getinfo($curl);
    curl_close($curl);

    // Minimal logging
    @file_put_contents(__DIR__ . '/log_otp_fonte.txt', date('c') . " | sendWhatsAppMessage target={$no_hp} http_code=" . ($curl_info['http_code'] ?? 'NULL') . "\n", FILE_APPEND);

    if ($curl_error) {
        @file_put_contents(__DIR__ . '/api_debug.log', date('c') . " cURL error sending message to {$no_hp}: {$curl_error}\n", FILE_APPEND);
        return ['success' => false, 'message' => 'cURL Error: ' . $curl_error, 'response' => $response, 'http_code' => $curl_info['http_code'] ?? null];
    }

    if ($curl_info['http_code'] !== 200) {
        @file_put_contents(__DIR__ . '/api_debug.log', date('c') . " HTTP {$curl_info['http_code']} sending message to {$no_hp}. Response: {$response}\n", FILE_APPEND);
        return ['success' => false, 'message' => 'HTTP Error ' . $curl_info['http_code'], 'response' => $response, 'http_code' => $curl_info['http_code']];
    }

    $parsed = json_decode($response, true);
    if ($parsed === null) {
        @file_put_contents(__DIR__ . '/api_debug.log', date('c') . " Invalid JSON response sending message to {$no_hp}: {$response}\n", FILE_APPEND);
        return ['success' => false, 'message' => 'Response Fonnte tidak valid (bukan JSON)', 'response' => $response, 'http_code' => 200];
    }

    if (!isset($parsed['status'])) {
        @file_put_contents(__DIR__ . '/api_debug.log', date('c') . " Missing status in Fonnte response for {$no_hp}: {$response}\n", FILE_APPEND);
        return ['success' => false, 'message' => 'Response Fonnte tidak memiliki field status', 'response' => $response, 'http_code' => 200];
    }

    if ($parsed['status'] === 'success' || $parsed['status'] === true || (is_string($parsed['status']) && strtolower($parsed['status']) === 'success')) {
        return ['success' => true, 'message' => 'Pesan berhasil dikirim via WhatsApp', 'response' => $response, 'http_code' => 200];
    }

    $reason = isset($parsed['reason']) ? $parsed['reason'] : 'Unknown error';
    @file_put_contents(__DIR__ . '/api_debug.log', date('c') . " Fonnte API returned failed for {$no_hp}: {$reason}\n", FILE_APPEND);
    return ['success' => false, 'message' => 'Fonnte API Error: ' . $reason, 'response' => $response, 'http_code' => 200];
}

/**
 * Kirim pesan/OTP melalui Cogline WA Gateway (Self-Hosted)
 * @param string $no_hp nomor tujuan format internasional (62...)
 * @param string $message isi pesan
 * @return array
 */
function sendViaCoglineWaGateway($no_hp, $message) {
    $baseUrl = rtrim((string)COGLINE_WA_GATEWAY_URL, '/');
    $apiKey = defined('COGLINE_WA_GATEWAY_KEY') ? (string)COGLINE_WA_GATEWAY_KEY : '';
    $session = defined('COGLINE_WA_GATEWAY_SESSION') ? (string)COGLINE_WA_GATEWAY_SESSION : 'main';

    $payload = json_encode([
        'target' => $no_hp,
        'message' => $message,
        'session' => $session,
        'project' => 'Koperasi GAS',
    ]);

    $curl = curl_init();
    curl_setopt_array($curl, [
        CURLOPT_URL => $baseUrl . '/api/send',
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $payload,
        CURLOPT_HTTPHEADER => [
            'Content-Type: application/json',
            'X-API-Key: ' . $apiKey,
        ],
        CURLOPT_TIMEOUT => 20,
        CURLOPT_CONNECTTIMEOUT => 10,
    ]);

    $response = curl_exec($curl);
    $curl_error = curl_error($curl);
    $curl_info = curl_getinfo($curl);
    curl_close($curl);

    $http_code = $curl_info['http_code'] ?? 0;
    @file_put_contents(__DIR__ . '/log_otp_fonte.txt', date('c') . " | sendViaCoglineWaGateway target={$no_hp} http_code={$http_code}\n", FILE_APPEND);

    if ($curl_error) {
        return ['success' => false, 'message' => 'cURL Error: ' . $curl_error, 'response' => $response, 'http_code' => $http_code];
    }

    $parsed = json_decode((string)$response, true);
    if ($http_code >= 200 && $http_code < 300 && is_array($parsed) && (!empty($parsed['success']) || !empty($parsed['status']))) {
        return ['success' => true, 'message' => 'Pesan berhasil dikirim via Cogline WA Gateway', 'response' => $response, 'http_code' => $http_code];
    }

    $reason = is_array($parsed) ? ($parsed['message'] ?? $parsed['reason'] ?? 'Unknown error') : 'Invalid response';
    return ['success' => false, 'message' => 'WA Gateway Error: ' . $reason, 'response' => $response, 'http_code' => $http_code];
}

// ============================================================================
// END OF OTP HELPER FUNCTIONS
// ============================================================================
?>
