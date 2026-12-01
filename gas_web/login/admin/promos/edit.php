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
    .pr-card {
      background: #FFFFFF;
      border: 1px solid #EAECF0;
      border-radius: 12px;
      box-shadow: 0 1px 3px rgba(16,24,40,0.04);
      overflow: hidden;
    }
    .pr-label {
      font-size: 12.5px;
      font-weight: 600;
      color: #344054;
      margin-bottom: 6px;
    }
    .pr-input, .pr-textarea {
      border: 1px solid #D0D5DD;
      border-radius: 8px;
      font-size: 13px;
      color: #101828;
      padding: 9px 12px;
    }
    .pr-input:focus, .pr-textarea:focus {
      border-color: #FF5F0A;
      outline: none;
      box-shadow: 0 0 0 3px rgba(255, 95, 10, 0.12);
    }
    .custom-select-modern {
      height: 38px;
      border: 1px solid #D0D5DD;
      border-radius: 8px;
      padding: 6px 32px 6px 12px;
      font-size: 13px;
      font-weight: 500;
      color: #344054;
      background-color: #FFFFFF;
      background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 16 16'%3e%3cpath fill='none' stroke='%23344054' stroke-linecap='round' stroke-linejoin='round' stroke-width='2' d='m2 5 6 6 6-6'/%3e%3c/svg%3e");
      background-repeat: no-repeat;
      background-position: right 12px center;
      background-size: 12px 10px;
      appearance: none;
      -webkit-appearance: none;
      cursor: pointer;
    }
    .custom-select-modern:focus {
      border-color: #FF5F0A;
      outline: none;
      box-shadow: 0 0 0 3px rgba(255, 95, 10, 0.12);
    }
    .upload-dropzone {
      border: 2px dashed #D0D5DD;
      border-radius: 12px;
      background: #F9FAFB;
      padding: 20px 18px;
      text-align: center;
      cursor: pointer;
      transition: all 0.18s ease;
    }
    .upload-dropzone:hover, .upload-dropzone.dragover {
      border-color: #FF5F0A;
      background: #FFF9F5;
    }
    .form-switch .form-check-input.pr-switch {
      width: 40px;
      height: 22px;
      cursor: pointer;
    }
    .form-switch .form-check-input.pr-switch:checked {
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
    .promo-preview-card {
      background: #FFFFFF;
      border: 1px solid #EAECF0;
      border-radius: 12px;
      overflow: hidden;
      box-shadow: 0 4px 14px rgba(16, 24, 40, 0.06);
    }
    .promo-preview-img-box {
      width: 100%;
      height: 170px;
      background: #F2F4F7;
      display: flex;
      align-items: center;
      justify-content: center;
      overflow: hidden;
      position: relative;
    }
    .promo-preview-img-box img {
      width: 100%;
      height: 100%;
      object-fit: cover;
    }
  </style>
</head>

<body>

  <?php include "../dashboard/icon.php"; ?>
  <?php include "../dashboard/header.php"; ?>

  <?php
  $errors = [];
  $promo = null;

  $id = intval($_GET['id'] ?? 0);
  if ($id <= 0) {
    header('Location: index.php');
    exit();
  }

  $stmt = $con->prepare("SELECT * FROM promos WHERE id = ?");
  $stmt->bind_param("i", $id);
  $stmt->execute();
  $result = $stmt->get_result();
  $promo = $result->fetch_assoc();

  if (!$promo) {
    header('Location: index.php');
    exit();
  }

  if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $badge = trim($_POST['badge'] ?? '');
    $badge_color = trim($_POST['badge_color'] ?? 'orange');
    $start_date = !empty(trim($_POST['start_date'] ?? '')) ? trim($_POST['start_date']) : null;
    $end_date = !empty(trim($_POST['end_date'] ?? '')) ? trim($_POST['end_date']) : null;
    $sort_order = intval($_POST['sort_order'] ?? 0);
    $is_active = isset($_POST['is_active']) ? 1 : 0;

    if (empty($title)) {
      $errors[] = 'Judul promo wajib diisi';
    }

    if (!empty($start_date) && !empty($end_date)) {
      if (strtotime($start_date) > strtotime($end_date)) {
        $errors[] = 'Tanggal mulai tidak boleh lebih besar dari tanggal berakhir';
      }
    }

    $image_path = $promo['image_path'];
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
      $allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
      $max_size = 5 * 1024 * 1024;

      if (!in_array($_FILES['image']['type'], $allowed_types)) {
        $errors[] = 'Tipe file tidak didukung. Gunakan JPG, PNG, GIF, atau WebP';
      } elseif ($_FILES['image']['size'] > $max_size) {
        $errors[] = 'Ukuran file maksimal 5MB';
      } else {
        if (!empty($promo['image_path']) && file_exists('../../../../gas_storage/promos/' . $promo['image_path'])) {
          unlink('../../../../gas_storage/promos/' . $promo['image_path']);
        }

        $extension = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
        $filename = uniqid('promo_', true) . '.' . $extension;
        $upload_dir = __DIR__ . '/../../../../gas_storage/promos/';

        if (!is_dir($upload_dir)) {
          mkdir($upload_dir, 0755, true);
        }

        if (move_uploaded_file($_FILES['image']['tmp_name'], $upload_dir . $filename)) {
          $image_path = $filename;
        } else {
          $errors[] = 'Gagal mengunggah gambar';
        }
      }
    }

    if (empty($errors)) {
      $stmt = $con->prepare("UPDATE promos SET title = ?, description = ?, image_path = ?, badge = ?, badge_color = ?, start_date = ?, end_date = ?, is_active = ?, sort_order = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?");
      $stmt->bind_param("sssssssiii", $title, $description, $image_path, $badge, $badge_color, $start_date, $end_date, $is_active, $sort_order, $id);

      if ($stmt->execute()) {
        echo "<script>window.location.href='index.php';</script>";
        exit;
      } else {
        $errors[] = 'Gagal memperbarui promo: ' . $con->error;
      }
    }
  }

  $currentImgSrc = (!empty($promo['image_path']) && file_exists('../../../../gas_storage/promos/' . $promo['image_path']))
    ? '../../../../gas_storage/promos/' . htmlspecialchars($promo['image_path'], ENT_QUOTES, 'UTF-8')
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
              Edit Promo Deals
            </h3>
            <div class="d-flex align-items-center gap-2 flex-wrap" style="font-size:13px; color:#475467;">
              <span style="font-weight:600; color:#344054;"><?php echo $tanggalIndonesia; ?></span>
              <span style="color:#D0D5DD;">&bull;</span>
              <span>Perbarui detail, gambar, badge, atau periode promo penawaran</span>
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
            <div class="pr-card">
              <div class="px-4 py-3 border-bottom" style="border-color:#EAECF0 !important;">
                <div style="font-size:14.5px; font-weight:700; color:#101828;">Form Edit Promo</div>
                <div style="font-size:12px; color:#667085;">Kosongkan unggahan gambar jika tetap ingin memakai gambar saat ini</div>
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
                  <div class="mb-3">
                    <label for="title" class="pr-label d-block">Judul Promo <span class="text-danger">*</span></label>
                    <input type="text" class="form-control pr-input shadow-none" id="title" name="title"
                           value="<?php echo htmlspecialchars($_POST['title'] ?? $promo['title'], ENT_QUOTES, 'UTF-8'); ?>" required>
                  </div>

                  <div class="mb-3">
                    <label for="description" class="pr-label d-block">Deskripsi Promo</label>
                    <textarea class="form-control pr-textarea shadow-none" id="description" name="description" rows="3"><?php echo htmlspecialchars($_POST['description'] ?? ($promo['description'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></textarea>
                  </div>

                  <div class="mb-3">
                    <label class="pr-label d-block">Ganti Gambar Promo (Opsional)</label>
                    <input type="file" name="image" id="imageInput" accept="image/jpeg,image/png,image/gif,image/webp" class="d-none">
                    <div class="upload-dropzone" id="dropzone">
                      <div style="font-size:13px; font-weight:600; color:#101828;">
                        <i class="fe fe-upload me-1" style="color:#FF5F0A;"></i> Klik atau seret gambar baru ke sini
                      </div>
                      <div style="font-size:11.5px; color:#667085; margin-top:4px;">
                        Format: JPG, PNG, GIF, WebP (Maks. 5MB) &bull; Rekomendasi: 800&times;600px
                      </div>
                      <div id="selectedFileName" style="font-size:12px; font-weight:600; color:#EA580C; margin-top:6px;"></div>
                    </div>
                  </div>

                  <div class="row g-3 mb-3">
                    <div class="col-md-6">
                      <label for="badge" class="pr-label d-block">Badge Label</label>
                      <input type="text" class="form-control pr-input shadow-none" id="badge" name="badge"
                             value="<?php echo htmlspecialchars($_POST['badge'] ?? ($promo['badge'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>">
                    </div>
                    <div class="col-md-6">
                      <label for="badge_color" class="pr-label d-block">Warna Badge</label>
                      <?php $bc = $_POST['badge_color'] ?? ($promo['badge_color'] ?? 'orange'); ?>
                      <select class="form-select custom-select-modern shadow-none w-100" id="badge_color" name="badge_color">
                        <option value="orange" <?php echo ($bc === 'orange') ? 'selected' : ''; ?>>Orange</option>
                        <option value="red" <?php echo ($bc === 'red') ? 'selected' : ''; ?>>Merah</option>
                        <option value="green" <?php echo ($bc === 'green') ? 'selected' : ''; ?>>Hijau</option>
                        <option value="blue" <?php echo ($bc === 'blue') ? 'selected' : ''; ?>>Biru</option>
                      </select>
                    </div>
                  </div>

                  <div class="row g-3 mb-3">
                    <div class="col-md-6">
                      <label for="start_date" class="pr-label d-block">Tanggal Mulai</label>
                      <input type="date" class="form-control pr-input shadow-none" id="start_date" name="start_date"
                             value="<?php echo htmlspecialchars($_POST['start_date'] ?? ($promo['start_date'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>">
                    </div>
                    <div class="col-md-6">
                      <label for="end_date" class="pr-label d-block">Tanggal Berakhir</label>
                      <input type="date" class="form-control pr-input shadow-none" id="end_date" name="end_date"
                             value="<?php echo htmlspecialchars($_POST['end_date'] ?? ($promo['end_date'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>">
                    </div>
                  </div>

                  <div class="row g-3 mb-4">
                    <div class="col-md-6">
                      <label for="sort_order" class="pr-label d-block">Urutan Tampil</label>
                      <input type="number" class="form-control pr-input shadow-none" id="sort_order" name="sort_order"
                             value="<?php echo intval($_POST['sort_order'] ?? ($promo['sort_order'] ?? 0)); ?>" min="0">
                      <div style="font-size:11.5px; color:#667085; margin-top:4px;">Angka lebih kecil tampil lebih dulu (0 = tertinggi)</div>
                    </div>
                    <div class="col-md-6 d-flex align-items-center">
                      <div class="p-3 rounded-3 w-100" style="background:#F9FAFB; border:1px solid #EAECF0;">
                        <div class="form-check form-switch d-flex align-items-center justify-content-between ps-0 mb-0">
                          <div>
                            <label class="form-check-label fw-semibold d-block" for="is_active" style="font-size:13px; color:#101828;">Promo Aktif</label>
                            <span style="font-size:11.5px; color:#667085;">Tampilkan di aplikasi mobile</span>
                          </div>
                          <input class="form-check-input pr-switch ms-2" type="checkbox" id="is_active" name="is_active" <?php echo !empty($promo['is_active']) ? 'checked' : ''; ?>>
                        </div>
                      </div>
                    </div>
                  </div>

                  <div class="d-flex align-items-center gap-2 pt-2 border-top" style="border-color:#F2F4F7 !important;">
                    <button type="submit" class="btn-sp-primary">
                      <i class="fe fe-save"></i> Perbarui Promo
                    </button>
                    <a href="index.php" class="btn-white">Batal</a>
                  </div>
                </form>
              </div>
            </div>
          </div>

          <!-- RIGHT: LIVE PREVIEW & PANDUAN -->
          <div class="col-lg-4 d-flex flex-column gap-3">
            <div class="pr-card">
              <div class="px-4 py-3 border-bottom d-flex justify-content-between align-items-center" style="border-color:#EAECF0 !important;">
                <div style="font-size:14px; font-weight:700; color:#101828;">Pratinjau Kartu Promo</div>
                <span style="font-size:11px; color:#667085;">Live Preview</span>
              </div>
              <div class="p-3" style="background:#F9FAFB;">
                <div class="promo-preview-card">
                  <div class="promo-preview-img-box">
                    <?php if ($currentImgSrc): ?>
                      <img id="previewImg" src="<?php echo $currentImgSrc; ?>" alt="Preview Promo">
                    <?php else: ?>
                      <img id="previewImg" src="" alt="Preview Promo" style="display:none;">
                      <div id="previewImgPlaceholder" class="text-center text-muted">
                        <i class="fe fe-image d-block mb-1" style="font-size:26px; color:#98A2B3;"></i>
                        <span style="font-size:11.5px;">Belum ada gambar</span>
                      </div>
                    <?php endif; ?>
                    <span id="previewBadge" class="position-absolute top-0 end-0 m-2" style="display:none; padding:3px 10px; border-radius:6px; font-size:11px; font-weight:700;"></span>
                  </div>
                  <div class="p-3">
                    <div id="previewTitle" style="font-size:14px; font-weight:700; color:#101828; line-height:1.35;"></div>
                    <div id="previewDesc" style="font-size:12px; color:#667085; margin-top:4px; line-height:1.45;"></div>
                  </div>
                </div>
              </div>
            </div>

            <div class="pr-card">
              <div class="px-4 py-3 border-bottom" style="border-color:#EAECF0 !important;">
                <div style="font-size:14px; font-weight:700; color:#101828;">Panduan Edit</div>
              </div>
              <div class="p-4" style="font-size:12.5px; color:#475467; line-height:1.6;">
                <ul class="ps-3 mb-0">
                  <li>Upload gambar baru hanya jika ingin mengganti gambar saat ini.</li>
                  <li>Gambar lama otomatis terhapus saat Anda mengunggah gambar pengganti.</li>
                  <li>Perubahan urutan dan status langsung tampil di aplikasi setelah disimpan.</li>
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
    var titleInput = document.getElementById('title');
    var descInput = document.getElementById('description');
    var badgeInput = document.getElementById('badge');
    var colorSelect = document.getElementById('badge_color');

    var previewTitle = document.getElementById('previewTitle');
    var previewDesc = document.getElementById('previewDesc');
    var previewBadge = document.getElementById('previewBadge');

    var colorStyles = {
      orange: { bg: '#FFF4ED', color: '#C4320A', border: '#FFD6BA' },
      red:    { bg: '#FEF3F2', color: '#B42318', border: '#FECDCA' },
      green:  { bg: '#ECFDF3', color: '#027A48', border: '#A6F4C5' },
      blue:   { bg: '#EFF8FF', color: '#175CD3', border: '#B2DDFF' }
    };

    function updatePreview() {
      var t = (titleInput.value || '').trim();
      var d = (descInput.value || '').trim();
      var b = (badgeInput.value || '').trim();
      var c = colorSelect.value || 'orange';
      var st = colorStyles[c] || colorStyles.orange;

      previewTitle.textContent = t !== '' ? t : 'Judul Promo Anda';
      previewDesc.textContent = d !== '' ? d : 'Deskripsi singkat promo akan tampil di sini secara real-time.';

      if (b !== '') {
        previewBadge.style.display = 'inline-block';
        previewBadge.textContent = b;
        previewBadge.style.background = st.bg;
        previewBadge.style.color = st.color;
        previewBadge.style.border = '1px solid ' + st.border;
      } else {
        previewBadge.style.display = 'none';
      }
    }

    [titleInput, descInput, badgeInput].forEach(function(el) {
      if (el) el.addEventListener('input', updatePreview);
    });
    if (colorSelect) colorSelect.addEventListener('change', updatePreview);
    updatePreview();

    // Dropzone upload
    var dropzone = document.getElementById('dropzone');
    var fileInput = document.getElementById('imageInput');
    var previewImg = document.getElementById('previewImg');
    var previewPh = document.getElementById('previewImgPlaceholder');
    var fileLabel = document.getElementById('selectedFileName');

    function handleFile(file) {
      if (!file) return;
      fileLabel.textContent = 'File baru dipilih: ' + file.name + ' (' + Math.round(file.size / 1024) + ' KB)';
      var reader = new FileReader();
      reader.onload = function(e) {
        if (previewImg) {
          previewImg.src = e.target.result;
          previewImg.style.display = 'block';
        }
        if (previewPh) previewPh.style.display = 'none';
      };
      reader.readAsDataURL(file);
    }

    dropzone.addEventListener('click', function() { fileInput.click(); });
    fileInput.addEventListener('change', function() {
      if (this.files && this.files[0]) handleFile(this.files[0]);
    });
    dropzone.addEventListener('dragover', function(e) { e.preventDefault(); dropzone.classList.add('dragover'); });
    dropzone.addEventListener('dragleave', function() { dropzone.classList.remove('dragover'); });
    dropzone.addEventListener('drop', function(e) {
      e.preventDefault();
      dropzone.classList.remove('dragover');
      if (e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files[0]) {
        fileInput.files = e.dataTransfer.files;
        handleFile(e.dataTransfer.files[0]);
      }
    });
  })();
  </script>

</body>
</html>
