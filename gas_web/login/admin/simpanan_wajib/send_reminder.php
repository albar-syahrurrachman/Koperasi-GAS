<?php
/**
 * Script Reminder Notifikasi Simpanan Wajib
 * Jalankan otomatis setiap hari jam 8 pagi via Cron Job
 *
 * Cron Job Setup (Linux/Windows):
 * Linux: 0 8 * * * /usr/bin/php /path/to/gas_web/login/admin/simpanan_wajib/send_reminder.php
 * Windows: schtasks /create /tn "GAS Reminder" /tr "php C:\gas\gas_web\login\admin\simpanan_wajib\send_reminder.php" /sc daily /st 08:00
 */

header('Content-Type: application/json');
require_once __DIR__ . '/../../koneksi/config.php';
require_once __DIR__ . '/../../flutter_api/fcm_helper.php';

$db = (isset($con) && $con instanceof mysqli)
    ? $con
    : ((isset($koneksi) && $koneksi instanceof mysqli) ? $koneksi : null);

if (!($db instanceof mysqli)) {
    echo json_encode(['success' => false, 'message' => 'Database tidak tersedia']);
    exit();
}

/**
 * Ambil user yang perlu reminder H-3 atau H-1
 */
function getUsersNeedingReminder($daysBefore = 3) {
    global $db;

    $today = new DateTime('now');
    $targetDate = clone $today;
    $targetDate->modify("+{$daysBefore} days");

    $targetMonth = (int)$targetDate->format('n');
    $targetYear  = (int)$targetDate->format('Y');

    // Query user yang belum bayar di bulan target
    $query = "
        SELECT
            p.id,
            p.nama_lengkap,
            p.no_hp,
            p.tanggal_daftar,
            uft.fcm_token,
            sw.id as sw_id
        FROM pengguna p
        LEFT JOIN user_fcm_tokens uft ON uft.id_pengguna = p.id AND uft.is_active = 1
        LEFT JOIN simpanan_wajib sw ON sw.id_pengguna = p.id
            AND sw.bulan = ? AND sw.tahun = ?
            AND sw.tanggal_bayar IS NOT NULL
        WHERE p.status_akun = 'approved'
        AND uft.fcm_token IS NOT NULL
        AND sw.id IS NULL
        GROUP BY p.id
    ";

    $stmt = $db->prepare($query);
    if (!$stmt) {
        return ['success' => false, 'message' => 'Query preparation failed: ' . $db->error];
    }

    $stmt->bind_param('ii', $targetMonth, $targetYear);
    $stmt->execute();
    $result = $stmt->get_result();

    $users = [];
    while ($row = $result->fetch_assoc()) {
        // Hitung due date berdasarkan tanggal daftar
        $joinDate = new DateTime($row['tanggal_daftar']);
        $dueDay   = (int)$joinDate->format('j');

        // Jatuh tempo pertama = bulan berikutnya (sesuai kalender)
        $joinM       = (int)$joinDate->format('n');
        $joinY       = (int)$joinDate->format('Y');
        $firstDueMonth = $joinM === 12 ? 1 : $joinM + 1;
        $firstDueYear  = $joinM === 12 ? $joinY + 1 : $joinY;

        // Jika periode target sebelum jatuh tempo pertama, skip
        $targetOrder   = $targetYear * 12 + $targetMonth;
        $firstDueOrder = $firstDueYear * 12 + $firstDueMonth;
        if ($firstDueOrder > $targetOrder) continue;

        // Hitung due date untuk bulan target (sesuaikan jumlah hari di bulan tersebut)
        $daysInMonth = cal_days_in_month(CAL_GREGORIAN, $targetMonth, $targetYear);
        $safeDueDay  = min(max(1, $dueDay), $daysInMonth);

        $dueDate = DateTime::createFromFormat(
            'Y-n-j',
            $targetYear . '-' . $targetMonth . '-' . $safeDueDay
        );

        $users[] = [
            'id'             => $row['id'],
            'nama_lengkap'   => $row['nama_lengkap'],
            'no_hp'          => $row['no_hp'],
            'fcm_token'      => $row['fcm_token'],
            'due_date'       => $dueDate->format('d-m-Y'),
            'days_remaining' => $daysBefore,
        ];
    }

    $stmt->close();
    return ['success' => true, 'users' => $users];
}

/**
 * Log aktivitas reminder
 */
function logReminder($userId, $type, $message) {
    global $db;

    $query = "INSERT INTO reminder_logs (user_id, type, message, created_at) VALUES (?, ?, ?, NOW())";
    $stmt  = $db->prepare($query);
    if ($stmt) {
        $stmt->bind_param('iss', $userId, $type, $message);
        $stmt->execute();
        $stmt->close();
    }
}

// -------------------------------------------------------------------------
// Main execution
// -------------------------------------------------------------------------
$results = ['h3' => [], 'h1' => []];

// Kirim reminder H-3
echo "Checking H-3 reminders...\n";
$h3Users = getUsersNeedingReminder(3);
if ($h3Users['success']) {
    foreach ($h3Users['users'] as $user) {
        $title = 'Pembayaran Simpanan Wajib';
        $body  = "Yth. Bapak/Ibu {$user['nama_lengkap']}, simpanan wajib Anda jatuh tempo {$user['due_date']} (3 hari lagi). Segera lakukan pembayaran ya!";
        $data  = [
            'type'           => 'simpanan_wajib_reminder',
            'due_date'       => $user['due_date'],
            'days_remaining' => '3',
        ];

        $fcmResult = sendFCMNotification($user['fcm_token'], $title, $body, $data);

        $results['h3'][] = [
            'user_id'     => $user['id'],
            'nama'        => $user['nama_lengkap'],
            'due_date'    => $user['due_date'],
            'fcm_success' => $fcmResult['success'],
        ];

        logReminder(
            $user['id'],
            'h3_reminder',
            "Reminder H-3 sent. FCM: " . ($fcmResult['success'] ? 'success' : 'failed')
        );
    }
}

// Kirim reminder H-1
echo "Checking H-1 reminders...\n";
$h1Users = getUsersNeedingReminder(1);
if ($h1Users['success']) {
    foreach ($h1Users['users'] as $user) {
        $title = 'Pembayaran Simpanan Wajib';
        $body  = "Yth. Bapak/Ibu {$user['nama_lengkap']}, simpanan wajib Anda jatuh tempo {$user['due_date']} (besok!). Segera lakukan pembayaran untuk menghindari keterlambatan.";
        $data  = [
            'type'           => 'simpanan_wajib_reminder',
            'due_date'       => $user['due_date'],
            'days_remaining' => '1',
        ];

        $fcmResult = sendFCMNotification($user['fcm_token'], $title, $body, $data);

        $results['h1'][] = [
            'user_id'     => $user['id'],
            'nama'        => $user['nama_lengkap'],
            'due_date'    => $user['due_date'],
            'fcm_success' => $fcmResult['success'],
        ];

        logReminder(
            $user['id'],
            'h1_reminder',
            "Reminder H-1 sent. FCM: " . ($fcmResult['success'] ? 'success' : 'failed')
        );
    }
}

// Output hasil
echo json_encode([
    'success'   => true,
    'timestamp' => date('Y-m-d H:i:s'),
    'h3_sent'   => count($results['h3']),
    'h1_sent'   => count($results['h1']),
    'details'   => $results,
], JSON_PRETTY_PRINT);