<?php
ini_set('display_errors', '0');
ini_set('log_errors', '1');
error_reporting(E_ALL);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$serverName = getenv('SUBWOOFER_DB_HOST');
$DBUserName = getenv('SUBWOOFER_DB_USER');
$dbpass = getenv('SUBWOOFER_DB_PASSWORD');
$dBName = getenv('SUBWOOFER_DB_NAME');

if ($serverName === false || $serverName === '') {
    $serverName = '127.0.0.1';
}
if ($dBName === false || $dBName === '') {
    $dBName = 'subwoofer';
}
$DBUserName = $DBUserName === false ? '' : trim($DBUserName);
if ($DBUserName === '' || strcasecmp($DBUserName, 'root') === 0 || $dbpass === false || $dbpass === '') {
    error_log('Configure SUBWOOFER_DB_USER as a dedicated non-root account and set SUBWOOFER_DB_PASSWORD.');
    http_response_code(500);
    exit('The application is temporarily unavailable.');
}

try {
    $conn = mysqli_connect($serverName, $DBUserName, $dbpass, $dBName);
    if (!$conn) {
        throw new mysqli_sql_exception(mysqli_connect_error());
    }
    if (!mysqli_set_charset($conn, 'utf8mb4')) {
        throw new mysqli_sql_exception(mysqli_error($conn));
    }
} catch (mysqli_sql_exception $exception) {
    error_log('Database connection failed: ' . $exception->getMessage());
    http_response_code(500);
    exit('The application is temporarily unavailable.');
}
