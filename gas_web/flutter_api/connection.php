<?php
/**
 * Flutter API Database Connection
 * File ini include database.php untuk centralized credentials
 */

// Include database configuration
require_once dirname(__DIR__) . '/config/database.php';

// `config/database.php` menyediakan `$con` dan `$koneksi`.
// Banyak endpoint legacy di folder ini masih memakai `$connect`,
// jadi petakan ke handle yang benar agar tetap backward-compatible.
if (!isset($connect) || !($connect instanceof mysqli)) {
    if (isset($con) && ($con instanceof mysqli)) {
        $connect = $con;
    } elseif (isset($koneksi) && ($koneksi instanceof mysqli)) {
        $connect = $koneksi;
    }
}

if (!isset($koneksi) || !($koneksi instanceof mysqli)) {
    if (isset($connect) && ($connect instanceof mysqli)) {
        $koneksi = $connect;
    }
}

// Set PHP timezone from centralized config
if (defined('APP_TIMEZONE')) {
    date_default_timezone_set(APP_TIMEZONE);
}

// Set MySQL session timezone to the configured database timezone
if (defined('DB_TIMEZONE')) {
    if (isset($connect) && ($connect instanceof mysqli)) {
        $connect->query("SET time_zone = '" . DB_TIMEZONE . "'");
    }
    if (isset($koneksi) && ($koneksi instanceof mysqli) && $koneksi !== $connect) {
        $koneksi->query("SET time_zone = '" . DB_TIMEZONE . "'");
    }
}

// Jika connection gagal
if (!isset($connect) || !($connect instanceof mysqli) || !isset($koneksi) || !($koneksi instanceof mysqli)) {
    http_response_code(500);
    die(json_encode([
        "success" => false,
        "message" => "Database connection failed"
    ]));
}

// Setup JSON header
header('Content-Type: application/json; charset=utf-8');