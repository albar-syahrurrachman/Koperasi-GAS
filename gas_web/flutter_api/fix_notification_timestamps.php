<?php
/**
 * Fix script untuk normalize semua notification timestamps di database
 * Mengubah notifikasi yang created_at-nya offset dengan 7 jam (UTC) menjadi benar (Jakarta time)
 * 
 * BACKGROUND:
 * - Beberapa notifikasi lama disimpan dengan timezone UTC (tanpa +07:00)
 * - Beberapa notifikasi baru disimpan dengan timezone Jakarta (+07:00)
 * - Ini menyebabkan sorting notifikasi menjadi tidak konsisten
 * 
 * CARA KERJA:
 * 1. Identifikasi notifikasi yang kemungkinan punya timezone wrong (mirip seperti 16:XX ketika harusnya 23:XX untuk waktu baru)
 * 2. Tambahkan 7 jam ke created_at-nya
 * 3. Validate hasilnya masuk akal
 */

require_once __DIR__ . '/connection.php';
date_default_timezone_set('Asia/Jakarta');

// Set session timezone
$connect->query("SET SESSION time_zone = '+07:00'");

echo "=== NOTIFICATION TIMESTAMP FIX ===\n";
echo "Started at: " . date('Y-m-d H:i:s') . "\n\n";

// Get all notifications sorted by ID untuk lihat pattern
$result = $connect->query("SELECT id, id_pengguna, type, title, created_at FROM notifikasi ORDER BY id DESC LIMIT 50");
if (!$result) {
    die("Query error: " . $connect->error);
}

echo "Current notifications (last 50):\n";
$toFix = [];
while ($row = $result->fetch_assoc()) {
    $id = $row['id'];
    $createdAt = $row['created_at'];
    
    // Parse timestamp
    $dt = DateTime::createFromFormat('Y-m-d H:i:s', $createdAt);
    if (!$dt) {
        echo "  [ID $id] INVALID_FORMAT: $createdAt\n";
        continue;
    }
    
    $hour = $dt->format('H');
    $minute = $dt->format('i');
    
    // Logic: Notifikasi pada jam 16:XX yang seharusnya jam 23:XX = offset 7 jam
    // Atau notifikasi pada jam 15-17 untuk Simpanan Pokok = likely UTC
    $isType = in_array($row['type'], ['simpanan_pokok', 'pengajuan_simpanan_pokok']);
    $isEarlyHour = (intval($hour) >= 14 && intval($hour) <= 18);
    
    // Simple heuristic: jika jam 15-18 dan type simpanan_pokok, likely UTC timezone
    if ($isEarlyHour && $isType && intval($hour) <= 18) {
        echo "  [ID $id] SUSPICIOUS: $createdAt (hour=$hour, type={$row['type']}) - LIKELY UTC\n";
        $toFix[] = [
            'id' => $id,
            'current' => $createdAt,
            'newTime' => $dt->add(new DateInterval('PT7H'))->format('Y-m-d H:i:s'),
        ];
    } else {
        echo "  [ID $id] OK: $createdAt (hour=$hour)\n";
    }
}

if (empty($toFix)) {
    echo "\nNo notifications need fixing.\n";
    exit(0);
}

echo "\n=== NOTIFICATIONS TO FIX ===\n";
foreach ($toFix as $fix) {
    echo sprintf(
        "[ID %d] %s -> %s\n",
        $fix['id'],
        $fix['current'],
        $fix['newTime']
    );
}

// Ask for confirmation
echo "\nFix " . count($toFix) . " notification(s)? (type 'yes' to confirm): ";
$handle = fopen("php://stdin", "r");
$confirm = trim(fgets($handle));
fclose($handle);

if (strtolower($confirm) !== 'yes') {
    echo "Cancelled.\n";
    exit(0);
}

// Apply fixes
echo "\n=== APPLYING FIXES ===\n";
$fixed = 0;
foreach ($toFix as $fix) {
    $stmt = $connect->prepare("UPDATE notifikasi SET created_at = ? WHERE id = ? LIMIT 1");
    if (!$stmt) {
        echo "Prepare error: " . $connect->error . "\n";
        continue;
    }
    
    $stmt->bind_param('si', $fix['newTime'], $fix['id']);
    if ($stmt->execute()) {
        echo "Fixed ID {$fix['id']}: {$fix['current']} -> {$fix['newTime']}\n";
        $fixed++;
    } else {
        echo "Execute error for ID {$fix['id']}: " . $stmt->error . "\n";
    }
    $stmt->close();
}

echo "\n=== SUMMARY ===\n";
echo "Fixed: $fixed / " . count($toFix) . " notifications\n";
echo "Finished at: " . date('Y-m-d H:i:s') . "\n";

// Verify fix
echo "\n=== VERIFICATION ===\n";
$verifyResult = $connect->query("SELECT id, type, title, created_at FROM notifikasi WHERE type LIKE '%simpanan%pokok%' ORDER BY created_at DESC LIMIT 10");
if ($verifyResult) {
    echo "Latest simpanan_pokok notifications after fix:\n";
    while ($row = $verifyResult->fetch_assoc()) {
        echo "  [ID {$row['id']}] {$row['type']} - {$row['created_at']}\n";
    }
}
