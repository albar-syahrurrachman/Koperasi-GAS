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
$bulanIndoShort = [
  1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'Mei', 6 => 'Jun',
  7 => 'Jul', 8 => 'Agu', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des'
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

    /* KPI Summary Cards */
    .bn-stat-card {
      background: #FFFFFF;
      border: 1px solid #EAECF0;
      border-radius: 12px;
      padding: 18px 20px;
      box-shadow: 0 1px 3px rgba(16,24,40,0.04);
      transition: all 0.2s ease;
      height: 100%;
    }
    .bn-stat-card:hover {
      box-shadow: 0 4px 12px rgba(16,24,40,0.06);
      transform: translateY(-1px);
    }
    .bn-stat-card.highlight-orange {
      background: linear-gradient(135deg, #FFFFFF 0%, #FFF9F5 100%);
      border: 1.5px solid #FFD6BA;
      border-left: 4px solid #FF5F0A !important;
    }

    /* Unified Table Card */
    .bn-table-card {
      background: #FFFFFF;
      border: 1px solid #EAECF0;
      border-radius: 12px;
      box-shadow: 0 1px 3px rgba(16,24,40,0.04);
      overflow: hidden;
    }

    /* Status Filter Tabs */
    .status-tab-btn {
      font-size: 12.5px;
      font-weight: 600;
      border-radius: 7px;
      padding: 6px 14px;
      color: #667085;
      background: transparent;
      border: none;
      transition: all 0.15s ease;
      display: inline-flex;
      align-items: center;
      gap: 6px;
      cursor: pointer;
      white-space: nowrap !important;
      text-decoration: none;
    }
    .status-tab-btn:hover {
      color: #1D2939;
      background-color: #F2F4F7;
    }
    .status-tab-btn.active {
      background-color: #FFFFFF;
      color: #101828;
      box-shadow: 0 1px 3px rgba(16, 24, 40, 0.1), 0 1px 2px rgba(16, 24, 40, 0.06);
    }

    /* Enterprise Table */
    .tbl-enterprise {
      width: 100%;
      border-collapse: collapse;
    }
    .tbl-enterprise thead th {
      background: #F9FAFB;
      color: #475467;
      font-size: 12px;
      font-weight: 600;
      text-transform: uppercase;
      letter-spacing: 0.5px;
      padding: 12px 16px;
      border-bottom: 1px solid #EAECF0;
      white-space: nowrap;
      vertical-align: middle;
    }
    .tbl-enterprise tbody td {
      padding: 14px 16px;
      vertical-align: middle;
      border-bottom: 1px solid #F2F4F7;
      color: #101828;
    }
    .tbl-enterprise tbody tr:hover td {
      background-color: #FAFAFA;
    }
    .tbl-enterprise tbody tr:last-child td {
      border-bottom: none;
    }

    /* Banner Preview Thumb */
    .banner-thumb-wrap {
      position: relative;
      display: inline-block;
      border-radius: 10px;
      overflow: hidden;
      border: 1px solid #EAECF0;
      cursor: pointer;
      box-shadow: 0 1px 3px rgba(16,24,40,0.06);
      transition: transform 0.18s ease, box-shadow 0.18s ease;
    }
    .banner-thumb-wrap:hover {
      transform: translateY(-1px) scale(1.02);
      box-shadow: 0 6px 16px rgba(16,24,40,0.12);
    }
    .banner-thumb {
      width: 128px;
      height: 76px;
      object-fit: cover;
      display: block;
    }
    .banner-thumb-overlay {
      position: absolute;
      inset: 0;
      background: rgba(16,24,40,0.35);
      color: #FFFFFF;
      display: flex;
      align-items: center;
      justify-content: center;
      opacity: 0;
      transition: opacity 0.15s ease;
      font-size: 14px;
    }
    .banner-thumb-wrap:hover .banner-thumb-overlay {
      opacity: 1;
    }

    /* Fintech Switch */
    .form-switch .form-check-input.bn-switch {
      width: 38px;
      height: 20px;
      cursor: pointer;
      border-color: #D0D5DD;
      background-color: #E4E7EC;
    }
    .form-switch .form-check-input.bn-switch:checked {
      background-color: #12B76A;
      border-color: #12B76A;
    }
    .form-switch .form-check-input.bn-switch:focus {
      box-shadow: 0 0 0 3px rgba(18, 183, 106, 0.15);
    }

    /* Badges (spesifik agar tidak tertimpa CSS global) */
    .bn-status-pill {
      display: inline-flex !important;
      align-items: center !important;
      gap: 6px !important;
      padding: 4px 11px !important;
      border-radius: 999px !important;
      font-size: 11.5px !important;
      font-weight: 600 !important;
      white-space: nowrap !important;
      line-height: 1.3 !important;
    }
    .bn-status-pill.bn-pill-active {
      background-color: #ECFDF3 !important;
      color: #027A48 !important;
      border: 1px solid #A6F4C5 !important;
    }
    .bn-status-pill.bn-pill-inactive {
      background-color: #F2F4F7 !important;
      color: #475467 !important;
      border: 1px solid #D0D5DD !important;
    }

    .badge-order {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      min-width: 30px;
      height: 26px;
      padding: 0 8px;
      border-radius: 7px;
      background: #FFF4ED;
      color: #EA580C;
      border: 1px solid #FFD6BA;
      font-weight: 700;
      font-size: 12.5px;
    }

    /* Buttons */
    .btn-sp-primary {
      background-color: #FF5F0A;
      border: 1px solid #FF5F0A;
      color: #FFFFFF;
      font-weight: 600;
      font-size: 12.5px;
      border-radius: 8px;
      padding: 8px 16px;
      display: inline-flex;
      align-items: center;
      gap: 6px;
      transition: all 0.15s ease;
      text-decoration: none;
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

    .btn-act {
      font-size: 12px;
      font-weight: 600;
      border-radius: 6px;
      padding: 6px 11px;
      display: inline-flex;
      align-items: center;
      gap: 5px;
      transition: all 0.15s ease;
      cursor: pointer;
      border: 1px solid transparent;
      text-decoration: none;
      white-space: nowrap;
    }
    .btn-act-edit {
      background: #FFFFFF;
      border-color: #D0D5DD;
      color: #344054;
    }
    .btn-act-edit:hover {
      background: #FFF4ED;
      border-color: #FFD6BA;
      color: #EA580C;
    }
    .btn-act-delete {
      background: #FEF3F2;
      border-color: #FECDCA;
      color: #B42318;
    }
    .btn-act-delete:hover {
      background: #FEE4E2;
      border-color: #FDA29B;
      color: #B42318;
    }

    @keyframes spinRefresh {
      from { transform: rotate(0deg); }
      to { transform: rotate(360deg); }
    }
    .spin-animation {
      animation: spinRefresh 0.6s linear infinite;
    }

    /* Modal Modern */
    .modal-modern .modal-content {
      border-radius: 12px;
      border: 1px solid #EAECF0;
      box-shadow: 0 10px 25px -5px rgba(16, 24, 40, 0.1);
      overflow: hidden;
    }
    .modal-modern .modal-header {
      padding: 16px 22px;
      background: #FFFFFF;
      border-bottom: 1px solid #EAECF0;
    }
    .modal-modern .modal-title {
      font-size: 15.5px;
      font-weight: 700;
      color: #101828;
    }
    .modal-modern .modal-footer {
      padding: 14px 22px;
      background: #F9FAFB;
      border-top: 1px solid #EAECF0;
    }
  </style>
</head>

<body>

  <?php include "../dashboard/icon.php"; ?>
  <?php include "../dashboard/header.php"; ?>

  <?php
  $statusFilter = isset($_GET['status']) ? strtolower(trim($_GET['status'])) : 'all';
  if (!in_array($statusFilter, ['all', 'active', 'inactive'], true)) {
      $statusFilter = 'all';
  }

  $bannersAll = [];
  $kpiTotal = 0;
  $kpiActive = 0;
  $kpiInactive = 0;

  $sql = "SELECT * FROM banners ORDER BY sort_order ASC, created_at DESC";
  $result = $con->query($sql);
  if ($result) {
    while ($row = $result->fetch_assoc()) {
      $bannersAll[] = $row;
      $kpiTotal++;
      if (!empty($row['is_active'])) $kpiActive++;
      else $kpiInactive++;
    }
  }

  $banners = array_values(array_filter($bannersAll, function($b) use ($statusFilter) {
      if ($statusFilter === 'active') return !empty($b['is_active']);
      if ($statusFilter === 'inactive') return empty($b['is_active']);
      return true;
  }));
  ?>

  <div class="container-fluid">
    <div class="row">

      <?php include "../dashboard/menu.php"; ?>

      <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 py-4" style="background:#F8F9FA; min-height:100vh;">

        <!-- 1. TOP WELCOME BAR -->
        <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pb-3 mb-4 border-bottom" style="border-color:#EAECF0 !important;">
          <div>
            <h3 class="mb-1" style="font-weight:700; color:#101828; font-size:22px; letter-spacing:-0.4px;">
              Kelola Slider
            </h3>
            <div class="d-flex align-items-center gap-2 flex-wrap" style="font-size:13px; color:#475467;">
              <span style="font-weight:600; color:#344054;"><?php echo $tanggalIndonesia; ?></span>
              <span style="color:#D0D5DD;">&bull;</span>
              <span>Kelola banner slider yang ditampilkan pada halaman utama aplikasi mobile</span>
            </div>
          </div>
          <div class="btn-toolbar mb-2 mb-md-0 d-flex gap-2">
            <button type="button" id="btnTopRefresh" class="btn btn-white btn-sm shadow-none" style="padding:7px 14px;">
              <i class="fe fe-rotate-cw" id="topRefreshIcon" style="font-size:13px;"></i> Refresh Data
            </button>
            <a href="create.php" class="btn-sp-primary">
              <i class="fe fe-plus" style="font-size:13px;"></i> Tambah Slider
            </a>
          </div>
        </div>

        <!-- 2. KPI SUMMARY CARDS -->
        <div class="row g-3 mb-4">
          <div class="col-12 col-md-4">
            <div class="bn-stat-card">
              <div class="d-flex align-items-center justify-content-between">
                <span style="font-size:12px; font-weight:600; color:#475467; text-transform:uppercase; letter-spacing:0.5px;">
                  Total Slider
                </span>
                <div style="width:34px; height:34px; border-radius:9px; background:#EFF8FF; color:#175CD3; border:1px solid #B2DDFF; display:flex; align-items:center; justify-content:center; font-size:13.5px;">
                  <i class="fa-regular fa-images"></i>
                </div>
              </div>
              <div class="mt-2">
                <h3 style="font-size:1.75rem; font-weight:700; color:#101828; margin:0;" id="kpiTotalCount"><?php echo $kpiTotal; ?></h3>
                <span style="font-size:11.5px; color:#667085;">Seluruh banner terdaftar</span>
              </div>
            </div>
          </div>

          <div class="col-12 col-md-4">
            <div class="bn-stat-card highlight-orange">
              <div class="d-flex align-items-center justify-content-between">
                <span style="font-size:12px; font-weight:700; color:#EA580C; text-transform:uppercase; letter-spacing:0.5px;">
                  Slider Aktif
                </span>
                <div style="width:34px; height:34px; border-radius:9px; background:#ECFDF3; color:#027A48; border:1px solid #A6F4C5; display:flex; align-items:center; justify-content:center; font-size:13.5px;">
                  <i class="fa-solid fa-circle-check"></i>
                </div>
              </div>
              <div class="mt-2">
                <h3 style="font-size:1.75rem; font-weight:700; color:#027A48; margin:0;" id="kpiActiveCount"><?php echo $kpiActive; ?></h3>
                <span style="font-size:11.5px; color:#027A48; font-weight:500;">
                  <span style="width:6px; height:6px; border-radius:50%; background:#12B76A; display:inline-block;"></span> Tayang di aplikasi mobile
                </span>
              </div>
            </div>
          </div>

          <div class="col-12 col-md-4">
            <div class="bn-stat-card">
              <div class="d-flex align-items-center justify-content-between">
                <span style="font-size:12px; font-weight:600; color:#475467; text-transform:uppercase; letter-spacing:0.5px;">
                  Slider Nonaktif
                </span>
                <div style="width:34px; height:34px; border-radius:9px; background:#F2F4F7; color:#475467; border:1px solid #EAECF0; display:flex; align-items:center; justify-content:center; font-size:13.5px;">
                  <i class="fa-regular fa-eye-slash"></i>
                </div>
              </div>
              <div class="mt-2">
                <h3 style="font-size:1.75rem; font-weight:700; color:#475467; margin:0;" id="kpiInactiveCount"><?php echo $kpiInactive; ?></h3>
                <span style="font-size:11.5px; color:#667085;">Disembunyikan sementara</span>
              </div>
            </div>
          </div>
        </div>

        <!-- 3. MAIN TABLE CARD -->
        <div class="bn-table-card">

          <!-- UNIFIED TOOLBAR -->
          <div class="d-flex justify-content-between align-items-center p-3 border-bottom flex-wrap gap-3" style="border-color:#EAECF0 !important; background:#FFFFFF;">
            <div id="bnStatusTabs" class="d-flex align-items-center gap-1 p-1 rounded-3" style="background:#F2F4F7;">
              <a href="?status=all" class="status-tab-btn <?php echo ($statusFilter === 'all') ? 'active' : ''; ?>">
                Semua ( <span id="tabCountAll"><?php echo $kpiTotal; ?></span> )
              </a>
              <a href="?status=active" class="status-tab-btn <?php echo ($statusFilter === 'active') ? 'active' : ''; ?>">
                Aktif ( <span id="tabCountActive"><?php echo $kpiActive; ?></span> )
              </a>
              <a href="?status=inactive" class="status-tab-btn <?php echo ($statusFilter === 'inactive') ? 'active' : ''; ?>">
                Nonaktif ( <span id="tabCountInactive"><?php echo $kpiInactive; ?></span> )
              </a>
            </div>

            <div style="font-size:12px; color:#667085;">
              <i class="fe fe-info me-1" style="color:#FF5F0A;"></i> Klik gambar untuk melihat pratinjau ukuran penuh
            </div>
          </div>

          <div class="table-responsive m-0">
            <table class="tbl-enterprise" id="banners_table">
              <thead>
                <tr>
                  <th style="width:55px;" class="text-center">No</th>
                  <th style="width:180px;" class="text-center">Preview Gambar</th>
                  <th style="width:180px;" class="text-center">Status Tayang</th>
                  <th style="width:110px;" class="text-center">Urutan</th>
                  <th style="width:180px;" class="text-center">Terakhir Diubah</th>
                  <th style="width:180px;" class="text-center">Aksi</th>
                </tr>
              </thead>
              <tbody id="bnTableBody">
                <?php if (empty($banners)): ?>
                  <tr>
                    <td colspan="6" class="text-center py-5 text-muted">
                      <div class="d-inline-flex align-items-center justify-content-center mb-3" style="width:52px; height:52px; border-radius:14px; background:#F9FAFB; border:1px solid #EAECF0; color:#98A2B3;">
                        <i class="fe fe-image" style="font-size:22px;"></i>
                      </div>
                      <div style="font-weight:600; color:#344054; font-size:13.5px;">Tidak ada slider ditemukan</div>
                      <div style="font-size:12px; color:#667085; margin-top:2px;">
                        Tambahkan banner slider baru untuk ditampilkan di aplikasi mobile.
                      </div>
                    </td>
                  </tr>
                <?php else: ?>
                  <?php foreach ($banners as $index => $banner):
                    $imgPath = '../../../../gas_storage/banners/' . $banner['image_path'];
                    $imgSrc = (!empty($banner['image_path']) && file_exists($imgPath))
                      ? '../../../../gas_storage/banners/' . htmlspecialchars($banner['image_path'], ENT_QUOTES, 'UTF-8')
                      : null;

                    $rawTime = $banner['updated_at'] ?? $banner['created_at'] ?? null;
                    $timeDisplay = '-';
                    if (!empty($rawTime)) {
                        $ts = strtotime($rawTime);
                        if ($ts !== false) {
                            $mIdx = intval(date('n', $ts));
                            $timeDisplay = date('j', $ts) . ' ' . ($bulanIndoShort[$mIdx] ?? date('M', $ts)) . ' ' . date('Y') . ', ' . date('H:i', $ts);
                        }
                    }
                    $isActive = !empty($banner['is_active']);
                  ?>
                  <tr>
                    <td class="text-center" style="color:#667085; font-size:13px; font-weight:500;">
                      <?php echo $index + 1; ?>
                    </td>
                    <td class="text-center">
                      <?php if ($imgSrc): ?>
                        <div class="banner-thumb-wrap" onclick="previewBanner('<?php echo $imgSrc; ?>', 'Pratinjau Slider (Urutan <?php echo intval($banner['sort_order']); ?>)')">
                          <img src="<?php echo $imgSrc; ?>" alt="Banner Slider" class="banner-thumb">
                          <div class="banner-thumb-overlay">
                            <i class="fe fe-zoom-in"></i>
                          </div>
                        </div>
                      <?php else: ?>
                        <div style="width:128px; height:76px; border-radius:10px; background:#F9FAFB; border:1px dashed #D0D5DD; display:inline-flex; align-items:center; justify-content:center; color:#98A2B3;">
                          <i class="fe fe-image" style="font-size:20px;"></i>
                        </div>
                      <?php endif; ?>
                    </td>
                    <td class="text-center">
                      <div class="form-check form-switch d-inline-flex align-items-center justify-content-center gap-2 m-0">
                        <input class="form-check-input bn-switch status-toggle"
                               type="checkbox"
                               data-id="<?php echo intval($banner['id']); ?>"
                               <?php echo $isActive ? 'checked' : ''; ?>>
                        <span class="bn-status-pill <?php echo $isActive ? 'bn-pill-active' : 'bn-pill-inactive'; ?>">
                          <span style="width:6px; height:6px; border-radius:50%; background:currentColor; display:inline-block;"></span>
                          <span class="status-label-text"><?php echo $isActive ? 'Aktif' : 'Nonaktif'; ?></span>
                        </span>
                      </div>
                    </td>
                    <td class="text-center">
                      <span class="badge-order">#<?php echo intval($banner['sort_order']); ?></span>
                    </td>
                    <td class="text-center" style="font-size:12.5px; color:#475467; white-space:nowrap;">
                      <?php echo $timeDisplay; ?>
                    </td>
                    <td class="text-center" style="white-space:nowrap;">
                      <div class="d-inline-flex align-items-center gap-1">
                        <a href="edit.php?id=<?php echo intval($banner['id']); ?>" class="btn-act btn-act-edit" title="Edit Slider">
                          <i class="fe fe-edit"></i> Edit
                        </a>
                        <button type="button" class="btn-act btn-act-delete"
                                onclick="confirmDelete(<?php echo intval($banner['id']); ?>, 'Slider (Urutan <?php echo intval($banner['sort_order']); ?>)')"
                                title="Hapus Slider">
                          <i class="fe fe-trash-2"></i> Hapus
                        </button>
                      </div>
                    </td>
                  </tr>
                  <?php endforeach; ?>
                <?php endif; ?>
              </tbody>
            </table>
          </div>

          <div class="d-flex justify-content-between align-items-center p-3 border-top flex-wrap gap-2" style="border-color:#EAECF0 !important; background:#FFFFFF; font-size:13px; color:#475467;">
            <div>
              Menampilkan <strong style="color:#101828;"><?php echo count($banners); ?></strong> dari <strong style="color:#101828;"><?php echo $kpiTotal; ?></strong> slider
            </div>
            <div style="font-size:12px; color:#667085;">
              Diurutkan berdasarkan nilai <strong>Urutan</strong> terkecil
            </div>
          </div>

        </div>

      </main>
    </div>
  </div>

  <!-- Image Preview Modal -->
  <div class="modal fade modal-modern" id="imagePreviewModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
      <div class="modal-content">
        <div class="modal-header d-flex justify-content-between align-items-center">
          <h5 class="modal-title mb-0" id="previewModalTitle">Preview Banner</h5>
          <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal" aria-label="Tutup"></button>
        </div>
        <div class="modal-body p-3" style="background:#F9FAFB;">
          <img id="previewImage" src="" alt="Preview" style="width:100%; border-radius:10px; display:block; box-shadow:0 4px 12px rgba(16,24,40,0.08);">
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-white btn-sm px-3" data-bs-dismiss="modal">Tutup</button>
        </div>
      </div>
    </div>
  </div>

  <!-- Delete Confirmation Modal -->
  <div class="modal fade modal-modern" id="deleteModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-md modal-dialog-centered">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title d-flex align-items-center gap-2 text-danger">
            <i class="fa-solid fa-trash-can"></i> Konfirmasi Hapus Slider
          </h5>
          <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal" aria-label="Tutup"></button>
        </div>
        <div class="modal-body">
          <p class="mb-2" style="color:#344054; font-size:13.5px;">
            Apakah Anda yakin ingin menghapus <strong id="delete-title" style="color:#101828;">slider ini</strong>?
          </p>
          <div class="alert alert-danger py-2 px-3 mb-0" style="font-size:12px; background:#FEF3F2; border-color:#FECDCA; color:#B42318;">
            <i class="fa-solid fa-triangle-exclamation me-1"></i> Gambar slider akan dihapus permanen dan tidak lagi tampil di aplikasi.
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-white btn-sm px-3" data-bs-dismiss="modal">Batal</button>
          <button type="button" class="btn btn-danger btn-sm px-4" id="confirm-delete-btn" style="border-radius:8px; font-weight:600; background:#D92D20; border-color:#D92D20;">
            Ya, Hapus Slider
          </button>
        </div>
      </div>
    </div>
  </div>

  <?php include "../dashboard/js.php"; ?>

  <script>
  let isTogglingStatus = false;

  function previewBanner(src, title) {
    document.getElementById('previewImage').src = src;
    document.getElementById('previewModalTitle').textContent = title || 'Pratinjau Gambar Banner';
    new bootstrap.Modal(document.getElementById('imagePreviewModal')).show();
  }

  // Silent Refresh: sinkronkan KPI cards, tab counter, & tabel di background tanpa flash/gangguan
  function silentRefreshBanners(targetUrl) {
    if (isTogglingStatus) return;
    // Jangan ganggu jika ada modal terbuka
    if (document.querySelector('.modal.show')) return;

    var url = targetUrl || window.location.href;
    fetch(url, {
      method: 'GET',
      credentials: 'same-origin',
      headers: { 'X-Requested-With': 'XMLHttpRequest' }
    })
    .then(function(resp) {
      if (!resp.ok) throw new Error('HTTP ' + resp.status);
      return resp.text();
    })
    .then(function(html) {
      if (isTogglingStatus || document.querySelector('.modal.show')) return;
      var parser = new DOMParser();
      var doc = parser.parseFromString(html, 'text/html');

      ['kpiTotalCount', 'kpiActiveCount', 'kpiInactiveCount', 'bnStatusTabs', 'bnTableBody'].forEach(function(id) {
        var nextEl = doc.getElementById(id);
        var curEl = document.getElementById(id);
        if (nextEl && curEl) {
          curEl.innerHTML = nextEl.innerHTML;
        }
      });

      if (targetUrl && window.history && window.history.replaceState) {
        window.history.replaceState(null, '', targetUrl);
      }
    })
    .catch(function() {
      // Silent fail — tidak mengganggu user saat background sync
    });
  }

  // Event delegation untuk status-toggle (aman setelah silent refresh)
  document.addEventListener('change', function(e) {
    var toggle = e.target;
    if (!toggle || !toggle.classList || !toggle.classList.contains('status-toggle')) return;

    const id = toggle.getAttribute('data-id');
    const newStatus = toggle.checked ? 1 : 0;
    isTogglingStatus = true;
    toggle.disabled = true;

    fetch('', {
      method: 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
      body: 'toggle_status=1&id=' + encodeURIComponent(id) + '&new_status=' + encodeURIComponent(newStatus)
    })
    .then(function(response) { return response.json(); })
    .then(function(data) {
      isTogglingStatus = false;
      toggle.disabled = false;
      if (data.success) {
        const pill = toggle.parentElement.querySelector('.bn-status-pill');
        const txt = pill ? pill.querySelector('.status-label-text') : null;
        if (pill && txt) {
          if (data.new_status == 1) {
            pill.className = 'bn-status-pill bn-pill-active';
            txt.textContent = 'Aktif';
          } else {
            pill.className = 'bn-status-pill bn-pill-inactive';
            txt.textContent = 'Nonaktif';
          }
        }
        // Langsung sinkronkan KPI cards & tab counters lewat silent refresh
        silentRefreshBanners();
      } else {
        if (typeof showAdminInfoDialog === 'function') {
          showAdminInfoDialog({ title: 'Gagal Mengubah Status', message: data.error || 'Terjadi kesalahan.' });
        }
        toggle.checked = !toggle.checked;
      }
    })
    .catch(function() {
      isTogglingStatus = false;
      toggle.disabled = false;
      if (typeof showAdminInfoDialog === 'function') {
        showAdminInfoDialog({ title: 'Gangguan Layanan', message: 'Gagal menghubungi server.' });
      }
      toggle.checked = !toggle.checked;
    });
  });

  // Smooth AJAX filter tab
  $(document).on('click', '#bnStatusTabs a.status-tab-btn', function(e) {
    var href = $(this).attr('href');
    if (!href) return;
    e.preventDefault();
    var url = new URL(href, window.location.href);
    silentRefreshBanners(url.toString());
  });

  // Auto Silent Refresh tiap 15 detik (berhenti otomatis jika tab tidak aktif / modal terbuka)
  setInterval(function() {
    if (!document.hidden && !isTogglingStatus && !document.querySelector('.modal.show')) {
      silentRefreshBanners();
    }
  }, 15000);

  let deleteId = null;
  function confirmDelete(id, title) {
    deleteId = id;
    document.getElementById('delete-title').textContent = title || 'slider ini';
    new bootstrap.Modal(document.getElementById('deleteModal')).show();
  }
  document.getElementById('confirm-delete-btn').addEventListener('click', function() {
    if (deleteId) window.location.href = 'delete.php?id=' + encodeURIComponent(deleteId);
  });

  $('#btnTopRefresh').on('click', function() {
    var $btn = $(this);
    var $icon = $('#topRefreshIcon');
    $btn.prop('disabled', true);
    $icon.addClass('spin-animation');
    silentRefreshBanners();
    setTimeout(function() {
      $btn.prop('disabled', false);
      $icon.removeClass('spin-animation');
    }, 450);
  });
  </script>

</body>
</html>
