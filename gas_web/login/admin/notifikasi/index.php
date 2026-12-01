<?php
// ============================================================================
// NOTIFIKASI SISTEM - ENTERPRISE FINTECH BROADCAST & HISTORY
// Ultra-Clean Banking Standard (Stripe / Linear / Revolut)
// Konsisten 100% dengan Simpanan Pokok, Simpanan Wajib, Pinjaman, & Transfer
// ============================================================================

date_default_timezone_set('Asia/Jakarta');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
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
?>
<!DOCTYPE html>
<html lang="id" data-bs-theme="auto">

  <?php include "../dashboard/head.php"; ?>

  <head>
    <style>
      /* ========================================================================
         NOTIFIKASI SISTEM - ULTRA-CLEAN FINTECH ENTERPRISE
         ======================================================================== */
      body, * {
        font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, sans-serif;
      }

      :root {
        --sp-primary: #FF5F0A;
        --sp-primary-hover: #EA580C;
        --sp-primary-light: #FFF0E6;
        --sp-primary-border: #FFD6AE;
      }

      /* KPI Summary Cards */
      .nf-stat-card {
        background: #FFFFFF;
        border: 1px solid #EAECF0;
        border-radius: 12px;
        padding: 18px 20px;
        box-shadow: 0 1px 3px rgba(16,24,40,0.04);
        transition: all 0.2s ease;
        height: 100%;
      }
      .nf-stat-card:hover {
        box-shadow: 0 4px 12px rgba(16,24,40,0.06);
        transform: translateY(-1px);
      }
      .nf-stat-card.highlight-orange {
        background: linear-gradient(135deg, #FFFFFF 0%, #FFF9F5 100%);
        border: 1.5px solid #FFD6BA;
        border-left: 4px solid #FF5F0A !important;
      }

      /* Card Container */
      .nf-card {
        background: #FFFFFF;
        border: 1px solid #EAECF0;
        border-radius: 12px;
        box-shadow: 0 1px 3px rgba(16,24,40,0.04);
        overflow: hidden;
      }

      /* Form Inputs */
      .nf-label {
        font-size: 12.5px;
        font-weight: 600;
        color: #344054;
        margin-bottom: 6px;
      }
      .nf-input, .nf-textarea {
        border: 1px solid #D0D5DD;
        border-radius: 8px;
        font-size: 13px;
        color: #101828;
        padding: 9px 12px;
        transition: border-color 0.15s ease, box-shadow 0.15s ease;
      }
      .nf-input:focus, .nf-textarea:focus {
        border-color: #FF5F0A;
        outline: none;
        box-shadow: 0 0 0 3px rgba(255, 95, 10, 0.12);
      }

      /* Custom Select Modern */
      .custom-select-modern {
        height: 38px;
        border: 1px solid #D0D5DD;
        border-radius: 8px;
        padding: 6px 32px 6px 12px;
        font-size: 13px;
        font-weight: 500;
        color: #344054;
        background-color: #FFFFFF;
        background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 16 16'%3e%3cpath fill='none' stroke='%23344054' stroke-linecap='round' stroke-linejoin='round' stroke-width='2' d='m2 5 6 6 6-6'/%3e%3c/svg%3e");
        background-repeat: no-repeat;
        background-position: right 12px center;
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

      /* Quick Template Chips */
      .tpl-chip {
        font-size: 11.5px;
        font-weight: 600;
        color: #475467;
        background: #F9FAFB;
        border: 1px solid #EAECF0;
        border-radius: 999px;
        padding: 4px 11px;
        cursor: pointer;
        transition: all 0.15s ease;
        display: inline-flex;
        align-items: center;
        gap: 5px;
      }
      .tpl-chip:hover {
        background: #FFF0E6;
        border-color: #FFD6BA;
        color: #EA580C;
      }

      /* Live Mobile Push Preview Box */
      .push-preview-stage {
        background: linear-gradient(135deg, #F9FAFB 0%, #F2F4F7 100%);
        border: 1px dashed #D0D5DD;
        border-radius: 12px;
        padding: 20px;
        height: 100%;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
      }
      .push-preview-card {
        background: #FFFFFF;
        border: 1px solid #EAECF0;
        border-radius: 14px;
        padding: 14px 16px;
        box-shadow: 0 8px 20px -4px rgba(16, 24, 40, 0.08);
      }
      .push-app-icon {
        width: 34px;
        height: 34px;
        border-radius: 9px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 14px;
        flex-shrink: 0;
      }

      /* Primary & White Buttons */
      .btn-sp-primary {
        background-color: #FF5F0A;
        border: 1px solid #FF5F0A;
        color: #FFFFFF;
        font-weight: 600;
        font-size: 13px;
        border-radius: 8px;
        padding: 9px 18px;
        display: inline-flex;
        align-items: center;
        gap: 7px;
        transition: all 0.15s ease;
        cursor: pointer;
      }
      .btn-sp-primary:hover {
        background-color: #EA580C;
        border-color: #EA580C;
        color: #FFFFFF;
        transform: translateY(-1px);
        box-shadow: 0 2px 6px rgba(234, 88, 12, 0.25);
      }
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

      /* Type Pill Badges */
      .badge-notif-pill {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 4px 10px;
        border-radius: 999px;
        font-size: 11.5px;
        font-weight: 600;
        white-space: nowrap;
      }
      .badge-notif-info { background: #EFF8FF; color: #175CD3; border: 1px solid #B2DDFF; }
      .badge-notif-maintenance { background: #FFFAEB; color: #B54708; border: 1px solid #FEDF89; }
      .badge-notif-bug { background: #FEF3F2; color: #B42318; border: 1px solid #FECDCA; }
      .badge-notif-update { background: #ECFDF3; color: #027A48; border: 1px solid #A6F4C5; }

      @keyframes spinRefresh {
        from { transform: rotate(0deg); }
        to { transform: rotate(360deg); }
      }
      .spin-animation {
        animation: spinRefresh 0.6s linear infinite;
      }
    </style>
  </head>

  <body>

    <?php include "../dashboard/icon.php"; ?>
    <?php include "../dashboard/header.php"; ?>

    <?php
    // Filter & Pagination Params untuk Riwayat Notifikasi
    $typeFilter = isset($_GET['type']) ? strtolower(trim($_GET['type'])) : 'all';
    if (!in_array($typeFilter, ['all', 'info', 'maintenance', 'bug', 'update'], true)) {
        $typeFilter = 'all';
    }
    $searchVal = isset($_GET['search']) ? trim($_GET['search']) : '';
    $page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
    $perPage = 10;

    // 1. KPI Summary Counters
    $kpiTotal = 0;
    $kpiInfo = 0;
    $kpiMaintenance = 0;
    $kpiBug = 0;
    $kpiUpdate = 0;

    $hasTable = false;
    if (isset($con) && $con instanceof mysqli) {
        $chk = @mysqli_query($con, "SHOW TABLES LIKE 'system_notifications'");
        if ($chk && mysqli_num_rows($chk) > 0) {
            $hasTable = true;
            $qKpi = $con->query("SELECT
                COUNT(*) AS total_all,
                COALESCE(SUM(CASE WHEN LOWER(type) = 'info' THEN 1 ELSE 0 END), 0) AS cnt_info,
                COALESCE(SUM(CASE WHEN LOWER(type) = 'maintenance' THEN 1 ELSE 0 END), 0) AS cnt_maintenance,
                COALESCE(SUM(CASE WHEN LOWER(type) = 'bug' THEN 1 ELSE 0 END), 0) AS cnt_bug,
                COALESCE(SUM(CASE WHEN LOWER(type) = 'update' THEN 1 ELSE 0 END), 0) AS cnt_update
            FROM system_notifications");

            if ($qKpi && ($rk = $qKpi->fetch_assoc())) {
                $kpiTotal = intval($rk['total_all'] ?? 0);
                $kpiInfo = intval($rk['cnt_info'] ?? 0);
                $kpiMaintenance = intval($rk['cnt_maintenance'] ?? 0);
                $kpiBug = intval($rk['cnt_bug'] ?? 0);
                $kpiUpdate = intval($rk['cnt_update'] ?? 0);
                $qKpi->free();
            }
        }
    }

    // 2. Query Riwayat dengan Filter, Search, & Pagination
    $riwayat = [];
    $totalFiltered = 0;
    $offset = 0;

    if ($hasTable && isset($con) && $con instanceof mysqli) {
        $whereParts = [];
        if ($typeFilter !== 'all') {
            $typeEsc = $con->real_escape_string($typeFilter);
            $whereParts[] = "LOWER(type) = '{$typeEsc}'";
        }
        if ($searchVal !== '') {
            $searchEsc = $con->real_escape_string($searchVal);
            $whereParts[] = "(title LIKE '%{$searchEsc}%' OR body LIKE '%{$searchEsc}%')";
        }

        $whereSql = !empty($whereParts) ? "WHERE " . implode(' AND ', $whereParts) : "";
        $countQ = $con->query("SELECT COUNT(*) AS total FROM system_notifications {$whereSql}");
        if ($countQ && ($crow = $countQ->fetch_assoc())) {
            $totalFiltered = intval($crow['total'] ?? 0);
        }

        $totalPages = max(1, (int)ceil($totalFiltered / $perPage));
        if ($page > $totalPages && $totalFiltered > 0) $page = $totalPages;
        $offset = ($page - 1) * $perPage;

        $res = $con->query("SELECT * FROM system_notifications {$whereSql} ORDER BY created_at DESC, id DESC LIMIT {$perPage} OFFSET {$offset}");
        if ($res) {
            while ($row = $res->fetch_assoc()) {
                $riwayat[] = $row;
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
                Notifikasi Sistem
              </h3>
              <div class="d-flex align-items-center gap-2 flex-wrap" style="font-size:13px; color:#475467;">
                <span style="font-weight:600; color:#344054;"><?php echo $tanggalIndonesia; ?></span>
                <span style="color:#D0D5DD;">&bull;</span>
                <span>Pusat pengumuman push notification ke seluruh pengguna aplikasi Koperasi GAS</span>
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
            <div class="col-6 col-md-3">
              <div class="nf-stat-card">
                <div class="d-flex align-items-center justify-content-between">
                  <span style="font-size:12px; font-weight:600; color:#475467; text-transform:uppercase; letter-spacing:0.5px;">
                    Total Terkirim
                  </span>
                  <div style="width:34px; height:34px; border-radius:9px; background:#EFF8FF; color:#175CD3; border:1px solid #B2DDFF; display:flex; align-items:center; justify-content:center; font-size:13.5px;">
                    <i class="fa-solid fa-paper-plane"></i>
                  </div>
                </div>
                <div class="mt-2">
                  <h3 style="font-size:1.75rem; font-weight:700; color:#101828; margin:0;"><?php echo number_format($kpiTotal, 0, ',', '.'); ?></h3>
                  <span style="font-size:11.5px; color:#667085;">Semua pengumuman tercatat</span>
                </div>
              </div>
            </div>

            <div class="col-6 col-md-3">
              <div class="nf-stat-card">
                <div class="d-flex align-items-center justify-content-between">
                  <span style="font-size:12px; font-weight:600; color:#027A48; text-transform:uppercase; letter-spacing:0.5px;">
                    Info &amp; Update
                  </span>
                  <div style="width:34px; height:34px; border-radius:9px; background:#ECFDF3; color:#027A48; border:1px solid #A6F4C5; display:flex; align-items:center; justify-content:center; font-size:13.5px;">
                    <i class="fa-solid fa-arrows-rotate"></i>
                  </div>
                </div>
                <div class="mt-2">
                  <h3 style="font-size:1.75rem; font-weight:700; color:#027A48; margin:0;"><?php echo number_format($kpiInfo + $kpiUpdate, 0, ',', '.'); ?></h3>
                  <span style="font-size:11.5px; color:#027A48; font-weight:500;">
                    <?php echo $kpiInfo; ?> info &bull; <?php echo $kpiUpdate; ?> update rilis
                  </span>
                </div>
              </div>
            </div>

            <div class="col-6 col-md-3">
              <div class="nf-stat-card highlight-orange">
                <div class="d-flex align-items-center justify-content-between">
                  <span style="font-size:12px; font-weight:700; color:#B54708; text-transform:uppercase; letter-spacing:0.5px;">
                    Maintenance
                  </span>
                  <div style="width:34px; height:34px; border-radius:9px; background:#FFFAEB; color:#B54708; border:1px solid #FEDF89; display:flex; align-items:center; justify-content:center; font-size:13.5px;">
                    <i class="fa-solid fa-screwdriver-wrench"></i>
                  </div>
                </div>
                <div class="mt-2">
                  <h3 style="font-size:1.75rem; font-weight:700; color:#B54708; margin:0;"><?php echo number_format($kpiMaintenance, 0, ',', '.'); ?></h3>
                  <span style="font-size:11.5px; color:#B54708; font-weight:500;">Pemberitahuan pemeliharaan</span>
                </div>
              </div>
            </div>

            <div class="col-6 col-md-3">
              <div class="nf-stat-card">
                <div class="d-flex align-items-center justify-content-between">
                  <span style="font-size:12px; font-weight:600; color:#B42318; text-transform:uppercase; letter-spacing:0.5px;">
                    Bug / Gangguan
                  </span>
                  <div style="width:34px; height:34px; border-radius:9px; background:#FEF3F2; color:#B42318; border:1px solid #FECDCA; display:flex; align-items:center; justify-content:center; font-size:13.5px;">
                    <i class="fa-solid fa-triangle-exclamation"></i>
                  </div>
                </div>
                <div class="mt-2">
                  <h3 style="font-size:1.75rem; font-weight:700; color:#B42318; margin:0;"><?php echo number_format($kpiBug, 0, ',', '.'); ?></h3>
                  <span style="font-size:11.5px; color:#667085;">Peringatan gangguan sistem</span>
                </div>
              </div>
            </div>
          </div>

          <!-- 3. BROADCAST STUDIO CARD (FORM + LIVE PREVIEW) -->
          <div class="nf-card mb-4">
            <div class="d-flex justify-content-between align-items-center px-4 py-3 border-bottom flex-wrap gap-2" style="border-color:#EAECF0 !important; background:#FFFFFF;">
              <div class="d-flex align-items-center gap-2">
                <div style="width:30px; height:30px; border-radius:8px; background:#FFF0E6; color:#FF5F0A; display:flex; align-items:center; justify-content:center; font-size:13px;">
                  <i class="fe fe-send"></i>
                </div>
                <div>
                  <div style="font-size:14.5px; font-weight:700; color:#101828;">Kirim Notifikasi Baru</div>
                  <div style="font-size:11.5px; color:#667085;">Pesan akan dikirimkan secara *broadcast* ke semua akun anggota aktif</div>
                </div>
              </div>

              <!-- Quick Templates -->
              <div class="d-flex align-items-center gap-2 flex-wrap">
                <span style="font-size:11.5px; color:#667085; font-weight:600;">Template Cepat:</span>
                <button type="button" class="tpl-chip" data-tpl="maintenance">
                  <i class="fe fe-tool" style="font-size:11px;"></i> Maintenance
                </button>
                <button type="button" class="tpl-chip" data-tpl="update">
                  <i class="fe fe-download-cloud" style="font-size:11px;"></i> Update Aplikasi
                </button>
                <button type="button" class="tpl-chip" data-tpl="info">
                  <i class="fe fe-info" style="font-size:11px;"></i> Info Layanan
                </button>
              </div>
            </div>

            <div class="p-4">
              <div class="row g-4">
                <!-- Left: Form -->
                <div class="col-lg-7">
                  <div class="mb-3">
                    <div class="d-flex justify-content-between align-items-center">
                      <label for="notif_title" class="nf-label">Judul Notifikasi <span class="text-danger">*</span></label>
                      <span id="titleCounter" style="font-size:11px; color:#98A2B3;">0 / 80</span>
                    </div>
                    <input type="text" id="notif_title" class="form-control nf-input shadow-none" maxlength="80"
                           placeholder="Contoh: Pemberitahuan Maintenance Sistem">
                  </div>

                  <div class="mb-3">
                    <div class="d-flex justify-content-between align-items-center">
                      <label for="notif_body" class="nf-label">Isi Pesan <span class="text-danger">*</span></label>
                      <span id="bodyCounter" style="font-size:11px; color:#98A2B3;">0 / 300</span>
                    </div>
                    <textarea id="notif_body" class="form-control nf-textarea shadow-none" rows="4" maxlength="300"
                              placeholder="Contoh: Sistem Koperasi GAS akan melakukan pemeliharaan rutin malam ini pukul 23.00 WIB."></textarea>
                  </div>

                  <div class="row g-3 align-items-end">
                    <div class="col-sm-6">
                      <label for="notif_type" class="nf-label">Tipe Notifikasi</label>
                      <select id="notif_type" class="form-select custom-select-modern shadow-none w-100">
                        <option value="info">Info — Pengumuman Umum</option>
                        <option value="maintenance">Maintenance — Pemeliharaan</option>
                        <option value="bug">Bug / Gangguan Sistem</option>
                        <option value="update">Update — Pembaruan Aplikasi</option>
                      </select>
                    </div>
                    <div class="col-sm-6 text-sm-end">
                      <button id="btnKirim" type="button" class="btn-sp-primary w-100 justify-content-center">
                        <i class="fe fe-send"></i>
                        <span>Kirim ke Semua User</span>
                      </button>
                    </div>
                  </div>
                </div>

                <!-- Right: Live Push Notification Preview -->
                <div class="col-lg-5">
                  <div class="push-preview-stage">
                    <div>
                      <div class="d-flex justify-content-between align-items-center mb-3">
                        <span style="font-size:11.5px; font-weight:700; color:#475467; text-transform:uppercase; letter-spacing:0.5px;">
                          Pratinjau di HP Anggota
                        </span>
                        <span style="font-size:11px; color:#667085;">Live Preview</span>
                      </div>

                      <div class="push-preview-card">
                        <div class="d-flex align-items-start gap-3">
                          <div id="previewIconBox" class="push-app-icon" style="background:#EFF8FF; color:#175CD3; border:1px solid #B2DDFF;">
                            <i id="previewIcon" class="fa-solid fa-circle-info"></i>
                          </div>
                          <div style="flex:1; min-width:0;">
                            <div class="d-flex justify-content-between align-items-center gap-2 mb-1">
                              <span style="font-size:11px; font-weight:600; color:#667085;">Koperasi GAS &bull; Baru saja</span>
                              <span id="previewTypeBadge" class="badge-notif-pill badge-notif-info" style="padding:2px 8px; font-size:10.5px;">Info</span>
                            </div>
                            <div id="previewTitle" style="font-size:13.5px; font-weight:700; color:#101828; line-height:1.35; word-break:break-word;">
                              Judul Notifikasi Anda
                            </div>
                            <div id="previewBody" style="font-size:12px; color:#475467; line-height:1.5; margin-top:4px; word-break:break-word;">
                              Isi pesan pengumuman yang Anda ketik akan tampil di sini secara real-time.
                            </div>
                          </div>
                        </div>
                      </div>
                    </div>

                    <div class="mt-3 pt-2 border-top d-flex align-items-start gap-2" style="border-color:#E4E7EC !important; font-size:11.5px; color:#667085;">
                      <i class="fe fe-shield" style="color:#FF5F0A; margin-top:2px; flex-shrink:0;"></i>
                      <span>Sistem akan meminta konfirmasi sebelum mengirim notifikasi massal ke seluruh anggota.</span>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>

          <!-- 4. RIWAYAT NOTIFIKASI (UNIFIED TABLE CARD) -->
          <div class="nf-card">

            <!-- UNIFIED TOOLBAR: TIPE TABS + SEARCH BAR -->
            <div class="d-flex justify-content-between align-items-center p-3 border-bottom flex-wrap gap-3" style="border-color:#EAECF0 !important; background:#FFFFFF;">
              <div id="nfTypeTabs" class="d-flex align-items-center gap-1 p-1 rounded-3" style="background:#F2F4F7; overflow-x:auto; max-width:100%;">
                <a href="?type=all<?php echo $searchVal !== '' ? '&search=' . urlencode($searchVal) : ''; ?>"
                   class="status-tab-btn <?php echo ($typeFilter === 'all') ? 'active' : ''; ?>">
                  Semua ( <?php echo $kpiTotal; ?> )
                </a>
                <a href="?type=info<?php echo $searchVal !== '' ? '&search=' . urlencode($searchVal) : ''; ?>"
                   class="status-tab-btn <?php echo ($typeFilter === 'info') ? 'active' : ''; ?>">
                  Info ( <?php echo $kpiInfo; ?> )
                </a>
                <a href="?type=maintenance<?php echo $searchVal !== '' ? '&search=' . urlencode($searchVal) : ''; ?>"
                   class="status-tab-btn <?php echo ($typeFilter === 'maintenance') ? 'active' : ''; ?>">
                  Maintenance ( <?php echo $kpiMaintenance; ?> )
                </a>
                <a href="?type=bug<?php echo $searchVal !== '' ? '&search=' . urlencode($searchVal) : ''; ?>"
                   class="status-tab-btn <?php echo ($typeFilter === 'bug') ? 'active' : ''; ?>">
                  Bug ( <?php echo $kpiBug; ?> )
                </a>
                <a href="?type=update<?php echo $searchVal !== '' ? '&search=' . urlencode($searchVal) : ''; ?>"
                   class="status-tab-btn <?php echo ($typeFilter === 'update') ? 'active' : ''; ?>">
                  Update ( <?php echo $kpiUpdate; ?> )
                </a>
              </div>

              <!-- Search Bar (Identik Simpanan Wajib) -->
              <div class="d-flex align-items-center gap-2">
                <div class="search-wrapper" style="width:240px;">
                  <div class="input-group" style="height:36px;">
                    <span class="input-group-text bg-white border-end-0" style="border-color:#D0D5DD; border-radius:8px 0 0 8px; padding-left:11px; padding-right:8px; height:36px;">
                      <svg id="nfSearchIcon" xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none" stroke="#667085" stroke-width="2" viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                      <span id="nfSearchSpinner" class="spinner-border spinner-border-sm d-none" role="status" style="width:14px; height:14px; color:#FF5F0A; border-width:2px;"></span>
                    </span>
                    <input type="text" id="nfSearchInput" class="form-control border-start-0 shadow-none"
                           value="<?php echo htmlspecialchars($searchVal, ENT_QUOTES, 'UTF-8'); ?>"
                           placeholder="Cari judul atau pesan..."
                           style="border-color:#D0D5DD; border-radius:0 8px 8px 0; font-size:12.5px; height:36px;" autocomplete="off">
                  </div>
                </div>
              </div>
            </div>

            <!-- TABLE -->
            <div class="table-responsive m-0">
              <table class="tbl-enterprise">
                <thead>
                  <tr>
                    <th style="width:50px;" class="text-center">No</th>
                    <th style="width:240px;">Judul</th>
                    <th>Pesan</th>
                    <th style="width:140px;" class="text-center">Tipe</th>
                    <th style="width:190px;" class="text-center">Waktu Terkirim</th>
                  </tr>
                </thead>
                <tbody id="nfTableBody" style="transition: opacity 0.15s ease;">
                  <?php if (empty($riwayat)): ?>
                    <tr>
                      <td colspan="5" class="text-center py-5 text-muted">
                        <div class="d-inline-flex align-items-center justify-content-center mb-3" style="width:52px; height:52px; border-radius:14px; background:#F9FAFB; border:1px solid #EAECF0; color:#98A2B3;">
                          <i class="fe fe-bell-off" style="font-size:22px;"></i>
                        </div>
                        <div style="font-weight:600; color:#344054; font-size:13.5px;">
                          Belum ada riwayat notifikasi
                        </div>
                        <div style="font-size:12px; color:#667085; margin-top:2px;">
                          <?php echo ($searchVal !== '' || $typeFilter !== 'all') ? 'Coba sesuaikan kata kunci pencarian atau filter tipe Anda.' : 'Notifikasi yang Anda kirim ke pengguna akan muncul di sini.'; ?>
                        </div>
                      </td>
                    </tr>
                  <?php else: ?>
                    <?php
                    $seq = $offset + 1;
                    foreach ($riwayat as $n):
                      try {
                          $waktu = new DateTime($n['created_at'], new DateTimeZone('UTC'));
                          $waktu->setTimezone(new DateTimeZone('Asia/Jakarta'));
                          $mIdx = intval($waktu->format('n'));
                          $formattedWaktu = $waktu->format('j') . ' ' . ($bulanIndoShort[$mIdx] ?? $waktu->format('M')) . ' ' . $waktu->format('Y') . ', ' . $waktu->format('H:i') . ' WIB';
                      } catch (Throwable $e) {
                          $formattedWaktu = htmlspecialchars($n['created_at'] ?? '-');
                      }

                      $rawType = strtolower(trim($n['type'] ?? 'info'));
                      $typeLabels = [
                          'info' => ['label' => 'Info', 'cls' => 'badge-notif-info'],
                          'maintenance' => ['label' => 'Maintenance', 'cls' => 'badge-notif-maintenance'],
                          'bug' => ['label' => 'Bug', 'cls' => 'badge-notif-bug'],
                          'update' => ['label' => 'Update', 'cls' => 'badge-notif-update'],
                      ];
                      $tInfo = $typeLabels[$rawType] ?? ['label' => ucfirst($rawType), 'cls' => 'badge-notif-info'];
                    ?>
                    <tr>
                      <td class="text-center" style="color:#667085; font-size:13px; font-weight:500;">
                        <?php echo $seq++; ?>
                      </td>
                      <td style="font-weight:600; color:#101828; font-size:13px; line-height:1.4;">
                        <?php echo htmlspecialchars($n['title'] ?? '-', ENT_QUOTES, 'UTF-8'); ?>
                      </td>
                      <td style="font-size:12.5px; color:#475467; line-height:1.5;">
                        <?php echo htmlspecialchars($n['body'] ?? '-', ENT_QUOTES, 'UTF-8'); ?>
                      </td>
                      <td class="text-center">
                        <span class="badge-notif-pill <?php echo $tInfo['cls']; ?>">
                          <span style="width:6px; height:6px; border-radius:50%; background:currentColor; display:inline-block;"></span>
                          <?php echo $tInfo['label']; ?>
                        </span>
                      </td>
                      <td class="text-center" style="font-size:12.5px; color:#475467; white-space:nowrap;">
                        <?php echo $formattedWaktu; ?>
                      </td>
                    </tr>
                    <?php endforeach; ?>
                  <?php endif; ?>
                </tbody>
              </table>
            </div>

            <!-- FOOTER: PAGINATION -->
            <div id="nfPaginationFooter" class="d-flex justify-content-between align-items-center p-3 border-top flex-wrap gap-2" style="border-color:#EAECF0 !important; background:#FFFFFF; font-size:13px; color:#475467;">
              <div>
                Menampilkan <strong style="color:#101828;"><?php echo $startDisplay; ?></strong> &ndash; <strong style="color:#101828;"><?php echo $endDisplay; ?></strong> dari <strong style="color:#101828;"><?php echo number_format($totalFiltered, 0, ',', '.'); ?></strong> notifikasi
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

    <?php include '../dashboard/js.php'; ?>

    <script>
    (function(){
      var titleEl = document.getElementById('notif_title');
      var bodyEl  = document.getElementById('notif_body');
      var typeEl  = document.getElementById('notif_type');
      var titleCounter = document.getElementById('titleCounter');
      var bodyCounter  = document.getElementById('bodyCounter');

      var previewTitle = document.getElementById('previewTitle');
      var previewBody  = document.getElementById('previewBody');
      var previewIconBox = document.getElementById('previewIconBox');
      var previewIcon    = document.getElementById('previewIcon');
      var previewTypeBadge = document.getElementById('previewTypeBadge');

      var typeMeta = {
        info: {
          label: 'Info',
          badgeClass: 'badge-notif-pill badge-notif-info',
          iconClass: 'fa-solid fa-circle-info',
          bg: '#EFF8FF', color: '#175CD3', border: '#B2DDFF'
        },
        maintenance: {
          label: 'Maintenance',
          badgeClass: 'badge-notif-pill badge-notif-maintenance',
          iconClass: 'fa-solid fa-screwdriver-wrench',
          bg: '#FFFAEB', color: '#B54708', border: '#FEDF89'
        },
        bug: {
          label: 'Bug',
          badgeClass: 'badge-notif-pill badge-notif-bug',
          iconClass: 'fa-solid fa-triangle-exclamation',
          bg: '#FEF3F2', color: '#B42318', border: '#FECDCA'
        },
        update: {
          label: 'Update',
          badgeClass: 'badge-notif-pill badge-notif-update',
          iconClass: 'fa-solid fa-arrows-rotate',
          bg: '#ECFDF3', color: '#027A48', border: '#A6F4C5'
        }
      };

      function updatePreview() {
        var t = (titleEl.value || '').trim();
        var b = (bodyEl.value || '').trim();
        var tp = typeEl.value || 'info';
        var meta = typeMeta[tp] || typeMeta.info;

        titleCounter.textContent = (titleEl.value || '').length + ' / 80';
        bodyCounter.textContent = (bodyEl.value || '').length + ' / 300';

        previewTitle.textContent = t !== '' ? t : 'Judul Notifikasi Anda';
        previewBody.textContent  = b !== '' ? b : 'Isi pesan pengumuman yang Anda ketik akan tampil di sini secara real-time.';

        previewIconBox.style.background = meta.bg;
        previewIconBox.style.color = meta.color;
        previewIconBox.style.border = '1px solid ' + meta.border;
        previewIcon.className = meta.iconClass;

        previewTypeBadge.className = meta.badgeClass;
        previewTypeBadge.textContent = meta.label;
      }

      if (titleEl && bodyEl && typeEl) {
        titleEl.addEventListener('input', updatePreview);
        bodyEl.addEventListener('input', updatePreview);
        typeEl.addEventListener('change', updatePreview);
        updatePreview();
      }

      // Quick Templates
      var templates = {
        maintenance: {
          title: 'Pemberitahuan Maintenance Sistem',
          body: 'Sistem aplikasi Koperasi GAS akan menjalani pemeliharaan rutin malam ini pukul 23.00 - 01.00 WIB. Mohon maaf atas ketidaknyamanannya.',
          type: 'maintenance'
        },
        update: {
          title: 'Pembaruan Aplikasi Koperasi GAS Tersedia',
          body: 'Versi terbaru aplikasi Koperasi GAS telah hadir dengan peningkatan kecepatan dan tampilan baru. Silakan perbarui aplikasi Anda sekarang.',
          type: 'update'
        },
        info: {
          title: 'Informasi Layanan Koperasi GAS',
          body: 'Layanan transaksi tabungan dan angsuran pinjaman tetap berjalan normal setiap hari. Hubungi admin apabila membutuhkan bantuan.',
          type: 'info'
        }
      };

      document.querySelectorAll('.tpl-chip').forEach(function(btn){
        btn.addEventListener('click', function(){
          var tpl = templates[this.getAttribute('data-tpl')];
          if (!tpl) return;
          titleEl.value = tpl.title;
          bodyEl.value  = tpl.body;
          typeEl.value  = tpl.type;
          updatePreview();
          titleEl.focus();
        });
      });

      // Kirim Notifikasi dengan Konfirmasi Aman
      var btnKirim = document.getElementById('btnKirim');
      if (btnKirim) {
        btnKirim.addEventListener('click', async function(){
          var title = titleEl.value.trim();
          var body  = bodyEl.value.trim();
          var type  = typeEl.value;

          if (!title || !body) {
            if (typeof showAdminInfoDialog === 'function') {
              showAdminInfoDialog({ title: 'Data Belum Lengkap', message: 'Judul notifikasi dan isi pesan wajib diisi terlebih dahulu.' });
            }
            return;
          }

          var confirmed = (typeof showAdminConfirmationDialog === 'function')
            ? await showAdminConfirmationDialog({
                title: 'Konfirmasi Kirim Notifikasi',
                message: 'Notifikasi "' + title + '" akan dikirimkan ke seluruh pengguna aplikasi Koperasi GAS. Lanjutkan pengiriman?',
                confirmText: 'Ya, Kirim Sekarang',
                cancelText: 'Batal',
                confirmButtonClass: 'btn-warning'
              })
            : true;

          if (!confirmed) return;

          btnKirim.disabled = true;
          btnKirim.innerHTML = '<span class="spinner-border spinner-border-sm"></span><span>Mengirim...</span>';

          fetch('../../../api/admin/send_notification.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ title: title, body: body, type: type })
          })
          .then(function(res){ return res.json(); })
          .then(function(data){
            btnKirim.disabled = false;
            btnKirim.innerHTML = '<i class="fe fe-send"></i><span>Kirim ke Semua User</span>';
            if (data && data.status) {
              titleEl.value = '';
              bodyEl.value  = '';
              updatePreview();
              if (typeof showAdminInfoDialog === 'function') {
                showAdminInfoDialog({ title: 'Berhasil Dikirim', message: 'Notifikasi sistem berhasil dikirimkan ke semua pengguna.' }).then(function(){
                  window.location.reload();
                });
              } else {
                window.location.reload();
              }
            } else {
              if (typeof showAdminInfoDialog === 'function') {
                showAdminInfoDialog({ title: 'Gagal Mengirim', message: (data && data.message) ? data.message : 'Gagal mengirim notifikasi.' });
              }
            }
          })
          .catch(function(){
            btnKirim.disabled = false;
            btnKirim.innerHTML = '<i class="fe fe-send"></i><span>Kirim ke Semua User</span>';
            if (typeof showAdminInfoDialog === 'function') {
              showAdminInfoDialog({ title: 'Gangguan Koneksi', message: 'Terjadi kesalahan saat menghubungi server.' });
            }
          });
        });
      }

      // Live Smooth AJAX Search, Filter Tabs & Pagination Riwayat Notifikasi
      var searchInput = document.getElementById('nfSearchInput');
      var searchIcon = document.getElementById('nfSearchIcon');
      var searchSpinner = document.getElementById('nfSearchSpinner');
      var activeFetchCtrl = null;
      var searchTimer = null;

      function setSearchingState(isLoading) {
        var tbody = document.getElementById('nfTableBody');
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

      function fetchAndSwapHistory(targetUrl, pushState) {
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

          var newBody = doc.getElementById('nfTableBody');
          var curBody = document.getElementById('nfTableBody');
          if (newBody && curBody) curBody.innerHTML = newBody.innerHTML;

          var newFooter = doc.getElementById('nfPaginationFooter');
          var curFooter = document.getElementById('nfPaginationFooter');
          if (newFooter && curFooter) curFooter.innerHTML = newFooter.innerHTML;

          var newTabs = doc.getElementById('nfTypeTabs');
          var curTabs = document.getElementById('nfTypeTabs');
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
            fetchAndSwapHistory(url.toString(), true);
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
            fetchAndSwapHistory(url.toString(), true);
          }
        });
      }

      $(document).on('click', '#nfTypeTabs a.status-tab-btn, #nfPaginationFooter a.page-link', function(e) {
        var href = $(this).attr('href');
        if (!href || $(this).closest('.page-item').hasClass('disabled')) return;
        e.preventDefault();
        var url = new URL(href, window.location.href);
        fetchAndSwapHistory(url.toString(), true);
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
    })();
    </script>

  </body>
</html>
