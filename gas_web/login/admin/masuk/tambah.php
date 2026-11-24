<!DOCTYPE html>
<html lang="id" data-bs-theme="auto">

  <?php include "../dashboard/head.php"; ?>

  <head>
    <!-- Google Fonts: Plus Jakarta Sans for Fintech & Modern Typography -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Select2 CSS, Flatpickr & Growl -->
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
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
      
      /* Input Addon Rp */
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

      /* Quick Amount Buttons */
      .quick-amount-wrap {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
        margin-top: 8px;
      }
      .btn-quick-amount {
        background: #F8FAFC;
        border: 1px solid #E2E8F0;
        border-radius: 6px;
        padding: 4px 10px;
        font-size: 11.5px;
        font-weight: 600;
        color: #475467;
        cursor: pointer;
        transition: all 0.15s;
      }
      .btn-quick-amount:hover {
        background: var(--gas-orange-subtle);
        border-color: var(--gas-orange-border);
        color: var(--gas-orange);
      }

      /* Select2 Customization */
      .select2-container--default .select2-selection--single {
        height: 44px !important;
        padding: 0 12px !important;
        font-size: 13.5px !important;
        border: 1px solid #D0D5DD !important;
        border-radius: 8px !important;
        display: flex !important;
        align-items: center !important;
        background-color: #FFFFFF !important;
        box-shadow: 0 1px 2px rgba(16, 24, 40, 0.05) !important;
      }
      .select2-container--default .select2-selection--single .select2-selection__rendered {
        line-height: 42px !important;
        padding-left: 0 !important;
        color: #101828 !important;
        font-size: 13.5px !important;
      }
      .select2-container--default .select2-selection--single .select2-selection__arrow {
        height: 42px !important;
        right: 10px !important;
      }
      .select2-container--default.select2-container--open .select2-selection--single,
      .select2-container--default.select2-container--focus .select2-selection--single {
        border-color: var(--gas-orange) !important;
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
        font-size: 13px !important;
        padding: 7px 10px !important;
      }
      .select2-results__option--highlighted[aria-selected] {
        background-color: var(--gas-orange-subtle) !important;
        color: var(--gas-orange) !important;
        font-weight: 500 !important;
      }

      /* Live Summary Card */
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
                <span style="color:#1D2939; font-weight:600;">Setor Saldo Manual</span>
              </div>
              <h4 style="font-size:22px; font-weight:700; color:#101828; margin:0; letter-spacing:-0.02em;">
                Setor Saldo Manual
              </h4>
              <p style="font-size:13px; color:#667085; margin:3px 0 0 0;">
                Pencatatan setoran tunai atau offline langsung ke saldo tabungan anggota koperasi
              </p>
            </div>
            <div>
              <a href="index.php" class="btn btn-sm" style="background:#FFFFFF; border:1px solid #D0D5DD; color:#344054; border-radius:8px; font-weight:600; font-size:12.5px; padding:7px 14px; text-decoration:none;">
                <i class="fas fa-list me-1"></i> Lihat Semua Data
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
                    <h6 style="font-size:14.5px; font-weight:700; color:#101828; margin:0;">Formulir Rincian Setoran</h6>
                    <span style="font-size:12px; color:#667085;">Lengkapi data anggota dan nominal transaksi di bawah ini</span>
                  </div>
                </div>

                <div class="card-form-body">
                  <form id="formSetorManual">
                    
                    <div class="form-section-title">1. Data Anggota Penerima</div>

                    <div class="form-group-item">
                      <label for="idPengguna" class="form-label-custom">
                        <span>Pilih Anggota <span class="req">*</span></span>
                        <span class="hint">Ketik nama atau nomor HP</span>
                      </label>
                      <select class="form-control-custom" id="idPengguna" name="id_pengguna" required style="width:100%;">
                        <option value="">-- Ketik Nama atau Nomor HP --</option>
                      </select>
                    </div>

                    <div class="form-section-title mt-4">2. Rincian Tabungan & Nominal</div>

                    <div class="form-group-item">
                      <label for="idJenisTabungan" class="form-label-custom">
                        <span>Jenis Tabungan <span class="req">*</span></span>
                      </label>
                      <select class="form-select-custom" id="idJenisTabungan" name="id_jenis_tabungan" required>
                        <option value="">-- Pilih Jenis Tabungan --</option>
                      </select>
                    </div>

                    <!-- Periode Khusus Simpanan Wajib -->
                    <div class="form-group-item" id="divBulanTahun" style="display:none;">
                      <label class="form-label-custom">Periode Simpanan Wajib</label>
                      <div class="row g-2">
                        <div class="col-md-7">
                          <select class="form-select-custom" id="bulanWajib">
                            <option value="1">Januari</option><option value="2">Februari</option>
                            <option value="3">Maret</option><option value="4">April</option>
                            <option value="5">Mei</option><option value="6">Juni</option>
                            <option value="7">Juli</option><option value="8">Agustus</option>
                            <option value="9">September</option><option value="10">Oktober</option>
                            <option value="11">November</option><option value="12">Desember</option>
                          </select>
                        </div>
                        <div class="col-md-5">
                          <input type="number" class="form-control-custom" id="tahunWajib" value="<?php echo date('Y'); ?>">
                        </div>
                      </div>
                    </div>

                    <div class="form-group-item">
                      <label for="jumlahSetor" class="form-label-custom">
                        <span>Nominal Setoran <span class="req">*</span></span>
                        <span class="hint" id="jumlahSetorHint">Min. Rp 1.000</span>
                      </label>
                      <div class="input-group-rp">
                        <span class="addon-rp">Rp</span>
                        <input type="number" class="form-control-custom text-end" id="jumlahSetor" name="jumlah" 
                               placeholder="0" min="1" max="1000000000" step="500" required>
                      </div>
                      
                      <!-- Quick Amount Pills -->
                      <div class="quick-amount-wrap" id="quickPills">
                        <button type="button" class="btn-quick-amount" data-amt="20000">+ Rp 20.000</button>
                        <button type="button" class="btn-quick-amount" data-amt="50000">+ Rp 50.000</button>
                        <button type="button" class="btn-quick-amount" data-amt="100000">+ Rp 100.000</button>
                        <button type="button" class="btn-quick-amount" data-amt="250000">+ Rp 250.000</button>
                        <button type="button" class="btn-quick-amount" data-amt="500000">+ Rp 500.000</button>
                        <button type="button" class="btn-quick-amount" data-amt="1000000">+ Rp 1.000.000</button>
                      </div>
                      <small id="jumlahSetorError" class="form-text text-danger d-none"></small>
                    </div>

                    <div class="form-section-title mt-4">3. Waktu & Catatan</div>

                    <div class="form-group-item">
                      <label for="tanggalSetor" class="form-label-custom">
                        <span>Tanggal Setoran</span>
                        <span class="hint">Format: tanggal/bulan/tahun (dd/mm/yyyy)</span>
                      </label>
                      <div class="input-group-date">
                        <input type="text" class="form-control-custom" id="tanggalSetor" name="tanggal_setor" 
                               value="<?php echo date('d/m/Y'); ?>" placeholder="dd/mm/yyyy" required>
                        <i class="fas fa-calendar-alt date-icon"></i>
                      </div>
                    </div>

                    <div class="form-group-item">
                      <label for="keteranganSetor" class="form-label-custom">
                        <span>Keterangan Transaksi</span>
                        <span class="hint">Opsional</span>
                      </label>
                      <textarea class="form-control-custom" id="keteranganSetor" name="keterangan" 
                                rows="3" placeholder="Contoh: Setoran tunai di kasir kantor pusat..."></textarea>
                    </div>

                    <input type="hidden" id="adminId" name="admin_id" value="<?php echo isset($id) ? intval($id) : ''; ?>">
                    <input type="hidden" id="hiddenNamaPengguna" name="nama_pengguna" value="">
                    <input type="hidden" id="hiddenNoHp" name="no_hp" value="">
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
                    Setor Manual
                  </span>
                </div>

                <div class="summary-body">
                  <!-- Anggota Card (Foto Profil Dinamis) -->
                  <div class="d-flex align-items-center gap-3 p-3 rounded-3 mb-3" style="background:#F9FAFB; border:1px solid #EAECF0;">
                    <div id="previewAvatarWrapper" style="flex-shrink:0;">
                      <div id="previewAvatar" style="width:44px; height:44px; border-radius:50%; background:#FFE4D6; color:#FF5F0A; font-weight:700; font-size:16px; display:flex; align-items:center; justify-content:center; border:1.5px solid #FFD6AE;">
                        ?
                      </div>
                    </div>
                    <div style="overflow:hidden; flex-grow:1;">
                      <div id="previewNama" style="font-size:13.5px; font-weight:700; color:#1D2939; text-overflow:ellipsis; overflow:hidden; white-space:nowrap;">
                        Pilih Anggota...
                      </div>
                      <div id="previewHp" style="font-size:12px; color:#667085;">
                        Nomor HP belum dipilih
                      </div>
                    </div>
                  </div>

                  <!-- Amount Preview -->
                  <div class="p-3 rounded-3 text-center mb-3" style="background:#FFFFFF; border:1.5px dashed #D0D5DD;">
                    <span style="font-size:11.5px; color:#667085; text-transform:uppercase; letter-spacing:0.5px; font-weight:600;">
                      Total Nominal Setoran
                    </span>
                    <div>
                      <div class="fintech-amount-preview" id="previewNominal">
                        <span class="fintech-currency-prefix">Rp</span>
                        <span class="fintech-amount-val" id="previewNominalVal">0</span>
                      </div>
                    </div>
                    <div>
                      <span id="previewJenis" class="badge" style="background:#F2F4F7; color:#344054; font-size:11.5px; font-weight:500; padding:4px 10px; border-radius:10px;">
                        Jenis Tabungan Belum Dipilih
                      </span>
                    </div>
                  </div>

                  <!-- Breakdown Details -->
                  <div class="d-flex flex-column gap-2 mb-4 p-2" style="font-size:12.5px; border-top:1px solid #F2F4F7;">
                    <div class="d-flex justify-content-between text-muted">
                      <span>Tanggal Efektif:</span>
                      <span id="previewTanggal" style="color:#1D2939; font-weight:600;"><?php echo date('d M Y'); ?></span>
                    </div>
                    <div class="d-flex justify-content-between text-muted">
                      <span>Petugas / Admin:</span>
                      <span style="color:#1D2939; font-weight:600;"><?php echo htmlspecialchars($nama ?? 'Admin GAS'); ?></span>
                    </div>
                    <div class="d-flex justify-content-between text-muted">
                      <span>Status Langsung:</span>
                      <span class="d-inline-flex align-items-center gap-1" style="color:#027A48; font-weight:600;">
                        <span style="width:6px; height:6px; border-radius:50%; background:#12B76A; display:inline-block;"></span>
                        Berhasil (Aktif)
                      </span>
                    </div>
                  </div>

                  <!-- Action Buttons -->
                  <button type="button" id="btnSubmitSetor" class="btn-submit-main mb-2">
                    <i class="fas fa-check-circle"></i>
                    <span>Konfirmasi & Simpan Setoran</span>
                  </button>
                  <a href="index.php" class="btn-cancel-main">
                    Batal & Kembali
                  </a>
                </div>
              </div>
            </div>

          </div>
        </main>
      </div>
    </div>

    <!-- SCRIPTS -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="/gas_web/assets/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
    <script src="https://npmcdn.com/flatpickr/dist/l10n/id.js"></script>
    <script src="../../../assets/plugins/notify/js/jquery.growl.js"></script>

    <script>
      $(document).ready(function() {
        var currentAdminId = parseInt($('#adminId').val()) || 0;
        var MAX_SETOR_MANUAL = 1000000000;

        // Init Flatpickr formatted dd/mm/yyyy
        flatpickr("#tanggalSetor", {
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

        // Init Pengguna Select2 & Jenis Tabungan
        loadPenggunaList();
        loadJenisTabunganList();

        function formatRupiahVal(num) {
          return Number(num || 0).toLocaleString('id-ID');
        }

        function updateSummary() {
          var amt = parseFloat($('#jumlahSetor').val()) || 0;
          $('#previewNominalVal').text(formatRupiahVal(amt));

          var selectedJenis = $('#idJenisTabungan option:selected').text();
          if ($('#idJenisTabungan').val()) {
            $('#previewJenis').text(selectedJenis).css({ background: '#FFF4ED', color: '#FF5F0A' });
          } else {
            $('#previewJenis').text('Jenis Tabungan Belum Dipilih').css({ background: '#F2F4F7', color: '#344054' });
          }
        }

        // Live amount listener
        $('#jumlahSetor').on('input change', updateSummary);

        // Quick amount pills
        $('.btn-quick-amount').on('click', function() {
          var addAmt = parseFloat($(this).data('amt')) || 0;
          var curAmt = parseFloat($('#jumlahSetor').val()) || 0;
          $('#jumlahSetor').val(curAmt + addAmt).trigger('input');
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
                    .attr('data-foto-url', pengguna.foto_url || '')
                    .text(pengguna.nama + (pengguna.nomor_hp ? ' (' + pengguna.nomor_hp + ')' : ''));
                  $select.append($option);
                });

                $select.select2({
                  placeholder: '-- Ketik Nama atau Nomor HP --',
                  allowClear: true,
                  width: '100%',
                  language: {
                    searching: function() { return 'Mencari anggota...'; },
                    noResults: function() { return 'Anggota tidak ditemukan'; }
                  }
                });

                $select.on('change', function() {
                  var selected = $(this).find('option:selected');
                  var nama = selected.attr('data-nama') || '';
                  var hp = selected.attr('data-hp') || '';
                  var fotoUrl = selected.attr('data-foto-url') || '';
                  
                  $('#hiddenNamaPengguna').val(nama);
                  $('#hiddenNoHp').val(hp);

                  if (nama) {
                    $('#previewNama').text(nama);
                    $('#previewHp').text(hp ? 'No. HP: ' + hp : 'Akun Aktif');
                    var initial = nama.trim().charAt(0).toUpperCase();

                    // Foto profil dinamis
                    if (fotoUrl && fotoUrl !== '') {
                      $('#previewAvatar').html('<img src="' + fotoUrl + '" alt="' + nama + '" style="width:44px; height:44px; border-radius:50%; object-fit:cover; display:block;" onerror="this.onerror=null; this.parentNode.innerHTML=\'' + initial + '\';">');
                    } else {
                      $('#previewAvatar').html(initial);
                    }
                  } else {
                    $('#previewNama').text('Pilih Anggota...');
                    $('#previewHp').text('Nomor HP belum dipilih');
                    $('#previewAvatar').html('?');
                  }
                });
              }
            }
          });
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
                $select.append($('<option></option>').attr('value', 'simpanan_pokok').attr('data-special', 'true').text('Simpanan Pokok (Rp 100.000)'));
                $select.append($('<option></option>').attr('value', 'simpanan_wajib').attr('data-special', 'true').text('Simpanan Wajib (Rp 15.000)'));

                var allowedOrder = [
                  'Dividen', 'SHU', 'Tabungan Aqiqah', 'Tabungan Daerah',
                  'Tabungan Investasi', 'Tabungan Lebaran', 'Tabungan Pelajar',
                  'Tabungan Qurban', 'Tabungan Sukarela', 'Tabungan Umrah'
                ];

                response.data.forEach(function(jenis) {
                  var rawName = ((jenis.nama_jenis || jenis.nama || '') + '').trim();
                  if (!rawName) return;
                  var displayText = rawName.replace(/^tabungan\s+simpanan\s+/i, 'Simpanan ').trim();
                  if (/^simpanan\s+sukarela$/i.test(displayText) || /^tabungan\s+reguler$/i.test(displayText)) {
                    displayText = 'Tabungan Sukarela';
                  }
                  $select.append($('<option></option>').attr('value', jenis.id || jenis.id_jenis).text(displayText));
                });
              }
            }
          });
        }

        $('#idJenisTabungan').on('change', function() {
          var val = $(this).val();
          if (val === 'simpanan_wajib') {
            $('#divBulanTahun').show();
            $('#jumlahSetor').val(15000).prop('readonly', true);
            $('#quickPills').hide();
          } else if (val === 'simpanan_pokok') {
            $('#divBulanTahun').hide();
            $('#jumlahSetor').val(100000).prop('readonly', true);
            $('#quickPills').hide();
          } else {
            $('#divBulanTahun').hide();
            $('#jumlahSetor').prop('readonly', false);
            $('#quickPills').show();
          }
          updateSummary();
        });

        // Submit Setoran Manual
        $('#btnSubmitSetor').on('click', function(e) {
          e.preventDefault();
          var $btn = $(this);

          var idPengguna = $('#idPengguna').val();
          var idJenisTabungan = $('#idJenisTabungan').val();
          var jumlah = $('#jumlahSetor').val();
          var tanggalSetor = $('#tanggalSetor').val();
          var keterangan = $('#keteranganSetor').val();
          var adminId = $('#adminId').val();

          if (!idPengguna) {
            $.growl.error({ title: 'Validasi', message: 'Silakan pilih anggota terlebih dahulu.' });
            $('#idPengguna').select2('open');
            return;
          }
          if (!idJenisTabungan) {
            $.growl.error({ title: 'Validasi', message: 'Silakan tentukan jenis tabungan.' });
            $('#idJenisTabungan').focus();
            return;
          }

          var jumlahValue = parseFloat(jumlah);
          if (!jumlah || jumlahValue <= 0) {
            $.growl.error({ title: 'Validasi', message: 'Nominal setoran harus lebih dari Rp 0.' });
            $('#jumlahSetor').focus();
            return;
          }

          var selectedJenis = $('#idJenisTabungan').find('option:selected');
          var isSpecial = selectedJenis.attr('data-special') === 'true';

          $btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Memproses Setoran...');

          if (isSpecial) {
            var payload = {
              type: idJenisTabungan,
              id_pengguna: idPengguna,
              admin_id: adminId
            };
            if (idJenisTabungan === 'simpanan_wajib') {
              payload.bulan = $('#bulanWajib').val();
              payload.tahun = $('#tahunWajib').val();
            }

            $.ajax({
              url: '/gas_web/flutter_api/admin_bayar_simpanan.php',
              type: 'POST',
              data: payload,
              dataType: 'json',
              success: function(response) {
                if (response.success) {
                  $.growl.notice({ title: 'Berhasil ✓', message: response.message || 'Pembayaran simpanan berhasil diproses.' });
                  setTimeout(function() {
                    window.location.href = 'index.php';
                  }, 1200);
                } else {
                  $btn.prop('disabled', false).html('<i class="fas fa-check-circle"></i> Konfirmasi & Simpan Setoran');
                  $.growl.error({ title: 'Gagal', message: response.message || 'Gagal memproses setoran.' });
                }
              },
              error: function(xhr) {
                $btn.prop('disabled', false).html('<i class="fas fa-check-circle"></i> Konfirmasi & Simpan Setoran');
                $.growl.error({ title: 'Error', message: 'Terjadi kesalahan sistem saat menghubungi server.' });
              }
            });
            return;
          }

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
                $.growl.notice({ title: 'Berhasil ✓', message: 'Setor saldo manual berhasil diproses ke rekening anggota!' });
                setTimeout(function() {
                  window.location.href = 'index.php';
                }, 1200);
              } else {
                $btn.prop('disabled', false).html('<i class="fas fa-check-circle"></i> Konfirmasi & Simpan Setoran');
                $.growl.error({ title: 'Gagal', message: response.message || 'Gagal melakukan setor manual.' });
              }
            },
            error: function(xhr) {
              $btn.prop('disabled', false).html('<i class="fas fa-check-circle"></i> Konfirmasi & Simpan Setoran');
              $.growl.error({ title: 'Error', message: 'Gagal menghubungi server.' });
            }
          });

        });
      });
    </script>
  </body>
</html>
