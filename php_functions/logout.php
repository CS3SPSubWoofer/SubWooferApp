<?php 
require_once 'dbh.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method Not Allowed');
}



$submittedToken = $_POST['csrf_token'] ?? '';
if (!is_string($submittedToken) || empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $submittedToken)) {
    http_response_code(400);
    exit('Invalid or expired CSRF token.');
}

session_start();        // Start the session
session_unset();        // Remove all session variables
session_destroy();      // Destroy the session completely


header("Location: /index.php");  
exit();