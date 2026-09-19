<?php
// admin/pinjaman_approval.php
// Admin page to approve/reject pinjaman (loan) requests
// - GET : renders HTML table of pending pinjaman
// - POST: handles approve/reject actions and returns JSON

declare(strict_types=1);

// Set PHP timezone to WIB so date() returns correct local time
date_default_timezone_set('Asia/Jakarta');

// Require auth and DB
require_once __DIR__ . '/../login/middleware/Auth.php';
if (!Auth::isAdmin()) {
    header('Location: /tabungan_gas/login/');
    exit;
}

// DB
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../flutter_api/fcm_helper.php';
if (!isset($con) || !($con instanceof mysqli)) {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        header('Content-Type: application/json; charset=utf-8');
        http_response_code(500);
        echo json_encode(['status' => false, 'message' => 'Gagal', 'error' => 'Koneksi database gagal']);
        exit;
    } else {
        $dbError = true;
    }
}

function admin_log($msg) {
    $path = __DIR__ . '/debug.log';
    $line = date('Y-m-d H:i:s') . ' ' . $msg . "\n";
    @file_put_contents($path, $line, FILE_APPEND | LOCK_EX);
}

function seed_cicilan_biasa_schedule($con, $pinjamanId, $idPengguna, $tenor, $cicilanPerBulan, $approvedAt = null) {
    $pinjamanId = (int)$pinjamanId;
    $idPengguna = (int)$idPengguna;
    $tenor = (int)$tenor;
    $cicilanPerBulan = (float)$cicilanPerBulan;
    if ($pinjamanId <= 0 || $idPengguna <= 0 || $tenor <= 0 || $cicilanPerBulan <= 0) {
        return ['success' => false, 'message' => 'Data cicilan pinjaman biasa tidak valid.'];
    }

    $dup = mysqli_query($con, "SELECT COUNT(*) AS cnt FROM cicilan_pembayaran WHERE pinjaman_biasa_id = " . $pinjamanId);
    if ($dup && ($d = mysqli_fetch_assoc($dup)) && (int)($d['cnt'] ?? 0) > 0) {
        return ['success' => true, 'inserted' => 0, 'message' => 'Jadwal cicilan sudah ada.'];
    }

    try {
        $base = new DateTime($approvedAt ?: date('Y-m-d H:i:s'));
    } catch (Throwable $e) {
        $base = new DateTime();
    }

    $dueDay = max(1, ((int)$base->format('j')) - 1);
    $safeDay = min($dueDay, 28);
    $firstDue = clone $base;
    $firstDue->setTime(0, 0, 0);
    $firstDue->setDate((int)$firstDue->format('Y'), (int)$firstDue->format('m'), $safeDay);
    if ($firstDue <= $base) {
        $firstDue->modify('+1 month');
        $firstDue->setDate((int)$firstDue->format('Y'), (int)$firstDue->format('m'), $safeDay);
    }

    $ins = mysqli_prepare($con, "INSERT INTO cicilan_pembayaran (pinjaman_type, pinjaman_biasa_id, id_pengguna, no_cicilan, jumlah_cicilan, tanggal_jatuh_tempo, status, keterangan, created_at) VALUES ('biasa', ?, ?, ?, ?, ?, 'pending', ?, NOW())");
    if (!$ins) {
        return ['success' => false, 'message' => 'Prepare insert cicilan gagal: ' . mysqli_error($con)];
    }

    $inserted = 0;
    for ($i = 1; $i <= $tenor; $i++) {
        $due = clone $firstDue;
        if ($i > 1) {
            $due->modify('+' . ($i - 1) . ' month');
            $due->setDate((int)$due->format('Y'), (int)$due->format('m'), $safeDay);
        }
        $dueDate = $due->format('Y-m-d');
        $ket = 'Cicilan ke-' . $i . ' dari ' . $tenor;
        mysqli_stmt_bind_param($ins, 'iiidss', $pinjamanId, $idPengguna, $i, $cicilanPerBulan, $dueDate, $ket);
        if (!mysqli_stmt_execute($ins)) {
            $err = mysqli_stmt_error($ins);
            mysqli_stmt_close($ins);
            return ['success' => false, 'message' => 'Insert cicilan gagal: ' . $err];
        }
        $inserted++;
    }
    mysqli_stmt_close($ins);
    return ['success' => true, 'inserted' => $inserted];
}

// If this is a POST action (approve/reject), handle and return JSON
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!Auth::isAdmin()) {
        http_response_code(403);
        echo json_encode(['status' => false, 'message' => 'Gagal', 'error' => 'Akses ditolak']);
        exit;
    }

    $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
    $data = [];
    if (stripos($contentType, 'application/json') !== false) {
        $raw = file_get_contents('php://input');
        $decoded = json_decode($raw, true);
        if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) $data = $decoded;
    } else {
        $data = $_POST;
    }

    $action = $data['action'] ?? null;
    $id = $data['id'] ?? null;
    $note = isset($data['note']) ? trim((string)$data['note']) : '';

    admin_log("Action request: action={$action} id={$id} note=" . substr($note,0,200));

    if (!in_array($action, ['approve', 'reject'], true)) {
        header('Content-Type: application/json; charset=utf-8');
        http_response_code(400);
        echo json_encode(['status' => false, 'message' => 'Gagal', 'error' => 'Action tidak valid']);
        exit;
    }
    if (!is_numeric($id) || (int)$id <= 0) {
        header('Content-Type: application/json; charset=utf-8');
        http_response_code(400);
        echo json_encode(['status' => false, 'message' => 'Gagal', 'error' => 'ID tidak valid']);
        exit;
    }
    $id = (int)$id;

    $hasApprovedAt = false;
    $colSql = "SELECT COUNT(*) as cnt FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'pinjaman_biasa' AND COLUMN_NAME = 'approved_at'";
    $colRes = mysqli_query($con, $colSql);
    if ($colRes) {
        $colRow = mysqli_fetch_assoc($colRes);
        if ($colRow && (int)$colRow['cnt'] > 0) $hasApprovedAt = true;
    }

    $statusVal = ($action === 'approve') ? 'approved' : 'rejected';
    if ($action === 'approve' && $hasApprovedAt) {
        $sql = "UPDATE pinjaman_biasa SET status = ?, approved_at = NOW(), catatan_admin = ? WHERE id = ? AND status = 'pending'";
    } else {
        $sql = "UPDATE pinjaman_biasa SET status = ?, catatan_admin = ? WHERE id = ? AND status = 'pending'";
    }

    $stmt = mysqli_prepare($con, $sql);
    if (!$stmt) {
        header('Content-Type: application/json; charset=utf-8');
        http_response_code(500);
        $err = mysqli_error($con);
        admin_log("Prepare failed: {$err}");
        echo json_encode(['status' => false, 'message' => 'Gagal', 'error' => 'Prepare statement gagal: ' . $err]);
        exit;
    }
    mysqli_stmt_bind_param($stmt, 'ssi', $statusVal, $note, $id);
    if (!mysqli_stmt_execute($stmt)) {
        $err = mysqli_stmt_error($stmt);
        mysqli_stmt_close($stmt);
        header('Content-Type: application/json; charset=utf-8');
        admin_log("Execute failed: {$err}");
        http_response_code(500);
        echo json_encode(['status' => false, 'message' => 'Gagal', 'error' => $err]);
        exit;
    }
    $affected = mysqli_stmt_affected_rows($stmt);
    mysqli_stmt_close($stmt);

    if ($affected > 0) {
        $notified = false;

        // [PERUBAHAN] Tambah kolom metode di query fetch
        $stmt2 = mysqli_prepare($con, "SELECT id_pengguna, jumlah_pinjaman AS amount, tenor, cicilan_per_bulan, metode, approved_at FROM pinjaman_biasa WHERE id = ? LIMIT 1");
        if ($stmt2) {
            mysqli_stmt_bind_param($stmt2, 'i', $id);
            if (mysqli_stmt_execute($stmt2)) {
                mysqli_stmt_bind_result($stmt2, $pid_user, $pamount, $ptenor, $pcicilan, $pmetode, $papproved_at);
                if (mysqli_stmt_fetch($stmt2)) {
                    $pid_user = (int)$pid_user;
                    $pamount = (int)$pamount;
                    $ptenor = (int)$ptenor;
                    $pcicilan = (float)$pcicilan;
                    $pmetode = $pmetode ?? 'tunai_kantor';
                    $amountStr = 'Rp ' . number_format($pamount, 0, ',', '.');
                    $tenorStr = $ptenor > 0 ? $ptenor . ' bulan' : '';

                    if ($action === 'approve') {
                        $title = 'Pengajuan Pinjaman Disetujui';
                        $message_n = 'Pengajuan Pinjaman sebesar ' . $amountStr . ($ptenor > 0 ? ' untuk tenor ' . $tenorStr : '') . ' disetujui, silahkan cek saldo anda di halaman dashboard.';
                        $notifStatus = 'berhasil';

                        // [PERUBAHAN] Update saldo bebas hanya jika metode = saldo_bebas
                        if ($pmetode === 'saldo_bebas') {
                            $updateSaldo = mysqli_prepare($con, "UPDATE pengguna SET saldo = saldo + ? WHERE id = ?");
                            if ($updateSaldo) {
                                mysqli_stmt_bind_param($updateSaldo, 'di', $pamount, $pid_user);
                                mysqli_stmt_execute($updateSaldo);
                                mysqli_stmt_close($updateSaldo);
                                admin_log("Saldo bebas user id={$pid_user} ditambah {$pamount} (metode saldo_bebas)");
                            }
                        } else {
                            // tunai_kantor: user ambil uang tunai ke kantor, saldo bebas tidak berubah
                            admin_log("Metode tunai_kantor, saldo bebas user id={$pid_user} tidak berubah");
                        }

                    } else {
                        $title = 'Pengajuan Pinjaman Ditolak';
                        $message_n = 'Pengajuan Pinjaman Anda sebesar ' . $amountStr . ($ptenor > 0 ? ' untuk tenor ' . $tenorStr : '') . ' ditolak, silahkan hubungi admin untuk informasi lebih lanjut.';
                        if (!empty($note)) $message_n .= ' Alasan: ' . trim($note);
                        $notifStatus = 'ditolak';
                    }

                    if (file_exists(__DIR__ . '/../flutter_api/notif_helper.php')) {
                        require_once __DIR__ . '/../flutter_api/notif_helper.php';
                        if (function_exists('safe_create_notification')) {
                            @safe_create_notification($con, $pid_user, 'pinjaman', $title, $message_n, json_encode(['id' => $id, 'amount' => $pamount, 'tenor' => $ptenor, 'action' => $action, 'status' => $notifStatus]));
                            $notified = true;
                        }
                    }

                    if (function_exists('sendFCMNotificationToUser')) {
                        try {
                            $fcmType = $action === 'approve' ? 'admin_approval' : 'admin_rejection';
                            sendFCMNotificationToUser($con, $pid_user, $title, $message_n, [
                                'type' => $fcmType,
                                'id_pinjaman' => $id,
                                'amount' => $pamount,
                                'tenor' => $ptenor,
                                'status' => $statusVal,
                            ]);
                        } catch (Throwable $_fcmErr) {
                            admin_log('fcm send failed pinjaman_biasa id=' . $id . ' err=' . $_fcmErr->getMessage());
                        }
                    }

                    if (file_exists(__DIR__ . '/../flutter_api/transaksi_helper.php')) {
                        require_once __DIR__ . '/../flutter_api/transaksi_helper.php';
                        if (function_exists('record_transaction')) {
                            $txPayload = [
                                'id_pengguna' => $pid_user,
                                'jenis_transaksi' => 'pinjaman_biasa',
                                'jumlah' => $pamount,
                                'saldo_sebelum' => 0,
                                'saldo_sesudah' => 0,
                                'keterangan' => $message_n,
                                'tanggal' => date('Y-m-d H:i:s'),
                                'status' => $statusVal
                            ];
                            @record_transaction($con, $txPayload);
                        }
                    }

                    if ($action === 'approve') {
                        if ($pcicilan <= 0 && $ptenor > 0) {
                            $pcicilan = round($pamount / $ptenor, 2);
                        }
                        $seed = seed_cicilan_biasa_schedule($con, $id, $pid_user, $ptenor, $pcicilan, $papproved_at);
                        if (empty($seed['success'])) {
                            admin_log('seed cicilan gagal id=' . $id . ' err=' . ($seed['message'] ?? 'unknown'));
                        }
                    }
                }
            }
            mysqli_stmt_close($stmt2);
        }

        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['status' => true, 'message' => 'Pinjaman berhasil di' . ($action === 'approve' ? 'approve' : 'reject')]);
        admin_log("Action success: {$action} id={$id} affected={$affected} notified=" . ($notified?1:0));
        exit;
    }

    header('Content-Type: application/json; charset=utf-8');
    http_response_code(400);
    admin_log("Action no-change: {$action} id={$id}");
    echo json_encode(['status' => false, 'message' => 'Gagal', 'error' => 'Pinjaman tidak ditemukan atau bukan status pending']);
    exit;
}

// GET: render admin page (HTML)
$rows = [];
if (!isset($dbError)) {
    $q = "SELECT id, id_pengguna, jumlah_pinjaman, tenor, tujuan_penggunaan, metode, created_at, catatan_admin FROM pinjaman_biasa WHERE status = 'pending' ORDER BY created_at ASC";
    $res = mysqli_query($con, $q);
    if ($res) {
        while ($r = mysqli_fetch_assoc($res)) {
            $rows[] = $r;
        }
        mysqli_free_result($res);
    }
}
?><!doctype html>
<html lang="en">
<head>
<meta charset="utf-8" />
<meta name="viewport" content="width=device-width,initial-scale=1" />
<title>Approval Pinjaman - Admin</title>
<style>
body{font-family:Arial,Helvetica,sans-serif;margin:20px}
table{border-collapse:collapse;width:100%}
th,td{border:1px solid #ddd;padding:8px}
th{background:#f4f4f4}
.button{padding:6px 10px;border:0;border-radius:4px;cursor:pointer}
.btn-approve{background:#28a745;color:#fff}
.btn-reject{background:#dc3545;color:#fff}
.notice{margin:10px 0;padding:10px;border-radius:4px}
.notice.success{background:#e6ffed;border:1px solid #b7f0c1}
.notice.error{background:#ffe6e6;border:1px solid #f0b7b7}
.badge-saldo{background:#17a2b8;color:#fff;padding:2px 6px;border-radius:4px;font-size:12px}
.badge-tunai{background:#fd7e14;color:#fff;padding:2px 6px;border-radius:4px;font-size:12px}
</style>
</head>
<body>
<h1>Approval Pengajuan Pinjaman (Admin)</h1>
<?php if (isset($dbError) && $dbError): ?>
<div class="notice error">Koneksi database tidak tersedia.</div>
<?php endif; ?>
<table>
<thead>
<tr><th>ID</th><th>id_pengguna</th><th>jumlah_pinjaman</th><th>tenor</th><th>tujuan_penggunaan</th><th>Metode</th><th>created_at</th><th>aksi</th></tr>
</thead>
<tbody>
<?php if (empty($rows)): ?>
<tr><td colspan="8" style="text-align:center">Tidak ada pengajuan pending.</td></tr>
<?php endif; ?>
<?php foreach ($rows as $r): ?>
<tr data-id="<?php echo htmlspecialchars($r['id'], ENT_QUOTES); ?>">
<td><?php echo htmlspecialchars($r['id']); ?></td>
<td><?php echo htmlspecialchars($r['id_pengguna']); ?></td>
<td><?php echo htmlspecialchars($r['jumlah_pinjaman']); ?></td>
<td><?php echo htmlspecialchars($r['tenor']); ?></td>
<td><?php echo htmlspecialchars($r['tujuan_penggunaan']); ?></td>
<td>
    <?php if (($r['metode'] ?? '') === 'saldo_bebas'): ?>
        <span class="badge-saldo">Saldo Bebas</span>
    <?php else: ?>
        <span class="badge-tunai">Tunai Kantor</span>
    <?php endif; ?>
</td>
<td><?php echo htmlspecialchars($r['created_at']); ?></td>
<td>
<button class="button btn-approve" data-action="approve">Approve</button>
<button class="button btn-reject" data-action="reject">Reject</button>
</td>
</tr>
<?php endforeach; ?>
</tbody>
</table>

<div id="msg"></div>

<script>
function showMsg(html, cls){
    var el = document.getElementById('msg');
    el.innerHTML = '<div class="notice '+(cls||'')+'">'+html+'</div>';
    setTimeout(function(){el.innerHTML='';}, 4000);
}

document.addEventListener('click', function(e){
    var btn = e.target.closest('button[data-action]');
    if (!btn) return;
    var tr = btn.closest('tr');
    var id = tr.getAttribute('data-id');
    var action = btn.getAttribute('data-action');
    var note = prompt('Catatan admin (opsional):');
    if (!confirm('Yakin ingin '+action+' pinjaman ID '+id+'?')) return;

    fetch('', {
        method: 'POST',
        headers: {'Content-Type':'application/json'},
        body: JSON.stringify({action: action, id: id, note: note})
    }).then(function(res){
        return res.json();
    }).then(function(json){
        if (json.status) {
            showMsg(json.message, 'success');
            tr.parentNode.removeChild(tr);
        } else {
            showMsg(json.error || json.message, 'error');
        }
    }).catch(function(err){
        showMsg('Request gagal: '+err.message, 'error');
    });
});
</script>
</body>
</html>