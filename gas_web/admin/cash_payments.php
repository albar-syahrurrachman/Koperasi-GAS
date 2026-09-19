<?php
// admin/cash_payments.php
// Redirect legacy endpoint to the unified approval interface (pembayaran mode)
header('Location: /gas/gas_web/login/admin/approval/?mode=pembayaran');
exit;

// Halaman sederhana untuk menampilkan permintaan cicilan yang diajukan bayar cash
// dan memungkinkan admin / petugas menandai cicilan tersebut sudah dibayar.

declare(strict_types=1);

date_default_timezone_set('Asia/Jakarta');

require_once __DIR__ . '/../login/middleware/Auth.php';
Auth::check();

// hanya admin atau petugas boleh mengakses
if (!Auth::isAdmin() && !Auth::isPetugas()) {
    header('HTTP/1.1 403 Forbidden');
    echo 'Akses ditolak';
    exit;
}

require_once __DIR__ . '/../config/db.php';
if (!isset($con) || !($con instanceof mysqli)) {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        header('Content-Type: application/json; charset=utf-8');
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Koneksi database gagal']);
        exit;
    } else {
        $dbError = true;
    }
}

// POST = aksi menandai lunas
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json; charset=utf-8');

    $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
    if ($id <= 0) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'ID cicilan tidak valid']);
        exit;
    }

    // update cicilan status, tanggal_pembayaran and append CASH_PAID tag
    $stmt = $con->prepare(
        "UPDATE cicilan_pembayaran
         SET status='paid', tanggal_pembayaran=NOW(),
             keterangan = CONCAT(COALESCE(keterangan,''), '\n[CASH_PAID " . date('Y-m-d H:i:s') . "]')
         WHERE id = ?
           AND status NOT IN ('paid','lunas','dibayar','success','berhasil')"
    );
    $stmt->bind_param('i', $id);
    if ($stmt->execute()) {
        // also mark any linked transaksi entry as approved so it disappears from transfer report
        $transUpdate = $con->prepare(
            "UPDATE transaksi
             SET status='approved',
                 keterangan = CONCAT(COALESCE(keterangan,''),'\n[CASH_CONFIRMED]')
             WHERE keterangan LIKE ?"
        );
        if ($transUpdate) {
            $pattern = "%[CASH_REQUESTED cicilan {$id}]%";
            $transUpdate->bind_param('s', $pattern);
            $transUpdate->execute();
            $transUpdate->close();
        }

        echo json_encode(['success' => true]);
      } else {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => $stmt->error]);
      }
      exit;
    }

    // determine selected filter (tunai or saldo)
    $filter = isset($_GET['filter']) ? strtolower(trim($_GET['filter'])) : 'tunai';
    $rows = [];
    if (!isset($dbError)) {
    // detect user-id column and name column in pengguna table to avoid unknown column errors
    $nameCandidates = ["nama","name","nama_lengkap","nama_pengguna","full_name"];
    $userIdCandidates = ["id_pengguna","id"];

    $nameCol = null;
    $userIdCol = null;

    // find name column
    $inNames = "'" . implode("','", $nameCandidates) . "'";
    $q = "SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'pengguna' AND COLUMN_NAME IN ($inNames) LIMIT 1";
    $r = mysqli_query($con, $q);
    if ($r && ($row = mysqli_fetch_assoc($r))) {
        $nameCol = $row['COLUMN_NAME'];
    }

    // find id column
    $inIds = "'" . implode("','", $userIdCandidates) . "'";
    $q2 = "SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'pengguna' AND COLUMN_NAME IN ($inIds) LIMIT 1";
    $r2 = mysqli_query($con, $q2);
    if ($r2 && ($row2 = mysqli_fetch_assoc($r2))) {
        $userIdCol = $row2['COLUMN_NAME'];
    }

    // build safe select for user name
    $userNameExpr = ($nameCol !== null) ? "u.`$nameCol` AS nama_pengguna" : "'' AS nama_pengguna";
    $joinExpr = ($userIdCol !== null) ? "LEFT JOIN pengguna u ON u.`$userIdCol` = cp.id_pengguna" : "";

    if ($filter === 'saldo') {
        $sql = "SELECT cp.*, $userNameExpr
                FROM cicilan_pembayaran cp
                $joinExpr
                WHERE cp.status IN ('paid','lunas','dibayar','success','berhasil')
                  AND COALESCE(cp.keterangan,'') NOT LIKE '%[CASH_PAID]%'
                ORDER BY cp.tanggal_pembayaran DESC";
    } else {
        $sql = "SELECT cp.*, $userNameExpr
                FROM cicilan_pembayaran cp
                $joinExpr
                WHERE cp.keterangan LIKE '%[CASH_REQUESTED]%' 
                  AND cp.status NOT IN ('paid','lunas','dibayar','success','berhasil')
                ORDER BY cp.tanggal_jatuh_tempo ASC";
    }

    $res = mysqli_query($con, $sql);
    if ($res) {
        while ($r = mysqli_fetch_assoc($res)) {
            $rows[] = $r;
        }
    } else {
        // log SQL error for debugging (do not expose stack trace in production)
        error_log('cash_payments SQL error: ' . mysqli_error($con));
    }
}
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="auto">

  <?php include "../login/admin/dashboard/head.php"; ?>

  <body>
    <?php include "../login/admin/dashboard/icon.php"; ?>
    <?php include "../login/admin/dashboard/header.php"; ?>

    <div class="container-fluid">
      <div class="row">
        <?php include "../login/admin/dashboard/menu.php"; ?>
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
          <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
            <div class="btn-toolbar mb-2 mb-md-0"></div>
          </div>

          <!-- ISI HALAMAN -->
          <div class="row row-sm">
            <div class="col-lg-12">
              <div class="card">
                <div class="card-header">
                  <h5 class="mb-0">Pembayaran Pinjaman</h5>
                </div>
                <div class="card-body">
                  <style>
                    /* reuse transfer page styles */
                    #user_data { font-size: 0.88rem; table-layout: auto; width: 100%; }
                    #user_data th { padding: 10px 8px; white-space: nowrap; font-weight: 700; background-color: #f6f7fb; border: 1px solid #e8e9ed; color: #344054; font-size: 0.9rem; text-align: center !important; }
                    #user_data td { padding: 10px 8px; vertical-align: middle; overflow: hidden; border: 1px solid #eef0f4; color: #222; white-space: nowrap; text-overflow: ellipsis; }
                    .table-responsive { overflow-x: auto; max-width: 100%; }
                    .btn-sm { padding: 0.35rem 0.5rem; font-size: 0.78rem; margin: 2px; }
                  </style>

                  <div class="mb-3">
                    <div class="btn-group btn-group-sm" role="group" aria-label="Filter jenis">
                      <a href="cash_payments.php?filter=tunai" class="btn btn-sm btn-outline-secondary <?php echo ($filter==='tunai') ? 'active' : ''; ?>">Uang Tunai</a>
                      <a href="cash_payments.php?filter=saldo" class="btn btn-sm btn-outline-secondary <?php echo ($filter==='saldo') ? 'active' : ''; ?>">Saldo Tabungan</a>
                    </div>
                  </div>

                  <?php if (isset($dbError) && $dbError): ?>
                    <div class="alert alert-danger">Tidak bisa terhubung ke database</div>
                  <?php else: ?>
                    <div class="table-responsive">
                      <table class="table table-bordered table-hover mb-0 text-nowrap border-bottom w-100" id="user_data" border="1">
                        <thead>
                          <tr>
                            <th class="text-center">ID</th>
                            <th class="text-center">Pengguna</th>
                            <th class="text-center">No. Cicilan</th>
                            <th class="text-center">Jumlah</th>
                            <th class="text-center">Jatuh Tempo</th>
                            <th class="text-center">Keterangan</th>
                            <th class="text-center">Aksi</th>
                          </tr>
                        </thead>
                        <tbody>
                          <?php $counter = 1; foreach ($rows as $rw): ?>
                            <tr data-id="<?= htmlspecialchars($rw['id']) ?>">
                              <td class="text-center"><?= $counter ?></td>
                              <td class="text-center"><?= htmlspecialchars($rw['id_pengguna']) ?></td>
                              <td class="text-center">Tunai</td>
                              <td class="text-center"><?= htmlspecialchars($rw['updated_at'] ?? $rw['created_at'] ?? '') ?></td>
                              <td class="text-right">Rp <?= number_format((float)$rw['jumlah_cicilan'], 0, ',', '.') ?></td>
                              <td><?= nl2br(htmlspecialchars($rw['keterangan'])) ?></td>
                              <td class="text-center"><button class="btn btn-sm btn-success mark-paid">Tandai Lunas</button></td>
                            </tr>
                          <?php $counter++; endforeach; ?>
                        </tbody>
                      </table>
                    </div>
                  <?php endif; ?>
                </div>
              </div>
            </div>
          </div>
          <!-- End Row -->
        </main>
      </div>
    </div>

    <?php include "../login/admin/dashboard/js.php"; ?>
    <script src="../../../assets/plugins/datatable/js/jquery.dataTables.min.js"></script>
    <script src="../../../assets/plugins/datatable/js/dataTables.bootstrap5.js"></script>
    <script>
      $('#user_data').DataTable({
        "order": [[3, 'asc']],
        "dom": 'rtip',
        "searching": false,
        "lengthChange": false
      });
      $(function(){
        $('.mark-paid').on('click', function(){
          var tr = $(this).closest('tr');
          var id = tr.data('id');
          if (!confirm('Tandai cicilan #' + id + ' sebagai dibayar tunai?')) return;
          $.post('cash_payments.php', {id:id}, function(r){
            if (r.success) {
              tr.fadeOut(function(){ $(this).remove(); });
            } else {
              alert('Error: ' + (r.message || 'gagal'));
            }
          }, 'json').fail(function(){
            alert('Permintaan gagal dikirim');
          });
        });
      });
    </script>
  </body>
</html>
