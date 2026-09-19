<?php
include "../../koneksi/config.php";
include "../../koneksi/fungsi_indotgl.php";

if (isset($_POST['id_transaksi']) && is_numeric($_POST['id_transaksi'])) {
    $id_trans = intval($_POST['id_transaksi']);
    $sql = $con->query("SELECT id_transaksi, id_pengguna, jenis_transaksi, jumlah, keterangan, tanggal, status FROM transaksi WHERE id_transaksi = $id_trans LIMIT 1");

    if ($sql && $sql->num_rows > 0) {
        $row = $sql->fetch_assoc();

        // Ambil nama & no_hp pengguna
        $nama_pengguna = '-';
        $no_hp = '-';
        $id_peng = intval($row['id_pengguna']);
        if ($id_peng > 0) {
            $cols = [];
            $rc = $con->query("SHOW COLUMNS FROM pengguna");
            if ($rc) while ($f = $rc->fetch_assoc()) $cols[] = $f['Field'];
            $nama_col = in_array('nama_lengkap', $cols) ? 'nama_lengkap' : (in_array('nama', $cols) ? 'nama' : null);
            $hp_col   = in_array('no_hp', $cols) ? 'no_hp' : (in_array('no_telepon', $cols) ? 'no_telepon' : null);
            $sel = [];
            if ($nama_col) $sel[] = $nama_col . ' AS nama_pengguna';
            if ($hp_col)   $sel[] = $hp_col . ' AS no_hp';
            if (!empty($sel)) {
                $rp = $con->query("SELECT " . implode(', ', $sel) . " FROM pengguna WHERE id = $id_peng LIMIT 1");
                if ($rp && $rp->num_rows > 0) {
                    $prow = $rp->fetch_assoc();
                    $nama_pengguna = !empty($prow['nama_pengguna']) ? htmlspecialchars($prow['nama_pengguna']) : '-';
                    $no_hp = !empty($prow['no_hp']) ? htmlspecialchars($prow['no_hp']) : '-';
                }
            }
        }

        $jenis   = $row['jenis_transaksi'] === 'transfer_masuk' ? 'Transfer Masuk' : 'Transfer Keluar';
        $jumlah  = 'Rp ' . number_format($row['jumlah'], 0, ',', '.');
        $tanggal = tgl_indo($row['tanggal']);
        $keterangan = !empty($row['keterangan']) ? htmlspecialchars($row['keterangan']) : '-';

        // Status
        $status = strtolower(trim($row['status'] ?? ''));
        $statusMap = [
            'approved'  => ['label' => 'Berhasil', 'color' => '#16a34a', 'bg' => '#dcfce7'],
            'success'   => ['label' => 'Berhasil', 'color' => '#16a34a', 'bg' => '#dcfce7'],
            'completed' => ['label' => 'Berhasil', 'color' => '#16a34a', 'bg' => '#dcfce7'],
            'rejected'  => ['label' => 'Ditolak',  'color' => '#dc2626', 'bg' => '#fee2e2'],
            'failed'    => ['label' => 'Ditolak',  'color' => '#dc2626', 'bg' => '#fee2e2'],
            'pending'   => ['label' => 'Menunggu', 'color' => '#d97706', 'bg' => '#fef3c7'],
        ];
        $s = $statusMap[$status] ?? ['label' => ucfirst($status ?: '-'), 'color' => '#6b7280', 'bg' => '#f3f4f6'];
        $statusBadge = '<span style="padding:3px 10px;border-radius:12px;font-size:12px;font-weight:600;background:'.$s['bg'].';color:'.$s['color'].';">'.$s['label'].'</span>';

        $isMasuk = $row['jenis_transaksi'] === 'transfer_masuk';
        $jenisBadge = '<span style="padding:3px 10px;border-radius:12px;font-size:12px;font-weight:600;background:'.($isMasuk?'#dbeafe':'#fce7f3').';color:'.($isMasuk?'#1d4ed8':'#be185d').';">'.$jenis.'</span>';
        ?>

        <style>
          .dtl-row { display:flex; justify-content:space-between; align-items:center; padding:10px 0; border-bottom:1px solid #f3f4f6; gap:12px; }
          .dtl-row:last-child { border-bottom:none; }
          .dtl-label { font-size:13px; color:#9ca3af; font-weight:400; white-space:nowrap; }
          .dtl-value { font-size:13px; color:#111827; font-weight:600; text-align:right; word-break:break-word; }
          .dtl-divider { border:none; border-top:1px solid #f3f4f6; margin:4px 0; }
        </style>

        <!-- Nominal -->
        <div style="text-align:center; padding:8px 0 20px; border-bottom:1px solid #f3f4f6; margin-bottom:16px;">
          <div style="font-size:11px; color:#9ca3af; text-transform:uppercase; letter-spacing:0.8px; margin-bottom:6px;">Jumlah Transfer</div>
          <div style="font-size:26px; font-weight:800; color:#111827; letter-spacing:-0.5px;"><?php echo $jumlah; ?></div>
          <div style="margin-top:8px;"><?php echo $jenisBadge; ?></div>
        </div>

        <!-- Pengguna -->
        <div class="dtl-row">
          <span class="dtl-label">Nama Pengguna</span>
          <span class="dtl-value"><?php echo $nama_pengguna; ?></span>
        </div>
        <div class="dtl-row">
          <span class="dtl-label">Nomor HP</span>
          <span class="dtl-value"><?php echo $no_hp; ?></span>
        </div>

        <hr class="dtl-divider" style="margin:8px 0;">

        <!-- Transaksi -->
        <div class="dtl-row">
          <span class="dtl-label">Status</span>
          <span class="dtl-value"><?php echo $statusBadge; ?></span>
        </div>
        <div class="dtl-row">
          <span class="dtl-label">Tanggal</span>
          <span class="dtl-value"><?php echo $tanggal; ?></span>
        </div>
        <div style="padding:10px 0;">
          <div style="font-size:13px; color:#9ca3af; margin-bottom:6px;">Keterangan</div>
          <div style="font-size:13px; color:#374151; line-height:1.6; background:#f9fafb; border-radius:8px; padding:10px 12px;"><?php echo $keterangan; ?></div>
        </div>

        <?php
    } else {
        echo '<div class="alert alert-warning">Data transaksi tidak ditemukan.</div>';
    }

} elseif (isset($_POST['no_transfer'])) {
    $no_transfer = $con->real_escape_string($_POST['no_transfer']);
    $sql = $con->query("SELECT * FROM t_transfer WHERE no_transfer = '$no_transfer'");
    if ($sql && $sql->num_rows > 0) {
        while ($row = $sql->fetch_assoc()) { ?>
            <style>
              .dtl-row { display:flex; justify-content:space-between; align-items:center; padding:10px 0; border-bottom:1px solid #f3f4f6; gap:12px; }
              .dtl-row:last-child { border-bottom:none; }
              .dtl-label { font-size:13px; color:#9ca3af; font-weight:400; white-space:nowrap; }
              .dtl-value { font-size:13px; color:#111827; font-weight:600; text-align:right; word-break:break-word; }
            </style>
            <div style="text-align:center; padding:8px 0 20px; border-bottom:1px solid #f3f4f6; margin-bottom:16px;">
              <div style="font-size:11px; color:#9ca3af; text-transform:uppercase; letter-spacing:0.8px; margin-bottom:6px;">Nominal Transfer</div>
              <div style="font-size:26px; font-weight:800; color:#111827;">Rp <?php echo number_format($row['nominal']); ?></div>
            </div>
            <div class="dtl-row">
              <span class="dtl-label">Nama Pengirim</span>
              <span class="dtl-value"><?php echo htmlspecialchars($row['nama_pengirim']); ?></span>
            </div>
            <div class="dtl-row">
              <span class="dtl-label">Nama Penerima</span>
              <span class="dtl-value"><?php echo htmlspecialchars($row['nama_penerima']); ?></span>
            </div>
            <div style="padding:10px 0;">
              <div style="font-size:13px; color:#9ca3af; margin-bottom:6px;">Keterangan</div>
              <div style="font-size:13px; color:#374151; line-height:1.6; background:#f9fafb; border-radius:8px; padding:10px 12px;"><?php echo htmlspecialchars($row['keterangan']); ?></div>
            </div>
        <?php }
    } else {
        echo '<div class="alert alert-warning">Data transfer tidak ditemukan.</div>';
    }
} else {
    echo '<div class="alert alert-warning">Parameter tidak diberikan.</div>';
}
?>