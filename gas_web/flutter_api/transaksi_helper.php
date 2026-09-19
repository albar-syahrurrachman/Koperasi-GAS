<?php
/**
 * Simple schema-safe helper to insert a row into `transaksi`.
 * Usage: require_once 'transaksi_helper.php'; record_transaction($connect, $payload);
 * payload is an associative array with keys matching columns in `transaksi` (e.g., 'no_keluar','nama','id_tabungan','kegiatan','jumlah_masuk','jumlah_keluar','tanggal','petugas','jenis_transaksi','keterangan','saldo_sebelum','saldo_sesudah')
 * 
 * FLAG: IS_SETOR_MANUAL_ADMIN
 * - Jika flag ini true, helper akan SKIP kolom 'no_keluar' dari payload
 * - Ini untuk mencegah error "Unknown column no_keluar" saat setor manual admin
 */
function transaksi_get_schema_info($connect, $refresh = false) {
    static $cache = null;

    if ($cache !== null && !$refresh) {
        return $cache;
    }

    $fields = [];
    $types = [];
    $nullability = [];
    $defaults = [];

    $res = $connect->query("SHOW COLUMNS FROM transaksi");
    if ($res) {
        while ($r = $res->fetch_assoc()) {
            $f = (string)($r['Field'] ?? '');
            if ($f === '') continue;
            $fields[] = $f;
            $types[$f] = (string)($r['Type'] ?? '');
            $nullability[$f] = strtoupper((string)($r['Null'] ?? 'YES'));
            $defaults[$f] = $r['Default'] ?? null;
        }
    }

    $cache = [
        'fields' => $fields,
        'types' => $types,
        'nullability' => $nullability,
        'defaults' => $defaults,
    ];

    return $cache;
}

function transaksi_parse_enum_values($enumType) {
    $values = [];
    $enumType = (string)$enumType;
    if (!preg_match_all("/'((?:[^'\\\\]|\\\\.)*)'/", $enumType, $m)) {
        return $values;
    }
    foreach (($m[1] ?? []) as $raw) {
        $values[] = stripcslashes($raw);
    }
    return $values;
}

function transaksi_ensure_jenis_supported($connect, $jenis) {
    $jenis = trim((string)$jenis);
    if ($jenis === '') return true;

    $schema = transaksi_get_schema_info($connect);
    $fields = $schema['fields'] ?? [];
    if (!in_array('jenis_transaksi', $fields, true)) {
        return true;
    }

    $typeDef = (string)(($schema['types'] ?? [])['jenis_transaksi'] ?? '');
    if (stripos($typeDef, 'enum(') !== 0) {
        return true;
    }

    $allowed = transaksi_parse_enum_values($typeDef);
    if (in_array($jenis, $allowed, true)) {
        return true;
    }

    $allowed[] = $jenis;
    $allowed = array_values(array_unique($allowed));
    if (empty($allowed)) return false;

    $enumSql = [];
    foreach ($allowed as $v) {
        $enumSql[] = "'" . $connect->real_escape_string((string)$v) . "'";
    }

    $isNullable = strtoupper((string)(($schema['nullability'] ?? [])['jenis_transaksi'] ?? 'YES')) === 'YES';
    $defaultVal = ($schema['defaults'] ?? [])['jenis_transaksi'] ?? null;

    $alter = "ALTER TABLE transaksi MODIFY COLUMN jenis_transaksi ENUM(" . implode(', ', $enumSql) . ")";
    $alter .= $isNullable ? ' NULL' : ' NOT NULL';
    if ($defaultVal !== null) {
        $alter .= " DEFAULT '" . $connect->real_escape_string((string)$defaultVal) . "'";
    }

    $ok = @$connect->query($alter);
    if ($ok) {
        transaksi_get_schema_info($connect, true);
        return true;
    }

    @file_put_contents(
        __DIR__ . '/transaksi_helper.log',
        date('c') . " ENSURE_JENIS_FAILED jenis={$jenis} sql={$alter} err=" . $connect->error . "\n",
        FILE_APPEND
    );
    return false;
}

function transaksi_fallback_jenis($jenis) {
    $j = strtolower(trim((string)$jenis));
    if ($j === 'pinjaman_biasa' || $j === 'pinjaman_kredit' || $j === 'pinjaman') {
        return 'penarikan';
    }
    return $jenis;
}

function record_transaction($connect, $payload = []) {
    if (!is_array($payload) || empty($payload)) return false;
    
    // DEFENSIVE: Jika ini setor manual admin, SKIP no_keluar dari payload
    $isSetorManualAdmin = defined('IS_SETOR_MANUAL_ADMIN') ? (bool)constant('IS_SETOR_MANUAL_ADMIN') : false;
    if ($isSetorManualAdmin) {
        unset($payload['no_keluar']);
    }

    if (isset($payload['jenis_transaksi']) && $payload['jenis_transaksi'] !== null) {
        $requestedJenis = trim((string)$payload['jenis_transaksi']);
        if ($requestedJenis !== '') {
            $jenisOk = transaksi_ensure_jenis_supported($connect, $requestedJenis);
            if (!$jenisOk) {
                $fallbackJenis = transaksi_fallback_jenis($requestedJenis);
                if ($fallbackJenis !== $requestedJenis && transaksi_ensure_jenis_supported($connect, $fallbackJenis)) {
                    $payload['jenis_transaksi'] = $fallbackJenis;
                    $ket = isset($payload['keterangan']) ? (string)$payload['keterangan'] : '';
                    $payload['keterangan'] = trim($ket . ' [JENIS_ASLI:' . $requestedJenis . ']');
                }
            }
        }
    }
    
    // Discover which columns exist in transaksi table once
    static $cols = null;
    if ($cols === null) {
        $schema = transaksi_get_schema_info($connect);
        $cols = $schema['fields'] ?? [];
    }

    if (empty($cols)) return false; // transaksi table missing

    $insertCols = [];
    $insertVals = [];

    foreach ($payload as $k => $v) {
        if (in_array($k, $cols, true)) {
            $insertCols[] = $k;
            if (is_null($v)) {
                $insertVals[] = 'NULL';
            } else {
                // escape string values
                $insertVals[] = "'" . $connect->real_escape_string((string)$v) . "'";
            }
        }
    }

    if (empty($insertCols)) return false;

    $sql = "INSERT INTO transaksi (" . implode(', ', $insertCols) . ") VALUES (" . implode(', ', $insertVals) . ")";
    $ok = $connect->query($sql);
    if ($ok) {
        $insert_id = $connect->insert_id;
        // Auto-generate no_transaksi
        $jenis = isset($payload['jenis_transaksi']) ? $payload['jenis_transaksi'] : '';
        if ($insert_id > 0 && !empty($jenis)) {
            require_once __DIR__ . '/no_transaksi_helper.php';
            generate_no_transaksi($connect, $insert_id, $jenis);
        }
        return $insert_id;
    }
    // log error
    @file_put_contents(__DIR__ . '/transaksi_helper.log', date('c') . " RECORD_TRANSACTION_FAILED sql=" . $sql . " err=" . $connect->error . "\n", FILE_APPEND);
    return false;
}

