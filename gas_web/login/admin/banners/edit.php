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
  $banner = null;

  // Get banner ID
  $id = intval($_GET['id'] ?? 0);
  if ($id <= 0) {
    header('Location: index.php');
    exit();
  }

  // Get banner data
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

    // Handle file upload
    $image_path = $banner['image_path']; // Keep existing image by default
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
      $allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
      $max_size = 5 * 1024 * 1024; // 5MB

      if (!in_array($_FILES['image']['type'], $allowed_types)) {
        $errors[] = 'Tipe file tidak didukung. Gunakan JPG, PNG, GIF, atau WebP';
      } elseif ($_FILES['image']['size'] > $max_size) {
        $errors[] = 'Ukuran file maksimal 5MB';
      } else {
        // Delete old image if exists
        if (!empty($banner['image_path']) && file_exists('../../../../gas_storage/banners/' . $banner['image_path'])) {
          unlink('../../../../gas_storage/banners/' . $banner['image_path']);
        }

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

    // If no errors, update database
    if (empty($errors)) {
      $stmt = $con->prepare("UPDATE banners SET image_path = ?, is_active = ?, sort_order = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?");
      $stmt->bind_param("siis", $image_path, $is_active, $sort_order, $id);

      if ($stmt->execute()) {
        $success = true;
        echo "<script>window.location.href='index.php';</script>";
        exit;
      } else {
        $errors[] = 'Gagal memperbarui Slider: ' . $con->error;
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
            <h5>Edit Slider</h5>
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
                <h6 class="card-title mb-0 text-center">Form Edit Slider</h6>
              </div>
              <div class="card-body">
                <?php if ($success): ?>
                  <div class="alert alert-success">
                    <i class="fe fe-check-circle"></i> Banner berhasil diperbarui! Mengalihkan...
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
                    <label class="form-label">Gambar Slider Saat Ini</label>
                    <div class="mb-2">
                      <?php if (!empty($banner['image_path']) && file_exists('../../../../gas_storage/banners/' . $banner['image_path'])): ?>
                        <img src="../../../../gas_storage/banners/<?php echo htmlspecialchars($banner['image_path']); ?>"
                             alt="Current Banner" class="img-thumbnail" style="max-width: 300px; max-height: 150px;">
                      <?php else: ?>
                        <div class="bg-light d-flex align-items-center justify-content-center p-3" style="width: 300px; height: 150px; border-radius: 4px;">
                          <i class="fe fe-image text-muted" style="font-size: 2rem;"></i>
                        </div>
                      <?php endif; ?>
                    </div>
                    <label for="image" class="form-label">Upload Gambar Baru (Opsional)</label>
                    <input type="file" class="form-control" id="image" name="image" accept="image/*">
                    <div class="form-text">
                      Biarkan kosong jika tidak ingin mengubah gambar. Format: JPG, PNG, GIF, WebP. Maksimal 5MB.
                    </div>
                  </div>

                  <div class="mb-3">
                    <label for="sort_order" class="form-label">Urutan Tampil</label>
                    <input type="number" class="form-control" id="sort_order" name="sort_order"
                           value="<?php echo htmlspecialchars($banner['sort_order']); ?>" min="0">
                    <div class="form-text">Angka lebih kecil akan tampil lebih dulu (0 = tertinggi)</div>
                  </div>

                  <div class="mb-3">
                    <div class="form-check">
                      <input class="form-check-input" type="checkbox" id="is_active" name="is_active"
                             <?php echo $banner['is_active'] ? 'checked' : ''; ?>>
                      <label class="form-check-label" for="is_active">
                        Slider Aktif
                      </label>
                    </div>
                    <div class="form-text">Slider yang aktif akan ditampilkan di aplikasi</div>
                  </div>

                  <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-primary">
                      <i class="fe fe-save"></i> Perbarui Slider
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
                <h6 class="card-title mb-0">Informasi Slider</h6>
              </div>
              <div class="card-body">
                <dl class="row small">
                  <dt class="col-sm-5">ID Slider:</dt>
                  <dd class="col-sm-7"><?php echo $banner['id']; ?></dd>

                  <dt class="col-sm-5">Dibuat:</dt>
                  <dd class="col-sm-7"><?php echo date('d/m/Y H:i', strtotime($banner['created_at'])); ?></dd>

                  <dt class="col-sm-5">Diubah:</dt>
                  <dd class="col-sm-7"><?php echo date('d/m/Y H:i', strtotime($banner['updated_at'])); ?></dd>
                </dl>
              </div>
            </div>

            <div class="card mt-3">
              <div class="card-header">
                <h6 class="card-title mb-0">Panduan</h6>
              </div>
              <div class="card-body">
                <h6>Tips Edit Slider:</h6>
                <ul class="small">
                  <li>Upload gambar baru hanya jika diperlukan</li>
                  <li>Gambar lama akan otomatis terhapus saat upload baru</li>
                  <li>Perubahan akan langsung terlihat setelah disimpan</li>
                </ul>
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