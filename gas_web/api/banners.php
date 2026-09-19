<?php
require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    send_json(false, 'Method tidak diizinkan. Gunakan GET');
}

$sql = "SELECT id, image_path, sort_order FROM banners WHERE is_active = 1 ORDER BY sort_order ASC";
$result = $conn->query($sql);

if (!$result) {
    send_json(false, 'Gagal mengambil data banner');
}

$base_url = 'https://koperasi.coglinetech.com/gas_storage/banners/';
$data = [];
while ($row = $result->fetch_assoc()) {
$data[] = [
        'id' => $row['id'],
        'title' => $row['title'],
        'image_url' => $base_url . basename($row['image_path']),
        'sort_order' => $row['sort_order'],
    ];
}

send_json(true, 'Berhasil', $data);
