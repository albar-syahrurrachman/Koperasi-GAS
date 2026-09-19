<?php
include "../dashboard/head.php";
include "../dashboard/icon.php";
include "../dashboard/header.php";

$success = isset($_GET['success']) ? trim($_GET['success']) : '';
$error = isset($_GET['error']) ? trim($_GET['error']) : '';
?>
<div class="container-fluid">
  <div class="row">
    <?php include "../dashboard/menu.php"; ?>

    <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
      <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
        <div class="btn-toolbar mb-2 mb-md-0"></div>
      </div>

      <?php if ($success): ?>
      <div class="alert alert-success"><?php echo htmlspecialchars($success, ENT_QUOTES, 'UTF-8'); ?></div>
      <?php endif; ?>
      <?php if (!empty($error)): ?>
      <div class="alert alert-danger"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></div>
      <?php endif; ?>

      <div class="card mt-4">
        <div class="card-header" align="center">
          <h5 class="mb-0">Tambah Pengguna Manual</h5>
        </div>
        <div class="card-body">
          <form id="tambahPenggunaForm" action="tambah_pengguna_process.php" method="post" enctype="multipart/form-data">
            <div class="row g-3">
              <div class="col-md-6">
                <label class="form-label">Nama Lengkap</label>
                <input id="namaLengkap" type="text" name="nama_lengkap" class="form-control" required minlength="3" placeholder="Masukkan nama lengkap" />
              </div>
              <div class="col-md-6">
                <label class="form-label">Nomor HP</label>
                <input id="nomorHp" type="tel" name="no_hp" class="form-control" required minlength="10" maxlength="13" placeholder="08XXXXXXXXXX" autocomplete="off" inputmode="numeric" pattern="[0-9]+" title="Hanya angka yang diperbolehkan" />
              </div>
              <div class="col-md-6">
                <label class="form-label">Kata Sandi</label>
                <div class="input-group input-group-password">
                  <input type="password"
                         class="form-control"
                         id="kata_sandi"
                         name="kata_sandi"
                         placeholder="Password pengguna"
                         autocomplete="new-password"
                         required minlength="6">
                  <span class="input-group-text" id="togglePassword">
                    <i class="bi bi-eye-slash" id="eyeIcon"></i>
                  </span>
                </div>
              </div>
              <div class="col-md-6">
                <label class="form-label">Tanggal Lahir</label>
                <input type="date" name="tanggal_lahir" class="form-control" required />
              </div>
              <div class="col-12">
                <label class="form-label">Alamat Domisili</label>
                <textarea name="alamat_domisili" class="form-control" rows="3" required minlength="10" placeholder="Masukkan alamat lengkap"></textarea>
              </div>
              <div class="col-md-6">
                <label class="form-label">Foto KTP</label>
                <input id="foto_ktp" type="file" name="foto_ktp" class="form-control" accept="image/jpeg,image/png,image/heic" required />
                <div class="form-text">File JPG/PNG/HEIC, max 15MB.</div>
                <img id="preview_ktp" src="" alt="Preview Foto KTP" class="img-preview mt-3" style="display:none;" />
              </div>
              <div class="col-md-6">
                <label class="form-label">Foto Selfie dengan KTP</label>
                <input id="foto_selfie" type="file" name="foto_selfie" class="form-control" accept="image/jpeg,image/png,image/heic" required />
                <div class="form-text">File JPG/PNG/HEIC, max 15MB.</div>
                <img id="preview_selfie" src="" alt="Preview Foto Selfie" class="img-preview mt-3" style="display:none;" />
              </div>
            </div>
            <div class="mt-4">
              <button type="submit" class="btn btn-primary">Simpan Pengguna</button>
              <a href="approval_users.php" class="btn btn-secondary ms-2">Kembali ke Semua Pengguna</a>
            </div>
          </form>
        </div>
      </div>
    </main>
  </div>
</div>

<style>
  .input-group-password .form-control {
    border-right: none;
    border-left: 2px solid var(--gas-gray-300);
    border-radius: 10px 0 0 10px;
  }
  .input-group-password .input-group-text {
    border-left: none;
    border-right: 2px solid var(--gas-gray-300);
    border-radius: 0 10px 10px 0;
    cursor: pointer;
  }
  .img-preview {
    width: 100%;
    height: 180px;
    object-fit: cover;
    border: 1px solid #e0e0e0;
    border-radius: 8px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.08);
    display: none;
  }
</style>

<script>
  document.addEventListener('DOMContentLoaded', function() {
    var form = document.getElementById('tambahPenggunaForm');
    var namaLengkap = document.getElementById('namaLengkap');
    var nomorHp = document.getElementById('nomorHp');
    var kataSandi = document.getElementById('kata_sandi');
    var tanggalLahir = document.querySelector('input[name="tanggal_lahir"]');
    var alamatDomisili = document.querySelector('textarea[name="alamat_domisili"]');
    var fotoKtp = document.getElementById('foto_ktp');
    var fotoSelfie = document.getElementById('foto_selfie');
    var togglePassword = document.getElementById('togglePassword');
    var previewKtp = document.getElementById('preview_ktp');
    var previewSelfie = document.getElementById('preview_selfie');

    function clearFieldError(field) {
      if (!field) return;
      var container = field.closest('.input-group') || field;
      var next = container.nextElementSibling;
      if (next && next.classList.contains('error-message')) {
        next.remove();
      }
    }

    function showFieldError(field, message) {
      if (!field) return;
      clearFieldError(field);
      var container = field.closest('.input-group') || field;
      var next = container.nextElementSibling;
      var errorElement = document.createElement('small');
      errorElement.className = 'text-danger error-message';
      errorElement.textContent = message;
      if (next && next.classList.contains('form-text')) {
        next.insertAdjacentElement('afterend', errorElement);
      } else {
        container.insertAdjacentElement('afterend', errorElement);
      }
    }

    function clearAllErrors() {
      document.querySelectorAll('.error-message').forEach(function(el) {
        el.remove();
      });
    }

    function validateForm() {
      clearAllErrors();
      var valid = true;
      var firstInvalid = null;
      var namaValue = namaLengkap ? namaLengkap.value.trim() : '';
      var hpValue = nomorHp ? nomorHp.value.trim() : '';
      var passwordValue = kataSandi ? kataSandi.value : '';
      var alamatValue = alamatDomisili ? alamatDomisili.value.trim() : '';

      if (!namaValue || namaValue.length < 3) {
        showFieldError(namaLengkap, 'Nama minimal 3 karakter');
        valid = false;
        firstInvalid = firstInvalid || namaLengkap;
      }
      if (!hpValue) {
        showFieldError(nomorHp, 'Field ini wajib diisi');
        valid = false;
        firstInvalid = firstInvalid || nomorHp;
      } else if (hpValue.length < 10) {
        showFieldError(nomorHp, 'Nomor HP minimal 10 digit');
        valid = false;
        firstInvalid = firstInvalid || nomorHp;
      } else if (hpValue.length > 13) {
        showFieldError(nomorHp, 'Nomor HP maksimal 13 digit');
        valid = false;
        firstInvalid = firstInvalid || nomorHp;
      }
      if (!passwordValue || passwordValue.length < 6) {
        showFieldError(kataSandi, 'Kata sandi minimal 6 karakter');
        valid = false;
        firstInvalid = firstInvalid || kataSandi;
      }
      if (!tanggalLahir || !tanggalLahir.value) {
        showFieldError(tanggalLahir, 'Field ini wajib diisi');
        valid = false;
        firstInvalid = firstInvalid || tanggalLahir;
      }
      if (!alamatValue || alamatValue.length < 10) {
        showFieldError(alamatDomisili, 'Alamat minimal 10 karakter');
        valid = false;
        firstInvalid = firstInvalid || alamatDomisili;
      }
      if (!fotoKtp || !fotoKtp.files || fotoKtp.files.length === 0) {
        showFieldError(fotoKtp, 'Foto KTP wajib diunggah');
        valid = false;
        firstInvalid = firstInvalid || fotoKtp;
      }
      if (!fotoSelfie || !fotoSelfie.files || fotoSelfie.files.length === 0) {
        showFieldError(fotoSelfie, 'Foto Selfie wajib diunggah');
        valid = false;
        firstInvalid = firstInvalid || fotoSelfie;
      }

      if (firstInvalid && typeof firstInvalid.focus === 'function') {
        firstInvalid.focus();
      }
      return valid;
    }

    if (form) {
      form.addEventListener('submit', function(event) {
        if (!validateForm()) {
          event.preventDefault();
          event.stopPropagation();
          return false;
        }
        return true;
      });
    }

    [namaLengkap, nomorHp, kataSandi, tanggalLahir, alamatDomisili, fotoKtp, fotoSelfie].forEach(function(field) {
      if (!field) return;
      var eventType = field.type === 'file' ? 'change' : 'input';
      field.addEventListener(eventType, function() {
        clearFieldError(field);
      });
    });

    if (namaLengkap) {
      namaLengkap.addEventListener('input', function(event) {
        var cleaned = this.value.replace(/[^A-Za-z\s]/g, '');
        if (cleaned !== this.value) {
          this.value = cleaned;
        }
      });
    }

    if (nomorHp) {
      nomorHp.addEventListener('input', function(event) {
        var cleaned = this.value.replace(/[^0-9]/g, '');
        if (cleaned !== this.value) {
          this.value = cleaned;
        }
      });
    }

    if (togglePassword && kataSandi) {
      togglePassword.addEventListener('click', function() {
        var isPassword = kataSandi.type === 'password';
        kataSandi.type = isPassword ? 'text' : 'password';
        var icon = document.getElementById('eyeIcon');
        if (icon) {
          if (isPassword) {
            icon.classList.replace('bi-eye-slash', 'bi-eye');
          } else {
            icon.classList.replace('bi-eye', 'bi-eye-slash');
          }
        }
        this.setAttribute('aria-label', isPassword ? 'Sembunyikan Kata Sandi' : 'Tampilkan Kata Sandi');
      });
    }

    if (fotoKtp && previewKtp) {
      fotoKtp.addEventListener('change', function(e) {
        var file = e.target.files && e.target.files[0];
        if (file) {
          previewKtp.src = URL.createObjectURL(file);
          previewKtp.style.display = 'block';
        } else {
          previewKtp.src = '';
          previewKtp.style.display = 'none';
        }
      });
    }

    if (fotoSelfie && previewSelfie) {
      fotoSelfie.addEventListener('change', function(e) {
        var file = e.target.files && e.target.files[0];
        if (file) {
          previewSelfie.src = URL.createObjectURL(file);
          previewSelfie.style.display = 'block';
        } else {
          previewSelfie.src = '';
          previewSelfie.style.display = 'none';
        }
      });
    }
  });
</script>

<?php include "../dashboard/js.php"; ?>
