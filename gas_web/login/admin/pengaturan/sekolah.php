<!DOCTYPE html>
<html lang="en" data-bs-theme="auto">

  <?php include "../dashboard/head.php"; ?>

  <style>
    .password-wrapper {
      position: relative;
    }
    .password-wrapper input {
      padding-right: 44px;
    }
    .password-wrapper .btn-toggle-pw {
      position: absolute;
      right: 10px;
      top: 50%;
      transform: translateY(-50%);
      background: none;
      border: none;
      padding: 0;
      color: #6c757d;
      cursor: pointer;
      line-height: 1;
      z-index: 5;
    }
    .password-wrapper .btn-toggle-pw:hover {
      color: #ea580c;
    }
    .password-wrapper .btn-toggle-pw i {
      font-size: 16px;
    }
  </style>

  <body>
    
    <?php include "../dashboard/icon.php"; ?>
    <?php include "../dashboard/header.php"; ?>

    <?php       
    include "../../koneksi/config.php";
    include "../../koneksi/fungsi_indotgl.php";
    include "../../koneksi/fungsi_waktu.php";

    if (session_status() === PHP_SESSION_NONE) session_start();
    if (!isset($_SESSION['akses']) || $_SESSION['akses'] !== 'admin') {
        http_response_code(403);
        echo "<div class='container mt-4'><div class='alert alert-danger'>Akses ditolak.</div></div>";
        exit;
    }

    $date = date('Y-m-d');
    ?>

    <div class="container-fluid">
      <div class="row">

      <?php include "../dashboard/menu.php"; ?>

        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
          <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
            <h5 class="mb-0">Pengaturan Profil</h5>
          </div>

          <div class="row">
            <div class="col-lg-12 col-md-12">

              <?php
              $createSQL = "CREATE TABLE IF NOT EXISTS pengaturan_koperasi (
                  id INT PRIMARY KEY AUTO_INCREMENT,
                  nama VARCHAR(255) DEFAULT '',
                  logo VARCHAR(255) DEFAULT '',
                  alamat TEXT,
                  email VARCHAR(255) DEFAULT '',
                  telepon VARCHAR(100) DEFAULT '',
                  penanggung VARCHAR(255) DEFAULT '',
                  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                  updated_at DATETIME DEFAULT NULL
              ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
              $con->query($createSQL);

              $rcheck = $con->query("SELECT COUNT(*) as cnt FROM pengaturan_koperasi");
              $hasKop = false;
              if ($rcheck) { $c = $rcheck->fetch_assoc(); if (intval($c['cnt']) > 0) $hasKop = true; }
              if (!$hasKop) {
                  $rold = $con->query("SELECT * FROM pengaturan LIMIT 1");
                  if ($rold && $rold->num_rows > 0) {
                      $old = $rold->fetch_assoc();
                      $ins = $con->prepare("INSERT INTO pengaturan_koperasi (nama, logo, alamat, email, telepon, penanggung, updated_at) VALUES (?, ?, ?, ?, ?, ?, NOW())");
                      if ($ins) { $ins->bind_param('ssssss', $old['nama'], $old['logo'], $old['alamat'], $old['email'], $old['no_telepon'], $old['penaggung']); $ins->execute(); $ins->close(); }
                  }
              }

              $row = ['id'=>0,'nama'=>'','logo'=>'','alamat'=>'','email'=>'','telepon'=>'','penanggung'=>''];
              $q = $con->query("SELECT * FROM pengaturan_koperasi LIMIT 1");
              if ($q && $q->num_rows > 0) $row = $q->fetch_assoc();

              $adminRow = ['id'=>0,'username'=>''];
              $adminId = isset($_SESSION['id_user']) ? intval($_SESSION['id_user']) : 0;
              if ($adminId > 0) {
                  $qa = $con->prepare("SELECT id, username FROM user WHERE id = ? LIMIT 1");
                  if ($qa) { $qa->bind_param('i', $adminId); $qa->execute(); $resA = $qa->get_result(); if ($resA && $resA->num_rows > 0) $adminRow = $resA->fetch_assoc(); $qa->close(); }
              }

              $flash_to_show = null;
              if (isset($_SESSION['flash'])) { $flash_to_show = $_SESSION['flash']; unset($_SESSION['flash']); }
              ?>

              <?php
              if (isset($_POST['save_koperasi'])) {
                  $errors = [];
                  $id         = isset($_POST['id_pengaturan_koperasi']) ? intval($_POST['id_pengaturan_koperasi']) : 0;
                  $nama       = isset($_POST['nama'])       ? trim($_POST['nama'])       : '';
                  $penanggung = isset($_POST['penanggung']) ? trim($_POST['penanggung']) : '';
                  $alamat     = isset($_POST['alamat'])     ? trim($_POST['alamat'])     : '';
                  $email      = isset($_POST['email'])      ? trim($_POST['email'])      : '';
                  $telepon    = isset($_POST['telepon'])    ? trim($_POST['telepon'])    : '';

                  if ($nama === '') $errors[] = 'Nama koperasi wajib diisi.';

                  $existingLogo = isset($_POST['existing_logo']) ? trim($_POST['existing_logo']) : '';
                  $newLogo = $existingLogo;
                  if (isset($_FILES['logo_file']) && is_uploaded_file($_FILES['logo_file']['tmp_name'])) {
                      $file = $_FILES['logo_file'];
                      $allowed = ['jpg','jpeg','png'];
                      $parts = explode('.', $file['name']); $ext = strtolower(end($parts));
                      if (!in_array($ext, $allowed)) $errors[] = 'Format logo harus JPG atau PNG.';
                      if ($file['size'] > 2097152) $errors[] = 'Ukuran file maksimal 2MB.';
                      if (empty($errors)) {
                          $newLogo = time() . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
                          $dst = __DIR__ . '/../../../assets/images/' . $newLogo;
                          if (!move_uploaded_file($file['tmp_name'], $dst)) $errors[] = 'Gagal mengunggah file logo.';
                      }
                  }

                  if (empty($errors)) {
                      if ($id > 0) {
                          $upd = $con->prepare("UPDATE pengaturan_koperasi SET nama=?, logo=?, alamat=?, email=?, telepon=?, penanggung=?, updated_at=NOW() WHERE id=?");
                          if ($upd) { $upd->bind_param('ssssssi', $nama, $newLogo, $alamat, $email, $telepon, $penanggung, $id); if ($upd->execute()) { $_SESSION['flash'] = ['type'=>'success','message'=>'Identitas koperasi berhasil diperbarui!']; echo '<script>setTimeout(function(){ window.location.replace("../pengaturan/sekolah"); }, 300);</script>'; } else { $errors[] = 'Gagal menyimpan: ' . htmlspecialchars($upd->error); } $upd->close(); }
                      } else {
                          $ins = $con->prepare("INSERT INTO pengaturan_koperasi (nama, logo, alamat, email, telepon, penanggung, created_at) VALUES (?, ?, ?, ?, ?, ?, NOW())");
                          if ($ins) { $ins->bind_param('ssssss', $nama, $newLogo, $alamat, $email, $telepon, $penanggung); if ($ins->execute()) { $_SESSION['flash'] = ['type'=>'success','message'=>'Identitas koperasi berhasil disimpan!']; echo '<script>setTimeout(function(){ window.location.replace("../pengaturan/sekolah"); }, 300);</script>'; } else { $errors[] = 'Gagal menyimpan: ' . htmlspecialchars($ins->error); } $ins->close(); }
                      }
                  }
                  if (!empty($errors)) { echo '<div class="container mt-3">'; foreach ($errors as $e) echo '<div class="alert alert-danger">' . htmlspecialchars($e) . '</div>'; echo '</div>'; }
              }
              ?>

              <?php
              if (isset($_POST['save_akun'])) {
                  $errors = [];
                  $newUsername     = isset($_POST['username'])         ? trim($_POST['username'])   : '';
                  $oldPassword     = isset($_POST['old_password'])     ? $_POST['old_password']     : '';
                  $newPassword     = isset($_POST['new_password'])     ? $_POST['new_password']     : '';
                  $confirmPassword = isset($_POST['confirm_password']) ? $_POST['confirm_password'] : '';
                  $aId             = isset($_POST['admin_id'])         ? intval($_POST['admin_id']) : 0;

                  if ($newUsername === '') $errors[] = 'Username tidak boleh kosong.';

                  $doChangePassword = ($oldPassword !== '' || $newPassword !== '' || $confirmPassword !== '');
                  if ($doChangePassword) {
                      if ($oldPassword === '')      $errors[] = 'Password lama wajib diisi.';
                      if ($newPassword === '')       $errors[] = 'Password baru wajib diisi.';
                      if (strlen($newPassword) < 6) $errors[] = 'Password baru minimal 6 karakter.';
                      if ($newPassword !== $confirmPassword) $errors[] = 'Konfirmasi password tidak cocok.';
                      if (empty($errors)) {
                          $chk = $con->prepare("SELECT password FROM user WHERE id = ? LIMIT 1");
                          if ($chk) { $chk->bind_param('i', $aId); $chk->execute(); $resChk = $chk->get_result(); if ($resChk && $resChk->num_rows > 0) { $aData = $resChk->fetch_assoc(); if (sha1($oldPassword) !== $aData['password']) $errors[] = 'Password lama tidak sesuai.'; } else { $errors[] = 'Data admin tidak ditemukan.'; } $chk->close(); }
                      }
                  }

                  if (empty($errors)) {
                      if ($doChangePassword) {
                          $hashedNew = sha1($newPassword);
                          $updA = $con->prepare("UPDATE user SET username=?, password=? WHERE id=?");
                          if ($updA) { $updA->bind_param('ssi', $newUsername, $hashedNew, $aId); if ($updA->execute()) { $_SESSION['flash'] = ['type'=>'success','message'=>'Akun admin berhasil diperbarui!']; echo '<script>setTimeout(function(){ window.location.replace("../pengaturan/sekolah"); }, 300);</script>'; } else { $errors[] = 'Gagal menyimpan: ' . htmlspecialchars($updA->error); } $updA->close(); }
                      } else {
                          $updU = $con->prepare("UPDATE user SET username=? WHERE id=?");
                          if ($updU) { $updU->bind_param('si', $newUsername, $aId); if ($updU->execute()) { $_SESSION['flash'] = ['type'=>'success','message'=>'Username berhasil diperbarui!']; echo '<script>setTimeout(function(){ window.location.replace("../pengaturan/sekolah"); }, 300);</script>'; } else { $errors[] = 'Gagal menyimpan: ' . htmlspecialchars($updU->error); } $updU->close(); }
                      }
                  }
                  if (!empty($errors)) { echo '<div class="container mt-3">'; foreach ($errors as $e) echo '<div class="alert alert-danger">' . htmlspecialchars($e) . '</div>'; echo '</div>'; }
              }
              ?>

              <!-- CARD 1: Identitas Koperasi -->
              <form method="post" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>" enctype="multipart/form-data" class="card mb-4">
                <input type="hidden" name="id_pengaturan_koperasi" value="<?php echo intval($row['id']); ?>">
                <input type="hidden" name="existing_logo" value="<?php echo htmlspecialchars($row['logo'] ?? ''); ?>">
                <div class="card-header">
                  <h6 class="mb-0">Identitas Koperasi</h6>
                </div>
                <div class="card-body">

                  <div class="form-group mb-3 text-center">
                    <?php if (!empty($row['logo'])): ?>
                      <img src="../../../assets/images/<?php echo htmlspecialchars($row['logo']); ?>" height="100" alt="Logo" class="mb-2 d-block mx-auto">
                    <?php endif; ?>
                  </div>

                  <div class="form-group mb-3">
                    <label class="form-label">Logo Koperasi</label>
                    <label class="form-label d-block" style="font-size:0.85rem;color:#6c757d;margin-bottom:0.4rem;">Klik untuk mengganti logo</label>
                    <input type="file" name="logo_file" class="form-control">
                    <small style="color:#dc2626;">* Maks 2MB. Format JPG/PNG.</small>
                  </div>

                  <div class="row g-3 mb-3">
                    <div class="col-md-8">
                      <div class="form-floating">
                        <input type="text" id="nama" name="nama" class="form-control" placeholder="Nama Koperasi" value="<?php echo htmlspecialchars($row['nama'] ?? ''); ?>" required maxlength="255">
                        <label for="nama">Nama Koperasi</label>
                      </div>
                    </div>
                    <div class="col-md-4">
                      <div class="form-floating">
                        <input type="text" id="penanggung" name="penanggung" class="form-control" placeholder="Penanggung Jawab" value="<?php echo htmlspecialchars($row['penanggung'] ?? ''); ?>" maxlength="255">
                        <label for="penanggung">Penanggung Jawab</label>
                      </div>
                    </div>
                  </div>

                  <div class="form-group mb-3">
                    <label class="form-label">Alamat</label>
                    <textarea name="alamat" class="form-control" rows="3"><?php echo htmlspecialchars($row['alamat'] ?? ''); ?></textarea>
                  </div>

                  <div class="row g-3 mb-3">
                    <div class="col-md-6">
                      <label class="form-label">Email Kontak</label>
                      <input type="email" name="email" class="form-control" value="<?php echo htmlspecialchars($row['email'] ?? ''); ?>">
                    </div>
                    <div class="col-md-6">
                      <label class="form-label">No Telepon</label>
                      <input type="text" name="telepon" class="form-control" value="<?php echo htmlspecialchars($row['telepon'] ?? ''); ?>">
                    </div>
                  </div>

                </div>
                <div class="card-footer text-end">
                  <button type="submit" name="save_koperasi" class="btn" style="background-color:#ea580c;color:white;border:none;border-radius:8px;padding:10px 24px;">
                    Simpan Perubahan
                  </button>
                </div>
              </form>

              <!-- CARD 2: Akun Admin -->
              <form method="post" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>" class="card mb-4">
                <input type="hidden" name="admin_id" value="<?php echo intval($adminRow['id']); ?>">
                <div class="card-header">
                  <h6 class="mb-0">Akun Admin</h6>
                </div>
                <div class="card-body">

                  <div class="alert alert-warning d-flex align-items-center gap-2 py-2 mb-4" style="font-size:0.85rem;">
                    <i class="fe fe-info"></i>
                    Perubahan username dan password langsung berlaku saat login berikutnya.
                  </div>

                  <!-- Username -->
                  <div class="form-group mb-4">
                    <label class="form-label fw-semibold">Username</label>
                    <input type="text" name="username" class="form-control" value="" autocomplete="off" required maxlength="100">
                    <small class="text-muted">Gunakan kombinasi huruf, angka, atau underscore.</small>
                  </div>

                  <hr class="my-4">

                  <!-- Password Lama -->
                  <div class="row g-3 mb-3">
                    <div class="col-md-6">
                      <label class="form-label fw-semibold">Password Lama</label>
                      <div class="password-wrapper">
                        <input type="password" id="old_password" name="old_password" class="form-control" placeholder="Masukan password lama" autocomplete="new-password">
                        <button type="button" class="btn-toggle-pw" data-target="old_password">
                          <i class="fe fe-eye" id="icon-old_password"></i>
                        </button>
                      </div>
                    </div>
                  </div>

                  <!-- Password Baru & Konfirmasi -->
                  <div class="row g-3 mb-3">
                    <div class="col-md-6">
                      <label class="form-label fw-semibold">Password Baru</label>
                      <div class="password-wrapper">
                        <input type="password" id="new_password" name="new_password" class="form-control" placeholder="Masukan password baru" autocomplete="new-password">
                        <button type="button" class="btn-toggle-pw" data-target="new_password">
                          <i class="fe fe-eye" id="icon-new_password"></i>
                        </button>
                      </div>
                    </div>
                    <div class="col-md-6">
                      <label class="form-label fw-semibold">Konfirmasi Password Baru</label>
                      <div class="password-wrapper">
                        <input type="password" id="confirm_password" name="confirm_password" class="form-control" placeholder="Ulangi password baru" autocomplete="new-password">
                        <button type="button" class="btn-toggle-pw" data-target="confirm_password">
                          <i class="fe fe-eye" id="icon-confirm_password"></i>
                        </button>
                      </div>
                    </div>
                  </div>

                </div>
                <div class="card-footer text-end">
                  <button type="submit" name="save_akun" class="btn" style="background-color:#ea580c;color:white;border:none;border-radius:8px;padding:10px 24px;">
                    Simpan Perubahan
                  </button>
                </div>
              </form>

            </div>
          </div>

        </main>
      </div>
    </div>

    <?php include "../dashboard/js.php"; ?>

    <script src="../../../assets/plugins/notify/js/rainbow.js"></script>
    <script src="../../../assets/plugins/notify/js/jquery.growl.js"></script>
    <script src="../../../assets/plugins/notify/js/notifIt.js"></script>
    <script src="../../../assets/plugins/fileuploads/js/fileupload.js"></script>
    <script src="../../../assets/plugins/fileuploads/js/file-upload.js"></script>
    <script src="../../../assets/plugins/bootstrap-daterangepicker/daterangepicker.js"></script>
    <script src="../../../assets/plugins/fancyuploder/jquery.ui.widget.js"></script>
    <script src="../../../assets/plugins/fancyuploder/jquery.fileupload.js"></script>
    <script src="../../../assets/plugins/fancyuploder/jquery.iframe-transport.js"></script>
    <script src="../../../assets/plugins/fancyuploder/jquery.fancy-fileupload.js"></script>
    <script src="../../../assets/plugins/bootstrap/js/popper.min.js"></script>
    <script src="../../../assets/plugins/bootstrap/js/bootstrap.min.js"></script>

    <?php if (!empty($flash_to_show)): $ft = $flash_to_show; ?>
    <script>
    $(function(){
        $.growl.<?= ($ft['type'] == 'success' ? 'notice' : 'error') ?>({ title: "<?= addslashes(ucfirst($ft['type'])) ?>", message: "<?= addslashes($ft['message']) ?>" });
    });
    </script>
    <?php endif; ?>

    <script>
    document.querySelectorAll('.btn-toggle-pw').forEach(function(btn) {
        btn.addEventListener('click', function() {
            var targetId = this.getAttribute('data-target');
            var input    = document.getElementById(targetId);
            var icon     = document.getElementById('icon-' + targetId);
            if (input.type === 'password') {
                input.type = 'text';
                icon.classList.remove('fe-eye');
                icon.classList.add('fe-eye-off');
            } else {
                input.type = 'password';
                icon.classList.remove('fe-eye-off');
                icon.classList.add('fe-eye');
            }
        });
    });
    </script>

  </body>
</html>