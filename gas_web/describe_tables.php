<?php
include 'flutter_api/connection.php';

if (!$connect) {
    die("Database connection failed\n");
}

echo "DESCRIBE simpanan_pokok_request;\n\n";

$result = mysqli_query($connect, "DESCRIBE simpanan_pokok_request");
if (!$result) {
    echo "Error: " . mysqli_error($connect) . "\n";
} else {
    echo "+-----------------+-------------+------+-----+---------+----------------+\n";
    echo "| Field           | Type        | Null | Key | Default | Extra          |\n";
    echo "+-----------------+-------------+------+-----+---------+----------------+\n";

    while ($row = mysqli_fetch_assoc($result)) {
        printf("| %-15s | %-11s | %-4s | %-3s | %-7s | %-14s |\n",
            $row['Field'],
            $row['Type'],
            $row['Null'],
            $row['Key'],
            ($row['Default'] === null ? 'NULL' : $row['Default']),
            $row['Extra']
        );
    }
    echo "+-----------------+-------------+------+-----+---------+----------------+\n";
    mysqli_free_result($result);
}

echo "\n\nDESCRIBE transaksi;\n\n";

$result2 = mysqli_query($connect, "DESCRIBE transaksi");
if (!$result2) {
    echo "Error: " . mysqli_error($connect) . "\n";
} else {
    echo "+-----------------+-------------+------+-----+---------+----------------+\n";
    echo "| Field           | Type        | Null | Key | Default | Extra          |\n";
    echo "+-----------------+-------------+------+-----+---------+----------------+\n";

    while ($row = mysqli_fetch_assoc($result2)) {
        printf("| %-15s | %-11s | %-4s | %-3s | %-7s | %-14s |\n",
            $row['Field'],
            $row['Type'],
            $row['Null'],
            $row['Key'],
            ($row['Default'] === null ? 'NULL' : $row['Default']),
            $row['Extra']
        );
    }
    echo "+-----------------+-------------+------+-----+---------+----------------+\n";
    mysqli_free_result($result2);
}

mysqli_close($connect);
?>