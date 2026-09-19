<?php
/**
 * Dashboard helper utilities to keep admin and petugas views consistent
 * and resilient against schema differences between legacy and new database versions.
 */

if (!function_exists('dashboard_table_exists')) {
    function dashboard_table_exists($con, $table)
    {
        $escaped = $con->real_escape_string($table);
        $result = $con->query("SHOW TABLES LIKE '{$escaped}'");
        return $result && $result->num_rows > 0;
    }
}

if (!function_exists('dashboard_column_exists')) {
    function dashboard_column_exists($con, $table, $column)
    {
        if (!dashboard_table_exists($con, $table)) {
            return false;
        }
        $escaped = $con->real_escape_string($column);
        $result = $con->query("SHOW COLUMNS FROM `{$table}` LIKE '{$escaped}'");
        return $result && $result->num_rows > 0;
    }
}

if (!function_exists('dashboard_find_column')) {
    function dashboard_find_column($con, $table, $candidates)
    {
        foreach ($candidates as $column) {
            if (dashboard_column_exists($con, $table, $column)) {
                return $column;
            }
        }
        return null;
    }
}

if (!function_exists('dashboard_find_table')) {
    function dashboard_find_table($con, array $candidates)
    {
        foreach ($candidates as $table) {
            if (dashboard_table_exists($con, $table)) {
                return $table;
            }
        }
        return null;
    }
}

if (!function_exists('dashboard_pick_column')) {
    function dashboard_pick_column($con, $table, array $candidates, &$matchedKey = null)
    {
        foreach ($candidates as $candidate) {
            if (is_array($candidate)) {
                $column = $candidate['column'] ?? null;
                $key = $candidate['key'] ?? $column;
            } else {
                $column = $candidate;
                $key = $candidate;
            }

            if (!$column) {
                continue;
            }

            if (dashboard_column_exists($con, $table, $column)) {
                $matchedKey = $key;
                return $column;
            }
        }

        return null;
    }
}

if (!function_exists('dashboard_get_transaction_sources')) {
    function dashboard_get_transaction_sources()
    {
        return [
            'deposit' => [
                    ['table' => 'tabungan_masuk', 'amount' => 'jumlah', 'date' => 'created_at'],
                    ['table' => 'mulai_nabung', 'amount' => 'jumlah', 'date' => 'updated_at', 'where' => "LOWER(`status`) IN ('berhasil','approved','disetujui','success')"],
            ['table' => 't_masuk', 'amount' => 'jumlah', 'date' => 'tanggal'],
                    ['table' => 'tabungan', 'amount' => 'jumlah', 'date' => 'tanggal', 'where' => "jenis='masuk'"],
                    ['table' => 'transaksi', 'amount' => 'jumlah_masuk', 'date' => 'tanggal']
            ],
            'withdraw' => [
                    ['table' => 'tabungan_keluar', 'amount' => 'jumlah', 'date' => 'created_at'],
            ['table' => 't_keluar', 'amount' => 'jumlah', 'date' => 'tanggal'],
                    ['table' => 'tabungan', 'amount' => 'jumlah', 'date' => 'tanggal', 'where' => "jenis='keluar'"],
                    ['table' => 'transaksi', 'amount' => 'jumlah_keluar', 'date' => 'tanggal']
            ],
            'transfer' => [
                    ['table' => 'transfer', 'amount' => 'jumlah', 'date' => 'tanggal'],
            ['table' => 't_transfer', 'amount' => 'nominal', 'date' => 'tanggal'],
                    ['table' => 'transaksi', 'amount' => 'jumlah_masuk', 'date' => 'tanggal', 'where' => "kegiatan='transfer' OR kegiatan='Transfer' OR kegiatan='TF'" ]
            ]
        ];
    }
}

if (!function_exists('dashboard_user_savings_allowed_names')) {
    function dashboard_user_savings_allowed_names()
    {
        return [
            'Tabungan Sukarela',
            'Simpanan Sukarela',
            'Tabungan Pelajar',
            'Tabungan Lebaran',
            'Tabungan Qurban',
            'Tabungan Aqiqah',
            'Tabungan Umroh',
            'Tabungan Investasi',
            'Tabungan Daerah',
            'Dividen',  // ← DITAMBAHKAN: agar setoran & pencairan Dividen masuk kalkulasi dashboard
            'SHU',      // ← DITAMBAHKAN: agar setoran & pencairan SHU masuk kalkulasi dashboard
        ];
    }
}

if (!function_exists('dashboard_get_user_savings_jenis_ids')) {
    function dashboard_get_user_savings_jenis_ids($con)
    {
        static $cache = null;
        if ($cache !== null) {
            return $cache;
        }

        $cache = [];
        if (!dashboard_table_exists($con, 'jenis_tabungan')) {
            return $cache;
        }

        $nameCol = dashboard_find_column($con, 'jenis_tabungan', ['nama', 'nama_jenis']);
        if (!$nameCol || !dashboard_column_exists($con, 'jenis_tabungan', 'id')) {
            return $cache;
        }

        $allowedNames = dashboard_user_savings_allowed_names();
        $escapedNames = array_map(function ($name) use ($con) {
            return "'" . $con->real_escape_string($name) . "'";
        }, $allowedNames);

        if (empty($escapedNames)) {
            return $cache;
        }

        $sql = "SELECT id FROM jenis_tabungan WHERE `{$nameCol}` IN (" . implode(',', $escapedNames) . ")";
        if ($result = $con->query($sql)) {
            while ($row = $result->fetch_assoc()) {
                $id = intval($row['id'] ?? 0);
                if ($id > 0) {
                    $cache[] = $id;
                }
            }
        }

        $cache = array_values(array_unique($cache));
        return $cache;
    }
}

if (!function_exists('dashboard_build_date_clause')) {
    function dashboard_build_date_clause($field, $range, $offset = 0)
    {
        $fieldExpr = sprintf('DATE(`%s`)', $field);
        switch ($range) {
            case 'today':
                return "DATE(`{$field}`) = DATE(NOW())";
            case 'week':
                return sprintf('YEARWEEK(`%s`, 1) = YEARWEEK(NOW(), 1)', $field);
            case 'month':
                return sprintf("DATE_FORMAT(`%s`, '%%Y-%%m') = DATE_FORMAT(NOW(), '%%Y-%%m')", $field);
            case 'day_offset':
                $offset = max(0, (int)$offset);
                return "DATE(`{$field}`) = DATE(NOW()) - INTERVAL {$offset} DAY";
            case 'date':
                if ($offset instanceof DateTime) {
                    $dateStr = $offset->format('Y-m-d');
                } else {
                    $dateStr = (string)$offset;
                }
                return "{$fieldExpr} = '{$dateStr}'";
            default:
                return '1=1';
        }
    }
}

if (!function_exists('dashboard_sum_transaction')) {
    function dashboard_sum_transaction($con, $type, $range = 'today', $offset = 0)
    {
        $sources = dashboard_get_transaction_sources();
        if (!isset($sources[$type])) {
            return 0.0;
        }

        $sourcesToIterate = $sources[$type];
        if ($type === 'transfer') {
            $preferred = ['t_transfer', 'transfer'];
            $selected = [];
            foreach ($preferred as $pt) {
                if (dashboard_table_exists($con, $pt)) {
                    if ($pt === 't_transfer') {
                        $selected[] = ['table' => 't_transfer', 'amount' => 'nominal', 'date' => 'tanggal'];
                    } else {
                        $selected[] = ['table' => 'transfer', 'amount' => 'jumlah', 'date' => 'tanggal'];
                    }
                    break;
                }
            }

            if (!empty($selected)) {
                $sourcesToIterate = $selected;
            } else {
                if (!dashboard_table_exists($con, 'transaksi')) return 0.0;
                $amountCol = dashboard_find_column($con, 'transaksi', ['jumlah','nominal','jumlah_masuk','jumlah_keluar','amount']);
                $dateCol = dashboard_find_column($con, 'transaksi', ['tanggal','created_at','updated_at']);
                $whereClauses = [];
                if (dashboard_column_exists($con, 'transaksi', 'jenis_transaksi')) {
                    $whereClauses[] = "(LOWER(`jenis_transaksi`) LIKE '%transfer%' AND LOWER(`jenis_transaksi`) LIKE '%keluar%')";
                }
                if (dashboard_column_exists($con, 'transaksi', 'kegiatan')) {
                    $whereClauses[] = "(LOWER(`kegiatan`) LIKE '%transfer%' AND LOWER(`kegiatan`) LIKE '%keluar%')";
                }
                if (dashboard_column_exists($con, 'transaksi', 'keterangan')) {
                    $whereClauses[] = "(LOWER(`keterangan`) LIKE '%transfer%' AND LOWER(`keterangan`) LIKE '%keluar%')";
                }

                if (empty($whereClauses) || !$amountCol || !$dateCol) {
                    return 0.0;
                }

                $sourcesToIterate = [[
                    'table' => 'transaksi',
                    'amount' => $amountCol,
                    'date' => $dateCol,
                    'where' => '(' . implode(' OR ', $whereClauses) . ')'
                ]];
            }
        }

        $firstValidTotal = null;
        foreach ($sourcesToIterate as $source) {
            $table = $source['table'];
            if (!dashboard_table_exists($con, $table)) {
                continue;
            }

            $amountFieldName = $source['amount'] ?? 'jumlah';
            $dateField = $source['date'] ?? 'tanggal';
            if (!dashboard_column_exists($con, $table, $dateField) || !dashboard_column_exists($con, $table, $amountFieldName)) {
                continue;
            }

            $amountField = sprintf('`%s`', $amountFieldName);
            $whereParts = [dashboard_build_date_clause($dateField, $range, $offset)];
            if (!empty($source['where'])) {
                $whereParts[] = $source['where'];
            }

            if ($table === 'tabungan_masuk' && dashboard_column_exists($con, $table, 'status')) {
                $whereParts[] = "(LOWER(`status`) IN ('berhasil','disetujui','approved','success') OR `status` IS NULL)";
            }
            if ($table === 'tabungan_keluar' && dashboard_column_exists($con, $table, 'status')) {
                $whereParts[] = "LOWER(`status`) IN ('berhasil','disetujui','approved','success','completed')";
            }
            if (($table === 'tabungan_masuk' || $table === 'tabungan_keluar') && dashboard_column_exists($con, $table, 'id_jenis_tabungan')) {
                $allowedJenisIds = dashboard_get_user_savings_jenis_ids($con);
                if (!empty($allowedJenisIds)) {
                    $whereParts[] = "`id_jenis_tabungan` IN (" . implode(',', array_map('intval', $allowedJenisIds)) . ")";
                } else {
                    $whereParts[] = '1=0';
                }
            }
            if ($table === 'mulai_nabung' && dashboard_column_exists($con, $table, 'status')) {
                $whereParts[] = "LOWER(`status`) IN ('berhasil','approved','disetujui','success')";
            }

            $whereSql = implode(' AND ', $whereParts);
            $query = sprintf(
                'SELECT COALESCE(SUM(%s), 0) AS total FROM `%s` WHERE %s',
                $amountField,
                $table,
                $whereSql
            );

            if ($result = $con->query($query)) {
                $row = $result->fetch_object();
                $total = (float)$row->total;
                if ($firstValidTotal === null) {
                    $firstValidTotal = $total;
                }
                if ($total > 0.0) {
                    return $total;
                }
            }
        }

        return (float)($firstValidTotal ?? 0.0);
    }
}

if (!function_exists('dashboard_sum_net_balance')) {
    function dashboard_sum_net_balance($con)
    {
        $allowedJenisIds = dashboard_get_user_savings_jenis_ids($con);
        if (empty($allowedJenisIds)) {
            return 0.0;
        }

        $jenisInSql = implode(',', array_map('intval', $allowedJenisIds));

        $totalMasuk = 0.0;
        if (dashboard_table_exists($con, 'tabungan_masuk') && dashboard_column_exists($con, 'tabungan_masuk', 'jumlah')) {
            $whereParts = ["`id_jenis_tabungan` IN ({$jenisInSql})"];
            if (dashboard_column_exists($con, 'tabungan_masuk', 'status')) {
                $whereParts[] = "(LOWER(`status`) IN ('berhasil','lunas','approved','success','paid','selesai') OR `status` IS NULL OR `status` = '')";
            }

            $qIn = "SELECT COALESCE(SUM(jumlah),0) AS total FROM tabungan_masuk WHERE " . implode(' AND ', $whereParts);
            if ($rIn = $con->query($qIn)) {
                $rowIn = $rIn->fetch_assoc();
                $totalMasuk = (float)($rowIn['total'] ?? 0);
            }
        }

        $totalKeluar = 0.0;
        if (dashboard_table_exists($con, 'tabungan_keluar') && dashboard_column_exists($con, 'tabungan_keluar', 'jumlah')) {
            $whereParts = ["`id_jenis_tabungan` IN ({$jenisInSql})"];
            if (dashboard_column_exists($con, 'tabungan_keluar', 'status')) {
                if (dashboard_column_exists($con, 'tabungan_keluar', 'metode')) {
                    $whereParts[] = "((LOWER(TRIM(COALESCE(`metode`,''))) IN ('tunai_kantor','tunai kantor','tunai-kantor') AND LOWER(`status`) = 'completed') OR (LOWER(TRIM(COALESCE(`metode`,''))) NOT IN ('tunai_kantor','tunai kantor','tunai-kantor') AND LOWER(`status`) IN ('approved','completed','berhasil','success')))";
                } else {
                    $whereParts[] = "LOWER(`status`) IN ('approved','completed','berhasil','success')";
                }
            }

            $qOut = "SELECT COALESCE(SUM(jumlah),0) AS total FROM tabungan_keluar WHERE " . implode(' AND ', $whereParts);
            if ($rOut = $con->query($qOut)) {
                $rowOut = $rOut->fetch_assoc();
                $totalKeluar = (float)($rowOut['total'] ?? 0);
            }
        }

        return (float)($totalMasuk - $totalKeluar);
    }
}

if (!function_exists('dashboard_sum_net_balance_range')) {
    function dashboard_sum_net_balance_range($con, $range = 'today')
    {
        $deposit = dashboard_sum_transaction($con, 'deposit', $range);
        $withdraw = dashboard_sum_transaction($con, 'withdraw', $range);
        return $deposit - $withdraw;
    }
}

if (!function_exists('dashboard_sum_loan_payments')) {
    function dashboard_sum_loan_payments($con, $range = 'today', $offset = 0)
    {
        $total = 0.0;
        if (!dashboard_table_exists($con, 'cicilan_pembayaran')) {
            return $total;
        }

        $amountCol = dashboard_find_column($con, 'cicilan_pembayaran', ['jumlah_cicilan', 'amount', 'nominal']);
        $statusCol = dashboard_find_column($con, 'cicilan_pembayaran', ['status']);
        $dateCol = dashboard_find_column($con, 'cicilan_pembayaran', ['tanggal_pembayaran', 'paid_at', 'updated_at', 'created_at']);

        if (!$amountCol || !$statusCol) {
            return $total;
        }

        $whereParts = ["LOWER(`{$statusCol}`) IN ('paid','lunas','dibayar','success','berhasil')"];
        if ($dateCol) {
            if ($range === 'day_offset') {
                $whereParts[] = dashboard_build_date_clause($dateCol, 'day_offset', $offset);
            } elseif ($range === 'today') {
                $whereParts[] = dashboard_build_date_clause($dateCol, 'today');
            } elseif ($range === 'week') {
                $whereParts[] = dashboard_build_date_clause($dateCol, 'week');
            } elseif ($range === 'month') {
                $whereParts[] = dashboard_build_date_clause($dateCol, 'month');
            } elseif ($range === 'date') {
                $whereParts[] = dashboard_build_date_clause($dateCol, 'date', $offset);
            }
        }

        $whereSql = implode(' AND ', $whereParts);
        $q = sprintf('SELECT COALESCE(SUM(`%s`),0) AS total FROM `cicilan_pembayaran` WHERE %s', $amountCol, $whereSql);
        if ($r = $con->query($q)) {
            $row = $r->fetch_assoc();
            $total += floatval($row['total'] ?? 0);
        }

        return (float)$total;
    }
}

if (!function_exists('dashboard_format_currency')) {
    function dashboard_format_currency($value)
    {
        return '<span class="currency-value"><span class="currency-prefix">Rp </span>' . number_format($value, 0, ',', '.') . '</span>';
    }

    if (!function_exists('dashboard_format_currency_no_dot')) {
        function dashboard_format_currency_no_dot($value)
        {
            return '<span class="currency-value"><span class="currency-prefix">Rp </span>' . number_format($value, 0, ',', '.') . '</span>';
        }
    }
}

if (!function_exists('dashboard_sum_loan_disbursements')) {
    function dashboard_sum_loan_disbursements($con, $range = 'today', $offset = 0)
    {
        $tables = ['pinjaman_biasa', 'pinjaman', 'pinjaman_kredit'];
        $total = 0.0;
        $selectedLoanTable = null;

        foreach ($tables as $t) {
            if (!dashboard_table_exists($con, $t)) continue;

            $amountCol = dashboard_find_column($con, $t, ['jumlah_pinjaman', 'jumlah', 'amount', 'nominal']);
            $statusCol = dashboard_find_column($con, $t, ['status', 'state', 'approval_status']);
            if (!$amountCol || !$statusCol) continue;

            $dateCol = dashboard_find_column($con, $t, ['approved_at', 'approved_on', 'updated_at', 'created_at']);

            $whereParts = ["LOWER(`{$statusCol}`) IN ('approved','disetujui','diterima','accepted')"];
            if ($range === 'day_offset' && $dateCol) {
                $whereParts[] = dashboard_build_date_clause($dateCol, 'day_offset', $offset);
            } elseif ($range === 'today' && $dateCol) {
                $whereParts[] = dashboard_build_date_clause($dateCol, 'today');
            } elseif ($range === 'week' && $dateCol) {
                $whereParts[] = dashboard_build_date_clause($dateCol, 'week');
            } elseif ($range === 'month' && $dateCol) {
                $whereParts[] = dashboard_build_date_clause($dateCol, 'month');
            } elseif ($range === 'date' && $dateCol) {
                $whereParts[] = dashboard_build_date_clause($dateCol, 'date', $offset);
            }

            $whereSql = implode(' AND ', $whereParts);
            $q = sprintf('SELECT COALESCE(SUM(`%s`),0) AS total FROM `%s` WHERE %s', $amountCol, $t, $whereSql);
            if ($r = $con->query($q)) {
                $row = $r->fetch_assoc();
                $total = floatval($row['total'] ?? 0);
                $selectedLoanTable = $t;
                break;
            }
        }

        if ($selectedLoanTable === null && dashboard_table_exists($con, 'transaksi')) {
            $amountCol = dashboard_find_column($con, 'transaksi', ['jumlah_keluar','jumlah','nominal','amount']);
            $typeCol = dashboard_find_column($con, 'transaksi', ['jenis_transaksi','kegiatan','keterangan','type']);
            if ($amountCol && $typeCol) {
                $transDateCol = dashboard_find_column($con, 'transaksi', ['tanggal','created_at','updated_at']);
                $whereParts = ["(LOWER(`{$typeCol}`) LIKE '%pinjaman%' OR LOWER(`{$typeCol}`) LIKE '%pinjaman_approved%')"];
                if ($range === 'day_offset' && $transDateCol) {
                    $whereParts[] = dashboard_build_date_clause($transDateCol, 'day_offset', $offset);
                } elseif ($range === 'today' && $transDateCol) {
                    $whereParts[] = dashboard_build_date_clause($transDateCol, 'today');
                } elseif ($range === 'week' && $transDateCol) {
                    $whereParts[] = dashboard_build_date_clause($transDateCol, 'week');
                } elseif ($range === 'month' && $transDateCol) {
                    $whereParts[] = dashboard_build_date_clause($transDateCol, 'month');
                }
                $q = sprintf('SELECT COALESCE(SUM(`%s`),0) AS total FROM `transaksi` WHERE %s', $amountCol, implode(' AND ', $whereParts));
                if ($r = $con->query($q)) {
                    $row = $r->fetch_assoc();
                    $total = floatval($row['total'] ?? 0);
                }
            }
        }

        return (float)$total;
    }
}

if (!function_exists('dashboard_generate_chart_payload')) {
    function dashboard_generate_chart_payload($con, $days = 6)
    {
        $labels = [];
        $deposit = [];
        $withdraw = [];
        $transfer = [];

        $monday = new DateTime('monday this week');
        $monday->setTime(0, 0, 0);

        $dateKeys = [];
        for ($i = 0; $i < 7; $i++) {
            $d = clone $monday;
            $d->modify("+{$i} days");
            $labels[] = $d->format('d/m/Y');

            $dateYmd = $d->format('Y-m-d');
            $dateKeys[] = $dateYmd;

            $deposit[] = round(dashboard_sum_transaction($con, 'deposit', 'date', $dateYmd), 2);
            $withdraw[] = round(dashboard_sum_loan_disbursements($con, 'date', $dateYmd), 2);
            $transfer[] = 0.0;
        }

        return [
            'labels' => $labels,
            'date_keys' => $dateKeys,
            'deposit' => $deposit,
            'withdraw' => $withdraw,
            'transfer' => $transfer,
        ];
    }
}

if (!function_exists('dashboard_count_active_members')) {
    function dashboard_count_active_members($con)
    {
        if (dashboard_table_exists($con, 'pengguna') && dashboard_column_exists($con, 'pengguna', 'status_akun')) {
            $query = "SELECT COUNT(*) AS total FROM pengguna WHERE LOWER(status_akun) IN ('approved', 'verified')";
            if ($result = $con->query($query)) {
                $row = $result->fetch_assoc();
                return (int)($row['total'] ?? 0);
            }
        }

        if (dashboard_table_exists($con, 'pengguna') && dashboard_column_exists($con, 'pengguna', 'status')) {
            $query = "SELECT COUNT(*) AS total FROM pengguna WHERE LOWER(status) != 'pending'";
            if ($result = $con->query($query)) {
                $row = $result->fetch_assoc();
                return (int)($row['total'] ?? 0);
            }
        }

        if (dashboard_table_exists($con, 'pengguna')) {
            $query = "SELECT COUNT(*) AS total FROM pengguna";
            if ($result = $con->query($query)) {
                $row = $result->fetch_assoc();
                return (int)($row['total'] ?? 0);
            }
        }

        return 0;
    }
}

if (!function_exists('dashboard_total_koperasi_balance')) {
    /**
     * Compute Total Saldo Koperasi:
     *
     * Total Saldo Koperasi =
     *   (+) Total Tabungan Masuk (exclude Simpanan Pokok & Wajib)
     *   (-) Total Pencairan Tabungan (tabungan_keluar status approved/completed)
     *   (-) Total Pinjaman Dicairkan (pinjaman_biasa + pinjaman_kredit status approved/berjalan/lunas)
     *   (+) Total Cicilan Dibayar (cicilan_pembayaran status paid)
     *   (+) Total Simpanan Pokok (simpanan_pokok status lunas)
     *   (+) Total Simpanan Wajib (simpanan_wajib status lunas)
     *
     * NOTE: Dividen & SHU sudah otomatis masuk di totalMasuk & totalKeluar
     * karena query hanya exclude Simpanan Pokok & Wajib.
     */
    function dashboard_total_koperasi_balance($con)
    {
        // 1) Total Tabungan Masuk (+) — exclude Simpanan Pokok & Wajib
        // Dividen & SHU sudah otomatis terhitung di sini karena tidak di-exclude
        $totalMasuk = 0.0;
        if (dashboard_table_exists($con, 'tabungan_masuk')) {
            try {
                $q = "SELECT COALESCE(SUM(tm.jumlah), 0) AS total 
                      FROM tabungan_masuk tm
                      WHERE tm.id_jenis_tabungan NOT IN (
                          SELECT id FROM jenis_tabungan 
                          WHERE nama_jenis LIKE '%Simpanan Pokok%' 
                             OR nama_jenis LIKE '%Simpanan Wajib%'
                      )";
                if ($r = $con->query($q)) {
                    $row = $r->fetch_assoc();
                    $totalMasuk = floatval($row['total'] ?? 0);
                }
            } catch (Exception $e) {
                $q = "SELECT COALESCE(SUM(jumlah), 0) AS total FROM tabungan_masuk";
                if ($r = $con->query($q)) {
                    $row = $r->fetch_assoc();
                    $totalMasuk = floatval($row['total'] ?? 0);
                }
            }
        }

        // 2) Total Tabungan Keluar (-)
        // Dividen & SHU sudah otomatis terhitung di sini (tidak ada filter jenis)
        $totalKeluar = 0.0;
        if (dashboard_table_exists($con, 'tabungan_keluar')) {
            $q = "SELECT COALESCE(SUM(jumlah), 0) AS total FROM tabungan_keluar
                  WHERE LOWER(status) IN ('berhasil','approved','disetujui','success','completed')";
            if ($r = $con->query($q)) {
                $row = $r->fetch_assoc();
                $totalKeluar = floatval($row['total'] ?? 0);
            }
        }

        // NOTE: loan-related components removed from main balance formula.

        // 6) Total Simpanan Pokok (+)
        $totalPokok = 0.0;
        if (dashboard_table_exists($con, 'simpanan_pokok')) {
            $q = "SELECT COALESCE(SUM(jumlah), 0) AS total FROM simpanan_pokok
                  WHERE status = 'lunas' OR status IS NULL";
            if ($r = $con->query($q)) {
                $row = $r->fetch_assoc();
                $totalPokok = floatval($row['total'] ?? 0);
            }
        }

        // 7) Total Simpanan Wajib (+)
        $totalWajib = 0.0;
        if (dashboard_table_exists($con, 'simpanan_wajib')) {
            $q = "SELECT COALESCE(SUM(jumlah), 0) AS total FROM simpanan_wajib
                  WHERE status = 'lunas' OR status IS NULL";
            if ($r = $con->query($q)) {
                $row = $r->fetch_assoc();
                $totalWajib = floatval($row['total'] ?? 0);
            }
        }

        // Formula Total Saldo Koperasi
        $totalSaldo = $totalMasuk
                - $totalKeluar
                + $totalPokok
                + $totalWajib;

        // Fallback: hanya aktif jika SEMUA sumber benar-benar kosong
        if ($totalMasuk == 0.0 && $totalPokok == 0.0 && $totalWajib == 0.0) {
            if (dashboard_table_exists($con, 'pengguna') && dashboard_column_exists($con, 'pengguna', 'saldo')) {
                $query = "SELECT COALESCE(SUM(saldo), 0) AS total_saldo FROM pengguna";
                if ($result = $con->query($query)) {
                    $row = $result->fetch_assoc();
                    return (float)($row['total_saldo'] ?? 0);
                }
            }
        }

        return (float)$totalSaldo;
    }

    if (!function_exists('dashboard_total_koperasi_balance_details')) {
        function dashboard_total_koperasi_balance_details($con)
        {
            $ledgerTotal = dashboard_total_koperasi_balance($con);
            $penggunaTotal = 0.0;
            if (dashboard_table_exists($con, 'pengguna') && dashboard_column_exists($con, 'pengguna', 'saldo')) {
                $query = "SELECT COALESCE(SUM(saldo), 0) AS total_saldo FROM pengguna";
                if ($result = $con->query($query)) {
                    $row = $result->fetch_assoc();
                    $penggunaTotal = (float)($row['total_saldo'] ?? 0);
                }
            }
            return ['ledger' => $ledgerTotal, 'pengguna' => $penggunaTotal, 'diff' => $ledgerTotal - $penggunaTotal];
        }
    }

    if (!function_exists('dashboard_kas_pinjaman')) {
        function dashboard_kas_pinjaman($con)
        {
            $totalPinjamanBiasa = 0.0;
            if (dashboard_table_exists($con, 'pinjaman_biasa')) {
                $q = "SELECT COALESCE(SUM(jumlah_pinjaman), 0) AS total FROM pinjaman_biasa
                      WHERE LOWER(status) IN ('approved', 'berjalan', 'lunas')";
                if ($r = $con->query($q)) {
                    $row = $r->fetch_assoc();
                    $totalPinjamanBiasa = floatval($row['total'] ?? 0);
                }
            }

            $totalPinjamanKredit = 0.0;
            if (dashboard_table_exists($con, 'pinjaman_kredit')) {
                $amountCol = dashboard_find_column($con, 'pinjaman_kredit', ['pokok', 'jumlah_pinjaman', 'jumlah']);
                if ($amountCol) {
                    $q = "SELECT COALESCE(SUM(`{$amountCol}`), 0) AS total FROM pinjaman_kredit
                          WHERE LOWER(status) IN ('approved', 'berjalan', 'lunas')";
                    if ($r = $con->query($q)) {
                        $row = $r->fetch_assoc();
                        $totalPinjamanKredit = floatval($row['total'] ?? 0);
                    }
                }
            }

            $totalCicilan = 0.0;
            if (dashboard_table_exists($con, 'cicilan_pembayaran')) {
                $q = "SELECT COALESCE(SUM(jumlah_cicilan), 0) AS total FROM cicilan_pembayaran
                      WHERE LOWER(status) = 'paid'";
                if ($r = $con->query($q)) {
                    $row = $r->fetch_assoc();
                    $totalCicilan = floatval($row['total'] ?? 0);
                }
            }

            $kasKredit = $totalCicilan - $totalPinjamanBiasa - $totalPinjamanKredit;
            return (float)$kasKredit;
        }
    }

    if (!function_exists('dashboard_total_koperasi_components')) {
        function dashboard_total_koperasi_components($con)
        {
            $totalMasuk = 0.0;
            if (dashboard_table_exists($con, 'tabungan_masuk')) {
                $q = "SELECT COALESCE(SUM(jumlah), 0) AS total FROM tabungan_masuk";
                if ($r = $con->query($q)) { $row = $r->fetch_assoc(); $totalMasuk = floatval($row['total'] ?? 0); }
            }

            $totalKeluar = 0.0;
            if (dashboard_table_exists($con, 'tabungan_keluar')) {
                $q = "SELECT COALESCE(SUM(jumlah), 0) AS total FROM tabungan_keluar
                      WHERE LOWER(status) IN ('berhasil','approved','disetujui','success','completed')";
                if ($r = $con->query($q)) { $row = $r->fetch_assoc(); $totalKeluar = floatval($row['total'] ?? 0); }
            }

            $totalPinjamanBiasa = 0.0;
            if (dashboard_table_exists($con, 'pinjaman_biasa')) {
                $q = "SELECT COALESCE(SUM(jumlah_pinjaman), 0) AS total FROM pinjaman_biasa WHERE LOWER(status) IN ('approved','berjalan','lunas')";
                if ($r = $con->query($q)) { $row = $r->fetch_assoc(); $totalPinjamanBiasa = floatval($row['total'] ?? 0); }
            }

            $totalPinjamanKredit = 0.0;
            if (dashboard_table_exists($con, 'pinjaman_kredit')) {
                $amountCol = dashboard_find_column($con, 'pinjaman_kredit', ['pokok', 'jumlah_pinjaman', 'jumlah']);
                if ($amountCol) {
                    $q = "SELECT COALESCE(SUM(`{$amountCol}`), 0) AS total FROM pinjaman_kredit WHERE LOWER(status) IN ('approved','berjalan','lunas')";
                    if ($r = $con->query($q)) { $row = $r->fetch_assoc(); $totalPinjamanKredit = floatval($row['total'] ?? 0); }
                }
            }

            $totalCicilan = 0.0;
            if (dashboard_table_exists($con, 'cicilan_pembayaran')) {
                $q = "SELECT COALESCE(SUM(jumlah_cicilan), 0) AS total FROM cicilan_pembayaran WHERE LOWER(status) = 'paid'";
                if ($r = $con->query($q)) { $row = $r->fetch_assoc(); $totalCicilan = floatval($row['total'] ?? 0); }
            }

            return [
                'tabungan_masuk'     => $totalMasuk,
                'tabungan_keluar'    => $totalKeluar,
                'pinjaman_biasa'     => $totalPinjamanBiasa,
                'pinjaman_kredit'    => $totalPinjamanKredit,
                'cicilan_dibayar'    => $totalCicilan,
                'balance'            => $totalMasuk - $totalKeluar - $totalPinjamanBiasa - $totalPinjamanKredit + $totalCicilan,
            ];
        }
    }
}

if (!function_exists('dashboard_total_transactions')) {
    function dashboard_total_transactions($con)
    {
        if (dashboard_table_exists($con, 'transaksi')) {
            $whereSql = '1=1';
            if (dashboard_column_exists($con, 'transaksi', 'status')) {
                $whereSql = "LOWER(`status`) IN ('berhasil','disetujui','approved','success','completed')";
            }
            $q = sprintf('SELECT COUNT(*) AS cnt FROM `transaksi` WHERE %s', $whereSql);
            if ($r = $con->query($q)) {
                $row = $r->fetch_assoc();
                return intval($row['cnt'] ?? 0);
            }
        }

        $fallbackSources = [
            ['table' => 'tabungan_masuk', 'status' => "LOWER(`status`) IN ('berhasil','disetujui','approved','success')"],
            ['table' => 'tabungan_keluar', 'status' => "LOWER(`status`) IN ('berhasil','approved','success','completed')"],
            ['table' => 'transfer', 'status' => "LOWER(`status`) IN ('berhasil','sukses','success','completed')"],
        ];

        $total = 0;
        foreach ($fallbackSources as $source) {
            $table = $source['table'];
            if (!dashboard_table_exists($con, $table)) {
                continue;
            }
            $whereSql = '1=1';
            if (dashboard_column_exists($con, $table, 'status') && !empty($source['status'])) {
                $whereSql = $source['status'];
            }
            $q = sprintf('SELECT COUNT(*) AS cnt FROM `%s` WHERE %s', $table, $whereSql);
            if ($r = $con->query($q)) {
                $row = $r->fetch_assoc();
                $total += intval($row['cnt'] ?? 0);
            }
        }

        return $total;
    }
}

if (!function_exists('dashboard_total_pending_topups')) {
    function dashboard_total_pending_topups($con)
    {
        $candidates = ['mulai_nabung', 'pending_transactions', 'pending_transaksi', 'tabungan_masuk', 't_masuk', 'tabungan'];
        $totalPending = 0.0;

        $pendingStates = ['pending', 'menunggu_admin', 'menunggu_penyerahan', 'menunggu', 'waiting'];
        $pendingStatesSql = implode("','", $pendingStates);

        foreach ($candidates as $table) {
            if (!dashboard_table_exists($con, $table)) continue;

            $amountCol = dashboard_find_column($con, $table, ['nominal', 'jumlah', 'amount', 'total']);
            $statusCol = dashboard_find_column($con, $table, ['status', 'state', 'approval_status']);

            if (!$amountCol) continue;

            $whereParts = [];
            if ($statusCol) {
                $whereParts[] = sprintf("LOWER(`%s`) IN ('%s')", $statusCol, $pendingStatesSql);
            }

            if ($table === 'tabungan' && dashboard_column_exists($con, $table, 'jenis')) {
                $whereParts[] = "`jenis` = 'masuk'";
            }

            if (empty($whereParts)) continue;

            $whereSql = implode(' AND ', $whereParts);
            $sql = sprintf("SELECT COALESCE(SUM(%s), 0) AS total_pending FROM `%s` WHERE %s", $amountCol, $table, $whereSql);

            if ($r = $con->query($sql)) {
                $row = $r->fetch_assoc();
                $totalPending = floatval($row['total_pending'] ?? 0);
                break;
            }
        }

        return $totalPending;
    }
}

if (!function_exists('dashboard_count_pending_topups')) {
    function dashboard_count_pending_topups($con)
    {
        $candidates = ['mulai_nabung', 'pending_transactions', 'pending_transaksi', 'tabungan_masuk', 't_masuk', 'tabungan'];
        $totalCount = 0;

        $pendingStates = ['pending', 'menunggu_admin', 'menunggu_penyerahan', 'menunggu', 'waiting'];
        $pendingStatesSql = implode("','", $pendingStates);

        foreach ($candidates as $table) {
            if (!dashboard_table_exists($con, $table)) continue;

            $statusCol = dashboard_find_column($con, $table, ['status', 'state', 'approval_status']);

            $whereParts = [];
            if ($statusCol) {
                $whereParts[] = sprintf("LOWER(`%s`) IN ('%s')", $statusCol, $pendingStatesSql);
            }

            if ($table === 'tabungan' && dashboard_column_exists($con, $table, 'jenis')) {
                $whereParts[] = "`jenis` = 'masuk'";
            }

            if (empty($whereParts)) continue;

            $whereSql = implode(' AND ', $whereParts);
            $sql = sprintf("SELECT COUNT(*) AS total_count FROM `%s` WHERE %s", $table, $whereSql);

            if ($r = $con->query($sql)) {
                $row = $r->fetch_assoc();
                $totalCount = intval($row['total_count'] ?? 0);
                break;
            }
        }

        return $totalCount;
    }
}

if (!function_exists('dashboard_count_pending_activations')) {
    function dashboard_count_pending_activations($con)
    {
        if (!dashboard_table_exists($con, 'pengguna')) return 0;
        $query = "SELECT COUNT(*) AS total FROM pengguna WHERE LOWER(status_akun) = 'pending'";
        if ($result = $con->query($query)) {
            $row = $result->fetch_assoc();
            return (int)($row['total'] ?? 0);
        }
        return 0;
    }
}

if (!function_exists('dashboard_transaction_summary')) {
    function dashboard_transaction_summary($con)
    {
        $types = ['deposit', 'withdraw', 'transfer', 'loan_disbursed', 'loan_payments'];
        $ranges = ['today', 'week', 'month'];
        $summary = [];

        foreach ($types as $type) {
            foreach ($ranges as $range) {
                switch ($type) {
                    case 'loan_disbursed':
                        $summary[$type][$range] = dashboard_sum_loan_disbursements($con, $range);
                        break;
                    case 'loan_payments':
                        $summary[$type][$range] = dashboard_sum_loan_payments($con, $range);
                        break;
                    default:
                        $summary[$type][$range] = dashboard_sum_transaction($con, $type, $range);
                }
            }
        }

        return $summary;
    }
}

if (!function_exists('dashboard_collect_kpis')) {
    function dashboard_collect_kpis($con)
    {
        $balanceDetails = dashboard_total_koperasi_balance_details($con);

        $saldoAnggotaDapatDicairkan = dashboard_sum_net_balance($con);

        return [
            'members'              => dashboard_count_active_members($con),
            'balance'              => $balanceDetails['ledger'] ?? dashboard_total_koperasi_balance($con),
            'balance_pengguna'     => $saldoAnggotaDapatDicairkan,
            'balance_diff'         => $balanceDetails['diff'] ?? 0,
            'pending_topups'       => dashboard_total_pending_topups($con),
            'pending_topups_count' => dashboard_count_pending_topups($con),
            'transactions'         => dashboard_total_transactions($con),
            'kas_pinjaman'         => dashboard_kas_pinjaman($con),
            'staff'                => 0,
        ];
    }
}