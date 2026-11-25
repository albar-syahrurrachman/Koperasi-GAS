<?php
// admin approval page for user activations (Pengajuan Aktivasi)
// Redesigned to be 100% consistent with approval_users.php (Semua Pengguna)
include "../dashboard/head.php";
include "../dashboard/icon.php";
include "../dashboard/header.php";

// Load config safely using realpath() candidates
$configCandidates = [
    realpath(__DIR__ . '/../koneksi/config.php'),
    realpath(__DIR__ . '/../../koneksi/config.php'),
    realpath(dirname(__DIR__, 2) . '/koneksi/config.php')
];
$cfgOk = false;
foreach ($configCandidates as $c) {
    if ($c && file_exists($c)) { require_once $c; $cfgOk = true; break; }
}
if (!$cfgOk) {
    http_response_code(500);
    echo 'Server config not found.';
    exit();
}

// Format Tanggal Hari Ini Bahasa Indonesia (Identik approval_users.php)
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

// ── SUMMARY STATS UNTUK KPIS ────────────────────────────────────────────────
$statPending  = 0;
$statHariIni  = 0;
$statApproved = 0;

if (isset($con)) {
    try {
        $q1 = $con->query("SELECT COUNT(*) AS total FROM pengguna WHERE LOWER(status_akun) IN ('pending', 'menunggu')");
        if ($q1 && $r = $q1->fetch_assoc()) $statPending = intval($r['total']);

        $q2 = $con->query("SELECT COUNT(*) AS total FROM pengguna WHERE DATE(created_at) = CURDATE()");
        if ($q2 && $r = $q2->fetch_assoc()) $statHariIni = intval($r['total']);

        $q3 = $con->query("SELECT COUNT(*) AS total FROM pengguna WHERE LOWER(status_akun) IN ('approved','aktif','verified')");
        if ($q3 && $r = $q3->fetch_assoc()) $statApproved = intval($r['total']);
    } catch (Throwable $e) {}
}

// ── SERVER-SIDE PENDING USERS QUERY & PAGINATION ────────────────────────────
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$searchSafe = isset($con) ? $con->real_escape_string($search) : '';

$whereCond = "LOWER(p.status_akun) IN ('pending', 'menunggu')";
if ($searchSafe !== '') {
    $whereCond .= " AND (p.nama_lengkap LIKE '%" . $searchSafe . "%' OR p.no_hp LIKE '%" . $searchSafe . "%' OR p.alamat_domisili LIKE '%" . $searchSafe . "%')";
}

// Pagination setup
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$limit = 10;
$offset = ($page - 1) * $limit;

$totalCount = 0;
if (isset($con)) {
    $cntRes = $con->query("SELECT COUNT(*) AS total FROM pengguna p WHERE {$whereCond}");
    if ($cntRes && $r = $cntRes->fetch_assoc()) {
        $totalCount = intval($r['total']);
    }
}
$totalPages = max(1, (int)ceil($totalCount / $limit));
if ($page > $totalPages && $totalCount > 0) {
    $page = $totalPages;
    $offset = ($page - 1) * $limit;
}

// Cek ketersediaan tabel verifikasi_pengguna
$hasVerifTable = false;
if (isset($con)) {
    try {
        $chk = $con->query("SHOW TABLES LIKE 'verifikasi_pengguna'");
        if ($chk && $chk->num_rows > 0) $hasVerifTable = true;
    } catch (Throwable $e) {}
}

$extraSelect = "";
if ($hasVerifTable) {
    $extraSelect = ", 
        (SELECT COUNT(*) FROM verifikasi_pengguna v WHERE v.id_pengguna = p.id AND v.foto_ktp IS NOT NULL AND TRIM(v.foto_ktp) != '') AS has_ktp,
        (SELECT COUNT(*) FROM verifikasi_pengguna v WHERE v.id_pengguna = p.id AND v.foto_selfie IS NOT NULL AND TRIM(v.foto_selfie) != '') AS has_selfie";
}

$sqlUsers = "SELECT p.id, p.no_hp, p.nama_lengkap, p.alamat_domisili, p.tanggal_lahir, p.status_akun, p.created_at, p.foto_profil{$extraSelect}
FROM pengguna p
WHERE {$whereCond}
ORDER BY p.created_at ASC, p.id ASC
LIMIT {$limit} OFFSET {$offset}";

$users = [];
if (isset($con)) {
    $usersResult = $con->query($sqlUsers);
    if ($usersResult) {
        while ($row = $usersResult->fetch_assoc()) {
            $users[] = $row;
        }
    }
}
?>

<div class="container-fluid">
  <div class="row">
    <?php include "../dashboard/menu.php"; ?>

    <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 pt-3 pb-5">

      <!-- TOP WELCOME BAR (IDENTIK DENGAN SEMUA PENGGUNA) -->
      <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pb-3 mb-4 border-bottom" style="border-color:#EAECF0 !important;">
        <div>
          <h3 class="mb-1" style="font-weight:700; color:#101828; font-size:22px; letter-spacing:-0.4px;">
            Pengajuan Aktivasi
          </h3>
          <div class="d-flex align-items-center gap-2 flex-wrap" style="font-size:13px; color:#475467;">
            <span style="font-weight:600; color:#344054;"><?php echo $tanggalIndonesia; ?></span>
            <span style="color:#D0D5DD;">&bull;</span>
            <span>Antrean validasi dokumen KYC dan persetujuan aktivasi anggota baru Koperasi GAS</span>
          </div>
        </div>
        <div class="btn-toolbar mb-2 mb-md-0 d-flex gap-2">
          <button type="button" id="btnRefreshQueue" class="btn btn-sm d-flex align-items-center shadow-none" 
                  style="gap:6px !important; border-radius:8px; font-weight:600; font-size:12.5px; padding:7px 14px; background:#FFFFFF; border:1px solid #D0D5DD; color:#344054;">
            <i class="fe fe-rotate-cw" style="font-size:13px;"></i> Refresh Data
          </button>
        </div>
      </div>

      <!-- MINI KPI SUMMARY CARDS (PERSIS 3 CARD SESUAI SEMUA PENGGUNA) -->
      <div class="row g-3 mb-4">
        
        <!-- Card 1: Menunggu Verifikasi (Highlight Orange) -->
        <div class="col-12 col-md-4">
          <div class="card h-100 p-3" 
               style="background:linear-gradient(135deg, #FFFFFF 0%, #FFF9F5 100%); border:1.5px solid #FFD6BA; border-left:4px solid #FF5F0A !important; border-radius:12px; box-shadow:0 2px 8px rgba(255, 95, 10, 0.06);">
            <div class="d-flex align-items-center justify-content-between">
              <span style="font-size:12px; font-weight:700; color:#344054; text-transform:uppercase; letter-spacing:0.5px;">
                Menunggu Verifikasi
              </span>
              <div style="width:34px; height:34px; border-radius:9px; background:#FFF0E6; color:#EA580C; border:1px solid #FFD6BA; display:flex; align-items:center; justify-content:center; font-size:13.5px;">
                <i class="fa-solid fa-clock"></i>
              </div>
            </div>
            <div class="mt-2">
              <h3 style="font-size:1.75rem; font-weight:700; color:#101828; margin:0;" id="statPendingCount">
                <?php echo number_format($statPending, 0, ',', '.'); ?>
              </h3>
              <span style="font-size:11.5px; color:#EA580C; font-weight:500;">
                <span style="width:6px; height:6px; border-radius:50%; background:#FF5F0A; display:inline-block;"></span> Perlu ditinjau admin
              </span>
            </div>
          </div>
        </div>

        <!-- Card 2: Pendaftaran Hari Ini -->
        <div class="col-12 col-md-4">
          <div class="card h-100 p-3" 
               style="background:#FFFFFF; border:1px solid #EAECF0; border-radius:12px; box-shadow:0 1px 3px rgba(16,24,40,0.04);">
            <div class="d-flex align-items-center justify-content-between">
              <span style="font-size:12px; font-weight:600; color:#475467; text-transform:uppercase; letter-spacing:0.5px;">
                Pendaftaran Hari Ini
              </span>
              <div style="width:34px; height:34px; border-radius:9px; background:#EFF8FF; color:#175CD3; border:1px solid #B2DDFF; display:flex; align-items:center; justify-content:center; font-size:13.5px;">
                <i class="fa-solid fa-user-plus"></i>
              </div>
            </div>
            <div class="mt-2">
              <h3 style="font-size:1.75rem; font-weight:700; color:#101828; margin:0;">
                <?php echo number_format($statHariIni, 0, ',', '.'); ?>
              </h3>
              <span style="font-size:11.5px; color:#667085;">Pendaftar baru hari ini</span>
            </div>
          </div>
        </div>

        <!-- Card 3: Total Disetujui -->
        <div class="col-12 col-md-4">
          <div class="card h-100 p-3" 
               style="background:#FFFFFF; border:1px solid #EAECF0; border-radius:12px; box-shadow:0 1px 3px rgba(16,24,40,0.04);">
            <div class="d-flex align-items-center justify-content-between">
              <span style="font-size:12px; font-weight:600; color:#475467; text-transform:uppercase; letter-spacing:0.5px;">
                Total Disetujui
              </span>
              <div style="width:34px; height:34px; border-radius:9px; background:#ECFDF3; color:#027A48; border:1px solid #A6F4C5; display:flex; align-items:center; justify-content:center; font-size:13.5px;">
                <i class="fa-solid fa-user-check"></i>
              </div>
            </div>
            <div class="mt-2">
              <h3 style="font-size:1.75rem; font-weight:700; color:#101828; margin:0;">
                <?php echo number_format($statApproved, 0, ',', '.'); ?>
              </h3>
              <span style="font-size:11.5px; color:#027A48; font-weight:500;">
                <span style="width:6px; height:6px; border-radius:50%; background:#12B76A; display:inline-block;"></span> Akun aktif &amp; terverifikasi
              </span>
            </div>
          </div>
        </div>

      </div>

      <!-- MAIN DATA CARD (PERSIS DENGAN SEMUA PENGGUNA) -->
      <div class="card" style="border:1px solid #EAECF0; border-radius:14px; box-shadow:0 1px 3px rgba(16,24,40,0.04); overflow:hidden;">
        
        <!-- TOOLBAR: Judul Antrean + Search -->
        <div class="d-flex justify-content-between align-items-center p-3 border-bottom flex-wrap gap-3" style="border-color:#EAECF0 !important; background:#FFFFFF;">
          
          <div class="d-flex align-items-center gap-2">
            <span style="font-weight:700; font-size:15px; color:#101828;">Antrean Calon Anggota</span>
            <span class="badge" id="tableRecordBadge" style="background:#FFF0E6; color:#EA580C; border:1px solid #FFD6BA; font-size:12px; font-weight:600; border-radius:6px; padding:3px 8px;">
              <?= $totalCount ?> Permohonan
            </span>
          </div>

          <!-- Search Bar (Identik approval_users.php) -->
          <div class="search-wrapper" style="width:300px;">
            <div class="input-group input-group-sm">
              <span class="input-group-text bg-white border-end-0" style="border-color:#D0D5DD; border-radius:8px 0 0 8px;">
                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none" stroke="#667085" stroke-width="2" viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
              </span>
              <input type="text" id="customSearchInput" class="form-control border-start-0" placeholder="Cari nama atau nomor HP..." value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>" style="border-color:#D0D5DD; border-radius:0 8px 8px 0; font-size:12.5px; box-shadow:none;" autocomplete="off">
            </div>
          </div>

        </div>

        <!-- TABLE -->
        <div class="table-responsive m-0">
          <table class="table align-middle mb-0 w-100" id="user_data" style="table-layout:fixed; width:100%;">
            <thead>
              <tr style="background:#F9FAFB; border-bottom:1px solid #EAECF0;">
                <th class="text-center" style="width:5%; font-size:12px; font-weight:600; color:#475467; text-transform:uppercase; letter-spacing:0.5px; padding:12px 6px;">No</th>
                <th style="width:44%; font-size:12px; font-weight:600; color:#475467; text-transform:uppercase; letter-spacing:0.5px; padding:12px 14px;">Nama Anggota</th>
                <th class="text-center" style="width:17%; font-size:12px; font-weight:600; color:#475467; text-transform:uppercase; letter-spacing:0.5px; padding:12px 6px;">Nomor HP</th>
                <th class="text-center" style="width:13%; font-size:12px; font-weight:600; color:#475467; text-transform:uppercase; letter-spacing:0.5px; padding:12px 6px;">Berkas KYC</th>
                <th class="text-center" style="width:11%; font-size:12px; font-weight:600; color:#475467; text-transform:uppercase; letter-spacing:0.5px; padding:12px 6px;">Status</th>
                <th class="text-center" style="width:10%; font-size:12px; font-weight:600; color:#475467; text-transform:uppercase; letter-spacing:0.5px; padding:12px 6px;">Aksi</th>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($users)): ?>
                <tr>
                  <td colspan="6" class="text-center py-5 text-muted" style="font-size:13px;">
                    <i class="fe fe-check-circle d-block mb-2 text-success" style="font-size:26px;"></i>
                    <span>Tidak ada calon anggota yang menunggu aktivasi.</span>
                  </td>
                </tr>
              <?php else: ?>
                <?php 
                $rowNum = $offset + 1;
                foreach ($users as $u):
                  $userId = intval($u['id']);
                  $namaAnggota = trim($u['nama_lengkap'] ?? 'Tanpa Nama');
                  $initial = strtoupper(mb_substr($namaAnggota !== '' ? $namaAnggota : 'A', 0, 1, 'UTF-8'));
                  if (empty($initial)) $initial = 'A';

                  // Tanggal daftar / bergabung
                  $waktuStr = '-';
                  if (!empty($u['created_at'])) {
                      $dt = new DateTime($u['created_at']);
                      $bulanIndo = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
                      $waktuStr = $dt->format('d') . ' ' . $bulanIndo[intval($dt->format('n'))] . ' ' . $dt->format('Y');
                  }

                  // Format nomor HP
                  $hpRaw = preg_replace('/[^0-9+]/', '', (string)($u['no_hp'] ?? ''));
                  $hpClean = $hpRaw;
                  if (strncmp($hpClean, '62', 2) === 0) $hpClean = '0' . substr($hpClean, 2);

                  $hasKtp = !empty($u['has_ktp']);
                  $hasSelfie = !empty($u['has_selfie']);
                ?>
                <tr style="border-bottom:1px solid #F2F4F7;">
                  <!-- 0. No -->
                  <td class="text-center" style="color:#667085; font-size:13px; font-weight:500;"><?= $rowNum++ ?></td>

                  <!-- 1. Nama Anggota -->
                  <td style="padding:12px 14px;">
                    <div class="d-flex align-items-center" style="gap:12px !important;">
                      <a href="detail.php?id=<?= $userId ?>" class="position-relative flex-shrink-0 d-block" style="width:38px; height:38px; text-decoration:none;" title="Verifikasi Berkas <?= htmlspecialchars($namaAnggota) ?>">
                        <div style="display:flex; width:38px; height:38px; border-radius:50%; background:#FFF0E6; color:#FF5F0A; font-weight:700; font-size:14px; align-items:center; justify-content:center; border:1.5px solid #FFD6AE;">
                          <?= $initial ?>
                        </div>
                      </a>
                      <div style="min-width:0; flex:1;">
                        <a href="detail.php?id=<?= $userId ?>" class="user-name-link text-decoration-none" style="font-weight:600; color:#101828; font-size:13.5px; line-height:1.3; white-space:nowrap; text-overflow:ellipsis; overflow:hidden; display:block;" title="Verifikasi Berkas <?= htmlspecialchars($namaAnggota) ?>">
                          <?= htmlspecialchars($namaAnggota) ?>
                        </a>
                        <div style="font-size:11.5px; color:#667085; line-height:1.2; margin-top:2px;">
                          Bergabung: <?= $waktuStr ?>
                        </div>
                      </div>
                    </div>
                  </td>

                  <!-- 2. Nomor HP -->
                  <td class="text-center">
                    <div class="d-inline-flex align-items-center" style="gap:6px !important; font-size:13px; font-weight:500; color:#344054;">
                      <i class="fe fe-phone" style="font-size:12px; color:#98A2B3;"></i>
                      <span><?= htmlspecialchars($hpClean) ?></span>
                    </div>
                  </td>

                  <!-- 3. Berkas KYC -->
                  <td class="text-center">
                    <div class="d-flex align-items-center justify-content-center gap-1">
                      <?php if ($hasKtp): ?>
                        <span style="background:#ECFDF3; color:#027A48; border:1px solid #A6F4C5; font-size:11px; font-weight:600; padding:2px 7px; border-radius:6px; display:inline-flex; align-items:center; gap:3px;"><i class="fe fe-check" style="font-size:10px;"></i> KTP</span>
                      <?php else: ?>
                        <span style="background:#F2F4F7; color:#667085; border:1px solid #EAECF0; font-size:11px; font-weight:500; padding:2px 7px; border-radius:6px; display:inline-flex; align-items:center; gap:3px;"><i class="fe fe-minus" style="font-size:10px;"></i> KTP</span>
                      <?php endif; ?>

                      <?php if ($hasSelfie): ?>
                        <span style="background:#ECFDF3; color:#027A48; border:1px solid #A6F4C5; font-size:11px; font-weight:600; padding:2px 7px; border-radius:6px; display:inline-flex; align-items:center; gap:3px;"><i class="fe fe-check" style="font-size:10px;"></i> Selfie</span>
                      <?php else: ?>
                        <span style="background:#F2F4F7; color:#667085; border:1px solid #EAECF0; font-size:11px; font-weight:500; padding:2px 7px; border-radius:6px; display:inline-flex; align-items:center; gap:3px;"><i class="fe fe-minus" style="font-size:10px;"></i> Selfie</span>
                      <?php endif; ?>
                    </div>
                  </td>

                  <!-- 4. Status -->
                  <td class="text-center">
                    <span class="d-inline-flex align-items-center" style="background:#FFF9EB; color:#B54708; border:1px solid #FEDF89; font-size:11.5px; font-weight:600; padding:4px 10px; border-radius:12px; gap:7px !important;">
                      <span style="width:6px; height:6px; border-radius:50%; background:#F79009; display:inline-block; flex-shrink:0;"></span>
                      <span>Menunggu</span>
                    </span>
                  </td>

                  <!-- 5. Aksi: Langsung Tombol Periksa Berkas (Direct Link ke Full Page detail.php) -->
                  <td class="text-center">
                    <a href="detail.php?id=<?= $userId ?>" class="btn btn-sm d-inline-flex align-items-center shadow-none" 
                       style="background:#FFF0E6; color:#FF5F0A; border:1px solid #FFD6AE; font-size:12px; font-weight:600; padding:5px 12px; border-radius:7px; gap:5px; text-decoration:none;" title="Verifikasi Berkas KYC">
                      <i class="fe fe-shield"></i>
                      <span>Periksa</span>
                    </a>
                  </td>
                </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>

        <!-- FOOTER: Info & Pagination Identik approval_users.php -->
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 p-3 border-top" style="border-color:#EAECF0 !important; background:#FFFFFF;">
          <div id="customTableInfo" style="font-size:13px; color:#475467; font-weight:500;">
            Menampilkan <strong style="color:#101828; font-weight:600;"><?= $totalCount > 0 ? ($offset + 1) : 0 ?></strong> &ndash; <strong style="color:#101828; font-weight:600;"><?= min($offset + $limit, $totalCount) ?></strong> dari <strong style="color:#101828; font-weight:600;"><?= $totalCount ?></strong> calon anggota
          </div>
          <?php if ($totalPages > 1): ?>
          <nav aria-label="Navigasi Halaman">
            <ul class="pagination-modern m-0 p-0 d-flex align-items-center list-unstyled" style="gap:5px;">
              <!-- Tombol Sebelumnya -->
              <li>
                <?php if ($page > 1): ?>
                  <a href="?page=<?= $page - 1 ?><?= !empty($search) ? '&search=' . urlencode($search) : '' ?>" class="btn-pagination-nav" aria-label="Halaman Sebelumnya"><i class="fe fe-chevron-left" style="font-size:13px;"></i><span class="d-none d-sm-inline">Sebelumnya</span></a>
                <?php else: ?>
                  <span class="btn-pagination-nav disabled" aria-disabled="true"><i class="fe fe-chevron-left" style="font-size:13px;"></i><span class="d-none d-sm-inline">Sebelumnya</span></span>
                <?php endif; ?>
              </li>

              <!-- Nomor-nomor halaman -->
              <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                <li>
                  <?php if ($p == $page): ?>
                    <span class="btn-pagination-num active" aria-current="page"><?= $p ?></span>
                  <?php else: ?>
                    <a href="?page=<?= $p ?><?= !empty($search) ? '&search=' . urlencode($search) : '' ?>" class="btn-pagination-num" style="text-decoration:none;"><?= $p ?></a>
                  <?php endif; ?>
                </li>
              <?php endfor; ?>

              <!-- Tombol Selanjutnya -->
              <li>
                <?php if ($page < $totalPages): ?>
                  <a href="?page=<?= $page + 1 ?><?= !empty($search) ? '&search=' . urlencode($search) : '' ?>" class="btn-pagination-nav" aria-label="Halaman Selanjutnya"><span class="d-none d-sm-inline">Selanjutnya</span><i class="fe fe-chevron-right" style="font-size:13px;"></i></a>
                <?php else: ?>
                  <span class="btn-pagination-nav disabled" aria-disabled="true"><span class="d-none d-sm-inline">Selanjutnya</span><i class="fe fe-chevron-right" style="font-size:13px;"></i></span>
                <?php endif; ?>
              </li>
            </ul>
          </nav>
          <?php endif; ?>
        </div>

      </div>

    </main>
  </div>
</div>

<!-- STYLES IDENTIK DENGAN APPROVAL_USERS.PHP -->
<style>
  body, * {
    font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, sans-serif;
  }
  .user-name-link:hover {
    color: #FF5F0A !important;
  }
  .table-responsive {
    overflow-x: auto;
    scrollbar-width: none !important;
    -ms-overflow-style: none !important;
  }
  .table-responsive::-webkit-scrollbar {
    display: none !important;
    height: 0 !important;
    width: 0 !important;
  }
  #user_data {
    margin-bottom: 0 !important;
    border-bottom: 1px solid #EAECF0 !important;
    table-layout: fixed !important;
    width: 100% !important;
  }
  #user_data th {
    background: #F9FAFB !important;
    border-bottom: 1px solid #EAECF0 !important;
    border-top: none !important;
    font-size: 12px !important;
    font-weight: 600 !important;
    color: #475467 !important;
    text-transform: uppercase !important;
    letter-spacing: 0.5px !important;
    padding: 12px 14px !important;
  }
  #user_data td {
    padding: 12px 14px !important;
    vertical-align: middle !important;
    border-bottom: 1px solid #F2F4F7 !important;
    border-top: none !important;
  }
  #user_data tbody tr:hover td {
    background-color: #FAFAFA !important;
  }

  /* Modern Professional Pagination */
  .pagination-modern {
    display: flex;
    align-items: center;
    gap: 5px;
  }
  .btn-pagination-nav {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 6px 12px;
    font-size: 13px;
    font-weight: 500;
    color: #344054;
    background: #FFFFFF;
    border: 1px solid #D0D5DD;
    border-radius: 8px;
    text-decoration: none !important;
    transition: all 0.15s ease;
    box-shadow: 0 1px 2px rgba(16, 24, 40, 0.05);
    line-height: 1.4;
  }
  .btn-pagination-nav:hover:not(.disabled) {
    background: #F9FAFB;
    color: #101828;
    border-color: #D0D5DD;
  }
  .btn-pagination-nav.disabled {
    background: #F9FAFB;
    color: #D0D5DD;
    border-color: #EAECF0;
    cursor: not-allowed;
    pointer-events: none;
  }
  .btn-pagination-num {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-width: 36px;
    height: 36px;
    padding: 0 8px;
    font-size: 13px;
    font-weight: 500;
    color: #344054;
    background: #FFFFFF;
    border: 1px solid #D0D5DD;
    border-radius: 8px;
    text-decoration: none !important;
    transition: all 0.15s ease;
    box-shadow: 0 1px 2px rgba(16, 24, 40, 0.05);
  }
  .btn-pagination-num:hover:not(.active) {
    background: #F2F4F7;
    color: #101828;
  }
  .btn-pagination-num.active {
    background: #FF5F0A !important;
    color: #FFFFFF !important;
    border-color: #FF5F0A !important;
    font-weight: 600;
    box-shadow: 0 1px 2px rgba(255, 95, 10, 0.2);
  }

  /* Animasi Putar Tombol Refresh */
  @keyframes spin-cw {
    0% { transform: rotate(0deg); }
    100% { transform: rotate(360deg); }
  }
  .spin-animation {
    animation: spin-cw 0.7s cubic-bezier(0.4, 0, 0.2, 1) infinite;
    display: inline-block;
  }
</style>

<?php include "../dashboard/js.php"; ?>

<script type="text/javascript">
(function() {
  // Tombol Refresh Antrean
  var btnRefresh = document.getElementById('btnRefreshQueue');
  if (btnRefresh) {
    btnRefresh.addEventListener('click', function(e) {
      e.preventDefault();
      var icon = btnRefresh.querySelector('i');
      if (icon) icon.classList.add('spin-animation');
      btnRefresh.disabled = true;
      setTimeout(function() {
        window.location.reload();
      }, 300);
    });
  }

  // Live Debounce Search Handler (Identik approval_users.php)
  var searchInput = document.getElementById('customSearchInput');
  if (searchInput) {
    var debounceTimer = null;
    searchInput.addEventListener('input', function() {
      clearTimeout(debounceTimer);
      debounceTimer = setTimeout(function() {
        var val = searchInput.value.trim();
        var url = new URL(window.location.href);
        url.searchParams.set('page', '1');
        if (val !== '') {
          url.searchParams.set('search', val);
        } else {
          url.searchParams.delete('search');
        }
        window.location.href = url.toString();
      }, 400);
    });

    // Otomatis fokus di akhir teks input pencarian jika sedang ada query
    if (searchInput.value !== '') {
      var len = searchInput.value.length;
      searchInput.focus();
      searchInput.setSelectionRange(len, len);
    }
  }
})();
</script>
</body>
</html>
