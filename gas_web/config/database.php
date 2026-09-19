<?php
define('APP_TIMEZONE', 'Asia/Jakarta');
define('DB_TIMEZONE', '+07:00');
date_default_timezone_set(APP_TIMEZONE);
define('DB_HOST', 'localhost');
define('DB_USER', 'u655654846_koperasi_gas');
define('DB_PASS', 'Tabungan_7');
define('DB_NAME', 'u655654846_tabungan');
$con = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
$koneksi = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
if ($con->connect_error || $koneksi->connect_error) {
    http_response_code(500);
    die(json_encode(['success' => false, 'message' => 'Database connection failed']));
}
$con->set_charset("utf8");
$con->query("SET SESSION time_zone = '+07:00'");
$koneksi->set_charset("utf8");
$koneksi->query("SET SESSION time_zone = '+07:00'");
function getConnection() {
    $con = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    if ($con->connect_error) {
        return null;
    }
    $con->set_charset("utf8");
    $con->query("SET SESSION time_zone = '+07:00'");
    return $con;
}