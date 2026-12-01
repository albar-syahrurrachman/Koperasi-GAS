<?php
// ============================================================================
// REKAP TRANSFER - ENTERPRISE FINTECH DASHBOARD
// Ultra-Clean Banking Standard (Stripe / Linear / Revolut)
// Konsisten 100% dengan Simpanan Pokok, Simpanan Wajib, Pencairan, & Pinjaman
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
         REKAP TRANSFER - ULTRA-CLEAN FINTECH ENTERPRISE
         Konsisten 100% dengan Simpanan Pokok, Simpanan Wajib, & Pinjaman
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
      .tr-stat-card {
        background: #FFFFFF;
        border: 1px solid #EAECF0;
        border-radius: 12px;
        padding: 18px 20px;
        box-shadow: 0 1px 3px rgba(16,24,40,0.04);
        transition: all 0.2s ease;
        height: 100%;
      }
      .tr-stat-card:hover {
        box-shadow: 0 4px 12px rgba(16,24,40,0.06);
        transform: translateY(-1px);
      }
      .tr-stat-card.highlight-orange {
        background: linear-gradient(135deg, #FFFFFF 0%, #FFF9F5 100%);
        border: 1.5px solid #FFD6BA;
        border-left: 4px solid #FF5F0A !important;
      }

      /* Type Filter Tabs */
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
      .tr-table-card {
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

      /* Jenis Transfer Badges */
      .badge-tr-type {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 4px 10px;
        border-radius: 6px;
        font-size: 11.5px;
        font-weight: 600;
        white-space: nowrap;
      }
      .badge-tr-in {
        background: #ECFDF3;
        color: #027A48;
        border: 1px solid #A6F4C5;
      }
      .badge-tr-out {
        background: #FFF4ED;
        color: #C4320A;
        border: 1px solid #FFD6BA;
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
      .badge-status-pill.status-success {
        background-color: #ECFDF3;
        color: #027A48;
        border: 1px solid #A6F4C5;
      }
      .badge-status-pill.status-failed {
        background-color: #FEF3F2;
        color: #B42318;
        border: 1px solid #FECDCA;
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

    // Filter Params
    $jenisFilter = isset($_GET['jenis']) ? strtolower(trim($_GET['jenis'])) : 'all';
    if (!in_array($jenisFilter, ['all', 'transfer_masuk', 'transfer_keluar'], true)) {
        $jenisFilter = 'all';
    }

    $statusFilter = isset($_GET['status']) ? strtolower(trim($_GET['status'])) : 'all';
    if (!in_array($statusFilter, ['all', 'success', 'pending', 'rejected'], true)) {
        $statusFilter = 'all';
    }

    $searchVal = isset($_GET['search']) ? trim($_GET['search']) : '';
    $page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
    $perPage = 10;

    // --------------------------------------------------------------------------
    // 1. KPI SUMMARY COUNTERS (LANGSUNG DARI DATABASE)
    // --------------------------------------------------------------------------
    $kpiTotal = 0;
    $kpiMasukCount = 0;
    $kpiMasukNominal = 0;
    $kpiKeluarCount = 0;
    $kpiKeluarNominal = 0;
    $kpiSuccessCount = 0;
    $kpiSuccessNominal = 0;

    if (isset($con) && $con instanceof mysqli) {
        $qKpi = $con->query("SELECT
            COUNT(*) AS total_all,
            COALESCE(SUM(CASE WHEN jenis_transaksi = 'transfer_masuk' THEN 1 ELSE 0 END), 0) AS masuk_count,
            COALESCE(SUM(CASE WHEN jenis_transaksi = 'transfer_masuk' THEN jumlah ELSE 0 END), 0) AS masuk_nominal,
            COALESCE(SUM(CASE WHEN jenis_transaksi = 'transfer_keluar' THEN 1 ELSE 0 END), 0) AS keluar_count,
            COALESCE(SUM(CASE WHEN jenis_transaksi = 'transfer_keluar' THEN jumlah ELSE 0 END), 0) AS keluar_nominal,
            COALESCE(SUM(CASE WHEN LOWER(COALESCE(status, '')) IN ('approved','success','berhasil','completed','done') THEN 1 ELSE 0 END), 0) AS success_count,
            COALESCE(SUM(CASE WHEN LOWER(COALESCE(status, '')) IN ('approved','success','berhasil','completed','done') THEN jumlah ELSE 0 END), 0) AS success_nominal
        FROM `transaksi`
        WHERE jenis_transaksi IN ('transfer_masuk', 'transfer_keluar')");

        if ($qKpi && ($rKpi = $qKpi->fetch_assoc())) {
            $kpiTotal = intval($rKpi['total_all'] ?? 0);
            $kpiMasukCount = intval($rKpi['masuk_count'] ?? 0);
            $kpiMasukNominal = floatval($rKpi['masuk_nominal'] ?? 0);
            $kpiKeluarCount = intval($rKpi['keluar_count'] ?? 0);
            $kpiKeluarNominal = floatval($rKpi['keluar_nominal'] ?? 0);
            $kpiSuccessCount = intval($rKpi['success_count'] ?? 0);
            $kpiSuccessNominal = floatval($rKpi['success_nominal'] ?? 0);
            $qKpi->free();
        }
    }

    // --------------------------------------------------------------------------
    // 2. SERVER-SIDE QUERY, SEARCH & PAGINATION
    // --------------------------------------------------------------------------
    $rowsData = [];
    $totalFiltered = 0;
    $offset = 0;

    if (isset($con) && $con instanceof mysqli) {
        $whereParts = ["t.jenis_transaksi IN ('transfer_masuk', 'transfer_keluar')"];

        if ($jenisFilter === 'transfer_masuk' || $jenisFilter === 'transfer_keluar') {
            $jenisEsc = $con->real_escape_string($jenisFilter);
            $whereParts[] = "t.jenis_transaksi = '{$jenisEsc}'";
        }

        if ($statusFilter === 'success') {
            $whereParts[] = "LOWER(COALESCE(t.status, '')) IN ('approved','success','berhasil','completed','done')";
        } elseif ($statusFilter === 'pending') {
            $whereParts[] = "LOWER(COALESCE(t.status, '')) IN ('pending','menunggu','proses','')";
        } elseif ($statusFilter === 'rejected') {
            $whereParts[] = "LOWER(COALESCE(t.status, '')) IN ('rejected','failed','gagal','ditolak')";
        }

        if ($searchVal !== '') {
            $searchEsc = $con->real_escape_string($searchVal);
            $searchId = ctype_digit($searchVal) ? intval($searchVal) : -1;
            $whereParts[] = "(p.nama_lengkap LIKE '%{$searchEsc}%' OR p.no_hp LIKE '%{$searchEsc}%' OR CAST(t.id_pengguna AS CHAR) LIKE '%{$searchEsc}%' OR t.id_transaksi = {$searchId})";
        }

        $whereSql = "WHERE " . implode(' AND ', $whereParts);
        $fromSql = "FROM transaksi t LEFT JOIN pengguna p ON p.id = t.id_pengguna";

        $countQ = $con->query("SELECT COUNT(*) AS total {$fromSql} {$whereSql}");
        if ($countQ && ($crow = $countQ->fetch_assoc())) {
            $totalFiltered = intval($crow['total'] ?? 0);
        }

        $totalPages = max(1, (int)ceil($totalFiltered / $perPage));
        if ($page > $totalPages && $totalFiltered > 0) $page = $totalPages;
        $offset = ($page - 1) * $perPage;

        $dataSql = "SELECT t.id_transaksi, t.tanggal, t.id_pengguna, t.jenis_transaksi, t.jumlah, t.status, t.keterangan,
                           p.nama_lengkap, p.no_hp, p.foto_profil
                    {$fromSql} {$whereSql}
                    ORDER BY t.tanggal DESC, t.id_transaksi DESC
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
                Rekap Transfer
              </h3>
              <div class="d-flex align-items-center gap-2 flex-wrap" style="font-size:13px; color:#475467;">
                <span style="font-weight:600; color:#344054;"><?php echo $tanggalIndonesia; ?></span>
                <span style="color:#D0D5DD;">&bull;</span>
                <span>Monitoring riwayat transfer masuk dan keluar antar akun anggota koperasi</span>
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
            <!-- KPI 1: Total Transaksi -->
            <div class="col-6 col-md-3">
              <div class="tr-stat-card">
                <div class="d-flex align-items-center justify-content-between">
                  <span style="font-size:12px; font-weight:600; color:#475467; text-transform:uppercase; letter-spacing:0.5px;">
                    Total Transaksi
                  </span>
                  <div style="width:34px; height:34px; border-radius:9px; background:#EFF8FF; color:#175CD3; border:1px solid #B2DDFF; display:flex; align-items:center; justify-content:center; font-size:13.5px;">
                    <i class="fa-solid fa-arrow-right-arrow-left"></i>
                  </div>
                </div>
                <div class="mt-2">
                  <h3 style="font-size:1.75rem; font-weight:700; color:#101828; margin:0;">
                    <?php echo number_format($kpiTotal, 0, ',', '.'); ?>
                  </h3>
                  <span style="font-size:11.5px; color:#667085;">Transfer masuk & keluar</span>
                </div>
              </div>
            </div>

            <!-- KPI 2: Transfer Masuk -->
            <div class="col-6 col-md-3">
              <div class="tr-stat-card">
                <div class="d-flex align-items-center justify-content-between">
                  <span style="font-size:12px; font-weight:600; color:#027A48; text-transform:uppercase; letter-spacing:0.5px;">
                    Transfer Masuk
                  </span>
                  <div style="width:34px; height:34px; border-radius:9px; background:#ECFDF3; color:#027A48; border:1px solid #A6F4C5; display:flex; align-items:center; justify-content:center; font-size:13.5px;">
                    <i class="fa-solid fa-arrow-down"></i>
                  </div>
                </div>
                <div class="mt-2">
                  <h3 style="font-size:1.45rem; font-weight:700; color:#027A48; margin:0;">
                    Rp <?php echo number_format($kpiMasukNominal, 0, ',', '.'); ?>
                  </h3>
                  <span style="font-size:11.5px; color:#027A48; font-weight:500;">
                    <?php echo number_format($kpiMasukCount, 0, ',', '.'); ?> transaksi masuk
                  </span>
                </div>
              </div>
            </div>

            <!-- KPI 3: Transfer Keluar (Highlight Orange) -->
            <div class="col-6 col-md-3">
              <div class="tr-stat-card highlight-orange">
                <div class="d-flex align-items-center justify-content-between">
                  <span style="font-size:12px; font-weight:700; color:#C4320A; text-transform:uppercase; letter-spacing:0.5px;">
                    Transfer Keluar
                  </span>
                  <div style="width:34px; height:34px; border-radius:9px; background:#FFF0E6; color:#EA580C; border:1px solid #FFD6BA; display:flex; align-items:center; justify-content:center; font-size:13.5px;">
                    <i class="fa-solid fa-arrow-up"></i>
                  </div>
                </div>
                <div class="mt-2">
                  <h3 style="font-size:1.45rem; font-weight:700; color:#C4320A; margin:0;">
                    Rp <?php echo number_format($kpiKeluarNominal, 0, ',', '.'); ?>
                  </h3>
                  <span style="font-size:11.5px; color:#B54708; font-weight:500;">
                    <?php echo number_format($kpiKeluarCount, 0, ',', '.'); ?> transaksi keluar
                  </span>
                </div>
              </div>
            </div>

            <!-- KPI 4: Transfer Berhasil -->
            <div class="col-6 col-md-3">
              <div class="tr-stat-card">
                <div class="d-flex align-items-center justify-content-between">
                  <span style="font-size:12px; font-weight:600; color:#475467; text-transform:uppercase; letter-spacing:0.5px;">
                    Transfer Berhasil
                  </span>
                  <div style="width:34px; height:34px; border-radius:9px; background:#ECFDF3; color:#027A48; border:1px solid #A6F4C5; display:flex; align-items:center; justify-content:center; font-size:13.5px;">
                    <i class="fa-solid fa-circle-check"></i>
                  </div>
                </div>
                <div class="mt-2">
                  <h3 style="font-size:1.75rem; font-weight:700; color:#101828; margin:0;">
                    <?php echo number_format($kpiSuccessCount, 0, ',', '.'); ?>
                  </h3>
                  <span style="font-size:11.5px; color:#027A48; font-weight:500;">
                    <span style="width:6px; height:6px; border-radius:50%; background:#12B76A; display:inline-block;"></span> Total Rp <?php echo number_format($kpiSuccessNominal, 0, ',', '.'); ?>
                  </span>
                </div>
              </div>
            </div>
          </div>

          <!-- 3. MAIN ENTERPRISE TABLE CARD -->
          <div class="tr-table-card">

            <!-- UNIFIED TOOLBAR: JENIS TABS + STATUS DROPDOWN + SEARCH BAR -->
            <div class="d-flex justify-content-between align-items-center p-3 border-bottom flex-wrap gap-3" style="border-color:#EAECF0 !important; background:#FFFFFF;">

              <!-- Left: Type Filter Tabs -->
              <div id="trJenisTabs" class="d-flex align-items-center gap-1 p-1 rounded-3" style="background:#F2F4F7; overflow-x:auto; max-width:100%;">
                <a href="?jenis=all&status=<?php echo urlencode($statusFilter); ?><?php echo $searchVal !== '' ? '&search=' . urlencode($searchVal) : ''; ?>"
                   class="status-tab-btn <?php echo ($jenisFilter === 'all') ? 'active' : ''; ?>">
                  Semua ( <?php echo $kpiTotal; ?> )
                </a>
                <a href="?jenis=transfer_masuk&status=<?php echo urlencode($statusFilter); ?><?php echo $searchVal !== '' ? '&search=' . urlencode($searchVal) : ''; ?>"
                   class="status-tab-btn <?php echo ($jenisFilter === 'transfer_masuk') ? 'active' : ''; ?>">
                  Transfer Masuk ( <?php echo $kpiMasukCount; ?> )
                </a>
                <a href="?jenis=transfer_keluar&status=<?php echo urlencode($statusFilter); ?><?php echo $searchVal !== '' ? '&search=' . urlencode($searchVal) : ''; ?>"
                   class="status-tab-btn <?php echo ($jenisFilter === 'transfer_keluar') ? 'active' : ''; ?>">
                  Transfer Keluar ( <?php echo $kpiKeluarCount; ?> )
                </a>
              </div>

              <!-- Right Tools: Status Dropdown + Search Bar (Identik Simpanan Wajib) -->
              <div class="d-flex align-items-center gap-2 flex-wrap">
                <select id="trFilterStatus" class="custom-select-modern shadow-none" style="min-width:145px;">
                  <option value="all" <?php echo ($statusFilter === 'all') ? 'selected' : ''; ?>>Semua Status</option>
                  <option value="success" <?php echo ($statusFilter === 'success') ? 'selected' : ''; ?>>Berhasil</option>
                  <option value="pending" <?php echo ($statusFilter === 'pending') ? 'selected' : ''; ?>>Menunggu</option>
                  <option value="rejected" <?php echo ($statusFilter === 'rejected') ? 'selected' : ''; ?>>Ditolak</option>
                </select>

                <div class="search-wrapper" style="width:240px;">
                  <div class="input-group" style="height:36px;">
                    <span class="input-group-text bg-white border-end-0" style="border-color:#D0D5DD; border-radius:8px 0 0 8px; padding-left:11px; padding-right:8px; height:36px;">
                      <svg id="trSearchIcon" xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none" stroke="#667085" stroke-width="2" viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                      <span id="trSearchSpinner" class="spinner-border spinner-border-sm d-none" role="status" style="width:14px; height:14px; color:#FF5F0A; border-width:2px;"></span>
                    </span>
                    <input type="text" id="trSearchInput" class="form-control border-start-0 shadow-none"
                           value="<?php echo htmlspecialchars($searchVal, ENT_QUOTES, 'UTF-8'); ?>"
                           placeholder="Cari nama, no. HP..."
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
                    <th style="width:170px;">Tanggal</th>
                    <th style="width:260px;">Nama Pengguna</th>
                    <th style="width:160px;" class="text-center">Jenis</th>
                    <th style="width:160px;" class="text-end">Jumlah</th>
                    <th style="width:130px;" class="text-center">Status</th>
                    <th style="width:110px;" class="text-center">Aksi</th>
                  </tr>
                </thead>
                <tbody id="trTableBody" style="transition: opacity 0.15s ease;">
                  <?php if (empty($rowsData)): ?>
                    <tr>
                      <td colspan="7" class="text-center py-5 text-muted">
                        <div class="d-inline-flex align-items-center justify-content-center mb-3" style="width:52px; height:52px; border-radius:14px; background:#F9FAFB; border:1px solid #EAECF0; color:#98A2B3;">
                          <i class="fe fe-inbox" style="font-size:22px;"></i>
                        </div>
                        <div style="font-weight:600; color:#344054; font-size:13.5px;">
                          Tidak ada data rekap transfer
                        </div>
                        <div style="font-size:12px; color:#667085; margin-top:2px;">
                          <?php echo ($searchVal !== '' || $jenisFilter !== 'all' || $statusFilter !== 'all') ? 'Coba sesuaikan kata kunci pencarian atau filter Anda.' : 'Belum ada transaksi transfer yang tercatat saat ini.'; ?>
                        </div>
                      </td>
                    </tr>
                  <?php else: ?>
                    <?php
                    $seq = $offset + 1;
                    foreach ($rowsData as $r):
                      $idTrans = intval($r['id_transaksi'] ?? 0);
                      $userId = intval($r['id_pengguna'] ?? 0);

                      $dateFmt = formatIndoDateSafe($r['tanggal'] ?? null, true);

                      $namaAnggota = trim($r['nama_lengkap'] ?? '');
                      if ($namaAnggota === '') $namaAnggota = 'Anggota #' . $userId;
                      $initial = strtoupper(substr($namaAnggota, 0, 1));
                      if ($initial === '') $initial = 'A';

                      $rawPhone = trim((string)($r['no_hp'] ?? ''));
                      if (strncmp($rawPhone, '62', 2) === 0) $rawPhone = '0' . substr($rawPhone, 2);
                      $phoneDisplay = $rawPhone !== '' ? $rawPhone : 'ID Akun #' . $userId;
                      $phoneClean = preg_replace('/\D/', '', $rawPhone);
                      $waNumber = $phoneClean !== '' ? (strpos($phoneClean, '0') === 0 ? '62' . substr($phoneClean, 1) : $phoneClean) : '';

                      $fotoUrl = getUserPhotoUrl($userId, $r['foto_profil'] ?? null);

                      $jenisRaw = strtolower(trim($r['jenis_transaksi'] ?? 'transfer_masuk'));
                      $isMasuk = ($jenisRaw === 'transfer_masuk');

                      $jumlah = floatval($r['jumlah'] ?? 0);

                      $rawStatus = strtolower(trim((string)($r['status'] ?? '')));
                      if (in_array($rawStatus, ['approved', 'success', 'berhasil', 'completed', 'done'], true)) {
                          $statusClass = 'status-success';
                          $statusLabel = 'Berhasil';
                      } elseif (in_array($rawStatus, ['rejected', 'failed', 'gagal', 'ditolak'], true)) {
                          $statusClass = 'status-failed';
                          $statusLabel = 'Ditolak';
                      } else {
                          $statusClass = 'status-pending';
                          $statusLabel = 'Menunggu';
                      }
                    ?>
                    <tr>
                      <!-- No -->
                      <td class="text-center" style="color:#667085; font-size:13px; font-weight:500;">
                        <?php echo $seq++; ?>
                      </td>

                      <!-- Tanggal -->
                      <td style="font-size:12.5px; color:#475467; font-weight:500; white-space:nowrap;">
                        <?php echo $dateFmt; ?>
                      </td>

                      <!-- Nama Pengguna + Avatar Oranye / Foto Profil -->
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
                              <a href="https://wa.me/<?php echo $waNumber; ?>" target="_blank" class="sp-user-phone" title="Hubungi via WhatsApp">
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

                      <!-- Jenis Transfer -->
                      <td class="text-center">
                        <span class="badge-tr-type <?php echo $isMasuk ? 'badge-tr-in' : 'badge-tr-out'; ?>">
                          <i class="fa-solid <?php echo $isMasuk ? 'fa-arrow-down' : 'fa-arrow-up'; ?>" style="font-size:10px;"></i>
                          <?php echo $isMasuk ? 'Transfer Masuk' : 'Transfer Keluar'; ?>
                        </span>
                      </td>

                      <!-- Jumlah -->
                      <td class="text-end" style="font-weight:700; color:<?php echo $isMasuk ? '#027A48' : '#101828'; ?>; font-size:13.5px; white-space:nowrap;">
                        <?php echo $isMasuk ? '+' : ''; ?>Rp <?php echo number_format($jumlah, 0, ',', '.'); ?>
                      </td>

                      <!-- Status -->
                      <td class="text-center" style="white-space:nowrap;">
                        <span class="badge-status-pill <?php echo $statusClass; ?>">
                          <span style="width:6px; height:6px; border-radius:50%; background:currentColor; display:inline-block;"></span>
                          <?php echo $statusLabel; ?>
                        </span>
                      </td>

                      <!-- Aksi -->
                      <td class="text-center" style="white-space:nowrap;">
                        <button type="button" class="btn-act btn-act-detail btn-tr-detail" data-id="<?php echo $idTrans; ?>" title="Lihat Detail Transfer">
                          <i class="fa-regular fa-file-lines"></i> Detail
                        </button>
                      </td>
                    </tr>
                    <?php endforeach; ?>
                  <?php endif; ?>
                </tbody>
              </table>
            </div>

            <!-- 4. FOOTER: INDONESIAN MODERN PAGINATION BAR -->
            <div id="trPaginationFooter" class="d-flex justify-content-between align-items-center p-3 border-top flex-wrap gap-2" style="border-color:#EAECF0 !important; background:#FFFFFF; font-size:13px; color:#475467;">
              <div>
                Menampilkan <strong style="color:#101828;"><?php echo $startDisplay; ?></strong> &ndash; <strong style="color:#101828;"><?php echo $endDisplay; ?></strong> dari <strong style="color:#101828;"><?php echo number_format($totalFiltered, 0, ',', '.'); ?></strong> transaksi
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

    <!-- MODAL DETAIL TRANSFER FINTECH -->
    <div id="myModal" class="modal fade modal-modern" tabindex="-1" aria-hidden="true">
      <div class="modal-dialog modal-md modal-dialog-centered">
        <div class="modal-content">
          <div class="modal-header d-flex justify-content-between align-items-center">
            <h5 class="modal-title d-flex align-items-center gap-2">
              <i class="fa-regular fa-file-lines" style="color:#FF5F0A;"></i> Detail Transaksi Transfer
            </h5>
            <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal" aria-label="Tutup"></button>
          </div>
          <div class="modal-body">
            <div class="fetched-data text-center py-4 text-muted">Memuat detail transaksi...</div>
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
      var searchInput = document.getElementById('trSearchInput');
      var searchIcon = document.getElementById('trSearchIcon');
      var searchSpinner = document.getElementById('trSearchSpinner');
      var filterStatus = document.getElementById('trFilterStatus');
      var activeFetchCtrl = null;
      var searchTimer = null;

      function setSearchingState(isLoading) {
        var tbody = document.getElementById('trTableBody');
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

          var newBody = doc.getElementById('trTableBody');
          var curBody = document.getElementById('trTableBody');
          if (newBody && curBody) curBody.innerHTML = newBody.innerHTML;

          var newFooter = doc.getElementById('trPaginationFooter');
          var curFooter = document.getElementById('trPaginationFooter');
          if (newFooter && curFooter) curFooter.innerHTML = newFooter.innerHTML;

          var newTabs = doc.getElementById('trJenisTabs');
          var curTabs = document.getElementById('trJenisTabs');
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

      if (filterStatus) {
        filterStatus.addEventListener('change', function() {
          var url = new URL(window.location.href);
          url.searchParams.set('page', '1');
          url.searchParams.set('status', this.value || 'all');
          fetchAndSwapTable(url.toString(), true);
        });
      }

      $(document).on('click', '#trJenisTabs a.status-tab-btn, #trPaginationFooter a.page-link', function(e) {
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

      $(document).on('click', '.btn-tr-detail', function(e) {
        e.preventDefault();
        var idTrans = $(this).data('id');
        if (!idTrans) return;
        var $fetched = $('#myModal .fetched-data');
        $fetched.html('<div class="text-center py-4"><div class="spinner-border spinner-border-sm" style="color:#FF5F0A;"></div> Memuat detail transaksi...</div>');
        new bootstrap.Modal(document.getElementById('myModal')).show();
        $.ajax({
          type: 'POST',
          url: 'detail_transfer.php',
          data: { id_transaksi: idTrans },
          timeout: 15000
        }).done(function(data) {
          $fetched.html(data);
        }).fail(function() {
          $fetched.html('<div class="alert alert-danger m-0">Gagal memuat detail transaksi.</div>');
        });
      });
    })();
    </script>

  </body>
</html>
