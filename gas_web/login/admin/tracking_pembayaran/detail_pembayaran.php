<?php
// modal detail for cicilan_pembayaran record
include "../../koneksi/config.php";
include "../../koneksi/fungsi_indotgl.php";

if (isset($_POST['id']) && is_numeric($_POST['id'])) {
    $id = intval($_POST['id']);
    $sql = $con->prepare("SELECT * FROM cicilan_pembayaran WHERE id = ? LIMIT 1");
    $sql->bind_param('i', $id);
    $sql->execute();
    $res = $sql->get_result();
    if ($res && $res->num_rows > 0) {
        $row = $res->fetch_assoc();
        
        // Map status ke label singkat
        $statusMapping = [
            'paid' => 'Lunas',
            'pending' => 'Menunggu',
            'overdue' => 'Tunggakan'
        ];
        $rawStatus = strtolower($row['status']);
        $row['status'] = isset($statusMapping[$rawStatus]) ? $statusMapping[$rawStatus] : $row['status'];
        ?>
        <form>
        <font color="black">
            <div class="form-group">
                <table width="100%" border="0" cellpadding="5" cellspacing="5">
                    <tr><td><label>ID Cicilan</label></td></tr>
                    <tr><td>
                        <input class="form-control" value="<?php echo htmlspecialchars($row['id']); ?>" readonly>
                    </td></tr>
                </table>
            </div>
            <hr/>
            <div class="form-group">
                <table width="100%" border="0" cellpadding="5" cellspacing="5">
                    <tr>
                        <td><label>ID Akun</label></td><td>&nbsp;</td>
                        <td><label>Jenis Pinjaman</label></td><td>&nbsp;</td>
                        <td><label>Cicilan Ke</label></td>
                    </tr>
                    <tr>
                        <td><input class="form-control" value="<?php echo htmlspecialchars($row['id_pengguna']); ?>" readonly></td>
                        <td>&nbsp;</td>
                        <td><input class="form-control" value="<?php echo ($row['pinjaman_type'] === 'biasa' ? 'Biasa' : 'Kredit'); ?>" readonly></td>
                        <td>&nbsp;</td>
                        <td><input class="form-control" value="<?php echo htmlspecialchars($row['no_cicilan']); ?>" readonly></td>
                    </tr>
                </table>
            </div>
            <hr/>
            <div class="form-group">
                <table width="100%" border="0" cellpadding="5" cellspacing="5">
                    <tr><td><label>Jumlah</label></td><td>&nbsp;</td>
                        <td><label>Status</label></td><td>&nbsp;</td>
                        <td><label>Jatuh Tempo</label></td>
                    </tr>
                    <tr>
                        <td><input class="form-control" value="Rp <?php echo number_format($row['jumlah_cicilan'],0,',','.'); ?>" readonly></td>
                        <td>&nbsp;</td>
                        <td><input class="form-control" value="<?php echo htmlspecialchars($row['status']); ?>" readonly></td>
                        <td>&nbsp;</td>
                        <td><input class="form-control" value="<?php echo tgl_indo($row['tanggal_pembayaran'] ? $row['tanggal_pembayaran'] : $row['tanggal_jatuh_tempo']); ?>" readonly></td>
                    </tr>
                </table>
            </div>
            <hr/>
            <div class="form-group">
                <table width="100%" border="0" cellpadding="5" cellspacing="5">
                    <tr><td><label>Keterangan</label></td></tr>
                    <tr><td><textarea class="form-control" rows="3" readonly><?php echo htmlspecialchars($row['keterangan']); ?></textarea></td></tr>
                </table>
            </div>
        </font>
        </form>
        <?php
    } else {
        echo '<div class="alert alert-warning">Data cicilan tidak ditemukan.</div>';
    }
} else {
    echo '<div class="alert alert-warning">Parameter tidak diberikan.</div>';
}
