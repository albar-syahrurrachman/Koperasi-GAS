<?php
    // admin approval page for user activations
    include "../dashboard/head.php";
    include "../dashboard/icon.php";
    include "../dashboard/header.php";
    // Load config and helper safely using realpath() candidates
    $configCandidates = [ realpath(__DIR__ . '/../koneksi/config.php'), realpath(__DIR__ . '/../../koneksi/config.php'), realpath(dirname(__DIR__,2) . '/koneksi/config.php') ];
    $cfgOk = false; foreach ($configCandidates as $c) { if ($c && file_exists($c)) { require_once $c; $cfgOk = true; break; } }
    if (!$cfgOk) { http_response_code(500); echo 'Server config not found. Checked: ' . json_encode($configCandidates); exit(); }
    
    // Load storage_config for profile images
    $storageCandidates = [
        realpath(__DIR__ . '/../../../flutter_api/storage_config.php'),
        realpath(dirname(__DIR__, 3) . '/flutter_api/storage_config.php'),
        realpath(dirname(__DIR__, 2) . '/flutter_api/storage_config.php')
    ];
    foreach ($storageCandidates as $s) {
        if ($s && file_exists($s)) { require_once $s; break; }
    }
    
    // fungsi_indotgl helper
    $fi = realpath(__DIR__ . '/../koneksi/fungsi_indotgl.php') ?: realpath(__DIR__ . '/../../koneksi/fungsi_indotgl.php');
    if ($fi && file_exists($fi)) { require_once $fi; } else { http_response_code(500); echo 'Server config error: fungsi_indotgl.php missing.'; exit(); }

    // Format Tanggal Hari Ini Bahasa Indonesia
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

    // ── SUMMARY STATS FOR KPIS ──────────────────────────────────────────────────
    $statTotal = 0;
    $statActive = 0;
    $statSuspended = 0;
    $qStats = $con->query("SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN LOWER(status_akun) IN ('approved', 'verified') THEN 1 ELSE 0 END) as active,
        SUM(CASE WHEN LOWER(status_akun) = 'suspended' THEN 1 ELSE 0 END) as suspended
      FROM pengguna 
      WHERE LOWER(status_akun) IN ('approved', 'verified', 'suspended')");
    if ($qStats) {
        $rowStats = $qStats->fetch_assoc();
        $statTotal = intval($rowStats['total'] ?? 0);
        $statActive = intval($rowStats['active'] ?? 0);
        $statSuspended = intval($rowStats['suspended'] ?? 0);
        $qStats->free();
    }

    // ── FILTER TAB STATUS ───────────────────────────────────────────────────────
    $statusFilter = isset($_GET['status']) ? trim(strtolower($_GET['status'])) : 'all';

    // ── SORT PARAMETER (DEFAULT: TERBARU MENDAFTAR) ─────────────────────────────
    $sortParam = isset($_GET['sort']) ? trim(strtolower($_GET['sort'])) : 'newest';
    switch ($sortParam) {
        case 'oldest':
            $defaultOrder = "created_at ASC, id ASC";
            break;
        case 'name_asc':
            $defaultOrder = "nama_lengkap ASC";
            break;
        case 'name_desc':
            $defaultOrder = "nama_lengkap DESC";
            break;
        case 'newest':
        default:
            $sortParam = 'newest';
            $defaultOrder = "created_at DESC, id DESC";
            break;
    }

    $sortLabels = [
        'newest'    => 'Terbaru Mendaftar',
        'oldest'    => 'Terlama Mendaftar',
        'name_asc'  => 'Nama (A - Z)',
        'name_desc' => 'Nama (Z - A)'
    ];
    $activeSortLabel = $sortLabels[$sortParam] ?? 'Terbaru Mendaftar';

    // ── SERVER-SIDE SEARCH WITH SMART RELEVANCE RANKING ─────────────────────────
    $search = isset($_GET['search']) ? trim($_GET['search']) : '';
    $searchSafe = $con->real_escape_string($search);

    if ($statusFilter === 'active') {
        $searchCondition = "LOWER(status_akun) IN ('approved', 'verified')";
    } elseif ($statusFilter === 'suspended') {
        $searchCondition = "LOWER(status_akun) = 'suspended'";
    } else {
        $searchCondition = "LOWER(status_akun) IN ('approved', 'verified', 'suspended')";
    }

    if ($searchSafe !== '') {
        $searchCondition .= " AND (nama_lengkap LIKE '%" . $searchSafe . "%' OR no_hp LIKE '%" . $searchSafe . "%')";
        // Smart Priority: kata/nama berawalan kata kunci diletakkan di atas, lalu diurutkan sesuai opsi sortir
        $orderBy = "CASE 
            WHEN nama_lengkap LIKE '" . $searchSafe . "%' THEN 1 
            WHEN nama_lengkap LIKE '% " . $searchSafe . "%' THEN 2 
            WHEN no_hp LIKE '" . $searchSafe . "%' THEN 3
            ELSE 4 
        END ASC, " . $defaultOrder;
    } else {
        $orderBy = $defaultOrder;
    }

    // Server-side pagination
    $page = isset($_GET['page']) ? max(1, (int) $_GET['page']) : 1;
    $limit = 10;
    $offset = ($page - 1) * $limit;
    
    $totalCount = 0;
    $countResult = $con->query("SELECT COUNT(*) AS total FROM pengguna WHERE {$searchCondition}");
    if ($countResult) {
        $countRow = $countResult->fetch_assoc();
        $totalCount = intval($countRow['total'] ?? 0);
        $countResult->free();
    }
    $totalPages = max(1, (int) ceil($totalCount / $limit));
    if ($page > $totalPages) {
        $page = $totalPages;
        $offset = ($page - 1) * $limit;
    }

    // ── QUERY DENGAN SMART RELEVANCE & ORDER BY TERBARU ──────────────────────────
    $sql = "SELECT id, no_hp, nama_lengkap, alamat_domisili, tanggal_lahir, created_at, status_akun, foto_profil, (NULL) AS status_verifikasi FROM pengguna WHERE {$searchCondition} ORDER BY {$orderBy} LIMIT {$limit} OFFSET {$offset}";
     
    $res = $con->query($sql);
    $users = [];
    if ($res) {
        while ($r = $res->fetch_assoc()) {
            $users[] = $r;
        }
    }
    
    // Helper to format phone for display: convert leading '62' to '0' (local format)
    function displayLocalPhone($hp) {
        $hp = (string)($hp ?? '');
        $s = preg_replace('/[^0-9+]/', '', $hp);
        if ($s === '') return '';
        if ($s[0] === '+') $s = substr($s,1);
        if (strncmp($s, '62', 2) === 0) return '0' . substr($s,2);
        if ($s[0] === '0') return $s;
        return $s;
    }
    
    // Helper to generate secure profile photo URL
    function getUserPhotoUrl($userId, $filename) {
        if (empty($filename)) return null;
        $secret = defined('PROFILE_IMAGE_SECRET') ? PROFILE_IMAGE_SECRET : 'dev-change-this-secret';
        $exp = time() + 86400; // valid for 24 hours
        $payload = $userId . ':' . $filename . ':' . $exp;
        $sig = hash_hmac('sha256', $payload, $secret);
        return '../../user/foto_profil_image.php?id=' . urlencode($userId) . '&exp=' . $exp . '&sig=' . $sig;
    }

    // Helper to generate smart pagination range with dots
    function getPaginationRange($currentPage, $totalPages, $delta = 1) {
        if ($totalPages <= 7) {
            return range(1, $totalPages);
        }
        $range = [];
        $rangeWithDots = [];
        $l = null;

        $range[] = 1;
        for ($i = $currentPage - $delta; $i <= $currentPage + $delta; $i++) {
            if ($i > 1 && $i < $totalPages) {
                $range[] = $i;
            }
        }
        $range[] = $totalPages;

        foreach ($range as $i) {
            if ($l) {
                if ($i - $l === 2) {
                    $rangeWithDots[] = $l + 1;
                } elseif ($i - $l !== 1) {
                    $rangeWithDots[] = '...';
                }
            }
            $rangeWithDots[] = $i;
            $l = $i;
        }
        return $rangeWithDots;
    }

    // Helper to build safe filter tab URL with preserved search & sort
    function buildFilterUrl($targetStatus, $search, $sort) {
        $params = ['status' => $targetStatus];
        if (!empty($search)) {
            $params['search'] = $search;
        }
        if (!empty($sort) && $sort !== 'newest') {
            $params['sort'] = $sort;
        }
        return '?' . http_build_query($params);
    }

    // Helper to build safe pagination URL with preserved filters & sort
    function buildPaginationUrl($targetPage, $statusFilter, $search, $sort = 'newest') {
        $params = ['page' => $targetPage];
        if (!empty($statusFilter) && $statusFilter !== 'all') {
            $params['status'] = $statusFilter;
        }
        if (!empty($search)) {
            $params['search'] = $search;
        }
        if (!empty($sort) && $sort !== 'newest') {
            $params['sort'] = $sort;
        }
        return '?' . http_build_query($params);
    }
    
    // Success message from redirect
    $success = isset($_GET['success']) ? trim($_GET['success']) : '';
    $querySuffix = $success !== '' ? '&success=' . urlencode($success) : '';
    
    // Date formatting helper: returns DD/MM/YYYY or DD/MM/YYYY HH:MM:SS WIB when $withTime=true
    function format_display_date($d, $withTime = true) {
        if (empty($d) || trim((string)$d) === '') return '-';
        $ts = strtotime($d);
        if ($ts === false || $ts <= 0) return $d;
        if ($withTime) {
            return date('d/m/Y H:i:s', $ts) . ' WIB';
        }
        return date('d/m/Y', $ts);
    }
    ?>
    <style>
      .user-name-link:hover {
        color: #FF5F0A !important;
      }
      #sortDropdownBtn:hover {
        background-color: #F9FAFB !important;
        border-color: #98A2B3 !important;
      }
      #sortDropdownBtn:focus, #sortDropdownBtn.show {
        border-color: #FF5F0A !important;
        box-shadow: 0 0 0 3px rgba(255, 95, 10, 0.12) !important;
      }
      .dropdown-item:hover {
        background-color: #F8FAFC !important;
        color: #101828 !important;
      }
      /* Sembunyikan scrollbar oranye pada tabel desktop */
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
      #users_table {
        margin-bottom: 0 !important;
        border-bottom: 1px solid #EAECF0 !important;
        table-layout: fixed !important;
        width: 100% !important;
      }
      #users_table th {
        background: #F9FAFB !important;
        border-bottom: 1px solid #EAECF0 !important;
        border-top: none !important;
        border-left: none !important;
        border-right: none !important;
        font-size: 12px !important;
        font-weight: 600 !important;
        color: #475467 !important;
        text-transform: uppercase !important;
        letter-spacing: 0.5px !important;
        padding: 12px 14px !important;
        cursor: default !important;
        user-select: none !important;
        box-shadow: none !important;
      }
      #users_table th.text-center {
        padding: 12px 8px !important;
      }
      #users_table th:before,
      #users_table th:after {
        display: none !important;
        content: "" !important;
      }
      #users_table td {
        padding: 12px 14px !important;
        vertical-align: middle !important;
        border-bottom: 1px solid #F2F4F7 !important;
        border-top: none !important;
        border-left: none !important;
        border-right: none !important;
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
      .btn-pagination-nav:hover {
        background: #F9FAFB;
        color: #101828;
        border-color: #D0D5DD;
      }
      .btn-pagination-nav.disabled {
        background: #F9FAFB;
        color: #D0D5DD;
        border-color: #EAECF0;
        cursor: not-allowed;
        box-shadow: none;
        pointer-events: none;
      }
      .btn-pagination-num {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 36px;
        height: 34px;
        padding: 0 6px;
        font-size: 13px;
        font-weight: 500;
        color: #475467;
        background: transparent;
        border: 1px solid transparent;
        border-radius: 8px;
        text-decoration: none !important;
        transition: all 0.15s ease;
      }
      .btn-pagination-num:hover {
        background: #F2F4F7;
        color: #101828;
      }
      .btn-pagination-num.active {
        background: #FF5F0A !important;
        color: #FFFFFF !important;
        border-color: #FF5F0A !important;
        font-weight: 600 !important;
        box-shadow: 0 1px 3px rgba(255, 95, 10, 0.25) !important;
      }
      .pagination-ellipsis {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 28px;
        height: 34px;
        color: #98A2B3;
        font-weight: 600;
        font-size: 14px;
      }
      .floating-action-menu {
        position: absolute; display: none; min-width: 205px;
        background: #FFFFFF; border: 1px solid #EAECF0;
        border-radius: 12px; box-shadow: 0 10px 25px -5px rgba(16,24,40,0.12), 0 4px 6px -2px rgba(16,24,40,0.05);
        z-index: 9999; padding: 6px;
      }
      .floating-action-menu.show { display: block; }
      .floating-action-menu-item {
        display: flex !important; align-items: center !important; gap: 10px !important;
        width: 100%; padding: 8px 12px;
        color: #344054; text-decoration: none; background: transparent;
        border: none; text-align: left; cursor: pointer; font-size: 13px; font-weight: 500;
        border-radius: 8px; transition: background-color 0.15s ease, color 0.15s ease;
      }
      .floating-action-menu-item:hover { background: #F8FAFC; color: #101828; }
      .floating-action-menu-item.danger { color: #D92D20; }
      .floating-action-menu-item.danger:hover { background: #FEF3F2; color: #B42318; }
      .floating-action-menu-item.warning { color: #B54708; }
      .floating-action-menu-item.warning:hover { background: #FFF9EB; color: #78350F; }
      .floating-action-menu-item.success { color: #027A48; }
      .floating-action-menu-item.success:hover { background: #ECFDF3; color: #054F31; }

    </style>
<div class="container-fluid">
      <div class="row">
        <?php include "../dashboard/menu.php"; ?>
    
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 pt-3 pb-5">

          <!-- TOP WELCOME BAR (ENTERPRISE STANDARD) -->
          <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pb-3 mb-4 border-bottom" style="border-color:#EAECF0 !important;">
            <div>
              <h3 class="mb-1" style="font-weight:700; color:#101828; font-size:22px; letter-spacing:-0.4px;">
                Semua Pengguna
              </h3>
              <div class="d-flex align-items-center gap-2 flex-wrap" style="font-size:13px; color:#475467;">
                <span style="font-weight:600; color:#344054;"><?php echo $tanggalIndonesia; ?></span>
                <span style="color:#D0D5DD;">&bull;</span>
                <span>Pusat database keanggotaan dan manajemen hak akses Koperasi GAS</span>
              </div>
            </div>
            <div class="btn-toolbar mb-2 mb-md-0 d-flex gap-2">
              <a href="tambah_pengguna.php" class="btn btn-sm d-flex align-items-center shadow-none" 
                 style="gap:6px !important; border-radius:8px; font-weight:600; font-size:12.5px; padding:7px 14px; background:#FF5F0A; border:1px solid #FF5F0A; color:#FFFFFF;">
                <i class="fe fe-user-plus" style="font-size:13px;"></i> Tambah Pengguna
              </a>
            </div>
          </div>
    
          <?php if (!empty($success)): ?>
          <div id="successAlert" class="alert alert-success d-flex align-items-center gap-2 mb-4" style="border-radius:10px; font-size:13px; font-weight:500;">
            <span>✓</span> <span><?php echo htmlspecialchars($success, ENT_QUOTES, 'UTF-8'); ?></span>
          </div>
          <?php endif; ?>

          <!-- MINI KPI SUMMARY CARDS -->
          <div class="row g-3 mb-4">
            
            <!-- Card 1: Total Anggota -->
            <div class="col-12 col-md-4">
              <div class="card h-100 p-3" 
                   style="background:linear-gradient(135deg, #FFFFFF 0%, #FFF9F5 100%); border:1.5px solid #FFD6BA; border-left:4px solid #FF5F0A !important; border-radius:12px; box-shadow:0 2px 8px rgba(255, 95, 10, 0.06);">
                <div class="d-flex align-items-center justify-content-between">
                  <span style="font-size:12px; font-weight:700; color:#344054; text-transform:uppercase; letter-spacing:0.5px;">
                    Total Anggota
                  </span>
                  <div style="width:34px; height:34px; border-radius:9px; background:#FFF0E6; color:#EA580C; border:1px solid #FFD6BA; display:flex; align-items:center; justify-content:center; font-size:13.5px;">
                    <i class="fa-solid fa-users"></i>
                  </div>
                </div>
                <div class="mt-2">
                  <h3 style="font-size:1.75rem; font-weight:700; color:#101828; margin:0;">
                    <?php echo number_format($statTotal, 0, ',', '.'); ?>
                  </h3>
                  <span style="font-size:11.5px; color:#667085;">Anggota terdaftar di sistem</span>
                </div>
              </div>
            </div>

            <!-- Card 2: Anggota Aktif -->
            <div class="col-12 col-md-4">
              <div class="card h-100 p-3" 
                   style="background:#FFFFFF; border:1px solid #EAECF0; border-radius:12px; box-shadow:0 1px 3px rgba(16,24,40,0.04);">
                <div class="d-flex align-items-center justify-content-between">
                  <span style="font-size:12px; font-weight:600; color:#475467; text-transform:uppercase; letter-spacing:0.5px;">
                    Anggota Aktif
                  </span>
                  <div style="width:34px; height:34px; border-radius:9px; background:#ECFDF3; color:#027A48; border:1px solid #A6F4C5; display:flex; align-items:center; justify-content:center; font-size:13.5px;">
                    <i class="fa-solid fa-user-check"></i>
                  </div>
                </div>
                <div class="mt-2">
                  <h3 style="font-size:1.75rem; font-weight:700; color:#101828; margin:0;">
                    <?php echo number_format($statActive, 0, ',', '.'); ?>
                  </h3>
                  <span style="font-size:11.5px; color:#027A48; font-weight:500;">
                    <span style="width:6px; height:6px; border-radius:50%; background:#12B76A; display:inline-block;"></span> Akun aktif &amp; terverifikasi
                  </span>
                </div>
              </div>
            </div>

            <!-- Card 3: Akun Ditangguhkan -->
            <div class="col-12 col-md-4">
              <div class="card h-100 p-3" 
                   style="background:#FFFFFF; border:1px solid #EAECF0; border-radius:12px; box-shadow:0 1px 3px rgba(16,24,40,0.04);">
                <div class="d-flex align-items-center justify-content-between">
                  <span style="font-size:12px; font-weight:600; color:#475467; text-transform:uppercase; letter-spacing:0.5px;">
                    Ditangguhkan
                  </span>
                  <div style="width:34px; height:34px; border-radius:9px; background:#FFF9EB; color:#B54708; border:1px solid #FEDF89; display:flex; align-items:center; justify-content:center; font-size:13.5px;">
                    <i class="fa-solid fa-user-lock"></i>
                  </div>
                </div>
                <div class="mt-2">
                  <h3 style="font-size:1.75rem; font-weight:700; color:#B54708; margin:0;">
                    <?php echo number_format($statSuspended, 0, ',', '.'); ?>
                  </h3>
                  <span style="font-size:11.5px; color:#98A2B3;">Akses login dibekukan</span>
                </div>
              </div>
            </div>

          </div>

          <!-- MAIN DATA CARD -->
          <div class="card" style="border:1px solid #EAECF0; border-radius:14px; box-shadow:0 1px 3px rgba(16,24,40,0.04); overflow:hidden;">
            
            <!-- TOOLBAR: Filter Tabs + Sort Dropdown + Search -->
            <div class="d-flex justify-content-between align-items-center p-3 border-bottom flex-wrap gap-3" style="border-color:#EAECF0 !important; background:#FFFFFF;">
              
              <!-- Filter Status Tabs -->
              <div class="d-flex align-items-center gap-1 p-1" style="background:#F2F4F7; border-radius:9px;">
                <a href="<?= buildFilterUrl('all', $search, $sortParam) ?>" 
                   class="btn btn-sm text-decoration-none shadow-none" 
                   style="font-size:12.5px; font-weight:600; border-radius:7px; padding:5px 12px; <?= $statusFilter === 'all' ? 'background:#FFFFFF; color:#101828; box-shadow:0 1px 3px rgba(16,24,40,0.08);' : 'color:#667085; background:transparent;' ?>">
                  Semua (<?= $statTotal ?>)
                </a>
                <a href="<?= buildFilterUrl('active', $search, $sortParam) ?>" 
                   class="btn btn-sm text-decoration-none shadow-none" 
                   style="font-size:12.5px; font-weight:600; border-radius:7px; padding:5px 12px; <?= $statusFilter === 'active' ? 'background:#FFFFFF; color:#027A48; box-shadow:0 1px 3px rgba(16,24,40,0.08);' : 'color:#667085; background:transparent;' ?>">
                  Aktif (<?= $statActive ?>)
                </a>
                <a href="<?= buildFilterUrl('suspended', $search, $sortParam) ?>" 
                   class="btn btn-sm text-decoration-none shadow-none" 
                   style="font-size:12.5px; font-weight:600; border-radius:7px; padding:5px 12px; <?= $statusFilter === 'suspended' ? 'background:#FFFFFF; color:#B54708; box-shadow:0 1px 3px rgba(16,24,40,0.08);' : 'color:#667085; background:transparent;' ?>">
                  Ditangguhkan (<?= $statSuspended ?>)
                </a>
              </div>

              <!-- Right Tools: Professional Sort Dropdown + Search Input -->
              <div class="d-flex align-items-center gap-2 flex-wrap">
                <!-- Dropdown Urutan (Enterprise Standard) -->
                <div class="dropdown">
                  <button class="btn btn-sm dropdown-toggle shadow-none d-flex align-items-center gap-2" 
                          type="button" 
                          id="sortDropdownBtn" 
                          data-bs-toggle="dropdown" 
                          aria-expanded="false" 
                          style="background:#FFFFFF; border:1px solid #D0D5DD; border-radius:8px; font-size:12.5px; font-weight:500; color:#344054; height:36px; padding:0 12px; transition:all 0.15s ease;">
                    <i class="fa-solid fa-arrow-down-short-wide" style="font-size:12px; color:#667085;"></i>
                    <span style="font-weight:600; color:#101828; white-space:nowrap;"><?= htmlspecialchars($activeSortLabel, ENT_QUOTES, 'UTF-8') ?></span>
                  </button>
                  <ul class="dropdown-menu dropdown-menu-end shadow-sm" aria-labelledby="sortDropdownBtn" style="border:1px solid #EAECF0; border-radius:10px; padding:6px; min-width:195px; box-shadow:0 10px 25px -5px rgba(16,24,40,0.1) !important;">
                    <li class="px-2 py-1 mb-1">
                      <span style="font-size:11px; font-weight:700; color:#98A2B3; text-transform:uppercase; letter-spacing:0.5px;">Urutkan Berdasarkan</span>
                    </li>
                    <li>
                      <a class="dropdown-item d-flex align-items-center justify-content-between rounded-2 py-2 px-2" 
                         href="<?= buildFilterUrl($statusFilter, $search, 'newest') ?>" 
                         style="font-size:12.5px; font-weight:<?= $sortParam === 'newest' ? '600' : '500' ?>; color:<?= $sortParam === 'newest' ? '#FF5F0A' : '#344054' ?>; background:<?= $sortParam === 'newest' ? '#FFF4ED' : 'transparent' ?>;">
                        <span class="d-flex align-items-center gap-2">
                          <i class="fe fe-calendar" style="font-size:13px; color:<?= $sortParam === 'newest' ? '#FF5F0A' : '#98A2B3' ?>;"></i>
                          <span>Terbaru Mendaftar</span>
                        </span>
                        <?php if ($sortParam === 'newest'): ?>
                          <i class="fe fe-check" style="font-size:14px; color:#FF5F0A;"></i>
                        <?php endif; ?>
                      </a>
                    </li>
                    <li>
                      <a class="dropdown-item d-flex align-items-center justify-content-between rounded-2 py-2 px-2" 
                         href="<?= buildFilterUrl($statusFilter, $search, 'oldest') ?>" 
                         style="font-size:12.5px; font-weight:<?= $sortParam === 'oldest' ? '600' : '500' ?>; color:<?= $sortParam === 'oldest' ? '#FF5F0A' : '#344054' ?>; background:<?= $sortParam === 'oldest' ? '#FFF4ED' : 'transparent' ?>;">
                        <span class="d-flex align-items-center gap-2">
                          <i class="fe fe-clock" style="font-size:13px; color:<?= $sortParam === 'oldest' ? '#FF5F0A' : '#98A2B3' ?>;"></i>
                          <span>Terlama Mendaftar</span>
                        </span>
                        <?php if ($sortParam === 'oldest'): ?>
                          <i class="fe fe-check" style="font-size:14px; color:#FF5F0A;"></i>
                        <?php endif; ?>
                      </a>
                    </li>
                    <li><hr class="dropdown-divider my-1" style="border-color:#F2F4F7;"></li>
                    <li>
                      <a class="dropdown-item d-flex align-items-center justify-content-between rounded-2 py-2 px-2" 
                         href="<?= buildFilterUrl($statusFilter, $search, 'name_asc') ?>" 
                         style="font-size:12.5px; font-weight:<?= $sortParam === 'name_asc' ? '600' : '500' ?>; color:<?= $sortParam === 'name_asc' ? '#FF5F0A' : '#344054' ?>; background:<?= $sortParam === 'name_asc' ? '#FFF4ED' : 'transparent' ?>;">
                        <span class="d-flex align-items-center gap-2">
                          <i class="fe fe-type" style="font-size:13px; color:<?= $sortParam === 'name_asc' ? '#FF5F0A' : '#98A2B3' ?>;"></i>
                          <span>Nama (A &rarr; Z)</span>
                        </span>
                        <?php if ($sortParam === 'name_asc'): ?>
                          <i class="fe fe-check" style="font-size:14px; color:#FF5F0A;"></i>
                        <?php endif; ?>
                      </a>
                    </li>
                    <li>
                      <a class="dropdown-item d-flex align-items-center justify-content-between rounded-2 py-2 px-2" 
                         href="<?= buildFilterUrl($statusFilter, $search, 'name_desc') ?>" 
                         style="font-size:12.5px; font-weight:<?= $sortParam === 'name_desc' ? '600' : '500' ?>; color:<?= $sortParam === 'name_desc' ? '#FF5F0A' : '#344054' ?>; background:<?= $sortParam === 'name_desc' ? '#FFF4ED' : 'transparent' ?>;">
                        <span class="d-flex align-items-center gap-2">
                          <i class="fe fe-type" style="font-size:13px; color:<?= $sortParam === 'name_desc' ? '#FF5F0A' : '#98A2B3' ?>;"></i>
                          <span>Nama (Z &rarr; A)</span>
                        </span>
                        <?php if ($sortParam === 'name_desc'): ?>
                          <i class="fe fe-check" style="font-size:14px; color:#FF5F0A;"></i>
                        <?php endif; ?>
                      </a>
                    </li>
                  </ul>
                </div>

                <!-- Search Bar (Height 36px Matching) -->
                <div class="search-wrapper" style="width:260px;">
                  <div class="input-group" style="height:36px;">
                    <span class="input-group-text bg-white border-end-0" style="border-color:#D0D5DD; border-radius:8px 0 0 8px; padding-left:11px; padding-right:8px; height:36px;">
                      <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none" stroke="#667085" stroke-width="2" viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                    </span>
                    <input type="text" id="searchPengguna" class="form-control border-start-0" placeholder="Cari nama atau nomor HP..." value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>" style="border-color:#D0D5DD; border-radius:0 8px 8px 0; font-size:12.5px; height:36px; box-shadow:none;" autocomplete="off">
                  </div>
                </div>
              </div>

            </div>

            <!-- TABLE -->
            <div class="table-responsive m-0">
              <table class="table align-middle mb-0 w-100" id="users_table" style="table-layout:fixed;">
                <thead style="background:#F9FAFB !important;">
                  <tr style="background:#F9FAFB !important; border-bottom:1px solid #EAECF0 !important;">
                    <th class="text-center" style="background:#F9FAFB !important; border:none !important; border-bottom:1px solid #EAECF0 !important; width:6%; font-size:12px; font-weight:600; color:#475467; text-transform:uppercase; letter-spacing:0.5px; padding:12px 8px;">No</th>
                    <th style="background:#F9FAFB !important; border:none !important; border-bottom:1px solid #EAECF0 !important; width:38%; font-size:12px; font-weight:600; color:#475467; text-transform:uppercase; letter-spacing:0.5px; padding:12px 14px;">Nama Anggota</th>
                    <th class="text-center" style="background:#F9FAFB !important; border:none !important; border-bottom:1px solid #EAECF0 !important; width:26%; font-size:12px; font-weight:600; color:#475467; text-transform:uppercase; letter-spacing:0.5px; padding:12px 8px;">Nomor HP</th>
                    <th class="text-center" style="background:#F9FAFB !important; border:none !important; border-bottom:1px solid #EAECF0 !important; width:18%; font-size:12px; font-weight:600; color:#475467; text-transform:uppercase; letter-spacing:0.5px; padding:12px 8px;">Status</th>
                    <th class="text-center" style="background:#F9FAFB !important; border:none !important; border-bottom:1px solid #EAECF0 !important; width:12%; font-size:12px; font-weight:600; color:#475467; text-transform:uppercase; letter-spacing:0.5px; padding:12px 8px;">Aksi</th>
                  </tr>
                </thead>
                <tbody>
                  <?php
                  $rowNum = $offset + 1;
                  foreach ($users as $u):
                    $st_raw = $u['status_akun'] ?? $u['status_verifikasi'] ?? '';
                    $isSuspended = strcasecmp(trim($st_raw), 'suspended') === 0;
                    $sv = strtoupper(trim($u['status_verifikasi'] ?? $u['status_akun'] ?? ''));
                    $canApprove = strpos($sv, 'PEND') !== false;
                    $canReject  = strpos($sv, 'PEND') !== false;
                  ?>
                  <tr data-id="<?= htmlspecialchars($u['id'], ENT_QUOTES, 'UTF-8') ?>" style="border-bottom:1px solid #F2F4F7;">
                    <td class="text-center" style="color:#667085; font-size:13px; font-weight:500;"><?= $rowNum++ ?></td>
                    <td class="ud_cell_nama" style="padding:12px 14px;">
                      <?php 
                        $hasPhoto = !empty($u['foto_profil']);
                        $photoUrl = $hasPhoto ? getUserPhotoUrl($u['id'], $u['foto_profil']) : null;
                        $initial = strtoupper(substr(trim($u['nama_lengkap'] ?? 'A'), 0, 1));
                        if ($initial === '') $initial = 'U';
                      ?>
                      <div class="d-flex align-items-center" style="gap: 12px !important;">
                        <a href="detail_pengguna.php?id=<?= urlencode($u['id']) ?>" class="position-relative flex-shrink-0 d-block" style="width:38px; height:38px; text-decoration:none;" title="Lihat Profil <?= htmlspecialchars($u['nama_lengkap'], ENT_QUOTES, 'UTF-8') ?>">
                          <?php if ($photoUrl): ?>
                            <img src="<?= htmlspecialchars($photoUrl, ENT_QUOTES, 'UTF-8') ?>" 
                                 alt="<?= htmlspecialchars($u['nama_lengkap'], ENT_QUOTES, 'UTF-8') ?>" 
                                 style="width:38px; height:38px; border-radius:50%; object-fit:cover; border:1.5px solid #EAECF0; display:block;" 
                                 onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                            <div style="display:none; width:38px; height:38px; border-radius:50%; background:#FFF0E6; color:#FF5F0A; font-weight:700; font-size:14px; align-items:center; justify-content:center; border:1.5px solid #FFD6AE;">
                              <?= htmlspecialchars($initial) ?>
                            </div>
                          <?php else: ?>
                            <div style="display:flex; width:38px; height:38px; border-radius:50%; background:#FFF0E6; color:#FF5F0A; font-weight:700; font-size:14px; align-items:center; justify-content:center; border:1.5px solid #FFD6AE;">
                              <?= htmlspecialchars($initial) ?>
                            </div>
                          <?php endif; ?>
                        </a>
                        <div style="min-width: 0; flex: 1;">
                          <a href="detail_pengguna.php?id=<?= urlencode($u['id']) ?>" class="user-name-link text-decoration-none" style="font-weight:600; color:#101828; font-size:13.5px; line-height:1.3; white-space:nowrap; text-overflow:ellipsis; overflow:hidden; display:block;" title="Lihat Profil <?= htmlspecialchars($u['nama_lengkap'], ENT_QUOTES, 'UTF-8') ?>">
                            <?= htmlspecialchars($u['nama_lengkap'], ENT_QUOTES, 'UTF-8') ?>
                          </a>
                          <div style="font-size:11.5px; color:#667085; line-height:1.2; margin-top:2px;">
                            Bergabung: <?= !empty($u['created_at']) ? date('d M Y', strtotime($u['created_at'])) : '-' ?>
                          </div>
                        </div>
                      </div>
                    </td>
                    <td class="text-center">
                      <div class="d-inline-flex align-items-center" style="gap: 8px !important; font-size:13px; font-weight:500; color:#344054;">
                        <i class="fe fe-phone" style="font-size:12px; color:#98A2B3;"></i>
                        <span><?= htmlspecialchars(displayLocalPhone($u['no_hp'])) ?></span>
                      </div>
                    </td>
                    <td class="ud_cell_status text-center">
                      <?php if ($isSuspended): ?>
                        <span class="d-inline-flex align-items-center" style="background:#FFF9EB; color:#B54708; border:1px solid #FEDF89; font-size:11.5px; font-weight:600; padding:4px 10px; border-radius:12px; gap: 7px !important;">
                          <span style="width:6px; height:6px; border-radius:50%; background:#F79009; display:inline-block; flex-shrink:0;"></span>
                          <span>Ditangguhkan</span>
                        </span>
                      <?php else: ?>
                        <span class="d-inline-flex align-items-center" style="background:#ECFDF3; color:#027A48; border:1px solid #A6F4C5; font-size:11.5px; font-weight:600; padding:4px 10px; border-radius:12px; gap: 7px !important;">
                          <span style="width:6px; height:6px; border-radius:50%; background:#12B76A; display:inline-block; flex-shrink:0;"></span>
                          <span>Disetujui</span>
                        </span>
                      <?php endif; ?>
                    </td>
                    <td class="text-center">
                      <button type="button" class="btn btn-sm action-menu-button shadow-none" 
                              data-user-id="<?= htmlspecialchars($u['id'], ENT_QUOTES, 'UTF-8') ?>"
                              data-can-approve="<?= $canApprove ? '1' : '0' ?>"
                              data-can-reject="<?= $canReject ? '1' : '0' ?>"
                              data-is-suspended="<?= $isSuspended ? '1' : '0' ?>"
                              aria-label="Tindakan pengguna"
                              style="width:32px; height:32px; border-radius:8px; border:1px solid #D0D5DD; background:#FFFFFF; color:#475467; display:inline-flex; align-items:center; justify-content:center; font-size:14px;">
                        <i class="fa-solid fa-ellipsis-vertical"></i>
                      </button>
                    </td>
                  </tr>
                  <?php endforeach; ?>
                  <?php if (empty($users)): ?>
                  <tr>
                    <td colspan="5" class="text-center text-muted py-5">
                      <div class="d-flex flex-column align-items-center justify-content-center">
                        <div style="width:48px; height:48px; border-radius:50%; background:#F2F4F7; color:#667085; display:flex; align-items:center; justify-content:center; font-size:20px; margin-bottom:10px;">
                          <i class="fe fe-users"></i>
                        </div>
                        <div style="font-weight:600; font-size:14px; color:#101828; margin-bottom:4px;">Tidak Ada Data Pengguna</div>
                        <div style="font-size:12.5px; color:#667085;">
                          <?= $search !== '' ? 'Tidak ditemukan data dengan kata kunci "<strong>' . htmlspecialchars($search, ENT_QUOTES, 'UTF-8') . '</strong>"' : 'Belum ada anggota yang terdaftar pada kategori ini.' ?>
                        </div>
                      </div>
                    </td>
                  </tr>
                  <?php endif; ?>
                </tbody>
              </table>
            </div>

            <!-- FOOTER: Info & Professional Modern Pagination -->
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 p-3 border-top" style="border-color:#EAECF0 !important; background:#FFFFFF;">
              <div style="font-size:13px; color:#475467; font-weight:500;">
                Menampilkan <strong style="color:#101828; font-weight:600;"><?= ($totalCount > 0 ? $offset + 1 : 0) ?></strong> &ndash; <strong style="color:#101828; font-weight:600;"><?= min($offset + $limit, $totalCount) ?></strong> dari <strong style="color:#101828; font-weight:600;"><?= number_format($totalCount, 0, ',', '.') ?></strong> anggota
              </div>
              <?php if ($totalPages > 1): ?>
              <nav aria-label="Navigasi Halaman">
                <ul class="pagination-modern m-0 p-0 d-flex align-items-center list-unstyled" style="gap:5px;">
                  <!-- Tombol Sebelumnya -->
                  <li>
                    <?php if ($page > 1): ?>
                      <a href="<?= buildPaginationUrl($page - 1, $statusFilter, $search, $sortParam) ?>" 
                         class="btn-pagination-nav" 
                         aria-label="Halaman Sebelumnya">
                        <i class="fe fe-chevron-left" style="font-size:13px;"></i>
                        <span class="d-none d-sm-inline">Sebelumnya</span>
                      </a>
                    <?php else: ?>
                      <span class="btn-pagination-nav disabled" aria-disabled="true">
                        <i class="fe fe-chevron-left" style="font-size:13px;"></i>
                        <span class="d-none d-sm-inline">Sebelumnya</span>
                      </span>
                    <?php endif; ?>
                  </li>

                  <!-- Nomor Halaman & Ellipsis -->
                  <?php 
                    $pagesList = getPaginationRange($page, $totalPages, 1);
                    foreach ($pagesList as $p):
                      if ($p === '...'):
                  ?>
                    <li>
                      <span class="pagination-ellipsis">&hellip;</span>
                    </li>
                  <?php elseif ($p == $page): ?>
                    <li>
                      <span class="btn-pagination-num active" aria-current="page"><?= $p ?></span>
                    </li>
                  <?php else: ?>
                    <li>
                      <a href="<?= buildPaginationUrl($p, $statusFilter, $search, $sortParam) ?>" 
                         class="btn-pagination-num" 
                         aria-label="Halaman <?= $p ?>">
                        <?= $p ?>
                      </a>
                    </li>
                  <?php 
                      endif;
                    endforeach; 
                  ?>

                  <!-- Tombol Selanjutnya -->
                  <li>
                    <?php if ($page < $totalPages): ?>
                      <a href="<?= buildPaginationUrl($page + 1, $statusFilter, $search, $sortParam) ?>" 
                         class="btn-pagination-nav" 
                         aria-label="Halaman Selanjutnya">
                        <span class="d-none d-sm-inline">Selanjutnya</span>
                        <i class="fe fe-chevron-right" style="font-size:13px;"></i>
                      </a>
                    <?php else: ?>
                      <span class="btn-pagination-nav disabled" aria-disabled="true">
                        <span class="d-none d-sm-inline">Selanjutnya</span>
                        <i class="fe fe-chevron-right" style="font-size:13px;"></i>
                      </span>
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
    
    <?php include "../dashboard/js.php"; ?>
    <script>
    async function approveUser(id){
      var approved = await showAdminConfirmationDialog({
        title: 'Konfirmasi Persetujuan',
        message: 'Apakah Anda yakin ingin menyetujui aktivasi pengguna ini?',
        confirmText: 'Ya, Setujui',
        cancelText: 'Batal',
        confirmButtonClass: 'btn-success'
      });
      if (!approved) return;
      fetch('approve_user_process.php', {method:'POST', headers:{'Content-Type':'application/json'}, body: JSON.stringify({id:id, action:'approve'})})
        .then(async r=>{
          const text = await r.text();
          try{
            const j = text ? JSON.parse(text) : {};
            if (j.success) {
              showAdminInfoDialog({ title: 'Aktivasi Berhasil', message: 'Pengguna berhasil diaktifkan.' }).then(function(){ location.reload(); });
            } else {
              showAdminInfoDialog({ title: 'Aktivasi Gagal', message: j.message || text || 'Terjadi kesalahan yang tidak diketahui.' });
            }
          } catch(err){
            showAdminInfoDialog({ title: 'Kesalahan Server', message: 'Respons server tidak valid. Silakan coba lagi.' });
          }
        }).catch(e=>{
          showAdminInfoDialog({ title: 'Kesalahan Jaringan', message: 'Terjadi gangguan jaringan atau server: ' + (e.message || e) });
        });
    }
    
    function rejectUser(id){
      var reason = prompt('Alasan reject (opsional)');
      if (reason===null) return;
      fetch('approve_user_process.php', {method:'POST', headers:{'Content-Type':'application/json'}, body: JSON.stringify({id:id, action:'reject', reason:reason})})
        .then(async r=>{
          const text = await r.text();
          try{
            const j = text ? JSON.parse(text) : {};
            if (j.success) {
              showAdminInfoDialog({ title: 'Penolakan Berhasil', message: 'Pengguna berhasil ditolak.' }).then(function(){ location.reload(); });
            } else {
              showAdminInfoDialog({ title: 'Penolakan Gagal', message: j.message || text || 'Terjadi kesalahan yang tidak diketahui.' });
            }
          } catch(err){
            showAdminInfoDialog({ title: 'Kesalahan Server', message: 'Respons server tidak valid. Silakan coba lagi.' });
          }
        }).catch(e=>{
          showAdminInfoDialog({ title: 'Kesalahan Jaringan', message: 'Terjadi gangguan jaringan atau server: ' + (e.message || e) });
        });
    }
    
    async function deleteUser(id, soft = true){
      var title = soft ? 'Konfirmasi Nonaktifkan Pengguna' : 'Konfirmasi Penghapusan';
      var msg = soft
        ? 'Apakah Anda yakin ingin menonaktifkan pengguna ini? Pengguna tidak akan dapat login kembali.'
        : 'Apakah Anda yakin ingin menghapus pengguna ini? Tindakan ini tidak dapat dibatalkan.';
      var ok = await showAdminConfirmationDialog({
        title: title,
        message: msg,
        confirmText: soft ? 'Ya, Nonaktifkan' : 'Ya, Hapus',
        cancelText: 'Batal',
        confirmButtonClass: soft ? 'btn-warning' : 'btn-danger'
      });
      if (!ok) return;
      var form = new URLSearchParams();
      form.append('id_pengguna', id);
      if (soft) form.append('soft','1');
      fetch('../../../flutter_api/delete_user.php', {method:'POST', body: form})
        .then(r=>r.json()).then(j=>{
          if (j.success) {
            var successMsg = soft ? 'Pengguna berhasil dinonaktifkan.' : '✓ Pengguna berhasil dihapus';
            showAdminInfoDialog({ title: 'Berhasil', message: successMsg }).then(function(){ location.reload(); });
          } else {
            showAdminInfoDialog({ title: 'Penghapusan Gagal', message: j.message || 'Pengguna tidak dapat dihapus saat ini.' });
          }
        }).catch(e=>{
          showAdminInfoDialog({ title: 'Kesalahan Jaringan', message: 'Terjadi kesalahan saat menghapus pengguna.' });
        });
    }
    
    // ── FITUR BARU: Tangguhkan Akun ──
    async function suspendUser(id) {
      var ok = await showAdminConfirmationDialog({
        title: 'Tangguhkan Akun',
        message: 'Apakah Anda yakin ingin menangguhkan akun pengguna ini? Pengguna tidak dapat login hingga penangguhan dicabut.',
        confirmText: 'Ya, Tangguhkan',
        cancelText: 'Batal',
        confirmButtonClass: 'btn-warning'
      });
      if (!ok) return;
      var form = new URLSearchParams();
      form.append('id', id);
      form.append('action', 'suspend');
      fetch('../../../flutter_api/admin_suspend_user.php', {method:'POST', body: form})
        .then(r => r.json())
        .then(j => {
          if (j.success) {
            showAdminInfoDialog({ title: 'Berhasil', message: 'Akun pengguna berhasil ditangguhkan.' }).then(function(){ location.reload(); });
          } else {
            showAdminInfoDialog({ title: 'Gagal', message: j.message || 'Terjadi kesalahan.' });
          }
        }).catch(e => {
          showAdminInfoDialog({ title: 'Kesalahan Jaringan', message: 'Gagal menghubungi server.' });
        });
    }
    
    // ── FITUR BARU: Cabut Penangguhan ──
    async function unsuspendUser(id) {
      var ok = await showAdminConfirmationDialog({
        title: 'Cabut Penangguhan',
        message: 'Apakah Anda yakin ingin mencabut penangguhan akun ini? Pengguna akan dapat login kembali.',
        confirmText: 'Ya, Cabut Penangguhan',
        cancelText: 'Batal',
        confirmButtonClass: 'btn-success'
      });
      if (!ok) return;
      var form = new URLSearchParams();
      form.append('id', id);
      form.append('action', 'unsuspend');
      fetch('../../../flutter_api/admin_suspend_user.php', {method:'POST', body: form})
        .then(r => r.json())
        .then(j => {
          if (j.success) {
            showAdminInfoDialog({ title: 'Berhasil', message: 'Penangguhan akun berhasil dicabut. Pengguna dapat login kembali.' }).then(function(){ location.reload(); });
          } else {
            showAdminInfoDialog({ title: 'Gagal', message: j.message || 'Terjadi kesalahan.' });
          }
        }).catch(e => {
          showAdminInfoDialog({ title: 'Kesalahan Jaringan', message: 'Gagal menghubungi server.' });
        });
    }
    
    function formatRp(v){
      var n = Number(v);
      if (!isFinite(n)) n = 0;
      return 'Rp ' + n.toLocaleString('id-ID');
    }
    function formatDateLocal(s){
      if (!s) return '-';
      var str = String(s).trim();
      var d = new Date(str.replace(' ', 'T'));
      if (isNaN(d.getTime())) {
        var parts = str.split(' ');
        var dp = parts[0] ? parts[0].split('-') : [];
        var tp = parts[1] ? parts[1].split(':') : [];
        if (dp.length === 3) d = new Date(dp[0], dp[1]-1, dp[2], parseInt(tp[0]||0,10), parseInt(tp[1]||0,10), parseInt(tp[2]||0,10));
      }
      if (!d || isNaN(d.getTime())) return str;
      function pad(n){ return ('0'+n).slice(-2); }
      var day = pad(d.getDate()); var month = pad(d.getMonth()+1); var year = d.getFullYear();
      var hh = pad(d.getHours()); var mm = pad(d.getMinutes()); var ss = pad(d.getSeconds());
      if (hh === '00' && mm === '00' && ss === '00' && String(s).indexOf(':') === -1) return day + '/' + month + '/' + year;
      return day + '/' + month + '/' + year + ' ' + hh + ':' + mm + ':' + ss + ' WIB';
    }
    function formatDateOnly(s) {
      if (!s) return '-';
      var d = new Date(String(s).trim().replace(' ', 'T'));
      if (isNaN(d.getTime())) return String(s).split(' ')[0];
      function pad(n){ return ('0'+n).slice(-2); }
      return pad(d.getDate()) + '/' + pad(d.getMonth()+1) + '/' + d.getFullYear();
    }
    function formatDateFancy(s) {
      if (!s) return '-';
      var d = new Date(String(s).trim().replace(' ', 'T'));
      if (isNaN(d.getTime())) return s;
      var months = ['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
      function pad(n){ return ('0'+n).slice(-2); }
      return d.getDate() + ' ' + months[d.getMonth()] + ' ' + d.getFullYear() + ', ' + pad(d.getHours()) + ':' + pad(d.getMinutes()) + ' WIB';
    }
    function formatDateTimeWithPipe(s) {
      if (!s) return '-';
      var str = String(s).trim();
      var d = new Date(str.replace(' ', 'T'));
      if (isNaN(d.getTime())) {
        var parts = str.split(' ');
        var dp = parts[0] ? parts[0].split('-') : [];
        var tp = parts[1] ? parts[1].split(':') : [];
        if (dp.length === 3) d = new Date(dp[0], dp[1]-1, dp[2], parseInt(tp[0]||0,10), parseInt(tp[1]||0,10), parseInt(tp[2]||0,10));
      }
      if (!d || isNaN(d.getTime())) return str;
      function pad(n){ return ('0'+n).slice(-2); }
      var day = pad(d.getDate()); var month = pad(d.getMonth()+1); var year = d.getFullYear();
      var hh = pad(d.getHours()); var mm = pad(d.getMinutes()); var ss = pad(d.getSeconds());
      return day + '-' + month + '-' + year + ' | ' + hh + ':' + mm + ':' + ss;
    }
    
    function showUserDetail(e, el){
      e.preventDefault();
      var a = el;
      var id = a.getAttribute('data-id') || '-';
      var editMode = (a.getAttribute('data-action') === 'edit' || a.dataset.action === 'edit');
    
      document.getElementById('ud_id').textContent = id;
      document.getElementById('ud_no').textContent = '...';
      document.getElementById('ud_nama').textContent = '...';
      document.getElementById('ud_alamat').textContent = '...';
      document.getElementById('ud_tgl').textContent = '...';
      document.getElementById('ud_status').textContent = '...';
      document.getElementById('ud_created').textContent = '...';
    
      fetch('../../../flutter_api/get_profil.php?id_pengguna=' + encodeURIComponent(id))
        .then(async r=>{
          var text = await r.text();
          try {
            var j = text ? JSON.parse(text) : {};
          } catch(err){
            if (!r.ok) throw new Error('HTTP status ' + r.status);
            throw err;
          }
          if (!r.ok) throw new Error(j.message || ('HTTP status ' + r.status));
          return j;
        }).then(j=>{
          if (!j.success) { showAdminInfoDialog({ title: 'Detail Tidak Tersedia', message: 'Gagal mengambil detail pengguna: ' + (j.message||'') }); return; }
          var data = j.data;
          var statusText = data.status_verifikasi || data.status_akun || '';
          if (String(statusText).toLowerCase() === 'approved') statusText = 'disetujui';
          if (String(statusText).toLowerCase() === 'suspended') statusText = 'Ditangguhkan';
          document.getElementById('ud_id').textContent = data.id || '';
          document.getElementById('ud_no').textContent = data.no_hp || '';
          document.getElementById('ud_nama').textContent = data.nama_lengkap || '';
          document.getElementById('ud_alamat').textContent = data.alamat_domisili || '';
          document.getElementById('ud_tgl').textContent = formatDateOnly(data.tanggal_lahir || '');
          if (statusText && typeof statusText === 'string') {
            statusText = statusText.charAt(0).toUpperCase() + statusText.slice(1);
          }
          document.getElementById('ud_status').textContent = statusText;
          document.getElementById('ud_saldo').textContent = (typeof data.saldo !== 'undefined' ? formatRp(data.saldo) : formatRp(0));
          document.getElementById('ud_created').textContent = formatDateTimeWithPipe(data.created_at || '');
    
          document.getElementById('ud_input_id').value = data.id || '';
          document.getElementById('ud_input_nama').value = data.nama_lengkap || '';
          document.getElementById('ud_input_no').value = data.no_hp || '';
          document.getElementById('ud_input_alamat').value = data.alamat_domisili || '';
          document.getElementById('ud_input_tgl').value = data.tanggal_lahir || '';
          if (document.getElementById('ud_input_status_display')) {
              var rawStatus = data.status_akun || '';
              var disp = rawStatus;
              if (disp.toLowerCase() === 'approved') disp = 'Disetujui';
              else if (disp.toLowerCase() === 'pending') disp = 'Menunggu';
              else if (disp.toLowerCase() === 'rejected') disp = 'Ditolak';
              else if (disp.toLowerCase() === 'suspended') disp = 'Ditangguhkan';
              document.getElementById('ud_input_status_display').value = disp;
          }
          if (document.getElementById('ud_input_status')) document.getElementById('ud_input_status').value = data.status_akun || '';

          var ktpWrapper = document.getElementById('ud_input_foto_ktp_wrapper');
          var selfieWrapper = document.getElementById('ud_input_foto_selfie_wrapper');
          var fotoKtpInput = document.getElementById('ud_input_foto_ktp');
          var fotoSelfieInput = document.getElementById('ud_input_foto_selfie');
          var showKtpUpload = (data.has_ktp === false || data.has_ktp == 0);
          var showSelfieUpload = (data.has_selfie === false || data.has_selfie == 0);
          if (ktpWrapper) {
            ktpWrapper.style.display = showKtpUpload ? '' : 'none';
            if (!showKtpUpload && fotoKtpInput) fotoKtpInput.value = '';
          }
          if (selfieWrapper) {
            selfieWrapper.style.display = showSelfieUpload ? '' : 'none';
            if (!showSelfieUpload && fotoSelfieInput) fotoSelfieInput.value = '';
          }

          function openImageLightbox(url, title){
            if (!url) { showAdminInfoDialog({ title: 'Gambar Tidak Tersedia', message: 'Berkas gambar tidak tersedia untuk pengguna ini.' }); return; }
            var modalEl = document.getElementById('imagePreviewModal');
            var img = document.getElementById('imgPreview');
            var ttl = document.getElementById('imgPreviewTitle');
            var link = document.getElementById('imgPreviewLink');
            img.src = url; ttl.textContent = title || ''; link.href = url;
            var modal = new bootstrap.Modal(modalEl);
            modal.show();
          }
    
          function setImage(idImg, idLink, url){
            var img = document.getElementById(idImg);
            var link = document.getElementById(idLink);
            var dd = img ? img.closest('dd') : null;
            var dt = dd ? dd.previousElementSibling : null;
            var placeholder = null;
            if (idImg === 'ud_img_profil') placeholder = document.getElementById('ud_no_foto_profil');
            if (url && img){
              img.src = url; img.style.display = 'inline-block';
              img.onclick = function(){ openImageLightbox(url, (link && link.dataset ? link.dataset.title : '') || ''); };
              if (link){ link.href = url; link.dataset.url = url; link.style.display = 'inline-block'; link.onclick = function(e){ e.preventDefault(); openImageLightbox(url, (link.dataset ? link.dataset.title : '') || ''); }; }
              if (dd) dd.style.display = '';
              if (placeholder) placeholder.style.display = 'none';
              if (dt) dt.style.display = '';
            } else {
              if (img){ img.style.display = 'none'; img.onclick = null; }
              if (link){ link.style.display = 'none'; link.onclick = null; link.dataset.url = ''; }
              if (placeholder){ placeholder.style.display = 'inline-block'; if (dd) dd.style.display = ''; if (dt) dt.style.display = ''; }
              else { if (dd) dd.style.display = 'none'; if (dt) dt.style.display = 'none'; }
            }
          }
    
          var proxy = data.foto_profil || null;
          setImage('ud_img_profil','ud_link_profil', proxy);
          var proxyBase = '../verification_image.php';
          var ktpUrl = null, selfieUrl = null;
          if (data.has_ktp) ktpUrl = proxyBase + '?user_id=' + encodeURIComponent(data.id) + '&type=ktp';
          if (data.has_selfie) selfieUrl = proxyBase + '?user_id=' + encodeURIComponent(data.id) + '&type=selfie';
          setImage('ud_img_ktp','ud_link_ktp', ktpUrl);
          setImage('ud_img_selfie','ud_link_selfie', selfieUrl);
    
          setEditMode(false);
    
          var deleteBtn = document.getElementById('ud_delete');
          if (deleteBtn){ deleteBtn.onclick = function(){ deleteUser(id, false); }; }
    
          var modal = new bootstrap.Modal(document.getElementById('userDetailModal'));
          modal.show();
          
          // Event listener untuk reset state saat modal ditutup (baik lewat tombol Batal, X, atau ESC)
          document.getElementById('userDetailModal').addEventListener('hidden.bs.modal', function handleModalHidden() {
            // Reset internal edit state setelah modal benar-benar ditutup dari pandangan user
            setEditMode(false);
            // Hapus listener agar tidak merepeat saat modal dibuka lagi
            this.removeEventListener('hidden.bs.modal', handleModalHidden);
          }, { once: true });
          
          if (editMode) setEditMode(true);
        }).catch(e=>{
          showAdminInfoDialog({ title: 'Kesalahan Pengambilan Data', message: 'Terjadi kesalahan saat mengambil data pengguna: ' + (e.message || '') });
        });
    }
    
    function showSuccessNotification(title, message) {
      var modal = document.createElement('div');
      modal.className = 'modal fade';
      modal.id = 'successNotificationModal_' + Date.now();
      modal.tabIndex = -1;
      modal.setAttribute('aria-labelledby', 'successNotificationLabel');
      modal.setAttribute('aria-hidden', 'true');
      modal.style.zIndex = '99999';
      var modalContent = document.createElement('div');
      modalContent.className = 'modal-dialog modal-dialog-centered';
      modalContent.innerHTML = `
        <div class="modal-content" style="border-left: 5px solid #22c55e;">
          <div class="modal-header" style="background-color: #f0fdf4; border-bottom: 1px solid #dcfce7;">
            <div style="display: flex; align-items: center; gap: 10px;">
              <div style="width: 32px; height: 32px; background-color: #22c55e; border-radius: 50%; display: flex; align-items: center; justify-content: center; color: white; font-weight: bold;">✓</div>
              <h5 class="modal-title" style="margin: 0; color: #22c55e; font-weight: 600;">${title}</h5>
            </div>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
          </div>
          <div class="modal-body"><p style="margin: 0; color: #333;">${message}</p></div>
          <div class="modal-footer">
            <button type="button" class="btn btn-success" data-bs-dismiss="modal" onclick="closeDetailModalAndReloadTable()">Oke</button>
          </div>
        </div>
      `;
      modal.appendChild(modalContent);
      document.body.appendChild(modal);
      var bsModal = new bootstrap.Modal(modal, { backdrop: 'static', keyboard: false });
      bsModal.show();
      modal.addEventListener('shown.bs.modal', function() {
        var backdrop = document.querySelector('.modal-backdrop');
        if (backdrop) backdrop.style.zIndex = '99998';
      });
      modal.addEventListener('hidden.bs.modal', function() { modal.remove(); });
    }
    
    function closeDetailModalAndReloadTable() {
      var detailModal = bootstrap.Modal.getInstance(document.getElementById('userDetailModal'));
      if (detailModal) {
        detailModal.hide();
      } else {
        var detailModalEl = document.getElementById('userDetailModal');
        if (detailModalEl) {
          detailModalEl.style.display = 'none';
          detailModalEl.classList.remove('show');
          document.body.classList.remove('modal-open');
          var backdrop = document.querySelector('.modal-backdrop');
          if (backdrop) backdrop.remove();
        }
      }
      setTimeout(function() { location.reload(); }, 500);
    }
    
    function setEditMode(enabled){
      console.log('[TRACE]', performance.now(), 'setEditMode dipanggil dengan enabled =', enabled);
      var body = document.getElementById('userDetailModalBody');
      var view = body.querySelector('.view-mode');
      var form = document.getElementById('ud_edit_form');
      var titleEl = document.getElementById('userDetailModalLabel');
      if (enabled){
        body.classList.add('editing');
        if (view) view.style.display = 'none';
        if (form) form.style.display = 'block';
        var btnEdit = document.getElementById('ud_edit');
        if (btnEdit){ btnEdit.textContent = 'Simpan'; btnEdit.style.display = 'inline-block'; }
        document.getElementById('ud_cancel').style.display = 'inline-block';
        if (titleEl) titleEl.textContent = 'Edit Pengguna';
        var id = document.getElementById('ud_id').textContent;
        if (id) document.getElementById('ud_input_id').value = id;
      } else {
        body.classList.remove('editing');
        if (view) view.style.display = 'block';
        if (form) form.style.display = 'none';
        var btnEdit = document.getElementById('ud_edit');
        if (btnEdit){ btnEdit.textContent = 'Edit'; btnEdit.style.display = 'none'; }
        document.getElementById('ud_cancel').style.display = 'none';
        if (titleEl) titleEl.textContent = 'Detail Pengguna';
      }
    }
    
    function toggleEdit(){
      var body = document.getElementById('userDetailModalBody');
      var isEditing = body.classList.contains('editing');
      if (!isEditing){ setEditMode(true); return; }
      saveUser();
    }
    
    function saveUser(){
      var id = document.getElementById('ud_input_id').value;
      var nama = document.getElementById('ud_input_nama').value.trim();
      var nohp = document.getElementById('ud_input_no').value.trim();
      var alamat = document.getElementById('ud_input_alamat').value.trim();
      var tgl = document.getElementById('ud_input_tgl').value.trim();
      if (!id) { showAdminInfoDialog({ title: 'Validasi Data', message: 'ID pengguna tidak ditemukan.' }); return; }
      if (!nama || !nohp) { showAdminInfoDialog({ title: 'Validasi Data', message: 'Nama dan Nomor HP wajib diisi.' }); return; }

      var fotoKtpInput = document.getElementById('ud_input_foto_ktp');
      var fotoSelfieInput = document.getElementById('ud_input_foto_selfie');
      var hasKtpFile = fotoKtpInput && fotoKtpInput.files && fotoKtpInput.files.length > 0;
      var hasSelfieFile = fotoSelfieInput && fotoSelfieInput.files && fotoSelfieInput.files.length > 0;

      function updateTextFields() {
        var form = new URLSearchParams();
        form.append('id', id);
        form.append('nama_lengkap', nama);
        form.append('no_hp', nohp);
        form.append('alamat_domisili', alamat);
        form.append('tanggal_lahir', tgl);
        return fetch('../../../flutter_api/admin_update_user.php', {method:'POST', body: form});
      }

      function finishSuccess() {
        var detailModal = document.getElementById('userDetailModal');
        if (detailModal) {
          detailModal.style.display = 'none'; detailModal.classList.remove('show');
          document.body.classList.remove('modal-open');
          var backdrop = document.querySelector('.modal-backdrop');
          if (backdrop) backdrop.remove();
        }
        setTimeout(function() { showSuccessNotification('Berhasil', 'Data pengguna berhasil diperbarui.'); }, 300);
      }

      if (hasKtpFile || hasSelfieFile) {
        var photoForm = new FormData();
        photoForm.append('id_pengguna', id);
        if (hasKtpFile) photoForm.append('foto_ktp', fotoKtpInput.files[0]);
        if (hasSelfieFile) photoForm.append('foto_selfie', fotoSelfieInput.files[0]);

        fetch('../../../flutter_api/admin_upload_foto_verifikasi.php', {method:'POST', body: photoForm})
          .then(r=>{ if (!r.ok) throw new Error('HTTP status ' + r.status); return r.json(); })
          .then(function(uploadResp){
            if (!uploadResp.success) {
              showAdminInfoDialog({ title: 'Upload Gagal', message: 'Gagal mengunggah foto: ' + (uploadResp.message || '') });
              return;
            }
            return updateTextFields();
          })
          .then(function(resp){
            if (!resp) return;
            if (!resp.ok) throw new Error('HTTP status ' + resp.status);
            return resp.json();
          })
          .then(function(j){
            if (!j) return;
            if (!j.success) { showAdminInfoDialog({ title: 'Penyimpanan Gagal', message: 'Gagal menyimpan perubahan: ' + (j.message||'') }); return; }
            finishSuccess();
          })
          .catch(function(e){
            if (e && e.message && e.message.indexOf('HTTP status') === 0) {
              showAdminInfoDialog({ title: 'Kesalahan Penyimpanan', message: 'Terjadi kesalahan saat menyimpan data pengguna.' });
            } else {
              showAdminInfoDialog({ title: 'Kesalahan Upload', message: 'Terjadi kesalahan saat mengunggah foto pengguna.' });
            }
          });
      } else {
        updateTextFields()
          .then(r=>{ if (!r.ok) throw new Error('HTTP status ' + r.status); return r.json(); })
          .then(function(j){
            if (!j.success){ showAdminInfoDialog({ title: 'Penyimpanan Gagal', message: 'Gagal menyimpan perubahan: ' + (j.message||'') }); return; }
            finishSuccess();
          })
          .catch(function(){
            showAdminInfoDialog({ title: 'Kesalahan Penyimpanan', message: 'Terjadi kesalahan saat menyimpan data pengguna.' });
          });
      }
    }
    
    function cancelEdit(){
      console.log('[TRACE]', performance.now(), 'cancelEdit() DIPANGGIL — cek apakah tombolnya seharusnya disabled saat ini:', document.getElementById('ud_cancel') ? document.getElementById('ud_cancel').disabled : 'elemen tidak ditemukan');
      // Tutup modal sepenuhnya (menggunakan mekanisme yang sama seperti tombol X)
      var detailModal = bootstrap.Modal.getInstance(document.getElementById('userDetailModal'));
      if (detailModal) {
        detailModal.hide();
      } else {
        // Fallback jika instance tidak ditemukan
        var modalEl = document.getElementById('userDetailModal');
        if (modalEl) {
          modalEl.style.display = 'none';
          modalEl.classList.remove('show');
          document.body.classList.remove('modal-open');
          var backdrop = document.querySelector('.modal-backdrop');
          if (backdrop) backdrop.remove();
        }
      }
    }

    async function resetUserPassword(){
      var userId = document.getElementById('ud_input_id').value;
      var userName = document.getElementById('ud_input_nama').value.trim();
      var userPhone = document.getElementById('ud_input_no').value.trim();
      var resetButton = document.getElementById('ud_reset_password');
      if (!userId) {
        showAdminInfoDialog({ title: 'Reset Password Gagal', message: 'ID pengguna tidak ditemukan.' });
        return;
      }

      var confirmed = await showAdminConfirmationDialog({
        title: 'Konfirmasi Reset Password',
        message: 'Reset password untuk ' + userName + '? Password baru akan otomatis dikirim ke WhatsApp user di nomor ' + userPhone + '. User wajib mengganti password saat login berikutnya.',
        confirmText: 'Ya, Reset Password',
        cancelText: 'Batal',
        confirmButtonClass: 'btn-danger'
      });
      if (!confirmed) {
        return;
      }

      var originalButtonContent = resetButton.innerHTML;
      resetButton.disabled = true;
      resetButton.innerHTML = '<span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>Mereset Password...';

      var form = new URLSearchParams();
      form.append('user_id', userId);
      fetch('reset_password.php', { method: 'POST', body: form })
        .then(async function(response){
          var text = await response.text();
          var result;
          try {
            result = text ? JSON.parse(text) : {};
          } catch (error) {
            throw new Error('Respons server tidak valid.');
          }
          if (!response.ok && !result.message) {
            throw new Error('Server mengembalikan HTTP ' + response.status + '.');
          }
          return result;
        })
        .then(function(result){
          if (result.success) {
            var detailModal = bootstrap.Modal.getInstance(document.getElementById('userDetailModal'));
            if (detailModal) detailModal.hide();
            showAdminInfoDialog({ title: 'Reset Password Berhasil', message: 'Password berhasil direset dan dikirim ke WhatsApp user.' });
          } else {
            showAdminInfoDialog({ title: 'Reset Password Gagal', message: result.message || 'Password gagal direset.' });
          }
        })
        .catch(function(error){
          showAdminInfoDialog({ title: 'Kesalahan Reset Password', message: error.message || 'Terjadi kesalahan saat mereset password.' });
        })
        .finally(function(){
          resetButton.disabled = false;
          resetButton.innerHTML = originalButtonContent;
        });
    }
    </script>
    
    <!-- DATA TABLE JS-->
    <script src="../../../assets/plugins/datatable/js/jquery.dataTables.min.js"></script>
    <script src="../../../assets/plugins/datatable/js/dataTables.bootstrap5.js"></script>
    <script src="../../../assets/plugins/datatable/js/dataTables.buttons.min.js"></script>
    <script src="../../../assets/plugins/datatable/js/buttons.bootstrap5.min.js"></script>
    <script src="../../../assets/plugins/datatable/js/jszip.min.js"></script>
    <script src="../../../assets/plugins/datatable/pdfmake/pdfmake.min.js"></script>
    <script src="../../../assets/plugins/datatable/pdfmake/vfs_fonts.js"></script>
    <script src="../../../assets/plugins/datatable/js/buttons.html5.min.js"></script>
    <script src="../../../assets/plugins/datatable/js/buttons.print.min.js"></script>
    <script src="../../../assets/plugins/datatable/js/buttons.colVis.min.js"></script>
    <script src="../../../assets/plugins/datatable/dataTables.responsive.min.js"></script>
    <script src="../../../assets/plugins/datatable/responsive.bootstrap5.min.js"></script>
    <script src="../../../assets/js/table-data.js"></script>
    
<!-- DataTables not needed for server-rendered users_table -->

    <!-- ── Search: Debounce Search Handler (Preserves Filters & Sort) ──────────── -->
    <script>
    (function(){
      var searchInput = document.getElementById('searchPengguna');
      if (searchInput) {
        var debounceTimer = null;
        searchInput.addEventListener('input', function(){
          clearTimeout(debounceTimer);
          debounceTimer = setTimeout(function(){
            var val = searchInput.value.trim();
            var url = new URL(window.location.href);
            url.searchParams.set('page', '1');
            if (val !== '') {
              url.searchParams.set('search', val);
            } else {
              url.searchParams.delete('search');
            }
            window.location.href = url.toString();
          }, 450);
        });

        // Fokus otomatis di akhir teks jika ada query pencarian
        if (searchInput.value !== '') {
          var len = searchInput.value.length;
          searchInput.focus();
          searchInput.setSelectionRange(len, len);
        }
      }
    })();
    </script>
    
    <script>
      window.addEventListener('DOMContentLoaded', function() {
        setTimeout(function() {
          var alert = document.getElementById('successAlert');
          if (alert) {
            alert.style.transition = 'opacity 0.5s ease';
            alert.style.opacity = '0';
            setTimeout(function() { if (alert.parentNode) alert.parentNode.removeChild(alert); }, 500);
          }
        }, 3000);
      });
    </script>
    
    <!-- User Detail Modal -->
    <div class="modal fade" id="userDetailModal" tabindex="-1" aria-labelledby="userDetailModalLabel" aria-hidden="true">
      <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
          <div class="modal-header">
            <h5 class="modal-title" id="userDetailModalLabel">Detail Pengguna</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
          </div>
          <div id="userDetailModalBody" class="modal-body">
            <dl class="row mb-0 view-mode">
              <dt class="col-sm-4">ID Pengguna</dt><dd class="col-sm-8" id="ud_id"></dd>
              <dt class="col-sm-4">Nomor HP</dt><dd class="col-sm-8" id="ud_no"></dd>
              <dt class="col-sm-4">Nama Pengguna</dt><dd class="col-sm-8" id="ud_nama"></dd>
              <dt class="col-sm-4">Alamat</dt><dd class="col-sm-8" id="ud_alamat"></dd>
              <dt class="col-sm-4">Tanggal Lahir</dt><dd class="col-sm-8" id="ud_tgl"></dd>
              <dt class="col-sm-4">Status</dt><dd class="col-sm-8" id="ud_status"></dd>
              <dt class="col-sm-4">Saldo</dt><dd class="col-sm-8" id="ud_saldo"></dd>
              <dt class="col-sm-4">Waktu Daftar</dt><dd class="col-sm-8" id="ud_created"></dd>
              <dt class="col-sm-4">Foto Profil</dt>
              <dd class="col-sm-8" id="ud_foto_profil">
                <img id="ud_img_profil" src="" alt="Foto Profil" loading="lazy" style="max-width:120px; display:none; cursor:pointer;" onclick="openImageLightbox(this.src, 'Foto Profil')" />
                <a id="ud_link_profil" href="#" data-title="Foto Profil" style="display:none; margin-left:8px;" onclick="event.preventDefault(); openImageLightbox(this.dataset.url||this.href, this.dataset.title||'Foto Profil')">Lihat</a>
                <span id="ud_no_foto_profil" class="text-muted" style="display:inline-block; margin-left:4px;">Belum Upload Foto Profil</span>
              </dd>
              <dt class="col-sm-4">Foto KTP</dt>
              <dd class="col-sm-8" id="ud_foto_ktp">
                <img id="ud_img_ktp" src="" alt="Foto KTP" loading="lazy" style="max-width:240px; display:none; cursor:pointer;" onclick="openImageLightbox(this.src, 'Foto KTP')" />
                <a id="ud_link_ktp" href="#" data-title="Foto KTP" style="display:none; margin-left:8px;" onclick="event.preventDefault(); openImageLightbox(this.dataset.url||this.href, this.dataset.title||'Foto KTP')">Lihat</a>
              </dd>
              <dt class="col-sm-4">Foto Selfie</dt>
              <dd class="col-sm-8" id="ud_foto_selfie">
                <img id="ud_img_selfie" src="" alt="Foto Selfie" loading="lazy" style="max-width:240px; display:none; cursor:pointer;" onclick="openImageLightbox(this.src, 'Foto Selfie')" />
                <a id="ud_link_selfie" href="#" data-title="Foto Selfie" style="display:none; margin-left:8px;" onclick="event.preventDefault(); openImageLightbox(this.dataset.url||this.href, this.dataset.title||'Foto Selfie')">Lihat</a>
              </dd>
            </dl>
            <!-- Edit form -->
            <form id="ud_edit_form" style="display:none; margin-top:10px;">
              <input type="hidden" id="ud_input_id" name="id">
              <div class="mb-2">
                <label class="form-label">Nama Pengguna</label>
                <input class="form-control" id="ud_input_nama" name="nama_lengkap" required>
              </div>
              <div class="mb-2">
                <label class="form-label">Nomor HP</label>
                <input class="form-control" id="ud_input_no" name="no_hp" required>
              </div>
              <div class="mb-2">
                <label class="form-label">Alamat</label>
                <input class="form-control" id="ud_input_alamat" name="alamat_domisili">
              </div>
              <div class="mb-2">
                <label class="form-label">Tanggal Lahir</label>
                <input type="date" class="form-control" id="ud_input_tgl" name="tanggal_lahir">
              </div>
              <div class="mb-2">
                <label class="form-label">Status Akun</label>
                <input class="form-control" id="ud_input_status_display" readonly style="background-color: #f3f4f6; cursor: not-allowed;">
                <input type="hidden" id="ud_input_status" name="status_akun" value="">
                <div class="form-text">Status akun hanya dapat diubah melalui menu Pengajuan Aktivasi.</div>
              </div>
              <div class="mb-2" id="ud_input_foto_ktp_wrapper" style="display:none;">
                <label class="form-label">Foto KTP</label>
                <input type="file" accept="image/*" class="form-control" id="ud_input_foto_ktp" name="foto_ktp">
              </div>
              <div class="mb-2" id="ud_input_foto_selfie_wrapper" style="display:none;">
                <label class="form-label">Foto Selfie</label>
                <input type="file" accept="image/*" class="form-control" id="ud_input_foto_selfie" name="foto_selfie">
              </div>
              <hr>
              <div class="mb-0">
                <label class="form-label small text-muted">Keamanan Akun</label>
                <button type="button" id="ud_reset_password" class="btn btn-outline-danger w-100" onclick="resetUserPassword()">
                  &#128273; Reset Password User
                </button>
              </div>
            </form>
          </div>
          <div class="modal-footer">
            <button type="button" id="ud_edit" class="btn btn-primary" style="display:none;" onclick="toggleEdit()">Simpan</button>
            <button type="button" id="ud_cancel" class="btn btn-secondary" style="display:none;" onclick="cancelEdit()">Batal</button>
          </div>
        </div>
      </div>
    </div>
    
    <!-- Image Preview Modal -->
    <div class="modal fade" id="imagePreviewModal" tabindex="-1" aria-hidden="true">
      <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
          <div class="modal-body text-center">
            <h5 id="imgPreviewTitle" style="margin-bottom:8px;"></h5>
            <img id="imgPreview" src="" style="max-width:100%; height:auto;" alt="Preview" />
          </div>
          <div class="modal-footer">
            <a id="imgPreviewLink" href="#" target="_blank" class="btn btn-light">Buka di tab baru</a>
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
          </div>
        </div>
      </div>
    </div>
    
    
    
    <script>
    (function(){
      var floatingMenu;
      var activeButton;
    
      function createFloatingMenu() {
        floatingMenu = document.createElement('div');
        floatingMenu.id = 'floatingActionMenu';
        floatingMenu.className = 'floating-action-menu';
        floatingMenu.innerHTML = '<div role="menu"></div>';
        document.body.appendChild(floatingMenu);
        floatingMenu.addEventListener('click', function(event) {
          event.stopPropagation();
          var target = event.target.closest('.floating-action-menu-item');
          if (!target) return;
          event.preventDefault();
          var action = target.dataset.action;
          var id = target.dataset.id;
          hideFloatingMenu();
          handleMenuAction(action, id);
        });
      }
    
      function handleMenuAction(action, id) {
        if (!id) return;
        if (action === 'detail') {
          window.location.href = 'detail_pengguna.php?id=' + encodeURIComponent(id);
          return;
        }
        if (action === 'edit') {
          window.location.href = 'detail_pengguna.php?id=' + encodeURIComponent(id) + '&edit=1';
          return;
        }
        if (action === 'approve')   return approveUser(id);
        if (action === 'reject')    return rejectUser(id);
        if (action === 'suspend')   return suspendUser(id);
        if (action === 'unsuspend') return unsuspendUser(id);
        if (action === 'delete')    return deleteUser(id, false);
      }
    
      function addMenuItem(menu, label, action, id, iconClass, extraClass) {
        var item = document.createElement('button');
        item.type = 'button';
        item.className = 'floating-action-menu-item' + (extraClass ? ' ' + extraClass : '');
        item.innerHTML = (iconClass ? '<i class="' + iconClass + '" style="font-size:14px; width:16px; opacity:0.85;"></i> ' : '') + '<span>' + label + '</span>';
        item.dataset.action = action;
        item.dataset.id = id;
        menu.appendChild(item);
      }
    
      function positionFloatingMenu(button) {
        if (!floatingMenu) return;
        var rect = button.getBoundingClientRect();
        var menu = floatingMenu;
        var viewportWidth = window.innerWidth;
        var viewportHeight = window.innerHeight;
        menu.style.left = '0px'; menu.style.top = '0px';
        menu.style.display = 'block'; menu.style.visibility = 'hidden';
        menu.classList.add('show');
        var menuWidth = menu.offsetWidth; var menuHeight = menu.offsetHeight;
        menu.classList.remove('show'); menu.style.visibility = '';
        var left = rect.left + window.scrollX;
        if (left + menuWidth > window.scrollX + viewportWidth - 10) left = Math.max(window.scrollX + 10, window.scrollX + viewportWidth - menuWidth - 10);
        if (left < window.scrollX + 10) left = window.scrollX + 10;
        var showAbove = rect.top > viewportHeight / 2;
        var top = showAbove ? rect.top + window.scrollY - menuHeight - 6 : rect.bottom + window.scrollY + 6;
        if (showAbove && top < window.scrollY + 10) top = rect.bottom + window.scrollY + 6;
        if (!showAbove && top + menuHeight > window.scrollY + viewportHeight - 10) top = rect.top + window.scrollY - menuHeight - 6;
        menu.style.left = left + 'px'; menu.style.top = top + 'px';
        menu.classList.add('show');
      }
    
      function showFloatingMenu(button) {
        if (!floatingMenu) createFloatingMenu();
        var id = button.dataset.userId;
        var canApprove  = button.dataset.canApprove === '1';
        var canReject   = button.dataset.canReject === '1';
        var isSuspended = button.dataset.isSuspended === '1';
    
        var menu = floatingMenu.querySelector('[role="menu"]');
        menu.innerHTML = '';
        addMenuItem(menu, 'Lihat Profil', 'detail', id, 'fe fe-user');
        addMenuItem(menu, 'Edit Data Anggota', 'edit', id, 'fe fe-edit-2');

        if (isSuspended) {
          addMenuItem(menu, 'Aktifkan Kembali', 'unsuspend', id, 'fe fe-check-circle', 'success');
        } else {
          addMenuItem(menu, 'Tangguhkan Akun', 'suspend', id, 'fe fe-slash', 'warning');
        }

        var divider = document.createElement('div');
        divider.style.cssText = 'height:1px; background:#F2F4F7; margin:5px 0;';
        menu.appendChild(divider);

        addMenuItem(menu, 'Hapus Akun', 'delete', id, 'fe fe-trash-2', 'danger');
        activeButton = button;
        positionFloatingMenu(button);
      }
    
      function hideFloatingMenu() {
        if (floatingMenu) { floatingMenu.classList.remove('show'); floatingMenu.style.display = 'none'; }
        activeButton = null;
      }
      document.addEventListener('DOMContentLoaded', function() {
        document.body.addEventListener('click', function(event) {
          var button = event.target.closest('.action-menu-button');
          if (button) {
            event.preventDefault(); event.stopPropagation();
            if (activeButton === button && floatingMenu && floatingMenu.classList.contains('show')) { hideFloatingMenu(); return; }
            showFloatingMenu(button);
            return;
          }
          if (floatingMenu && !event.target.closest('#floatingActionMenu')) hideFloatingMenu();
        });
        window.addEventListener('scroll', function() {
          if (floatingMenu && floatingMenu.classList.contains('show')) hideFloatingMenu();
        }, true);
      });
    })();
    </script>
