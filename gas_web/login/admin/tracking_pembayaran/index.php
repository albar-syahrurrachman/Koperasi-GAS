<?php
// ============================================================================
// TRACKING PEMBAYARAN PINJAMAN - ENTERPRISE FINTECH DASHBOARD
// Ultra-Clean Banking Standard (Stripe / Linear / Revolut)
// Konsisten dengan Simpanan Pokok, Simpanan Wajib, Pencairan Tabungan, & Approval
// ============================================================================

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

// Helper Format Tanggal Indonesia Aman
if (!function_exists('formatIndoDateSafe')) {
    function formatIndoDateSafe($datetimeStr, $withTime = false) {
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

// Helper Bersihkan Keterangan Internal Cicilan
if (!function_exists('formatCleanTrackingKeterangan')) {
    function formatCleanTrackingKeterangan($raw, $noCicilan = '') {
        $compact = trim(preg_replace('/\s+/', ' ', str_replace(["\r", "\n"], ' ', (string)$raw)));
        $base = '';
        if (preg_match('/Cicilan ke-\d+\s+dari\s+\d+/i', $compact, $m)) {
            $base = trim($m[0]);
        } else {
            $base = trim(preg_replace('/\[[^\]]*\]/', ' ', $compact));
            $base = trim(preg_replace('/\b\d{4}-\d{2}-\d{2}\s+\d{2}:\d{2}:\d{2}\b/', ' ', $base));
            $base = trim(preg_replace('/\s+/', ' ', $base));
        }
        if ($base === '') {
            $base = $noCicilan !== '' ? 'Cicilan ke-' . $noCicilan : 'Cicilan Pinjaman';
        }

        if (stripos($compact, '[CASH_PAID') !== false || stripos($compact, '[CASH_CONFIRMED') !== false || stripos($compact, '[MANUAL_PAID') !== false) {
            return $base . ' • Uang Tunai (Lunas)';
        }
        if (stripos($compact, '[CASH_REQUESTED') !== false) {
            return $base . ' • Menunggu Verifikasi Kas';
        }
        if (stripos($compact, 'saldo') !== false || stripos($compact, 'potong') !== false) {
            return $base . ' • Potong Saldo Tabungan';
        }
        return $base;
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
         TRACKING PEMBAYARAN PINJAMAN - ULTRA-CLEAN FINTECH ENTERPRISE
         Konsisten 100% dengan Simpanan Pokok, Simpanan Wajib, & Approval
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

      /* KPI Summary Cards */
      .tp-stat-card {
        background: #FFFFFF;
        border: 1px solid #EAECF0;
        border-radius: 12px;
        padding: 18px 20px;
        box-shadow: 0 1px 3px rgba(16,24,40,0.04);
        transition: all 0.2s ease;
        height: 100%;
      }
      .tp-stat-card:hover {
        box-shadow: 0 4px 12px rgba(16,24,40,0.06);
        transform: translateY(-1px);
      }
      .tp-stat-card.highlight-orange {
        background: linear-gradient(135deg, #FFFFFF 0%, #FFF9F5 100%);
        border: 1.5px solid #FFD6BA;
        border-left: 4px solid #FF5F0A !important;
      }

      /* Status Filter Tabs */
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

      /* Unified Table Card */
      .tp-table-card {
        background: #FFFFFF;
        border: 1px solid #EAECF0;
        border-radius: 12px;
        box-shadow: 0 1px 3px rgba(16,24,40,0.04);
        overflow: hidden;
      }

      /* Enterprise Table */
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

      /* Jenis Pinjaman Badge */
      .badge-loan-type {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 3px 9px;
        border-radius: 6px;
        font-size: 11.5px;
        font-weight: 600;
        white-space: nowrap;
      }
      .badge-loan-biasa {
        background: #EFF8FF;
        color: #175CD3;
        border: 1px solid #B2DDFF;
      }
      .badge-loan-kredit {
        background: #F4F3FF;
        color: #5925DC;
        border: 1px solid #D9D6FE;
      }

      /* Status Badges */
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
      .badge-status-pill.status-paid {
        background-color: #ECFDF3;
        color: #027A48;
        border: 1px solid #A6F4C5;
      }
      .badge-status-pill.status-overdue {
        background-color: #FEF3F2;
        color: #B42318;
        border: 1px solid #FECDCA;
      }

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

      /* White Button */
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
      .btn-act-wa {
        background: #ECFDF3;
        border-color: #A6F4C5;
        color: #027A48;
      }
      .btn-act-wa:hover {
        background: #D1FADF;
        border-color: #6CE9A6;
        color: #027A48;
      }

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
    include "../../koneksi/fungsi_indotgl.php";
    include "../../koneksi/fungsi_waktu.php";

    $todayStr = date('Y-m-d');

    // Filter Params
    $statusFilter = isset($_GET['status']) ? strtolower(trim($_GET['status'])) : 'all';
    if (!in_array($statusFilter, ['all', 'paid', 'pending', 'overdue'], true)) {
        $statusFilter = 'all';
    }

    $typeFilter = isset($_GET['type']) ? strtolower(trim($_GET['type'])) : 'all';
    if (!in_array($typeFilter, ['all', 'biasa', 'kredit'], true)) {
        $typeFilter = 'all';
    }

    $searchVal = isset($_GET['search']) ? trim($_GET['search']) : '';
    $page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
    $perPage = 10;

    // --------------------------------------------------------------------------
    // 1. KPI SUMMARY COUNTERS (LANGSUNG DARI DATABASE)
    // --------------------------------------------------------------------------
    $kpiTotal = 0;
    $kpiPaid = 0;
    $kpiPending = 0;
    $kpiOverdue = 0;
    $kpiPaidNominal = 0;
    $kpiOverdueNominal = 0;

    $hasTable = false;
    if (isset($con) && $con instanceof mysqli) {
        $chkTbl = @mysqli_query($con, "SHOW TABLES LIKE 'cicilan_pembayaran'");
        if ($chkTbl && mysqli_num_rows($chkTbl) > 0) {
            $hasTable = true;
            $qKpi = $con->query("SELECT
                COUNT(*) AS total_all,
                COALESCE(SUM(CASE WHEN LOWER(COALESCE(status, '')) IN ('paid','lunas','dibayar','approved','disetujui','success','berhasil') THEN 1 ELSE 0 END), 0) AS count_paid,
                COALESCE(SUM(CASE WHEN LOWER(COALESCE(status, '')) IN ('paid','lunas','dibayar','approved','disetujui','success','berhasil') THEN jumlah_cicilan ELSE 0 END), 0) AS nominal_paid,
                COALESCE(SUM(CASE WHEN (LOWER(COALESCE(status, '')) = 'overdue' OR (LOWER(COALESCE(status, '')) IN ('pending','menunggu','proses','') AND tanggal_jatuh_tempo IS NOT NULL AND DATE(tanggal_jatuh_tempo) < CURDATE())) THEN 1 ELSE 0 END), 0) AS count_overdue,
                COALESCE(SUM(CASE WHEN (LOWER(COALESCE(status, '')) = 'overdue' OR (LOWER(COALESCE(status, '')) IN ('pending','menunggu','proses','') AND tanggal_jatuh_tempo IS NOT NULL AND DATE(tanggal_jatuh_tempo) < CURDATE())) THEN jumlah_cicilan ELSE 0 END), 0) AS nominal_overdue,
                COALESCE(SUM(CASE WHEN LOWER(COALESCE(status, '')) IN ('pending','menunggu','proses','') AND (tanggal_jatuh_tempo IS NULL OR DATE(tanggal_jatuh_tempo) >= CURDATE()) THEN 1 ELSE 0 END), 0) AS count_pending
            FROM `cicilan_pembayaran`");

            if ($qKpi && ($rKpi = $qKpi->fetch_assoc())) {
                $kpiTotal = intval($rKpi['total_all'] ?? 0);
                $kpiPaid = intval($rKpi['count_paid'] ?? 0);
                $kpiPaidNominal = floatval($rKpi['nominal_paid'] ?? 0);
                $kpiOverdue = intval($rKpi['count_overdue'] ?? 0);
                $kpiOverdueNominal = floatval($rKpi['nominal_overdue'] ?? 0);
                $kpiPending = intval($rKpi['count_pending'] ?? 0);
                $qKpi->free();
            }
        }
    }

    // --------------------------------------------------------------------------
    // 2. SERVER-SIDE QUERY, SEARCH & PAGINATION
    // --------------------------------------------------------------------------
    $rowsData = [];
    $totalFiltered = 0;
    $offset = 0;

    if ($hasTable && isset($con) && $con instanceof mysqli) {
        $whereParts = [];

        if ($typeFilter === 'biasa' || $typeFilter === 'kredit') {
            $typeEsc = $con->real_escape_string($typeFilter);
            $whereParts[] = "LOWER(cp.pinjaman_type) = '{$typeEsc}'";
        }

        if ($statusFilter === 'paid') {
            $whereParts[] = "LOWER(COALESCE(cp.status, '')) IN ('paid','lunas','dibayar','approved','disetujui','success','berhasil')";
        } elseif ($statusFilter === 'overdue') {
            $whereParts[] = "(LOWER(COALESCE(cp.status, '')) = 'overdue' OR (LOWER(COALESCE(cp.status, '')) IN ('pending','menunggu','proses','') AND cp.tanggal_jatuh_tempo IS NOT NULL AND DATE(cp.tanggal_jatuh_tempo) < CURDATE()))";
        } elseif ($statusFilter === 'pending') {
            $whereParts[] = "(LOWER(COALESCE(cp.status, '')) IN ('pending','menunggu','proses','') AND (cp.tanggal_jatuh_tempo IS NULL OR DATE(cp.tanggal_jatuh_tempo) >= CURDATE()))";
        }

        if ($searchVal !== '') {
            $searchEsc = $con->real_escape_string($searchVal);
            $searchId = ctype_digit($searchVal) ? intval($searchVal) : -1;
            $whereParts[] = "(u.nama_lengkap LIKE '%{$searchEsc}%' OR u.no_hp LIKE '%{$searchEsc}%' OR CAST(cp.id_pengguna AS CHAR) LIKE '%{$searchEsc}%' OR cp.id = {$searchId})";
        }

        $whereSql = !empty($whereParts) ? "WHERE " . implode(' AND ', $whereParts) : "";
        $fromSql = "FROM cicilan_pembayaran cp LEFT JOIN pengguna u ON u.id = cp.id_pengguna";

        $countQ = $con->query("SELECT COUNT(*) AS total {$fromSql} {$whereSql}");
        if ($countQ && ($crow = $countQ->fetch_assoc())) {
            $totalFiltered = intval($crow['total'] ?? 0);
        }

        $totalPages = max(1, (int)ceil($totalFiltered / $perPage));
        if ($page > $totalPages && $totalFiltered > 0) $page = $totalPages;
        $offset = ($page - 1) * $perPage;

        $dataSql = "SELECT cp.*, u.nama_lengkap, u.no_hp, u.foto_profil
                    {$fromSql} {$whereSql}
                    ORDER BY cp.tanggal_jatuh_tempo ASC, cp.id ASC
                    LIMIT {$perPage} OFFSET {$offset}";
        $resData = $con->query($dataSql);
        if ($resData) {
            while ($r = $resData->fetch_assoc()) {
                $rowsData[] = $r;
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

          <!-- 1. TOP WELCOME BAR -->
          <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pb-3 mb-4 border-bottom" style="border-color:#EAECF0 !important;">
            <div>
              <h3 class="mb-1" style="font-weight:700; color:#101828; font-size:22px; letter-spacing:-0.4px;">
                Tracking Pembayaran Pinjaman
              </h3>
              <div class="d-flex align-items-center gap-2 flex-wrap" style="font-size:13px; color:#475467;">
                <span style="font-weight:600; color:#344054;"><?php echo $tanggalIndonesia; ?></span>
                <span style="color:#D0D5DD;">&bull;</span>
                <span>Monitoring jadwal angsuran, status pelunasan, dan pengingat jatuh tempo anggota</span>
              </div>
            </div>
            <div class="btn-toolbar mb-2 mb-md-0 d-flex gap-2">
              <button type="button" id="btnTopRefresh" class="btn btn-white btn-sm shadow-none" style="padding:7px 14px;">
                <i class="fe fe-rotate-cw" id="topRefreshIcon" style="font-size:13px;"></i> Refresh Data
              </button>
            </div>
          </div>

          <!-- 2. KPI SUMMARY CARDS -->
          <div class="row g-3 mb-4">
            <!-- KPI 1: Total Jadwal Cicilan -->
            <div class="col-6 col-md-3">
              <div class="tp-stat-card">
                <div class="d-flex align-items-center justify-content-between">
                  <span style="font-size:12px; font-weight:600; color:#475467; text-transform:uppercase; letter-spacing:0.5px;">
                    Total Jadwal Cicilan
                  </span>
                  <div style="width:34px; height:34px; border-radius:9px; background:#EFF8FF; color:#175CD3; border:1px solid #B2DDFF; display:flex; align-items:center; justify-content:center; font-size:13.5px;">
                    <i class="fa-solid fa-calendar-days"></i>
                  </div>
                </div>
                <div class="mt-2">
                  <h3 style="font-size:1.75rem; font-weight:700; color:#101828; margin:0;">
                    <?php echo number_format($kpiTotal, 0, ',', '.'); ?>
                  </h3>
                  <span style="font-size:11.5px; color:#667085;">Seluruh cicilan tercatat</span>
                </div>
              </div>
            </div>

            <!-- KPI 2: Menunggu Jatuh Tempo (Highlight Orange) -->
            <div class="col-6 col-md-3">
              <div class="tp-stat-card highlight-orange">
                <div class="d-flex align-items-center justify-content-between">
                  <span style="font-size:12px; font-weight:700; color:#B54708; text-transform:uppercase; letter-spacing:0.5px;">
                    Menunggu Tempo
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
                    <span class="status-dot-pulse"></span> Cicilan berjalan
                  </span>
                </div>
              </div>
            </div>

            <!-- KPI 3: Tunggakan / Terlambat -->
            <div class="col-6 col-md-3">
              <div class="tp-stat-card">
                <div class="d-flex align-items-center justify-content-between">
                  <span style="font-size:12px; font-weight:600; color:#B42318; text-transform:uppercase; letter-spacing:0.5px;">
                    Tunggakan
                  </span>
                  <div style="width:34px; height:34px; border-radius:9px; background:#FEF3F2; color:#B42318; border:1px solid #FECDCA; display:flex; align-items:center; justify-content:center; font-size:13.5px;">
                    <i class="fa-solid fa-triangle-exclamation"></i>
                  </div>
                </div>
                <div class="mt-2">
                  <h3 style="font-size:1.75rem; font-weight:700; color:#B42318; margin:0;">
                    <?php echo number_format($kpiOverdue, 0, ',', '.'); ?>
                  </h3>
                  <span style="font-size:11.5px; color:#B42318; font-weight:500;">
                    Rp <?php echo number_format($kpiOverdueNominal, 0, ',', '.'); ?> lewat tempo
                  </span>
                </div>
              </div>
            </div>

            <!-- KPI 4: Cicilan Lunas -->
            <div class="col-6 col-md-3">
              <div class="tp-stat-card">
                <div class="d-flex align-items-center justify-content-between">
                  <span style="font-size:12px; font-weight:600; color:#475467; text-transform:uppercase; letter-spacing:0.5px;">
                    Cicilan Lunas
                  </span>
                  <div style="width:34px; height:34px; border-radius:9px; background:#ECFDF3; color:#027A48; border:1px solid #A6F4C5; display:flex; align-items:center; justify-content:center; font-size:13.5px;">
                    <i class="fa-solid fa-circle-check"></i>
                  </div>
                </div>
                <div class="mt-2">
                  <h3 style="font-size:1.45rem; font-weight:700; color:#027A48; margin:0;">
                    Rp <?php echo number_format($kpiPaidNominal, 0, ',', '.'); ?>
                  </h3>
                  <span style="font-size:11.5px; color:#027A48; font-weight:500;">
                    <span style="width:6px; height:6px; border-radius:50%; background:#12B76A; display:inline-block;"></span> <?php echo number_format($kpiPaid, 0, ',', '.'); ?> cicilan terbayar
                  </span>
                </div>
              </div>
            </div>
          </div>

          <!-- 3. MAIN ENTERPRISE TABLE CARD -->
          <div class="tp-table-card">

            <!-- UNIFIED TOOLBAR: STATUS TABS + JENIS PINJAMAN + SEARCH BAR -->
            <div class="d-flex justify-content-between align-items-center p-3 border-bottom flex-wrap gap-3" style="border-color:#EAECF0 !important; background:#FFFFFF;">

              <!-- Left: Status Filter Tabs -->
              <div id="tpStatusTabs" class="d-flex align-items-center gap-1 p-1 rounded-3" style="background:#F2F4F7; overflow-x:auto; max-width:100%;">
                <a href="?status=all&type=<?php echo urlencode($typeFilter); ?><?php echo $searchVal !== '' ? '&search=' . urlencode($searchVal) : ''; ?>"
                   class="status-tab-btn <?php echo ($statusFilter === 'all') ? 'active' : ''; ?>">
                  Semua ( <?php echo $kpiTotal; ?> )
                </a>
                <a href="?status=paid&type=<?php echo urlencode($typeFilter); ?><?php echo $searchVal !== '' ? '&search=' . urlencode($searchVal) : ''; ?>"
                   class="status-tab-btn <?php echo ($statusFilter === 'paid') ? 'active' : ''; ?>">
                  Lunas ( <?php echo $kpiPaid; ?> )
                </a>
                <a href="?status=pending&type=<?php echo urlencode($typeFilter); ?><?php echo $searchVal !== '' ? '&search=' . urlencode($searchVal) : ''; ?>"
                   class="status-tab-btn <?php echo ($statusFilter === 'pending') ? 'active' : ''; ?>">
                  Menunggu ( <?php echo $kpiPending; ?> )
                </a>
                <a href="?status=overdue&type=<?php echo urlencode($typeFilter); ?><?php echo $searchVal !== '' ? '&search=' . urlencode($searchVal) : ''; ?>"
                   class="status-tab-btn <?php echo ($statusFilter === 'overdue') ? 'active' : ''; ?>">
                  Tunggakan ( <?php echo $kpiOverdue; ?> )
                </a>
              </div>

              <!-- Right Tools: Filter Jenis Pinjaman + Search Bar (Identik Simpanan Wajib) -->
              <div class="d-flex align-items-center gap-2 flex-wrap">
                <select id="tpFilterType" class="custom-select-modern shadow-none" style="min-width:160px;">
                  <option value="all" <?php echo ($typeFilter === 'all') ? 'selected' : ''; ?>>Semua Jenis Pinjaman</option>
                  <option value="biasa" <?php echo ($typeFilter === 'biasa') ? 'selected' : ''; ?>>Pinjaman Biasa</option>
                  <option value="kredit" <?php echo ($typeFilter === 'kredit') ? 'selected' : ''; ?>>Pinjaman Kredit</option>
                </select>

                <div class="search-wrapper" style="width:240px;">
                  <div class="input-group" style="height:36px;">
                    <span class="input-group-text bg-white border-end-0" style="border-color:#D0D5DD; border-radius:8px 0 0 8px; padding-left:11px; padding-right:8px; height:36px;">
                      <svg id="tpSearchIcon" xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none" stroke="#667085" stroke-width="2" viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                      <span id="tpSearchSpinner" class="spinner-border spinner-border-sm d-none" role="status" style="width:14px; height:14px; color:#FF5F0A; border-width:2px;"></span>
                    </span>
                    <input type="text" id="tpSearchInput" class="form-control border-start-0 shadow-none"
                           value="<?php echo htmlspecialchars($searchVal, ENT_QUOTES, 'UTF-8'); ?>"
                           placeholder="Cari nama, no. HP, ID..."
                           style="border-color:#D0D5DD; border-radius:0 8px 8px 0; font-size:12.5px; height:36px;" autocomplete="off">
                  </div>
                </div>
              </div>

            </div>

            <!-- TABLE CONTENT -->
            <div class="table-responsive m-0">
              <table class="tbl-enterprise">
                <thead>
                  <tr>
                    <th style="width:50px;" class="text-center">No</th>
                    <th style="width:250px;">Nama Anggota</th>
                    <th style="width:130px;" class="text-center">Jenis Pinjaman</th>
                    <th style="width:110px;" class="text-center">Cicilan Ke</th>
                    <th style="width:150px;" class="text-center">Jatuh Tempo</th>
                    <th style="width:150px;" class="text-end">Jumlah</th>
                    <th style="width:130px;" class="text-center">Status</th>
                    <th style="width:220px;">Keterangan</th>
                    <th style="width:160px;" class="text-center">Aksi</th>
                  </tr>
                </thead>
                <tbody id="tpTableBody" style="transition: opacity 0.15s ease;">
                  <?php if (empty($rowsData)): ?>
                    <tr>
                      <td colspan="9" class="text-center py-5 text-muted">
                        <div class="d-inline-flex align-items-center justify-content-center mb-3" style="width:52px; height:52px; border-radius:14px; background:#F9FAFB; border:1px solid #EAECF0; color:#98A2B3;">
                          <i class="fe fe-inbox" style="font-size:22px;"></i>
                        </div>
                        <div style="font-weight:600; color:#344054; font-size:13.5px;">
                          Tidak ada data tracking pembayaran
                        </div>
                        <div style="font-size:12px; color:#667085; margin-top:2px;">
                          <?php echo ($searchVal !== '' || $statusFilter !== 'all' || $typeFilter !== 'all') ? 'Coba sesuaikan kata kunci pencarian atau filter Anda.' : 'Belum ada jadwal cicilan pinjaman yang tercatat saat ini.'; ?>
                        </div>
                      </td>
                    </tr>
                  <?php else: ?>
                    <?php
                    $seq = $offset + 1;
                    foreach ($rowsData as $r):
                      $id = intval($r['id'] ?? 0);
                      $userId = intval($r['id_pengguna'] ?? 0);

                      $namaAnggota = trim($r['nama_lengkap'] ?? '');
                      if ($namaAnggota === '') $namaAnggota = 'Anggota #' . $userId;
                      $initial = strtoupper(substr($namaAnggota, 0, 1));
                      if ($initial === '') $initial = 'A';

                      $rawPhone = trim((string)($r['no_hp'] ?? ''));
                      if (strncmp($rawPhone, '62', 2) === 0) $rawPhone = '0' . substr($rawPhone, 2);
                      $phoneDisplay = $rawPhone !== '' ? $rawPhone : 'ID Akun #' . $userId;
                      $phoneClean = preg_replace('/\D/', '', $rawPhone);

                      $fotoUrl = getUserPhotoUrl($userId, $r['foto_profil'] ?? null);

                      $ptype = strtolower(trim($r['pinjaman_type'] ?? 'biasa'));
                      $isKredit = ($ptype === 'kredit');
                      $noCicilan = intval($r['no_cicilan'] ?? 0);
                      $jumlah = floatval($r['jumlah_cicilan'] ?? 0);

                      $rawDue = $r['tanggal_jatuh_tempo'] ?? null;
                      $dueDisplay = formatIndoDateSafe($rawDue, false);
                      $isPastDue = false;
                      if (!empty($rawDue) && $rawDue !== '0000-00-00') {
                          $dueDateOnly = date('Y-m-d', strtotime($rawDue));
                          if ($dueDateOnly < $todayStr) {
                              $isPastDue = true;
                          }
                      }

                      $rawStatus = strtolower(trim((string)($r['status'] ?? 'pending')));
                      if (in_array($rawStatus, ['paid', 'lunas', 'dibayar', 'approved', 'disetujui', 'success', 'berhasil'], true)) {
                          $statusClass = 'status-paid';
                          $statusLabel = 'Lunas';
                          $isDone = true;
                      } elseif ($rawStatus === 'overdue' || $isPastDue) {
                          $statusClass = 'status-overdue';
                          $statusLabel = 'Tunggakan';
                          $isDone = false;
                      } else {
                          $statusClass = 'status-pending';
                          $statusLabel = 'Menunggu';
                          $isDone = false;
                      }

                      $ketClean = formatCleanTrackingKeterangan($r['keterangan'] ?? '', $noCicilan);

                      $waMsg = rawurlencode("Halo {$namaAnggota}, pengingat dari Koperasi GAS untuk cicilan pinjaman ke-{$noCicilan} sebesar Rp " . number_format($jumlah, 0, ',', '.') . " dengan jatuh tempo {$dueDisplay}. Mohon segera melakukan pembayaran. Terima kasih.");
                      $waNumber = $phoneClean !== '' ? (strpos($phoneClean, '0') === 0 ? '62' . substr($phoneClean, 1) : $phoneClean) : '';
                    ?>
                    <tr>
                      <!-- No -->
                      <td class="text-center" style="color:#667085; font-size:13px; font-weight:500;">
                        <?php echo $seq++; ?>
                      </td>

                      <!-- Nama Anggota + Avatar Oranye / Foto Profil -->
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
                            <?php if ($waNumber !== ''): ?>
                              <a href="https://wa.me/<?php echo $waNumber; ?>" target="_blank" class="sp-user-phone" title="Buka WhatsApp Anggota">
                                <i class="fa-brands fa-whatsapp" style="color:#12B76A; font-size:12px;"></i>
                                <?php echo htmlspecialchars($phoneDisplay, ENT_QUOTES, 'UTF-8'); ?>
                              </a>
                            <?php else: ?>
                              <span class="sp-user-phone">
                                <i class="fa-regular fa-id-badge" style="font-size:11px; color:#98A2B3;"></i>
                                <?php echo htmlspecialchars($phoneDisplay, ENT_QUOTES, 'UTF-8'); ?>
                              </span>
                            <?php endif; ?>
                          </div>
                        </div>
                      </td>

                      <!-- Jenis Pinjaman -->
                      <td class="text-center">
                        <span class="badge-loan-type <?php echo $isKredit ? 'badge-loan-kredit' : 'badge-loan-biasa'; ?>">
                          <?php echo $isKredit ? 'Kredit' : 'Biasa'; ?>
                        </span>
                      </td>

                      <!-- Cicilan Ke -->
                      <td class="text-center" style="font-weight:600; color:#344054; font-size:13px;">
                        Ke-<?php echo $noCicilan; ?>
                      </td>

                      <!-- Jatuh Tempo -->
                      <td class="text-center" style="font-size:12.5px; color:<?php echo ($statusClass === 'status-overdue') ? '#B42318' : '#344054'; ?>; font-weight:<?php echo ($statusClass === 'status-overdue') ? '600' : '500'; ?>; white-space:nowrap;">
                        <?php echo $dueDisplay; ?>
                      </td>

                      <!-- Jumlah -->
                      <td class="text-end" style="font-weight:700; color:#101828; font-size:13.5px; white-space:nowrap;">
                        Rp <?php echo number_format($jumlah, 0, ',', '.'); ?>
                      </td>

                      <!-- Status -->
                      <td class="text-center" style="white-space:nowrap;">
                        <span class="badge-status-pill <?php echo $statusClass; ?>">
                          <?php if ($statusClass === 'status-pending'): ?>
                            <span class="status-dot-pulse"></span>
                          <?php else: ?>
                            <span style="width:6px; height:6px; border-radius:50%; background:currentColor; display:inline-block;"></span>
                          <?php endif; ?>
                          <?php echo $statusLabel; ?>
                        </span>
                      </td>

                      <!-- Keterangan -->
                      <td style="font-size:12.5px; color:#475467; max-width:240px;">
                        <?php echo htmlspecialchars($ketClean, ENT_QUOTES, 'UTF-8'); ?>
                      </td>

                      <!-- Aksi -->
                      <td class="text-center" style="white-space:nowrap;">
                        <div class="d-flex align-items-center justify-content-center gap-1">
                          <button type="button" class="btn-act btn-act-detail btn-tp-detail" data-id="<?php echo $id; ?>" title="Lihat Detail Cicilan">
                            <i class="fa-regular fa-file-lines"></i> Detail
                          </button>
                          <?php if (!$isDone && $waNumber !== ''): ?>
                            <a href="https://wa.me/<?php echo $waNumber; ?>?text=<?php echo $waMsg; ?>"
                               target="_blank" class="btn-act btn-act-wa" title="Kirim Pengingat WhatsApp">
                              <i class="fa-brands fa-whatsapp"></i> Ingatkan
                            </a>
                          <?php endif; ?>
                        </div>
                      </td>
                    </tr>
                    <?php endforeach; ?>
                  <?php endif; ?>
                </tbody>
              </table>
            </div>

            <!-- 4. FOOTER: INDONESIAN MODERN PAGINATION BAR -->
            <div id="tpPaginationFooter" class="d-flex justify-content-between align-items-center p-3 border-top flex-wrap gap-2" style="border-color:#EAECF0 !important; background:#FFFFFF; font-size:13px; color:#475467;">
              <div>
                Menampilkan <strong style="color:#101828;"><?php echo $startDisplay; ?></strong> &ndash; <strong style="color:#101828;"><?php echo $endDisplay; ?></strong> dari <strong style="color:#101828;"><?php echo number_format($totalFiltered, 0, ',', '.'); ?></strong> cicilan
              </div>

              <?php if ($totalPages > 1): ?>
                <?php
                  $pageQuery = $_GET;
                  unset($pageQuery['page']);
                  $sep = empty($pageQuery) ? '?' : '?' . http_build_query($pageQuery) . '&';
                ?>
                <nav aria-label="Navigasi Halaman">
                  <ul class="pagination pagination-sm m-0 gap-1">
                    <li class="page-item <?php echo ($page <= 1) ? 'disabled' : ''; ?>">
                      <a class="page-link shadow-none" href="<?php echo $sep . 'page=' . ($page - 1); ?>"
                         style="border-radius:6px; border:1px solid #D0D5DD; color:<?php echo ($page <= 1) ? '#98A2B3' : '#344054'; ?>; font-weight:600; padding:5px 12px;">
                        Sebelumnya
                      </a>
                    </li>

                    <?php
                    $range = 2;
                    $startP = max(1, $page - $range);
                    $endP = min($totalPages, $page + $range);

                    if ($startP > 1) {
                        echo '<li class="page-item"><a class="page-link shadow-none" href="' . $sep . 'page=1" style="border-radius:6px; border:1px solid #D0D5DD; color:#344054; padding:5px 10px;">1</a></li>';
                        if ($startP > 2) echo '<li class="page-item disabled"><span class="page-link border-0" style="color:#98A2B3;">...</span></li>';
                    }

                    for ($p = $startP; $p <= $endP; $p++) {
                        $isActive = ($p === $page);
                        $bgStyle = $isActive ? 'background-color:#FF5F0A; border-color:#FF5F0A; color:#FFFFFF;' : 'border-color:#D0D5DD; color:#344054; background-color:#FFFFFF;';
                        echo '<li class="page-item ' . ($isActive ? 'active' : '') . '">';
                        echo '<a class="page-link shadow-none" href="' . $sep . 'page=' . $p . '" style="border-radius:6px; font-weight:600; padding:5px 10px; ' . $bgStyle . '">' . $p . '</a>';
                        echo '</li>';
                    }

                    if ($endP < $totalPages) {
                        if ($endP < $totalPages - 1) echo '<li class="page-item disabled"><span class="page-link border-0" style="color:#98A2B3;">...</span></li>';
                        echo '<li class="page-item"><a class="page-link shadow-none" href="' . $sep . 'page=' . $totalPages . '" style="border-radius:6px; border:1px solid #D0D5DD; color:#344054; padding:5px 10px;">' . $totalPages . '</a></li>';
                    }
                    ?>

                    <li class="page-item <?php echo ($page >= $totalPages) ? 'disabled' : ''; ?>">
                      <a class="page-link shadow-none" href="<?php echo $sep . 'page=' . ($page + 1); ?>"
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

    <!-- MODAL DETAIL PEMBAYARAN FINTECH -->
    <div id="myModal" class="modal fade modal-modern" tabindex="-1" aria-hidden="true">
      <div class="modal-dialog modal-md modal-dialog-centered">
        <div class="modal-content">
          <div class="modal-header d-flex justify-content-between align-items-center">
            <h5 class="modal-title d-flex align-items-center gap-2">
              <i class="fa-regular fa-file-lines" style="color:#FF5F0A;"></i> Detail Cicilan Pinjaman
            </h5>
            <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal" aria-label="Tutup"></button>
          </div>
          <div class="modal-body">
            <div class="fetched-data text-center py-4 text-muted">Memuat detail...</div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-white btn-sm px-3" data-bs-dismiss="modal">Tutup</button>
          </div>
        </div>
      </div>
    </div>

    <?php include "../dashboard/js.php"; ?>

    <script>
    (function(){
      var searchInput = document.getElementById('tpSearchInput');
      var searchIcon = document.getElementById('tpSearchIcon');
      var searchSpinner = document.getElementById('tpSearchSpinner');
      var filterType = document.getElementById('tpFilterType');
      var activeFetchCtrl = null;
      var searchTimer = null;

      function setSearchingState(isLoading) {
        var tbody = document.getElementById('tpTableBody');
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

          var newBody = doc.getElementById('tpTableBody');
          var curBody = document.getElementById('tpTableBody');
          if (newBody && curBody) curBody.innerHTML = newBody.innerHTML;

          var newFooter = doc.getElementById('tpPaginationFooter');
          var curFooter = document.getElementById('tpPaginationFooter');
          if (newFooter && curFooter) curFooter.innerHTML = newFooter.innerHTML;

          var newTabs = doc.getElementById('tpStatusTabs');
          var curTabs = document.getElementById('tpStatusTabs');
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
        searchInput.addEventListener('input', function() {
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

      if (filterType) {
        filterType.addEventListener('change', function() {
          var url = new URL(window.location.href);
          url.searchParams.set('page', '1');
          url.searchParams.set('type', this.value || 'all');
          fetchAndSwapTable(url.toString(), true);
        });
      }

      $(document).on('click', '#tpStatusTabs a.status-tab-btn, #tpPaginationFooter a.page-link', function(e) {
        var href = $(this).attr('href');
        if (!href || $(this).closest('.page-item').hasClass('disabled')) return;
        e.preventDefault();
        var url = new URL(href, window.location.href);
        fetchAndSwapTable(url.toString(), true);
      });

      $('#btnTopRefresh').on('click', function() {
        var $btn = $(this);
        var $icon = $('#topRefreshIcon');
        $btn.prop('disabled', true);
        $icon.addClass('spin-animation');
        setTimeout(function() {
          window.location.reload();
        }, 250);
      });

      $(document).on('click', '.btn-tp-detail', function(e) {
        e.preventDefault();
        var id = $(this).data('id');
        if (!id) return;
        var $fetched = $('#myModal .fetched-data');
        $fetched.html('<div class="text-center py-4"><div class="spinner-border spinner-border-sm" style="color:#FF5F0A;"></div> Memuat detail...</div>');
        new bootstrap.Modal(document.getElementById('myModal')).show();
        $.ajax({
          type: 'POST',
          url: 'detail_pembayaran.php',
          data: { id: id },
          timeout: 15000
        }).done(function(data) {
          $fetched.html(data);
        }).fail(function() {
          $fetched.html('<div class="alert alert-danger m-0">Gagal memuat detail cicilan.</div>');
        });
      });
    })();
    </script>

  </body>
</html>
