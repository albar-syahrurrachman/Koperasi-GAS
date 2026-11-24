<!DOCTYPE html>
<html lang="id" data-bs-theme="auto">

<?php 
// Matikan error display di HTML agar tidak bocor notice/warning
ini_set('display_errors', '0');
error_reporting(E_ALL & ~E_NOTICE & ~E_DEPRECATED);

include "../dashboard/head.php"; 
include "../../koneksi/config.php";
include "../../koneksi/fungsi_indotgl.php";
include "../../koneksi/fungsi_waktu.php";

// Load storage_config for member photo URL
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
        $exp = time() + 86400;
        $payload = $userId . ':' . $filename . ':' . $exp;
        $sig = hash_hmac('sha256', $payload, $secret);
        return '/gas_web/login/user/foto_profil_image.php?id=' . urlencode($userId) . '&exp=' . $exp . '&sig=' . $sig;
    }
}

$bulanIndoFull = [
    1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni',
    7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
];

function formatFullIndoDateSafe($datetimeStr, $withTime = true) {
    global $bulanIndoFull;
    if (empty($datetimeStr) || $datetimeStr === '0000-00-00' || $datetimeStr === '0000-00-00 00:00:00') {
        return '-';
    }
    $ts = strtotime($datetimeStr);
    if ($ts === false) return '-';
    $d = date('j', $ts);
    $m = intval(date('n', $ts));
    $y = date('Y', $ts);
    $bulanName = $bulanIndoFull[$m] ?? date('F', $ts);
    
    if ($withTime) {
        return $d . ' ' . $bulanName . ' ' . $y . ', pukul ' . date('H:i', $ts) . ' WIB';
    } else {
        return $d . ' ' . $bulanName . ' ' . $y;
    }
}

$id_transaksi = isset($_GET['id']) ? intval($_GET['id']) : 0;
$detailTrx = null;
$fotoUrl = null;

if ($id_transaksi > 0 && isset($con) && $con instanceof mysqli) {
    $stmt = $con->prepare("
        SELECT tk.*, 
               p.nama_lengkap, p.no_hp, p.foto_profil, p.id AS user_id,
               COALESCE(jt.nama_jenis, 'Tabungan Sukarela') AS nama_jenis
        FROM tabungan_keluar tk
        LEFT JOIN pengguna p ON p.id = tk.id_pengguna
        LEFT JOIN jenis_tabungan jt ON jt.id = tk.id_jenis_tabungan
        WHERE tk.id = ? LIMIT 1
    ");
    if ($stmt) {
        $stmt->bind_param('i', $id_transaksi);
        $stmt->execute();
        $res = $stmt->get_result();
        if ($res && $res->num_rows > 0) {
            $detailTrx = $res->fetch_assoc();
            if (!empty($detailTrx['user_id']) && !empty($detailTrx['foto_profil'])) {
                $fotoUrl = getUserPhotoUrl($detailTrx['user_id'], $detailTrx['foto_profil']);
            }
        }
        $stmt->close();
    }
}

if (!$detailTrx) {
    echo "<script>alert('Data pencairan tabungan tidak ditemukan'); window.location.href='./';</script>";
    exit();
}

$status = strtolower($detailTrx['status'] ?? 'pending');
$nominal = floatval($detailTrx['jumlah'] ?? 0);
$namaAnggota = trim((string)($detailTrx['nama_lengkap'] ?? 'Anggota GAS'));
$initial = strtoupper(substr($namaAnggota, 0, 1));
if ($initial === '') $initial = 'A';

$rawPhone = trim((string)($detailTrx['no_hp'] ?? ''));
if (strncmp($rawPhone, '62', 2) === 0) $phoneClean = $rawPhone;
elseif (strncmp($rawPhone, '0', 1) === 0) $phoneClean = '62' . substr($rawPhone, 1);
else $phoneClean = $rawPhone;

$phoneDisplay = !empty($rawPhone) ? $rawPhone : 'Tidak ada no. HP';

// Format Nomor Transaksi agar IDENTIK 100% dengan Mobile App (Format: WDR-YYYYMMDD-XXXXXX)
$noRef = null;
if (isset($con) && $con instanceof mysqli) {
    // Cek apakah ada record di tabel transaksi yang memiliki no_transaksi
    $tkId = intval($detailTrx['id']);
    $stmtTx = $con->prepare("SELECT no_transaksi FROM transaksi WHERE keterangan LIKE ? OR (id_pengguna = ? AND jenis_transaksi = 'penarikan' AND jumlah = ?) ORDER BY id_transaksi DESC LIMIT 1");
    if ($stmtTx) {
        $marker = '%[tabungan_keluar_id=' . $tkId . ']%';
        $uId = intval($detailTrx['id_pengguna'] ?? 0);
        $amt = floatval($detailTrx['jumlah'] ?? 0);
        $stmtTx->bind_param('sid', $marker, $uId, $amt);
        $stmtTx->execute();
        $resTx = $stmtTx->get_result();
        if ($resTx && $resTx->num_rows > 0) {
            $rowTx = $resTx->fetch_assoc();
            $candidateNo = trim((string)($rowTx['no_transaksi'] ?? ''));
            if (!empty($candidateNo)) {
                $noRef = $candidateNo;
            }
        }
        $stmtTx->close();
    }
}

// Fallback standar WDR identical to mobile: WDR-YYYYMMDD-XXXXXX (6 digit padded ID)
if (empty($noRef)) {
    $tsCreated = !empty($detailTrx['created_at']) ? strtotime($detailTrx['created_at']) : time();
    $datePart = date('Ymd', $tsCreated);
    $paddedId = str_pad($detailTrx['id'], 6, '0', STR_PAD_LEFT);
    $noRef = 'WDR-' . $datePart . '-' . $paddedId;
}

$isScheduleToday = (!empty($detailTrx['schedule_date']) && date('Y-m-d', strtotime($detailTrx['schedule_date'])) === date('Y-m-d'));

$keteranganBersih = str_replace('Tabungan Tabungan', 'Tabungan', $detailTrx['keterangan'] ?? '');
$adminNotesBersih = str_replace('Tabungan Tabungan', 'Tabungan', $detailTrx['admin_notes'] ?? '');
?>

<head>
  <!-- Google Fonts: Plus Jakarta Sans for Fintech & Modern Typography -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

  <link rel="stylesheet" href="../../../assets/css/action_buttons_modern.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <link href="../../../assets/plugins/notify/css/jquery.growl.css" rel="stylesheet" />

  <style>
    body {
      background-color: #F8FAFC !important;
      font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
    }
    /* Sidebar Navigation Guarantee 1-Line */
    .sidebar .nav-link {
      white-space: nowrap !important;
      font-size: 0.86rem !important;
      padding: 9px 12px !important;
      margin: 4px 8px !important;
      border-radius: 8px !important;
    }
    /* ==========================================================================
       Fintech Hero Amount Card & Modern Typography (Balanced & Professional Proportions)
       ========================================================================== */
    .hero-amount-card {
      background: #FFFFFF;
      border: 1px solid #EAECF0;
      border-top: 3px solid #FF5F0A;
      border-radius: 14px;
      padding: 18px 22px;
      box-shadow: 0 2px 8px -2px rgba(16, 24, 40, 0.05), 0 1px 3px rgba(16, 24, 40, 0.03);
      margin-bottom: 20px;
      position: relative;
    }
    .hero-card-top {
      display: flex;
      align-items: center;
      justify-content: space-between;
      flex-wrap: wrap;
      gap: 10px;
      margin-bottom: 8px;
    }
    .hero-type-tag {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      flex-wrap: wrap;
    }
    .hero-icon-pill {
      width: 26px;
      height: 26px;
      border-radius: 7px;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      font-size: 11.5px;
    }
    .hero-icon-pill.inbound {
      background: #ECFDF3;
      color: #12B76A;
      border: 1px solid #A6F4C5;
    }
    .hero-icon-pill.outbound {
      background: #FFF4ED;
      color: #FF5F0A;
      border: 1px solid #FFE4D6;
    }
    .hero-type-label {
      font-size: 11.5px;
      font-weight: 700;
      color: #475467;
      letter-spacing: 0.02em;
      text-transform: uppercase;
    }
    .hero-product-pill {
      font-size: 11px;
      font-weight: 600;
      background: #F8FAFC;
      color: #475467;
      border: 1px solid #EAECF0;
      padding: 2px 8px;
      border-radius: 5px;
    }
    .hero-amount-body {
      margin: 4px 0 14px 0;
    }
    .fintech-hero-amount {
      display: flex;
      align-items: baseline;
      gap: 6px;
      font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
    }
    .fintech-hero-amount .fintech-curr {
      font-size: 1.05rem;
      font-weight: 600;
      color: #667085;
      letter-spacing: -0.01em;
      user-select: none;
      transform: translateY(-0.04em);
    }
    .fintech-hero-amount .fintech-val {
      font-size: 1.85rem;
      font-weight: 700;
      color: #101828;
      letter-spacing: -0.03em;
      line-height: 1.1;
      font-variant-numeric: tabular-nums;
      font-feature-settings: "tnum" on, "cv05" on;
    }
    .hero-card-footer {
      display: flex;
      align-items: center;
      flex-wrap: wrap;
      gap: 18px;
      padding-top: 14px;
      border-top: 1px solid #F2F4F7;
    }
    .hero-meta-item {
      display: flex;
      flex-direction: column;
      gap: 2px;
    }
    .hero-meta-label {
      font-size: 10.5px;
      font-weight: 600;
      color: #98A2B3;
      text-transform: uppercase;
      letter-spacing: 0.04em;
    }
    .hero-meta-val {
      font-size: 12.5px;
      font-weight: 600;
      color: #1D2939;
    }
    .hero-meta-divider {
      width: 1px;
      height: 22px;
      background: #EAECF0;
    }
    /* Modern Status Badges */
    .status-badge-modern {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      padding: 4px 11px;
      border-radius: 16px;
      font-size: 11.5px;
      font-weight: 600;
      letter-spacing: -0.01em;
    }
    .status-badge-modern .status-dot-pulse {
      width: 7px;
      height: 7px;
      border-radius: 50%;
      display: inline-block;
    }
    .status-badge-modern.status-success {
      background: #ECFDF3;
      color: #027A48;
      border: 1px solid #A6F4C5;
    }
    .status-badge-modern.status-success .status-dot-pulse {
      background: #12B76A;
      box-shadow: 0 0 0 2px rgba(18, 183, 106, 0.2);
    }
    .status-badge-modern.status-approved {
      background: #EFF8FF;
      color: #175CD3;
      border: 1px solid #B2DDFF;
    }
    .status-badge-modern.status-approved .status-dot-pulse {
      background: #2E90FA;
      box-shadow: 0 0 0 2px rgba(46, 144, 250, 0.2);
    }
    .status-badge-modern.status-pending {
      background: #FFFAEB;
      color: #B54708;
      border: 1px solid #FEDF89;
    }
    .status-badge-modern.status-pending .status-dot-pulse {
      background: #F79009;
      box-shadow: 0 0 0 2px rgba(247, 144, 9, 0.2);
    }
    .status-badge-modern.status-rejected {
      background: #FEF3F2;
      color: #B42318;
      border: 1px solid #FECDCA;
    }
    .status-badge-modern.status-rejected .status-dot-pulse {
      background: #F04438;
      box-shadow: 0 0 0 2px rgba(240, 68, 56, 0.2);
    }
    @media (max-width: 576px) {
      .hero-amount-card {
        padding: 18px 20px;
      }
      .fintech-hero-amount .fintech-val {
        font-size: 2.2rem;
      }
      .hero-meta-divider {
        display: none;
      }
      .hero-card-footer {
        gap: 12px;
      }
      .hero-meta-item {
        width: 100%;
      }
    }
    .detail-card {
      background: #FFFFFF;
      border: 1px solid #EAECF0;
      border-radius: 14px;
      box-shadow: 0 1px 3px rgba(16, 24, 40, 0.04);
      margin-bottom: 20px;
      overflow: hidden;
    }
    .detail-card-header {
      padding: 16px 20px;
      border-bottom: 1px solid #EAECF0;
      background: #FFFFFF;
      display: flex;
      align-items: center;
      justify-content: space-between;
    }
    .detail-card-title {
      font-size: 14px;
      font-weight: 700;
      color: #101828;
      margin: 0;
      display: flex;
      align-items: center;
      gap: 8px;
    }
    .detail-card-body {
      padding: 20px;
    }
    .info-grid-row {
      display: flex;
      justify-content: space-between;
      align-items: flex-start;
      padding: 11px 0;
      border-bottom: 1px solid #F2F4F7;
      font-size: 13px;
    }
    .info-grid-row:last-child {
      border-bottom: none;
      padding-bottom: 0;
    }
    .info-label {
      color: #667085;
      font-weight: 500;
      width: 40%;
    }
    .info-value {
      color: #101828;
      font-weight: 600;
      width: 60%;
      text-align: right;
    }
    /* Timeline styles */
    .timeline-container {
      position: relative;
      padding-left: 28px;
    }
    .timeline-container::before {
      content: '';
      position: absolute;
      left: 11px;
      top: 8px;
      bottom: 8px;
      width: 2px;
      background: #EAECF0;
    }
    .timeline-item {
      position: relative;
      margin-bottom: 22px;
    }
    .timeline-item:last-child {
      margin-bottom: 0;
    }
    .timeline-dot {
      position: absolute;
      left: -28px;
      top: 2px;
      width: 24px;
      height: 24px;
      border-radius: 50%;
      background: #FFFFFF;
      border: 2px solid #D0D5DD;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 11px;
      color: #667085;
      z-index: 2;
    }
    .timeline-dot.active {
      border-color: #FF5F0A;
      background: #FF5F0A;
      color: #FFFFFF;
    }
    .timeline-dot.success {
      border-color: #12B76A;
      background: #12B76A;
      color: #FFFFFF;
    }
    .timeline-dot.danger {
      border-color: #F04438;
      background: #F04438;
      color: #FFFFFF;
    }
    .timeline-title {
      font-size: 13px;
      font-weight: 600;
      color: #101828;
      margin-bottom: 2px;
    }
    .timeline-time {
      font-size: 11.5px;
      color: #667085;
    }
  </style>
</head>

<body>

  <?php include "../dashboard/icon.php"; ?>
  <?php include "../dashboard/header.php"; ?>

  <div class="container-fluid">
    <div class="row">

      <?php include "../dashboard/menu.php"; ?>

      <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 pt-3 pb-5">

        <!-- BREADCRUMBS & TOP NAVIGATION BAR -->
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 pb-3 mb-4 border-bottom" style="border-color:#EAECF0 !important;">
          <div class="d-flex align-items-center gap-2">
            <a href="./" class="btn btn-sm shadow-none d-inline-flex align-items-center" 
               style="gap:6px; background:#FFFFFF; border:1px solid #D0D5DD; color:#344054; border-radius:8px; font-weight:600; font-size:12.5px; padding:7px 14px; text-decoration:none;">
              <i class="fe fe-arrow-left"></i>
              <span>Kembali</span>
            </a>
            <div class="vr" style="height:20px; opacity:0.2;"></div>
            <div>
              <div class="d-flex align-items-center gap-2">
                <span style="font-size:12.5px; color:#667085;">Pencairan Tabungan</span>
                <span style="color:#D0D5DD;">/</span>
                <span style="font-size:12.5px; font-weight:600; color:#101828;">Detail Transaksi</span>
              </div>
              <h4 class="mb-0 mt-0.5" style="font-weight:700; color:#101828; font-size:19px; letter-spacing:-0.3px;">
                Permohonan #<?= htmlspecialchars($noRef) ?>
              </h4>
            </div>
          </div>

          <div class="d-flex align-items-center gap-2">
            <?php if (!empty($phoneClean)): ?>
            <a href="https://wa.me/<?= $phoneClean ?>?text=<?= urlencode('Halo ' . $namaAnggota . ', kami dari Koperasi GAS menginfokan terkait pengajuan pencairan tabungan Anda (' . $noRef . ' - Rp ' . number_format($nominal, 0, ',', '.') . ').') ?>" 
               target="_blank" rel="noopener noreferrer" 
               class="btn btn-sm shadow-none d-inline-flex align-items-center" 
               style="gap:6px; background:#25D366; border:1px solid #25D366; color:#FFFFFF; border-radius:8px; font-weight:600; font-size:12.5px; padding:7px 14px; text-decoration:none;">
              <i class="fa-brands fa-whatsapp" style="font-size:14px;"></i>
              <span>Chat WhatsApp</span>
            </a>
            <?php endif; ?>
          </div>
        </div>

        <!-- 2-COLUMN MAIN LAYOUT -->
        <div class="row g-4">
          
          <!-- LEFT COLUMN: DETAIL & TIMELINE (8 COLS) -->
          <div class="col-12 col-lg-8">
            
            <!-- 1. Highlight Amount & Status Hero Card -->
            <div class="hero-amount-card">
              <!-- Top Row: Type & Status Badge -->
              <div class="hero-card-top">
                <div class="hero-type-tag">
                  <span class="hero-icon-pill outbound">
                    <i class="fe fe-arrow-up-right"></i>
                  </span>
                  <span class="hero-type-label">Jumlah Pencairan (Tunai Kantor)</span>
                  <span class="hero-product-pill"><?= htmlspecialchars($detailTrx['nama_jenis'] ?? 'Tabungan Sukarela') ?></span>
                </div>
                <div>
                  <?php if ($status === 'completed' || $status === 'selesai'): ?>
                    <span class="status-badge-modern status-success">
                      <span class="status-dot-pulse"></span>
                      Selesai Diserahkan
                    </span>
                  <?php elseif ($status === 'approved' || $status === 'disetujui'): ?>
                    <span class="status-badge-modern status-approved">
                      <span class="status-dot-pulse"></span>
                      Disetujui (Menunggu Pengambilan)
                    </span>
                  <?php elseif ($status === 'pending' || $status === 'menunggu'): ?>
                    <span class="status-badge-modern status-pending">
                      <span class="status-dot-pulse"></span>
                      Menunggu Verifikasi Admin
                    </span>
                  <?php elseif ($status === 'rejected' || $status === 'ditolak'): ?>
                    <span class="status-badge-modern status-rejected">
                      <span class="status-dot-pulse"></span>
                      Ditolak
                    </span>
                  <?php endif; ?>
                </div>
              </div>

              <!-- Main Amount Value -->
              <div class="hero-amount-body">
                <div class="fintech-hero-amount">
                  <span class="fintech-curr">Rp</span>
                  <span class="fintech-val"><?= number_format($nominal, 0, ',', '.') ?></span>
                </div>
              </div>

              <!-- Bottom Quick Metadata Strip -->
              <div class="hero-card-footer">
                <div class="hero-meta-item">
                  <span class="hero-meta-label">No. Referensi / Transaksi</span>
                  <span class="hero-meta-val" style="font-family:monospace;"><?= htmlspecialchars($noRef) ?></span>
                </div>
                <div class="hero-meta-divider"></div>
                <div class="hero-meta-item">
                  <span class="hero-meta-label">Metode Pencairan</span>
                  <span class="hero-meta-val">Tunai di Kantor Koperasi</span>
                </div>
                <div class="hero-meta-divider"></div>
                <div class="hero-meta-item">
                  <span class="hero-meta-label">Jadwal Pengambilan Kas</span>
                  <span class="hero-meta-val">
                    <?= formatFullIndoDateSafe($detailTrx['schedule_date'] ?? null, false) ?>
                    <?php if ($isScheduleToday): ?>
                      <span class="badge" style="background:#FFF4ED; color:#FF5F0A; border:1px solid #FFE4D6; font-size:10.5px; font-weight:700; padding:2px 6px; border-radius:4px; margin-left:4px;">Hari Ini</span>
                    <?php endif; ?>
                  </span>
                </div>
              </div>
            </div>

            <!-- 2. Rincian Informasi Penarikan -->
            <div class="detail-card">
              <div class="detail-card-header">
                <h5 class="detail-card-title">
                  <i class="fe fe-file-text" style="color:#FF5F0A;"></i> Rincian Informasi Permohonan
                </h5>
              </div>
              <div class="detail-card-body">
                <div class="info-grid-row">
                  <span class="info-label">No. Referensi / Transaksi</span>
                  <span class="info-value" style="font-family:monospace;"><?= htmlspecialchars($noRef) ?></span>
                </div>
                <div class="info-grid-row">
                  <span class="info-label">Produk Tabungan</span>
                  <span class="info-value">
                    <span class="badge" style="background:#FFF4ED; color:#FF5F0A; border:1px solid #FFE4D6; font-size:12px; font-weight:600; padding:4px 9px; border-radius:6px;">
                      <?= htmlspecialchars($detailTrx['nama_jenis'] ?? 'Tabungan Sukarela') ?>
                    </span>
                  </span>
                </div>
                <div class="info-grid-row">
                  <span class="info-label">Metode Pencairan</span>
                  <span class="info-value">
                    <span class="badge" style="background:#F2F4F7; color:#344054; font-size:12px; font-weight:500; padding:4px 9px; border-radius:6px;">
                      Tunai di Kantor Koperasi
                    </span>
                  </span>
                </div>
                <div class="info-grid-row">
                  <span class="info-label">Jadwal Pengambilan Kas</span>
                  <span class="info-value">
                    <?= formatFullIndoDateSafe($detailTrx['schedule_date'] ?? null, false) ?>
                    <?php if ($isScheduleToday): ?>
                      <span class="badge" style="background:#FFF4ED; color:#FF5F0A; border:1px solid #FFE4D6; font-size:11px; font-weight:700; padding:3px 7px; border-radius:4px; margin-left:6px;">Hari Ini</span>
                    <?php endif; ?>
                  </span>
                </div>
                <?php if (!empty($keteranganBersih)): ?>
                <div class="info-grid-row">
                  <span class="info-label">Keterangan Anggota</span>
                  <span class="info-value" style="font-weight:400;"><?= htmlspecialchars($keteranganBersih) ?></span>
                </div>
                <?php endif; ?>
                <?php if (!empty($adminNotesBersih)): ?>
                <div class="info-grid-row">
                  <span class="info-label">Catatan Admin</span>
                  <span class="info-value" style="font-weight:400;"><?= htmlspecialchars($adminNotesBersih) ?></span>
                </div>
                <?php endif; ?>
              </div>
            </div>

            <!-- 3. Alasan Penolakan (Jika status Ditolak) -->
            <?php if ($status === 'rejected' && !empty($detailTrx['rejected_reason'])): ?>
            <div class="detail-card p-3.5" style="background:#FEF3F2; border:1px solid #FECDCA; border-radius:12px;">
              <div class="d-flex align-items-start gap-2.5">
                <i class="fe fe-alert-octagon" style="color:#D92D20; font-size:18px; margin-top:2px;"></i>
                <div>
                  <h6 style="color:#B42318; font-weight:700; font-size:13.5px; margin:0 0 4px 0;">Alasan Penolakan Permohonan</h6>
                  <p style="color:#B42318; font-size:13px; margin:0; line-height:1.4;">
                    <?= htmlspecialchars($detailTrx['rejected_reason']) ?>
                  </p>
                </div>
              </div>
            </div>
            <?php endif; ?>

            <!-- 4. Timeline Jejak Audit & Riwayat Status -->
            <div class="detail-card">
              <div class="detail-card-header">
                <h5 class="detail-card-title">
                  <i class="fe fe-activity" style="color:#FF5F0A;"></i> Riwayat &amp; Jejak Verifikasi
                </h5>
              </div>
              <div class="detail-card-body">
                <div class="timeline-container">
                  
                  <!-- Step 1: Diajukan -->
                  <div class="timeline-item">
                    <div class="timeline-dot <?= ($status !== 'rejected') ? 'success' : 'active' ?>">
                      <i class="fe fe-check"></i>
                    </div>
                    <div class="timeline-title">Permohonan Pencairan Diajukan</div>
                    <div class="timeline-time"><?= formatFullIndoDateSafe($detailTrx['created_at'] ?? null, true) ?></div>
                  </div>

                  <!-- Step 2: Disetujui / Ditolak -->
                  <?php if (!empty($detailTrx['approved_at']) || $status === 'approved' || $status === 'completed'): ?>
                  <div class="timeline-item">
                    <div class="timeline-dot success">
                      <i class="fe fe-check"></i>
                    </div>
                    <div class="timeline-title">Disetujui oleh Petugas/Admin</div>
                    <div class="timeline-time"><?= formatFullIndoDateSafe($detailTrx['approved_at'] ?? null, true) ?></div>
                  </div>
                  <?php elseif ($status === 'rejected'): ?>
                  <div class="timeline-item">
                    <div class="timeline-dot danger">
                      <i class="fe fe-x"></i>
                    </div>
                    <div class="timeline-title">Permohonan Ditolak</div>
                    <div class="timeline-time"><?= formatFullIndoDateSafe($detailTrx['updated_at'] ?? null, true) ?></div>
                  </div>
                  <?php else: ?>
                  <div class="timeline-item">
                    <div class="timeline-dot">
                      <i class="fe fe-clock"></i>
                    </div>
                    <div class="timeline-title" style="color:#667085;">Menunggu Persetujuan Admin</div>
                    <div class="timeline-time">Belum diproses</div>
                  </div>
                  <?php endif; ?>

                  <!-- Step 3: Pengambilan Tunai di Kantor -->
                  <?php if ($status === 'completed'): ?>
                  <div class="timeline-item">
                    <div class="timeline-dot success">
                      <i class="fe fe-check"></i>
                    </div>
                    <div class="timeline-title">Kas Tunai Diserahkan &amp; Transaksi Selesai</div>
                    <div class="timeline-time"><?= formatFullIndoDateSafe($detailTrx['completed_at'] ?? null, true) ?></div>
                  </div>
                  <?php elseif ($status === 'approved'): ?>
                  <div class="timeline-item">
                    <div class="timeline-dot active">
                      <i class="fe fe-clock"></i>
                    </div>
                    <div class="timeline-title">Menunggu Anggota Mengambil Kas Tunai</div>
                    <div class="timeline-time">Jadwal: <?= formatFullIndoDateSafe($detailTrx['schedule_date'] ?? null, false) ?></div>
                  </div>
                  <?php endif; ?>

                </div>
              </div>
            </div>

          </div>

          <!-- RIGHT COLUMN: MEMBER CARD & ACTION BOX (4 COLS) -->
          <div class="col-12 col-lg-4">
            
            <!-- 1. Member Profile Card -->
            <div class="detail-card">
              <div class="detail-card-header">
                <h5 class="detail-card-title">
                  <i class="fe fe-user" style="color:#FF5F0A;"></i> Profil Anggota
                </h5>
              </div>
              <div class="detail-card-body text-center">
                <div class="d-flex justify-content-center mb-3">
                  <?php if (!empty($fotoUrl)): ?>
                    <img src="<?= htmlspecialchars($fotoUrl) ?>" alt="<?= htmlspecialchars($namaAnggota) ?>" 
                         style="width:72px; height:72px; border-radius:50%; object-fit:cover; border:2.5px solid #EAECF0; display:block;" 
                         onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                    <div style="display:none; width:72px; height:72px; border-radius:50%; background:#FFF0E6; color:#FF5F0A; font-weight:700; font-size:24px; align-items:center; justify-content:center; border:2.5px solid #FFD6AE;">
                      <?= htmlspecialchars($initial) ?>
                    </div>
                  <?php else: ?>
                    <div style="width:72px; height:72px; border-radius:50%; background:#FFF0E6; color:#FF5F0A; font-weight:700; font-size:24px; display:flex; align-items:center; justify-content:center; border:2.5px solid #FFD6AE;">
                      <?= htmlspecialchars($initial) ?>
                    </div>
                  <?php endif; ?>
                </div>

                <h5 style="font-weight:700; color:#101828; font-size:16px; margin:0 0 2px 0;">
                  <?= htmlspecialchars($namaAnggota) ?>
                </h5>
                <p style="font-size:13px; color:#667085; margin:0 0 16px 0;">
                  <i class="fe fe-phone" style="font-size:12px;"></i> <?= htmlspecialchars($phoneDisplay) ?>
                </p>

                <?php if (!empty($phoneClean)): ?>
                <a href="https://wa.me/<?= $phoneClean ?>?text=<?= urlencode('Halo ' . $namaAnggota . ', kami dari Koperasi GAS menginfokan terkait pengajuan pencairan tabungan Anda (' . $noRef . ' - Rp ' . number_format($nominal, 0, ',', '.') . ').') ?>" 
                   target="_blank" rel="noopener noreferrer" 
                   class="btn w-100 shadow-none d-inline-flex align-items-center justify-content-center" 
                   style="gap:6px; background:#25D366; border:1px solid #25D366; color:#FFFFFF; border-radius:8px; font-weight:600; font-size:13px; padding:9px 16px; text-decoration:none;">
                  <i class="fa-brands fa-whatsapp" style="font-size:16px;"></i>
                  <span>Hubungi via WhatsApp</span>
                </a>
                <?php endif; ?>
              </div>
            </div>

            <!-- 2. Action Card -->
            <div class="detail-card">
              <div class="detail-card-header">
                <h5 class="detail-card-title">
                  <i class="fe fe-sliders" style="color:#FF5F0A;"></i> Tindakan Petugas
                </h5>
              </div>
              <div class="detail-card-body">
                <?php if ($status === 'pending' || $status === 'menunggu'): ?>
                  <p style="font-size:12.5px; color:#475467; margin-bottom:14px;">
                    Verifikasi saldo tabungan anggota dan setujui jadwal pengambilan tunai kantor.
                  </p>
                  <button type="button" class="btn w-100 shadow-none d-flex align-items-center justify-content-center mb-2" id="btnApprovePage"
                          style="gap:6px; background:#12B76A; border:1px solid #12B76A; color:#FFFFFF; border-radius:8px; font-weight:600; font-size:13px; padding:10px 16px;">
                    <i class="fe fe-check-circle"></i> Setujui Pencairan
                  </button>
                  <button type="button" class="btn w-100 shadow-none d-flex align-items-center justify-content-center" id="btnRejectPage"
                          style="gap:6px; background:#FFFFFF; border:1px solid #FDA29B; color:#D92D20; border-radius:8px; font-weight:600; font-size:13px; padding:10px 16px;">
                    <i class="fe fe-x-circle"></i> Tolak Permohonan
                  </button>
                <?php elseif ($status === 'approved' || $status === 'disetujui'): ?>
                  <div class="p-2.5 mb-3" style="background:#FFF9F5; border:1px solid #FFD6BA; border-radius:8px;">
                    <span style="font-size:12px; color:#EA580C; font-weight:500;">
                      Pastikan uang fisik telah diserahkan di loket kasir sebelum menekan tombol di bawah.
                    </span>
                  </div>
                  <button type="button" class="btn w-100 shadow-none d-flex align-items-center justify-content-center mb-2" id="btnCompletePage"
                          style="gap:6px; background:#FF5F0A; border:1px solid #FF5F0A; color:#FFFFFF; border-radius:8px; font-weight:600; font-size:13px; padding:10px 16px;">
                    <i class="fe fe-check-circle"></i> Serahkan Kas Tunai
                  </button>
                <?php elseif ($status === 'completed' || $status === 'selesai'): ?>
                  <div class="p-3 text-center" style="background:#ECFDF3; border:1px solid #A6F4C5; border-radius:8px;">
                    <i class="fe fe-check-circle" style="color:#12B76A; font-size:24px;"></i>
                    <h6 style="color:#027A48; font-weight:700; font-size:13.5px; margin:6px 0 2px 0;">Transaksi Selesai</h6>
                    <span style="font-size:12px; color:#027A48;">Uang tunai telah diserahkan dan saldo telah dipotong.</span>
                  </div>
                <?php elseif ($status === 'rejected' || $status === 'ditolak'): ?>
                  <div class="p-3 text-center" style="background:#FEF3F2; border:1px solid #FECDCA; border-radius:8px;">
                    <i class="fe fe-x-circle" style="color:#D92D20; font-size:24px;"></i>
                    <h6 style="color:#B42318; font-weight:700; font-size:13.5px; margin:6px 0 2px 0;">Permohonan Ditolak</h6>
                    <span style="font-size:12px; color:#B42318;">Tidak ada tindakan lanjutan yang diperlukan.</span>
                  </div>
                <?php endif; ?>
              </div>
            </div>

          </div>

        </div>

      </main>

    </div>
  </div>

  <!-- MODAL APPROVE -->
  <div class="modal fade" id="modalApprovePage" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" style="max-width:440px;">
      <div class="modal-content" style="border-radius:14px; border:1px solid #EAECF0;">
        <div class="modal-header" style="border-bottom:1px solid #EAECF0;">
          <h5 class="modal-title" style="font-size:15px; font-weight:700; color:#101828;">Setujui Pencairan</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <p style="font-size:13px; color:#475467;">
            Konfirmasi persetujuan pencairan sebesar <strong>Rp <?= number_format($nominal, 0, ',', '.') ?></strong> untuk anggota <strong><?= htmlspecialchars($namaAnggota) ?></strong>?
          </p>
        </div>
        <div class="modal-footer" style="border-top:1px solid #EAECF0;">
          <button type="button" class="btn btn-sm btn-light" data-bs-dismiss="modal">Batal</button>
          <button type="button" class="btn btn-sm shadow-none" id="btnConfirmApprovePage" style="background:#12B76A; color:#FFFFFF; font-weight:600;">Ya, Setujui</button>
        </div>
      </div>
    </div>
  </div>

  <!-- MODAL REJECT -->
  <div class="modal fade" id="modalRejectPage" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" style="max-width:440px;">
      <div class="modal-content" style="border-radius:14px; border:1px solid #EAECF0;">
        <div class="modal-header" style="border-bottom:1px solid #EAECF0;">
          <h5 class="modal-title" style="font-size:15px; font-weight:700; color:#101828;">Tolak Pencairan</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <div class="mb-2">
            <label class="form-label" style="font-size:12.5px; font-weight:600;">Alasan Penolakan <span class="text-danger">*</span></label>
            <textarea id="page_reject_reason" class="form-control" rows="3" placeholder="Masukkan alasan penolakan..."></textarea>
            <div id="page_reject_error" class="text-danger mt-1" style="font-size:11.5px; display:none;">Alasan wajib diisi</div>
          </div>
        </div>
        <div class="modal-footer" style="border-top:1px solid #EAECF0;">
          <button type="button" class="btn btn-sm btn-light" data-bs-dismiss="modal">Batal</button>
          <button type="button" class="btn btn-sm btn-danger shadow-none" id="btnConfirmRejectPage" style="font-weight:600;">Tolak Pencairan</button>
        </div>
      </div>
    </div>
  </div>

  <!-- MODAL COMPLETE -->
  <div class="modal fade" id="modalCompletePage" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" style="max-width:440px;">
      <div class="modal-content" style="border-radius:14px; border:1px solid #EAECF0;">
        <div class="modal-header" style="border-bottom:1px solid #EAECF0;">
          <h5 class="modal-title" style="font-size:15px; font-weight:700; color:#101828;">Konfirmasi Penyerahan Kas</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <p style="font-size:13px; color:#475467;">
            Konfirmasi bahwa uang tunai fisik sebesar <strong>Rp <?= number_format($nominal, 0, ',', '.') ?></strong> telah diserahkan langsung kepada <strong><?= htmlspecialchars($namaAnggota) ?></strong> di kantor?
          </p>
        </div>
        <div class="modal-footer" style="border-top:1px solid #EAECF0;">
          <button type="button" class="btn btn-sm btn-light" data-bs-dismiss="modal">Batal</button>
          <button type="button" class="btn btn-sm shadow-none" id="btnConfirmCompletePage" style="background:#FF5F0A; color:#FFFFFF; font-weight:600;">Konfirmasi Selesai</button>
        </div>
      </div>
    </div>
  </div>

  <?php include "../dashboard/js.php"; ?>
  <script src="../../../assets/plugins/notify/js/jquery.growl.js"></script>

  <script>
    var NO_KELUAR = '<?= $noRef ?>';

    $('#btnApprovePage').on('click', function() {
      new bootstrap.Modal(document.getElementById('modalApprovePage')).show();
    });

    $('#btnConfirmApprovePage').on('click', function() {
      var $btn = $(this);
      bootstrap.Modal.getInstance(document.getElementById('modalApprovePage')).hide();
      doPageAction('approve', '', $btn);
    });

    $('#btnRejectPage').on('click', function() {
      $('#page_reject_reason').val('');
      $('#page_reject_error').hide();
      new bootstrap.Modal(document.getElementById('modalRejectPage')).show();
    });

    $('#btnConfirmRejectPage').on('click', function() {
      var reason = $('#page_reject_reason').val().trim();
      if (!reason) {
        $('#page_reject_error').show();
        return;
      }
      var $btn = $(this);
      bootstrap.Modal.getInstance(document.getElementById('modalRejectPage')).hide();
      doPageAction('reject', reason, $btn);
    });

    $('#btnCompletePage').on('click', function() {
      new bootstrap.Modal(document.getElementById('modalCompletePage')).show();
    });

    $('#btnConfirmCompletePage').on('click', function() {
      var $btn = $(this);
      bootstrap.Modal.getInstance(document.getElementById('modalCompletePage')).hide();
      doPageAction('mark_completed', '', $btn);
    });

    function doPageAction(action, catatan, btn) {
      if (btn) btn.prop('disabled', true);
      $.ajax({
        url: '../../../flutter_api/approve_penarikan.php',
        type: 'POST',
        data: { no_keluar: NO_KELUAR, action: action, catatan: catatan },
        dataType: 'json',
        success: function(res) {
          if (res && res.success) {
            alert(res.message || 'Berhasil diproses');
            window.location.reload();
          } else {
            alert((res && res.message) || 'Gagal memproses aksi');
          }
        },
        error: function(xhr) {
          alert('Error server: ' + xhr.status);
        },
        complete: function() {
          if (btn) btn.prop('disabled', false);
        }
      });
    }
  </script>

</body>
</html>
