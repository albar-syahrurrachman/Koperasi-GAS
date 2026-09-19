<?php
header('Content-Type: application/json; charset=utf-8');

// Gunakan koneksi dari config/database.php
require_once __DIR__ . '/../config/database.php';

try {
    // Dapatkan koneksi
    $con = getConnection();
    
    if (!$con) {
        throw new Exception('Gagal terhubung ke database. Error: ' . mysqli_connect_error());
    }

    // Pastikan jenis baru tersedia lintas admin/mobile tanpa duplikasi data.
    $targetJenis = 'Tabungan Daerah';
    $columns = [];
    if ($colResult = $con->query("SHOW COLUMNS FROM jenis_tabungan")) {
        while ($col = $colResult->fetch_assoc()) {
            $columns[] = $col['Field'];
        }
    }

    if (!empty($columns)) {
        $nameCol = null;
        if (in_array('nama_jenis', $columns, true)) {
            $nameCol = 'nama_jenis';
        } elseif (in_array('nama', $columns, true)) {
            $nameCol = 'nama';
        }

        if ($nameCol !== null) {
            $existsStmt = $con->prepare("SELECT id FROM jenis_tabungan WHERE {$nameCol} = ? LIMIT 1");
            if ($existsStmt) {
                $existsStmt->bind_param('s', $targetJenis);
                $existsStmt->execute();
                $existsResult = $existsStmt->get_result();
                $alreadyExists = ($existsResult && $existsResult->num_rows > 0);
                $existsStmt->close();

                if (!$alreadyExists) {
                    if (in_array('setoran_minimum', $columns, true)
                        && in_array('saldo_minimum', $columns, true)
                        && in_array('biaya_administrasi', $columns, true)
                        && in_array('status', $columns, true)) {
                        $insertStmt = $con->prepare(
                            "INSERT INTO jenis_tabungan ({$nameCol}, setoran_minimum, saldo_minimum, biaya_administrasi, status) VALUES (?, 0, 0, 0, 1)"
                        );
                    } else {
                        $insertStmt = $con->prepare("INSERT INTO jenis_tabungan ({$nameCol}) VALUES (?)");
                    }

                    if ($insertStmt) {
                        $insertStmt->bind_param('s', $targetJenis);
                        $insertStmt->execute();
                        $insertStmt->close();
                    }
                }
            }
        }
    }
    
    // Verifikasi database yang digunakan
    $db_name = $con->query("SELECT DATABASE() as db_name");
    if (!$db_name) {
        throw new Exception('Gagal mengecek database: ' . $con->error);
    }
    
    $db_row = $db_name->fetch_assoc();
    error_log('get_jenis_tabungan.php - Database: ' . $db_row['db_name']);
    
    // Query untuk get jenis tabungan dari tabel jenis_tabungan
    $nameSelectCol = in_array('nama_jenis', $columns, true) ? 'nama_jenis' : (in_array('nama', $columns, true) ? 'nama' : 'nama_jenis');
    $query = "SELECT id, {$nameSelectCol} AS nama_jenis_alias FROM jenis_tabungan ORDER BY {$nameSelectCol} ASC LIMIT 500";
    
    error_log('get_jenis_tabungan.php - Query: ' . $query);
    
    $result = $con->query($query);
    
    if (!$result) {
        throw new Exception('Database query failed: ' . $con->error . ' | Query: ' . $query);
    }
    
    $jenis_list = [];
    while ($row = $result->fetch_assoc()) {
        $namaJenis = $row['nama_jenis_alias'] ?? '';
        $jenis_list[] = [
            'id' => intval($row['id']),
            'nama_jenis' => $namaJenis,
            'nama' => $namaJenis
        ];
    }
    
    error_log('get_jenis_tabungan.php - Berhasil mengambil ' . count($jenis_list) . ' jenis tabungan');
    
    // Return JSON response
    echo json_encode([
        'success' => true,
        'data' => $jenis_list,
        'count' => count($jenis_list)
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    
} catch (Exception $e) {
    http_response_code(500);
    error_log('get_jenis_tabungan.php Error: ' . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}
?>
