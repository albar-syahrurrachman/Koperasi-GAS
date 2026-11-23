<?php
include "../dashboard/head.php";
?>
<link rel="stylesheet" href="/gas_web/assets/plugins/bootstrap-datepicker/bootstrap-datepicker.css">
<?php
include "../dashboard/icon.php";
include "../dashboard/header.php";

$success = isset($_GET['success']) ? trim($_GET['success']) : '';
$error = isset($_GET['error']) ? trim($_GET['error']) : '';
?>
<div class="container-fluid">
  <div class="row">
    <?php include "../dashboard/menu.php"; ?>

    <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 py-4" style="background:#F8F9FA; min-height:100vh;">
      
      <!-- TOP BREADCRUMB & HEADER -->
      <div class="mb-4">
        <!-- Breadcrumb -->
        <nav aria-label="breadcrumb">
          <ol class="breadcrumb mb-2" style="font-size:12.5px;">
            <li class="breadcrumb-item"><a href="../dashboard/" class="text-decoration-none" style="color:#667085;">Dashboard</a></li>
            <li class="breadcrumb-item"><a href="approval_users.php" class="text-decoration-none" style="color:#667085;">Semua Pengguna</a></li>
            <li class="breadcrumb-item active" aria-current="page" style="color:#FF5F0A; font-weight:600;">Tambah Pengguna Manual</li>
          </ol>
        </nav>

        <!-- Page Header -->
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
          <div>
            <h4 class="mb-1" style="font-weight:700; color:#101828; letter-spacing:-0.4px;">Tambah Pengguna Manual</h4>
            <p class="mb-0" style="font-size:13.5px; color:#667085;">Lengkapi data identitas anggota dan unggah berkas KYC untuk pendaftaran manual</p>
          </div>
          <div>
            <a href="approval_users.php" class="btn btn-sm d-inline-flex align-items-center shadow-none" 
               style="gap:6px !important; border:1px solid #D0D5DD; background:#FFFFFF; color:#344054; font-weight:500; font-size:13px; border-radius:8px; padding:8px 16px; box-shadow:0 1px 2px rgba(16,24,40,0.05);">
              <i class="fe fe-arrow-left" style="font-size:14px;"></i> Kembali ke Semua Pengguna
            </a>
          </div>
        </div>
      </div>

      <!-- ALERTS -->
      <div id="alertContainer">
        <?php if ($success): ?>
        <div class="alert alert-success d-flex align-items-center gap-2 mb-4" style="border-radius:10px; font-size:13.5px; background:#ECFDF3; border-color:#A6F4C5; color:#027A48;">
          <i class="fe fe-check-circle" style="font-size:16px;"></i>
          <span><?php echo htmlspecialchars($success, ENT_QUOTES, 'UTF-8'); ?></span>
        </div>
        <?php endif; ?>
        <?php if (!empty($error)): ?>
        <div class="alert alert-danger d-flex align-items-center gap-2 mb-4" style="border-radius:10px; font-size:13.5px; background:#FEF3F2; border-color:#FECDCA; color:#B42318;">
          <i class="fe fe-alert-circle" style="font-size:16px;"></i>
          <span><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></span>
        </div>
        <?php endif; ?>
      </div>

      <form id="tambahPenggunaForm" action="tambah_pengguna_process.php" method="post" enctype="multipart/form-data" novalidate>
        <input type="hidden" name="is_ajax" value="1">
        
        <div class="row g-4 align-items-stretch">
          <!-- BAGIAN 1: INFORMASI PRIBADI & AKUN (CARD KIRI) -->
          <div class="col-12 col-xl-7">
            <div class="card shadow-sm h-100" style="border:1px solid #EAECF0; border-radius:14px; background:#FFFFFF; overflow:hidden;">
              <div class="card-header bg-white p-3 p-md-4 border-bottom" style="border-color:#EAECF0 !important;">
                <div class="d-flex align-items-center" style="gap:12px !important;">
                  <div style="width:38px; height:38px; border-radius:10px; background:#FFF0E6; color:#FF5F0A; display:flex; align-items:center; justify-content:center; font-size:17px; flex-shrink:0;">
                    <i class="fe fe-user"></i>
                  </div>
                  <div>
                    <h6 class="mb-0" style="font-weight:700; color:#101828; font-size:15px;">Informasi Pribadi & Akun</h6>
                    <small style="color:#667085; font-size:12.5px;">Masukkan identitas dasar pengguna sesuai kartu identitas</small>
                  </div>
                </div>
              </div>

              <div class="card-body p-3 p-md-4 d-flex flex-column justify-content-between">
                <div class="row g-3">
                  <!-- Nama Lengkap -->
                  <div class="col-12 col-md-6">
                    <label class="form-label field-label">
                      Nama Lengkap <span class="required-star">*</span>
                    </label>
                    <div class="field-control-icon">
                      <i class="fe fe-user field-icon"></i>
                      <input id="namaLengkap" type="text" name="nama_lengkap" class="form-control field-input" required minlength="3" 
                             placeholder="Contoh: Gustira Panduwinata" />
                    </div>
                  </div>

                  <!-- Nomor HP -->
                  <div class="col-12 col-md-6">
                    <label class="form-label field-label">
                      Nomor HP <span class="required-star">*</span>
                    </label>
                    <div class="field-control-icon">
                      <i class="fe fe-phone field-icon"></i>
                      <input id="nomorHp" type="tel" name="no_hp" class="form-control field-input" required minlength="10" maxlength="13" 
                             placeholder="Contoh: 081234567890" autocomplete="off" inputmode="numeric" />
                    </div>
                    <!-- Live feedback nomor HP -->
                    <div id="hpFeedback" class="field-hint" style="display:none;"></div>
                  </div>

                  <!-- Kata Sandi dengan Tombol Acak Sandi Terintegrasi (Professional Docked Button) -->
                  <div class="col-12 col-md-6">
                    <label class="form-label field-label">
                      Kata Sandi <span class="required-star">*</span>
                    </label>
                    <div class="field-group-pass" id="passContainer">
                      <span class="field-group-addon-left">
                        <i class="fe fe-lock"></i>
                      </span>
                      <input type="password" class="form-control field-input-pass" id="kata_sandi" name="kata_sandi" 
                             placeholder="Kata sandi" autocomplete="new-password" required minlength="6">
                      <button type="button" class="btn btn-addon-eye shadow-none" id="togglePassword" title="Lihat Sandi">
                        <i class="fe fe-eye" id="eyeIcon"></i>
                      </button>
                      <button type="button" class="btn btn-addon-gen shadow-none" id="btnGenPassword" title="Acak Sandi Otomatis">
                        <i class="fe fe-refresh-cw"></i>
                        <span>Acak Sandi</span>
                      </button>
                    </div>
                    <div id="passFeedback" class="field-hint">Min. 6 karakter. Sandi ini akan digunakan anggota untuk login pertama kali.</div>
                  </div>

                  <!-- Tanggal Lahir (Format: dd/mm/yyyy) -->
                  <div class="col-12 col-md-6">
                    <label class="form-label field-label">
                      Tanggal Lahir (dd/mm/yyyy) <span class="required-star">*</span>
                    </label>
                    <div class="field-control-icon">
                      <i class="fe fe-calendar field-icon" style="cursor:pointer;" id="iconCalendar"></i>
                      <input type="text" id="tanggalLahir" name="tanggal_lahir" class="form-control field-input" required 
                             placeholder="dd/mm/yyyy" autocomplete="off" maxlength="10" inputmode="numeric" />
                    </div>
                    <div class="field-hint">Format tanggal: hari/bulan/tahun (Contoh: 23/04/1998)</div>
                  </div>

                  <!-- Alamat Domisili -->
                  <div class="col-12">
                    <label class="form-label field-label">
                      Alamat Domisili Lengkap <span class="required-star">*</span>
                    </label>
                    <div class="field-control-icon">
                      <i class="fe fe-map-pin field-icon" style="top:22px;"></i>
                      <textarea id="alamatDomisili" name="alamat_domisili" class="form-control field-input-textarea" rows="3" required minlength="10" 
                                placeholder="Masukkan nama jalan, nomor rumah, RT/RW, kelurahan, kecamatan, kota/kabupaten"></textarea>
                    </div>
                  </div>

                  <!-- Status Akun Langsung Disetujui Toggle (GAS ORANGE BRANDED) -->
                  <div class="col-12 mt-2">
                    <div class="p-3" style="background:#F9FAFB; border:1px solid #EAECF0; border-radius:10px;">
                      <div class="form-check form-switch d-flex align-items-center justify-content-between p-0 m-0">
                        <div>
                          <label class="form-check-label" for="switchStatusAkun" style="font-size:13px; font-weight:600; color:#101828; cursor:pointer;">
                            Langsung Aktifkan Akun (Disetujui)
                          </label>
                          <div style="font-size:12px; color:#667085; margin-top:2px;">
                            Pengguna langsung berstatus aktif dan dapat langsung masuk ke aplikasi
                          </div>
                        </div>
                        <input class="form-check-input ms-3" type="checkbox" role="switch" id="switchStatusAkun" name="status_akun" value="verified" checked>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>

          <!-- BAGIAN 2: BERKAS DOKUMEN KYC (CARD KANAN) -->
          <div class="col-12 col-xl-5">
            <div class="card shadow-sm h-100" style="border:1px solid #EAECF0; border-radius:14px; background:#FFFFFF; overflow:hidden;">
              <div class="card-header bg-white p-3 p-md-4 border-bottom" style="border-color:#EAECF0 !important;">
                <div class="d-flex align-items-center" style="gap:12px !important;">
                  <div style="width:38px; height:38px; border-radius:10px; background:#ECFDF3; color:#027A48; display:flex; align-items:center; justify-content:center; font-size:17px; flex-shrink:0;">
                    <i class="fe fe-shield"></i>
                  </div>
                  <div>
                    <h6 class="mb-0" style="font-weight:700; color:#101828; font-size:15px;">Dokumen Identitas (KYC)</h6>
                    <small style="color:#667085; font-size:12.5px;">Unggah berkas verifikasi identitas fisik anggota</small>
                  </div>
                </div>
              </div>

              <div class="card-body p-3 p-md-4 d-flex flex-column justify-content-between">
                <div class="row g-3">
                  <!-- DROPZONE FOTO KTP -->
                  <div class="col-12">
                    <label class="form-label field-label">
                      Foto KTP <span class="required-star">*</span>
                    </label>
                    <div class="dropzone-area" id="ktpDropzone">
                      <input id="foto_ktp" type="file" name="foto_ktp" accept="image/jpeg,image/png,image/heic" required style="display:none;" />
                      
                      <!-- Default Placeholder View -->
                      <div class="dropzone-empty py-2" id="ktpEmptyState">
                        <div class="dropzone-icon" style="background:#FFF0E6; color:#FF5F0A;">
                          <i class="fe fe-credit-card"></i>
                        </div>
                        <div style="font-weight:600; font-size:13px; color:#101828; margin-top:8px;">
                          <span style="color:#FF5F0A; text-decoration:underline;">Pilih Foto KTP</span> atau seret file ke sini
                        </div>
                        <div style="font-size:11.5px; color:#667085; margin-top:2px;">Format JPG, PNG, atau HEIC (Maksimal 15MB)</div>
                      </div>

                      <!-- Preview State View -->
                      <div class="dropzone-preview" id="ktpPreviewState" style="display:none;">
                        <img id="preview_ktp" src="" alt="Pratinjau KTP" class="img-fluid rounded mb-2" style="max-height:130px; object-fit:cover; border:1px solid #EAECF0;" />
                        <div class="d-flex align-items-center justify-content-between p-2 rounded" style="background:#FFFFFF; border:1px solid #EAECF0; font-size:12px;">
                          <div class="d-flex align-items-center text-truncate me-2" style="gap:6px;">
                            <i class="fe fe-image text-muted"></i>
                            <span id="ktpFileName" class="text-truncate fw-medium text-dark">ktp.jpg</span>
                            <span id="ktpFileSize" class="badge bg-light text-muted border">1.2 MB</span>
                          </div>
                          <button type="button" id="btnRemoveKtp" class="btn btn-sm btn-outline-danger p-1" style="line-height:1; font-size:11px;" title="Ganti Berkas">
                            <i class="fe fe-trash-2"></i> Ganti
                          </button>
                        </div>
                      </div>
                    </div>
                  </div>

                  <!-- DROPZONE FOTO SELFIE DENGAN KTP -->
                  <div class="col-12">
                    <label class="form-label field-label">
                      Foto Selfie dengan KTP <span class="required-star">*</span>
                    </label>
                    <div class="dropzone-area" id="selfieDropzone">
                      <input id="foto_selfie" type="file" name="foto_selfie" accept="image/jpeg,image/png,image/heic" required style="display:none;" />
                      
                      <!-- Default Placeholder View -->
                      <div class="dropzone-empty py-2" id="selfieEmptyState">
                        <div class="dropzone-icon" style="background:#ECFDF3; color:#027A48;">
                          <i class="fe fe-camera"></i>
                        </div>
                        <div style="font-weight:600; font-size:13px; color:#101828; margin-top:8px;">
                          <span style="color:#027A48; text-decoration:underline;">Pilih Foto Selfie</span> atau seret foto ke sini
                        </div>
                        <div style="font-size:11.5px; color:#667085; margin-top:2px;">Wajah dan KTP harus terlihat jelas dan tidak buram</div>
                      </div>

                      <!-- Preview State View -->
                      <div class="dropzone-preview" id="selfiePreviewState" style="display:none;">
                        <img id="preview_selfie" src="" alt="Pratinjau Selfie" class="img-fluid rounded mb-2" style="max-height:130px; object-fit:cover; border:1px solid #EAECF0;" />
                        <div class="d-flex align-items-center justify-content-between p-2 rounded" style="background:#FFFFFF; border:1px solid #EAECF0; font-size:12px;">
                          <div class="d-flex align-items-center text-truncate me-2" style="gap:6px;">
                            <i class="fe fe-image text-muted"></i>
                            <span id="selfieFileName" class="text-truncate fw-medium text-dark">selfie.jpg</span>
                            <span id="selfieFileSize" class="badge bg-light text-muted border">1.5 MB</span>
                          </div>
                          <button type="button" id="btnRemoveSelfie" class="btn btn-sm btn-outline-danger p-1" style="line-height:1; font-size:11px;" title="Ganti Berkas">
                            <i class="fe fe-trash-2"></i> Ganti
                          </button>
                        </div>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>

          <!-- UNIFIED FULL-WIDTH FOOTER ACTION BAR (PROFESSIONAL FINTECH STANDARD) -->
          <div class="col-12 mt-2">
            <div class="card shadow-sm" style="border:1px solid #EAECF0; border-radius:14px; background:#FFFFFF;">
              <div class="card-body p-3 px-md-4 d-flex justify-content-between align-items-center flex-wrap gap-3">
                <!-- Helper Note on the Left -->
                <div class="d-flex align-items-center text-muted" style="font-size:13px; gap:8px;">
                  <i class="fe fe-info text-primary" style="font-size:16px;"></i>
                  <span>Pastikan semua data identitas anggota dan berkas foto KYC telah sesuai sebelum disimpan.</span>
                </div>

                <!-- Action Buttons on the Right -->
                <div class="d-flex align-items-center ms-auto" style="gap:10px;">
                  <a href="approval_users.php" class="btn btn-light shadow-none" 
                     style="border:1px solid #D0D5DD; color:#344054; font-weight:500; font-size:13.5px; border-radius:8px; padding:8px 18px;">
                    Batal
                  </a>
                  <button type="submit" id="btnSubmitForm" class="btn d-inline-flex align-items-center shadow-none text-white" 
                          style="background:#FF5F0A; font-weight:600; font-size:13.5px; border-radius:8px; border:1px solid #FF5F0A; padding:8px 24px; gap:8px !important; box-shadow:0 1px 3px rgba(255,95,10,0.3);">
                    <i class="fe fe-user-plus" style="font-size:15px;"></i>
                    <span id="btnSubmitText">Simpan Data Pengguna</span>
                  </button>
                </div>
              </div>
            </div>
          </div>
        </div>
      </form>
    </main>
  </div>
</div>

<!-- MODAL SUKSES & KIRIM WHATSAPP (POPUP MODERN) -->
<div class="modal fade" id="modalUserSuccess" tabindex="-1" aria-labelledby="modalUserSuccessLabel" aria-hidden="true" data-bs-backdrop="static">
  <div class="modal-dialog modal-dialog-centered" style="max-width:440px;">
    <div class="modal-content" style="border-radius:16px; border:none; box-shadow:0 20px 40px rgba(0,0,0,0.15); overflow:hidden;">
      <div class="modal-body p-4 text-center">
        <!-- Success Icon Animation Container -->
        <div class="mx-auto mb-3" style="width:64px; height:64px; border-radius:50%; background:#ECFDF3; color:#12B76A; display:flex; align-items:center; justify-content:center; font-size:32px; border:4px solid #D1FADF;">
          <i class="fe fe-check"></i>
        </div>
        
        <h5 class="modal-title mb-1" id="modalUserSuccessLabel" style="font-weight:700; color:#101828;">Pendaftaran Berhasil!</h5>
        <p class="text-muted mb-3" style="font-size:13px;">Akun anggota telah resmi dibuat dan aktif di sistem Koperasi GAS.</p>

        <!-- Credentials Detail Box -->
        <div class="text-start p-3 rounded mb-3" style="background:#F9FAFB; border:1px solid #EAECF0;">
          <div class="d-flex justify-content-between align-items-center mb-2 pb-2 border-bottom">
            <span class="text-muted" style="font-size:12px;">Nama Anggota:</span>
            <span id="succNama" class="fw-semibold text-dark" style="font-size:13px;">-</span>
          </div>
          <div class="d-flex justify-content-between align-items-center mb-2 pb-2 border-bottom">
            <span class="text-muted" style="font-size:12px;">Nomor HP:</span>
            <span id="succHp" class="fw-semibold text-dark" style="font-size:13px;">-</span>
          </div>
          <div class="d-flex justify-content-between align-items-center">
            <span class="text-muted" style="font-size:12px;">Kata Sandi:</span>
            <div class="d-flex align-items-center" style="gap:6px;">
              <code id="succPassword" style="font-size:13px; font-weight:700; color:#FF5F0A; background:#FFF0E6; padding:2px 8px; border-radius:6px;">-</code>
              <button type="button" id="btnCopyCreds" class="btn btn-sm btn-light border p-1" title="Salin Sandi" style="line-height:1; font-size:11px;">
                <i class="fe fe-copy"></i>
              </button>
            </div>
          </div>
        </div>

        <!-- WhatsApp Action Button -->
        <div class="d-flex flex-column gap-2">
          <a id="btnSendWa" href="#" target="_blank" class="btn w-100 d-inline-flex align-items-center justify-content-center shadow-none py-2.5" 
             style="background:#25D366; color:#FFFFFF; font-weight:600; font-size:13.5px; border-radius:8px; border:none; gap:8px !important;">
            <i class="fa-brands fa-whatsapp" style="font-size:18px;"></i> Kirim Info Akun via WhatsApp
          </a>

          <div class="d-flex gap-2 mt-1">
            <button type="button" id="btnResetAddAnother" class="btn btn-outline-secondary w-50 py-2" style="font-size:13px; font-weight:500; border-radius:8px;">
              <i class="fe fe-plus me-1"></i> Tambah Lagi
            </button>
            <a href="approval_users.php" class="btn btn-dark w-50 py-2" style="font-size:13px; font-weight:500; border-radius:8px;">
              Lihat Daftar
            </a>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<style>
  /* ── Modern Field & Floating Icon Standard ────────────────────────── */
  .field-label {
    font-size: 13px;
    font-weight: 600;
    color: #344054;
    margin-bottom: 6px;
    display: flex;
    align-items: center;
    gap: 4px;
  }
  .required-star {
    color: #FF5F0A;
    font-weight: 700;
  }
  .field-hint {
    font-size: 11.5px;
    color: #667085;
    margin-top: 4px;
  }

  .field-control-icon {
    position: relative;
    width: 100%;
  }
  .field-icon {
    position: absolute;
    left: 14px;
    top: 50%;
    transform: translateY(-50%);
    color: #98A2B3;
    font-size: 15px;
    pointer-events: none;
    transition: color 0.15s ease;
    z-index: 2;
  }
  .field-input {
    height: 44px;
    padding: 10px 14px 10px 42px !important;
    font-size: 13.5px;
    color: #101828;
    background: #FFFFFF;
    border: 1px solid #D0D5DD;
    border-radius: 8px !important;
    box-shadow: 0 1px 2px rgba(16, 24, 40, 0.05);
    transition: all 0.2s ease;
  }
  .field-input:hover {
    border-color: #98A2B3;
  }
  .field-input:focus {
    border-color: #FF5F0A !important;
    box-shadow: 0 0 0 4px rgba(255, 95, 10, 0.12) !important;
    outline: none;
  }
  .field-control-icon:focus-within .field-icon {
    color: #FF5F0A;
  }

  .field-input-textarea {
    padding: 12px 14px 12px 42px !important;
    font-size: 13.5px;
    color: #101828;
    background: #FFFFFF;
    border: 1px solid #D0D5DD;
    border-radius: 8px !important;
    box-shadow: 0 1px 2px rgba(16, 24, 40, 0.05);
    transition: all 0.2s ease;
    resize: vertical;
    min-height: 90px;
  }
  .field-input-textarea:hover {
    border-color: #98A2B3;
  }
  .field-input-textarea:focus {
    border-color: #FF5F0A !important;
    box-shadow: 0 0 0 4px rgba(255, 95, 10, 0.12) !important;
    outline: none;
  }
  .field-control-icon:focus-within .field-icon {
    color: #FF5F0A;
  }

  /* ── Password Field with Integrated Docked Buttons ─────────────────── */
  .field-group-pass {
    position: relative;
    display: flex;
    align-items: stretch;
    width: 100%;
    border: 1px solid #D0D5DD;
    border-radius: 8px !important;
    background: #FFFFFF;
    box-shadow: 0 1px 2px rgba(16, 24, 40, 0.05);
    transition: all 0.2s ease;
    overflow: hidden;
  }
  .field-group-pass:hover {
    border-color: #98A2B3;
  }
  .field-group-pass:focus-within {
    border-color: #FF5F0A !important;
    box-shadow: 0 0 0 4px rgba(255, 95, 10, 0.12) !important;
  }
  .field-group-pass:focus-within .field-group-addon-left i {
    color: #FF5F0A;
  }
  .field-group-addon-left {
    display: flex;
    align-items: center;
    padding: 0 12px 0 14px;
    color: #98A2B3;
    font-size: 15px;
    pointer-events: none;
  }
  .field-input-pass {
    height: 44px;
    border: none !important;
    box-shadow: none !important;
    padding: 10px 8px !important;
    font-size: 13.5px;
    color: #101828;
    flex: 1;
    background: transparent;
  }
  .field-input-pass:focus {
    outline: none !important;
    box-shadow: none !important;
  }
  .btn-addon-eye {
    background: transparent;
    border: none;
    color: #667085;
    padding: 0 10px;
    font-size: 14px;
    cursor: pointer;
    transition: color 0.15s ease;
  }
  .btn-addon-eye:hover {
    color: #101828;
  }
  .btn-addon-gen {
    background: #FFF0E6;
    border: none;
    border-left: 1px solid #FFE4D0;
    color: #FF5F0A;
    font-weight: 600;
    font-size: 12.5px;
    padding: 0 14px;
    display: inline-flex;
    align-items: center;
    gap: 6px;
    cursor: pointer;
    transition: all 0.15s ease;
    white-space: nowrap;
  }
  .btn-addon-gen:hover {
    background: #FFE4D0;
    color: #E04E00;
  }

  /* ── GAS Brand Custom Switch (ORANGE) ─────────────────────────────── */
  .form-switch .form-check-input {
    width: 42px !important;
    height: 22px !important;
    cursor: pointer !important;
    border-color: #D0D5DD !important;
    background-color: #E4E7EC !important;
    background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='-4 -4 8 8'%3e%3ccircle r='3' fill='%2398A2B3'/%3e%3c/svg%3e") !important;
    transition: all 0.2s ease-in-out;
  }
  .form-switch .form-check-input:checked {
    background-color: #FF5F0A !important;
    border-color: #FF5F0A !important;
    background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='-4 -4 8 8'%3e%3ccircle r='3' fill='%23fff'/%3e%3c/svg%3e") !important;
    box-shadow: 0 0 0 3px rgba(255, 95, 10, 0.2) !important;
  }

  /* ── Dropzone Styling ─────────────────────────────────────────────── */
  .dropzone-area {
    border: 2px dashed #D0D5DD;
    border-radius: 12px;
    background: #FAFAFA;
    padding: 16px 14px;
    text-align: center;
    cursor: pointer;
    transition: all 0.2s ease;
    position: relative;
  }
  .dropzone-area:hover, .dropzone-area.dragover {
    border-color: #FF5F0A;
    background: #FFF9F5;
  }
  .dropzone-icon {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    margin: 0 auto;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 18px;
    box-shadow: 0 1px 3px rgba(16,24,40,0.06);
  }

  .error-message {
    color: #D92D20;
    font-size: 11.5px;
    font-weight: 500;
    margin-top: 4px;
    display: block;
  }
  .is-invalid-input {
    border-color: #FDA29B !important;
  }

  /* ── Datepicker Styling Modern Gas Orange ────────────────────────── */
  .datepicker {
    border-radius: 12px !important;
    box-shadow: 0 10px 25px rgba(16, 24, 40, 0.12) !important;
    border: 1px solid #EAECF0 !important;
    padding: 12px !important;
    font-size: 13px !important;
    background: #FFFFFF !important;
    z-index: 9999 !important;
  }
  .datepicker table tr th {
    color: #475467 !important;
    font-weight: 600 !important;
    font-size: 12px !important;
    padding: 6px !important;
  }
  .datepicker table tr td {
    padding: 7px !important;
    border-radius: 6px !important;
    transition: all 0.15s ease !important;
  }
  .datepicker table tr td.day:hover {
    background-color: #F2F4F7 !important;
  }
  .datepicker table tr td.active,
  .datepicker table tr td.active:hover,
  .datepicker table tr td.active.disabled,
  .datepicker table tr td.active.disabled:hover {
    background-color: #FF5F0A !important;
    background-image: none !important;
    border-color: #FF5F0A !important;
    color: #FFFFFF !important;
    font-weight: 700 !important;
    box-shadow: 0 1px 3px rgba(255,95,10,0.3) !important;
  }
  .datepicker table tr td.today {
    background-color: #FFF0E6 !important;
    color: #FF5F0A !important;
    font-weight: 600 !important;
  }
  .datepicker .datepicker-switch:hover,
  .datepicker .prev:hover,
  .datepicker .next:hover,
  .datepicker tfoot tr th:hover {
    background: #F2F4F7 !important;
    border-radius: 6px !important;
  }

</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
  var form = document.getElementById('tambahPenggunaForm');
  var namaLengkap = document.getElementById('namaLengkap');
  var nomorHp = document.getElementById('nomorHp');
  var kataSandi = document.getElementById('kata_sandi');
  var tanggalLahir = document.getElementById('tanggalLahir');
  var alamatDomisili = document.getElementById('alamatDomisili');
  var fotoKtp = document.getElementById('foto_ktp');
  var fotoSelfie = document.getElementById('foto_selfie');
  var switchStatusAkun = document.getElementById('switchStatusAkun');
  var btnSubmit = document.getElementById('btnSubmitForm');
  var btnSubmitText = document.getElementById('btnSubmitText');
  var btnGenPassword = document.getElementById('btnGenPassword');
  var togglePassword = document.getElementById('togglePassword');
  var eyeIcon = document.getElementById('eyeIcon');
  var hpFeedback = document.getElementById('hpFeedback');

  // Dropzone Elements
  var ktpDropzone = document.getElementById('ktpDropzone');
  var ktpEmptyState = document.getElementById('ktpEmptyState');
  var ktpPreviewState = document.getElementById('ktpPreviewState');
  var previewKtp = document.getElementById('preview_ktp');
  var ktpFileName = document.getElementById('ktpFileName');
  var ktpFileSize = document.getElementById('ktpFileSize');
  var btnRemoveKtp = document.getElementById('btnRemoveKtp');

  var selfieDropzone = document.getElementById('selfieDropzone');
  var selfieEmptyState = document.getElementById('selfieEmptyState');
  var selfiePreviewState = document.getElementById('selfiePreviewState');
  var previewSelfie = document.getElementById('preview_selfie');
  var selfieFileName = document.getElementById('selfieFileName');
  var selfieFileSize = document.getElementById('selfieFileSize');
  var btnRemoveSelfie = document.getElementById('btnRemoveSelfie');

  // Success Modal Elements
  var modalEl = document.getElementById('modalUserSuccess');
  var successModal = modalEl ? new bootstrap.Modal(modalEl) : null;
  var succNama = document.getElementById('succNama');
  var succHp = document.getElementById('succHp');
  var succPassword = document.getElementById('succPassword');
  var btnSendWa = document.getElementById('btnSendWa');
  var btnCopyCreds = document.getElementById('btnCopyCreds');
  var btnResetAddAnother = document.getElementById('btnResetAddAnother');

  var isPhoneAvailable = true;
  var checkPhoneTimer = null;

  // ── AUTO-FORMAT MASK TANGGAL LAHIR (dd/mm/yyyy) ──────────────────────
  if (tanggalLahir) {
    tanggalLahir.addEventListener('input', function(e) {
      var v = this.value.replace(/[^0-9]/g, '');
      if (v.length > 8) v = v.slice(0, 8);
      var formatted = '';
      if (v.length > 0) {
        formatted = v.slice(0, 2);
        if (v.length > 2) {
          formatted += '/' + v.slice(2, 4);
          if (v.length > 4) {
            formatted += '/' + v.slice(4, 8);
          }
        }
      }
      this.value = formatted;
      clearFieldError(tanggalLahir);
    });

    var iconCalendar = document.getElementById('iconCalendar');
    if (iconCalendar) {
      iconCalendar.addEventListener('click', function() {
        tanggalLahir.focus();
        if (typeof $ !== 'undefined' && $.fn.datepicker) {
          $(tanggalLahir).datepicker('show');
        }
      });
    }
  }


  // ── 1. PASSWORD GENERATOR ──────────────────────────────────────────
  if (btnGenPassword) {
    btnGenPassword.addEventListener('click', function(e) {
      e.preventDefault();
      // Generates readable strong password e.g. Gas78492
      var randDigits = Math.floor(10000 + Math.random() * 90000);
      var genPass = 'Gas' + randDigits;
      kataSandi.value = genPass;
      kataSandi.type = 'text';
      if (eyeIcon) eyeIcon.className = 'fe fe-eye-off';
      clearFieldError(kataSandi);

      // Feedback animation
      var passFeedback = document.getElementById('passFeedback');
      if (passFeedback) {
        passFeedback.innerHTML = '<span class="text-success fw-medium"><i class="fe fe-check me-1"></i>Sandi berhasil diacak: <strong>' + genPass + '</strong></span>';
      }
    });
  }

  // Toggle Password Visibility
  if (togglePassword) {
    togglePassword.addEventListener('click', function(e) {
      e.preventDefault();
      var isPass = (kataSandi.type === 'password');
      kataSandi.type = isPass ? 'text' : 'password';
      if (eyeIcon) eyeIcon.className = isPass ? 'fe fe-eye-off' : 'fe fe-eye';
    });
  }

  // ── 2. REAL-TIME DUPLICATE PHONE CHECK ─────────────────────────────
  if (nomorHp) {
    nomorHp.addEventListener('input', function() {
      var cleaned = this.value.replace(/[^0-9]/g, '');
      if (cleaned !== this.value) this.value = cleaned;
      clearFieldError(nomorHp);

      clearTimeout(checkPhoneTimer);
      if (cleaned.length < 10) {
        hpFeedback.style.display = 'none';
        isPhoneAvailable = false;
        return;
      }

      hpFeedback.style.display = 'block';
      hpFeedback.innerHTML = '<span class="text-muted"><i class="fe fe-loader spinner-border spinner-border-sm me-1" style="width:10px;height:10px;"></i>Memeriksa ketersediaan nomor...</span>';

      checkPhoneTimer = setTimeout(function() {
        fetch('check_phone.php?no_hp=' + encodeURIComponent(cleaned))
          .then(function(r) { return r.json(); })
          .then(function(res) {
            if (res.available) {
              isPhoneAvailable = true;
              hpFeedback.innerHTML = '<span class="text-success fw-medium"><i class="fe fe-check-circle me-1"></i>Nomor HP tersedia untuk didaftarkan</span>';
            } else {
              isPhoneAvailable = false;
              hpFeedback.innerHTML = '<span class="text-danger fw-medium"><i class="fe fe-alert-circle me-1"></i>' + (res.message || 'Nomor HP sudah terdaftar!') + '</span>';
            }
          })
          .catch(function() {
            hpFeedback.style.display = 'none';
            isPhoneAvailable = true;
          });
      }, 400);
    });
  }

  // Format Helper
  function formatBytes(bytes) {
    if (bytes === 0) return '0 B';
    var k = 1024;
    var sizes = ['B', 'KB', 'MB'];
    var i = Math.floor(Math.log(bytes) / Math.log(k));
    return parseFloat((bytes / Math.pow(k, i)).toFixed(1)) + ' ' + sizes[i];
  }

  // ── 3. DROPZONE HANDLERS (KTP & SELFIE) ─────────────────────────────
  function setupDropzone(dropzone, input, emptyState, previewState, previewImg, fileNameEl, fileSizeEl, removeBtn) {
    dropzone.addEventListener('click', function(e) {
      if (e.target === removeBtn || removeBtn.contains(e.target)) return;
      input.click();
    });

    ['dragenter', 'dragover'].forEach(function(eventName) {
      dropzone.addEventListener(eventName, function(e) {
        e.preventDefault();
        e.stopPropagation();
        dropzone.classList.add('dragover');
      }, false);
    });

    ['dragleave', 'drop'].forEach(function(eventName) {
      dropzone.addEventListener(eventName, function(e) {
        e.preventDefault();
        e.stopPropagation();
        dropzone.classList.remove('dragover');
      }, false);
    });

    dropzone.addEventListener('drop', function(e) {
      var dt = e.dataTransfer;
      var files = dt.files;
      if (files && files.length > 0) {
        input.files = files;
        handleFileSelect(files[0]);
      }
    });

    input.addEventListener('change', function(e) {
      if (this.files && this.files[0]) {
        handleFileSelect(this.files[0]);
      }
    });

    function handleFileSelect(file) {
      clearFieldError(input);
      if (file.size > 15 * 1024 * 1024) {
        showFieldError(input, 'Ukuran berkas melebihi batas 15MB!');
        resetFile();
        return;
      }
      previewImg.src = URL.createObjectURL(file);
      fileNameEl.textContent = file.name;
      fileSizeEl.textContent = formatBytes(file.size);
      emptyState.style.display = 'none';
      previewState.style.display = 'block';
    }

    function resetFile() {
      input.value = '';
      previewImg.src = '';
      emptyState.style.display = 'block';
      previewState.style.display = 'none';
    }

    removeBtn.addEventListener('click', function(e) {
      e.stopPropagation();
      resetFile();
    });
  }

  setupDropzone(ktpDropzone, fotoKtp, ktpEmptyState, ktpPreviewState, previewKtp, ktpFileName, ktpFileSize, btnRemoveKtp);
  setupDropzone(selfieDropzone, fotoSelfie, selfieEmptyState, selfiePreviewState, previewSelfie, selfieFileName, selfieFileSize, btnRemoveSelfie);

  // ── 4. VALIDASI FORM & ERROR HANDLING ───────────────────────────────
  function clearFieldError(field) {
    if (!field) return;
    var container = field.closest('.field-control-icon') || field.closest('.field-group-pass') || field.closest('.dropzone-area') || field;
    container.classList.remove('is-invalid-input');
    var parent = container.parentElement;
    var err = parent.querySelector('.error-message');
    if (err) err.remove();
  }

  function showFieldError(field, message) {
    if (!field) return;
    clearFieldError(field);
    var container = field.closest('.field-control-icon') || field.closest('.field-group-pass') || field.closest('.dropzone-area') || field;
    container.classList.add('is-invalid-input');
    var errorElement = document.createElement('small');
    errorElement.className = 'error-message';
    errorElement.textContent = message;
    container.insertAdjacentElement('afterend', errorElement);
  }

  function validateForm() {
    var valid = true;
    var firstInvalid = null;
    var namaVal = namaLengkap.value.trim();
    var hpVal = nomorHp.value.trim();
    var passVal = kataSandi.value;
    var tglVal = tanggalLahir.value;
    var alamatVal = alamatDomisili.value.trim();

    if (!namaVal || namaVal.length < 3) {
      showFieldError(namaLengkap, 'Nama lengkap wajib diisi minimal 3 karakter');
      valid = false;
      firstInvalid = firstInvalid || namaLengkap;
    }
    if (!hpVal || hpVal.length < 10) {
      showFieldError(nomorHp, 'Nomor HP minimal 10 digit angka');
      valid = false;
      firstInvalid = firstInvalid || nomorHp;
    } else if (!isPhoneAvailable) {
      showFieldError(nomorHp, 'Nomor HP sudah terdaftar pada pengguna lain');
      valid = false;
      firstInvalid = firstInvalid || nomorHp;
    }
    if (!passVal || passVal.length < 6) {
      showFieldError(kataSandi, 'Kata sandi minimal 6 karakter');
      valid = false;
      firstInvalid = firstInvalid || kataSandi;
    }
    if (!tglVal) {
      showFieldError(tanggalLahir, 'Tanggal lahir wajib diisi (dd/mm/yyyy)');
      valid = false;
      firstInvalid = firstInvalid || tanggalLahir;
    } else {
      var parts = tglVal.split('/');
      var isFormatOk = false;
      if (parts.length === 3 && parts[0].length === 2 && parts[1].length === 2 && parts[2].length === 4) {
        var day = parseInt(parts[0], 10);
        var month = parseInt(parts[1], 10);
        var year = parseInt(parts[2], 10);
        if (day >= 1 && day <= 31 && month >= 1 && month <= 12 && year >= 1920 && year <= 2030) {
          isFormatOk = true;
        }
      }
      if (!isFormatOk) {
        showFieldError(tanggalLahir, 'Format tanggal tidak valid. Gunakan format dd/mm/yyyy (contoh: 23/04/1998)');
        valid = false;
        firstInvalid = firstInvalid || tanggalLahir;
      }
    }
    if (!alamatVal || alamatVal.length < 10) {
      showFieldError(alamatDomisili, 'Alamat domisili lengkap wajib diisi minimal 10 karakter');
      valid = false;
      firstInvalid = firstInvalid || alamatDomisili;
    }
    if (!fotoKtp.files || fotoKtp.files.length === 0) {
      showFieldError(fotoKtp, 'Foto KTP wajib diunggah');
      valid = false;
      firstInvalid = firstInvalid || ktpDropzone;
    }
    if (!fotoSelfie.files || fotoSelfie.files.length === 0) {
      showFieldError(fotoSelfie, 'Foto Selfie memegang KTP wajib diunggah');
      valid = false;
      firstInvalid = firstInvalid || selfieDropzone;
    }

    if (firstInvalid) {
      firstInvalid.scrollIntoView({ behavior: 'smooth', block: 'center' });
      if (typeof firstInvalid.focus === 'function') firstInvalid.focus();
    }
    return valid;
  }

  // ── 5. AJAX SUBMIT & WHATSAPP MODAL ────────────────────────────────
  if (form) {
    form.addEventListener('submit', function(e) {
      e.preventDefault();
      if (!validateForm()) return false;

      // Loading state
      btnSubmit.disabled = true;
      btnSubmitText.textContent = 'Menyimpan & Mengunggah...';
      btnSubmit.querySelector('i').className = 'fe fe-loader spinner-border spinner-border-sm';

      var formData = new FormData(form);
      formData.set('is_ajax', '1');
      if (switchStatusAkun && !switchStatusAkun.checked) {
        formData.set('status_akun', 'pending');
      }

      fetch('tambah_pengguna_process.php', {
        method: 'POST',
        body: formData
      })
      .then(function(r) { return r.json(); })
      .then(function(res) {
        btnSubmit.disabled = false;
        btnSubmitText.textContent = 'Simpan Data Pengguna';
        btnSubmit.querySelector('i').className = 'fe fe-user-plus';

        if (res.status) {
          // Success! Show WhatsApp Modal
          var user = res.user || {};
          var nama = user.nama_lengkap || namaLengkap.value;
          var hp = user.no_hp || nomorHp.value;
          var pass = user.kata_sandi || kataSandi.value;

          succNama.textContent = nama;
          succHp.textContent = hp;
          succPassword.textContent = pass;

          // Prepare WhatsApp Link
          var cleanPhone = hp.replace(/^0/, '62');
          var waText = 'Halo ' + nama + ',\n\n' +
                       'Selamat! Akun keanggotaan Koperasi GAS Anda telah aktif.\n' +
                       'Berikut detail login aplikasi Anda:\n' +
                       '• Nomor HP: ' + hp + '\n' +
                       '• Kata Sandi: ' + pass + '\n\n' +
                       'Silakan unduh aplikasi dan segera lakukan login.\n' +
                       'Terima kasih,\nAdmin Koperasi GAS';

          btnSendWa.href = 'https://wa.me/' + cleanPhone + '?text=' + encodeURIComponent(waText);

          if (successModal) {
            successModal.show();
          } else {
            alert('Pengguna berhasil ditambahkan!');
            window.location.href = 'approval_users.php?success=' + encodeURIComponent('Pengguna berhasil ditambahkan');
          }
        } else {
          alert('Gagal menyimpan: ' + (res.message || 'Terjadi kesalahan sistem.'));
        }
      })
      .catch(function(err) {
        btnSubmit.disabled = false;
        btnSubmitText.textContent = 'Simpan Data Pengguna';
        btnSubmit.querySelector('i').className = 'fe fe-user-plus';
        alert('Terjadi kesalahan koneksi atau upload. Silakan coba kembali.');
      });
    });
  }

  // Copy password button
  if (btnCopyCreds) {
    btnCopyCreds.addEventListener('click', function() {
      var pass = succPassword.textContent;
      navigator.clipboard.writeText(pass).then(function() {
        btnCopyCreds.innerHTML = '<i class="fe fe-check text-success"></i>';
        setTimeout(function() { btnCopyCreds.innerHTML = '<i class="fe fe-copy"></i>'; }, 2000);
      });
    });
  }

  // Reset form to add another user
  if (btnResetAddAnother) {
    btnResetAddAnother.addEventListener('click', function() {
      if (successModal) successModal.hide();
      form.reset();
      btnRemoveKtp.click();
      btnRemoveSelfie.click();
      hpFeedback.style.display = 'none';
      window.scrollTo({ top: 0, behavior: 'smooth' });
    });
  }
});
</script>

<?php include "../dashboard/js.php"; ?>

<script src="/gas_web/assets/plugins/bootstrap-datepicker/bootstrap-datepicker.js"></script>
<script>
  if (typeof $ !== 'undefined' && $.fn.datepicker) {
    $('#tanggalLahir').datepicker({
      format: 'dd/mm/yyyy',
      autoclose: true,
      todayHighlight: true,
      orientation: 'bottom auto',
      container: 'body'
    }).on('changeDate', function() {
      var el = document.getElementById('tanggalLahir');
      if (el) {
        var event = new Event('input', { bubbles: true });
        el.dispatchEvent(event);
      }
    });
  }
</script>

