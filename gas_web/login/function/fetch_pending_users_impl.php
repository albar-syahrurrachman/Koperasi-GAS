<?php
// DataTables server-side implementation: list pengguna with status_akun = 'pending'
// Styled strictly consistent with approval_users.php (Semua Pengguna)
header('Content-Type: application/json; charset=utf-8');
ini_set('display_errors', 0);
error_reporting(E_ALL);
try {
    include('../koneksi/db_auto.php');

    $draw = isset($_POST['draw']) ? intval($_POST['draw']) : 1;
    $start = isset($_POST['start']) ? intval($_POST['start']) : 0;
    $length = isset($_POST['length']) ? intval($_POST['length']) : 10;

    if (!isset($connection)) throw new RuntimeException('db_unavailable');

    // Cek ketersediaan tabel verifikasi_pengguna untuk KTP & Selfie
    $hasVerifTable = false;
    try {
        $chk = $connection->query("SHOW TABLES LIKE 'verifikasi_pengguna'");
        if ($chk && $chk->fetch()) $hasVerifTable = true;
    } catch (Throwable $e) {}

    $extraSelect = "";
    if ($hasVerifTable) {
        $extraSelect = ", 
            (SELECT COUNT(*) FROM verifikasi_pengguna v WHERE v.id_pengguna = pengguna.id AND v.foto_ktp IS NOT NULL AND TRIM(v.foto_ktp) != '') AS has_ktp,
            (SELECT COUNT(*) FROM verifikasi_pengguna v WHERE v.id_pengguna = pengguna.id AND v.foto_selfie IS NOT NULL AND TRIM(v.foto_selfie) != '') AS has_selfie";
    }

    $baseSql = "SELECT id, no_hp, nama_lengkap, alamat_domisili, tanggal_lahir, status_akun, created_at{$extraSelect} FROM pengguna WHERE LOWER(status_akun) = 'pending'";
    $params = [];
    if (!empty($_POST['search']['value'])) {
        $search = '%' . $_POST['search']['value'] . '%';
        $baseSql .= " AND (nama_lengkap LIKE :q OR no_hp LIKE :q OR alamat_domisili LIKE :q)";
        $params[':q'] = $search;
    }

    // Mapping kolom DataTables:
    // 0 = No, 1 = Nama Anggota, 2 = Nomor HP, 3 = Berkas KYC, 4 = Status, 5 = Aksi
    $cols = [
        1 => 'nama_lengkap', 
        2 => 'no_hp',
        4 => 'status_akun'
    ];
    $orderCol = 'created_at';
    $orderDir = 'ASC'; // Sesuai approval_users.php: data antrean terlama di atas (FIFO)

    if (isset($_POST['order'][0]['column'])) {
        $c = intval($_POST['order'][0]['column']);
        if (isset($cols[$c])) $orderCol = $cols[$c];
    }
    if (isset($_POST['order'][0]['dir']) && in_array(strtoupper($_POST['order'][0]['dir']), ['ASC', 'DESC'])) {
        $orderDir = strtoupper($_POST['order'][0]['dir']);
    }

    $sql = $baseSql . " ORDER BY $orderCol $orderDir LIMIT :start, :length";

    $stmt = $connection->prepare($sql);
    foreach ($params as $k => $v) $stmt->bindValue($k, $v);
    $stmt->bindValue(':start', $start, PDO::PARAM_INT);
    $stmt->bindValue(':length', $length, PDO::PARAM_INT);
    $stmt->execute();
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Hitung total filtered
    $countSql = "SELECT COUNT(*) FROM pengguna WHERE LOWER(status_akun) = 'pending'" . (!empty($_POST['search']['value']) ? " AND (nama_lengkap LIKE :q OR no_hp LIKE :q OR alamat_domisili LIKE :q)" : '');
    $cntStmt = $connection->prepare($countSql);
    if (!empty($_POST['search']['value'])) $cntStmt->bindValue(':q', '%' . $_POST['search']['value'] . '%');
    $cntStmt->execute();
    $filteredTotal = intval($cntStmt->fetchColumn());

    // Hitung total pending
    $totalSql = "SELECT COUNT(*) FROM pengguna WHERE LOWER(status_akun) = 'pending'";
    $totalStmt = $connection->prepare($totalSql);
    $totalStmt->execute();
    $totalRecords = intval($totalStmt->fetchColumn());

    // Helper format nomor telepon lokal (08...)
    $formatPhone = function ($hp) {
        $s = preg_replace('/[^0-9+]/', '', (string)$hp);
        if ($s === '') return '';
        if ($s[0] === '+') $s = substr($s, 1);
        if (strncmp($s, '62', 2) === 0) return '0' . substr($s, 2);
        return $s;
    };

    $data = [];
    $no = $start + 1;
    foreach ($rows as $row) {
        $sub = [];
        $userId = intval($row['id']);
        $rawNama = trim((string)($row['nama_lengkap'] ?? 'Tanpa Nama'));
        $namaEsc = htmlspecialchars($rawNama, ENT_QUOTES, 'UTF-8');
        $namaAttr = htmlspecialchars(addslashes($rawNama), ENT_QUOTES, 'UTF-8');
        $hpFormatted = htmlspecialchars($formatPhone($row['no_hp']), ENT_QUOTES, 'UTF-8');
        $hpAttr = htmlspecialchars(addslashes($hpFormatted), ENT_QUOTES, 'UTF-8');

        // 0. Kolom No
        $sub[] = '<div class="text-center" style="color:#667085; font-size:13px; font-weight:500;">' . ($no++) . '</div>';

        // 1. Kolom Nama Anggota (Identik approval_users.php)
        $initial = strtoupper(mb_substr($rawNama !== '' ? $rawNama : 'A', 0, 1, 'UTF-8'));
        if (empty($initial)) $initial = 'A';

        $waktuStr = '-';
        if (!empty($row['created_at'])) {
            $dt = new DateTime($row['created_at']);
            $bulanIndo = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
            $waktuStr = $dt->format('d') . ' ' . $bulanIndo[intval($dt->format('n'))] . ' ' . $dt->format('Y');
        }

        $userHtml = '<div class="d-flex align-items-center" style="gap: 12px !important;">
            <a href="#" onclick="showUserDetailFromRekap(event, this)" data-id="' . $userId . '" data-name="' . $namaAttr . '" data-phone="' . $hpAttr . '" class="position-relative flex-shrink-0 d-block" style="width:38px; height:38px; text-decoration:none;" title="Periksa Berkas ' . $namaEsc . '">
                <div style="display:flex; width:38px; height:38px; border-radius:50%; background:#FFF0E6; color:#FF5F0A; font-weight:700; font-size:14px; align-items:center; justify-content:center; border:1.5px solid #FFD6AE;">
                    ' . $initial . '
                </div>
            </a>
            <div style="min-width: 0; flex: 1;">
                <a href="#" onclick="showUserDetailFromRekap(event, this)" data-id="' . $userId . '" data-name="' . $namaAttr . '" data-phone="' . $hpAttr . '" class="user-name-link text-decoration-none" style="font-weight:600; color:#101828; font-size:13.5px; line-height:1.3; white-space:nowrap; text-overflow:ellipsis; overflow:hidden; display:block;" title="Periksa Berkas ' . $namaEsc . '">
                    ' . $namaEsc . '
                </a>
                <div style="font-size:11.5px; color:#667085; line-height:1.2; margin-top:2px;">
                    Bergabung: ' . $waktuStr . '
                </div>
            </div>
        </div>';
        $sub[] = $userHtml;

        // 2. Kolom Nomor HP (Identik approval_users.php)
        $sub[] = '<div class="text-center">
            <div class="d-inline-flex align-items-center" style="gap: 8px !important; font-size:13px; font-weight:500; color:#344054;">
                <i class="fe fe-phone" style="font-size:12px; color:#98A2B3;"></i>
                <span>' . $hpFormatted . '</span>
            </div>
        </div>';

        // 3. Kolom Berkas KYC
        $hasKtp = !empty($row['has_ktp']);
        $hasSelfie = !empty($row['has_selfie']);

        $ktpBadge = $hasKtp 
            ? '<span style="background:#ECFDF3; color:#027A48; border:1px solid #A6F4C5; font-size:11px; font-weight:600; padding:2px 7px; border-radius:6px; display:inline-flex; align-items:center; gap:3px;"><i class="fe fe-check" style="font-size:10px;"></i> KTP</span>'
            : '<span style="background:#F2F4F7; color:#667085; border:1px solid #EAECF0; font-size:11px; font-weight:500; padding:2px 7px; border-radius:6px; display:inline-flex; align-items:center; gap:3px;"><i class="fe fe-minus" style="font-size:10px;"></i> KTP</span>';

        $selfieBadge = $hasSelfie 
            ? '<span style="background:#ECFDF3; color:#027A48; border:1px solid #A6F4C5; font-size:11px; font-weight:600; padding:2px 7px; border-radius:6px; display:inline-flex; align-items:center; gap:3px;"><i class="fe fe-check" style="font-size:10px;"></i> Selfie</span>'
            : '<span style="background:#F2F4F7; color:#667085; border:1px solid #EAECF0; font-size:11px; font-weight:500; padding:2px 7px; border-radius:6px; display:inline-flex; align-items:center; gap:3px;"><i class="fe fe-minus" style="font-size:10px;"></i> Selfie</span>';

        $sub[] = '<div class="d-flex align-items-center justify-content-center gap-1">' . $ktpBadge . $selfieBadge . '</div>';

        // 4. Kolom Status (Identik approval_users.php)
        $sub[] = '<div class="text-center">
            <span class="d-inline-flex align-items-center" style="background:#FFF9EB; color:#B54708; border:1px solid #FEDF89; font-size:11.5px; font-weight:600; padding:4px 10px; border-radius:12px; gap: 7px !important;">
                <span style="width:6px; height:6px; border-radius:50%; background:#F79009; display:inline-block; flex-shrink:0;"></span>
                <span>Menunggu</span>
            </span>
        </div>';

        // 5. Kolom Aksi (Tombol titik tiga identik approval_users.php)
        $sub[] = '<div class="text-center">
            <button type="button" class="btn btn-sm action-menu-button shadow-none" 
                data-user-id="' . $userId . '"
                data-user-name="' . $namaAttr . '"
                data-user-phone="' . $hpAttr . '"
                aria-label="Tindakan pengguna"
                style="width:32px; height:32px; border-radius:8px; border:1px solid #D0D5DD; background:#FFFFFF; color:#475467; display:inline-flex; align-items:center; justify-content:center; font-size:14px;">
                <i class="fa-solid fa-ellipsis-vertical"></i>
            </button>
        </div>';

        $data[] = $sub;
    }

    $out = ['draw' => $draw, 'recordsTotal' => $totalRecords, 'recordsFiltered' => $filteredTotal, 'data' => $data];
    @file_put_contents(__DIR__ . '/fetch_pending_users_ok.log', date('c') . " rows=" . count($rows) . " total={$totalRecords} filtered={$filteredTotal}\n", FILE_APPEND);
    echo json_encode($out, JSON_UNESCAPED_UNICODE);
    exit;
} catch (Exception $e) {
    @file_put_contents(__DIR__ . '/fetch_pending_users_error.log', date('c') . " " . $e->getMessage() . "\n", FILE_APPEND);
    $draw = isset($_POST['draw']) ? intval($_POST['draw']) : 1;
    echo json_encode(['draw' => $draw, 'recordsTotal' => 0, 'recordsFiltered' => 0, 'data' => [], 'error' => 'server_error'], JSON_UNESCAPED_UNICODE);
    exit;
}
