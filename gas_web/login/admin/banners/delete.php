<!DOCTYPE html>
<html lang="en" data-bs-theme="auto">

<?php include "../dashboard/head.php"; ?>

<style>
  .delete-card {
    border: none;
    border-radius: 16px;
    box-shadow: 0 4px 24px rgba(0,0,0,0.08);
    overflow: hidden;
  }
  .delete-header {
    background: linear-gradient(135deg, #dc3545, #c0392b);
    padding: 20px 24px;
    color: white;
  }
  .delete-header h5 {
    margin: 0;
    font-weight: 700;
    font-size: 1rem;
    display: flex;
    align-items: center;
    gap: 8px;
  }
  .banner-preview {
    border: 1px solid #f0f0f0;
    border-radius: 12px;
    padding: 16px;
    background: #fafafa;
    display: flex;
    align-items: center;
    gap: 16px;
  }
  .banner-preview img {
    width: 80px;
    height: 80px;
    object-fit: cover;
    border-radius: 10px;
    border: 1px solid #eee;
  }
  .banner-preview .no-image {
    width: 80px;
    height: 80px;
    border-radius: 10px;
    background: #f0f0f0;
    display: flex;
    align-items: center;
    justify-content: center;
    color: #adb5bd;
  }
  .banner-title {
    font-weight: 600;
    font-size: 1rem;
    color: #1a1a2e;
    margin-bottom: 6px;
  }
  .warning-box {
    background: #fff8f0;
    border: 1px solid #ffd199;
    border-radius: 10px;
    padding: 14px 16px;
    display: flex;
    align-items: flex-start;
    gap: 10px;
    font-size: 0.875rem;
    color: #7c4a00;
  }
  .warning-box i {
    color: #fd7e14;
    font-size: 1.1rem;
    margin-top: 1px;
  }
  .btn-cancel {
    background: #f0f0f0;
    color: #555;
    border: none;
    border-radius: 10px;
    padding: 10px 28px;
    font-weight: 600;
    transition: all 0.2s;
  }
  .btn-cancel:hover {
    background: #e0e0e0;
    color: #333;
  }
  .btn-delete {
    background: linear-gradient(135deg, #dc3545, #c0392b);
    color: white;
    border: none;
    border-radius: 10px;
    padding: 10px 28px;
    font-weight: 600;
    transition: all 0.2s;
    box-shadow: 0 2px 8px rgba(220,53,69,0.3);
  }
  .btn-delete:hover {
    background: linear-gradient(135deg, #c0392b, #a93226);
    color: white;
    transform: translateY(-1px);
    box-shadow: 0 4px 12px rgba(220,53,69,0.4);
  }
</style>

<body>

  <?php include "../dashboard/icon.php"; ?>
  <?php include "../dashboard/header.php"; ?>

  <?php
  $id = intval($_GET['id'] ?? 0);
  $error = '';
  $success = false;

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

  if (isset($_POST['confirm_delete'])) {
    if (!empty($banner['image_path']) && file_exists('../../../../gas_storage/banners/' . $banner['image_path'])) {
      unlink('../../../../gas_storage/banners/' . $banner['image_path']);
    }

    $stmt = $con->prepare("DELETE FROM banners WHERE id = ?");
    $stmt->bind_param("i", $id);

    if ($stmt->execute()) {
      echo "<script>window.location.href='index.php';</script>";
      exit;
    } else {
      $error = 'Gagal menghapus banner: ' . $con->error;
    }
  }
  ?>

  <div class="container-fluid">
    <div class="row">
      <?php include "../dashboard/menu.php"; ?>

      <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
        <div class="d-flex justify-content-between align-items-center pt-3 pb-2 mb-4 border-bottom">
          <h5 class="mb-0 fw-700">Hapus Banner</h5>
          <a href="index.php" class="btn btn-secondary btn-sm">
            <i class="fe fe-arrow-left"></i> Kembali
          </a>
        </div>

        <div class="row justify-content-center">
          <div class="col-lg-5 col-md-7">

            <?php if (!empty($error)): ?>
              <div class="alert alert-danger rounded-3 mb-3">
                <i class="fe fe-alert-circle me-2"></i><?php echo htmlspecialchars($error); ?>
              </div>
            <?php endif; ?>

            <div class="delete-card">
              <div class="delete-header">
                <h5><i class="fe fe-trash-2"></i> Konfirmasi Hapus Banner</h5>
              </div>
              <div class="card-body p-4">

                <!-- Banner Preview -->
                <div class="banner-preview mb-4">
                  <?php if (!empty($banner['image_path']) && file_exists('../../../../gas_storage/banners/' . $banner['image_path'])): ?>
                    <img src="../../../../gas_storage/banners/<?php echo htmlspecialchars($banner['image_path']); ?>" alt="Banner">
                  <?php else: ?>
                    <div class="no-image">
                      <i class="fe fe-image" style="font-size:1.5rem;"></i>
                    </div>
                  <?php endif; ?>
                  <div>
                    <div class="d-flex align-items-center gap-2 mt-1">
                      <span class="badge <?php echo $banner['is_active'] ? 'bg-success' : 'bg-secondary'; ?> rounded-pill">
                        <?php echo $banner['is_active'] ? 'Aktif' : 'Nonaktif'; ?>
                      </span>
                      <span class="text-muted small">Urutan: <?php echo $banner['sort_order']; ?></span>
                    </div>
                  </div>
                </div>

                <!-- Warning -->
                <div class="warning-box mb-4">
                  <i class="fe fe-alert-triangle"></i>
                  <div>Tindakan ini <strong>tidak dapat dibatalkan</strong>. Banner dan file gambar akan dihapus secara permanen.</div>
                </div>

                <!-- Actions -->
                <form method="post">
                  <div class="d-flex justify-content-end gap-2">
                    <a href="index.php" class="btn-cancel">Batal</a>
                    <button type="submit" name="confirm_delete" class="btn-delete">
                      <i class="fe fe-trash-2 me-1"></i> Ya, Hapus Banner
                    </button>
                  </div>
                </form>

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