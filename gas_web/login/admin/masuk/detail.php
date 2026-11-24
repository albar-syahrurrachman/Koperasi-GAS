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
        SELECT m.*, 
               p.id AS user_id, p.foto_profil, p.no_hp AS member_hp, p.nama_lengkap AS member_nama
        FROM mulai_nabung m
        LEFT JOIN pengguna p ON (
            (m.nomor_hp IS NOT NULL AND m.nomor_hp != '' AND (p.no_hp = m.nomor_hp OR p.no_hp = CONCAT('0', SUBSTRING(m.nomor_hp, 3)) OR m.nomor_hp = CONCAT('0', SUBSTRING(p.no_hp, 3))))
            OR (m.nama_pengguna IS NOT NULL AND m.nama_pengguna != '' AND LOWER(p.nama_lengkap) = LOWER(m.nama_pengguna))
        )
        WHERE m.id_mulai_nabung = ? LIMIT 1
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
    echo "<script>alert('Data setoran tabungan tidak ditemukan'); window.location.href='./';</script>";
    exit();
}

$rawStatus = strtolower(trim((string)($detailTrx['status'] ?? '')));
$sumber    = strtolower(trim((string)($detailTrx['sumber']  ?? '')));
$nominal   = floatval($detailTrx['jumlah'] ?? 0);
$namaAnggota = trim((string)($detailTrx['nama_pengguna'] ?? ($detailTrx['member_nama'] ?? 'Anggota GAS')));
$initial   = strtoupper(substr($namaAnggota, 0, 1));
if ($initial === '') $initial = 'A';

$rawPhone = trim((string)($detailTrx['nomor_hp'] ?? ($detailTrx['member_hp'] ?? '')));
if (strncmp($rawPhone, '62', 2) === 0) $phoneClean = $rawPhone;
elseif (strncmp($rawPhone, '0', 1) === 0) $phoneClean = '62' . substr($rawPhone, 1);
else $phoneClean = $rawPhone;

$phoneDisplay = !empty($rawPhone) ? $rawPhone : 'Tidak ada no. HP';

// ── FORMAT NOMOR TRANSAKSI SINKRON 100% DENGAN MOBILE APP (Format: SAV-YYYYMMDD-XXXXXX) ──
$noTransaksi = null;
if (isset($con) && $con instanceof mysqli) {
    // 1. Cek dari tabel transaksi yang memiliki keterkaitan dengan mulai_nabung ini
    $markerLike = '%mulai_nabung ' . intval($id_transaksi) . '%';
    $uId = intval($detailTrx['user_id'] ?? 0);
    $amt = floatval($detailTrx['jumlah'] ?? 0);

    $txQuery = $con->prepare("
        SELECT no_transaksi, id_transaksi 
        FROM transaksi 
        WHERE (keterangan LIKE ?) 
           OR (id_pengguna = ? AND jenis_transaksi = 'setoran' AND jumlah = ?) 
        ORDER BY id_transaksi DESC LIMIT 1
    ");
    if ($txQuery) {
        $txQuery->bind_param('sid', $markerLike, $uId, $amt);
        $txQuery->execute();
        $txRes = $txQuery->get_result();
        if ($txRes && $txRes->num_rows > 0) {
            $txRow = $txRes->fetch_assoc();
            $candidate = trim((string)($txRow['no_transaksi'] ?? ''));
            if (!empty($candidate)) {
                $noTransaksi = $candidate;
            }
        }
        $txQuery->close();
    }
}

// 2. Fallback format standar SAV jika belum terbit di transaksi: SAV-YYYYMMDD-XXXXXX (6 digit padded ID)
if (empty($noTransaksi)) {
    $rawDate = (!empty($detailTrx['created_at']) && $detailTrx['created_at'] !== '0000-00-00 00:00:00') ? $detailTrx['created_at'] : $detailTrx['tanggal'];
    $tsDate = !empty($rawDate) ? strtotime($rawDate) : time();
    $datePart = date('Ymd', $tsDate);
    $paddedId = str_pad($detailTrx['id_mulai_nabung'], 6, '0', STR_PAD_LEFT);
    $noTransaksi = 'SAV-' . $datePart . '-' . $paddedId;
}

$rawCreatedAt = (!empty($detailTrx['created_at']) && $detailTrx['created_at'] !== '0000-00-00 00:00:00') ? $detailTrx['created_at'] : $detailTrx['tanggal'];
$approvedAt   = $detailTrx['updated_at'] ?? ($detailTrx['created_at'] ?? null);

$keteranganBersih = str_replace('Tabungan Tabungan', 'Tabungan', $detailTrx['keterangan'] ?? '');

$pendingStatuses = ['menunggu_admin','menunggu_penyerahan','menunggu','pending'];
$isPending  = in_array($rawStatus, $pendingStatuses, true);
$isApproved = in_array($rawStatus, ['berhasil', 'diterima', 'sukses', 'success', 'disetujui', 'diterima_admin'], true);
$isRejected = in_array($rawStatus, ['ditolak', 'gagal', 'failed', 'ditolak_admin'], true);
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
    /* Timeline styles identik dengan Pencairan Tabungan */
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
                <span style="font-size:12.5px; color:#667085;">Setoran Tabungan</span>
                <span style="color:#D0D5DD;">/</span>
                <span style="font-size:12.5px; font-weight:600; color:#101828;">Detail Transaksi</span>
              </div>
              <h4 class="mb-0 mt-0.5" style="font-weight:700; color:#101828; font-size:19px; letter-spacing:-0.3px;">
                Setoran #<?= htmlspecialchars($noTransaksi) ?>
              </h4>
            </div>
          </div>

          <div class="d-flex align-items-center gap-2">
            <?php if (!empty($phoneClean)): ?>
            <a href="https://wa.me/<?= $phoneClean ?>?text=<?= urlencode('Halo ' . $namaAnggota . ', kami dari Koperasi GAS menginfokan terkait setoran tabungan Anda (' . $noTransaksi . ' - Rp ' . number_format($nominal, 0, ',', '.') . ').') ?>" 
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
                  <span class="hero-icon-pill inbound">
                    <i class="fe fe-arrow-down-left"></i>
                  </span>
                  <span class="hero-type-label">Jumlah Setoran Dana</span>
                  <span class="hero-product-pill"><?= htmlspecialchars($detailTrx['jenis_tabungan'] ?? 'Tabungan Sukarela') ?></span>
                </div>
                <div>
                  <?php if ($isApproved): ?>
                    <span class="status-badge-modern status-success">
                      <span class="status-dot-pulse"></span>
                      <?= in_array($sumber, ['admin','admin_manual'], true) ? 'Berhasil (Manual)' : 'Disetujui' ?>
                    </span>
                  <?php elseif ($isPending): ?>
                    <span class="status-badge-modern status-pending">
                      <span class="status-dot-pulse"></span>
                      Menunggu Verifikasi Admin
                    </span>
                  <?php elseif ($isRejected): ?>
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
                  <span class="hero-meta-label">ID / No. Transaksi</span>
                  <span class="hero-meta-val" style="font-family:monospace;"><?= htmlspecialchars($noTransaksi) ?></span>
                </div>
                <div class="hero-meta-divider"></div>
                <div class="hero-meta-item">
                  <span class="hero-meta-label">Metode Setoran</span>
                  <span class="hero-meta-val"><?= in_array($sumber, ['admin','admin_manual'], true) ? 'Setor Manual di Loket Kantor' : 'Setoran Anggota (Mobile App)' ?></span>
                </div>
                <div class="hero-meta-divider"></div>
                <div class="hero-meta-item">
                  <span class="hero-meta-label">Waktu Transaksi</span>
                  <span class="hero-meta-val"><?= formatFullIndoDateSafe($rawCreatedAt, true) ?></span>
                </div>
              </div>
            </div>

            <!-- 2. Rincian Informasi Setoran -->
            <div class="detail-card">
              <div class="detail-card-header">
                <h5 class="detail-card-title">
                  <i class="fe fe-file-text" style="color:#FF5F0A;"></i> Rincian Informasi Setoran
                </h5>
              </div>
              <div class="detail-card-body">
                <div class="info-grid-row">
                  <span class="info-label">No. Transaksi (Kode Mobile)</span>
                  <span class="info-value" style="font-family:monospace;"><?= htmlspecialchars($noTransaksi) ?></span>
                </div>
                <div class="info-grid-row">
                  <span class="info-label">Produk Tabungan</span>
                  <span class="info-value">
                    <span class="badge" style="background:#FFF4ED; color:#FF5F0A; border:1px solid #FFE4D6; font-size:12px; font-weight:600; padding:4px 9px; border-radius:6px;">
                      <?= htmlspecialchars($detailTrx['jenis_tabungan'] ?? 'Tabungan Sukarela') ?>
                    </span>
                  </span>
                </div>
                <div class="info-grid-row">
                  <span class="info-label">Metode / Sumber Dana</span>
                  <span class="info-value">
                    <span class="badge" style="background:#F2F4F7; color:#344054; font-size:12px; font-weight:500; padding:4px 9px; border-radius:6px;">
                      <?= in_array($sumber, ['admin','admin_manual'], true) ? 'Setor Manual di Loket Kantor' : 'Setoran Anggota (Mobile App)' ?>
                    </span>
                  </span>
                </div>
                <div class="info-grid-row">
                  <span class="info-label">Waktu Transaksi</span>
                  <span class="info-value">
                    <?= formatFullIndoDateSafe($rawCreatedAt, true) ?>
                  </span>
                </div>
                <?php if (!empty($keteranganBersih)): ?>
                <div class="info-grid-row">
                  <span class="info-label">Keterangan / Berita</span>
                  <span class="info-value" style="font-weight:400;"><?= htmlspecialchars($keteranganBersih) ?></span>
                </div>
                <?php endif; ?>
              </div>
            </div>

            <!-- 3. Timeline Jejak Audit & Riwayat Status -->
            <div class="detail-card">
              <div class="detail-card-header">
                <h5 class="detail-card-title">
                  <i class="fe fe-activity" style="color:#FF5F0A;"></i> Riwayat &amp; Jejak Verifikasi
                </h5>
              </div>
              <div class="detail-card-body">
                <div class="timeline-container">
                  
                  <!-- Step 1: Setoran Dicatat -->
                  <div class="timeline-item">
                    <div class="timeline-dot <?= (!$isRejected) ? 'success' : 'active' ?>">
                      <i class="fe fe-check"></i>
                    </div>
                    <div class="timeline-title">
                      <?= in_array($sumber, ['admin','admin_manual'], true) ? 'Setoran Dicatat Petugas Kasir' : 'Pengajuan Setoran Dikirim Anggota' ?>
                    </div>
                    <div class="timeline-time"><?= formatFullIndoDateSafe($rawCreatedAt, true) ?></div>
                  </div>

                  <!-- Step 2: Diverifikasi / Disetujui -->
                  <?php if ($isApproved): ?>
                  <div class="timeline-item">
                    <div class="timeline-dot success">
                      <i class="fe fe-check"></i>
                    </div>
                    <div class="timeline-title">Diverifikasi &amp; Disetujui Admin</div>
                    <div class="timeline-time"><?= formatFullIndoDateSafe($approvedAt, true) ?></div>
                  </div>
                  <div class="timeline-item">
                    <div class="timeline-dot success">
                      <i class="fe fe-check-circle"></i>
                    </div>
                    <div class="timeline-title">Saldo Tabungan Bertambah &amp; Transaksi Selesai</div>
                    <div class="timeline-time"><?= formatFullIndoDateSafe($approvedAt, true) ?></div>
                  </div>
                  <?php elseif ($isRejected): ?>
                  <div class="timeline-item">
                    <div class="timeline-dot danger">
                      <i class="fe fe-x"></i>
                    </div>
                    <div class="timeline-title">Setoran Ditolak oleh Petugas</div>
                    <div class="timeline-time"><?= formatFullIndoDateSafe($detailTrx['updated_at'] ?? null, true) ?></div>
                  </div>
                  <?php else: ?>
                  <div class="timeline-item">
                    <div class="timeline-dot active">
                      <i class="fe fe-clock"></i>
                    </div>
                    <div class="timeline-title" style="color:#B54708;">Menunggu Verifikasi &amp; Persetujuan Admin</div>
                    <div class="timeline-time">Perlu tindakan verifikasi bukti / dana setoran</div>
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
                <a href="https://wa.me/<?= $phoneClean ?>?text=<?= urlencode('Halo ' . $namaAnggota . ', kami dari Koperasi GAS menginfokan terkait setoran tabungan Anda (' . $noTransaksi . ' - Rp ' . number_format($nominal, 0, ',', '.') . ').') ?>" 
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
                <?php if ($isPending): ?>
                  <p style="font-size:12.5px; color:#475467; margin-bottom:14px;">
                    Periksa kebenaran bukti setoran sebelum menyetujui penambahan saldo anggota.
                  </p>
                  <a href="confirm_topup.php?id=<?= $id_transaksi ?>" 
                     class="btn w-100 shadow-none d-flex align-items-center justify-content-center mb-2" 
                     style="gap:6px; background:#12B76A; border:1px solid #12B76A; color:#FFFFFF; border-radius:8px; font-weight:600; font-size:13px; padding:10px 16px; text-decoration:none;">
                    <i class="fe fe-check-circle"></i> Setujui Setoran
                  </a>
                  <button type="button" class="btn w-100 shadow-none d-flex align-items-center justify-content-center" id="btnRejectSetoran"
                          style="gap:6px; background:#FFFFFF; border:1px solid #FDA29B; color:#D92D20; border-radius:8px; font-weight:600; font-size:13px; padding:10px 16px;">
                    <i class="fe fe-x-circle"></i> Tolak Setoran
                  </button>
                <?php elseif ($isApproved): ?>
                  <div class="p-3 text-center mb-3" style="background:#ECFDF3; border:1px solid #A6F4C5; border-radius:8px;">
                    <i class="fe fe-check-circle" style="color:#12B76A; font-size:24px;"></i>
                    <h6 style="color:#027A48; font-weight:700; font-size:13.5px; margin:6px 0 2px 0;">Setoran Berhasil</h6>
                    <span style="font-size:12px; color:#027A48;">Saldo tabungan anggota telah berhasil bertambah.</span>
                  </div>
                  <a href="edit.php?id=<?= $id_transaksi ?>" 
                     class="btn w-100 shadow-none d-flex align-items-center justify-content-center" 
                     style="gap:6px; background:#FFFFFF; border:1px solid #D0D5DD; color:#344054; border-radius:8px; font-weight:600; font-size:13px; padding:9px 16px; text-decoration:none;">
                    <i class="fe fe-edit-2"></i> Edit Data Setoran
                  </a>
                <?php elseif ($isRejected): ?>
                  <div class="p-3 text-center mb-3" style="background:#FEF3F2; border:1px solid #FECDCA; border-radius:8px;">
                    <i class="fe fe-x-circle" style="color:#D92D20; font-size:24px;"></i>
                    <h6 style="color:#B42318; font-weight:700; font-size:13.5px; margin:6px 0 2px 0;">Setoran Ditolak</h6>
                    <span style="font-size:12px; color:#B42318;">Permohonan ini telah ditolak oleh petugas/admin.</span>
                  </div>
                <?php endif; ?>
              </div>
            </div>

          </div>

        </div>

      </main>

    </div>
  </div>

  <!-- MODAL REJECT CONFIRMATION -->
  <div class="modal fade" id="modalRejectSetoranDialog" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" style="max-width:440px;">
      <div class="modal-content" style="border-radius:14px; border:1px solid #EAECF0;">
        <div class="modal-header" style="border-bottom:1px solid #EAECF0;">
          <h5 class="modal-title" style="font-size:15px; font-weight:700; color:#101828;">Konfirmasi Penolakan Setoran</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <p style="font-size:13px; color:#475467;">
            Apakah Anda yakin ingin menolak permohonan setoran sebesar <strong>Rp <?= number_format($nominal, 0, ',', '.') ?></strong> untuk anggota <strong><?= htmlspecialchars($namaAnggota) ?></strong>?
          </p>
        </div>
        <div class="modal-footer" style="border-top:1px solid #EAECF0;">
          <button type="button" class="btn btn-sm btn-light" data-bs-dismiss="modal">Batal</button>
          <button type="button" class="btn btn-sm btn-danger shadow-none" id="btnConfirmRejectSetoran" style="font-weight:600;">Ya, Tolak Setoran</button>
        </div>
      </div>
    </div>
  </div>

  <?php include "../dashboard/js.php"; ?>
  <script src="../../../assets/plugins/notify/js/jquery.growl.js"></script>

  <script>
    var ID_MULAI_NABUNG = <?= $id_transaksi ?>;

    $('#btnRejectSetoran').on('click', function() {
      new bootstrap.Modal(document.getElementById('modalRejectSetoranDialog')).show();
    });

    $('#btnConfirmRejectSetoran').on('click', function() {
      var $btn = $(this);
      $btn.prop('disabled', true);
      
      $.ajax({
        url: '/gas_web/flutter_api/admin_verifikasi_mulai_nabung.php',
        method: 'POST',
        dataType: 'json',
        data: { id_mulai_nabung: ID_MULAI_NABUNG, action: 'tolak' },
        success: function(res) {
          if (res && res.success) {
            alert('Setoran berhasil ditolak');
            window.location.reload();
          } else {
            alert((res && res.message) || 'Gagal memproses penolakan');
          }
        },
        error: function(xhr) {
          alert('Terjadi kesalahan server: ' + xhr.status);
        },
        complete: function() {
          $btn.prop('disabled', false);
          var modalEl = document.getElementById('modalRejectSetoranDialog');
          var modal = bootstrap.Modal.getInstance(modalEl);
          if (modal) modal.hide();
        }
      });
    });
  </script>

</body>
</html>
