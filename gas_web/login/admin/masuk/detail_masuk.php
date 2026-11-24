<?php
// koneksi
include "../../koneksi/config.php";

// Only accept POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo '<div class="text-danger">Permintaan tidak valid.</div>';
    exit;
}

if (empty($_POST['no_masuk'])) {
    echo '<div class="text-danger">Parameter <strong>no_masuk</strong> dibutuhkan.</div>';
    exit;
}

$no_masuk = intval($_POST['no_masuk']);

// Ambil data mulai_nabung sesuai id_mulai_nabung
$stmt = $con->prepare("SELECT id_mulai_nabung, tanggal, created_at, nama_pengguna, nomor_hp, jenis_tabungan, jumlah, keterangan, status FROM mulai_nabung WHERE id_mulai_nabung = ? LIMIT 1");
if (!$stmt) {
    echo '<div class="text-danger">Gagal menyiapkan query: ' . htmlspecialchars($con->error) . '</div>';
    exit;
}
$stmt->bind_param('i', $no_masuk);
$stmt->execute();
$res = $stmt->get_result();
if (!$res || $res->num_rows === 0) {
    echo '<div class="text-warning">Data tidak ditemukan.</div>';
    $stmt->close();
    exit;
}
$row = $res->fetch_assoc();
$stmt->close();

// Format tanggal dan jumlah
$tgl_source = !empty($row['created_at']) ? $row['created_at'] : $row['tanggal'];
$tanggal = (!empty($tgl_source) && $tgl_source !== '0000-00-00' && $tgl_source !== '0000-00-00 00:00:00') ? date('d M Y, H:i', strtotime($tgl_source)) . ' WIB' : '-';
$jumlah = 'Rp ' . number_format(floatval($row['jumlah']), 0, ',', '.');
$status = htmlspecialchars(ucfirst($row['status'] ?? '-'));
$keterangan = htmlspecialchars($row['keterangan'] ?? '-');
?>

<!-- Detail Modal Content -->
<div>
    <div class="form-group-item">
        <label class="form-label-modern">No. Transaksi</label>
        <input class="form-control-modern" value="#<?php echo htmlspecialchars($row['id_mulai_nabung']); ?>" readonly>
    </div>

    <div class="form-group-item">
        <label class="form-label-modern">Waktu Transaksi</label>
        <input class="form-control-modern" value="<?php echo $tanggal; ?>" readonly>
    </div>

    <div class="form-group-item">
        <label class="form-label-modern">Nama Pengguna</label>
        <input class="form-control-modern" value="<?php echo htmlspecialchars($row['nama_pengguna']); ?>" readonly>
    </div>

    <div class="form-group-item">
        <label class="form-label-modern">No. WhatsApp / HP</label>
        <input class="form-control-modern" value="<?php echo htmlspecialchars($row['nomor_hp']); ?>" readonly>
    </div>

    <div class="form-group-item">
        <label class="form-label-modern">Jenis Tabungan</label>
        <input class="form-control-modern" value="<?php echo htmlspecialchars($row['jenis_tabungan']); ?>" readonly>
    </div>

    <div class="form-group-item">
        <label class="form-label-modern">Nominal Setoran</label>
        <input class="form-control-modern" style="font-weight:700; color:#FF5F0A;" value="<?php echo $jumlah; ?>" readonly>
    </div>

    <div class="form-group-item">
        <label class="form-label-modern">Status</label>
        <input class="form-control-modern" value="<?php echo $status; ?>" readonly>
    </div>

    <div class="form-group-item">
        <label class="form-label-modern">Keterangan</label>
        <textarea class="form-control-modern" rows="2" readonly><?php echo $keterangan; ?></textarea>
    </div>
</div>
