<?php


// Start session if not already started on the page
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Generate a CSRF token if the user doesn't have one yet
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}


$serverName = "127.0.0.1";
$DBUserName = "root";
$dbpass = "";
$dBName = "subwoofer";


$conn = mysqli_connect(
$serverName,
$DBUserName,
$dbpass, 
$dBName
);

mysqli_set_charset($conn, "utf8mb4");

if (!$conn) {
    die("no connection: " . mysqli_connect_error());

}
