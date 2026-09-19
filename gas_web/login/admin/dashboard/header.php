<?php ?>
<nav class="navbar navbar-expand-lg navbar-dark border-bottom shadow-sm" style="background:var(--header-bg,#2b2740) !important; position:fixed; top:0; left:0; right:0; z-index:1050; min-height:80px;">
  <div class="container-fluid">
    <a class="navbar-brand d-flex align-items-center py-1" href="../dashboard/" style="padding-top:2px; padding-bottom:2px;">
      <img src="../../../assets/brand/logo.png" alt="logo" style="height:72px; width:auto; display:block; background:transparent;">
    </a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarTop" aria-controls="navbarTop" aria-expanded="false" aria-label="Toggle navigation">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="navbarTop">
      <ul class="navbar-nav ms-auto align-items-center gap-2">

        <!-- ===== NOTIFIKASI BELL ===== -->
        <li class="nav-item dropdown">
          <a class="nav-link" href="#" id="notifDropdown" role="button"
             data-bs-toggle="dropdown" aria-expanded="false" title="Notifikasi">
            <span style="position:relative; display:inline-block;">
              <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="white" viewBox="0 0 24 24">
                <path d="M12 22c1.1 0 2-.9 2-2h-4c0 1.1.9 2 2 2zm6-6V11c0-3.07-1.63-5.64-4.5-6.32V4c0-.83-.67-1.5-1.5-1.5s-1.5.67-1.5 1.5v.68C7.64 5.36 6 7.92 6 11v5l-2 2v1h16v-1l-2-2z"/>
              </svg>
              <span id="notif-badge"
                    style="position:absolute; top:-4px; right:-4px; width:11px; height:11px; background:#dc3545; border-radius:50%; display:none; border:2px solid #2b2740;"></span>
            </span>
          </a>
          <ul class="dropdown-menu dropdown-menu-end shadow p-0"
              aria-labelledby="notifDropdown" style="min-width:310px; max-height:420px; overflow-y:auto;">
            <li>
              <h6 class="dropdown-header d-flex justify-content-between align-items-center px-3 py-2 m-0"
                  style="background:#f8f9fa; border-bottom:1px solid #dee2e6;">
                Notifikasi Pending
                <span id="notif-total-badge" class="badge bg-danger">0</span>
              </h6>
            </li>
            <li id="notif-sound-btn-wrap">
              <button onclick="activateNotifSound()"
                      class="btn btn-sm btn-outline-warning w-100 rounded-0 py-1"
                      style="font-size:0.78rem; border:none; border-bottom:1px solid #dee2e6;">
                🔔 Klik untuk aktifkan suara notifikasi
              </button>
            </li>
            <div id="notif-list">
              <li><a class="dropdown-item text-muted text-center py-3" href="#">Memuat...</a></li>
            </div>
            <li>
              <a class="dropdown-item text-center text-primary small py-2"
                 style="border-top:1px solid #dee2e6;"
                 href="/gas_web/login/admin/dashboard/">Lihat Dashboard</a>
            </li>
          </ul>
        </li>
        <!-- ===== END NOTIFIKASI ===== -->

        <!-- User Dropdown -->
        <li class="nav-item dropdown">
          <a class="nav-link dropdown-toggle d-flex align-items-center gap-2" href="#"
             id="userDropdown" role="button" data-bs-toggle="dropdown"
             aria-expanded="false" style="cursor:pointer;">
            <span class="rounded-circle bg-primary text-white d-inline-flex justify-content-center align-items-center"
                  style="width:32px;height:32px;font-weight:600;">
              <?php echo strtoupper(substr($nama ?? 'A', 0, 1)); ?>
            </span>
            <span class="d-none d-md-inline">
              <?php echo htmlspecialchars($displayRoleName ?? 'Admin GAS', ENT_QUOTES, 'UTF-8'); ?>
            </span>
          </a>
          <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="userDropdown">
            <li>
              <a class="dropdown-item text-danger" href="../dashboard/logout">
                <i class="fe fe-log-out me-2"></i>Keluar
              </a>
            </li>
          </ul>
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
      badgeTop.textContent = total > 99 ? '99+' : total;
    } else {
      badge.style.display = 'none';
      badgeTop.textContent = '0';
    }

    if (prev >= 0 && total > prev) {
      playNotifSound();
    }
    setPrevTotal(total);

    const icons = {
      simpanan_pokok:  `<span style="display:inline-flex;align-items:center;justify-content:center;width:28px;height:28px;background:#e8f4fd;border-radius:6px;"><svg width="15" height="15" fill="none" stroke="#2980b9" stroke-width="2" viewBox="0 0 24 24"><rect x="3" y="3" width="18" height="18" rx="2"/><path d="M3 9h18M9 21V9"/></svg></span>`,
      setoran:         `<span style="display:inline-flex;align-items:center;justify-content:center;width:28px;height:28px;background:#e8f8f0;border-radius:6px;"><svg width="15" height="15" fill="none" stroke="#27ae60" stroke-width="2" viewBox="0 0 24 24"><path d="M12 19V5M5 12l7-7 7 7"/></svg></span>`,
      pencairan:       `<span style="display:inline-flex;align-items:center;justify-content:center;width:28px;height:28px;background:#fef3e8;border-radius:6px;"><svg width="15" height="15" fill="none" stroke="#e67e22" stroke-width="2" viewBox="0 0 24 24"><path d="M12 5v14M5 12l7 7 7-7"/></svg></span>`,
      pinjaman_biasa:  `<span style="display:inline-flex;align-items:center;justify-content:center;width:28px;height:28px;background:#f0e8fd;border-radius:6px;"><svg width="15" height="15" fill="none" stroke="#8e44ad" stroke-width="2" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 6v6l4 2"/></svg></span>`,
      pinjaman_kredit: `<span style="display:inline-flex;align-items:center;justify-content:center;width:28px;height:28px;background:#fde8e8;border-radius:6px;"><svg width="15" height="15" fill="none" stroke="#c0392b" stroke-width="2" viewBox="0 0 24 24"><rect x="2" y="5" width="20" height="14" rx="2"/><path d="M2 10h20"/></svg></span>`,
      aktivasi:        `<span style="display:inline-flex;align-items:center;justify-content:center;width:28px;height:28px;background:#e8f8f8;border-radius:6px;"><svg width="15" height="15" fill="none" stroke="#16a085" stroke-width="2" viewBox="0 0 24 24"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg></span>`,
      cicilan:         `<span style="display:inline-flex;align-items:center;justify-content:center;width:28px;height:28px;background:#f8f4e8;border-radius:6px;"><svg width="15" height="15" fill="none" stroke="#d4ac0d" stroke-width="2" viewBox="0 0 24 24"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg></span>`,
      payment:         `<span style="display:inline-flex;align-items:center;justify-content:center;width:28px;height:28px;background:#e8edf8;border-radius:6px;"><svg width="15" height="15" fill="none" stroke="#2c3e8c" stroke-width="2" viewBox="0 0 24 24"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg></span>`,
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
          <li>
            <a class="dropdown-item d-flex align-items-center gap-2 py-2 px-3" href="${item.href}"
               style="border-bottom:1px solid #f0f0f0;">
              ${item.icon}
              <span style="flex:1; font-size:0.88rem; color:#333;">${item.label}</span>
              <span class="badge" style="background:#ff6b00; color:#fff; font-size:0.75rem;">${count}</span>
            </a>
          </li>`;
      }
    });

    if (!html) {
      html = '<li><a class="dropdown-item text-muted text-center py-3" href="#">Tidak ada notifikasi</a></li>';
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