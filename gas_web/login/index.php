<?php
// koneksi ke database dan hak akses
session_start();

include 'koneksi/pengaturan.php';

if (isset($_SESSION['akses']) && empty($_SESSION['error'])) {
  $current_dir = dirname(__FILE__);
  $doc_root = $_SERVER['DOCUMENT_ROOT'];
  $relative_path = str_replace($doc_root, '', $current_dir);
  $relative_path = str_replace('\\', '/', $relative_path);
  $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
  $redirect_url = $protocol . '://' . $_SERVER['HTTP_HOST'] . $relative_path . '/' . $_SESSION['akses'] . '/dashboard/';
  header('Location: ' . $redirect_url);
  exit();
}

$error = '';
$success = '';
if (isset($_SESSION['error'])) {
  $error = $_SESSION['error'];
  unset($_SESSION['error']);
}

$successKeys = array(
  'aktivasi' => 'Pengajuan aktivasi akun diterima, silakan tunggu persetujuan admin.',
  'set_pin' => 'PIN berhasil dibuat. Silakan login kembali menggunakan nomor HP dan password Anda.'
);

if (isset($_GET['success']) && isset($successKeys[$_GET['success']])) {
  $success = $successKeys[$_GET['success']];
}

if (isset($_SESSION['success'])) {
  $success = $_SESSION['success'];
  unset($_SESSION['success']);
} ?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="auto">

<head>
  <script src="../assets/js/color-modes.js"></script>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <meta name="description" content="" />
  <meta name="author" content="Mark Otto, Jacob Thornton, and Bootstrap contributors" />
  <meta name="generator" content="Hugo 0.112.5" />
  <title>Login Admin Koperasi GAS</title>

  <link rel="shortcut icon" type="image/png" href="../assets/brand/logo.png" />
  <link rel="canonical" href="https://getbootstrap.com/docs/5.3/examples/sign-in/" />
  <link href="../assets/plugins/notify/css/jquery.growl.css" rel="stylesheet" />
  <link href="../assets/plugins/notify/css/notifIt.css" rel="stylesheet" />
  <link href="../assets/css/icons.css" rel="stylesheet" />
  <script src="https://kit.fontawesome.com/048d18a465.js" crossorigin="anonymous"></script>
  <link href="../assets/dist/css/bootstrap.min.css" rel="stylesheet" />

  <?php include "stylelogin.php"; ?>

  <style>
    .login-box .input-group {
      border: 1.5px solid #e8ecf0;
      border-radius: 10px;
      overflow: hidden;
      display: flex;
      align-items: center;
      background: #fafbfc;
      transition: border-color 200ms ease, box-shadow 200ms ease;
    }

    .login-box .input-group:focus-within {
      border-color: #ff7a00;
      box-shadow: 0 0 0 3px rgba(255, 122, 0, 0.12);
      background: #fff;
    }

    .login-box .input-group .input-group-text,
    .login-box .input-group .form-control {
      border: none !important;
      background: transparent !important;
      box-shadow: none !important;
      height: 48px;
      display: flex;
      align-items: center;
      padding: 0.375rem 0.75rem;
    }

    .login-box .input-group .input-group-text {
      color: #b0bac5;
    }

    .login-box .input-group .form-control::placeholder {
      color: #c0c8d0;
      font-size: 13px;
    }

    .btn-password-toggle {
      border: none !important;
      background: transparent !important;
      box-shadow: none !important;
      padding: 0 12px !important;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      height: 48px;
      border-radius: 0 !important;
      color: #b0bac5;
      cursor: pointer;
      transition: color 150ms;
    }

    .btn-password-toggle:hover { color: #ff7a00; }
    .btn-password-toggle .fa { font-size: 15px; }
  </style>

  <link href="sign-in.css" rel="stylesheet" />
</head>

<body>
  <div class="login-page">
    <div class="login-blob" aria-hidden="true"></div>
    <div class="login-wave" aria-hidden="true"></div>

    <div class="login-container">
      <div class="login-left">
        <div class="login-left-pattern" aria-hidden="true"></div>
        <div class="login-brand-visual">
          <img src="../assets/images/logo_gusti.png" alt="Logo Koperasi GAS" />
          <div class="login-heading">
            <span class="login-heading-line1">Bersama <span class="login-heading-highlight">Membangun Koperasi</span></span>
            <span class="login-heading-line2">yang Kuat, Sejahtera, dan Berkelanjutan</span>
          </div>
          <div class="login-features">
            <div class="login-feature-item">
              <div class="login-feature-icon"><i class="fa fa-shield-alt"></i></div>
              <div class="login-feature-text">
                <strong>Aman &amp; Terpercaya</strong>
                <span>Sistem keamanan berstandar tinggi</span>
              </div>
            </div>
            <div class="login-feature-item">
              <div class="login-feature-icon"><i class="fa fa-chart-bar"></i></div>
              <div class="login-feature-text">
                <strong>Data Akurat</strong>
                <span>Informasi real-time dan akurat</span>
              </div>
            </div>
            <div class="login-feature-item">
              <div class="login-feature-icon"><i class="fa fa-users"></i></div>
              <div class="login-feature-text">
                <strong>Melayani Anggota</strong>
                <span>Fokus pada kepuasan dan pelayanan terbaik</span>
              </div>
            </div>
          </div>
        </div>
      </div>

      <div class="login-right">
        <div class="login-box">
          <form action="check-login.php" method="post" class="needs-validation" novalidate>
            <div class="mb-4">
              <div class="login-icon-badge">
                <i class="fa fa-user-lock"></i>
              </div>
              <div class="login-brand">Admin Panel</div>
              <div class="login-title">Selamat Datang Kembali</div>
              <div class="login-sub">Silakan masuk untuk melanjutkan</div>
            </div>

            <div class="mb-3">
              <label class="form-label">Username</label>
              <div class="input-group">
                <span class="input-group-text"><i class="fa fa-user"></i></span>
                <input type="text" class="form-control" name="usernamemu" placeholder="Masukkan username Anda" required autocomplete="off" />
              </div>
            </div>

            <div class="mb-3">
              <label class="form-label">Kata Sandi</label>
              <div class="input-group">
                <span class="input-group-text"><i class="fa fa-lock"></i></span>
                <input id="passwordmu" type="password" class="form-control" name="passwordmu" placeholder="Masukkan kata sandi Anda" required aria-label="Kata Sandi" autocomplete="new-password" />
                <span class="input-group-text btn-password-toggle" id="togglePassword" role="button" aria-label="Tampilkan kata sandi" title="Tampilkan kata sandi">
                  <i class="fa fa-eye" aria-hidden="true"></i>
                </span>
              </div>
            </div>

            <div class="mb-4 d-flex align-items-center">
              <input type="checkbox" class="form-check-input login-remember" id="rememberMe" name="remember_me" value="1" <?php echo isset($_COOKIE['remember_username']) ? 'checked' : ''; ?> />
              <label class="form-check-label ms-2" for="rememberMe">Ingat saya</label>
            </div>

            <div class="d-grid">
              <button class="btn btn-login btn-lg" type="submit">
                Masuk &nbsp; <i class="fa fa-arrow-right"></i>
              </button>
            </div>

            <p class="mt-4 text-muted small text-center">© <?php echo date('Y'); ?> Koperasi Gusti Artha Sejahtera.</p>
          </form>
        </div>
      </div>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/chart.js@4.2.1/dist/chart.umd.min.js" integrity="sha384-gdQErvCNWvHQZj6XZM0dNsAoY4v+j5P1XDpNkcM3HJG1Yx04ecqIHk7+4VBOCHOG" crossorigin="anonymous"></script>
  <script src="../assets/dist/js/bootstrap.bundle.min.js"></script>
  <script src="../assets/js/jquery.min.js"></script>
  <script src="../assets/plugins/notify/js/rainbow.js"></script>
  <script src="../assets/plugins/notify/js/jquery.growl.js"></script>
  <script src="../assets/plugins/notify/js/notifIt.js"></script>

  <script>
    document.addEventListener('DOMContentLoaded', function() {
      const savedUsername = "<?php echo isset($_COOKIE['remember_username']) ? htmlspecialchars($_COOKIE['remember_username']) : ''; ?>";
      if (savedUsername) {
        document.querySelector('input[name="usernamemu"]').value = savedUsername;
      }
    });
  </script>

  <!-- Toggle password visibility -->
  <script type="text/javascript">
    $(document).on('click', '#togglePassword', function(e) {
      e.preventDefault();
      var $btn = $(this);
      var $icon = $btn.find('i');
      var $input = $('#passwordmu');
      if ($input.attr('type') === 'password') {
        $input.attr('type', 'text');
        $icon.removeClass('fa-eye').addClass('fa-eye-slash');
        $btn.attr('aria-label', 'Sembunyikan kata sandi');
        $btn.attr('title', 'Sembunyikan kata sandi');
      } else {
        $input.attr('type', 'password');
        $icon.removeClass('fa-eye-slash').addClass('fa-eye');
        $btn.attr('aria-label', 'Tampilkan kata sandi');
        $btn.attr('title', 'Tampilkan kata sandi');
      }
    });
  </script>

  <!-- Submit login via AJAX -->
  <script>
    (function($) {
      $(function() {
        var $form = $('form.needs-validation');
        var $btn = $form.find('.btn-login');

        $form.on('submit', function(e) {
          e.preventDefault();

          if (!this.checkValidity()) {
            $form.addClass('was-validated');
            return;
          }

          $btn.addClass('loading');
          if ($btn.find('.btn-spinner').length === 0) {
            $btn.append('<span class="btn-spinner" aria-hidden="true"></span>');
          }
          var payload = $form.serialize() + '&ajax_login=1';
          $form.find('input,button').prop('disabled', true);

          $.ajax({
            url: $form.attr('action'),
            method: 'POST',
            data: payload,
            dataType: 'text',
            timeout: 15000,
          }).done(function(text) {
            var resp = null;
            try { resp = JSON.parse(text); } catch (e) {
              notif({ msg: '<b>Server mengembalikan data tidak valid.</b>', type: 'error', position: 'center' });
              console.error('Invalid JSON from login:', text);
              $btn.removeClass('loading');
              $btn.find('.btn-spinner').remove();
              $form.find('input,button').prop('disabled', false);
              return;
            }
            if (resp && resp.success) {
              window.location.href = resp.redirect;
            } else {
              var msg = (resp && resp.error) ? resp.error : 'Login gagal';
              notif({ msg: '<b>' + msg + '</b>', type: 'error', position: 'center' });
              $btn.removeClass('loading');
              $btn.find('.btn-spinner').remove();
              $form.find('input,button').prop('disabled', false);
            }
          }).fail(function(xhr, status, err) {
            var statusCode = xhr.status || 0;
            var body = xhr.responseText || '';
            try { var parsed = JSON.parse(body); if (parsed && parsed.error) body = parsed.error; } catch (e) {}
            var message = 'Terjadi kesalahan jaringan atau server (HTTP ' + statusCode + ')';
            notif({ msg: '<b>' + message + '</b>', type: 'error', position: 'center' });
            var snippet = (typeof body === 'string') ? body.substring(0, 500) : JSON.stringify(body).substring(0, 500);
            if (snippet) notif({ msg: '<b>Detail:</b> ' + snippet, type: 'error', position: 'center' });
            $btn.removeClass('loading');
            $btn.find('.btn-spinner').remove();
            $form.find('input,button').prop('disabled', false);
          });
        });
      });
    })(jQuery);
  </script>

  <?php if (!empty($error)): ?>
    <script>
      setTimeout(function() {
        notif({ msg: "<b><?php echo htmlspecialchars($error, ENT_QUOTES); ?></b>", type: "error", position: "center" });
      }, 100);
    </script>
  <?php endif; ?>

  <?php if (!empty($success)): ?>
    <script>
      setTimeout(function() {
        notif({ msg: "<b><?php echo htmlspecialchars($success, ENT_QUOTES); ?></b>", type: "success", position: "center" });
      }, 100);
    </script>
  <?php endif; ?>

</body>
</html>