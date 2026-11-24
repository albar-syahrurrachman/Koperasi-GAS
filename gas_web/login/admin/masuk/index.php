<!DOCTYPE html>
<html lang="en" data-bs-theme="auto">

<?php include "../dashboard/head.php"; ?>

<head>
  <!-- TAMBAHAN: CSS UNTUK MODERN ACTION BUTTONS -->
  <!-- Tambahkan line ini sebelum </head> -->
  <link rel="stylesheet" href="../../../assets/css/action_buttons_modern.css">
  <!-- END TAMBAHAN -->
</head>

<body>

  <?php include "../dashboard/icon.php"; ?>
  <?php include "../dashboard/header.php"; ?>

  <?php
  // Koneksi sudah ada dari head.php
  include "../../koneksi/fungsi_indotgl.php";
  include "../../koneksi/fungsi_waktu.php";

  $hariini = date('Y-m-d');
  
  $success_message = null;
  if (session_status() === PHP_SESSION_NONE) {
      session_start();
  }
  if (isset($_SESSION['success_message'])) {
      $success_message = $_SESSION['success_message'];
      unset($_SESSION['success_message']);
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

  // KPI STATS & TAB COUNTERS
  $statTotalDana = 0;
  $statPending   = 0;
  $statDanaHariIni = 0;
  $statTrxHariIni  = 0;
  $tabTotalAll     = 0;
  $tabTotalPending = 0;
  $tabTotalApproved= 0;
  $tabTotalRejected= 0;

  if (isset($con)) {
      $qKPI = $con->query("SELECT 
          COUNT(*) AS total_all,
          COALESCE(SUM(CASE WHEN LOWER(status) IN ('diterima','berhasil','sukses','success','disetujui','diterima_admin') THEN jumlah ELSE 0 END), 0) AS total_dana,
          COALESCE(SUM(CASE WHEN LOWER(status) IN ('menunggu_admin','menunggu_penyerahan','menunggu','pending') THEN 1 ELSE 0 END), 0) AS total_pending,
          COALESCE(SUM(CASE WHEN LOWER(status) IN ('diterima','berhasil','sukses','success','disetujui','diterima_admin') THEN 1 ELSE 0 END), 0) AS count_approved,
          COALESCE(SUM(CASE WHEN LOWER(status) IN ('ditolak','gagal','failed','ditolak_admin') THEN 1 ELSE 0 END), 0) AS count_rejected,
          COALESCE(SUM(CASE WHEN LOWER(status) IN ('diterima','berhasil','sukses','success','disetujui','diterima_admin') AND DATE(tanggal) = CURDATE() THEN jumlah ELSE 0 END), 0) AS dana_hari_ini,
          COALESCE(SUM(CASE WHEN LOWER(status) IN ('diterima','berhasil','sukses','success','disetujui','diterima_admin') AND DATE(tanggal) = CURDATE() THEN 1 ELSE 0 END), 0) AS trx_hari_ini
        FROM mulai_nabung");
      if ($qKPI) {
          $rowKPI = $qKPI->fetch_assoc();
          $tabTotalAll      = intval($rowKPI['total_all'] ?? 0);
          $statTotalDana    = floatval($rowKPI['total_dana'] ?? 0);
          $statPending      = intval($rowKPI['total_pending'] ?? 0);
          $tabTotalPending  = $statPending;
          $tabTotalApproved = intval($rowKPI['count_approved'] ?? 0);
          $tabTotalRejected = intval($rowKPI['count_rejected'] ?? 0);
          $statDanaHariIni  = floatval($rowKPI['dana_hari_ini'] ?? 0);
          $statTrxHariIni   = intval($rowKPI['trx_hari_ini'] ?? 0);
          $qKPI->free();
      }
  }
  ?>

  <!-- TOP HIGH-PRIORITY CSS: ELIMINATE FOUC / FLICKER -->
  <style>
    /* Spin animation for refresh button */
    @keyframes spin-cw {
      0% { transform: rotate(0deg); }
      100% { transform: rotate(360deg); }
    }
    .spin-animation {
      display: inline-block !important;
      animation: spin-cw 0.6s linear infinite !important;
    }

    /* Hide orange horizontal scrollbar and lock table layout */
    .table-responsive {
      overflow-x: hidden !important;
      scrollbar-width: none !important;
      -ms-overflow-style: none !important;
    }
    @media (max-width: 991px) {
      .table-responsive {
        overflow-x: auto !important;
      }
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
    #user_data thead th:before,
    #user_data thead th:after,
    table.dataTable thead > tr > th:before,
    table.dataTable thead > tr > th:after,
    table.dataTable thead > tr > th.sorting:before,
    table.dataTable thead > tr > th.sorting:after,
    table.dataTable thead > tr > th.sorting_asc:before,
    table.dataTable thead > tr > th.sorting_asc:after,
    table.dataTable thead > tr > th.sorting_desc:before,
    table.dataTable thead > tr > th.sorting_desc:after {
      display: none !important;
      content: "" !important;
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
    #user_data tbody tr:hover {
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
      color: #027A48 !important;
    }
    .status-tab-btn.active-tab.tab-rejected {
      color: #B42318 !important;
    }

    /* Modern DataTables Pagination Override */
      /* 4. Modern Professional Pagination (Identik 100% dengan approval_users.php) */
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
  .btn-pagination-nav:hover {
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
    background: transparent;
    border: 1px solid transparent;
    border-radius: 8px;
    text-decoration: none !important;
    transition: all 0.15s ease;
    cursor: pointer;
  }
  .btn-pagination-num:hover {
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
  #user_data_paginate {
    display: none !important;
  }

  .dataTables_paginate {
      padding: 12px 16px !important;
      display: flex !important;
      justify-content: flex-end !important;
      align-items: center !important;
      background: #FFFFFF !important;
    }
    .dataTables_paginate .pagination {
      margin: 0 !important;
      gap: 5px !important;
    }
    .dataTables_paginate .page-item .page-link {
      border-radius: 8px !important;
      border: 1px solid #D0D5DD !important;
      color: #344054 !important;
      font-size: 13px !important;
      font-weight: 500 !important;
      padding: 6px 12px !important;
      background: #FFFFFF !important;
      box-shadow: 0 1px 2px rgba(16, 24, 40, 0.05) !important;
    }
    .dataTables_paginate .page-item.active .page-link {
      background: #FF5F0A !important;
      border-color: #FF5F0A !important;
      color: #FFFFFF !important;
      font-weight: 600 !important;
      box-shadow: 0 1px 3px rgba(255, 95, 10, 0.25) !important;
    }
    .dataTables_paginate .page-item.disabled .page-link {
      background: #F9FAFB !important;
      border-color: #EAECF0 !important;
      color: #D0D5DD !important;
    }

    /* ========================================================
       MODERN MODAL DESIGN SYSTEM (FINTECH / ENTERPRISE GRADE)
       ======================================================== */
    .modal-modern .modal-dialog {
      margin: 1.75rem auto;
    }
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
      background: #FFF4ED;
      border: 1px solid #FFE4D6;
      display: flex;
      align-items: center;
      justify-content: center;
      color: #FF5F0A;
      font-size: 16px;
      flex-shrink: 0;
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
      max-height: calc(85vh - 150px);
      overflow-y: auto;
    }
    .modal-modern .form-group-item {
      margin-bottom: 16px;
    }
    .modal-modern .form-group-item:last-child {
      margin-bottom: 0;
    }
    .modal-modern .form-label-modern {
      font-size: 12.5px !important;
      font-weight: 600 !important;
      color: #344054 !important;
      margin-bottom: 6px !important;
      display: flex;
      align-items: center;
      justify-content: space-between;
    }
    .modal-modern .form-label-modern .req-star {
      color: #F04438;
      margin-left: 2px;
    }
    .modal-modern .form-label-modern .label-hint {
      font-size: 11px;
      font-weight: 400;
      color: #98A2B3;
    }
    .modal-modern .form-control-modern,
    .modal-modern .form-select-modern {
      height: 42px !important;
      border: 1px solid #D0D5DD !important;
      border-radius: 8px !important;
      font-size: 13px !important;
      color: #101828 !important;
      padding: 8px 12px !important;
      background-color: #FFFFFF !important;
      transition: border-color 0.15s ease, box-shadow 0.15s ease !important;
      width: 100% !important;
      box-shadow: 0 1px 2px rgba(16, 24, 40, 0.05);
    }
    .modal-modern .form-control-modern:focus,
    .modal-modern .form-select-modern:focus {
      border-color: #FF5F0A !important;
      outline: none !important;
      box-shadow: 0 0 0 3px rgba(255, 95, 10, 0.14) !important;
    }
    .modal-modern .form-control-modern[readonly],
    .modal-modern .form-control-modern[disabled],
    .modal-modern .form-select-modern[disabled] {
      background-color: #F8FAFC !important;
      border-color: #EAECF0 !important;
      color: #475467 !important;
      cursor: not-allowed !important;
      box-shadow: none !important;
    }
    .modal-modern textarea.form-control-modern {
      height: auto !important;
      min-height: 72px !important;
      padding: 10px 12px !important;
      resize: vertical;
    }
    .modal-modern .input-group-modern {
      display: flex;
      width: 100%;
    }
    .modal-modern .input-group-modern .input-addon-rp {
      background-color: #F8FAFC;
      border: 1px solid #D0D5DD;
      border-right: none;
      border-radius: 8px 0 0 8px;
      padding: 0 14px;
      font-size: 13px;
      font-weight: 600;
      color: #475467;
      display: flex;
      align-items: center;
    }
    .modal-modern .input-group-modern .form-control-modern {
      border-radius: 0 8px 8px 0 !important;
      font-weight: 600;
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
    .modal-modern .btn-modal-submit {
      background: #FF5F0A !important;
      border: 1px solid #FF5F0A !important;
      border-radius: 8px !important;
      padding: 8px 18px !important;
      font-size: 13px !important;
      font-weight: 600 !important;
      color: #FFFFFF !important;
      box-shadow: 0 1px 2px rgba(16, 24, 40, 0.05) !important;
      display: inline-flex !important;
      align-items: center !important;
      gap: 6px !important;
      transition: all 0.15s ease !important;
      cursor: pointer;
    }
    .modal-modern .btn-modal-submit:hover {
      background: #E04F00 !important;
      border-color: #E04F00 !important;
      color: #FFFFFF !important;
      box-shadow: 0 4px 6px -1px rgba(255, 95, 10, 0.25) !important;
    }

    /* Select2 customizations for Setor Manual inside modal */
    .modal-modern .select2-container { width: 100% !important; }
    .modal-modern .select2-container--default .select2-selection--single {
      height: 42px !important;
      padding: 0 12px !important;
      font-size: 13px !important;
      border: 1px solid #D0D5DD !important;
      border-radius: 8px !important;
      display: flex !important;
      align-items: center !important;
      background-color: #FFFFFF !important;
      box-shadow: 0 1px 2px rgba(16, 24, 40, 0.05) !important;
    }
    .modal-modern .select2-container--default .select2-selection--single .select2-selection__rendered {
      line-height: 40px !important;
      padding-left: 0 !important;
      color: #101828 !important;
      font-size: 13px !important;
    }
    .modal-modern .select2-container--default .select2-selection--single .select2-selection__arrow {
      height: 40px !important;
      right: 10px !important;
    }
    .modal-modern .select2-container--default.select2-container--open .select2-selection--single,
    .modal-modern .select2-container--default.select2-container--focus .select2-selection--single {
      border-color: #FF5F0A !important;
      box-shadow: 0 0 0 3px rgba(255, 95, 10, 0.14) !important;
    }
    .select2-dropdown {
      border: 1px solid #EAECF0 !important;
      border-radius: 8px !important;
      box-shadow: 0 10px 25px -5px rgba(16,24,40,0.1) !important;
    }
    .select2-search--dropdown .select2-search__field {
      border: 1px solid #D0D5DD !important;
      border-radius: 6px !important;
      font-size: 12.5px !important;
      padding: 6px 10px !important;
    }
    .select2-results__option--highlighted[aria-selected] {
      background-color: #FFF4ED !important;
      color: #FF5F0A !important;
      font-weight: 500 !important;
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
              Setoran Tabungan
            </h3>
            <div class="d-flex align-items-center gap-2 flex-wrap" style="font-size:13px; color:#475467;">
              <span style="font-weight:600; color:#344054;"><?php echo $tanggalIndonesia; ?></span>
              <span style="color:#D0D5DD;">&bull;</span>
              <span>Pusat verifikasi, pencatatan, dan rekonsiliasi setoran dana tabungan Koperasi GAS</span>
            </div>
          </div>
          <div class="btn-toolbar mb-2 mb-md-0 d-flex gap-2">
            <a href="tambah.php" class="btn btn-sm d-flex align-items-center shadow-none" 
               style="gap:6px !important; border-radius:8px; font-weight:600; font-size:12.5px; padding:7px 14px; background:#FF5F0A; border:1px solid #FF5F0A; color:#FFFFFF; text-decoration:none;">
              <i class="fe fe-plus-circle" style="font-size:13px;"></i> Setor Manual
            </a>
          </div>
        </div>

        <?php if (!empty($success_message)): ?>
        <div id="successAlert" class="alert alert-success d-flex align-items-center gap-2 mb-4" style="border-radius:10px; font-size:13px; font-weight:500;">
          <span>✓</span> <span><?php echo htmlspecialchars($success_message, ENT_QUOTES, 'UTF-8'); ?></span>
        </div>
        <?php endif; ?>

        <!-- MINI KPI SUMMARY CARDS -->
        <div class="row g-3 mb-4">
          
          <!-- Card 1: Total Dana Masuk -->
          <div class="col-12 col-md-4">
            <div class="card h-100 p-3" 
                 style="background:linear-gradient(135deg, #FFFFFF 0%, #FFF9F5 100%); border:1.5px solid #FFD6BA; border-left:4px solid #FF5F0A !important; border-radius:12px; box-shadow:0 2px 8px rgba(255, 95, 10, 0.06);">
              <div class="d-flex align-items-center justify-content-between">
                <span style="font-size:12px; font-weight:700; color:#344054; text-transform:uppercase; letter-spacing:0.5px;">
                  Total Dana Masuk
                </span>
                <div style="width:34px; height:34px; border-radius:9px; background:#FFF0E6; color:#EA580C; border:1px solid #FFD6BA; display:flex; align-items:center; justify-content:center; font-size:13.5px;">
                  <i class="fa-solid fa-vault"></i>
                </div>
              </div>
              <div class="mt-2">
                <h3 style="font-size:1.6rem; font-weight:700; color:#101828; margin:0; letter-spacing:-0.5px;">
                  Rp <?php echo number_format($statTotalDana, 0, ',', '.'); ?>
                </h3>
                <span style="font-size:11.5px; color:#667085;">Akumulasi saldo setoran berhasil</span>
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
                  <?= $statPending > 0 ? '⚠️ Butuh persetujuan admin segera' : 'Semua transaksi telah diproses' ?>
                </span>
              </div>
            </div>
          </div>

          <!-- Card 3: Setoran Hari Ini -->
          <div class="col-12 col-md-4">
            <div class="card h-100 p-3" 
                 style="background:#FFFFFF; border:1px solid #EAECF0; border-radius:12px; box-shadow:0 1px 3px rgba(16,24,40,0.04);">
              <div class="d-flex align-items-center justify-content-between">
                <span style="font-size:12px; font-weight:600; color:#475467; text-transform:uppercase; letter-spacing:0.5px;">
                  Setoran Hari Ini
                </span>
                <div style="width:34px; height:34px; border-radius:9px; background:#ECFDF3; color:#027A48; border:1px solid #A6F4C5; display:flex; align-items:center; justify-content:center; font-size:13.5px;">
                  <i class="fa-solid fa-chart-line"></i>
                </div>
              </div>
              <div class="mt-2">
                <h3 style="font-size:1.6rem; font-weight:700; color:#101828; margin:0; letter-spacing:-0.5px;">
                  Rp <?php echo number_format($statDanaHariIni, 0, ',', '.'); ?>
                </h3>
                <span style="font-size:11.5px; color:#027A48; font-weight:500;">
                  <span style="width:6px; height:6px; border-radius:50%; background:#12B76A; display:inline-block;"></span>
                  <?php echo number_format($statTrxHariIni, 0, ',', '.'); ?> transaksi disetujui hari ini
                </span>
              </div>
            </div>
          </div>

        </div>

        <!-- MAIN DATA CARD -->
        <div class="card" style="border:1px solid #EAECF0; border-radius:14px; box-shadow:0 1px 3px rgba(16,24,40,0.04); overflow:hidden;">
          
          <!-- TOOLBAR: Filter Tabs + Search + Refresh -->
          <div class="d-flex justify-content-between align-items-center p-3 border-bottom flex-wrap gap-3" style="border-color:#EAECF0 !important; background:#FFFFFF;">
            
            <!-- Filter Status Tabs -->
            <div class="d-flex align-items-center gap-1 p-1" style="background:#F2F4F7; border-radius:9px;">
              <button type="button" class="status-tab-btn active-tab shadow-none" data-status="all">
                Semua (<?= $tabTotalAll ?>)
              </button>
              <button type="button" class="status-tab-btn tab-pending shadow-none" data-status="pending">
                Menunggu (<?= $tabTotalPending ?>)
              </button>
              <button type="button" class="status-tab-btn tab-approved shadow-none" data-status="approved">
                Disetujui (<?= $tabTotalApproved ?>)
              </button>
              <button type="button" class="status-tab-btn tab-rejected shadow-none" data-status="rejected">
                Ditolak (<?= $tabTotalRejected ?>)
              </button>
            </div>

            <!-- Right Tools: Refresh + Search Bar -->
            <div class="d-flex align-items-center gap-2 flex-wrap">
              <!-- Refresh Button -->
              <button type="button" id="btnRefreshMasuk" class="btn btn-sm shadow-none d-flex align-items-center" 
                      title="Segarkan data setoran"
                      style="gap:6px !important; background:#FFFFFF; border:1px solid #D0D5DD; border-radius:8px; font-size:12.5px; font-weight:500; color:#344054; height:36px; padding:0 12px; transition:all 0.15s ease;">
                <i class="fe fe-rotate-cw" id="refreshIcon" style="font-size:12px; color:#667085;"></i>
                <span>Refresh</span>
              </button>

              <!-- Search Bar -->
              <div class="search-wrapper" style="width:260px;">
                <div class="input-group" style="height:36px;">
                  <span class="input-group-text bg-white border-end-0" style="border-color:#D0D5DD; border-radius:8px 0 0 8px; padding-left:11px; padding-right:8px; height:36px;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none" stroke="#667085" stroke-width="2" viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                  </span>
                  <input type="text" id="searchMasuk" class="form-control border-start-0" placeholder="Cari nama, nomor HP..." style="border-color:#D0D5DD; border-radius:0 8px 8px 0; font-size:12.5px; height:36px; box-shadow:none;" autocomplete="off">
                </div>
              </div>
            </div>

          </div>

          <!-- TABLE -->
          <div class="table-responsive m-0">
            <table class="table align-middle mb-0 w-100" id="user_data" style="table-layout:fixed;">
              <thead style="background:#F9FAFB !important;">
                <tr style="background:#F9FAFB !important; border-bottom:1px solid #EAECF0 !important;">
                  <th class="text-center" style="background:#F9FAFB !important; border:none !important; border-bottom:1px solid #EAECF0 !important; width:5%; font-size:12px; font-weight:600; color:#475467; text-transform:uppercase; letter-spacing:0.5px; padding:12px 8px;">No</th>
                  <th class="text-center" style="background:#F9FAFB !important; border:none !important; border-bottom:1px solid #EAECF0 !important; width:14%; font-size:12px; font-weight:600; color:#475467; text-transform:uppercase; letter-spacing:0.5px; padding:12px 8px;">Tanggal</th>
                  <th style="background:#F9FAFB !important; border:none !important; border-bottom:1px solid #EAECF0 !important; width:25%; font-size:12px; font-weight:600; color:#475467; text-transform:uppercase; letter-spacing:0.5px; padding:12px 14px;">Nama Anggota</th>
                  <th class="text-center" style="background:#F9FAFB !important; border:none !important; border-bottom:1px solid #EAECF0 !important; width:15%; font-size:12px; font-weight:600; color:#475467; text-transform:uppercase; letter-spacing:0.5px; padding:12px 8px;">Jenis Tabungan</th>
                  <th class="text-end" style="background:#F9FAFB !important; border:none !important; border-bottom:1px solid #EAECF0 !important; width:14%; font-size:12px; font-weight:600; color:#475467; text-transform:uppercase; letter-spacing:0.5px; padding:12px 14px;">Jumlah</th>
                  <th class="text-center" style="background:#F9FAFB !important; border:none !important; border-bottom:1px solid #EAECF0 !important; width:11%; font-size:12px; font-weight:600; color:#475467; text-transform:uppercase; letter-spacing:0.5px; padding:12px 8px;">Status</th>
                  <th class="text-center" style="background:#F9FAFB !important; border:none !important; border-bottom:1px solid #EAECF0 !important; width:16%; font-size:12px; font-weight:600; color:#475467; text-transform:uppercase; letter-spacing:0.5px; padding:12px 8px;">Aksi</th>
                </tr>
              </thead>
              <tbody></tbody>
            </table>
          </div>

          <!-- FOOTER: Info & Pagination Identik approval_users.php (Photo 4) -->
          <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 p-3 border-top" style="border-color:#EAECF0 !important; background:#FFFFFF;">
            <div id="customTableInfo" style="font-size:13px; color:#475467; font-weight:500;">
              Menampilkan data transaksi
            </div>
            <div id="customPaginationWrapper"></div>
          </div>

        </div>


      </main>


    </div>
  </div>

  <?php include "../dashboard/js.php"; ?>

  <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />

  <script src="../../../assets/plugins/datatable/js/jquery.dataTables.min.js"></script>
  <script src="../../../assets/plugins/datatable/js/dataTables.bootstrap5.js"></script>
  <script src="../../../assets/plugins/datatable/js/dataTables.buttons.min.js"></script>
  <script src="../../../assets/plugins/datatable/js/buttons.bootstrap5.min.js"></script>
  <script src="../../../assets/plugins/datatable/js/jszip.min.js"></script>
  <script src="../../../assets/plugins/datatable/pdfmake/pdfmake.min.js"></script>
  <script src="../../../assets/plugins/datatable/pdfmake/vfs_fonts.js"></script>
  <script src="../../../assets/plugins/datatable/js/buttons.html5.min.js"></script>
  <script src="../../../assets/plugins/datatable/js/buttons.print.min.js"></script>
  <script src="../../../assets/plugins/datatable/js/buttons.colVis.min.js"></script>
  <script src="../../../assets/plugins/datatable/dataTables.responsive.min.js"></script>
  <script src="../../../assets/plugins/datatable/responsive.bootstrap5.min.js"></script>
  <script src="../../../assets/js/table-data.js"></script>

  <script src="../../../assets/plugins/notify/js/rainbow.js"></script>
  <script src="../../../assets/plugins/notify/js/jquery.growl.js"></script>
  <script src="../../../assets/plugins/notify/js/notifIt.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

  <script type="text/javascript" language="javascript">
    var currentFilter = 'all';
    var pendingActionId = null;
    var pendingActionType = null;

    function setFilter(f) {
      currentFilter = f || 'all';
      if (typeof dataTable !== 'undefined' && dataTable.ajax) { dataTable.ajax.reload(); }
    }

    $(document).on('click', '#modal_confirm_reject_yes_btn', function(e) {
      e.preventDefault();
      if (!pendingActionId) return;
      
      var id = pendingActionId;
      var $row = $('#user_data').find('[data-id="' + id + '"]').closest('tr');
      
      $.ajax({
        url: '/gas_web/flutter_api/admin_verifikasi_mulai_nabung.php',
        method: 'POST',
        dataType: 'json',
        data: { id_mulai_nabung: id, action: 'tolak' },
        success: function(j) {
          if (j && j.success) {
            var statusCol = $row.find('td:eq(4)');
            if (statusCol.length) { statusCol.html('<span class="badge bg-danger">ditolak</span>'); statusCol.attr('title','ditolak'); }
            var actionCol = $row.find('td:eq(5)');
            if (actionCol.length) { actionCol.html('<span class="text-muted">-</span>'); }
            $row.find('.btn-reject, .btn-approve').prop('disabled', true).css('opacity','0.5');
            if (typeof dataTable !== 'undefined' && dataTable.ajax) { dataTable.ajax.reload(null, false); }
            $.growl.error({ title: 'Ditolak', message: 'Setoran tabungan berhasil ditolak' });
          } else {
            $.growl.error({ title: 'Gagal', message: (j && j.message) ? j.message : 'Gagal memproses verifikasi' });
          }
        },
        error: function(xhr, status, err) {
          var msg = 'Request gagal';
          try {
            var txt = xhr && xhr.responseText ? xhr.responseText.trim() : '';
            if (txt) {
              var parsed = null;
              try { parsed = JSON.parse(txt); } catch(e) { parsed = null; }
              if (parsed && parsed.message) msg = parsed.message;
              else msg = txt.length > 200 ? txt.substr(0,200) + '...' : txt;
            }
          } catch(e){}
          $.growl.error({ title: 'Error', message: msg });
        },
        complete: function() {
          pendingActionId = null;
          pendingActionType = null;
          var modalEl = document.getElementById('modal_confirm_reject');
          var modal = bootstrap.Modal.getInstance(modalEl);
          if (modal) modal.hide();
        }
      });
    });

    $(document).on('click', '#modal_confirm_approve_yes_btn', function(e) {
      e.preventDefault();
      if (!pendingActionId) return;
      
      var id = pendingActionId;
      pendingActionId = null;
      pendingActionType = null;
      
      var modalEl = document.getElementById('modal_confirm_approve');
      var modal = bootstrap.Modal.getInstance(modalEl);
      if (modal) modal.hide();
      
      window.location.href = './confirm_topup.php?id=' + encodeURIComponent(id);
    });

    var currentSearch = '';

    var dataTable = $('#user_data').DataTable({
      "processing": false,
      "serverSide": true,
      "ordering": false,
      "order": [],
      "pageLength": 10,
      "lengthChange": false,
      "responsive": false,
      "autoWidth": false,
      "language": {
        "sEmptyTable": "Tidak ada data setoran yang tersedia.",
        "oPaginate": { "sPrevious": "« Sebelumnya", "sNext": "Selanjutnya »" }
      },
      "ajax": {
        url: "/gas_web/login/function/fetch_masuk.php",
        type: "POST",
        data: function(d) {
          d.status_filter = currentFilter;
          d.search = { value: currentSearch };
        },
        error: function(xhr, status, error) {
          console.error('DataTables Ajax error:', status, error);
        }
      },
      "columnDefs": [
        { "targets": [0,1,3,5,6], "className": "text-center", "orderable": false },
        { "targets": 2, "className": "text-start", "orderable": false },
        { "targets": 4, "className": "text-end", "orderable": false }
      ],
      "drawCallback": function(settings) {
        var api = this.api();
        var pageInfo = api.page.info();
        api.column(0, {page: 'current'}).nodes().each(function(cell, i) {
          cell.innerHTML = '<span style="color:#667085; font-size:13px; font-weight:500;">' + (pageInfo.start + i + 1) + '</span>';
        });
        if (typeof initTooltips === 'function') initTooltips();
        renderCustomPagination(api);
      },
      "dom": "rtp",
      "bPaginate": true,
      "bInfo": false
    });

    // Filter Tabs Handler
    $('.status-tab-btn').on('click', function(e) {
      e.preventDefault();
      $('.status-tab-btn').removeClass('active-tab');
      $(this).addClass('active-tab');
      currentFilter = $(this).data('status');
      dataTable.ajax.reload();
    });

    // Search Input with Debounce Handler
    var searchTimer = null;
    $('#searchMasuk').on('input', function() {
      clearTimeout(searchTimer);
      var val = $(this).val().trim();
      searchTimer = setTimeout(function() {
        currentSearch = val;
        dataTable.ajax.reload();
      }, 400);
    });

    // Refresh Data Handler with smooth spinner
    $('#btnRefreshMasuk').on('click', function() {
      var $btn = $(this);
      var $icon = $('#refreshIcon');
      $btn.prop('disabled', true);
      $icon.addClass('spin-animation');
      setTimeout(function() {
        window.location.reload();
      }, 300);
    });

      function renderCustomPagination(api) {
    var pageInfo = api.page.info();
    var totalRecords = pageInfo.recordsDisplay;
    var current = pageInfo.page + 1; // 1-based index
    var totalPages = pageInfo.pages || 1;
    var start = totalRecords > 0 ? (pageInfo.start + 1) : 0;
    var end = pageInfo.end || 0;

    // 1. Info di sisi kiri footer (Sesuai Foto 4)
    if (totalRecords > 0) {
      $('#customTableInfo').html('Menampilkan <strong style="color:#101828; font-weight:600;">' + start + '</strong> &ndash; <strong style="color:#101828; font-weight:600;">' + end + '</strong> dari <strong style="color:#101828; font-weight:600;">' + totalRecords.toLocaleString('id-ID') + '</strong> transaksi');
    } else {
      $('#customTableInfo').html('Tidak ada data transaksi');
    }

    // 2. Tombol Navigasi di sisi kanan footer (Identik 100% Foto 4)
    if (totalPages <= 1) {
      $('#customPaginationWrapper').html('');
      return;
    }

    var html = '<nav aria-label="Navigasi Halaman">';
    html += '<ul class="pagination-modern m-0 p-0 d-flex align-items-center list-unstyled" style="gap:5px;">';

    // Tombol Sebelumnya
    if (current > 1) {
      html += '<li><button type="button" class="btn-pagination-nav" onclick="goToCustomPage(' + (current - 2) + ')" aria-label="Halaman Sebelumnya"><i class="fe fe-chevron-left" style="font-size:13px;"></i><span class="d-none d-sm-inline">Sebelumnya</span></button></li>';
    } else {
      html += '<li><span class="btn-pagination-nav disabled" aria-disabled="true"><i class="fe fe-chevron-left" style="font-size:13px;"></i><span class="d-none d-sm-inline">Sebelumnya</span></span></li>';
    }

    // Nomor-nomor halaman dengan Smart Ellipsis
    if (totalPages <= 7) {
      for (var p = 1; p <= totalPages; p++) {
        if (p === current) {
          html += '<li><span class="btn-pagination-num active" aria-current="page">' + p + '</span></li>';
        } else {
          html += '<li><button type="button" class="btn-pagination-num" onclick="goToCustomPage(' + (p - 1) + ')">' + p + '</button></li>';
        }
      }
    } else {
      var delta = 1;
      var range = [];
      var rangeWithDots = [];
      var l;

      range.push(1);
      for (var i = current - delta; i <= current + delta; i++) {
        if (i > 1 && i < totalPages) {
          range.push(i);
        }
      }
      range.push(totalPages);

      for (var k = 0; k < range.length; k++) {
        var item = range[k];
        if (l) {
          if (item - l === 2) {
            rangeWithDots.push(l + 1);
          } else if (item - l !== 1) {
            rangeWithDots.push('...');
          }
        }
        rangeWithDots.push(item);
        l = item;
      }

      for (var j = 0; j < rangeWithDots.length; j++) {
        var itm = rangeWithDots[j];
        if (itm === '...') {
          html += '<li><span class="btn-pagination-num" style="cursor:default; color:#98A2B3;">&hellip;</span></li>';
        } else if (itm === current) {
          html += '<li><span class="btn-pagination-num active" aria-current="page">' + itm + '</span></li>';
        } else {
          html += '<li><button type="button" class="btn-pagination-num" onclick="goToCustomPage(' + (itm - 1) + ')">' + itm + '</button></li>';
        }
      }
    }

    // Tombol Selanjutnya
    if (current < totalPages) {
      html += '<li><button type="button" class="btn-pagination-nav" onclick="goToCustomPage(' + current + ')" aria-label="Halaman Selanjutnya"><span class="d-none d-sm-inline">Selanjutnya</span><i class="fe fe-chevron-right" style="font-size:13px;"></i></button></li>';
    } else {
      html += '<li><span class="btn-pagination-nav disabled" aria-disabled="true"><span class="d-none d-sm-inline">Selanjutnya</span><i class="fe fe-chevron-right" style="font-size:13px;"></i></span></li>';
    }

    html += '</ul></nav>';
    $('#customPaginationWrapper').html(html);
  }

  function goToCustomPage(pageIdx) {
    if (window.dataTable) {
      window.dataTable.page(pageIdx).draw('page');
    }
  }

  function approveMasuk(id){
      pendingActionId = id;
      pendingActionType = 'approve';
      var modalEl = document.getElementById('modal_confirm_approve');
      var modal = new bootstrap.Modal(modalEl);
      modal.show();
    }

    function rejectMasuk(id){
      pendingActionId = id;
      pendingActionType = 'reject';
      var modalEl = document.getElementById('modal_confirm_reject');
      var modal = new bootstrap.Modal(modalEl);
      modal.show();
    }

    function showDetailMasuk(e, el){
      e.preventDefault();
      var id = el.getAttribute('data-id');
      $('#myModal').modal('show');
      $.ajax({
        type: 'post',
        url: 'detail_masuk.php',
        data: { no_masuk: id },
        success: function(data){ $('.fetched-data').html(data); },
        error: function(xhr){ $('.fetched-data').html('<div class="text-danger">Gagal mengambil detail: ' + (xhr.responseText || 'Server error') + '</div>'); }
      });
    }

    function editMasuk(id) {
      $.ajax({
        url: 'get_edit_masuk.php',
        type: 'GET',
        data: { id: id },
        dataType: 'json',
        success: function(res) {
          if (res.success && res.data) {
            var d = res.data;
            $('#editId').val(d.id_mulai_nabung);
            $('#editNamaPengguna').val(d.nama_pengguna);
            if (d.tanggal) {
              $('#editTanggal').val(d.tanggal.substring(0, 10));
            }
            $('#editJenisTabungan').val(d.jenis_tabungan);
            $('#editJumlah').val(d.jumlah);
            $('#editStatus').val(d.status);
            var st = (d.status || 'berhasil');
            $('#editStatusDisplay').val(st.charAt(0).toUpperCase() + st.slice(1));
            $('#editKeterangan').val(d.keterangan || '');
            var modal = new bootstrap.Modal(document.getElementById('modalEditMasuk'));
            modal.show();
          } else {
            $.growl.error({ title: 'Error', message: res.message || 'Gagal memuat data' });
          }
        },
        error: function() {
          $.growl.error({ title: 'Error', message: 'Gagal menghubungi server' });
        }
      });
    }
    $(document).off('click', '#btnSimpanEdit').on('click', '#btnSimpanEdit', function() {
      var id      = $('#editId').val();
      var tanggal = $('#editTanggal').val();
      var jenis   = $('#editJenisTabungan').val();
      var jumlah  = $('#editJumlah').val();
      var status  = $('#editStatus').val();
      var ket     = $('#editKeterangan').val();

      if (!tanggal || !jenis || !jumlah) {
        $.growl.error({ title: 'Error', message: 'Semua field wajib diisi' });
        return;
      }

      $.ajax({
        url: 'save_edit_masuk.php',
        type: 'POST',
        data: { id_mulai_nabung: id, tanggal: tanggal, jenis_tabungan: jenis, jumlah: jumlah, status: status, keterangan: ket },
        dataType: 'json',
        success: function(res) {
          if (res.success) {
            $.growl.notice({ title: 'Berhasil ✓', message: 'Data setoran berhasil diperbarui' });
            var modal = bootstrap.Modal.getInstance(document.getElementById('modalEditMasuk'));
            if (modal) modal.hide();
            if (typeof dataTable !== 'undefined') dataTable.ajax.reload(null, false);
          } else {
            $.growl.error({ title: 'Gagal', message: res.message || 'Gagal menyimpan' });
          }
        },
        error: function(xhr) {
          console.error('AJAX error:', xhr.responseText);
          $.growl.error({ title: 'Error', message: 'Gagal menghubungi server' });
        }
      });
    });
 
    $(document).on('click', '.btn-edit', function(e) {
      e.preventDefault();
      var id = $(this).data('id');
      editMasuk(id);
    });

    $(document).on('click', '.btn-approve', function(e) {
      e.preventDefault();
      var id = $(this).data('id');
      approveMasuk(id);
    });

    $(document).on('click', '.btn-reject', function(e) {
      e.preventDefault();
      var id = $(this).data('id');
      rejectMasuk(id);
    });
  </script>

  <script>
    function initTooltips() {
      try {
        var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
        tooltipTriggerList.forEach(function (el) {
          if (typeof bootstrap !== 'undefined' && bootstrap.Tooltip) {
            if (!el._tooltipInit) {
              new bootstrap.Tooltip(el);
              el._tooltipInit = true;
            }
          }
        });
      } catch (e) {
        console.error('Tooltip init error', e);
      }
    }

    $(document).on('draw.dt', '#user_data', function() {
      initTooltips();
    });

    <?php if ($success_message): ?>
      setTimeout(function() {
        $.growl.notice({
          title: 'Berhasil',
          message: '<?php echo htmlspecialchars(addslashes($success_message), ENT_QUOTES, 'UTF-8'); ?>'
        });
      }, 500);
    <?php endif; ?>

    document.addEventListener('DOMContentLoaded', function() { setTimeout(initTooltips, 300); });
  </script>

  <style>
    #user_data_wrapper .table-responsive { overflow: visible !important; }
    #user_data .dropdown-menu, body > .dropdown-menu { z-index: 3000 !important; }
  </style>

  <script>
  (function(){
    $(document).off('show.bs.dropdown', '#user_data .dropdown').on('show.bs.dropdown', '#user_data .dropdown', function(e){
      var $dropdown = $(this);
      var $toggle = $dropdown.find('.dropdown-toggle');
      var $menu = $dropdown.find('.dropdown-menu');
      if (!$menu.length || !$toggle.length) return;
      try {
        $menu.data('__orig_parent', $menu.parent());
        $menu.appendTo('body').css({ position: 'absolute', display: 'block', zIndex: 3000 });
        var rect = $toggle[0].getBoundingClientRect();
        var mw = $menu.outerWidth();
        var left = rect.left + window.scrollX;
        if (left + mw > window.scrollX + window.innerWidth) {
          left = rect.right + window.scrollX - mw;
        }
        if (left < window.scrollX + 5) left = window.scrollX + 5;
        var top = rect.bottom + window.scrollY;
        $menu.css({ left: left + 'px', top: top + 'px' }).attr('data-appended-to-body','1');
      } catch (err) { console.error('dropdown move error', err); }
    });

    $(document).off('hide.bs.dropdown', '#user_data .dropdown').on('hide.bs.dropdown', '#user_data .dropdown', function(e){
      var $dropdown = $(this);
      var $menu = $dropdown.find('.dropdown-menu');
      if (!$menu.length) return;
      try {
        if ($menu.attr('data-appended-to-body') === '1') {
          $menu.removeAttr('data-appended-to-body');
          var $orig = $menu.data('__orig_parent');
          $menu.css({ position: '', left: '', top: '', zIndex: ''});
          if ($orig && $orig.length) { $menu.appendTo($orig); }
        }
      } catch (err) { console.error('dropdown restore error', err); }
    });

    $('#user_data').closest('.table-responsive').off('scroll.dropfix').on('scroll.dropfix', function(){
      $('.dropdown.show .dropdown-toggle').each(function(){
        try { $(this).dropdown('hide'); } catch(e) {}
      });
    });

    $(document).off('draw.dt', '#user_data').on('draw.dt', '#user_data', function(){
      $('#user_data .dropdown-toggle').each(function(){ try{ $(this).dropdown(); }catch(e){} });
    });

    $(function(){ $('#user_data .dropdown-toggle').each(function(){ try{ $(this).dropdown(); }catch(e){} }); });
  })();
  </script>

  <!-- Modal Detail -->
  <div id="myModal" class="modal fade modal-modern" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered" style="max-width: 500px;">
      <div class="modal-content">
        <div class="modal-header">
          <div class="modal-title-wrapper">
            <div class="modal-icon-badge">
              <i class="fas fa-file-invoice"></i>
            </div>
            <div>
              <h5 class="modal-title-text">Detail Setoran Tabungan</h5>
              <p class="modal-subtitle-text">Informasi lengkap rincian setoran anggota</p>
            </div>
          </div>
          <button type="button" class="btn-close-modern" data-bs-dismiss="modal" aria-label="Close">
            <i class="fas fa-times"></i>
          </button>
        </div>
        <div class="modal-body">
          <div class="fetched-data"></div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn-modal-cancel" data-bs-dismiss="modal">Tutup</button>
        </div>
      </div>
    </div>
  </div>
  <script>
    $(document).ready(function() {
      $('#myModal').on('show.bs.modal', function(e) {
        var related = e.relatedTarget;
        if (related && related.dataset && related.dataset.id) {
          var rowid = related.dataset.id;
          $.ajax({ type: 'post', url: 'detail_masuk.php', data: { no_masuk: rowid }, success: function(data){ $('.fetched-data').html(data); } });
        }
      });
    });
  </script>

  <?php
  include('../../koneksi/config.php');
  if (isset($_POST['ttambah'])) {
    $no_masuk           = $_POST['no'];
    $tanggal_masuk      = $_POST['tanggal'];
    $nama_pengguna      = $_POST['nama_siswa'];
    $id_tabungan        = $_POST['id_tabungan'];
    $kelas_pengguna     = $_POST['nama_kelas'];
    $jumlah             = $_POST['jumlah'];
    $username           = $_POST['user'];
    $kegiatan           = $_POST['kegiatan'];

    if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
      $ip = $_SERVER['HTTP_CLIENT_IP'];
    } elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
      $ip = $_SERVER['HTTP_X_FORWARDED_FOR'];
    } else {
      $ip = $_SERVER['REMOTE_ADDR'];
    }
    $ipa = $ip;

    $query1 = mysqli_query($con, 'select * from pengguna where id_tabungan = "' . $id_tabungan . '"');
    $row    = mysqli_fetch_array($query1);
    $saldo  = $row['saldo'];
    $hasil  = $row['saldo'] + $_POST['jumlah'];
    $tgl    = $_POST['tanggal'];

    include_once __DIR__ . '/../../function/ledger_helpers.php';
    $user_id_numeric = intval($row['id']);
    $ok = insert_ledger_masuk($con, $user_id_numeric, floatval($_POST['jumlah']), 'Setoran Admin: ' . $kegiatan, 1, null);
    $sql  = 'update pengguna set transaksi_terakhir="' . $tgl . '" where id_tabungan="' . $id_tabungan . '"';
    $sql1 = "INSERT INTO t_masuk VALUES(NULL, '$no_masuk','$nama_pengguna','$id_tabungan','$kelas_pengguna','$tanggal_masuk','$jumlah',CURRENT_TIMESTAMP(),'$kegiatan')";
    $sql2 = "INSERT INTO transaksi VALUES(NULL, '$no_masuk','','$nama_pengguna','$id_tabungan','$kelas_pengguna','$kegiatan','$jumlah','0','$tanggal_masuk','$username','$kegiatan','$ipa',CURRENT_TIMESTAMP())";

    $query2 = mysqli_query($con, $sql);
    $query3 = mysqli_query($con, $sql1);
    $query4 = mysqli_query($con, $sql2);

    if ($query2) {
  ?>
      <script language="JavaScript">
        setTimeout(function() {
          $.growl.notice({
            title: "Berhasil",
            message: "Transaksi Setoran Tabungan Berhasil Di Tambah !"
          });
          window.setTimeout(function() {
            window.location.replace('../masuk/');
          }, 1000);
        });
      </script>
  <?php
    } else {
      echo "<script language='JavaScript'>
        setTimeout(function () { 
          $.growl.error({ title: 'Gagal', message: 'Transaksi Gagal Di Tambah !!!' });   
          window.setTimeout(function(){ window.location.replace('../masuk/tambah'); }, 1000);
        });
      </script>";
    }
  }
  ?>

  <!-- modal delete -->
  <div id="mdDelete" class="modal fade modal-modern" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-dialog-centered" style="max-width: 480px;" role="document">
      <div class="modal-content">
        <div class="modal-header">
          <div class="modal-title-wrapper">
            <div class="modal-icon-badge" style="background:#FEF3F2; border-color:#FEE4E2; color:#D92D20;">
              <i class="fas fa-trash-alt"></i>
            </div>
            <div>
              <h5 class="modal-title-text">Hapus Transaksi</h5>
              <p class="modal-subtitle-text">Konfirmasi penghapusan data setoran</p>
            </div>
          </div>
          <button type="button" class="btn-close-modern" data-bs-dismiss="modal" aria-label="Close">
            <i class="fas fa-times"></i>
          </button>
        </div>
        <div class="modal-body">
          <div class="fetched-data"></div>
        </div>
      </div>
    </div>
  </div>
  <script type="text/javascript">
    $(document).ready(function() {
      $('#mdDelete').on('show.bs.modal', function(e) {
        var rowid = $(e.relatedTarget).data('id');
        $.ajax({
          type: 'post',
          url: 'hapus_transaksi.php',
          data: 'no_masuk=' + rowid,
          success: function(data) { $('.fetched-data').html(data); }
        });
      });
    });
  </script>

  <!-- Modal Setor Manual Admin -->
  <div id="modalSetorManual" class="modal fade modal-modern" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" style="max-width: 520px;" role="document">
      <div class="modal-content">
        <div class="modal-header">
          <div class="modal-title-wrapper">
            <div class="modal-icon-badge">
              <i class="fas fa-wallet"></i>
            </div>
            <div>
              <h5 class="modal-title-text">Setor Saldo Manual</h5>
              <p class="modal-subtitle-text">Pencatatan setoran tunai langsung ke rekening anggota</p>
            </div>
          </div>
          <button type="button" class="btn-close-modern" data-bs-dismiss="modal" aria-label="Close">
            <i class="fas fa-times"></i>
          </button>
        </div>
        <div class="modal-body">
          <form id="formSetorManual">
            <div class="form-group-item">
              <label for="idPengguna" class="form-label-modern">
                <span>Pengguna <span class="req-star">*</span></span>
                <span class="label-hint">Hanya akun aktif</span>
              </label>
              <select class="form-control-modern" id="idPengguna" name="id_pengguna" required>
                <option value="">-- Pilih Pengguna --</option>
              </select>
            </div>
            
            <div class="form-group-item">
              <label for="idJenisTabungan" class="form-label-modern">Jenis Tabungan <span class="req-star">*</span></label>
              <select class="form-select-modern" id="idJenisTabungan" name="id_jenis_tabungan" required>
                <option value="">-- Pilih Jenis Tabungan --</option>
              </select>
            </div>
            
            <div class="form-group-item" id="divBulanTahun" style="display:none;">
              <label class="form-label-modern">Periode Simpanan Wajib</label>
              <div class="row g-2">
                <div class="col-6">
                  <select class="form-select-modern" id="bulanWajib">
                    <option value="1">Januari</option><option value="2">Februari</option>
                    <option value="3">Maret</option><option value="4">April</option>
                    <option value="5">Mei</option><option value="6">Juni</option>
                    <option value="7">Juli</option><option value="8">Agustus</option>
                    <option value="9">September</option><option value="10">Oktober</option>
                    <option value="11">November</option><option value="12">Desember</option>
                  </select>
                </div>
                <div class="col-6">
                  <input type="number" class="form-control-modern" id="tahunWajib" value="<?php echo date('Y'); ?>">
                </div>
              </div>
            </div>
            
            <div class="form-group-item">
              <label for="jumlahSetor" class="form-label-modern">
                <span>Nominal Setoran <span class="req-star">*</span></span>
                <span id="jumlahSetorHint" class="label-hint">Min Rp 1</span>
              </label>
              <div class="input-group-modern">
                <span class="input-addon-rp">Rp</span>
                <input type="number" class="form-control-modern text-end" id="jumlahSetor" name="jumlah" 
                       placeholder="0" min="1" max="1000000000" step="100" required>
              </div>
              <small id="jumlahSetorError" class="form-text text-danger d-none"></small>
            </div>
            
            <div class="form-group-item">
              <label for="tanggalSetor" class="form-label-modern">Tanggal Setor</label>
              <input type="date" class="form-control-modern" id="tanggalSetor" name="tanggal_setor">
            </div>
            
            <div class="form-group-item">
              <label for="keteranganSetor" class="form-label-modern">Keterangan <span class="label-hint">Opsional</span></label>
              <textarea class="form-control-modern" id="keteranganSetor" name="keterangan" 
                        rows="2" placeholder="Catatan atau bukti setor manual..."></textarea>
            </div>
            
            <input type="hidden" id="adminId" name="admin_id" value="<?php echo isset($id) ? intval($id) : ''; ?>">
            <input type="hidden" id="hiddenNamaPengguna" name="nama_pengguna" value="">
            <input type="hidden" id="hiddenNoHp" name="no_hp" value="">
          </form>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn-modal-cancel" data-bs-dismiss="modal">Batal</button>
          <button type="button" class="btn-modal-submit" id="btnSimpanSetor">
            <i class="fas fa-check"></i> Simpan Setor
          </button>
        </div>
      </div>
    </div>
  </div>

  <script type="text/javascript">
    var currentAdminId = parseInt($('#adminId').val()) || 0;

    $('#modalSetorManual').on('show.bs.modal', function() {
      if (!$('#adminId').val()) { $('#adminId').val(currentAdminId); }
      var today = new Date().toISOString().split('T')[0];
      $('#tanggalSetor').val(today);
      var $userSelect = $('#idPengguna');
      if ($userSelect.data('select2')) {
        $userSelect.select2('destroy');
      }
      $userSelect.find('option:not(:first)').remove();
      loadPenggunaList();
      if ($('#idJenisTabungan option').length <= 1) { loadJenisTabunganList(); }
    });

    $('#modalSetorManual').on('select2:open', function() {
      $('.select2-search__field').attr('placeholder', 'Cari nama pengguna...');
    });

    function loadPenggunaList() {
      $.ajax({
        url: '/gas_web/flutter_api/get_pengguna_aktif.php?t=' + new Date().getTime(),
        type: 'GET',
        dataType: 'json',
        success: function(response) {
          if (response && response.success && Array.isArray(response.data)) {
            var $select = $('#idPengguna');
            $select.find('option:not(:first)').remove();
            response.data.forEach(function(pengguna) {
              var $option = $('<option></option>')
                .attr('value', pengguna.id)
                .attr('data-hp', pengguna.nomor_hp || '')
                .attr('data-nama', pengguna.nama || '')
                .html(pengguna.nama + (pengguna.nomor_hp ? ' (' + pengguna.nomor_hp + ')' : ''));
              $select.append($option);
            });
            if (response.data.length === 0) {
              $select.append($('<option></option>').text('Tidak ada data pengguna'));
            }
            if (!$select.data('select2')) {
              $select.select2({
                dropdownParent: $('#modalSetorManual'),
                placeholder: '-- Pilih Pengguna --',
                allowClear: true,
                width: '100%',
                matcher: function(params, data) {
                  if ($.trim(params.term) === '') return data;
                  if (typeof data.text === 'undefined') return null;
                  var term = params.term.toLowerCase();
                  var fullText = data.text.toLowerCase();
                  if (fullText.indexOf(term) > -1) return data;
                  return null;
                },
                language: {
                  searching: function() { return 'Mencari...'; },
                  noResults: function() { return 'Pengguna tidak ditemukan'; }
                }
              });
              $select.on('change', function() {
                var selectedOption = $(this).find('option:selected');
                $('#hiddenNamaPengguna').val(selectedOption.attr('data-nama') || '');
                $('#hiddenNoHp').val(selectedOption.attr('data-hp') || '');
              });
            }
          } else {
            $.growl.warning({ title: 'Warning', message: 'Data pengguna kosong' });
          }
        },
        error: function() {
          $.growl.error({ title: 'Error', message: 'Gagal memuat data pengguna' });
        }
      });
    }

    var MAX_SETOR_MANUAL = 1000000000;

    function validateJumlahSetor() {
      var $jumlahSetor = $('#jumlahSetor');
      var jumlahRaw = $jumlahSetor.val();
      var jumlahValue = parseFloat(jumlahRaw);
      var $error = $('#jumlahSetorError');
      var $button = $('#btnSimpanSetor');

      if (!jumlahRaw || isNaN(jumlahValue) || jumlahValue <= 0) {
        $error.addClass('d-none').text('');
        $button.prop('disabled', false);
        $jumlahSetor.removeClass('is-invalid');
        return;
      }

      if (jumlahValue > MAX_SETOR_MANUAL) {
        $error.removeClass('d-none').text('Nominal melebihi batas maksimum per transaksi: Rp 1.000.000.000');
        $button.prop('disabled', true);
        $jumlahSetor.addClass('is-invalid');
      } else {
        $error.addClass('d-none').text('');
        $button.prop('disabled', false);
        $jumlahSetor.removeClass('is-invalid');
      }
    }

    function loadJenisTabunganList() {
      $.ajax({
        url: '/gas_web/flutter_api/get_jenis_tabungan.php',
        type: 'GET',
        dataType: 'json',
        success: function(response) {
          if (response && response.success && Array.isArray(response.data)) {
            var $select = $('#idJenisTabungan');
            $select.find('option:not(:first)').remove();
            $select.append($('<option></option>').attr('value', 'simpanan_pokok').attr('data-special', 'true').text('Simpanan Pokok'));
            $select.append($('<option></option>').attr('value', 'simpanan_wajib').attr('data-special', 'true').text('Simpanan Wajib'));

            var jenisItems = [];
            var seen = {};
            var allowedOrder = [
              'Dividen',
              'SHU',
              'Tabungan Aqiqah',
              'Tabungan Daerah',
              'Tabungan Investasi',
              'Tabungan Lebaran',
              'Tabungan Pelajar',
              'Tabungan Qurban',
              'Tabungan Sukarela',
              'Tabungan Umrah'
            ];
            var allowedSet = {};
            allowedOrder.forEach(function(name, idx) { allowedSet[name.toLowerCase()] = idx; });

            response.data.forEach(function(jenis) {
              var rawName = ((jenis.nama_jenis || jenis.nama || '') + '').trim();
              if (!rawName) return;

              var displayText = rawName.replace(/^tabungan\s+simpanan\s+/i, 'Simpanan ');
              displayText = displayText.replace(/\s+/g, ' ').trim();

              // Normalisasi nama legacy
              if (/^simpanan\s+sukarela$/i.test(displayText) || /^tabungan\s+reguler$/i.test(displayText)) {
                displayText = 'Tabungan Sukarela';
              } else if (/^pelajar$/i.test(displayText)) {
                displayText = 'Tabungan Pelajar';
              } else if (/^aqiqah$/i.test(displayText)) {
                displayText = 'Tabungan Aqiqah';
              } else if (/^daerah$/i.test(displayText)) {
                displayText = 'Tabungan Daerah';
              } else if (/^investasi$/i.test(displayText)) {
                displayText = 'Tabungan Investasi';
              } else if (/^lebaran$/i.test(displayText)) {
                displayText = 'Tabungan Lebaran';
              } else if (/^qurban$/i.test(displayText)) {
                displayText = 'Tabungan Qurban';
              } else if (/^umroh$/i.test(displayText) || /^umrah$/i.test(displayText)) {
                displayText = 'Tabungan Umrah';
              }

              // Skip simpanan pokok & wajib
              if (displayText.toLowerCase() === 'simpanan pokok') return;
              if (displayText.toLowerCase() === 'simpanan wajib') return;

              // =====================================================
              // FIX: Jangan tambahkan prefix 'Tabungan' ke Dividen & SHU
              // =====================================================
              if (!/^simpanan\b/i.test(displayText) 
                  && !/^tabungan\b/i.test(displayText)
                  && displayText.toLowerCase() !== 'dividen'
                  && displayText.toLowerCase() !== 'shu') {
                displayText = 'Tabungan ' + displayText;
              }

              // Hanya tampilkan yang ada di allowedOrder
              if (typeof allowedSet[displayText.toLowerCase()] === 'undefined') return;

              var dedupeKey = displayText.toLowerCase();
              if (seen[dedupeKey]) return;
              seen[dedupeKey] = true;

              jenisItems.push({ id: jenis.id, name: displayText });
            });

            jenisItems.sort(function(a, b) {
              var ai = allowedSet[a.name.toLowerCase()];
              var bi = allowedSet[b.name.toLowerCase()];
              if (typeof ai === 'number' && typeof bi === 'number') return ai - bi;
              if (typeof ai === 'number') return -1;
              if (typeof bi === 'number') return 1;
              return a.name.localeCompare(b.name, 'id', { sensitivity: 'base' });
            });

            jenisItems.forEach(function(item) {
              $select.append($('<option></option>').attr('value', item.id).text(item.name));
            });

            if (jenisItems.length === 0) {
              $select.append($('<option></option>').text('Tidak ada data jenis tabungan'));
            }
          } else {
            $.growl.warning({ title: 'Warning', message: 'Data jenis tabungan kosong' });
          }
        },
        error: function() {
          $.growl.error({ title: 'Error', message: 'Gagal memuat data jenis tabungan' });
        }
      });
    }

    $('#idJenisTabungan').on('change', function() {
      var val = $(this).val();
      if (val === 'simpanan_wajib') {
        $('#divBulanTahun').show();
        $('#jumlahSetor').closest('.mb-3').show();
        $('#jumlahSetor').val(15000).prop('readonly', true);
      } else if (val === 'simpanan_pokok') {
        $('#divBulanTahun').hide();
        $('#jumlahSetor').closest('.mb-3').show();
        $('#jumlahSetor').val(100000).prop('readonly', true);
      } else {
        $('#divBulanTahun').hide();
        $('#jumlahSetor').closest('.mb-3').show();
        $('#jumlahSetor').val('').prop('readonly', false);
      }
      validateJumlahSetor();
    });

    $('#jumlahSetor').on('input', validateJumlahSetor);

    $('#btnSimpanSetor').on('click', function() {
      var idPengguna = $('#idPengguna').val();
      var idJenisTabungan = $('#idJenisTabungan').val();
      var jumlah = $('#jumlahSetor').val();
      var tanggalSetor = $('#tanggalSetor').val();
      var keterangan = $('#keteranganSetor').val();
      var adminId = $('#adminId').val();

      if (!idPengguna) { $.growl.error({ title: 'Error', message: 'Pilih pengguna terlebih dahulu' }); return; }
      if (!idJenisTabungan) { $.growl.error({ title: 'Error', message: 'Pilih jenis tabungan terlebih dahulu' }); return; }

      var selectedJenis = $('#idJenisTabungan').find('option:selected');
      var isSpecialJenis = selectedJenis.attr('data-special') === 'true';
      if (isSpecialJenis) {
        var type = idJenisTabungan;
        var bulan = $('#bulanWajib').val();
        var tahun = $('#tahunWajib').val();

        var payload = {
          type: type,
          id_pengguna: idPengguna,
          admin_id: adminId,
        };

        if (type === 'simpanan_wajib') {
          payload.bulan = bulan;
          payload.tahun = tahun;
        }

        $.ajax({
          url: '/gas_web/flutter_api/admin_bayar_simpanan.php',
          type: 'POST',
          data: payload,
          dataType: 'json',
          success: function(response) {
            if (response.success) {
              $.growl.notice({ title: 'Berhasil ✓', message: response.message || 'Pembayaran simpanan berhasil diproses.' });
              var modalSpecial = bootstrap.Modal.getInstance(document.getElementById('modalSetorManual'));
              if (modalSpecial) modalSpecial.hide();
              $('#formSetorManual')[0].reset();
              $('#tanggalSetor').val(new Date().toISOString().split('T')[0]);
              $('#divBulanTahun').hide();
              $('#jumlahSetor').closest('.mb-3').show();
              if (typeof dataTable !== 'undefined' && dataTable.ajax) { dataTable.ajax.reload(); }
            } else {
              $.growl.error({ title: 'Gagal', message: response.message || 'Gagal memproses pembayaran simpanan.' });
            }
          },
          error: function(xhr) {
            var errorMsgSpecial = 'Terjadi kesalahan pada server';
            try { var rs = JSON.parse(xhr.responseText); errorMsgSpecial = rs.message || errorMsgSpecial; } catch(e) {}
            $.growl.error({ title: 'Error', message: errorMsgSpecial });
          }
        });
        return;
      }

      var jumlahValue = parseFloat(jumlah);
      if (!jumlah || jumlahValue <= 0) { $.growl.error({ title: 'Error', message: 'Nominal harus lebih dari 0' }); return; }
      if (jumlahValue > MAX_SETOR_MANUAL) { $.growl.error({ title: 'Error', message: 'Nominal melebihi batas maksimum per transaksi: Rp 1.000.000.000' }); return; }
      if (!tanggalSetor) { $.growl.error({ title: 'Error', message: 'Pilih tanggal setor' }); return; }

      $.ajax({
        url: '/gas_web/flutter_api/setor_manual_admin.php',
        type: 'POST',
        data: {
          id_pengguna: idPengguna,
          id_jenis_tabungan: idJenisTabungan,
          jumlah: jumlah,
          tanggal_setor: tanggalSetor,
          keterangan: keterangan,
          admin_id: adminId,
          nama_pengguna: $('#hiddenNamaPengguna').val(),
          no_hp: $('#hiddenNoHp').val()
        },
        dataType: 'json',
        success: function(response) {
          if (response.success) {
            $.growl.notice({ title: 'Berhasil ✓', message: 'Setor saldo manual berhasil! Saldo user sudah diupdate.' });
            var modal = bootstrap.Modal.getInstance(document.getElementById('modalSetorManual'));
            if (modal) modal.hide();
            $('#formSetorManual')[0].reset();
            $('#tanggalSetor').val(new Date().toISOString().split('T')[0]);
            if (typeof dataTable !== 'undefined' && dataTable.ajax) { dataTable.ajax.reload(); }
          } else {
            $.growl.error({ title: 'Gagal', message: response.message || 'Gagal melakukan setor manual' });
          }
        },
        error: function(xhr) {
          var errorMsg = 'Terjadi kesalahan pada server';
          try { var r = JSON.parse(xhr.responseText); errorMsg = r.message || errorMsg; } catch(e) {}
          $.growl.error({ title: 'Error', message: errorMsg });
        }
      });
    });

    $('#formSetorManual').on('keypress', function(e) {
      if (e.which === 13) { e.preventDefault(); $('#btnSimpanSetor').click(); }
    });
  </script>

  <script>
  document.addEventListener('click', function(e) {
    if (!e.target.closest('.dropdown')) {
      document.querySelectorAll('.dropdown-menu.show').forEach(function(menu) {
        var toggle = menu.previousElementSibling || menu.parentElement.querySelector('.dropdown-toggle');
        if (toggle && typeof bootstrap !== 'undefined' && bootstrap.Dropdown) {
          var instance = bootstrap.Dropdown.getInstance(toggle);
          if (instance) instance.hide();
        }
      });
    }
  });

  document.addEventListener('scroll', function() {
    document.querySelectorAll('.dropdown-menu.show').forEach(function(menu) {
      var toggle = menu.previousElementSibling || menu.parentElement.querySelector('.dropdown-toggle');
      if (toggle && typeof bootstrap !== 'undefined' && bootstrap.Dropdown) {
        var instance = bootstrap.Dropdown.getInstance(toggle);
        if (instance) instance.hide();
      }
    });
  }, true);
  </script>
  
  <!-- Modal Edit Setoran -->
  <div id="modalEditMasuk" class="modal fade modal-modern" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" style="max-width: 500px;">
      <div class="modal-content">
        <div class="modal-header">
          <div class="modal-title-wrapper">
            <div class="modal-icon-badge">
              <i class="fas fa-edit"></i>
            </div>
            <div>
              <h5 class="modal-title-text">Edit Setoran Tabungan</h5>
              <p class="modal-subtitle-text">Perbarui rincian transaksi setoran tabungan</p>
            </div>
          </div>
          <button type="button" class="btn-close-modern" data-bs-dismiss="modal" aria-label="Close">
            <i class="fas fa-times"></i>
          </button>
        </div>
        <div class="modal-body">
          <form id="formEditMasuk">
            <input type="hidden" id="editId" name="id_mulai_nabung">
            
            <div class="form-group-item">
              <label class="form-label-modern">Nama Pengguna</label>
              <input type="text" class="form-control-modern" id="editNamaPengguna" readonly>
            </div>
            
            <div class="form-group-item">
              <label class="form-label-modern">Tanggal <span class="req-star">*</span></label>
              <input type="date" class="form-control-modern" id="editTanggal" name="tanggal" required>
            </div>
            
            <div class="form-group-item">
              <label class="form-label-modern">Jenis Tabungan <span class="req-star">*</span></label>
              <select class="form-select-modern" id="editJenisTabungan" name="jenis_tabungan" required>
                <option value="">-- Pilih Jenis Tabungan --</option>
                <option value="Dividen">Dividen</option>
                <option value="SHU">SHU</option>
                <option value="Tabungan Aqiqah">Tabungan Aqiqah</option>
                <option value="Tabungan Daerah">Tabungan Daerah</option>
                <option value="Tabungan Investasi">Tabungan Investasi</option>
                <option value="Tabungan Lebaran">Tabungan Lebaran</option>
                <option value="Tabungan Pelajar">Tabungan Pelajar</option>
                <option value="Tabungan Qurban">Tabungan Qurban</option>
                <option value="Tabungan Sukarela">Tabungan Sukarela</option>
                <option value="Tabungan Umrah">Tabungan Umrah</option>
              </select>
            </div>
            
            <div class="form-group-item">
              <label class="form-label-modern">Jumlah <span class="req-star">*</span></label>
              <div class="input-group-modern">
                <span class="input-addon-rp">Rp</span>
                <input type="number" class="form-control-modern text-end" id="editJumlah" name="jumlah" min="1" required>
              </div>
            </div>
            
            <div class="form-group-item">
              <label class="form-label-modern">
                <span>Status</span>
                <span class="label-hint">(Tidak dapat diubah di sini)</span>
              </label>
              <input type="text" class="form-control-modern" id="editStatusDisplay" readonly value="Berhasil">
              <input type="hidden" id="editStatus" name="status">
            </div>
            
            <div class="form-group-item">
              <label class="form-label-modern">Keterangan <span class="label-hint">Opsional</span></label>
              <textarea class="form-control-modern" id="editKeterangan" name="keterangan" rows="2" placeholder="Catatan transaksi..."></textarea>
            </div>
          </form>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn-modal-cancel" data-bs-dismiss="modal">Batal</button>
          <button type="button" class="btn-modal-submit" id="btnSimpanEdit">
            <i class="fas fa-check"></i> Simpan Perubahan
          </button>
        </div>
      </div>
    </div>
  </div>
  <!-- Confirmation Modal Reject -->
  <div class="modal fade modal-modern" id="modal_confirm_reject" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" style="max-width: 440px;">
      <div class="modal-content">
        <div class="modal-header">
          <div class="modal-title-wrapper">
            <div class="modal-icon-badge" style="background:#FEF3F2; border-color:#FEE4E2; color:#D92D20;">
              <i class="fas fa-exclamation-triangle"></i>
            </div>
            <div>
              <h5 class="modal-title-text">Tolak Setoran</h5>
              <p class="modal-subtitle-text">Konfirmasi tindakan admin</p>
            </div>
          </div>
          <button type="button" class="btn-close-modern" data-bs-dismiss="modal" aria-label="Close">
            <i class="fas fa-times"></i>
          </button>
        </div>
        <div class="modal-body text-secondary" style="font-size:13.5px; line-height:1.5;">
          Apakah Anda yakin ingin menolak transaksi setoran tabungan ini? Tindakan ini tidak dapat dibatalkan.
        </div>
        <div class="modal-footer">
          <button type="button" class="btn-modal-cancel" data-bs-dismiss="modal">Batal</button>
          <button type="button" class="btn-modal-submit" style="background:#D92D20; border-color:#D92D20;" id="modal_confirm_reject_yes_btn">
            Ya, Tolak
          </button>
        </div>
      </div>
    </div>
  </div>

  <!-- Confirmation Modal Approve -->
  <div class="modal fade modal-modern" id="modal_confirm_approve" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" style="max-width: 440px;">
      <div class="modal-content">
        <div class="modal-header">
          <div class="modal-title-wrapper">
            <div class="modal-icon-badge" style="background:#ECFDF3; border-color:#D1FADF; color:#039855;">
              <i class="fas fa-check-circle"></i>
            </div>
            <div>
              <h5 class="modal-title-text">Setujui Setoran</h5>
              <p class="modal-subtitle-text">Konfirmasi tindakan admin</p>
            </div>
          </div>
          <button type="button" class="btn-close-modern" data-bs-dismiss="modal" aria-label="Close">
            <i class="fas fa-times"></i>
          </button>
        </div>
        <div class="modal-body text-secondary" style="font-size:13.5px; line-height:1.5;">
          Apakah Anda yakin ingin menyetujui transaksi setoran tabungan ini? Saldo tabungan anggota akan bertambah secara otomatis.
        </div>
        <div class="modal-footer">
          <button type="button" class="btn-modal-cancel" data-bs-dismiss="modal">Batal</button>
          <button type="button" class="btn-modal-submit" style="background:#039855; border-color:#039855;" id="modal_confirm_approve_yes_btn">
            Ya, Setujui
          </button>
        </div>
      </div>
    </div>
  </div>
</body>

</html>