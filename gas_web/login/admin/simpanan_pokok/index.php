<!DOCTYPE html>
<html lang="id" data-bs-theme="auto">
<?php 
date_default_timezone_set('Asia/Jakarta');
include "../dashboard/head.php"; 
require_once __DIR__ . '/../../../flutter_api/simpanan_pokok_helper.php';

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

// Precalculate initial KPI metrics server-side (prevent 0 flash or stale overwrite)
$db = (isset($con) && $con instanceof mysqli) ? $con : ((isset($koneksi) && $koneksi instanceof mysqli) ? $koneksi : null);
$initialSummary = [
  'total_all' => 0,
  'total_nominal' => 0,
  'count_pending' => 0,
  'count_approved' => 0,
  'count_rejected' => 0,
];

if ($db instanceof mysqli) {
  sp_ensure_tables($db);
  $reqTable = sp_request_table_name($db);
  $sumRes = $db->query("SELECT 
      COUNT(*) as total_all,
      COALESCE(SUM(CASE WHEN status IN ('approved', 'berhasil') THEN jumlah ELSE 0 END), 0) as total_nominal,
      COALESCE(SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END), 0) as count_pending,
      COALESCE(SUM(CASE WHEN status IN ('approved', 'berhasil') THEN 1 ELSE 0 END), 0) as count_approved,
      COALESCE(SUM(CASE WHEN status = 'rejected' THEN 1 ELSE 0 END), 0) as count_rejected
  FROM {$reqTable}");
  if ($sumRes) {
    $row = $sumRes->fetch_assoc();
    if ($row) {
      $initialSummary = $row;
    }
  }
}
?>
<head>
  <style>
    /* ========================================================================
       SIMPANAN POKOK - Ultra-Clean Fintech Enterprise (Stripe / Linear)
       Identik dengan Standar Halaman Pencairan Tabungan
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

    /* KPI Summary Cards Grid */
    .sp-kpi-grid {
      display: grid;
      grid-template-columns: repeat(4, 1fr);
      gap: 1rem;
      margin-bottom: 1.25rem;
    }
    @media (max-width: 1199px) {
      .sp-kpi-grid { grid-template-columns: repeat(2, 1fr); }
    }
    @media (max-width: 576px) {
      .sp-kpi-grid { grid-template-columns: 1fr; }
    }

    .rekap-summary-card {
      background: #FFFFFF;
      border: 1px solid #EAECF0;
      border-radius: 14px;
      padding: 18px 20px;
      box-shadow: 0 1px 3px rgba(16, 24, 40, 0.04);
      transition: transform 0.15s ease, box-shadow 0.15s ease;
      height: 100%;
      position: relative;
      overflow: hidden;
    }
    .rekap-summary-card:hover {
      transform: translateY(-2px);
      box-shadow: 0 4px 12px -2px rgba(16, 24, 40, 0.08);
    }
    .summary-card-header {
      display: flex;
      align-items: center;
      justify-content: space-between;
      margin-bottom: 12px;
    }
    .summary-card-label {
      font-size: 11.5px;
      font-weight: 700;
      text-transform: uppercase;
      letter-spacing: 0.04em;
      color: #667085;
    }
    .summary-card-icon-box {
      width: 38px;
      height: 38px;
      border-radius: 10px;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      font-size: 15px;
    }
    .summary-card-value {
      font-size: 1.55rem;
      font-weight: 800;
      color: #101828;
      letter-spacing: -0.03em;
      line-height: 1.2;
      margin-bottom: 4px;
      font-variant-numeric: tabular-nums;
    }
    .summary-card-sub {
      font-size: 12px;
      font-weight: 500;
      color: #667085;
      display: flex;
      align-items: center;
      gap: 5px;
    }

    /* Modern Fintech Typography */
    .fintech-amount-wrap {
      display: inline-flex;
      align-items: baseline;
      gap: 4px;
    }
    .fintech-currency-prefix {
      font-size: 1rem;
      font-weight: 700;
      color: #667085;
      user-select: none;
    }
    .fintech-amount-val {
      font-size: 1.55rem;
      font-weight: 800;
      color: #101828;
      letter-spacing: -0.03em;
      font-variant-numeric: tabular-nums;
    }

    /* Status Filter Tabs (Identik Pencairan Tabungan) */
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

    /* 1-Page Locked Table Layout (Zero Horizontal Scrollbar on Desktop) */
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
    }

    #tblRequest {
      width: 100% !important;
      table-layout: fixed;
      border-collapse: separate;
      border-spacing: 0;
      margin-bottom: 0;
      font-size: 13px;
    }
    #tblRequest thead th {
      background-color: #F9FAFB !important;
      color: #475467 !important;
      font-size: 12px !important;
      font-weight: 600 !important;
      text-transform: uppercase !important;
      letter-spacing: 0.5px !important;
      padding: 12px 10px !important;
      border-top: none !important;
      border-bottom: 1px solid #EAECF0 !important;
      white-space: nowrap !important;
      vertical-align: middle !important;
      text-align: center !important;
    }
    #tblRequest tbody td {
      padding: 12px 10px !important;
      vertical-align: middle !important;
      border-bottom: 1px solid #F2F4F7 !important;
      color: #344054;
      background-color: #FFFFFF;
      transition: background-color 0.15s ease;
    }
    #tblRequest tbody tr:hover td {
      background-color: #FAFAFA !important;
    }

    /* Column Width Allocation (Balanced: Extra Room for Pengguna & Waktu, Compact Aksi) */
    .col-no      { width: 4%; text-align: center; }
    .col-user    { width: 27%; }
    .col-nominal { width: 13%; text-align: right; }
    .col-proof   { width: 11%; text-align: center; }
    .col-status  { width: 12%; text-align: center; }
    .col-time    { width: 16%; text-align: center; }
    .col-action  { width: 17%; text-align: center; }

    /* Orange Profile Icon / Avatar System */
    .sp-user-cell {
      display: flex;
      align-items: center;
      gap: 10px;
    }
    .sp-avatar-circle {
      width: 36px;
      height: 36px;
      border-radius: 50%;
      background: #FFF0E6;
      color: #FF5F0A;
      font-weight: 700;
      font-size: 13.5px;
      display: flex;
      align-items: center;
      justify-content: center;
      border: 1.5px solid #FFD6AE;
      flex-shrink: 0;
    }
    .sp-avatar-img {
      width: 36px;
      height: 36px;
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

    /* Nominal Val */
    .sp-nominal-val {
      font-weight: 700;
      font-size: 13.5px;
      color: #101828;
      letter-spacing: -0.01em;
      font-variant-numeric: tabular-nums;
    }
    .sp-nominal-sub {
      font-size: 10.5px;
      font-weight: 600;
      color: #667085;
      text-transform: uppercase;
    }

    /* Proof (Bukti Transfer) */
    .btn-view-proof {
      display: inline-flex;
      align-items: center;
      gap: 5px;
      padding: 5px 10px;
      font-size: 11.5px;
      font-weight: 600;
      border-radius: 7px;
      background: #FFFFFF;
      border: 1px solid #D0D5DD;
      color: #344054;
      cursor: pointer;
      transition: all 0.15s ease;
      white-space: nowrap;
    }
    .btn-view-proof:hover {
      background: var(--sp-primary-light);
      border-color: var(--sp-primary-border);
      color: var(--sp-primary);
    }

    /* Status Badges */
    .sp-status-badge {
      display: inline-flex;
      align-items: center;
      gap: 5px;
      padding: 4px 10px;
      border-radius: 999px;
      font-size: 11.5px;
      font-weight: 600;
      white-space: nowrap;
    }
    .status-success {
      background: var(--sp-success-light);
      border: 1px solid var(--sp-success-border);
      color: var(--sp-success);
    }
    .status-warning {
      background: var(--sp-warning-light);
      border: 1px solid var(--sp-warning-border);
      color: var(--sp-warning);
    }
    .status-danger {
      background: var(--sp-danger-light);
      border: 1px solid var(--sp-danger-border);
      color: var(--sp-danger);
    }

    /* Action Buttons in Row */
    .btn-sp-action {
      display: inline-flex;
      align-items: center;
      gap: 4px;
      padding: 5px 9px;
      border-radius: 7px;
      font-size: 11.5px;
      font-weight: 600;
      border: none;
      cursor: pointer;
      transition: all 0.15s ease;
      white-space: nowrap;
    }
    .btn-sp-approve {
      background: #ECFDF3;
      border: 1px solid #A6F4C5;
      color: #027A48;
    }
    .btn-sp-approve:hover {
      background: #027A48;
      border-color: #027A48;
      color: #FFFFFF;
      box-shadow: 0 2px 6px rgba(2, 122, 72, 0.25);
    }
    .btn-sp-reject {
      background: #FEF3F2;
      border: 1px solid #FECDCA;
      color: #D92D20;
    }
    .btn-sp-reject:hover {
      background: #F04438;
      border-color: #F04438;
      color: #FFFFFF;
    }

    /* Footer Pagination Bar */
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
    .btn-pagination-nav:hover:not(:disabled) {
      background: #F9FAFB;
      color: #101828;
      border-color: #D0D5DD;
    }
    .btn-pagination-nav:disabled {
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

    /* Modal Proof Preview - Compact & Professional Fintech Dialog */
    .proof-modal-card {
      max-width: 440px !important;
      margin: 1.5rem auto;
    }
    .proof-receipt-box {
      background: #F8FAFC;
      border: 1px solid #EAECF0;
      border-radius: 10px;
      padding: 10px 14px;
      margin-bottom: 12px;
    }
    .proof-img-container {
      background: #F8FAFC;
      border: 1px dashed #D0D5DD;
      border-radius: 10px;
      padding: 8px;
      display: flex;
      align-items: center;
      justify-content: center;
      min-height: 180px;
      max-height: 270px;
      overflow: hidden;
      cursor: zoom-in;
    }
    .proof-img-container img {
      max-width: 100%;
      max-height: 254px;
      object-fit: contain;
      border-radius: 6px;
      box-shadow: 0 2px 8px rgba(16, 24, 40, 0.08);
      transition: transform 0.2s ease;
    }

    /* Preset Chips */
    .preset-chips-wrap {
      display: flex;
      flex-wrap: wrap;
      gap: 6px;
      margin-bottom: 12px;
    }
    .btn-preset-chip {
      font-size: 11px;
      font-weight: 600;
      padding: 4px 10px;
      border-radius: 999px;
      background: #F2F4F7;
      border: 1px solid #E4E7EC;
      color: #475467;
      cursor: pointer;
      transition: all 0.15s ease;
    }
    .btn-preset-chip:hover {
      background: var(--sp-primary-light);
      border-color: var(--sp-primary-border);
      color: var(--sp-primary);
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
      
      <!-- TOP WELCOME BAR (IDENTIK PENCAIRAN TABUNGAN) -->
      <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pb-3 mb-4 border-bottom" style="border-color:#EAECF0 !important;">
        <div>
          <h3 class="mb-1" style="font-weight:700; color:#101828; font-size:22px; letter-spacing:-0.4px;">
            Persetujuan Simpanan Pokok
          </h3>
          <div class="d-flex align-items-center gap-2 flex-wrap" style="font-size:13px; color:#475467;">
            <span style="font-weight:600; color:#344054;"><?php echo $tanggalIndonesia; ?></span>
            <span style="color:#D0D5DD;">•</span>
            <span>Kelola, verifikasi, dan pantau setoran modal awal simpanan pokok anggota koperasi.</span>
          </div>
        </div>
      </div>

      <!-- KPI 4 Cards Grid (Font Plus Jakarta Sans Seragam & Elegan) -->
      <div class="sp-kpi-grid">
        <!-- Card 1: Total Dana Terkumpul -->
        <div class="rekap-summary-card" data-no-sync="true">
          <div class="summary-card-header">
            <span class="summary-card-label">TOTAL DANA TERKUMPUL</span>
            <span class="summary-card-icon-box" style="background:#FFF0E6; color:#FF5F0A;">
              <i class="fa-solid fa-wallet"></i>
            </span>
          </div>
          <div class="summary-card-value">
            <div class="fintech-amount-wrap">
              <span class="fintech-currency-prefix">Rp</span>
              <span class="fintech-amount-val" id="kpiTotalNominal"><?= number_format((float)($initialSummary['total_nominal'] ?? 0), 0, ',', '.') ?></span>
            </div>
          </div>
          <div class="summary-card-sub">
            <span style="color:#027A48; font-weight:600;"><i class="fa-solid fa-circle-check"></i> Setoran simpanan pokok berhasil</span>
          </div>
        </div>

        <!-- Card 2: Menunggu Verifikasi -->
        <div class="rekap-summary-card" data-no-sync="true">
          <div class="summary-card-header">
            <span class="summary-card-label">MENUNGGU VERIFIKASI</span>
            <span class="summary-card-icon-box" style="background:#FFFAEB; color:#B54708;">
              <i class="fa-solid fa-clock-rotate-left"></i>
            </span>
          </div>
          <div class="summary-card-value" id="kpiPendingCount"><?= number_format((int)($initialSummary['count_pending'] ?? 0), 0, ',', '.') ?></div>
          <div class="summary-card-sub" id="kpiPendingSub">
            <?php if (($initialSummary['count_pending'] ?? 0) > 0): ?>
              <span class="badge bg-warning text-dark fw-bold" style="font-size:10.5px;"><span class="status-pulse-dot me-1"></span><?= (int)$initialSummary['count_pending'] ?> butuh verifikasi</span>
            <?php else: ?>
              <span style="color:#027A48; font-weight:600;"><i class="fa-solid fa-circle-check"></i> Semua pengajuan telah diproses</span>
            <?php endif; ?>
          </div>
        </div>

        <!-- Card 3: Pengajuan Disetujui -->
        <div class="rekap-summary-card" data-no-sync="true">
          <div class="summary-card-header">
            <span class="summary-card-label">PENGAJUAN DISETUJUI</span>
            <span class="summary-card-icon-box" style="background:#ECFDF3; color:#027A48;">
              <i class="fa-solid fa-check-double"></i>
            </span>
          </div>
          <div class="summary-card-value" id="kpiApprovedCount"><?= number_format((int)($initialSummary['count_approved'] ?? 0), 0, ',', '.') ?></div>
          <div class="summary-card-sub">
            <span style="color:#027A48; font-weight:600;"><i class="fa-solid fa-arrow-trend-up"></i> Anggota lunas simpanan pokok</span>
          </div>
        </div>

        <!-- Card 4: Pengajuan Ditolak -->
        <div class="rekap-summary-card" data-no-sync="true">
          <div class="summary-card-header">
            <span class="summary-card-label">PENGAJUAN DITOLAK</span>
            <span class="summary-card-icon-box" style="background:#FEF3F2; color:#B42318;">
              <i class="fa-solid fa-ban"></i>
            </span>
          </div>
          <div class="summary-card-value" id="kpiRejectedCount"><?= number_format((int)($initialSummary['count_rejected'] ?? 0), 0, ',', '.') ?></div>
          <div class="summary-card-sub">
            <span style="color:#B42318; font-weight:600;"><i class="fa-solid fa-circle-info"></i> Tidak memenuhi syarat</span>
          </div>
        </div>
      </div>

      <!-- MAIN TABLE & SMART CONTROLS SHELL -->
      <div class="card border-0 shadow-sm" style="border-radius:12px; border:1px solid #EAECF0 !important; overflow:hidden;">
        
        <!-- TOOLBAR: Filter Tabs di Kiri + Search Bar di Kanan (Identik Pencairan Tabungan) -->
        <div class="d-flex justify-content-between align-items-center p-3 border-bottom flex-wrap gap-3" style="border-color:#EAECF0 !important; background:#FFFFFF;">
          
          <!-- Left: Filter Status Tabs (Clean No-Space Count Badges) -->
          <div class="d-flex align-items-center gap-1 p-1 flex-wrap" style="background:#F2F4F7; border-radius:9px;">
            <button type="button" class="status-tab-btn active-tab shadow-none" data-status="all">Semua (<span id="tabCountAll"><?= (int)($initialSummary['total_all'] ?? 0) ?></span>)</button>
            <button type="button" class="status-tab-btn tab-pending shadow-none" data-status="pending">Menunggu (<span id="tabCountPending"><?= (int)($initialSummary['count_pending'] ?? 0) ?></span>)</button>
            <button type="button" class="status-tab-btn tab-approved shadow-none" data-status="approved">Disetujui (<span id="tabCountApproved"><?= (int)($initialSummary['count_approved'] ?? 0) ?></span>)</button>
            <button type="button" class="status-tab-btn tab-rejected shadow-none" data-status="rejected">Ditolak (<span id="tabCountRejected"><?= (int)($initialSummary['count_rejected'] ?? 0) ?></span>)</button>
          </div>

          <!-- Right: Search Bar -->
          <div class="search-wrapper" style="width:260px;">
            <div class="input-group" style="height:36px;">
              <span class="input-group-text bg-white border-end-0" style="border-color:#D0D5DD; border-radius:8px 0 0 8px; padding-left:11px; padding-right:8px; height:36px;">
                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none" stroke="#667085" stroke-width="2" viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
              </span>
              <input type="text" id="spSearchInput" class="form-control border-start-0" placeholder="Cari nama, no. HP..." style="border-color:#D0D5DD; border-radius:0 8px 8px 0; font-size:12.5px; height:36px; box-shadow:none;" autocomplete="off">
            </div>
          </div>
        </div>

        <!-- 1-Page Responsive Table (All Column Headers Centered) -->
        <div class="table-responsive m-0">
          <table class="table align-middle mb-0 w-100" id="tblRequest" style="table-layout:fixed;">
            <thead style="background:#F9FAFB !important;">
              <tr style="background:#F9FAFB !important; border-bottom:1px solid #EAECF0 !important;">
                <th class="col-no text-center">No</th>
                <th class="col-user text-center">Pengguna</th>
                <th class="col-nominal text-center">Nominal</th>
                <th class="col-proof text-center">Bukti</th>
                <th class="col-status text-center">Status</th>
                <th class="col-time text-center">Waktu</th>
                <th class="col-action text-center">Aksi</th>
              </tr>
            </thead>
            <tbody id="spTableBody">
              <tr>
                <td colspan="7" class="text-center py-5 text-muted">
                  <div class="spinner-border spinner-border-sm text-primary me-2" role="status"></div>
                  <span>Memuat data simpanan pokok...</span>
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <!-- FOOTER: Info & Pagination Identik Modern Standard -->
        <div class="sp-footer-bar">
          <div class="sp-footer-info" id="spPaginationInfo">
            Menampilkan data pengajuan
          </div>
          <div id="spPaginationWrapper"></div>
        </div>

      </div>

    </main>
  </div>
</div>

<!-- Modal 1: Lightbox Bukti Transfer (Compact & Professional) -->
<div class="modal fade" id="proofModal" tabindex="-1" aria-labelledby="proofModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered proof-modal-card">
    <div class="modal-content border-0 shadow-lg" style="border-radius: 16px; overflow: hidden;">
      <div class="modal-header py-2.5 px-3.5" style="background:#FFFFFF; border-bottom:1px solid #EAECF0;">
        <div class="d-flex align-items-center gap-2">
          <div style="width:32px; height:32px; border-radius:8px; background:#FFF0E6; color:#FF5F0A; display:flex; align-items:center; justify-content:center; font-size:14px;">
            <i class="fa-solid fa-receipt"></i>
          </div>
          <div>
            <h6 class="modal-title fw-bold text-dark mb-0" id="proofModalLabel" style="font-size:14.5px;">Bukti Transfer Setoran</h6>
            <div class="text-muted" id="proofModalMember" style="font-size:11.5px; font-weight:500;">-</div>
          </div>
        </div>
        <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal" aria-label="Close" style="font-size:11px;"></button>
      </div>
      <div class="modal-body p-3">
        <!-- Receipt Info Box: Nominal & Rekening Tujuan (Spacious & Clean Layout) -->
        <div class="proof-receipt-box">
          <div class="d-flex align-items-center justify-content-between pb-2 mb-2 border-bottom" style="border-color:#EAECF0 !important;">
            <div>
              <span class="text-muted d-block" style="font-size:10.5px; font-weight:600; text-transform:uppercase; letter-spacing:0.5px;">Nominal Setoran</span>
              <div class="fw-bold text-dark mt-0.5" id="proofModalNominal" style="font-size:18px; letter-spacing:-0.4px;">Rp 0</div>
            </div>
            <div class="text-end">
              <span class="text-muted d-block" style="font-size:10.5px; font-weight:600; text-transform:uppercase; letter-spacing:0.5px;">Waktu Transaksi</span>
              <span class="text-dark fw-medium mt-0.5 d-inline-block" id="proofModalTime" style="font-size:11.5px;">-</span>
            </div>
          </div>
          
          <!-- Bank & Rekening Tujuan with Generous Breathing Space -->
          <div class="d-flex align-items-center justify-content-between p-2 rounded-2" style="background:#FFFFFF; border:1px solid #EAECF0;">
            <div class="d-flex align-items-center" style="gap:10px;">
              <span class="badge" id="proofBankName" style="background:#FFF0E6; color:#FF5F0A; font-weight:700; font-size:11px; padding:4px 8px; border:1px solid #FFD6AE; border-radius:6px; letter-spacing:0.5px;">BRI</span>
              <div>
                <div class="font-monospace fw-bold text-dark" id="proofRekNum" style="font-size:13px; letter-spacing:0.5px;">404201699000568</div>
                <div class="text-muted text-truncate" id="proofRekName" style="font-size:10.5px; max-width:210px;">a.n KOPERASI KONSUMEN GUSTI ARTHA SEJAHTERA</div>
              </div>
            </div>
            <button type="button" class="btn btn-sm btn-light shadow-none d-flex align-items-center" style="gap:5px; border:1px solid #D0D5DD; border-radius:6px; padding:4px 8px; font-size:11.5px; font-weight:600; color:#344054;" onclick="copySpText(document.getElementById('proofRekNum').textContent, 'Nomor Rekening')" title="Salin Nomor Rekening">
              <i class="fa-regular fa-copy" style="color:#FF5F0A;"></i>
              <span>Salin</span>
            </button>
          </div>
        </div>

        <!-- Image Container -->
        <div class="proof-img-container" id="proofImgWrap" title="Klik untuk membuka ukuran penuh">
          <img src="" id="proofModalImg" alt="Bukti Transfer">
        </div>

        <!-- Action tools below image -->
        <div class="d-flex align-items-center justify-content-between mt-2 px-1">
          <span class="text-muted" style="font-size:11px;">
            <i class="fa-solid fa-magnifying-glass-plus me-1 text-primary"></i>Klik gambar untuk perbesar
          </span>
          <div class="d-flex align-items-center gap-1.5">
            <button type="button" class="btn btn-xs btn-outline-secondary" id="btnRotateProof" title="Putar Gambar" style="font-size:11px; padding:3px 8px; border-radius:6px;">
              <i class="fa-solid fa-rotate-right me-1"></i>Putar
            </button>
            <a href="#" target="_blank" class="btn btn-xs btn-outline-primary" id="btnOpenProofNewTab" style="font-size:11px; padding:3px 8px; border-radius:6px;">
              <i class="fa-solid fa-arrow-up-right-from-square me-1"></i>Tab Baru
            </a>
          </div>
        </div>
      </div>
      <div class="modal-footer py-2 px-3" style="background:#F8FAFC; border-top:1px solid #EAECF0;" id="proofModalFooter">
        <button type="button" class="btn btn-sm btn-light border px-3" data-bs-dismiss="modal" style="font-size:12px; font-weight:600;">Tutup</button>
      </div>
    </div>
  </div>
</div>

<!-- Modal 2: Konfirmasi Persetujuan -->
<div class="modal fade" id="approveModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content border-0 shadow-lg" style="border-radius: 16px;">
      <div class="modal-body p-4 text-center">
        <div style="width: 56px; height: 56px; border-radius: 50%; background: #ECFDF3; color: #12B76A; font-size: 26px; display: inline-flex; align-items: center; justify-content: center; margin-bottom: 16px;">
          <i class="fa-solid fa-check"></i>
        </div>
        <h5 class="fw-bold text-dark mb-2">Setujui Simpanan Pokok?</h5>
        <p class="text-muted small mb-4" id="approveModalMsg">
          Apakah Anda yakin ingin menyetujui setoran simpanan pokok ini? Transaksi akan otomatis dicatat ke tabungan anggota.
        </p>
        <div class="d-flex gap-2 justify-content-center">
          <button type="button" class="btn btn-light px-4 fw-semibold" data-bs-dismiss="modal">Batal</button>
          <button type="button" class="btn btn-success px-4 fw-semibold" id="btnConfirmApprove">Ya, Setujui</button>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- Modal 3: Tolak Pengajuan dengan Presets -->
<div class="modal fade" id="rejectModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content border-0 shadow-lg" style="border-radius: 16px;">
      <div class="modal-header py-3 px-4" style="background:#F8FAFC; border-bottom:1px solid #EAECF0;">
        <div class="d-flex align-items-center gap-2">
          <div style="width: 32px; height: 32px; border-radius: 8px; background: #FEE4E2; color: #D92D20; display: flex; align-items: center; justify-content: center; font-size: 14px;">
            <i class="fa-solid fa-triangle-exclamation"></i>
          </div>
          <h6 class="modal-title fw-bold text-dark mb-0">Tolak Pengajuan Simpanan Pokok</h6>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body p-4">
        <input type="hidden" id="rejectRequestId">
        
        <label class="form-label fw-semibold text-dark small mb-1.5">Pilih Alasan Cepat:</label>
        <div class="preset-chips-wrap">
          <button type="button" class="btn-preset-chip" data-reason="Nominal transfer tidak sesuai">Nominal tidak sesuai</button>
          <button type="button" class="btn-preset-chip" data-reason="Bukti transfer buram / tidak terbaca">Bukti buram / tidak terbaca</button>
          <button type="button" class="btn-preset-chip" data-reason="Rekening tujuan transfer tidak sesuai">Rekening tujuan keliru</button>
          <button type="button" class="btn-preset-chip" data-reason="Bukti transfer terindikasi duplikat / tidak valid">Bukti transfer duplikat</button>
        </div>

        <label class="form-label fw-semibold text-dark small mb-1">Keterangan Alasan Penolakan:</label>
        <textarea id="rejectReason" class="form-control" rows="3" placeholder="Tulis alasan penolakan secara jelas agar anggota mengetahui penyebabnya..." style="font-size:13px; border-radius:8px;"></textarea>
      </div>
      <div class="modal-footer py-2.5 px-4" style="background:#F8FAFC; border-top:1px solid #EAECF0;">
        <button type="button" class="btn btn-sm btn-light" data-bs-dismiss="modal">Batal</button>
        <button type="button" class="btn btn-sm btn-danger px-3 fw-semibold" id="btnConfirmReject">Tolak Pengajuan</button>
      </div>
    </div>
  </div>
</div>

<!-- Floating Action Toast -->
<div class="position-fixed top-0 start-0 end-0 p-3 d-flex justify-content-center" style="z-index: 1090; pointer-events: none;">
  <div id="spToast" class="toast border-0 shadow-lg" role="alert" aria-live="assertive" aria-atomic="true" data-bs-autohide="true" style="border-radius: 12px; min-width: 340px; pointer-events: auto;">
    <div class="d-flex align-items-center p-3" id="spToastWrap">
      <div id="spToastIcon" style="width: 28px; height: 28px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 13px; flex-shrink: 0;" class="me-2.5">
        <i class="fa-solid fa-check"></i>
      </div>
      <div class="flex-grow-1">
        <div id="spToastTitle" class="fw-bold text-dark small">Sukses</div>
        <div id="spToastMsg" class="text-muted" style="font-size: 12px;">Pesan aksi...</div>
      </div>
      <button type="button" class="btn-close ms-2" data-bs-dismiss="toast" aria-label="Close"></button>
    </div>
  </div>
</div>

<?php include "../dashboard/js.php"; ?>

<script>
(function() {
  // State
  let currentPage = 1;
  let currentStatus = 'all';
  let currentKeyword = '';
  const currentSort = 'newest';
  const currentLimit = 10;
  let searchDebounceTimer = null;
  let activeProofRotation = 0;
  let pendingActionRow = null;

  // DOM Elements
  const tbody = document.getElementById('spTableBody');
  const searchInput = document.getElementById('spSearchInput');
  const paginationInfo = document.getElementById('spPaginationInfo');
  const paginationWrapper = document.getElementById('spPaginationWrapper');

  // KPI elements
  const kpiTotalNominal = document.getElementById('kpiTotalNominal');
  const kpiPendingCount = document.getElementById('kpiPendingCount');
  const kpiPendingSub = document.getElementById('kpiPendingSub');
  const kpiApprovedCount = document.getElementById('kpiApprovedCount');
  const kpiRejectedCount = document.getElementById('kpiRejectedCount');

  // Tab badges
  const tabCountAll = document.getElementById('tabCountAll');
  const tabCountPending = document.getElementById('tabCountPending');
  const tabCountApproved = document.getElementById('tabCountApproved');
  const tabCountRejected = document.getElementById('tabCountRejected');

  // Modals
  const proofModalEl = document.getElementById('proofModal');
  const proofModal = new bootstrap.Modal(proofModalEl);
  const proofModalImg = document.getElementById('proofModalImg');
  const proofModalMember = document.getElementById('proofModalMember');
  const proofModalNominal = document.getElementById('proofModalNominal');
  const proofModalTime = document.getElementById('proofModalTime');
  const proofBankName = document.getElementById('proofBankName');
  const proofRekNum = document.getElementById('proofRekNum');
  const proofRekName = document.getElementById('proofRekName');
  const btnOpenProofNewTab = document.getElementById('btnOpenProofNewTab');
  const btnRotateProof = document.getElementById('btnRotateProof');
  const proofModalFooter = document.getElementById('proofModalFooter');

  const approveModalEl = document.getElementById('approveModal');
  const approveModal = new bootstrap.Modal(approveModalEl);
  const approveModalMsg = document.getElementById('approveModalMsg');
  const btnConfirmApprove = document.getElementById('btnConfirmApprove');

  const rejectModalEl = document.getElementById('rejectModal');
  const rejectModal = new bootstrap.Modal(rejectModalEl);
  const rejectRequestId = document.getElementById('rejectRequestId');
  const rejectReason = document.getElementById('rejectReason');
  const btnConfirmReject = document.getElementById('btnConfirmReject');

  // Toast
  const toastEl = document.getElementById('spToast');
  const toastWrap = document.getElementById('spToastWrap');
  const toastIcon = document.getElementById('spToastIcon');
  const toastTitle = document.getElementById('spToastTitle');
  const toastMsg = document.getElementById('spToastMsg');
  const toastInstance = new bootstrap.Toast(toastEl, { delay: 3500 });

  function showToast(title, message, type = 'success') {
    const config = {
      success: {
        bg: '#F6FEF9',
        border: '#A6F4C5',
        iconBg: '#ECFDF3',
        iconColor: '#027A48',
        icon: '<i class="fa-solid fa-check"></i>'
      },
      danger: {
        bg: '#FEF3F2',
        border: '#FECDCA',
        iconBg: '#FEE4E2',
        iconColor: '#B42318',
        icon: '<i class="fa-solid fa-circle-exclamation"></i>'
      },
      warning: {
        bg: '#FFFAEB',
        border: '#FEDF89',
        iconBg: '#FEF0C7',
        iconColor: '#B54708',
        icon: '<i class="fa-solid fa-triangle-exclamation"></i>'
      },
      info: {
        bg: '#F8FAFC',
        border: '#EAECF0',
        iconBg: '#F2F4F7',
        iconColor: '#344054',
        icon: '<i class="fa-solid fa-info"></i>'
      }
    };
    const c = config[type] || config.info;
    toastWrap.style.background = c.bg;
    toastWrap.style.border = '1px solid ' + c.border;
    toastIcon.style.background = c.iconBg;
    toastIcon.style.color = c.iconColor;
    toastIcon.innerHTML = c.icon;
    toastTitle.textContent = title;
    toastMsg.textContent = message;
    toastInstance.show();
  }

  function esc(str) {
    return String(str ?? '')
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
  }

  function formatRupiah(num) {
    const n = Number(num || 0);
    return 'Rp ' + n.toLocaleString('id-ID');
  }

  function formatDateTime(raw) {
    if (!raw || raw === '-' || raw === '0000-00-00 00:00:00') return '-';
    const dt = new Date(String(raw).replace(' ', 'T'));
    if (isNaN(dt.getTime())) return esc(raw);
    const pad = n => String(n).padStart(2, '0');
    const hh = pad(dt.getHours());
    const mm = pad(dt.getMinutes());
    const dd = pad(dt.getDate());
    const mo = pad(dt.getMonth() + 1);
    const yy = dt.getFullYear();
    return `${hh}:${mm} WIB &bull; ${dd}/${mo}/${yy}`;
  }

  // 1-Click Copy helper
  window.copySpText = function(text, label) {
    if (!text || text === '-') return;
    if (navigator.clipboard && navigator.clipboard.writeText) {
      navigator.clipboard.writeText(text).then(() => {
        showToast('Berhasil Disalin', `${label || 'Teks'} berhasil disalin ke clipboard`, 'success');
      });
    } else {
      const ta = document.createElement('textarea');
      ta.value = text;
      document.body.appendChild(ta);
      ta.select();
      document.execCommand('copy');
      document.body.removeChild(ta);
      showToast('Berhasil Disalin', `${label || 'Teks'} berhasil disalin ke clipboard`, 'success');
    }
  };

  // Load Data via fetch
  async function loadData(isSilent = false) {
    if (!isSilent) {
      tbody.innerHTML = `
        <tr>
          <td colspan="7" class="text-center py-5 text-muted">
            <div class="spinner-border spinner-border-sm text-primary me-2" role="status"></div>
            <span>Memperbarui data simpanan pokok...</span>
          </td>
        </tr>
      `;
    }

    const params = new URLSearchParams({
      status: currentStatus,
      q: currentKeyword,
      sort: currentSort,
      page: currentPage,
      limit: currentLimit
    });

    try {
      const resp = await fetch('list.php?' + params.toString(), {
        credentials: 'same-origin',
        headers: { 'Cache-Control': 'no-cache' }
      });
      const res = await resp.json();

      if (!res.success) {
        tbody.innerHTML = `
          <tr>
            <td colspan="7" class="text-center py-5 text-danger">
              <i class="fa-solid fa-triangle-exclamation mb-2" style="font-size:24px;"></i>
              <div>${esc(res.message || 'Gagal memuat data')}</div>
            </td>
          </tr>
        `;
        return;
      }

      // Update KPI Cards
      if (res.summary) {
        kpiTotalNominal.textContent = Number(res.summary.total_nominal || 0).toLocaleString('id-ID');
        kpiPendingCount.textContent = Number(res.summary.count_pending || 0).toLocaleString('id-ID');
        kpiApprovedCount.textContent = Number(res.summary.count_approved || 0).toLocaleString('id-ID');
        kpiRejectedCount.textContent = Number(res.summary.count_rejected || 0).toLocaleString('id-ID');

        // Pending sub text & alert
        if (res.summary.count_pending > 0) {
          kpiPendingSub.innerHTML = `<span class="badge bg-warning text-dark fw-bold" style="font-size:10.5px;"><span class="status-pulse-dot me-1"></span>${res.summary.count_pending} butuh verifikasi</span>`;
        } else {
          kpiPendingSub.innerHTML = `<span style="color:#027A48; font-weight:600;"><i class="fa-solid fa-circle-check"></i> Semua pengajuan telah diproses</span>`;
        }

        // Update tab numbers in parentheses
        tabCountAll.textContent = res.summary.total_all || 0;
        tabCountPending.textContent = res.summary.count_pending || 0;
        tabCountApproved.textContent = res.summary.count_approved || 0;
        tabCountRejected.textContent = res.summary.count_rejected || 0;
      }

      // Render Table Rows (7 Columns, Fit 1 Page)
      renderTableRows(res.data || []);

      // Render Pagination
      renderPagination(res.pagination);

    } catch (err) {
      console.error('Error fetching simpanan pokok data:', err);
      if (!isSilent) {
        tbody.innerHTML = `
          <tr>
            <td colspan="7" class="text-center py-5 text-danger">
              <i class="fa-solid fa-circle-xmark mb-2" style="font-size:24px;"></i>
              <div>Terjadi kesalahan koneksi saat memuat data.</div>
            </td>
          </tr>
        `;
      }
    }
  }

  // Render Table Rows (7 Columns Without Horizontal Scrollbar, Full Names Untruncated, Orange/Photo Avatar)
  function renderTableRows(rows) {
    if (!Array.isArray(rows) || rows.length === 0) {
      tbody.innerHTML = `
        <tr>
          <td colspan="7" class="text-center py-5">
            <div style="width: 52px; height: 52px; border-radius: 50%; background: #F2F4F7; color: #98A2B3; font-size: 22px; display: inline-flex; align-items: center; justify-content: center; margin-bottom: 12px;">
              <i class="fa-solid fa-inbox"></i>
            </div>
            <div class="fw-bold text-dark">Tidak ada data pengajuan</div>
            <div class="text-muted small mt-1">Coba sesuaikan kata kunci pencarian atau ubah filter tab status.</div>
          </td>
        </tr>
      `;
      return;
    }

    const startIndex = (currentPage - 1) * currentLimit;
    tbody.innerHTML = rows.map((row, idx) => {
      const rowNum = startIndex + idx + 1;
      const userName = row.nama_lengkap || 'Anggota Koperasi';
      const userPhone = row.no_hp || '-';
      const initial = userName.trim().charAt(0).toUpperCase() || 'A';
      const st = String(row.status || '').toLowerCase();

      // Avatar: Photo if exists, else Orange Circle #FFF0E6 / #FF5F0A (Identik Pencairan Tabungan)
      let avatarHtml = '';
      if (row.foto_url) {
        avatarHtml = `
          <div style="flex-shrink:0;">
            <img src="${esc(row.foto_url)}" 
                 alt="${esc(userName)}" 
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

      // Status Badge
      let statusHtml = '';
      if (st === 'approved' || st === 'berhasil') {
        statusHtml = `
          <span class="sp-status-badge status-success">
            <i class="fa-solid fa-circle-check"></i>
            <span>Berhasil</span>
          </span>
        `;
      } else if (st === 'rejected') {
        const reasonTooltip = row.alasan_penolakan ? `title="Alasan: ${esc(row.alasan_penolakan)}"` : '';
        statusHtml = `
          <span class="sp-status-badge status-danger" ${reasonTooltip} style="cursor:help;">
            <i class="fa-solid fa-circle-xmark"></i>
            <span>Ditolak</span>
          </span>
        `;
      } else {
        statusHtml = `
          <span class="sp-status-badge status-warning">
            <span class="status-pulse-dot"></span>
            <span>Menunggu</span>
          </span>
        `;
      }

      // Proof Button
      let proofHtml = `<span class="text-muted small">&mdash;</span>`;
      if (row.bukti_transfer === 'admin_manual') {
        proofHtml = `<span class="badge bg-secondary-subtle text-secondary border fw-medium" style="font-size:11px;">Manual Admin</span>`;
      } else if (row.bukti_transfer_url) {
        proofHtml = `
          <button type="button" class="btn-view-proof" data-url="${esc(row.bukti_transfer_url)}" data-name="${esc(userName)}" data-nominal="${formatRupiah(row.jumlah)}" data-time="${formatDateTime(row.submitted_at)}" data-id="${row.id}" data-status="${st}" data-bank="${esc(row.bank_tujuan || 'BRI')}" data-rek="${esc(row.no_rekening_tujuan || '404201699000568')}" data-an="${esc(row.atas_nama_tujuan || 'KOPERASI KONSUMEN GUSTI ARTHA SEJAHTERA')}">
            <i class="fa-regular fa-image" style="color:var(--sp-primary);"></i>
            <span>Lihat Bukti</span>
          </button>
        `;
      }

      // Actions Column (Sleek side-by-side buttons)
      let actionHtml = `<span class="text-muted small">&mdash;</span>`;
      if (st === 'pending') {
        actionHtml = `
          <div class="d-inline-flex align-items-center justify-content-center" style="gap:5px; flex-wrap:nowrap;">
            <button type="button" class="btn-sp-action btn-sp-approve btn-action-approve" data-id="${row.id}" data-name="${esc(userName)}" data-nominal="${formatRupiah(row.jumlah)}" title="Setujui Setoran">
              <i class="fa-solid fa-check"></i>
              <span>Setujui</span>
            </button>
            <button type="button" class="btn-sp-action btn-sp-reject btn-action-reject" data-id="${row.id}" data-name="${esc(userName)}" title="Tolak Setoran">
              <i class="fa-solid fa-xmark"></i>
              <span>Tolak</span>
            </button>
          </div>
        `;
      } else if (st === 'rejected' && row.alasan_penolakan) {
        actionHtml = `
          <button type="button" class="btn btn-sm btn-light py-1 px-2 text-muted btn-view-reason" data-reason="${esc(row.alasan_penolakan)}" title="Lihat alasan penolakan" style="font-size:11px; border:1px solid #D0D5DD; border-radius:6px;">
            <i class="fa-solid fa-comment-dots me-1"></i>Alasan
          </button>
        `;
      }

      return `
        <tr>
          <td class="col-no">${rowNum}</td>
          <td class="col-user">
            <div class="sp-user-cell">
              ${avatarHtml}
              <div style="min-width:0; flex-grow:1;">
                <div class="sp-user-name">${esc(userName)}</div>
                <div class="sp-user-phone">
                  <i class="fa-solid fa-phone" style="font-size:10px;"></i>
                  <span>${esc(userPhone)}</span>
                </div>
              </div>
            </div>
          </td>
          <td class="col-nominal">
            <div class="sp-nominal-val">${formatRupiah(row.jumlah)}</div>
            <div class="sp-nominal-sub">Simpanan Pokok</div>
          </td>
          <td class="col-proof">${proofHtml}</td>
          <td class="col-status">${statusHtml}</td>
          <td class="col-time">
            <div class="d-flex flex-column gap-0.5 align-items-center text-center">
              <div class="text-dark" style="font-size:12px; font-weight:500;">
                <i class="fa-regular fa-calendar-plus text-muted me-1" style="font-size:11px;"></i>${formatDateTime(row.submitted_at)}
              </div>
              ${row.decided_at ? `
                <div class="text-muted" style="font-size:11px;">
                  <i class="fa-solid fa-check-double text-success me-1" style="font-size:10px;"></i>Selesai: ${formatDateTime(row.decided_at)}
                </div>
              ` : ''}
            </div>
          </td>
          <td class="col-action">${actionHtml}</td>
        </tr>
      `;
    }).join('');
  }

  // Render Modern Pagination (Identik Pencairan Tabungan)
  function renderPagination(pg) {
    if (!pg || pg.total_records === 0) {
      paginationInfo.innerHTML = 'Menampilkan <strong>0</strong> data permohonan';
      paginationWrapper.innerHTML = '';
      return;
    }

    const start = (pg.page - 1) * pg.limit + 1;
    const end = Math.min(pg.page * pg.limit, pg.total_records);
    paginationInfo.innerHTML = `Menampilkan <strong>${start} &ndash; ${end}</strong> dari <strong>${pg.total_records}</strong> permohonan`;

    if (pg.total_pages <= 1) {
      paginationWrapper.innerHTML = '';
      return;
    }

    let html = '<div class="pagination-modern">';
    
    // Tombol Prev
    html += `<button type="button" class="btn-pagination-nav ${!pg.has_prev ? 'disabled' : ''}" ${!pg.has_prev ? 'disabled' : ''} data-page="${pg.page - 1}"><i class="fa-solid fa-chevron-left" style="font-size:11px;"></i><span class="d-none d-sm-inline ms-1">Sebelumnya</span></button>`;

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
    html += `<button type="button" class="btn-pagination-nav ${!pg.has_next ? 'disabled' : ''}" ${!pg.has_next ? 'disabled' : ''} data-page="${pg.page + 1}"><span class="d-none d-sm-inline me-1">Selanjutnya</span><i class="fa-solid fa-chevron-right" style="font-size:11px;"></i></button>`;
    html += '</div>';

    paginationWrapper.innerHTML = html;
  }

  // Event Listeners
  // 1. Pagination clicks
  paginationWrapper.addEventListener('click', (e) => {
    const btn = e.target.closest('[data-page]');
    if (!btn || btn.disabled) return;
    currentPage = parseInt(btn.getAttribute('data-page'), 10);
    loadData();
    window.scrollTo({ top: 0, behavior: 'smooth' });
  });

  // 2. Filter Tabs (Identik Pencairan Tabungan)
  document.querySelectorAll('.status-tab-btn').forEach(tab => {
    tab.addEventListener('click', () => {
      if (tab.classList.contains('active-tab')) return;
      document.querySelectorAll('.status-tab-btn').forEach(t => t.classList.remove('active-tab'));
      tab.classList.add('active-tab');
      currentStatus = tab.getAttribute('data-status');
      currentPage = 1;
      loadData();
    });
  });

  // 3. Search Input
  searchInput.addEventListener('input', () => {
    const val = searchInput.value.trim();
    clearTimeout(searchDebounceTimer);
    searchDebounceTimer = setTimeout(() => {
      currentKeyword = val;
      currentPage = 1;
      loadData();
    }, 300);
  });

  // 4. Table Actions Delegation
  tbody.addEventListener('click', (e) => {
    // Proof Lightbox
    const proofBtn = e.target.closest('.btn-view-proof');
    if (proofBtn) {
      const url = proofBtn.getAttribute('data-url');
      const name = proofBtn.getAttribute('data-name');
      const nominal = proofBtn.getAttribute('data-nominal');
      const time = proofBtn.getAttribute('data-time');
      const id = proofBtn.getAttribute('data-id');
      const st = proofBtn.getAttribute('data-status');
      const bank = proofBtn.getAttribute('data-bank');
      const rek = proofBtn.getAttribute('data-rek');
      const an = proofBtn.getAttribute('data-an');

      activeProofRotation = 0;
      proofModalImg.style.transform = 'rotate(0deg)';
      proofModalImg.src = url;
      proofModalImg.onclick = () => window.open(url, '_blank');
      if (proofModalMember) proofModalMember.textContent = `Anggota: ${name}`;
      if (proofModalNominal) proofModalNominal.textContent = nominal;
      if (proofModalTime) proofModalTime.textContent = time;
      btnOpenProofNewTab.href = url;

      proofBankName.textContent = bank || 'BRI';
      proofRekNum.textContent = rek || '404201699000568';
      proofRekName.textContent = 'a.n ' + (an || 'KOPERASI KONSUMEN GUSTI ARTHA SEJAHTERA');

      // In footer of modal, if pending show Approve/Reject quick buttons
      if (st === 'pending') {
        proofModalFooter.innerHTML = `
          <button type="button" class="btn btn-sm btn-danger px-3 btn-action-reject" data-id="${id}" data-name="${esc(name)}" data-bs-dismiss="modal" style="font-size:12px; font-weight:600; border-radius:7px;">
            <i class="fa-solid fa-xmark me-1"></i>Tolak Setoran
          </button>
          <button type="button" class="btn btn-sm btn-success px-3 btn-action-approve" data-id="${id}" data-name="${esc(name)}" data-nominal="${nominal}" data-bs-dismiss="modal" style="font-size:12px; font-weight:600; border-radius:7px;">
            <i class="fa-solid fa-check me-1"></i>Setujui Setoran
          </button>
        `;
      } else {
        proofModalFooter.innerHTML = `<button type="button" class="btn btn-sm btn-light border px-3" data-bs-dismiss="modal" style="font-size:12px; font-weight:600;">Tutup</button>`;
      }

      proofModal.show();
      return;
    }

    // Approve Button
    const approveBtn = e.target.closest('.btn-action-approve');
    if (approveBtn) {
      pendingActionRow = {
        id: approveBtn.getAttribute('data-id'),
        name: approveBtn.getAttribute('data-name'),
        nominal: approveBtn.getAttribute('data-nominal')
      };
      approveModalMsg.innerHTML = `Setujui setoran simpanan pokok anggota <strong>${esc(pendingActionRow.name)}</strong> sebesar <strong>${esc(pendingActionRow.nominal)}</strong>?<br><span class="text-muted small">Saldo simpanan pokok anggota akan otomatis dibukukan.</span>`;
      approveModal.show();
      return;
    }

    // Reject Button
    const rejectBtn = e.target.closest('.btn-action-reject');
    if (rejectBtn) {
      rejectRequestId.value = rejectBtn.getAttribute('data-id');
      rejectReason.value = '';
      rejectModal.show();
      return;
    }

    // View Reason Button
    const reasonBtn = e.target.closest('.btn-view-reason');
    if (reasonBtn) {
      const reason = reasonBtn.getAttribute('data-reason');
      showToast('Alasan Penolakan', reason || 'Tidak ada keterangan khusus', 'warning');
      return;
    }
  });

  // Rotate Proof Image
  btnRotateProof.addEventListener('click', () => {
    activeProofRotation = (activeProofRotation + 90) % 360;
    proofModalImg.style.transform = `rotate(${activeProofRotation}deg)`;
  });

  // Rejection Preset Chips
  document.querySelectorAll('.btn-preset-chip').forEach(chip => {
    chip.addEventListener('click', () => {
      rejectReason.value = chip.getAttribute('data-reason');
      rejectReason.focus();
    });
  });

  // Confirm Approve Handler
  btnConfirmApprove.addEventListener('click', async () => {
    if (!pendingActionRow) return;
    btnConfirmApprove.disabled = true;
    btnConfirmApprove.innerHTML = `<span class="spinner-border spinner-border-sm me-1"></span>Memproses...`;

    try {
      const res = await processRequest(pendingActionRow.id, 'approve', '');
      if (!res.success) {
        showToast('Gagal Menyetujui', res.message || 'Terjadi kesalahan sistem', 'danger');
      } else {
        showToast('Setoran Disetujui', `Simpanan pokok milik ${pendingActionRow.name} telah berhasil disetujui.`, 'success');
        approveModal.hide();
        loadData(true);
      }
    } catch (err) {
      showToast('Kesalahan', 'Gagal memproses persetujuan', 'danger');
    } finally {
      btnConfirmApprove.disabled = false;
      btnConfirmApprove.innerHTML = `Ya, Setujui`;
      pendingActionRow = null;
    }
  });

  // Confirm Reject Handler
  btnConfirmReject.addEventListener('click', async () => {
    const id = rejectRequestId.value;
    const reason = rejectReason.value.trim();

    if (!reason) {
      showToast('Wajib Diisi', 'Silakan tuliskan alasan penolakan pengajuan ini.', 'warning');
      rejectReason.focus();
      return;
    }

    btnConfirmReject.disabled = true;
    btnConfirmReject.innerHTML = `<span class="spinner-border spinner-border-sm me-1"></span>Memproses...`;

    try {
      const res = await processRequest(id, 'reject', reason);
      if (!res.success) {
        showToast('Gagal Menolak', res.message || 'Terjadi kesalahan sistem', 'danger');
      } else {
        showToast('Pengajuan Ditolak', 'Pengajuan simpanan pokok telah ditolak dan alasan telah dikirimkan ke anggota.', 'danger');
        rejectModal.hide();
        loadData(true);
      }
    } catch (err) {
      showToast('Kesalahan', 'Gagal memproses penolakan', 'danger');
    } finally {
      btnConfirmReject.disabled = false;
      btnConfirmReject.innerHTML = `Tolak Pengajuan`;
    }
  });

  // Process Request API call
  async function processRequest(id, action, reason = '') {
    const body = new URLSearchParams({
      request_id: String(id),
      action: action,
      reason: reason
    });

    const resp = await fetch('process.php', {
      method: 'POST',
      credentials: 'same-origin',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
      body: body.toString()
    });

    return resp.json();
  }

  // Background Silent Refresh Polling (every 25 seconds)
  setInterval(() => {
    loadData(true);
  }, 25000);

  // Hook into global silent refresh
  document.addEventListener('admin:silentRefreshDone', () => {
    loadData(true);
  });

  // Expose global hooks for dashboard silent refresh integration
  window.simpananPokokReinit = function() {
    loadData(true);
  };
  window.pageSilentRefresh = function() {
    loadData(true);
  };

  // Initial Load
  loadData();

})();
</script>
</body>
</html>
