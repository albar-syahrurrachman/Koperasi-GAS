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
  $promo = null;

  // Get promo ID
  $id = intval($_GET['id'] ?? 0);
  if ($id <= 0) {
    header('Location: index.php');
    exit();
  }

  // Get promo data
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
    // FIX: simpan sebagai NULL jika kosong, bukan empty string ''
    $start_date = !empty(trim($_POST['start_date'] ?? '')) ? trim($_POST['start_date']) : null;
    $end_date = !empty(trim($_POST['end_date'] ?? '')) ? trim($_POST['end_date']) : null;
    $sort_order = intval($_POST['sort_order'] ?? 0);
    $is_active = isset($_POST['is_active']) ? 1 : 0;

    // Validation
    if (empty($title)) {
      $errors[] = 'Judul promo wajib diisi';
    }

    // Validate dates
    if (!empty($start_date) && !empty($end_date)) {
      $start = strtotime($start_date);
      $end = strtotime($end_date);
      if ($start > $end) {
        $errors[] = 'Tanggal mulai tidak boleh lebih besar dari tanggal berakhir';
      }
    }

    // Handle file upload
    $image_path = $promo['image_path']; // Keep existing image by default
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
      $allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
      $max_size = 5 * 1024 * 1024; // 5MB

      if (!in_array($_FILES['image']['type'], $allowed_types)) {
        $errors[] = 'Tipe file tidak didukung. Gunakan JPG, PNG, GIF, atau WebP';
      } elseif ($_FILES['image']['size'] > $max_size) {
        $errors[] = 'Ukuran file maksimal 5MB';
      } else {
        // Delete old image if exists
        if (!empty($promo['image_path']) && file_exists('../../../../gas_storage/promos/' . $promo['image_path'])) {
          unlink('../../../../gas_storage/promos/' . $promo['image_path']);
        }

        // Generate unique filename
        $extension = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
        $filename = uniqid('promo_', true) . '.' . $extension;
        $upload_dir = __DIR__ . '/../../../../gas_storage/promos/';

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
      $stmt = $con->prepare("UPDATE promos SET title = ?, description = ?, image_path = ?, badge = ?, badge_color = ?, start_date = ?, end_date = ?, is_active = ?, sort_order = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?");
      // FIX: bind_param yang benar — s=string, i=integer
      // title, description, image_path, badge, badge_color = s (5)
      // start_date, end_date = s (2) — date disimpan sebagai string/NULL
      // is_active, sort_order = i (2) — integer
      // id = i (1) — integer
      $stmt->bind_param("sssssssiis", $title, $description, $image_path, $badge, $badge_color, $start_date, $end_date, $is_active, $sort_order, $id);

      if ($stmt->execute()) {
        $success = true;
        echo "<script>window.location.href='index.php';</script>";
        exit;
      } else {
        $errors[] = 'Gagal memperbarui promo: ' . $con->error;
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
            <h5>Edit Promo Deals</h5>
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
                <h6 class="card-title mb-0">Form Edit Promo</h6>
              </div>
              <div class="card-body">
                <?php if ($success): ?>
                  <div class="alert alert-success">
                    <i class="fe fe-check-circle"></i> Promo berhasil diperbarui! Mengalihkan...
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
                    <label for="title" class="form-label">Judul Promo <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="title" name="title"
                           value="<?php echo htmlspecialchars($_POST['title'] ?? $promo['title']); ?>" required>
                    <div class="form-text">Judul yang akan ditampilkan pada promo</div>
                  </div>

                  <div class="mb-3">
                    <label for="description" class="form-label">Deskripsi Promo</label>
                    <textarea class="form-control" id="description" name="description" rows="3"
                              placeholder="Deskripsi singkat tentang promo atau penawaran"><?php echo htmlspecialchars($_POST['description'] ?? $promo['description']); ?></textarea>
                    <div class="form-text">Deskripsi yang menjelaskan isi promo (opsional)</div>
                  </div>

                  <div class="mb-3">
                    <label for="image" class="form-label">Gambar Promo</label>
                    <input type="file" class="form-control" id="image" name="image" accept="image/*">
                    <div class="form-text">
                      Format: JPG, PNG, GIF, WebP. Maksimal 5MB.
                      <br>Rekomendasi: 800x600px untuk hasil optimal
                      <?php if (!empty($promo['image_path']) && file_exists('../../../../gas_storage/promos/' . $promo['image_path'])): ?>
                        <br><small class="text-muted">Biarkan kosong untuk mempertahankan gambar saat ini.</small>
                      <?php endif; ?>
                    </div>
                    <?php if (!empty($promo['image_path']) && file_exists('../../../../gas_storage/promos/' . $promo['image_path'])): ?>
                      <div class="mt-2">
                        <img src="../../../../gas_storage/promos/<?php echo htmlspecialchars($promo['image_path']); ?>"
                             alt="Current Image" style="max-width:200px;max-height:150px;object-fit:cover;border-radius:6px;border:1px solid #dee2e6;">
                        <div class="mt-1">
                          <small class="text-muted">Gambar saat ini</small>
                        </div>
                      </div>
                    <?php endif; ?>
                  </div>

                  <div class="row">
                    <div class="col-md-6">
                      <div class="mb-3">
                        <label for="badge" class="form-label">Badge Label</label>
                        <input type="text" class="form-control" id="badge" name="badge"
                               value="<?php echo htmlspecialchars($_POST['badge'] ?? $promo['badge']); ?>"
                               placeholder="Contoh: Baru, Hot, Terbatas">
                        <div class="form-text">Label badge yang akan ditampilkan (opsional)</div>
                      </div>
                    </div>
                    <div class="col-md-6">
                      <div class="mb-3">
                        <label for="badge_color" class="form-label">Warna Badge</label>
                        <select class="form-control" id="badge_color" name="badge_color">
                          <option value="orange" <?php echo (($_POST['badge_color'] ?? $promo['badge_color']) === 'orange') ? 'selected' : ''; ?>>Orange</option>
                          <option value="red" <?php echo (($_POST['badge_color'] ?? $promo['badge_color']) === 'red') ? 'selected' : ''; ?>>Red</option>
                          <option value="green" <?php echo (($_POST['badge_color'] ?? $promo['badge_color']) === 'green') ? 'selected' : ''; ?>>Green</option>
                          <option value="blue" <?php echo (($_POST['badge_color'] ?? $promo['badge_color']) === 'blue') ? 'selected' : ''; ?>>Blue</option>
                        </select>
                        <div class="form-text">Warna badge promo</div>
                      </div>
                    </div>
                  </div>

                  <div class="row">
                    <div class="col-md-6">
                      <div class="mb-3">
                        <label for="start_date" class="form-label">Tanggal Mulai</label>
                        <input type="date" class="form-control" id="start_date" name="start_date"
                               value="<?php echo htmlspecialchars($_POST['start_date'] ?? $promo['start_date']); ?>">
                        <div class="form-text">Tanggal mulai promo (opsional)</div>
                      </div>
                    </div>
                    <div class="col-md-6">
                      <div class="mb-3">
                        <label for="end_date" class="form-label">Tanggal Berakhir</label>
                        <input type="date" class="form-control" id="end_date" name="end_date"
                               value="<?php echo htmlspecialchars($_POST['end_date'] ?? $promo['end_date']); ?>">
                        <div class="form-text">Tanggal berakhir promo (opsional)</div>
                      </div>
                    </div>
                  </div>

                  <div class="mb-3">
                    <label for="sort_order" class="form-label">Urutan Tampil</label>
                    <input type="number" class="form-control" id="sort_order" name="sort_order"
                           value="<?php echo htmlspecialchars($_POST['sort_order'] ?? $promo['sort_order']); ?>" min="0">
                    <div class="form-text">Angka lebih kecil akan tampil lebih dulu (0 = tertinggi)</div>
                  </div>

                  <div class="mb-3">
                    <div class="form-check">
                      <input class="form-check-input" type="checkbox" id="is_active" name="is_active"
                             <?php echo isset($_POST['is_active']) ? 'checked' : ($promo['is_active'] ? 'checked' : ''); ?>>
                      <label class="form-check-label" for="is_active">
                        Promo Aktif
                      </label>
                    </div>
                    <div class="form-text">Promo yang aktif akan ditampilkan di aplikasi</div>
                  </div>

                  <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-primary">
                      <i class="fe fe-save"></i> Perbarui Promo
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
                <h6>Tips Mengedit Promo:</h6>
                <ul class="small">
                  <li>Gunakan gambar dengan resolusi tinggi</li>
                  <li>Pastikan teks mudah dibaca</li>
                  <li>Gunakan badge untuk menarik perhatian</li>
                  <li>Ukuran optimal: 800x600px</li>
                  <li>Format file: JPG/PNG untuk kualitas terbaik</li>
                </ul>

                <h6 class="mt-3">Badge & Warna:</h6>
                <p class="small">Badge membantu menarik perhatian pengguna. Pilih warna yang sesuai dengan tema promo.</p>

                <h6 class="mt-3">Periode Promo:</h6>
                <p class="small">Tentukan tanggal mulai dan berakhir untuk mengontrol kapan promo ditampilkan.</p>

                <h6 class="mt-3">Urutan Tampil:</h6>
                <p class="small">Promo dengan urutan lebih kecil akan tampil lebih dulu. Jika urutan sama, promo terbaru yang akan tampil lebih dulu.</p>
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