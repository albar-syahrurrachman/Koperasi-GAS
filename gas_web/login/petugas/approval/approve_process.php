<?php
/*
 * approve_process.php
 * HANYA ADMIN yang boleh akses file ini.
 * Petugas tidak boleh approve/reject apapun.
 */

// Cek session dulu
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Guard: hanya admin yang boleh
if (!isset($_SESSION['akses']) || $_SESSION['akses'] !== 'admin') {
    http_response_code(403);
    header('Content-Type: application/json');
    echo json_encode([
        'success' => false,
        'message' => 'Akses ditolak! Anda tidak memiliki izin untuk melakukan aksi ini.'
    ]);
    exit();
}

// Jika admin, teruskan ke proses approval admin
require_once __DIR__ . '/../../../login/admin/approval/approve_process.php';
?>