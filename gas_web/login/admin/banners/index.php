<?php
// Handle status toggle via AJAX - must be BEFORE any HTML output
if (isset($_POST['toggle_status']) && isset($_POST['id']) && isset($_POST['new_status'])) {
    require_once __DIR__ . '/../../../config/database.php';
    header('Content-Type: application/json');
    $id = intval($_POST['id']);
    $new_status = intval($_POST['new_status']);

    $stmt = $con->prepare("UPDATE banners SET is_active = ? WHERE id = ?");
    $stmt->bind_param("ii", $new_status, $id);
    $result = $stmt->execute();

    if ($result) {
        echo json_encode(['success' => true, 'new_status' => $new_status]);
    } else {
        echo json_encode(['success' => false, 'error' => $con->error]);
    }
    exit();
}
?>

<!DOCTYPE html>
<html lang="en" data-bs-theme="auto">

<?php include "../dashboard/head.php"; ?>

<style>
  .table-card {
    border-radius: 1rem;
    border: 1px solid #e9ecef;
    overflow: hidden;
    box-shadow: 0 18px 45px rgba(15, 23, 42, 0.08);
  }
  #banners_table {
    font-size: 0.92rem;
    width: 100%;
    border-collapse: separate;
    border-spacing: 0;
  }
  #banners_table th,
  #banners_table td {
    padding: 14px 14px;
    vertical-align: middle;
    border: none;
  }
  #banners_table thead th {
    background-color: #f8f9ff;
    color: #344054;
    border-bottom: 1px solid #e6ebf1;
    text-align: center !important;
  }
  #banners_table tbody tr {
    transition: background-color 0.2s ease, transform 0.2s ease;
  }
  #banners_table tbody tr:hover {
    background-color: #f5f7ff;
  }
  .table-responsive { overflow-x: auto; max-width: 100%; }
  .btn-sm { padding: 0.35rem 0.5rem; font-size: 0.78rem; margin: 2px; }
  .banner-thumb {
    width: 60px;
    height: 40px;
    object-fit: cover;
    border-radius: 8px;
    cursor: pointer;
    transition: transform 0.2s, box-shadow 0.2s;
    border: 1px solid rgba(0,0,0,0.06);
  }
  .banner-thumb:hover {
    transform: scale(1.05);
    box-shadow: 0 10px 20px rgba(15, 23, 42, 0.12);
  }
  .badge-soft-success {
    background-color: rgba(25, 135, 84, 0.14);
    color: #156a43;
  }
  .badge-soft-secondary {
    background-color: rgba(108, 117, 125, 0.14);
    color: #495057;
  }
  .action-btn {
    min-width: 2.3rem;
    padding: 0.35rem 0.55rem;
    font-size: 0.78rem;
    border-radius: 0.85rem;
    transition: transform 0.15s ease;
  }
  .action-btn:hover {
    transform: translateY(-1px);
  }
</style>

<body>

  <?php include "../dashboard/icon.php"; ?>
  <?php include "../dashboard/header.php"; ?>

  <?php
  $sql = "SELECT * FROM banners ORDER BY sort_order ASC, created_at DESC";
  $result = $con->query($sql);
  $banners = [];
  if ($result) {
    while ($row = $result->fetch_assoc()) {
      $banners[] = $row;
    }
  }
  ?>

  <div class="container-fluid">
    <div class="row">

      <?php include "../dashboard/menu.php"; ?>

      <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
        <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
          <div class="me-3">
            <h5 class="mb-1 text-start">Kelola Slider</h5>
            <p class="text-muted mb-0">Kelola Slider yang ditampilkan di aplikasi mobile</p>
          </div>
          <div class="btn-toolbar mb-2 mb-md-0">
            <a href="create.php" class="btn btn-primary">
              <i class="fe fe-plus me-1"></i> Tambah Slider
            </a>
          </div>
        </div>

        <div class="row">
          <div class="col-12">
            <div class="card">
              <div class="card-header">
                <h6 class="card-title mb-0 text-center">Daftar Slider</h6>
              </div>
              <div class="card-body">
                <?php if (empty($banners)): ?>
                  <div class="empty-banner-state text-center py-5">
                    <div class="mb-3">
                      <i class="fe fe-image" style="font-size:3rem;color:#adb5bd;"></i>
                    </div>
                    <h5 class="mb-2">Tidak ada banner ditemukan</h5>
                    <p class="mb-3 text-muted">Tambahkan banner promo untuk mulai menampilkan informasi kepada pengguna.</p>
                    <a href="create.php" class="btn btn-primary">Buat Banner Pertama</a>
                  </div>
                <?php else: ?>
                  <div class="card table-card mb-0">
                    <div class="card-body p-3">
                      <div class="total-banners mb-0 text-muted" style="font-size:0.9rem;">
                        Total: <strong><?php echo count($banners); ?></strong> Slider
                      </div>
                    </div>
                    <div class="table-responsive">
                      <table class="table table-bordered table-hover mb-0 border-bottom w-100" id="banners_table">
                        <thead>
                          <tr>
                            <th style="width:50px;">No</th>
                            <th style="width:80px;">Gambar</th>
                            <th style="width:120px;">Status</th>
                            <th style="width:80px;">Urutan</th>
                            <th style="width:160px;">Aksi</th>
                          </tr>
                        </thead>
                        <tbody>
                          <?php foreach ($banners as $index => $banner): ?>
                            <?php
                              $imgPath = '../../../../gas_storage/banners/' . $banner['image_path'];
                              $imgSrc = (!empty($banner['image_path']) && file_exists($imgPath))
                                ? '../../../../gas_storage/banners/' . htmlspecialchars($banner['image_path'])
                                : null;
                            ?>
                            <tr>
                              <td class="text-center"><?php echo $index + 1; ?></td>
                              <td class="text-center">
                                <?php if ($imgSrc): ?>
                                  <img src="<?php echo $imgSrc; ?>"
                                       alt="Banner"
                                       class="banner-thumb"
                                       onclick="previewBanner('<?php echo $imgSrc; ?>')"
                                       title="Klik untuk preview">
                                <?php else: ?>
                                  <div style="width:60px;height:40px;border-radius:8px;background:#f8f9fa;display:inline-flex;align-items:center;justify-content:center;color:#adb5bd;">
                                    <i class="fe fe-image"></i>
                                  </div>
                                <?php endif; ?>
                              </td>
                              <td class="text-center">
                                <div class="form-check form-switch d-flex align-items-center justify-content-center">
                                  <input class="form-check-input status-toggle"
                                         type="checkbox"
                                         data-id="<?php echo $banner['id']; ?>"
                                         <?php echo $banner['is_active'] ? 'checked' : ''; ?>>
                                  <label class="form-check-label ms-2 mb-0">
                                    <?php if ($banner['is_active']): ?>
                                      <span class="badge badge-soft-success rounded-pill">Aktif</span>
                                    <?php else: ?>
                                      <span class="badge badge-soft-secondary rounded-pill">Nonaktif</span>
                                    <?php endif; ?>
                                  </label>
                                </div>
                              </td>
                              <td class="text-center"><?php echo $banner['sort_order']; ?></td>
<td class="text-center">
  <a href="edit.php?id=<?php echo $banner['id']; ?>" class="btn btn-sm btn-outline-primary">
    <i class="fe fe-edit"></i> Edit
  </a>
  <button type="button" class="btn btn-sm btn-outline-danger custom-delete"
          onclick="confirmDelete(<?php echo $banner['id']; ?>)">
    <i class="fe fe-trash"></i> Hapus
  </button>
</td>
                            </tr>
                          <?php endforeach; ?>
                        </tbody>
                      </table>
                    </div>
                  </div>
                <?php endif; ?>
              </div>
            </div>
          </div>
        </div>

      </main>
    </div>
  </div>

  <!-- Image Preview Modal -->
  <div class="modal fade" id="imagePreviewModal" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered">
      <div class="modal-content">
        <div class="modal-header py-2">
          <h6 class="modal-title mb-0" id="previewModalTitle">Preview Banner</h6>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body p-0">
          <img id="previewImage" src="" alt="Preview" style="width:100%;border-radius:0 0 8px 8px;display:block;">
        </div>
      </div>
    </div>
  </div>

  <!-- Delete Confirmation Modal -->
  <div class="modal fade" id="deleteModal" tabindex="-1">
    <div class="modal-dialog">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title">Konfirmasi Hapus</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <p>Apakah Anda yakin ingin menghapus banner "<strong><span id="delete-title"></span></strong>"?</p>
          <p class="text-danger mb-0"><small>Tindakan ini tidak dapat dibatalkan.</small></p>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
          <button type="button" class="btn btn-danger" id="confirm-delete-btn">Hapus</button>
        </div>
      </div>
    </div>
  </div>

  <?php include "../dashboard/js.php"; ?>

  <script>
  // Preview banner image
  function previewBanner(src, title) {
    document.getElementById('previewImage').src = src;
    document.getElementById('previewModalTitle').textContent = 'Preview Gambar Banner';
    new bootstrap.Modal(document.getElementById('imagePreviewModal')).show();
  }

  // Status toggle
  document.querySelectorAll('.status-toggle').forEach(function(toggle) {
    toggle.addEventListener('change', function() {
      const id = this.getAttribute('data-id');
      const newStatus = this.checked ? 1 : 0;
      const self = this;

      fetch('', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: 'toggle_status=1&id=' + id + '&new_status=' + newStatus
      })
      .then(response => response.json())
      .then(data => {
        if (data.success) {
          const badge = self.nextElementSibling.querySelector('.badge');
          if (data.new_status == 1) {
            badge.className = 'badge bg-success rounded-pill';
            badge.textContent = 'Aktif';
          } else {
            badge.className = 'badge bg-secondary rounded-pill';
            badge.textContent = 'Nonaktif';
          }
        } else {
          alert('Gagal mengubah status: ' + (data.error || 'Unknown error'));
          self.checked = !self.checked;
        }
      })
      .catch(error => {
        alert('Error: ' + error);
        self.checked = !self.checked;
      });
    });
  });

  // Delete
  let deleteId = null;
  function confirmDelete(id, title) {
    deleteId = id;
    document.getElementById('delete-title').textContent = title;
    new bootstrap.Modal(document.getElementById('deleteModal')).show();
  }
  document.getElementById('confirm-delete-btn').addEventListener('click', function() {
    if (deleteId) window.location.href = 'delete.php?id=' + deleteId;
  });
  </script>

</body>
</html>