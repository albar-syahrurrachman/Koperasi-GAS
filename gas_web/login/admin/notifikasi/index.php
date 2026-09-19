<?php
require_once __DIR__ . '/../../../config/database.php';
require_once __DIR__ . '/../../middleware/AdminMiddleware.php';
AdminMiddleware::handle();

$user          = Auth::user();
$nama          = $user['nama'];
$foto          = $user['foto'];
$akses         = strtolower(trim((string)($user['hak_akses'] ?? ($_SESSION['akses'] ?? 'admin'))));
$displayRoleName = ($akses === 'petugas') ? 'Petugas GAS' : 'Admin GAS';

// Ambil riwayat notifikasi
$riwayat = [];
$res = $con->query("SELECT * FROM system_notifications ORDER BY created_at DESC LIMIT 20");
if ($res) {
    while ($row = $res->fetch_assoc()) {
        $riwayat[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<?php include '../dashboard/head.php'; ?>
<body>
<?php include '../dashboard/header.php'; ?>

<div class="container-fluid">
  <div class="row">
    <?php include '../dashboard/menu.php'; ?>

    <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 py-4">

      <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
          <h4 class="fw-bold mb-0">Notifikasi Sistem</h4>
          <small class="text-muted">Kirim pengumuman ke semua pengguna aplikasi</small>
        </div>
      </div>

      <!-- Alert hasil -->
      <div id="alertBox" class="d-none mb-3"></div>

      <!-- Form Kirim Notifikasi -->
      <div class="card shadow-sm mb-4">
        <div class="card-header fw-semibold" style="background:var(--gas-primary);color:white;">
          <i class="fe fe-send me-2"></i>Kirim Notifikasi Baru
        </div>
        <div class="card-body">
          <div class="mb-3">
            <label class="form-label fw-semibold">Judul Notifikasi</label>
            <input type="text" id="notif_title" class="form-control" placeholder="Contoh: Pemberitahuan Maintenance">
          </div>
          <div class="mb-3">
            <label class="form-label fw-semibold">Isi Pesan</label>
            <textarea id="notif_body" class="form-control" rows="3" placeholder="Contoh: Sistem akan maintenance malam ini pukul 23.00 WIB"></textarea>
          </div>
          <div class="mb-4">
            <label class="form-label fw-semibold">Tipe Notifikasi</label>
            <select id="notif_type" class="form-select">
              <option value="info">ℹ️ Info</option>
              <option value="maintenance">🔧 Maintenance</option>
              <option value="bug">⚠️ Bug / Gangguan</option>
              <option value="update">🔄 Update</option>
            </select>
          </div>
          <button id="btnKirim" class="btn fw-bold px-4" style="background:var(--gas-primary);border:none;color:white;" onclick="kirimNotifikasi()">
            <i class="fe fe-send me-2"></i>Kirim ke Semua User
          </button>
        </div>
      </div>

      <!-- Riwayat Notifikasi -->
      <div class="card shadow-sm">
        <div class="card-header fw-semibold">
          <i class="fe fe-clock me-2"></i>Riwayat Notifikasi
        </div>
        <div class="card-body p-0">
          <table class="table table-hover mb-0">
            <thead class="table-light">
              <tr>
                <th class="text-center" style="width:18%; vertical-align:middle;">Judul</th>
                <th class="text-center" style="width:37%; vertical-align:middle;">Pesan</th>
                <th class="text-center" style="width:10%; vertical-align:middle;">Tipe</th>
                <th class="text-center" style="width:35%; vertical-align:middle;">Waktu</th>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($riwayat)): ?>
              <tr><td colspan="4" class="text-center text-muted py-4">Belum ada notifikasi dikirim</td></tr>
              <?php else: foreach ($riwayat as $n):
                $waktu = new DateTime($n['created_at'], new DateTimeZone('UTC'));
                $waktu->setTimezone(new DateTimeZone('Asia/Jakarta'));
                $hari = [
                  'Sunday'    => 'Minggu',
                  'Monday'    => 'Senin',
                  'Tuesday'   => 'Selasa',
                  'Wednesday' => 'Rabu',
                  'Thursday'  => 'Kamis',
                  'Friday'    => 'Jumat',
                  'Saturday'  => 'Sabtu',
                ];
                $namaHari = $hari[$waktu->format('l')];
                $formatted = $waktu->format('H:i:s') . ' &nbsp;|&nbsp; ' . $namaHari . ', ' . $waktu->format('d/m/Y');
              ?>
              <tr>
                <td class="fw-semibold align-middle text-center"><?= htmlspecialchars($n['title']) ?></td>
                <td class="align-middle text-muted"><?= htmlspecialchars($n['body']) ?></td>
                <td class="align-middle text-center">
                  <?php
                  $badges = [
                    'maintenance' => 'warning',
                    'bug'         => 'danger',
                    'info'        => 'info',
                    'update'      => 'success',
                  ];
                  $badge = $badges[$n['type']] ?? 'secondary';
                  ?>
                  <span class="badge bg-<?= $badge ?>"><?= htmlspecialchars($n['type']) ?></span>
                </td>
                <td class="align-middle text-center text-muted small" style="white-space:nowrap;"><?= $formatted ?></td>
              </tr>
              <?php endforeach; endif; ?>
            </tbody>
          </table>
        </div>
      </div>

    </main>
  </div>
</div>

<?php include '../dashboard/js.php'; ?>
<script>
function kirimNotifikasi() {
    const title = document.getElementById('notif_title').value.trim();
    const body  = document.getElementById('notif_body').value.trim();
    const type  = document.getElementById('notif_type').value;
    const btn   = document.getElementById('btnKirim');
    const alert = document.getElementById('alertBox');

    if (!title || !body) {
        showAlert('danger', 'Judul dan isi pesan wajib diisi!');
        return;
    }

    btn.disabled = true;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Mengirim...';

    fetch('/gas_web/api/admin/send_notification.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ title, body, type })
    })
    .then(res => res.json())
    .then(data => {
        if (data.status) {
            showAlert('success', 'Notifikasi Berhasil Dikirim!');
            document.getElementById('notif_title').value = '';
            document.getElementById('notif_body').value  = '';
            setTimeout(() => location.reload(), 2000);
        } else {
            showAlert('danger', 'Gagal mengirim notifikasi: ' + data.message);
        }
    })
    .catch(() => showAlert('danger', 'Terjadi kesalahan koneksi'))
    .finally(() => {
        btn.disabled = false;
        btn.innerHTML = '<i class="fe fe-send me-2"></i>Kirim ke Semua User';
    });
}

function showAlert(type, msg) {
    const el = document.getElementById('alertBox');
    el.className = `alert alert-${type}`;
    el.innerHTML = msg;
    el.classList.remove('d-none');
    setTimeout(() => el.classList.add('d-none'), 5000);
}
</script>
</body>
</html>