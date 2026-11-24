<?php
header('Content-Type: application/json; charset=utf-8');
ini_set('display_errors', 0);
session_start();
require_once __DIR__ . '/../../middleware/AdminMiddleware.php';
AdminMiddleware::handle();
include __DIR__ . '/../../koneksi/config.php';

$id             = isset($_POST['id_mulai_nabung']) ? intval($_POST['id_mulai_nabung']) : 0;
$tanggal        = isset($_POST['tanggal'])         ? trim($_POST['tanggal'])           : '';
$jenis_tabungan = isset($_POST['jenis_tabungan'])  ? trim($_POST['jenis_tabungan'])    : '';
$jumlah         = isset($_POST['jumlah'])          ? floatval($_POST['jumlah'])        : 0;
$keterangan     = isset($_POST['keterangan'])      ? trim($_POST['keterangan'])        : '';

// Normalisasi format tanggal jika DD/MM/YYYY menjadi YYYY-MM-DD
if (preg_match('/^(\d{1,2})\/(\d{1,2})\/(\d{4})$/', $tanggal, $m)) {
    $tanggal = sprintf('%04d-%02d-%02d', $m[3], $m[2], $m[1]);
}

// Validasi
if (!$id) {
    echo json_encode(['success' => false, 'message' => 'ID tidak valid']);
    exit;
}
if (empty($tanggal) || empty($jenis_tabungan) || $jumlah <= 0) {
    echo json_encode(['success' => false, 'message' => 'Field wajib tidak boleh kosong']);
    exit;
}

// Ambil data LAMA sebelum diupdate untuk perbandingan + ambil status asli
$old_result = $con->query("SELECT tanggal, jenis_tabungan, jumlah, status, id_tabungan FROM mulai_nabung WHERE id_mulai_nabung = $id LIMIT 1");
if (!$old_result) {
    echo json_encode(['success' => false, 'message' => 'Gagal membaca data lama']);
    exit;
}
$old_data = $old_result->fetch_assoc();
if (!$old_data) {
    echo json_encode(['success' => false, 'message' => 'Data tidak ditemukan']);
    exit;
}

// Gunakan status dari DB (tidak bisa diubah dari luar)
$status = $con->real_escape_string($old_data['status']);

$tanggal        = $con->real_escape_string($tanggal);
$jenis_tabungan = $con->real_escape_string($jenis_tabungan);
$keterangan     = $con->real_escape_string($keterangan);

$sql = "UPDATE mulai_nabung SET
            tanggal        = '$tanggal',
            jenis_tabungan = '$jenis_tabungan',
            jumlah         = $jumlah,
            keterangan     = '$keterangan',
            updated_at     = NOW()
        WHERE id_mulai_nabung = $id";

if ($con->query($sql)) {
    if ($con->affected_rows >= 0) {

        // Cek apakah ada perubahan di 3 field yang memicu notifikasi
        $tanggal_berubah = ($old_data['tanggal'] !== $tanggal);
        $jenis_berubah   = ($old_data['jenis_tabungan'] !== $jenis_tabungan);
        $jumlah_berubah  = (floatval($old_data['jumlah']) !== floatval($jumlah));

        if ($tanggal_berubah || $jenis_berubah || $jumlah_berubah) {
            try {
                require_once __DIR__ . '/../../../flutter_api/fcm_helper.php';

                // Ambil user_id dari tabel pengguna
                $id_tabungan_raw = $old_data['id_tabungan'];
                $user_id_numeric = null;

                $col_check = $con->query("SHOW COLUMNS FROM pengguna LIKE 'id_tabungan'");
                $has_id_tabungan = ($col_check && $col_check->num_rows > 0);

                if ($has_id_tabungan) {
                    $escaped_id_tab = $con->real_escape_string($id_tabungan_raw);
                    $user_q = $con->query("SELECT id FROM pengguna WHERE id_tabungan = '$escaped_id_tab' LIMIT 1");
                } else {
                    $user_q = $con->query("SELECT id FROM pengguna WHERE id = " . intval($id_tabungan_raw) . " LIMIT 1");
                }

                if ($user_q && $user_q->num_rows > 0) {
                    $user_row        = $user_q->fetch_assoc();
                    $user_id_numeric = intval($user_row['id']);
                }

                if ($user_id_numeric) {
                    $jenis_label = preg_replace('/^\s*Tabungan\s+/i', '', trim($jenis_tabungan));
                    if (empty($jenis_label)) $jenis_label = 'Reguler';
                    $jumlah_fmt  = 'Rp ' . number_format($jumlah, 0, ',', '.');
                    $tanggal_fmt = date('d/m/Y', strtotime($tanggal));

                    $fcm_title   = 'Setoran Tabungan Diperbarui';
                    $fcm_message = 'Data setoran Tabungan ' . $jenis_label
                                 . ' sebesar ' . $jumlah_fmt
                                 . ' pada ' . $tanggal_fmt
                                 . ' telah diperbarui oleh admin.';

                    $fcm_data = [
                        'id_mulai_nabung' => (int)$id,
                        'jumlah'          => (float)$jumlah,
                        'tanggal'         => $tanggal,
                        'jenis_tabungan'  => $jenis_tabungan,
                        'jenis_transaksi' => 'setoran',
                        'type'            => 'edit_setoran',
                    ];

                    $push_ok = sendNotificationToUser(
                        $user_id_numeric,
                        'tabungan',
                        $fcm_title,
                        $fcm_message,
                        $fcm_data
                    );

                    error_log('[save_edit_masuk] FCM ' . ($push_ok ? 'SENT' : 'NOT SENT')
                        . " user={$user_id_numeric} id_mulai={$id}");
                }
            } catch (Exception $fcmEx) {
                // Non-fatal: jangan gagalkan proses edit hanya karena FCM error
                error_log('[save_edit_masuk] FCM ERROR (non-fatal): ' . $fcmEx->getMessage());
            }
        }

        echo json_encode(['success' => true, 'message' => 'Data setoran berhasil diperbarui']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Tidak ada data yang berubah']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Gagal menyimpan: ' . $con->error]);
}
