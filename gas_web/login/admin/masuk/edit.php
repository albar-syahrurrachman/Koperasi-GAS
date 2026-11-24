<!DOCTYPE html>
<html lang="id" data-bs-theme="auto">

  <?php 
  include "../dashboard/head.php"; 
  include "../../koneksi/config.php";

  // Load storage_config for profile images
  $storageCandidates = [
      realpath(__DIR__ . '/../../../flutter_api/storage_config.php'),
      realpath(dirname(__DIR__, 2) . '/flutter_api/storage_config.php'),
      realpath(dirname(__DIR__, 3) . '/flutter_api/storage_config.php')
  ];
  foreach ($storageCandidates as $s) {
      if ($s && file_exists($s)) { require_once $s; break; }
  }

  function getMemberPhotoUrl($userId, $filename) {
      if (empty($filename) || empty($userId)) return null;
      $secret = defined('PROFILE_IMAGE_SECRET') ? PROFILE_IMAGE_SECRET : 'dev-change-this-secret';
      $exp = time() + 86400;
      $payload = $userId . ':' . $filename . ':' . $exp;
      $sig = hash_hmac('sha256', $payload, $secret);
      return '/gas_web/login/user/foto_profil_image.php?id=' . urlencode($userId) . '&exp=' . $exp . '&sig=' . $sig;
  }

  $id_transaksi = isset($_GET['id']) ? intval($_GET['id']) : 0;
  $data = null;
  $fotoUrl = null;

  if ($id_transaksi > 0 && isset($con) && $con instanceof mysqli) {
      try {
          $stmt = $con->prepare("
              SELECT m.*, p.id AS user_id, p.foto_profil, p.no_hp AS member_hp, p.nama_lengkap AS member_nama
              FROM mulai_nabung m
              LEFT JOIN pengguna p ON (
                  (m.nomor_hp IS NOT NULL AND m.nomor_hp != '' AND (p.no_hp = m.nomor_hp OR p.no_hp = CONCAT('0', SUBSTRING(m.nomor_hp, 3)) OR m.nomor_hp = CONCAT('0', SUBSTRING(p.no_hp, 3))))
                  OR (m.nama_pengguna IS NOT NULL AND m.nama_pengguna != '' AND LOWER(p.nama_lengkap) = LOWER(m.nama_pengguna))
              )
              WHERE m.id_mulai_nabung = ? LIMIT 1
          ");
          if ($stmt) {
              $stmt->bind_param('i', $id_transaksi);
              $stmt->execute();
              $res = $stmt->get_result();
              if ($res && $res->num_rows > 0) {
                  $data = $res->fetch_assoc();
                  if (!empty($data['user_id']) && !empty($data['foto_profil'])) {
                      $fotoUrl = getMemberPhotoUrl($data['user_id'], $data['foto_profil']);
                  }
              }
              $stmt->close();
          }
      } catch (Exception $e) {
          error_log("Error in edit.php query: " . $e->getMessage());
      }

      // Fallback query if first join didn't find record
      if (!$data) {
          $res2 = $con->query("SELECT * FROM mulai_nabung WHERE id_mulai_nabung = $id_transaksi LIMIT 1");
          if ($res2 && $res2->num_rows > 0) {
              $data = $res2->fetch_assoc();
          }
      }
  }
  ?>

  <head>
    <!-- Google Fonts: Plus Jakarta Sans for Fintech & Modern Typography -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Flatpickr CSS & Growl -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    <link href="../../../assets/plugins/notify/css/jquery.growl.css" rel="stylesheet" />
    <style>
      :root {
        --gas-orange: #FF5F0A;
        --gas-orange-hover: #E04F00;
        --gas-orange-subtle: #FFF4ED;
        --gas-orange-border: #FFE4D6;
      }
      body {
        background-color: #F8FAFC !important;
        font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
      }
      /* Sidebar Navigation Guarantee 1-Line */
      .sidebar .nav-link {
        white-space: nowrap !important;
        font-size: 0.86rem !important;
        padding: 9px 12px !important;
        margin: 4px 8px !important;
        border-radius: 8px !important;
      }
      /* Modern Fintech Typography */
      .fintech-amount-preview {
        display: inline-flex;
        align-items: baseline;
        justify-content: center;
        gap: 6px;
        font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
        margin: 4px 0 2px 0;
      }
      .fintech-amount-preview .fintech-currency-prefix {
        font-size: 1.05rem;
        font-weight: 700;
        color: #EA580C;
        letter-spacing: -0.01em;
        line-height: 1;
        user-select: none;
        transform: translateY(-0.04em);
      }
      .fintech-amount-preview .fintech-amount-val {
        font-size: 1.95rem;
        font-weight: 800;
        color: var(--gas-orange);
        letter-spacing: -0.035em;
        line-height: 1;
        font-feature-settings: "tnum" on, "cv05" on;
        font-variant-numeric: tabular-nums;
      }
      .card-form-shell {
        background: #FFFFFF;
        border: 1px solid #EAECF0;
        border-radius: 14px;
        box-shadow: 0 1px 3px rgba(16, 24, 40, 0.05);
        overflow: hidden;
      }
      .card-form-header {
        padding: 18px 24px;
        background: #FFFFFF;
        border-bottom: 1px solid #EAECF0;
        display: flex;
        align-items: center;
        gap: 12px;
      }
      .card-form-body {
        padding: 24px;
      }
      .form-section-title {
        font-size: 11.5px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.6px;
        color: #98A2B3;
        margin-bottom: 14px;
      }
      .form-group-item {
        margin-bottom: 18px;
      }
      .form-group-item:last-child {
        margin-bottom: 0;
      }
      .form-label-custom {
        font-size: 13px;
        font-weight: 600;
        color: #344054;
        margin-bottom: 6px;
        display: flex;
        align-items: center;
        justify-content: space-between;
      }
      .form-label-custom .req {
        color: #F04438;
        margin-left: 2px;
      }
      .form-label-custom .hint {
        font-size: 11.5px;
        font-weight: 400;
        color: #98A2B3;
      }
      .form-control-custom {
        height: 44px;
        border: 1px solid #D0D5DD;
        border-radius: 8px;
        font-size: 13.5px;
        color: #101828;
        padding: 8px 14px;
        background-color: #FFFFFF;
        transition: all 0.15s ease;
        width: 100%;
        box-shadow: 0 1px 2px rgba(16, 24, 40, 0.05);
      }
      .form-control-custom:focus {
        border-color: var(--gas-orange);
        outline: none;
        box-shadow: 0 0 0 3px rgba(255, 95, 10, 0.14);
      }
      .form-control-custom[readonly],
      .form-control-custom[disabled] {
        background-color: #F8FAFC !important;
        border-color: #EAECF0 !important;
        color: #475467 !important;
        cursor: not-allowed !important;
        box-shadow: none !important;
      }
      
      /* Professional SVG Chevron Dropdown */
      .form-select-custom {
        height: 44px;
        border: 1px solid #D0D5DD;
        border-radius: 8px;
        font-size: 13.5px;
        color: #101828;
        padding: 8px 40px 8px 14px;
        background-color: #FFFFFF;
        background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 16 16'%3e%3cpath fill='none' stroke='%23667085' stroke-linecap='round' stroke-linejoin='round' stroke-width='2' d='m2 5 6 6 6-6'/%3e%3c/svg%3e");
        background-repeat: no-repeat;
        background-position: right 14px center;
        background-size: 14px 10px;
        appearance: none;
        -webkit-appearance: none;
        -moz-appearance: none;
        cursor: pointer;
        transition: all 0.15s ease;
        width: 100%;
        box-shadow: 0 1px 2px rgba(16, 24, 40, 0.05);
      }
      .form-select-custom:focus {
        border-color: var(--gas-orange);
        outline: none;
        background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 16 16'%3e%3cpath fill='none' stroke='%23FF5F0A' stroke-linecap='round' stroke-linejoin='round' stroke-width='2' d='m2 5 6 6 6-6'/%3e%3c/svg%3e");
        box-shadow: 0 0 0 3px rgba(255, 95, 10, 0.14);
      }

      textarea.form-control-custom {
        height: auto;
        min-height: 84px;
        resize: vertical;
      }
      .input-group-rp {
        display: flex;
        width: 100%;
      }
      .input-group-rp .addon-rp {
        background-color: #F8FAFC;
        border: 1px solid #D0D5DD;
        border-right: none;
        border-radius: 8px 0 0 8px;
        padding: 0 14px;
        font-family: 'Plus Jakarta Sans', sans-serif;
        font-size: 13.5px;
        font-weight: 700;
        color: #475467;
        display: flex;
        align-items: center;
      }
      .input-group-rp .form-control-custom {
        border-radius: 0 8px 8px 0;
        font-family: 'Plus Jakarta Sans', sans-serif;
        font-weight: 700;
        font-size: 15px;
        letter-spacing: -0.01em;
        font-feature-settings: "tnum" on;
      }

      /* Datepicker Icon Input Group */
      .input-group-date {
        position: relative;
        display: flex;
        align-items: center;
      }
      .input-group-date .form-control-custom {
        padding-right: 40px;
        background-color: #FFFFFF !important;
        cursor: pointer;
      }
      .input-group-date .date-icon {
        position: absolute;
        right: 14px;
        color: #667085;
        pointer-events: none;
        font-size: 14px;
      }

      /* Flatpickr Custom Theme */
      .flatpickr-day.selected, .flatpickr-day.startRange, .flatpickr-day.endRange, .flatpickr-day.selected.inRange, .flatpickr-day.startRange.inRange, .flatpickr-day.endRange.inRange, .flatpickr-day.selected:focus, .flatpickr-day.startRange:focus, .flatpickr-day.endRange:focus, .flatpickr-day.selected:hover, .flatpickr-day.startRange:hover, .flatpickr-day.endRange:hover, .flatpickr-day.selected.prevMonthDay, .flatpickr-day.startRange.prevMonthDay, .flatpickr-day.endRange.prevMonthDay, .flatpickr-day.selected.nextMonthDay, .flatpickr-day.startRange.nextMonthDay, .flatpickr-day.endRange.nextMonthDay {
        background: var(--gas-orange) !important;
        border-color: var(--gas-orange) !important;
      }
      .flatpickr-calendar {
        border-radius: 12px !important;
        box-shadow: 0 10px 25px -5px rgba(16,24,40,0.1) !important;
        border: 1px solid #EAECF0 !important;
      }

      .card-summary-shell {
        background: #FFFFFF;
        border: 1px solid #EAECF0;
        border-radius: 14px;
        box-shadow: 0 4px 6px -2px rgba(16, 24, 40, 0.05), 0 12px 16px -4px rgba(16, 24, 40, 0.08);
        overflow: hidden;
        position: sticky;
        top: 20px;
      }
      .summary-header {
        padding: 18px 20px;
        background: var(--gas-orange-subtle);
        border-bottom: 1px solid var(--gas-orange-border);
        display: flex;
        align-items: center;
        justify-content: space-between;
      }
      .summary-body {
        padding: 22px;
      }
      .btn-submit-main {
        background: var(--gas-orange);
        border: 1px solid var(--gas-orange);
        border-radius: 8px;
        padding: 11px 20px;
        font-size: 14px;
        font-weight: 600;
        color: #FFFFFF;
        box-shadow: 0 1px 2px rgba(16, 24, 40, 0.05);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        width: 100%;
        transition: all 0.15s ease;
        cursor: pointer;
      }
      .btn-submit-main:hover {
        background: var(--gas-orange-hover);
        border-color: var(--gas-orange-hover);
        color: #FFFFFF;
        transform: translateY(-1px);
        box-shadow: 0 4px 8px -2px rgba(255, 95, 10, 0.25);
      }
      .btn-submit-main:disabled {
        opacity: 0.65;
        cursor: not-allowed;
        transform: none;
      }
      .btn-cancel-main {
        background: #FFFFFF;
        border: 1px solid #D0D5DD;
        border-radius: 8px;
        padding: 10px 20px;
        font-size: 13.5px;
        font-weight: 600;
        color: #344054;
        display: block;
        width: 100%;
        text-align: center;
        text-decoration: none;
        transition: all 0.15s ease;
      }
      .btn-cancel-main:hover {
        background: #F2F4F7;
        color: #101828;
      }
    </style>
  </head>

  <body>
    <?php include "../dashboard/icon.php"; ?>
    <?php include "../dashboard/header.php"; ?>

    <div class="container-fluid">
      <div class="row">
        <?php include "../dashboard/menu.php"; ?>

        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 py-4">

          <?php if (!$data): ?>
            <!-- DATA NOT FOUND STATE -->
            <div class="card-form-shell p-5 text-center my-5" style="max-width:540px; margin:auto;">
              <div style="width:60px; height:60px; border-radius:50%; background:#FEF3F2; color:#D92D20; font-size:24px; display:inline-flex; align-items:center; justify-content:center; margin-bottom:16px;">
                <i class="fas fa-exclamation-triangle"></i>
              </div>
              <h5 style="font-weight:700; color:#101828;">Transaksi Tidak Ditemukan</h5>
              <p style="font-size:13.5px; color:#667085; margin-bottom:24px;">
                Data setoran tabungan dengan ID <strong>#<?php echo htmlspecialchars($id_transaksi); ?></strong> tidak ditemukan atau telah dihapus.
              </p>
              <a href="index.php" class="btn" style="background:var(--gas-orange); color:#FFFFFF; border-radius:8px; font-weight:600; padding:9px 20px; text-decoration:none;">
                ← Kembali ke Daftar Setoran
              </a>
            </div>
          <?php else: 
            $namaPengguna = !empty($data['nama_pengguna']) ? $data['nama_pengguna'] : (!empty($data['member_nama']) ? $data['member_nama'] : 'Anggota GAS');
            $nomorHp = !empty($data['nomor_hp']) ? $data['nomor_hp'] : (!empty($data['member_hp']) ? $data['member_hp'] : '-');
            
            // Format tanggal d/m/Y (tanggal/bulan/tahun)
            $tglSource = (!empty($data['tanggal']) && $data['tanggal'] !== '0000-00-00') ? $data['tanggal'] : date('Y-m-d');
            $tanggalVal = date('d/m/Y', strtotime($tglSource));
            
            $jenisTabungan = $data['jenis_tabungan'] ?? '';
            $jumlahVal = floatval($data['jumlah'] ?? 0);
            $rawStatus = strtolower(trim($data['status'] ?? 'berhasil'));
            $keteranganVal = $data['keterangan'] ?? '';
            $initialName = strtoupper(substr(trim($namaPengguna), 0, 1));
            if ($initialName === '') $initialName = 'A';
          ?>

          <!-- TOP BREADCRUMB & HEADER -->
          <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-4">
            <div>
              <div class="d-flex align-items-center gap-2 mb-1" style="font-size:13px;">
                <a href="index.php" class="d-inline-flex align-items-center justify-content-center" 
                   style="width:28px; height:28px; border-radius:6px; background:#FFFFFF; border:1px solid #D0D5DD; color:#475467; text-decoration:none;" 
                   title="Kembali ke Daftar Setoran">
                  <i class="fas fa-arrow-left" style="font-size:11px;"></i>
                </a>
                <span class="text-muted">/</span>
                <a href="index.php" style="color:#667085; text-decoration:none; font-weight:500;">Setoran Tabungan</a>
                <span class="text-muted">/</span>
                <span style="color:#1D2939; font-weight:600;">Edit Transaksi #<?php echo $id_transaksi; ?></span>
              </div>
              <h4 style="font-size:22px; font-weight:700; color:#101828; margin:0; letter-spacing:-0.02em;">
                Edit Setoran Tabungan
              </h4>
              <p style="font-size:13px; color:#667085; margin:3px 0 0 0;">
                Perbarui rincian transaksi setoran tabungan untuk <strong><?php echo htmlspecialchars($namaPengguna); ?></strong>
              </p>
            </div>
            <div>
              <a href="index.php" class="btn btn-sm" style="background:#FFFFFF; border:1px solid #D0D5DD; color:#344054; border-radius:8px; font-weight:600; font-size:12.5px; padding:7px 14px; text-decoration:none;">
                <i class="fas fa-list me-1"></i> Semua Data
              </a>
            </div>
          </div>

          <!-- MAIN 2-COLUMN ENTERPRISE LAYOUT -->
          <div class="row g-4">
            
            <!-- LEFT COLUMN: FORM INPUT (7 COLS) -->
            <div class="col-lg-7 col-xl-8">
              <div class="card-form-shell">
                <div class="card-form-header">
                  <div style="width:36px; height:36px; border-radius:9px; background:var(--gas-orange-subtle); border:1px solid var(--gas-orange-border); display:flex; align-items:center; justify-content:center; color:var(--gas-orange); font-size:15px;">
                    <i class="fas fa-edit"></i>
                  </div>
                  <div>
                    <h6 style="font-size:14.5px; font-weight:700; color:#101828; margin:0;">Formulir Perubahan Transaksi</h6>
                    <span style="font-size:12px; color:#667085;">Sesuaikan nilai parameter transaksi yang perlu diperbarui</span>
                  </div>
                </div>

                <div class="card-form-body">
                  <form id="formEditMasuk">
                    <input type="hidden" id="editId" name="id_mulai_nabung" value="<?php echo $id_transaksi; ?>">
                    
                    <div class="form-section-title">1. Data Anggota</div>

                    <div class="form-group-item">
                      <label class="form-label-custom">Nama Anggota Pengguna</label>
                      <input type="text" class="form-control-custom" id="editNamaPengguna" value="<?php echo htmlspecialchars($namaPengguna); ?>" readonly>
                    </div>

                    <div class="form-section-title mt-4">2. Parameter Tabungan & Nominal</div>

                    <div class="form-group-item">
                      <label for="editTanggal" class="form-label-custom">
                        <span>Tanggal Setoran <span class="req">*</span></span>
                        <span class="hint">Format: tanggal/bulan/tahun (dd/mm/yyyy)</span>
                      </label>
                      <div class="input-group-date">
                        <input type="text" class="form-control-custom" id="editTanggal" name="tanggal" 
                               value="<?php echo $tanggalVal; ?>" placeholder="dd/mm/yyyy" required>
                        <i class="fas fa-calendar-alt date-icon"></i>
                      </div>
                    </div>

                    <div class="form-group-item">
                      <label for="editJenisTabungan" class="form-label-custom">
                        <span>Jenis Tabungan <span class="req">*</span></span>
                      </label>
                      <select class="form-select-custom" id="editJenisTabungan" name="jenis_tabungan" required>
                        <option value="">-- Pilih Jenis Tabungan --</option>
                        <?php
                        $opsiJenis = [
                          'Dividen', 'SHU', 'Tabungan Aqiqah', 'Tabungan Daerah',
                          'Tabungan Investasi', 'Tabungan Lebaran', 'Tabungan Pelajar',
                          'Tabungan Qurban', 'Tabungan Sukarela', 'Tabungan Umrah'
                        ];
                        foreach ($opsiJenis as $oj):
                          $sel = (strcasecmp($jenisTabungan, $oj) === 0) ? 'selected' : '';
                        ?>
                          <option value="<?php echo $oj; ?>" <?php echo $sel; ?>><?php echo $oj; ?></option>
                        <?php endforeach; ?>
                      </select>
                    </div>

                    <div class="form-group-item">
                      <label for="editJumlah" class="form-label-custom">
                        <span>Nominal Setoran <span class="req">*</span></span>
                      </label>
                      <div class="input-group-rp">
                        <span class="addon-rp">Rp</span>
                        <input type="number" class="form-control-custom text-end" id="editJumlah" name="jumlah" 
                               value="<?php echo $jumlahVal; ?>" min="1" step="500" required>
                      </div>
                    </div>

                    <div class="form-section-title mt-4">3. Status & Catatan</div>

                    <div class="form-group-item">
                      <label class="form-label-custom">
                        <span>Status Transaksi</span>
                        <span class="hint">(Tidak dapat diubah di formulir ini)</span>
                      </label>
                      <input type="text" class="form-control-custom" readonly value="<?php echo ucfirst($rawStatus); ?>">
                      <input type="hidden" id="editStatus" name="status" value="<?php echo htmlspecialchars($rawStatus); ?>">
                    </div>

                    <div class="form-group-item">
                      <label for="editKeterangan" class="form-label-custom">
                        <span>Keterangan Transaksi</span>
                        <span class="hint">Opsional</span>
                      </label>
                      <textarea class="form-control-custom" id="editKeterangan" name="keterangan" 
                                rows="3" placeholder="Catatan transaksi..."><?php echo htmlspecialchars($keteranganVal); ?></textarea>
                    </div>

                  </form>
                </div>
              </div>
            </div>

            <!-- RIGHT COLUMN: LIVE TRANSACTION PREVIEW (5 COLS) -->
            <div class="col-lg-5 col-xl-4">
              <div class="card-summary-shell">
                <div class="summary-header">
                  <div class="d-flex align-items-center gap-2">
                    <i class="fas fa-receipt" style="color:var(--gas-orange); font-size:15px;"></i>
                    <span style="font-size:13.5px; font-weight:700; color:#B54708;">Pratinjau Transaksi</span>
                  </div>
                  <span class="badge" style="background:var(--gas-orange); color:#FFFFFF; font-size:11px; font-weight:600; padding:4px 8px; border-radius:6px;">
                    #<?php echo $id_transaksi; ?>
                  </span>
                </div>

                <div class="summary-body">
                  <!-- Anggota Card (Foto Profil Dinamis) -->
                  <div class="d-flex align-items-center gap-3 p-3 rounded-3 mb-3" style="background:#F9FAFB; border:1px solid #EAECF0;">
                    <div id="previewAvatarWrapper" style="flex-shrink:0;">
                      <?php if (!empty($fotoUrl)): ?>
                        <img id="previewAvatarImg" src="<?php echo htmlspecialchars($fotoUrl); ?>" 
                             alt="<?php echo htmlspecialchars($namaPengguna); ?>" 
                             style="width:44px; height:44px; border-radius:50%; object-fit:cover; border:1.5px solid #EAECF0; display:block;"
                             onerror="this.style.display='none'; document.getElementById('previewAvatarInit').style.display='flex';">
                        <div id="previewAvatarInit" style="display:none; width:44px; height:44px; border-radius:50%; background:#FFE4D6; color:#FF5F0A; font-weight:700; font-size:16px; align-items:center; justify-content:center; border:1.5px solid #FFD6AE;">
                          <?php echo $initialName; ?>
                        </div>
                      <?php else: ?>
                        <div id="previewAvatarInit" style="width:44px; height:44px; border-radius:50%; background:#FFE4D6; color:#FF5F0A; font-weight:700; font-size:16px; display:flex; align-items:center; justify-content:center; border:1.5px solid #FFD6AE;">
                          <?php echo $initialName; ?>
                        </div>
                      <?php endif; ?>
                    </div>
                    <div style="overflow:hidden; flex-grow:1;">
                      <div id="previewNama" style="font-size:13.5px; font-weight:700; color:#1D2939; text-overflow:ellipsis; overflow:hidden; white-space:nowrap;">
                        <?php echo htmlspecialchars($namaPengguna); ?>
                      </div>
                      <div id="previewHp" style="font-size:12px; color:#667085;">
                        <?php echo htmlspecialchars($nomorHp); ?>
                      </div>
                    </div>
                  </div>

                  <!-- Amount Preview -->
                  <div class="p-3 rounded-3 text-center mb-3" style="background:#FFFFFF; border:1.5px dashed #D0D5DD;">
                    <span style="font-size:11.5px; color:#667085; text-transform:uppercase; letter-spacing:0.5px; font-weight:600;">
                      Nominal Setoran
                    </span>
                    <div>
                      <div class="fintech-amount-preview" id="previewNominal">
                        <span class="fintech-currency-prefix">Rp</span>
                        <span class="fintech-amount-val" id="previewNominalVal"><?php echo number_format($jumlahVal, 0, ',', '.'); ?></span>
                      </div>
                    </div>
                    <div>
                      <span id="previewJenis" class="badge" style="background:#FFF4ED; color:#FF5F0A; font-size:11.5px; font-weight:500; padding:4px 10px; border-radius:10px;">
                        <?php echo htmlspecialchars($jenisTabungan ?: 'Tabungan'); ?>
                      </span>
                    </div>
                  </div>

                  <!-- Breakdown Details -->
                  <div class="d-flex flex-column gap-2 mb-4 p-2" style="font-size:12.5px; border-top:1px solid #F2F4F7;">
                    <div class="d-flex justify-content-between text-muted">
                      <span>Tanggal Efektif:</span>
                      <span id="previewTanggal" style="color:#1D2939; font-weight:600;">
                        <?php echo date('d M Y', strtotime($tglSource)); ?>
                      </span>
                    </div>
                    <div class="d-flex justify-content-between text-muted">
                      <span>Status Transaksi:</span>
                      <span class="d-inline-flex align-items-center gap-1" style="color:#027A48; font-weight:600;">
                        <span style="width:6px; height:6px; border-radius:50%; background:#12B76A; display:inline-block;"></span>
                        <?php echo ucfirst($rawStatus); ?>
                      </span>
                    </div>
                  </div>

                  <!-- Action Buttons -->
                  <button type="button" id="btnSubmitEdit" class="btn-submit-main mb-2">
                    <i class="fas fa-save"></i>
                    <span>Simpan Perubahan</span>
                  </button>
                  <a href="index.php" class="btn-cancel-main">
                    Batal & Kembali
                  </a>
                </div>
              </div>
            </div>

          </div>
          <?php endif; ?>

        </main>
      </div>
    </div>

    <!-- SCRIPTS -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="/gas_web/assets/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
    <script src="https://npmcdn.com/flatpickr/dist/l10n/id.js"></script>
    <script src="../../../assets/plugins/notify/js/jquery.growl.js"></script>

    <script>
      $(document).ready(function() {
        // Init Flatpickr formatted dd/mm/yyyy
        flatpickr("#editTanggal", {
          dateFormat: "d/m/Y",
          locale: "id",
          allowInput: true,
          onChange: function(selectedDates, dateStr) {
            if (selectedDates.length > 0) {
              var opt = { day: 'numeric', month: 'short', year: 'numeric' };
              $('#previewTanggal').text(selectedDates[0].toLocaleDateString('id-ID', opt));
            }
          }
        });

        function formatRupiahVal(num) {
          return Number(num || 0).toLocaleString('id-ID');
        }

        function updateSummary() {
          var amt = parseFloat($('#editJumlah').val()) || 0;
          $('#previewNominalVal').text(formatRupiahVal(amt));

          var selectedJenis = $('#editJenisTabungan option:selected').text();
          if ($('#editJenisTabungan').val()) {
            $('#previewJenis').text(selectedJenis);
          }
        }

        $('#editJumlah').on('input change', updateSummary);
        $('#editJenisTabungan').on('change', updateSummary);

        // Submit form
        $('#btnSubmitEdit').on('click', function(e) {
          e.preventDefault();
          var $btn = $(this);

          var id = $('#editId').val();
          var tanggal = $('#editTanggal').val();
          var jenis = $('#editJenisTabungan').val();
          var jumlah = $('#editJumlah').val();
          var status = $('#editStatus').val();
          var ket = $('#editKeterangan').val();

          if (!tanggal || !jenis || !jumlah || parseFloat(jumlah) <= 0) {
            $.growl.error({ title: 'Validasi', message: 'Semua field bertanda bintang wajib diisi.' });
            return;
          }

          $btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Menyimpan Perubahan...');

          $.ajax({
            url: 'save_edit_masuk.php',
            type: 'POST',
            data: {
              id_mulai_nabung: id,
              tanggal: tanggal,
              jenis_tabungan: jenis,
              jumlah: jumlah,
              status: status,
              keterangan: ket
            },
            dataType: 'json',
            success: function(res) {
              if (res.success) {
                $.growl.notice({ title: 'Berhasil ✓', message: 'Data setoran berhasil diperbarui!' });
                setTimeout(function() {
                  window.location.href = 'index.php';
                }, 1200);
              } else {
                $btn.prop('disabled', false).html('<i class="fas fa-save"></i> Simpan Perubahan');
                $.growl.error({ title: 'Gagal', message: res.message || 'Gagal menyimpan perubahan' });
              }
            },
            error: function() {
              $btn.prop('disabled', false).html('<i class="fas fa-save"></i> Simpan Perubahan');
              $.growl.error({ title: 'Error', message: 'Gagal menghubungi server' });
            }
          });
        });
      });
    </script>
  </body>
</html>
