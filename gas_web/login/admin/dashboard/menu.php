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
      class="offcanvas-body d-md-flex flex-column p-0 pt-lg-3 overflow-y-auto" role="navigation" aria-label="Admin sidebar">
      <?php
      if (session_status() === PHP_SESSION_NONE) session_start();
      $request_path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
      $request_path = trim($request_path, "/");
      $parts = explode('/', $request_path);
      $current = end($parts);
      $current_path = $request_path;

      $akses = $_SESSION['akses'] ?? '';
      $show_petugas = false;
      $has_transaksi = false;
      $displayName = $displayRoleName ?? ((($akses ?? '') === 'petugas') ? 'Petugas GAS' : 'Admin GAS');
      $avatarSrc = '/gas_web/assets/images/logo_gusti.png';
      if (isset($con)) {
          try {
              $res = $con->query("SELECT COUNT(*) AS total FROM user WHERE hak_akses='admin'");
              $row = $res ? $res->fetch_assoc() : null;
              if ($row && intval($row['total']) > 1) $show_petugas = true;

              $res2 = $con->query("SHOW TABLES LIKE 'transaksi'");
              if ($res2 && $res2->num_rows > 0) $has_transaksi = true;
          } catch (Throwable $e) {
          }
      }
      ?>

      <div class="sidebar-user d-flex align-items-center p-3">
        <img src="<?php echo htmlspecialchars($avatarSrc); ?>" alt="Avatar" class="rounded-circle me-2" width="44" height="44" />
        <div class="sidebar-user-info">
          <div class="fw-semibold"><?php echo htmlspecialchars($displayName); ?></div>
        </div>
      </div>

      <hr class="my-2" />

      <ul class="nav flex-column">

        <li class="nav-item">
          <?php $active = (strpos($_SERVER['REQUEST_URI'], '/admin/dashboard') !== false && strpos($_SERVER['REQUEST_URI'], '/admin/dashboard/') !== false || strpos($_SERVER['REQUEST_URI'], '/admin/dashboard/index') !== false || (strpos($_SERVER['REQUEST_URI'], '/admin') !== false && preg_match('/\/admin\/?$/', $_SERVER['REQUEST_URI']))) ? 'active' : ''; ?>
          <a class="nav-link d-flex align-items-center gap-2 <?php echo $active; ?>" aria-current="page" href="../dashboard/">
            <i class="fe fe-home"></i>
            Dashboard
          </a>
        </li>

        <li class="nav-category mt-3">Pengguna</li>

        <li class="nav-item">
          <?php $active = (strpos($_SERVER['REQUEST_URI'], '/admin/approval/approval_users') !== false || strpos($_SERVER['REQUEST_URI'], '/admin/approval/tambah_pengguna') !== false || strpos($_SERVER['REQUEST_URI'], '/admin/approval/detail_pengguna') !== false) ? 'active' : ''; ?>
          <a class="nav-link d-flex align-items-center gap-2 <?php echo $active; ?>" href="../approval/approval_users.php" data-active-on-current="approval_users.php,tambah_pengguna.php">
            <i class="fe fe-users"></i>
            Semua Pengguna
          </a>
        </li>

        <li class="nav-item">
          <?php $active = (strpos($_SERVER['REQUEST_URI'], '/admin/rekap') !== false) ? 'active' : ''; ?>
          <a class="nav-link d-flex align-items-center gap-2 <?php echo $active; ?>" href="../rekap/">
            <i class="fe fe-user-check"></i>
            Pengajuan Aktivasi
          </a>
        </li>

        <li class="nav-category mt-3">Tabungan</li>

        <li class="nav-item">
          <?php $active = (strpos($_SERVER['REQUEST_URI'], '/admin/masuk') !== false && strpos($_SERVER['REQUEST_URI'], '/admin/keluar') === false) ? 'active' : ''; ?>
          <a class="nav-link d-flex align-items-center gap-2 <?php echo $active; ?>" href="../masuk/">
            <i class="zmdi zmdi-money"></i>
            Setoran Tabungan
          </a>
        </li>

        <li class="nav-item">
          <?php $active = (strpos($_SERVER['REQUEST_URI'], '/admin/keluar') !== false) ? 'active' : ''; ?>
          <a class="nav-link d-flex align-items-center gap-2 <?php echo $active; ?>" href="../keluar/">
            <i class="zmdi zmdi-money-off"></i>
            Pencairan Tabungan
          </a>
        </li>

        <li class="nav-item">
          <?php $active = (strpos($_SERVER['REQUEST_URI'], '/admin/rekap_tabungan') !== false) ? 'active' : ''; ?>
          <a class="nav-link d-flex align-items-center gap-2 <?php echo $active; ?>" href="../rekap_tabungan/">
            <i class="fa fa-table-list"></i>
            Rekap Tabungan
          </a>
        </li>

        <li class="nav-item">
          <?php $active = (strpos($_SERVER['REQUEST_URI'], '/admin/simpanan_pokok') !== false) ? 'active' : ''; ?>
          <a class="nav-link d-flex align-items-center gap-2 <?php echo $active; ?>" href="../simpanan_pokok/">
            <i class="zmdi zmdi-assignment-check"></i>
            Persetujuan Simpanan Pokok
          </a>
        </li>

        <li class="nav-item">
          <?php $active = (strpos($_SERVER['REQUEST_URI'], '/admin/simpanan_wajib') !== false) ? 'active' : ''; ?>
          <a class="nav-link d-flex align-items-center gap-2 <?php echo $active; ?>" href="../simpanan_wajib/">
            <i class="zmdi zmdi-calendar-note"></i>
            Monitoring Simpanan Wajib
          </a>
        </li>

<li class="nav-category mt-3">Pinjaman</li>
<li class="nav-item">
  <a class="nav-link d-flex align-items-center gap-2" href="../approval/?mode=approval">
    <i class="fe fe-check-circle"></i>
    Persetujuan Pinjaman
  </a>
</li>
<li class="nav-item">
  <a class="nav-link d-flex align-items-center gap-2" href="../approval/?mode=pembayaran">
    <i class="zmdi zmdi-money"></i>
    Pembayaran Pinjaman
  </a>
</li>
<li class="nav-item">
  <a class="nav-link d-flex align-items-center gap-2" href="../tracking_pembayaran/">
    <i class="zmdi zmdi-money"></i>
    Tracking Pembayaran Pinjaman
  </a>
</li>

<li class="nav-category mt-3">Keuangan</li>

        <li class="nav-item">
          <?php $active = (strpos($_SERVER['REQUEST_URI'], '/admin/transfer') !== false) ? 'active' : ''; ?>
          <a class="nav-link d-flex align-items-center gap-2 <?php echo $active; ?>" href="../transfer/">
            <i class="zmdi zmdi-money-box"></i>
            Rekap Transfer
          </a>
        </li>
        
        <li class="nav-category mt-3">Notifikasi</li>

        <li class="nav-item">
          <?php $active = (strpos($_SERVER['REQUEST_URI'], '/admin/notifikasi') !== false) ? 'active' : ''; ?>
          <a class="nav-link d-flex align-items-center gap-2 <?php echo $active; ?>" href="../notifikasi/">
            <i class="fe fe-bell"></i>
            Notifikasi Sistem
          </a>
        </li>

        <li class="nav-category mt-3">Konten</li>

        <li class="nav-item">
          <?php $active = (strpos($_SERVER['REQUEST_URI'], '/admin/banners') !== false) ? 'active' : ''; ?>
          <a class="nav-link d-flex align-items-center gap-2 <?php echo $active; ?>" href="../banners/">
            <i class="fe fe-image"></i>
            Kelola Slider
          </a>
        </li>

        <li class="nav-item">
          <?php $active = (strpos($_SERVER['REQUEST_URI'], '/admin/promos') !== false) ? 'active' : ''; ?>
          <a class="nav-link d-flex align-items-center gap-2 <?php echo $active; ?>" href="../promos/">
            <i class="fe fe-tag"></i>
            Promo & Penawaran
          </a>
        </li>

        <li class="nav-category mt-3">Pengaturan</li>

        <?php if ($akses === 'admin'): ?>
        <li class="nav-item">
          <?php $active = (strpos($_SERVER['REQUEST_URI'], '/admin/pengaturan') !== false) ? 'active' : ''; ?>
          <a class="nav-link d-flex align-items-center gap-2 <?php echo $active; ?>" href="../pengaturan/sekolah">
            <i class="fe fe-settings"></i>
            Pengaturan Profil
          </a>
        </li>
        <?php endif; ?>

      </ul>
    </div>
  </div>
</div>

<!-- ===== BROWSER NOTIFICATION + BADGE COUNTER SYSTEM ===== -->
<style>
  #notif-permission-banner {
    position: fixed;
    bottom: 20px;
    right: 20px;
    background: #1e1e2e;
    color: #fff;
    padding: 14px 18px;
    border-radius: 12px;
    box-shadow: 0 4px 20px rgba(0,0,0,0.3);
    z-index: 9999;
    max-width: 320px;
    font-size: 0.88rem;
    display: flex;
    flex-direction: column;
    gap: 10px;
  }
  #notif-permission-banner .notif-title {
    font-weight: 700;
    font-size: 0.95rem;
    display: flex;
    align-items: center;
    gap: 8px;
  }
  #notif-permission-banner .notif-actions {
    display: flex;
    gap: 8px;
  }
  #notif-permission-banner button {
    flex: 1;
    padding: 6px 10px;
    border: none;
    border-radius: 8px;
    cursor: pointer;
    font-size: 0.82rem;
    font-weight: 600;
  }
  #btn-allow-notif { background: #ff6b00; color: #fff; }
  #btn-deny-notif  { background: #444; color: #ccc; }
</style>

<!-- Banner minta izin notifikasi -->
<div id="notif-permission-banner" style="display:none;">
  <div class="notif-title">🔔 Aktifkan Notifikasi</div>
  <div>Izinkan notifikasi browser agar admin langsung tahu saat ada transaksi baru masuk.</div>
  <div class="notif-actions">
    <button id="btn-allow-notif">Izinkan</button>
    <button id="btn-deny-notif">Nanti Saja</button>
  </div>
</div>

<script>
(function() {
  // =============================================
  // KONFIGURASI
  // =============================================
  var POLL_INTERVAL    = 30000; // cek setiap 30 detik
  var API_URL          = '/gas_web/login/admin/dashboard/get_pending_count.php';
  var lastSetoranCount = -1;   // -1 = belum pernah cek (jangan notif saat pertama load)
  var lastPencairanCount = -1;

  // =============================================
  // BADGE UPDATER
  // =============================================
  function updateBadge(id, count) {
    var el = document.getElementById(id);
    if (!el) return;
    if (count > 0) {
      el.textContent = count > 99 ? '99+' : count;
      el.style.display = 'inline-block';
    } else {
      el.style.display = 'none';
    }
  }

  // =============================================
  // BROWSER NOTIFICATION
  // =============================================
  function sendBrowserNotif(title, body, url) {
    if (!('Notification' in window)) return;
    if (Notification.permission !== 'granted') return;
    var notif = new Notification(title, {
      body: body,
      icon: '/gas_web/assets/images/logo_gusti.png',
      badge: '/gas_web/assets/images/logo_gusti.png',
      tag: 'admin-gas-notif',
      requireInteraction: true
    });
    notif.onclick = function() {
      window.focus();
      if (url) window.location.href = url;
      notif.close();
    };
  }

  // =============================================
  // POLLING API
  // =============================================
  function checkPending() {
    fetch(API_URL, { method: 'GET', credentials: 'same-origin' })
      .then(function(r) { return r.json(); })
      .then(function(data) {
        if (!data.success) return;

        var newSetoran   = parseInt(data.pending_setoran)   || 0;
        var newPencairan = parseInt(data.pending_pencairan) || 0;

        // Update badge
        updateBadge('badge-setoran',   newSetoran);
        updateBadge('badge-pencairan', newPencairan);

        // Kirim notifikasi hanya kalau ada penambahan (bukan pertama kali load)
        if (lastSetoranCount !== -1 && newSetoran > lastSetoranCount) {
          var tambah = newSetoran - lastSetoranCount;
          sendBrowserNotif(
            '💰 Setoran Tabungan Baru!',
            'Ada ' + tambah + ' pengajuan setoran tabungan baru yang menunggu persetujuan.',
            '/gas_web/login/admin/masuk/'
          );
        }

        if (lastPencairanCount !== -1 && newPencairan > lastPencairanCount) {
          var tambah2 = newPencairan - lastPencairanCount;
          sendBrowserNotif(
            '💸 Pencairan Tabungan Baru!',
            'Ada ' + tambah2 + ' pengajuan pencairan tabungan baru yang menunggu persetujuan.',
            '/gas_web/login/admin/keluar/'
          );
        }

        lastSetoranCount   = newSetoran;
        lastPencairanCount = newPencairan;
      })
      .catch(function(err) {
        console.warn('[GAS] Polling error:', err);
      });
  }

  // =============================================
  // MINTA IZIN NOTIFIKASI
  // =============================================
  function requestNotifPermission() {
    Notification.requestPermission().then(function(perm) {
      document.getElementById('notif-permission-banner').style.display = 'none';
      if (perm === 'granted') {
        console.log('[GAS] Notifikasi browser diizinkan.');
      }
    });
  }

  function showPermissionBanner() {
    var banner = document.getElementById('notif-permission-banner');
    if (banner) banner.style.display = 'flex';
  }

  // =============================================
  // INIT
  // =============================================
  document.addEventListener('DOMContentLoaded', function() {

    // Tombol banner
    var btnAllow = document.getElementById('btn-allow-notif');
    var btnDeny  = document.getElementById('btn-deny-notif');
    if (btnAllow) btnAllow.addEventListener('click', requestNotifPermission);
    if (btnDeny)  btnDeny.addEventListener('click', function() {
      document.getElementById('notif-permission-banner').style.display = 'none';
      localStorage.setItem('gas_notif_denied', '1');
    });

    // Cek permission notifikasi browser
    if ('Notification' in window) {
      if (Notification.permission === 'default') {
        // Tampilkan banner kalau belum pernah deny manual
        if (!localStorage.getItem('gas_notif_denied')) {
          setTimeout(showPermissionBanner, 2000);
        }
      }
    }

    // Langsung cek pertama kali (untuk update badge, tapi tidak kirim notif)
    checkPending();

    // Polling setiap 30 detik
    setInterval(checkPending, POLL_INTERVAL);
  });

})();
</script>
<!-- ===== END NOTIFICATION SYSTEM ===== -->