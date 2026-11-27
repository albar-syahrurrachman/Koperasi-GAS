<!DOCTYPE html>
<html lang="id" data-bs-theme="auto">
<?php 
// Simpanan Wajib - Enterprise Monitoring Dashboard
date_default_timezone_set('Asia/Jakarta');
include "../dashboard/head.php"; 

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
$hariIni = $daftarHari[date('l')] ?? date('l');
$bulanIni = $daftarBulan[date('F')] ?? date('F');
$tanggalIndonesia = $hariIni . ', ' . date('d') . ' ' . $bulanIni . ' ' . date('Y');
?>
<head>
  <style>
    /* ========================================================================
       SIMPANAN WAJIB - Ultra-Clean Fintech Enterprise (Stripe / Linear)
       Identik dengan Standar Halaman Simpanan Pokok & Pencairan Tabungan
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

    /* Top Navigation Tabs */
    .sw-tab-btn {
      font-size: 13.5px;
      font-weight: 600;
      color: #475467;
      border: none;
      background: transparent;
      padding: 10px 18px;
      border-radius: 8px;
      display: inline-flex;
      align-items: center;
      gap: 8px;
      transition: all 0.15s ease-in-out;
      cursor: pointer;
    }
    .sw-tab-btn:hover {
      color: #FF5F0A;
      background: #FFF4ED;
    }
    .sw-tab-btn.active {
      color: #FF5F0A;
      background: #FFF0E6;
      box-shadow: 0 1px 2px rgba(255, 95, 10, 0.08);
    }

    /* KPI Summary Cards */
    .sw-stat-card {
      background: #FFFFFF;
      border: 1px solid #EAECF0;
      border-radius: 12px;
      padding: 18px 20px;
      box-shadow: 0 1px 3px rgba(16,24,40,0.04);
      transition: all 0.2s ease;
      height: 100%;
    }
    .sw-stat-card:hover {
      box-shadow: 0 4px 12px rgba(16,24,40,0.06);
      transform: translateY(-1px);
    }
    .sw-stat-card.highlight-orange {
      background: linear-gradient(135deg, #FFFFFF 0%, #FFF9F5 100%);
      border: 1.5px solid #FFD6BA;
      border-left: 4px solid #FF5F0A !important;
    }

    /* Status Filter Tabs (Identik Simpanan Pokok) */
    .status-tab-btn {
      font-size: 12.5px;
      font-weight: 600;
      border-radius: 7px;
      padding: 6px 14px;
      color: #667085;
      background: transparent;
      border: none;
      text-decoration: none;
      transition: all 0.15s ease;
      display: inline-flex;
      align-items: center;
      gap: 6px;
      cursor: pointer;
      white-space: nowrap !important;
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

    /* Custom Select Dropdown with Clean SVG Chevron */
    .custom-select-modern {
      height: 36px;
      background-color: #FFFFFF;
      border: 1px solid #D0D5DD;
      border-radius: 8px;
      font-size: 12.5px;
      font-weight: 500;
      color: #344054;
      padding: 0 30px 0 12px;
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

    /* Table & Shell */
    .sw-table-card {
      background: #FFFFFF;
      border: 1px solid #EAECF0;
      border-radius: 14px;
      box-shadow: 0 1px 3px rgba(16,24,40,0.04);
      overflow: hidden;
    }
    .tbl-enterprise {
      width: 100%;
      border-collapse: separate;
      border-spacing: 0;
      font-size: 13px;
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

    /* Orange Profile Icon / Avatar System (Identik Simpanan Pokok) */
    .sp-user-cell {
      display: flex;
      align-items: center;
      gap: 14px; /* Spacious gap sesuai request user */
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
      display: flex;
      align-items: center;
      gap: 4px;
      margin-top: 2px;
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
    .badge-status-pill .dot {
      width: 6px;
      height: 6px;
      border-radius: 50%;
      display: inline-block;
    }
    .badge-pill-success {
      background: #ECFDF3;
      color: #027A48;
      border: 1px solid #A6F4C5;
    }
    .badge-pill-success .dot { background: #12B76A; }
    
    .badge-pill-warning {
      background: #FFFAEB;
      color: #B54708;
      border: 1px solid #FEDF89;
    }
    .badge-pill-warning .dot { background: #F79009; }

    .badge-pill-danger {
      background: #FFF1F3;
      color: #C01048;
      border: 1px solid #FDA29B;
    }
    .badge-pill-danger .dot { background: #F04438; }

    .badge-pill-secondary {
      background: #F2F4F7;
      color: #344054;
      border: 1px solid #D0D5DD;
    }
    .badge-pill-secondary .dot { background: #667085; }

    .badge-pill-orange {
      background: #FFF4ED;
      color: #B54708;
      border: 1px solid #FFD6BA;
    }
    .badge-pill-orange .dot { background: #FF5F0A; }

    /* Footer Pagination Bar (Identik Simpanan Pokok & Foto 3) */
    .sp-footer-bar {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 12px;
      flex-wrap: wrap;
      padding: 1rem 1.25rem;
      background: #FFFFFF;
      border-top: 1px solid #EAECF0;
    }
    .sp-footer-info {
      font-size: 13px;
      color: #475467;
      font-weight: 500;
    }
    .pagination-modern {
      display: flex;
      align-items: center;
      gap: 5px;
      list-style: none;
      margin: 0;
      padding: 0;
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
      line-height: 1.4;
      cursor: pointer;
    }
    .btn-pagination-nav:hover:not(:disabled):not(.disabled) {
      background: #F9FAFB;
      color: #101828;
      border-color: #D0D5DD;
    }
    .btn-pagination-nav:disabled, .btn-pagination-nav.disabled {
      background: #F9FAFB;
      color: #D0D5DD;
      border-color: #EAECF0;
      cursor: not-allowed;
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

    .btn-brand {
      background: #FF5F0A;
      color: #FFFFFF;
      border: 1px solid #FF5F0A;
      font-weight: 600;
      font-size: 12.5px;
      border-radius: 8px;
      display: inline-flex;
      align-items: center;
      gap: 6px;
      box-shadow: 0 1px 2px rgba(255, 95, 10, 0.2);
      transition: all 0.15s ease;
    }
    .btn-brand:hover {
      background: #E04F05;
      border-color: #E04F05;
      color: #FFFFFF;
    }

    .btn-white {
      background: #FFFFFF;
      color: #344054;
      border: 1px solid #D0D5DD;
      font-weight: 600;
      font-size: 12.5px;
      border-radius: 8px;
      display: inline-flex;
      align-items: center;
      gap: 6px;
      box-shadow: 0 1px 2px rgba(16,24,40,0.05);
      transition: all 0.15s ease;
      text-decoration: none;
    }
    .btn-white:hover {
      background: #F9FAFB;
      color: #1D2939;
    }
  </style>
</head>
<body>
<?php include "../dashboard/icon.php"; ?>
<?php include "../dashboard/header.php"; ?>

<div class="container-fluid">
  <div class="row">
    <?php include "../dashboard/menu.php"; ?>

    <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 py-4" style="background:#F8F9FA; min-height:100vh;">

      <!-- TOP WELCOME BAR -->
      <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pb-3 mb-4 border-bottom" style="border-color:#EAECF0 !important;">
        <div>
          <h3 class="mb-1" style="font-weight:700; color:#101828; font-size:22px; letter-spacing:-0.4px;">
            Simpanan Wajib
          </h3>
          <div class="d-flex align-items-center gap-2 flex-wrap" style="font-size:13px; color:#475467;">
            <span style="font-weight:600; color:#344054;"><?php echo $tanggalIndonesia; ?></span>
            <span style="color:#D0D5DD;">&bull;</span>
            <span>Monitoring setoran iuran wajib bulanan dan rekap pengingat jatuh tempo anggota</span>
          </div>
        </div>
        <div class="btn-toolbar mb-2 mb-md-0 d-flex gap-2">
          <button type="button" id="btnRefreshMain" class="btn btn-white btn-sm shadow-none" style="padding:7px 14px;">
            <i class="fe fe-rotate-cw" style="font-size:13px;"></i> Refresh Data
          </button>
        </div>
      </div>

      <!-- NAVIGATION TABS -->
      <div class="d-flex align-items-center gap-2 p-1.5 mb-4 bg-white" style="border:1px solid #EAECF0; border-radius:10px; width:fit-content; box-shadow:0 1px 2px rgba(16,24,40,0.04);">
        <button type="button" class="sw-tab-btn active" data-tab="pembayaran">
          <i class="fe fe-calendar" style="font-size:14px;"></i>
          <span>Monitoring Pembayaran</span>
        </button>
        <button type="button" class="sw-tab-btn" data-tab="reminder">
          <i class="fe fe-bell" style="font-size:14px;"></i>
          <span>Monitoring Reminder</span>
        </button>
      </div>

      <!-- ============================================================
           TAB 1 — MONITORING PEMBAYARAN
           ============================================================ -->
      <div id="pane-pembayaran">
        
        <!-- KPI SUMMARY CARDS -->
        <div class="row g-3 mb-4">
          <!-- Card 1: Total Anggota -->
          <div class="col-12 col-md-4">
            <div class="sw-stat-card">
              <div class="d-flex align-items-center justify-content-between">
                <span style="font-size:12px; font-weight:600; color:#475467; text-transform:uppercase; letter-spacing:0.5px;">
                  Total Anggota Wajib
                </span>
                <div style="width:34px; height:34px; border-radius:9px; background:#EFF8FF; color:#175CD3; border:1px solid #B2DDFF; display:flex; align-items:center; justify-content:center; font-size:13.5px;">
                  <i class="fa-solid fa-users"></i>
                </div>
              </div>
              <div class="mt-2">
                <h3 style="font-size:1.75rem; font-weight:700; color:#101828; margin:0;" id="kpiTotal">0</h3>
                <span style="font-size:11.5px; color:#667085;">Anggota aktif terdaftar</span>
              </div>
            </div>
          </div>

          <!-- Card 2: Sudah Bayar (Lunas) -->
          <div class="col-12 col-md-4">
            <div class="sw-stat-card">
              <div class="d-flex align-items-center justify-content-between">
                <span style="font-size:12px; font-weight:600; color:#475467; text-transform:uppercase; letter-spacing:0.5px;">
                  Sudah Bayar
                </span>
                <div style="width:34px; height:34px; border-radius:9px; background:#ECFDF3; color:#027A48; border:1px solid #A6F4C5; display:flex; align-items:center; justify-content:center; font-size:13.5px;">
                  <i class="fa-solid fa-circle-check"></i>
                </div>
              </div>
              <div class="mt-2">
                <h3 style="font-size:1.75rem; font-weight:700; color:#027A48; margin:0;" id="kpiPaid">0</h3>
                <span style="font-size:11.5px; color:#027A48; font-weight:500;">
                  <span style="width:6px; height:6px; border-radius:50%; background:#12B76A; display:inline-block;"></span> Iuran lunas periode ini
                </span>
              </div>
            </div>
          </div>

          <!-- Card 3: Belum Bayar (Highlight Orange/Red) -->
          <div class="col-12 col-md-4">
            <div class="sw-stat-card highlight-orange">
              <div class="d-flex align-items-center justify-content-between">
                <span style="font-size:12px; font-weight:700; color:#344054; text-transform:uppercase; letter-spacing:0.5px;">
                  Belum Bayar
                </span>
                <div style="width:34px; height:34px; border-radius:9px; background:#FFF0E6; color:#EA580C; border:1px solid #FFD6BA; display:flex; align-items:center; justify-content:center; font-size:13.5px;">
                  <i class="fa-solid fa-clock-rotate-left"></i>
                </div>
              </div>
              <div class="mt-2">
                <h3 style="font-size:1.75rem; font-weight:700; color:#C01048; margin:0;" id="kpiBelum">0</h3>
                <span style="font-size:11.5px; color:#B54708; font-weight:500;">
                  <span style="width:6px; height:6px; border-radius:50%; background:#F79009; display:inline-block;"></span> Belum setor / menunggak
                </span>
              </div>
            </div>
          </div>
        </div>

        <!-- MAIN TABLE CARD (UNIFIED ENTERPRISE TOOLBAR) -->
        <div class="sw-table-card">
          
          <!-- TOP TOOLBAR: Status Tabs + Periode Bulan & Tahun + Search Bar -->
          <div class="d-flex justify-content-between align-items-center p-3 border-bottom flex-wrap gap-3" style="border-color:#EAECF0 !important; background:#FFFFFF;">
            
            <!-- Left: Filter Status Tabs (Pill Group) -->
            <div class="d-flex align-items-center gap-1 p-1 flex-wrap" style="background:#F2F4F7; border-radius:9px;">
              <button type="button" class="status-tab-btn active-tab shadow-none" data-status="all">
                Semua (<span id="tabCountAll">0</span>)
              </button>
              <button type="button" class="status-tab-btn tab-approved shadow-none" data-status="sudah_bayar">
                Sudah Bayar (<span id="tabCountPaid">0</span>)
              </button>
              <button type="button" class="status-tab-btn tab-pending shadow-none" data-status="menunggu_persetujuan">
                Menunggu (<span id="tabCountPending">0</span>)
              </button>
              <button type="button" class="status-tab-btn tab-rejected shadow-none" data-status="belum_bayar">
                Belum Bayar (<span id="tabCountUnpaid">0</span>)
              </button>
            </div>

            <!-- Right Tools: Periode (Bulan & Tahun) + Search Bar -->
            <div class="d-flex align-items-center gap-2 flex-wrap">
              <!-- Periode Bulan -->
              <select id="filterBulan" class="custom-select-modern shadow-none" 
                      style="min-width:130px;">
              </select>

              <!-- Periode Tahun -->
              <input id="filterTahun" type="number" min="2020" max="2100" class="form-control form-control-sm shadow-none" 
                     style="height:36px; width:76px; border:1px solid #D0D5DD; border-radius:8px; font-size:12.5px; font-weight:500; color:#344054; text-align:center;" placeholder="Tahun">

              <!-- Search Bar -->
              <div class="search-wrapper" style="width:230px;">
                <div class="input-group" style="height:36px;">
                  <span class="input-group-text bg-white border-end-0" style="border-color:#D0D5DD; border-radius:8px 0 0 8px; padding-left:11px; padding-right:8px; height:36px;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none" stroke="#667085" stroke-width="2" viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                  </span>
                  <input type="text" id="filterKeyword" class="form-control border-start-0 shadow-none" placeholder="Cari nama, no. HP..." style="border-color:#D0D5DD; border-radius:0 8px 8px 0; font-size:12.5px; height:36px;" autocomplete="off">
                </div>
              </div>
            </div>

          </div>

          <!-- SUB-INFO BAR: Periode Badge & Besaran Iuran -->
          <div class="d-flex justify-content-between align-items-center px-3 py-2 border-bottom flex-wrap gap-2" style="background:#FCFCFD; border-color:#F2F4F7 !important; font-size:12px;">
            <div class="d-flex align-items-center gap-2">
              <span style="font-weight:600; color:#475467;">Periode:</span>
              <span class="badge" id="badgePeriodeWajib" style="background:#FFF0E6; color:#EA580C; border:1px solid #FFD6BA; font-size:11.5px; font-weight:600; border-radius:6px; padding:3px 8px;">
                Periode Aktif
              </span>
              <span style="color:#D0D5DD;">&bull;</span>
              <span style="color:#667085;">Jatuh tempo: +1 bulan dari tanggal daftar</span>
            </div>
            <div style="color:#667085;">
              Besaran Iuran: <strong style="color:#101828; font-weight:700;">Rp 15.000 / bulan</strong>
            </div>
          </div>

          <!-- TABLE -->
          <div class="table-responsive m-0">
            <table class="tbl-enterprise">
              <thead>
                <tr>
                  <th style="width:50px;" class="text-center">No</th>
                  <th>Nama Anggota</th>
                  <th style="width:130px;" class="text-end">Nominal</th>
                  <th style="width:170px;" class="text-center">Jatuh Tempo</th>
                  <th style="width:170px;" class="text-center">Tanggal Bayar</th>
                  <th style="width:190px;" class="text-center">Status Iuran</th>
                  <th style="width:120px;" class="text-center">Aksi</th>
                </tr>
              </thead>
              <tbody id="tbodyWajib">
                <tr>
                  <td colspan="7" class="text-center text-muted py-5">
                    <div class="spinner-border spinner-border-sm text-primary me-2" role="status"></div>
                    <span>Memuat data simpanan wajib...</span>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>

          <!-- FOOTER: Info & Pagination Identik Simpanan Pokok & Foto 3 -->
          <div class="sp-footer-bar">
            <div class="sp-footer-info" id="swPaginationInfo">
              Menampilkan data anggota
            </div>
            <div id="swPaginationWrapper"></div>
          </div>

        </div>

      </div>

      <!-- ============================================================
           TAB 2 — MONITORING REMINDER (FCM & PUSH)
           ============================================================ -->
      <div id="pane-reminder" style="display:none;">

        <!-- KPI SUMMARY CARDS FOR REMINDER -->
        <div class="row g-3 mb-4">
          <div class="col-6 col-md-3">
            <div class="sw-stat-card">
              <div class="d-flex align-items-center justify-content-between">
                <span style="font-size:12px; font-weight:600; color:#475467; text-transform:uppercase; letter-spacing:0.5px;">
                  Total Notifikasi
                </span>
                <div style="width:34px; height:34px; border-radius:9px; background:#EFF8FF; color:#175CD3; border:1px solid #B2DDFF; display:flex; align-items:center; justify-content:center; font-size:13.5px;">
                  <i class="fa-solid fa-paper-plane"></i>
                </div>
              </div>
              <div class="mt-2">
                <h3 style="font-size:1.75rem; font-weight:700; color:#101828; margin:0;" id="rmKpiTotal">0</h3>
                <span style="font-size:11.5px; color:#667085;">Semua log pengingat</span>
              </div>
            </div>
          </div>

          <div class="col-6 col-md-3">
            <div class="sw-stat-card">
              <div class="d-flex align-items-center justify-content-between">
                <span style="font-size:12px; font-weight:600; color:#475467; text-transform:uppercase; letter-spacing:0.5px;">
                  Pengingat H-3
                </span>
                <div style="width:34px; height:34px; border-radius:9px; background:#FFF4ED; color:#B54708; border:1px solid #FFD6BA; display:flex; align-items:center; justify-content:center; font-size:13.5px;">
                  <i class="fa-solid fa-bell"></i>
                </div>
              </div>
              <div class="mt-2">
                <h3 style="font-size:1.75rem; font-weight:700; color:#B54708; margin:0;" id="rmKpiH3">0</h3>
                <span style="font-size:11.5px; color:#667085;">3 hari sebelum tempo</span>
              </div>
            </div>
          </div>

          <div class="col-6 col-md-3">
            <div class="sw-stat-card">
              <div class="d-flex align-items-center justify-content-between">
                <span style="font-size:12px; font-weight:600; color:#475467; text-transform:uppercase; letter-spacing:0.5px;">
                  Pengingat H-1
                </span>
                <div style="width:34px; height:34px; border-radius:9px; background:#FFF1F3; color:#C01048; border:1px solid #FDA29B; display:flex; align-items:center; justify-content:center; font-size:13.5px;">
                  <i class="fa-solid fa-triangle-exclamation"></i>
                </div>
              </div>
              <div class="mt-2">
                <h3 style="font-size:1.75rem; font-weight:700; color:#C01048; margin:0;" id="rmKpiH1">0</h3>
                <span style="font-size:11.5px; color:#667085;">1 hari sebelum tempo</span>
              </div>
            </div>
          </div>

          <div class="col-6 col-md-3">
            <div class="sw-stat-card">
              <div class="d-flex align-items-center justify-content-between">
                <span style="font-size:12px; font-weight:600; color:#475467; text-transform:uppercase; letter-spacing:0.5px;">
                  Terkirim Sukses
                </span>
                <div style="width:34px; height:34px; border-radius:9px; background:#ECFDF3; color:#027A48; border:1px solid #A6F4C5; display:flex; align-items:center; justify-content:center; font-size:13.5px;">
                  <i class="fa-solid fa-check-double"></i>
                </div>
              </div>
              <div class="mt-2">
                <h3 style="font-size:1.75rem; font-weight:700; color:#027A48; margin:0;" id="rmKpiBerhasil">0</h3>
                <span style="font-size:11.5px; color:#027A48; font-weight:500;">
                  <span style="width:6px; height:6px; border-radius:50%; background:#12B76A; display:inline-block;"></span> FCM berhasil sampai
                </span>
              </div>
            </div>
          </div>
        </div>

        <!-- MAIN REMINDER CARD (UNIFIED ENTERPRISE TOOLBAR) -->
        <div class="sw-table-card">
          
          <!-- TOP TOOLBAR: Tipe Reminder + Filter Tanggal + Search Bar -->
          <div class="d-flex justify-content-between align-items-center p-3 border-bottom flex-wrap gap-3" style="border-color:#EAECF0 !important; background:#FFFFFF;">
            
            <!-- Left: Tipe Reminder Dropdown -->
            <div class="d-flex align-items-center gap-2">
              <select id="rmFilterTipe" class="custom-select-modern shadow-none" 
                      style="min-width:190px;">
                <option value="all">Semua Tipe Pengingat</option>
                <option value="h3_reminder">Pengingat H-3</option>
                <option value="h1_reminder">Pengingat H-1</option>
              </select>
            </div>

            <!-- Right Tools: Tanggal + Quick Buttons + Search Bar -->
            <div class="d-flex align-items-center gap-2 flex-wrap">
              <input type="date" id="rmFilterTanggal" class="form-control form-control-sm shadow-none" 
                     style="height:36px; border:1px solid #D0D5DD; border-radius:8px; font-size:12.5px; font-weight:500; color:#344054; background-color:#FFFFFF; padding:6px 12px; width:145px;">
              <button id="rmBtnToday" type="button" class="btn btn-white btn-sm shadow-none" style="height:36px; padding:0 12px; font-size:12px; font-weight:600; border:1px solid #D0D5DD; border-radius:8px;">Hari Ini</button>
              <button id="rmBtnReset" type="button" class="btn btn-white btn-sm shadow-none" style="height:36px; padding:0 12px; font-size:12px; font-weight:600; border:1px solid #D0D5DD; border-radius:8px;">Reset</button>

              <!-- Search Bar -->
              <div class="search-wrapper" style="width:230px;">
                <div class="input-group" style="height:36px;">
                  <span class="input-group-text bg-white border-end-0" style="border-color:#D0D5DD; border-radius:8px 0 0 8px; padding-left:11px; padding-right:8px; height:36px;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none" stroke="#667085" stroke-width="2" viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                  </span>
                  <input type="text" id="rmFilterKeyword" class="form-control border-start-0 shadow-none" placeholder="Cari nama, no. HP..." style="border-color:#D0D5DD; border-radius:0 8px 8px 0; font-size:12.5px; height:36px;" autocomplete="off">
                </div>
              </div>
            </div>

          </div>

          <!-- SUB-INFO BAR: Riwayat Notifikasi Pengingat FCM -->
          <div class="d-flex justify-content-between align-items-center px-3 py-2 border-bottom flex-wrap gap-2" style="background:#FCFCFD; border-color:#F2F4F7 !important; font-size:12px;">
            <div class="d-flex align-items-center gap-2">
              <span style="font-weight:600; color:#475467;">Log Notifikasi FCM</span>
              <span class="badge" style="background:#EFF8FF; color:#175CD3; border:1px solid #B2DDFF; font-size:11.5px; font-weight:600; border-radius:6px; padding:3px 8px;">
                Automated Push Logs
              </span>
            </div>
            <div style="color:#667085;">
              Pengingat otomatis H-3 dan H-1 jatuh tempo
            </div>
          </div>

          <!-- TABLE -->
          <div class="table-responsive m-0">
            <table class="tbl-enterprise">
              <thead>
                <tr>
                  <th style="width:50px;" class="text-center">No</th>
                  <th style="width:260px;">Nama Anggota</th>
                  <th style="width:130px;" class="text-center">Tipe Pengingat</th>
                  <th>Pesan Notifikasi</th>
                  <th style="width:130px;" class="text-center">Status FCM</th>
                  <th style="width:170px;" class="text-center">Waktu Kirim</th>
                </tr>
              </thead>
              <tbody id="tbodyReminder">
                <tr>
                  <td colspan="6" class="text-center text-muted py-5">
                    <div class="spinner-border spinner-border-sm text-primary me-2" role="status"></div>
                    <span>Memuat data pengingat...</span>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>

          <!-- FOOTER REMINDER PAGINATION -->
          <div class="sp-footer-bar">
            <div class="sp-footer-info" id="rmPaginationInfo">
              Menampilkan log notifikasi
            </div>
            <div id="rmPaginationWrapper"></div>
          </div>

        </div>

      </div>

    </main>
  </div>
</div>

<?php include "../dashboard/js.php"; ?>

<script>
(function () {
  function esc(v) {
    return String(v ?? '').replace(/&/g,'&amp;').replace(/</g,'&lt;')
      .replace(/>/g,'&gt;').replace(/"/g,'&quot;').replace(/'/g,'&#39;');
  }
  function toRupiah(n) { 
    return 'Rp ' + Number(n || 0).toLocaleString('id-ID'); 
  }
  function formatDateTime(raw) {
    if (!raw) return '<span class="text-muted">—</span>';
    const dt = new Date(String(raw).replace(' ','T'));
    if (isNaN(dt.getTime())) return esc(raw);
    const p = n => String(n).padStart(2,'0');
    return `${p(dt.getDate())}/${p(dt.getMonth()+1)}/${dt.getFullYear()} <span class="text-muted" style="font-size:11.5px;">${p(dt.getHours())}:${p(dt.getMinutes())}</span>`;
  }
  function todayStr() {
    const d = new Date(), p = n => String(n).padStart(2,'0');
    return `${d.getFullYear()}-${p(d.getMonth()+1)}-${p(d.getDate())}`;
  }
  const BULAN = ['','Januari','Februari','Maret','April','Mei','Juni',
                 'Juli','Agustus','September','Oktober','November','Desember'];

  // Global State
  let currentStatus = 'all';
  let currentPage = 1;
  const pageLimit = 10; // 10 items per page identik Simpanan Pokok (Foto 3)

  /* ---- Tab switching ---- */
  let rmLoaded = false;
  document.querySelectorAll('.sw-tab-btn').forEach(btn => {
    btn.addEventListener('click', () => {
      document.querySelectorAll('.sw-tab-btn').forEach(b => b.classList.remove('active'));
      btn.classList.add('active');
      const tab = btn.dataset.tab;
      document.getElementById('pane-pembayaran').style.display = tab === 'pembayaran' ? '' : 'none';
      document.getElementById('pane-reminder').style.display   = tab === 'reminder'   ? '' : 'none';
      if (tab === 'reminder' && !rmLoaded) { 
        rmLoaded = true; 
        loadReminder(); 
      }
    });
  });

  /* ================================================================
     TAB 1 — PEMBAYARAN
     ================================================================ */
  const tbodyWajib          = document.getElementById('tbodyWajib');
  const filterKeyword       = document.getElementById('filterKeyword');
  const filterBulan         = document.getElementById('filterBulan');
  const filterTahun         = document.getElementById('filterTahun');
  const swPaginationInfo    = document.getElementById('swPaginationInfo');
  const swPaginationWrapper = document.getElementById('swPaginationWrapper');

  function renderStatusBadge(kategori, label) {
    const t = esc(label || '-');
    if (kategori === 'sudah_bayar') {
      return `<span class="badge-status-pill badge-pill-success"><span class="dot"></span> ${t}</span>`;
    }
    if (kategori === 'menunggu_persetujuan') {
      return `<span class="badge-status-pill badge-pill-warning"><span class="dot"></span> ${t}</span>`;
    }
    if (String(label).toLowerCase().includes('terlambat')) {
      return `<span class="badge-status-pill badge-pill-danger"><span class="dot"></span> ${t}</span>`;
    }
    if (String(label).toLowerCase().includes('belum masuk')) {
      return `<span class="badge-status-pill badge-pill-secondary"><span class="dot"></span> ${t}</span>`;
    }
    return `<span class="badge-status-pill badge-pill-orange"><span class="dot"></span> ${t}</span>`;
  }

  // Render Modern Pagination (Identik Simpanan Pokok & Foto 3)
  function renderPagination(pg) {
    if (!pg || pg.total_records === 0) {
      swPaginationInfo.innerHTML = 'Menampilkan <strong>0</strong> data anggota';
      swPaginationWrapper.innerHTML = '';
      return;
    }

    const start = (pg.page - 1) * pg.limit + 1;
    const end = Math.min(pg.page * pg.limit, pg.total_records);
    swPaginationInfo.innerHTML = `Menampilkan <strong>${start} &ndash; ${end}</strong> dari <strong>${pg.total_records}</strong> permohonan`;

    if (pg.total_pages <= 1) {
      swPaginationWrapper.innerHTML = '';
      return;
    }

    let html = '<div class="pagination-modern">';
    
    // Tombol Prev
    html += `<button type="button" class="btn-pagination-nav ${!pg.has_prev ? 'disabled' : ''}" ${!pg.has_prev ? 'disabled' : ''} data-page="${pg.page - 1}">
      <i class="fa-solid fa-chevron-left" style="font-size:11px;"></i>
      <span class="d-none d-sm-inline ms-1">Sebelumnya</span>
    </button>`;

    // Numeric Pages with Ellipsis
    const total = pg.total_pages;
    const cur = pg.page;
    let range = [];
    if (total <= 7) {
      for (let i = 1; i <= total; i++) range.push(i);
    } else {
      if (cur <= 4) {
        range = [1, 2, 3, 4, 5, '...', total];
      } else if (cur >= total - 3) {
        range = [1, '...', total - 4, total - 3, total - 2, total - 1, total];
      } else {
        range = [1, '...', cur - 1, cur, cur + 1, '...', total];
      }
    }

    range.forEach(item => {
      if (item === '...') {
        html += `<span class="btn-pagination-num" style="cursor:default; color:#98A2B3;">&hellip;</span>`;
      } else if (item === cur) {
        html += `<button type="button" class="btn-pagination-num active" aria-current="page">${item}</button>`;
      } else {
        html += `<button type="button" class="btn-pagination-num" data-page="${item}">${item}</button>`;
      }
    });

    // Tombol Next
    html += `<button type="button" class="btn-pagination-nav ${!pg.has_next ? 'disabled' : ''}" ${!pg.has_next ? 'disabled' : ''} data-page="${pg.page + 1}">
      <span class="d-none d-sm-inline me-1">Selanjutnya</span>
      <i class="fa-solid fa-chevron-right" style="font-size:11px;"></i>
    </button>`;
    
    html += '</div>';
    swPaginationWrapper.innerHTML = html;
  }

  // Pagination Click Handler
  swPaginationWrapper.addEventListener('click', (e) => {
    const btn = e.target.closest('[data-page]');
    if (!btn || btn.disabled || btn.classList.contains('disabled')) return;
    currentPage = parseInt(btn.getAttribute('data-page'), 10);
    loadPembayaran();
  });

  window.handleAction = async function (swId, action) {
    const actionText = action === 'approve' ? 'menyetujui' : 'menolak';
    if (!confirm(`Apakah Anda yakin ingin ${actionText} pembayaran simpanan wajib ini?`)) return;
    try {
      const res  = await fetch('approve.php', {
        method: 'POST', headers: { 'Content-Type': 'application/json' },
        credentials: 'same-origin', body: JSON.stringify({ action, sw_id: swId }),
      });
      const json = await res.json();
      if (json.success) {
        loadPembayaran();
      } else {
        alert('Gagal: ' + (json.message || 'Terjadi kesalahan sistem'));
      }
    } catch (e) { 
      alert('Terjadi gangguan jaringan saat memproses aksi.'); 
    }
  };

  function fillBulanSelect() {
    const now = new Date();
    filterBulan.innerHTML = BULAN.map((nm, i) => i === 0 ? '' :
      `<option value="${i}" ${i === now.getMonth()+1 ? 'selected' : ''}>${nm}</option>`).join('');
    filterTahun.value = String(now.getFullYear());
  }

  async function loadPembayaran() {
    tbodyWajib.innerHTML = `<tr><td colspan="7" class="text-center text-muted py-5">
      <div class="spinner-border spinner-border-sm text-primary me-2" role="status"></div>
      <span>Memuat data anggota...</span>
    </td></tr>`;

    const params = new URLSearchParams({
      status: currentStatus, 
      q: filterKeyword.value || '',
      bulan: filterBulan.value, 
      tahun: filterTahun.value, 
      page: currentPage,
      limit: pageLimit,
    });

    try {
      const res  = await fetch('list.php?' + params, { credentials: 'same-origin' });
      const json = await res.json();
      
      if (!json.success) {
        tbodyWajib.innerHTML = `<tr><td colspan="7" class="text-center text-muted py-5">
          <i class="fe fe-alert-circle d-block mb-2" style="font-size:24px; color:#F04438;"></i>
          <span>${esc(json.message || 'Tidak ada data ditemukan')}</span>
        </td></tr>`;
        renderPagination({ total_records: 0 });
        return;
      }

      const s = json.summary || {};
      const totalAll = s.total_anggota || 0;
      const totalPaid = s.sudah_bayar || 0;
      const totalPending = s.menunggu_persetujuan || 0;
      const totalUnpaid = s.belum_bayar || 0;

      // Update KPI Cards
      document.getElementById('kpiTotal').textContent = Number(totalAll).toLocaleString('id-ID');
      document.getElementById('kpiPaid').textContent  = Number(totalPaid).toLocaleString('id-ID');
      document.getElementById('kpiBelum').textContent = Number(totalUnpaid).toLocaleString('id-ID');
      
      // Update Status Filter Tabs Count Badges (Identik Simpanan Pokok)
      document.getElementById('tabCountAll').textContent     = Number(totalAll).toLocaleString('id-ID');
      document.getElementById('tabCountPaid').textContent    = Number(totalPaid).toLocaleString('id-ID');
      document.getElementById('tabCountPending').textContent = Number(totalPending).toLocaleString('id-ID');
      document.getElementById('tabCountUnpaid').textContent  = Number(totalUnpaid).toLocaleString('id-ID');

      const meta = json.meta || {};
      const badgePeriode = document.getElementById('badgePeriodeWajib');
      if (badgePeriode && meta.periode) {
        badgePeriode.textContent = 'Periode: ' + meta.periode;
      }

      const rows = json.data || [];
      const pg = json.pagination || { page: 1, limit: pageLimit, total_records: rows.length, total_pages: 1 };
      renderPagination(pg);

      if (!rows.length) {
        tbodyWajib.innerHTML = `<tr><td colspan="7" class="text-center text-muted py-5">
          <i class="fe fe-inbox d-block mb-2" style="font-size:26px; color:#98A2B3;"></i>
          <span>Tidak ada data anggota untuk filter yang dipilih.</span>
        </td></tr>`;
        return;
      }

      const pageStartNo = (pg.page - 1) * pg.limit;

      tbodyWajib.innerHTML = rows.map((row, idx) => {
        const name = row.nama_lengkap || 'Anggota';
        const initial = name.trim().charAt(0).toUpperCase() || 'A';
        const phone = row.no_hp ? esc(row.no_hp) : '-';
        const phoneClean = String(row.no_hp || '').replace(/\D/g, '');
        
        // Avatar: Tampilkan foto jika ada, jika tidak ada atau gagal load fallback ke Orange Circle
        let avatarHtml = '';
        if (row.foto_url) {
          avatarHtml = `
            <div style="flex-shrink:0;">
              <img src="${esc(row.foto_url)}" 
                   alt="${esc(name)}" 
                   class="sp-avatar-img" 
                   onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
              <div class="sp-avatar-circle" style="display:none;">
                ${initial}
              </div>
            </div>
          `;
        } else {
          avatarHtml = `
            <div class="sp-avatar-circle">
              ${initial}
            </div>
          `;
        }

        // Aksi kolom
        let aksiHtml = '<span class="text-muted small">—</span>';
        if (row.pending_sw_id) {
          aksiHtml = `
            <div class="d-flex align-items-center justify-content-center gap-1">
              <button class="btn btn-sm btn-white p-1 px-2 text-success shadow-none" title="Setujui Pembayaran" onclick="handleAction(${row.pending_sw_id}, 'approve')" style="font-size:11.5px;">
                <i class="fe fe-check"></i>
              </button>
              <button class="btn btn-sm btn-white p-1 px-2 text-danger shadow-none" title="Tolak Pembayaran" onclick="handleAction(${row.pending_sw_id}, 'reject')" style="font-size:11.5px;">
                <i class="fe fe-x"></i>
              </button>
            </div>
          `;
        } else if (row.status_kategori === 'belum_bayar' && phoneClean) {
          const waText = encodeURIComponent(`Halo ${name}, pengingat dari Koperasi GAS bahwa iuran Simpanan Wajib sebesar Rp 15.000 untuk periode ${BULAN[filterBulan.value]} ${filterTahun.value} belum tercatat. Mohon segera melakukan pembayaran. Terima kasih.`);
          aksiHtml = `
            <a href="https://wa.me/${phoneClean}?text=${waText}" target="_blank" rel="noopener noreferrer" 
               class="btn btn-sm btn-white p-1 px-2 shadow-none" style="font-size:11.5px; color:#027A48;" title="Kirim Pengingat WhatsApp">
              <i class="fa-brands fa-whatsapp" style="color:#25D366; font-size:13px;"></i>
              <span>Ingatkan</span>
            </a>
          `;
        }

        return `<tr>
          <td class="text-center text-muted" style="font-size:12px;">${pageStartNo + idx + 1}</td>
          <td>
            <div class="sp-user-cell">
              ${avatarHtml}
              <div>
                <div class="sp-user-name">${esc(name)}</div>
                <div class="sp-user-phone">
                  <i class="fe fe-phone" style="font-size:10px;"></i>
                  <span>${phone}</span>
                </div>
              </div>
            </div>
          </td>
          <td class="text-end" style="font-weight:600; color:#101828; font-size:13.5px;">
            ${toRupiah(row.nominal)}
          </td>
          <td class="text-center" style="font-size:12.5px;">
            ${formatDateTime(row.due_date)}
          </td>
          <td class="text-center" style="font-size:12.5px;">
            ${formatDateTime(row.paid_at)}
          </td>
          <td class="text-center">
            ${renderStatusBadge(row.status_kategori, row.status_label)}
          </td>
          <td class="text-center">
            ${aksiHtml}
          </td>
        </tr>`;
      }).join('');

    } catch (e) {
      tbodyWajib.innerHTML = `<tr><td colspan="7" class="text-center text-muted py-5">
        <i class="fe fe-alert-triangle d-block mb-2 text-danger" style="font-size:26px;"></i>
        <span>Gagal memuat data simpanan wajib. Silakan coba lagi.</span>
      </td></tr>`;
      renderPagination({ total_records: 0 });
    }
  }

  // Filter Tabs Event (Identik Simpanan Pokok)
  document.querySelectorAll('#pane-pembayaran .status-tab-btn').forEach(btn => {
    btn.addEventListener('click', () => {
      if (btn.classList.contains('active-tab')) return;
      document.querySelectorAll('#pane-pembayaran .status-tab-btn').forEach(b => b.classList.remove('active-tab'));
      btn.classList.add('active-tab');
      currentStatus = btn.getAttribute('data-status');
      currentPage = 1;
      loadPembayaran();
    });
  });

  // Search Debounce
  let searchTimer;
  filterKeyword.addEventListener('input', () => {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(() => {
      currentPage = 1;
      loadPembayaran();
    }, 350);
  });
  filterKeyword.addEventListener('keydown', e => { 
    if (e.key === 'Enter') { 
      e.preventDefault(); 
      clearTimeout(searchTimer);
      currentPage = 1;
      loadPembayaran(); 
    } 
  });

  filterBulan.addEventListener('change', () => {
    currentPage = 1;
    loadPembayaran();
  });

  let tahunTimer;
  filterTahun.addEventListener('input', () => {
    clearTimeout(tahunTimer);
    tahunTimer = setTimeout(() => {
      currentPage = 1;
      loadPembayaran();
    }, 400);
  });
  filterTahun.addEventListener('change', () => {
    clearTimeout(tahunTimer);
    currentPage = 1;
    loadPembayaran();
  });

  document.getElementById('btnRefreshMain').addEventListener('click', () => {
    if (document.getElementById('pane-pembayaran').style.display !== 'none') {
      loadPembayaran();
    } else {
      loadReminder();
    }
  });

  /* ================================================================
     TAB 2 — REMINDER
     ================================================================ */
  const tbodyReminder       = document.getElementById('tbodyReminder');
  const rmFilterTanggal     = document.getElementById('rmFilterTanggal');
  const rmFilterTipe        = document.getElementById('rmFilterTipe');
  const rmFilterKeyword     = document.getElementById('rmFilterKeyword');
  const rmPaginationInfo    = document.getElementById('rmPaginationInfo');
  const rmPaginationWrapper = document.getElementById('rmPaginationWrapper');

  let rmCurrentPage = 1;
  const rmPageLimit = 10;
  let rmRawData = [];

  function renderRmPagination(totalRecords, page, limit) {
    if (totalRecords === 0) {
      rmPaginationInfo.innerHTML = 'Menampilkan <strong>0</strong> log pengingat';
      rmPaginationWrapper.innerHTML = '';
      return;
    }
    const totalPages = Math.max(1, Math.ceil(totalRecords / limit));
    const start = (page - 1) * limit + 1;
    const end = Math.min(page * limit, totalRecords);
    rmPaginationInfo.innerHTML = `Menampilkan <strong>${start} &ndash; ${end}</strong> dari <strong>${totalRecords}</strong> pengingat`;

    if (totalPages <= 1) {
      rmPaginationWrapper.innerHTML = '';
      return;
    }

    let html = '<div class="pagination-modern">';
    html += `<button type="button" class="btn-pagination-nav ${page <= 1 ? 'disabled' : ''}" ${page <= 1 ? 'disabled' : ''} data-rmpage="${page - 1}">
      <i class="fa-solid fa-chevron-left" style="font-size:11px;"></i>
      <span class="d-none d-sm-inline ms-1">Sebelumnya</span>
    </button>`;

    for (let i = 1; i <= totalPages; i++) {
      if (totalPages > 7 && i > 4 && i < totalPages - 1 && Math.abs(i - page) > 1) {
        if (i === 5 || i === totalPages - 2) html += `<span class="btn-pagination-num" style="cursor:default; color:#98A2B3;">&hellip;</span>`;
        continue;
      }
      if (i === page) {
        html += `<button type="button" class="btn-pagination-num active">${i}</button>`;
      } else {
        html += `<button type="button" class="btn-pagination-num" data-rmpage="${i}">${i}</button>`;
      }
    }

    html += `<button type="button" class="btn-pagination-nav ${page >= totalPages ? 'disabled' : ''}" ${page >= totalPages ? 'disabled' : ''} data-rmpage="${page + 1}">
      <span class="d-none d-sm-inline me-1">Selanjutnya</span>
      <i class="fa-solid fa-chevron-right" style="font-size:11px;"></i>
    </button></div>`;

    rmPaginationWrapper.innerHTML = html;
  }

  rmPaginationWrapper.addEventListener('click', (e) => {
    const btn = e.target.closest('[data-rmpage]');
    if (!btn || btn.disabled || btn.classList.contains('disabled')) return;
    rmCurrentPage = parseInt(btn.getAttribute('data-rmpage'), 10);
    renderReminderRows();
  });

  function renderReminderRows() {
    const totalRecords = rmRawData.length;
    renderRmPagination(totalRecords, rmCurrentPage, rmPageLimit);

    if (!totalRecords) {
      tbodyReminder.innerHTML = `<tr><td colspan="6" class="text-center text-muted py-5">
        <i class="fe fe-inbox d-block mb-2" style="font-size:26px; color:#98A2B3;"></i>
        <span>Tidak ada riwayat pengingat yang ditemukan.</span>
      </td></tr>`;
      return;
    }

    const start = (rmCurrentPage - 1) * rmPageLimit;
    const paged = rmRawData.slice(start, start + rmPageLimit);

    tbodyReminder.innerHTML = paged.map((row, idx) => {
      const name = row.nama_lengkap || ('User #' + (row.user_id || '-'));
      const initial = name.trim().charAt(0).toUpperCase() || 'A';
      const phone = row.no_hp ? esc(row.no_hp) : '-';

      let avatarHtml = '';
      if (row.foto_url) {
        avatarHtml = `
          <div style="flex-shrink:0;">
            <img src="${esc(row.foto_url)}" 
                 alt="${esc(name)}" 
                 class="sp-avatar-img" 
                 onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
            <div class="sp-avatar-circle" style="display:none;">${initial}</div>
          </div>
        `;
      } else {
        avatarHtml = `<div class="sp-avatar-circle">${initial}</div>`;
      }

      const tipeBadge = row.type === 'h3_reminder'
        ? '<span class="badge-status-pill badge-pill-warning"><span class="dot"></span> H-3</span>'
        : '<span class="badge-status-pill badge-pill-danger"><span class="dot"></span> H-1</span>';

      const isSuccess = String(row.message).toLowerCase().includes('success');
      const fcmBadge = isSuccess
        ? '<span class="badge-status-pill badge-pill-success"><span class="dot"></span> Berhasil</span>'
        : '<span class="badge-status-pill badge-pill-danger"><span class="dot"></span> Gagal</span>';

      return `<tr>
        <td class="text-center text-muted" style="font-size:12px;">${start + idx + 1}</td>
        <td>
          <div class="sp-user-cell">
            ${avatarHtml}
            <div>
              <div class="sp-user-name">${esc(name)}</div>
              <div class="sp-user-phone">
                <i class="fe fe-phone" style="font-size:10px;"></i>
                <span>${phone}</span>
              </div>
            </div>
          </div>
        </td>
        <td class="text-center">${tipeBadge}</td>
        <td style="white-space:normal; max-width:380px; font-size:12.5px; color:#344054;">
          ${esc(row.message)}
        </td>
        <td class="text-center">${fcmBadge}</td>
        <td class="text-center" style="font-size:12.5px;">
          ${formatDateTime(row.created_at)}
        </td>
      </tr>`;
    }).join('');
  }

  async function loadReminder() {
    tbodyReminder.innerHTML = `<tr><td colspan="6" class="text-center text-muted py-5">
      <div class="spinner-border spinner-border-sm text-primary me-2" role="status"></div>
      <span>Memuat data log reminder...</span>
    </td></tr>`;

    const params = new URLSearchParams({
      tanggal: rmFilterTanggal.value || '', 
      tipe: rmFilterTipe.value, 
      q: rmFilterKeyword.value || '',
    });

    try {
      const res  = await fetch('reminder_list.php?' + params, { credentials: 'same-origin' });
      const json = await res.json();
      
      if (!json.success) {
        tbodyReminder.innerHTML = `<tr><td colspan="6" class="text-center text-muted py-5">
          <i class="fe fe-alert-circle d-block mb-2" style="font-size:24px; color:#F04438;"></i>
          <span>${esc(json.message || 'Tidak ada data')}</span>
        </td></tr>`;
        renderRmPagination(0, 1, rmPageLimit);
        return;
      }

      rmRawData = json.data || [];
      document.getElementById('rmKpiTotal').textContent    = Number(rmRawData.length).toLocaleString('id-ID');
      document.getElementById('rmKpiH3').textContent       = Number(rmRawData.filter(r => r.type === 'h3_reminder').length).toLocaleString('id-ID');
      document.getElementById('rmKpiH1').textContent       = Number(rmRawData.filter(r => r.type === 'h1_reminder').length).toLocaleString('id-ID');
      document.getElementById('rmKpiBerhasil').textContent = Number(rmRawData.filter(r => String(r.message).toLowerCase().includes('success')).length).toLocaleString('id-ID');

      rmCurrentPage = 1;
      renderReminderRows();

    } catch (e) {
      tbodyReminder.innerHTML = `<tr><td colspan="6" class="text-center text-muted py-5">
        <i class="fe fe-alert-triangle d-block mb-2 text-danger" style="font-size:26px;"></i>
        <span>Gagal memuat log reminder. Silakan coba lagi.</span>
      </td></tr>`;
      renderRmPagination(0, 1, rmPageLimit);
    }
  }

  let rmSearchTimer;
  rmFilterKeyword.addEventListener('input', () => {
    clearTimeout(rmSearchTimer);
    rmSearchTimer = setTimeout(() => {
      loadReminder();
    }, 350);
  });
  rmFilterKeyword.addEventListener('keydown', e => { 
    if (e.key === 'Enter') { e.preventDefault(); clearTimeout(rmSearchTimer); loadReminder(); } 
  });

  rmFilterTipe.addEventListener('change', loadReminder);
  rmFilterTanggal.addEventListener('change', loadReminder);

  document.getElementById('rmBtnToday').addEventListener('click', () => { 
    rmFilterTanggal.value = todayStr(); 
    loadReminder(); 
  });
  document.getElementById('rmBtnReset').addEventListener('click', () => {
    rmFilterTanggal.value = ''; 
    rmFilterTipe.value = 'all'; 
    rmFilterKeyword.value = '';
    loadReminder();
  });

  /* ---- Init ---- */
  fillBulanSelect();
  loadPembayaran();
  rmFilterTanggal.value = todayStr();

})();
</script>
</body>
</html>