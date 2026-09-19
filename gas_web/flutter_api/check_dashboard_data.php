<?php
include 'connection.php';

// Total Anggota
$result1 = $connect->query("SELECT COUNT(*) as total FROM pengguna");
$row1 = $result1->fetch_assoc();
$total_anggota = $row1['total'] ?? 0;

// Total Saldo Koperasi
$q_pokok = $connect->query("SELECT COALESCE(SUM(jumlah),0) as total FROM simpanan_pokok WHERE status = 'lunas'");
$total_pokok = (int)($q_pokok->fetch_assoc()['total'] ?? 0);

$q_wajib = $connect->query("SELECT COALESCE(SUM(jumlah),0) as total FROM simpanan_wajib WHERE status = 'lunas'");
$total_wajib = (int)($q_wajib->fetch_assoc()['total'] ?? 0);

$total_saldo = $total_pokok + $total_wajib;

// Total Transaksi
$result3 = $connect->query("SELECT COUNT(*) as total FROM transaksi");
$row3 = $result3->fetch_assoc();
$total_transaksi = $row3['total'] ?? 0;

// Transaksi Masuk (Hari Ini, Minggu Ini, Bulan Ini)
$hari_ini = date('Y-m-d');
$minggu_ini = date('Y-m-d', strtotime('monday this week'));
$bulan_ini = date('Y-m-01');

$result4 = $connect->query("
    SELECT 
        SUM(CASE WHEN DATE(created_at) = '$hari_ini' THEN jumlah ELSE 0 END) as hari_ini,
        SUM(CASE WHEN DATE(created_at) >= '$minggu_ini' THEN jumlah ELSE 0 END) as minggu_ini,
        SUM(CASE WHEN DATE(created_at) >= '$bulan_ini' THEN jumlah ELSE 0 END) as bulan_ini
    FROM mulai_nabung 
    WHERE status = 'disetujui'
");
$row4 = $result4->fetch_assoc();

// Transaksi Keluar (Pencairan)
$result5 = $connect->query("
    SELECT 
        SUM(CASE WHEN DATE(created_at) = '$hari_ini' THEN jumlah ELSE 0 END) as hari_ini,
        SUM(CASE WHEN DATE(created_at) >= '$minggu_ini' THEN jumlah ELSE 0 END) as minggu_ini,
        SUM(CASE WHEN DATE(created_at) >= '$bulan_ini' THEN jumlah ELSE 0 END) as bulan_ini
    FROM tabungan_keluar
    WHERE status = 'disetujui'
");
$row5 = $result5->fetch_assoc();

// Transaksi Transfer
$result6 = $connect->query("
    SELECT 
        SUM(CASE WHEN DATE(created_at) = '$hari_ini' THEN jumlah ELSE 0 END) as hari_ini,
        SUM(CASE WHEN DATE(created_at) >= '$minggu_ini' THEN jumlah ELSE 0 END) as minggu_ini,
        SUM(CASE WHEN DATE(created_at) >= '$bulan_ini' THEN jumlah ELSE 0 END) as bulan_ini
    FROM transfer
    WHERE status = 'berhasil'
");
$row6 = $result6->fetch_assoc();

echo json_encode([
    'total_anggota' => (int)$total_anggota,
    'total_saldo_database' => (int)$total_saldo,
    'total_transaksi' => (int)$total_transaksi,
    'dashboard_saldo' => 'Rp 25.000',
    'transaksi_masuk' => [
        'hari_ini' => (int)($row4['hari_ini'] ?? 0),
        'minggu_ini' => (int)($row4['minggu_ini'] ?? 0),
        'bulan_ini' => (int)($row4['bulan_ini'] ?? 0)
    ],
    'transaksi_keluar_pencairan' => [
        'hari_ini' => (int)($row5['hari_ini'] ?? 0),
        'minggu_ini' => (int)($row5['minggu_ini'] ?? 0),
        'bulan_ini' => (int)($row5['bulan_ini'] ?? 0)
    ],
    'transaksi_transfer' => [
        'hari_ini' => (int)($row6['hari_ini'] ?? 0),
        'minggu_ini' => (int)($row6['minggu_ini'] ?? 0),
        'bulan_ini' => (int)($row6['bulan_ini'] ?? 0)
    ]
], JSON_PRETTY_PRINT);
?>
