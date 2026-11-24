<?php
// Always respond with JSON and suppress on-screen errors
header('Content-Type: application/json; charset=utf-8');
ini_set('display_errors', 0);
error_reporting(E_ALL);
ob_start();

try {
    if (file_exists(__DIR__ . '/../koneksi/config.php')) {
        include(__DIR__ . '/../koneksi/config.php');
    } else {
        $con = new mysqli('localhost', 'u655654846_koperasi_gas', 'koperasiGAS123', 'u655654846_tabungan');
        if ($con->connect_error) throw new Exception('DB Connection Error: ' . $con->connect_error);
        $con->set_charset('utf8');
    }

    if (file_exists(__DIR__ . '/../koneksi/fungsi_indotgl.php')) {
        include(__DIR__ . '/../koneksi/fungsi_indotgl.php');
    }

    // Load storage_config for profile images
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
            if (empty($filename)) return null;
            $secret = defined('PROFILE_IMAGE_SECRET') ? PROFILE_IMAGE_SECRET : 'dev-change-this-secret';
            $exp = time() + 86400; // valid for 24 hours
            $payload = $userId . ':' . $filename . ':' . $exp;
            $sig = hash_hmac('sha256', $payload, $secret);
            return '/gas_web/login/user/foto_profil_image.php?id=' . urlencode($userId) . '&exp=' . $exp . '&sig=' . $sig;
        }
    }

    $draw         = isset($_POST['draw'])   ? intval($_POST['draw'])   : 1;
    $start        = isset($_POST['start'])  ? intval($_POST['start'])  : 0;
    $length       = isset($_POST['length']) ? intval($_POST['length']) : 10;
    $search       = isset($_POST['search']['value']) ? trim($_POST['search']['value']) : '';
    $statusFilter = isset($_POST['status_filter']) ? strtolower(trim((string)$_POST['status_filter'])) : 'all';

    // Order by newest transaction by default (Enterprise standard)
    $orderCol = 'COALESCE(m.created_at, m.tanggal) DESC, m.id_mulai_nabung';
    $orderDir = 'DESC';

    $where = ['1=1'];
    if ($search !== '') {
        $searchTerm = $con->real_escape_string($search);
        $where[] = "(m.nama_pengguna LIKE '%$searchTerm%' OR m.nomor_hp LIKE '%$searchTerm%' OR m.jenis_tabungan LIKE '%$searchTerm%')";
    }

    if ($statusFilter === 'pending') {
        $where[] = "(LOWER(m.status) IN ('menunggu_admin','menunggu_penyerahan','menunggu','pending'))";
    } elseif (in_array($statusFilter, ['approved','success','berhasil','disetujui'], true)) {
        $where[] = "(LOWER(m.status) IN ('diterima','berhasil','sukses','success','disetujui','diterima_admin'))";
    } elseif ($statusFilter === 'rejected') {
        $where[] = "(LOWER(m.status) IN ('ditolak','gagal','failed','ditolak_admin'))";
    }

    $whereSql = implode(' AND ', $where);

    $baseSql = "SELECT m.id_mulai_nabung, m.tanggal, m.created_at, m.nama_pengguna, m.nomor_hp,
                       m.jenis_tabungan, m.jumlah, m.status, m.sumber, m.keterangan,
                       p.id AS user_id, p.foto_profil
                FROM mulai_nabung m
                LEFT JOIN pengguna p ON (
                    (m.nomor_hp != '' AND (p.no_hp = m.nomor_hp OR p.no_hp = CONCAT('0', SUBSTRING(m.nomor_hp, 3)) OR m.nomor_hp = CONCAT('0', SUBSTRING(p.no_hp, 3))))
                    OR p.nama_lengkap = m.nama_pengguna
                )
                WHERE $whereSql
                GROUP BY m.id_mulai_nabung
                ORDER BY $orderCol $orderDir
                LIMIT $start, $length";

    $result = $con->query($baseSql);
    if (!$result) throw new Exception('Query failed: ' . $con->error);
    $rows = $result->fetch_all(MYSQLI_ASSOC);

    $countResult = $con->query("SELECT COUNT(*) AS cnt FROM mulai_nabung m WHERE $whereSql");
    if (!$countResult) throw new Exception('Count query failed: ' . $con->error);
    $filteredTotal = intval($countResult->fetch_assoc()['cnt']);

    $totalResult = $con->query("SELECT COUNT(*) AS cnt FROM mulai_nabung");
    if (!$totalResult) throw new Exception('Total count query failed: ' . $con->error);
    $recordsTotal = intval($totalResult->fetch_assoc()['cnt']);

    $pendingStatuses = ['menunggu_admin','menunggu_penyerahan','menunggu','pending'];

    $data = [];
    foreach ($rows as $row) {
        $sub = [];
        $id  = htmlspecialchars($row['id_mulai_nabung'], ENT_QUOTES, 'UTF-8');

        // 0: No (auto-numbered by drawCallback)
        $sub[] = '<div class="text-center" style="color:#667085; font-size:13px; font-weight:500;"></div>';

        // 1: Tanggal & Waktu Real Transaksi
        $rawDate = (!empty($row['created_at']) && $row['created_at'] !== '0000-00-00 00:00:00') ? $row['created_at'] : $row['tanggal'];
        $ts = !empty($rawDate) ? strtotime($rawDate) : 0;
        $tglDisplay = $ts > 0 ? date('d M Y', $ts) : '-';

        // Hanya tampilkan jam jika memang tersimpan data jam real (bukan 00:00:00)
        $jamDisplay = '';
        if (!empty($row['created_at']) && $row['created_at'] !== '0000-00-00 00:00:00' && strpos($row['created_at'], '00:00:00') === false) {
            $jamDisplay = date('H:i', strtotime($row['created_at'])) . ' WIB';
        }

        $sub[] = '<div class="d-flex flex-column align-items-center justify-content-center text-center">
                    <span style="font-weight:600; color:#101828; font-size:12.5px; line-height:1.2;">' . htmlspecialchars($tglDisplay) . '</span>
                    ' . ($jamDisplay !== '' ? '<span style="font-size:11px; color:#667085; margin-top:3px;">' . htmlspecialchars($jamDisplay) . '</span>' : '') . '
                  </div>';

        // 2: Nama Anggota & Kontak + Foto Profil Real / Inisial
        $namaPengguna = trim($row['nama_pengguna'] ?? 'Pengguna');
        $initial = strtoupper(substr($namaPengguna, 0, 1));
        if ($initial === '') $initial = 'U';
        $noHp = trim((string)($row['nomor_hp'] ?? ''));
        if (strncmp($noHp, '62', 2) === 0) $noHp = '0' . substr($noHp, 2);
        $phoneDisplay = $noHp !== '' ? $noHp : 'Tidak ada no. HP';

        $hasPhoto = !empty($row['foto_profil']) && !empty($row['user_id']);
        $photoUrl = $hasPhoto ? getUserPhotoUrl($row['user_id'], $row['foto_profil']) : null;

        if ($photoUrl) {
            $avatarHtml = '<img src="' . htmlspecialchars($photoUrl, ENT_QUOTES, 'UTF-8') . '" 
                                alt="' . htmlspecialchars($namaPengguna, ENT_QUOTES, 'UTF-8') . '" 
                                style="width:34px; height:34px; border-radius:50%; object-fit:cover; border:1.5px solid #EAECF0; display:block;" 
                                onerror="this.style.display=\'none\'; this.nextElementSibling.style.display=\'flex\';">
                           <div style="display:none; width:34px; height:34px; border-radius:50%; background:#FFF0E6; color:#FF5F0A; font-weight:700; font-size:13px; align-items:center; justify-content:center; border:1.5px solid #FFD6AE; flex-shrink:0;">
                             ' . htmlspecialchars($initial, ENT_QUOTES, 'UTF-8') . '
                           </div>';
        } else {
            $avatarHtml = '<div style="display:flex; width:34px; height:34px; border-radius:50%; background:#FFF0E6; color:#FF5F0A; font-weight:700; font-size:13px; align-items:center; justify-content:center; border:1.5px solid #FFD6AE; flex-shrink:0;">
                             ' . htmlspecialchars($initial, ENT_QUOTES, 'UTF-8') . '
                           </div>';
        }

        $sub[] = '<div class="d-flex align-items-center" style="gap:10px;">
                    <div style="width:34px; height:34px; flex-shrink:0;">
                      ' . $avatarHtml . '
                    </div>
                    <div style="min-width:0; flex:1;">
                      <div style="font-weight:600; color:#101828; font-size:13px; line-height:1.3; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;" title="' . htmlspecialchars($namaPengguna, ENT_QUOTES, 'UTF-8') . '">
                        ' . htmlspecialchars($namaPengguna, ENT_QUOTES, 'UTF-8') . '
                      </div>
                      <div style="font-size:11.5px; color:#667085; display:flex; align-items:center; gap:5px; margin-top:2px;">
                        <i class="fe fe-phone" style="font-size:11px; color:#98A2B3;"></i>
                        <span>' . htmlspecialchars($phoneDisplay, ENT_QUOTES, 'UTF-8') . '</span>
                      </div>
                    </div>
                  </div>';

        // 3: Jenis Tabungan (Soft Badge)
        $jenis = trim($row['jenis_tabungan'] ?? '-');
        $badgeBg = '#F0F9FF'; $badgeText = '#026AA2'; $badgeBorder = '#B9E6FE'; // Default blue
        if (stripos($jenis, 'pokok') !== false) {
            $badgeBg = '#FFF4ED'; $badgeText = '#FF5F0A'; $badgeBorder = '#FFD6AE'; // GAS Orange
        } elseif (stripos($jenis, 'wajib') !== false) {
            $badgeBg = '#F4F3FF'; $badgeText = '#5925DC'; $badgeBorder = '#D9D6FE'; // Purple
        } elseif (stripos($jenis, 'sukarela') !== false) {
            $badgeBg = '#ECFDF3'; $badgeText = '#027A48'; $badgeBorder = '#A6F4C5'; // Green
        }
        $sub[] = '<div class="text-center">
                    <span class="d-inline-flex align-items-center" style="background:' . $badgeBg . '; color:' . $badgeText . '; border:1px solid ' . $badgeBorder . '; font-size:11.5px; font-weight:600; padding:3px 9px; border-radius:12px;">
                      ' . htmlspecialchars($jenis, ENT_QUOTES, 'UTF-8') . '
                    </span>
                  </div>';

        // 4: Jumlah Nominal
        $jumlahVal = 'Rp ' . number_format($row['jumlah'], 0, ',', '.');
        $sub[] = '<div class="text-end" style="padding-right:8px;">
                    <span style="font-weight:700; color:#101828; font-size:13.5px; letter-spacing:-0.2px;">' . htmlspecialchars($jumlahVal) . '</span>
                  </div>';

        // 5: Status (Soft Pill Badge)
        $rawStatus = strtolower(trim((string)($row['status'] ?? '')));
        $sumber    = strtolower(trim((string)($row['sumber']  ?? '')));

        if (in_array($rawStatus, $pendingStatuses, true)) {
            $statusBadge = '<span class="d-inline-flex align-items-center" style="background:#FFF9EB; color:#B54708; border:1px solid #FEDF89; font-size:11.5px; font-weight:600; padding:4px 10px; border-radius:12px; gap:6px;">
                              <span style="width:6px; height:6px; border-radius:50%; background:#F79009; display:inline-block; flex-shrink:0;"></span>
                              <span>Menunggu</span>
                            </span>';
        } elseif ($rawStatus === 'berhasil' || $rawStatus === 'diterima' || $rawStatus === 'sukses' || $rawStatus === 'success') {
            $labelStatus = in_array($sumber, ['admin','admin_manual'], true) ? 'Berhasil' : 'Disetujui';
            $statusBadge = '<span class="d-inline-flex align-items-center" style="background:#ECFDF3; color:#027A48; border:1px solid #A6F4C5; font-size:11.5px; font-weight:600; padding:4px 10px; border-radius:12px; gap:6px;">
                              <span style="width:6px; height:6px; border-radius:50%; background:#12B76A; display:inline-block; flex-shrink:0;"></span>
                              <span>' . $labelStatus . '</span>
                            </span>';
        } elseif ($rawStatus === 'ditolak' || $rawStatus === 'gagal' || $rawStatus === 'failed') {
            $statusBadge = '<span class="d-inline-flex align-items-center" style="background:#FEF3F2; color:#B42318; border:1px solid #FECDCA; font-size:11.5px; font-weight:600; padding:4px 10px; border-radius:12px; gap:6px;">
                              <span style="width:6px; height:6px; border-radius:50%; background:#F04438; display:inline-block; flex-shrink:0;"></span>
                              <span>Ditolak</span>
                            </span>';
        } else {
            $statusBadge = '<span class="d-inline-flex align-items-center" style="background:#F2F4F7; color:#344054; border:1px solid #D0D5DD; font-size:11.5px; font-weight:600; padding:4px 10px; border-radius:12px;">' . ucfirst(htmlspecialchars($rawStatus)) . '</span>';
        }
        $sub[] = '<div class="text-center">' . $statusBadge . '</div>';

        // 6: Aksi (Modern Enterprise Buttons: Detail & Edit)
        if (in_array($rawStatus, $pendingStatuses, true)) {
            $actionBtns = '<div class="d-inline-flex align-items-center justify-content-center" style="gap:5px;">
                             <button type="button" class="btn btn-sm shadow-none btn-approve" data-id="' . $id . '" title="Setujui Setoran" style="width:30px; height:30px; border-radius:7px; background:#ECFDF3; border:1px solid #A6F4C5; color:#027A48; display:inline-flex; align-items:center; justify-content:center; font-size:12px;">
                               <i class="fe fe-check"></i>
                             </button>
                             <button type="button" class="btn btn-sm shadow-none btn-reject" data-id="' . $id . '" title="Tolak Setoran" style="width:30px; height:30px; border-radius:7px; background:#FEF3F2; border:1px solid #FECDCA; color:#D92D20; display:inline-flex; align-items:center; justify-content:center; font-size:12px;">
                               <i class="fe fe-x"></i>
                             </button>
                             <a href="detail.php?id=' . $id . '" class="btn btn-sm shadow-none" title="Lihat Rincian Setoran" style="height:30px; padding:0 10px; border-radius:7px; background:#FFFFFF; border:1px solid #D0D5DD; color:#344054; display:inline-flex; align-items:center; gap:4px; font-size:12px; font-weight:500; text-decoration:none;">
                               <i class="fe fe-eye" style="font-size:11px; color:#667085;"></i><span>Detail</span>
                             </a>
                           </div>';
        } else {
            $actionBtns = '<div class="d-inline-flex align-items-center justify-content-center" style="gap:5px;">
                             <a href="detail.php?id=' . $id . '" class="btn btn-sm shadow-none" title="Lihat Rincian Setoran" style="height:30px; padding:0 10px; border-radius:7px; background:#FFFFFF; border:1px solid #D0D5DD; color:#344054; display:inline-flex; align-items:center; gap:4px; font-size:12px; font-weight:500; text-decoration:none;">
                               <i class="fe fe-eye" style="font-size:11px; color:#667085;"></i><span>Detail</span>
                             </a>
                             <a href="edit.php?id=' . $id . '" class="btn btn-sm shadow-none" title="Edit Data Setoran" style="height:30px; padding:0 10px; border-radius:7px; background:#FFFFFF; border:1px solid #D0D5DD; color:#344054; display:inline-flex; align-items:center; gap:4px; font-size:12px; font-weight:500; text-decoration:none;">
                               <i class="fe fe-edit-2" style="font-size:11px; color:#667085;"></i><span>Edit</span>
                             </a>
                           </div>';
        }
        $sub[] = '<div class="text-center">' . $actionBtns . '</div>';

        $data[] = $sub;
    }

    $extra = ob_get_clean();
    if (!empty(trim($extra))) {
        @file_put_contents(__DIR__ . '/../fetch_masuk_debug.log', date('c') . " stray: $extra\n", FILE_APPEND);
    }

    http_response_code(200);
    echo json_encode([
        'draw'            => $draw,
        'recordsTotal'    => $recordsTotal,
        'recordsFiltered' => $filteredTotal,
        'data'            => $data,
    ], JSON_UNESCAPED_UNICODE);

} catch (Throwable $e) {
    $draw  = isset($_POST['draw']) ? intval($_POST['draw']) : 1;
    $extra = ob_get_clean();
    @file_put_contents(__DIR__ . '/../fetch_masuk_error.log', date('c') . ' error: ' . $e->getMessage() . "\n", FILE_APPEND);
    http_response_code(200);
    echo json_encode([
        'draw' => $draw, 'recordsTotal' => 0,
        'recordsFiltered' => 0, 'data' => [], 'error' => 'server_error',
    ], JSON_UNESCAPED_UNICODE);
}
