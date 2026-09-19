<?php
// login/admin/cash_requests.php
// Admin interface to view/verify cash payment requests for cicilan_pembayaran
// Requires AdminMiddleware

require_once __DIR__ . '/../middleware/AdminMiddleware.php';
AdminMiddleware::handle();

require_once __DIR__ . '/../../config/db.php';

$msg = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mark_paid']) && is_numeric($_POST['id'])) {
    $cid = intval($_POST['id']);
    // secure check: only update if keterangan contains marker and not already paid
    $marker = '[CASH_REQUESTED]';
    $sql = "UPDATE cicilan_pembayaran SET status='paid', tanggal_pembayaran=NOW(), keterangan = CONCAT(keterangan, '\n[CASH_CONFIRMED at ', NOW(), ']') WHERE id = ? AND keterangan LIKE ? AND LOWER(status) NOT IN ('paid','lunas','dibayar','success','berhasil')";
    $stmt = $con->prepare($sql);
    if ($stmt) {
        $pattern = "%" . $marker . "%";
        $stmt->bind_param('is', $cid, $pattern);
        if ($stmt->execute()) {
            if ($stmt->affected_rows > 0) {
                $msg = 'Cicilan ' . $cid . ' ditandai lunas.';
            } else {
                $error = 'Tidak ada baris yang cocok (mungkin sudah diproses).';
            }
        } else {
            $error = 'Gagal eksekusi query: ' . $stmt->error;
        }
        $stmt->close();
    } else {
        $error = 'Gagal prepare SQL: ' . $con->error;
    }
}

// Fetch pending cash requests
$marker = '[CASH_REQUESTED]';
$query = "SELECT id, id_pengguna, pinjaman_type, pinjaman_biasa_id, pinjaman_kredit_id, jumlah_cicilan, tanggal_jatuh_tempo, status, keterangan FROM cicilan_pembayaran WHERE keterangan LIKE ? AND LOWER(status) NOT IN ('paid','lunas','dibayar','success','berhasil') ORDER BY tanggal_jatuh_tempo ASC";
$stmt = $con->prepare($query);
$rows = [];
if ($stmt) {
    $pattern = "%" . $marker . "%";
    $stmt->bind_param('s', $pattern);
    $stmt->execute();
    $res = $stmt->get_result();
    while ($r = $res->fetch_assoc()) {
        $rows[] = $r;
    }
    $stmt->close();
}

?><!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Cash Payment Requests</title>
    <link rel="stylesheet" href="../dashboard/style.css">
</head>
<body>
<?php include '../dashboard/header.php'; ?>
<div class="container">
    <h3>Permintaan Pembayaran Cash</h3>
    <?php if ($msg): ?><div class="alert alert-success"><?php echo htmlspecialchars($msg); ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>
    <table class="table table-striped">
        <thead>
            <tr>
                <th>ID</th><th>User</th><th>Pinjaman</th><th>Jumlah</th><th>Jatuh Tempo</th><th>Keterangan</th><th>Aksi</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($rows as $r): ?>
            <tr>
                <td><?php echo htmlspecialchars($r['id']); ?></td>
                <td><?php echo htmlspecialchars($r['id_pengguna']); ?></td>
                <td><?php echo htmlspecialchars($r['pinjaman_type']); ?></td>
                <td><?php echo number_format($r['jumlah_cicilan'] ?? 0,0,',','.'); ?></td>
                <td><?php echo htmlspecialchars($r['tanggal_jatuh_tempo']); ?></td>
                <td><?php echo nl2br(htmlspecialchars($r['keterangan'])); ?></td>
                <td>
                    <form method="post" style="display:inline">
                        <input type="hidden" name="id" value="<?php echo htmlspecialchars($r['id']); ?>">
                        <button type="button" class="btn btn-sm btn-primary" name="mark_paid" value="1" onclick="confirmMarkPaid(this)">Tandai Lunas</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php include '../dashboard/js.php'; ?>
<script>
function confirmMarkPaid(button) {
    var form = button ? button.closest('form') : null;
    if (!form) return;
    var message = 'Apakah Anda yakin ingin menandai cicilan ini sebagai lunas?';
    if (typeof showAdminConfirmationDialog === 'function') {
        showAdminConfirmationDialog({
            title: 'Konfirmasi Pelunasan',
            message: message,
            confirmText: 'Ya, Tandai Lunas',
            cancelText: 'Batal',
            confirmButtonClass: 'btn-success'
        }).then(function(confirmed) {
            if (!confirmed) return;
            var submitButton = form.querySelector('button[name="mark_paid"]');
            if (submitButton) {
                submitButton.disabled = true;
                submitButton.textContent = 'Memproses...';
            }
            form.submit();
        });
        return;
    }
    if (confirm(message)) form.submit();
}
</script>
</body>
</html>
