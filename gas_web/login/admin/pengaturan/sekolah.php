<?php
// ============================================================================
// PENGATURAN PROFIL - ENTERPRISE FINTECH DASHBOARD
// Ultra-Clean Banking Standard (Stripe / Linear / Revolut)
// Keamanan Terisolasi: Perubahan Akun Hanya Memengaruhi Akun Sedang Login
// ============================================================================

date_default_timezone_set('Asia/Jakarta');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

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
<!DOCTYPE html>
<html lang="id" data-bs-theme="auto">

  <?php include "../dashboard/head.php"; ?>

  <head>
    <style>
      body, * {
        font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, sans-serif;
      }

      /* Navigation Tabs (Identik Simpanan Wajib & Approval) */
      .pg-tab-btn {
        font-size: 13.5px;
        font-weight: 600;
        color: #475467;
        border: none;
        background: transparent;
        padding: 9px 18px;
        border-radius: 8px;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        transition: all 0.15s ease-in-out;
        cursor: pointer;
        white-space: nowrap !important;
      }
      .pg-tab-btn:hover {
        color: #FF5F0A;
        background: #FFF4ED;
      }
      .pg-tab-btn.active {
        color: #FF5F0A;
        background: #FFF0E6;
        box-shadow: 0 1px 2px rgba(255, 95, 10, 0.08);
      }

      /* Cards */
      .pg-card {
        background: #FFFFFF;
        border: 1px solid #EAECF0;
        border-radius: 12px;
        box-shadow: 0 1px 3px rgba(16,24,40,0.04);
        overflow: hidden;
      }

      /* Form Inputs */
      .pg-label {
        font-size: 12.5px;
        font-weight: 600;
        color: #344054;
        margin-bottom: 6px;
      }
      .pg-input, .pg-textarea {
        border: 1px solid #D0D5DD;
        border-radius: 8px;
        font-size: 13px;
        color: #101828;
        padding: 9px 12px;
        transition: border-color 0.15s ease, box-shadow 0.15s ease;
      }
      .pg-input:focus, .pg-textarea:focus {
        border-color: #FF5F0A;
        outline: none;
        box-shadow: 0 0 0 3px rgba(255, 95, 10, 0.12);
      }

      /* Dropzone Upload */
      .upload-dropzone {
        border: 2px dashed #D0D5DD;
        border-radius: 12px;
        background: #F9FAFB;
        padding: 20px 16px;
        text-align: center;
        cursor: pointer;
        transition: all 0.18s ease;
      }
      .upload-dropzone:hover, .upload-dropzone.dragover {
        border-color: #FF5F0A;
        background: #FFF9F5;
      }

      /* Password Toggle */
      .password-wrapper {
        position: relative;
      }
      .password-wrapper input {
        padding-right: 42px;
      }
      .password-wrapper .btn-toggle-pw {
        position: absolute;
        right: 12px;
        top: 50%;
        transform: translateY(-50%);
        background: none;
        border: none;
        padding: 0;
        color: #667085;
        cursor: pointer;
        line-height: 1;
        z-index: 5;
      }
      .password-wrapper .btn-toggle-pw:hover {
        color: #FF5F0A;
      }

      /* Buttons */
      .btn-sp-primary {
        background-color: #FF5F0A;
        border: 1px solid #FF5F0A;
        color: #FFFFFF;
        font-weight: 600;
        font-size: 13px;
        border-radius: 8px;
        padding: 9px 20px;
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
    include "../../koneksi/config.php";
    include "../../koneksi/fungsi_indotgl.php";
    include "../../koneksi/fungsi_waktu.php";

    if (!isset($_SESSION['akses']) || $_SESSION['akses'] !== 'admin') {
        http_response_code(403);
        echo "<div class='container mt-4'><div class='alert alert-danger'>Akses ditolak.</div></div>";
        exit;
    }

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
    if ($rcheck) {
        $c = $rcheck->fetch_assoc();
        if (intval($c['cnt']) > 0) $hasKop = true;
    }
    if (!$hasKop) {
        $rold = $con->query("SELECT * FROM pengaturan LIMIT 1");
        if ($rold && $rold->num_rows > 0) {
            $old = $rold->fetch_assoc();
            $ins = $con->prepare("INSERT INTO pengaturan_koperasi (nama, logo, alamat, email, telepon, penanggung, updated_at) VALUES (?, ?, ?, ?, ?, ?, NOW())");
            if ($ins) {
                $ins->bind_param('ssssss', $old['nama'], $old['logo'], $old['alamat'], $old['email'], $old['no_telepon'], $old['penaggung']);
                $ins->execute();
                $ins->close();
            }
        }
    }

    $kopRow = ['id'=>0,'nama'=>'','logo'=>'','alamat'=>'','email'=>'','telepon'=>'','penanggung'=>''];
    $q = $con->query("SELECT * FROM pengaturan_koperasi LIMIT 1");
    if ($q && $q->num_rows > 0) $kopRow = $q->fetch_assoc();

    // Kunci ID akun langsung dari session login saat ini (tidak pernah percaya POST admin_id)
    $sessionAdminId = isset($_SESSION['id_user']) ? intval($_SESSION['id_user']) : 0;
    $adminRow = ['id' => $sessionAdminId, 'username' => '', 'nama' => ($nama ?? 'Admin GAS'), 'hak_akses' => ($akses ?? 'admin')];
    if ($sessionAdminId > 0) {
        $qa = $con->prepare("SELECT id, username, nama, hak_akses FROM user WHERE id = ? LIMIT 1");
        if ($qa) {
            $qa->bind_param('i', $sessionAdminId);
            $qa->execute();
            $resA = $qa->get_result();
            if ($resA && $resA->num_rows > 0) {
                $adminRow = $resA->fetch_assoc();
            }
            $qa->close();
        }
    }

    $activeTab = (isset($_GET['tab']) && $_GET['tab'] === 'akun') ? 'akun' : 'koperasi';
    $kopErrors = [];
    $akunErrors = [];

    // PROSES SIMPAN IDENTITAS KOPERASI
    if (isset($_POST['save_koperasi'])) {
        $activeTab = 'koperasi';
        $id         = isset($_POST['id_pengaturan_koperasi']) ? intval($_POST['id_pengaturan_koperasi']) : 0;
        $namaKop    = isset($_POST['nama'])       ? trim($_POST['nama'])       : '';
        $penanggung = isset($_POST['penanggung']) ? trim($_POST['penanggung']) : '';
        $alamat     = isset($_POST['alamat'])     ? trim($_POST['alamat'])     : '';
        $email      = isset($_POST['email'])      ? trim($_POST['email'])      : '';
        $telepon    = isset($_POST['telepon'])    ? trim($_POST['telepon'])    : '';

        if ($namaKop === '') $kopErrors[] = 'Nama koperasi wajib diisi.';

        $existingLogo = isset($_POST['existing_logo']) ? trim($_POST['existing_logo']) : '';
        $newLogo = $existingLogo;
        if (isset($_FILES['logo_file']) && is_uploaded_file($_FILES['logo_file']['tmp_name'])) {
            $file = $_FILES['logo_file'];
            $allowed = ['jpg','jpeg','png'];
            $parts = explode('.', $file['name']);
            $ext = strtolower(end($parts));
            if (!in_array($ext, $allowed, true)) $kopErrors[] = 'Format logo harus JPG atau PNG.';
            if ($file['size'] > 2097152) $kopErrors[] = 'Ukuran file maksimal 2MB.';
            if (empty($kopErrors)) {
                $newLogo = time() . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
                $dst = __DIR__ . '/../../../assets/images/' . $newLogo;
                if (!move_uploaded_file($file['tmp_name'], $dst)) {
                    $kopErrors[] = 'Gagal mengunggah file logo.';
                }
            }
        }

        if (empty($kopErrors)) {
            if ($id > 0) {
                $upd = $con->prepare("UPDATE pengaturan_koperasi SET nama=?, logo=?, alamat=?, email=?, telepon=?, penanggung=?, updated_at=NOW() WHERE id=?");
                if ($upd) {
                    $upd->bind_param('ssssssi', $namaKop, $newLogo, $alamat, $email, $telepon, $penanggung, $id);
                    if ($upd->execute()) {
                        $_SESSION['flash'] = ['type' => 'success', 'message' => 'Identitas koperasi berhasil diperbarui!'];
                        echo '<script>window.location.replace("sekolah?tab=koperasi");</script>';
                        exit;
                    } else {
                        $kopErrors[] = 'Gagal menyimpan: ' . htmlspecialchars($upd->error);
                    }
                    $upd->close();
                }
            } else {
                $ins = $con->prepare("INSERT INTO pengaturan_koperasi (nama, logo, alamat, email, telepon, penanggung, created_at) VALUES (?, ?, ?, ?, ?, ?, NOW())");
                if ($ins) {
                    $ins->bind_param('ssssss', $namaKop, $newLogo, $alamat, $email, $telepon, $penanggung);
                    if ($ins->execute()) {
                        $_SESSION['flash'] = ['type' => 'success', 'message' => 'Identitas koperasi berhasil disimpan!'];
                        echo '<script>window.location.replace("sekolah?tab=koperasi");</script>';
                        exit;
                    } else {
                        $kopErrors[] = 'Gagal menyimpan: ' . htmlspecialchars($ins->error);
                    }
                    $ins->close();
                }
            }
        }
    }

    // PROSES SIMPAN AKUN ADMIN SEDANG LOGIN (TERISOLASI KE $_SESSION['id_user'])
    if (isset($_POST['save_akun'])) {
        $activeTab = 'akun';
        $newUsername     = isset($_POST['username'])         ? trim($_POST['username'])   : '';
        $oldPassword     = isset($_POST['old_password'])     ? $_POST['old_password']     : '';
        $newPassword     = isset($_POST['new_password'])     ? $_POST['new_password']     : '';
        $confirmPassword = isset($_POST['confirm_password']) ? $_POST['confirm_password'] : '';
        $aId             = $sessionAdminId; // Diambil langsung dari session aktif!

        if ($aId <= 0) $akunErrors[] = 'Sesi akun tidak valid. Silakan login ulang.';
        if ($newUsername === '') $akunErrors[] = 'Username tidak boleh kosong.';

        $doChangePassword = ($oldPassword !== '' || $newPassword !== '' || $confirmPassword !== '');
        if ($doChangePassword) {
            if ($oldPassword === '')      $akunErrors[] = 'Password lama wajib diisi.';
            if ($newPassword === '')      $akunErrors[] = 'Password baru wajib diisi.';
            if (strlen($newPassword) < 6) $akunErrors[] = 'Password baru minimal 6 karakter.';
            if ($newPassword !== $confirmPassword) $akunErrors[] = 'Konfirmasi password tidak cocok.';
            if (empty($akunErrors)) {
                $chk = $con->prepare("SELECT password FROM user WHERE id = ? LIMIT 1");
                if ($chk) {
                    $chk->bind_param('i', $aId);
                    $chk->execute();
                    $resChk = $chk->get_result();
                    if ($resChk && $resChk->num_rows > 0) {
                        $aData = $resChk->fetch_assoc();
                        if (sha1($oldPassword) !== $aData['password']) {
                            $akunErrors[] = 'Password lama tidak sesuai.';
                        }
                    } else {
                        $akunErrors[] = 'Data akun tidak ditemukan.';
                    }
                    $chk->close();
                }
            }
        }

        if (empty($akunErrors)) {
            if ($doChangePassword) {
                $hashedNew = sha1($newPassword);
                $updA = $con->prepare("UPDATE user SET username=?, password=? WHERE id=?");
                if ($updA) {
                    $updA->bind_param('ssi', $newUsername, $hashedNew, $aId);
                    if ($updA->execute()) {
                        $_SESSION['username'] = $newUsername;
                        $_SESSION['flash'] = ['type' => 'success', 'message' => 'Username dan password akun Anda berhasil diperbarui!'];
                        echo '<script>window.location.replace("sekolah?tab=akun");</script>';
                        exit;
                    } else {
                        $akunErrors[] = 'Gagal menyimpan: ' . htmlspecialchars($updA->error);
                    }
                    $updA->close();
                }
            } else {
                $updU = $con->prepare("UPDATE user SET username=? WHERE id=?");
                if ($updU) {
                    $updU->bind_param('si', $newUsername, $aId);
                    if ($updU->execute()) {
                        $_SESSION['username'] = $newUsername;
                        $_SESSION['flash'] = ['type' => 'success', 'message' => 'Username akun Anda berhasil diperbarui!'];
                        echo '<script>window.location.replace("sekolah?tab=akun");</script>';
                        exit;
                    } else {
                        $akunErrors[] = 'Gagal menyimpan: ' . htmlspecialchars($updU->error);
                    }
                    $updU->close();
                }
            }
        }
    }

    $flash_to_show = null;
    if (isset($_SESSION['flash'])) {
        $flash_to_show = $_SESSION['flash'];
        unset($_SESSION['flash']);
    }
    ?>

    <div class="container-fluid">
      <div class="row">

        <?php include "../dashboard/menu.php"; ?>

        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 py-4" style="background:#F8F9FA; min-height:100vh;">

          <!-- 1. TOP WELCOME BAR -->
          <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pb-3 mb-4 border-bottom" style="border-color:#EAECF0 !important;">
            <div>
              <h3 class="mb-1" style="font-weight:700; color:#101828; font-size:22px; letter-spacing:-0.4px;">
                Pengaturan Profil
              </h3>
              <div class="d-flex align-items-center gap-2 flex-wrap" style="font-size:13px; color:#475467;">
                <span style="font-weight:600; color:#344054;"><?php echo $tanggalIndonesia; ?></span>
                <span style="color:#D0D5DD;">&bull;</span>
                <span>Kelola identitas resmi Koperasi GAS dan keamanan akun yang sedang Anda gunakan</span>
              </div>
            </div>
            <div class="btn-toolbar mb-2 mb-md-0 d-flex gap-2">
              <button type="button" id="btnTopRefresh" class="btn btn-white btn-sm shadow-none" style="padding:7px 14px;">
                <i class="fe fe-rotate-cw" id="topRefreshIcon" style="font-size:13px;"></i> Refresh Data
              </button>
            </div>
          </div>

          <!-- 2. SEGMENTED TABS -->
          <div class="d-flex align-items-center gap-2 p-1 bg-white mb-4" style="border:1px solid #EAECF0; border-radius:10px; width:fit-content; box-shadow:0 1px 2px rgba(16,24,40,0.04);">
            <button type="button" class="pg-tab-btn <?php echo ($activeTab === 'koperasi') ? 'active' : ''; ?>" data-tab="koperasi">
              <i class="fe fe-home" style="font-size:14px;"></i>
              <span>Identitas Koperasi</span>
            </button>
            <button type="button" class="pg-tab-btn <?php echo ($activeTab === 'akun') ? 'active' : ''; ?>" data-tab="akun">
              <i class="fe fe-shield" style="font-size:14px;"></i>
              <span>Akun &amp; Keamanan Saya</span>
            </button>
          </div>

          <!-- ============================================================
               TAB 1 — IDENTITAS KOPERASI
               ============================================================ -->
          <div id="pane-koperasi" style="<?php echo ($activeTab === 'koperasi') ? '' : 'display:none;'; ?>">
            <div class="row g-4">
              <!-- LEFT FORM -->
              <div class="col-lg-8">
                <form method="post" action="sekolah?tab=koperasi" enctype="multipart/form-data" class="pg-card">
                  <input type="hidden" name="id_pengaturan_koperasi" value="<?php echo intval($kopRow['id'] ?? 0); ?>">
                  <input type="hidden" name="existing_logo" value="<?php echo htmlspecialchars($kopRow['logo'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">

                  <div class="px-4 py-3 border-bottom" style="border-color:#EAECF0 !important;">
                    <div style="font-size:14.5px; font-weight:700; color:#101828;">Identitas Resmi Koperasi</div>
                    <div style="font-size:12px; color:#667085;">Informasi ini ditampilkan secara global pada header sistem, dokumen, dan kwitansi transaksi</div>
                  </div>

                  <div class="p-4">
                    <?php if (!empty($kopErrors)): ?>
                      <div class="alert alert-danger mb-3" style="border-radius:8px; font-size:13px;">
                        <ul class="mb-0 ps-3">
                          <?php foreach ($kopErrors as $e): ?>
                            <li><?php echo htmlspecialchars($e, ENT_QUOTES, 'UTF-8'); ?></li>
                          <?php endforeach; ?>
                        </ul>
                      </div>
                    <?php endif; ?>

                    <div class="mb-4">
                      <label class="pg-label d-block">Logo Koperasi</label>
                      <input type="file" name="logo_file" id="logoFileInput" accept="image/jpeg,image/png" class="d-none">
                      <div class="upload-dropzone" id="logoDropzone">
                        <div class="d-inline-flex align-items-center justify-content-center mb-2" style="width:40px; height:40px; border-radius:10px; background:#FFF0E6; color:#FF5F0A; border:1px solid #FFD6BA;">
                          <i class="fe fe-upload-cloud" style="font-size:18px;"></i>
                        </div>
                        <div style="font-size:13px; font-weight:600; color:#101828;">Klik atau seret logo baru ke sini</div>
                        <div style="font-size:11.5px; color:#667085; margin-top:3px;">Format JPG / PNG &bull; Maksimal 2MB</div>
                        <div id="logoFileLabel" style="font-size:12px; font-weight:600; color:#EA580C; margin-top:6px;"></div>
                      </div>
                    </div>

                    <div class="row g-3 mb-3">
                      <div class="col-md-7">
                        <label for="nama" class="pg-label d-block">Nama Koperasi <span class="text-danger">*</span></label>
                        <input type="text" id="nama" name="nama" class="form-control pg-input shadow-none"
                               value="<?php echo htmlspecialchars($kopRow['nama'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" required maxlength="255">
                      </div>
                      <div class="col-md-5">
                        <label for="penanggung" class="pg-label d-block">Penanggung Jawab</label>
                        <input type="text" id="penanggung" name="penanggung" class="form-control pg-input shadow-none"
                               value="<?php echo htmlspecialchars($kopRow['penanggung'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" maxlength="255">
                      </div>
                    </div>

                    <div class="mb-3">
                      <label for="alamat" class="pg-label d-block">Alamat Kantor Koperasi</label>
                      <textarea id="alamat" name="alamat" class="form-control pg-textarea shadow-none" rows="3"><?php echo htmlspecialchars($kopRow['alamat'] ?? '', ENT_QUOTES, 'UTF-8'); ?></textarea>
                    </div>

                    <div class="row g-3">
                      <div class="col-md-6">
                        <label for="email" class="pg-label d-block">Email Kontak</label>
                        <input type="email" id="email" name="email" class="form-control pg-input shadow-none"
                               value="<?php echo htmlspecialchars($kopRow['email'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
                      </div>
                      <div class="col-md-6">
                        <label for="telepon" class="pg-label d-block">Nomor Telepon</label>
                        <input type="text" id="telepon" name="telepon" class="form-control pg-input shadow-none"
                               value="<?php echo htmlspecialchars($kopRow['telepon'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
                      </div>
                    </div>
                  </div>

                  <div class="px-4 py-3 border-top d-flex justify-content-end" style="background:#F9FAFB; border-color:#EAECF0 !important;">
                    <button type="submit" name="save_koperasi" class="btn-sp-primary">
                      <i class="fe fe-save"></i> Simpan Identitas Koperasi
                    </button>
                  </div>
                </form>
              </div>

              <!-- RIGHT: LIVE PREVIEW IDENTITAS -->
              <div class="col-lg-4">
                <div class="pg-card">
                  <div class="px-4 py-3 border-bottom d-flex justify-content-between align-items-center" style="border-color:#EAECF0 !important;">
                    <div style="font-size:14px; font-weight:700; color:#101828;">Pratinjau Identitas</div>
                    <span style="font-size:11px; color:#667085;">Global Sistem</span>
                  </div>
                  <div class="p-4 text-center">
                    <div class="p-3 rounded-3 mb-3 d-inline-flex align-items-center justify-content-center" style="background:#F9FAFB; border:1px solid #EAECF0; min-width:140px; min-height:110px;">
                      <?php if (!empty($kopRow['logo'])): ?>
                        <img id="logoPreviewImg" src="../../../assets/images/<?php echo htmlspecialchars($kopRow['logo'], ENT_QUOTES, 'UTF-8'); ?>"
                             alt="Logo Koperasi" style="max-height:84px; max-width:180px; object-fit:contain;">
                      <?php else: ?>
                        <img id="logoPreviewImg" src="" alt="Logo Koperasi" style="max-height:84px; max-width:180px; object-fit:contain; display:none;">
                      <?php endif; ?>
                    </div>
                    <div id="previewKopNama" style="font-size:16px; font-weight:700; color:#101828;">
                      <?php echo htmlspecialchars(!empty($kopRow['nama']) ? $kopRow['nama'] : 'Koperasi GAS', ENT_QUOTES, 'UTF-8'); ?>
                    </div>
                    <div id="previewKopPj" style="font-size:12px; color:#667085; margin-top:2px;">
                      <?php echo htmlspecialchars(!empty($kopRow['penanggung']) ? $kopRow['penanggung'] : '-', ENT_QUOTES, 'UTF-8'); ?>
                    </div>
                    <hr style="border-color:#F2F4F7; margin:14px 0;">
                    <div class="text-start" style="font-size:12px; color:#475467; line-height:1.55;">
                      <div class="mb-2 d-flex gap-2">
                        <i class="fe fe-mail" style="color:#FF5F0A; margin-top:2px;"></i>
                        <span id="previewKopEmail"><?php echo htmlspecialchars(!empty($kopRow['email']) ? $kopRow['email'] : '-', ENT_QUOTES, 'UTF-8'); ?></span>
                      </div>
                      <div class="mb-2 d-flex gap-2">
                        <i class="fe fe-phone" style="color:#FF5F0A; margin-top:2px;"></i>
                        <span id="previewKopTelp"><?php echo htmlspecialchars(!empty($kopRow['telepon']) ? $kopRow['telepon'] : '-', ENT_QUOTES, 'UTF-8'); ?></span>
                      </div>
                      <div class="d-flex gap-2">
                        <i class="fe fe-map-pin" style="color:#FF5F0A; margin-top:2px; flex-shrink:0;"></i>
                        <span id="previewKopAlamat"><?php echo htmlspecialchars(!empty($kopRow['alamat']) ? $kopRow['alamat'] : '-', ENT_QUOTES, 'UTF-8'); ?></span>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>

          <!-- ============================================================
               TAB 2 — AKUN & KEAMANAN SAYA (TERISOLASI PER SESSION)
               ============================================================ -->
          <div id="pane-akun" style="<?php echo ($activeTab === 'akun') ? '' : 'display:none;'; ?>">
            <div class="row g-4">
              <div class="col-lg-8">
                <form method="post" action="sekolah?tab=akun" class="pg-card">
                  <div class="px-4 py-3 border-bottom" style="border-color:#EAECF0 !important;">
                    <div style="font-size:14.5px; font-weight:700; color:#101828;">Pengaturan Akun Saya</div>
                    <div style="font-size:12px; color:#667085;">Perubahan username dan password langsung berlaku saat login berikutnya</div>
                  </div>

                  <div class="p-4">
                    <!-- ISOLATION INFO BANNER -->
                    <div class="p-3 rounded-3 mb-4 d-flex align-items-center justify-content-between flex-wrap flex-md-nowrap gap-3" style="background:#FFF9F5; border:1px solid #FFD6BA;">
                      <div class="d-flex align-items-center gap-3" style="min-width:0;">
                        <div style="width:42px; height:42px; border-radius:50%; background:#FFF0E6; color:#EA580C; font-weight:800; font-size:15px; display:flex; align-items:center; justify-content:center; border:1.5px solid #FFD6BA; flex-shrink:0;">
                          <?php echo strtoupper(substr(trim($adminRow['nama'] ?? 'A'), 0, 1)); ?>
                        </div>
                        <div>
                          <div style="font-size:13.5px; font-weight:700; color:#101828;">
                            <?php echo htmlspecialchars($adminRow['nama'] ?? 'Admin GAS', ENT_QUOTES, 'UTF-8'); ?>
                            <span style="font-weight:500; color:#667085;">(@<?php echo htmlspecialchars($adminRow['username'] ?? '-', ENT_QUOTES, 'UTF-8'); ?>)</span>
                          </div>
                          <div style="font-size:12px; color:#B54708; margin-top:2px;">
                            <i class="fe fe-lock me-1"></i> Perubahan di sini <strong>hanya memengaruhi akun Anda sendiri</strong>, tidak mengubah akun admin/HRD lain.
                          </div>
                        </div>
                      </div>
                      <span class="flex-shrink-0" style="padding:4px 11px; border-radius:999px; font-size:11.5px; font-weight:600; background:#ECFDF3; color:#027A48; border:1px solid #A6F4C5; white-space:nowrap;">
                        <?php echo htmlspecialchars(ucfirst($adminRow['hak_akses'] ?? 'Admin'), ENT_QUOTES, 'UTF-8'); ?> Aktif
                      </span>
                    </div>

                    <?php if (!empty($akunErrors)): ?>
                      <div class="alert alert-danger mb-3" style="border-radius:8px; font-size:13px;">
                        <ul class="mb-0 ps-3">
                          <?php foreach ($akunErrors as $e): ?>
                            <li><?php echo htmlspecialchars($e, ENT_QUOTES, 'UTF-8'); ?></li>
                          <?php endforeach; ?>
                        </ul>
                      </div>
                    <?php endif; ?>

                    <div class="mb-4">
                      <label for="usernameInput" class="pg-label d-block">Username Login <span class="text-danger">*</span></label>
                      <input type="text" id="usernameInput" name="username" class="form-control pg-input shadow-none"
                             value="<?php echo htmlspecialchars($_POST['username'] ?? ($adminRow['username'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>"
                             autocomplete="off" required maxlength="100">
                      <div style="font-size:11.5px; color:#667085; margin-top:4px;">Gunakan kombinasi huruf, angka, atau underscore.</div>
                    </div>

                    <hr style="border-color:#F2F4F7; margin:20px 0;">

                    <div class="mb-2" style="font-size:13px; font-weight:700; color:#101828;">Ubah Password (Opsional)</div>
                    <div class="mb-3" style="font-size:12px; color:#667085;">Kosongkan ketiga kolom di bawah ini jika hanya ingin mengganti username.</div>

                    <div class="row g-3 mb-3">
                      <div class="col-md-6">
                        <label for="old_password" class="pg-label d-block">Password Lama</label>
                        <div class="password-wrapper">
                          <input type="password" id="old_password" name="old_password" class="form-control pg-input shadow-none" placeholder="Masukkan password lama" autocomplete="new-password">
                          <button type="button" class="btn-toggle-pw" data-target="old_password" title="Lihat / Sembunyikan">
                            <i class="fe fe-eye" id="icon-old_password"></i>
                          </button>
                        </div>
                      </div>
                    </div>

                    <div class="row g-3">
                      <div class="col-md-6">
                        <label for="new_password" class="pg-label d-block">Password Baru</label>
                        <div class="password-wrapper">
                          <input type="password" id="new_password" name="new_password" class="form-control pg-input shadow-none" placeholder="Minimal 6 karakter" autocomplete="new-password">
                          <button type="button" class="btn-toggle-pw" data-target="new_password" title="Lihat / Sembunyikan">
                            <i class="fe fe-eye" id="icon-new_password"></i>
                          </button>
                        </div>
                      </div>
                      <div class="col-md-6">
                        <label for="confirm_password" class="pg-label d-block">Konfirmasi Password Baru</label>
                        <div class="password-wrapper">
                          <input type="password" id="confirm_password" name="confirm_password" class="form-control pg-input shadow-none" placeholder="Ulangi password baru" autocomplete="new-password">
                          <button type="button" class="btn-toggle-pw" data-target="confirm_password" title="Lihat / Sembunyikan">
                            <i class="fe fe-eye" id="icon-confirm_password"></i>
                          </button>
                        </div>
                        <div id="pwMatchHint" style="font-size:11.5px; margin-top:4px;"></div>
                      </div>
                    </div>
                  </div>

                  <div class="px-4 py-3 border-top d-flex justify-content-end" style="background:#F9FAFB; border-color:#EAECF0 !important;">
                    <button type="submit" name="save_akun" class="btn-sp-primary">
                      <i class="fe fe-save"></i> Simpan Perubahan Akun
                    </button>
                  </div>
                </form>
              </div>

              <!-- RIGHT: PANDUAN KEAMANAN -->
              <div class="col-lg-4">
                <div class="pg-card">
                  <div class="px-4 py-3 border-bottom" style="border-color:#EAECF0 !important;">
                    <div style="font-size:14px; font-weight:700; color:#101828;">Keamanan &amp; Privasi Akun</div>
                  </div>
                  <div class="p-4" style="font-size:12.5px; color:#475467; line-height:1.6;">
                    <ul class="ps-3 mb-3">
                      <li>Setiap akun admin (Super Admin maupun Admin/HRD) memiliki kredensial terpisah.</li>
                      <li>Mengubah username atau password di sini <strong>tidak berdampak</strong> pada akun admin lainnya.</li>
                      <li>Gunakan kombinasi huruf besar, huruf kecil, dan angka agar password lebih kuat.</li>
                    </ul>
                    <div class="p-3 rounded-3" style="background:#EFF8FF; border:1px solid #B2DDFF; font-size:12px; color:#175CD3;">
                      <i class="fe fe-info me-1"></i> Pastikan Anda mengingat username &amp; password baru untuk sesi login berikutnya.
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>

        </main>
      </div>
    </div>

    <?php include "../dashboard/js.php"; ?>

    <?php if (!empty($flash_to_show)): $ft = $flash_to_show; ?>
    <script>
    $(function(){
      if (typeof showAdminInfoDialog === 'function') {
        showAdminInfoDialog({
          title: "<?= ($ft['type'] === 'success' ? 'Berhasil Disimpan' : 'Informasi') ?>",
          message: "<?= addslashes($ft['message']) ?>"
        });
      }
    });
    </script>
    <?php endif; ?>

    <script>
    (function(){
      // Tab Switcher
      document.querySelectorAll('.pg-tab-btn').forEach(function(btn) {
        btn.addEventListener('click', function() {
          var target = this.getAttribute('data-tab');
          document.querySelectorAll('.pg-tab-btn').forEach(function(b) { b.classList.remove('active'); });
          this.classList.add('active');
          document.getElementById('pane-koperasi').style.display = (target === 'koperasi') ? '' : 'none';
          document.getElementById('pane-akun').style.display = (target === 'akun') ? '' : 'none';

          if (window.history && window.history.replaceState) {
            var url = new URL(window.location.href);
            url.searchParams.set('tab', target);
            window.history.replaceState(null, '', url.toString());
          }
        });
      });

      // Dropzone Logo Upload + Live Preview
      var logoDropzone = document.getElementById('logoDropzone');
      var logoInput = document.getElementById('logoFileInput');
      var logoPreview = document.getElementById('logoPreviewImg');
      var logoLabel = document.getElementById('logoFileLabel');

      function handleLogoFile(file) {
        if (!file) return;
        logoLabel.textContent = file.name + ' (' + Math.round(file.size / 1024) + ' KB)';
        var reader = new FileReader();
        reader.onload = function(e) {
          if (logoPreview) {
            logoPreview.src = e.target.result;
            logoPreview.style.display = 'block';
          }
        };
        reader.readAsDataURL(file);
      }

      if (logoDropzone && logoInput) {
        logoDropzone.addEventListener('click', function() { logoInput.click(); });
        logoInput.addEventListener('change', function() {
          if (this.files && this.files[0]) handleLogoFile(this.files[0]);
        });
        logoDropzone.addEventListener('dragover', function(e) { e.preventDefault(); logoDropzone.classList.add('dragover'); });
        logoDropzone.addEventListener('dragleave', function() { logoDropzone.classList.remove('dragover'); });
        logoDropzone.addEventListener('drop', function(e) {
          e.preventDefault();
          logoDropzone.classList.remove('dragover');
          if (e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files[0]) {
            logoInput.files = e.dataTransfer.files;
            handleLogoFile(e.dataTransfer.files[0]);
          }
        });
      }

      // Live Preview Text Koperasi
      var mapInputs = [
        { input: 'nama', preview: 'previewKopNama', fallback: 'Koperasi GAS' },
        { input: 'penanggung', preview: 'previewKopPj', fallback: '-' },
        { input: 'email', preview: 'previewKopEmail', fallback: '-' },
        { input: 'telepon', preview: 'previewKopTelp', fallback: '-' },
        { input: 'alamat', preview: 'previewKopAlamat', fallback: '-' }
      ];
      mapInputs.forEach(function(item) {
        var el = document.getElementById(item.input);
        var pv = document.getElementById(item.preview);
        if (el && pv) {
          el.addEventListener('input', function() {
            var v = this.value.trim();
            pv.textContent = v !== '' ? v : item.fallback;
          });
        }
      });

      // Toggle Password Visibility
      document.querySelectorAll('.btn-toggle-pw').forEach(function(btn) {
        btn.addEventListener('click', function() {
          var targetId = this.getAttribute('data-target');
          var input = document.getElementById(targetId);
          var icon = document.getElementById('icon-' + targetId);
          if (!input || !icon) return;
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

      // Live Password Match Indicator
      var newPw = document.getElementById('new_password');
      var confPw = document.getElementById('confirm_password');
      var hint = document.getElementById('pwMatchHint');
      function checkPwMatch() {
        if (!newPw || !confPw || !hint) return;
        var v1 = newPw.value;
        var v2 = confPw.value;
        if (v2 === '') {
          hint.textContent = '';
          return;
        }
        if (v1 === v2) {
          hint.style.color = '#027A48';
          hint.textContent = 'Password baru cocok.';
        } else {
          hint.style.color = '#B42318';
          hint.textContent = 'Konfirmasi password belum cocok.';
        }
      }
      if (newPw && confPw) {
        newPw.addEventListener('input', checkPwMatch);
        confPw.addEventListener('input', checkPwMatch);
      }

      $('#btnTopRefresh').on('click', function() {
        var $btn = $(this);
        var $icon = $('#topRefreshIcon');
        $btn.prop('disabled', true);
        $icon.addClass('spin-animation');
        setTimeout(function() { window.location.reload(); }, 250);
      });
    })();
    </script>

  </body>
</html>
