<?php
// ============================================================================
// PERSETUJUAN PINJAMAN & PEMBAYARAN PINJAMAN - ENTERPRISE FINTECH DASHBOARD
// Ultra-Clean Banking Standard (Stripe / Linear / Revolut)
// Konsisten dengan Simpanan Pokok, Simpanan Wajib, & Pencairan Tabungan
// ============================================================================

// REDIRECT HARUS PALING ATAS — sebelum output apapun
if (!isset($_GET['mode'])) {
    $q = 'mode=approval';
    if (isset($_GET['type'])) {
        $q .= '&type=' . urlencode($_GET['type']);
    }
    header('Location: ?' . $q);
    exit;
}

date_default_timezone_set('Asia/Jakarta');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Load storage config untuk secret HMAC foto profil anggota
$storageCandidates = [
    realpath(__DIR__ . '/../../../flutter_api/storage_config.php'),
    realpath(dirname(__DIR__, 2) . '/flutter_api/storage_config.php'),
    realpath(dirname(__DIR__, 3) . '/flutter_api/storage_config.php')
];
foreach ($storageCandidates as $s) {
    if ($s && file_exists($s)) {
        require_once $s;
        break;
    }
}

// Format Tanggal Bahasa Indonesia untuk Header
$daftarHari = [
  'Sunday' => 'Minggu', 'Monday' => 'Senin', 'Tuesday' => 'Selasa',
  'Wednesday' => 'Rabu', 'Thursday' => 'Kamis', 'Friday' => 'Jumat', 'Saturday' => 'Sabtu'
];
$daftarBulan = [
  'January' => 'Januari', 'February' => 'Februari', 'March' => 'Maret', 'April' => 'April',
  'May' => 'Mei', 'June' => 'Juni', 'July' => 'Juli', 'August' => 'Agustus',
  'September' => 'September', 'October' => 'Oktober', 'November' => 'November', 'December' => 'Desember'
];
$bulanIndoShort = [
  1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'Mei', 6 => 'Jun',
  7 => 'Jul', 8 => 'Agu', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des'
];

$hariIni = $daftarHari[date('l')] ?? date('l');
$bulanIni = $daftarBulan[date('F')] ?? date('F');
$tanggalIndonesia = $hariIni . ', ' . date('d') . ' ' . $bulanIni . ' ' . date('Y');

// Helper Format Tanggal & Jam Indonesia Aman
if (!function_exists('formatIndoDateSafe')) {
    function formatIndoDateSafe($datetimeStr, $withTime = true) {
        global $bulanIndoShort;
        if (empty($datetimeStr) || $datetimeStr === '0000-00-00' || $datetimeStr === '0000-00-00 00:00:00') {
            return '-';
        }
        $ts = strtotime($datetimeStr);
        if ($ts === false) return '-';

        $d = date('j', $ts);
        $m = intval(date('n', $ts));
        $y = date('Y', $ts);
        $bulanName = $bulanIndoShort[$m] ?? date('M', $ts);

        if ($withTime) {
            return $d . ' ' . $bulanName . ' ' . $y . ', ' . date('H:i', $ts) . ' WIB';
        }
        return $d . ' ' . $bulanName . ' ' . $y;
    }
}

// Helper Bersihkan Keterangan Internal Pembayaran
if (!function_exists('formatCleanKeteranganPay')) {
    function formatCleanKeteranganPay($raw) {
        if (!$raw) return 'Cicilan Pinjaman';
        $compact = trim(preg_replace('/\s+/', ' ', str_replace(["\r", "\n"], ' ', (string)$raw)));
        if (preg_match('/Cicilan ke-\d+\s+dari\s+\d+/i', $compact, $m)) {
            $base = trim($m[0]);
        } else {
            $base = trim(preg_replace('/\[[^\]]*\]/', ' ', $compact));
            $base = trim(preg_replace('/\b\d{4}-\d{2}-\d{2}\s+\d{2}:\d{2}:\d{2}\b/', ' ', $base));
            $base = trim(preg_replace('/\s+/', ' ', $base));
        }
        if ($base === '') $base = 'Cicilan Pinjaman';
        if (stripos($compact, '[CASH_REQUESTED') !== false) {
            return $base . ' — Metode Uang Tunai';
        }
        if (stripos($compact, '[CASH_PAID') !== false || stripos($compact, '[CASH_CONFIRMED') !== false) {
            return $base . ' — Tunai (Lunas)';
        }
        return $base . ' — Potong Saldo Tabungan';
    }
}

// Helper Avatar & Foto Profil HMAC Aman
if (!function_exists('getUserPhotoUrl')) {
    function getUserPhotoUrl($userId, $filename) {
        if (empty($filename) || empty($userId)) return null;
        $secret = defined('PROFILE_IMAGE_SECRET') ? PROFILE_IMAGE_SECRET : 'dev-change-this-secret';
        $exp = time() + 86400; // valid 24 jam
        $payload = $userId . ':' . $filename . ':' . $exp;
        $sig = hash_hmac('sha256', $payload, $secret);
        return '/gas_web/login/user/foto_profil_image.php?id=' . urlencode($userId) . '&exp=' . $exp . '&sig=' . $sig;
    }
}
?>
<!DOCTYPE html>
<html lang="id" data-bs-theme="auto">

  <?php include "../dashboard/head.php"; ?>

  <head>
    <style>
      /* ========================================================================
         PERSETUJUAN & PEMBAYARAN PINJAMAN - ULTRA-CLEAN FINTECH ENTERPRISE
         Konsisten dengan Simpanan Pokok, Simpanan Wajib, & Pencairan Tabungan
         ======================================================================== */
      body, * {
        font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, sans-serif;
      }

      :root {
        --sp-primary: #FF5F0A;
        --sp-primary-hover: #EA580C;
        --sp-primary-light: #FFF0E6;
        --sp-primary-border: #FFD6AE;
        --sp-success: #027A48;
        --sp-success-light: #ECFDF3;
        --sp-success-border: #A6F4C5;
        --sp-warning: #B54708;
        --sp-warning-light: #FFFAEB;
        --sp-warning-border: #FEDF89;
        --sp-danger: #B42318;
        --sp-danger-light: #FEF3F2;
        --sp-danger-border: #FECDCA;
      }

      /* Mode & Type Navigation Tabs (Identik Simpanan Wajib) */
      .app-tab-btn {
        font-size: 13.5px;
        font-weight: 600;
        color: #475467;
        border: none;
        background: transparent;
        padding: 9px 18px;
        border-radius: 8px;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        transition: all 0.15s ease-in-out;
        text-decoration: none;
        cursor: pointer;
        white-space: nowrap !important;
      }
      .app-tab-btn:hover {
        color: #FF5F0A;
        background: #FFF4ED;
      }
      .app-tab-btn.active {
        color: #FF5F0A;
        background: #FFF0E6;
        box-shadow: 0 1px 2px rgba(255, 95, 10, 0.08);
      }

      /* KPI Summary Cards */
      .app-stat-card {
        background: #FFFFFF;
        border: 1px solid #EAECF0;
        border-radius: 12px;
        padding: 18px 20px;
        box-shadow: 0 1px 3px rgba(16,24,40,0.04);
        transition: all 0.2s ease;
        height: 100%;
      }
      .app-stat-card:hover {
        box-shadow: 0 4px 12px rgba(16,24,40,0.06);
        transform: translateY(-1px);
      }
      .app-stat-card.highlight-orange {
        background: linear-gradient(135deg, #FFFFFF 0%, #FFF9F5 100%);
        border: 1.5px solid #FFD6BA;
        border-left: 4px solid #FF5F0A !important;
      }

      /* Status Filter Tabs (Identik Simpanan Pokok & Wajib) */
      .status-tab-btn {
        font-size: 12.5px;
        font-weight: 600;
        border-radius: 7px;
        padding: 6px 14px;
        color: #667085;
        background: transparent;
        border: none;
        transition: all 0.15s ease;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        cursor: pointer;
        white-space: nowrap !important;
        text-decoration: none;
      }
      .status-tab-btn:hover {
        color: #1D2939;
        background-color: #F2F4F7;
      }
      .status-tab-btn.active {
        background-color: #FFFFFF;
        color: #101828;
        box-shadow: 0 1px 3px rgba(16, 24, 40, 0.1), 0 1px 2px rgba(16, 24, 40, 0.06);
      }

      /* Unified Table Card & Toolbar */
      .app-table-card {
        background: #FFFFFF;
        border: 1px solid #EAECF0;
        border-radius: 12px;
        box-shadow: 0 1px 3px rgba(16,24,40,0.04);
        overflow: hidden;
      }

      /* Enterprise Table Styling */
      .tbl-enterprise {
        width: 100%;
        border-collapse: collapse;
      }
      .tbl-enterprise thead th {
        background: #F9FAFB;
        color: #475467;
        font-size: 12px;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        padding: 12px 16px;
        border-bottom: 1px solid #EAECF0;
        white-space: nowrap;
        vertical-align: middle;
      }
      .tbl-enterprise tbody td {
        padding: 13px 16px;
        vertical-align: middle;
        border-bottom: 1px solid #F2F4F7;
        color: #101828;
      }
      .tbl-enterprise tbody tr:hover td {
        background-color: #FAFAFA;
      }
      .tbl-enterprise tbody tr:last-child td {
        border-bottom: none;
      }

      /* Orange Profile Icon / Avatar System */
      .sp-user-cell {
        display: flex;
        align-items: center;
        gap: 14px;
      }
      .sp-avatar-circle {
        width: 38px;
        height: 38px;
        border-radius: 50%;
        background: #FFF4ED;
        color: #EA580C;
        font-weight: 800;
        font-size: 14px;
        display: flex;
        align-items: center;
        justify-content: center;
        border: 1.5px solid #FFD6BA;
        flex-shrink: 0;
        box-shadow: 0 1px 2px rgba(234, 88, 12, 0.08);
      }
      .sp-avatar-img {
        width: 38px;
        height: 38px;
        border-radius: 50%;
        object-fit: cover;
        border: 1.5px solid #EAECF0;
        display: block;
        flex-shrink: 0;
      }
      .sp-user-name {
        font-weight: 600;
        color: #101828;
        line-height: 1.35;
        font-size: 13px;
        white-space: normal;
        word-break: break-word;
      }
      .sp-user-phone {
        font-size: 11.5px;
        color: #667085;
        display: inline-flex;
        align-items: center;
        gap: 4px;
        margin-top: 2px;
        text-decoration: none;
      }
      .sp-user-phone:hover {
        color: #027A48;
      }

      /* Item Thumbnail Kredit */
      .kredit-item-cell {
        display: flex;
        align-items: center;
        gap: 10px;
      }
      .kredit-thumb {
        width: 40px;
        height: 40px;
        border-radius: 8px;
        object-fit: cover;
        border: 1px solid #EAECF0;
        background: #F9FAFB;
        flex-shrink: 0;
      }
      .kredit-thumb-placeholder {
        width: 40px;
        height: 40px;
        border-radius: 8px;
        border: 1px solid #EAECF0;
        background: #F9FAFB;
        color: #98A2B3;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 14px;
        flex-shrink: 0;
      }

      /* Badges */
      .badge-status-pill {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 4px 10px;
        border-radius: 999px;
        font-size: 11.5px;
        font-weight: 600;
        white-space: nowrap;
      }
      .badge-status-pill.status-pending {
        background-color: #FFFAEB;
        color: #B54708;
        border: 1px solid #FEDF89;
      }
      .badge-status-pill.status-approved {
        background-color: #ECFDF3;
        color: #027A48;
        border: 1px solid #A6F4C5;
      }
      .badge-status-pill.status-rejected {
        background-color: #FEF3F2;
        color: #B42318;
        border: 1px solid #FECDCA;
      }

      /* Status Dot Pulsing */
      .status-dot-pulse {
        width: 6px;
        height: 6px;
        border-radius: 50%;
        display: inline-block;
        background-color: #F79009;
        box-shadow: 0 0 0 0 rgba(247, 144, 9, 0.7);
        animation: statusPulse 1.8s infinite;
      }
      @keyframes statusPulse {
        0% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(247, 144, 9, 0.7); }
        70% { transform: scale(1); box-shadow: 0 0 0 5px rgba(247, 144, 9, 0); }
        100% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(247, 144, 9, 0); }
      }

      /* Custom Select Modern */
      .custom-select-modern {
        height: 36px;
        border: 1px solid #D0D5DD;
        border-radius: 8px;
        padding: 6px 32px 6px 12px;
        font-size: 12.5px;
        font-weight: 500;
        color: #344054;
        background-color: #FFFFFF;
        background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 16 16'%3e%3cpath fill='none' stroke='%23344054' stroke-linecap='round' stroke-linejoin='round' stroke-width='2' d='m2 5 6 6 6-6'/%3e%3c/svg%3e");
        background-repeat: no-repeat;
        background-position: right 10px center;
        background-size: 12px 10px;
        appearance: none;
        -webkit-appearance: none;
        cursor: pointer;
      }
      .custom-select-modern:focus {
        border-color: #FF5F0A;
        outline: none;
        box-shadow: 0 0 0 3px rgba(255, 95, 10, 0.12);
      }

      /* White Secondary Button (Identik Simpanan Wajib & Pencairan) */
      .btn-white {
        background: #FFFFFF;
        border: 1px solid #D0D5DD;
        color: #344054;
        border-radius: 8px;
        font-weight: 600;
        font-size: 12.5px;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        transition: all 0.15s ease;
      }
      .btn-white:hover {
        background: #F9FAFB;
        border-color: #98A2B3;
        color: #101828;
      }

      /* Primary Button */
      .btn-sp-primary {
        background-color: #FF5F0A;
        border: 1px solid #FF5F0A;
        color: #FFFFFF;
        font-weight: 600;
        font-size: 12.5px;
        border-radius: 8px;
        padding: 8px 16px;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        transition: all 0.15s ease;
        text-decoration: none;
        cursor: pointer;
      }
      .btn-sp-primary:hover {
        background-color: #EA580C;
        border-color: #EA580C;
        color: #FFFFFF;
        transform: translateY(-1px);
        box-shadow: 0 2px 4px rgba(234, 88, 12, 0.2);
      }

      /* Action Buttons */
      .btn-act {
        font-size: 12px;
        font-weight: 600;
        border-radius: 6px;
        padding: 5px 10px;
        display: inline-flex;
        align-items: center;
        gap: 5px;
        transition: all 0.15s ease;
        cursor: pointer;
        border: 1px solid transparent;
        text-decoration: none;
        white-space: nowrap;
      }
      .btn-act-detail {
        background: #FFFFFF;
        border-color: #D0D5DD;
        color: #344054;
      }
      .btn-act-detail:hover {
        background: #F9FAFB;
        border-color: #98A2B3;
        color: #101828;
      }
      .btn-act-approve {
        background: #ECFDF3;
        border-color: #A6F4C5;
        color: #027A48;
      }
      .btn-act-approve:hover {
        background: #D1FADF;
        border-color: #6CE9A6;
        color: #027A48;
      }
      .btn-act-reject {
        background: #FEF3F2;
        border-color: #FECDCA;
        color: #B42318;
      }
      .btn-act-reject:hover {
        background: #FEE4E2;
        border-color: #FDA29B;
        color: #B42318;
      }

      /* Spin animation on refresh */
      @keyframes spinRefresh {
        from { transform: rotate(0deg); }
        to { transform: rotate(360deg); }
      }
      .spin-animation {
        animation: spinRefresh 0.6s linear infinite;
      }

      /* Modal Modern */
      .modal-modern .modal-content {
        border-radius: 12px;
        border: 1px solid #EAECF0;
        box-shadow: 0 10px 25px -5px rgba(16, 24, 40, 0.1), 0 8px 10px -6px rgba(16, 24, 40, 0.1);
        overflow: hidden;
      }
      .modal-modern .modal-header {
        padding: 18px 24px;
        background: #FFFFFF;
        border-bottom: 1px solid #EAECF0;
      }
      .modal-modern .modal-title {
        font-size: 16px;
        font-weight: 700;
        color: #101828;
      }
      .modal-modern .modal-body {
        padding: 22px 24px;
      }
      .modal-modern .modal-footer {
        padding: 14px 24px;
        background: #F9FAFB;
        border-top: 1px solid #EAECF0;
      }
    </style>
  </head>

  <body>

    <?php include "../dashboard/icon.php"; ?>
    <?php include "../dashboard/header.php"; ?>

    <?php
    // Koneksi database sudah tersedia dari head.php ($con)
    include "../../koneksi/fungsi_indotgl.php";
    include "../../koneksi/fungsi_waktu.php";

    // Mode: 'approval' (default) atau 'pembayaran'
    $mode = (isset($_GET['mode']) && strtolower(trim($_GET['mode'])) === 'pembayaran') ? 'pembayaran' : 'approval';
    $isPayment = ($mode === 'pembayaran');

    // Sub-tipe jika approval: 'biasa' (default) atau 'kredit'
    $type = (isset($_GET['type']) && strtolower(trim($_GET['type'])) === 'kredit') ? 'kredit' : 'biasa';

    // Sub-filter jika pembayaran: 'tunai' (default) atau 'saldo'
    $paymentFilter = (isset($_GET['filter']) && strtolower(trim($_GET['filter'])) === 'saldo') ? 'saldo' : 'tunai';

    $heading = $isPayment ? 'Pembayaran Pinjaman' : 'Persetujuan Pinjaman';
    $subHeading = $isPayment
        ? 'Monitoring antrean setoran kas tunai dan riwayat potong saldo cicilan anggota'
        : 'Pusat verifikasi, persetujuan syarat, dan pencairan pengajuan pinjaman anggota';

    // Status filter: 'all' (default), 'pending', 'approved', 'rejected'
    $statusFilter = isset($_GET['status']) && $_GET['status'] !== '' ? strtolower(trim($_GET['status'])) : 'all';
    $allowedStatuses = ['all', 'pending', 'approved', 'rejected'];
    if (!in_array($statusFilter, $allowedStatuses, true)) $statusFilter = 'all';

    // Search keyword & pagination
    $searchVal = isset($_GET['search']) ? trim($_GET['search']) : '';
    $page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
    $perPage = 10;

    // --------------------------------------------------------------------------
    // HELPER DETEKSI SKEMA KOLOM PINJAMAN YANG AMAN
    // --------------------------------------------------------------------------
    function detectLoanColumns($con, $tableName) {
        $cols = [];
        $res = @mysqli_query($con, "SHOW COLUMNS FROM `" . mysqli_real_escape_string($con, $tableName) . "`");
        if ($res) {
            while ($c = mysqli_fetch_assoc($res)) {
                $cols[] = $c['Field'];
            }
            mysqli_free_result($res);
        }
        return $cols;
    }

    // --------------------------------------------------------------------------
    // 1. KPI COUNTERS & AGGREGATIONS (LANGSUNG DARI DATABASE)
    // --------------------------------------------------------------------------
    $kpiTotal = 0;
    $kpiPending = 0;
    $kpiApproved = 0;
    $kpiRejected = 0;
    $kpiNominalDisetujui = 0;

    // Khusus pembayaran
    $kpiTunaiUsers = 0;
    $kpiTunaiCount = 0;
    $kpiTunaiNominal = 0;
    $kpiSaldoCount = 0;
    $kpiTotalLunasNominal = 0;

    if (!$isPayment && isset($con) && $con instanceof mysqli) {
        $tblPinjam = ($type === 'kredit') ? 'pinjaman_kredit' : 'pinjaman_biasa';
        $tblCols = detectLoanColumns($con, $tblPinjam);

        if (!empty($tblCols)) {
            $nominalCol = ($type === 'kredit')
                ? (in_array('total_bayar', $tblCols, true) ? 'total_bayar' : 'pokok')
                : (in_array('jumlah_pinjaman', $tblCols, true) ? 'jumlah_pinjaman' : (in_array('jumlah', $tblCols, true) ? 'jumlah' : '0'));

            $qKpi = $con->query("SELECT 
                COUNT(*) AS total_all,
                COALESCE(SUM(CASE WHEN LOWER(COALESCE(status, '')) IN ('pending', 'menunggu', '') THEN 1 ELSE 0 END), 0) AS count_pending,
                COALESCE(SUM(CASE WHEN LOWER(COALESCE(status, '')) IN ('approved', 'disetujui') THEN 1 ELSE 0 END), 0) AS count_approved,
                COALESCE(SUM(CASE WHEN LOWER(COALESCE(status, '')) IN ('rejected', 'ditolak') THEN 1 ELSE 0 END), 0) AS count_rejected,
                COALESCE(SUM(CASE WHEN LOWER(COALESCE(status, '')) IN ('approved', 'disetujui') THEN {$nominalCol} ELSE 0 END), 0) AS nominal_approved
            FROM `{$tblPinjam}`");

            if ($qKpi && ($rKpi = $qKpi->fetch_assoc())) {
                $kpiTotal = intval($rKpi['total_all'] ?? 0);
                $kpiPending = intval($rKpi['count_pending'] ?? 0);
                $kpiApproved = intval($rKpi['count_approved'] ?? 0);
                $kpiRejected = intval($rKpi['count_rejected'] ?? 0);
                $kpiNominalDisetujui = floatval($rKpi['nominal_approved'] ?? 0);
                $qKpi->free();
            }
        }
    } elseif ($isPayment && isset($con) && $con instanceof mysqli) {
        $checkCp = @mysqli_query($con, "SHOW TABLES LIKE 'cicilan_pembayaran'");
        if ($checkCp && mysqli_num_rows($checkCp) > 0) {
            $qKpiPay = $con->query("SELECT 
                COUNT(DISTINCT CASE WHEN keterangan LIKE '%[CASH_REQUESTED%' AND COALESCE(NULLIF(LOWER(TRIM(status)), ''), 'pending') IN ('pending','menunggu','proses') THEN id_pengguna ELSE NULL END) AS tunai_users,
                COALESCE(SUM(CASE WHEN keterangan LIKE '%[CASH_REQUESTED%' AND COALESCE(NULLIF(LOWER(TRIM(status)), ''), 'pending') IN ('pending','menunggu','proses') THEN 1 ELSE 0 END), 0) AS tunai_count,
                COALESCE(SUM(CASE WHEN keterangan LIKE '%[CASH_REQUESTED%' AND COALESCE(NULLIF(LOWER(TRIM(status)), ''), 'pending') IN ('pending','menunggu','proses') THEN jumlah_cicilan ELSE 0 END), 0) AS tunai_nominal,
                COALESCE(SUM(CASE WHEN LOWER(COALESCE(status, '')) IN ('paid','lunas','dibayar','success','berhasil') AND keterangan NOT LIKE '%[CASH_REQUESTED%' AND keterangan NOT LIKE '%[CASH_PAID%' AND keterangan NOT LIKE '%[CASH_CONFIRMED%' AND keterangan NOT LIKE '%[MANUAL_PAID%' THEN 1 ELSE 0 END), 0) AS saldo_count,
                COALESCE(SUM(CASE WHEN LOWER(COALESCE(status, '')) IN ('paid','lunas','dibayar','approved','disetujui','success','berhasil') THEN jumlah_cicilan ELSE 0 END), 0) AS total_paid_nominal
            FROM `cicilan_pembayaran`");

            if ($qKpiPay && ($rPay = $qKpiPay->fetch_assoc())) {
                $kpiTunaiUsers = intval($rPay['tunai_users'] ?? 0);
                $kpiTunaiCount = intval($rPay['tunai_count'] ?? 0);
                $kpiTunaiNominal = floatval($rPay['tunai_nominal'] ?? 0);
                $kpiSaldoCount = intval($rPay['saldo_count'] ?? 0);
                $kpiTotalLunasNominal = floatval($rPay['total_paid_nominal'] ?? 0);
                $qKpiPay->free();
            }
        }
    }

    // --------------------------------------------------------------------------
    // 2. SERVER-SIDE QUERY, SEARCH & PAGINATION (100% DETERMINISTIC)
    // --------------------------------------------------------------------------
    $rowsData = [];
    $totalFiltered = 0;
    $offset = 0;

    if (!$isPayment && isset($con) && $con instanceof mysqli) {
        $tblPinjam = ($type === 'kredit') ? 'pinjaman_kredit' : 'pinjaman_biasa';
        $tblCols = isset($tblCols) ? $tblCols : detectLoanColumns($con, $tblPinjam);

        if (!empty($tblCols)) {
            $orderField = 'id';
            foreach (['created_at', 'tanggal_pengajuan', 'date'] as $dc) {
                if (in_array($dc, $tblCols, true)) {
                    $orderField = $dc;
                    break;
                }
            }

            // Pilih kolom foreign key pengguna yang pasti valid (hindari OR u.id = p.id agar tidak duplikat/salah user)
            $userFkCol = 'id_pengguna';
            foreach (['id_pengguna', 'pengguna_id', 'anggota_id', 'id_user', 'user_id'] as $fc) {
                if (in_array($fc, $tblCols, true)) {
                    $userFkCol = $fc;
                    break;
                }
            }

            $whereParts = [];
            if ($statusFilter === 'pending') {
                $whereParts[] = "(LOWER(COALESCE(p.status, '')) IN ('pending', 'menunggu', '') OR p.status IS NULL)";
            } elseif ($statusFilter === 'approved') {
                $whereParts[] = "LOWER(COALESCE(p.status, '')) IN ('approved', 'disetujui')";
            } elseif ($statusFilter === 'rejected') {
                $whereParts[] = "LOWER(COALESCE(p.status, '')) IN ('rejected', 'ditolak')";
            }

            if ($searchVal !== '') {
                $searchEsc = $con->real_escape_string($searchVal);
                $searchId = ctype_digit($searchVal) ? intval($searchVal) : -1;
                if ($type === 'kredit') {
                    $whereParts[] = "(u.nama_lengkap LIKE '%{$searchEsc}%' OR u.no_hp LIKE '%{$searchEsc}%' OR p.nama_barang LIKE '%{$searchEsc}%' OR p.id = {$searchId})";
                } else {
                    $whereParts[] = "(u.nama_lengkap LIKE '%{$searchEsc}%' OR u.no_hp LIKE '%{$searchEsc}%' OR p.id = {$searchId})";
                }
            }

            $whereSql = !empty($whereParts) ? "WHERE " . implode(' AND ', $whereParts) : "";
            $fromSql = "FROM `{$tblPinjam}` p LEFT JOIN pengguna u ON u.id = p.`{$userFkCol}`";

            $countQ = $con->query("SELECT COUNT(*) AS total {$fromSql} {$whereSql}");
            if ($countQ && ($crow = $countQ->fetch_assoc())) {
                $totalFiltered = intval($crow['total'] ?? 0);
            }

            $totalPages = max(1, (int)ceil($totalFiltered / $perPage));
            if ($page > $totalPages && $totalFiltered > 0) $page = $totalPages;
            $offset = ($page - 1) * $perPage;

            $dataSql = "SELECT p.*, u.nama_lengkap, u.no_hp, u.foto_profil {$fromSql} {$whereSql} ORDER BY p.`{$orderField}` DESC, p.id DESC LIMIT {$perPage} OFFSET {$offset}";
            $resData = $con->query($dataSql);
            if ($resData) {
                while ($r = $resData->fetch_assoc()) {
                    $rowsData[] = $r;
                }
            }
        }
    } elseif ($isPayment && isset($con) && $con instanceof mysqli) {
        $checkCp = @mysqli_query($con, "SHOW TABLES LIKE 'cicilan_pembayaran'");
        if ($checkCp && mysqli_num_rows($checkCp) > 0) {
            if ($paymentFilter === 'tunai') {
                // Agregasi per anggota agar sinkron dengan approve_cash_payment.php & reject_cash_payment.php
                $whereParts = [
                    "cp.keterangan LIKE '%[CASH_REQUESTED%'",
                    "COALESCE(NULLIF(LOWER(TRIM(cp.status)), ''), 'pending') IN ('pending','menunggu','proses')"
                ];
                if ($searchVal !== '') {
                    $searchEsc = $con->real_escape_string($searchVal);
                    $searchId = ctype_digit($searchVal) ? intval($searchVal) : -1;
                    $whereParts[] = "(u.nama_lengkap LIKE '%{$searchEsc}%' OR u.no_hp LIKE '%{$searchEsc}%' OR cp.id_pengguna = {$searchId})";
                }
                $whereSql = "WHERE " . implode(' AND ', $whereParts);
                $fromSql = "FROM cicilan_pembayaran cp LEFT JOIN pengguna u ON u.id = cp.id_pengguna";

                $countQ = $con->query("SELECT COUNT(DISTINCT cp.id_pengguna) AS total {$fromSql} {$whereSql}");
                if ($countQ && ($crow = $countQ->fetch_assoc())) {
                    $totalFiltered = intval($crow['total'] ?? 0);
                }

                $totalPages = max(1, (int)ceil($totalFiltered / $perPage));
                if ($page > $totalPages && $totalFiltered > 0) $page = $totalPages;
                $offset = ($page - 1) * $perPage;

                $dataSql = "SELECT 
                              MIN(cp.id) AS id,
                              cp.id_pengguna,
                              COUNT(cp.id) AS jumlah_cicilan_count,
                              SUM(cp.jumlah_cicilan) AS amount,
                              MIN(cp.tanggal_jatuh_tempo) AS tanggal_jatuh_tempo,
                              MAX(u.nama_lengkap) AS nama_lengkap,
                              MAX(u.no_hp) AS no_hp,
                              MAX(u.foto_profil) AS foto_profil,
                              'pending' AS status
                            {$fromSql}
                            {$whereSql}
                            GROUP BY cp.id_pengguna
                            ORDER BY MIN(cp.tanggal_jatuh_tempo) ASC
                            LIMIT {$perPage} OFFSET {$offset}";
                $resData = $con->query($dataSql);
                if ($resData) {
                    while ($r = $resData->fetch_assoc()) {
                        $cnt = intval($r['jumlah_cicilan_count'] ?? 1);
                        $amtFmt = number_format(floatval($r['amount'] ?? 0), 0, ',', '.');
                        $r['keterangan_clean'] = "Pembayaran {$cnt} cicilan (Total Rp {$amtFmt}) — Metode Uang Tunai";
                        $rowsData[] = $r;
                    }
                }
            } else {
                // Filter saldo: tampilkan tiap cicilan yang dibayar via potong saldo otomatis
                $whereParts = [
                    "LOWER(cp.status) IN ('paid','lunas','dibayar','success','berhasil')",
                    "cp.keterangan NOT LIKE '%[CASH_REQUESTED%'",
                    "cp.keterangan NOT LIKE '%[CASH_PAID%'",
                    "cp.keterangan NOT LIKE '%[CASH_CONFIRMED%'",
                    "cp.keterangan NOT LIKE '%[MANUAL_PAID%'"
                ];
                if ($searchVal !== '') {
                    $searchEsc = $con->real_escape_string($searchVal);
                    $searchId = ctype_digit($searchVal) ? intval($searchVal) : -1;
                    $whereParts[] = "(u.nama_lengkap LIKE '%{$searchEsc}%' OR u.no_hp LIKE '%{$searchEsc}%' OR cp.id = {$searchId})";
                }
                $whereSql = "WHERE " . implode(' AND ', $whereParts);
                $fromSql = "FROM cicilan_pembayaran cp LEFT JOIN pengguna u ON u.id = cp.id_pengguna";

                $countQ = $con->query("SELECT COUNT(*) AS total {$fromSql} {$whereSql}");
                if ($countQ && ($crow = $countQ->fetch_assoc())) {
                    $totalFiltered = intval($crow['total'] ?? 0);
                }

                $totalPages = max(1, (int)ceil($totalFiltered / $perPage));
                if ($page > $totalPages && $totalFiltered > 0) $page = $totalPages;
                $offset = ($page - 1) * $perPage;

                $dataSql = "SELECT cp.id, cp.id_pengguna, cp.jumlah_cicilan AS amount, cp.tanggal_jatuh_tempo, cp.tanggal_pembayaran, cp.keterangan, cp.status, u.nama_lengkap, u.no_hp, u.foto_profil
                            {$fromSql} {$whereSql}
                            ORDER BY cp.id DESC
                            LIMIT {$perPage} OFFSET {$offset}";
                $resData = $con->query($dataSql);
                if ($resData) {
                    while ($r = $resData->fetch_assoc()) {
                        $r['keterangan_clean'] = formatCleanKeteranganPay($r['keterangan'] ?? '');
                        $rowsData[] = $r;
                    }
                }
            }
        }
    }

    $totalPages = max(1, (int)ceil($totalFiltered / $perPage));
    $startDisplay = $totalFiltered > 0 ? ($offset + 1) : 0;
    $endDisplay = min($offset + $perPage, $totalFiltered);
    ?>

    <div class="container-fluid">
      <div class="row">

        <?php include "../dashboard/menu.php"; ?>

        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 py-4" style="background:#F8F9FA; min-height:100vh;">

          <!-- 1. TOP WELCOME & ACTION BAR (Identik Simpanan Pokok, Simpanan Wajib & Pencairan Tabungan) -->
          <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pb-3 mb-4 border-bottom" style="border-color:#EAECF0 !important;">
            <div>
              <h3 class="mb-1" style="font-weight:700; color:#101828; font-size:22px; letter-spacing:-0.4px;">
                <?php echo htmlspecialchars($heading, ENT_QUOTES, 'UTF-8'); ?>
              </h3>
              <div class="d-flex align-items-center gap-2 flex-wrap" style="font-size:13px; color:#475467;">
                <span style="font-weight:600; color:#344054;"><?php echo $tanggalIndonesia; ?></span>
                <span style="color:#D0D5DD;">&bull;</span>
                <span><?php echo htmlspecialchars($subHeading, ENT_QUOTES, 'UTF-8'); ?></span>
              </div>
            </div>
            <div class="btn-toolbar mb-2 mb-md-0 d-flex gap-2">
              <button type="button" id="btnTopRefresh" class="btn btn-white btn-sm shadow-none" style="padding:7px 14px;">
                <i class="fe fe-rotate-cw" id="topRefreshIcon" style="font-size:13px;"></i> Refresh Data
              </button>
            </div>
          </div>

          <!-- 2. SEGMENTED MODE SWITCHER -->
          <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">
            <div class="d-flex align-items-center gap-2 p-1.5 bg-white" style="border:1px solid #EAECF0; border-radius:10px; width:fit-content; box-shadow:0 1px 2px rgba(16,24,40,0.04); padding:5px;">
              <a href="?mode=approval&type=biasa" class="app-tab-btn <?php echo (!$isPayment && $type === 'biasa') ? 'active' : ''; ?>">
                <i class="fe fe-dollar-sign" style="font-size:14px;"></i>
                <span>Pinjaman Biasa (Tunai)</span>
              </a>
              <a href="?mode=approval&type=kredit" class="app-tab-btn <?php echo (!$isPayment && $type === 'kredit') ? 'active' : ''; ?>">
                <i class="fe fe-package" style="font-size:14px;"></i>
                <span>Pinjaman Kredit (Barang)</span>
              </a>
              <a href="?mode=pembayaran&filter=tunai" class="app-tab-btn <?php echo ($isPayment) ? 'active' : ''; ?>">
                <i class="fe fe-credit-card" style="font-size:14px;"></i>
                <span>Pembayaran Pinjaman</span>
              </a>
            </div>

            <?php if ($isPayment): ?>
            <div>
              <button id="btn_setor_manual" type="button" class="btn-sp-primary">
                <i class="fe fe-plus" style="font-size:13px;"></i> Pembayaran Pinjaman Manual
              </button>
            </div>
            <?php endif; ?>
          </div>

          <!-- 3. KPI SUMMARY CARDS -->
          <?php if (!$isPayment): ?>
          <div class="row g-3 mb-4">
            <!-- KPI 1: Total Pengajuan -->
            <div class="col-6 col-md-3">
              <div class="app-stat-card">
                <div class="d-flex align-items-center justify-content-between">
                  <span style="font-size:12px; font-weight:600; color:#475467; text-transform:uppercase; letter-spacing:0.5px;">
                    Total Pengajuan
                  </span>
                  <div style="width:34px; height:34px; border-radius:9px; background:#EFF8FF; color:#175CD3; border:1px solid #B2DDFF; display:flex; align-items:center; justify-content:center; font-size:13.5px;">
                    <i class="fa-solid fa-file-invoice-dollar"></i>
                  </div>
                </div>
                <div class="mt-2">
                  <h3 style="font-size:1.75rem; font-weight:700; color:#101828; margin:0;">
                    <?php echo number_format($kpiTotal, 0, ',', '.'); ?>
                  </h3>
                  <span style="font-size:11.5px; color:#667085;">
                    <?php echo ($type === 'kredit') ? 'Pengajuan kredit barang' : 'Pengajuan pinjaman tunai'; ?>
                  </span>
                </div>
              </div>
            </div>

            <!-- KPI 2: Menunggu Verifikasi (Highlight Orange & Pulsing Dot) -->
            <div class="col-6 col-md-3">
              <div class="app-stat-card highlight-orange">
                <div class="d-flex align-items-center justify-content-between">
                  <span style="font-size:12px; font-weight:700; color:#B54708; text-transform:uppercase; letter-spacing:0.5px;">
                    Menunggu Verifikasi
                  </span>
                  <div style="width:34px; height:34px; border-radius:9px; background:#FFFAEB; color:#B54708; border:1px solid #FEDF89; display:flex; align-items:center; justify-content:center; font-size:13.5px;">
                    <i class="fa-solid fa-clock-rotate-left"></i>
                  </div>
                </div>
                <div class="mt-2">
                  <h3 style="font-size:1.75rem; font-weight:700; color:#B54708; margin:0;">
                    <?php echo number_format($kpiPending, 0, ',', '.'); ?>
                  </h3>
                  <span style="font-size:11.5px; color:#B54708; font-weight:600; display:inline-flex; align-items:center; gap:5px;">
                    <span class="status-dot-pulse"></span> Butuh tindakan admin
                  </span>
                </div>
              </div>
            </div>

            <!-- KPI 3: Pinjaman Disetujui -->
            <div class="col-6 col-md-3">
              <div class="app-stat-card">
                <div class="d-flex align-items-center justify-content-between">
                  <span style="font-size:12px; font-weight:600; color:#475467; text-transform:uppercase; letter-spacing:0.5px;">
                    Pinjaman Disetujui
                  </span>
                  <div style="width:34px; height:34px; border-radius:9px; background:#ECFDF3; color:#027A48; border:1px solid #A6F4C5; display:flex; align-items:center; justify-content:center; font-size:13.5px;">
                    <i class="fa-solid fa-circle-check"></i>
                  </div>
                </div>
                <div class="mt-2">
                  <h3 style="font-size:1.75rem; font-weight:700; color:#027A48; margin:0;">
                    <?php echo number_format($kpiApproved, 0, ',', '.'); ?>
                  </h3>
                  <span style="font-size:11.5px; color:#027A48; font-weight:500;">
                    <span style="width:6px; height:6px; border-radius:50%; background:#12B76A; display:inline-block;"></span>
                    Pinjaman aktif / lunas
                  </span>
                </div>
              </div>
            </div>

            <!-- KPI 4: Dana Tersalurkan -->
            <div class="col-6 col-md-3">
              <div class="app-stat-card">
                <div class="d-flex align-items-center justify-content-between">
                  <span style="font-size:12px; font-weight:600; color:#475467; text-transform:uppercase; letter-spacing:0.5px;">
                    Dana Tersalurkan
                  </span>
                  <div style="width:34px; height:34px; border-radius:9px; background:#FFF0E6; color:#EA580C; border:1px solid #FFD6BA; display:flex; align-items:center; justify-content:center; font-size:13.5px;">
                    <i class="fa-solid fa-coins"></i>
                  </div>
                </div>
                <div class="mt-2">
                  <h3 style="font-size:1.45rem; font-weight:700; color:#101828; margin:0;">
                    Rp <?php echo number_format($kpiNominalDisetujui, 0, ',', '.'); ?>
                  </h3>
                  <span style="font-size:11.5px; color:#667085;">
                    Akumulasi <?php echo ($type === 'kredit') ? 'kredit disetujui' : 'pokok disetujui'; ?>
                  </span>
                </div>
              </div>
            </div>
          </div>
          <?php else: ?>
          <!-- KPI SUMMARY CARDS FOR PEMBAYARAN PINJAMAN -->
          <div class="row g-3 mb-4">
            <div class="col-6 col-md-3">
              <div class="app-stat-card highlight-orange">
                <div class="d-flex align-items-center justify-content-between">
                  <span style="font-size:12px; font-weight:700; color:#B54708; text-transform:uppercase; letter-spacing:0.5px;">
                    Antrean Kas Tunai
                  </span>
                  <div style="width:34px; height:34px; border-radius:9px; background:#FFFAEB; color:#B54708; border:1px solid #FEDF89; display:flex; align-items:center; justify-content:center; font-size:13.5px;">
                    <i class="fa-solid fa-clock-rotate-left"></i>
                  </div>
                </div>
                <div class="mt-2">
                  <h3 style="font-size:1.75rem; font-weight:700; color:#B54708; margin:0;">
                    <?php echo number_format($kpiTunaiUsers, 0, ',', '.'); ?>
                  </h3>
                  <span style="font-size:11.5px; color:#B54708; font-weight:600; display:inline-flex; align-items:center; gap:5px;">
                    <span class="status-dot-pulse"></span> <?php echo number_format($kpiTunaiCount, 0, ',', '.'); ?> cicilan menunggu kas
                  </span>
                </div>
              </div>
            </div>

            <div class="col-6 col-md-3">
              <div class="app-stat-card">
                <div class="d-flex align-items-center justify-content-between">
                  <span style="font-size:12px; font-weight:600; color:#475467; text-transform:uppercase; letter-spacing:0.5px;">
                    Nominal Antrean Kas
                  </span>
                  <div style="width:34px; height:34px; border-radius:9px; background:#FFF0E6; color:#EA580C; border:1px solid #FFD6BA; display:flex; align-items:center; justify-content:center; font-size:13.5px;">
                    <i class="fa-solid fa-money-bill-wave"></i>
                  </div>
                </div>
                <div class="mt-2">
                  <h3 style="font-size:1.45rem; font-weight:700; color:#101828; margin:0;">
                    Rp <?php echo number_format($kpiTunaiNominal, 0, ',', '.'); ?>
                  </h3>
                  <span style="font-size:11.5px; color:#667085;">Menunggu konfirmasi admin</span>
                </div>
              </div>
            </div>

            <div class="col-6 col-md-3">
              <div class="app-stat-card">
                <div class="d-flex align-items-center justify-content-between">
                  <span style="font-size:12px; font-weight:600; color:#475467; text-transform:uppercase; letter-spacing:0.5px;">
                    Potong Saldo Lunas
                  </span>
                  <div style="width:34px; height:34px; border-radius:9px; background:#ECFDF3; color:#027A48; border:1px solid #A6F4C5; display:flex; align-items:center; justify-content:center; font-size:13.5px;">
                    <i class="fa-solid fa-circle-check"></i>
                  </div>
                </div>
                <div class="mt-2">
                  <h3 style="font-size:1.75rem; font-weight:700; color:#027A48; margin:0;">
                    <?php echo number_format($kpiSaldoCount, 0, ',', '.'); ?>
                  </h3>
                  <span style="font-size:11.5px; color:#027A48; font-weight:500;">
                    <span style="width:6px; height:6px; border-radius:50%; background:#12B76A; display:inline-block;"></span> Auto-debet saldo tabungan
                  </span>
                </div>
              </div>
            </div>

            <div class="col-6 col-md-3">
              <div class="app-stat-card">
                <div class="d-flex align-items-center justify-content-between">
                  <span style="font-size:12px; font-weight:600; color:#475467; text-transform:uppercase; letter-spacing:0.5px;">
                    Total Pelunasan
                  </span>
                  <div style="width:34px; height:34px; border-radius:9px; background:#EFF8FF; color:#175CD3; border:1px solid #B2DDFF; display:flex; align-items:center; justify-content:center; font-size:13.5px;">
                    <i class="fa-solid fa-coins"></i>
                  </div>
                </div>
                <div class="mt-2">
                  <h3 style="font-size:1.45rem; font-weight:700; color:#101828; margin:0;">
                    Rp <?php echo number_format($kpiTotalLunasNominal, 0, ',', '.'); ?>
                  </h3>
                  <span style="font-size:11.5px; color:#667085;">Akumulasi cicilan terbayar</span>
                </div>
              </div>
            </div>
          </div>
          <?php endif; ?>

          <!-- 4. MAIN ENTERPRISE TABLE CARD -->
          <div class="app-table-card">

            <!-- UNIFIED TOOLBAR: STATUS TABS + LIVE SEARCH -->
            <div class="d-flex justify-content-between align-items-center p-3 border-bottom flex-wrap gap-3" style="border-color:#EAECF0 !important; background:#FFFFFF;">

              <!-- Left: Filter Status Tabs (white-space: nowrap !important;) -->
              <div id="approvalStatusTabs" class="d-flex align-items-center gap-1 p-1 rounded-3" style="background:#F2F4F7; overflow-x:auto; max-width:100%;">
                <?php if (!$isPayment): ?>
                  <a href="?mode=approval&type=<?php echo urlencode($type); ?>&status=all<?php echo $searchVal !== '' ? '&search=' . urlencode($searchVal) : ''; ?>"
                     class="status-tab-btn <?php echo ($statusFilter === 'all') ? 'active' : ''; ?>">
                    Semua ( <?php echo $kpiTotal; ?> )
                  </a>
                  <a href="?mode=approval&type=<?php echo urlencode($type); ?>&status=pending<?php echo $searchVal !== '' ? '&search=' . urlencode($searchVal) : ''; ?>"
                     class="status-tab-btn <?php echo ($statusFilter === 'pending') ? 'active' : ''; ?>">
                    Menunggu ( <?php echo $kpiPending; ?> )
                  </a>
                  <a href="?mode=approval&type=<?php echo urlencode($type); ?>&status=approved<?php echo $searchVal !== '' ? '&search=' . urlencode($searchVal) : ''; ?>"
                     class="status-tab-btn <?php echo ($statusFilter === 'approved') ? 'active' : ''; ?>">
                    Disetujui ( <?php echo $kpiApproved; ?> )
                  </a>
                  <a href="?mode=approval&type=<?php echo urlencode($type); ?>&status=rejected<?php echo $searchVal !== '' ? '&search=' . urlencode($searchVal) : ''; ?>"
                     class="status-tab-btn <?php echo ($statusFilter === 'rejected') ? 'active' : ''; ?>">
                    Ditolak ( <?php echo $kpiRejected; ?> )
                  </a>
                <?php else: ?>
                  <a href="?mode=pembayaran&filter=tunai<?php echo $searchVal !== '' ? '&search=' . urlencode($searchVal) : ''; ?>"
                     class="status-tab-btn <?php echo ($paymentFilter === 'tunai') ? 'active' : ''; ?>">
                    Uang Tunai / Kas Kantor ( <?php echo $kpiTunaiUsers; ?> )
                  </a>
                  <a href="?mode=pembayaran&filter=saldo<?php echo $searchVal !== '' ? '&search=' . urlencode($searchVal) : ''; ?>"
                     class="status-tab-btn <?php echo ($paymentFilter === 'saldo') ? 'active' : ''; ?>">
                    Potong Saldo Tabungan ( <?php echo $kpiSaldoCount; ?> )
                  </a>
                <?php endif; ?>
              </div>

              <!-- Right Tools: Live Search Input -->
              <div class="d-flex align-items-center gap-2">
                <div class="input-group" style="width:270px; height:36px;">
                  <span class="input-group-text bg-white border-end-0" style="border-color:#D0D5DD; border-radius:8px 0 0 8px; padding-left:11px; padding-right:8px; height:36px;">
                    <svg id="loanSearchIcon" xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none" stroke="#667085" stroke-width="2" viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                    <span id="loanSearchSpinner" class="spinner-border spinner-border-sm d-none" role="status" style="width:14px; height:14px; color:#FF5F0A; border-width:2px;"></span>
                  </span>
                  <input type="text" id="loanSearchInput" class="form-control border-start-0 <?php echo $searchVal !== '' ? 'border-end-0' : ''; ?> shadow-none"
                         value="<?php echo htmlspecialchars($searchVal, ENT_QUOTES, 'UTF-8'); ?>"
                         placeholder="Cari nama, no. HP, ID..."
                         style="border-color:#D0D5DD; border-radius:<?php echo $searchVal !== '' ? '0' : '0 8px 8px 0'; ?>; font-size:12.5px; height:36px;" autocomplete="off">
                  <button type="button" id="loanSearchClear" class="btn bg-white border-start-0 shadow-none <?php echo $searchVal !== '' ? '' : 'd-none'; ?>"
                          title="Hapus pencarian"
                          style="border-color:#D0D5DD; border-radius:0 8px 8px 0; color:#98A2B3; padding:0 10px; height:36px;">
                    <i class="fe fe-x" style="font-size:13px;"></i>
                  </button>
                </div>
              </div>

            </div>

            <!-- TABLE CONTENT -->
            <div class="table-responsive m-0">
              <table class="tbl-enterprise">
                <thead>
                  <tr>
                    <th style="width:50px;" class="text-center">No</th>
                    <?php if (!$isPayment): ?>
                      <th style="width:170px;">Tanggal Pengajuan</th>
                    <?php endif; ?>
                    <th style="width:260px;">Nama Anggota</th>
                    <?php if (!$isPayment && $type === 'kredit'): ?>
                      <th style="width:240px;">Barang & Harga</th>
                      <th style="width:160px;" class="text-end">Pokok Pinjaman</th>
                      <th style="width:150px;" class="text-center">Tenor & Cicilan</th>
                    <?php elseif (!$isPayment): ?>
                      <th style="width:180px;" class="text-end">Jumlah Pinjaman</th>
                      <th style="width:160px;" class="text-center">Tenor & Angsuran</th>
                    <?php else: ?>
                      <th style="width:160px;" class="text-end">Jumlah Cicilan</th>
                      <th style="width:140px;" class="text-center">Jatuh Tempo</th>
                      <th style="width:280px;">Keterangan & Metode</th>
                    <?php endif; ?>
                    <th style="width:130px;" class="text-center">Status</th>
                    <th style="width:180px;" class="text-center">Aksi</th>
                  </tr>
                </thead>
                <tbody id="approvalTableBody" style="transition: opacity 0.15s ease;">
                  <?php if (empty($rowsData)): ?>
                    <tr>
                      <td colspan="8" class="text-center py-5 text-muted">
                        <div class="d-inline-flex align-items-center justify-content-center mb-3" style="width:52px; height:52px; border-radius:14px; background:#F9FAFB; border:1px solid #EAECF0; color:#98A2B3;">
                          <i class="fe <?php echo $isPayment ? 'fe-credit-card' : 'fe-inbox'; ?>" style="font-size:22px;"></i>
                        </div>
                        <div style="font-weight:600; color:#344054; font-size:13.5px;">
                          <?php echo $isPayment ? 'Tidak ada data pembayaran pinjaman' : 'Tidak ada data pengajuan pinjaman'; ?>
                        </div>
                        <div style="font-size:12px; color:#667085; margin-top:2px;">
                          <?php echo ($searchVal !== '' || $statusFilter !== 'all') ? 'Coba sesuaikan kata kunci pencarian atau status filter Anda.' : 'Belum ada data yang tercatat pada kategori ini saat ini.'; ?>
                        </div>
                      </td>
                    </tr>
                  <?php else: ?>
                    <?php
                    $seq = $offset + 1;
                    foreach ($rowsData as $r):
                      $id = intval($r['id'] ?? 0);
                      $userId = intval($r['id_pengguna'] ?? 0);

                      // Tanggal Pengajuan
                      $rawDate = $r['created_at'] ?? $r['tanggal_pengajuan'] ?? $r['date'] ?? null;
                      $dateFmt = formatIndoDateSafe($rawDate, true);

                      // User Info
                      $namaAnggota = trim($r['nama_lengkap'] ?? $r['nama_anggota'] ?? $r['name'] ?? $r['nama'] ?? '');
                      if ($namaAnggota === '' || $namaAnggota === '-') $namaAnggota = 'Anggota #' . $userId;
                      $initial = strtoupper(substr($namaAnggota, 0, 1));
                      if ($initial === '') $initial = 'A';

                      $rawPhone = trim((string)($r['no_hp'] ?? ''));
                      if (strncmp($rawPhone, '62', 2) === 0) $rawPhone = '0' . substr($rawPhone, 2);
                      $phoneDisplay = $rawPhone !== '' ? $rawPhone : 'Tidak ada no. HP';
                      $phoneClean = preg_replace('/\D/', '', $rawPhone);

                      // Foto Profil HMAC
                      $fotoUrl = getUserPhotoUrl($userId, $r['foto_profil'] ?? null);

                      // Status Badge
                      $rawStatus = strtolower(trim((string)($r['status'] ?? 'pending')));
                      if ($rawStatus === '' || $rawStatus === 'proses' || $rawStatus === 'menunggu') $rawStatus = 'pending';

                      $statusClass = 'status-pending';
                      $statusLabel = 'Menunggu';
                      if (in_array($rawStatus, ['approved', 'disetujui', 'paid', 'lunas', 'dibayar', 'success', 'berhasil'], true)) {
                          $statusClass = 'status-approved';
                          $statusLabel = $isPayment ? 'Dibayar' : 'Disetujui';
                      } elseif (in_array($rawStatus, ['rejected', 'ditolak'], true)) {
                          $statusClass = 'status-rejected';
                          $statusLabel = 'Ditolak';
                      }

                      // Pinjaman Biasa Data
                      $jumlahPinjaman = floatval($r['jumlah_pinjaman'] ?? $r['jumlah'] ?? $r['nominal'] ?? 0);
                      $tenorBulan = intval($r['tenor'] ?? 0);
                      $cicilanPerBulan = floatval($r['cicilan_per_bulan'] ?? ($tenorBulan > 0 ? ($jumlahPinjaman / $tenorBulan) : 0));

                      // Pinjaman Kredit Data
                      $namaBarang = trim($r['nama_barang'] ?? '-');
                      $hargaBarang = floatval($r['harga'] ?? 0);
                      $dpBarang = floatval($r['dp'] ?? 0);
                      $pokokKredit = floatval($r['pokok'] ?? ($hargaBarang - $dpBarang));
                      $fotoBarangDb = $r['foto_barang'] ?? '';
                      $fotoBarangUrl = '';
                      if (!empty($fotoBarangDb) && strpos($fotoBarangDb, '/') === false && strpos($fotoBarangDb, '\\') === false && strpos($fotoBarangDb, 'http') !== 0) {
                          $fotoBarangUrl = '../pinjaman_kredit/foto_barang_image.php?id=' . urlencode($id);
                      }

                      // Pembayaran Data
                      $jumlahCicilan = floatval($r['amount'] ?? $r['jumlah_cicilan'] ?? 0);
                      $tglJatuhTempo = formatIndoDateSafe($r['tanggal_jatuh_tempo'] ?? $r['date'] ?? null, false);
                      $keteranganPay = $r['keterangan_clean'] ?? formatCleanKeteranganPay($r['keterangan'] ?? '');
                    ?>
                    <tr>
                      <!-- Col 0: No -->
                      <td class="text-center" style="color:#667085; font-size:13px; font-weight:500;">
                        <?php echo $seq++; ?>
                      </td>

                      <?php if (!$isPayment): ?>
                      <!-- Col 1: Tanggal Pengajuan -->
                      <td style="font-size:12.5px; color:#475467; font-weight:500; white-space:nowrap;">
                        <?php echo $dateFmt; ?>
                      </td>
                      <?php endif; ?>

                      <!-- Nama Anggota (Orange Avatar / Real Photo + WhatsApp) -->
                      <td>
                        <div class="sp-user-cell">
                          <?php if ($fotoUrl): ?>
                            <div style="flex-shrink:0;">
                              <img src="<?php echo htmlspecialchars($fotoUrl, ENT_QUOTES, 'UTF-8'); ?>"
                                   alt="<?php echo htmlspecialchars($namaAnggota, ENT_QUOTES, 'UTF-8'); ?>"
                                   class="sp-avatar-img"
                                   onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                              <div class="sp-avatar-circle" style="display:none;">
                                <?php echo htmlspecialchars($initial, ENT_QUOTES, 'UTF-8'); ?>
                              </div>
                            </div>
                          <?php else: ?>
                            <div class="sp-avatar-circle">
                              <?php echo htmlspecialchars($initial, ENT_QUOTES, 'UTF-8'); ?>
                            </div>
                          <?php endif; ?>

                          <div>
                            <div class="sp-user-name">
                              <?php echo htmlspecialchars($namaAnggota, ENT_QUOTES, 'UTF-8'); ?>
                            </div>
                            <?php if ($phoneClean): ?>
                              <a href="https://wa.me/<?php echo (strpos($phoneClean, '0') === 0 ? '62' . substr($phoneClean, 1) : $phoneClean); ?>"
                                 target="_blank" class="sp-user-phone" title="Hubungi via WhatsApp">
                                <i class="fa-brands fa-whatsapp" style="color:#12B76A; font-size:12px;"></i>
                                <?php echo htmlspecialchars($phoneDisplay, ENT_QUOTES, 'UTF-8'); ?>
                              </a>
                            <?php else: ?>
                              <span class="sp-user-phone">
                                <i class="fa-solid fa-phone" style="font-size:10px; color:#98A2B3;"></i>
                                <?php echo htmlspecialchars($phoneDisplay, ENT_QUOTES, 'UTF-8'); ?>
                              </span>
                            <?php endif; ?>
                          </div>
                        </div>
                      </td>

                      <!-- Mode Specific Columns -->
                      <?php if (!$isPayment && $type === 'kredit'): ?>
                        <!-- Barang & Harga + Thumbnail -->
                        <td>
                          <div class="kredit-item-cell">
                            <?php if ($fotoBarangUrl !== ''): ?>
                              <img src="<?php echo htmlspecialchars($fotoBarangUrl, ENT_QUOTES, 'UTF-8'); ?>"
                                   alt="<?php echo htmlspecialchars($namaBarang, ENT_QUOTES, 'UTF-8'); ?>"
                                   class="kredit-thumb"
                                   onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                              <div class="kredit-thumb-placeholder" style="display:none;">
                                <i class="fe fe-package"></i>
                              </div>
                            <?php else: ?>
                              <div class="kredit-thumb-placeholder">
                                <i class="fe fe-package"></i>
                              </div>
                            <?php endif; ?>
                            <div>
                              <div style="font-weight:600; color:#101828; font-size:13px;">
                                <?php echo htmlspecialchars($namaBarang, ENT_QUOTES, 'UTF-8'); ?>
                              </div>
                              <div style="font-size:11.5px; color:#667085;">
                                Harga: Rp <?php echo number_format($hargaBarang, 0, ',', '.'); ?> &bull; DP: Rp <?php echo number_format($dpBarang, 0, ',', '.'); ?>
                              </div>
                            </div>
                          </div>
                        </td>

                        <!-- Pokok Pinjaman -->
                        <td class="text-end" style="font-weight:700; color:#101828; font-size:13.5px; white-space:nowrap;">
                          Rp <?php echo number_format($pokokKredit, 0, ',', '.'); ?>
                        </td>

                        <!-- Tenor & Cicilan -->
                        <td class="text-center" style="white-space:nowrap;">
                          <span style="font-weight:600; color:#344054; font-size:12.5px;">
                            <?php echo $tenorBulan; ?> Bulan
                          </span>
                          <div style="font-size:11px; color:#667085;">
                            Rp <?php echo number_format($cicilanPerBulan, 0, ',', '.'); ?> / bln
                          </div>
                        </td>

                      <?php elseif (!$isPayment): ?>
                        <!-- Jumlah Pinjaman Tunai -->
                        <td class="text-end" style="font-weight:700; color:#101828; font-size:14px; white-space:nowrap;">
                          Rp <?php echo number_format($jumlahPinjaman, 0, ',', '.'); ?>
                        </td>

                        <!-- Tenor & Angsuran -->
                        <td class="text-center" style="white-space:nowrap;">
                          <span style="font-weight:600; color:#344054; font-size:12.5px;">
                            <?php echo $tenorBulan; ?> Bulan
                          </span>
                          <?php if ($cicilanPerBulan > 0): ?>
                            <div style="font-size:11px; color:#667085;">
                              ~Rp <?php echo number_format($cicilanPerBulan, 0, ',', '.'); ?> / bln
                            </div>
                          <?php endif; ?>
                        </td>

                      <?php else: ?>
                        <!-- Pembayaran Pinjaman: Jumlah Cicilan -->
                        <td class="text-end" style="font-weight:700; color:#101828; font-size:13.5px; white-space:nowrap;">
                          Rp <?php echo number_format($jumlahCicilan, 0, ',', '.'); ?>
                        </td>

                        <!-- Jatuh Tempo -->
                        <td class="text-center" style="font-size:12px; color:#344054; white-space:nowrap;">
                          <?php echo $tglJatuhTempo; ?>
                        </td>

                        <!-- Keterangan & Metode -->
                        <td style="font-size:12.5px; color:#475467; max-width:280px;">
                          <?php echo htmlspecialchars($keteranganPay, ENT_QUOTES, 'UTF-8'); ?>
                        </td>
                      <?php endif; ?>

                      <!-- Col Status Badge -->
                      <td class="text-center" style="white-space:nowrap;">
                        <span class="badge-status-pill <?php echo $statusClass; ?>">
                          <?php if ($rawStatus === 'pending'): ?>
                            <span class="status-dot-pulse"></span>
                          <?php else: ?>
                            <span style="width:6px; height:6px; border-radius:50%; background:currentColor; display:inline-block;"></span>
                          <?php endif; ?>
                          <?php echo $statusLabel; ?>
                        </span>
                      </td>

                      <!-- Col Aksi -->
                      <td class="text-center" style="white-space:nowrap;">
                        <div class="d-flex align-items-center justify-content-center gap-1">
                          <?php if (!$isPayment): ?>
                            <button type="button" class="btn-act btn-act-detail btn-open-detail"
                                    data-id="<?php echo $id; ?>"
                                    data-type="<?php echo $type; ?>" title="Lihat Detail Pengajuan">
                              <i class="fa-regular fa-file-lines"></i> Detail
                            </button>

                            <?php if ($rawStatus === 'pending'): ?>
                              <button type="button" class="btn-act btn-act-approve btn-open-approve"
                                      data-id="<?php echo $id; ?>"
                                      data-type="<?php echo $type; ?>"
                                      data-nama="<?php echo htmlspecialchars($namaAnggota, ENT_QUOTES, 'UTF-8'); ?>"
                                      data-nominal="<?php echo ($type === 'kredit' ? $pokokKredit : $jumlahPinjaman); ?>"
                                      data-tenor="<?php echo $tenorBulan; ?>"
                                      title="Setujui Pinjaman">
                                <i class="fa-solid fa-check"></i> Setuju
                              </button>

                              <button type="button" class="btn-act btn-act-reject btn-open-reject"
                                      data-id="<?php echo $id; ?>"
                                      data-type="<?php echo $type; ?>"
                                      data-nama="<?php echo htmlspecialchars($namaAnggota, ENT_QUOTES, 'UTF-8'); ?>"
                                      title="Tolak Pengajuan">
                                <i class="fa-solid fa-xmark"></i> Tolak
                              </button>
                            <?php endif; ?>

                          <?php else: ?>
                            <!-- Mode Pembayaran Aksi -->
                            <?php if ($rawStatus === 'pending'): ?>
                              <button type="button" class="btn-act btn-act-approve btn-pay-approve"
                                      data-id="<?php echo $id; ?>"
                                      data-nama="<?php echo htmlspecialchars($namaAnggota, ENT_QUOTES, 'UTF-8'); ?>"
                                      data-nominal="<?php echo $jumlahCicilan; ?>" title="Setujui Pembayaran Kas">
                                <i class="fa-solid fa-check"></i> Terima Kas
                              </button>
                              <button type="button" class="btn-act btn-act-reject btn-pay-reject"
                                      data-id="<?php echo $id; ?>"
                                      data-nama="<?php echo htmlspecialchars($namaAnggota, ENT_QUOTES, 'UTF-8'); ?>"
                                      title="Tolak Pembayaran">
                                <i class="fa-solid fa-xmark"></i> Tolak
                              </button>
                            <?php else: ?>
                              <span class="text-muted small">—</span>
                            <?php endif; ?>
                          <?php endif; ?>
                        </div>
                      </td>

                    </tr>
                    <?php endforeach; ?>
                  <?php endif; ?>
                </tbody>
              </table>
            </div>

            <!-- 5. FOOTER: INDONESIAN MODERN PAGINATION BAR -->
            <div id="approvalPaginationFooter" class="d-flex justify-content-between align-items-center p-3 border-top flex-wrap gap-2" style="border-color:#EAECF0 !important; background:#FFFFFF; font-size:13px; color:#475467;">

              <!-- Info Data Terpilih -->
              <div>
                Menampilkan <strong style="color:#101828;"><?php echo $startDisplay; ?></strong> &ndash; <strong style="color:#101828;"><?php echo $endDisplay; ?></strong> dari <strong style="color:#101828;"><?php echo number_format($totalFiltered, 0, ',', '.'); ?></strong> <?php echo $isPayment ? 'transaksi' : 'pengajuan'; ?>
              </div>

              <!-- Pagination Controls -->
              <?php if ($totalPages > 1): ?>
                <?php
                  $pageQuery = $_GET;
                  unset($pageQuery['page']);
                  $baseUrl = '?' . http_build_query($pageQuery);
                ?>
                <nav aria-label="Navigasi Halaman">
                  <ul class="pagination pagination-sm m-0 gap-1">

                    <!-- Tombol Sebelumnya -->
                    <li class="page-item <?php echo ($page <= 1) ? 'disabled' : ''; ?>">
                      <a class="page-link shadow-none" href="<?php echo $baseUrl . '&page=' . ($page - 1); ?>"
                         style="border-radius:6px; border:1px solid #D0D5DD; color:<?php echo ($page <= 1) ? '#98A2B3' : '#344054'; ?>; font-weight:600; padding:5px 12px;">
                        Sebelumnya
                      </a>
                    </li>

                    <!-- Nomor Halaman -->
                    <?php
                    $range = 2;
                    $startP = max(1, $page - $range);
                    $endP = min($totalPages, $page + $range);

                    if ($startP > 1) {
                        echo '<li class="page-item"><a class="page-link shadow-none" href="' . $baseUrl . '&page=1" style="border-radius:6px; border:1px solid #D0D5DD; color:#344054; padding:5px 10px;">1</a></li>';
                        if ($startP > 2) echo '<li class="page-item disabled"><span class="page-link border-0" style="color:#98A2B3;">...</span></li>';
                    }

                    for ($p = $startP; $p <= $endP; $p++) {
                        $isActive = ($p === $page);
                        $bgStyle = $isActive ? 'background-color:#FF5F0A; border-color:#FF5F0A; color:#FFFFFF;' : 'border-color:#D0D5DD; color:#344054; background-color:#FFFFFF;';
                        echo '<li class="page-item ' . ($isActive ? 'active' : '') . '">';
                        echo '<a class="page-link shadow-none" href="' . $baseUrl . '&page=' . $p . '" style="border-radius:6px; font-weight:600; padding:5px 10px; ' . $bgStyle . '">' . $p . '</a>';
                        echo '</li>';
                    }

                    if ($endP < $totalPages) {
                        if ($endP < $totalPages - 1) echo '<li class="page-item disabled"><span class="page-link border-0" style="color:#98A2B3;">...</span></li>';
                        echo '<li class="page-item"><a class="page-link shadow-none" href="' . $baseUrl . '&page=' . $totalPages . '" style="border-radius:6px; border:1px solid #D0D5DD; color:#344054; padding:5px 10px;">' . $totalPages . '</a></li>';
                    }
                    ?>

                    <!-- Tombol Selanjutnya -->
                    <li class="page-item <?php echo ($page >= $totalPages) ? 'disabled' : ''; ?>">
                      <a class="page-link shadow-none" href="<?php echo $baseUrl . '&page=' . ($page + 1); ?>"
                         style="border-radius:6px; border:1px solid #D0D5DD; color:<?php echo ($page >= $totalPages) ? '#98A2B3' : '#344054'; ?>; font-weight:600; padding:5px 12px;">
                        Selanjutnya
                      </a>
                    </li>

                  </ul>
                </nav>
              <?php endif; ?>

            </div>

          </div>

        </main>

      </div>
    </div>

    <!-- ========================================================================
         MODALS FINTECH ENTERPRISE
         ======================================================================== -->

    <!-- 1. Detail Modal -->
    <div class="modal fade modal-modern" id="detailModal" tabindex="-1" aria-hidden="true">
      <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
          <div class="modal-header d-flex justify-content-between align-items-center">
            <h5 class="modal-title d-flex align-items-center gap-2">
              <i class="fa-regular fa-file-lines" style="color:#FF5F0A;"></i> Detail Pengajuan Pinjaman
            </h5>
            <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal" aria-label="Tutup"></button>
          </div>
          <div class="modal-body p-4" id="detailModalBody">
            <div class="text-center py-5">
              <div class="spinner-border text-primary" role="status" style="color:#FF5F0A !important;">
                <span class="visually-hidden">Memuat...</span>
              </div>
              <div class="mt-2 text-muted small">Memuat detail pengajuan...</div>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-white btn-sm px-3" data-bs-dismiss="modal">
              Tutup
            </button>
          </div>
        </div>
      </div>
    </div>

    <!-- 2. Konfirmasi Persetujuan Modal -->
    <div class="modal fade modal-modern" id="confirmApproveModal" tabindex="-1" aria-hidden="true">
      <div class="modal-dialog modal-md modal-dialog-centered">
        <div class="modal-content">
          <div class="modal-header">
            <h5 class="modal-title d-flex align-items-center gap-2 text-success">
              <i class="fa-solid fa-circle-check"></i> Konfirmasi Persetujuan Pinjaman
            </h5>
            <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal" aria-label="Tutup"></button>
          </div>
          <div class="modal-body">
            <p class="mb-3" style="color:#344054; font-size:13.5px; line-height:1.5;">
              Apakah Anda yakin ingin <strong class="text-success">menyetujui</strong> pengajuan pinjaman untuk anggota berikut?
            </p>
            <div class="p-3 rounded-3 mb-2" style="background:#F9FAFB; border:1px solid #EAECF0;">
              <div class="d-flex justify-content-between mb-1" style="font-size:12.5px;">
                <span class="text-muted">Nama Anggota:</span>
                <strong id="approveMemberName" style="color:#101828;">-</strong>
              </div>
              <div class="d-flex justify-content-between mb-1" style="font-size:12.5px;">
                <span class="text-muted">Nominal Pinjaman:</span>
                <strong id="approveLoanAmount" style="color:#027A48;">Rp 0</strong>
              </div>
              <div class="d-flex justify-content-between" style="font-size:12.5px;">
                <span class="text-muted">Tenor Angsuran:</span>
                <strong id="approveLoanTenor" style="color:#344054;">-</strong>
              </div>
            </div>
            <div class="alert alert-info py-2 px-3 mb-0 mt-3" style="font-size:12px; background:#EFF8FF; border-color:#B2DDFF; color:#175CD3;">
              <i class="fa-solid fa-circle-info me-1"></i> Setelah disetujui, dana dan jadwal cicilan akan otomatis aktif di sistem.
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-white btn-sm px-3" data-bs-dismiss="modal">
              Batal
            </button>
            <button type="button" class="btn btn-success btn-sm px-4" id="confirmApproveBtn" style="border-radius:8px; font-weight:600; background-color:#027A48; border-color:#027A48;">
              <i class="fa-solid fa-check me-1"></i> Ya, Setujui Pinjaman
            </button>
          </div>
        </div>
      </div>
    </div>

    <!-- 3. Konfirmasi Penolakan Modal -->
    <div class="modal fade modal-modern" id="confirmRejectModal" tabindex="-1" aria-hidden="true">
      <div class="modal-dialog modal-md modal-dialog-centered">
        <div class="modal-content">
          <div class="modal-header">
            <h5 class="modal-title d-flex align-items-center gap-2 text-danger">
              <i class="fa-solid fa-circle-xmark"></i> Konfirmasi Penolakan Pinjaman
            </h5>
            <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal" aria-label="Tutup"></button>
          </div>
          <div class="modal-body">
            <p class="mb-2" style="color:#344054; font-size:13.5px;">
              Mohon berikan alasan penolakan pinjaman untuk anggota <strong id="rejectMemberName">-</strong>:
            </p>
            <div class="mb-3">
              <label for="rejectReason" class="form-label small fw-semibold" style="color:#344054;">
                Alasan Penolakan <span class="text-danger">*</span>
              </label>
              <textarea id="rejectReason" class="form-control shadow-none" rows="3"
                        placeholder="Contoh: Dokumen persyaratan belum lengkap atau riwayat cicilan belum memenuhi kriteria..."
                        style="border:1px solid #D0D5DD; border-radius:8px; font-size:12.5px;"></textarea>
              <div id="rejectReasonFeedback" class="invalid-feedback d-none" style="font-size:11.5px;">
                Alasan penolakan wajib diisi agar anggota menerima penjelasan yang jelas.
              </div>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-white btn-sm px-3" data-bs-dismiss="modal">
              Batal
            </button>
            <button type="button" class="btn btn-danger btn-sm px-4" id="confirmRejectBtn" disabled style="border-radius:8px; font-weight:600; background-color:#D92D20; border-color:#D92D20;">
              <i class="fa-solid fa-xmark me-1"></i> Tolak Pengajuan
            </button>
          </div>
        </div>
      </div>
    </div>

    <!-- 4. Konfirmasi Penolakan Pembayaran Tunai Modal -->
    <div class="modal fade modal-modern" id="confirmCashRejectModal" tabindex="-1" aria-hidden="true">
      <div class="modal-dialog modal-md modal-dialog-centered">
        <div class="modal-content">
          <div class="modal-header">
            <h5 class="modal-title d-flex align-items-center gap-2 text-danger">
              <i class="fa-solid fa-circle-xmark"></i> Tolak Pembayaran Kas
            </h5>
            <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal" aria-label="Tutup"></button>
          </div>
          <div class="modal-body">
            <p class="mb-2" style="color:#344054; font-size:13.5px;">
              Apakah Anda yakin ingin menolak seluruh antrean pembayaran tunai untuk anggota <strong id="cashRejectMemberName">-</strong>?
            </p>
            <div class="mb-3">
              <label for="cashRejectReason" class="form-label small fw-semibold" style="color:#344054;">
                Alasan Penolakan <span class="text-danger">*</span>
              </label>
              <textarea id="cashRejectReason" class="form-control shadow-none" rows="3"
                        placeholder="Alasan penolakan pembayaran..."
                        style="border:1px solid #D0D5DD; border-radius:8px; font-size:12.5px;"></textarea>
              <div id="cashRejectFeedback" class="invalid-feedback d-none" style="font-size:11.5px;">
                Alasan penolakan pembayaran wajib diisi.
              </div>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-white btn-sm px-3" data-bs-dismiss="modal">
              Batal
            </button>
            <button type="button" class="btn btn-danger btn-sm px-4" id="confirmCashRejectBtn" style="border-radius:8px; font-weight:600; background-color:#D92D20; border-color:#D92D20;">
              Tolak Pembayaran
            </button>
          </div>
        </div>
      </div>
    </div>

    <!-- 5. Manual Payment Modal (Untuk Pembayaran Kas) -->
    <div class="modal fade modal-modern" id="manualPaymentModal" tabindex="-1" aria-hidden="true">
      <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
          <div class="modal-header">
            <h5 class="modal-title d-flex align-items-center gap-2">
              <i class="fa-solid fa-hand-holding-dollar" style="color:#FF5F0A;"></i> Pembayaran Pinjaman Manual di Kantor
            </h5>
            <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal" aria-label="Tutup"></button>
          </div>
          <div class="modal-body">
            <div class="mb-3">
              <label class="form-label small fw-semibold" style="color:#344054;">Pilih Anggota Koperasi</label>
              <div class="input-group">
                <select id="manual_user_id" class="form-select custom-select-modern shadow-none">
                  <option value="">Memuat daftar pengguna...</option>
                </select>
                <button id="manual_search_btn" class="btn btn-white btn-sm px-3" disabled style="border-radius:0 8px 8px 0;">
                  <i class="fa-solid fa-magnifying-glass me-1"></i> Cari Cicilan
                </button>
              </div>
            </div>

            <div id="manual_results" class="mt-3">
              <div class="text-muted text-center py-4" style="background:#F9FAFB; border-radius:8px; border:1px dashed #EAECF0; font-size:12.5px;">
                Pilih anggota lalu klik <strong>Cari Cicilan</strong> untuk menampilkan daftar tagihan pinjaman yang belum lunas.
              </div>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-white btn-sm px-3" data-bs-dismiss="modal">
              Tutup
            </button>
            <button id="manual_mark_paid_btn" type="button" class="btn-sp-primary" disabled>
              <i class="fa-solid fa-check-double me-1"></i> Tandai Lunas Terpilih
            </button>
          </div>
        </div>
      </div>
    </div>

    <?php include "../dashboard/js.php"; ?>

    <script>
    // ========================================================================
    // LOGIKA FRONTEND & INTERAKSI PERSYARATAN FINTECH
    // Menggunakan path relatif agar kompatibel dengan root /gas_web/ maupun /gas/gas_web/
    // ========================================================================
    (function(){
      var apiFlutterBase = '../../../flutter_api';
      var apiKreditAction = '../../../api/pinjaman_kredit/admin_action.php';

      // Live Smooth AJAX Search, Status Tabs & Pagination (tanpa reload halaman / patah-patah)
      var searchInput = document.getElementById('loanSearchInput');
      var searchClear = document.getElementById('loanSearchClear');
      var searchIcon = document.getElementById('loanSearchIcon');
      var searchSpinner = document.getElementById('loanSearchSpinner');
      var activeFetchCtrl = null;
      var searchTimer = null;

      function syncClearButton() {
        if (!searchInput || !searchClear) return;
        var hasVal = searchInput.value.trim() !== '';
        if (hasVal) {
          searchClear.classList.remove('d-none');
          searchInput.classList.add('border-end-0');
          searchInput.style.borderRadius = '0';
        } else {
          searchClear.classList.add('d-none');
          searchInput.classList.remove('border-end-0');
          searchInput.style.borderRadius = '0 8px 8px 0';
        }
      }

      function setSearchingState(isLoading) {
        var tbody = document.getElementById('approvalTableBody');
        if (tbody) tbody.style.opacity = isLoading ? '0.55' : '1';
        if (searchIcon && searchSpinner) {
          if (isLoading) {
            searchIcon.classList.add('d-none');
            searchSpinner.classList.remove('d-none');
          } else {
            searchIcon.classList.remove('d-none');
            searchSpinner.classList.add('d-none');
          }
        }
      }

      function fetchAndSwapTable(targetUrl, pushState) {
        if (activeFetchCtrl) {
          try { activeFetchCtrl.abort(); } catch (e) {}
        }
        activeFetchCtrl = (typeof AbortController !== 'undefined') ? new AbortController() : null;
        setSearchingState(true);

        fetch(targetUrl, {
          method: 'GET',
          credentials: 'same-origin',
          headers: { 'X-Requested-With': 'XMLHttpRequest' },
          signal: activeFetchCtrl ? activeFetchCtrl.signal : undefined
        })
        .then(function(resp) {
          if (!resp.ok) throw new Error('HTTP ' + resp.status);
          return resp.text();
        })
        .then(function(html) {
          var parser = new DOMParser();
          var doc = parser.parseFromString(html, 'text/html');

          var newBody = doc.getElementById('approvalTableBody');
          var curBody = document.getElementById('approvalTableBody');
          if (newBody && curBody) curBody.innerHTML = newBody.innerHTML;

          var newFooter = doc.getElementById('approvalPaginationFooter');
          var curFooter = document.getElementById('approvalPaginationFooter');
          if (newFooter && curFooter) curFooter.innerHTML = newFooter.innerHTML;

          var newTabs = doc.getElementById('approvalStatusTabs');
          var curTabs = document.getElementById('approvalStatusTabs');
          if (newTabs && curTabs) curTabs.innerHTML = newTabs.innerHTML;

          if (pushState && window.history && window.history.replaceState) {
            window.history.replaceState(null, '', targetUrl);
          }
          setSearchingState(false);
        })
        .catch(function(err) {
          if (err && err.name === 'AbortError') return;
          setSearchingState(false);
          window.location.href = targetUrl;
        });
      }

      if (searchInput) {
        syncClearButton();
        searchInput.addEventListener('input', function() {
          syncClearButton();
          clearTimeout(searchTimer);
          searchTimer = setTimeout(function() {
            var val = searchInput.value.trim();
            var url = new URL(window.location.href);
            url.searchParams.set('page', '1');
            if (val !== '') {
              url.searchParams.set('search', val);
            } else {
              url.searchParams.delete('search');
            }
            fetchAndSwapTable(url.toString(), true);
          }, 350);
        });

        searchInput.addEventListener('keydown', function(e) {
          if (e.key === 'Enter') {
            e.preventDefault();
            clearTimeout(searchTimer);
            var val = searchInput.value.trim();
            var url = new URL(window.location.href);
            url.searchParams.set('page', '1');
            if (val !== '') {
              url.searchParams.set('search', val);
            } else {
              url.searchParams.delete('search');
            }
            fetchAndSwapTable(url.toString(), true);
          }
        });
      }

      if (searchClear) {
        searchClear.addEventListener('click', function() {
          if (!searchInput) return;
          clearTimeout(searchTimer);
          searchInput.value = '';
          syncClearButton();
          searchInput.focus();
          var url = new URL(window.location.href);
          url.searchParams.set('page', '1');
          url.searchParams.delete('search');
          fetchAndSwapTable(url.toString(), true);
        });
      }

      // Smooth AJAX untuk Status Tabs & Pagination tanpa refresh halaman penuh
      $(document).on('click', '#approvalStatusTabs a.status-tab-btn, #approvalPaginationFooter a.page-link', function(e) {
        var href = $(this).attr('href');
        if (!href || $(this).closest('.page-item').hasClass('disabled')) return;
        e.preventDefault();
        var url = new URL(href, window.location.href);
        fetchAndSwapTable(url.toString(), true);
      });

      // Top Refresh Button Handler
      $('#btnTopRefresh').on('click', function() {
        var $btn = $(this);
        var $icon = $('#topRefreshIcon');
        $btn.prop('disabled', true);
        $icon.addClass('spin-animation');
        setTimeout(function() {
          window.location.reload();
        }, 250);
      });

      function notifySuccessAndReload(title, msg) {
        if (typeof showAdminInfoDialog === 'function') {
          showAdminInfoDialog({ title: title, message: msg }).then(function(){
            window.location.reload();
          });
        } else {
          window.location.reload();
        }
      }

      function notifyError(title, msg) {
        if (typeof showAdminInfoDialog === 'function') {
          showAdminInfoDialog({ title: title, message: msg });
        } else {
          console.error(title, msg);
        }
      }

      var currentActionId = null;
      var currentActionType = 'biasa';
      var currentCashId = null;

      // 1. Detail Modal Loader
      $(document).on('click', '.btn-open-detail', function(e){
        e.preventDefault();
        var id = $(this).data('id');
        var type = $(this).data('type') || 'biasa';
        if (!id) return;

        var $body = $('#detailModalBody');
        $body.html('<div class="text-center py-5"><div class="spinner-border text-primary" role="status" style="color:#FF5F0A !important;"><span class="visually-hidden">Memuat...</span></div><div class="mt-2 text-muted small">Memuat detail pengajuan...</div></div>');

        var modal = new bootstrap.Modal(document.getElementById('detailModal'));
        modal.show();

        var detailUrl = (type === 'kredit') ? '../pinjaman_kredit/detail.php' : '../pinjaman_biasa/detail.php';
        $.ajax({
          url: detailUrl,
          method: 'GET',
          data: { id: id, ajax: 1 },
          dataType: 'html',
          timeout: 15000
        }).done(function(html){
          var lower = (html || '').toLowerCase();
          if (lower.indexOf('<!doctype') !== -1 || lower.indexOf('<html') !== -1) {
            $body.html('<div class="p-3 text-center"><div class="text-muted mb-3">Detail lengkap tersedia pada halaman khusus.</div><a href="'+detailUrl+'?id='+encodeURIComponent(id)+'" target="_blank" class="btn btn-sm btn-outline-primary">Buka di Tab Baru</a></div>');
            return;
          }
          $body.html(html);
        }).fail(function(){
          $body.html('<div class="alert alert-danger m-3">Gagal memuat detail pengajuan. Silakan periksa koneksi atau coba lagi.</div>');
        });
      });

      // 2. Approve Modal
      $(document).on('click', '.btn-open-approve', function(e){
        e.preventDefault();
        currentActionId = $(this).data('id');
        currentActionType = $(this).data('type') || 'biasa';
        var nama = $(this).data('nama') || '-';
        var nominal = parseFloat($(this).data('nominal') || 0);
        var tenor = parseInt($(this).data('tenor') || 0, 10);

        $('#approveMemberName').text(nama);
        $('#approveLoanAmount').text('Rp ' + nominal.toLocaleString('id-ID'));
        $('#approveLoanTenor').text(tenor > 0 ? (tenor + ' Bulan') : '-');
        new bootstrap.Modal(document.getElementById('confirmApproveModal')).show();
      });

      $('#confirmApproveBtn').on('click', function(){
        if (!currentActionId) return;
        var $btn = $(this).prop('disabled', true).text('Memproses...');

        var reqConfig = (currentActionType === 'kredit')
          ? {
              url: apiKreditAction,
              data: { id: currentActionId, action: 'approve', reason: '', note: '' }
            }
          : {
              url: 'approve_process.php',
              data: { id_pending: currentActionId, action: 'approve', table: 'pinjaman_biasa' }
            };

        $.ajax({
          url: reqConfig.url,
          method: 'POST',
          data: reqConfig.data,
          dataType: 'json',
          timeout: 15000
        }).done(function(res){
          var inst = bootstrap.Modal.getInstance(document.getElementById('confirmApproveModal'));
          if (inst) inst.hide();
          var ok = res && ((typeof res.status !== 'undefined') ? res.status : Boolean(res.success));
          if (ok) {
            notifySuccessAndReload('Persetujuan Berhasil', res.message || 'Pengajuan pinjaman berhasil disetujui.');
          } else {
            notifyError('Persetujuan Gagal', (res && res.message ? res.message : 'Gagal menyetujui pengajuan.'));
            $btn.prop('disabled', false).html('<i class="fa-solid fa-check me-1"></i> Ya, Setujui Pinjaman');
          }
        }).fail(function(){
          notifyError('Gangguan Layanan', 'Terjadi kesalahan saat menghubungi server.');
          $btn.prop('disabled', false).html('<i class="fa-solid fa-check me-1"></i> Ya, Setujui Pinjaman');
        });
      });

      // 3. Reject Modal with Mandatory Validation
      $(document).on('click', '.btn-open-reject', function(e){
        e.preventDefault();
        currentActionId = $(this).data('id');
        currentActionType = $(this).data('type') || 'biasa';
        var nama = $(this).data('nama') || '-';

        $('#rejectMemberName').text(nama);
        $('#rejectReason').val('').removeClass('is-invalid');
        $('#rejectReasonFeedback').addClass('d-none');
        $('#confirmRejectBtn').prop('disabled', true);

        new bootstrap.Modal(document.getElementById('confirmRejectModal')).show();
        setTimeout(function(){ $('#rejectReason').focus(); }, 250);
      });

      $('#rejectReason').on('input', function(){
        var val = $(this).val().trim();
        if (val.length > 0) {
          $(this).removeClass('is-invalid');
          $('#rejectReasonFeedback').addClass('d-none');
          $('#confirmRejectBtn').prop('disabled', false);
        } else {
          $('#confirmRejectBtn').prop('disabled', true);
        }
      });

      $('#confirmRejectBtn').on('click', function(){
        var reason = $('#rejectReason').val().trim();
        if (!reason) {
          $('#rejectReason').addClass('is-invalid');
          $('#rejectReasonFeedback').removeClass('d-none');
          return;
        }

        var $btn = $(this).prop('disabled', true).text('Memproses...');

        var reqConfig = (currentActionType === 'kredit')
          ? {
              url: apiKreditAction,
              data: { id: currentActionId, action: 'reject', reason: reason, note: '' }
            }
          : {
              url: 'approve_process.php',
              data: { id_pending: currentActionId, action: 'reject', reason: reason, table: 'pinjaman_biasa' }
            };

        $.ajax({
          url: reqConfig.url,
          method: 'POST',
          data: reqConfig.data,
          dataType: 'json',
          timeout: 15000
        }).done(function(res){
          var inst = bootstrap.Modal.getInstance(document.getElementById('confirmRejectModal'));
          if (inst) inst.hide();
          var ok = res && ((typeof res.status !== 'undefined') ? res.status : Boolean(res.success));
          if (ok) {
            notifySuccessAndReload('Penolakan Berhasil', res.message || 'Pengajuan pinjaman telah ditolak.');
          } else {
            notifyError('Penolakan Gagal', (res && res.message ? res.message : 'Gagal menolak pengajuan.'));
            $btn.prop('disabled', false).html('<i class="fa-solid fa-xmark me-1"></i> Tolak Pengajuan');
          }
        }).fail(function(){
          notifyError('Gangguan Layanan', 'Terjadi kesalahan saat menghubungi server.');
          $btn.prop('disabled', false).html('<i class="fa-solid fa-xmark me-1"></i> Tolak Pengajuan');
        });
      });

      // 4. Pembayaran Kas Approve & Reject Handlers
      $(document).on('click', '.btn-pay-approve', async function(e){
        e.preventDefault();
        var id = $(this).data('id');
        var nama = $(this).data('nama') || 'anggota ini';
        var nominal = parseFloat($(this).data('nominal') || 0);
        var $btn = $(this);

        var confirmed = (typeof showAdminConfirmationDialog === 'function')
          ? await showAdminConfirmationDialog({
              title: 'Konfirmasi Pembayaran Tunai',
              message: 'Apakah Anda yakin ingin menandai pembayaran kas sebesar Rp ' + nominal.toLocaleString('id-ID') + ' untuk ' + nama + ' sebagai lunas?',
              confirmText: 'Ya, Tandai Dibayar',
              cancelText: 'Batal',
              confirmButtonClass: 'btn-success'
            })
          : true;

        if (!confirmed) return;

        $btn.prop('disabled', true).text('Memproses...');
        $.ajax({
          url: apiFlutterBase + '/approve_cash_payment.php',
          method: 'POST',
          contentType: 'application/json',
          data: JSON.stringify({ cicilan_id: id }),
          dataType: 'json',
          timeout: 15000
        }).done(function(res){
          if (res && res.success) {
            notifySuccessAndReload('Pembayaran Berhasil', 'Pembayaran kas berhasil diverifikasi.');
          } else {
            notifyError('Pembayaran Gagal', (res && res.message ? res.message : 'Gagal memverifikasi kas.'));
            $btn.prop('disabled', false).html('<i class="fa-solid fa-check"></i> Terima Kas');
          }
        }).fail(function(){
          notifyError('Gangguan Layanan', 'Gagal menghubungi server.');
          $btn.prop('disabled', false).html('<i class="fa-solid fa-check"></i> Terima Kas');
        });
      });

      $(document).on('click', '.btn-pay-reject', function(e){
        e.preventDefault();
        currentCashId = $(this).data('id');
        $('#cashRejectMemberName').text($(this).data('nama') || 'ini');
        $('#cashRejectReason').val('').removeClass('is-invalid');
        $('#cashRejectFeedback').addClass('d-none');
        new bootstrap.Modal(document.getElementById('confirmCashRejectModal')).show();
        setTimeout(function(){ $('#cashRejectReason').focus(); }, 250);
      });

      $('#confirmCashRejectBtn').on('click', function(){
        var reason = $('#cashRejectReason').val().trim();
        if (!reason) {
          $('#cashRejectReason').addClass('is-invalid');
          $('#cashRejectFeedback').removeClass('d-none');
          return;
        }

        var $btn = $(this).prop('disabled', true).text('Memproses...');
        $.ajax({
          url: apiFlutterBase + '/reject_cash_payment.php',
          method: 'POST',
          contentType: 'application/json',
          data: JSON.stringify({ cicilan_id: currentCashId, rejection_reason: reason }),
          dataType: 'json',
          timeout: 15000
        }).done(function(res){
          var inst = bootstrap.Modal.getInstance(document.getElementById('confirmCashRejectModal'));
          if (inst) inst.hide();
          if (res && res.success) {
            notifySuccessAndReload('Penolakan Berhasil', 'Pembayaran kas telah ditolak.');
          } else {
            notifyError('Penolakan Gagal', (res && res.message ? res.message : 'Gagal menolak pembayaran.'));
            $btn.prop('disabled', false).text('Tolak Pembayaran');
          }
        }).fail(function(){
          notifyError('Gangguan Layanan', 'Gagal menghubungi server.');
          $btn.prop('disabled', false).text('Tolak Pembayaran');
        });
      });

      // 5. Manual Payment Modal Loader
      var selectedCicilanIds = new Set();

      $('#btn_setor_manual').on('click', function(e){
        e.preventDefault();
        selectedCicilanIds.clear();
        $('#manual_mark_paid_btn').prop('disabled', true);
        $('#manual_user_id').html('<option value="">Memuat pengguna aktif...</option>').prop('disabled', true);
        $('#manual_search_btn').prop('disabled', true);
        $('#manual_results').html('<div class="text-muted text-center py-4" style="background:#F9FAFB; border-radius:8px; border:1px dashed #EAECF0; font-size:12.5px;">Pilih anggota lalu klik <strong>Cari Cicilan</strong> untuk menampilkan daftar tagihan.</div>');

        new bootstrap.Modal(document.getElementById('manualPaymentModal')).show();

        $.ajax({
          url: apiFlutterBase + '/get_approved_users.php',
          method: 'GET',
          dataType: 'json',
          timeout: 15000
        }).done(function(res){
          if (res && res.success && res.data) {
            var opts = ['<option value="">-- Pilih Anggota --</option>'];
            res.data.forEach(function(u){
              opts.push('<option value="'+u.id_pengguna+'">'+u.name+' ('+u.id_pengguna+')</option>');
            });
            $('#manual_user_id').html(opts.join('')).prop('disabled', false);
            $('#manual_search_btn').prop('disabled', false);
          } else {
            $('#manual_user_id').html('<option value="">(Gagal memuat anggota)</option>');
          }
        }).fail(function(){
          $('#manual_user_id').html('<option value="">(Gagal koneksi server)</option>');
        });
      });

      function loadUserCicilan() {
        var uid = $('#manual_user_id').val();
        if (!uid) {
          notifyError('Pilih Anggota', 'Pilih anggota terlebih dahulu sebelum mencari tagihan.');
          return;
        }

        $('#manual_results').html('<div class="text-center py-4"><div class="spinner-border text-primary spinner-border-sm" role="status"></div> Sedang mencari cicilan...</div>');
        selectedCicilanIds.clear();
        $('#manual_mark_paid_btn').prop('disabled', true);

        $.ajax({
          url: apiFlutterBase + '/get_unpaid_cicilan_by_user.php',
          method: 'POST',
          contentType: 'application/json',
          data: JSON.stringify({ id_pengguna: uid }),
          dataType: 'json',
          timeout: 15000
        }).done(function(res){
          if (res && res.success && res.data && res.data.length > 0) {
            var h = '<div class="table-responsive m-0"><table class="table table-sm table-hover align-middle mb-0" style="font-size:12px;">'
                  + '<thead class="table-light"><tr><th class="text-center" style="width:36px;"></th><th class="text-center">No</th><th>Jumlah</th><th>Jatuh Tempo</th><th>Status</th><th>Keterangan</th></tr></thead><tbody>';
            res.data.forEach(function(c){
              var jml = parseFloat(c.jumlah_cicilan || 0);
              var rawKet = String(c.keterangan || '').replace(/\[[^\]]*\]/g, '').trim() || 'Cicilan Pinjaman';
              h += '<tr>'
                 + '<td class="text-center"><input type="checkbox" class="manual-chk" data-id="'+c.id+'"></td>'
                 + '<td class="text-center">'+(c.no_cicilan || '-')+'</td>'
                 + '<td class="fw-semibold">Rp '+jml.toLocaleString('id-ID')+'</td>'
                 + '<td>'+(c.tanggal_jatuh_tempo || '-')+'</td>'
                 + '<td><span class="badge bg-warning text-dark">'+(c.status || 'Menunggu')+'</span></td>'
                 + '<td class="text-muted small">'+ $('<div>').text(rawKet).html() +'</td>'
                 + '</tr>';
            });
            h += '</tbody></table></div>';
            $('#manual_results').html(h);
          } else {
            $('#manual_results').html('<div class="text-center py-4 text-muted" style="background:#F9FAFB; border-radius:8px; border:1px dashed #EAECF0;">Tidak ada tagihan cicilan berstatus pending / belum lunas untuk anggota ini.</div>');
          }
        }).fail(function(){
          $('#manual_results').html('<div class="alert alert-danger m-0">Gagal mengambil tagihan cicilan.</div>');
        });
      }

      $('#manual_search_btn').on('click', loadUserCicilan);
      $('#manual_user_id').on('change', function(){ if ($(this).val()) loadUserCicilan(); });

      $(document).on('change', '.manual-chk', function(){
        var id = $(this).data('id');
        if (this.checked) selectedCicilanIds.add(parseInt(id, 10));
        else selectedCicilanIds.delete(parseInt(id, 10));
        $('#manual_mark_paid_btn').prop('disabled', selectedCicilanIds.size === 0);
      });

      $('#manual_mark_paid_btn').on('click', async function(){
        if (selectedCicilanIds.size === 0) return;
        var confirmed = (typeof showAdminConfirmationDialog === 'function')
          ? await showAdminConfirmationDialog({
              title: 'Konfirmasi Pelunasan Manual',
              message: 'Apakah Anda yakin ingin menandai ' + selectedCicilanIds.size + ' cicilan terpilih sebagai lunas?',
              confirmText: 'Ya, Tandai Lunas',
              cancelText: 'Batal',
              confirmButtonClass: 'btn-success'
            })
          : true;
        if (!confirmed) return;

        var $btn = $(this).prop('disabled', true).text('Memproses...');
        var ids = Array.from(selectedCicilanIds);

        $.ajax({
          url: apiFlutterBase + '/manual_mark_paid.php',
          method: 'POST',
          contentType: 'application/json',
          data: JSON.stringify({ cicilan_ids: ids }),
          dataType: 'json',
          timeout: 20000
        }).done(function(res){
          $btn.prop('disabled', false).html('<i class="fa-solid fa-check-double me-1"></i> Tandai Lunas Terpilih');
          if (res && res.success) {
            var inst = bootstrap.Modal.getInstance(document.getElementById('manualPaymentModal'));
            if (inst) inst.hide();
            notifySuccessAndReload('Pelunasan Berhasil', 'Cicilan terpilih berhasil ditandai lunas.');
          } else {
            notifyError('Pelunasan Gagal', (res && res.message ? res.message : 'Gagal melunasi cicilan.'));
          }
        }).fail(function(){
          notifyError('Gangguan Layanan', 'Gagal menghubungi server.');
          $btn.prop('disabled', false).html('<i class="fa-solid fa-check-double me-1"></i> Tandai Lunas Terpilih');
        });
      });

    })();
    </script>

  </body>
</html>
