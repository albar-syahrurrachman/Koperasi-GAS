<?php
// Handle status toggle via AJAX - must be BEFORE any HTML output
if (isset($_POST['toggle_status']) && isset($_POST['id']) && isset($_POST['new_status'])) {
    // LOAD DATABASE CONNECTION FIRST
    require_once __DIR__ . '/../../../config/database.php';
    header('Content-Type: application/json');
    $id = intval($_POST['id']);
    $new_status = intval($_POST['new_status']);

    $stmt = $con->prepare("UPDATE promos SET is_active = ? WHERE id = ?");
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
  #promos_table { font-size: 0.88rem; table-layout: auto; width: 100%; }
  #promos_table th {
    padding: 10px 8px; white-space: nowrap; font-weight: 700; background-color: #f6f7fb;
    border: 1px solid #e8e9ed; color: #344054; font-size: 0.9rem; text-align: center !important;
  }
  #promos_table td {
    padding: 10px 8px; vertical-align: middle; overflow: hidden; border: 1px solid #eef0f4;
    color: #222; text-overflow: ellipsis;
  }
  .table-responsive { overflow-x: auto; max-width: 100%; }
  .btn-sm { padding: 0.35rem 0.5rem; font-size: 0.78rem; margin: 2px; }
  .badge-custom {
    font-size: 0.75rem;
    padding: 0.25rem 0.5rem;
    border-radius: 0.25rem;
  }
  .badge-orange { background-color: #fd7e14; }
  .badge-red { background-color: #dc3545; }
  .badge-green { background-color: #198754; }
  .badge-blue { background-color: #0d6efd; }
</style>

<body>

  <?php include "../dashboard/icon.php"; ?>

  <?php include "../dashboard/header.php"; ?>

  <?php
  // Koneksi sudah ada dari head.php

  // Get all promos
  $sql = "SELECT * FROM promos ORDER BY sort_order ASC, created_at DESC";
  $result = $con->query($sql);
  $promos = [];
  if ($result) {
    while ($row = $result->fetch_assoc()) {
      $promos[] = $row;
    }
  }
  ?>

  <div class="container-fluid">
    <div class="row">

      <?php include "../dashboard/menu.php"; ?>

      <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
        <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
          <div class="btn-toolbar mb-2 mb-md-0">
            <h5>Promo & Penawaran</h5>
          </div>
          <div class="btn-toolbar mb-2 mb-md-0">
            <a href="create.php" class="btn btn-primary">
              <i class="fe fe-plus"></i> Tambah Promo
            </a>
          </div>
        </div>

        <!-- ISI HALAMAN -->
        <div class="row">
          <div class="col-12">
            <div class="card">
              <div class="card-header">
                <h6 class="card-title mb-0 text-center">Daftar Promo & Penawaran</h6>
              </div>
              <div class="card-body">
                <?php if (empty($promos)): ?>
                  <div class="empty-promo-state text-center">
                    <div class="mb-3">
                      <i class="fe fe-tag"></i>
                    </div>
                    <h5 class="mb-2">Tidak ada promo ditemukan</h5>
                    <p class="mb-3">Tambahkan promo deals untuk mulai menampilkan penawaran menarik kepada pengguna.</p>
                    <a href="create.php" class="btn btn-primary">Buat Promo Pertama</a>
                  </div>
                <?php else: ?>
                  <div class="card p-0 shadow-sm">
                    <div class="card-body p-3">
                      <div class="total-promos mb-0">Total: <?php echo count($promos); ?> promo</div>
                    </div>
                    <div class="table-responsive">
                      <table class="table table-bordered table-hover mb-0 text-nowrap border-bottom w-100" id="promos_table">
                        <thead>
                          <tr>
                            <th class="text-center" style="width: 50px;">No</th>
                            <th class="text-center" style="width: 80px;">Gambar</th>
                            <th class="text-center" style="width: auto;">Judul</th>
                            <th class="text-center" style="width: 100px;">Badge</th>
                            <th class="text-center" style="width: 120px;">Periode</th>
                            <th class="text-center" style="width: 120px;">Status</th>
                            <th class="text-center" style="width: 80px;">Urutan</th>
                            <th class="text-center" style="width: 160px;">Aksi</th>
                          </tr>
                        </thead>
                        <tbody>
                          <?php foreach ($promos as $index => $promo): ?>
                            <tr>
                              <td class="text-center"><?php echo $index + 1; ?></td>
                              <td class="text-center">
                                <?php if (!empty($promo['image_path']) && file_exists('../../../../gas_storage/promos/' . $promo['image_path'])): ?>
                                  <img src="../../../../gas_storage/promos/<?php echo htmlspecialchars($promo['image_path']); ?>"
                                       alt="Promo" style="width:48px;height:48px;object-fit:cover;border-radius:6px;cursor:pointer;"
                                       onclick="previewPromo('../../../../gas_storage/promos/<?php echo htmlspecialchars($promo['image_path']); ?>')">
                                <?php else: ?>
                                  <div style="width:48px;height:48px;border-radius:6px;background:#f8f9fa;display:inline-flex;align-items:center;justify-content:center;color:#adb5bd;">
                                    <i class="fe fe-tag"></i>
                                  </div>
                                <?php endif; ?>
                              </td>
                              <td class="text-center"><?php echo htmlspecialchars($promo['title']); ?></td>
                              <td class="text-center">
                                <?php if (!empty($promo['badge'])): ?>
                                  <span class="badge badge-custom badge-<?php echo htmlspecialchars($promo['badge_color'] ?? 'orange'); ?>">
                                    <?php echo htmlspecialchars($promo['badge']); ?>
                                  </span>
                                <?php else: ?>
                                  <span class="text-muted">-</span>
                                <?php endif; ?>
                              </td>
                              <td class="text-center">
                                <?php
                                $start_date = $promo['start_date'] ? date('d/m/Y', strtotime($promo['start_date'])) : '-';
                                $end_date = $promo['end_date'] ? date('d/m/Y', strtotime($promo['end_date'])) : '-';
                                echo $start_date . '<br><small class="text-muted">s/d</small><br>' . $end_date;
                                ?>
                              </td>
                              <td class="text-center">
                                <div class="form-check form-switch d-flex align-items-center justify-content-center">
                                  <input class="form-check-input status-toggle"
                                         type="checkbox"
                                         data-id="<?php echo $promo['id']; ?>"
                                         <?php echo $promo['is_active'] ? 'checked' : ''; ?>>
                                  <label class="form-check-label ms-2 mb-0">
                                    <?php echo $promo['is_active'] ? '<span class="badge bg-success rounded-pill">Aktif</span>' : '<span class="badge bg-secondary rounded-pill">Nonaktif</span>'; ?>
                                  </label>
                                </div>
                              </td>
                              <td class="text-center"><?php echo $promo['sort_order']; ?></td>
                              <td class="text-center">
                                <a href="edit.php?id=<?php echo $promo['id']; ?>" class="btn btn-sm btn-outline-primary">
                                  <i class="fe fe-edit"></i> Edit
                                </a>
                                <button type="button" class="btn btn-sm btn-outline-danger custom-delete"
                                        onclick="confirmDelete(<?php echo $promo['id']; ?>, '<?php echo htmlspecialchars($promo['title']); ?>')">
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

  <!-- Delete Confirmation Modal -->
  <div class="modal fade" id="deleteModal" tabindex="-1">
    <div class="modal-dialog">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title">Konfirmasi Hapus</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <p>Apakah Anda yakin ingin menghapus promo "<span id="delete-title"></span>"?</p>
          <p class="text-danger">Tindakan ini tidak dapat dibatalkan.</p>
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
  // Status toggle functionality
  document.querySelectorAll('.status-toggle').forEach(function(toggle) {
    toggle.addEventListener('change', function() {
      const id = this.getAttribute('data-id');
      const newStatus = this.checked ? 1 : 0;

      fetch('', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: 'toggle_status=1&id=' + id + '&new_status=' + newStatus
      })
      .then(response => response.json())
      .then(data => {
        if (data.success) {
          // Update badge
          const badge = this.nextElementSibling.querySelector('.badge');
          if (data.new_status == 1) {
            badge.className = 'badge bg-success';
            badge.textContent = 'Aktif';
          } else {
            badge.className = 'badge bg-secondary';
            badge.textContent = 'Nonaktif';
          }
        } else {
          alert('Gagal mengubah status: ' + (data.error || 'Unknown error'));
          // Revert checkbox
          this.checked = !this.checked;
        }
      })
      .catch(error => {
        alert('Error: ' + error);
        // Revert checkbox
        this.checked = !this.checked;
      });
    });
  });

  // Delete functionality
  let deleteId = null;

  function confirmDelete(id, title) {
    deleteId = id;
    document.getElementById('delete-title').textContent = title;
    new bootstrap.Modal(document.getElementById('deleteModal')).show();
  }

  document.getElementById('confirm-delete-btn').addEventListener('click', function() {
    if (deleteId) {
      window.location.href = 'delete.php?id=' + deleteId;
    }
  });

  function previewPromo(url) {
    const modal = document.getElementById('promoPreviewModal');
    const img = document.getElementById('promoPreviewImg');
    img.src = url;
    new bootstrap.Modal(modal).show();
  }
  </script>

  <div class="modal fade" id="promoPreviewModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-lg">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title">Preview Gambar Promo</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body text-center p-2">
          <img id="promoPreviewImg" src="" alt="Preview" style="max-width:100%; border-radius:8px;">
        </div>
      </div>
    </div>
  </div>

</body>
</html>