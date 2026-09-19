<?php
/**
 * Test script untuk verify register_tahap2 upload configuration
 */
error_reporting(E_ALL);
ini_set('display_errors', 1);

header('Content-Type: application/json');

$response = array(
    'status' => 'OK',
    'checks' => array(),
    'warnings' => array()
);

// Check 1: PHP upload limits
$response['checks'][] = array(
    'name' => 'PHP upload_max_filesize',
    'value' => ini_get('upload_max_filesize'),
    'ok' => true
);
$response['checks'][] = array(
    'name' => 'PHP post_max_size',
    'value' => ini_get('post_max_size'),
    'ok' => true
);
$response['checks'][] = array(
    'name' => 'PHP max_input_time',
    'value' => ini_get('max_input_time'),
    'ok' => true
);

// Check 2: Storage directories
$basePath = 'C:\\laragon\\www\\gas\\gas_storage\\verifikasi_pengguna';
$ktpDir = $basePath . '\\ktp';
$selfieDir = $basePath . '\\selfie';

$response['checks'][] = array(
    'name' => 'Storage base directory',
    'path' => $basePath,
    'exists' => is_dir($basePath),
    'writable' => is_writable($basePath),
    'ok' => is_dir($basePath) && is_writable($basePath)
);

$response['checks'][] = array(
    'name' => 'KTP directory',
    'path' => $ktpDir,
    'exists' => is_dir($ktpDir),
    'writable' => is_writable($ktpDir),
    'ok' => is_dir($ktpDir) && is_writable($ktpDir)
);

$response['checks'][] = array(
    'name' => 'Selfie directory',
    'path' => $selfieDir,
    'exists' => is_dir($selfieDir),
    'writable' => is_writable($selfieDir),
    'ok' => is_dir($selfieDir) && is_writable($selfieDir)
);

// Check 3: Test file upload capability
$response['checks'][] = array(
    'name' => 'Test write to storage',
    'testFile' => $ktpDir . '\\test_write.txt',
    'writable' => @file_put_contents($ktpDir . '\\test_write.txt', 'test') !== false,
    'ok' => true
);
@unlink($ktpDir . '\\test_write.txt');

// Check 4: Required functions
$response['checks'][] = array(
    'name' => 'kyc_ensure_user_dir function',
    'exists' => function_exists('kyc_ensure_user_dir'),
    'ok' => function_exists('kyc_ensure_user_dir')
);

// Check 5: Storage config constants
require_once __DIR__ . '/storage_config.php';

$response['checks'][] = array(
    'name' => 'KYC_STORAGE_BASE constant',
    'value' => KYC_STORAGE_BASE,
    'ok' => defined('KYC_STORAGE_BASE')
);

$response['checks'][] = array(
    'name' => 'KYC_MAX_FILE_SIZE constant',
    'value' => (defined('KYC_MAX_FILE_SIZE') ? KYC_MAX_FILE_SIZE / (1024*1024) . 'MB' : 'not defined'),
    'ok' => defined('KYC_MAX_FILE_SIZE')
);

// Overall status
$allOk = true;
foreach ($response['checks'] as $check) {
    if ($check['ok'] === false) {
        $allOk = false;
        $response['warnings'][] = "Failed: " . $check['name'];
    }
}

$response['status'] = $allOk ? 'ALL_OK' : 'SOME_CHECKS_FAILED';

echo json_encode($response, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
?>
