<?php
date_default_timezone_set('Asia/Jakarta');
include "../dashboard/head.php";
include "../dashboard/icon.php";
include "../dashboard/header.php";
include "../../koneksi/config.php";
include "../../koneksi/fungsi_indotgl.php";
include "../../koneksi/pengaturan.php";
require_once __DIR__ . '/helpers.php';

$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$types = rekap_tabungan_load_savings_types($con);
$members = rekap_tabungan_load_active_members($con, $search);
$memberIds = array_column($members, 'id');
$balances = rekap_tabungan_load_balances($con, $memberIds, $types);
$report = rekap_tabungan_build_rows($members, $types, $balances);

$totalMembers = count($members);
$totalSaldo = $report['grand_total'];
$topTypeName = '-';
$topTypeAmount = 0.0;
foreach ($report['totals'] as $typeId => $amount) {
    if ($amount > $topTypeAmount) {
        $topTypeAmount = $amount;
        $topTypeName = $types[$typeId] ?? '-';
    }
}

$activeSaversCount = 0;
foreach ($report['rows'] as $r) {
    if ($r['total'] > 0) {
        $activeSaversCount++;
    }
}
$zeroSaversCount = $totalMembers - $activeSaversCount;
$percentSavers = ($totalMembers > 0) ? round(($activeSaversCount / $totalMembers) * 100, 1) : 0;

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

$summaryDate = date('d/m/Y H:i') . ' WIB';

function rekap_tabungan_format_balance_cell($amount)
{
    $amt = floatval($amount);
    if ($amt <= 0) {
        return '<span class="dash-cell">—</span>';
    }
    return '<span class="has-balance-val">Rp ' . number_format($amt, 0, ',', '.') . '</span>';
}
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
      font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
    }

    /* Sidebar Navigation Guarantee Single Line */
    .sidebar .nav-link {
      white-space: nowrap !important;
      font-size: 0.86rem !important;
      padding: 9px 12px !important;
      margin: 4px 8px !important;
      border-radius: 8px !important;
    }

    /* KPI Summary Cards */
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
      font-size: 1.45rem;
      font-weight: 800;
      color: #101828;
      letter-spacing: -0.03em;
      line-height: 1.2;
      margin-bottom: 4px;
      font-variant-numeric: tabular-nums;
    }
    .summary-card-sub {
      font-size: 12px;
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
      font-family: 'Plus Jakarta Sans', sans-serif;
    }
    .fintech-currency-prefix {
      font-size: 0.95rem;
      font-weight: 700;
      color: #667085;
      user-select: none;
    }
    .fintech-amount-val {
      font-size: 1.45rem;
      font-weight: 800;
      color: #101828;
      letter-spacing: -0.03em;
      font-variant-numeric: tabular-nums;
    }

    /* Modern Export Action Buttons */
    .btn-export-modern {
      display: inline-flex;
      align-items: center;
      gap: 7px;
      padding: 7px 14px;
      border-radius: 8px;
      font-size: 12.5px;
      font-weight: 600;
      text-decoration: none !important;
      transition: all 0.15s ease;
      cursor: pointer;
    }
    .btn-export-modern.excel {
      background: #ECFDF3;
      border: 1px solid #A6F4C5;
      color: #027A48;
    }
    .btn-export-modern.excel:hover {
      background: #D1FADF;
      color: #05603A;
      box-shadow: 0 2px 4px rgba(2, 122, 72, 0.12);
    }
    .btn-export-modern.pdf {
      background: #FEF3F2;
      border: 1px solid #FECDCA;
      color: #B42318;
    }
    .btn-export-modern.pdf:hover {
      background: #FEE4E2;
      color: #912018;
      box-shadow: 0 2px 4px rgba(180, 35, 24, 0.12);
    }

    /* Filter & Search Bar */
    .card-filter-shell {
      background: #FFFFFF;
      border: 1px solid #EAECF0;
      border-radius: 14px;
      box-shadow: 0 1px 3px rgba(16, 24, 40, 0.04);
      margin-bottom: 20px;
      overflow: hidden;
    }
    .filter-header-bar {
      padding: 16px 20px;
      border-bottom: 1px solid #EAECF0;
      display: flex;
      align-items: center;
      justify-content: space-between;
      flex-wrap: wrap;
      gap: 12px;
    }

    /* Status Filter Tabs (Identical to Pencairan Tabungan) */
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

    /* Search and Sort Inputs */
    .input-search-wrap {
      position: relative;
      min-width: 260px;
      flex-grow: 1;
      max-width: 380px;
    }
    .input-search-wrap i {
      position: absolute;
      left: 12px;
      top: 50%;
      transform: translateY(-50%);
      color: #98A2B3;
      font-size: 13px;
      pointer-events: none;
    }
    .input-search-custom {
      height: 38px;
      padding: 6px 12px 6px 34px;
      border: 1px solid #D0D5DD;
      border-radius: 8px;
      font-size: 13px;
      color: #101828;
      background: #FFFFFF;
      width: 100%;
      transition: all 0.15s ease;
    }
    .input-search-custom:focus {
      outline: none;
      border-color: #FF5F0A;
      box-shadow: 0 0 0 3px rgba(255, 95, 10, 0.14);
    }
    .select-sort-custom {
      height: 38px;
      padding: 6px 34px 6px 14px;
      border: 1px solid #D0D5DD;
      border-radius: 8px;
      font-size: 13px;
      font-weight: 600;
      color: #344054;
      background-color: #FFFFFF;
      background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='14' height='14' viewBox='0 0 24 24' fill='none' stroke='%23475467' stroke-width='2.2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpolyline points='6 9 12 15 18 9'%3E%3C/polyline%3E%3C/svg%3E");
      background-repeat: no-repeat;
      background-position: right 12px center;
      background-size: 14px 14px;
      -webkit-appearance: none;
      -moz-appearance: none;
      appearance: none;
      cursor: pointer;
      outline: none;
      transition: all 0.15s ease;
    }
    .select-sort-custom:hover {
      border-color: #98A2B3;
      background-color: #F9FAFB;
    }
    .select-sort-custom:focus {
      border-color: #FF5F0A;
      box-shadow: 0 0 0 3px rgba(255, 95, 10, 0.14);
      background-color: #FFFFFF;
    }

    /* Enterprise Table & Freeze Columns */
    .rekap-table-container {
      position: relative;
      overflow-x: auto;
      max-width: 100%;
      -webkit-overflow-scrolling: touch;
      scrollbar-width: thin !important;
      scrollbar-color: #FF5F0A transparent !important;
    }
    .rekap-table-container::-webkit-scrollbar {
      height: 4px !important;
      width: 4px !important;
    }
    .rekap-table-container::-webkit-scrollbar-track {
      background: transparent !important;
    }
    .rekap-table-container::-webkit-scrollbar-thumb {
      background: #FF5F0A !important;
      border-radius: 999px !important;
    }
    .rekap-table-container::-webkit-scrollbar-thumb:hover {
      background: #EA580C !important;
    }
    #rekap_table {
      width: max-content;
      min-width: 100%;
      border-collapse: separate;
      border-spacing: 0;
      margin-bottom: 0;
      font-size: 13px;
    }
    #rekap_table thead th {
      background-color: #F9FAFB !important;
      color: #475467 !important;
      font-size: 12px !important;
      font-weight: 600 !important;
      text-transform: uppercase !important;
      letter-spacing: 0.5px !important;
      padding: 12px 12px !important;
      border-top: none !important;
      border-bottom: 1px solid #EAECF0 !important;
      white-space: nowrap !important;
      vertical-align: middle !important;
      text-align: center !important;
    }
    #rekap_table tbody td {
      padding: 12px 14px;
      vertical-align: middle;
      border-bottom: 1px solid #F2F4F7;
      white-space: nowrap;
      color: #344054;
      background-color: #FFFFFF;
      transition: background-color 0.15s ease;
    }

    /* Sticky Left Columns */
    .sticky-col-no {
      position: sticky !important;
      left: 0;
      z-index: 4;
      background-color: #FFFFFF;
      text-align: center;
      width: 44px;
      min-width: 44px;
      border-right: 1px solid #EAECF0;
      transition: background-color 0.15s ease;
    }
    thead .sticky-col-no {
      z-index: 6;
      background-color: #F9FAFB !important;
    }
    .sticky-col-member {
      position: sticky !important;
      left: 44px;
      z-index: 4;
      background-color: #FFFFFF;
      min-width: 230px;
      border-right: 2px solid #E2E8F0;
      box-shadow: 4px 0 8px -2px rgba(16, 24, 40, 0.06);
      transition: background-color 0.15s ease;
    }
    thead .sticky-col-member {
      z-index: 6;
      background-color: #F9FAFB !important;
      box-shadow: 4px 0 8px -2px rgba(16, 24, 40, 0.06);
    }

    /* Sticky Right Column: Total Saldo */
    .sticky-col-total {
      position: sticky !important;
      right: 0;
      z-index: 4;
      background-color: #FFFDFB;
      border-left: 2px solid #FFD6BA;
      min-width: 140px;
      box-shadow: -4px 0 8px -2px rgba(16, 24, 40, 0.05);
      transition: background-color 0.15s ease;
    }
    thead .sticky-col-total {
      z-index: 6;
      background-color: #F9FAFB !important;
      box-shadow: -4px 0 8px -2px rgba(16, 24, 40, 0.05);
    }
    tfoot .sticky-col-total {
      z-index: 6;
      background-color: #FFF4ED !important;
      box-shadow: -4px 0 8px -2px rgba(16, 24, 40, 0.05);
    }

    /* Unified Seamless Hover across ALL columns simultaneously (Identik Pencairan Tabungan) */
    #rekap_table tbody tr:hover td {
      background-color: #FAFAFA !important;
    }
    #rekap_table tbody tr:hover td.sticky-col-no,
    #rekap_table tbody tr:hover td.sticky-col-member {
      background-color: #FAFAFA !important;
    }
    #rekap_table tbody tr:hover td.sticky-col-total {
      background-color: #FFF4ED !important;
    }

    /* Member Cell Layout */
    .member-cell-wrap {
      display: flex;
      align-items: center;
      gap: 10px;
    }
    .member-avatar {
      width: 36px;
      height: 36px;
      border-radius: 50%;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      font-weight: 700;
      font-size: 13.5px;
      flex-shrink: 0;
      border: 1.5px solid #EAECF0;
      object-fit: cover;
    }
    .member-avatar.init {
      background: #FFF0E6 !important;
      color: #FF5F0A !important;
      border: 1.5px solid #FFD6AE !important;
    }
    .member-name {
      font-weight: 700;
      color: #101828;
      font-size: 13.5px;
      line-height: 1.25;
      margin-bottom: 2px;
    }
    .member-hp {
      font-size: 12px;
      color: #667085;
      display: inline-flex;
      align-items: center;
      gap: 5px;
    }
    .btn-wa-shortcut {
      color: #25D366;
      text-decoration: none;
      font-size: 13px;
      transition: transform 0.15s ease;
    }
    .btn-wa-shortcut:hover {
      color: #128C7E;
      transform: scale(1.15);
    }

    /* Cell Balance Formats */
    .dash-cell {
      color: #D0D5DD;
      font-weight: 400;
      user-select: none;
    }
    .has-balance-val {
      font-weight: 600;
      color: #101828;
      font-variant-numeric: tabular-nums;
    }
    .total-saldo-cell {
      font-weight: 800 !important;
      color: #FF5F0A !important;
      font-variant-numeric: tabular-nums;
      font-size: 13.5px;
    }

    /* Table Footer Total Bar */
    #rekap_table tfoot th {
      background: #F8FAFC;
      border-top: 2px solid #D0D5DD;
      padding: 14px;
      font-size: 13px;
      font-weight: 800;
      color: #101828;
      white-space: nowrap;
    }

    /* Action Buttons in Table */
    .btn-table-action {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 5px;
      padding: 5px 11px;
      font-size: 12px;
      font-weight: 600;
      border-radius: 7px;
      background: #FFF4ED;
      border: 1px solid #FFE4D6;
      color: #FF5F0A;
      text-decoration: none;
      transition: all 0.15s ease;
      cursor: pointer;
    }
    .btn-table-action:hover {
      background: #FF5F0A;
      color: #FFFFFF;
      border-color: #FF5F0A;
      box-shadow: 0 2px 5px rgba(255, 95, 10, 0.25);
    }

    /* Modern Professional Pagination (Identik 100% dengan approval_users.php & masuk/index.php) */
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

    /* Live Pulse Dot for Real-time Badge */
    @keyframes livePulseDot {
      0% { transform: scale(0.95); opacity: 0.7; }
      50% { transform: scale(1.25); opacity: 1; }
      100% { transform: scale(0.95); opacity: 0.7; }
    }
    .pulse-live-dot {
      animation: livePulseDot 2s infinite ease-in-out;
    }

  </style>
</head>

<body>
  <div class="container-fluid">
    <div class="row">
      <?php include "../dashboard/menu.php"; ?>

      <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 pt-3 pb-5">
        
        <!-- TOP HEADER (IDENTIK DENGAN PENCAIRAN TABUNGAN) -->
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 pb-3 mb-4 border-bottom" style="border-color:#EAECF0 !important;">
          <div>
            <h3 class="mb-1" style="font-weight:700; color:#101828; font-size:22px; letter-spacing:-0.4px;">
              Rekap Saldo Tabungan
            </h3>
            <div class="d-flex align-items-center gap-2 flex-wrap" style="font-size:13px; color:#475467;">
              <span style="font-weight:600; color:#344054;"><?php echo $tanggalIndonesia; ?></span>
              <span style="color:#D0D5DD;">•</span>
              <span>Ringkasan saldo simpanan seluruh anggota aktif menurut jenis produk tabungan.</span>
            </div>
          </div>

          <div class="d-flex align-items-center gap-2">
            <a href="../export_excel/rekap_tabungan.php?search=<?= urlencode($search) ?>" class="btn-export-modern excel" title="Unduh laporan dalam format Microsoft Excel">
              <i class="fa-solid fa-file-excel" style="font-size:14px;"></i>
              <span>Ekspor Excel</span>
            </a>
            <a href="../export_pdf/rekap_tabungan.php?search=<?= urlencode($search) ?>" class="btn-export-modern pdf" title="Cetak atau simpan laporan PDF">
              <i class="fa-solid fa-file-pdf" style="font-size:14px;"></i>
              <span>Ekspor PDF</span>
            </a>
          </div>
        </div>

        <!-- KPI SUMMARY CARDS (4 CARDS) -->
        <div class="row g-3 mb-4">
          <!-- Card 1: Total Anggota Aktif -->
          <div class="col-12 col-sm-6 col-xl-3">
            <div class="rekap-summary-card">
              <div class="summary-card-header">
                <span class="summary-card-label">Total Anggota Aktif</span>
                <span class="summary-card-icon-box" style="background:#EFF8FF; color:#175CD3;">
                  <i class="fa-solid fa-users"></i>
                </span>
              </div>
              <div class="summary-card-value"><?= number_format($totalMembers) ?></div>
              <div class="summary-card-sub">
                <span>Anggota koperasi terdaftar</span>
              </div>
            </div>
          </div>

          <!-- Card 2: Total Saldo Seluruh Tabungan -->
          <div class="col-12 col-sm-6 col-xl-3">
            <div class="rekap-summary-card">
              <div class="summary-card-header">
                <span class="summary-card-label">Total Saldo Tabungan</span>
                <span class="summary-card-icon-box" style="background:#FFF4ED; color:#FF5F0A;">
                  <i class="fa-solid fa-wallet"></i>
                </span>
              </div>
              <div class="summary-card-value">
                <div class="fintech-amount-wrap">
                  <span class="fintech-currency-prefix">Rp</span>
                  <span class="fintech-amount-val"><?= number_format($totalSaldo, 0, ',', '.') ?></span>
                </div>
              </div>
              <div class="summary-card-sub">
                <span style="color:#027A48; font-weight:600;"><i class="fa-solid fa-circle-check"></i> <?= $activeSaversCount ?> Anggota Penabung</span>
              </div>
            </div>
          </div>

          <!-- Card 3: Jenis Tabungan Terbanyak -->
          <div class="col-12 col-sm-6 col-xl-3">
            <div class="rekap-summary-card">
              <div class="summary-card-header">
                <span class="summary-card-label">Produk Terbanyak</span>
                <span class="summary-card-icon-box" style="background:#F4F3FF; color:#5925DC;">
                  <i class="fa-solid fa-chart-pie"></i>
                </span>
              </div>
              <div class="summary-card-value" style="font-size:1.15rem; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;" title="<?= htmlspecialchars($topTypeName) ?>">
                <?= htmlspecialchars($topTypeName) ?>
              </div>
              <div class="summary-card-sub">
                <span>Rp <?= number_format($topTypeAmount, 0, ',', '.') ?> akumulasi</span>
              </div>
            </div>
          </div>

          <!-- Card 4: Penabung Aktif Ratio -->
          <div class="col-12 col-sm-6 col-xl-3">
            <div class="rekap-summary-card">
              <div class="summary-card-header">
                <span class="summary-card-label">Rasio Penabung Aktif</span>
                <span class="summary-card-icon-box" style="background:#ECFDF3; color:#027A48;">
                  <i class="fa-solid fa-scale-balanced"></i>
                </span>
              </div>
              <div class="summary-card-value"><?= $percentSavers ?>%</div>
              <div class="summary-card-sub">
                <span><?= $activeSaversCount ?> dari <?= $totalMembers ?> memiliki saldo &gt; 0</span>
              </div>
            </div>
          </div>
        </div>

        <!-- MAIN TABLE & SMART CONTROLS SHELL -->
        <div class="card-filter-shell">
          <!-- Control Bar: Filter Pills, Search, Sorting -->
          <div class="filter-header-bar">
            <!-- Left: Filter Tabs (Identik Pencairan Tabungan) -->
            <div class="d-flex align-items-center gap-1 p-1 flex-wrap" style="background:#F2F4F7; border-radius:9px;">
              <button type="button" class="status-tab-btn active-tab shadow-none" data-filter="all">
                Semua (<?= $totalMembers ?>)
              </button>
              <button type="button" class="status-tab-btn shadow-none" data-filter="has_balance">
                Saldo &gt; 0 (<?= $activeSaversCount ?>)
              </button>
              <button type="button" class="status-tab-btn shadow-none" data-filter="zero_balance">
                Saldo Rp 0 (<?= $zeroSaversCount ?>)
              </button>
            </div>

            <!-- Right: Sorter (Left) & Search Box (Right) - Swapped as requested -->
            <div class="d-flex align-items-center gap-2 flex-grow-1 justify-content-end flex-wrap">
              <select id="sortSelector" class="select-sort-custom" title="Urutkan data anggota" style="height:36px; min-width:170px;">
                <option value="default">Urutan: Default</option>
                <option value="highest_balance">Saldo: Tertinggi</option>
                <option value="lowest_balance">Saldo: Terendah</option>
                <option value="name_asc">Nama: A - Z</option>
                <option value="name_desc">Nama: Z - A</option>
              </select>

              <div class="search-wrapper" style="width:250px;">
                <div class="input-group" style="height:36px;">
                  <span class="input-group-text bg-white border-end-0" style="border-color:#D0D5DD; border-radius:8px 0 0 8px; padding-left:11px; padding-right:8px; height:36px;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none" stroke="#667085" stroke-width="2" viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                  </span>
                  <input type="text" id="customSearchInput" class="form-control border-start-0" placeholder="Cari nama, no. HP..." style="border-color:#D0D5DD; border-radius:0 8px 8px 0; font-size:12.5px; height:36px; box-shadow:none;" autocomplete="off" value="<?= htmlspecialchars($search) ?>">
                </div>
              </div>
            </div>
          </div>

          <!-- FREEZE COLUMN RESPONSIVE TABLE -->
          <div class="rekap-table-container">
            <table class="table mb-0" id="rekap_table">
              <thead style="background:#F9FAFB !important;">
                <tr style="background:#F9FAFB !important; border-bottom:1px solid #EAECF0 !important;">
                  <th class="sticky-col-no text-center">No</th>
                  <th class="sticky-col-member text-center">Nama Anggota</th>
                  <th class="text-center" style="min-width:130px;">Nomor HP</th>
                  <?php foreach ($types as $typeId => $typeName): ?>
                    <th class="text-center" style="min-width:130px;"><?= htmlspecialchars($typeName) ?></th>
                  <?php endforeach; ?>
                  <th class="text-center sticky-col-total">Total Saldo</th>
                </tr>
              </thead>
              <tbody id="rekapTableBody">
                <?php if (empty($members)): ?>
                  <tr>
                    <td colspan="<?= 3 + count($types) ?>" class="text-center text-muted py-5">
                      <div class="my-4">
                        <i class="fa-solid fa-inbox fa-3x mb-3 text-secondary" style="opacity:0.4;"></i>
                        <h6 class="fw-bold text-dark">Data Anggota Tidak Ditemukan</h6>
                        <p class="text-muted small">Tidak ada anggota aktif yang memenuhi kriteria pencarian.</p>
                      </div>
                    </td>
                  </tr>
                <?php else: ?>
                  <?php 
                    $rowNo = 1;
                    foreach ($report['rows'] as $row):
                      $m = $row['member'];
                      $uId = $m['id'];
                      $uName = $m['nama_lengkap'];
                      $uInitial = strtoupper(substr($uName, 0, 1)) ?: 'A';
                      $uHp = $m['no_hp'] ?: '-';
                      $cleanPhone = preg_replace('/[^0-9]/', '', $uHp);
                      if (strncmp($cleanPhone, '0', 1) === 0) $cleanPhone = '62' . substr($cleanPhone, 1);
                      $photoUrl = rekap_tabungan_get_photo_url($uId, $m['foto_profil'] ?? '');
                      $rowTotal = floatval($row['total']);
                  ?>
                    <tr class="rekap-row" 
                        data-id="<?= $uId ?>"
                        data-name="<?= htmlspecialchars(strtolower($uName)) ?>"
                        data-hp="<?= htmlspecialchars(strtolower($uHp)) ?>"
                        data-total="<?= $rowTotal ?>"
                        data-has-balance="<?= ($rowTotal > 0) ? 'true' : 'false' ?>">
                      <td class="sticky-col-no row-number-cell"><?= $rowNo++ ?></td>
                      <td class="sticky-col-member">
                        <div class="member-cell-wrap">
                          <?php if (!empty($photoUrl)): ?>
                            <img src="<?= htmlspecialchars($photoUrl) ?>" alt="<?= htmlspecialchars($uName) ?>" class="member-avatar" onerror="this.outerHTML='<span class=\'member-avatar init\'><?= $uInitial ?></span>';">
                          <?php else: ?>
                            <span class="member-avatar init"><?= $uInitial ?></span>
                          <?php endif; ?>
                          <div>
                            <div class="member-name text-truncate" style="max-width:180px;" title="<?= htmlspecialchars($uName) ?>">
                              <?= htmlspecialchars($uName) ?>
                            </div>
                            <div class="member-hp">
                              <span><?= htmlspecialchars($uHp) ?></span>
                              <?php if (!empty($cleanPhone) && strlen($cleanPhone) >= 9): ?>
                                <a href="https://wa.me/<?= $cleanPhone ?>?text=<?= urlencode('Halo ' . $uName . ', kami dari Koperasi GAS menginfokan terkait saldo tabungan Anda.') ?>" 
                                   target="_blank" rel="noopener noreferrer" class="btn-wa-shortcut" title="Chat WhatsApp">
                                  <i class="fa-brands fa-whatsapp"></i>
                                </a>
                              <?php endif; ?>
                            </div>
                          </div>
                        </div>
                      </td>
                      <td class="text-center text-muted" style="font-family:monospace;"><?= htmlspecialchars($uHp) ?></td>
                      <?php foreach ($types as $typeId => $typeName): ?>
                        <td class="text-end"><?= rekap_tabungan_format_balance_cell($row['amounts'][$typeId] ?? 0) ?></td>
                      <?php endforeach; ?>
                      <td class="text-end sticky-col-total total-saldo-cell">
                        <?= ($rowTotal > 0) ? 'Rp ' . number_format($rowTotal, 0, ',', '.') : '<span class="dash-cell">—</span>' ?>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                <?php endif; ?>
              </tbody>
              <?php if (!empty($members)): ?>
                <tfoot>
                  <tr>
                    <th class="sticky-col-no"></th>
                    <th class="sticky-col-member text-start">Total Akumulasi Seluruh:</th>
                    <th class="text-center text-muted">-</th>
                    <?php foreach ($report['totals'] as $amount): ?>
                      <th class="text-end"><?= rekap_tabungan_format_balance_cell($amount) ?></th>
                    <?php endforeach; ?>
                    <th class="text-end sticky-col-total total-saldo-cell" style="font-size:14px;">
                      Rp <?= number_format($report['grand_total'], 0, ',', '.') ?>
                    </th>
                  </tr>
                </tfoot>
              <?php endif; ?>
            </table>
          </div>

          <!-- FOOTER: Info & Pagination Identik approval_users.php & masuk/index.php -->
          <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 p-3 border-top" style="border-color:#EAECF0 !important; background:#FFFFFF;">
            <div id="customTableInfo" style="font-size:13px; color:#475467; font-weight:500;">
              Menampilkan 1 - <?= count($members) ?> dari <?= count($members) ?> anggota
            </div>
            <div id="customPaginationWrapper">
              <!-- Rendered via JS -->
            </div>
          </div>
        </div>

      </main>
    </div>
  </div>

  <?php include "../dashboard/js.php"; ?>

  <!-- CLIENT-SIDE FILTER, INSTANT SEARCH & PAGINATION SCRIPT -->
  <script>
    (function() {
      let allRows = [];
      const searchInput = document.getElementById('customSearchInput');
      const sortSelector = document.getElementById('sortSelector');
      const filterPillBtns = document.querySelectorAll('.status-tab-btn');
      const tableInfo = document.getElementById('customTableInfo');
      const pagWrapper = document.getElementById('customPaginationWrapper');

      let currentFilter = 'all';
      let currentSearch = (searchInput ? searchInput.value.toLowerCase().trim() : '');
      let currentSort = (sortSelector ? sortSelector.value : 'default');
      let currentPage = 1;
      const rowsPerPage = 50;

      function collectRows() {
        allRows = Array.from(document.querySelectorAll('#rekapTableBody .rekap-row'));
        allRows.forEach((r, i) => {
          if (!r.getAttribute('data-initial-order')) {
            r.setAttribute('data-initial-order', i);
          }
        });
      }
      collectRows();

      // Filter Status Tab Buttons
      filterPillBtns.forEach(btn => {
        btn.addEventListener('click', function() {
          filterPillBtns.forEach(b => b.classList.remove('active-tab'));
          this.classList.add('active-tab');
          currentFilter = this.getAttribute('data-filter');
          currentPage = 1;
          renderTable();
        });
      });

      // Search listener
      if (searchInput) {
        searchInput.addEventListener('input', function() {
          currentSearch = this.value.toLowerCase().trim();
          currentPage = 1;
          renderTable();
        });
      }

      // Sort selector
      if (sortSelector) {
        sortSelector.addEventListener('change', function() {
          currentSort = this.value;
          currentPage = 1;
          renderTable();
        });
      }

      function getFilteredAndSortedRows() {
        return allRows.filter(row => {
          // 1. Balance Filter
          const hasBalance = row.getAttribute('data-has-balance') === 'true';
          if (currentFilter === 'has_balance' && !hasBalance) return false;
          if (currentFilter === 'zero_balance' && hasBalance) return false;

          // 2. Search Text
          if (currentSearch !== '') {
            const name = (row.getAttribute('data-name') || '').toLowerCase();
            const hp = (row.getAttribute('data-hp') || '').toLowerCase();
            if (!name.includes(currentSearch) && !hp.includes(currentSearch)) {
              return false;
            }
          }
          return true;
        }).sort((a, b) => {
          if (currentSort === 'highest_balance') {
            return parseFloat(b.getAttribute('data-total') || 0) - parseFloat(a.getAttribute('data-total') || 0);
          } else if (currentSort === 'lowest_balance') {
            return parseFloat(a.getAttribute('data-total') || 0) - parseFloat(b.getAttribute('data-total') || 0);
          } else if (currentSort === 'name_asc') {
            return (a.getAttribute('data-name') || '').localeCompare(b.getAttribute('data-name') || '', 'id', { sensitivity: 'base' });
          } else if (currentSort === 'name_desc') {
            return (b.getAttribute('data-name') || '').localeCompare(a.getAttribute('data-name') || '', 'id', { sensitivity: 'base' });
          }
          // Default: original index
          return parseInt(a.getAttribute('data-initial-order') || 0, 10) - parseInt(b.getAttribute('data-initial-order') || 0, 10);
        });
      }

      function renderPagination(totalPages, current) {
        if (!pagWrapper) return;
        if (totalPages <= 1) {
          pagWrapper.innerHTML = '';
          return;
        }

        let html = '<nav aria-label="Navigasi Halaman">';
        html += '<ul class="pagination-modern m-0 p-0 d-flex align-items-center list-unstyled" style="gap:5px;">';

        // Tombol Sebelumnya
        if (current > 1) {
          html += '<li><button type="button" class="btn-pagination-nav" data-page="' + (current - 1) + '" aria-label="Halaman Sebelumnya"><i class="fa-solid fa-chevron-left" style="font-size:11px;"></i><span class="d-none d-sm-inline">Sebelumnya</span></button></li>';
        } else {
          html += '<li><span class="btn-pagination-nav disabled" aria-disabled="true"><i class="fa-solid fa-chevron-left" style="font-size:11px;"></i><span class="d-none d-sm-inline">Sebelumnya</span></span></li>';
        }

        // Nomor-nomor halaman dengan Smart Ellipsis
        if (totalPages <= 7) {
          for (let p = 1; p <= totalPages; p++) {
            if (p === current) {
              html += '<li><span class="btn-pagination-num active" aria-current="page">' + p + '</span></li>';
            } else {
              html += '<li><button type="button" class="btn-pagination-num" data-page="' + p + '">' + p + '</button></li>';
            }
          }
        } else {
          const delta = 1;
          const range = [];
          const rangeWithDots = [];
          let l;

          for (let i = 1; i <= totalPages; i++) {
            if (i === 1 || i === totalPages || (i >= current - delta && i <= current + delta)) {
              range.push(i);
            }
          }

          for (let j = 0; j < range.length; j++) {
            const itm = range[j];
            if (l) {
              if (itm - l === 2) {
                rangeWithDots.push(l + 1);
              } else if (itm - l !== 1) {
                rangeWithDots.push('...');
              }
            }
            rangeWithDots.push(itm);
            l = itm;
          }

          for (let k = 0; k < rangeWithDots.length; k++) {
            const it = rangeWithDots[k];
            if (it === '...') {
              html += '<li><span class="btn-pagination-num" style="cursor:default; color:#98A2B3;">&hellip;</span></li>';
            } else if (it === current) {
              html += '<li><span class="btn-pagination-num active" aria-current="page">' + it + '</span></li>';
            } else {
              html += '<li><button type="button" class="btn-pagination-num" data-page="' + it + '">' + it + '</button></li>';
            }
          }
        }

        // Tombol Selanjutnya
        if (current < totalPages) {
          html += '<li><button type="button" class="btn-pagination-nav" data-page="' + (current + 1) + '" aria-label="Halaman Selanjutnya"><span class="d-none d-sm-inline">Selanjutnya</span><i class="fa-solid fa-chevron-right" style="font-size:11px;"></i></button></li>';
        } else {
          html += '<li><span class="btn-pagination-nav disabled" aria-disabled="true"><span class="d-none d-sm-inline">Selanjutnya</span><i class="fa-solid fa-chevron-right" style="font-size:11px;"></i></span></li>';
        }

        html += '</ul></nav>';
        pagWrapper.innerHTML = html;
      }

      if (pagWrapper) {
        pagWrapper.addEventListener('click', function(e) {
          const btn = e.target.closest('button[data-page]');
          if (!btn) return;
          currentPage = parseInt(btn.getAttribute('data-page'), 10);
          renderTable();
        });
      }

      function renderTable() {
        const matchingRows = getFilteredAndSortedRows();
        const tbody = document.getElementById('rekapTableBody');
        const emptyState = document.getElementById('tableEmptyRow');
        const totalMatching = matchingRows.length;
        const totalPages = Math.ceil(totalMatching / rowsPerPage) || 1;

        if (currentPage > totalPages) currentPage = totalPages;
        if (currentPage < 1) currentPage = 1;

        const startIndex = (currentPage - 1) * rowsPerPage;
        const endIndex = startIndex + rowsPerPage;

        // Hide all rows first
        allRows.forEach(r => r.style.display = 'none');

        if (totalMatching === 0) {
          if (emptyState) emptyState.style.display = '';
          if (tableInfo) tableInfo.innerHTML = `Tidak ada anggota yang cocok dengan filter`;
          if (pagWrapper) pagWrapper.innerHTML = '';
          return;
        }

        if (emptyState) emptyState.style.display = 'none';

        // Slice rows for current page and re-append in sorted order
        const pageRows = matchingRows.slice(startIndex, endIndex);
        pageRows.forEach((row, idx) => {
          row.style.display = '';
          const numCell = row.querySelector('.row-number-cell');
          if (numCell) numCell.textContent = startIndex + idx + 1;
          tbody.appendChild(row);
        });

        const displayStart = totalMatching === 0 ? 0 : startIndex + 1;
        const displayEnd = Math.min(endIndex, totalMatching);
        if (tableInfo) {
          tableInfo.innerHTML = `Menampilkan <strong>${displayStart} - ${displayEnd}</strong> dari <strong>${totalMatching}</strong> anggota`;
        }

        renderPagination(totalPages, currentPage);
      }

      // Expose reinit hook for Silent Refresh
      window.rekapReinit = function() {
        collectRows();
        renderTable();
      };

      // Initial Render
      renderTable();

      // Real-time WIB clock live ticker
      function updateLiveClock() {
        const clockEl = document.getElementById('rekapLiveClockText');
        if (!clockEl) return;
        const now = new Date();
        const d = String(now.getDate()).padStart(2, '0');
        const m = String(now.getMonth() + 1).padStart(2, '0');
        const y = now.getFullYear();
        const hh = String(now.getHours()).padStart(2, '0');
        const mm = String(now.getMinutes()).padStart(2, '0');
        clockEl.textContent = `${d}/${m}/${y} ${hh}:${mm} WIB`;
      }
      setInterval(updateLiveClock, 30000);
    })();
  </script>
</body>
