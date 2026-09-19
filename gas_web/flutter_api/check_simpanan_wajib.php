<?php
// API: Cek status Simpanan Wajib bulan berjalan
// Method: GET
// Params: id_pengguna, bulan (opsional, default bulan ini), tahun (opsional)
// Returns: { success: true, sudah_bayar: bool, jumlah: 15000, label_bulan: 'April 2026' }

header('Content-Type: application/json');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit(); }
include 'connection.php';

$id_pengguna = intval($_REQUEST['id_pengguna'] ?? 0);
$bulan       = intval($_REQUEST['bulan'] ?? date('n'));
$tahun       = intval($_REQUEST['tahun'] ?? date('Y'));

if ($id_pengguna <= 0) {
    echo json_encode(["success" => false, "message" => "id_pengguna wajib diisi"]);
    exit();
}
if (empty($connect)) {
    echo json_encode(["success" => false, "message" => "Internal server error"]);
    exit();
}

try {
    $sudah_bayar = false;

    // Cek tabel simpanan_wajib
    $tbl = $connect->query("SHOW TABLES LIKE 'simpanan_wajib'");
    if ($tbl && $tbl->num_rows > 0) {
        $q = $connect->prepare(
            "SELECT id FROM simpanan_wajib WHERE id_pengguna = ? AND bulan = ? AND tahun = ? LIMIT 1"
        );
        $q->bind_param('iii', $id_pengguna, $bulan, $tahun);
        $q->execute();
        if ($q->get_result()->num_rows > 0) $sudah_bayar = true;
        $q->close();
    }

    // Fallback: cek tabungan_masuk dengan keterangan mengandung bulan/tahun
    if (!$sudah_bayar) {
        $jenisNameCol = 'nama';
        $chk = $connect->query("SHOW COLUMNS FROM jenis_tabungan LIKE 'nama'");
        if (!($chk && $chk->num_rows > 0)) $jenisNameCol = 'nama_jenis';

        $jq = $connect->prepare("SELECT id FROM jenis_tabungan WHERE $jenisNameCol = 'Simpanan Wajib' LIMIT 1");
        if ($jq) {
            $jq->execute();
            $jr = $jq->get_result();
            if ($jr && $jr->num_rows > 0) {
                $jenisId = intval($jr->fetch_assoc()['id']);
                $jq->close();

                // Cek apakah ada transaksi di bulan/tahun yang dimaksud
                $firstDay = sprintf('%04d-%02d-01', $tahun, $bulan);
                $lastDay  = date('Y-m-t', strtotime($firstDay));
                $sq = $connect->prepare(
                    "SELECT id FROM tabungan_masuk
                     WHERE id_pengguna = ? AND id_jenis_tabungan = ?
                     AND DATE(created_at) BETWEEN ? AND ? LIMIT 1"
                );
                $sq->bind_param('iiss', $id_pengguna, $jenisId, $firstDay, $lastDay);
                $sq->execute();
                if ($sq->get_result()->num_rows > 0) $sudah_bayar = true;
                $sq->close();
            } else {
                $jq->close();
            }
        }
    }

    $namaBulan = ['','Januari','Februari','Maret','April','Mei','Juni',
                  'Juli','Agustus','September','Oktober','November','Desember'];

    echo json_encode([
        "success"     => true,
        "sudah_bayar" => $sudah_bayar,
        "jumlah"      => 15000,
        "bulan"       => $bulan,
        "tahun"       => $tahun,
        "label_bulan" => ($namaBulan[$bulan] ?? '') . ' ' . $tahun
    ]);
    exit();

} catch (Exception $e) {
    echo json_encode(["success" => false, "message" => "Internal server error"]);
    exit();
}
