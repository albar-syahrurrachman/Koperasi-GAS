<?php
include 'connection.php';
require_once __DIR__ . '/storage_config.php';
header('Content-Type: application/json');

function build_profile_photo_url($userId, $filename) {
    $filename = trim((string)$filename);
    if ($filename === '') return null;

    $safeFilename = basename($filename);
    $exp = time() + 86400;
    $payload = (string)$userId . ':' . $safeFilename . ':' . $exp;
    $sig = hash_hmac('sha256', $payload, PROFILE_IMAGE_SECRET);

    // ✅ FIXED: Pakai URL Hostinger yang benar, tanpa '/gas/'
    return 'https://koperasi.coglinetech.com/gas_web/login/user/foto_profil_image.php?id='
        . urlencode((string)$userId)
        . '&exp=' . $exp
        . '&sig=' . $sig;
}

$id_pengirim = isset($_POST['id_pengirim']) ? trim($_POST['id_pengirim']) : '';
$limit = isset($_POST['limit']) ? intval($_POST['limit']) : 10;

if ($id_pengirim === '') {
    echo json_encode(['success' => false, 'message' => 'Missing id_pengirim']);
    exit;
}

$safe_id = $connect->real_escape_string($id_pengirim);
$recipients = [];

// Detect which name column exists in pengguna table
$name_col = 'nama_lengkap';
$chk = $connect->query("SHOW COLUMNS FROM pengguna LIKE 'nama'");
if ($chk && $chk->num_rows > 0) {
    $name_col = 'nama';
}

$foto_select_sql = "'' AS foto";
$chkFotoProfil = $connect->query("SHOW COLUMNS FROM pengguna LIKE 'foto_profil'");
if ($chkFotoProfil && $chkFotoProfil->num_rows > 0) {
    $foto_select_sql = 'COALESCE(p.foto_profil, \'\') AS foto';
} else {
    $chkFoto = $connect->query("SHOW COLUMNS FROM pengguna LIKE 'foto'");
    if ($chkFoto && $chkFoto->num_rows > 0) {
        $foto_select_sql = 'COALESCE(p.foto, \'\') AS foto';
    }
}

// Strategy 1: Try t_transfer table if it exists
$has_t_transfer = $connect->query("SHOW TABLES LIKE 't_transfer'");
if ($has_t_transfer && $has_t_transfer->num_rows > 0) {
    $sql = "SELECT t.id_penerima AS id, COALESCE(p.{$name_col}, '') AS nama, COALESCE(p.no_hp, '') AS no_hp,
                   {$foto_select_sql},
                   COUNT(*) AS transfers, MAX(t.tanggal) AS last_transfer
            FROM t_transfer t
            INNER JOIN pengguna p ON t.id_penerima = CAST(p.id AS CHAR)
            WHERE t.id_pengirim = '{$safe_id}'
              AND t.id_penerima IS NOT NULL
              AND t.id_penerima != ''
              AND (p.status_akun IS NULL OR p.status_akun NOT IN ('deleted', 'dihapus', 'inactive'))
            GROUP BY t.id_penerima
            ORDER BY transfers DESC, last_transfer DESC
            LIMIT " . intval($limit);
    $result = $connect->query($sql);
    if ($result && $result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $recipients[] = $row;
        }
    }
}

// Strategy 2: Fall back to transaksi table
if (empty($recipients)) {
    $id_col = 'id_pengguna';
    $chk2 = $connect->query("SHOW COLUMNS FROM transaksi LIKE 'id_pengguna'");
    if (!$chk2 || $chk2->num_rows == 0) {
        $chk3 = $connect->query("SHOW COLUMNS FROM transaksi LIKE 'id_anggota'");
        if ($chk3 && $chk3->num_rows > 0) {
            $id_col = 'id_anggota';
        }
    }

    $sql = "SELECT tm.{$id_col} AS id,
                   COALESCE(p.{$name_col}, '') AS nama,
                   COALESCE(p.no_hp, '') AS no_hp,
                   {$foto_select_sql},
                   COUNT(*) AS transfers,
                   MAX(tk.tanggal) AS last_transfer
            FROM transaksi tk
            INNER JOIN transaksi tm
                ON tm.jenis_transaksi = 'transfer_masuk'
                AND tm.tanggal = tk.tanggal
                AND tm.jumlah = tk.jumlah
                AND tm.{$id_col} != tk.{$id_col}
            INNER JOIN pengguna p ON tm.{$id_col} = p.id
            WHERE tk.{$id_col} = '{$safe_id}'
              AND tk.jenis_transaksi = 'transfer_keluar'
              AND tk.status = 'approved'
              AND (p.status_akun IS NULL OR p.status_akun NOT IN ('deleted', 'dihapus', 'inactive'))
            GROUP BY tm.{$id_col}
            ORDER BY transfers DESC, last_transfer DESC
            LIMIT " . intval($limit);

    $result = $connect->query($sql);
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $recipients[] = $row;
        }
    }
}

foreach ($recipients as &$recipient) {
    $foto = isset($recipient['foto']) ? trim((string)$recipient['foto']) : '';
    $fotoUrl = null;
    if ($foto !== '') {
        if (preg_match('/^https?:\/\//i', $foto)) {
            $fotoUrl = $foto;
        } else {
            $fotoUrl = build_profile_photo_url($recipient['id'] ?? '', $foto);
        }
    }
    $recipient['foto']     = $foto !== '' ? $foto : null;
    $recipient['foto_url'] = $fotoUrl;
}
unset($recipient);

echo json_encode(['success' => true, 'recipients' => $recipients]);