<!DOCTYPE html>
<html lang="id" data-bs-theme="auto">
<?php 
// Simpanan Wajib - Enterprise Monitoring Dashboard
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
<body>
<?php include "../dashboard/icon.php"; ?>
<?php include "../dashboard/header.php"; ?>

<div class="container-fluid">
  <div class="row">
    <?php include "../dashboard/menu.php"; ?>

    <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 py-4" style="background:#F8F9FA; min-height:100vh;">
      
      <style>
        /* Modern Enterprise Dashboard Tokens */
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

        /* KPI Stat Cards */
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

        /* Table Styling */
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
          font-size: 11.5px;
          font-weight: 600;
          text-transform: uppercase;
          letter-spacing: 0.5px;
          padding: 12px 16px;
          border-bottom: 1px solid #EAECF0;
          white-space: nowrap;
        }
        .tbl-enterprise tbody td {
          padding: 12px 16px;
          vertical-align: middle;
          border-bottom: 1px solid #F2F4F7;
          color: #101828;
        }
        .tbl-enterprise tbody tr:hover td {
          background-color: #FAFAFB;
        }
        .tbl-enterprise tbody tr:last-child td {
          border-bottom: none;
        }

        /* Avatar Inisial */
        .avatar-initial {
          width: 34px;
          height: 34px;
          border-radius: 50%;
          display: inline-flex;
          align-items: center;
          justify-content: center;
          font-weight: 700;
          font-size: 13px;
          flex-shrink: 0;
        }

        /* Badges */
        .badge-status-pill {
          display: inline-flex;
          align-items: center;
          gap: 6px;
          padding: 4px 10px;
          border-radius: 999px;
          font-size: 12px;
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

        /* Form elements */
        .form-control-enterprise, .form-select-enterprise {
          border: 1px solid #D0D5DD;
          border-radius: 8px;
          font-size: 13px;
          padding: 7px 12px;
          color: #101828;
          background-color: #FFFFFF;
          box-shadow: 0 1px 2px rgba(16,24,40,0.05);
          transition: all 0.15s ease;
        }
        .form-control-enterprise:focus, .form-select-enterprise:focus {
          border-color: #FF5F0A;
          box-shadow: 0 0 0 3px rgba(255, 95, 10, 0.15);
          outline: none;
        }

        .btn-brand {
          background: #FF5F0A;
          color: #FFFFFF;
          border: 1px solid #FF5F0A;
          font-weight: 600;
          font-size: 13px;
          border-radius: 8px;
          padding: 7px 16px;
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
          font-size: 13px;
          border-radius: 8px;
          padding: 7px 14px;
          display: inline-flex;
          align-items: center;
          gap: 6px;
          box-shadow: 0 1px 2px rgba(16,24,40,0.05);
          transition: all 0.15s ease;
        }
        .btn-white:hover {
          background: #F9FAFB;
          color: #1D2939;
        }
      </style>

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
          <button type="button" id="btnRefreshMain" class="btn btn-white btn-sm shadow-none">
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

        <!-- MAIN TABLE CARD -->
        <div class="sw-table-card">
          
          <!-- TOOLBAR: FILTER & SEARCH -->
          <div class="p-3 border-bottom" style="border-color:#EAECF0 !important; background:#FFFFFF;">
            <div class="row g-2 align-items-center">
              
              <!-- Search -->
              <div class="col-12 col-md-4">
                <div class="input-group input-group-sm">
                  <span class="input-group-text bg-white border-end-0" style="border-color:#D0D5DD; border-radius:8px 0 0 8px;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none" stroke="#667085" stroke-width="2" viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                  </span>
                  <input type="text" id="filterKeyword" class="form-control form-control-enterprise border-start-0" placeholder="Cari nama anggota atau nomor HP..." style="border-radius:0 8px 8px 0;" autocomplete="off">
                </div>
              </div>

              <!-- Status Filter -->
              <div class="col-6 col-md-2">
                <select id="filterStatus" class="form-select form-select-enterprise form-select-sm">
                  <option value="all">Semua Status</option>
                  <option value="sudah_bayar">Sudah Bayar</option>
                  <option value="menunggu_persetujuan">Menunggu Persetujuan</option>
                  <option value="belum_bayar">Belum Bayar</option>
                </select>
              </div>

              <!-- Bulan Filter -->
              <div class="col-6 col-md-2">
                <select id="filterBulan" class="form-select form-select-enterprise form-select-sm"></select>
              </div>

              <!-- Tahun Filter -->
              <div class="col-6 col-md-2">
                <input id="filterTahun" type="number" min="2020" max="2100" class="form-control form-control-enterprise form-control-sm" placeholder="Tahun">
              </div>

              <!-- Terapkan Button -->
              <div class="col-6 col-md-2">
                <button id="btnLoad" class="btn btn-brand btn-sm w-100 justify-content-center shadow-none">
                  <i class="fe fe-filter" style="font-size:13px;"></i> Terapkan
                </button>
              </div>

            </div>

            <!-- Meta info bar -->
            <div class="d-flex align-items-center justify-content-between mt-2 pt-2 border-top flex-wrap gap-2" style="border-color:#F2F4F7 !important; font-size:12px;">
              <div class="text-muted d-flex align-items-center gap-2">
                <i class="fe fe-info" style="color:#FF5F0A;"></i>
                <span id="metaInfo" style="font-weight:500;">Memuat periode...</span>
              </div>
              <div class="text-muted">
                Nominal Iuran Wajib: <strong style="color:#101828;">Rp 15.000 / bulan</strong>
              </div>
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

        <!-- MAIN REMINDER CARD -->
        <div class="sw-table-card">
          
          <!-- TOOLBAR -->
          <div class="p-3 border-bottom" style="border-color:#EAECF0 !important; background:#FFFFFF;">
            <div class="row g-2 align-items-center">
              
              <!-- Search -->
              <div class="col-12 col-md-4">
                <div class="input-group input-group-sm">
                  <span class="input-group-text bg-white border-end-0" style="border-color:#D0D5DD; border-radius:8px 0 0 8px;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none" stroke="#667085" stroke-width="2" viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                  </span>
                  <input type="text" id="rmFilterKeyword" class="form-control form-control-enterprise border-start-0" placeholder="Cari nama anggota atau nomor HP..." style="border-radius:0 8px 8px 0;" autocomplete="off">
                </div>
              </div>

              <!-- Tanggal Filter -->
              <div class="col-6 col-md-2">
                <input type="date" id="rmFilterTanggal" class="form-control form-control-enterprise form-control-sm">
              </div>

              <!-- Tipe Filter -->
              <div class="col-6 col-md-2">
                <select id="rmFilterTipe" class="form-select form-select-enterprise form-select-sm">
                  <option value="all">Semua Tipe</option>
                  <option value="h3_reminder">Pengingat H-3</option>
                  <option value="h1_reminder">Pengingat H-1</option>
                </select>
              </div>

              <!-- Button Filter -->
              <div class="col-6 col-md-2">
                <button id="rmBtnLoad" class="btn btn-brand btn-sm w-100 justify-content-center shadow-none">
                  <i class="fe fe-filter" style="font-size:13px;"></i> Terapkan
                </button>
              </div>

              <!-- Quick action Hari Ini & Semua -->
              <div class="col-6 col-md-2 d-flex gap-1">
                <button id="rmBtnToday" class="btn btn-white btn-sm flex-grow-1 justify-content-center shadow-none" style="padding:7px 6px;">
                  Hari Ini
                </button>
                <button id="rmBtnReset" class="btn btn-white btn-sm flex-grow-1 justify-content-center shadow-none" style="padding:7px 6px;">
                  Semua
                </button>
              </div>

            </div>

            <!-- Meta info bar -->
            <div class="d-flex align-items-center justify-content-between mt-2 pt-2 border-top flex-wrap gap-2" style="border-color:#F2F4F7 !important; font-size:12px;">
              <div class="text-muted d-flex align-items-center gap-2">
                <i class="fe fe-bell" style="color:#FF5F0A;"></i>
                <span id="rmMetaInfo" style="font-weight:500;">Memuat log reminder...</span>
              </div>
            </div>

          </div>

          <!-- TABLE -->
          <div class="table-responsive m-0">
            <table class="tbl-enterprise">
              <thead>
                <tr>
                  <th style="width:50px;" class="text-center">No</th>
                  <th style="width:260px;">Nama Anggota</th>
                  <th style="width:120px;" class="text-center">Tipe Pengingat</th>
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

  // Generator Avatar Inisial
  function getAvatarInitials(name) {
    const clean = String(name || '').trim();
    if (!clean) return 'A';
    const parts = clean.split(/\s+/);
    if (parts.length >= 2) {
      return (parts[0][0] + parts[1][0]).toUpperCase();
    }
    return clean.substr(0, 2).toUpperCase();
  }

  // Palet Avatar Random Konsisten
  const avatarColors = [
    { bg: '#FFF0E6', text: '#FF5F0A', border: '#FFD6BA' }, // Orange GAS
    { bg: '#EFF8FF', text: '#175CD3', border: '#B2DDFF' }, // Blue
    { bg: '#ECFDF3', text: '#027A48', border: '#A6F4C5' }, // Green
    { bg: '#FDF2FA', text: '#C11574', border: '#FCCEEE' }, // Pink
    { bg: '#F8F9FC', text: '#3E4784', border: '#D5D9EB' }, // Indigo
  ];
  function getAvatarColor(name) {
    let hash = 0;
    for (let i = 0; i < name.length; i++) {
      hash = name.charCodeAt(i) + ((hash << 5) - hash);
    }
    return avatarColors[Math.abs(hash) % avatarColors.length];
  }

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
  const tbodyWajib    = document.getElementById('tbodyWajib');
  const filterStatus  = document.getElementById('filterStatus');
  const filterKeyword = document.getElementById('filterKeyword');
  const filterBulan   = document.getElementById('filterBulan');
  const filterTahun   = document.getElementById('filterTahun');
  const metaInfo      = document.getElementById('metaInfo');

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
      status: filterStatus.value, 
      q: filterKeyword.value || '',
      bulan: filterBulan.value, 
      tahun: filterTahun.value, 
      limit: '1000',
    });

    try {
      const res  = await fetch('list.php?' + params, { credentials: 'same-origin' });
      const json = await res.json();
      
      if (!json.success) {
        metaInfo.textContent = json.message || 'Gagal memuat data';
        tbodyWajib.innerHTML = `<tr><td colspan="7" class="text-center text-muted py-5">
          <i class="fe fe-alert-circle d-block mb-2" style="font-size:24px; color:#F04438;"></i>
          <span>${esc(json.message || 'Tidak ada data ditemukan')}</span>
        </td></tr>`;
        return;
      }

      const s = json.summary || {};
      document.getElementById('kpiTotal').textContent = Number(s.total_anggota || 0).toLocaleString('id-ID');
      document.getElementById('kpiPaid').textContent  = Number(s.sudah_bayar || 0).toLocaleString('id-ID');
      document.getElementById('kpiBelum').textContent = Number(s.belum_bayar || 0).toLocaleString('id-ID');
      
      const meta = json.meta || {};
      metaInfo.textContent = `Periode: ${meta.periode || '-'} • Aturan Jatuh Tempo: ${meta.due_policy || 'Tanggal daftar + 1 bulan'}`;
      
      const rows = json.data || [];
      if (!rows.length) {
        tbodyWajib.innerHTML = `<tr><td colspan="7" class="text-center text-muted py-5">
          <i class="fe fe-inbox d-block mb-2" style="font-size:26px; color:#98A2B3;"></i>
          <span>Tidak ada data anggota untuk filter yang dipilih.</span>
        </td></tr>`;
        return;
      }

      tbodyWajib.innerHTML = rows.map((row, idx) => {
        const name = row.nama_lengkap || 'Anggota';
        const initials = getAvatarInitials(name);
        const col = getAvatarColor(name);
        const phone = row.no_hp ? esc(row.no_hp) : '-';
        const phoneClean = String(row.no_hp || '').replace(/\D/g, '');
        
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
          <td class="text-center text-muted" style="font-size:12px;">${idx + 1}</td>
          <td>
            <div class="d-flex align-items-center gap-2.5">
              <div class="avatar-initial" style="background:${col.bg}; color:${col.text}; border:1px solid ${col.border};">
                ${initials}
              </div>
              <div>
                <div style="font-weight:600; color:#101828; font-size:13px;">${esc(name)}</div>
                <div style="font-size:11.5px; color:#667085;">
                  <i class="fe fe-phone me-1" style="font-size:10px;"></i>${phone}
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
      metaInfo.textContent = 'Terjadi kesalahan sistem';
      tbodyWajib.innerHTML = `<tr><td colspan="7" class="text-center text-muted py-5">
        <i class="fe fe-alert-triangle d-block mb-2 text-danger" style="font-size:26px;"></i>
        <span>Gagal memuat data simpanan wajib. Silakan coba lagi.</span>
      </td></tr>`;
    }
  }

  document.getElementById('btnLoad').addEventListener('click', loadPembayaran);
  document.getElementById('btnRefreshMain').addEventListener('click', () => {
    if (document.getElementById('pane-pembayaran').style.display !== 'none') {
      loadPembayaran();
    } else {
      loadReminder();
    }
  });

  filterKeyword.addEventListener('keydown', e => { 
    if (e.key === 'Enter') { e.preventDefault(); loadPembayaran(); } 
  });
  filterStatus.addEventListener('change', loadPembayaran);
  filterBulan.addEventListener('change', loadPembayaran);
  filterTahun.addEventListener('change', loadPembayaran);

  /* ================================================================
     TAB 2 — REMINDER
     ================================================================ */
  const tbodyReminder   = document.getElementById('tbodyReminder');
  const rmFilterTanggal = document.getElementById('rmFilterTanggal');
  const rmFilterTipe    = document.getElementById('rmFilterTipe');
  const rmFilterKeyword = document.getElementById('rmFilterKeyword');
  const rmMetaInfo      = document.getElementById('rmMetaInfo');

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
        rmMetaInfo.textContent = json.message || 'Gagal memuat log reminder';
        tbodyReminder.innerHTML = `<tr><td colspan="6" class="text-center text-muted py-5">
          <i class="fe fe-alert-circle d-block mb-2" style="font-size:24px; color:#F04438;"></i>
          <span>${esc(json.message || 'Tidak ada data')}</span>
        </td></tr>`;
        return;
      }

      const data = json.data || [];
      document.getElementById('rmKpiTotal').textContent    = Number(data.length).toLocaleString('id-ID');
      document.getElementById('rmKpiH3').textContent       = Number(data.filter(r => r.type === 'h3_reminder').length).toLocaleString('id-ID');
      document.getElementById('rmKpiH1').textContent       = Number(data.filter(r => r.type === 'h1_reminder').length).toLocaleString('id-ID');
      document.getElementById('rmKpiBerhasil').textContent = Number(data.filter(r => String(r.message).toLowerCase().includes('success')).length).toLocaleString('id-ID');
      
      const tglStr = rmFilterTanggal.value ? ` • Tanggal: ${rmFilterTanggal.value}` : '';
      rmMetaInfo.textContent = `Menampilkan ${data.length} riwayat pengiriman notifikasi${tglStr}`;

      if (!data.length) {
        tbodyReminder.innerHTML = `<tr><td colspan="6" class="text-center text-muted py-5">
          <i class="fe fe-inbox d-block mb-2" style="font-size:26px; color:#98A2B3;"></i>
          <span>Tidak ada riwayat pengingat yang ditemukan.</span>
        </td></tr>`;
        return;
      }

      tbodyReminder.innerHTML = data.map((row, idx) => {
        const name = row.nama_lengkap || ('User #' + (row.user_id || '-'));
        const initials = getAvatarInitials(name);
        const col = getAvatarColor(name);
        const phone = row.no_hp ? esc(row.no_hp) : '-';

        const tipeBadge = row.type === 'h3_reminder'
          ? '<span class="badge-status-pill badge-pill-warning"><span class="dot"></span> H-3</span>'
          : '<span class="badge-status-pill badge-pill-danger"><span class="dot"></span> H-1</span>';

        const isSuccess = String(row.message).toLowerCase().includes('success');
        const fcmBadge = isSuccess
          ? '<span class="badge-status-pill badge-pill-success"><span class="dot"></span> Berhasil</span>'
          : '<span class="badge-status-pill badge-pill-danger"><span class="dot"></span> Gagal</span>';

        return `<tr>
          <td class="text-center text-muted" style="font-size:12px;">${idx + 1}</td>
          <td>
            <div class="d-flex align-items-center gap-2.5">
              <div class="avatar-initial" style="background:${col.bg}; color:${col.text}; border:1px solid ${col.border};">
                ${initials}
              </div>
              <div>
                <div style="font-weight:600; color:#101828; font-size:13px;">${esc(name)}</div>
                <div style="font-size:11.5px; color:#667085;">
                  <i class="fe fe-phone me-1" style="font-size:10px;"></i>${phone}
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

    } catch (e) {
      rmMetaInfo.textContent = 'Terjadi kesalahan sistem';
      tbodyReminder.innerHTML = `<tr><td colspan="6" class="text-center text-muted py-5">
        <i class="fe fe-alert-triangle d-block mb-2 text-danger" style="font-size:26px;"></i>
        <span>Gagal memuat log reminder. Silakan coba lagi.</span>
      </td></tr>`;
    }
  }

  document.getElementById('rmBtnLoad').addEventListener('click', loadReminder);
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
  rmFilterKeyword.addEventListener('keydown', e => { 
    if (e.key === 'Enter') { e.preventDefault(); loadReminder(); } 
  });
  rmFilterTipe.addEventListener('change', loadReminder);
  rmFilterTanggal.addEventListener('change', loadReminder);

  /* ---- Init ---- */
  fillBulanSelect();
  loadPembayaran();
  rmFilterTanggal.value = todayStr();

})();
</script>
</body>
</html>