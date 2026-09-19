<!DOCTYPE html>
<html lang="en" data-bs-theme="auto">

<?php include "../dashboard/head.php"; ?>

<body>

  <?php include "../dashboard/icon.php"; ?>

  <?php include "../dashboard/header.php"; ?>

  <?php
  // Koneksi sudah ada dari head.php

  $errors = [];
  $success = false;

  if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $sort_order = intval($_POST['sort_order'] ?? 0);
    $is_active = isset($_POST['is_active']) ? 1 : 0;

    // Handle file upload
    $image_path = '';
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
      $allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
      $max_size = 5 * 1024 * 1024; // 5MB

      if (!in_array($_FILES['image']['type'], $allowed_types)) {
        $errors[] = 'Tipe file tidak didukung. Gunakan JPG, PNG, GIF, atau WebP';
      } elseif ($_FILES['image']['size'] > $max_size) {
        $errors[] = 'Ukuran file maksimal 5MB';
      } else {
        // Generate unique filename
        $extension = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
        $filename = uniqid('banner_', true) . '.' . $extension;
        $upload_dir = __DIR__ . '/../../../../gas_storage/banners/';

        // Create directory if it doesn't exist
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

    // If no errors, save to database
    if (empty($errors)) {
      $stmt = $con->prepare("INSERT INTO banners (image_path, is_active, sort_order) VALUES (?, ?, ?)");
      $stmt->bind_param("sii", $image_path, $is_active, $sort_order);

      if ($stmt->execute()) {
        $success = true;
        echo "<script>window.location.href='index.php';</script>";
        exit;
      } else {
        $errors[] = 'Gagal menyimpan banner: ' . $con->error;
      }
    }
  }
  ?>

  <div class="container-fluid">
    <div class="row">

      <?php include "../dashboard/menu.php"; ?>

      <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
        <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
          <div class="btn-toolbar mb-2 mb-md-0">
            <h5>Tambah Slider</h5>
          </div>
          <div class="btn-toolbar mb-2 mb-md-0">
            <a href="index.php" class="btn btn-secondary">
              <i class="fe fe-arrow-left"></i> Kembali
            </a>
          </div>
        </div>

        <!-- ISI HALAMAN -->
        <div class="row">
          <div class="col-lg-8">
            <div class="card">
              <div class="card-header">
                <h6 class="card-title mb-0">Form Tambah Banner</h6>
              </div>
              <div class="card-body">
                <?php if ($success): ?>
                  <div class="alert alert-success">
                    <i class="fe fe-check-circle"></i> Banner berhasil ditambahkan! Mengalihkan...
                  </div>
                <?php endif; ?>

                <?php if (!empty($errors)): ?>
                  <div class="alert alert-danger">
                    <ul class="mb-0">
                      <?php foreach ($errors as $error): ?>
                        <li><?php echo htmlspecialchars($error); ?></li>
                      <?php endforeach; ?>
                    </ul>
                  </div>
                <?php endif; ?>

                <form method="post" enctype="multipart/form-data">

                  <div class="mb-3">
                    <label for="image" class="form-label">Gambar Banner</label>
                    <input type="file" class="form-control" id="image" name="image" accept="image/*">
                    <div class="form-text">
                      Format: JPG, PNG, GIF, WebP. Maksimal 5MB.
                      <br>Rekomendasi: 1440x900px untuk hasil optimal
                    </div>
                  </div>

                  <div class="mb-3">
                    <label for="sort_order" class="form-label">Urutan Tampil</label>
                    <input type="number" class="form-control" id="sort_order" name="sort_order"
                           value="<?php echo htmlspecialchars($_POST['sort_order'] ?? '0'); ?>" min="0">
                    <div class="form-text">Angka lebih kecil akan tampil lebih dulu (0 = tertinggi)</div>
                  </div>

                  <div class="mb-3">
                    <div class="form-check">
                      <input class="form-check-input" type="checkbox" id="is_active" name="is_active"
                             <?php echo isset($_POST['is_active']) ? 'checked' : 'checked'; ?>>
                      <label class="form-check-label" for="is_active">
                        Banner Aktif
                      </label>
                    </div>
                    <div class="form-text">Banner yang aktif akan ditampilkan di aplikasi</div>
                  </div>

                  <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-primary">
                      <i class="fe fe-save"></i> Simpan Banner
                    </button>
                    <a href="index.php" class="btn btn-secondary">Batal</a>
                  </div>
                </form>
              </div>
            </div>
          </div>

          <div class="col-lg-4">
            <div class="card">
              <div class="card-header">
                <h6 class="card-title mb-0">Panduan</h6>
              </div>
              <div class="card-body">
                <h6>Tips Membuat Banner:</h6>
                <ul class="small">
                  <li>Gunakan gambar dengan resolusi tinggi</li>
                  <li>Pastikan teks mudah dibaca</li>
                  <li>Gunakan warna yang kontras</li>
                  <li>Ukuran optimal: 1440x900px</li>
                  <li>Format file: JPG/PNG untuk kualitas terbaik</li>
                </ul>

                <h6 class="mt-3">Urutan Tampil:</h6>
                <p class="small">Banner dengan urutan lebih kecil akan tampil lebih dulu. Jika urutan sama, banner terbaru yang akan tampil lebih dulu.</p>
              </div>
            </div>
          </div>
        </div>

      </main>
    </div>
  </div>

  <?php include "../dashboard/js.php"; ?>

</body>
</html>