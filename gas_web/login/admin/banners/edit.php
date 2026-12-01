<?php
date_default_timezone_set('Asia/Jakarta');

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
    .bn-card {
      background: #FFFFFF;
      border: 1px solid #EAECF0;
      border-radius: 12px;
      box-shadow: 0 1px 3px rgba(16,24,40,0.04);
      overflow: hidden;
    }
    .bn-label {
      font-size: 12.5px;
      font-weight: 600;
      color: #344054;
      margin-bottom: 6px;
    }
    .bn-input {
      border: 1px solid #D0D5DD;
      border-radius: 8px;
      font-size: 13px;
      color: #101828;
      padding: 9px 12px;
    }
    .bn-input:focus {
      border-color: #FF5F0A;
      outline: none;
      box-shadow: 0 0 0 3px rgba(255, 95, 10, 0.12);
    }
    .upload-dropzone {
      border: 2px dashed #D0D5DD;
      border-radius: 12px;
      background: #F9FAFB;
      padding: 22px 18px;
      text-align: center;
      cursor: pointer;
      transition: all 0.18s ease;
    }
    .upload-dropzone:hover, .upload-dropzone.dragover {
      border-color: #FF5F0A;
      background: #FFF9F5;
    }
    .current-banner-box {
      border-radius: 10px;
      overflow: hidden;
      border: 1px solid #EAECF0;
      display: inline-block;
      max-width: 100%;
    }
    .current-banner-box img {
      max-height: 200px;
      width: auto;
      max-width: 100%;
      display: block;
    }
    .form-switch .form-check-input.bn-switch {
      width: 40px;
      height: 22px;
      cursor: pointer;
    }
    .form-switch .form-check-input.bn-switch:checked {
      background-color: #12B76A;
      border-color: #12B76A;
    }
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
      text-decoration: none;
      padding: 7px 14px;
    }
    .btn-white:hover {
      background: #F9FAFB;
      border-color: #98A2B3;
      color: #101828;
    }
    .info-row {
      display: flex;
      justify-content: space-between;
      padding: 9px 0;
      border-bottom: 1px solid #F2F4F7;
      font-size: 12.5px;
    }
    .info-row:last-child {
      border-bottom: none;
    }
  </style>
</head>

<body>

  <?php include "../dashboard/icon.php"; ?>
  <?php include "../dashboard/header.php"; ?>

  <?php
  $errors = [];
  $banner = null;

  $id = intval($_GET['id'] ?? 0);
  if ($id <= 0) {
    header('Location: index.php');
    exit();
  }

  $stmt = $con->prepare("SELECT * FROM banners WHERE id = ?");
  $stmt->bind_param("i", $id);
  $stmt->execute();
  $result = $stmt->get_result();
  $banner = $result->fetch_assoc();

  if (!$banner) {
    header('Location: index.php');
    exit();
  }

  if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $sort_order = intval($_POST['sort_order'] ?? 0);
    $is_active = isset($_POST['is_active']) ? 1 : 0;

    $image_path = $banner['image_path'];
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
      $allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
      $max_size = 5 * 1024 * 1024;

      if (!in_array($_FILES['image']['type'], $allowed_types)) {
        $errors[] = 'Tipe file tidak didukung. Gunakan JPG, PNG, GIF, atau WebP';
      } elseif ($_FILES['image']['size'] > $max_size) {
        $errors[] = 'Ukuran file maksimal 5MB';
      } else {
        if (!empty($banner['image_path']) && file_exists('../../../../gas_storage/banners/' . $banner['image_path'])) {
          unlink('../../../../gas_storage/banners/' . $banner['image_path']);
        }

        $extension = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
        $filename = uniqid('banner_', true) . '.' . $extension;
        $upload_dir = __DIR__ . '/../../../../gas_storage/banners/';

        if (!is_dir($upload_dir)) {
          mkdir($upload_dir, 0755, true);
        }

        $upload_path = $upload_dir . $filename;
        if (move_uploaded_file($_FILES['image']['tmp_name'], $upload_path)) {
          $image_path = $filename;
        } else {
          $errors[] = 'Gagal mengunggah gambar';
        }
      }
    }

    if (empty($errors)) {
      $stmt = $con->prepare("UPDATE banners SET image_path = ?, is_active = ?, sort_order = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?");
      $stmt->bind_param("siii", $image_path, $is_active, $sort_order, $id);

      if ($stmt->execute()) {
        echo "<script>window.location.href='index.php';</script>";
        exit;
      } else {
        $errors[] = 'Gagal memperbarui Slider: ' . $con->error;
      }
    }
  }

  $currentImgSrc = (!empty($banner['image_path']) && file_exists('../../../../gas_storage/banners/' . $banner['image_path']))
    ? '../../../../gas_storage/banners/' . htmlspecialchars($banner['image_path'], ENT_QUOTES, 'UTF-8')
    : '';
  ?>

  <div class="container-fluid">
    <div class="row">

      <?php include "../dashboard/menu.php"; ?>

      <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 py-4" style="background:#F8F9FA; min-height:100vh;">

        <!-- TOP BAR -->
        <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pb-3 mb-4 border-bottom" style="border-color:#EAECF0 !important;">
          <div>
            <h3 class="mb-1" style="font-weight:700; color:#101828; font-size:22px; letter-spacing:-0.4px;">
              Edit Slider #<?php echo intval($banner['id']); ?>
            </h3>
            <div class="d-flex align-items-center gap-2 flex-wrap" style="font-size:13px; color:#475467;">
              <span style="font-weight:600; color:#344054;"><?php echo $tanggalIndonesia; ?></span>
              <span style="color:#D0D5DD;">&bull;</span>
              <span>Perbarui gambar, urutan tampil, atau status aktif slider</span>
            </div>
          </div>
          <div>
            <a href="index.php" class="btn-white">
              <i class="fe fe-arrow-left"></i> Kembali ke Daftar
            </a>
          </div>
        </div>

        <div class="row g-4">
          <!-- LEFT: FORM -->
          <div class="col-lg-8">
            <div class="bn-card">
              <div class="px-4 py-3 border-bottom" style="border-color:#EAECF0 !important;">
                <div style="font-size:14.5px; font-weight:700; color:#101828;">Form Edit Slider</div>
                <div style="font-size:12px; color:#667085;">Kosongkan unggahan gambar jika tidak ingin mengganti banner saat ini</div>
              </div>
              <div class="p-4">
                <?php if (!empty($errors)): ?>
                  <div class="alert alert-danger mb-3" style="border-radius:8px; font-size:13px;">
                    <ul class="mb-0 ps-3">
                      <?php foreach ($errors as $err): ?>
                        <li><?php echo htmlspecialchars($err, ENT_QUOTES, 'UTF-8'); ?></li>
                      <?php endforeach; ?>
                    </ul>
                  </div>
                <?php endif; ?>

                <form method="POST" enctype="multipart/form-data">
                  <div class="mb-4">
                    <label class="bn-label d-block">Gambar Slider Saat Ini</label>
                    <?php if ($currentImgSrc): ?>
                      <div class="current-banner-box">
                        <img id="previewImg" src="<?php echo $currentImgSrc; ?>" alt="Banner Saat Ini">
                      </div>
                    <?php else: ?>
                      <div class="p-4 rounded-3 text-muted text-center" style="background:#F9FAFB; border:1px dashed #D0D5DD;">
                        Gambar belum tersedia
                      </div>
                    <?php endif; ?>
                  </div>

                  <div class="mb-4">
                    <label class="bn-label d-block">Ganti Gambar Baru (Opsional)</label>
                    <input type="file" name="image" id="imageInput" accept="image/jpeg,image/png,image/gif,image/webp" class="d-none">
                    <div class="upload-dropzone" id="dropzone">
                      <div style="font-size:13px; font-weight:600; color:#101828;">
                        <i class="fe fe-upload me-1" style="color:#FF5F0A;"></i> Klik atau seret gambar baru ke sini
                      </div>
                      <div style="font-size:11.5px; color:#667085; margin-top:4px;">
                        Format: JPG, PNG, GIF, WebP (Maks. 5MB)
                      </div>
                      <div id="selectedFileName" style="font-size:12px; font-weight:600; color:#EA580C; margin-top:6px;"></div>
                    </div>
                  </div>

                  <div class="row g-3 mb-4">
                    <div class="col-md-6">
                      <label for="sort_order" class="bn-label d-block">Urutan Tampil</label>
                      <input type="number" name="sort_order" id="sort_order" class="form-control bn-input shadow-none" value="<?php echo intval($banner['sort_order'] ?? 0); ?>" min="0">
                      <div style="font-size:11.5px; color:#667085; margin-top:4px;">
                        Angka lebih kecil akan tampil lebih dulu (0 = tertinggi)
                      </div>
                    </div>

                    <div class="col-md-6 d-flex align-items-center">
                      <div class="p-3 rounded-3 w-100" style="background:#F9FAFB; border:1px solid #EAECF0;">
                        <div class="form-check form-switch d-flex align-items-center justify-content-between ps-0 mb-0">
                          <div>
                            <label class="form-check-label fw-semibold d-block" for="is_active" style="font-size:13px; color:#101828;">Slider Aktif</label>
                            <span style="font-size:11.5px; color:#667085;">Tampilkan di aplikasi mobile</span>
                          </div>
                          <input class="form-check-input bn-switch ms-2" type="checkbox" name="is_active" id="is_active" <?php echo !empty($banner['is_active']) ? 'checked' : ''; ?>>
                        </div>
                      </div>
                    </div>
                  </div>

                  <div class="d-flex align-items-center gap-2 pt-2 border-top" style="border-color:#F2F4F7 !important;">
                    <button type="submit" class="btn-sp-primary">
                      <i class="fe fe-save"></i> Perbarui Slider
                    </button>
                    <a href="index.php" class="btn-white">Batal</a>
                  </div>
                </form>
              </div>
            </div>
          </div>

          <!-- RIGHT: INFO & PANDUAN -->
          <div class="col-lg-4 d-flex flex-column gap-3">
            <div class="bn-card">
              <div class="px-4 py-3 border-bottom" style="border-color:#EAECF0 !important;">
                <div style="font-size:14px; font-weight:700; color:#101828;">Informasi Slider</div>
              </div>
              <div class="px-4 py-3">
                <div class="info-row">
                  <span style="color:#667085;">ID Slider</span>
                  <strong style="color:#101828;">#<?php echo intval($banner['id']); ?></strong>
                </div>
                <div class="info-row">
                  <span style="color:#667085;">Dibuat</span>
                  <span style="color:#344054; font-weight:500;">
                    <?php echo !empty($banner['created_at']) ? date('d/m/Y H:i', strtotime($banner['created_at'])) : '-'; ?>
                  </span>
                </div>
                <div class="info-row">
                  <span style="color:#667085;">Diubah Terakhir</span>
                  <span style="color:#344054; font-weight:500;">
                    <?php echo !empty($banner['updated_at']) ? date('d/m/Y H:i', strtotime($banner['updated_at'])) : '-'; ?>
                  </span>
                </div>
              </div>
            </div>

            <div class="bn-card">
              <div class="px-4 py-3 border-bottom" style="border-color:#EAECF0 !important;">
                <div style="font-size:14px; font-weight:700; color:#101828;">Panduan Edit</div>
              </div>
              <div class="p-4" style="font-size:12.5px; color:#475467; line-height:1.6;">
                <ul class="ps-3 mb-0">
                  <li>Upload gambar baru hanya jika diperlukan.</li>
                  <li>Gambar lama akan otomatis terhapus saat Anda mengunggah gambar pengganti.</li>
                  <li>Perubahan urutan dan status akan langsung terlihat di aplikasi setelah disimpan.</li>
                </ul>
              </div>
            </div>
          </div>
        </div>

      </main>
    </div>
  </div>

  <?php include "../dashboard/js.php"; ?>

  <script>
  (function(){
    var dropzone = document.getElementById('dropzone');
    var input = document.getElementById('imageInput');
    var previewImg = document.getElementById('previewImg');
    var fileLabel = document.getElementById('selectedFileName');

    function handleFile(file) {
      if (!file) return;
      fileLabel.textContent = 'File baru dipilih: ' + file.name + ' (' + Math.round(file.size / 1024) + ' KB)';
      var reader = new FileReader();
      reader.onload = function(e) {
        if (previewImg) previewImg.src = e.target.result;
      };
      reader.readAsDataURL(file);
    }

    dropzone.addEventListener('click', function() { input.click(); });
    input.addEventListener('change', function() {
      if (this.files && this.files[0]) handleFile(this.files[0]);
    });
    dropzone.addEventListener('dragover', function(e) {
      e.preventDefault();
      dropzone.classList.add('dragover');
    });
    dropzone.addEventListener('dragleave', function() {
      dropzone.classList.remove('dragover');
    });
    dropzone.addEventListener('drop', function(e) {
      e.preventDefault();
      dropzone.classList.remove('dragover');
      if (e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files[0]) {
        input.files = e.dataTransfer.files;
        handleFile(e.dataTransfer.files[0]);
      }
    });
  })();
  </script>

</body>
</html>
