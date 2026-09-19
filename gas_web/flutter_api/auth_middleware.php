<?php
/**
 * Global Authentication Middleware for Flutter API
 * 
 * This file should be included at the top of every user-facing API endpoint
 * that requires authentication. It validates the Bearer token and sets
 * $authenticated_user_id for use in the endpoint.
 */

// Include required dependencies
require_once __DIR__ . '/fcm_helper.php';
require_once __DIR__ . '/connection.php';

// Attempt to authenticate the user
$authenticated_user_id = fcm_authenticate_user_id($connect);

// If authentication fails, return error and exit
if ($authenticated_user_id === null) {
    http_response_code(401);
    echo json_encode([
        'success' => false,
        'message' => 'Sesi kamu telah berakhir. Silakan login kembali untuk melanjutkan.',
        'code' => 401,
        'require_relogin' => true
    ]);
    exit();
}

// If we reach here, the user is authenticated
// $authenticated_user_id is now available as a global variable
?>