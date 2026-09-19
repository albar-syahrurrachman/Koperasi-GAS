<?php
    // admin approval page for user activations
    include "../dashboard/head.php";
    include "../dashboard/icon.php";
    include "../dashboard/header.php";
    // Load config and helper safely using realpath() candidates
    $configCandidates = [ realpath(__DIR__ . '/../koneksi/config.php'), realpath(__DIR__ . '/../../koneksi/config.php'), realpath(dirname(__DIR__,2) . '/koneksi/config.php') ];
    $cfgOk = false; foreach ($configCandidates as $c) { if ($c && file_exists($c)) { require_once $c; $cfgOk = true; break; } }
    if (!$cfgOk) { http_response_code(500); echo 'Server config not found. Checked: ' . json_encode($configCandidates); exit(); }
    
    // fungsi_indotgl helper
    $fi = realpath(__DIR__ . '/../koneksi/fungsi_indotgl.php') ?: realpath(__DIR__ . '/../../koneksi/fungsi_indotgl.php');
    if ($fi && file_exists($fi)) { require_once $fi; } else { http_response_code(500); echo 'Server config error: fungsi_indotgl.php missing.'; exit(); }

    // ── SERVER-SIDE SEARCH ──────────────────────────────────────────────────────
    $search = isset($_GET['search']) ? trim($_GET['search']) : '';
    $searchSafe = $con->real_escape_string($search);
    $searchCondition = "LOWER(status_akun) IN ('approved', 'verified', 'suspended')";
    if ($searchSafe !== '') {
        $searchCondition .= " AND nama_lengkap LIKE '" . $searchSafe . "%'";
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

    // ── ORDER BY created_at ASC = data terlama di atas ──────────────────────────
    $sql = "SELECT id, no_hp, nama_lengkap, alamat_domisili, tanggal_lahir, created_at, status_akun, (NULL) AS status_verifikasi FROM pengguna WHERE {$searchCondition} ORDER BY created_at ASC LIMIT {$limit} OFFSET {$offset}";
     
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
    <div class="container-fluid">
      <div class="row">
        <?php include "../dashboard/menu.php"; ?>
    
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
          <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
            <div class="btn-toolbar mb-2 mb-md-0"></div>
          </div>
    
          <?php if (!empty($success)): ?>
          <div id="successAlert" class="alert alert-success"><?php echo htmlspecialchars($success, ENT_QUOTES, 'UTF-8'); ?></div>
          <?php endif; ?>
    
          <div class="card">
            <div class="card-header text-center">
              <h5 class="mb-0">Semua Pengguna</h5>
            </div>
            <div class="card-body">
              <!-- ── TOOLBAR: Tambah + Search ───────────────────────────────── -->
              <div class="d-flex justify-content-between align-items-center mb-3 gap-2 flex-wrap">
                <a href="tambah_pengguna.php" class="btn btn-sm btn-primary flex-shrink-0">Tambah Pengguna</a>
                <div class="search-wrapper flex-grow-1" style="max-width:320px;">
                  <div class="input-group input-group-sm">
                    <span class="input-group-text bg-white border-end-0" style="border-color:#d1d5db;">
                      <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none" stroke="#9ca3af" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                    </span>
                    <input
                      type="text"
                      id="searchPengguna"
                      class="form-control border-start-0"
                      placeholder="Cari nama pengguna..."
                      value="<?php echo htmlspecialchars($search, ENT_QUOTES, 'UTF-8'); ?>"
                      style="border-color:#d1d5db; box-shadow:none;"
                      autocomplete="off"
                    />
                    <?php if ($search !== ''): ?>
                    <a href="?page=1" class="input-group-text bg-white text-muted" style="border-color:#d1d5db; text-decoration:none;" title="Hapus pencarian">&times;</a>
                    <?php endif; ?>
                  </div>
                  <?php if ($search !== ''): ?>
                  <small class="text-muted" style="font-size:0.78rem;">
                    Menampilkan <?php echo $totalCount; ?> hasil untuk <strong>"<?php echo htmlspecialchars($search, ENT_QUOTES, 'UTF-8'); ?>"</strong>
                  </small>
                  <?php endif; ?>
                </div>
              </div>
              <!-- ─────────────────────────────────────────────────────────── -->

              <style>
                .card { overflow: visible !important; }
                .card-header, .card-body { position: relative; z-index: 1; }
                #users_table { font-size: 0.88rem; table-layout: auto; width: 100%; }
                #users_table th {
                  padding: 10px 8px; white-space: nowrap; font-weight: 700; background-color: #f6f7fb; border: 1px solid #e8e9ed; color: #344054; font-size: 0.9rem; text-align: center !important;
                }
                #users_table thead th:after, #users_table thead th:before { display:none !important; }
                #users_table td { padding: 10px 8px; vertical-align: middle; overflow: hidden; border: 1px solid #eef0f4; color: #222; white-space: nowrap; text-overflow: ellipsis; }
                .table-responsive { overflow-x: auto; max-width: 100%; }
                .btn-sm { padding: 0.35rem 0.5rem; font-size: 0.78rem; margin: 2px; }
                .cell-ellipsis { display: block; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; max-width: 220px; }
                .cell-wrap { display: block; white-space: normal; word-wrap: break-word; overflow-wrap: anywhere; max-width: 320px; }
                #users_table { table-layout: fixed; }
                #users_table th:nth-child(1), #users_table td:nth-child(1) { width: 5%; white-space: nowrap; text-align: center; }
                #users_table th:nth-child(2), #users_table td:nth-child(2) { width: 30%; text-align: left; }
                #users_table th:nth-child(3), #users_table td:nth-child(3) { width: 30%; text-align: center; }
                #users_table th:nth-child(4), #users_table td:nth-child(4) { width: 20%; text-align: center; }
                #users_table th:nth-child(5), #users_table td:nth-child(5) { width: 15%; text-align: center; }
                .table { margin-bottom: 0; border-radius: 8px; }
                #users_table tbody tr:hover { background: #fbfcff; }
                .pagination { gap: 0.4rem; }
                .pagination .page-item { margin: 0 0.12rem; }
                .pagination .page-link {
                  border: 1px solid #d1d5db; border-radius: 0.9rem; min-width: 44px; min-height: 44px;
                  padding: 0.5rem 0.75rem; display: inline-flex; align-items: center; justify-content: center;
                  background: #fff; color: #374151; font-weight: 600;
                }
                .pagination .page-item.active .page-link { background: #FF4D00; border-color: #FF4D00; color: #fff; }
                .pagination .page-item.disabled .page-link { opacity: 0.5; pointer-events: none; background: #fff; }
                .pagination .page-link:hover { background: #f8f9fa; border-color: #d1d5db; }
              </style>
    
              <div class="table-responsive">
                <table class="table table-bordered table-hover mb-0 text-nowrap border-bottom w-100" id="users_table">
                  <thead>
                    <tr>
                      <th class="text-center">No</th>
                      <th class="text-center">Nama Pengguna</th>
                      <th class="text-center">Nomor HP</th>
                      <th class="text-center">Status</th>
                      <th class="text-center">Aksi</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php
                    // Nomor urut global (lanjut dari offset halaman sebelumnya)
                    $rowNum = $offset + 1;
                    foreach ($users as $u):
                    ?>
                    <?php
                      $st_raw = $u['status_akun'] ?? $u['status_verifikasi'] ?? '';
                      $st_text = htmlspecialchars($st_raw, ENT_QUOTES, 'UTF-8');
                      $st_for_badge = strtoupper(trim($st_text));
                      $badge = 'bg-secondary';
                      $statusSlug = 'other';
                      $isSuspended = strcasecmp(trim($st_raw), 'suspended') === 0;
    
                      if ($isSuspended) {
                          $badge = 'bg-warning text-dark';
                          $statusSlug = 'suspended';
                          $st_text = 'Ditangguhkan';
                      } elseif (strpos($st_for_badge, 'PEND') !== false) {
                          $badge = 'bg-warning'; $statusSlug = 'pending';
                      } elseif (strpos($st_for_badge, 'APPROV') !== false || strpos($st_for_badge, 'VERIF') !== false || strpos($st_for_badge, 'TER') !== false || strpos($st_for_badge, 'AKTIF') !== false) {
                          $badge = 'bg-success'; $statusSlug = 'approved';
                      } elseif (strpos($st_for_badge, 'DITOLAK') !== false || strpos($st_for_badge, 'REJECT') !== false) {
                          $badge = 'bg-danger'; $statusSlug = 'rejected';
                      }
    
                      if (!$isSuspended) {
                          if (strcasecmp(trim($st_raw), 'verified') === 0) { $st_text = 'Berhasil'; }
                          elseif (strcasecmp(trim($st_raw), 'approved') === 0) { $st_text = 'Disetujui'; }
                      }
    
                      $sv = strtoupper(trim($u['status_verifikasi'] ?? $u['status_akun'] ?? ''));
                      $canApprove = strpos($sv, 'PEND') !== false;
                      $canReject  = strpos($sv, 'PEND') !== false;
                    ?>
                    <tr data-id="<?php echo htmlspecialchars($u['id'], ENT_QUOTES, 'UTF-8'); ?>">
                      <td><?php echo $rowNum++; ?></td>
                      <td class="ud_cell_nama"><?php echo htmlspecialchars($u['nama_lengkap'], ENT_QUOTES, 'UTF-8'); ?></td>
                      <td><?php echo htmlspecialchars(displayLocalPhone($u['no_hp']), ENT_QUOTES, 'UTF-8'); ?></td>
                      <td class="ud_cell_status"><span class="badge <?php echo $badge; ?>"><?php echo $st_text; ?></span></td>
                      <td>
                        <button
                          type="button"
                          class="btn btn-sm btn-light action-menu-button"
                          data-user-id="<?php echo htmlspecialchars($u['id'], ENT_QUOTES, 'UTF-8'); ?>"
                          data-can-approve="<?php echo $canApprove ? '1' : '0'; ?>"
                          data-can-reject="<?php echo $canReject ? '1' : '0'; ?>"
                          data-is-suspended="<?php echo $isSuspended ? '1' : '0'; ?>"
                          aria-label="Tindakan pengguna">⋮</button>
                      </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (empty($users)): ?>
                    <tr>
                      <td colspan="5" class="text-center text-muted py-4">
                        <?php if ($search !== ''): ?>
                          Tidak ada pengguna yang cocok dengan "<strong><?php echo htmlspecialchars($search, ENT_QUOTES, 'UTF-8'); ?></strong>".
                        <?php else: ?>
                          Belum ada data pengguna.
                        <?php endif; ?>
                      </td>
                    </tr>
                    <?php endif; ?>
                  </tbody>
                </table>
              </div>
            </div>
    
            <?php if ($totalPages > 1): ?>
            <div class="d-flex justify-content-end mt-3 px-3 pb-3">
              <nav>
                <ul class="pagination">
                  <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                    <a class="page-link" href="?page=<?= $page - 1 ?><?= $search !== '' ? '&search=' . urlencode($search) : '' ?>">&laquo;</a>
                  </li>
                  <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                  <li class="page-item <?= $i == $page ? 'active' : '' ?>">
                    <a class="page-link" href="?page=<?= $i ?><?= $search !== '' ? '&search=' . urlencode($search) : '' ?>" style="<?= $i == $page ? 'background-color:#FF4D00; border-color:#FF4D00; color:white;' : '' ?>">
                      <?= $i ?>
                    </a>
                  </li>
                  <?php endfor; ?>
                  <li class="page-item <?= $page >= $totalPages ? 'disabled' : '' ?>">
                    <a class="page-link" href="?page=<?= $page + 1 ?><?= $search !== '' ? '&search=' . urlencode($search) : '' ?>">&raquo;</a>
                  </li>
                </ul>
              </nav>
            </div>
            <?php endif; ?>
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
    
    <script>
      var usersTable = null;
      $(document).ready(function(){
        if ($('#users_table').length) {
          usersTable = $('#users_table').DataTable({
            // ── Urutan diambil dari server (created_at ASC), DataTable tidak override ──
            order: [],
            columnDefs: [
              { orderable: false, targets: [0, 1, 2, 3, 4] }
            ],
            dom: 'rt',
            paging: false,
            searching: false,
            lengthChange: false,
            info: false
          });
        }
      });
    </script>

    <!-- ── Search: debounce lalu redirect ke server ─────────────────────────── -->
    <script>
    (function(){
      var searchInput = document.getElementById('searchPengguna');
      if (!searchInput) return;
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
        }, 500); // 500ms debounce — tunggu sebentar sebelum redirect
      });
      // Fokus otomatis di akhir teks jika ada nilai search
      if (searchInput.value !== '') {
        var len = searchInput.value.length;
        searchInput.focus();
        searchInput.setSelectionRange(len, len);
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
    
    <style>
      .table-responsive { overflow: visible !important; }
      table { overflow: visible !important; }
      #users_table_wrapper .table-responsive { overflow: visible !important; }
      .floating-action-menu {
        position: absolute; display: none; min-width: 190px;
        background: #fff; border: 1px solid rgba(15,23,42,0.12);
        border-radius: 10px; box-shadow: 0 15px 35px rgba(15,23,42,0.15);
        z-index: 9999; overflow: hidden;
      }
      .floating-action-menu.show { display: block; }
      .floating-action-menu-item {
        display: block; width: 100%; padding: 0.75rem 1rem;
        color: #1f2937; text-decoration: none; background: transparent;
        border: none; text-align: left; cursor: pointer; font-size: 0.9rem;
      }
      .floating-action-menu-item:hover { background: #f8fafc; }
      .floating-action-menu-item.danger { color: #dc2626; }
      .floating-action-menu-item.warning { color: #d97706; }
      .floating-action-menu-item.success { color: #16a34a; }
      .pagination .page-link { background: #fff; border: 1px solid #d1d5db; color: #374151; }
      .pagination .page-item.active .page-link { background: #FF4D00; border-color: #FF4D00; color: #fff; }
      .pagination .page-link:hover { background: #f8f9fa; }
    </style>
    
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
        if (action === 'detail' || action === 'edit') {
          var fakeLink = document.createElement('a');
          fakeLink.setAttribute('data-id', id);
          if (action === 'edit') fakeLink.setAttribute('data-action', 'edit');
          showUserDetail({ preventDefault: function() {} }, fakeLink);
          return;
        }
        if (action === 'approve')   return approveUser(id);
        if (action === 'reject')    return rejectUser(id);
        if (action === 'suspend')   return suspendUser(id);
        if (action === 'unsuspend') return unsuspendUser(id);
        if (action === 'delete')    return deleteUser(id, false);
      }
    
      function addMenuItem(menu, label, action, id, extraClass) {
        var item = document.createElement('button');
        item.type = 'button';
        item.className = 'floating-action-menu-item' + (extraClass ? ' ' + extraClass : '');
        item.textContent = label;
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
        addMenuItem(menu, 'Detail', 'detail', id);
        addMenuItem(menu, 'Edit', 'edit', id);

        if (isSuspended) {
          addMenuItem(menu, '✓ Cabut Penangguhan', 'unsuspend', id, 'success');
        } else {
          addMenuItem(menu, '⏸ Tangguhkan Akun', 'suspend', id, 'warning');
        }
    
        addMenuItem(menu, 'Hapus', 'delete', id, 'danger');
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