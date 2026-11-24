<?php
/**
 * fetch_keluar_admin.php
 * Server-side backend for DataTables (Pencairan Tabungan Tunai - Admin)
 * Modern Enterprise Edition
 */

header('Content-Type: application/json; charset=utf-8');
ini_set('display_errors', '0');
error_reporting(0);
ob_start();

// Load storage config for member avatars
$storageCandidates = [
    realpath(__DIR__ . '/../../../flutter_api/storage_config.php'),
    realpath(dirname(__DIR__, 2) . '/flutter_api/storage_config.php'),
    realpath(dirname(__DIR__, 3) . '/flutter_api/storage_config.php')
];
foreach ($storageCandidates as $s) {
    if ($s && file_exists($s)) { require_once $s; break; }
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

// Helper: konversi format tanggal Indonesia
$bulanIndo = [
    1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'Mei', 6 => 'Jun',
    7 => 'Jul', 8 => 'Agu', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des'
];

function formatIndoDate($datetimeStr, $withTime = true) {
    global $bulanIndo;
    if (empty($datetimeStr) || $datetimeStr === '0000-00-00' || $datetimeStr === '0000-00-00 00:00:00') {
        return '-';
    }
    // Waktu di MySQL & PHP sudah diatur dalam Asia/Jakarta (+07:00), ambil waktu asli
    $ts = strtotime($datetimeStr);
    if ($ts === false) return '-';
    
    $d = date('j', $ts);
    $m = intval(date('n', $ts));
    $y = date('Y', $ts);
    $bulanName = $bulanIndo[$m] ?? date('M', $ts);
    
    if ($withTime) {
        return $d . ' ' . $bulanName . ' ' . $y . ', ' . date('H:i', $ts) . ' WIB';
    } else {
        return $d . ' ' . $bulanName . ' ' . $y;
    }
}

try {
    require_once dirname(__DIR__) . '/koneksi/config.php';

    $db = null;
    if (isset($koneksi) && $koneksi instanceof mysqli) $db = $koneksi;
    elseif (isset($connect) && $connect instanceof mysqli) $db = $connect;
    elseif (isset($con) && $con instanceof mysqli) $db = $con;
    else throw new RuntimeException('db_unavailable');

    // DataTables params
    $draw = isset($_POST['draw']) ? intval($_POST['draw']) : 1;
    $start = isset($_POST['start']) ? max(0, intval($_POST['start'])) : 0;
    $length = isset($_POST['length']) ? intval($_POST['length']) : 10;
    $searchValue = isset($_POST['search']['value']) ? trim($_POST['search']['value']) : '';

    // Filters
    $statusFilter = isset($_POST['status']) && $_POST['status'] !== '' ? strtolower(trim($_POST['status'])) : 'all';
    $allowedStatuses = ['pending','approved','rejected','completed','all'];
    if (!in_array($statusFilter, $allowedStatuses, true)) $statusFilter = 'all';

    $jenisFilter = isset($_POST['jenis_tabungan']) ? intval($_POST['jenis_tabungan']) : 0;
    $dateFrom = isset($_POST['date_from']) && $_POST['date_from'] !== '' ? trim($_POST['date_from']) : '';
    $dateTo = isset($_POST['date_to']) && $_POST['date_to'] !== '' ? trim($_POST['date_to']) : '';

    // Base WHERE: always filter tunai_kantor only
    $whereClauses = ["tk.metode = 'tunai_kantor'"];
    $bindParams = [];
    $bindTypes = '';

    if ($statusFilter !== 'all') {
        $whereClauses[] = 'LOWER(tk.status) = LOWER(?)';
        $bindParams[] = $statusFilter;
        $bindTypes .= 's';
    }

    if ($jenisFilter > 0) {
        $whereClauses[] = 'tk.id_jenis_tabungan = ?';
        $bindParams[] = $jenisFilter;
        $bindTypes .= 'i';
    }

    if ($dateFrom !== '') {
        $whereClauses[] = 'DATE(tk.created_at) >= ?';
        $bindParams[] = $dateFrom;
        $bindTypes .= 's';
    }

    if ($dateTo !== '') {
        $whereClauses[] = 'DATE(tk.created_at) <= ?';
        $bindParams[] = $dateTo;
        $bindTypes .= 's';
    }

    if ($searchValue !== '') {
        $whereClauses[] = '(p.nama_lengkap LIKE ? OR p.no_hp LIKE ? OR jt.nama_jenis LIKE ? OR tk.id = ?)';
        $bindParams[] = '%' . $searchValue . '%';
        $bindParams[] = '%' . $searchValue . '%';
        $bindParams[] = '%' . $searchValue . '%';
        $bindParams[] = ctype_digit($searchValue) ? intval($searchValue) : -1;
        $bindTypes .= 'sssi';
    }

    $whereSql = 'WHERE ' . implode(' AND ', $whereClauses);

    // For recordsTotal: count with base filters only (no search)
    $whereNoSearch = $whereClauses;
    if ($searchValue !== '') array_splice($whereNoSearch, -1);
    $whereTotalSql = 'WHERE ' . implode(' AND ', $whereNoSearch);
    $bindTotalParams = $searchValue !== '' ? array_slice($bindParams, 0, -4) : $bindParams;
    $bindTotalTypes = $searchValue !== '' ? substr($bindTypes, 0, -4) : $bindTypes;

    // ORDER BY mapping (default newest first)
    $allowedOrder = [
        1 => 'tk.created_at',
        2 => 'p.nama_lengkap',
        3 => 'tk.jumlah',
        4 => 'tk.schedule_date',
        5 => 'tk.status'
    ];
    $orderColIndex = isset($_POST['order'][0]['column']) ? intval($_POST['order'][0]['column']) : 1;
    $orderDir = (isset($_POST['order'][0]['dir']) && strtolower($_POST['order'][0]['dir']) === 'asc') ? 'ASC' : 'DESC';
    $orderBy = isset($allowedOrder[$orderColIndex]) ? $allowedOrder[$orderColIndex] : 'tk.created_at';

    $len = ($length == -1) ? 1000000 : max(1, $length);
    $offset = max(0, $start);

    $joinSql = "FROM tabungan_keluar tk
                JOIN pengguna p ON p.id = tk.id_pengguna
                JOIN jenis_tabungan jt ON jt.id = tk.id_jenis_tabungan";

    // recordsTotal
    $sqlTotal = "SELECT COUNT(*) $joinSql $whereTotalSql";
    $stmt = $db->prepare($sqlTotal);
    if ($stmt === false) throw new RuntimeException('DB prepare failed: ' . $db->error);
    if (!empty($bindTotalParams)) $stmt->bind_param($bindTotalTypes, ...$bindTotalParams);
    $stmt->execute();
    $stmt->bind_result($countTotal);
    $stmt->fetch();
    $stmt->close();
    $recordsTotal = intval($countTotal ?? 0);

    // recordsFiltered
    if ($searchValue !== '') {
        $sqlFiltered = "SELECT COUNT(*) $joinSql $whereSql";
        $stmt = $db->prepare($sqlFiltered);
        if ($stmt === false) throw new RuntimeException('DB prepare failed: ' . $db->error);
        if (!empty($bindParams)) $stmt->bind_param($bindTypes, ...$bindParams);
        $stmt->execute();
        $stmt->bind_result($countFiltered);
        $stmt->fetch();
        $stmt->close();
        $recordsFiltered = intval($countFiltered ?? 0);
    } else {
        $recordsFiltered = $recordsTotal;
    }

    // Data query with p.foto_profil & p.no_hp
    $sqlData = "SELECT tk.id, tk.id_pengguna, p.nama_lengkap, p.no_hp, p.foto_profil, jt.nama_jenis, tk.id_jenis_tabungan,
                       tk.jumlah, tk.keterangan, tk.status, tk.metode,
                       tk.created_at, tk.updated_at, tk.schedule_date,
                       tk.approved_at, tk.completed_at,
                       tk.rejected_reason, tk.admin_notes
                $joinSql $whereSql ORDER BY $orderBy $orderDir LIMIT ?, ?";
    $stmt = $db->prepare($sqlData);
    if ($stmt === false) throw new RuntimeException('DB prepare failed: ' . $db->error);

    $bindVals = $bindParams;
    $bindT = $bindTypes;
    $bindVals[] = $offset;
    $bindVals[] = $len;
    $bindT .= 'ii';
    if (!empty($bindVals)) $stmt->bind_param($bindT, ...$bindVals);
    $stmt->execute();
    $res = $stmt->get_result();
    $rows = $res->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    // Check today date in YYYY-MM-DD
    $todayDateStr = date('Y-m-d');

    // Build response rows
    $data = [];
    $seq = $start + 1;
    foreach ($rows as $r) {
        $rawCreatedAt = $r['created_at'] ?? null;
        $rawSchedule  = $r['schedule_date'] ?? null;
        $approvedRaw  = $r['approved_at'] ?? null;
        $completedRaw = $r['completed_at'] ?? null;

        $tanggalDisplay  = formatIndoDate($rawCreatedAt, true);
        $scheduleDisplay = formatIndoDate($rawSchedule, false);
        $approvedDisplay  = $approvedRaw ? formatIndoDate($approvedRaw, true) : '-';
        $completedDisplay = $completedRaw ? formatIndoDate($completedRaw, true) : '-';

        // Check if schedule is today
        $isScheduleToday = false;
        if (!empty($rawSchedule)) {
            $schedDateOnly = date('Y-m-d', strtotime($rawSchedule));
            if ($schedDateOnly === $todayDateStr) {
                $isScheduleToday = true;
            }
        }

        $userId = intval($r['id_pengguna'] ?? 0);
        $name = trim($r['nama_lengkap'] ?? 'Anggota GAS');
        $initial = strtoupper(substr($name, 0, 1));
        if ($initial === '') $initial = 'A';

        $rawPhone = trim((string)($r['no_hp'] ?? ''));
        if (strncmp($rawPhone, '62', 2) === 0) $rawPhone = '0' . substr($rawPhone, 2);
        $phoneDisplay = $rawPhone !== '' ? $rawPhone : 'Tidak ada no. HP';

        // Photo URL
        $fotoUrl = getUserPhotoUrl($userId, $r['foto_profil'] ?? null);

        // Column 2: Identity cell (Photo / Initial + Name + Phone)
        $avatarHtml = '';
        if (!empty($fotoUrl)) {
            $avatarHtml = '<div style="flex-shrink:0;">
                             <img src="' . htmlspecialchars($fotoUrl, ENT_QUOTES, 'UTF-8') . '" 
                                  alt="' . htmlspecialchars($name, ENT_QUOTES, 'UTF-8') . '" 
                                  style="width:36px; height:36px; border-radius:50%; object-fit:cover; border:1.5px solid #EAECF0; display:block;" 
                                  onerror="this.style.display=\'none\'; this.nextElementSibling.style.display=\'flex\';">
                             <div style="display:none; width:36px; height:36px; border-radius:50%; background:#FFF0E6; color:#FF5F0A; font-weight:700; font-size:13.5px; align-items:center; justify-content:center; border:1.5px solid #FFD6AE;">
                               ' . htmlspecialchars($initial, ENT_QUOTES, 'UTF-8') . '
                             </div>
                           </div>';
        } else {
            $avatarHtml = '<div style="width:36px; height:36px; border-radius:50%; background:#FFF0E6; color:#FF5F0A; font-weight:700; font-size:13.5px; display:flex; align-items:center; justify-content:center; border:1.5px solid #FFD6AE; flex-shrink:0;">
                             ' . htmlspecialchars($initial, ENT_QUOTES, 'UTF-8') . '
                           </div>';
        }

        $identitasCell = '<div class="d-flex align-items-center" style="gap:10px;">
                            ' . $avatarHtml . '
                            <div style="overflow:hidden; text-align:left;">
                              <div style="font-weight:600; color:#101828; font-size:13px; line-height:1.3; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;" title="' . htmlspecialchars($name, ENT_QUOTES, 'UTF-8') . '">
                                ' . htmlspecialchars($name, ENT_QUOTES, 'UTF-8') . '
                              </div>
                              <div style="font-size:11.5px; color:#667085; display:flex; align-items:center; gap:4px; margin-top:2px;">
                                <i class="fe fe-phone" style="font-size:11px; color:#98A2B3;"></i>
                                <span>' . htmlspecialchars($phoneDisplay, ENT_QUOTES, 'UTF-8') . '</span>
                              </div>
                            </div>
                          </div>';

        // Column 3: Amount + Jenis Tabungan badge
        $jumlahRaw = $r['jumlah'] ?? 0;
        $formattedJumlah = 'Rp ' . number_format((float)$jumlahRaw, 0, ',', '.');
        $namaJenis = trim($r['nama_jenis'] ?? 'Tabungan');
        
        $jumlahCell = '<div style="text-align:right;">
                         <div style="font-weight:700; color:#101828; font-size:13.5px;">' . $formattedJumlah . '</div>
                         <div style="margin-top:2px;">
                           <span class="badge" style="background:#F2F4F7; color:#344054; font-size:11px; font-weight:500; padding:2.5px 8px; border-radius:6px; letter-spacing:0.1px;">' . htmlspecialchars($namaJenis, ENT_QUOTES, 'UTF-8') . '</span>
                         </div>
                       </div>';

        // Column 4: Schedule Date + Smart Today Badge
        $scheduleCell = '<div class="d-flex align-items-center justify-content-center flex-wrap" style="gap:4px;">
                           <span style="font-weight:600; color:#101828; font-size:12.5px;">' . htmlspecialchars($scheduleDisplay, ENT_QUOTES, 'UTF-8') . '</span>';
        if ($isScheduleToday) {
            $scheduleCell .= '<span class="badge" style="background:#FFF4ED; color:#FF5F0A; border:1px solid #FFE4D6; font-size:10.5px; font-weight:700; padding:2px 6px; border-radius:4px;">Hari Ini</span>';
        }
        $scheduleCell .= '</div>';

        // Column 5: Status Badge
        $statusVal = strtolower($r['status'] ?? 'pending');
        $statusBadge = '';
        if ($statusVal === 'completed' || $statusVal === 'selesai') {
            $statusBadge = '<span class="d-inline-flex align-items-center" style="background:#ECFDF3; color:#027A48; border:1px solid #A6F4C5; font-size:11.5px; font-weight:600; padding:4px 10px; border-radius:12px; gap:6px;">
                              <span style="width:6px; height:6px; border-radius:50%; background:#12B76A; display:inline-block; flex-shrink:0;"></span>
                              <span>Selesai</span>
                            </span>';
        } elseif ($statusVal === 'approved' || $statusVal === 'disetujui') {
            $statusBadge = '<span class="d-inline-flex align-items-center" style="background:#EFF8FF; color:#175CD3; border:1px solid #B2DDFF; font-size:11.5px; font-weight:600; padding:4px 10px; border-radius:12px; gap:6px;">
                              <span style="width:6px; height:6px; border-radius:50%; background:#2E90FA; display:inline-block; flex-shrink:0;"></span>
                              <span>Disetujui</span>
                            </span>';
        } elseif ($statusVal === 'pending' || $statusVal === 'menunggu') {
            $statusBadge = '<span class="d-inline-flex align-items-center" style="background:#FFFAEB; color:#B54708; border:1px solid #FEDF89; font-size:11.5px; font-weight:600; padding:4px 10px; border-radius:12px; gap:6px;">
                              <span style="width:6px; height:6px; border-radius:50%; background:#F79009; display:inline-block; flex-shrink:0;"></span>
                              <span>Menunggu</span>
                            </span>';
        } elseif ($statusVal === 'rejected' || $statusVal === 'ditolak') {
            $statusBadge = '<span class="d-inline-flex align-items-center" style="background:#FEF3F2; color:#B42318; border:1px solid #FECDCA; font-size:11.5px; font-weight:600; padding:4px 10px; border-radius:12px; gap:6px;">
                              <span style="width:6px; height:6px; border-radius:50%; background:#F04438; display:inline-block; flex-shrink:0;"></span>
                              <span>Ditolak</span>
                            </span>';
        } else {
            $statusBadge = '<span class="badge bg-secondary">' . htmlspecialchars(ucfirst($statusVal), ENT_QUOTES, 'UTF-8') . '</span>';
        }

        // Build unique identifier identik dengan mobile app (WDR-YYYYMMDD-XXXXXX)
        $noVal = null;
        if (isset($r['created_at']) && isset($r['id'])) {
            $ts = strtotime($r['created_at']);
            if ($ts === false) $ts = time();
            $noVal = 'WDR-' . date('Ymd', $ts) . '-' . str_pad($r['id'], 6, '0', STR_PAD_LEFT);
        }

        // Full detail JSON for actions & modal
        $actionPayload = json_encode([
            'id'               => (int)($r['id'] ?? 0),
            'no'               => $noVal,
            'status'           => $statusVal,
            'nama'             => $name,
            'no_hp'            => $rawPhone,
            'foto_url'         => $fotoUrl,
            'nominal'          => (float)$jumlahRaw,
            'nominal_fmt'      => $formattedJumlah,
            'metode'           => $r['metode'] ?? 'tunai_kantor',
            'jenis_tabungan'   => $namaJenis,
            'schedule_date'    => $scheduleDisplay,
            'is_today'         => $isScheduleToday,
            'created_at'       => $tanggalDisplay,
            'approved_at'      => $approvedDisplay,
            'completed_at'     => $completedDisplay,
            'rejected_reason'  => $r['rejected_reason'] ?? '',
            'admin_notes'      => str_replace('Tabungan Tabungan', 'Tabungan', $r['admin_notes'] ?? ''),
            'keterangan'       => str_replace('Tabungan Tabungan', 'Tabungan', $r['keterangan'] ?? '')
        ], JSON_UNESCAPED_UNICODE);

        // Column 6: Aksi
        $actionBtns = '';
        $dj = htmlspecialchars($actionPayload, ENT_QUOTES, 'UTF-8');
        $idKeluar = intval($r['id'] ?? 0);

        if ($statusVal === 'pending' || $statusVal === 'menunggu') {
            $actionBtns = '<div class="d-inline-flex align-items-center justify-content-center" style="gap:5px;">
                             <button type="button" class="btn btn-sm shadow-none action-approve" data-no="' . htmlspecialchars($noVal, ENT_QUOTES, 'UTF-8') . '" data-detail="' . $dj . '" title="Setujui Pengajuan" style="height:30px; padding:0 10px; border-radius:7px; background:#ECFDF3; border:1px solid #A6F4C5; color:#027A48; display:inline-flex; align-items:center; gap:4px; font-size:12px; font-weight:600;">
                               <i class="fe fe-check"></i> <span>Setujui</span>
                             </button>
                             <button type="button" class="btn btn-sm shadow-none action-reject" data-no="' . htmlspecialchars($noVal, ENT_QUOTES, 'UTF-8') . '" data-detail="' . $dj . '" title="Tolak Pengajuan" style="height:30px; padding:0 10px; border-radius:7px; background:#FEF3F2; border:1px solid #FECDCA; color:#D92D20; display:inline-flex; align-items:center; gap:4px; font-size:12px; font-weight:600;">
                               <i class="fe fe-x"></i> <span>Tolak</span>
                             </button>
                           </div>';
        } elseif ($statusVal === 'approved' || $statusVal === 'disetujui') {
            $actionBtns = '<div class="d-inline-flex align-items-center justify-content-center" style="gap:5px;">
                             <button type="button" class="btn btn-sm shadow-none action-complete" data-no="' . htmlspecialchars($noVal, ENT_QUOTES, 'UTF-8') . '" data-detail="' . $dj . '" title="Serahkan Uang Tunai ke Anggota" style="height:30px; padding:0 12px; border-radius:7px; background:#FF5F0A; border:1px solid #FF5F0A; color:#FFFFFF; display:inline-flex; align-items:center; gap:5px; font-size:12px; font-weight:600; box-shadow:0 1px 2px rgba(16,24,40,0.05);">
                               <i class="fe fe-check-circle"></i> <span>Serahkan Kas</span>
                             </button>
                             <button type="button" class="btn btn-sm shadow-none action-detail" data-id="' . $idKeluar . '" data-detail="' . $dj . '" title="Lihat Rincian" style="height:30px; padding:0 10px; border-radius:7px; background:#FFFFFF; border:1px solid #D0D5DD; color:#344054; display:inline-flex; align-items:center; gap:4px; font-size:12px; font-weight:500;">
                               <i class="fe fe-eye"></i> <span>Detail</span>
                             </button>
                           </div>';
        } else {
            $actionBtns = '<div class="d-inline-flex align-items-center justify-content-center" style="gap:5px;">
                             <button type="button" class="btn btn-sm shadow-none action-detail" data-id="' . $idKeluar . '" data-detail="' . $dj . '" title="Lihat Rincian" style="height:30px; padding:0 12px; border-radius:7px; background:#FFFFFF; border:1px solid #D0D5DD; color:#344054; display:inline-flex; align-items:center; gap:4px; font-size:12px; font-weight:500;">
                               <i class="fe fe-eye"></i> <span>Detail</span>
                             </button>
                           </div>';
        }

        // Format tanggal pengajuan dengan waktu real asli database (Bahasa Indonesia)
        $tsCreated = strtotime($rawCreatedAt);
        $dCreated = date('j', $tsCreated);
        $mCreated = intval(date('n', $tsCreated));
        $yCreated = date('Y', $tsCreated);
        $bulanCreated = $bulanIndo[$mCreated] ?? date('M', $tsCreated);

        $tanggalSub = '<div style="text-align:center;">
                         <div style="font-weight:600; color:#101828; font-size:12.5px; line-height:1.25;">' . $dCreated . ' ' . $bulanCreated . ' ' . $yCreated . '</div>
                         <div style="font-size:11.5px; color:#667085; margin-top:2px;">' . date('H:i', $tsCreated) . ' WIB</div>
                       </div>';

        $data[] = [
            '<div class="text-center" style="color:#667085; font-size:13px; font-weight:500;"></div>',
            $tanggalSub,
            $identitasCell,
            $jumlahCell,
            $scheduleCell,
            '<div class="text-center">' . $statusBadge . '</div>',
            '<div class="text-center">' . $actionBtns . '</div>'
        ];
    }

    $out = [
        'draw' => intval($draw),
        'recordsTotal' => intval($recordsTotal),
        'recordsFiltered' => intval($recordsFiltered),
        'data' => $data
    ];

    $extra = '';
    if (ob_get_level()) $extra = ob_get_clean();
    if (!empty($extra)) {
        @file_put_contents(__DIR__ . '/../logs/fetch_keluar_admin_output_debug.log', date('c') . " stray_output:\n" . $extra . "\n", FILE_APPEND);
    }

    echo json_encode($out, JSON_UNESCAPED_UNICODE);
    exit;

} catch (Throwable $e) {
    $extra = '';
    if (ob_get_level()) $extra = ob_get_clean();
    @file_put_contents(__DIR__ . '/../logs/fetch_keluar_admin_error.log', date('c') . " ajax error: " . $e->getMessage() . "\nextra:\n" . $extra . "\n", FILE_APPEND);
    $draw = isset($_POST['draw']) ? intval($_POST['draw']) : 1;
    echo json_encode([
        'draw' => $draw,
        'recordsTotal' => 0,
        'recordsFiltered' => 0,
        'data' => [],
        'error' => 'server_error'
    ], JSON_UNESCAPED_UNICODE);
    exit;
}
