<!DOCTYPE html>
<html lang="en" data-bs-theme="auto">

<?php include "../dashboard/head.php"; ?>

<body>

  <?php include "../dashboard/icon.php"; ?>

  <?php include "../dashboard/header.php"; ?>

  <?php
  // Koneksi sudah ada dari head.php

  $id = intval($_GET['id'] ?? 0);
  $error = '';
  $success = false;

  if ($id <= 0) {
    header('Location: index.php');
    exit();
  }

  // Get promo data for confirmation
  $stmt = $con->prepare("SELECT * FROM promos WHERE id = ?");
  $stmt->bind_param("i", $id);
  $stmt->execute();
  $result = $stmt->get_result();
  $promo = $result->fetch_assoc();

  if (!$promo) {
    header('Location: index.php');
    exit();
  }

  // Handle delete
  if (isset($_POST['confirm_delete'])) {
    // Delete image file if exists
    if (!empty($promo['image_path']) && file_exists('../../../../gas_storage/promos/' . $promo['image_path'])) {
      unlink('../../../../gas_storage/promos/' . $promo['image_path']);
    }

    // Delete from database
    $stmt = $con->prepare("DELETE FROM promos WHERE id = ?");
    $stmt->bind_param("i", $id);

    if ($stmt->execute()) {
      $success = true;
      echo "<script>window.location.href='index.php';</script>";
      exit;
    } else {
      $error = 'Gagal menghapus promo: ' . $con->error;
    }
  }
  ?>

  <div class="container-fluid">
    <div class="row">

      <?php include "../dashboard/menu.php"; ?>

      <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
        <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
          <div class="btn-toolbar mb-2 mb-md-0">
            <h5>Hapus Promo Deals</h5>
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
                <h6 class="card-title mb-0">Konfirmasi Hapus Promo</h6>
              </div>
              <div class="card-body">
                <?php if ($success): ?>
                  <div class="alert alert-success">
                    <i class="fe fe-check-circle"></i> Promo berhasil dihapus! Mengalihkan...
                  </div>
                <?php endif; ?>

                <?php if (!empty($error)): ?>
                  <div class="alert alert-danger">
                    <i class="fe fe-alert-triangle"></i> <?php echo htmlspecialchars($error); ?>
                  </div>
                <?php endif; ?>

                <div class="row">
                  <div class="col-md-8">
                    <div class="card border-warning">
                      <div class="card-body">
                        <h6 class="card-title text-warning">
                          <i class="fe fe-alert-triangle"></i> Apakah Anda yakin ingin menghapus promo ini?
                        </h6>
                        <div class="mt-3">
                          <strong>Judul:</strong> <?php echo htmlspecialchars($promo['title']); ?>
                        </div>
                        <?php if (!empty($promo['description'])): ?>
                          <div class="mt-2">
                            <strong>Deskripsi:</strong> <?php echo htmlspecialchars($promo['description']); ?>
                          </div>
                        <?php endif; ?>
                        <?php if (!empty($promo['badge'])): ?>
                          <div class="mt-2">
                            <strong>Badge:</strong>
                            <span class="badge badge-custom badge-<?php echo htmlspecialchars($promo['badge_color'] ?? 'orange'); ?> ms-1">
                              <?php echo htmlspecialchars($promo['badge']); ?>
                            </span>
                          </div>
                        <?php endif; ?>
                        <div class="mt-2">
                          <strong>Status:</strong>
                          <span class="badge <?php echo $promo['is_active'] ? 'bg-success' : 'bg-secondary'; ?> rounded-pill ms-1">
                            <?php echo $promo['is_active'] ? 'Aktif' : 'Nonaktif'; ?>
                          </span>
                        </div>
                        <?php if (!empty($promo['image_path']) && file_exists('../../../../gas_storage/promos/' . $promo['image_path'])): ?>
                          <div class="mt-3">
                            <strong>Gambar:</strong>
                            <div class="mt-2">
                              <img src="../../../../gas_storage/promos/<?php echo htmlspecialchars($promo['image_path']); ?>"
                                   alt="Promo Image" style="max-width:200px;max-height:150px;object-fit:cover;border-radius:6px;border:1px solid #dee2e6;">
                            </div>
                          </div>
                        <?php endif; ?>

                        <div class="alert alert-danger mt-3">
                          <strong>Perhatian!</strong> Tindakan ini tidak dapat dibatalkan. Semua data promo akan dihapus secara permanen.
                        </div>

                        <form method="post" class="mt-3">
                          <div class="d-flex gap-2">
                            <button type="submit" name="confirm_delete" class="btn btn-danger">
                              <i class="fe fe-trash"></i> Ya, Hapus Promo
                            </button>
                            <a href="index.php" class="btn btn-secondary">Batal</a>
                          </div>
                        </form>
                      </div>
                    </div>
                  </div>

                  <div class="col-md-4">
                    <div class="card">
                      <div class="card-header">
                        <h6 class="card-title mb-0">Informasi</h6>
                      </div>
                      <div class="card-body">
                        <p class="small">Menghapus promo akan:</p>
                        <ul class="small">
                          <li>Menghapus data promo dari database</li>
                          <li>Menghapus file gambar terkait</li>
                          <li>Menghilangkan promo dari tampilan aplikasi</li>
                        </ul>
                        <p class="small text-muted mt-2">
                          Pastikan promo ini tidak lagi diperlukan sebelum menghapus.
                        </p>
                      </div>
                    </div>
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

</body>
</html>