<?php
include "../dashboard/head.php";
?>
<link rel="stylesheet" href="/gas_web/assets/plugins/bootstrap-datepicker/bootstrap-datepicker.css">
<?php
include "../dashboard/icon.php";
include "../dashboard/header.php";

// Load config and helpers
$configCandidates = [ 
    realpath(__DIR__ . '/../koneksi/config.php'), 
    realpath(__DIR__ . '/../../koneksi/config.php'), 
    realpath(dirname(__DIR__, 2) . '/koneksi/config.php') 
];
$cfgOk = false; 
foreach ($configCandidates as $c) { 
    if ($c && file_exists($c)) { require_once $c; $cfgOk = true; break; } 
}
if (!$cfgOk) { 
    http_response_code(500); 
    echo 'Server config not found.'; 
    exit(); 
}

// Load storage_config for profile images
$storageCandidates = [
    realpath(__DIR__ . '/../../../flutter_api/storage_config.php'),
    realpath(dirname(__DIR__, 3) . '/flutter_api/storage_config.php'),
    realpath(dirname(__DIR__, 2) . '/flutter_api/storage_config.php')
];
foreach ($storageCandidates as $s) {
    if ($s && file_exists($s)) { require_once $s; break; }
}

// Validasi ID Pengguna
$userId = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($userId <= 0) {
    header("Location: approval_users.php");
    exit();
}

$startInEditMode = isset($_GET['edit']) && $_GET['edit'] === '1';

// Query data pengguna
$userStmt = $con->prepare("SELECT id, no_hp, nama_lengkap, alamat_domisili, tanggal_lahir, created_at, status_akun, foto_profil FROM pengguna WHERE id = ? LIMIT 1");
$userStmt->bind_param("i", $userId);
$userStmt->execute();
$userResult = $userStmt->get_result();
$userData = $userResult ? $userResult->fetch_assoc() : null;
$userStmt->close();

if (!$userData) {
    header("Location: approval_users.php?error=Pengguna+tidak+ditemukan");
    exit();
}

// Helper format telepon lokal (08...)
function displayLocalPhone($hp) {
    $hp = (string)($hp ?? '');
    $s = preg_replace('/[^0-9+]/', '', $hp);
    if ($s === '') return '';
    if ($s[0] === '+') $s = substr($s, 1);
    if (strncmp($s, '62', 2) === 0) return '0' . substr($s, 2);
    if ($s[0] === '0') return $s;
    return $s;
}

// Helper nomor internasional WhatsApp (+62...)
function getWhatsAppCleanPhone($hp) {
    $hp = (string)($hp ?? '');
    $s = preg_replace('/[^0-9]/', '', $hp);
    if ($s === '') return '';
    if (substr($s, 0, 1) === '0') return '62' . substr($s, 1);
    if (substr($s, 0, 2) === '62') return $s;
    return '62' . $s;
}

// Helper URL foto profil dengan HMAC token
function getUserPhotoUrl($userId, $filename) {
    if (empty($filename)) return null;
    $secret = defined('PROFILE_IMAGE_SECRET') ? PROFILE_IMAGE_SECRET : 'dev-change-this-secret';
    $exp = time() + 86400;
    $payload = $userId . ':' . $filename . ':' . $exp;
    $sig = hash_hmac('sha256', $payload, $secret);
    return '../../user/foto_profil_image.php?id=' . urlencode($userId) . '&exp=' . $exp . '&sig=' . $sig;
}

$photoUrl = !empty($userData['foto_profil']) ? getUserPhotoUrl($userData['id'], $userData['foto_profil']) : null;
$initial = strtoupper(substr(trim($userData['nama_lengkap'] ?? 'U'), 0, 1));
if ($initial === '') $initial = 'U';

// Query berkas KYC (KTP & Selfie)
$hasKtp = false;
$hasSelfie = false;
$ktpUrl = null;
$selfieUrl = null;
$verData = null;

try {
    // Deteksi kolom yang tepat untuk ORDER BY di tabel verifikasi_pengguna
    $verOrderCol = 'created_at';
    $chkVerCreated = @$con->query("SHOW COLUMNS FROM verifikasi_pengguna LIKE 'created_at'");
    if (!$chkVerCreated || $chkVerCreated->num_rows === 0) {
        $chkVerId = @$con->query("SHOW COLUMNS FROM verifikasi_pengguna LIKE 'id'");
        if ($chkVerId && $chkVerId->num_rows > 0) {
            $verOrderCol = 'id';
        } else {
            $verOrderCol = 'id_pengguna';
        }
    }

    $verStmt = $con->prepare("SELECT foto_ktp, foto_selfie FROM verifikasi_pengguna WHERE id_pengguna = ? ORDER BY {$verOrderCol} DESC LIMIT 1");
    if ($verStmt) {
        $verStmt->bind_param("i", $userId);
        $verStmt->execute();
        $verResult = $verStmt->get_result();
        $verData = $verResult ? $verResult->fetch_assoc() : null;
        $verStmt->close();
    }
} catch (Throwable $e) {
    $verData = null;
}

if ($verData) {
    if (!empty($verData['foto_ktp'])) {
        $ktpPath = $verData['foto_ktp'];
        if (file_exists($ktpPath) || file_exists(dirname(__DIR__, 2) . '/flutter_api/foto_verifikasi/' . basename($ktpPath))) {
            $hasKtp = true;
            $ktpUrl = '../verification_image.php?user_id=' . $userId . '&type=ktp';
        }
    }
    if (!empty($verData['foto_selfie'])) {
        $selfiePath = $verData['foto_selfie'];
        if (file_exists($selfiePath) || file_exists(dirname(__DIR__, 2) . '/flutter_api/foto_verifikasi/' . basename($selfiePath))) {
            $hasSelfie = true;
            $selfieUrl = '../verification_image.php?user_id=' . $userId . '&type=selfie';
        }
    }
}

// Status Akun Flags
$rawStatus = strtolower(trim($userData['status_akun'] ?? ''));
$isSuspended = ($rawStatus === 'suspended');
$isApproved = in_array($rawStatus, ['approved', 'verified']);
$isPending = ($rawStatus === 'pending');

// Status Label & Warna
if ($isSuspended) {
    $statusBadgeClass = 'bg-warning-subtle text-warning-emphasis border-warning';
    $statusText = 'Ditangguhkan';
    $statusDotColor = '#F79009';
} elseif ($isApproved) {
    $statusBadgeClass = 'bg-success-subtle text-success border-success';
    $statusText = 'Disetujui / Aktif';
    $statusDotColor = '#12B76A';
} else {
    $statusBadgeClass = 'bg-primary-subtle text-primary border-primary';
    $statusText = ucfirst($rawStatus ?: 'Menunggu');
    $statusDotColor = '#0086C9';
}

// Deteksi nama kolom jenis tabungan ('nama' vs 'nama_jenis')
$jtNameCol = 'nama';
$chkNama = @$con->query("SHOW COLUMNS FROM jenis_tabungan LIKE 'nama'");
if (!$chkNama || $chkNama->num_rows === 0) {
    $jtNameCol = 'nama_jenis';
}

// Deteksi kolom status di tabungan_masuk
$hasStatusMasuk = false;
$chkStatMasuk = @$con->query("SHOW COLUMNS FROM tabungan_masuk LIKE 'status'");
if ($chkStatMasuk && $chkStatMasuk->num_rows > 0) {
    $hasStatusMasuk = true;
}
$statusMasukClause = $hasStatusMasuk ? " AND (tm.status IN ('berhasil','approved','disetujui','completed','lunas','success') OR tm.status IS NULL OR tm.status = '')" : "";

// Deteksi kolom status di tabungan_keluar
$hasStatusKeluar = false;
$chkStatKeluar = @$con->query("SHOW COLUMNS FROM tabungan_keluar LIKE 'status'");
if ($chkStatKeluar && $chkStatKeluar->num_rows > 0) {
    $hasStatusKeluar = true;
}
$statusKeluarClause = $hasStatusKeluar ? " AND ((LOWER(TRIM(tk.metode)) IN ('tunai_kantor','tunai kantor','tunai-kantor') AND tk.status = 'completed') OR (LOWER(TRIM(tk.metode)) NOT IN ('tunai_kantor','tunai kantor','tunai-kantor') AND tk.status IN ('approved','completed')))" : "";

// Siapkan kandidat identifier pengguna (id, no_hp lokal, no_hp 62)
$userPhoneRaw = $userData['no_hp'] ?? '';
$userPhoneLocal = displayLocalPhone($userPhoneRaw);
$userPhone62 = getWhatsAppCleanPhone($userPhoneRaw);
$idCandidates = array_values(array_unique(array_filter([
    strval($userId),
    $userPhoneRaw,
    $userPhoneLocal,
    $userPhone62
])));
$inListSql = "'" . implode("','", array_map(function($v) use ($con) { return $con->real_escape_string($v); }, $idCandidates)) . "'";

// Hitung TOTAL SALDO TABUNGAN (seperti di aplikasi mobile: di luar Simpanan Pokok & Wajib)
$totalSaldoTabungan = 0;

try {
    // 1. Coba hitung dari tabel ledger tabungan_masuk
    $qTotalTab = $con->query("
        SELECT COALESCE(SUM(tm.jumlah), 0) as total_masuk
        FROM tabungan_masuk tm
        JOIN jenis_tabungan jt ON tm.id_jenis_tabungan = jt.id
        WHERE tm.id_pengguna IN ({$inListSql})
          {$statusMasukClause}
          AND LOWER(jt.{$jtNameCol}) NOT LIKE '%pokok%'
          AND LOWER(jt.{$jtNameCol}) NOT LIKE '%wajib%'
    ");
    $totalMasuk = 0;
    if ($qTotalTab && $rowM = $qTotalTab->fetch_assoc()) {
        $totalMasuk = floatval($rowM['total_masuk'] ?? 0);
    }

    $totalKeluar = 0;
    $chkTk = @$con->query("SHOW TABLES LIKE 'tabungan_keluar'");
    if ($chkTk && $chkTk->num_rows > 0) {
        $qKeluar = $con->query("
            SELECT COALESCE(SUM(tk.jumlah), 0) as total_keluar
            FROM tabungan_keluar tk
            JOIN jenis_tabungan jt ON tk.id_jenis_tabungan = jt.id
            WHERE tk.id_pengguna IN ({$inListSql})
              {$statusKeluarClause}
              AND LOWER(jt.{$jtNameCol}) NOT LIKE '%pokok%'
              AND LOWER(jt.{$jtNameCol}) NOT LIKE '%wajib%'
        ");
        if ($qKeluar && $rowK = $qKeluar->fetch_assoc()) {
            $totalKeluar = floatval($rowK['total_keluar'] ?? 0);
        }
    }

    $totalSaldoTabungan = max(0, $totalMasuk - $totalKeluar);

    // 2. Fallback: jika tabungan_masuk 0, periksa tabel mulai_nabung
    if ($totalSaldoTabungan == 0) {
        $chkMn = @$con->query("SHOW TABLES LIKE 'mulai_nabung'");
        if ($chkMn && $chkMn->num_rows > 0) {
            $qMn = $con->query("
                SELECT COALESCE(SUM(jumlah), 0) as total_mn
                FROM mulai_nabung
                WHERE (id_tabungan IN ({$inListSql}) OR nomor_hp IN ({$inListSql}))
                  AND (status IN ('berhasil','approved','disetujui') OR status IS NULL OR status = '')
                  AND LOWER(jenis_tabungan) NOT LIKE '%pokok%'
                  AND LOWER(jenis_tabungan) NOT LIKE '%wajib%'
            ");
            if ($qMn && $rMn = $qMn->fetch_assoc()) {
                $totalSaldoTabungan = floatval($rMn['total_mn'] ?? 0);
            }
        }
    }

    // 3. Fallback: jika masih 0 tapi pengguna.saldo > 0
    if ($totalSaldoTabungan == 0 && floatval($userData['saldo'] ?? 0) > 0) {
        $totalSaldoTabungan = floatval($userData['saldo']);
    }
} catch (Throwable $e) {
    $totalSaldoTabungan = floatval($userData['saldo'] ?? 0);
}

// Query Riwayat Transaksi Anggota (10 Terakhir)
$transactions = [];
$totalTxCount = 0;

try {
    $statusSelectMasuk = $hasStatusMasuk ? "tm.status" : "'berhasil' as status";
    $statusSelectKeluar = $hasStatusKeluar ? "tk.status" : "'completed' as status";

    $qTx = $con->query("
        SELECT * FROM (
            (SELECT 'masuk' as tipe, tm.jumlah, tm.keterangan, {$statusSelectMasuk}, tm.created_at, COALESCE(jt.{$jtNameCol}, 'Setoran') as jenis_nama
             FROM tabungan_masuk tm
             LEFT JOIN jenis_tabungan jt ON tm.id_jenis_tabungan = jt.id
             WHERE tm.id_pengguna IN ({$inListSql}))
            UNION ALL
            (SELECT 'keluar' as tipe, tk.jumlah, tk.keterangan, {$statusSelectKeluar}, tk.created_at, COALESCE(jt.{$jtNameCol}, 'Penarikan') as jenis_nama
             FROM tabungan_keluar tk
             LEFT JOIN jenis_tabungan jt ON tk.id_jenis_tabungan = jt.id
             WHERE tk.id_pengguna IN ({$inListSql}))
        ) as combined_tx
        ORDER BY created_at DESC LIMIT 10
    ");
    if ($qTx) {
        while ($tx = $qTx->fetch_assoc()) {
            $transactions[] = $tx;
        }
    }

    // Hitung total jumlah transaksi
    $qCount = $con->query("
        SELECT (
            (SELECT COUNT(*) FROM tabungan_masuk WHERE id_pengguna IN ({$inListSql})) +
            (SELECT COUNT(*) FROM tabungan_keluar WHERE id_pengguna IN ({$inListSql}))
        ) as total_tx
    ");
    if ($qCount && $rCount = $qCount->fetch_assoc()) {
        $totalTxCount = intval($rCount['total_tx'] ?? 0);
    }
} catch (Throwable $e) {
    $transactions = [];
    $totalTxCount = 0;
}

// Hitung Usia Pengguna jika tanggal lahir valid
$usiaPengguna = '-';
$tglLahirDisplay = '-';
$tglLahirValue = '';
if (!empty($userData['tanggal_lahir'])) {
    $tglObj = DateTime::createFromFormat('Y-m-d', $userData['tanggal_lahir']);
    if ($tglObj) {
        $tglLahirDisplay = $tglObj->format('d/m/Y');
        $tglLahirValue = $tglObj->format('d/m/Y');
        $today = new DateTime();
        $diff = $today->diff($tglObj);
        $usiaPengguna = $diff->y . ' Tahun';
    }
}

$waPhone = getWhatsAppCleanPhone($userData['no_hp']);
$waMessage = "Halo Bapak/Ibu " . rawurlencode($userData['nama_lengkap']) . ", kami dari Pengurus Koperasi GAS menghubungi terkait akun keanggotaan Anda.";
$waUrl = "https://wa.me/{$waPhone}?text={$waMessage}";
?>

<div class="container-fluid">
  <div class="row">
    <?php include "../dashboard/menu.php"; ?>

    <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 py-4" style="background:#F8F9FA; min-height:100vh;">
      
      <!-- TOP NAVIGATION & HEADER ACTION BAR -->
      <div class="mb-4">
        <!-- Breadcrumb -->
        <nav aria-label="breadcrumb">
          <ol class="breadcrumb mb-2" style="font-size:12.5px;">
            <li class="breadcrumb-item"><a href="../dashboard/" class="text-decoration-none" style="color:#667085;">Dashboard</a></li>
            <li class="breadcrumb-item"><a href="approval_users.php" class="text-decoration-none" style="color:#667085;">Semua Pengguna</a></li>
            <li class="breadcrumb-item active" aria-current="page" style="color:#FF5F0A; font-weight:600;">Detail Anggota</li>
          </ol>
        </nav>

        <!-- Page Header & Action Buttons -->
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
          <div class="d-flex align-items-center gap-2">
            <a href="approval_users.php" class="btn btn-sm d-inline-flex align-items-center shadow-none" 
               style="gap:6px !important; border:1px solid #D0D5DD; background:#FFFFFF; color:#344054; font-weight:500; font-size:13px; border-radius:8px; padding:7px 14px; box-shadow:0 1px 2px rgba(16,24,40,0.05);"
               title="Kembali ke Daftar Semua Pengguna">
              <i class="fe fe-arrow-left" style="font-size:14px;"></i>
              <span>Kembali</span>
            </a>
            <div>
              <h4 class="mb-0" style="font-weight:700; color:#101828; letter-spacing:-0.4px; font-size:20px;">
                Detail Anggota
              </h4>
            </div>
          </div>

          <!-- Action Buttons Group -->
          <div class="d-flex align-items-center flex-wrap gap-2">
            <!-- Hubungi WhatsApp -->
            <a href="<?= htmlspecialchars($waUrl, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer" 
               class="btn btn-sm d-inline-flex align-items-center shadow-none text-white" 
               style="gap:7px !important; background:#25D366; border:1px solid #1EBE5D; font-weight:600; font-size:13px; border-radius:8px; padding:7px 14px; box-shadow:0 1px 2px rgba(37,211,102,0.2);">
              <i class="fa-brands fa-whatsapp" style="font-size:15px;"></i>
              <span>Hubungi WhatsApp</span>
            </a>

            <!-- Mode Edit / Simpan Button -->
            <div id="viewModeButtons" class="d-inline-flex align-items-center gap-2">
              <button type="button" class="btn btn-sm d-inline-flex align-items-center shadow-none text-white" 
                      onclick="enableEditMode()"
                      style="gap:6px !important; background:#FF5F0A; border:1px solid #E05309; font-weight:600; font-size:13px; border-radius:8px; padding:7px 14px; box-shadow:0 1px 2px rgba(255,95,10,0.2);">
                <i class="fe fe-edit-2" style="font-size:13px;"></i>
                <span>Edit Data</span>
              </button>

              <!-- More Actions Dropdown -->
              <div class="dropdown">
                <button class="btn btn-sm d-inline-flex align-items-center shadow-none" type="button" data-bs-toggle="dropdown" aria-expanded="false"
                        style="width:34px; height:34px; border:1px solid #D0D5DD; background:#FFFFFF; color:#475467; border-radius:8px; justify-content:center; box-shadow:0 1px 2px rgba(16,24,40,0.05);">
                  <i class="fa-solid fa-ellipsis-vertical" style="font-size:13px;"></i>
                </button>
                <ul class="dropdown-menu dropdown-menu-end shadow-sm" style="border-radius:10px; border:1px solid #EAECF0; font-size:13px; min-width:190px; padding:6px;">
                  <li>
                    <button class="dropdown-item d-flex align-items-center gap-2 text-danger py-2" type="button" onclick="triggerResetPassword()">
                      <i class="fe fe-key" style="font-size:14px;"></i>
                      <span>Reset Kata Sandi</span>
                    </button>
                  </li>
                  <li><hr class="dropdown-divider my-1"></li>
                  <?php if ($isSuspended): ?>
                  <li>
                    <button class="dropdown-item d-flex align-items-center gap-2 text-success py-2" type="button" onclick="triggerUnsuspendUser()">
                      <i class="fe fe-check-circle" style="font-size:14px;"></i>
                      <span>Cabut Penangguhan</span>
                    </button>
                  </li>
                  <?php else: ?>
                  <li>
                    <button class="dropdown-item d-flex align-items-center gap-2 text-warning py-2" type="button" onclick="triggerSuspendUser()">
                      <i class="fe fe-slash" style="font-size:14px;"></i>
                      <span>Tangguhkan Akun</span>
                    </button>
                  </li>
                  <?php endif; ?>
                  <li><hr class="dropdown-divider my-1"></li>
                  <li>
                    <button class="dropdown-item d-flex align-items-center gap-2 text-danger py-2" type="button" onclick="triggerDeleteUser()">
                      <i class="fe fe-trash-2" style="font-size:14px;"></i>
                      <span>Hapus Akun Pengguna</span>
                    </button>
                  </li>
                </ul>
              </div>
            </div>

            <!-- Edit Mode Action Buttons (Hidden by default) -->
            <div id="editModeButtons" class="d-none align-items-center gap-2">
              <button type="button" class="btn btn-sm d-inline-flex align-items-center shadow-none" 
                      onclick="cancelEditMode()"
                      style="gap:6px !important; border:1px solid #D0D5DD; background:#FFFFFF; color:#344054; font-weight:600; font-size:13px; border-radius:8px; padding:7px 14px;">
                <i class="fe fe-x" style="font-size:14px;"></i>
                <span>Batal</span>
              </button>
              <button type="button" class="btn btn-sm d-inline-flex align-items-center shadow-none text-white" 
                      id="btnSaveUser"
                      onclick="submitUserEdit()"
                      style="gap:6px !important; background:#FF5F0A; border:1px solid #E05309; font-weight:600; font-size:13px; border-radius:8px; padding:7px 16px; box-shadow:0 1px 2px rgba(255,95,10,0.2);">
                <i class="fe fe-check" style="font-size:14px;"></i>
                <span>Simpan Perubahan</span>
              </button>
            </div>
          </div>
        </div>
      </div>

      <!-- HERO PROFILE CARD & STATS SUMMARY -->
      <div class="card mb-4 border-0" style="border-radius:16px; background:#FFFFFF; box-shadow:0 1px 3px rgba(16,24,40,0.06); border:1px solid #EAECF0 !important;">
        <div class="card-body p-4">
          <div class="row g-4 align-items-center">
            
            <!-- Left: Avatar & Identity -->
            <div class="col-lg-6 col-md-12">
              <div class="d-flex align-items-center gap-3">
                <!-- Large Avatar with fallback & Avatar Lightbox click -->
                <div class="position-relative flex-shrink-0" style="width:76px; height:76px; cursor:pointer;" 
                     onclick="openAvatarLightbox('<?= htmlspecialchars($photoUrl ?? '', ENT_QUOTES, 'UTF-8') ?>', '<?= htmlspecialchars($userData['nama_lengkap'], ENT_QUOTES, 'UTF-8') ?>', '<?= htmlspecialchars($statusText, ENT_QUOTES, 'UTF-8') ?>', '<?= !empty($userData['created_at']) ? date('d M Y', strtotime($userData['created_at'])) : '-' ?>')"
                     title="Klik untuk melihat foto profil anggota">
                  <?php if ($photoUrl): ?>
                    <img src="<?= htmlspecialchars($photoUrl, ENT_QUOTES, 'UTF-8') ?>" 
                         alt="<?= htmlspecialchars($userData['nama_lengkap'], ENT_QUOTES, 'UTF-8') ?>" 
                         style="width:76px; height:76px; border-radius:50%; object-fit:cover; border:2px solid #EAECF0; display:block;"
                         onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                    <div style="display:none; width:76px; height:76px; border-radius:50%; background:#FFF0E6; color:#FF5F0A; font-weight:700; font-size:26px; align-items:center; justify-content:center; border:2px solid #FFD6AE;">
                      <?= htmlspecialchars($initial) ?>
                    </div>
                  <?php else: ?>
                    <div style="display:flex; width:76px; height:76px; border-radius:50%; background:#FFF0E6; color:#FF5F0A; font-weight:700; font-size:26px; align-items:center; justify-content:center; border:2px solid #FFD6AE;">
                      <?= htmlspecialchars($initial) ?>
                    </div>
                  <?php endif; ?>
                  <!-- Online / Status Dot -->
                  <span class="position-absolute bottom-0 end-0 p-1 border border-white rounded-circle" 
                        style="width:18px; height:18px; background:<?= $statusDotColor ?>; transform:translate(-2px, -2px);"
                        title="Status: <?= htmlspecialchars($statusText, ENT_QUOTES, 'UTF-8') ?>"></span>
                </div>

                <!-- Info Details -->
                <div style="min-width:0; flex:1;">
                  <div class="d-flex align-items-center flex-wrap gap-2 mb-2">
                    <h3 class="mb-0" style="font-size:20px; font-weight:700; color:#101828; line-height:1.2;">
                      <?= htmlspecialchars($userData['nama_lengkap'], ENT_QUOTES, 'UTF-8') ?>
                    </h3>
                    <!-- Status Badge with breathing room between dot and text -->
                    <span class="badge d-inline-flex align-items-center px-3 py-1.5" 
                          style="font-size:12px; font-weight:600; border-radius:12px; background:<?= $isSuspended ? '#FFF9EB' : ($isApproved ? '#ECFDF3' : '#EFF8FF') ?>; color:<?= $isSuspended ? '#B54708' : ($isApproved ? '#027A48' : '#175CD3') ?>; border:1px solid <?= $isSuspended ? '#FEDF89' : ($isApproved ? '#A6F4C5' : '#B2DDFF') ?>; gap:8px !important;">
                      <span style="width:7px; height:7px; border-radius:50%; background:<?= $statusDotColor ?>; display:inline-block; margin-right:4px;"></span>
                      <span><?= htmlspecialchars($statusText, ENT_QUOTES, 'UTF-8') ?></span>
                    </span>
                  </div>

                  <div class="d-flex align-items-center flex-wrap" style="gap:18px !important; font-size:13px; color:#667085;">
                    <!-- Nomor HP (1. Memberi jarak agar tidak mepet dengan icon) -->
                    <div class="d-inline-flex align-items-center" style="gap:8px !important;">
                      <i class="fe fe-phone" style="font-size:13.5px; color:#98A2B3; margin-right:3px;"></i>
                      <span style="font-weight:500; color:#344054;"><?= htmlspecialchars(displayLocalPhone($userData['no_hp'])) ?></span>
                      <button type="button" class="btn p-0 border-0 shadow-none text-muted ms-1" 
                              title="Salin Nomor HP" 
                              onclick="copyToClipboard('<?= htmlspecialchars(displayLocalPhone($userData['no_hp']), ENT_QUOTES, 'UTF-8') ?>', 'Nomor HP disalin')">
                        <i class="fe fe-copy" style="font-size:12px;"></i>
                      </button>
                    </div>

                    <!-- Bergabung (2. Memberi jarak agar tidak mepet dengan icon) -->
                    <div class="d-inline-flex align-items-center" style="gap:8px !important;">
                      <i class="fe fe-calendar" style="font-size:13.5px; color:#98A2B3; margin-right:3px;"></i>
                      <span>Bergabung: <?= !empty($userData['created_at']) ? date('d M Y', strtotime($userData['created_at'])) : '-' ?></span>
                    </div>
                  </div>
                </div>
              </div>
            </div>

            <!-- Right: 2 Balanced Financial & Account Mini Cards -->
            <div class="col-lg-6 col-md-12">
              <div class="row g-2">
                <!-- Mini Card: Total Saldo Tabungan (5. Menampilkan nilai riil tabungan) -->
                <div class="col-sm-6 col-12">
                  <div class="p-3 rounded-3" style="background:#FFF9F5; border:1px solid #FFE4D6;">
                    <div class="d-flex align-items-center justify-content-between mb-1">
                      <span style="font-size:11.5px; font-weight:700; color:#FF5F0A; text-transform:uppercase; letter-spacing:0.4px;">Total Saldo Tabungan</span>
                      <div style="width:26px; height:26px; border-radius:7px; background:#FFEAD5; display:flex; align-items:center; justify-content:center; color:#FF5F0A; font-size:12px;">
                        <i class="fa-solid fa-wallet"></i>
                      </div>
                    </div>
                    <div style="font-size:18px; font-weight:800; color:#101828;">
                      Rp <?= number_format($totalSaldoTabungan, 0, ',', '.') ?>
                    </div>
                    <div style="font-size:11px; color:#667085; margin-top:2px;">
                      Tidak termasuk Simpanan Pokok & Wajib
                    </div>
                  </div>
                </div>

                <!-- Mini Card: Verifikasi KYC -->
                <div class="col-sm-6 col-12">
                  <div class="p-3 rounded-3" style="background:#F8F9FC; border:1px solid #E2E8F0;">
                    <div class="d-flex align-items-center justify-content-between mb-1">
                      <span style="font-size:11.5px; font-weight:700; color:#475467; text-transform:uppercase; letter-spacing:0.4px;">Status KYC</span>
                      <div style="width:26px; height:26px; border-radius:7px; background:#EEF2F6; display:flex; align-items:center; justify-content:center; color:#475467; font-size:12px;">
                        <i class="fa-solid fa-id-card"></i>
                      </div>
                    </div>
                    <div style="font-size:15px; font-weight:700; color:<?= ($hasKtp && $hasSelfie) ? '#027A48' : '#B54708' ?>;">
                      <?= ($hasKtp && $hasSelfie) ? '✓ Terverifikasi' : '⚠️ Berkas Kurang' ?>
                    </div>
                    <div style="font-size:11px; color:#667085; margin-top:2px;">
                      <?= ($hasKtp && $hasSelfie) ? 'KTP & Selfie Terverifikasi' : 'Lengkapi KTP atau Selfie' ?>
                    </div>
                  </div>
                </div>
              </div>
            </div>

          </div>
        </div>
      </div>

      <!-- MAIN TABS CONTAINER -->
      <div class="card border-0" style="border-radius:16px; background:#FFFFFF; box-shadow:0 1px 3px rgba(16,24,40,0.06); border:1px solid #EAECF0 !important; overflow:hidden;">
        <!-- Tab Headers -->
        <div class="card-header bg-white border-bottom px-4 pt-3 pb-0" style="border-color:#EAECF0 !important;">
          <ul class="nav nav-tabs border-0" id="detailUserTabs" role="tablist" style="gap:24px;">
            <li class="nav-item" role="presentation">
              <button class="nav-link active px-1 py-3 text-start position-relative d-inline-flex align-items-center gap-2" 
                      id="tab-biodata-btn" data-bs-toggle="tab" data-bs-target="#tab-biodata" type="button" role="tab"
                      style="font-size:14px; font-weight:600; color:#344054; border:none; background:transparent;">
                <i class="fe fe-user" style="font-size:15px;"></i>
                <span>Biodata & Akun</span>
              </button>
            </li>
            <li class="nav-item" role="presentation">
              <button class="nav-link px-1 py-3 text-start position-relative d-inline-flex align-items-center gap-2" 
                      id="tab-kyc-btn" data-bs-toggle="tab" data-bs-target="#tab-kyc" type="button" role="tab"
                      style="font-size:14px; font-weight:600; color:#667085; border:none; background:transparent;">
                <i class="fe fe-shield" style="font-size:15px;"></i>
                <span>Dokumen KYC (KTP & Selfie)</span>
                <?php if ($hasKtp && $hasSelfie): ?>
                  <span class="badge bg-success-subtle text-success border border-success px-1.5 py-0.5" style="font-size:10px; border-radius:6px;">Lengkap</span>
                <?php else: ?>
                  <span class="badge bg-warning-subtle text-warning border border-warning px-1.5 py-0.5" style="font-size:10px; border-radius:6px;">Kurang</span>
                <?php endif; ?>
              </button>
            </li>
            <li class="nav-item" role="presentation">
              <button class="nav-link px-1 py-3 text-start position-relative d-inline-flex align-items-center gap-2" 
                      id="tab-transaksi-btn" data-bs-toggle="tab" data-bs-target="#tab-transaksi" type="button" role="tab"
                      style="font-size:14px; font-weight:600; color:#667085; border:none; background:transparent;">
                <i class="fe fe-activity" style="font-size:15px;"></i>
                <span>Riwayat Transaksi</span>
                <span class="badge" style="background:#F2F4F7; color:#344054; font-size:11px; border-radius:10px; padding:2px 7px;"><?= $totalTxCount ?></span>
              </button>
            </li>
          </ul>
        </div>

        <!-- Tab Content Panes -->
        <div class="card-body p-4">
          <div class="tab-content" id="detailUserTabsContent">
            
            <!-- TAB 1: BIODATA & AKUN -->
            <div class="tab-pane fade show active" id="tab-biodata" role="tabpanel">
              <form id="formEditUser" onsubmit="event.preventDefault(); submitUserEdit();">
                <input type="hidden" name="id" id="inputUserId" value="<?= $userData['id'] ?>">

                <div class="row g-4">
                  <!-- Left Column: Data Pribadi (Executive Modern Grid) -->
                  <div class="col-lg-7 col-md-12">
                    <div class="p-4 rounded-3 h-100 bg-white" style="border:1px solid #EAECF0; box-shadow:0 1px 2px rgba(16,24,40,0.03);">
                      
                      <!-- Header Card (4. Memberi jarak lega antara icon dan teks) -->
                      <div class="d-flex align-items-center justify-content-between mb-4 pb-2 border-bottom" style="border-color:#F2F4F7 !important;">
                        <div class="d-flex align-items-center" style="gap:16px !important;">
                          <div style="width:38px; height:38px; border-radius:10px; background:#FFF0E6; color:#FF5F0A; display:flex; align-items:center; justify-content:center; font-size:16px; flex-shrink:0;">
                            <i class="fe fe-user-check"></i>
                          </div>
                          <div style="margin-left:2px;">
                            <h6 class="mb-0" style="font-weight:700; color:#101828; font-size:15px; line-height:1.3;">Informasi Pribadi Anggota</h6>
                            <span style="font-size:12px; color:#667085; display:block; margin-top:2px;">Data identitas dan domisili terverifikasi</span>
                          </div>
                        </div>
                        <div class="view-state">
                          <button type="button" class="btn btn-sm btn-light border shadow-none d-inline-flex align-items-center gap-1.5" 
                                  onclick="enableEditMode()" style="font-size:12px; font-weight:600; padding:5px 12px; border-radius:6px; color:#344054;">
                            <i class="fe fe-edit-2" style="font-size:11px; color:#FF5F0A;"></i> Ubah
                          </button>
                        </div>
                      </div>

                      <!-- VIEW STATE: Clean Executive Typography Grid -->
                      <div class="view-state">
                        <div class="row g-3">
                          
                          <!-- Nama Lengkap -->
                          <div class="col-12">
                            <div class="p-3 rounded-2" style="background:#F9FAFB; border:1px solid #F2F4F7;">
                              <div style="font-size:11px; font-weight:700; color:#667085; text-transform:uppercase; letter-spacing:0.5px; margin-bottom:5px;">
                                Nama Lengkap
                              </div>
                              <div class="d-flex align-items-center" style="gap:10px !important;">
                                <i class="fe fe-user" style="color:#FF5F0A; font-size:15px;"></i>
                                <span style="font-size:15px; font-weight:700; color:#101828;" id="viewNamaLengkap">
                                  <?= htmlspecialchars($userData['nama_lengkap'], ENT_QUOTES, 'UTF-8') ?>
                                </span>
                              </div>
                            </div>
                          </div>

                          <!-- Nomor HP -->
                          <div class="col-md-6 col-12">
                            <div class="p-3 rounded-2 h-100" style="background:#F9FAFB; border:1px solid #F2F4F7;">
                              <div style="font-size:11px; font-weight:700; color:#667085; text-transform:uppercase; letter-spacing:0.5px; margin-bottom:5px;">
                                Nomor WhatsApp / HP
                              </div>
                              <div class="d-flex align-items-center justify-content-between">
                                <div class="d-flex align-items-center" style="gap:10px !important;">
                                  <i class="fe fe-phone" style="color:#027A48; font-size:15px;"></i>
                                  <span style="font-size:14px; font-weight:600; color:#101828;" id="viewNoHp">
                                    <?= htmlspecialchars(displayLocalPhone($userData['no_hp'])) ?>
                                  </span>
                                </div>
                                <button type="button" class="btn btn-sm btn-link p-0 text-muted shadow-none" 
                                        onclick="copyToClipboard('<?= htmlspecialchars(displayLocalPhone($userData['no_hp']), ENT_QUOTES, 'UTF-8') ?>', 'Nomor HP disalin')"
                                        title="Salin Nomor HP">
                                  <i class="fe fe-copy" style="font-size:13px;"></i>
                                </button>
                              </div>
                            </div>
                          </div>

                          <!-- Tanggal Lahir & Usia -->
                          <div class="col-md-6 col-12">
                            <div class="p-3 rounded-2 h-100" style="background:#F9FAFB; border:1px solid #F2F4F7;">
                              <div style="font-size:11px; font-weight:700; color:#667085; text-transform:uppercase; letter-spacing:0.5px; margin-bottom:5px;">
                                Tanggal Lahir & Usia
                              </div>
                              <div class="d-flex align-items-center" style="gap:10px !important;" id="viewTanggalLahir">
                                <i class="fe fe-calendar" style="color:#175CD3; font-size:15px;"></i>
                                <span style="font-size:14px; font-weight:600; color:#101828;">
                                  <?= htmlspecialchars($tglLahirDisplay) ?>
                                </span>
                                <?php if ($usiaPengguna !== '-'): ?>
                                  <span class="badge" style="background:#EFF8FF; color:#175CD3; border:1px solid #B2DDFF; font-size:11px; font-weight:600; border-radius:6px; padding:2px 7px;">
                                    <?= htmlspecialchars($usiaPengguna) ?>
                                  </span>
                                <?php endif; ?>
                              </div>
                            </div>
                          </div>

                          <!-- Alamat Domisili -->
                          <div class="col-12">
                            <div class="p-3 rounded-2" style="background:#F9FAFB; border:1px solid #F2F4F7;">
                              <div style="font-size:11px; font-weight:700; color:#667085; text-transform:uppercase; letter-spacing:0.5px; margin-bottom:5px;">
                                Alamat Domisili Lengkap
                              </div>
                              <div class="d-flex align-items-start" style="gap:10px !important;">
                                <i class="fe fe-map-pin" style="color:#B54708; font-size:15px; margin-top:2px;"></i>
                                <span style="font-size:13.5px; color:#344054; line-height:1.5;" id="viewAlamat">
                                  <?= !empty($userData['alamat_domisili']) ? nl2br(htmlspecialchars($userData['alamat_domisili'], ENT_QUOTES, 'UTF-8')) : '<span class="text-muted font-italic">Belum mengisi alamat domisili.</span>' ?>
                                </span>
                              </div>
                            </div>
                          </div>

                        </div>
                      </div>

                      <!-- EDIT STATE: 6. Form Fields Berstandar Profesional (Mirip Tambah Pengguna) -->
                      <div class="edit-state d-none">
                        <div class="row g-3">
                          
                          <!-- Nama Lengkap Input -->
                          <div class="col-12">
                            <label class="form-label field-label">
                              Nama Lengkap <span class="required-star text-danger">*</span>
                            </label>
                            <div class="field-control-icon">
                              <i class="fe fe-user field-icon"></i>
                              <input type="text" class="form-control field-input" id="inputNamaLengkap" name="nama_lengkap" 
                                     value="<?= htmlspecialchars($userData['nama_lengkap'], ENT_QUOTES, 'UTF-8') ?>" 
                                     placeholder="Masukkan nama lengkap anggota" required>
                            </div>
                          </div>

                          <!-- Nomor HP Input -->
                          <div class="col-md-6 col-12">
                            <label class="form-label field-label">
                              Nomor WhatsApp / HP <span class="required-star text-danger">*</span>
                            </label>
                            <div class="field-control-icon">
                              <i class="fe fe-phone field-icon"></i>
                              <input type="tel" class="form-control field-input" id="inputNoHp" name="no_hp" 
                                     value="<?= htmlspecialchars(displayLocalPhone($userData['no_hp']), ENT_QUOTES, 'UTF-8') ?>" 
                                     placeholder="Contoh: 08123456789" required autocomplete="off" inputmode="numeric">
                            </div>
                            <div class="field-hint">Gunakan format lokal (contoh: 08123456789)</div>
                          </div>

                          <!-- Tanggal Lahir Input -->
                          <div class="col-md-6 col-12">
                            <label class="form-label field-label">
                              Tanggal Lahir (dd/mm/yyyy)
                            </label>
                            <div class="field-control-icon">
                              <i class="fe fe-calendar field-icon" style="cursor:pointer;" id="iconCalendar"></i>
                              <input type="text" class="form-control field-input" id="inputTanggalLahir" name="tanggal_lahir" 
                                     value="<?= htmlspecialchars($tglLahirValue) ?>" 
                                     placeholder="dd/mm/yyyy" autocomplete="off" maxlength="10" inputmode="numeric">
                            </div>
                            <div class="field-hint">Format tanggal: hari/bulan/tahun (Contoh: 23/04/1998)</div>
                          </div>

                          <!-- Alamat Domisili Textarea -->
                          <div class="col-12">
                            <label class="form-label field-label">
                              Alamat Domisili Lengkap
                            </label>
                            <div class="field-control-icon">
                              <i class="fe fe-map-pin field-icon" style="top:22px;"></i>
                              <textarea class="form-control field-input-textarea" id="inputAlamat" name="alamat_domisili" rows="3" 
                                        placeholder="Masukkan nama jalan, nomor rumah, RT/RW, kelurahan, kecamatan, kota/kabupaten"><?= htmlspecialchars($userData['alamat_domisili'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>
                            </div>
                          </div>

                        </div>
                      </div>

                    </div>
                  </div>

                  <!-- Right Column: Status Sistem & Keamanan -->
                  <div class="col-lg-5 col-md-12">
                    <div class="p-4 rounded-3 h-100 bg-white" style="border:1px solid #EAECF0; box-shadow:0 1px 2px rgba(16,24,40,0.03);">
                      <div class="d-flex align-items-center gap-2.5 mb-4 pb-2 border-bottom" style="border-color:#F2F4F7 !important;">
                        <div style="width:38px; height:38px; border-radius:10px; background:#F0F9FF; color:#0086C9; display:flex; align-items:center; justify-content:center; font-size:16px;">
                          <i class="fe fe-shield"></i>
                        </div>
                        <div>
                          <h6 class="mb-0" style="font-weight:700; color:#101828; font-size:15px;">Status Sistem & Keamanan</h6>
                          <span style="font-size:12px; color:#667085;">Parameter hak akses dan otentikasi</span>
                        </div>
                      </div>

                      <div class="d-flex flex-column gap-3">
                        <!-- Waktu Daftar & Status Akun Box -->
                        <div class="p-3 bg-light rounded-2 border" style="border-color:#EAECF0 !important;">
                          <div class="d-flex justify-content-between align-items-center mb-2 pb-2 border-bottom" style="border-color:#E5E7EB !important;">
                            <span style="font-size:12.5px; color:#667085;">Tanggal Registrasi</span>
                            <span style="font-size:13px; font-weight:600; color:#344054;"><?= !empty($userData['created_at']) ? date('d/m/Y H:i', strtotime($userData['created_at'])) . ' WIB' : '-' ?></span>
                          </div>
                          <div class="d-flex justify-content-between align-items-center">
                            <span style="font-size:12.5px; color:#667085;">Status Akun</span>
                            <span class="badge d-inline-flex align-items-center px-2.5 py-1" 
                                  style="font-size:11.5px; font-weight:600; border-radius:12px; background:<?= $isSuspended ? '#FFF9EB' : ($isApproved ? '#ECFDF3' : '#EFF8FF') ?>; color:<?= $isSuspended ? '#B54708' : ($isApproved ? '#027A48' : '#175CD3') ?>; border:1px solid <?= $isSuspended ? '#FEDF89' : ($isApproved ? '#A6F4C5' : '#B2DDFF') ?>; gap:6px !important;">
                              <span style="width:6px; height:6px; border-radius:50%; background:<?= $statusDotColor ?>; display:inline-block; margin-right:2px;"></span>
                              <span><?= htmlspecialchars($statusText, ENT_QUOTES, 'UTF-8') ?></span>
                            </span>
                          </div>
                        </div>

                        <!-- Keamanan Kata Sandi Box -->
                        <div class="p-3 bg-light rounded-2 border" style="border-color:#EAECF0 !important;">
                          <div class="d-flex align-items-center justify-content-between mb-2">
                            <div>
                              <div style="font-size:13px; font-weight:700; color:#101828;">Kata Sandi Anggota</div>
                              <div style="font-size:11.5px; color:#667085;">Reset sandi jika anggota lupa kata sandi login</div>
                            </div>
                            <div style="width:32px; height:32px; border-radius:8px; background:#FEF3F2; color:#B42318; display:flex; align-items:center; justify-content:center; font-size:13px;">
                              <i class="fe fe-lock"></i>
                            </div>
                          </div>
                          <button type="button" class="btn btn-sm w-100 shadow-none d-flex align-items-center justify-content-center gap-2 mt-2" 
                                  id="btnResetPasswordInside"
                                  onclick="triggerResetPassword()"
                                  style="background:#FEF3F2; color:#B42318; border:1px solid #FECDCA; border-radius:8px; font-size:12.5px; font-weight:600; padding:8px 12px;">
                            <i class="fe fe-key" style="font-size:13px;"></i>
                            <span>Kirim Password Baru via WhatsApp</span>
                          </button>
                        </div>

                        <!-- Otorisasi Akses -->
                        <div class="p-3 bg-light rounded-2 border" style="border-color:#EAECF0 !important;">
                          <div class="d-flex align-items-center justify-content-between mb-2">
                            <div>
                              <div style="font-size:13px; font-weight:700; color:#101828;">Otorisasi Akses</div>
                              <div style="font-size:11.5px; color:#667085;">Kontrol izin login dan transaksi anggota</div>
                            </div>
                          </div>
                          <?php if ($isSuspended): ?>
                            <button type="button" class="btn btn-sm w-100 shadow-none d-flex align-items-center justify-content-center gap-2" 
                                    onclick="triggerUnsuspendUser()"
                                    style="background:#ECFDF3; color:#027A48; border:1px solid #A6F4C5; border-radius:8px; font-size:12.5px; font-weight:600; padding:8px 12px;">
                              <i class="fe fe-check-circle" style="font-size:13px;"></i>
                              <span>Aktifkan Kembali Akun Ini</span>
                            </button>
                          <?php else: ?>
                            <button type="button" class="btn btn-sm w-100 shadow-none d-flex align-items-center justify-content-center gap-2" 
                                    onclick="triggerSuspendUser()"
                                    style="background:#FFFAEB; color:#B54708; border:1px solid #FEDF89; border-radius:8px; font-size:12.5px; font-weight:600; padding:8px 12px;">
                              <i class="fe fe-slash" style="font-size:13px;"></i>
                              <span>Tangguhkan Akses Anggota</span>
                            </button>
                          <?php endif; ?>
                        </div>

                      </div>
                    </div>
                  </div>

                </div>
              </form>
            </div>

            <!-- TAB 2: DOKUMEN KYC (SIDE-BY-SIDE KTP & SELFIE) -->
            <div class="tab-pane fade" id="tab-kyc" role="tabpanel">
              <div class="row g-4">
                
                <!-- CARD FOTO KTP -->
                <div class="col-lg-6 col-12">
                  <div class="p-4 rounded-3 h-100 bg-white" style="border:1.5px solid #EAECF0;">
                    <div class="d-flex align-items-center justify-content-between mb-3 pb-2 border-bottom" style="border-color:#F2F4F7 !important;">
                      <div class="d-flex align-items-center gap-2">
                        <div style="width:32px; height:32px; border-radius:8px; background:#FFF0E6; color:#FF5F0A; display:flex; align-items:center; justify-content:center; font-size:14px;">
                          <i class="fa-solid fa-id-card"></i>
                        </div>
                        <div>
                          <h6 class="mb-0" style="font-weight:700; color:#101828; font-size:14.5px;">Foto KTP Asli</h6>
                          <span style="font-size:11.5px; color:#667085;">Kartu Tanda Penduduk Republik Indonesia</span>
                        </div>
                      </div>
                      <?php if ($hasKtp): ?>
                        <span class="badge bg-success-subtle text-success border border-success px-2 py-1" style="font-size:11px; border-radius:6px;">
                          ✓ Terverifikasi
                        </span>
                      <?php else: ?>
                        <span class="badge bg-warning-subtle text-warning border border-warning px-2 py-1" style="font-size:11px; border-radius:6px;">
                          ⚠️ Belum Diunggah
                        </span>
                      <?php endif; ?>
                    </div>

                    <!-- KTP Image Preview Box -->
                    <div class="text-center p-3 rounded-2 position-relative" 
                         style="background:#F8F9FA; border:1px dashed #D0D5DD; min-height:240px; display:flex; align-items:center; justify-content:center;">
                      <?php if ($hasKtp): ?>
                        <div class="position-relative w-100" style="max-width:380px;">
                          <img src="<?= htmlspecialchars($ktpUrl, ENT_QUOTES, 'UTF-8') ?>" 
                               alt="Foto KTP" 
                               id="imgKtpPreview"
                               class="img-fluid rounded-2 shadow-sm"
                               style="max-height:220px; object-fit:contain; cursor:zoom-in; transition:transform 0.2s;"
                               onclick="openAvatarLightbox('<?= htmlspecialchars($ktpUrl, ENT_QUOTES, 'UTF-8') ?>', 'Foto KTP - <?= htmlspecialchars($userData['nama_lengkap'], ENT_QUOTES, 'UTF-8') ?>', 'Dokumen KTP', 'Terverifikasi')">
                          <div class="mt-2 d-flex justify-content-center gap-2">
                            <button type="button" class="btn btn-sm btn-light border shadow-none" 
                                    onclick="openAvatarLightbox('<?= htmlspecialchars($ktpUrl, ENT_QUOTES, 'UTF-8') ?>', 'Foto KTP - <?= htmlspecialchars($userData['nama_lengkap'], ENT_QUOTES, 'UTF-8') ?>', 'Dokumen KTP', 'Terverifikasi')"
                                    style="font-size:12px; font-weight:600;">
                              <i class="fe fe-maximize-2 me-1"></i> Perbesar Resolusi Penuh
                            </button>
                            <a href="<?= htmlspecialchars($ktpUrl, ENT_QUOTES, 'UTF-8') ?>" target="_blank" class="btn btn-sm btn-light border shadow-none" style="font-size:12px; font-weight:600;">
                              <i class="fe fe-external-link me-1"></i> Tab Baru
                            </a>
                          </div>
                        </div>
                      <?php else: ?>
                        <div class="py-4 text-center">
                          <div style="width:48px; height:48px; border-radius:50%; background:#F2F4F7; color:#98A2B3; display:inline-flex; align-items:center; justify-content:center; font-size:22px; margin-bottom:8px;">
                            <i class="fa-solid fa-id-card"></i>
                          </div>
                          <div style="font-size:13px; font-weight:600; color:#344054;">Belum Ada Berkas KTP</div>
                          <div style="font-size:11.5px; color:#667085;">Foto KTP belum diunggah oleh pengguna atau admin.</div>
                        </div>
                      <?php endif; ?>
                    </div>

                    <!-- Upload Replacement Form (Only active in Edit Mode) -->
                    <div class="mt-3 edit-state d-none">
                      <label class="form-label" style="font-size:12px; font-weight:600; color:#344054;">
                        <?= $hasKtp ? 'Unggah Ulang / Ganti Foto KTP' : 'Unggah Foto KTP Sekarang' ?>
                      </label>
                      <input type="file" class="form-control form-control-sm" id="inputFotoKtp" accept="image/*" style="font-size:12.5px;">
                      <div class="form-text" style="font-size:11px;">Format JPG, PNG, atau WEBP. Maks 5MB.</div>
                    </div>
                  </div>
                </div>

                <!-- CARD FOTO SELFIE WAJAH -->
                <div class="col-lg-6 col-12">
                  <div class="p-4 rounded-3 h-100 bg-white" style="border:1.5px solid #EAECF0;">
                    <div class="d-flex align-items-center justify-content-between mb-3 pb-2 border-bottom" style="border-color:#F2F4F7 !important;">
                      <div class="d-flex align-items-center gap-2">
                        <div style="width:32px; height:32px; border-radius:8px; background:#F0F9FF; color:#0086C9; display:flex; align-items:center; justify-content:center; font-size:14px;">
                          <i class="fa-solid fa-camera"></i>
                        </div>
                        <div>
                          <h6 class="mb-0" style="font-weight:700; color:#101828; font-size:14.5px;">Foto Selfie / Wajah</h6>
                          <span style="font-size:11.5px; color:#667085;">Verifikasi Wajah Pemilik Akun</span>
                        </div>
                      </div>
                      <?php if ($hasSelfie): ?>
                        <span class="badge bg-success-subtle text-success border border-success px-2 py-1" style="font-size:11px; border-radius:6px;">
                          ✓ Terverifikasi
                        </span>
                      <?php else: ?>
                        <span class="badge bg-warning-subtle text-warning border border-warning px-2 py-1" style="font-size:11px; border-radius:6px;">
                          ⚠️ Belum Diunggah
                        </span>
                      <?php endif; ?>
                    </div>

                    <!-- Selfie Image Preview Box -->
                    <div class="text-center p-3 rounded-2 position-relative" 
                         style="background:#F8F9FA; border:1px dashed #D0D5DD; min-height:240px; display:flex; align-items:center; justify-content:center;">
                      <?php if ($hasSelfie): ?>
                        <div class="position-relative w-100" style="max-width:380px;">
                          <img src="<?= htmlspecialchars($selfieUrl, ENT_QUOTES, 'UTF-8') ?>" 
                               alt="Foto Selfie" 
                               id="imgSelfiePreview"
                               class="img-fluid rounded-2 shadow-sm"
                               style="max-height:220px; object-fit:contain; cursor:zoom-in; transition:transform 0.2s;"
                               onclick="openAvatarLightbox('<?= htmlspecialchars($selfieUrl, ENT_QUOTES, 'UTF-8') ?>', 'Foto Selfie - <?= htmlspecialchars($userData['nama_lengkap'], ENT_QUOTES, 'UTF-8') ?>', 'Dokumen Selfie', 'Terverifikasi')">
                          <div class="mt-2 d-flex justify-content-center gap-2">
                            <button type="button" class="btn btn-sm btn-light border shadow-none" 
                                    onclick="openAvatarLightbox('<?= htmlspecialchars($selfieUrl, ENT_QUOTES, 'UTF-8') ?>', 'Foto Selfie - <?= htmlspecialchars($userData['nama_lengkap'], ENT_QUOTES, 'UTF-8') ?>', 'Dokumen Selfie', 'Terverifikasi')"
                                    style="font-size:12px; font-weight:600;">
                              <i class="fe fe-maximize-2 me-1"></i> Perbesar Resolusi Penuh
                            </button>
                            <a href="<?= htmlspecialchars($selfieUrl, ENT_QUOTES, 'UTF-8') ?>" target="_blank" class="btn btn-sm btn-light border shadow-none" style="font-size:12px; font-weight:600;">
                              <i class="fe fe-external-link me-1"></i> Tab Baru
                            </a>
                          </div>
                        </div>
                      <?php else: ?>
                        <div class="py-4 text-center">
                          <div style="width:48px; height:48px; border-radius:50%; background:#F2F4F7; color:#98A2B3; display:inline-flex; align-items:center; justify-content:center; font-size:22px; margin-bottom:8px;">
                            <i class="fa-solid fa-camera"></i>
                          </div>
                          <div style="font-size:13px; font-weight:600; color:#344054;">Belum Ada Berkas Selfie</div>
                          <div style="font-size:11.5px; color:#667085;">Foto selfie belum diunggah oleh pengguna atau admin.</div>
                        </div>
                      <?php endif; ?>
                    </div>

                    <!-- Upload Replacement Form (Only active in Edit Mode) -->
                    <div class="mt-3 edit-state d-none">
                      <label class="form-label" style="font-size:12px; font-weight:600; color:#344054;">
                        <?= $hasSelfie ? 'Unggah Ulang / Ganti Foto Selfie' : 'Unggah Foto Selfie Sekarang' ?>
                      </label>
                      <input type="file" class="form-control form-control-sm" id="inputFotoSelfie" accept="image/*" style="font-size:12.5px;">
                      <div class="form-text" style="font-size:11px;">Format JPG, PNG, atau WEBP. Maks 5MB.</div>
                    </div>
                  </div>
                </div>

              </div>
            </div>

            <!-- TAB 3: RIWAYAT TRANSAKSI ANGGOTA -->
            <div class="tab-pane fade" id="tab-transaksi" role="tabpanel">
              <div class="d-flex justify-content-between align-items-center mb-3">
                <div>
                  <h6 class="mb-0" style="font-weight:700; color:#101828; font-size:14.5px;">Riwayat Mutasi & Transaksi Terakhir</h6>
                  <span style="font-size:12.5px; color:#667085;">Daftar 10 riwayat setoran tabungan dan penarikan saldo milik anggota</span>
                </div>
              </div>

              <div class="table-responsive rounded-3 border" style="border-color:#EAECF0 !important;">
                <table class="table align-middle mb-0" style="font-size:13px;">
                  <thead style="background:#F9FAFB; color:#475467; font-size:12px; font-weight:600; text-transform:uppercase; letter-spacing:0.3px;">
                    <tr>
                      <th style="padding:12px 16px;">Waktu Transaksi</th>
                      <th style="padding:12px 16px;">Jenis & Keterangan</th>
                      <th style="padding:12px 16px;" class="text-end">Nominal</th>
                      <th style="padding:12px 16px;" class="text-center">Status</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php if (!empty($transactions)): ?>
                      <?php foreach ($transactions as $tx): 
                        $isMasuk = ($tx['tipe'] === 'masuk');
                        $nominal = floatval($tx['jumlah'] ?? 0);
                        $statusRaw = strtolower(trim($tx['status'] ?? 'berhasil'));
                        $isSuccess = in_array($statusRaw, ['berhasil', 'approved', 'disetujui', 'completed', 'lunas', 'success']);
                      ?>
                      <tr>
                        <td style="padding:12px 16px; color:#344054;">
                          <div style="font-weight:600; color:#101828;">
                            <?= !empty($tx['created_at']) ? date('d M Y', strtotime($tx['created_at'])) : '-' ?>
                          </div>
                          <div style="font-size:11.5px; color:#667085;">
                            <?= !empty($tx['created_at']) ? date('H:i', strtotime($tx['created_at'])) . ' WIB' : '-' ?>
                          </div>
                        </td>
                        <td style="padding:12px 16px;">
                          <div class="d-flex align-items-center gap-2">
                            <div style="width:28px; height:28px; border-radius:50%; background:<?= $isMasuk ? '#ECFDF3' : '#FEF3F2' ?>; color:<?= $isMasuk ? '#12B76A' : '#F04438' ?>; display:flex; align-items:center; justify-content:center; font-size:11px;">
                              <i class="fa-solid <?= $isMasuk ? 'fa-arrow-down' : 'fa-arrow-up' ?>"></i>
                            </div>
                            <div>
                              <div style="font-weight:600; color:#101828;"><?= htmlspecialchars($tx['jenis_nama'] ?? ($isMasuk ? 'Setoran Tabungan' : 'Penarikan Dana'), ENT_QUOTES, 'UTF-8') ?></div>
                              <div style="font-size:11.5px; color:#667085;"><?= htmlspecialchars($tx['keterangan'] ?? '-', ENT_QUOTES, 'UTF-8') ?></div>
                            </div>
                          </div>
                        </td>
                        <td style="padding:12px 16px; text-align:right;">
                          <span style="font-weight:700; font-size:13.5px; color:<?= $isMasuk ? '#027A48' : '#B42318' ?>;">
                            <?= $isMasuk ? '+Rp ' : '-Rp ' ?><?= number_format($nominal, 0, ',', '.') ?>
                          </span>
                        </td>
                        <td style="padding:12px 16px;" class="text-center">
                          <?php if ($isSuccess): ?>
                            <span class="badge" style="background:#ECFDF3; color:#027A48; border:1px solid #A6F4C5; font-size:11px; font-weight:600; border-radius:10px; padding:3px 8px;">
                              Berhasil
                            </span>
                          <?php elseif ($statusRaw === 'pending'): ?>
                            <span class="badge" style="background:#FFF9EB; color:#B54708; border:1px solid #FEDF89; font-size:11px; font-weight:600; border-radius:10px; padding:3px 8px;">
                              Menunggu
                            </span>
                          <?php else: ?>
                            <span class="badge" style="background:#FEF3F2; color:#B42318; border:1px solid #FECDCA; font-size:11px; font-weight:600; border-radius:10px; padding:3px 8px;">
                              <?= htmlspecialchars(ucfirst($statusRaw)) ?>
                            </span>
                          <?php endif; ?>
                        </td>
                      </tr>
                      <?php endforeach; ?>
                    <?php else: ?>
                      <tr>
                        <td colspan="4" class="text-center py-5 text-muted">
                          <div class="d-flex flex-column align-items-center justify-content-center">
                            <div style="width:44px; height:44px; border-radius:50%; background:#F2F4F7; color:#98A2B3; display:flex; align-items:center; justify-content:center; font-size:20px; margin-bottom:8px;">
                              <i class="fe fe-inbox"></i>
                            </div>
                            <div style="font-weight:600; color:#344054; font-size:13.5px;">Belum Ada Riwayat Transaksi</div>
                            <div style="font-size:12px; color:#667085;">Anggota ini belum melakukan transaksi tabungan atau penarikan.</div>
                          </div>
                        </td>
                      </tr>
                    <?php endif; ?>
                  </tbody>
                </table>
              </div>
            </div>

          </div>
        </div>
      </div>

    </main>
  </div>
</div>

<!-- ======================================================== -->
<!-- MODAL: 7. EXECUTIVE PROFILE PHOTO VIEWER (LUXURY MODAL) -->
<!-- ======================================================== -->
<div class="modal fade" id="avatarLightboxModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered" style="max-width: 440px;">
    <div class="modal-content border-0 shadow-lg" style="border-radius: 20px; overflow: hidden; background: #FFFFFF;">
      
      <!-- Modal Header -->
      <div class="modal-header border-bottom py-3 px-4" style="background: #FAFAFB;">
        <div class="d-flex align-items-center gap-2">
          <div style="width: 28px; height: 28px; border-radius: 7px; background: #FFF0E6; color: #FF5F0A; display: flex; align-items: center; justify-content: center; font-size: 13px;">
            <i class="fe fe-user"></i>
          </div>
          <h6 class="modal-title mb-0" style="font-weight: 700; color: #101828; font-size: 14.5px;">Foto Profil Anggota</h6>
        </div>
        <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>

      <!-- Modal Body: Centered Framed Avatar & Details -->
      <div class="modal-body p-4 text-center">
        <!-- Framed Avatar Image -->
        <div class="mx-auto mb-3 position-relative" style="width: 240px; height: 240px; border-radius: 20px; overflow: hidden; border: 4px solid #FFFFFF; box-shadow: 0 12px 32px rgba(16, 24, 40, 0.14); background: #F2F4F7;">
          <img id="avatarLightboxImg" src="" 
               style="width: 100%; height: 100%; object-fit: cover; display: block;" 
               alt="Foto Profil">
        </div>

        <!-- Name & Status -->
        <h5 id="avatarLightboxTitle" class="mb-1" style="font-weight: 700; color: #101828; font-size: 17px;">
          <?= htmlspecialchars($userData['nama_lengkap'], ENT_QUOTES, 'UTF-8') ?>
        </h5>
        <div class="d-flex align-items-center justify-content-center gap-2 mb-2">
          <span class="badge d-inline-flex align-items-center px-2.5 py-1" id="avatarLightboxStatus"
                style="font-size: 11px; font-weight: 600; border-radius: 12px; background: <?= $isSuspended ? '#FFF9EB' : ($isApproved ? '#ECFDF3' : '#EFF8FF') ?>; color: <?= $isSuspended ? '#B54708' : ($isApproved ? '#027A48' : '#175CD3') ?>; border: 1px solid <?= $isSuspended ? '#FEDF89' : ($isApproved ? '#A6F4C5' : '#B2DDFF') ?>; gap: 6px !important;">
            <span style="width: 6px; height: 6px; border-radius: 50%; background: <?= $statusDotColor ?>; display: inline-block;"></span>
            <span id="avatarLightboxStatusText"><?= htmlspecialchars($statusText, ENT_QUOTES, 'UTF-8') ?></span>
          </span>
        </div>
        <div id="avatarLightboxDate" style="font-size: 12px; color: #667085;">
          Bergabung sejak: <?= !empty($userData['created_at']) ? date('d M Y', strtotime($userData['created_at'])) : '-' ?>
        </div>
      </div>

      <!-- Modal Footer -->
      <div class="modal-footer border-top py-2.5 px-4 justify-content-between" style="background: #FAFAFB;">
        <a id="avatarLightboxLink" href="#" target="_blank" class="btn btn-sm btn-light border d-inline-flex align-items-center gap-1.5" 
           style="font-size: 12.5px; font-weight: 600; border-radius: 8px; color: #344054;">
          <i class="fe fe-external-link" style="font-size: 12px;"></i>
          <span>Buka Ukuran Asli</span>
        </a>
        <button type="button" class="btn btn-sm text-white" data-bs-dismiss="modal" 
                style="background: #FF5F0A; border-color: #E05309; font-size: 12.5px; font-weight: 600; border-radius: 8px; padding: 6px 18px;">
          Tutup
        </button>
      </div>

    </div>
  </div>
</div>

<style>
  /* Tabs styling */
  #detailUserTabs .nav-link {
    transition: all 0.2s ease;
    border-bottom: 2px solid transparent !important;
  }
  #detailUserTabs .nav-link:hover {
    color: #FF5F0A !important;
  }
  #detailUserTabs .nav-link.active {
    color: #FF5F0A !important;
    border-bottom: 2px solid #FF5F0A !important;
  }

  /* ── 6. Form Fields Berstandar Profesional (Mirip Tambah Pengguna) ──── */
  .field-label {
    font-size: 12.5px;
    font-weight: 600;
    color: #344054;
    margin-bottom: 6px;
    letter-spacing: -0.1px;
  }
  .required-star {
    color: #D92D20;
    font-weight: 700;
  }
  .field-hint {
    font-size: 11.5px;
    color: #667085;
    margin-top: 5px;
  }
  .field-control-icon {
    position: relative;
    width: 100%;
  }
  .field-icon {
    position: absolute;
    left: 14px;
    top: 50%;
    transform: translateY(-50%);
    color: #98A2B3;
    font-size: 15px;
    pointer-events: none;
    transition: color 0.15s ease;
    z-index: 2;
  }
  .field-input {
    height: 44px;
    padding: 10px 14px 10px 42px !important;
    font-size: 13.5px;
    color: #101828;
    background: #FFFFFF;
    border: 1px solid #D0D5DD;
    border-radius: 8px !important;
    box-shadow: 0 1px 2px rgba(16, 24, 40, 0.05);
    transition: all 0.2s ease;
  }
  .field-input:hover {
    border-color: #98A2B3;
  }
  .field-input:focus {
    border-color: #FF5F0A !important;
    box-shadow: 0 0 0 4px rgba(255, 95, 10, 0.12) !important;
    outline: none;
  }
  .field-control-icon:focus-within .field-icon {
    color: #FF5F0A;
  }
  .field-input-textarea {
    padding: 12px 14px 12px 42px !important;
    font-size: 13.5px;
    color: #101828;
    background: #FFFFFF;
    border: 1px solid #D0D5DD;
    border-radius: 8px !important;
    box-shadow: 0 1px 2px rgba(16, 24, 40, 0.05);
    transition: all 0.2s ease;
    resize: vertical;
    min-height: 90px;
  }
  .field-input-textarea:hover {
    border-color: #98A2B3;
  }
  .field-input-textarea:focus {
    border-color: #FF5F0A !important;
    box-shadow: 0 0 0 4px rgba(255, 95, 10, 0.12) !important;
    outline: none;
  }
</style>

<?php include "../dashboard/js.php"; ?>
<script src="/gas_web/assets/plugins/bootstrap-datepicker/bootstrap-datepicker.js"></script>

<script>
  // Inisialisasi Datepicker
  if (typeof $ !== 'undefined' && $.fn.datepicker) {
    $('#inputTanggalLahir').datepicker({
      format: 'dd/mm/yyyy',
      autoclose: true,
      todayHighlight: true,
      orientation: 'bottom auto',
      container: 'body'
    });
  }

  // 3. Efek Aktif Sidebar "Semua Pengguna" otomatis dipertahankan
  document.addEventListener('DOMContentLoaded', function() {
    var sidebarLinks = document.querySelectorAll('#sidebarMenu a.nav-link');
    sidebarLinks.forEach(function(link) {
      var href = link.getAttribute('href') || '';
      if (href.indexOf('approval_users.php') !== -1) {
        link.classList.add('active');
      }
    });

    // Cek apakah mulai dalam Edit Mode (dari parameter URL ?edit=1)
    <?php if ($startInEditMode): ?>
    enableEditMode();
    <?php endif; ?>
  });

  // Salin Teks ke Clipboard
  function copyToClipboard(text, message) {
    if (!text) return;
    navigator.clipboard.writeText(text).then(function() {
      showSuccessNotification('Tersalin', message || 'Teks berhasil disalin ke clipboard.');
    });
  }

  // 7. Buka Modal Profil Mewah (Executive Profile Photo Viewer)
  function openAvatarLightbox(url, name, status, date) {
    if (!url) return;
    var modalEl = document.getElementById('avatarLightboxModal');
    var img = document.getElementById('avatarLightboxImg');
    var ttl = document.getElementById('avatarLightboxTitle');
    var link = document.getElementById('avatarLightboxLink');
    var stat = document.getElementById('avatarLightboxStatusText');
    var dateEl = document.getElementById('avatarLightboxDate');

    img.src = url;
    if (ttl && name) ttl.textContent = name;
    if (link) link.href = url;
    if (stat && status) stat.textContent = status;
    if (dateEl && date) dateEl.textContent = 'Bergabung sejak: ' + date;

    var modal = new bootstrap.Modal(modalEl);
    modal.show();
  }

  // Toggle Edit Mode
  function enableEditMode() {
    document.getElementById('viewModeButtons').classList.add('d-none');
    document.getElementById('editModeButtons').classList.remove('d-none');
    document.getElementById('editModeButtons').classList.add('d-inline-flex');

    document.querySelectorAll('.view-state').forEach(el => el.classList.add('d-none'));
    document.querySelectorAll('.edit-state').forEach(el => el.classList.remove('d-none'));

    // Switch ke Tab Biodata jika sedang di tab lain
    var tabBtn = document.getElementById('tab-biodata-btn');
    if (tabBtn) {
      var tab = new bootstrap.Tab(tabBtn);
      tab.show();
    }
  }

  function cancelEditMode() {
    document.getElementById('editModeButtons').classList.add('d-none');
    document.getElementById('editModeButtons').classList.remove('d-inline-flex');
    document.getElementById('viewModeButtons').classList.remove('d-none');

    document.querySelectorAll('.edit-state').forEach(el => el.classList.add('d-none'));
    document.querySelectorAll('.view-state').forEach(el => el.classList.remove('d-none'));
  }

  // Submit Perubahan Data Anggota
  async function submitUserEdit() {
    var btnSave = document.getElementById('btnSaveUser');
    var id = document.getElementById('inputUserId').value;
    var nama = document.getElementById('inputNamaLengkap').value.trim();
    var nohp = document.getElementById('inputNoHp').value.trim();
    var tgl = document.getElementById('inputTanggalLahir').value.trim();
    var alamat = document.getElementById('inputAlamat').value.trim();

    if (!nama) {
      showAdminInfoDialog({ title: 'Validasi', message: 'Nama lengkap wajib diisi.' });
      return;
    }
    if (!nohp) {
      showAdminInfoDialog({ title: 'Validasi', message: 'Nomor HP wajib diisi.' });
      return;
    }

    // Convert dd/mm/yyyy ke yyyy-mm-dd untuk database
    var tglDb = '';
    if (tgl) {
      var parts = tgl.split('/');
      if (parts.length === 3) {
        tglDb = parts[2] + '-' + parts[1] + '-' + parts[0];
      } else {
        tglDb = tgl;
      }
    }

    btnSave.disabled = true;
    btnSave.innerHTML = '<span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span> Menyimpan...';

    // 1. Cek apakah ada upload foto KTP atau Selfie
    var fotoKtpInput = document.getElementById('inputFotoKtp');
    var fotoSelfieInput = document.getElementById('inputFotoSelfie');
    var hasKtpFile = fotoKtpInput && fotoKtpInput.files && fotoKtpInput.files.length > 0;
    var hasSelfieFile = fotoSelfieInput && fotoSelfieInput.files && fotoSelfieInput.files.length > 0;

    try {
      if (hasKtpFile || hasSelfieFile) {
        var photoForm = new FormData();
        photoForm.append('id_pengguna', id);
        if (hasKtpFile) photoForm.append('foto_ktp', fotoKtpInput.files[0]);
        if (hasSelfieFile) photoForm.append('foto_selfie', fotoSelfieInput.files[0]);

        var uploadResp = await fetch('../../../flutter_api/admin_upload_foto_verifikasi.php', {
          method: 'POST',
          body: photoForm
        }).then(r => r.json());

        if (!uploadResp.success) {
          throw new Error(uploadResp.message || 'Gagal mengunggah berkas foto');
        }
      }

      // 2. Simpan Data Teks
      var form = new URLSearchParams();
      form.append('id', id);
      form.append('nama_lengkap', nama);
      form.append('no_hp', nohp);
      form.append('alamat_domisili', alamat);
      form.append('tanggal_lahir', tglDb);

      var updateResp = await fetch('../../../flutter_api/admin_update_user.php', {
        method: 'POST',
        body: form
      }).then(r => r.json());

      if (!updateResp.success) {
        throw new Error(updateResp.message || 'Gagal memperbarui data pengguna');
      }

      showAdminInfoDialog({
        title: 'Berhasil',
        message: 'Data anggota berhasil diperbarui.'
      }).then(function() {
        location.reload();
      });

    } catch (err) {
      showAdminInfoDialog({
        title: 'Kesalahan Penyimpanan',
        message: err.message || 'Terjadi kesalahan sistem saat menyimpan data.'
      });
    } finally {
      btnSave.disabled = false;
      btnSave.innerHTML = '<i class="fe fe-check" style="font-size:14px;"></i> <span>Simpan Perubahan</span>';
    }
  }

  // Trigger Reset Password
  async function triggerResetPassword() {
    var userId = '<?= $userData['id'] ?>';
    var userName = '<?= addslashes($userData['nama_lengkap']) ?>';
    var userPhone = '<?= addslashes(displayLocalPhone($userData['no_hp'])) ?>';

    var confirmed = await showAdminConfirmationDialog({
      title: 'Konfirmasi Reset Password',
      message: 'Reset password untuk ' + userName + '? Password baru yang diacak akan otomatis dikirimkan ke nomor WhatsApp ' + userPhone + '.',
      confirmText: 'Ya, Reset Password',
      cancelText: 'Batal',
      confirmButtonClass: 'btn-danger'
    });
    if (!confirmed) return;

    var btn = document.getElementById('btnResetPasswordInside');
    if (btn) {
      btn.disabled = true;
      btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Mereset Password...';
    }

    var form = new URLSearchParams();
    form.append('user_id', userId);

    fetch('reset_password.php', { method: 'POST', body: form })
      .then(r => r.json())
      .then(function(result) {
        if (result.success) {
          showAdminInfoDialog({
            title: 'Reset Password Berhasil',
            message: 'Kata sandi baru berhasil dibuat dan dikirim ke WhatsApp anggota.'
          });
        } else {
          showAdminInfoDialog({
            title: 'Reset Password Gagal',
            message: result.message || 'Gagal mereset password.'
          });
        }
      })
      .catch(function(err) {
        showAdminInfoDialog({
          title: 'Kesalahan Jaringan',
          message: err.message || 'Gagal menghubungi server.'
        });
      })
      .finally(function() {
        if (btn) {
          btn.disabled = false;
          btn.innerHTML = '<i class="fe fe-key" style="font-size:13px;"></i> <span>Kirim Password Baru via WhatsApp</span>';
        }
      });
  }

  // Trigger Tangguhkan Akun
  async function triggerSuspendUser() {
    var userId = '<?= $userData['id'] ?>';
    var ok = await showAdminConfirmationDialog({
      title: 'Tangguhkan Akun',
      message: 'Apakah Anda yakin ingin menangguhkan akun pengguna ini? Pengguna tidak dapat login hingga penangguhan dicabut.',
      confirmText: 'Ya, Tangguhkan',
      cancelText: 'Batal',
      confirmButtonClass: 'btn-warning'
    });
    if (!ok) return;

    var form = new URLSearchParams();
    form.append('id', userId);
    form.append('action', 'suspend');

    fetch('../../../flutter_api/admin_suspend_user.php', { method: 'POST', body: form })
      .then(r => r.json())
      .then(j => {
        if (j.success) {
          showAdminInfoDialog({ title: 'Berhasil', message: 'Akun pengguna berhasil ditangguhkan.' })
            .then(function() { location.reload(); });
        } else {
          showAdminInfoDialog({ title: 'Gagal', message: j.message || 'Terjadi kesalahan.' });
        }
      }).catch(e => {
        showAdminInfoDialog({ title: 'Kesalahan', message: 'Gagal menghubungi server.' });
      });
  }

  // Trigger Cabut Penangguhan
  async function triggerUnsuspendUser() {
    var userId = '<?= $userData['id'] ?>';
    var ok = await showAdminConfirmationDialog({
      title: 'Cabut Penangguhan',
      message: 'Apakah Anda yakin ingin mencabut penangguhan akun ini? Pengguna akan dapat login kembali.',
      confirmText: 'Ya, Cabut Penangguhan',
      cancelText: 'Batal',
      confirmButtonClass: 'btn-success'
    });
    if (!ok) return;

    var form = new URLSearchParams();
    form.append('id', userId);
    form.append('action', 'unsuspend');

    fetch('../../../flutter_api/admin_suspend_user.php', { method: 'POST', body: form })
      .then(r => r.json())
      .then(j => {
        if (j.success) {
          showAdminInfoDialog({ title: 'Berhasil', message: 'Penangguhan akun berhasil dicabut.' })
            .then(function() { location.reload(); });
        } else {
          showAdminInfoDialog({ title: 'Gagal', message: j.message || 'Terjadi kesalahan.' });
        }
      }).catch(e => {
        showAdminInfoDialog({ title: 'Kesalahan', message: 'Gagal menghubungi server.' });
      });
  }

  // Trigger Hapus Akun
  async function triggerDeleteUser() {
    var userId = '<?= $userData['id'] ?>';
    var ok = await showAdminConfirmationDialog({
      title: 'Konfirmasi Penghapusan Akun',
      message: 'Apakah Anda yakin ingin menonaktifkan pengguna ini? Pengguna tidak akan dapat login kembali.',
      confirmText: 'Ya, Nonaktifkan',
      cancelText: 'Batal',
      confirmButtonClass: 'btn-danger'
    });
    if (!ok) return;

    var form = new URLSearchParams();
    form.append('id_pengguna', userId);
    form.append('soft', '1');

    fetch('../../../flutter_api/delete_user.php', { method: 'POST', body: form })
      .then(r => r.json())
      .then(j => {
        if (j.success) {
          showAdminInfoDialog({ title: 'Berhasil', message: 'Pengguna berhasil dinonaktifkan.' })
            .then(function() { window.location.href = 'approval_users.php'; });
        } else {
          showAdminInfoDialog({ title: 'Gagal', message: j.message || 'Terjadi kesalahan.' });
        }
      }).catch(e => {
        showAdminInfoDialog({ title: 'Kesalahan', message: 'Gagal menghubungi server.' });
      });
  }
</script>
