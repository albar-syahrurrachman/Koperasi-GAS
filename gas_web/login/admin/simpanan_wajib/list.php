<?php
header('Content-Type: application/json');

require_once __DIR__ . '/../../middleware/Auth.php';
Auth::check();
if (!Auth::isAdmin() && !Auth::isPetugas()) {
    echo json_encode(['success' => false, 'message' => 'Akses ditolak']);
    exit();
}

require_once __DIR__ . '/../../koneksi/config.php';

$storageConfig = __DIR__ . '/../../../flutter_api/storage_config.php';
if (file_exists($storageConfig)) {
    require_once $storageConfig;
}

if (!function_exists('getUserPhotoUrl')) {
    function getUserPhotoUrl($userId, $filename) {
        if (empty($filename) || empty($userId)) return null;
        $secret = defined('PROFILE_IMAGE_SECRET') ? PROFILE_IMAGE_SECRET : 'dev-change-this-secret';
        $exp = time() + 86400; // valid for 24 hours
        $payload = $userId . ':' . $filename . ':' . $exp;
        $sig = hash_hmac('sha256', $payload, $secret);
        return '/gas_web/login/user/foto_profil_image.php?id=' . urlencode($userId) . '&exp=' . $exp . '&sig=' . $sig;
    }
}

$db = (isset($con) && $con instanceof mysqli)
    ? $con
    : ((isset($koneksi) && $koneksi instanceof mysqli) ? $koneksi : null);

if (!($db instanceof mysqli)) {
    echo json_encode(['success' => false, 'message' => 'Database tidak tersedia']);
    exit();
}

/* -----------------------------------------------------------------------
   Helper: cek tabel / kolom
   ----------------------------------------------------------------------- */
function sw_table_exists(mysqli $db, string $tbl): bool {
    $s = $db->real_escape_string($tbl);
    $q = $db->query("SHOW TABLES LIKE '{$s}'");
    return $q && $q->num_rows > 0;
}

function sw_column_exists(mysqli $db, string $tbl, string $col): bool {
    $t = str_replace('`', '``', $tbl);
    $c = $db->real_escape_string($col);
    $q = $db->query("SHOW COLUMNS FROM `{$t}` LIKE '{$c}'");
    return $q && $q->num_rows > 0;
}

/* -----------------------------------------------------------------------
   Parameter request
   ----------------------------------------------------------------------- */
$status  = strtolower(trim((string)($_GET['status'] ?? 'all')));
$allowed = ['all', 'sudah_bayar', 'menunggu_persetujuan', 'belum_bayar'];
if (!in_array($status, $allowed, true)) $status = 'all';

$keyword = trim((string)($_GET['q']      ?? ''));
$bulan   = intval($_GET['bulan']  ?? date('n'));
$tahun   = intval($_GET['tahun']  ?? date('Y'));
$page    = max(1, intval($_GET['page'] ?? 1));
$perPage = intval($_GET['limit'] ?? 10);
if ($perPage <= 0) $perPage = 10;
$userFetchCap = 5000;

if ($bulan < 1 || $bulan > 12)       $bulan = intval(date('n'));
if ($tahun < 2020 || $tahun > 2100)  $tahun = intval(date('Y'));

/* -----------------------------------------------------------------------
   Pastikan tabel ada
   ----------------------------------------------------------------------- */
if (!sw_table_exists($db, 'simpanan_wajib')) {
    echo json_encode(['success' => false, 'message' => 'Tabel simpanan_wajib belum tersedia.']);
    exit();
}

/* -----------------------------------------------------------------------
   Deteksi kolom dinamis
   ----------------------------------------------------------------------- */
$penggunaDateCol = null;
foreach (['created_at', 'tanggal_daftar', 'tgl_daftar', 'registered_at'] as $c) {
    if (sw_column_exists($db, 'pengguna', $c)) { $penggunaDateCol = $c; break; }
}

$penggunaStatusFilter = '';
if (sw_column_exists($db, 'pengguna', 'status_akun')) {
    $approvedStatuses = "'approved','aktif','active','disetujui','verified','terverifikasi','1','true'";
    if (sw_column_exists($db, 'pengguna', 'status_verifikasi')) {
        $penggunaStatusFilter = " WHERE (LOWER(TRIM(COALESCE(p.status_akun,''))) IN ({$approvedStatuses}) OR LOWER(TRIM(COALESCE(p.status_verifikasi,''))) IN ({$approvedStatuses}))";
    } else {
        $penggunaStatusFilter = " WHERE LOWER(TRIM(COALESCE(p.status_akun,''))) IN ({$approvedStatuses})";
    }
}

$swDateCol  = null;
foreach (['tanggal_bayar', 'created_at', 'updated_at'] as $c) {
    if (sw_column_exists($db, 'simpanan_wajib', $c)) { $swDateCol = $c; break; }
}
$swHasStatus = sw_column_exists($db, 'simpanan_wajib', 'status');

/* -----------------------------------------------------------------------
   Ambil daftar pengguna aktif
   ----------------------------------------------------------------------- */
$hasFotoCol = sw_column_exists($db, 'pengguna', 'foto_profil');
$fotoSelect = $hasFotoCol ? ", p.foto_profil" : ", NULL AS foto_profil";
$dateSelect = $penggunaDateCol ? "p.`{$penggunaDateCol}` AS join_date" : "NULL AS join_date";
$hasKeyword = $keyword !== '';
$whereClause = $penggunaStatusFilter;
if ($hasKeyword) {
    $whereClause .= ($whereClause === '' ? ' WHERE ' : ' AND ')
        . "(p.nama_lengkap LIKE ? OR p.no_hp LIKE ?)";
}
$sqlUser = "SELECT p.id, p.nama_lengkap, p.no_hp, {$dateSelect} {$fotoSelect}
            FROM pengguna p{$whereClause}
            ORDER BY p.nama_lengkap ASC"
            . ($hasKeyword ? '' : ' LIMIT ?');
$stmtUser = $db->prepare($sqlUser);
if (!$stmtUser) {
    echo json_encode(['success' => false, 'message' => 'Query pengguna gagal: ' . $db->error]);
    exit();
}
if ($hasKeyword) {
    $likeKeyword = $keyword . '%';
    $stmtUser->bind_param('ss', $likeKeyword, $likeKeyword);
} else {
    $stmtUser->bind_param('i', $userFetchCap);
}
$stmtUser->execute();
$resUser = $stmtUser->get_result();
$users   = [];
while ($row = $resUser->fetch_assoc()) {
    $fotoUrl = !empty($row['foto_profil']) ? getUserPhotoUrl((int)$row['id'], $row['foto_profil']) : null;
    $users[(int)$row['id']] = [
        'id_pengguna'  => (int)$row['id'],
        'nama_lengkap' => (string)($row['nama_lengkap'] ?? '-'),
        'no_hp'        => (string)($row['no_hp']        ?? '-'),
        'foto_profil'  => (string)($row['foto_profil']  ?? ''),
        'foto_url'     => $fotoUrl,
        'join_date'    => (string)($row['join_date']    ?? ''),
    ];
}
$stmtUser->close();

// Fallback: samakan sumber data dengan halaman "Semua Pengguna"
// agar user approved pasti terbaca walau nilai status menyimpan spasi/varian lama.
if (empty($users) && sw_column_exists($db, 'pengguna', 'status_akun')) {
    $fallbackWhere = "WHERE LOWER(TRIM(COALESCE(p.status_akun,''))) = 'approved'
                       OR LOWER(TRIM(COALESCE(p.status_akun,''))) LIKE 'approved%'";
    if ($hasKeyword) {
        $fallbackWhere .= " AND (p.nama_lengkap LIKE ? OR p.no_hp LIKE ?)";
    }
    $sqlUserFallback = "SELECT p.id, p.nama_lengkap, p.no_hp, {$dateSelect} {$fotoSelect}
                        FROM pengguna p
                        {$fallbackWhere}
                        ORDER BY p.nama_lengkap ASC"
                        . ($hasKeyword ? '' : ' LIMIT ?');
    $stmtUserFallback = $db->prepare($sqlUserFallback);
    if ($stmtUserFallback) {
        if ($hasKeyword) {
            $likeKeyword = $keyword . '%';
            $stmtUserFallback->bind_param('ss', $likeKeyword, $likeKeyword);
        } else {
            $stmtUserFallback->bind_param('i', $userFetchCap);
        }
        $stmtUserFallback->execute();
        $resUserFallback = $stmtUserFallback->get_result();
        while ($row = $resUserFallback->fetch_assoc()) {
            $fotoUrl = !empty($row['foto_profil']) ? getUserPhotoUrl((int)$row['id'], $row['foto_profil']) : null;
            $users[(int)$row['id']] = [
                'id_pengguna'  => (int)$row['id'],
                'nama_lengkap' => (string)($row['nama_lengkap'] ?? '-'),
                'no_hp'        => (string)($row['no_hp'] ?? '-'),
                'foto_profil'  => (string)($row['foto_profil'] ?? ''),
                'foto_url'     => $fotoUrl,
                'join_date'    => (string)($row['join_date'] ?? ''),
            ];
        }
        $stmtUserFallback->close();
    }
}

if (empty($users)) {
    echo json_encode([
        'success' => true,
        'summary' => ['total_pengguna' => 0, 'total_anggota' => 0, 'sudah_bayar' => 0, 'menunggu_persetujuan' => 0, 'belum_bayar' => 0],
        'meta'    => ['bulan' => $bulan, 'tahun' => $tahun, 'due_policy' => 'Jatuh tempo +1 bulan dari tanggal daftar'],
        'data'    => [],
    ]);
    exit();
}

/* -----------------------------------------------------------------------
   Ambil data pembayaran per anggota untuk periode yang dipilih
   Deteksi approved vs pending secara terpisah
   ----------------------------------------------------------------------- */
$approvedIn = "'approved','disetujui','lunas','aktif'";
$pendingIn  = "'pending','menunggu','proses'";

if ($swHasStatus && $swDateCol) {
    $sqlPay  = "SELECT id_pengguna,
        MAX(CASE WHEN bulan=? AND tahun=? AND LOWER(COALESCE(status,'')) IN ({$approvedIn}) THEN 1 ELSE 0 END) AS paid_approved,
        MAX(CASE WHEN bulan=? AND tahun=? AND LOWER(COALESCE(status,'')) IN ({$pendingIn})  THEN 1 ELSE 0 END) AS paid_pending,
        MAX(CASE WHEN bulan=? AND tahun=? AND LOWER(COALESCE(status,'')) IN ({$pendingIn})  THEN id ELSE NULL END) AS pending_sw_id,
        MAX(CASE WHEN bulan=? AND tahun=? AND LOWER(COALESCE(status,'')) IN ({$approvedIn}) THEN `{$swDateCol}` ELSE NULL END) AS paid_at
    FROM simpanan_wajib
    WHERE LOWER(COALESCE(status,'')) NOT IN ('rejected','ditolak')
    GROUP BY id_pengguna";
    $bindStr  = 'iiiiiiii';
    $bindVals = [$bulan, $tahun, $bulan, $tahun, $bulan, $tahun, $bulan, $tahun];

} elseif ($swHasStatus) {
    $sqlPay  = "SELECT id_pengguna,
        MAX(CASE WHEN bulan=? AND tahun=? AND LOWER(COALESCE(status,'')) IN ({$approvedIn}) THEN 1 ELSE 0 END) AS paid_approved,
        MAX(CASE WHEN bulan=? AND tahun=? AND LOWER(COALESCE(status,'')) IN ({$pendingIn})  THEN 1 ELSE 0 END) AS paid_pending,
        MAX(CASE WHEN bulan=? AND tahun=? AND LOWER(COALESCE(status,'')) IN ({$pendingIn})  THEN id ELSE NULL END) AS pending_sw_id,
        NULL AS paid_at
    FROM simpanan_wajib
    WHERE LOWER(COALESCE(status,'')) NOT IN ('rejected','ditolak')
    GROUP BY id_pengguna";
    $bindStr  = 'iiiiii';
    $bindVals = [$bulan, $tahun, $bulan, $tahun, $bulan, $tahun];

} elseif ($swDateCol) {
    $sqlPay  = "SELECT id_pengguna,
        MAX(CASE WHEN bulan=? AND tahun=? THEN 1 ELSE 0 END) AS paid_approved,
        0 AS paid_pending,
        NULL AS pending_sw_id,
        MAX(CASE WHEN bulan=? AND tahun=? THEN `{$swDateCol}` ELSE NULL END) AS paid_at
    FROM simpanan_wajib GROUP BY id_pengguna";
    $bindStr  = 'iiii';
    $bindVals = [$bulan, $tahun, $bulan, $tahun];

} else {
    $sqlPay  = "SELECT id_pengguna,
        MAX(CASE WHEN bulan=? AND tahun=? THEN 1 ELSE 0 END) AS paid_approved,
        0 AS paid_pending,
        NULL AS pending_sw_id,
        NULL AS paid_at
    FROM simpanan_wajib GROUP BY id_pengguna";
    $bindStr  = 'ii';
    $bindVals = [$bulan, $tahun];
}

$stmtPay = $db->prepare($sqlPay);
if (!$stmtPay) {
    echo json_encode(['success' => false, 'message' => 'Query pembayaran gagal: ' . $db->error]);
    exit();
}
$stmtPay->bind_param($bindStr, ...$bindVals);
$stmtPay->execute();
$resPay  = $stmtPay->get_result();
$payMap  = [];
while ($row = $resPay->fetch_assoc()) {
    $uid = (int)$row['id_pengguna'];
    $payMap[$uid] = [
        'paid_approved' => ((int)$row['paid_approved']) === 1,
        'paid_pending'  => ((int)$row['paid_pending'])  === 1,
        'pending_sw_id' => $row['pending_sw_id'] !== null ? (int)$row['pending_sw_id'] : null,
        'paid_at'       => (string)($row['paid_at'] ?? ''),
    ];
}
$stmtPay->close();

/* -----------------------------------------------------------------------
   Proses tiap anggota
   ----------------------------------------------------------------------- */
$now      = new DateTime('now');
$namaBulan = ['','Januari','Februari','Maret','April','Mei','Juni',
               'Juli','Agustus','September','Oktober','November','Desember'];
$periodeLabel = ($namaBulan[$bulan] ?? (string)$bulan) . ' ' . $tahun;

$summary = ['total_pengguna' => 0, 'total_anggota' => 0, 'sudah_bayar' => 0, 'menunggu_persetujuan' => 0, 'belum_bayar' => 0];
$rows    = [];

foreach ($users as $uid => $user) {

    /* --- Parse tanggal daftar --- */
    $joinDate = null;
    if (!empty($user['join_date'])) {
        foreach (['Y-m-d H:i:s', 'Y-m-d'] as $fmt) {
            $tmp = DateTime::createFromFormat($fmt, $user['join_date']);
            if ($tmp instanceof DateTime) { $joinDate = $tmp; break; }
        }
        if (!$joinDate) {
            try { $joinDate = new DateTime((string)$user['join_date']); }
            catch (Throwable $e) { $joinDate = null; }
        }
    }

    /* ===================================================================
       FIX UTAMA: Jatuh tempo = tanggal yang sama di bulan berikutnya
       Contoh: daftar 21 April → jatuh tempo pertama 21 Mei
               daftar 31 Jan  → jatuh tempo pertama 28 Feb (menyesuaikan kalender)
       =================================================================== */
    $dueDayUser  = 10; // fallback
    $firstDueM   = $bulan;
    $firstDueY   = $tahun;

    if ($joinDate instanceof DateTime) {
        // Ambil hari dari tanggal daftar — inilah due day setiap bulannya
        $dueDayUser = (int)$joinDate->format('j');

        $joinY = (int)$joinDate->format('Y');
        $joinM = (int)$joinDate->format('n');

        // Jatuh tempo PERTAMA = bulan berikutnya setelah daftar
        // Dihitung manual (tanpa modify) agar tidak overflow kalender PHP
        $firstDueM = $joinM === 12 ? 1 : $joinM + 1;
        $firstDueY = $joinM === 12 ? $joinY + 1 : $joinY;
    }

    // Jika periode terpilih masih sebelum jatuh tempo pertama,
    // tetap tampilkan anggota agar dashboard tidak kosong.
    // Due date digeser ke jatuh tempo pertama agar informatif.
    $periodOrder   = ($tahun * 12) + $bulan;
    $firstDueOrder = ($firstDueY * 12) + $firstDueM;
    $effectiveDueY = $tahun;
    $effectiveDueM = $bulan;
    $beforeFirstDue = false;
    if ($firstDueOrder > $periodOrder) {
        $effectiveDueY = $firstDueY;
        $effectiveDueM = $firstDueM;
        $beforeFirstDue = true;
    }

    // Hitung due_date untuk bulan yang dipilih
    // safeDueDay: kalau due day = 31 tapi bulan hanya 30 hari → pakai 30
    $daysInMonth = cal_days_in_month(CAL_GREGORIAN, $effectiveDueM, $effectiveDueY);
    $safeDueDay  = min(max(1, $dueDayUser), $daysInMonth);
    $dueDate     = DateTime::createFromFormat(
        'Y-n-j H:i:s',
        $effectiveDueY . '-' . $effectiveDueM . '-' . $safeDueDay . ' 23:59:59'
    );
    if (!($dueDate instanceof DateTime)) {
        $dueDate = new DateTime(sprintf('%04d-%02d-%02d 23:59:59', $effectiveDueY, $effectiveDueM, $safeDueDay));
    }

    /* --- Status pembayaran --- */
    $pay          = $payMap[$uid] ?? ['paid_approved' => false, 'paid_pending' => false, 'pending_sw_id' => null, 'paid_at' => ''];
    $paidApproved = (bool)$pay['paid_approved'];
    $paidPending  = (bool)$pay['paid_pending'];
    $pendingSwId  = $pay['pending_sw_id'];

    $paidAt = null;
    if (!empty($pay['paid_at'])) {
        try { $paidAt = new DateTime((string)$pay['paid_at']); }
        catch (Throwable $e) { $paidAt = null; }
    }

    /* --- Tentukan kategori --- */
    if ($paidApproved) {
        $kategori = 'sudah_bayar';
        $label    = 'Lunas';
        if ($paidAt instanceof DateTime && $paidAt > $dueDate) {
            $daysLate = (int)$dueDate->diff($paidAt)->days;
            $label    = 'Lunas (Terlambat ' . $daysLate . ' hari)';
        }
    } elseif ($paidPending) {
        $kategori = 'menunggu_persetujuan';
        $label    = 'Menunggu Persetujuan';
    } else {
        $kategori = 'belum_bayar';
        if ($beforeFirstDue) {
            $label = 'Belum Masuk Masa Wajib';
        } elseif ($now > $dueDate) {
            $daysLate = (int)$dueDate->diff($now)->days;
            $label    = $daysLate > 0 ? 'Terlambat ' . $daysLate . ' hari' : 'Belum Bayar';
        } else {
            $label = 'Belum Bayar';
        }
    }

    /* === PENTING: Hitung summary UNTUK SEMUA PENGGUNA (tanpa filter) === */
    $summary['total_anggota']++;
    $summary['total_pengguna']++;
    $summary[$kategori]++;

    /* --- Filter status: hanya untuk data row, BUKAN untuk summary --- */
    if ($status !== 'all' && $kategori !== $status) continue;

    $rows[] = [
        'id_pengguna'    => $uid,
        'nama_lengkap'   => $user['nama_lengkap'],
        'no_hp'          => $user['no_hp'],
        'foto_url'       => $user['foto_url'] ?? null,
        'nominal'        => 15000,
        'due_date'       => $dueDate->format('Y-m-d H:i:s'),
        'paid_at'        => $paidAt ? $paidAt->format('Y-m-d H:i:s') : null,
        'status_kategori'=> $kategori,
        'status_label'   => $label,
        'pending_sw_id'  => $pendingSwId,
    ];
}

/* -----------------------------------------------------------------------
   Urutkan: Menunggu → Belum Bayar → Sudah Bayar
   ----------------------------------------------------------------------- */
usort($rows, function ($a, $b) {
    $order = ['menunggu_persetujuan' => 0, 'belum_bayar' => 1, 'sudah_bayar' => 2];
    $oa = $order[$a['status_kategori']] ?? 9;
    $ob = $order[$b['status_kategori']] ?? 9;
    return $oa !== $ob ? $oa <=> $ob : strcmp((string)$a['nama_lengkap'], (string)$b['nama_lengkap']);
});

/* -----------------------------------------------------------------------
   Pagination Slicing (Identik Simpanan Pokok & Pencairan Tabungan)
   ----------------------------------------------------------------------- */
$page = max(1, intval($_GET['page'] ?? 1));
$perPage = intval($_GET['limit'] ?? 10);
if ($perPage <= 0) $perPage = 10;

$totalRecords = count($rows);
$totalPages = max(1, (int)ceil($totalRecords / $perPage));
if ($page > $totalPages && $totalRecords > 0) $page = $totalPages;

$offset = ($page - 1) * $perPage;
$pagedRows = array_slice($rows, $offset, $perPage);

echo json_encode([
    'success' => true,
    'summary' => $summary,
    'meta'    => [
        'bulan'      => $bulan,
        'tahun'      => $tahun,
        'periode'    => $periodeLabel,
        'due_policy' => 'Jatuh tempo dihitung +1 bulan dari tanggal daftar, menyesuaikan kalender',
    ],
    'data' => $pagedRows,
    'pagination' => [
        'page'          => $page,
        'limit'         => $perPage,
        'total_records' => $totalRecords,
        'total_pages'   => $totalPages,
        'has_next'      => $page < $totalPages,
        'has_prev'      => $page > 1,
    ]
]);