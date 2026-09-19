<?php
require_once 'api/config.php';

$sql = 'SELECT COUNT(*) as total FROM banners WHERE is_active = 1';
$result = $conn->query($sql);

if ($result) {
    $row = $result->fetch_assoc();
    echo 'Active banners: ' . $row['total'] . PHP_EOL;

    // Also show all banners for debugging
    $sql_all = 'SELECT id, is_active FROM banners';
    $result_all = $conn->query($sql_all);
    echo PHP_EOL . 'All banners:' . PHP_EOL;
    while ($banner = $result_all->fetch_assoc()) {
        echo 'ID: ' . $banner['id'] . ', Active: ' . ($banner['is_active'] ? 'Yes' : 'No') . PHP_EOL;
    }
} else {
    echo 'Query failed: ' . $conn->error . PHP_EOL;
}

$conn->close();