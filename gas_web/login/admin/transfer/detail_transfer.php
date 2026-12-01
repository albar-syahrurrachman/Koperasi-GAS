<?php
// ============================================================================
// DETAIL TRANSAKSI TRANSFER - ENTERPRISE FINTECH RECEIPT MODAL
// Konsisten 100% dengan Design System Koperasi GAS
// ============================================================================

include "../../koneksi/config.php";
include "../../koneksi/fungsi_indotgl.php";

// Load storage config untuk secret HMAC foto profil
$storageCandidates = [
    realpath(__DIR__ . '/../../../flutter_api/storage_config.php'),
    realpath(dirname(__DIR__, 2) . '/flutter_api/storage_config.php'),
    realpath(dirname(__DIR__, 3) . '/flutter_api/storage_config.php')
];
foreach ($storageCandidates as $s) {
    if ($s && file_exists($s)) {
        require_once $s;
        break;
    }
}

if (!function_exists('getDetailUserPhotoUrl')) {
    function getDetailUserPhotoUrl($userId, $filename) {
        if (empty($filename) || empty($userId)) return null;
        $secret = defined('PROFILE_IMAGE_SECRET') ? PROFILE_IMAGE_SECRET : 'dev-change-this-secret';
        $exp = time() + 86400;
        $payload = $userId . ':' . $filename . ':' . $exp;
        $sig = hash_hmac('sha256', $payload, $secret);
        return '/gas_web/login/user/foto_profil_image.php?id=' . urlencode($userId) . '&exp=' . $exp . '&sig=' . $sig;
    }
}

if (isset($_POST['id_transaksi']) && is_numeric($_POST['id_transaksi'])) {
    $id_trans = intval($_POST['id_transaksi']);
    $sql = $con->query("SELECT id_transaksi, id_pengguna, jenis_transaksi, jumlah, keterangan, tanggal, status FROM transaksi WHERE id_transaksi = $id_trans LIMIT 1");

    if ($sql && $sql->num_rows > 0) {
        $row = $sql->fetch_assoc();

        // Ambil nama, no_hp, & foto_profil pengguna secara aman
        $nama_pengguna = 'Anggota #' . intval($row['id_pengguna']);
        $no_hp = '-';
        $foto_profil = null;
        $id_peng = intval($row['id_pengguna']);

        if ($id_peng > 0) {
            $cols = [];
            $rc = $con->query("SHOW COLUMNS FROM pengguna");
            if ($rc) {
                while ($f = $rc->fetch_assoc()) $cols[] = $f['Field'];
            }
            $nama_col = in_array('nama_lengkap', $cols) ? 'nama_lengkap' : (in_array('nama', $cols) ? 'nama' : null);
            $hp_col   = in_array('no_hp', $cols) ? 'no_hp' : (in_array('no_telepon', $cols) ? 'no_telepon' : null);
            $foto_col = in_array('foto_profil', $cols) ? 'foto_profil' : null;

            $sel = [];
            if ($nama_col) $sel[] = $nama_col . ' AS nama_pengguna';
            if ($hp_col)   $sel[] = $hp_col . ' AS no_hp';
            if ($foto_col) $sel[] = $foto_col . ' AS foto_profil';

            if (!empty($sel)) {
                $rp = $con->query("SELECT " . implode(', ', $sel) . " FROM pengguna WHERE id = $id_peng LIMIT 1");
                if ($rp && $rp->num_rows > 0) {
                    $prow = $rp->fetch_assoc();
                    if (!empty($prow['nama_pengguna'])) $nama_pengguna = trim($prow['nama_pengguna']);
                    if (!empty($prow['no_hp'])) $no_hp = trim($prow['no_hp']);
                    if (!empty($prow['foto_profil'])) $foto_profil = $prow['foto_profil'];
                }
            }
        }

        if (strncmp($no_hp, '62', 2) === 0) $no_hp = '0' . substr($no_hp, 2);
        $phoneClean = preg_replace('/\D/', '', $no_hp);
        $waNumber = $phoneClean !== '' ? (strpos($phoneClean, '0') === 0 ? '62' . substr($phoneClean, 1) : $phoneClean) : '';

        $initial = strtoupper(substr($nama_pengguna, 0, 1));
        if ($initial === '') $initial = 'A';
        $fotoUrl = getDetailUserPhotoUrl($id_peng, $foto_profil);

        $isMasuk = ($row['jenis_transaksi'] === 'transfer_masuk');
        $jenisLabel = $isMasuk ? 'Transfer Masuk' : 'Transfer Keluar';
        $jumlahFmt = ($isMasuk ? '+' : '') . 'Rp ' . number_format((float)$row['jumlah'], 0, ',', '.');

        // Format tanggal & jam WIB
        $ts = strtotime($row['tanggal'] ?? '');
        $tanggalFmt = tgl_indo($row['tanggal']);
        if ($ts !== false) {
            $tanggalFmt .= ', ' . date('H:i', $ts) . ' WIB';
        }

        $keterangan = !empty($row['keterangan']) ? trim($row['keterangan']) : 'Tidak ada catatan tambahan.';

        // Status mapping konsisten dengan Rekap Transfer
        $status = strtolower(trim($row['status'] ?? ''));
        if (in_array($status, ['approved', 'success', 'berhasil', 'completed', 'done'], true)) {
            $statusLabel = 'Berhasil';
            $statusBg = '#ECFDF3';
            $statusColor = '#027A48';
            $statusBorder = '#A6F4C5';
        } elseif (in_array($status, ['rejected', 'failed', 'gagal', 'ditolak'], true)) {
            $statusLabel = 'Ditolak';
            $statusBg = '#FEF3F2';
            $statusColor = '#B42318';
            $statusBorder = '#FECDCA';
        } else {
            $statusLabel = 'Menunggu';
            $statusBg = '#FFFAEB';
            $statusColor = '#B54708';
            $statusBorder = '#FEDF89';
        }

        $trxRef = 'TRX-' . str_pad($id_trans, 6, '0', STR_PAD_LEFT);
        ?>

        <style>
          .dtl-hero {
            background: <?php echo $isMasuk ? 'linear-gradient(135deg, #F6FEF9 0%, #FFFFFF 100%)' : 'linear-gradient(135deg, #FFF9F5 0%, #FFFFFF 100%)'; ?>;
            border: 1px solid <?php echo $isMasuk ? '#D1FADF' : '#FFE4D6'; ?>;
            border-radius: 12px;
            padding: 20px 16px;
            text-align: center;
            margin-bottom: 18px;
          }
          .dtl-hero-icon {
            width: 44px;
            height: 44px;
            border-radius: 50%;
            margin: 0 auto 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 16px;
            background: <?php echo $isMasuk ? '#ECFDF3' : '#FFF0E6'; ?>;
            color: <?php echo $isMasuk ? '#027A48' : '#EA580C'; ?>;
            border: 1px solid <?php echo $isMasuk ? '#A6F4C5' : '#FFD6BA'; ?>;
          }
          .dtl-hero-amount {
            font-size: 28px;
            font-weight: 800;
            letter-spacing: -0.6px;
            color: <?php echo $isMasuk ? '#027A48' : '#101828'; ?>;
            line-height: 1.2;
          }
          .dtl-user-card {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 12px 14px;
            background: #F9FAFB;
            border: 1px solid #EAECF0;
            border-radius: 10px;
            margin-bottom: 16px;
          }
          .dtl-list-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 11px 0;
            border-bottom: 1px solid #F2F4F7;
            gap: 12px;
          }
          .dtl-list-row:last-of-type {
            border-bottom: none;
          }
          .dtl-list-label {
            font-size: 12.5px;
            color: #667085;
            font-weight: 500;
            white-space: nowrap;
          }
          .dtl-list-value {
            font-size: 13px;
            color: #101828;
            font-weight: 600;
            text-align: right;
            word-break: break-word;
          }
          .dtl-note-box {
            margin-top: 10px;
            text-align: left;
          }
          .dtl-note-label {
            font-size: 12px;
            font-weight: 600;
            color: #475467;
            margin-bottom: 6px;
          }
          .dtl-note-content {
            font-size: 12.5px;
            color: #344054;
            line-height: 1.55;
            background: #F9FAFB;
            border: 1px solid #EAECF0;
            border-radius: 8px;
            padding: 10px 12px;
          }
        </style>

        <!-- 1. Hero Nominal Receipt -->
        <div class="dtl-hero">
          <div class="dtl-hero-icon">
            <i class="fa-solid <?php echo $isMasuk ? 'fa-arrow-down' : 'fa-arrow-up'; ?>"></i>
          </div>
          <div style="font-size:11px; font-weight:700; color:#667085; text-transform:uppercase; letter-spacing:0.6px; margin-bottom:4px;">
            Jumlah Transfer
          </div>
          <div class="dtl-hero-amount"><?php echo htmlspecialchars($jumlahFmt, ENT_QUOTES, 'UTF-8'); ?></div>
          <div class="d-flex align-items-center justify-content-center gap-2 mt-3 flex-wrap">
            <span style="display:inline-flex; align-items:center; gap:5px; padding:4px 10px; border-radius:6px; font-size:11.5px; font-weight:600; background:<?php echo $isMasuk ? '#ECFDF3' : '#FFF4ED'; ?>; color:<?php echo $isMasuk ? '#027A48' : '#C4320A'; ?>; border:1px solid <?php echo $isMasuk ? '#A6F4C5' : '#FFD6BA'; ?>;">
              <i class="fa-solid <?php echo $isMasuk ? 'fa-arrow-down' : 'fa-arrow-up'; ?>" style="font-size:10px;"></i>
              <?php echo $jenisLabel; ?>
            </span>
            <span style="display:inline-flex; align-items:center; gap:6px; padding:4px 10px; border-radius:999px; font-size:11.5px; font-weight:600; background:<?php echo $statusBg; ?>; color:<?php echo $statusColor; ?>; border:1px solid <?php echo $statusBorder; ?>;">
              <span style="width:6px; height:6px; border-radius:50%; background:currentColor; display:inline-block;"></span>
              <?php echo $statusLabel; ?>
            </span>
          </div>
        </div>

        <!-- 2. Info Anggota Card -->
        <div class="dtl-user-card">
          <div class="d-flex align-items-center gap-3">
            <?php if ($fotoUrl): ?>
              <div style="flex-shrink:0;">
                <img src="<?php echo htmlspecialchars($fotoUrl, ENT_QUOTES, 'UTF-8'); ?>"
                     alt="<?php echo htmlspecialchars($nama_pengguna, ENT_QUOTES, 'UTF-8'); ?>"
                     style="width:40px; height:40px; border-radius:50%; object-fit:cover; border:1.5px solid #EAECF0; display:block;"
                     onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                <div style="width:40px; height:40px; border-radius:50%; background:#FFF4ED; color:#EA580C; font-weight:800; font-size:14px; display:none; align-items:center; justify-content:center; border:1.5px solid #FFD6BA;">
                  <?php echo htmlspecialchars($initial, ENT_QUOTES, 'UTF-8'); ?>
                </div>
              </div>
            <?php else: ?>
              <div style="width:40px; height:40px; border-radius:50%; background:#FFF4ED; color:#EA580C; font-weight:800; font-size:14px; display:flex; align-items:center; justify-content:center; border:1.5px solid #FFD6BA; flex-shrink:0;">
                <?php echo htmlspecialchars($initial, ENT_QUOTES, 'UTF-8'); ?>
              </div>
            <?php endif; ?>
            <div style="text-align:left;">
              <div style="font-size:13.5px; font-weight:700; color:#101828; line-height:1.3;">
                <?php echo htmlspecialchars($nama_pengguna, ENT_QUOTES, 'UTF-8'); ?>
              </div>
              <div style="font-size:12px; color:#667085; margin-top:2px;">
                <?php if ($waNumber !== ''): ?>
                  <a href="https://wa.me/<?php echo $waNumber; ?>" target="_blank" style="color:#475467; text-decoration:none; display:inline-flex; align-items:center; gap:4px;">
                    <i class="fa-brands fa-whatsapp" style="color:#12B76A; font-size:12px;"></i>
                    <?php echo htmlspecialchars($no_hp, ENT_QUOTES, 'UTF-8'); ?>
                  </a>
                <?php else: ?>
                  <span>ID Akun #<?php echo $id_peng; ?></span>
                <?php endif; ?>
              </div>
            </div>
          </div>
          <span style="font-family:monospace; font-size:11.5px; font-weight:600; color:#475467; background:#FFFFFF; border:1px solid #EAECF0; padding:4px 8px; border-radius:6px;">
            #<?php echo $trxRef; ?>
          </span>
        </div>

        <!-- 3. Rincian Transaksi -->
        <div class="dtl-list-row">
          <span class="dtl-list-label">Waktu Transaksi</span>
          <span class="dtl-list-value"><?php echo htmlspecialchars($tanggalFmt, ENT_QUOTES, 'UTF-8'); ?></span>
        </div>
        <div class="dtl-list-row">
          <span class="dtl-list-label">Jenis Arus Dana</span>
          <span class="dtl-list-value"><?php echo $jenisLabel; ?></span>
        </div>
        <div class="dtl-list-row">
          <span class="dtl-list-label">Status Transaksi</span>
          <span class="dtl-list-value" style="color:<?php echo $statusColor; ?>;"><?php echo $statusLabel; ?></span>
        </div>

        <!-- 4. Keterangan -->
        <div class="dtl-note-box">
          <div class="dtl-note-label">Keterangan</div>
          <div class="dtl-note-content"><?php echo htmlspecialchars($keterangan, ENT_QUOTES, 'UTF-8'); ?></div>
        </div>

        <?php
    } else {
        echo '<div class="alert alert-warning mb-0">Data transaksi tidak ditemukan.</div>';
    }

} elseif (isset($_POST['no_transfer'])) {
    $no_transfer = $con->real_escape_string($_POST['no_transfer']);
    $sql = $con->query("SELECT * FROM t_transfer WHERE no_transfer = '$no_transfer'");
    if ($sql && $sql->num_rows > 0) {
        while ($row = $sql->fetch_assoc()) { ?>
            <div style="text-align:center; padding:16px; background:#F9FAFB; border:1px solid #EAECF0; border-radius:12px; margin-bottom:16px;">
              <div style="font-size:11px; color:#667085; text-transform:uppercase; letter-spacing:0.6px; margin-bottom:4px;">Nominal Transfer</div>
              <div style="font-size:26px; font-weight:800; color:#101828;">Rp <?php echo number_format($row['nominal'], 0, ',', '.'); ?></div>
            </div>
            <div style="display:flex; justify-content:space-between; padding:10px 0; border-bottom:1px solid #F2F4F7;">
              <span style="font-size:12.5px; color:#667085;">Nama Pengirim</span>
              <span style="font-size:13px; color:#101828; font-weight:600;"><?php echo htmlspecialchars($row['nama_pengirim']); ?></span>
            </div>
            <div style="display:flex; justify-content:space-between; padding:10px 0; border-bottom:1px solid #F2F4F7;">
              <span style="font-size:12.5px; color:#667085;">Nama Penerima</span>
              <span style="font-size:13px; color:#101828; font-weight:600;"><?php echo htmlspecialchars($row['nama_penerima']); ?></span>
            </div>
            <div style="margin-top:12px; text-align:left;">
              <div style="font-size:12px; font-weight:600; color:#475467; margin-bottom:6px;">Keterangan</div>
              <div style="font-size:12.5px; color:#344054; line-height:1.55; background:#F9FAFB; border:1px solid #EAECF0; border-radius:8px; padding:10px 12px;">
                <?php echo htmlspecialchars($row['keterangan']); ?>
              </div>
            </div>
        <?php }
    } else {
        echo '<div class="alert alert-warning mb-0">Data transfer tidak ditemukan.</div>';
    }
} else {
    echo '<div class="alert alert-warning mb-0">Parameter tidak diberikan.</div>';
}
?>
