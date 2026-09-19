<?php
header('Content-Type: application/json; charset=utf-8');
ini_set('display_errors', 0);

session_start();
require_once __DIR__ . '/../../middleware/AdminMiddleware.php';
AdminMiddleware::handle();

include __DIR__ . '/../../koneksi/config.php';

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if (!$id) {
    echo json_encode(['success' => false, 'message' => 'ID tidak valid']);
    exit;
}

$id = intval($id);
$result = $con->query("SELECT id_mulai_nabung, tanggal, nama_pengguna, nomor_hp, jenis_tabungan, jumlah, status, keterangan FROM mulai_nabung WHERE id_mulai_nabung = $id LIMIT 1");

if (!$result) {
    echo json_encode(['success' => false, 'message' => 'Query error: ' . $con->error]);
    exit;
}

$row = $result->fetch_assoc();

if ($row) {
    echo json_encode(['success' => true, 'data' => $row], JSON_UNESCAPED_UNICODE);
} else {
    echo json_encode(['success' => false, 'message' => 'Data tidak ditemukan']);
}