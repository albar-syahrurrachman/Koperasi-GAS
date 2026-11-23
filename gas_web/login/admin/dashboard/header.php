<?php ?>
<style>
  /* Header Dropdown Specific Polish */
  .notif-item-row {
    display: flex !important;
    flex-direction: row !important;
    align-items: center !important;
    justify-content: space-between !important;
    padding: 10px 14px !important;
    text-decoration: none !important;
    border-bottom: 1px solid #F2F4F7 !important;
    transition: background-color 0.15s ease !important;
  }
  .notif-item-row:hover {
    background-color: #F8FAFC !important;
  }
  .notif-item-row:last-child {
    border-bottom: none !important;
  }
</style>

<nav class="navbar navbar-expand-lg border-bottom" style="background:#FFFFFF !important; border-bottom:1px solid #E2E8F0 !important; box-shadow:0 1px 3px rgba(0,0,0,0.04) !important; position:fixed; top:0; left:0; right:0; z-index:1050; min-height:70px; height:70px; padding:0 24px;">
  <div class="container-fluid px-0">
    <!-- Static Logo (No click/refresh, standard cursor) -->
    <div class="navbar-brand d-flex align-items-center py-0" style="margin-right:24px; cursor:default; user-select:none;">
      <img src="../../../assets/brand/logo.png" alt="logo" style="height:48px; width:auto; display:block; background:transparent; pointer-events:none;">
    </div>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarTop" aria-controls="navbarTop" aria-expanded="false" aria-label="Toggle navigation" style="border-color:#E2E8F0;">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="navbarTop">
      <ul class="navbar-nav ms-auto align-items-center gap-3">

        <!-- ===== NOTIFIKASI BELL (PRO FINTECH DROPDOWN) ===== -->
        <li class="nav-item dropdown">
          <a class="nav-link p-2 d-flex align-items-center justify-content-center" href="#" id="notifDropdown" role="button"
             data-bs-toggle="dropdown" aria-expanded="false" title="Notifikasi"
             style="width:40px; height:40px; border-radius:10px; background:#F8FAFC; border:1px solid #E2E8F0; transition:all 0.2s ease;">
            <span style="position:relative; display:inline-flex; align-items:center; justify-content:center;">
              <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="#475569" viewBox="0 0 24 24">
                <path d="M12 22c1.1 0 2-.9 2-2h-4c0 1.1.9 2 2 2zm6-6V11c0-3.07-1.63-5.64-4.5-6.32V4c0-.83-.67-1.5-1.5-1.5s-1.5.67-1.5 1.5v.68C7.64 5.36 6 7.92 6 11v5l-2 2v1h16v-1l-2-2z"/>
              </svg>
              <span id="notif-badge"
                    style="position:absolute; top:-4px; right:-4px; width:10px; height:10px; background:#EF4444; border-radius:50%; display:none; border:2px solid #FFFFFF;"></span>
            </span>
          </a>
          <div class="dropdown-menu dropdown-menu-end shadow-lg p-0"
               aria-labelledby="notifDropdown" 
               style="width:350px; border-radius:14px; border:1px solid #EAECF0; box-shadow:0 12px 32px -4px rgba(16,24,40,0.12), 0 4px 8px -2px rgba(16,24,40,0.04); margin-top:10px; overflow:hidden;">
            
            <!-- Header Notifikasi -->
            <div class="d-flex justify-content-between align-items-center px-3 py-2.5"
                 style="background:#FFFFFF; border-bottom:1px solid #EAECF0;">
              <div class="d-flex align-items-center gap-2">
                <span style="font-weight:700; font-size:13.5px; color:#101828;">Notifikasi Masuk</span>
                <span id="notif-total-badge" class="badge" style="background:#FEF3F2; color:#B42318; border:1px solid #FECDCA; font-weight:600; font-size:11px; padding:2px 7px; border-radius:10px;">0 pending</span>
              </div>
              <span style="font-size:11.5px; color:#667085; font-weight:500;">Perlu Tindakan</span>
            </div>

            <!-- Tombol Aktifkan Suara Notifikasi -->
            <div id="notif-sound-btn-wrap">
              <button onclick="activateNotifSound()"
                      class="btn btn-sm w-100 rounded-0 py-2 text-start px-3 d-flex align-items-center gap-2"
                      style="font-size:0.78rem; font-weight:600; border:none; border-bottom:1px solid #FEE4A6; background:#FFF9EB; color:#B54708;">
                <span>🔔</span> Klik untuk aktifkan suara notifikasi
              </button>
            </div>

            <!-- List Notifikasi Scrollable -->
            <div id="notif-list" style="max-height:300px; overflow-y:auto;">
              <div class="text-muted text-center py-4" style="font-size:13px;">Memuat notifikasi...</div>
            </div>

            <!-- Footer Notifikasi -->
            <div class="p-2 text-center" style="background:#F9FAFB; border-top:1px solid #EAECF0;">
              <a class="text-decoration-none d-block py-1"
                 style="font-size:12.5px; font-weight:600; color:#FF5F0A;"
                 href="/gas_web/login/admin/dashboard/">Lihat Semua Aktivitas &rarr;</a>
            </div>
          </div>
        </li>
        <!-- ===== END NOTIFIKASI ===== -->

        <!-- ===== USER PROFILE DROPDOWN ===== -->
        <li class="nav-item dropdown">
          <a class="nav-link dropdown-toggle d-flex align-items-center gap-2 p-1 pe-3" href="#"
             id="userDropdown" role="button" data-bs-toggle="dropdown"
             aria-expanded="false" style="cursor:pointer; border-radius:30px; background:#F8FAFC; border:1px solid #E2E8F0;">
            <span class="rounded-circle d-inline-flex justify-content-center align-items-center"
                  style="width:34px; height:34px; font-weight:700; font-size:14px; background:#FFF0E6; color:#FF5F0A; border:1.5px solid rgba(255,95,10,0.2);">
              <?php echo strtoupper(substr($nama ?? 'A', 0, 1)); ?>
            </span>
            <span class="d-none d-md-inline" style="font-weight:600; font-size:13.5px; color:#1E293B;">
              <?php echo htmlspecialchars($displayRoleName ?? 'Admin GAS', ENT_QUOTES, 'UTF-8'); ?>
            </span>
          </a>
          <div class="dropdown-menu dropdown-menu-end shadow-lg p-2" aria-labelledby="userDropdown" 
               style="min-width:250px; border-radius:12px; border:1px solid #EAECF0; box-shadow:0 10px 25px -5px rgba(16,24,40,0.1), 0 4px 6px -2px rgba(16,24,40,0.05); margin-top:8px;">
            
            <!-- User Identity Header -->
            <div class="px-3 py-2.5 border-bottom mb-1" style="border-color:#F2F4F7 !important; background:#F8FAFC; border-radius:8px;">
              <div style="display:flex !important; align-items:center !important;">
                <div style="width:36px; height:36px; border-radius:50%; background:#FFF0E6; color:#FF5F0A; font-weight:700; font-size:14px; display:flex; align-items:center; justify-content:center; border:1.5px solid rgba(255,95,10,0.25); flex-shrink:0;">
                  <?php echo strtoupper(substr($nama ?? 'A', 0, 1)); ?>
                </div>
                <div style="margin-left:14px; min-width:0; overflow:hidden;">
                  <div style="font-weight:700; font-size:13.5px; color:#101828; white-space:nowrap; text-overflow:ellipsis; overflow:hidden; line-height:1.3;">
                    <?php echo htmlspecialchars($nama ?? 'Admin GAS', ENT_QUOTES, 'UTF-8'); ?>
                  </div>
                  <div style="display:flex !important; align-items:center !important; gap:6px !important; font-size:11.5px; color:#667085; margin-top:3px;">
                    <span style="width:7px; height:7px; border-radius:50%; background:#12B76A; display:inline-block; flex-shrink:0;"></span>
                    <span style="white-space:nowrap; text-overflow:ellipsis; overflow:hidden;"><?php echo htmlspecialchars($displayRoleName ?? 'Administrator', ENT_QUOTES, 'UTF-8'); ?></span>
                  </div>
                </div>
              </div>
            </div>

            <!-- Links -->
            <a class="dropdown-item d-flex align-items-center py-2 px-3 rounded-2" href="../pengaturan/sekolah" style="font-size:13px; font-weight:500; color:#344054; gap:10px;">
              <i class="fe fe-sliders" style="font-size:14px; color:#667085;"></i> Pengaturan Profil
            </a>
            <div class="dropdown-divider my-1" style="border-color:#F2F4F7;"></div>
            <a class="dropdown-item d-flex align-items-center py-2 px-3 rounded-2 text-danger" href="../dashboard/logout" style="font-size:13px; font-weight:600; gap:10px;">
              <i class="fe fe-log-out" style="font-size:14px;"></i> Keluar dari Sistem
            </a>
          </div>
        </li>

      </ul>
    </div>
  </div>
</nav>

<!-- Audio notifikasi -->
<audio id="notif-audio" src="/gas_web/assets/sounds/notif_admin.mp3" preload="auto"></audio>

<script>
(function () {
  let _audioUnlocked = false;

  function getPrevTotal() {
    return parseInt(localStorage.getItem('notif_prev_total') ?? '-1');
  }

  function setPrevTotal(val) {
    localStorage.setItem('notif_prev_total', val);
  }

  if (localStorage.getItem('notif_sound_unlocked') === '1') {
    _audioUnlocked = true;
    const btn = document.getElementById('notif-sound-btn-wrap');
    if (btn) btn.style.display = 'none';
  }

  window.activateNotifSound = function () {
    const audio = document.getElementById('notif-audio');
    if (!audio) return;
    audio.play().then(() => {
      audio.pause();
      audio.currentTime = 0;
      _audioUnlocked = true;
      localStorage.setItem('notif_sound_unlocked', '1');
      const btn = document.getElementById('notif-sound-btn-wrap');
      if (btn) btn.style.display = 'none';
    }).catch(() => {});
  };

  function playNotifSound() {
    if (!_audioUnlocked) return;
    const audio = document.getElementById('notif-audio');
    if (!audio) return;
    const sound = audio.cloneNode();
    sound.volume = 1.0;
    sound.play().catch(() => {
      _audioUnlocked = false;
      localStorage.removeItem('notif_sound_unlocked');
      const btn = document.getElementById('notif-sound-btn-wrap');
      if (btn) btn.style.display = 'block';
    });
  }

  function updateNotifUI(data) {
    const badge    = document.getElementById('notif-badge');
    const badgeTop = document.getElementById('notif-total-badge');
    const list     = document.getElementById('notif-list');
    const total    = data.total_pending || 0;
    const prev     = getPrevTotal();

    if (total > 0) {
      badge.style.display = 'inline-block';
      badgeTop.textContent = (total > 99 ? '99+' : total) + ' pending';
    } else {
      badge.style.display = 'none';
      badgeTop.textContent = '0 pending';
    }

    if (prev >= 0 && total > prev) {
      playNotifSound();
    }
    setPrevTotal(total);

    const icons = {
      simpanan_pokok:  `<div style="width:34px; height:34px; border-radius:9px; background:#EFF8FF; color:#175CD3; border:1px solid #B2DDFF; display:inline-flex; align-items:center; justify-content:center; font-size:13px; flex-shrink:0;"><i class="fa-solid fa-vault"></i></div>`,
      setoran:         `<div style="width:34px; height:34px; border-radius:9px; background:#ECFDF3; color:#027A48; border:1px solid #A6F4C5; display:inline-flex; align-items:center; justify-content:center; font-size:13px; flex-shrink:0;"><i class="fa-solid fa-arrow-down"></i></div>`,
      pencairan:       `<div style="width:34px; height:34px; border-radius:9px; background:#FEF3F2; color:#B42318; border:1px solid #FECDCA; display:inline-flex; align-items:center; justify-content:center; font-size:13px; flex-shrink:0;"><i class="fa-solid fa-arrow-up"></i></div>`,
      pinjaman_biasa:  `<div style="width:34px; height:34px; border-radius:9px; background:#F9F5FF; color:#6941C6; border:1px solid #E9D7FE; display:inline-flex; align-items:center; justify-content:center; font-size:13px; flex-shrink:0;"><i class="fa-solid fa-handshake"></i></div>`,
      pinjaman_kredit: `<div style="width:34px; height:34px; border-radius:9px; background:#F9F5FF; color:#6941C6; border:1px solid #E9D7FE; display:inline-flex; align-items:center; justify-content:center; font-size:13px; flex-shrink:0;"><i class="fa-solid fa-credit-card"></i></div>`,
      aktivasi:        `<div style="width:34px; height:34px; border-radius:9px; background:#FFF9EB; color:#B54708; border:1px solid #FEDF89; display:inline-flex; align-items:center; justify-content:center; font-size:13px; flex-shrink:0;"><i class="fa-solid fa-user-check"></i></div>`,
      cicilan:         `<div style="width:34px; height:34px; border-radius:9px; background:#FFF4ED; color:#B93815; border:1px solid #FFD6BA; display:inline-flex; align-items:center; justify-content:center; font-size:13px; flex-shrink:0;"><i class="fa-solid fa-money-bill-transfer"></i></div>`,
      payment:         `<div style="width:34px; height:34px; border-radius:9px; background:#EEF4FF; color:#3538CD; border:1px solid #C7D7FE; display:inline-flex; align-items:center; justify-content:center; font-size:13px; flex-shrink:0;"><i class="fa-solid fa-receipt"></i></div>`,
    };

    const items = [
      { key: 'pending_simpanan_pokok',  label: 'Simpanan Pokok',     icon: icons.simpanan_pokok,  href: '/gas_web/login/admin/simpanan_pokok/' },
      { key: 'pending_setoran',         label: 'Setoran Tabungan',   icon: icons.setoran,         href: '/gas_web/login/admin/masuk/' },
      { key: 'pending_pencairan',       label: 'Pencairan Tabungan', icon: icons.pencairan,       href: '/gas_web/login/admin/keluar/' },
      { key: 'pending_pinjaman_biasa',  label: 'Pinjaman Biasa',     icon: icons.pinjaman_biasa,  href: '/gas_web/login/admin/pinjaman_biasa/' },
      { key: 'pending_pinjaman_kredit', label: 'Pinjaman Kredit',    icon: icons.pinjaman_kredit, href: '/gas_web/login/admin/pinjaman_kredit/' },
      { key: 'pending_aktivasi',        label: 'Aktivasi Akun',      icon: icons.aktivasi,        href: '/gas_web/login/admin/rekap/' },
      { key: 'pending_cicilan',         label: 'Cicilan Pembayaran', icon: icons.cicilan,         href: '/gas_web/login/admin/transfer/' },
      { key: 'pending_payment',         label: 'Payment Request',    icon: icons.payment,         href: '/gas_web/login/admin/tracking_pembayaran/' },
    ];

    let html = '';
    items.forEach(item => {
      const count = data[item.key] || 0;
      if (count > 0) {
        html += `
          <a href="${item.href}" class="notif-item-row">
            <div style="display:flex !important; flex-direction:row !important; align-items:center !important; gap:12px !important; min-width:0;">
              ${item.icon}
              <div style="min-width:0;">
                <div style="font-size:13px; font-weight:600; color:#101828; line-height:1.3; white-space:nowrap;">${item.label}</div>
                <div style="font-size:11px; color:#667085; line-height:1.2;">Menunggu persetujuan</div>
              </div>
            </div>
            <span style="background:#FFF4ED; color:#EA580C; border:1px solid #FFD6BA; font-size:11.5px; font-weight:700; padding:2px 8px; border-radius:12px; margin-left:12px; flex-shrink:0;">
              ${count}
            </span>
          </a>`;
      }
    });

    if (!html) {
      html = `
        <div class="text-center py-4 px-3">
          <div style="width:40px; height:40px; border-radius:50%; background:#ECFDF3; color:#027A48; display:inline-flex; align-items:center; justify-content:center; font-size:16px; margin-bottom:8px;">
            <i class="fa-solid fa-check"></i>
          </div>
          <div style="font-size:13px; font-weight:600; color:#101828;">Semua Beres!</div>
          <div style="font-size:11.5px; color:#667085;">Tidak ada transaksi pending saat ini</div>
        </div>`;
    }
    list.innerHTML = html;
  }

  function fetchPendingCount() {
    fetch('/gas_web/login/admin/dashboard/get_pending_count.php')
      .then(r => r.json())
      .then(data => { if (data.success) updateNotifUI(data); })
      .catch(() => {});
  }

  fetchPendingCount();
  setInterval(fetchPendingCount, 1000);
})();
</script>
