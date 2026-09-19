<?php
// API: Get monthly Simpanan Wajib payment history for a user
// Method: GET/POST
// Params: id_pengguna
header('Content-Type: application/json');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit(); }
require_once __DIR__ . '/../config/database.php';

$con = getConnection();
if (!$con) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Gagal terhubung ke database',
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit();
}

$con->query("SET SESSION time_zone = '+07:00'");

$id_pengguna = intval($_REQUEST['id_pengguna'] ?? 0);
if ($id_pengguna <= 0) {
    echo json_encode(["success" => false, "message" => "id_pengguna wajib diisi"]);
    exit();
}

try {
    $result = [];
    $total_lunas = 0;
    $total_belum_bayar = 0;

    // Load user join date
    $created_at = null;
    $stmt = $con->prepare("SELECT created_at FROM pengguna WHERE id = ? LIMIT 1");
    if ($stmt) {
        $stmt->bind_param('i', $id_pengguna);
        $stmt->execute();
        $res = $stmt->get_result();
        if ($res && $res->num_rows > 0) {
            $row = $res->fetch_assoc();
            $created_at = $row['created_at'] ?? null;
        }
        $stmt->close();
    }

    if (empty($created_at)) {
        $created_at = date('Y-m-d H:i:s');
    }

    $tz = new DateTimeZone('Asia/Jakarta');
    $registrationDate = new DateTime($created_at, $tz);
    $registrationDate->setDate((int)$registrationDate->format('Y'), (int)$registrationDate->format('n'), 1);
    $registrationDate->setTime(0, 0, 0);

    // First due month = SAME month as registration month
    $firstDueDate = clone $registrationDate;

    $now = new DateTime('now', $tz);
    $currentMonth = new DateTime($now->format('Y-m-01'), $tz);

    // If registration month is after current month, no months to show yet
    if ($firstDueDate > $currentMonth) {
        echo json_encode([
            'success' => true,
            'data' => [],
            'total_lunas' => 0,
            'total_belum_bayar' => 0,
            'total_bulan' => 0,
        ]);
        exit();
    }

    $paidMonths = [];
    $stmt2 = $con->prepare(
        "SELECT bulan, tahun, tanggal_bayar, jumlah FROM simpanan_wajib WHERE id_pengguna = ? AND (status IN ('lunas', 'approved', 'berhasil') OR status IS NULL) ORDER BY tahun DESC, bulan DESC"
    );
    if ($stmt2) {
        $stmt2->bind_param('i', $id_pengguna);
        $stmt2->execute();
        $res2 = $stmt2->get_result();
        while ($row = $res2->fetch_assoc()) {
            $bulan = intval($row['bulan'] ?? 0);
            $tahun = intval($row['tahun'] ?? 0);
            if ($bulan < 1 || $bulan > 12 || $tahun <= 0) {
                continue;
            }
            $key = sprintf('%04d-%02d', $tahun, $bulan);
            if (!isset($paidMonths[$key])) {
                $paidMonths[$key] = [
                    'bulan' => $bulan,
                    'tahun' => $tahun,
                    'tanggal_bayar' => $row['tanggal_bayar'] ?? null,
                    'jumlah' => intval($row['jumlah'] ?? 15000),
                ];
            }
        }
        $stmt2->close();
    }

    $monthNames = [
        '', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
    ];

    $cursor = clone $currentMonth;
    while ($cursor >= $firstDueDate) {
        $bulan = intval($cursor->format('n'));
        $tahun = intval($cursor->format('Y'));
        $key = sprintf('%04d-%02d', $tahun, $bulan);
        $isLunas = isset($paidMonths[$key]);
        $tanggalBayar = $isLunas ? $paidMonths[$key]['tanggal_bayar'] : null;
        $jumlah = $isLunas ? intval($paidMonths[$key]['jumlah']) : 15000;
        $status = $isLunas ? 'lunas' : 'belum_bayar';

        if ($isLunas) {
            $total_lunas++;
        } else {
            $total_belum_bayar++;
        }

        $result[] = [
            'bulan' => $bulan,
            'tahun' => $tahun,
            'label' => ($monthNames[$bulan] ?? '') . ' ' . $tahun,
            'status' => $status,
            'tanggal_bayar' => $tanggalBayar !== '' ? $tanggalBayar : null,
            'jumlah' => $jumlah,
        ];

        $cursor->modify('-1 month');
    }

    echo json_encode([
        'success' => true,
        'data' => $result,
        'total_lunas' => $total_lunas,
        'total_belum_bayar' => $total_belum_bayar,
        'total_bulan' => count($result),
    ]);
    exit();
} catch (Exception $e) {
    echo json_encode(["success" => false, "message" => "Internal server error"]);
    exit();
}

