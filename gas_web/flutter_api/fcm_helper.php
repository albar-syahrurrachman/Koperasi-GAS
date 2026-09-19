<?php
/**
 * Helper functions for Firebase Cloud Messaging (FCM)
 */


if (!function_exists('fcm_get_header')) {
    function fcm_get_header(string $name): ?string
    {
        $serverKey = 'HTTP_' . strtoupper(str_replace('-', '_', $name));
        if (!empty($_SERVER[$serverKey])) {
            return trim((string)$_SERVER[$serverKey]);
        }

        if (function_exists('getallheaders')) {
            $headers = getallheaders();
            foreach ($headers as $k => $v) {
                if (strcasecmp((string)$k, $name) === 0) {
                    return trim((string)$v);
                }
            }
        }

        return null;
    }
}

if (!function_exists('fcm_get_bearer_token')) {
    function fcm_get_bearer_token(): ?string
    {
        $auth = fcm_get_header('Authorization');
        if ($auth && preg_match('/Bearer\s+(.+)/i', $auth, $m)) {
            return trim($m[1]);
        }

        $fallback = $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? null;
        if ($fallback && preg_match('/Bearer\s+(.+)/i', (string)$fallback, $m)) {
            return trim($m[1]);
        }

        return null;
    }
}

if (!function_exists('fcm_authenticate_user_id')) {
    function fcm_authenticate_user_id(mysqli $connect): ?int
    {
        $token = fcm_get_bearer_token();
        if (!$token) {
            return null;
        }

        $stmt = $connect->prepare('SELECT id FROM pengguna WHERE api_token = ? LIMIT 1');
        if (!$stmt) {
            return null;
        }

        $stmt->bind_param('s', $token);
        if (!$stmt->execute()) {
            $stmt->close();
            return null;
        }

        $result = $stmt->get_result();
        $row = $result ? $result->fetch_assoc() : null;
        $stmt->close();

        if (!$row || !isset($row['id'])) {
            return null;
        }

        return (int)$row['id'];
    }
}

if (!function_exists('fcm_read_env_value')) {
    function fcm_read_env_value(array $paths, string $key): ?string
    {
        foreach ($paths as $path) {
            if (!is_file($path) || !is_readable($path)) {
                continue;
            }

            $lines = @file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
            if (!is_array($lines)) {
                continue;
            }

            foreach ($lines as $line) {
                $line = trim((string)$line);
                // Keep compatibility with PHP < 8 (no str_starts_with).
                if ($line === '' || substr($line, 0, 1) === '#') {
                    continue;
                }

                $parts = explode('=', $line, 2);
                if (count($parts) !== 2) {
                    continue;
                }

                if (trim($parts[0]) !== $key) {
                    continue;
                }

                $value = trim($parts[1]);
                return trim($value, "\"'");
            }
        }

        return null;
    }
}

if (!function_exists('getFirebaseProjectId')) {
    function getFirebaseProjectId(): string
    {
        // Coba dari environment variable
        $fromEnv = getenv('FCM_PROJECT_ID');
        if (is_string($fromEnv) && trim($fromEnv) !== '') {
            return trim($fromEnv);
        }

        if (isset($_ENV['FCM_PROJECT_ID']) && trim((string)$_ENV['FCM_PROJECT_ID']) !== '') {
            return trim((string)$_ENV['FCM_PROJECT_ID']);
        }

        // Coba dari .env file
        $envPaths = [
            dirname(__DIR__) . '/.env',
            dirname(__DIR__, 2) . '/.env',
        ];
        $fromDotEnv = fcm_read_env_value($envPaths, 'FCM_PROJECT_ID');
        if (is_string($fromDotEnv) && trim($fromDotEnv) !== '') {
            return trim($fromDotEnv);
        }

        // Fallback hardcode
        return 'kopgas-977df';
    }
}

if (!function_exists('getFirebaseAccessToken')) {
    function getFirebaseAccessToken(): string
    {
        $serviceAccountPath = dirname(__DIR__) . '/config/firebase-adminsdk.json';

        if (!is_file($serviceAccountPath) || !is_readable($serviceAccountPath)) {
            error_log('FCM: firebase-adminsdk.json not found at ' . $serviceAccountPath);
            return '';
        }

        $serviceAccount = json_decode(file_get_contents($serviceAccountPath), true);

        if (!isset($serviceAccount['client_email'], $serviceAccount['private_key'])) {
            error_log('FCM: firebase-adminsdk.json is invalid or incomplete');
            return '';
        }

        $now = time();
        $header  = rtrim(strtr(base64_encode(json_encode(['alg' => 'RS256', 'typ' => 'JWT'])), '+/', '-_'), '=');
        $payload = rtrim(strtr(base64_encode(json_encode([
            'iss'   => $serviceAccount['client_email'],
            'scope' => 'https://www.googleapis.com/auth/firebase.messaging',
            'aud'   => 'https://oauth2.googleapis.com/token',
            'iat'   => $now,
            'exp'   => $now + 3600,
        ])), '+/', '-_'), '=');

        $data = "$header.$payload";
        openssl_sign($data, $signature, $serviceAccount['private_key'], 'SHA256');
        $sig = rtrim(strtr(base64_encode($signature), '+/', '-_'), '=');
        $jwt = "$data.$sig";

        $ch = curl_init('https://oauth2.googleapis.com/token');
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => http_build_query([
                'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                'assertion'  => $jwt,
            ]),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT        => 10,
        ]);

        $response = json_decode(curl_exec($ch), true);
        curl_close($ch);

        return $response['access_token'] ?? '';
    }
}

if (!function_exists('sendFCMNotification')) {
    function sendFCMNotification(string $token, string $title, string $body, array $data = [], array $options = []): array
    {
        if (trim($token) === '') {
            return ['success' => false, 'error' => 'FCM token is empty'];
        }

        $projectId   = getFirebaseProjectId();
        $accessToken = getFirebaseAccessToken();

        if (!$accessToken) {
            return ['success' => false, 'error' => 'Failed to get Firebase access token'];
        }

        $payload = json_encode([
            'message' => [
                'token'        => $token,
                'notification' => [
                    'title' => $title,
                    'body'  => $body,
                ],
                'data' => array_merge(
                    array_map('strval', $data),
                    [
                        'title'     => $title,
                        'body'      => $body,
                        'timestamp' => date('Y-m-d H:i:s'),
                    ]
                ),
                'android' => [
                    'priority'     => $options['priority'] ?? 'high',
                    'notification' => [
                        'channel_id'    => 'high_importance_channel', // ✅ arahkan ke channel Flutter
                        'sound'         => 'notif_transaksi_user',    // ✅ custom sound
                        'default_sound' => false,
                    ],
                ],
            ]
        ], JSON_UNESCAPED_UNICODE);

        $ch = curl_init("https://fcm.googleapis.com/v1/projects/$projectId/messages:send");
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_HTTPHEADER     => [
                "Authorization: Bearer $accessToken",
                "Content-Type: application/json",
            ],
            CURLOPT_POSTFIELDS     => $payload,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT        => 10,
        ]);

        $result    = curl_exec($ch);
        $httpCode  = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);

        $response              = is_string($result) ? (json_decode($result, true) ?? []) : [];
        $response['http_code'] = $httpCode;
        $response['success']   = ($httpCode === 200);

        if ($curlError) {
            $response['curl_error'] = $curlError;
            $response['success']    = false;
        }

        return $response;
    }
}

if (!function_exists('sendFCMNotificationToUser')) {
    function sendFCMNotificationToUser(mysqli $connect, int $userId, string $title, string $body, array $data = []): array
    {
        $stmt = $connect->prepare('SELECT id, fcm_token FROM user_fcm_tokens WHERE id_pengguna = ? AND is_active = 1');
        if (!$stmt) {
            return ['success' => false, 'error' => 'Database error'];
        }

        $stmt->bind_param('i', $userId);
        if (!$stmt->execute()) {
            $stmt->close();
            return ['success' => false, 'error' => 'Database execute error'];
        }

        $result = $stmt->get_result();
        $tokens = [];
        while ($row = $result->fetch_assoc()) {
            if (!empty($row['fcm_token'])) {
                $tokens[] = [
                    'id'    => (int)$row['id'],
                    'token' => (string)$row['fcm_token'],
                ];
            }
        }
        $stmt->close();

        if (count($tokens) === 0) {
            return [
                'success'       => true,
                'message'       => 'User has no FCM tokens',
                'success_count' => 0,
                'failure_count' => 0,
                'details'       => [],
            ];
        }

        $results = [
            'success'       => true,
            'success_count' => 0,
            'failure_count' => 0,
            'details'       => [],
        ];

        foreach ($tokens as $tokenItem) {
            $fcmResult = sendFCMNotification($tokenItem['token'], $title, $body, $data);
            $ok        = !empty($fcmResult['success']);

            if ($ok) {
                $results['success_count']++;
            } else {
                $results['failure_count']++;
            }

            $results['details'][] = [
                'token'     => substr($tokenItem['token'], 0, 20) . '...',
                'success'   => $ok,
                'http_code' => $fcmResult['http_code'] ?? null,
            ];

            // Auto hapus token yang sudah tidak valid
            $firstError = $fcmResult['results'][0]['error'] ?? null;
            if (in_array($firstError, ['NotRegistered', 'InvalidRegistration', 'MismatchSenderId'], true)) {
                $deleteStmt = $connect->prepare('DELETE FROM user_fcm_tokens WHERE id = ? LIMIT 1');
                if ($deleteStmt) {
                    $deleteStmt->bind_param('i', $tokenItem['id']);
                    $deleteStmt->execute();
                    $deleteStmt->close();
                }
            }
        }

        if ($results['failure_count'] > 0 && $results['success_count'] === 0) {
            $results['success'] = false;
        }

        return $results;
    }
}

if (!function_exists('sendNotificationToUser')) {
    function sendNotificationToUser($user_id, $type, $title, $body, $data = []): bool
    {
        // Some entry points use $connect, while admin pages often use $con/$koneksi.
        // Resolve whichever MySQLi connection is currently available.
        global $connect, $con, $koneksi;

        $db = null;
        if ($connect instanceof mysqli) {
            $db = $connect;
        } elseif ($con instanceof mysqli) {
            $db = $con;
        } elseif ($koneksi instanceof mysqli) {
            $db = $koneksi;
        }

        if (!($db instanceof mysqli)) {
            error_log('FCM sendNotificationToUser: database connection is not ready (connect/con/koneksi missing)');
            return false;
        }

        $uid = (int)$user_id;
        if ($uid <= 0) {
            return false;
        }

        $payload         = is_array($data) ? $data : [];
        $payload['type'] = (string)$type;

        $result = sendFCMNotificationToUser($db, $uid, (string)$title, (string)$body, $payload);

        if (empty($result['success'])) {
            error_log('FCM sendNotificationToUser failed for user ' . $uid . ': ' . ($result['error'] ?? 'unknown'));
            return false;
        }

        if (((int)($result['success_count'] ?? 0)) === 0) {
            error_log('FCM sendNotificationToUser: no active FCM token delivered for user ' . $uid);
        }

        return ((int)($result['success_count'] ?? 0)) > 0;
    }
}