
<div
  class="sidebar border border-right col-md-3 col-lg-2 p-0 bg-body-tertiary">
  <div
    class="offcanvas-lg offcanvas-end bg-body-tertiary"
    tabindex="-1"
    id="sidebarMenu"
    aria-labelledby="sidebarMenuLabel">
    <div class="offcanvas-header">
      <button
        type="button"
        class="btn-close"
        data-bs-dismiss="offcanvas"
        data-bs-target="#sidebarMenu"
        aria-label="Close"></button>
    </div>
    <div
      class="offcanvas-body d-md-flex flex-column p-0 pt-lg-3 overflow-y-auto"
      role="navigation"
      aria-label="Petugas sidebar">
      <?php
      if (session_status() === PHP_SESSION_NONE) session_start();
      $requestUri = $_SERVER['REQUEST_URI'] ?? '';
      ?>

      <ul class="nav flex-column">

        <li class="nav-item">
          <?php $active = (strpos($requestUri, '/petugas/dashboard') !== false && (strpos($requestUri, '/petugas/dashboard/') !== false || strpos($requestUri, '/petugas/dashboard/index') !== false || preg_match('/\/petugas\/?$/', $requestUri))) ? 'active' : ''; ?>
          <a class="nav-link d-flex align-items-center gap-2 <?php echo $active; ?>" aria-current="page" href="../dashboard/">
            <i class="fe fe-home"></i>
            Dashboard
          </a>
        </li>

        <li class="nav-category mt-3">Pengguna</li>

        <li class="nav-item">
          <?php $active = (strpos($requestUri, '/petugas/approval') !== false) ? 'active' : ''; ?>
          <a class="nav-link d-flex align-items-center gap-2 <?php echo $active; ?>" href="../approval/">
            <i class="fe fe-user-check"></i>
            Pengajuan Aktivasi
          </a>
        </li>

        <li class="nav-category mt-3">Tabungan</li>

        <li class="nav-item">
          <?php $active = (strpos($requestUri, '/petugas/masuk') !== false) ? 'active' : ''; ?>
          <a class="nav-link d-flex align-items-center gap-2 <?php echo $active; ?>" href="../masuk/">
            <i class="fe fe-arrow-down-circle"></i>
            Tabungan Masuk
          </a>
        </li>

        <li class="nav-item">
          <?php $active = (strpos($requestUri, '/petugas/keluar') !== false) ? 'active' : ''; ?>
          <a class="nav-link d-flex align-items-center gap-2 <?php echo $active; ?>" href="../keluar/">
            <i class="fe fe-arrow-up-circle"></i>
            Pencairan Tabungan
          </a>
        </li>

        <li class="nav-category mt-3">Anggota</li>

        <li class="nav-item">
          <?php $active = (strpos($requestUri, '/petugas/siswa') !== false && strpos($requestUri, '/petugas/siswa/saldo') === false) ? 'active' : ''; ?>
          <a class="nav-link d-flex align-items-center gap-2 <?php echo $active; ?>" href="../siswa/">
            <i class="fe fe-users"></i>
            Data Anggota
          </a>
        </li>

        <li class="nav-item">
          <?php $active = (strpos($requestUri, '/petugas/siswa/saldo') !== false) ? 'active' : ''; ?>
          <a class="nav-link d-flex align-items-center gap-2 <?php echo $active; ?>" href="../siswa/saldo">
            <i class="fe fe-dollar-sign"></i>
            Check Saldo Anggota
          </a>
        </li>

        <li class="nav-category mt-3">Laporan</li>

        <li class="nav-item">
          <?php $active = (strpos($requestUri, '/petugas/rekap') !== false) ? 'active' : ''; ?>
          <a class="nav-link d-flex align-items-center gap-2 <?php echo $active; ?>" href="../rekap/">
            <i class="fe fe-database"></i>
            Rekap Transaksi
          </a>
        </li>

        <li class="nav-category mt-3">Pengaturan</li>

        <li class="nav-item">
          <?php $active = (strpos($requestUri, '/petugas/pengaturan') !== false) ? 'active' : ''; ?>
          <a class="nav-link d-flex align-items-center gap-2 <?php echo $active; ?>" href="../pengaturan/">
            <i class="fe fe-settings"></i>
            Pengaturan Profil
          </a>
        </li>

      </ul>
    </div>
  </div>
</div>