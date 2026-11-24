<?php

function rekap_tabungan_has_column($con, $table, $column)
{
    if (!($con instanceof mysqli)) {
        return false;
    }

    $table = preg_replace('/[^a-zA-Z0-9_]/', '', $table);
    if ($table === '') {
        return false;
    }

    $column = $con->real_escape_string($column);
    $sql = "SHOW COLUMNS FROM `{$table}` LIKE '{$column}'";
    $result = $con->query($sql);
    return $result && $result->num_rows > 0;
}

function rekap_tabungan_get_active_member_condition($con)
{
    if (rekap_tabungan_has_column($con, 'pengguna', 'status_akun')) {
        return "LOWER(p.status_akun) IN ('approved', 'verified')";
    }

    if (rekap_tabungan_has_column($con, 'pengguna', 'status')) {
        return "LOWER(p.status) NOT IN ('pending')";
    }

    return '1';
}

function rekap_tabungan_build_search_clause($con, $search)
{
    $search = trim((string)$search);
    if ($search === '') {
        return '';
    }

    $escaped = $con->real_escape_string($search);
    $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $escaped);
    return " AND (LOWER(p.nama_lengkap) LIKE '%" . strtolower($escaped) . "%' OR p.no_hp LIKE '%" . $escaped . "%')";
}

function rekap_tabungan_load_savings_types($con)
{
    if (!rekap_tabungan_has_column($con, 'jenis_tabungan', 'id')) {
        return [];
    }

    $nameColumn = rekap_tabungan_has_column($con, 'jenis_tabungan', 'nama') ? 'nama' : (rekap_tabungan_has_column($con, 'jenis_tabungan', 'nama_jenis') ? 'nama_jenis' : null);
    if ($nameColumn === null) {
        return [];
    }

    $where = "LOWER(`{$nameColumn}`) NOT LIKE '%simpanan pokok%' AND LOWER(`{$nameColumn}`) NOT LIKE '%simpanan wajib%'";
    $sql = "SELECT id, `{$nameColumn}` AS nama FROM jenis_tabungan WHERE {$where} ORDER BY nama ASC";
    $result = $con->query($sql);
    $types = [];

    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $types[intval($row['id'])] = trim($row['nama']);
        }
    }

    return $types;
}

function rekap_tabungan_load_active_members($con, $search = '')
{
    $condition = rekap_tabungan_get_active_member_condition($con);
    $searchClause = rekap_tabungan_build_search_clause($con, $search);
    $hasPhoto = rekap_tabungan_has_column($con, 'pengguna', 'foto_profil');
    $photoCol = $hasPhoto ? ", p.foto_profil" : "";
    $sql = "SELECT p.id, p.nama_lengkap, p.no_hp {$photoCol} FROM pengguna p WHERE {$condition} {$searchClause} ORDER BY p.nama_lengkap ASC";
    $result = $con->query($sql);
    $members = [];

    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $members[] = [
                'id' => intval($row['id']),
                'nama_lengkap' => trim($row['nama_lengkap'] ?? ''),
                'no_hp' => trim($row['no_hp'] ?? ''),
                'foto_profil' => trim($row['foto_profil'] ?? ''),
            ];
        }
    }

    return $members;
}

if (!function_exists('rekap_tabungan_get_photo_url')) {
    function rekap_tabungan_get_photo_url($userId, $filename) {
        if (empty($filename)) return null;
        $secret = defined('PROFILE_IMAGE_SECRET') ? PROFILE_IMAGE_SECRET : 'dev-change-this-secret';
        $exp = time() + 86400;
        $payload = $userId . ':' . $filename . ':' . $exp;
        $sig = hash_hmac('sha256', $payload, $secret);
        return '/gas_web/login/user/foto_profil_image.php?id=' . urlencode($userId) . '&exp=' . $exp . '&sig=' . $sig;
    }
}

function rekap_tabungan_load_balances($con, array $memberIds, array $types)
{
    $balances = [];
    if (empty($memberIds) || empty($types)) {
        return $balances;
    }

    $memberIds = array_map('intval', array_unique($memberIds));
    $typeIds = array_map('intval', array_unique(array_keys($types)));

    $memberList = implode(',', $memberIds);
    $typeList = implode(',', $typeIds);

    $sqlMasuk = "SELECT id_pengguna, id_jenis_tabungan, COALESCE(SUM(jumlah), 0) AS total_masuk FROM tabungan_masuk WHERE id_pengguna IN ({$memberList}) AND id_jenis_tabungan IN ({$typeList}) GROUP BY id_pengguna, id_jenis_tabungan";

    $sqlKeluar = "SELECT id_pengguna, id_jenis_tabungan, COALESCE(SUM(jumlah), 0) AS total_keluar FROM tabungan_keluar WHERE id_pengguna IN ({$memberList}) AND id_jenis_tabungan IN ({$typeList}) AND status = 'completed' GROUP BY id_pengguna, id_jenis_tabungan";

    $masukResult = $con->query($sqlMasuk);
    if ($masukResult) {
        while ($row = $masukResult->fetch_assoc()) {
            $pid = intval($row['id_pengguna']);
            $typeId = intval($row['id_jenis_tabungan']);
            $balances[$pid][$typeId] = floatval($row['total_masuk']);
        }
    }

    $keluarResult = $con->query($sqlKeluar);
    if ($keluarResult) {
        while ($row = $keluarResult->fetch_assoc()) {
            $pid = intval($row['id_pengguna']);
            $typeId = intval($row['id_jenis_tabungan']);
            $balances[$pid][$typeId] = floatval(($balances[$pid][$typeId] ?? 0) - floatval($row['total_keluar']));
        }
    }

    return $balances;
}

function rekap_tabungan_build_rows(array $members, array $types, array $balances)
{
    $totals = array_fill_keys(array_keys($types), 0.0);
    $grandTotal = 0.0;
    $rows = [];

    foreach ($members as $member) {
        $memberId = $member['id'];
        $rowValues = [];
        $rowTotal = 0.0;

        foreach ($types as $typeId => $typeName) {
            $amount = floatval($balances[$memberId][$typeId] ?? 0.0);
            $rowValues[$typeId] = $amount;
            $rowTotal += $amount;
            $totals[$typeId] += $amount;
        }

        $grandTotal += $rowTotal;
        $rows[] = [
            'member' => $member,
            'amounts' => $rowValues,
            'total' => $rowTotal,
        ];
    }

    return [
        'rows' => $rows,
        'totals' => $totals,
        'grand_total' => $grandTotal,
    ];
}

function rekap_tabungan_format_currency($value)
{
    return 'Rp ' . number_format(floatval($value), 0, ',', '.');
}
