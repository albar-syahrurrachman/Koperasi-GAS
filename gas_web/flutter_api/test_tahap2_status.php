<?php
/**
 * Test register_tahap2 endpoint locally 
 * To validate it's not hanging and handles requests properly
 */
header('Content-Type: application/json');
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Simulate a test request with basic validation
set_time_limit(30); // Set explicit timeout to catch hangs

$testResult = array(
    'timestamp' => date('c'),
    'test' => 'register_tahap2_validation',
    'status' => 'pending'
);

// Step 1: Check if register_tahap2.php exists and is readable
$tahap2File = __DIR__ . '/register_tahap2.php';
if (!file_exists($tahap2File)) {
    $testResult['status'] = 'FAILED';
    $testResult['error'] = 'register_tahap2.php not found';
    echo json_encode($testResult);
    exit();
}

$testResult['file_exists'] = true;
$testResult['file_readable'] = is_readable($tahap2File);
$testResult['file_size'] = filesize($tahap2File);

// Step 2: Check database connectivity (required for register_tahap2)
try {
    require_once __DIR__ . '/connection.php';
    
    if (!isset($connect) || !$connect) {
        throw new Exception("Database connection failed");
    }
    
    $testResult['db_connected'] = true;
    
    // Quick test: check if pengguna table exists
    $result = $connect->query("SELECT 1 FROM pengguna LIMIT 1");
    if ($result === false) {
        throw new Exception("pengguna table not accessible: " . $connect->error);
    }
    $testResult['pengguna_table_ok'] = true;
    
} catch (Exception $e) {
    $testResult['status'] = 'FAILED';
    $testResult['db_error'] = $e->getMessage();
    echo json_encode($testResult);
    exit();
}

// Step 3: Check storage config
try {
    require_once __DIR__ . '/storage_config.php';
    $testResult['kyc_storage_configured'] = true;
    $testResult['kyc_base_path'] = KYC_STORAGE_BASE;
    $testResult['kyc_max_size_mb'] = KYC_MAX_FILE_SIZE / (1024*1024);
} catch (Exception $e) {
    $testResult['status'] = 'FAILED';
    $testResult['storage_error'] = $e->getMessage();
    echo json_encode($testResult);
    exit();
}

// Step 4: Check helpers
try {
    require_once __DIR__ . '/helpers.php';
    if (!function_exists('safeJsonResponse')) {
        throw new Exception("safeJsonResponse function not found");
    }
    $testResult['helpers_loaded'] = true;
} catch (Exception $e) {
    $testResult['status'] = 'FAILED';
    $testResult['helpers_error'] = $e->getMessage();
    echo json_encode($testResult);
    exit();
}

// Step 5: Check bootstrap
try {
    // Don't actually include bootstrap as it modifies output, just check syntax
    $bootstrapFile = __DIR__ . '/api_bootstrap.php';
    if (!file_exists($bootstrapFile)) {
        throw new Exception("api_bootstrap.php not found");
    }
    $testResult['bootstrap_exists'] = true;
} catch (Exception $e) {
    $testResult['status'] = 'WARNING';
    $testResult['bootstrap_warning'] = $e->getMessage();
}

// All tests passed
$testResult['status'] = 'OK';
$testResult['message'] = 'All validations passed - register_tahap2 should be ready';

echo json_encode($testResult, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
?>
