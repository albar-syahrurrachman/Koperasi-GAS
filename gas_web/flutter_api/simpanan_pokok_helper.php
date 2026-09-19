<?php

if (!function_exists('sp_normalize_phone_62')) {
    function sp_normalize_phone_62($raw)
    {
        $num = preg_replace('/\D+/', '', (string)$raw);
        if ($num === '') {
            return null;
        }
        if (strpos($num, '62') === 0) {
            return $num;
        }
        if (strpos($num, '0') === 0) {
            return '62' . substr($num, 1);
        }
        return '62' . $num;
    }
}

if (!function_exists('sp_ensure_tables')) {
    function sp_ensure_tables(mysqli $connect)
    {
        $connect->query("CREATE TABLE IF NOT EXISTS simpanan_pokok_config (
            id TINYINT UNSIGNED NOT NULL PRIMARY KEY,
            bank_nama VARCHAR(80) NOT NULL,
            no_rekening VARCHAR(80) NOT NULL,
            atas_nama VARCHAR(120) NOT NULL,
            nominal DECIMAL(14,2) NOT NULL DEFAULT 100000,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $connect->query("CREATE TABLE IF NOT EXISTS simpanan_pokok_request (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            id_pengguna INT UNSIGNED NOT NULL,
            jumlah DECIMAL(14,2) NOT NULL,
            bank_tujuan VARCHAR(80) NOT NULL,
            no_rekening_tujuan VARCHAR(80) NOT NULL,
            atas_nama_tujuan VARCHAR(120) NOT NULL,
            bukti_transfer VARCHAR(255) NOT NULL,
            catatan_user TEXT NULL,
            status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
            alasan_penolakan TEXT NULL,
            submitted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            decided_at DATETIME NULL,
            decided_by VARCHAR(120) NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_sp_req_user_status (id_pengguna, status),
            INDEX idx_sp_req_submitted (submitted_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $seed = $connect->query("SELECT id FROM simpanan_pokok_config WHERE id = 1 LIMIT 1");
        if (!$seed || $seed->num_rows === 0) {
            $stmt = $connect->prepare("INSERT INTO simpanan_pokok_config (id, bank_nama, no_rekening, atas_nama, nominal) VALUES (1, 'BRI', '404201699000568', 'KOPERASI KONSUMEN GUSTI ARTHA SEJAHTERA', 100000)");
            if ($stmt) {
                $stmt->execute();
                $stmt->close();
            }
        }
    }
}

if (!function_exists('sp_request_table_name')) {
    function sp_request_table_name(mysqli $connect)
    {
        $candidates = ['simpanan_pokok_request', 'simpanan_pokok_requests'];
        foreach ($candidates as $tableName) {
            $res = $connect->query("SHOW TABLES LIKE '" . $connect->real_escape_string($tableName) . "'");
            if ($res && $res->num_rows > 0) {
                return $tableName;
            }
        }

        sp_ensure_tables($connect);

        foreach ($candidates as $tableName) {
            $res = $connect->query("SHOW TABLES LIKE '" . $connect->real_escape_string($tableName) . "'");
            if ($res && $res->num_rows > 0) {
                return $tableName;
            }
        }

        return 'simpanan_pokok_request';
    }
}

if (!function_exists('sp_table_exists')) {
    function sp_table_exists(mysqli $connect, string $tableName)
    {
        $res = $connect->query("SHOW TABLES LIKE '" . $connect->real_escape_string($tableName) . "'");
        return ($res && $res->num_rows > 0);
    }
}

if (!function_exists('sp_column_exists')) {
    function sp_column_exists(mysqli $connect, string $tableName, string $columnName)
    {
        $res = $connect->query("SHOW COLUMNS FROM `" . $connect->real_escape_string($tableName) . "` LIKE '" . $connect->real_escape_string($columnName) . "'");
        return ($res && $res->num_rows > 0);
    }
}

if (!function_exists('sp_get_config')) {
    function sp_get_config(mysqli $connect)
    {
        sp_ensure_tables($connect);

        $result = $connect->query("SELECT bank_nama, no_rekening, atas_nama, nominal FROM simpanan_pokok_config WHERE id = 1 LIMIT 1");
        if ($result && $result->num_rows > 0) {
            $row = $result->fetch_assoc();
            return [
                'bank_nama' => (string)$row['bank_nama'],
                'no_rekening' => (string)$row['no_rekening'],
                'atas_nama' => (string)$row['atas_nama'],
                'nominal' => (float)$row['nominal'],
            ];
        }

        return [
            'bank_nama' => 'BRI',
            'no_rekening' => '404201699000568',
            'atas_nama' => 'KOPERASI KONSUMEN GUSTI ARTHA SEJAHTERA',
            'nominal' => 100000.0,
        ];
    }
}

if (!function_exists('sp_get_upload_dir')) {
    function sp_get_upload_dir()
    {
        $dir = dirname(__DIR__) . '/uploads/simpanan_pokok';
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        return $dir;
    }
}

if (!function_exists('sp_public_upload_url')) {
    function sp_public_upload_url($filename)
    {
        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        return $scheme . '://' . $host . '/gas_web/uploads/simpanan_pokok/' . rawurlencode((string)$filename);
    }
}

if (!function_exists('sp_get_latest_request')) {
    function sp_get_latest_request(mysqli $connect, int $idPengguna)
    {
        sp_ensure_tables($connect);
        $table = sp_request_table_name($connect);
        $selectCols = ['id', 'id_pengguna', 'jumlah', 'bukti_transfer'];
        foreach (['status', 'alasan_penolakan', 'submitted_at', 'decided_at', 'decided_by', 'created_at', 'updated_at', 'bank_tujuan', 'no_rekening_tujuan', 'atas_nama_tujuan', 'catatan_user'] as $col) {
            if (sp_column_exists($connect, $table, $col)) {
                $selectCols[] = $col;
            }
        }
        $stmt = $connect->prepare("SELECT " . implode(', ', $selectCols) . " FROM {$table} WHERE id_pengguna = ? ORDER BY id DESC LIMIT 1");
        if (!$stmt) {
            return null;
        }
        $stmt->bind_param('i', $idPengguna);
        $stmt->execute();
        $res = $stmt->get_result();
        $row = ($res && $res->num_rows > 0) ? $res->fetch_assoc() : null;
        $stmt->close();
        return $row ?: null;
    }
}

if (!function_exists('sp_has_lunas')) {
    function sp_has_lunas(mysqli $connect, int $idPengguna)
    {
        $sudah = false;

        if (sp_table_exists($connect, 'simpanan_pokok')) {
            $hasStatusCol = sp_column_exists($connect, 'simpanan_pokok', 'status');
            $hasIdPenggunaCol = sp_column_exists($connect, 'simpanan_pokok', 'id_pengguna');
            if ($hasIdPenggunaCol) {
                if ($hasStatusCol) {
                    $q = $connect->prepare("SELECT id FROM simpanan_pokok WHERE id_pengguna = ? AND LOWER(TRIM(status)) IN ('lunas','approved','success','paid','selesai') LIMIT 1");
                } else {
                    $q = $connect->prepare("SELECT id FROM simpanan_pokok WHERE id_pengguna = ? LIMIT 1");
                }
                if ($q) {
                    $q->bind_param('i', $idPengguna);
                    $q->execute();
                    if ($q->get_result()->num_rows > 0) {
                        $sudah = true;
                    }
                    $q->close();
                }
            }
        }

        if ($sudah) {
            return true;
        }

        $jenisNameCol = 'nama';
        $chk = $connect->query("SHOW COLUMNS FROM jenis_tabungan LIKE 'nama'");
        if (!($chk && $chk->num_rows > 0)) {
            $jenisNameCol = 'nama_jenis';
        }

        $jenisId = null;
        $jq = $connect->prepare("SELECT id FROM jenis_tabungan WHERE $jenisNameCol = 'Simpanan Pokok' LIMIT 1");
        if ($jq) {
            $jq->execute();
            $jr = $jq->get_result();
            if ($jr && $jr->num_rows > 0) {
                $jenisId = (int)$jr->fetch_assoc()['id'];
            }
            $jq->close();
        }

        if ($jenisId !== null) {
            $hasStatusCol = sp_column_exists($connect, 'tabungan_masuk', 'status');
            if ($hasStatusCol) {
                $sq = $connect->prepare("SELECT id FROM tabungan_masuk WHERE id_pengguna = ? AND id_jenis_tabungan = ? AND (LOWER(TRIM(status)) IN ('berhasil','lunas','approved','success','paid','selesai') OR status IS NULL OR status = '') LIMIT 1");
            } else {
                $sq = $connect->prepare("SELECT id FROM tabungan_masuk WHERE id_pengguna = ? AND id_jenis_tabungan = ? LIMIT 1");
            }
            if ($sq) {
                $sq->bind_param('ii', $idPengguna, $jenisId);
                $sq->execute();
                if ($sq->get_result()->num_rows > 0) {
                    $sudah = true;
                }
                $sq->close();
            }
        }

        return $sudah;
    }
}
