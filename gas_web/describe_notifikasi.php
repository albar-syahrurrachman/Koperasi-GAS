<?php
$host = "localhost";
$user = "u655654846_koperasi_gas";
$pass = "Tabungan_7";
$db = "u655654846_tabungan";

$con = new mysqli($host, $user, $pass, $db);

if ($con->connect_error) {
    die("Connection failed: " . $con->connect_error);
}

$con->set_charset("utf8");

$result = $con->query("DESCRIBE notifikasi;");

if (!$result) {
    die("Query failed: " . $con->error);
}

echo "=== NOTIFIKASI TABLE STRUCTURE ===\n";
while ($row = $result->fetch_assoc()) {
    echo str_repeat("-", 100) . "\n";
    foreach ($row as $key => $value) {
        echo str_pad($key, 20) . ": " . $value . "\n";
    }
}

echo str_repeat("=", 100) . "\n";
$con->close();
?>
