<!DOCTYPE html>
<html lang="id" data-bs-theme="auto">

<?php 
// Matikan notice/warning display di HTML agar tidak membocorkan output error
ini_set('display_errors', '0');
error_reporting(E_ALL & ~E_NOTICE & ~E_DEPRECATED);

include "../dashboard/head.php"; 
?>

<head>
  <link rel="stylesheet" href="../../../assets/css/action_buttons_modern.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <link rel="stylesheet" href="../../../assets/plugins/notify/css/jquery.growl.css">
</head>

<body>

  <?php include "../dashboard/icon.php"; ?>
  <?php include "../dashboard/header.php"; ?>

  <?php
  // Include helper tanggal dan koneksi database
  include "../../koneksi/fungsi_indotgl.php";
  include "../../koneksi/fungsi_waktu.php";

  $hariini = date('Y-m-d');
  
  if (session_status() === PHP_SESSION_NONE) {
      session_start();
  }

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

  // Format Tanggal Hari Ini Bahasa Indonesia
  $daftarHari = [
    'Sunday' => 'Minggu', 'Monday' => 'Senin', 'Tuesday' => 'Selasa',
    'Wednesday' => 'Rabu', 'Thursday' => 'Kamis', 'Friday' => 'Jumat', 'Saturday' => 'Sabtu'
  ];
  $daftarBulan = [
    'January' => 'Januari', 'February' => 'Februari', 'March' => 'Maret', 'April' => 'April',
    'May' => 'Mei', 'June' => 'Juni', 'July' => 'Juli', 'August' => 'Agustus',
    'September' => 'September', 'October' => 'Oktober', 'November' => 'November', 'December' => 'Desember'
  ];
  $hariIni = $daftarHari[date('l')] ?? date('l');
  $bulanIni = $daftarBulan[date('F')] ?? date('F');
  $tanggalIndonesia = $hariIni . ', ' . date('d') . ' ' . $bulanIni . ' ' . date('Y');

  $bulanIndoShort = [
      1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'Mei', 6 => 'Jun',
      7 => 'Jul', 8 => 'Agu', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des'
  ];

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
      } else {
          return $d . ' ' . $bulanName . ' ' . $y;
      }
  }

  // KPI STATS & TAB COUNTERS DARI DATABASE
  $statTotalDana = 0;
  $statPending   = 0;
  $statApproved  = 0;
  $statCompleted = 0;
  $statRejected  = 0;
  $statDanaAmbilHariIni = 0;
  $statTrxAmbilHariIni  = 0;
  $tabTotalAll   = 0;

  if (isset($con) && $con instanceof mysqli) {
      $qKPI = $con->query("SELECT 
          COUNT(*) AS total_all,
          COALESCE(SUM(CASE WHEN LOWER(status) IN ('completed','selesai') THEN jumlah ELSE 0 END), 0) AS total_dana_dicairkan,
          COALESCE(SUM(CASE WHEN LOWER(status) IN ('pending','menunggu') THEN 1 ELSE 0 END), 0) AS total_pending,
          COALESCE(SUM(CASE WHEN LOWER(status) IN ('approved','disetujui') THEN 1 ELSE 0 END), 0) AS count_approved,
          COALESCE(SUM(CASE WHEN LOWER(status) IN ('completed','selesai') THEN 1 ELSE 0 END), 0) AS count_completed,
          COALESCE(SUM(CASE WHEN LOWER(status) IN ('rejected','ditolak') THEN 1 ELSE 0 END), 0) AS count_rejected,
          COALESCE(SUM(CASE WHEN LOWER(status) IN ('approved','disetujui') AND DATE(schedule_date) = CURDATE() THEN jumlah ELSE 0 END), 0) AS dana_ambil_hari_ini,
          COALESCE(SUM(CASE WHEN LOWER(status) IN ('approved','disetujui') AND DATE(schedule_date) = CURDATE() THEN 1 ELSE 0 END), 0) AS trx_ambil_hari_ini
        FROM tabungan_keluar
        WHERE metode = 'tunai_kantor'");
      if ($qKPI) {
          $rowKPI = $qKPI->fetch_assoc();
          $tabTotalAll          = intval($rowKPI['total_all'] ?? 0);
          $statTotalDana        = floatval($rowKPI['total_dana_dicairkan'] ?? 0);
          $statPending          = intval($rowKPI['total_pending'] ?? 0);
          $statApproved         = intval($rowKPI['count_approved'] ?? 0);
          $statCompleted        = intval($rowKPI['count_completed'] ?? 0);
          $statRejected         = intval($rowKPI['count_rejected'] ?? 0);
          $statDanaAmbilHariIni = floatval($rowKPI['dana_ambil_hari_ini'] ?? 0);
          $statTrxAmbilHariIni  = intval($rowKPI['trx_ambil_hari_ini'] ?? 0);
          $qKPI->free();
      }
  }

  // Ambil daftar Jenis Tabungan untuk dropdown filter
  $jenis_list = [];
  if (isset($con) && $con instanceof mysqli) {
    $rj = $con->query("SELECT id, nama_jenis FROM jenis_tabungan ORDER BY id");
    if ($rj) {
      while ($jr = $rj->fetch_assoc()) {
        $rawName = trim((string)($jr['nama_jenis'] ?? ''));
        if ($rawName === '') continue;
        if (strcasecmp($rawName, 'Simpanan Pokok') === 0 || strcasecmp($rawName, 'Simpanan Wajib') === 0) continue;
        $jenis_list[] = [
          'id' => (int)$jr['id'],
          'nama_jenis' => $rawName
        ];
      }
    }
  }

  // -------------------------------------------------------------
  // SERVER-SIDE QUERY, FILTERING & PAGINATION (100% DETERMINISTIC)
  // -------------------------------------------------------------
  $statusFilter = isset($_GET['status']) && $_GET['status'] !== '' ? strtolower(trim($_GET['status'])) : 'all';
  $allowedStatuses = ['pending', 'approved', 'rejected', 'completed', 'all'];
  if (!in_array($statusFilter, $allowedStatuses, true)) $statusFilter = 'all';

  $jenisFilter = isset($_GET['jenis_tabungan']) ? intval($_GET['jenis_tabungan']) : 0;
  $searchVal = isset($_GET['search']) ? trim($_GET['search']) : '';
  $page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
  $perPage = 10;

  $whereClauses = ["tk.metode = 'tunai_kantor'"];

  if ($statusFilter === 'pending') {
      $whereClauses[] = "LOWER(tk.status) IN ('pending', 'menunggu')";
  } elseif ($statusFilter === 'approved') {
      $whereClauses[] = "LOWER(tk.status) IN ('approved', 'disetujui')";
  } elseif ($statusFilter === 'completed') {
      $whereClauses[] = "LOWER(tk.status) IN ('completed', 'selesai')";
  } elseif ($statusFilter === 'rejected') {
      $whereClauses[] = "LOWER(tk.status) IN ('rejected', 'ditolak')";
  }

  if ($jenisFilter > 0) {
      $whereClauses[] = "tk.id_jenis_tabungan = " . intval($jenisFilter);
  }

  if ($searchVal !== '' && isset($con) && $con instanceof mysqli) {
      $searchEsc = $con->real_escape_string($searchVal);
      $searchId = ctype_digit($searchVal) ? intval($searchVal) : -1;
      $whereClauses[] = "(p.nama_lengkap LIKE '%{$searchEsc}%' OR p.no_hp LIKE '%{$searchEsc}%' OR jt.nama_jenis LIKE '%{$searchEsc}%' OR tk.id = {$searchId})";
  }

  $whereSql = "WHERE " . implode(' AND ', $whereClauses);
  $joinSql = "FROM tabungan_keluar tk
              JOIN pengguna p ON p.id = tk.id_pengguna
              JOIN jenis_tabungan jt ON jt.id = tk.id_jenis_tabungan";

  // Hitung total data terfilter
  $totalFiltered = 0;
  if (isset($con) && $con instanceof mysqli) {
      $countQ = $con->query("SELECT COUNT(*) AS total {$joinSql} {$whereSql}");
      if ($countQ && $crow = $countQ->fetch_assoc()) {
          $totalFiltered = intval($crow['total'] ?? 0);
      }
  }

  $totalPages = max(1, (int)ceil($totalFiltered / $perPage));
  if ($page > $totalPages && $totalFiltered > 0) {
      $page = $totalPages;
  }
  $offset = ($page - 1) * $perPage;
  $startDisplay = $totalFiltered > 0 ? ($offset + 1) : 0;
  $endDisplay = min($offset + $perPage, $totalFiltered);

  // Ambil baris data langsung via PHP server-side
  $rowsData = [];
  if (isset($con) && $con instanceof mysqli) {
      $sqlData = "SELECT tk.id, tk.id_pengguna, p.nama_lengkap, p.no_hp, p.foto_profil, jt.nama_jenis, tk.id_jenis_tabungan,
                         tk.jumlah, tk.keterangan, tk.status, tk.metode,
                         tk.created_at, tk.updated_at, tk.schedule_date,
                         tk.approved_at, tk.completed_at,
                         tk.rejected_reason, tk.admin_notes
                  {$joinSql} {$whereSql}
                  ORDER BY tk.created_at DESC, tk.id DESC
                  LIMIT {$perPage} OFFSET {$offset}";
      $resData = $con->query($sqlData);
      if ($resData) {
          while ($r = $resData->fetch_assoc()) {
              $rowsData[] = $r;
          }
      }
  }

  // URL Helper untuk Pagination & Filter
  function buildKeluarUrl($targetPage, $status, $jenis, $search) {
      $params = [];
      if ($status !== 'all') $params['status'] = $status;
      if ($jenis > 0) $params['jenis_tabungan'] = $jenis;
      if ($search !== '') $params['search'] = $search;
      if ($targetPage > 1) $params['page'] = $targetPage;
      return 'index.php' . (!empty($params) ? '?' . http_build_query($params) : '');
  }

  $todayDateStr = date('Y-m-d');
  ?>

  <!-- MODERN STYLESHEET: HIGH QUALITY FINTECH STANDARD -->
  <style>
    body, * {
      font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, sans-serif;
    }

    /* Spin animation for refresh button */
    @keyframes spin-cw {
      0% { transform: rotate(0deg); }
      100% { transform: rotate(360deg); }
    }
    .spin-animation {
      display: inline-block !important;
      animation: spin-cw 0.6s linear infinite !important;
    }

    /* Table responsive container */
    .table-responsive {
      overflow-x: auto;
      scrollbar-width: none !important;
      -ms-overflow-style: none !important;
    }
    .table-responsive::-webkit-scrollbar {
      display: none !important;
      height: 0 !important;
      width: 0 !important;
    }

    /* Table styling */
    #user_data {
      margin-bottom: 0 !important;
      border-bottom: 1px solid #EAECF0 !important;
      font-size: 13px;
      table-layout: fixed !important;
      width: 100% !important;
      border-collapse: collapse !important;
    }
    #user_data thead,
    #user_data thead tr {
      background: #F9FAFB !important;
      background-color: #F9FAFB !important;
      border-bottom: 1px solid #EAECF0 !important;
    }
    #user_data thead th,
    #user_data th {
      background: #F9FAFB !important;
      background-color: #F9FAFB !important;
      border-bottom: 1px solid #EAECF0 !important;
      border-top: none !important;
      border-left: none !important;
      border-right: none !important;
      font-size: 12px !important;
      font-weight: 600 !important;
      color: #475467 !important;
      text-transform: uppercase !important;
      letter-spacing: 0.5px !important;
      padding: 12px 10px !important;
      box-shadow: none !important;
      vertical-align: middle !important;
    }
    #user_data td {
      padding: 12px 10px !important;
      vertical-align: middle !important;
      border-bottom: 1px solid #F2F4F7 !important;
      border-top: none !important;
      border-left: none !important;
      border-right: none !important;
      font-size: 13px !important;
    }
    #user_data tbody tr:hover td {
      background-color: #FAFAFA !important;
    }

    /* Status Filter Tabs */
    .status-tab-btn {
      font-size: 12.5px;
      font-weight: 600;
      border-radius: 7px;
      padding: 6px 12px;
      color: #667085;
      background: transparent;
      border: none;
      text-decoration: none;
      transition: all 0.15s ease;
      display: inline-flex;
      align-items: center;
      gap: 6px;
      cursor: pointer;
    }
    .status-tab-btn:hover {
      color: #101828;
    }
    .status-tab-btn.active-tab {
      background: #FFFFFF !important;
      color: #101828 !important;
      box-shadow: 0 1px 3px rgba(16, 24, 40, 0.08) !important;
    }
    .status-tab-btn.active-tab.tab-pending {
      color: #B54708 !important;
    }
    .status-tab-btn.active-tab.tab-approved {
      color: #175CD3 !important;
    }
    .status-tab-btn.active-tab.tab-completed {
      color: #027A48 !important;
    }
    .status-tab-btn.active-tab.tab-rejected {
      color: #B42318 !important;
    }

    /* Custom Select Dropdown with Clean SVG Chevron */
    .custom-select-modern {
      height: 36px;
      background-color: #FFFFFF;
      border: 1px solid #D0D5DD;
      border-radius: 8px;
      font-size: 12.5px;
      font-weight: 500;
      color: #344054;
      padding: 0 32px 0 12px;
      appearance: none;
      -webkit-appearance: none;
      -moz-appearance: none;
      background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' fill='%23667085' viewBox='0 0 16 16'%3E%3Cpath d='M7.247 11.14 2.451 5.658C1.885 5.013 2.345 4 3.204 4h9.592a1 1 0 0 1 .753 1.659l-4.796 5.48a1 1 0 0 1-1.506 0z'/%3E%3C/svg%3E");
      background-repeat: no-repeat;
      background-position: right 11px center;
      cursor: pointer;
      box-shadow: 0 1px 2px rgba(16, 24, 40, 0.05);
      transition: border-color 0.15s ease;
    }
    .custom-select-modern:focus {
      outline: none;
      border-color: #FF5F0A;
      box-shadow: 0 0 0 3px rgba(255, 95, 10, 0.14);
    }

    /* Modern Pagination System */
    .pagination-modern {
      display: flex;
      align-items: center;
      gap: 5px;
    }
    .btn-pagination-nav {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      padding: 6px 12px;
      font-size: 13px;
      font-weight: 500;
      color: #344054;
      background: #FFFFFF;
      border: 1px solid #D0D5DD;
      border-radius: 8px;
      text-decoration: none !important;
      transition: all 0.15s ease;
      box-shadow: 0 1px 2px rgba(16, 24, 40, 0.05);
      line-height: 1.4;
      cursor: pointer;
    }
    .btn-pagination-nav:hover:not(.disabled) {
      background: #F9FAFB;
      color: #101828;
      border-color: #D0D5DD;
    }
    .btn-pagination-nav.disabled {
      background: #F9FAFB;
      color: #D0D5DD;
      border-color: #EAECF0;
      cursor: not-allowed;
      box-shadow: none;
      pointer-events: none;
    }
    .btn-pagination-num {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      min-width: 36px;
      height: 34px;
      padding: 0 6px;
      font-size: 13px;
      font-weight: 500;
      color: #475467;
      background: #FFFFFF;
      border: 1px solid #D0D5DD;
      border-radius: 8px;
      text-decoration: none !important;
      transition: all 0.15s ease;
      cursor: pointer;
    }
    .btn-pagination-num:hover:not(.active) {
      background: #F2F4F7;
      color: #101828;
    }
    .btn-pagination-num.active {
      background: #FF5F0A !important;
      color: #FFFFFF !important;
      border-color: #FF5F0A !important;
      font-weight: 600;
      box-shadow: 0 1px 2px rgba(255, 95, 10, 0.2);
    }

    /* Modal Modern Styles */
    .modal-modern .modal-content {
      border: 1px solid #EAECF0 !important;
      border-radius: 16px !important;
      box-shadow: 0 20px 25px -5px rgba(16, 24, 40, 0.1), 0 8px 10px -6px rgba(16, 24, 40, 0.04) !important;
      overflow: hidden !important;
      background: #FFFFFF !important;
    }
    .modal-modern .modal-header {
      padding: 18px 24px !important;
      background: #FFFFFF !important;
      border-bottom: 1px solid #F2F4F7 !important;
      display: flex !important;
      align-items: center !important;
      justify-content: space-between !important;
    }
    .modal-modern .modal-title-wrapper {
      display: flex;
      align-items: center;
      gap: 12px;
    }
    .modal-modern .modal-icon-badge {
      width: 40px;
      height: 40px;
      border-radius: 10px;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 16px;
      flex-shrink: 0;
    }
    .modal-modern .modal-icon-badge.success {
      background: #ECFDF3;
      border: 1px solid #A6F4C5;
      color: #12B76A;
    }
    .modal-modern .modal-icon-badge.danger {
      background: #FEF3F2;
      border: 1px solid #FECDCA;
      color: #F04438;
    }
    .modal-modern .modal-icon-badge.primary {
      background: #FFF4ED;
      border: 1px solid #FFE4D6;
      color: #FF5F0A;
    }
    .modal-modern .modal-icon-badge.blue {
      background: #EFF8FF;
      border: 1px solid #B2DDFF;
      color: #175CD3;
    }
    .modal-modern .modal-title-text {
      font-size: 15.5px;
      font-weight: 700;
      color: #101828;
      margin: 0;
      line-height: 1.25;
      letter-spacing: -0.01em;
    }
    .modal-modern .modal-subtitle-text {
      font-size: 12px;
      color: #667085;
      margin: 2px 0 0 0;
      line-height: 1.25;
    }
    .modal-modern .btn-close-modern {
      width: 32px;
      height: 32px;
      border-radius: 8px;
      border: 1px solid #EAECF0;
      background: #FFFFFF;
      color: #667085;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 13px;
      cursor: pointer;
      transition: all 0.15s ease;
      padding: 0;
      line-height: 1;
    }
    .modal-modern .btn-close-modern:hover {
      background: #F9FAFB;
      border-color: #D0D5DD;
      color: #1D2939;
    }
    .modal-modern .modal-body {
      padding: 22px 24px !important;
      background: #FFFFFF !important;
      max-height: calc(85vh - 140px);
      overflow-y: auto;
    }
    .modal-modern .modal-footer {
      padding: 14px 24px !important;
      background: #F9FAFB !important;
      border-top: 1px solid #EAECF0 !important;
      display: flex !important;
      align-items: center !important;
      justify-content: flex-end !important;
      gap: 10px !important;
    }
    .modal-modern .btn-modal-cancel {
      background: #FFFFFF !important;
      border: 1px solid #D0D5DD !important;
      border-radius: 8px !important;
      padding: 8px 16px !important;
      font-size: 13px !important;
      font-weight: 600 !important;
      color: #344054 !important;
      box-shadow: 0 1px 2px rgba(16, 24, 40, 0.05) !important;
      transition: all 0.15s ease !important;
      cursor: pointer;
    }
    .modal-modern .btn-modal-cancel:hover {
      background: #F2F4F7 !important;
      border-color: #D0D5DD !important;
      color: #101828 !important;
    }
    .detail-label-col {
      font-size: 12.5px;
      color: #667085;
      font-weight: 500;
      padding: 8px 0;
      width: 38%;
    }
    .detail-val-col {
      font-size: 13px;
      color: #101828;
      font-weight: 600;
      padding: 8px 0;
    }
  </style>

  <div class="container-fluid">
    <div class="row">

      <?php include "../dashboard/menu.php"; ?>

      <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 pt-3 pb-5">

        <!-- TOP WELCOME BAR (ENTERPRISE STANDARD) -->
        <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pb-3 mb-4 border-bottom" style="border-color:#EAECF0 !important;">
          <div>
            <h3 class="mb-1" style="font-weight:700; color:#101828; font-size:22px; letter-spacing:-0.4px;">
              Pencairan Tabungan
            </h3>
            <div class="d-flex align-items-center gap-2 flex-wrap" style="font-size:13px; color:#475467;">
              <span style="font-weight:600; color:#344054;"><?php echo $tanggalIndonesia; ?></span>
              <span style="color:#D0D5DD;">&bull;</span>
              <span>Pusat verifikasi, persetujuan jadwal, dan penyerahan kas penarikan tabungan tunai di kantor</span>
            </div>
          </div>
          <div class="btn-toolbar mb-2 mb-md-0 d-flex gap-2">
            <button type="button" id="btnTopRefresh" class="btn btn-sm shadow-none d-flex align-items-center" 
                    title="Segarkan data pencairan"
                    style="gap:6px !important; background:#FFFFFF; border:1px solid #D0D5DD; border-radius:8px; font-size:12.5px; font-weight:500; color:#344054; height:36px; padding:0 14px; transition:all 0.15s ease;">
              <i class="fe fe-rotate-cw" id="topRefreshIcon" style="font-size:12px; color:#667085;"></i>
              <span>Refresh</span>
            </button>
          </div>
        </div>

        <!-- 3 KPI SUMMARY CARDS -->
        <div class="row g-3 mb-4">
          
          <!-- Card 1: Total Dana Dicairkan -->
          <div class="col-12 col-md-4">
            <div class="card h-100 p-3" 
                 style="background:linear-gradient(135deg, #FFFFFF 0%, #FFF9F5 100%); border:1.5px solid #FFD6BA; border-left:4px solid #FF5F0A !important; border-radius:12px; box-shadow:0 2px 8px rgba(255, 95, 10, 0.06);">
              <div class="d-flex align-items-center justify-content-between">
                <span style="font-size:12px; font-weight:700; color:#344054; text-transform:uppercase; letter-spacing:0.5px;">
                  Total Dana Dicairkan
                </span>
                <div style="width:34px; height:34px; border-radius:9px; background:#FFF0E6; color:#EA580C; border:1px solid #FFD6BA; display:flex; align-items:center; justify-content:center; font-size:13.5px;">
                  <i class="fa-solid fa-hand-holding-dollar"></i>
                </div>
              </div>
              <div class="mt-2">
                <h3 style="font-size:1.6rem; font-weight:700; color:#101828; margin:0; letter-spacing:-0.5px;">
                  Rp <?php echo number_format($statTotalDana, 0, ',', '.'); ?>
                </h3>
                <span style="font-size:11.5px; color:#667085;">Akumulasi pencairan tunai berhasil</span>
              </div>
            </div>
          </div>

          <!-- Card 2: Menunggu Verifikasi -->
          <div class="col-12 col-md-4">
            <div class="card h-100 p-3" 
                 style="background:#FFFFFF; border:1px solid #EAECF0; border-radius:12px; box-shadow:0 1px 3px rgba(16,24,40,0.04);">
              <div class="d-flex align-items-center justify-content-between">
                <span style="font-size:12px; font-weight:600; color:#475467; text-transform:uppercase; letter-spacing:0.5px;">
                  Menunggu Verifikasi
                </span>
                <div style="width:34px; height:34px; border-radius:9px; background:#FFF9EB; color:#B54708; border:1px solid #FEDF89; display:flex; align-items:center; justify-content:center; font-size:13.5px;">
                  <i class="fa-solid fa-clock-rotate-left"></i>
                </div>
              </div>
              <div class="mt-2">
                <h3 style="font-size:1.6rem; font-weight:700; color:#B54708; margin:0;">
                  <?php echo number_format($statPending, 0, ',', '.'); ?>
                </h3>
                <span style="font-size:11.5px; color:<?= $statPending > 0 ? '#B54708' : '#98A2B3' ?>; font-weight:500;">
                  <?= $statPending > 0 ? '⚠️ Butuh verifikasi admin' : 'Semua pengajuan telah ditindaklanjuti' ?>
                </span>
              </div>
            </div>
          </div>

          <!-- Card 3: Jadwal Ambil Hari Ini -->
          <div class="col-12 col-md-4">
            <div class="card h-100 p-3" 
                 style="background:#FFFFFF; border:1px solid #EAECF0; border-radius:12px; box-shadow:0 1px 3px rgba(16,24,40,0.04);">
              <div class="d-flex align-items-center justify-content-between">
                <span style="font-size:12px; font-weight:600; color:#475467; text-transform:uppercase; letter-spacing:0.5px;">
                  Jadwal Ambil Hari Ini
                </span>
                <div style="width:34px; height:34px; border-radius:9px; background:#ECFDF3; color:#027A48; border:1px solid #A6F4C5; display:flex; align-items:center; justify-content:center; font-size:13.5px;">
                  <i class="fa-solid fa-calendar-check"></i>
                </div>
              </div>
              <div class="mt-2">
                <h3 style="font-size:1.6rem; font-weight:700; color:#101828; margin:0; letter-spacing:-0.5px;">
                  Rp <?php echo number_format($statDanaAmbilHariIni, 0, ',', '.'); ?>
                </h3>
                <span style="font-size:11.5px; color:#027A48; font-weight:500;">
                  <span style="width:6px; height:6px; border-radius:50%; background:#12B76A; display:inline-block;"></span>
                  <?php echo number_format($statTrxAmbilHariIni, 0, ',', '.'); ?> anggota dijadwalkan ambil kas hari ini
                </span>
              </div>
            </div>
          </div>

        </div>

        <!-- MAIN DATA CARD -->
        <div class="card" style="border:1px solid #EAECF0; border-radius:14px; box-shadow:0 1px 3px rgba(16,24,40,0.04); overflow:hidden;">
          
          <!-- TOOLBAR: Filter Tabs + Jenis Tabungan + Search Bar -->
          <div class="d-flex justify-content-between align-items-center p-3 border-bottom flex-wrap gap-3" style="border-color:#EAECF0 !important; background:#FFFFFF;">
            
            <!-- Filter Status Tabs -->
            <div class="d-flex align-items-center gap-1 p-1 flex-wrap" style="background:#F2F4F7; border-radius:9px;">
              <a href="<?= buildKeluarUrl(1, 'all', $jenisFilter, $searchVal) ?>" 
                 class="status-tab-btn <?= $statusFilter === 'all' ? 'active-tab' : '' ?> shadow-none" 
                 data-status="all">
                Semua (<?= $tabTotalAll ?>)
              </a>
              <a href="<?= buildKeluarUrl(1, 'pending', $jenisFilter, $searchVal) ?>" 
                 class="status-tab-btn tab-pending <?= $statusFilter === 'pending' ? 'active-tab' : '' ?> shadow-none" 
                 data-status="pending">
                Menunggu (<?= $statPending ?>)
              </a>
              <a href="<?= buildKeluarUrl(1, 'approved', $jenisFilter, $searchVal) ?>" 
                 class="status-tab-btn tab-approved <?= $statusFilter === 'approved' ? 'active-tab' : '' ?> shadow-none" 
                 data-status="approved">
                Disetujui (<?= $statApproved ?>)
              </a>
              <a href="<?= buildKeluarUrl(1, 'completed', $jenisFilter, $searchVal) ?>" 
                 class="status-tab-btn tab-completed <?= $statusFilter === 'completed' ? 'active-tab' : '' ?> shadow-none" 
                 data-status="completed">
                Selesai (<?= $statCompleted ?>)
              </a>
              <a href="<?= buildKeluarUrl(1, 'rejected', $jenisFilter, $searchVal) ?>" 
                 class="status-tab-btn tab-rejected <?= $statusFilter === 'rejected' ? 'active-tab' : '' ?> shadow-none" 
                 data-status="rejected">
                Ditolak (<?= $statRejected ?>)
              </a>
            </div>

            <!-- Right Tools: Dropdown Jenis Tabungan + Search Bar -->
            <div class="d-flex align-items-center gap-2 flex-wrap">
              <!-- Filter Jenis Tabungan -->
              <select id="filterJenisTabungan" class="custom-select-modern" style="min-width:170px;">
                <option value="0" <?= $jenisFilter === 0 ? 'selected' : '' ?>>Semua Jenis Tabungan</option>
                <?php foreach ($jenis_list as $jt): ?>
                  <option value="<?php echo (int)$jt['id']; ?>" <?= $jenisFilter === (int)$jt['id'] ? 'selected' : '' ?>>
                    <?php echo htmlspecialchars($jt['nama_jenis']); ?>
                  </option>
                <?php endforeach; ?>
              </select>

              <!-- Search Bar -->
              <div class="search-wrapper" style="width:250px;">
                <div class="input-group" style="height:36px;">
                  <span class="input-group-text bg-white border-end-0" style="border-color:#D0D5DD; border-radius:8px 0 0 8px; padding-left:11px; padding-right:8px; height:36px;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none" stroke="#667085" stroke-width="2" viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                  </span>
                  <input type="text" id="searchKeluar" class="form-control border-start-0" 
                         placeholder="Cari nama, no. HP, ID..." 
                         value="<?= htmlspecialchars($searchVal, ENT_QUOTES, 'UTF-8') ?>"
                         style="border-color:#D0D5DD; border-radius:0 8px 8px 0; font-size:12.5px; height:36px; box-shadow:none;" 
                         autocomplete="off">
                </div>
              </div>
            </div>

          </div>

          <!-- TABLE: SERVER-SIDE DIRECT PHP RENDER (100% RELIABLE) -->
          <div class="table-responsive m-0">
            <table class="table align-middle mb-0 w-100" id="user_data" style="table-layout:fixed;">
              <thead style="background:#F9FAFB !important;">
                <tr style="background:#F9FAFB !important; border-bottom:1px solid #EAECF0 !important;">
                  <th class="text-center" style="background:#F9FAFB !important; border:none !important; border-bottom:1px solid #EAECF0 !important; width:4%; font-size:12px; font-weight:600; color:#475467; text-transform:uppercase; letter-spacing:0.5px; padding:12px 6px;">No</th>
                  <th class="text-center" style="background:#F9FAFB !important; border:none !important; border-bottom:1px solid #EAECF0 !important; width:13%; font-size:12px; font-weight:600; color:#475467; text-transform:uppercase; letter-spacing:0.5px; padding:12px 8px;">Pengajuan</th>
                  <th style="background:#F9FAFB !important; border:none !important; border-bottom:1px solid #EAECF0 !important; width:20%; font-size:12px; font-weight:600; color:#475467; text-transform:uppercase; letter-spacing:0.5px; padding:12px 10px;">Nama Anggota</th>
                  <th class="text-end" style="background:#F9FAFB !important; border:none !important; border-bottom:1px solid #EAECF0 !important; width:14%; font-size:12px; font-weight:600; color:#475467; text-transform:uppercase; letter-spacing:0.5px; padding:12px 10px;">Pencairan</th>
                  <th class="text-center" style="background:#F9FAFB !important; border:none !important; border-bottom:1px solid #EAECF0 !important; width:14%; font-size:12px; font-weight:600; color:#475467; text-transform:uppercase; letter-spacing:0.5px; padding:12px 8px;">Jadwal Ambil</th>
                  <th class="text-center" style="background:#F9FAFB !important; border:none !important; border-bottom:1px solid #EAECF0 !important; width:13%; font-size:12px; font-weight:600; color:#475467; text-transform:uppercase; letter-spacing:0.5px; padding:12px 8px;">Status</th>
                  <th class="text-center" style="background:#F9FAFB !important; border:none !important; border-bottom:1px solid #EAECF0 !important; width:22%; font-size:12px; font-weight:600; color:#475467; text-transform:uppercase; letter-spacing:0.5px; padding:12px 8px;">Aksi</th>
                </tr>
              </thead>
              <tbody>
                <?php if (empty($rowsData)): ?>
                  <tr>
                    <td colspan="7" class="text-center py-5">
                      <div style="width: 52px; height: 52px; border-radius: 50%; background: #F2F4F7; color: #98A2B3; font-size: 22px; display: inline-flex; align-items: center; justify-content: center; margin-bottom: 12px;">
                        <i class="fa-solid fa-inbox"></i>
                      </div>
                      <div class="fw-bold text-dark" style="font-size:14px;">Belum ada permohonan pencairan tabungan tunai kantor</div>
                      <div class="text-muted small mt-1">Coba sesuaikan filter status atau kata kunci pencarian Anda.</div>
                    </td>
                  </tr>
                <?php else: ?>
                  <?php 
                  $seq = $offset + 1;
                  foreach ($rowsData as $r): 
                    $rawCreatedAt = $r['created_at'] ?? null;
                    $rawSchedule  = $r['schedule_date'] ?? null;
                    $approvedRaw  = $r['approved_at'] ?? null;
                    $completedRaw = $r['completed_at'] ?? null;

                    $tanggalDisplay  = formatIndoDateSafe($rawCreatedAt, true);
                    $scheduleDisplay = formatIndoDateSafe($rawSchedule, false);
                    $approvedDisplay  = $approvedRaw ? formatIndoDateSafe($approvedRaw, true) : '-';
                    $completedDisplay = $completedRaw ? formatIndoDateSafe($completedRaw, true) : '-';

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

                    $fotoUrl = getUserPhotoUrl($userId, $r['foto_profil'] ?? null);

                    $jumlahRaw = $r['jumlah'] ?? 0;
                    $formattedJumlah = 'Rp ' . number_format((float)$jumlahRaw, 0, ',', '.');
                    $namaJenis = trim($r['nama_jenis'] ?? 'Tabungan');

                    $statusVal = strtolower(trim($r['status'] ?? 'pending'));

                    $noVal = null;
                    if (isset($r['created_at']) && isset($r['id'])) {
                        $ts = strtotime($r['created_at']);
                        if ($ts === false) $ts = time();
                        $noVal = 'WDR-' . date('Ymd', $ts) . '-' . str_pad($r['id'], 6, '0', STR_PAD_LEFT);
                    }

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

                    $dj = htmlspecialchars($actionPayload, ENT_QUOTES, 'UTF-8');
                    $idKeluar = intval($r['id'] ?? 0);

                    // Format tanggal pengajuan tanggal & jam WIB
                    $tsCreated = strtotime($rawCreatedAt ?? 'now');
                    if ($tsCreated === false) $tsCreated = time();
                    $dCreated = date('j', $tsCreated);
                    $mCreated = intval(date('n', $tsCreated));
                    $yCreated = date('Y', $tsCreated);
                    $bulanCreated = $bulanIndoShort[$mCreated] ?? date('M', $tsCreated);
                  ?>
                  <tr>
                    <!-- Col 0: No -->
                    <td class="text-center" style="color:#667085; font-size:13px; font-weight:500;">
                      <?= $seq++ ?>
                    </td>

                    <!-- Col 1: Pengajuan -->
                    <td class="text-center">
                      <div style="font-weight:600; color:#101828; font-size:12.5px; line-height:1.25;">
                        <?= $dCreated . ' ' . $bulanCreated . ' ' . $yCreated ?>
                      </div>
                      <div style="font-size:11.5px; color:#667085; margin-top:2px;">
                        <?= date('H:i', $tsCreated) ?> WIB
                      </div>
                    </td>

                    <!-- Col 2: Nama Anggota (Orange Avatar / Real Photo) -->
                    <td>
                      <div class="d-flex align-items-center" style="gap:10px;">
                        <?php if (!empty($fotoUrl)): ?>
                          <div style="flex-shrink:0;">
                            <img src="<?= htmlspecialchars($fotoUrl, ENT_QUOTES, 'UTF-8') ?>" 
                                 alt="<?= htmlspecialchars($name, ENT_QUOTES, 'UTF-8') ?>" 
                                 style="width:36px; height:36px; border-radius:50%; object-fit:cover; border:1.5px solid #EAECF0; display:block;" 
                                 onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                            <div style="display:none; width:36px; height:36px; border-radius:50%; background:#FFF0E6; color:#FF5F0A; font-weight:700; font-size:13.5px; align-items:center; justify-content:center; border:1.5px solid #FFD6AE;">
                              <?= htmlspecialchars($initial, ENT_QUOTES, 'UTF-8') ?>
                            </div>
                          </div>
                        <?php else: ?>
                          <div style="width:36px; height:36px; border-radius:50%; background:#FFF0E6; color:#FF5F0A; font-weight:700; font-size:13.5px; display:flex; align-items:center; justify-content:center; border:1.5px solid #FFD6AE; flex-shrink:0;">
                            <?= htmlspecialchars($initial, ENT_QUOTES, 'UTF-8') ?>
                          </div>
                        <?php endif; ?>
                        <div style="overflow:hidden; text-align:left;">
                          <div style="font-weight:600; color:#101828; font-size:13px; line-height:1.3; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;" title="<?= htmlspecialchars($name, ENT_QUOTES, 'UTF-8') ?>">
                            <?= htmlspecialchars($name, ENT_QUOTES, 'UTF-8') ?>
                          </div>
                          <div style="font-size:11.5px; color:#667085; display:flex; align-items:center; gap:4px; margin-top:2px;">
                            <i class="fe fe-phone" style="font-size:11px; color:#98A2B3;"></i>
                            <span><?= htmlspecialchars($phoneDisplay, ENT_QUOTES, 'UTF-8') ?></span>
                          </div>
                        </div>
                      </div>
                    </td>

                    <!-- Col 3: Pencairan -->
                    <td class="text-end">
                      <div style="font-weight:700; color:#101828; font-size:13.5px;"><?= $formattedJumlah ?></div>
                      <div style="margin-top:2px;">
                        <span class="badge" style="background:#F2F4F7; color:#344054; font-size:11px; font-weight:500; padding:2.5px 8px; border-radius:6px; letter-spacing:0.1px;">
                          <?= htmlspecialchars($namaJenis, ENT_QUOTES, 'UTF-8') ?>
                        </span>
                      </div>
                    </td>

                    <!-- Col 4: Jadwal Ambil -->
                    <td class="text-center">
                      <div class="d-flex align-items-center justify-content-center flex-wrap" style="gap:4px;">
                        <span style="font-weight:600; color:#101828; font-size:12.5px;">
                          <?= htmlspecialchars($scheduleDisplay, ENT_QUOTES, 'UTF-8') ?>
                        </span>
                        <?php if ($isScheduleToday): ?>
                          <span class="badge" style="background:#FFF4ED; color:#FF5F0A; border:1px solid #FFE4D6; font-size:10.5px; font-weight:700; padding:2px 6px; border-radius:4px;">
                            Hari Ini
                          </span>
                        <?php endif; ?>
                      </div>
                    </td>

                    <!-- Col 5: Status -->
                    <td class="text-center">
                      <?php if ($statusVal === 'completed' || $statusVal === 'selesai'): ?>
                        <span class="d-inline-flex align-items-center" style="background:#ECFDF3; color:#027A48; border:1px solid #A6F4C5; font-size:11.5px; font-weight:600; padding:4px 10px; border-radius:12px; gap:6px;">
                          <span style="width:6px; height:6px; border-radius:50%; background:#12B76A; display:inline-block; flex-shrink:0;"></span>
                          <span>Selesai</span>
                        </span>
                      <?php elseif ($statusVal === 'approved' || $statusVal === 'disetujui'): ?>
                        <span class="d-inline-flex align-items-center" style="background:#EFF8FF; color:#175CD3; border:1px solid #B2DDFF; font-size:11.5px; font-weight:600; padding:4px 10px; border-radius:12px; gap:6px;">
                          <span style="width:6px; height:6px; border-radius:50%; background:#2E90FA; display:inline-block; flex-shrink:0;"></span>
                          <span>Disetujui</span>
                        </span>
                      <?php elseif ($statusVal === 'pending' || $statusVal === 'menunggu'): ?>
                        <span class="d-inline-flex align-items-center" style="background:#FFFAEB; color:#B54708; border:1px solid #FEDF89; font-size:11.5px; font-weight:600; padding:4px 10px; border-radius:12px; gap:6px;">
                          <span style="width:6px; height:6px; border-radius:50%; background:#F79009; display:inline-block; flex-shrink:0;"></span>
                          <span>Menunggu</span>
                        </span>
                      <?php elseif ($statusVal === 'rejected' || $statusVal === 'ditolak'): ?>
                        <span class="d-inline-flex align-items-center" style="background:#FEF3F2; color:#B42318; border:1px solid #FECDCA; font-size:11.5px; font-weight:600; padding:4px 10px; border-radius:12px; gap:6px;">
                          <span style="width:6px; height:6px; border-radius:50%; background:#F04438; display:inline-block; flex-shrink:0;"></span>
                          <span>Ditolak</span>
                        </span>
                      <?php else: ?>
                        <span class="badge bg-secondary"><?= htmlspecialchars(ucfirst($statusVal), ENT_QUOTES, 'UTF-8') ?></span>
                      <?php endif; ?>
                    </td>

                    <!-- Col 6: Aksi -->
                    <td class="text-center">
                      <div class="d-inline-flex align-items-center justify-content-center" style="gap:5px;">
                        <?php if ($statusVal === 'pending' || $statusVal === 'menunggu'): ?>
                          <button type="button" class="btn btn-sm shadow-none action-approve" 
                                  data-no="<?= htmlspecialchars($noVal, ENT_QUOTES, 'UTF-8') ?>" 
                                  data-detail="<?= $dj ?>" 
                                  title="Setujui Pengajuan" 
                                  style="height:30px; padding:0 10px; border-radius:7px; background:#ECFDF3; border:1px solid #A6F4C5; color:#027A48; display:inline-flex; align-items:center; gap:4px; font-size:12px; font-weight:600;">
                            <i class="fe fe-check"></i> <span>Setujui</span>
                          </button>
                          <button type="button" class="btn btn-sm shadow-none action-reject" 
                                  data-no="<?= htmlspecialchars($noVal, ENT_QUOTES, 'UTF-8') ?>" 
                                  data-detail="<?= $dj ?>" 
                                  title="Tolak Pengajuan" 
                                  style="height:30px; padding:0 10px; border-radius:7px; background:#FEF3F2; border:1px solid #FECDCA; color:#D92D20; display:inline-flex; align-items:center; gap:4px; font-size:12px; font-weight:600;">
                            <i class="fe fe-x"></i> <span>Tolak</span>
                          </button>
                        <?php elseif ($statusVal === 'approved' || $statusVal === 'disetujui'): ?>
                          <button type="button" class="btn btn-sm shadow-none action-complete" 
                                  data-no="<?= htmlspecialchars($noVal, ENT_QUOTES, 'UTF-8') ?>" 
                                  data-detail="<?= $dj ?>" 
                                  title="Serahkan Uang Tunai ke Anggota" 
                                  style="height:30px; padding:0 12px; border-radius:7px; background:#FF5F0A; border:1px solid #FF5F0A; color:#FFFFFF; display:inline-flex; align-items:center; gap:5px; font-size:12px; font-weight:600; box-shadow:0 1px 2px rgba(16,24,40,0.05);">
                            <i class="fe fe-check-circle"></i> <span>Serahkan Kas</span>
                          </button>
                          <a href="detail.php?id=<?= $idKeluar ?>" 
                             class="btn btn-sm shadow-none" 
                             title="Lihat Rincian" 
                             style="height:30px; padding:0 10px; border-radius:7px; background:#FFFFFF; border:1px solid #D0D5DD; color:#344054; display:inline-flex; align-items:center; gap:4px; font-size:12px; font-weight:500; text-decoration:none;">
                            <i class="fe fe-eye"></i> <span>Detail</span>
                          </a>
                        <?php else: ?>
                          <a href="detail.php?id=<?= $idKeluar ?>" 
                             class="btn btn-sm shadow-none" 
                             title="Lihat Rincian" 
                             style="height:30px; padding:0 12px; border-radius:7px; background:#FFFFFF; border:1px solid #D0D5DD; color:#344054; display:inline-flex; align-items:center; gap:4px; font-size:12px; font-weight:500; text-decoration:none;">
                            <i class="fe fe-eye"></i> <span>Detail</span>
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

          <!-- FOOTER: INFO & MODERN ENTERPRISE PAGINATION -->
          <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 p-3 border-top" style="border-color:#EAECF0 !important; background:#FFFFFF;">
            
            <div id="customTableInfo" style="font-size:13px; color:#475467; font-weight:500;">
              <?php if ($totalFiltered > 0): ?>
                Menampilkan <strong style="color:#101828; font-weight:600;"><?= $startDisplay ?></strong> &ndash; <strong style="color:#101828; font-weight:600;"><?= $endDisplay ?></strong> dari <strong style="color:#101828; font-weight:600;"><?= number_format($totalFiltered, 0, ',', '.') ?></strong> permohonan
              <?php else: ?>
                Tidak ada data permohonan
              <?php endif; ?>
            </div>

            <div id="customPaginationWrapper">
              <?php if ($totalPages > 1): ?>
                <nav aria-label="Navigasi Halaman">
                  <ul class="pagination-modern m-0 p-0 d-flex align-items-center list-unstyled" style="gap:5px;">
                    <!-- Tombol Sebelumnya -->
                    <li>
                      <?php if ($page > 1): ?>
                        <a href="<?= buildKeluarUrl($page - 1, $statusFilter, $jenisFilter, $searchVal) ?>" class="btn-pagination-nav" aria-label="Halaman Sebelumnya">
                          <i class="fe fe-chevron-left" style="font-size:13px;"></i>
                          <span class="d-none d-sm-inline">Sebelumnya</span>
                        </a>
                      <?php else: ?>
                        <span class="btn-pagination-nav disabled" aria-disabled="true">
                          <i class="fe fe-chevron-left" style="font-size:13px;"></i>
                          <span class="d-none d-sm-inline">Sebelumnya</span>
                        </span>
                      <?php endif; ?>
                    </li>

                    <!-- Nomor Halaman -->
                    <?php 
                    if ($totalPages <= 7):
                        for ($p = 1; $p <= $totalPages; $p++):
                            if ($p === $page):
                    ?>
                              <li><span class="btn-pagination-num active" aria-current="page"><?= $p ?></span></li>
                            <?php else: ?>
                              <li><a href="<?= buildKeluarUrl($p, $statusFilter, $jenisFilter, $searchVal) ?>" class="btn-pagination-num"><?= $p ?></a></li>
                            <?php endif;
                        endfor;
                    else:
                        // Smart pagination windowing with dots
                        $range = [];
                        $delta = 1;
                        $range[] = 1;
                        for ($i = $page - $delta; $i <= $page + $delta; $i++) {
                            if ($i > 1 && $i < $totalPages) $range[] = $i;
                        }
                        $range[] = $totalPages;

                        $l = null;
                        foreach ($range as $itm):
                            if ($l) {
                                if ($itm - $l === 2) {
                                    $mid = $l + 1;
                                    echo '<li><a href="' . buildKeluarUrl($mid, $statusFilter, $jenisFilter, $searchVal) . '" class="btn-pagination-num">' . $mid . '</a></li>';
                                } elseif ($itm - $l !== 1) {
                                    echo '<li><span class="btn-pagination-num" style="cursor:default; color:#98A2B3; border:none; background:transparent;">&hellip;</span></li>';
                                }
                            }
                            if ($itm === $page) {
                                echo '<li><span class="btn-pagination-num active" aria-current="page">' . $itm . '</span></li>';
                            } else {
                                echo '<li><a href="' . buildKeluarUrl($itm, $statusFilter, $jenisFilter, $searchVal) . '" class="btn-pagination-num">' . $itm . '</a></li>';
                            }
                            $l = $itm;
                        endforeach;
                    endif;
                    ?>

                    <!-- Tombol Selanjutnya -->
                    <li>
                      <?php if ($page < $totalPages): ?>
                        <a href="<?= buildKeluarUrl($page + 1, $statusFilter, $jenisFilter, $searchVal) ?>" class="btn-pagination-nav" aria-label="Halaman Selanjutnya">
                          <span class="d-none d-sm-inline">Selanjutnya</span>
                          <i class="fe fe-chevron-right" style="font-size:13px;"></i>
                        </a>
                      <?php else: ?>
                        <span class="btn-pagination-nav disabled" aria-disabled="true">
                          <span class="d-none d-sm-inline">Selanjutnya</span>
                          <i class="fe fe-chevron-right" style="font-size:13px;"></i>
                        </span>
                      <?php endif; ?>
                    </li>
                  </ul>
                </nav>
              <?php endif; ?>
            </div>

          </div>

        </div>

      </main>
    </div>
  </div>

  <!-- ========================================== -->
  <!-- MODALS SYSTEM (FINTECH / ENTERPRISE GRADE) -->
  <!-- ========================================== -->

  <!-- MODAL APPROVE -->
  <div class="modal fade modal-modern" id="modalApprove" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" style="max-width:440px;">
      <div class="modal-content">
        <div class="modal-header">
          <div class="modal-title-wrapper">
            <div class="modal-icon-badge success">
              <i class="fe fe-check-circle"></i>
            </div>
            <div>
              <h5 class="modal-title-text">Setujui Pencairan</h5>
              <p class="modal-subtitle-text">Konfirmasi persetujuan jadwal ambil tunai kantor</p>
            </div>
          </div>
          <button type="button" class="btn-close-modern" data-bs-dismiss="modal" aria-label="Close">
            <i class="fe fe-x"></i>
          </button>
        </div>
        <div class="modal-body">
          <input type="hidden" id="approve_no_keluar">
          
          <div class="p-3 mb-3" style="background:#F9FAFB; border:1px solid #EAECF0; border-radius:10px;">
            <div class="d-flex justify-content-between align-items-center pb-2 mb-2 border-bottom" style="border-color:#EAECF0 !important;">
              <span style="font-size:12px; color:#667085;">Nama Anggota</span>
              <span id="approve_modal_nama" style="font-size:13px; font-weight:600; color:#101828;">-</span>
            </div>
            <div class="d-flex justify-content-between align-items-center pb-2 mb-2 border-bottom" style="border-color:#EAECF0 !important;">
              <span style="font-size:12px; color:#667085;">Nominal Pencairan</span>
              <span id="approve_modal_nominal" style="font-size:14px; font-weight:700; color:#FF5F0A;">-</span>
            </div>
            <div class="d-flex justify-content-between align-items-center">
              <span style="font-size:12px; color:#667085;">Jadwal Pengambilan</span>
              <span id="approve_modal_jadwal" style="font-size:13px; font-weight:600; color:#101828;">-</span>
            </div>
          </div>

          <div class="d-flex align-items-start gap-2 p-2.5" style="background:#ECFDF3; border:1px solid #A6F4C5; border-radius:8px;">
            <i class="fe fe-info" style="color:#027A48; font-size:14px; margin-top:2px;"></i>
            <span style="font-size:12px; color:#027A48; line-height:1.4;">
              Setelah disetujui, anggota akan menerima notifikasi di aplikasi untuk mengambil uang tunai di kantor Koperasi GAS sesuai jadwal.
            </span>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn-modal-cancel" data-bs-dismiss="modal">Batal</button>
          <button type="button" class="btn shadow-none d-inline-flex align-items-center" id="btn_confirm_approve" 
                  style="gap:6px; background:#12B76A; border:1px solid #12B76A; color:#FFFFFF; border-radius:8px; font-size:13px; font-weight:600; padding:8px 18px;">
            <i class="fe fe-check"></i> Ya, Setujui
          </button>
        </div>
      </div>
    </div>
  </div>

  <!-- MODAL REJECT -->
  <div class="modal fade modal-modern" id="modalReject" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" style="max-width:440px;">
      <div class="modal-content">
        <div class="modal-header">
          <div class="modal-title-wrapper">
            <div class="modal-icon-badge danger">
              <i class="fe fe-x-circle"></i>
            </div>
            <div>
              <h5 class="modal-title-text">Tolak Pencairan</h5>
              <p class="modal-subtitle-text">Beri tahu anggota alasan penolakan</p>
            </div>
          </div>
          <button type="button" class="btn-close-modern" data-bs-dismiss="modal" aria-label="Close">
            <i class="fe fe-x"></i>
          </button>
        </div>
        <div class="modal-body">
          <input type="hidden" id="reject_no_keluar">
          
          <div class="p-3 mb-3" style="background:#F9FAFB; border:1px solid #EAECF0; border-radius:10px;">
            <div class="d-flex justify-content-between align-items-center pb-2 mb-2 border-bottom" style="border-color:#EAECF0 !important;">
              <span style="font-size:12px; color:#667085;">Nama Anggota</span>
              <span id="reject_modal_nama" style="font-size:13px; font-weight:600; color:#101828;">-</span>
            </div>
            <div class="d-flex justify-content-between align-items-center">
              <span style="font-size:12px; color:#667085;">Nominal Pencairan</span>
              <span id="reject_modal_nominal" style="font-size:14px; font-weight:700; color:#D92D20;">-</span>
            </div>
          </div>

          <div class="mb-2">
            <label for="reject_reason" class="form-label" style="font-size:12.5px; font-weight:600; color:#344054;">
              Alasan Penolakan <span style="color:#D92D20;">*</span>
            </label>
            <textarea id="reject_reason" class="form-control" rows="3" placeholder="Tuliskan alasan penolakan untuk anggota..." style="border:1px solid #D0D5DD; border-radius:8px; font-size:13px; box-shadow:none;"></textarea>
            <div id="reject_reason_error" class="text-danger mt-1" style="font-size:11.5px; display:none;">
              Alasan penolakan wajib diisi.
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn-modal-cancel" data-bs-dismiss="modal">Batal</button>
          <button type="button" class="btn shadow-none d-inline-flex align-items-center" id="btn_confirm_reject" 
                  style="gap:6px; background:#D92D20; border:1px solid #D92D20; color:#FFFFFF; border-radius:8px; font-size:13px; font-weight:600; padding:8px 18px;">
            <i class="fe fe-x"></i> Tolak Pencairan
          </button>
        </div>
      </div>
    </div>
  </div>

  <!-- MODAL COMPLETE (PENYERAHAN KAS TUNAI) -->
  <div class="modal fade modal-modern" id="modalComplete" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" style="max-width:440px;">
      <div class="modal-content">
        <div class="modal-header">
          <div class="modal-title-wrapper">
            <div class="modal-icon-badge primary">
              <i class="fe fe-check-square"></i>
            </div>
            <div>
              <h5 class="modal-title-text">Penyerahan Kas Tunai</h5>
              <p class="modal-subtitle-text">Konfirmasi uang tunai telah diserahkan di kantor</p>
            </div>
          </div>
          <button type="button" class="btn-close-modern" data-bs-dismiss="modal" aria-label="Close">
            <i class="fe fe-x"></i>
          </button>
        </div>
        <div class="modal-body">
          <input type="hidden" id="complete_no_keluar">
          
          <div class="p-3 mb-3" style="background:#FFF9F5; border:1.5px solid #FFD6BA; border-radius:10px;">
            <div class="d-flex justify-content-between align-items-center pb-2 mb-2 border-bottom" style="border-color:#FFE4D6 !important;">
              <span style="font-size:12px; color:#667085;">Nama Penerima</span>
              <span id="complete_modal_nama" style="font-size:13px; font-weight:600; color:#101828;">-</span>
            </div>
            <div class="d-flex justify-content-between align-items-center pb-2 mb-2 border-bottom" style="border-color:#FFE4D6 !important;">
              <span style="font-size:12px; color:#667085;">Nominal Kas</span>
              <span id="complete_modal_nominal" style="font-size:15px; font-weight:700; color:#FF5F0A;">-</span>
            </div>
            <div class="d-flex justify-content-between align-items-center">
              <span style="font-size:12px; color:#667085;">Jenis Tabungan</span>
              <span id="complete_modal_jenis" style="font-size:12.5px; font-weight:600; color:#344054;">-</span>
            </div>
          </div>

          <div class="d-flex align-items-start gap-2 p-2.5" style="background:#EFF8FF; border:1px solid #B2DDFF; border-radius:8px;">
            <i class="fe fe-alert-circle" style="color:#175CD3; font-size:14px; margin-top:2px;"></i>
            <span style="font-size:12px; color:#175CD3; line-height:1.4;">
              Pastikan uang tunai fisik telah diterima oleh anggota. Setelah dikonfirmasi, saldo tabungan anggota akan <strong>otomatis berkurang</strong> dan transaksi berstatus selesai.
            </span>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn-modal-cancel" data-bs-dismiss="modal">Batal</button>
          <button type="button" class="btn shadow-none d-inline-flex align-items-center" id="btn_confirm_complete" 
                  style="gap:6px; background:#FF5F0A; border:1px solid #FF5F0A; color:#FFFFFF; border-radius:8px; font-size:13px; font-weight:600; padding:8px 18px;">
            <i class="fe fe-check-circle"></i> Konfirmasi Penyerahan
          </button>
        </div>
      </div>
    </div>
  </div>

  <?php include "../dashboard/js.php"; ?>

  <script src="../../../assets/plugins/notify/js/rainbow.js"></script>
  <script src="../../../assets/plugins/notify/js/jquery.growl.js"></script>

  <script type="text/javascript">
  (function(){
    // Live Debounce Search Handler (Identik approval_users & rekap)
    var searchInput = document.getElementById('searchKeluar');
    if (searchInput) {
      var searchTimer = null;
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
          window.location.href = url.toString();
        }, 400);
      });

      // Fokuskan kursor di ujung teks jika ada nilai pencarian aktif
      if (searchInput.value !== '') {
        var len = searchInput.value.length;
        searchInput.focus();
        searchInput.setSelectionRange(len, len);
      }
    }

    // Filter Jenis Tabungan Dropdown Change Handler
    var selectJenis = document.getElementById('filterJenisTabungan');
    if (selectJenis) {
      selectJenis.addEventListener('change', function() {
        var val = this.value;
        var url = new URL(window.location.href);
        url.searchParams.set('page', '1');
        if (val && parseInt(val) > 0) {
          url.searchParams.set('jenis_tabungan', val);
        } else {
          url.searchParams.delete('jenis_tabungan');
        }
        window.location.href = url.toString();
      });
    }

    // Refresh Button Handler
    $('#btnTopRefresh').on('click', function() {
      var $btn = $(this);
      var $icon = $('#topRefreshIcon');
      $btn.prop('disabled', true);
      $icon.addClass('spin-animation');
      setTimeout(function() {
        window.location.reload();
      }, 300);
    });

    // ===================================
    // ACTION HANDLERS (MODALS & AJAX)
    // ===================================

    // Approve Action
    $(document).on('click', '.action-approve', function(e) {
      e.preventDefault();
      var no = $(this).data('no');
      var raw = $(this).attr('data-detail');
      var p = {};
      try { p = JSON.parse(raw); } catch(err){}

      $('#approve_no_keluar').val(no);
      $('#approve_modal_nama').text(p.nama || '-');
      $('#approve_modal_nominal').text(p.nominal_fmt || '-');
      $('#approve_modal_jadwal').text(p.schedule_date || '-');
      new bootstrap.Modal(document.getElementById('modalApprove')).show();
    });

    $('#btn_confirm_approve').on('click', function() {
      var no = $('#approve_no_keluar').val();
      var $btn = $(this);
      bootstrap.Modal.getInstance(document.getElementById('modalApprove')).hide();
      doAction(no, 'approve', '', $btn);
    });

    // Reject Action
    $(document).on('click', '.action-reject', function(e) {
      e.preventDefault();
      var no = $(this).data('no');
      var raw = $(this).attr('data-detail');
      var p = {};
      try { p = JSON.parse(raw); } catch(err){}

      $('#reject_no_keluar').val(no);
      $('#reject_modal_nama').text(p.nama || '-');
      $('#reject_modal_nominal').text(p.nominal_fmt || '-');
      $('#reject_reason').val('').removeClass('is-invalid');
      $('#reject_reason_error').hide();
      new bootstrap.Modal(document.getElementById('modalReject')).show();
    });

    $('#btn_confirm_reject').on('click', function() {
      var reason = $('#reject_reason').val().trim();
      if (!reason) {
        $('#reject_reason').addClass('is-invalid');
        $('#reject_reason_error').show();
        return;
      }
      var no = $('#reject_no_keluar').val();
      var $btn = $(this);
      bootstrap.Modal.getInstance(document.getElementById('modalReject')).hide();
      doAction(no, 'reject', reason, $btn);
    });

    // Complete Action (Penyerahan Kas Tunai)
    $(document).on('click', '.action-complete', function(e) {
      e.preventDefault();
      var no = $(this).data('no');
      var raw = $(this).attr('data-detail');
      var p = {};
      try { p = JSON.parse(raw); } catch(err){}

      $('#complete_no_keluar').val(no);
      $('#complete_modal_nama').text(p.nama || '-');
      $('#complete_modal_nominal').text(p.nominal_fmt || '-');
      $('#complete_modal_jenis').text(p.jenis_tabungan || '-');
      new bootstrap.Modal(document.getElementById('modalComplete')).show();
    });

    $('#btn_confirm_complete').on('click', function() {
      var no = $('#complete_no_keluar').val();
      var $btn = $(this);
      bootstrap.Modal.getInstance(document.getElementById('modalComplete')).hide();
      doAction(no, 'mark_completed', '', $btn);
    });

    // Ajax Action function
    function doAction(no_keluar, action, catatan, btnElement) {
      var postData = { no_keluar: no_keluar, action: action };
      if (catatan) postData.catatan = catatan;

      if (btnElement && btnElement.length) {
        btnElement.prop('disabled', true);
      }

      $.ajax({
        url: '../../../flutter_api/approve_penarikan.php',
        type: 'POST',
        data: postData,
        dataType: 'json',
        success: function(response) {
          if (response && response.success) {
            if (action === 'reject') {
              $.growl.error({ title: 'Pencairan Ditolak', message: response.message || 'Pencairan ditolak. Notifikasi telah dikirim ke anggota.' });
            } else if (action === 'mark_completed') {
              $.growl.notice({ title: 'Pencairan Selesai', message: response.message || 'Kas tunai telah diserahkan. Saldo tabungan telah terpotong.' });
            } else {
              $.growl.notice({ title: 'Pencairan Disetujui', message: response.message || 'Pencairan disetujui. Anggota dapat mengambil uang tunai di kantor.' });
            }
            setTimeout(function() {
              window.location.reload();
            }, 500);
          } else {
            $.growl.error({ title: 'Gagal', message: (response && response.message) || 'Gagal memproses pencairan. Silakan coba lagi.' });
            if (btnElement && btnElement.length) {
              btnElement.prop('disabled', false);
            }
          }
        },
        error: function(xhr) {
          console.error('Action error:', xhr.status, xhr.responseText);
          $.growl.error({ title: 'Error Server', message: 'Terjadi gangguan koneksi atau server error (' + xhr.status + ').' });
          if (btnElement && btnElement.length) {
            btnElement.prop('disabled', false);
          }
        }
      });
    }

  })();
  </script>

</body>
</html>
