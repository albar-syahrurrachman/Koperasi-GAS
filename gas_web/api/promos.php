<?php
require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    send_json(false, 'Method tidak diizinkan. Gunakan GET');
}

// Query to get all active promos regardless of start_date
// Only filter by end_date — hide promo if it has already expired
$sql = "SELECT id, title, description, image_path, badge, badge_color, start_date, end_date 
        FROM promos 
        WHERE is_active = 1 
        AND (
          end_date IS NULL
          OR end_date = ''
          OR CURDATE() <= end_date
        )
        ORDER BY sort_order ASC";

$result = $conn->query($sql);

if (!$result) {
    send_json(false, 'Gagal mengambil data promo');
}

$base_url = 'https://koperasi.coglinetech.com/gas_storage/promos/';
$data = [];

while ($row = $result->fetch_assoc()) {
    $data[] = [
        'id'          => $row['id'],
        'title'       => $row['title'],
        'description' => $row['description'],
        'image_url'   => $base_url . basename($row['image_path']),
        'badge'       => $row['badge'] ?: null,
        'badge_color' => $row['badge_color'] ?: 'orange',
        'start_date'  => $row['start_date'] ?: null,
        'end_date'    => $row['end_date'] ?: null,
    ];
}

send_json(true, 'Berhasil', $data);