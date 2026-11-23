<?php
// admin approval page for user activations (Pengajuan Aktivasi)
// Redesigned to be 100% consistent with approval_users.php (Semua Pengguna)
include "../dashboard/head.php";
include "../dashboard/icon.php";
include "../dashboard/header.php";

// Load config safely using realpath() candidates
$configCandidates = [
    realpath(__DIR__ . '/../koneksi/config.php'),
    realpath(__DIR__ . '/../../koneksi/config.php'),
    realpath(dirname(__DIR__, 2) . '/koneksi/config.php')
];
$cfgOk = false;
foreach ($configCandidates as $c) {
    if ($c && file_exists($c)) { require_once $c; $cfgOk = true; break; }
}
if (!$cfgOk) {
    http_response_code(500);
    echo 'Server config not found.';
    exit();
}

// Format Tanggal Hari Ini Bahasa Indonesia (Identik approval_users.php)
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

// ── SUMMARY STATS UNTUK KPIS ────────────────────────────────────────────────
$statPending  = 0;
$statHariIni  = 0;
$statApproved = 0;

if (isset($con)) {
    try {
        $q1 = $con->query("SELECT COUNT(*) AS total FROM pengguna WHERE LOWER(status_akun) = 'pending'");
        if ($q1 && $r = $q1->fetch_assoc()) $statPending = intval($r['total']);

        $q2 = $con->query("SELECT COUNT(*) AS total FROM pengguna WHERE DATE(created_at) = CURDATE()");
        if ($q2 && $r = $q2->fetch_assoc()) $statHariIni = intval($r['total']);

        $q3 = $con->query("SELECT COUNT(*) AS total FROM pengguna WHERE LOWER(status_akun) IN ('approved','aktif')");
        if ($q3 && $r = $q3->fetch_assoc()) $statApproved = intval($r['total']);
    } catch (Throwable $e) {}
}
?>

<div class="container-fluid">
  <div class="row">
    <?php include "../dashboard/menu.php"; ?>

    <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 pt-3 pb-5">

      <!-- TOP WELCOME BAR (IDENTIK DENGAN SEMUA PENGGUNA) -->
      <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pb-3 mb-4 border-bottom" style="border-color:#EAECF0 !important;">
        <div>
          <h3 class="mb-1" style="font-weight:700; color:#101828; font-size:22px; letter-spacing:-0.4px;">
            Pengajuan Aktivasi
          </h3>
          <div class="d-flex align-items-center gap-2 flex-wrap" style="font-size:13px; color:#475467;">
            <span style="font-weight:600; color:#344054;"><?php echo $tanggalIndonesia; ?></span>
            <span style="color:#D0D5DD;">&bull;</span>
            <span>Antrean validasi dokumen KYC dan persetujuan aktivasi anggota baru Koperasi GAS</span>
          </div>
        </div>
        <div class="btn-toolbar mb-2 mb-md-0 d-flex gap-2">
          <button type="button" id="btnRefreshQueue" class="btn btn-sm d-flex align-items-center shadow-none" 
                  style="gap:6px !important; border-radius:8px; font-weight:600; font-size:12.5px; padding:7px 14px; background:#FFFFFF; border:1px solid #D0D5DD; color:#344054;">
            <i class="fe fe-rotate-cw" style="font-size:13px;"></i> Refresh Data
          </button>
        </div>
      </div>

      <!-- MINI KPI SUMMARY CARDS (PERSIS 3 CARD SESUAI SEMUA PENGGUNA) -->
      <div class="row g-3 mb-4">
        
        <!-- Card 1: Menunggu Verifikasi (Highlight Orange) -->
        <div class="col-12 col-md-4">
          <div class="card h-100 p-3" 
               style="background:linear-gradient(135deg, #FFFFFF 0%, #FFF9F5 100%); border:1.5px solid #FFD6BA; border-left:4px solid #FF5F0A !important; border-radius:12px; box-shadow:0 2px 8px rgba(255, 95, 10, 0.06);">
            <div class="d-flex align-items-center justify-content-between">
              <span style="font-size:12px; font-weight:700; color:#344054; text-transform:uppercase; letter-spacing:0.5px;">
                Menunggu Verifikasi
              </span>
              <div style="width:34px; height:34px; border-radius:9px; background:#FFF0E6; color:#EA580C; border:1px solid #FFD6BA; display:flex; align-items:center; justify-content:center; font-size:13.5px;">
                <i class="fa-solid fa-clock"></i>
              </div>
            </div>
            <div class="mt-2">
              <h3 style="font-size:1.75rem; font-weight:700; color:#101828; margin:0;" id="statPendingCount">
                <?php echo number_format($statPending, 0, ',', '.'); ?>
              </h3>
              <span style="font-size:11.5px; color:#EA580C; font-weight:500;">
                <span style="width:6px; height:6px; border-radius:50%; background:#FF5F0A; display:inline-block;"></span> Perlu ditinjau admin
              </span>
            </div>
          </div>
        </div>

        <!-- Card 2: Pendaftaran Hari Ini -->
        <div class="col-12 col-md-4">
          <div class="card h-100 p-3" 
               style="background:#FFFFFF; border:1px solid #EAECF0; border-radius:12px; box-shadow:0 1px 3px rgba(16,24,40,0.04);">
            <div class="d-flex align-items-center justify-content-between">
              <span style="font-size:12px; font-weight:600; color:#475467; text-transform:uppercase; letter-spacing:0.5px;">
                Pendaftaran Hari Ini
              </span>
              <div style="width:34px; height:34px; border-radius:9px; background:#EFF8FF; color:#175CD3; border:1px solid #B2DDFF; display:flex; align-items:center; justify-content:center; font-size:13.5px;">
                <i class="fa-solid fa-user-plus"></i>
              </div>
            </div>
            <div class="mt-2">
              <h3 style="font-size:1.75rem; font-weight:700; color:#101828; margin:0;">
                <?php echo number_format($statHariIni, 0, ',', '.'); ?>
              </h3>
              <span style="font-size:11.5px; color:#667085;">Pendaftar baru hari ini</span>
            </div>
          </div>
        </div>

        <!-- Card 3: Total Disetujui -->
        <div class="col-12 col-md-4">
          <div class="card h-100 p-3" 
               style="background:#FFFFFF; border:1px solid #EAECF0; border-radius:12px; box-shadow:0 1px 3px rgba(16,24,40,0.04);">
            <div class="d-flex align-items-center justify-content-between">
              <span style="font-size:12px; font-weight:600; color:#475467; text-transform:uppercase; letter-spacing:0.5px;">
                Total Disetujui
              </span>
              <div style="width:34px; height:34px; border-radius:9px; background:#ECFDF3; color:#027A48; border:1px solid #A6F4C5; display:flex; align-items:center; justify-content:center; font-size:13.5px;">
                <i class="fa-solid fa-user-check"></i>
              </div>
            </div>
            <div class="mt-2">
              <h3 style="font-size:1.75rem; font-weight:700; color:#101828; margin:0;">
                <?php echo number_format($statApproved, 0, ',', '.'); ?>
              </h3>
              <span style="font-size:11.5px; color:#027A48; font-weight:500;">
                <span style="width:6px; height:6px; border-radius:50%; background:#12B76A; display:inline-block;"></span> Akun aktif &amp; terverifikasi
              </span>
            </div>
          </div>
        </div>

      </div>

      <!-- MAIN DATA CARD (PERSIS DENGAN SEMUA PENGGUNA) -->
      <div class="card" style="border:1px solid #EAECF0; border-radius:14px; box-shadow:0 1px 3px rgba(16,24,40,0.04); overflow:hidden;">
        
        <!-- TOOLBAR: Judul Antrean + Search -->
        <div class="d-flex justify-content-between align-items-center p-3 border-bottom flex-wrap gap-3" style="border-color:#EAECF0 !important; background:#FFFFFF;">
          
          <div class="d-flex align-items-center gap-2">
            <span style="font-weight:700; font-size:15px; color:#101828;">Antrean Calon Anggota</span>
            <span class="badge" id="tableRecordBadge" style="background:#FFF0E6; color:#EA580C; border:1px solid #FFD6BA; font-size:12px; font-weight:600; border-radius:6px; padding:3px 8px;">
              <?= $statPending ?> Permohonan
            </span>
          </div>

          <!-- Search Bar (Identik approval_users.php) -->
          <div class="search-wrapper" style="width:300px;">
            <div class="input-group input-group-sm">
              <span class="input-group-text bg-white border-end-0" style="border-color:#D0D5DD; border-radius:8px 0 0 8px;">
                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none" stroke="#667085" stroke-width="2" viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
              </span>
              <input type="text" id="customSearchInput" class="form-control border-start-0" placeholder="Cari nama atau nomor HP..." style="border-color:#D0D5DD; border-radius:0 8px 8px 0; font-size:12.5px; box-shadow:none;" autocomplete="off">
            </div>
          </div>

        </div>

        <!-- TABLE -->
        <div class="table-responsive m-0">
          <table class="table align-middle mb-0 w-100" id="user_data" style="table-layout:fixed; width:100%;">
            <thead>
              <tr style="background:#F9FAFB; border-bottom:1px solid #EAECF0;">
                <th class="text-center" style="width:5%; font-size:12px; font-weight:600; color:#475467; text-transform:uppercase; letter-spacing:0.5px; padding:12px 6px;">No</th>
                <th style="width:47%; font-size:12px; font-weight:600; color:#475467; text-transform:uppercase; letter-spacing:0.5px; padding:12px 14px;">Nama Anggota</th>
                <th class="text-center" style="width:16%; font-size:12px; font-weight:600; color:#475467; text-transform:uppercase; letter-spacing:0.5px; padding:12px 6px;">Nomor HP</th>
                <th class="text-center" style="width:13%; font-size:12px; font-weight:600; color:#475467; text-transform:uppercase; letter-spacing:0.5px; padding:12px 6px;">Berkas KYC</th>
                <th class="text-center" style="width:12%; font-size:12px; font-weight:600; color:#475467; text-transform:uppercase; letter-spacing:0.5px; padding:12px 6px;">Status</th>
                <th class="text-center" style="width:7%; font-size:12px; font-weight:600; color:#475467; text-transform:uppercase; letter-spacing:0.5px; padding:12px 6px;">Aksi</th>
              </tr>
            </thead>
            <tbody></tbody>
          </table>
        </div>

        <!-- FOOTER: Info & Pagination Identik approval_users.php -->
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 p-3 border-top" style="border-color:#EAECF0 !important; background:#FFFFFF;">
          <div id="customTableInfo" style="font-size:13px; color:#475467; font-weight:500;">
            Menampilkan antrean calon anggota
          </div>
          <div id="customPaginationWrapper"></div>
        </div>

      </div>

      <!-- ========================================================================= -->
      <!-- MODAL 1: EXECUTIVE SPLIT-SCREEN KYC REVIEW MODAL                          -->
      <!-- ========================================================================= -->
      <div class="modal fade" id="kyc_review_modal" tabindex="-1" aria-labelledby="kycReviewModalLabel" aria-hidden="true" data-bs-backdrop="static">
        <div class="modal-dialog modal-dialog-centered modal-xl">
          <div class="modal-content border-0 shadow-lg" style="border-radius: 16px; overflow: hidden;">
            
            <!-- Modal Header -->
            <div class="modal-header px-4 py-3 border-bottom bg-white" style="border-color: #eaecf0 !important;">
              <div class="d-flex align-items-center gap-3">
                <div style="width: 42px; height: 42px; border-radius: 10px; background: #fff4ed; color: #ff5f0a; display: flex; align-items: center; justify-content: center; font-size: 1.2rem; border: 1px solid #ffd6ba;">
                  <i class="fe fe-shield"></i>
                </div>
                <div>
                  <h5 class="modal-title fw-bold text-dark mb-0" id="kycReviewModalLabel" style="font-size: 1.05rem;">Verifikasi Berkas Identitas (KYC)</h5>
                  <div class="text-muted" style="font-size: 0.82rem;" id="kycModalSubTitle">Memuat data calon anggota...</div>
                </div>
              </div>
              <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <!-- Modal Body (Split-View Grid) -->
            <div class="modal-body p-4 bg-light" style="max-height: calc(85vh - 120px); overflow-y: auto;">
              
              <!-- Loading Spinner -->
              <div id="kycModalLoading" class="text-center py-5">
                <div class="spinner-border" role="status" style="width: 2.5rem; height: 2.5rem; color: #ff5f0a !important;">
                  <span class="visually-hidden">Memuat data...</span>
                </div>
                <div class="text-muted mt-2" style="font-size: 0.88rem;">Mengambil berkas dan data pendaftaran pengguna...</div>
              </div>

              <!-- Content Container -->
              <div id="kycModalContent" class="row g-4" style="display: none;">
                
                <!-- SISI KIRI: DATA PERSONAL -->
                <div class="col-lg-5">
                  <div class="card border-0 shadow-sm h-100" style="border-radius: 12px; background: #ffffff; border: 1px solid #eaecf0 !important;">
                    <div class="card-body p-4">
                      
                      <!-- Avatar & Nama -->
                      <div class="d-flex align-items-center gap-3 pb-3 mb-3 border-bottom" style="border-color: #f2f4f7 !important;">
                        <div id="kycUserAvatar" style="width: 50px; height: 50px; border-radius: 50%; background: #fff4ed; color: #ff5f0a; font-weight: 700; font-size: 1.25rem; display: flex; align-items: center; justify-content: center; border: 1.5px solid #ffd6ba;">
                          U
                        </div>
                        <div class="min-w-0">
                          <h6 class="fw-bold text-dark mb-1 text-truncate" id="kycModalNama" style="font-size: 15px;">-</h6>
                          <div class="d-flex align-items-center gap-2">
                            <span class="d-inline-flex align-items-center" style="background:#FFF9EB; color:#B54708; border:1px solid #FEDF89; font-size:11px; font-weight:600; padding:2px 8px; border-radius:10px; gap: 5px !important;">
                              <span style="width:5px; height:5px; border-radius:50%; background:#F79009; display:inline-block;"></span>
                              <span>Menunggu Aktivasi</span>
                            </span>
                            <span class="text-muted" style="font-size: 11.5px;" id="kycModalIdTag">#USR-0</span>
                          </div>
                        </div>
                      </div>

                      <!-- Detail Info -->
                      <div class="mb-3">
                        <label class="text-muted mb-1" style="font-size: 11.5px; font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px;">Nomor Handphone</label>
                        <div class="d-flex align-items-center justify-content-between">
                          <span class="fw-semibold text-dark" id="kycModalNoHp" style="font-size: 13.5px;">-</span>
                          <a href="#" target="_blank" id="kycModalWaBtn" class="btn btn-sm btn-outline-success py-1 px-2" style="font-size: 11.5px; border-radius: 6px;">
                            <i class="fe fe-message-circle me-1"></i> WhatsApp
                          </a>
                        </div>
                      </div>

                      <div class="mb-3">
                        <label class="text-muted mb-1" style="font-size: 11.5px; font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px;">Tanggal Lahir &amp; Usia</label>
                        <div class="d-flex align-items-center gap-2">
                          <span class="fw-semibold text-dark" id="kycModalTglLahir" style="font-size: 13.5px;">-</span>
                          <span class="badge bg-light text-dark border px-2 py-1" id="kycModalUsia" style="font-size: 11.5px; font-weight: 600;">-</span>
                        </div>
                      </div>

                      <div class="mb-3">
                        <label class="text-muted mb-1" style="font-size: 11.5px; font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px;">Alamat Domisili Lengkap</label>
                        <div class="text-dark bg-light p-2 rounded-2" id="kycModalAlamat" style="font-size: 12.5px; line-height: 1.45; border: 1px solid #eaecf0;">
                          -
                        </div>
                      </div>

                      <div>
                        <label class="text-muted mb-1" style="font-size: 11.5px; font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px;">Waktu Pendaftaran</label>
                        <div class="text-dark fw-semibold" id="kycModalWaktuDaftar" style="font-size: 13px;">
                          -
                        </div>
                      </div>

                    </div>
                  </div>
                </div>

                <!-- SISI KANAN: INSPEKSI BERKAS (SIDE-BY-SIDE KTP & SELFIE) -->
                <div class="col-lg-7">
                  <div class="card border-0 shadow-sm h-100" style="border-radius: 12px; background: #ffffff; border: 1px solid #eaecf0 !important;">
                    <div class="card-body p-4">
                      
                      <div class="d-flex align-items-center justify-content-between pb-3 mb-3 border-bottom" style="border-color: #f2f4f7 !important;">
                        <div>
                          <h6 class="fw-bold text-dark mb-0" style="font-size: 14px;">Inspeksi Dokumen Identitas</h6>
                          <p class="text-muted mb-0" style="font-size: 12px;">Bandingkan kecocokan wajah selfie dengan foto pada fisik KTP.</p>
                        </div>
                        <span class="badge" style="background:#EFF8FF; color:#175CD3; border:1px solid #B2DDFF; font-size:11px;">
                          <i class="fe fe-info me-1"></i> Klik untuk perbesar
                        </span>
                      </div>

                      <div class="row g-3">
                        
                        <!-- KARTU FOTO KTP -->
                        <div class="col-md-6">
                          <div class="kyc-doc-card">
                            <div class="kyc-doc-header">
                              <span class="fw-semibold text-dark" style="font-size: 12.5px;">
                                <i class="fe fe-credit-card me-1 text-primary"></i> Foto KTP Asli
                              </span>
                              <span class="badge" id="badgeKtpStatus">Memeriksa</span>
                            </div>
                            <div class="kyc-doc-preview" id="previewKtpWrapper" onclick="openLightboxFromKyc('ktp')">
                              <img id="kycImgKtp" src="" alt="Foto KTP" style="display: none;" />
                              <div class="kyc-doc-empty" id="emptyKtpNotice" style="display: none;">
                                <i class="fe fe-file-text mb-2 text-muted" style="font-size: 2rem;"></i>
                                <span class="text-muted fw-medium" style="font-size: 12px;">KTP Belum Diunggah</span>
                              </div>
                              <div class="kyc-doc-overlay">
                                <i class="fe fe-zoom-in me-1"></i> Perbesar KTP
                              </div>
                            </div>
                          </div>
                        </div>

                        <!-- KARTU FOTO SELFIE -->
                        <div class="col-md-6">
                          <div class="kyc-doc-card">
                            <div class="kyc-doc-header">
                              <span class="fw-semibold text-dark" style="font-size: 12.5px;">
                                <i class="fe fe-user me-1 text-primary"></i> Foto Wajah (Selfie)
                              </span>
                              <span class="badge" id="badgeSelfieStatus">Memeriksa</span>
                            </div>
                            <div class="kyc-doc-preview" id="previewSelfieWrapper" onclick="openLightboxFromKyc('selfie')">
                              <img id="kycImgSelfie" src="" alt="Foto Selfie" style="display: none;" />
                              <div class="kyc-doc-empty" id="emptySelfieNotice" style="display: none;">
                                <i class="fe fe-user-x mb-2 text-muted" style="font-size: 2rem;"></i>
                                <span class="text-muted fw-medium" style="font-size: 12px;">Selfie Belum Diunggah</span>
                              </div>
                              <div class="kyc-doc-overlay">
                                <i class="fe fe-zoom-in me-1"></i> Perbesar Selfie
                              </div>
                            </div>
                          </div>
                        </div>

                      </div>

                      <div class="mt-3 p-3 bg-light rounded-2 border" style="border-color: #eaecf0 !important;">
                        <div class="d-flex gap-2">
                          <i class="fe fe-check-circle text-success mt-1" style="font-size: 14px; flex-shrink: 0;"></i>
                          <div class="text-muted" style="font-size: 12px; line-height: 1.45;">
                            <strong>Panduan KYC:</strong> Pastikan nama dan tanggal lahir pada formulir pendaftaran cocok dengan KTP resmi, serta foto wajah selfie identik dengan foto di KTP.
                          </div>
                        </div>
                      </div>

                    </div>
                  </div>
                </div>

              </div>

            </div>

            <!-- Modal Footer -->
            <div class="modal-footer px-4 py-3 bg-white border-top d-flex justify-content-between" style="border-color: #eaecf0 !important;">
              <button type="button" class="btn btn-light" data-bs-dismiss="modal" style="border-radius: 8px; font-weight: 500; font-size: 13px;">
                <i class="fe fe-arrow-left me-1"></i> Tutup
              </button>
              <div class="d-flex align-items-center gap-2">
                <button type="button" class="btn btn-outline-danger" id="kycModalBtnReject" style="border-radius: 8px; font-weight: 600; font-size: 13px; padding: 7px 16px;">
                  <i class="fe fe-x-circle me-1"></i> Tolak Pengajuan
                </button>
                <button type="button" class="btn btn-success" id="kycModalBtnApprove" style="border-radius: 8px; font-weight: 600; font-size: 13px; padding: 7px 18px; background: #12b76a; border-color: #12b76a;">
                  <i class="fe fe-check-circle me-1"></i> Setujui &amp; Aktifkan Akun
                </button>
              </div>
            </div>

          </div>
        </div>
      </div>

      <!-- ========================================================================= -->
      <!-- MODAL 2: KONFIRMASI SETUJUI AKTIVASI                                      -->
      <!-- ========================================================================= -->
      <div class="modal fade" id="confirm_approve_modal" tabindex="-1" aria-labelledby="confirmApproveLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" style="max-width: 440px;">
          <div class="modal-content border-0 shadow-lg" style="border-radius: 16px; overflow: hidden;">
            <div class="modal-body p-4 text-center">
              
              <div style="width: 52px; height: 52px; border-radius: 50%; background: #ecfdf3; color: #12b76a; display: flex; align-items: center; justify-content: center; font-size: 1.5rem; margin: 0 auto 14px;">
                <i class="fe fe-check-circle"></i>
              </div>

              <h5 class="fw-bold text-dark mb-1" id="confirmApproveLabel" style="font-size: 16px;">Setujui Pengajuan Aktivasi</h5>
              <p class="text-muted mb-3" style="font-size: 13px; line-height: 1.45;">Apakah Anda yakin ingin mengaktifkan akun calon anggota ini? Pengguna akan langsung dapat masuk ke aplikasi dan menerima notifikasi WhatsApp.</p>

              <div class="p-3 bg-light rounded-3 text-start mb-3 border" style="border-color: #eaecf0 !important;">
                <div class="d-flex align-items-center gap-3">
                  <div id="approveTargetInitial" style="width: 38px; height: 38px; border-radius: 50%; background: #fff4ed; color: #ff5f0a; font-weight: 700; display: flex; align-items: center; justify-content: center; border: 1.5px solid #ffd6ae;">
                    A
                  </div>
                  <div class="min-w-0">
                    <div class="fw-bold text-dark text-truncate" id="approveTargetName" style="font-size: 13.5px;">Nama Pengguna</div>
                    <div class="text-muted" id="approveTargetPhone" style="font-size: 12px;">08xxxxxxx</div>
                  </div>
                </div>
              </div>

              <div class="d-flex gap-2">
                <button type="button" class="btn btn-light flex-grow-1" data-bs-dismiss="modal" style="border-radius: 8px; font-weight: 500; font-size: 13px;">Batal</button>
                <button type="button" class="btn btn-success flex-grow-1" id="confirm_approve_yes_btn" style="border-radius: 8px; font-weight: 600; font-size: 13px; background: #12b76a; border-color: #12b76a;">
                  <span class="btn-spinner spinner-border spinner-border-sm me-1" role="status" style="display: none;"></span>
                  Ya, Setujui
                </button>
              </div>

            </div>
          </div>
        </div>
      </div>

      <!-- ========================================================================= -->
      <!-- MODAL 3: PENOLAKAN DENGAN PRESET ALASAN CEPAT                             -->
      <!-- ========================================================================= -->
      <div class="modal fade" id="reject_modal" tabindex="-1" aria-labelledby="rejectModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" style="max-width: 480px;">
          <div class="modal-content border-0 shadow-lg" style="border-radius: 16px; overflow: hidden;">
            
            <div class="modal-header px-4 py-3 border-bottom bg-white" style="border-color: #eaecf0 !important;">
              <div class="d-flex align-items-center gap-2">
                <div style="width: 36px; height: 36px; border-radius: 8px; background: #fef3f2; color: #f04438; display: flex; align-items: center; justify-content: center; font-size: 1.1rem;">
                  <i class="fe fe-x-circle"></i>
                </div>
                <div>
                  <h6 class="modal-title fw-bold text-dark mb-0" id="rejectModalLabel" style="font-size: 15px;">Tolak Pengajuan Aktivasi</h6>
                  <span class="text-muted" style="font-size: 12px;">Alasan akan dikirimkan ke WhatsApp pengguna</span>
                </div>
              </div>
              <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <div class="modal-body p-4 bg-white">
              
              <div class="p-2 px-3 bg-light rounded-2 text-start mb-3 border d-flex align-items-center justify-content-between" style="border-color: #eaecf0 !important;">
                <span class="fw-semibold text-dark text-truncate" id="rejectTargetName" style="font-size: 13.5px;">Nama Pengguna</span>
                <span class="text-muted" id="rejectTargetPhone" style="font-size: 12px;">08xxxxxxx</span>
              </div>

              <!-- Template Alasan Cepat -->
              <label class="form-label text-muted fw-semibold mb-1" style="font-size: 11.5px; text-transform: uppercase; letter-spacing: 0.5px;">PILIH ALASAN CEPAT (KLIK UNTUK MENGISI):</label>
              <div class="d-flex flex-wrap gap-1 mb-3">
                <button type="button" class="btn btn-sm reason-chip" onclick="applyPresetReason('Foto KTP buram dan tidak terbaca dengan jelas.')">Foto KTP Buram</button>
                <button type="button" class="btn btn-sm reason-chip" onclick="applyPresetReason('Foto selfie tidak cocok dengan foto pada KTP.')">Selfie Tidak Cocok</button>
                <button type="button" class="btn btn-sm reason-chip" onclick="applyPresetReason('Data tanggal lahir tidak sesuai dengan identitas KTP.')">Tgl Lahir Beda</button>
                <button type="button" class="btn btn-sm reason-chip" onclick="applyPresetReason('Alamat domisili belum lengkap, mohon lengkapi RT/RW.')">Alamat Kurang</button>
                <button type="button" class="btn btn-sm reason-chip" onclick="applyPresetReason('Dokumen KTP yang diunggah sudah kadaluarsa/rusak.')">KTP Rusak</button>
              </div>

              <div class="mb-3">
                <label for="reject_reason_input" class="form-label fw-semibold text-dark" style="font-size: 13px;">Rincian Alasan Penolakan <span class="text-danger">*</span></label>
                <textarea id="reject_reason_input" class="form-control" rows="3" placeholder="Tuliskan alasan penolakan secara jelas dan sopan..." required style="border-radius: 8px; font-size: 13px; border-color: #d0d5dd;"></textarea>
              </div>

            </div>

            <div class="modal-footer px-4 py-3 bg-light border-top d-flex justify-content-between" style="border-color: #eaecf0 !important;">
              <button type="button" class="btn btn-light" data-bs-dismiss="modal" style="border-radius: 8px; font-weight: 500; font-size: 13px;">Batal</button>
              <button type="button" class="btn btn-danger" id="reject_confirm_btn" disabled style="border-radius: 8px; font-weight: 600; font-size: 13px; padding: 7px 18px;">
                <span class="btn-spinner spinner-border spinner-border-sm me-1" role="status" style="display: none;"></span>
                Konfirmasi Tolak
              </button>
            </div>

          </div>
        </div>
      </div>

      <!-- ========================================================================= -->
      <!-- MODAL 4: IMAGE LIGHTBOX MODAL                                             -->
      <!-- ========================================================================= -->
      <div class="modal fade" id="imagePreviewModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
          <div class="modal-content border-0 shadow-lg" style="border-radius: 16px; overflow: hidden; background: #111827;">
            <div class="modal-header border-0 py-3 px-4 text-white" style="background: rgba(255,255,255,0.06);">
              <div class="d-flex align-items-center gap-2">
                <i class="fe fe-image text-warning"></i>
                <h6 class="modal-title fw-bold mb-0 text-white" id="imgPreviewTitle">Pratinjau Dokumen</h6>
              </div>
              <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body text-center p-3" style="background: #0b0f19;">
              <img id="imgPreview" src="" alt="Preview Dokumen" class="img-fluid rounded-2" style="max-height: 70vh; object-fit: contain; box-shadow: 0 4px 20px rgba(0,0,0,0.5);" />
            </div>
            <div class="modal-footer border-0 py-2 px-4 d-flex justify-content-between" style="background: rgba(255,255,255,0.04);">
              <a id="imgPreviewLink" href="#" target="_blank" class="btn btn-sm btn-outline-light" style="border-radius: 7px; font-size: 12px;">
                <i class="fe fe-external-link me-1"></i> Buka Ukuran Asli
              </a>
              <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal" style="border-radius: 7px; font-size: 12px;">Tutup</button>
            </div>
          </div>
        </div>
      </div>

      <!-- ========================================================================= -->
      <!-- MODAL 5: GENERIC ALERT FEEDBACK MODAL                                     -->
      <!-- ========================================================================= -->
      <div class="modal fade" id="generic_alert_modal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" style="max-width: 400px;">
          <div class="modal-content border-0 shadow-lg" style="border-radius: 16px; overflow: hidden;">
            <div class="modal-body p-4 text-center">
              <div id="alertIconWrapper" style="width: 50px; height: 50px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 1.4rem; margin: 0 auto 14px;">
                <i id="alertIcon" class="fe fe-info"></i>
              </div>
              <h5 class="fw-bold text-dark mb-1" id="alertModalTitle" style="font-size: 16px;">Pemberitahuan</h5>
              <p class="text-muted mb-3" id="alertModalMessage" style="font-size: 13px; line-height: 1.45;">Pesan pemberitahuan.</p>
              <button type="button" class="btn btn-dark w-100" data-bs-dismiss="modal" style="border-radius: 8px; font-weight: 600; font-size: 13px;">Selesai</button>
            </div>
          </div>
        </div>
      </div>

    </main>
  </div>
</div>

<!-- STYLES IDENTIK DENGAN APPROVAL_USERS.PHP -->
<style>
  /* Animasi Putar Tombol Refresh */
  @keyframes spin-cw {
    0% { transform: rotate(0deg); }
    100% { transform: rotate(360deg); }
  }
  .spin-animation {
    display: inline-block !important;
    animation: spin-cw 0.6s linear infinite !important;
  }

  /* 1. Sembunyikan scrollbar oranye dan kunci tabel pas 1 halaman */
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
  #user_data {
    margin-bottom: 0 !important;
    border-bottom: 1px solid #EAECF0 !important;
    font-size: 13px;
    width: 100% !important;
    max-width: 100% !important;
    table-layout: fixed !important;
  }
  #user_data th {
    background: #F9FAFB !important;
    border-bottom: 1px solid #EAECF0 !important;
    font-size: 12px !important;
    font-weight: 600 !important;
    color: #475467 !important;
    text-transform: uppercase !important;
    letter-spacing: 0.5px !important;
    padding: 12px 6px !important;
    cursor: default !important;
    user-select: none !important;
  }
  #user_data td {
    padding: 12px 6px !important;
    vertical-align: middle !important;
    border-bottom: 1px solid #F2F4F7 !important;
    color: #344054 !important;
  }
  #user_data th:nth-child(2),
  #user_data td:nth-child(2) {
    padding-left: 12px !important;
    padding-right: 12px !important;
  }
  #user_data tbody tr:hover {
    background-color: #F8FAFC !important;
  }

  /* 2. Hilangkan panah sorting dan status processing bawaan DataTables */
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
  .dataTables_processing {
    display: none !important;
  }

  /* 3. Sembunyikan search & pagination bawaan DataTables (diganti custom container) */
  #user_data_filter, #user_data_length, #user_data_info, #user_data_paginate {
    display: none !important;
  }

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
    cursor: default;
  }

  /* Floating Action Menu (Identik approval_users.php) */
  .floating-action-menu {
    position: absolute;
    display: none;
    min-width: 205px;
    background: #FFFFFF;
    border: 1px solid #EAECF0;
    border-radius: 12px;
    box-shadow: 0 10px 25px -5px rgba(16,24,40,0.12), 0 4px 6px -2px rgba(16,24,40,0.05);
    z-index: 9999;
    padding: 6px;
  }
  .floating-action-menu.show { display: block; }
  .floating-action-menu-item {
    display: flex !important;
    align-items: center !important;
    gap: 10px !important;
    width: 100%;
    padding: 8px 12px;
    color: #344054;
    text-decoration: none;
    background: transparent;
    border: none;
    text-align: left;
    cursor: pointer;
    font-size: 13px;
    font-weight: 500;
    border-radius: 8px;
    transition: background-color 0.15s ease, color 0.15s ease;
  }
  .floating-action-menu-item:hover { background: #F8FAFC; color: #101828; }
  .floating-action-menu-item.danger { color: #D92D20; }
  .floating-action-menu-item.danger:hover { background: #FEF3F2; color: #B42318; }
  .floating-action-menu-item.success { color: #027A48; }
  .floating-action-menu-item.success:hover { background: #ECFDF3; color: #054F31; }

  /* KYC Document Card in Modal */
  .kyc-doc-card {
    border: 1px solid #eaecf0;
    border-radius: 10px;
    background: #ffffff;
    overflow: hidden;
  }
  .kyc-doc-header {
    padding: 10px 14px;
    border-bottom: 1px solid #f2f4f7;
    background: #f8fafc;
    display: flex;
    align-items: center;
    justify-content: space-between;
  }
  .kyc-doc-preview {
    position: relative;
    height: 190px;
    background: #f8fafc;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    overflow: hidden;
  }
  .kyc-doc-preview img {
    max-width: 100%;
    max-height: 100%;
    object-fit: contain;
    transition: transform 0.2s ease;
  }
  .kyc-doc-preview:hover img {
    transform: scale(1.03);
  }
  .kyc-doc-overlay {
    position: absolute;
    bottom: 0; left: 0; right: 0;
    background: rgba(17, 24, 39, 0.7);
    backdrop-filter: blur(2px);
    color: #ffffff;
    font-size: 12px;
    font-weight: 500;
    padding: 6px;
    text-align: center;
    opacity: 0;
    transition: opacity 0.2s ease;
  }
  .kyc-doc-preview:hover .kyc-doc-overlay { opacity: 1; }
  .kyc-doc-empty {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    padding: 20px;
  }

  /* Preset Reason Chips */
  .reason-chip {
    background: #f2f4f7;
    border: 1px solid #eaecf0;
    color: #475467;
    font-size: 12px;
    border-radius: 6px;
    padding: 3px 8px;
    font-weight: 500;
    transition: all 0.15s ease;
  }
  .reason-chip:hover {
    background: #ff5f0a;
    border-color: #ff5f0a;
    color: #ffffff;
  }
</style>

<?php include "../dashboard/js.php"; ?>

<script src="../../../assets/plugins/datatable/js/jquery.dataTables.min.js"></script>
<script src="../../../assets/plugins/datatable/js/dataTables.bootstrap5.js"></script>

<!-- SCRIPT PENGATURAN DATATABLES & MODALS -->
<script type="text/javascript">
  var currentUserKtpUrl = null;
  var currentUserSelfieUrl = null;
  var activeActionUserId = null;
  var activeActionUserName = '';
  var activeActionUserPhone = '';

  $(document).ready(function() {

    // Inisialisasi DataTables (Ordering & Processing dinonaktifkan sesuai permintaan)
    window.dataTable = $('#user_data').DataTable({
      "processing": false, // Hilangkan loading banner 'Memuat Antrean...' saat interaksi
      "serverSide": true,
      "ordering": false,   // Hilangkan seluruh panah sorting (↑↓) pada header kolom
      "ajax": {
        url: "../../function/fetch_pending_users_impl.php",
        type: "POST"
      },
      "columnDefs": [
        { "targets": [0, 2, 3, 4, 5], "className": "text-center" }
      ],
      "lengthChange": false,
      "searching": true,
      "info": false,
      "language": {
        "sEmptyTable": "Tidak ada calon anggota yang menunggu aktivasi."
      },
      "drawCallback": function(settings) {
        var api = this.api();
        var pageInfo = api.page.info();
        var total = pageInfo.recordsTotal || 0;

        $('#tableRecordBadge').text(total + ' Permohonan');
        $('#statPendingCount').text(total);

        // Render Pagination & Info persis 100% seperti approval_users.php
        renderCustomPagination(pageInfo);
      }
    });

    // Custom Search Listener (Debounced 300ms)
    var searchTimer;
    $('#customSearchInput').on('keyup', function() {
      clearTimeout(searchTimer);
      var val = this.value;
      searchTimer = setTimeout(function() {
        window.dataTable.search(val).draw();
      }, 300);
    });

    // Tombol Refresh Antrean
    $('#btnRefreshQueue').on('click', function(e) {
      e.preventDefault();
      var $btn = $(this);
      var $icon = $btn.find('i');
      $icon.addClass('spin-animation');
      $btn.prop('disabled', true);

      // Reload halaman dan seluruh data antrean & KPI secara segar dari database
      setTimeout(function() {
        window.location.reload();
      }, 300);
    });

    // Validasi alasan reject
    $('#reject_reason_input').on('input', function() {
      var val = $(this).val().trim();
      $('#reject_confirm_btn').prop('disabled', val === '');
    });

    // Handler tombol di dalam KYC Review Modal
    $('#kycModalBtnReject').on('click', function() {
      var kycModal = bootstrap.Modal.getInstance(document.getElementById('kyc_review_modal'));
      if (kycModal) kycModal.hide();
      rejectUser(activeActionUserId, activeActionUserName, activeActionUserPhone);
    });

    $('#kycModalBtnApprove').on('click', function() {
      var kycModal = bootstrap.Modal.getInstance(document.getElementById('kyc_review_modal'));
      if (kycModal) kycModal.hide();
      approveUser(activeActionUserId, activeActionUserName, activeActionUserPhone);
    });

  });

  // =========================================================================
  // RENDER PAGINATION IDENTIK 100% DENGAN APPROVAL_USERS.PHP
  // =========================================================================
  function renderCustomPagination(pageInfo) {
    var totalRecords = pageInfo.recordsTotal || 0;
    var current = pageInfo.page + 1; // 1-based index
    var totalPages = pageInfo.pages || 1;
    var start = totalRecords > 0 ? (pageInfo.start + 1) : 0;
    var end = pageInfo.end || 0;

    // 1. Text Info di sisi kiri footer
    $('#customTableInfo').html(
      'Menampilkan <strong style="color:#101828; font-weight:600;">' + start + '</strong> &ndash; <strong style="color:#101828; font-weight:600;">' + end + '</strong> dari <strong style="color:#101828; font-weight:600;">' + totalRecords + '</strong> permohonan'
    );

    // 2. Tombol Navigasi di sisi kanan footer
    var html = '<nav aria-label="Navigasi Halaman">';
    html += '<ul class="pagination-modern m-0 p-0 d-flex align-items-center list-unstyled" style="gap:5px;">';

    // Tombol Sebelumnya
    if (current > 1) {
      html += '<li><button type="button" class="btn-pagination-nav" onclick="goToCustomPage(' + (current - 2) + ')" aria-label="Halaman Sebelumnya"><i class="fe fe-chevron-left" style="font-size:13px;"></i><span class="d-none d-sm-inline">Sebelumnya</span></button></li>';
    } else {
      html += '<li><span class="btn-pagination-nav disabled" aria-disabled="true"><i class="fe fe-chevron-left" style="font-size:13px;"></i><span class="d-none d-sm-inline">Sebelumnya</span></span></li>';
    }

    // Nomor-nomor halaman
    if (totalPages <= 7) {
      for (var p = 1; p <= totalPages; p++) {
        if (p === current) {
          html += '<li><span class="btn-pagination-num active" aria-current="page">' + p + '</span></li>';
        } else {
          html += '<li><button type="button" class="btn-pagination-num" onclick="goToCustomPage(' + (p - 1) + ')">' + p + '</button></li>';
        }
      }
    } else {
      // Logic ellipsis jika banyak halaman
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
        var num = range[k];
        if (l) {
          if (num - l === 2) {
            rangeWithDots.push(l + 1);
          } else if (num - l !== 1) {
            rangeWithDots.push('...');
          }
        }
        rangeWithDots.push(num);
        l = num;
      }

      for (var j = 0; j < rangeWithDots.length; j++) {
        var item = rangeWithDots[j];
        if (item === '...') {
          html += '<li><span class="btn-pagination-num" style="cursor:default; color:#98A2B3;">&hellip;</span></li>';
        } else if (item === current) {
          html += '<li><span class="btn-pagination-num active" aria-current="page">' + item + '</span></li>';
        } else {
          html += '<li><button type="button" class="btn-pagination-num" onclick="goToCustomPage(' + (item - 1) + ')">' + item + '</button></li>';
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

  // =========================================================================
  // FLOATING ACTION MENU SYSTEM (IDENTIK APPROVAL_USERS.PHP)
  // =========================================================================
  (function() {
    var floatingMenu;
    var activeButton;

    function createFloatingMenu() {
      floatingMenu = document.createElement('div');
      floatingMenu.id = 'floatingActionMenu';
      floatingMenu.className = 'floating-action-menu';
      floatingMenu.innerHTML = '<div role="menu"></div>';
      document.body.appendChild(floatingMenu);

      floatingMenu.addEventListener('click', function(event) {
        event.stopPropagation();
        var target = event.target.closest('.floating-action-menu-item');
        if (!target) return;
        event.preventDefault();
        var action = target.dataset.action;
        var id = target.dataset.id;
        var name = target.dataset.name;
        var phone = target.dataset.phone;
        hideFloatingMenu();
        handleMenuAction(action, id, name, phone);
      });
    }

    function handleMenuAction(action, id, name, phone) {
      if (!id) return;
      if (action === 'review') {
        showUserDetailFromRekap(null, { dataset: { id: id, name: name, phone: phone } });
        return;
      }
      if (action === 'approve') {
        approveUser(id, name, phone);
        return;
      }
      if (action === 'reject') {
        rejectUser(id, name, phone);
        return;
      }
    }

    function addMenuItem(menu, label, action, id, name, phone, iconClass, extraClass) {
      var item = document.createElement('button');
      item.type = 'button';
      item.className = 'floating-action-menu-item' + (extraClass ? ' ' + extraClass : '');
      item.innerHTML = (iconClass ? '<i class="' + iconClass + '" style="font-size:14px; width:16px; opacity:0.85;"></i> ' : '') + '<span>' + label + '</span>';
      item.dataset.action = action;
      item.dataset.id = id;
      item.dataset.name = name;
      item.dataset.phone = phone;
      menu.appendChild(item);
    }

    function positionFloatingMenu(button) {
      var rect = button.getBoundingClientRect();
      var menu = floatingMenu;
      var viewportWidth = window.innerWidth;
      var viewportHeight = window.innerHeight;

      menu.style.left = '0px'; menu.style.top = '0px';
      menu.style.display = 'block'; menu.style.visibility = 'hidden';
      menu.classList.add('show');
      var menuWidth = menu.offsetWidth; var menuHeight = menu.offsetHeight;
      menu.classList.remove('show'); menu.style.visibility = '';

      var left = rect.left + window.scrollX;
      if (left + menuWidth > window.scrollX + viewportWidth - 10) left = Math.max(window.scrollX + 10, window.scrollX + viewportWidth - menuWidth - 10);
      if (left < window.scrollX + 10) left = window.scrollX + 10;
      var showAbove = rect.top > viewportHeight / 2;
      var top = showAbove ? rect.top + window.scrollY - menuHeight - 6 : rect.bottom + window.scrollY + 6;
      if (showAbove && top < window.scrollY + 10) top = rect.bottom + window.scrollY + 6;
      if (!showAbove && top + menuHeight > window.scrollY + viewportHeight - 10) top = rect.top + window.scrollY - menuHeight - 6;

      menu.style.left = left + 'px';
      menu.style.top = top + 'px';
      menu.classList.add('show');
    }

    function showFloatingMenu(button) {
      if (!floatingMenu) createFloatingMenu();
      var id = button.dataset.userId;
      var name = button.dataset.userName || '';
      var phone = button.dataset.userPhone || '';

      var menu = floatingMenu.querySelector('[role="menu"]');
      menu.innerHTML = '';
      addMenuItem(menu, 'Periksa Berkas KYC', 'review', id, name, phone, 'fe fe-shield');
      addMenuItem(menu, 'Setujui Aktivasi', 'approve', id, name, phone, 'fe fe-check-circle', 'success');

      var divider = document.createElement('div');
      divider.style.cssText = 'height:1px; background:#F2F4F7; margin:5px 0;';
      menu.appendChild(divider);

      addMenuItem(menu, 'Tolak Pengajuan', 'reject', id, name, phone, 'fe fe-x-circle', 'danger');
      activeButton = button;
      positionFloatingMenu(button);
    }

    function hideFloatingMenu() {
      if (floatingMenu) { floatingMenu.classList.remove('show'); floatingMenu.style.display = 'none'; }
      activeButton = null;
    }

    document.addEventListener('DOMContentLoaded', function() {
      document.body.addEventListener('click', function(event) {
        var button = event.target.closest('.action-menu-button');
        if (button) {
          event.preventDefault(); event.stopPropagation();
          if (activeButton === button && floatingMenu && floatingMenu.classList.contains('show')) { hideFloatingMenu(); return; }
          showFloatingMenu(button);
          return;
        }
        if (floatingMenu && !event.target.closest('#floatingActionMenu')) hideFloatingMenu();
      });

      window.addEventListener('scroll', function() {
        if (floatingMenu && floatingMenu.classList.contains('show')) hideFloatingMenu();
      }, true);
      window.addEventListener('resize', function() {
        if (floatingMenu && floatingMenu.classList.contains('show')) hideFloatingMenu();
      });
    });
  })();

  // =========================================================================
  // HELPER FORMATTING
  // =========================================================================
  function formatTglIndo(dateStr) {
    if (!dateStr) return '-';
    var d = new Date(dateStr + 'T00:00:00');
    if (isNaN(d)) return dateStr;
    var bulan = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    return d.getDate() + ' ' + bulan[d.getMonth()] + ' ' + d.getFullYear();
  }

  function hitungUsia(dateStr) {
    if (!dateStr) return '';
    var birth = new Date(dateStr + 'T00:00:00');
    if (isNaN(birth)) return '';
    var today = new Date();
    var age = today.getFullYear() - birth.getFullYear();
    var m = today.getMonth() - birth.getMonth();
    if (m < 0 || (m === 0 && today.getDate() < birth.getDate())) age--;
    return age > 0 ? age + ' Tahun' : '';
  }

  function formatWaktuDaftar(dateTimeStr) {
    if (!dateTimeStr) return '-';
    var s = String(dateTimeStr).trim();
    var m = s.match(/^(\d{4})-(\d{2})-(\d{2})[ T](\d{2}):(\d{2})(?::(\d{2}))?$/);
    if (m) {
      var bulan = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
      return m[3] + ' ' + bulan[parseInt(m[2], 10)] + ' ' + m[1] + ', ' + m[4] + ':' + m[5] + ' WIB';
    }
    return s;
  }

  // =========================================================================
  // MODAL INSPEKSI BERKAS (KYC REVIEW)
  // =========================================================================
  function showUserDetailFromRekap(e, el) {
    if (e) e.preventDefault();
    var id = el && (el.dataset.id || (el.getAttribute && el.getAttribute('data-id'))) ? (el.dataset.id || el.getAttribute('data-id')) : null;
    var name = el && (el.dataset.name || (el.getAttribute && el.getAttribute('data-name'))) ? (el.dataset.name || el.getAttribute('data-name')) : '';
    var phone = el && (el.dataset.phone || (el.getAttribute && el.getAttribute('data-phone'))) ? (el.dataset.phone || el.getAttribute('data-phone')) : '';

    if (!id) { showAlert('Error', 'ID Pengguna tidak valid.', 'error'); return; }

    activeActionUserId = id;
    activeActionUserName = name;
    activeActionUserPhone = phone;

    $('#kycModalLoading').show();
    $('#kycModalContent').hide();
    $('#kycModalSubTitle').text('Memuat rincian data calon anggota...');
    currentUserKtpUrl = null;
    currentUserSelfieUrl = null;

    var kycModal = new bootstrap.Modal(document.getElementById('kyc_review_modal'));
    kycModal.show();

    fetch('../../../flutter_api/get_profil.php?id_pengguna=' + encodeURIComponent(id))
      .then(async function(r) {
        var text = await r.text();
        var j = text ? JSON.parse(text) : {};
        if (!r.ok || !j.success) throw new Error(j.message || 'Gagal memuat profil pengguna');
        return j.data || {};
      })
      .then(function(data) {
        activeActionUserName = data.nama_lengkap || name;
        activeActionUserPhone = data.no_hp || phone;

        $('#kycModalSubTitle').text('ID #' + (data.id || id) + ' • Terdaftar: ' + formatWaktuDaftar(data.created_at));
        $('#kycModalNama').text(data.nama_lengkap || 'Tanpa Nama');
        $('#kycUserAvatar').text((data.nama_lengkap || 'A').charAt(0).toUpperCase());
        $('#kycModalIdTag').text('#USR-' + String(data.id || id).padStart(4, '0'));
        $('#kycModalNoHp').text(data.no_hp || '-');

        // WhatsApp Link
        var rawHp = String(data.no_hp || '').replace(/[^0-9]/g, '');
        if (rawHp.startsWith('0')) rawHp = '62' + rawHp.substring(1);
        if (rawHp) {
          $('#kycModalWaBtn').attr('href', 'https://wa.me/' + rawHp).show();
        } else {
          $('#kycModalWaBtn').hide();
        }

        // Tanggal Lahir & Usia
        var tglLahirFormatted = formatTglIndo(data.tanggal_lahir);
        var usia = hitungUsia(data.tanggal_lahir);
        $('#kycModalTglLahir').text(tglLahirFormatted);
        if (usia) {
          $('#kycModalUsia').text(usia).show();
        } else {
          $('#kycModalUsia').hide();
        }

        $('#kycModalAlamat').text(data.alamat_domisili || 'Alamat domisili belum diisi.');
        $('#kycModalWaktuDaftar').text(formatWaktuDaftar(data.created_at));

        // Load Foto KTP
        var ktpImg = document.getElementById('kycImgKtp');
        var emptyKtp = document.getElementById('emptyKtpNotice');
        var badgeKtp = document.getElementById('badgeKtpStatus');

        if (data.has_ktp) {
          badgeKtp.className = 'badge';
          badgeKtp.style.cssText = 'background:#ECFDF3; color:#027A48; border:1px solid #A6F4C5; font-size:11px;';
          badgeKtp.innerHTML = '<i class="fe fe-check me-1"></i>Tersedia';
          emptyKtp.style.display = 'none';

          var baseKtp = '../verification_image.php?user_id=' + encodeURIComponent(data.id) + '&type=ktp';
          fetch('../kyc_token.php', { method:'POST', credentials:'same-origin', headers:{'Content-Type':'application/x-www-form-urlencoded'}, body:'user_id=' + encodeURIComponent(data.id) + '&type=ktp' })
            .then(function(res){ return res.json(); })
            .then(function(tokenJson){
              var url = (tokenJson && tokenJson.success && tokenJson.token) ? (baseKtp + '&token=' + encodeURIComponent(tokenJson.token)) : baseKtp;
              currentUserKtpUrl = url;
              ktpImg.src = url;
              ktpImg.style.display = 'block';
            }).catch(function(){
              currentUserKtpUrl = baseKtp;
              ktpImg.src = baseKtp;
              ktpImg.style.display = 'block';
            });
        } else {
          badgeKtp.className = 'badge';
          badgeKtp.style.cssText = 'background:#F2F4F7; color:#667085; border:1px solid #EAECF0; font-size:11px;';
          badgeKtp.innerHTML = '<i class="fe fe-minus me-1"></i>Belum Ada';
          ktpImg.style.display = 'none';
          emptyKtp.style.display = 'flex';
        }

        // Load Foto Selfie
        var selfieImg = document.getElementById('kycImgSelfie');
        var emptySelfie = document.getElementById('emptySelfieNotice');
        var badgeSelfie = document.getElementById('badgeSelfieStatus');

        if (data.has_selfie) {
          badgeSelfie.className = 'badge';
          badgeSelfie.style.cssText = 'background:#ECFDF3; color:#027A48; border:1px solid #A6F4C5; font-size:11px;';
          badgeSelfie.innerHTML = '<i class="fe fe-check me-1"></i>Tersedia';
          emptySelfie.style.display = 'none';

          var baseSelfie = '../verification_image.php?user_id=' + encodeURIComponent(data.id) + '&type=selfie';
          fetch('../kyc_token.php', { method:'POST', credentials:'same-origin', headers:{'Content-Type':'application/x-www-form-urlencoded'}, body:'user_id=' + encodeURIComponent(data.id) + '&type=selfie' })
            .then(function(res){ return res.json(); })
            .then(function(tokenJson){
              var url = (tokenJson && tokenJson.success && tokenJson.token) ? (baseSelfie + '&token=' + encodeURIComponent(tokenJson.token)) : baseSelfie;
              currentUserSelfieUrl = url;
              selfieImg.src = url;
              selfieImg.style.display = 'block';
            }).catch(function(){
              currentUserSelfieUrl = baseSelfie;
              selfieImg.src = baseSelfie;
              selfieImg.style.display = 'block';
            });
        } else {
          badgeSelfie.className = 'badge';
          badgeSelfie.style.cssText = 'background:#F2F4F7; color:#667085; border:1px solid #EAECF0; font-size:11px;';
          badgeSelfie.innerHTML = '<i class="fe fe-minus me-1"></i>Belum Ada';
          selfieImg.style.display = 'none';
          emptySelfie.style.display = 'flex';
        }

        $('#kycModalLoading').hide();
        $('#kycModalContent').fadeIn(200);

      }).catch(function(err) {
        console.error('KYC detail fetch error:', err);
        $('#kycModalLoading').html('<div class="text-danger py-4"><i class="fe fe-alert-circle me-1"></i> Gagal memuat data pengguna: ' + err.message + '</div>');
      });
  }

  function openLightboxFromKyc(type) {
    var url = (type === 'ktp') ? currentUserKtpUrl : currentUserSelfieUrl;
    var title = (type === 'ktp') ? 'Foto KTP Asli - ' + activeActionUserName : 'Foto Wajah Selfie - ' + activeActionUserName;
    if (!url) {
      showAlert('Informasi', 'Dokumen foto ' + type.toUpperCase() + ' belum diunggah.', 'info');
      return;
    }
    openImageLightbox(url, title);
  }

  function openImageLightbox(url, title) {
    if (!url) return;
    $('#imgPreview').attr('src', url);
    $('#imgPreviewTitle').text(title || 'Pratinjau Dokumen');
    $('#imgPreviewLink').attr('href', url);
    new bootstrap.Modal(document.getElementById('imagePreviewModal')).show();
  }

  // =========================================================================
  // APPROVE & REJECT ACTIONS
  // =========================================================================
  function approveUser(id, name, phone) {
    activeActionUserId = id;
    activeActionUserName = name || activeActionUserName || 'Pengguna #' + id;
    activeActionUserPhone = phone || activeActionUserPhone || '';

    $('#approveTargetName').text(activeActionUserName);
    $('#approveTargetPhone').text(activeActionUserPhone || 'Nomor HP tidak tercantum');
    $('#approveTargetInitial').text(activeActionUserName.charAt(0).toUpperCase());

    var modalEl = document.getElementById('confirm_approve_modal');
    var yesBtn = document.getElementById('confirm_approve_yes_btn');
    var modal = new bootstrap.Modal(modalEl);
    modal.show();

    yesBtn.onclick = function() {
      var $btn = $(yesBtn);
      $btn.prop('disabled', true);
      $btn.find('.btn-spinner').show();

      fetch('../approval/approve_user_process.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ id: id, action: 'approve' })
      })
      .then(async function(r) {
        var text = await r.text();
        var j = text ? JSON.parse(text) : {};
        $btn.prop('disabled', false);
        $btn.find('.btn-spinner').hide();
        modal.hide();

        if (j.success) {
          showAlert('Aktivasi Berhasil', 'Akun anggota ' + activeActionUserName + ' telah resmi disetujui dan diaktifkan. Notifikasi WhatsApp telah otomatis dikirimkan.', 'success');
          if (window.dataTable && window.dataTable.ajax) window.dataTable.ajax.reload(null, false);
        } else {
          showAlert('Gagal Menyetujui', j.message || 'Terjadi kesalahan sistem.', 'error');
        }
      })
      .catch(function(err) {
        $btn.prop('disabled', false);
        $btn.find('.btn-spinner').hide();
        modal.hide();
        showAlert('Kesalahan Koneksi', 'Gagal menghubungi server: ' + err.message, 'error');
      });
    };
  }

  function rejectUser(id, name, phone) {
    activeActionUserId = id;
    activeActionUserName = name || activeActionUserName || 'Pengguna #' + id;
    activeActionUserPhone = phone || activeActionUserPhone || '';

    $('#rejectTargetName').text(activeActionUserName);
    $('#rejectTargetPhone').text(activeActionUserPhone || 'Nomor HP tidak tercantum');
    $('#reject_reason_input').val('');
    $('#reject_confirm_btn').prop('disabled', true);

    var modalObj = new bootstrap.Modal(document.getElementById('reject_modal'));
    modalObj.show();

    document.getElementById('reject_confirm_btn').onclick = function() {
      var reason = $('#reject_reason_input').val().trim();
      if (!reason) return;

      var $btn = $('#reject_confirm_btn');
      $btn.prop('disabled', true);
      $btn.find('.btn-spinner').show();

      fetch('../approval/approve_user_process.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ id: id, action: 'reject', reason: reason })
      })
      .then(async function(r) {
        var text = await r.text();
        var j = text ? JSON.parse(text) : {};
        $btn.prop('disabled', false);
        $btn.find('.btn-spinner').hide();
        modalObj.hide();

        if (j.success) {
          showAlert('Pengajuan Ditolak', 'Pengajuan aktivasi ' + activeActionUserName + ' telah ditolak. Rincian alasan telah dikirimkan ke WhatsApp pengguna.', 'warning');
          if (window.dataTable && window.dataTable.ajax) window.dataTable.ajax.reload(null, false);
        } else {
          showAlert('Gagal Menolak', j.message || 'Terjadi kesalahan saat menolak pengajuan.', 'error');
        }
      })
      .catch(function(err) {
        $btn.prop('disabled', false);
        $btn.find('.btn-spinner').hide();
        modalObj.hide();
        showAlert('Kesalahan Koneksi', 'Gagal menghubungi server: ' + err.message, 'error');
      });
    };
  }

  function applyPresetReason(text) {
    var $inp = $('#reject_reason_input');
    $inp.val(text);
    $inp.trigger('input');
    $inp.focus();
  }

  function showAlert(title, message, type) {
    type = type || 'info';
    var $iconWrapper = $('#alertIconWrapper');
    var $icon = $('#alertIcon');

    if (type === 'success') {
      $iconWrapper.css({ 'background': '#ecfdf3', 'color': '#12b76a' });
      $icon.attr('class', 'fe fe-check-circle');
    } else if (type === 'warning') {
      $iconWrapper.css({ 'background': '#fff4ed', 'color': '#ff5f0a' });
      $icon.attr('class', 'fe fe-alert-triangle');
    } else if (type === 'error') {
      $iconWrapper.css({ 'background': '#fef3f2', 'color': '#f04438' });
      $icon.attr('class', 'fe fe-x-circle');
    } else {
      $iconWrapper.css({ 'background': '#eff8ff', 'color': '#0ba5ec' });
      $icon.attr('class', 'fe fe-info');
    }

    $('#alertModalTitle').text(title);
    $('#alertModalMessage').text(message);
    new bootstrap.Modal(document.getElementById('generic_alert_modal')).show();
  }
</script>

</body>
</html>
