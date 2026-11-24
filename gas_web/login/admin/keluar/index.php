<!DOCTYPE html>
<html lang="en" data-bs-theme="auto">

<?php include "../dashboard/head.php"; ?>

<head>
  <link rel="stylesheet" href="../../../assets/css/action_buttons_modern.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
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
  ?>

  <!-- MODERN STYLESHEET: HIGH QUALITY FINTECH STANDARD -->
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

    /* Hide horizontal scrollbar and optimize responsive container */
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
              <button type="button" class="status-tab-btn active-tab shadow-none" data-status="all">
                Semua (<?= $tabTotalAll ?>)
              </button>
              <button type="button" class="status-tab-btn tab-pending shadow-none" data-status="pending">
                Menunggu (<?= $statPending ?>)
              </button>
              <button type="button" class="status-tab-btn tab-approved shadow-none" data-status="approved">
                Disetujui (<?= $statApproved ?>)
              </button>
              <button type="button" class="status-tab-btn tab-completed shadow-none" data-status="completed">
                Selesai (<?= $statCompleted ?>)
              </button>
              <button type="button" class="status-tab-btn tab-rejected shadow-none" data-status="rejected">
                Ditolak (<?= $statRejected ?>)
              </button>
            </div>

            <!-- Right Tools: Dropdown Jenis Tabungan + Search Bar -->
            <div class="d-flex align-items-center gap-2 flex-wrap">
              <!-- Filter Jenis Tabungan -->
              <select id="filterJenisTabungan" class="custom-select-modern" style="min-width:170px;">
                <option value="0">Semua Jenis Tabungan</option>
                <?php foreach ($jenis_list as $jt): ?>
                  <option value="<?php echo (int)$jt['id']; ?>"><?php echo htmlspecialchars($jt['nama_jenis']); ?></option>
                <?php endforeach; ?>
              </select>

              <!-- Search Bar -->
              <div class="search-wrapper" style="width:250px;">
                <div class="input-group" style="height:36px;">
                  <span class="input-group-text bg-white border-end-0" style="border-color:#D0D5DD; border-radius:8px 0 0 8px; padding-left:11px; padding-right:8px; height:36px;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none" stroke="#667085" stroke-width="2" viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                  </span>
                  <input type="text" id="searchKeluar" class="form-control border-start-0" placeholder="Cari nama, no. HP, ID..." style="border-color:#D0D5DD; border-radius:0 8px 8px 0; font-size:12.5px; height:36px; box-shadow:none;" autocomplete="off">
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
                  <th class="text-center" style="background:#F9FAFB !important; border:none !important; border-bottom:1px solid #EAECF0 !important; width:14%; font-size:12px; font-weight:600; color:#475467; text-transform:uppercase; letter-spacing:0.5px; padding:12px 8px;">Pengajuan</th>
                  <th style="background:#F9FAFB !important; border:none !important; border-bottom:1px solid #EAECF0 !important; width:26%; font-size:12px; font-weight:600; color:#475467; text-transform:uppercase; letter-spacing:0.5px; padding:12px 14px;">Nama Anggota</th>
                  <th class="text-end" style="background:#F9FAFB !important; border:none !important; border-bottom:1px solid #EAECF0 !important; width:15%; font-size:12px; font-weight:600; color:#475467; text-transform:uppercase; letter-spacing:0.5px; padding:12px 14px;">Pencairan</th>
                  <th class="text-center" style="background:#F9FAFB !important; border:none !important; border-bottom:1px solid #EAECF0 !important; width:15%; font-size:12px; font-weight:600; color:#475467; text-transform:uppercase; letter-spacing:0.5px; padding:12px 8px;">Jadwal Ambil</th>
                  <th class="text-center" style="background:#F9FAFB !important; border:none !important; border-bottom:1px solid #EAECF0 !important; width:12%; font-size:12px; font-weight:600; color:#475467; text-transform:uppercase; letter-spacing:0.5px; padding:12px 8px;">Status</th>
                  <th class="text-center" style="background:#F9FAFB !important; border:none !important; border-bottom:1px solid #EAECF0 !important; width:13%; font-size:12px; font-weight:600; color:#475467; text-transform:uppercase; letter-spacing:0.5px; padding:12px 8px;">Aksi</th>
                </tr>
              </thead>
              <tbody></tbody>
            </table>
          </div>

          <!-- FOOTER: Info & Pagination Identik Modern Standard -->
          <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 p-3 border-top" style="border-color:#EAECF0 !important; background:#FFFFFF;">
            <div id="customTableInfo" style="font-size:13px; color:#475467; font-weight:500;">
              Menampilkan data permohonan pencairan
            </div>
            <div id="customPaginationWrapper"></div>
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
            <i class="fe fe-check-circle"></i> Serahkan Kas &amp; Selesaikan
          </button>
        </div>
      </div>
    </div>
  </div>

  <!-- MODAL DETAIL (ENTERPRISE FINTECH TIER) -->
  <div class="modal fade modal-modern" id="modalDetail" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" style="max-width:540px;">
      <div class="modal-content">
        <div class="modal-header">
          <div class="modal-title-wrapper">
            <div id="detail_avatar_container"></div>
            <div>
              <h5 class="modal-title-text" id="detail_nama_header">Rincian Pencairan</h5>
              <div class="d-flex align-items-center gap-2 mt-0.5">
                <span id="detail_no_ref" style="font-size:11.5px; color:#667085; font-family:monospace;">-</span>
                <span id="detail_status_badge"></span>
              </div>
            </div>
          </div>
          <button type="button" class="btn-close-modern" data-bs-dismiss="modal" aria-label="Close">
            <i class="fe fe-x"></i>
          </button>
        </div>
        <div class="modal-body p-4">

          <!-- Highlight Nominal Card -->
          <div class="p-3 mb-3 text-center" style="background:#F9FAFB; border:1px solid #EAECF0; border-radius:12px;">
            <div style="font-size:11.5px; color:#667085; text-transform:uppercase; font-weight:600; letter-spacing:0.5px;">Jumlah Pencairan (Tunai Kantor)</div>
            <div id="detail_nominal_text" style="font-size:24px; font-weight:800; color:#101828; margin-top:2px; letter-spacing:-0.5px;">-</div>
            <div id="detail_jenis_badge" class="mt-1"></div>
          </div>

          <!-- Rincian Informasi -->
          <div class="mb-3">
            <table class="w-100" style="border-collapse:collapse;">
              <tr class="border-bottom" style="border-color:#F2F4F7 !important;">
                <td class="detail-label-col">Nama Anggota</td>
                <td class="detail-val-col" id="detail_nama">-</td>
              </tr>
              <tr class="border-bottom" style="border-color:#F2F4F7 !important;">
                <td class="detail-label-col">Nomor WhatsApp / HP</td>
                <td class="detail-val-col" id="detail_hp_container">-</td>
              </tr>
              <tr class="border-bottom" style="border-color:#F2F4F7 !important;">
                <td class="detail-label-col">Metode Penarikan</td>
                <td class="detail-val-col">
                  <span class="badge" style="background:#F2F4F7; color:#344054; font-size:11.5px; font-weight:500;">Tunai Kantor</span>
                </td>
              </tr>
              <tr class="border-bottom" style="border-color:#F2F4F7 !important;">
                <td class="detail-label-col">Jadwal Pengambilan</td>
                <td class="detail-val-col" id="detail_jadwal_container">-</td>
              </tr>
              <tr class="border-bottom" style="border-color:#F2F4F7 !important;">
                <td class="detail-label-col">Tanggal Pengajuan</td>
                <td class="detail-val-col" id="detail_created_at">-</td>
              </tr>
              <tr class="border-bottom" style="border-color:#F2F4F7 !important;">
                <td class="detail-label-col">Tanggal Disetujui</td>
                <td class="detail-val-col" id="detail_approved_at">-</td>
              </tr>
              <tr class="border-bottom" style="border-color:#F2F4F7 !important;">
                <td class="detail-label-col">Tanggal Selesai</td>
                <td class="detail-val-col" id="detail_completed_at">-</td>
              </tr>
            </table>
          </div>

          <!-- Catatan Penolakan (Jika ada) -->
          <div id="detail_reject_box" style="display:none; background:#FEF3F2; border:1px solid #FECDCA; border-radius:10px; padding:12px; margin-top:10px;">
            <div style="font-size:11.5px; font-weight:700; color:#B42318; text-transform:uppercase; letter-spacing:0.5px; display:flex; align-items:center; gap:6px;">
              <i class="fe fe-x-circle"></i> Alasan Penolakan
            </div>
            <div id="detail_reject_reason" style="font-size:12.5px; color:#B42318; margin-top:4px; line-height:1.4;"></div>
          </div>

          <!-- Keterangan Anggota (Jika ada) -->
          <div id="detail_notes_box" style="display:none; background:#F9FAFB; border:1px solid #EAECF0; border-radius:10px; padding:12px; margin-top:10px;">
            <div style="font-size:11.5px; font-weight:600; color:#667085; text-transform:uppercase; letter-spacing:0.5px;">Keterangan Anggota</div>
            <div id="detail_notes_text" style="font-size:12.5px; color:#344054; margin-top:4px;"></div>
          </div>

        </div>
        <div class="modal-footer d-flex justify-content-between align-items-center">
          <div id="detail_wa_btn_container"></div>
          <button type="button" class="btn-modal-cancel" data-bs-dismiss="modal">Tutup</button>
        </div>
      </div>
    </div>
  </div>

  <?php include "../dashboard/js.php"; ?>

  <script src="../../../assets/plugins/datatable/js/jquery.dataTables.min.js"></script>
  <script src="../../../assets/plugins/datatable/js/dataTables.bootstrap5.js"></script>
  <script src="../../../assets/plugins/notify/js/rainbow.js"></script>
  <script src="../../../assets/plugins/notify/js/jquery.growl.js"></script>

  <script type="text/javascript">
  (function(){
    var FILTERS = {
      status: 'all',
      jenis_tabungan: 0,
      search: ''
    };

    // Inisialisasi DataTable
    var dataTable = $('#user_data').DataTable({
      processing: false,
      serverSide: true,
      ordering: false,
      order: [],
      searching: false,
      lengthChange: false,
      pageLength: 10,
      responsive: false,
      autoWidth: false,
      language: {
        emptyTable: "Belum ada permohonan pencairan tabungan tunai kantor"
      },
      ajax: {
        url: "../../function/fetch_keluar_admin.php",
        type: "POST",
        data: function(d) {
          d.status = FILTERS.status;
          d.jenis_tabungan = FILTERS.jenis_tabungan;
          d.search = { value: FILTERS.search };
        },
        error: function(xhr, status, error) {
          console.error('DataTables Ajax error:', status, error, xhr.responseText);
        }
      },
      columnDefs: [
        { targets: [0, 1, 4, 5, 6], className: "text-center", orderable: false },
        { targets: 2, className: "text-start", orderable: false },
        { targets: 3, className: "text-end", orderable: false }
      ],
      drawCallback: function(settings) {
        var api = this.api();
        var pageInfo = api.page.info();
        api.column(0, { page: 'current' }).nodes().each(function(cell, i) {
          cell.innerHTML = '<span style="color:#667085; font-size:13px; font-weight:500;">' + (pageInfo.start + i + 1) + '</span>';
        });
        renderCustomPagination(api);
      },
      dom: "rtp",
      bPaginate: true,
      bInfo: false
    });

    // Custom Pagination Handler Identik Modern Enterprise
    function renderCustomPagination(api) {
      var pageInfo = api.page.info();
      var totalRecords = pageInfo.recordsDisplay;
      var current = pageInfo.page + 1;
      var totalPages = pageInfo.pages || 1;
      var start = totalRecords > 0 ? (pageInfo.start + 1) : 0;
      var end = pageInfo.end || 0;

      // Sisi Kiri Footer
      if (totalRecords > 0) {
        $('#customTableInfo').html('Menampilkan <strong style="color:#101828; font-weight:600;">' + start + '</strong> &ndash; <strong style="color:#101828; font-weight:600;">' + end + '</strong> dari <strong style="color:#101828; font-weight:600;">' + totalRecords.toLocaleString('id-ID') + '</strong> permohonan');
      } else {
        $('#customTableInfo').html('Tidak ada data permohonan');
      }

      // Sisi Kanan Footer (Navigasi Nomor)
      if (totalPages <= 1) {
        $('#customPaginationWrapper').html('');
        return;
      }

      var html = '<nav aria-label="Navigasi Halaman">';
      html += '<ul class="pagination-modern m-0 p-0 d-flex align-items-center list-unstyled" style="gap:5px;">';

      if (current > 1) {
        html += '<li><button type="button" class="btn-pagination-nav" onclick="goToCustomPage(' + (current - 2) + ')" aria-label="Halaman Sebelumnya"><i class="fe fe-chevron-left" style="font-size:13px;"></i><span class="d-none d-sm-inline">Sebelumnya</span></button></li>';
      } else {
        html += '<li><span class="btn-pagination-nav disabled" aria-disabled="true"><i class="fe fe-chevron-left" style="font-size:13px;"></i><span class="d-none d-sm-inline">Sebelumnya</span></span></li>';
      }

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
          if (i > 1 && i < totalPages) range.push(i);
        }
        range.push(totalPages);

        for (var k = 0; k < range.length; k++) {
          var item = range[k];
          if (l) {
            if (item - l === 2) rangeWithDots.push(l + 1);
            else if (item - l !== 1) rangeWithDots.push('...');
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

      if (current < totalPages) {
        html += '<li><button type="button" class="btn-pagination-nav" onclick="goToCustomPage(' + current + ')" aria-label="Halaman Selanjutnya"><span class="d-none d-sm-inline">Selanjutnya</span><i class="fe fe-chevron-right" style="font-size:13px;"></i></button></li>';
      } else {
        html += '<li><span class="btn-pagination-nav disabled" aria-disabled="true"><span class="d-none d-sm-inline">Selanjutnya</span><i class="fe fe-chevron-right" style="font-size:13px;"></i></span></li>';
      }

      html += '</ul></nav>';
      $('#customPaginationWrapper').html(html);
    }

    window.goToCustomPage = function(pageIndex) {
      if (dataTable) {
        dataTable.page(pageIndex).draw('page');
      }
    };

    // Filter Status Tabs
    $('.status-tab-btn').on('click', function(e) {
      e.preventDefault();
      $('.status-tab-btn').removeClass('active-tab');
      $(this).addClass('active-tab');
      FILTERS.status = $(this).data('status') || 'all';
      dataTable.ajax.reload();
    });

    // Filter Jenis Tabungan
    $('#filterJenisTabungan').on('change', function() {
      FILTERS.jenis_tabungan = parseInt($(this).val()) || 0;
      dataTable.ajax.reload();
    });

    // Search Box with Debounce (400ms)
    var searchTimer = null;
    $('#searchKeluar').on('input', function() {
      clearTimeout(searchTimer);
      var val = $(this).val().trim();
      searchTimer = setTimeout(function() {
        FILTERS.search = val;
        dataTable.ajax.reload();
      }, 400);
    });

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
    // ACTION HANDLERS
    // ===================================

    // Approve Action
    $(document).on('click', '.action-approve', function(e) {
      e.preventDefault();
      var no = $(this).data('no');
      var raw = $(this).attr('data-detail');
      var p = {};
      try { p = JSON.parse(decodeURIComponent(raw)); } catch(err){}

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
      try { p = JSON.parse(decodeURIComponent(raw)); } catch(err){}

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
      try { p = JSON.parse(decodeURIComponent(raw)); } catch(err){}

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

    // Detail Action Handler: Redirect ke Halaman Penuh detail.php
    $(document).on('click', '.action-detail', function(e) {
      e.preventDefault();
      var id = $(this).data('id');
      if (id) {
        window.location.href = 'detail.php?id=' + encodeURIComponent(id);
        return;
      }
      var raw = $(this).attr('data-detail');
      if (!raw) return;
      try {
        var p = JSON.parse(decodeURIComponent(raw));
        if (p.id) {
          window.location.href = 'detail.php?id=' + encodeURIComponent(p.id);
        } else {
          showDetailModal(p);
        }
      } catch(err) {
        console.error('detail parse error', err);
      }
    });

    function showDetailModal(p) {
      var st = (p.status || '').toLowerCase();
      var initial = (p.nama || 'A').charAt(0).toUpperCase();

      // Avatar header
      var avatarHtml = '';
      if (p.foto_url) {
        avatarHtml = '<img src="' + escapeHtml(p.foto_url) + '" alt="' + escapeHtml(p.nama || '') + '" style="width:40px; height:40px; border-radius:50%; object-fit:cover; border:1.5px solid #EAECF0;" onerror="this.outerHTML=\'<div style=\\\'width:40px; height:40px; border-radius:50%; background:#FFF0E6; color:#FF5F0A; font-weight:700; font-size:15px; display:flex; align-items:center; justify-content:center; border:1.5px solid #FFD6AE;\\\'>' + initial + '</div>\'">';
      } else {
        avatarHtml = '<div style="width:40px; height:40px; border-radius:50%; background:#FFF0E6; color:#FF5F0A; font-weight:700; font-size:15px; display:flex; align-items:center; justify-content:center; border:1.5px solid #FFD6AE;">' + initial + '</div>';
      }
      $('#detail_avatar_container').html(avatarHtml);

      $('#detail_nama_header').text(p.nama || '-');
      $('#detail_no_ref').text(p.no || '-');

      // Status Badge
      var statusBadgeMap = {
        'pending': '<span class="badge" style="background:#FFFAEB; color:#B54708; border:1px solid #FEDF89; font-size:11px; font-weight:600; padding:3px 8px; border-radius:12px;">Menunggu</span>',
        'approved': '<span class="badge" style="background:#EFF8FF; color:#175CD3; border:1px solid #B2DDFF; font-size:11px; font-weight:600; padding:3px 8px; border-radius:12px;">Disetujui</span>',
        'completed': '<span class="badge" style="background:#ECFDF3; color:#027A48; border:1px solid #A6F4C5; font-size:11px; font-weight:600; padding:3px 8px; border-radius:12px;">✓ Selesai</span>',
        'rejected': '<span class="badge" style="background:#FEF3F2; color:#B42318; border:1px solid #FECDCA; font-size:11px; font-weight:600; padding:3px 8px; border-radius:12px;">✗ Ditolak</span>'
      };
      $('#detail_status_badge').html(statusBadgeMap[st] || '<span class="badge bg-secondary">' + escapeHtml(p.status || '-') + '</span>');

      // Highlight Box
      $('#detail_nominal_text').text(p.nominal_fmt || '-');
      $('#detail_jenis_badge').html('<span class="badge" style="background:#FFF0E6; color:#FF5F0A; border:1px solid #FFD6BA; font-size:12px; font-weight:600; padding:4px 10px; border-radius:6px;">' + escapeHtml(p.jenis_tabungan || '-') + '</span>');

      // Details Table
      $('#detail_nama').text(p.nama || '-');

      // Phone + WhatsApp direct link
      var rawPhone = (p.no_hp || '').replace(/[^0-9]/g, '');
      if (rawPhone.startsWith('0')) rawPhone = '62' + rawPhone.slice(1);
      
      var phoneHtml = p.no_hp ? '<span style="font-weight:600;">' + escapeHtml(p.no_hp) + '</span>' : '<span style="color:#98A2B3; font-weight:400;">Tidak ada nomor</span>';
      $('#detail_hp_container').html(phoneHtml);

      // WhatsApp Button
      if (rawPhone) {
        var waMessage = encodeURIComponent('Halo ' + (p.nama || 'Anggota') + ', kami dari Koperasi GAS menginfokan terkait pengajuan pencairan tabungan Anda (' + (p.nominal_fmt || '') + ').');
        var waUrl = 'https://wa.me/' + rawPhone + '?text=' + waMessage;
        $('#detail_wa_btn_container').html('<a href="' + waUrl + '" target="_blank" rel="noopener noreferrer" class="btn btn-sm d-inline-flex align-items-center shadow-none" style="gap:6px; background:#25D366; border:1px solid #25D366; color:#FFFFFF; border-radius:8px; font-size:12.5px; font-weight:600; padding:7px 14px; text-decoration:none;"><i class="fa-brands fa-whatsapp" style="font-size:14px;"></i> Chat WhatsApp</a>');
      } else {
        $('#detail_wa_btn_container').html('');
      }

      // Jadwal
      var jadwalHtml = escapeHtml(p.schedule_date || '-');
      if (p.is_today) {
        jadwalHtml += ' <span class="badge" style="background:#FFF4ED; color:#FF5F0A; border:1px solid #FFE4D6; font-size:10px; font-weight:700; padding:2px 6px; border-radius:4px; margin-left:4px;">Hari Ini</span>';
      }
      $('#detail_jadwal_container').html(jadwalHtml);

      $('#detail_created_at').text(p.created_at || '-');
      $('#detail_approved_at').text(p.approved_at || '-');
      $('#detail_completed_at').text(p.completed_at || '-');

      // Rejection box
      if (st === 'rejected' && p.rejected_reason) {
        $('#detail_reject_reason').text(p.rejected_reason);
        $('#detail_reject_box').show();
      } else {
        $('#detail_reject_box').hide();
      }

      // Member Notes
      if (p.keterangan && p.keterangan.trim() !== '') {
        $('#detail_notes_text').text(p.keterangan);
        $('#detail_notes_box').show();
      } else {
        $('#detail_notes_box').hide();
      }

      new bootstrap.Modal(document.getElementById('modalDetail')).show();
    }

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
            dataTable.ajax.reload(null, false);
          } else {
            $.growl.error({ title: 'Gagal', message: (response && response.message) || 'Gagal memproses pencairan. Silakan coba lagi.' });
          }
        },
        error: function(xhr) {
          console.error('Action error:', xhr.status, xhr.responseText);
          $.growl.error({ title: 'Error Server', message: 'Terjadi gangguan koneksi atau server error (' + xhr.status + ').' });
        },
        complete: function() {
          if (btnElement && btnElement.length) {
            btnElement.prop('disabled', false);
          }
        }
      });
    }

    function escapeHtml(str) {
      if (!str) return '';
      var div = document.createElement('div');
      div.appendChild(document.createTextNode(str));
      return div.innerHTML;
    }

  })();
  </script>

</body>
</html>
