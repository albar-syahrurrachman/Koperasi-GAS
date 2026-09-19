<?php
header('Content-Type: application/json; charset=utf-8');
ini_set('display_errors', 0);
try {
    require_once __DIR__ . '/../../../config/database.php';

    // Setoran tabungan pending
    $pending_setoran = 0;
    $chk = $con->query("SHOW TABLES LIKE 'mulai_nabung'");
    if ($chk && $chk->num_rows > 0) {
        $q = $con->query("SELECT COUNT(*) AS cnt FROM mulai_nabung WHERE LOWER(status) IN ('menunggu_admin','menunggu_penyerahan','menunggu','pending')");
        $pending_setoran = $q ? intval($q->fetch_assoc()['cnt']) : 0;
    }

// BENAR - nama tabel yang benar
$pending_pencairan = 0;
$chk = $con->query("SHOW TABLES LIKE 'tabungan_keluar'");
if ($chk && $chk->num_rows > 0) {
    $q = $con->query("SELECT COUNT(*) AS cnt FROM tabungan_keluar WHERE LOWER(status) IN ('menunggu_admin','menunggu_penyerahan','menunggu','pending')");
    $pending_pencairan = $q ? intval($q->fetch_assoc()['cnt']) : 0;
}

    // Pinjaman biasa pending
    $pending_pinjaman_biasa = 0;
    $chk = $con->query("SHOW TABLES LIKE 'pinjaman_biasa'");
    if ($chk && $chk->num_rows > 0) {
        $q = $con->query("SELECT COUNT(*) AS cnt FROM pinjaman_biasa WHERE LOWER(status) = 'pending'");
        $pending_pinjaman_biasa = $q ? intval($q->fetch_assoc()['cnt']) : 0;
    }

    // Pinjaman kredit pending
    $pending_pinjaman_kredit = 0;
    $chk = $con->query("SHOW TABLES LIKE 'pinjaman_kredit'");
    if ($chk && $chk->num_rows > 0) {
        $q = $con->query("SELECT COUNT(*) AS cnt FROM pinjaman_kredit WHERE LOWER(status) = 'pending'");
        $pending_pinjaman_kredit = $q ? intval($q->fetch_assoc()['cnt']) : 0;
    }

    // Aktivasi akun pending
    $pending_aktivasi = 0;
    $chk = $con->query("SHOW TABLES LIKE 'pengguna'");
    if ($chk && $chk->num_rows > 0) {
        $q = $con->query("SELECT COUNT(*) AS cnt FROM pengguna WHERE LOWER(status_akun) = 'pending'");
        $pending_aktivasi = $q ? intval($q->fetch_assoc()['cnt']) : 0;
    }

    // Cicilan pembayaran pending
    $pending_cicilan = 0;
    $chk = $con->query("SHOW TABLES LIKE 'cicilan_pembayaran'");
    if ($chk && $chk->num_rows > 0) {
        $q = $con->query("SELECT COUNT(*) AS cnt FROM cicilan_pembayaran WHERE LOWER(status) IN ('pending','proses')");
        $pending_cicilan = $q ? intval($q->fetch_assoc()['cnt']) : 0;
    }

    // Payment request pending
    $pending_payment = 0;
    $chk = $con->query("SHOW TABLES LIKE 'payment_request'");
    if ($chk && $chk->num_rows > 0) {
        $q = $con->query("SELECT COUNT(*) AS cnt FROM payment_request WHERE LOWER(status) = 'pending'");
        $pending_payment = $q ? intval($q->fetch_assoc()['cnt']) : 0;
    }

    // Simpanan pokok request pending
    $pending_simpanan_pokok = 0;
    $chk = $con->query("SHOW TABLES LIKE 'simpanan_pokok_request'");
    if ($chk && $chk->num_rows > 0) {
        $q = $con->query("SELECT COUNT(*) AS cnt FROM simpanan_pokok_request WHERE LOWER(status) = 'pending'");
        $pending_simpanan_pokok = $q ? intval($q->fetch_assoc()['cnt']) : 0;
    }

    $total_pending = $pending_setoran + $pending_pencairan + $pending_pinjaman_biasa
                   + $pending_pinjaman_kredit + $pending_aktivasi + $pending_cicilan
                   + $pending_payment + $pending_simpanan_pokok;

    echo json_encode([
        'success'                 => true,
        'pending_setoran'         => $pending_setoran,
        'pending_pencairan'       => $pending_pencairan,
        'pending_pinjaman_biasa'  => $pending_pinjaman_biasa,
        'pending_pinjaman_kredit' => $pending_pinjaman_kredit,
        'pending_aktivasi'        => $pending_aktivasi,
        'pending_cicilan'         => $pending_cicilan,
        'pending_payment'         => $pending_payment,
        'pending_simpanan_pokok'  => $pending_simpanan_pokok,
        'total_pending'           => $total_pending,
        'timestamp'               => time()
    ]);
} catch (Throwable $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}